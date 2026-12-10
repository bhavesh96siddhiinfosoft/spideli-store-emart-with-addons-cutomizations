<?php

namespace App\Http\Controllers;

use App\Services\RealEstateAgency;
use App\Services\RealEstateListing;
use App\Services\RealEstateProjects as P;
use Illuminate\Http\Request;

/**
 * Real Estate RE6 in the Store panel (client's answers 10 Dec, D18 / D19; user D33-D36): "Projects and pre-sales", for an agency
 * (its owner and agents, routes re.projects*) and a property owner (routes reo.projects*): create a project (an agency may name
 * its owner, who accepts it), follow it (stages, updates with photos, spending with invoices, status), offer pre-sale units,
 * confirm / refuse the clients' reservations with the deposit paid outside Spideli, mark a unit sold. App\Services\RealEstateProjects.
 */
class RealEstateProjectController extends Controller
{
    const ACTIONS = ['answer', 'update', 'stage', 'expense', 'status', 'unit', 'confirm', 'refuse', 'cancel', 'sold'];

    /** [who, route prefix, header view, the signed-in uid]. */
    protected function who(Request $request)
    {
        if ($request->attributes->has('reAgency')) {
            $a = $request->attributes->get('reAgency');
            $u = $request->attributes->get('reUser');
            return [RealEstateListing::whoAgency($a, $u), 're.', 'realestate._top', (string)($u['id'] ?? '')];
        }
        $o = $request->attributes->get('reOwner');
        return [RealEstateListing::whoOwner($o, RealEstateOwnerController::sectionOf($o)), 'reo.', 'realestate.owner._top', (string)$o['id']];
    }

    public function index(Request $request)
    {
        [$who, $rp, $top] = $this->who($request);
        $rows = [];
        $error = null;
        try {
            $rows = P::projects($who);
        } catch (\Throwable $e) {
            report($e);
            $error = trans('lang.re_read_error');
        }
        return view('realestate.projects.index', compact('rows', 'rp', 'top', 'error', 'who'));
    }

    public function create(Request $request)
    {
        [$who, $rp, $top] = $this->who($request);
        [, $regionId] = RealEstateListing::place($who);
        $currency = RealEstateAgency::currencyOf($regionId);
        $folder = P::whoId($who);
        return view('realestate.projects.form', compact('rp', 'top', 'who', 'currency', 'folder'));
    }

    public function store(Request $request)
    {
        [$who, $rp, , $uid] = $this->who($request);
        try {
            [, $regionId] = RealEstateListing::place($who);
            [$fields, $errors] = P::form($request->all(), RealEstateAgency::currencyOf($regionId));
            if ($errors) {
                return back()->withInput()->with('re_errors', $errors);
            }
            $id = P::create($who, $fields, (string)$request->input('owner', ''), $uid);
        } catch (\RuntimeException $e) {
            return back()->withInput()->with('re_error', $e->getMessage());
        } catch (\Throwable $e) {
            report($e);
            return back()->withInput()->with('re_error', trans('lang.re_save_failed'));
        }
        return redirect()->route($rp . 'projects.show', $id)->with('re_ok', trans('lang.rpj_created'));
    }

    public function show(Request $request, $id)
    {
        [$who, $rp, $top] = $this->who($request);
        $p = P::project($who, $id);
        if (!$p) {
            return redirect()->route($rp . 'projects')->with('re_error', trans('lang.re_not_found'));
        }
        $types = RealEstateAgency::types();
        $clients = [];
        foreach ($p['reservations'] as $r) {
            $cid = (string)($r['clientId'] ?? '');
            if ($p['mine'] && preg_match(RealEstateAgency::ID, $cid) && !isset($clients[$cid])) {
                $clients[$cid] = RealEstateListing::clientPhone($cid);   // the manager calls the client back
            }
        }
        $folder = P::whoId($who);
        $openTab = (string)session('rpj_tab', '');
        return view('realestate.projects.show', compact('p', 'rp', 'top', 'who', 'types', 'clients', 'folder', 'openTab'));
    }

    public function act(Request $request, $id, $action)
    {
        [$who, $rp, , $uid] = $this->who($request);
        $in = $request->all();
        try {
            switch ($action) {
                case 'answer': $r = P::answer($who, $id, $request->input('decision') === 'accept'); $ok = $r === 'accepted' ? 'rpj_accepted' : 'rpj_refused_ok'; break;
                case 'update': P::postUpdate($who, $id, $in, $uid); $ok = 'rpj_update_ok'; break;
                case 'stage': P::addStage($who, $id, $in); $ok = 'rpj_stage_ok'; break;
                case 'expense': P::addExpense($who, $id, $in, $uid); $ok = 'rpj_expense_ok'; break;
                case 'status': P::setStatus($who, $id, (string)$request->input('status'), (string)$request->input('reason', '')); $ok = 'rpj_status_ok'; break;
                case 'unit': P::addUnit($who, $id, $in, RealEstateAgency::types()); $ok = 'rpj_unit_ok'; break;
                default: P::unitAction($who, $id, (string)$request->input('unitId'), $action, $in, $uid); $ok = 'rpj_' . $action . '_ok';
            }
        } catch (\RuntimeException $e) {
            return redirect()->route($rp . 'projects.show', $id)->withInput()->with('re_error', $e->getMessage())->with('rpj_tab', $action);
        } catch (\Throwable $e) {
            report($e);
            return redirect()->route($rp . 'projects.show', $id)->with('re_error', trans('lang.re_save_failed'));
        }
        return redirect()->route($rp . 'projects.show', $id)->with('re_ok', trans('lang.' . $ok));
    }
}
