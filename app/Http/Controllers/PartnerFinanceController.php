<?php

namespace App\Http\Controllers;

use App\Services\PartnerFinance as PF;
use Illuminate\Http\Request;

/**
 * F11 phase 3: the finance part of the Partner Panel (a finance company and its staff). Its investment funds (details,
 * unit prices, the customers' subscriptions and redemptions, reports to its holders) and the securities, IPOs and stock
 * collections it publishes. Reads are here; every action goes to the admin's engine (PartnerInsurance::bridge). Behind
 * "partner:finance".
 */
class PartnerFinanceController extends Controller
{
    private function uid(Request $request)
    {
        return $request->attributes->get('ptUser')['id'];
    }

    private function pid(Request $request)
    {
        return $request->attributes->get('ptPartner')['id'];
    }

    /** Runs a bridge action; back (or to $route) with the admin's message. */
    private function act(Request $request, $action, array $params, $route = null, $args = [])
    {
        try {
            $r = PF::bridge($this->uid($request), $action, $params);
        } catch (\DomainException $e) {
            return back()->withInput()->with('re_error', $e->getMessage());
        } catch (\Throwable $e) {
            report($e);
            return back()->withInput()->with('re_error', trans('lang.pi_bridge_down'));
        }
        $to = $route ? redirect()->route($route, is_callable($args) ? $args($r) : $args) : back();
        return $to->with(empty($r['errors']) ? 're_ok' : 're_error', trans('lang.pi_done') . ' ' . ($r['message'] ?? ''));
    }

    private function file(Request $request, $kind, $id, $index = 0)
    {
        try {
            $r = PF::bridge($this->uid($request), 'file', ['kind' => $kind, 'id' => (string)$id, 'index' => (int)$index]);
        } catch (\Throwable $e) {
            if (!$e instanceof \DomainException) {
                report($e);
            }
            return back()->with('re_error', $e instanceof \DomainException ? $e->getMessage() : trans('lang.pi_bridge_down'));
        }
        return redirect()->away($r['url']);
    }

    /* ------------------------------------------------------------ funds */

    public function funds(Request $request)
    {
        $error = null;
        $funds = $waiting = [];
        try {
            $funds = PF::funds($this->pid($request));
            foreach (PF::orders('investment_subscriptions', array_keys($funds)) as $s) {
                if (($s['status'] ?? '') === 'paid') {
                    $waiting[$s['fundId']]['subs'] = ($waiting[$s['fundId']]['subs'] ?? 0) + 1;
                }
            }
            foreach (PF::orders('investment_redemptions', array_keys($funds)) as $r) {
                if (in_array($r['status'] ?? '', ['submitted', 'settling'], true)) {
                    $waiting[$r['fundId']]['reds'] = ($waiting[$r['fundId']]['reds'] ?? 0) + 1;
                }
            }
        } catch (\Throwable $e) {
            report($e);
            $error = trans('lang.re_read_error');
        }
        return view('partner.finance.funds', compact('funds', 'waiting', 'error'));
    }

    public function fundForm(Request $request, $id = null)
    {
        $partner = $request->attributes->get('ptPartner');
        $fund = null;
        $currencies = [];
        try {
            if ($id !== null) {
                $fund = PF::fund($partner['id'], (string)$id);
                abort_unless($fund, 404);
            }
            foreach ((array)($partner['regionIds'] ?? []) as $rid) {
                $c = PF::currencyOf((string)$rid);
                if ($c !== '') {
                    $currencies[$c] = $c;
                }
            }
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            throw $e;
        } catch (\Throwable $e) {
            report($e);
            return redirect()->route('partner.finance.funds')->with('re_error', trans('lang.re_read_error'));
        }
        return view('partner.finance.fund_form', ['fund' => $fund, 'id' => $id, 'currencies' => array_values($currencies)]);
    }

    public function fundSave(Request $request, $id = null)
    {
        $docs = [];
        $names = (array)$request->input('docNames', []);
        foreach ((array)$request->input('docPaths', []) as $i => $path) {
            if (is_string($path) && $path !== '') {
                $docs[] = ['name' => (string)($names[$i] ?? ''), 'storagePath' => $path];
            }
        }
        $input = $request->except(['_token', 'docNames', 'docPaths', 'removeDocuments', 'navPerUnit', 'partnerId', 'manager']);
        return $this->act($request, 'fund.save', ['id' => $id, 'input' => $input, 'documents' => $docs, 'removeDocuments' => (array)$request->input('removeDocuments', []),
            'navPerUnit' => (string)$request->input('navPerUnit')], 'partner.finance.funds.show', function ($r) { return [$r['id']]; });
    }

