<?php

namespace App\Http\Controllers;

use App\Services\RealEstateAgency;
use App\Services\RealEstateLease as L;
use App\Services\RealEstateListing;
use Illuminate\Http\Request;

/**
 * Real Estate RE5 in the Store panel (client's answers 10 Dec; user D21-D25): "Leases and rent", for an agency (its owner
 * and its agents, routes re.leases*) and for a property owner (routes reo.leases*): record a lease for a tenant (who accepts
 * it on spideli.com), cancel or end it, follow each month's rent, confirm / reject a rent the tenant declared paid outside,
 * record a rent paid to them outside Spideli (Spideli's commission is then owed by the manager). App\Services\RealEstateLease.
 */
class RealEstateLeaseController extends Controller
{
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
            $rows = L::leases($who);
        } catch (\Throwable $e) {
            report($e);
            $error = trans('lang.re_read_error');
        }
        return view('realestate.leases.index', compact('rows', 'rp', 'top', 'error', 'who'));
    }

    public function create(Request $request)
    {
        [$who, $rp, $top, $uid] = $this->who($request);
        $props = [];
        $error = null;
        try {
            $props = L::leasable($who);
        } catch (\Throwable $e) {
            report($e);
            $error = trans('lang.re_read_error');
        }
        $currency = $props ? RealEstateAgency::currencyOf((string)(reset($props)['regionId'] ?? '')) : '';
        $folder = L::whoId($who);
        return view('realestate.leases.form', compact('props', 'rp', 'top', 'error', 'currency', 'folder'));
    }

    public function store(Request $request)
    {
        [$who, $rp, , $uid] = $this->who($request);
        $pid = (string)$request->input('propertyId');
        try {
            $props = L::leasable($who);
            if (!isset($props[$pid])) {
                throw new \RuntimeException(trans('lang.rel_err_property'));
            }
            [$fields, $errors] = L::form($request->all(), RealEstateAgency::currencyOf((string)($props[$pid]['regionId'] ?? '')));
            if ($errors) {
                return back()->withInput()->with('re_errors', $errors);
            }
            $id = L::create($who, $pid, (string)$request->input('tenant'), $fields, $uid);
        } catch (\RuntimeException $e) {
            return back()->withInput()->with('re_error', $e->getMessage());
        } catch (\Throwable $e) {
            report($e);
            return back()->withInput()->with('re_error', trans('lang.re_save_failed'));
        }
        return redirect()->route($rp . 'leases.show', $id)->with('re_ok', trans('lang.rel_created'));
    }

    public function show(Request $request, $id)
    {
        [$who, $rp, $top] = $this->who($request);
        $l = L::lease($who, $id);
        if (!$l) {
            return redirect()->route($rp . 'leases')->with('re_error', trans('lang.re_not_found'));
        }
        $tenantPhone = RealEstateListing::clientPhone((string)($l['tenantId'] ?? ''));
        $folder = L::whoId($who);
        return view('realestate.leases.show', compact('l', 'rp', 'top', 'tenantPhone', 'folder'));
    }

    public function close(Request $request, $id)
    {
        [$who, $rp, , $uid] = $this->who($request);
        try {
            $done = L::close($who, $id, (string)$request->input('reason', ''), $uid);
        } catch (\RuntimeException $e) {
            return redirect()->route($rp . 'leases.show', $id)->with('re_error', $e->getMessage());
        } catch (\Throwable $e) {
            report($e);
            return redirect()->route($rp . 'leases.show', $id)->with('re_error', trans('lang.re_save_failed'));
        }
        return redirect()->route($rp . 'leases.show', $id)->with('re_ok', trans($done === 'cancelled' ? 'lang.rel_cancelled' : 'lang.rel_ended'));
    }

    /** A rent: confirm / reject a declared one, or record one paid outside. */
    public function rent(Request $request, $id, $rentId)
    {
        [$who, $rp, , $uid] = $this->who($request);
        $action = (string)$request->input('action');
        $data = ['reason' => (string)$request->input('reason', '')];
        if ($action === 'outside') {
            [$data, $errors] = L::outsideForm($request->all());
            if ($errors) {
                return redirect()->route($rp . 'leases.show', $id)->withInput()->with('re_errors', $errors)->with('rel_open', $rentId);
            }
        }
        try {
            L::settle($who, $id, $rentId, $action, $data, $uid);
        } catch (\RuntimeException $e) {
            return redirect()->route($rp . 'leases.show', $id)->withInput()->with('re_error', $e->getMessage());
        } catch (\Throwable $e) {
            report($e);
            return redirect()->route($rp . 'leases.show', $id)->with('re_error', trans('lang.re_save_failed'));
        }
        return redirect()->route($rp . 'leases.show', $id)->with('re_ok', trans(['confirm' => 'lang.rel_rent_confirmed', 'reject' => 'lang.rel_rent_rejected', 'outside' => 'lang.rel_rent_recorded'][$action]));
    }
}
