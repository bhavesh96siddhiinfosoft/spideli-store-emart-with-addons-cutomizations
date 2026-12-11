<?php

namespace App\Http\Controllers;

use App\Services\PartnerInsurance as PI;
use Illuminate\Http\Request;

/**
 * F11 phase 2: the insurance part of the Partner Panel (an insurance company and its staff). Products (the partner's own,
 * published without Spideli's approval, client 9 Dec), quotes to price, policies to activate / refuse / cancel, claims to
 * decide and pay (from the partner's wallet, user 11 Dec). Reads are here; every action goes to the admin's engine through
 * PartnerInsurance::bridge. Behind "partner:insurance".
 */
class PartnerInsuranceController extends Controller
{
    private function ctx(Request $request)
    {
        $partner = $request->attributes->get('ptPartner');
        $products = PI::products($partner['id']);
        return [$partner, $request->attributes->get('ptUser'), $products, array_keys($products)];
    }

    /** Runs a bridge action; back with the admin's message (ok or refused). */
    private function act(Request $request, $action, array $params, $okRoute, $okArgs = [])
    {
        try {
            $r = PI::bridge($request->attributes->get('ptUser')['id'], $action, $params);
        } catch (\DomainException $e) {
            return back()->withInput()->with('re_error', $e->getMessage());
        } catch (\Throwable $e) {
            report($e);
            return back()->withInput()->with('re_error', trans('lang.pi_bridge_down'));
        }
        return redirect()->route($okRoute, $okArgs ?: (isset($r['id']) ? [$r['id']] : []))->with('re_ok', trans('lang.pi_done') . ' ' . ($r['message'] ?? ''));
    }

    private function file(Request $request, $kind, $id, $index)
    {
        try {
            $r = PI::bridge($request->attributes->get('ptUser')['id'], 'file', ['kind' => $kind, 'id' => (string)$id, 'index' => (int)$index]);
        } catch (\Throwable $e) {
            if (!$e instanceof \DomainException) {
                report($e);
            }
            return back()->with('re_error', $e instanceof \DomainException ? $e->getMessage() : trans('lang.pi_bridge_down'));
        }
        return redirect()->away($r['url']);
    }

    /* ------------------------------------------------------------ products */

    public function products(Request $request)
    {
        $error = null;
        $products = [];
        try {
            [, , $products] = $this->ctx($request);
        } catch (\Throwable $e) {
            report($e);
            $error = trans('lang.re_read_error');
        }
        return view('partner.insurance.products', compact('products', 'error'));
    }

    public function productForm(Request $request, $id = null)
    {
        $partner = $request->attributes->get('ptPartner');
        $product = null;
        $currencies = [];
        try {
            if ($id !== null) {
                $product = PI::product($partner['id'], (string)$id);
                abort_unless($product, 404);
            }
            foreach ((array)($partner['regionIds'] ?? []) as $rid) {
                $c = PI::currencyOf((string)$rid);
                if ($c !== '') {
                    $currencies[$c] = $c;
                }
            }
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            throw $e;
        } catch (\Throwable $e) {
            report($e);
            return redirect()->route('partner.insurance.products')->with('re_error', trans('lang.re_read_error'));
        }
        return view('partner.insurance.product', ['product' => $product, 'id' => $id, 'currencies' => array_values($currencies)]);
    }

    public function productSave(Request $request, $id = null)
    {
        $docs = [];
        $names = (array)$request->input('docNames', []);
        foreach ((array)$request->input('docPaths', []) as $i => $path) {
            if (is_string($path) && $path !== '') {
                $docs[] = ['name' => (string)($names[$i] ?? ''), 'storagePath' => $path];
            }
        }
        $input = $request->except(['_token', 'docNames', 'docPaths', 'removeDocuments', 'partnerId']);
        return $this->act($request, 'product.save', ['id' => $id, 'input' => $input, 'documents' => $docs, 'removeDocuments' => (array)$request->input('removeDocuments', [])],
            'partner.insurance.products.edit');
    }

    public function productDocument(Request $request, $id, $index)
    {
        return $this->file($request, 'product', $id, $index);
    }

    /* ------------------------------------------------------------ quotes */

    public function quotes(Request $request)
    {
        $tab = $request->input('tab') === 'all' ? 'all' : 'open';
        $error = null;
        $rows = $products = $names = [];
        try {
            [, , $products, $ids] = $this->ctx($request);
            $rows = PI::quotes($ids);
            if ($tab === 'open') {
                $rows = array_filter($rows, function ($q) { return in_array($q['status'] ?? '', PI::QUOTE_OPEN, true); });
            }
            $names = PI::customers(array_column($rows, 'userId'));
        } catch (\Throwable $e) {
            report($e);
            $error = trans('lang.re_read_error');
        }
        return view('partner.insurance.quotes', compact('rows', 'products', 'names', 'tab', 'error'));
    }

