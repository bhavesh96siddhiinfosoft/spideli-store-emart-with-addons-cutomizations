<?php

namespace App\Http\Controllers;

use App\Services\RealEstateAgency;
use App\Services\RealEstateLease as L;
use App\Services\RealEstateListing;
use App\Services\RealEstateRepair as RR;
use Illuminate\Http\Request;

/**
 * Real Estate RE5 repairs and complaints in the Store panel (client's answer 10 Dec, D15; user D26-D29; spec R11), for an
 * agency (its owner and agents, routes re.repairs*) and for a property owner (routes reo.repairs*): the tenants' reports
 * (answer in the thread, set the status), the repairs (record one with its invoice, who paid it, optionally for a report),
 * and for owners: approve or refuse the repairs an agency paid on their property. App\Services\RealEstateRepair.
 */
class RealEstateRepairController extends Controller
{
    /** [who, route prefix, header view, the signed-in uid, the name shown in the thread]. */
    protected function who(Request $request)
    {
        if ($request->attributes->has('reAgency')) {
            $a = $request->attributes->get('reAgency');
            $u = $request->attributes->get('reUser');
            return [RealEstateListing::whoAgency($a, $u), 're.', 'realestate._top', (string)($u['id'] ?? ''), (string)($a['name'] ?? '')];
        }
        $o = $request->attributes->get('reOwner');
        return [RealEstateListing::whoOwner($o, RealEstateOwnerController::sectionOf($o)), 'reo.', 'realestate.owner._top', (string)$o['id'], trim((string)($o['firstName'] ?? ''))];
    }

    public function index(Request $request)
    {
        [$who, $rp, $top] = $this->who($request);
        $tab = $request->query('tab') === 'repairs' ? 'repairs' : 'tickets';
        $tickets = $repairs = [];
        $error = null;
        try {
            $tickets = RR::tickets($who);
            $repairs = RR::repairs($who);
        } catch (\Throwable $e) {
            report($e);
            $error = trans('lang.re_read_error');
        }
        return view('realestate.repairs.index', compact('tab', 'tickets', 'repairs', 'rp', 'top', 'error', 'who'));
    }

    public function ticket(Request $request, $id)
    {
        [$who, $rp, $top, , ] = $this->who($request);
        $t = RR::ticket($who, $id);
        if (!$t) {
            return redirect()->route($rp . 'repairs')->with('re_error', trans('lang.re_not_found'));
        }
        $folder = L::whoId($who);
        return view('realestate.repairs.ticket', compact('t', 'rp', 'top', 'folder'));
    }

    public function answer(Request $request, $id)
    {
        [$who, $rp, , , $name] = $this->who($request);
        try {
            RR::answer($who, $id, (string)$request->input('text', ''), (array)$request->input('photos', []), (string)$request->input('status', ''), $name);
        } catch (\RuntimeException $e) {
            return redirect()->route($rp . 'repairs.ticket', $id)->withInput()->with('re_error', $e->getMessage());
        } catch (\Throwable $e) {
            report($e);
            return redirect()->route($rp . 'repairs.ticket', $id)->withInput()->with('re_error', trans('lang.re_save_failed'));
        }
        return redirect()->route($rp . 'repairs.ticket', $id)->with('re_ok', trans('lang.rrp_answered'));
    }

    public function create(Request $request)
    {
        [$who, $rp, $top] = $this->who($request);
        $props = $tickets = [];
        $error = null;
        try {
            $props = RR::properties($who);
            $tickets = array_filter(RR::tickets($who), function ($t) { return $t['mine'] && ($t['kind'] ?? '') !== 'complaint' && ($t['repairId'] ?? '') === ''; });
        } catch (\Throwable $e) {
            report($e);
            $error = trans('lang.re_read_error');
        }
        $currency = $props ? RealEstateAgency::currencyOf((string)(reset($props)['regionId'] ?? '')) : '';
        $payers = RR::payers($who);
        $folder = L::whoId($who);
        $forTicket = (string)$request->query('ticket', '');
        return view('realestate.repairs.form', compact('props', 'tickets', 'currency', 'payers', 'folder', 'forTicket', 'rp', 'top', 'error', 'who'));
    }

    public function store(Request $request)
    {
        [$who, $rp, , $uid] = $this->who($request);
        $pid = (string)$request->input('propertyId');
        try {
            $props = RR::properties($who);
            if (!isset($props[$pid])) {
                throw new \RuntimeException(trans('lang.rrp_err_property'));
            }
            [$fields, $errors] = RR::form($who, $request->all(), RealEstateAgency::currencyOf((string)($props[$pid]['regionId'] ?? '')));
            if ($errors) {
                return back()->withInput()->with('re_errors', $errors);
            }
            $id = RR::create($who, $pid, (string)$request->input('ticketId', ''), $fields, $uid);
        } catch (\RuntimeException $e) {
            return back()->withInput()->with('re_error', $e->getMessage());
        } catch (\Throwable $e) {
            report($e);
            return back()->withInput()->with('re_error', trans('lang.re_save_failed'));
        }
        return redirect()->route($rp . 'repairs.show', $id)->with('re_ok', trans('lang.rrp_recorded'));
    }

    public function show(Request $request, $id)
    {
        [$who, $rp, $top] = $this->who($request);
        $r = RR::repair($who, $id);
        if (!$r) {
            return redirect()->route($rp . 'repairs', ['tab' => 'repairs'])->with('re_error', trans('lang.re_not_found'));
        }
        return view('realestate.repairs.show', compact('r', 'rp', 'top', 'who'));
    }

    /** D29: the owner approves or refuses an agency's repair (owner routes only). */
    public function ownerAnswer(Request $request, $id)
    {
        [$who] = $this->who($request);
        $approve = $request->input('decision') === 'approve';
        try {
            RR::ownerAnswer($who, $id, $approve, (string)$request->input('note', ''));
        } catch (\RuntimeException $e) {
            return redirect()->route('reo.repairs.show', $id)->with('re_error', $e->getMessage());
        } catch (\Throwable $e) {
            report($e);
            return redirect()->route('reo.repairs.show', $id)->with('re_error', trans('lang.re_save_failed'));
        }
        return redirect()->route('reo.repairs.show', $id)->with('re_ok', trans($approve ? 'lang.rrp_approved' : 'lang.rrp_refused'));
    }
}