    public function fund(Request $request, $id)
    {
        $f = PF::fund($this->pid($request), (string)$id);
        abort_unless($f, 404);
        $subs = PF::orders('investment_subscriptions', [$f['id']]);
        $reds = PF::orders('investment_redemptions', [$f['id']]);
        $holders = PF::holders($f['id']);
        $names = PF::customers(array_merge(array_column($subs, 'userId'), array_column($reds, 'userId'), array_column($holders, 'userId')));
        $balances = \App\Services\Partner::balances($this->pid($request));
        return view('partner.finance.fund', compact('f', 'subs', 'reds', 'holders', 'names', 'balances'));
    }

    public function fundAction(Request $request, $id, $action)
    {
        switch ($action) {
            case 'price':
                return $this->act($request, 'fund.price', ['id' => (string)$id] + $request->only(['date', 'time', 'navPerUnit']));
            case 'execute-subscriptions':
                return $this->act($request, 'subscription.execute', ['fundId' => (string)$id, 'ids' => (array)$request->input('ids', [])]);
            case 'execute-redemptions':
                return $this->act($request, 'redemption.execute', ['fundId' => (string)$id, 'ids' => (array)$request->input('ids', [])]);
            case 'refuse-subscription':
                return $this->act($request, 'subscription.refuse', ['id' => (string)$request->input('orderId'), 'reason' => (string)$request->input('reason')]);
            case 'refuse-redemption':
                return $this->act($request, 'redemption.refuse', ['id' => (string)$request->input('orderId'), 'reason' => (string)$request->input('reason')]);
            case 'settle':
                return $this->act($request, 'redemption.settle', ['id' => (string)$request->input('orderId')]);
            case 'report':
                return $this->act($request, 'report.add', ['fundId' => (string)$id] + $request->only(['userId', 'title', 'period', 'storagePath']));
        }
        abort(404);
    }

    public function fundDocument(Request $request, $id, $index)
    {
        return $this->file($request, 'fund', $id, $index);
    }

    public function reports(Request $request)
    {
        $error = null;
        $rows = $names = $funds = [];
        try {
            $rows = PF::reports($this->pid($request));
            $funds = PF::funds($this->pid($request));
            $names = PF::customers(array_column($rows, 'userId'));
        } catch (\Throwable $e) {
            report($e);
            $error = trans('lang.re_read_error');
        }
        return view('partner.finance.reports', compact('rows', 'names', 'funds', 'error'));
    }

    public function reportFile(Request $request, $id)
    {
        return $this->file($request, 'report', $id);
    }

    /* ------------------------------------------------------------ securities, IPOs, collections */

    private function schema(Request $request, $kind)
    {
        abort_unless(isset(PF::CONTENT[$kind]), 404);
        return PF::bridge($this->uid($request), 'content.schema', ['kind' => $kind])['schema'];
    }

    public function content(Request $request, $kind)
    {
        $error = null;
        $schema = null;
        $rows = [];
        try {
            $schema = $this->schema($request, $kind);
            $rows = PF::content($kind, $this->pid($request));
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            throw $e;
        } catch (\Throwable $e) {
            report($e);
            $error = $e instanceof \DomainException ? $e->getMessage() : trans('lang.pi_bridge_down');
        }
        return view('partner.finance.content', compact('kind', 'schema', 'rows', 'error'));
    }

    public function contentForm(Request $request, $kind, $id = null)
    {
        $record = null;
        if ($id !== null) {
            $d = preg_match(PF::ID, (string)$id) ? PF::get(PF::CONTENT[$kind] . '/' . $id) : null;
            abort_unless($d && ($d['partnerId'] ?? '') === $this->pid($request), 404);
            $record = $d;
        }
        try {
            $schema = $this->schema($request, $kind);
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            throw $e;
        } catch (\Throwable $e) {
            report($e);
            return redirect()->route('partner.finance.content', $kind)->with('re_error', trans('lang.pi_bridge_down'));
        }
        $choices = $kind === 'collections' ? PF::securityChoices($this->pid($request)) : [];
        return view('partner.finance.content_form', compact('kind', 'schema', 'record', 'id', 'choices'));
    }

    public function contentSave(Request $request, $kind, $id = null)
    {
        abort_unless(isset(PF::CONTENT[$kind]), 404);
        return $this->act($request, 'content.save', ['kind' => $kind, 'id' => $id, 'input' => $request->except(['_token', 'partnerId', 'partnerName'])],
            'partner.finance.content', [$kind]);
    }
}