    public function quote(Request $request, $id)
    {
        [$partner, $user, $products, $ids] = $this->ctx($request);
        $q = PI::owned('insurance_quotes', (string)$id, $ids);
        abort_unless($q, 404);
        $suggestion = null;
        if (($q['status'] ?? '') === 'requested') {
            try {
                $suggestion = PI::bridge($user['id'], 'quote.suggest', ['id' => $q['id']])['suggestion'] ?? null;
            } catch (\Throwable $e) {
                $suggestion = null;   // the suggestion is a help only
            }
        }
        $product = $products[$q['productId']] ?? [];
        $names = PI::customers([$q['userId'] ?? '']);
        return view('partner.insurance.quote', compact('q', 'product', 'suggestion', 'names'));
    }

    public function quoteAction(Request $request, $id, $action)
    {
        $params = ['id' => (string)$id] + ($action === 'price'
            ? $request->only(['premium', 'installmentAmount', 'deductible', 'coverStart', 'validUntil', 'insurerReference'])
            : ['reason' => (string)$request->input('reason')]);
        return $this->act($request, 'quote.' . $action, $params, 'partner.insurance.quotes.show', [$id]);
    }

    /* ------------------------------------------------------------ policies */

    public function policies(Request $request)
    {
        $tab = $request->input('tab') === 'all' ? 'all' : 'work';
        $error = null;
        $rows = $names = [];
        try {
            [, , , $ids] = $this->ctx($request);
            $rows = PI::policies($ids);
            if ($tab === 'work') {
                $rows = array_filter($rows, function ($p) { return in_array($p['status'] ?? '', PI::POLICY_WORK, true); });
            }
            $names = PI::customers(array_column($rows, 'userId'));
        } catch (\Throwable $e) {
            report($e);
            $error = trans('lang.re_read_error');
        }
        return view('partner.insurance.policies', compact('rows', 'names', 'tab', 'error'));
    }

    public function policy(Request $request, $id)
    {
        [, , , $ids] = $this->ctx($request);
        $p = PI::owned('insurance_policies', (string)$id, $ids);
        abort_unless($p, 404);
        $premiums = PI::premiums($p['id']);
        $claims = PI::claims([$p['id']]);
        $names = PI::customers([$p['userId'] ?? '']);
        return view('partner.insurance.policy', compact('p', 'premiums', 'claims', 'names'));
    }

    public function policyAction(Request $request, $id, $action)
    {
        $params = ['id' => (string)$id];
        if ($action === 'activate') {
            $names = (array)$request->input('docNames', []);
            $params += ['policyNumber' => (string)$request->input('policyNumber'), 'documents' => []];
            foreach ((array)$request->input('docPaths', []) as $i => $path) {
                if (is_string($path) && $path !== '') {
                    $params['documents'][] = ['name' => (string)($names[$i] ?? ''), 'storagePath' => $path];
                }
            }
        } else {
            $params += $request->only(['reason', 'refund', 'note', 'renewalPremium']);
        }
        return $this->act($request, 'policy.' . $action, $params, 'partner.insurance.policies.show', [$id]);
    }

    public function policyDocument(Request $request, $id, $index)
    {
        return $this->file($request, 'policy', $id, $index);
    }

    /* ------------------------------------------------------------ claims */

    public function claims(Request $request)
    {
        $tab = $request->input('tab') === 'all' ? 'all' : 'open';
        $error = null;
        $rows = $names = [];
        try {
            [, , , $ids] = $this->ctx($request);
            $rows = PI::claims(array_keys(PI::policies($ids)));
            if ($tab === 'open') {
                $rows = array_filter($rows, function ($c) { return in_array($c['status'] ?? '', PI::CLAIM_OPEN, true); });
            }
            $names = PI::customers(array_column($rows, 'userId'));
        } catch (\Throwable $e) {
            report($e);
            $error = trans('lang.re_read_error');
        }
        return view('partner.insurance.claims', compact('rows', 'names', 'tab', 'error'));
    }

    public function claim(Request $request, $id)
    {
        [, , , $ids] = $this->ctx($request);
        $policies = PI::policies($ids);
        $c = PI::owned('insurance_claims', (string)$id, $ids, array_keys($policies));
        abort_unless($c, 404);
        $policy = $policies[$c['policyId']] ?? [];
        $names = PI::customers([$c['userId'] ?? '']);
        $balances = \App\Services\Partner::balances($request->attributes->get('ptPartner')['id']);
        return view('partner.insurance.claim', compact('c', 'policy', 'names', 'balances'));
    }

    public function claimAction(Request $request, $id, $action)
    {
        $map = ['review' => 'review', 'request-info' => 'info', 'approve' => 'approve', 'pay' => 'pay', 'reject' => 'reject'];
        abort_unless(isset($map[$action]), 404);
        return $this->act($request, 'claim.' . $map[$action], ['id' => (string)$id, 'text' => (string)$request->input('text'), 'amount' => (string)$request->input('amount')],
            'partner.insurance.claims.show', [$id]);
    }

    public function claimFile(Request $request, $id, $index)
    {
        return $this->file($request, 'claim', $id, $index);
    }
}
