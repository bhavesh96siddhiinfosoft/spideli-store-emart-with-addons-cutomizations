<?php

namespace App\Http\Controllers;

use App\Services\RealEstateAgency;
use App\Services\RealEstateMandate as M;
use Illuminate\Http\Request;

/**
 * Real Estate RE4 in the Store panel (client's answers, 10 Dec): "Agency management".
 * Property owners (property-owner/agencies): hand a property to an agency of their region (accepting its fee), withdraw a
 * request, take a property back (with the region's notice period). Agencies, their owner only (real-estate/mandates):
 * accept or refuse, give notice. App\Services\RealEstateMandate.
 */
class RealEstateMandateController extends Controller
{
    /* ------------------------------------------------------------ the property owner */

    public function ownerIndex(Request $request)
    {
        $o = $request->attributes->get('reOwner');
        $rows = $handable = $agencies = [];
        $error = null;
        try {
            $rows = M::ownerMandates($o['id']);
            $handable = M::handable($o['id']);
            $first = reset($handable);
            $agencies = $first ? M::agenciesFor($first) : [];   // an owner's properties share their section and region
        } catch (\Throwable $e) {
            report($e);
            $error = trans('lang.re_read_error');
        }
        $notice = M::noticeDays((string)($o['regionId'] ?? ''));
        return view('realestate.owner.mandates', compact('rows', 'handable', 'agencies', 'error', 'notice'));
    }

    public function ownerAsk(Request $request)
    {
        $o = $request->attributes->get('reOwner');
        try {
            M::ask($o['id'], (string)$request->input('propertyId'), (string)$request->input('agencyId'), $request->boolean('acceptFee'));
        } catch (\RuntimeException $e) {
            return back()->withInput()->with('re_error', $e->getMessage());
        } catch (\Throwable $e) {
            report($e);
            return back()->withInput()->with('re_error', trans('lang.re_save_failed'));
        }
        return redirect()->route('reo.mandates')->with('re_ok', trans('lang.rem_asked'));
    }

    public function ownerCancel(Request $request, $id)
    {
        return $this->act(function () use ($request, $id) { M::cancel($request->attributes->get('reOwner')['id'], $id); }, 'reo.mandates', 'rem_cancelled');
    }

    public function ownerTakeBack(Request $request, $id)
    {
        return $this->act(function () use ($request, $id) {
            M::notice('owner', $request->attributes->get('reOwner')['id'], $id, (string)$request->input('reason', ''));
        }, 'reo.mandates', 'rem_notice_sent');
    }

    /* ------------------------------------------------------------ the agency (its owner) */

    public function agencyIndex(Request $request)
    {
        $a = $request->attributes->get('reAgency');
        $rows = $owners = [];
        $error = null;
        try {
            $rows = M::agencyMandates($a['id']);
            foreach (array_unique(array_filter(array_map(function ($m) { return (string)($m['ownerId'] ?? ''); }, $rows))) as $uid) {
                if (preg_match(RealEstateAgency::ID, $uid)) {
                    $owners[$uid] = RealEstateAgency::get('users/' . $uid) ?: [];
                }
            }
        } catch (\Throwable $e) {
            report($e);
            $error = trans('lang.re_read_error');
        }
        $notice = M::noticeDays((string)($a['regionId'] ?? ''));
        return view('realestate.mandates', compact('rows', 'owners', 'error', 'notice'));
    }

    public function agencyAccept(Request $request, $id)
    {
        return $this->act(function () use ($request, $id) { M::accept($request->attributes->get('reAgency')['id'], $id); }, 're.mandates', 'rem_accepted');
    }

    public function agencyRefuse(Request $request, $id)
    {
        return $this->act(function () use ($request, $id) {
            M::refuse($request->attributes->get('reAgency')['id'], $id, (string)$request->input('reason', ''));
        }, 're.mandates', 'rem_refused');
    }

    public function agencyNotice(Request $request, $id)
    {
        return $this->act(function () use ($request, $id) {
            M::notice('agency', $request->attributes->get('reAgency')['id'], $id, (string)$request->input('reason', ''));
        }, 're.mandates', 'rem_notice_sent');
    }

    private function act(callable $work, $route, $okKey)
    {
        try {
            $work();
        } catch (\RuntimeException $e) {
            return redirect()->route($route)->with('re_error', $e->getMessage());
        } catch (\Throwable $e) {
            report($e);
            return redirect()->route($route)->with('re_error', trans('lang.re_save_failed'));
        }
        return redirect()->route($route)->with('re_ok', trans('lang.' . $okKey));
    }
}
