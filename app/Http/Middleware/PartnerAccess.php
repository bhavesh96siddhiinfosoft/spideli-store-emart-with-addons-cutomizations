<?php

namespace App\Http\Middleware;

use App\Models\VendorUsers;
use App\Services\Partner;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * F11 Partner Panel pages of the Store panel: only for a signed-in partner owner or staff member whose company exists and is
 * switched on, checked on the server (users/{uid} role + insurance_partners/{partnerId}). "partner:owner" is for the
 * company's owner only (company, documents, staff, wallet); "partner:insurance" for an insurance company (phase 2). The user and the company are given to the controller and views.
 */
class PartnerAccess
{
    public function handle(Request $request, Closure $next, $only = null)
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }
        $vu = VendorUsers::where('user_id', Auth::id())->first();
        $uid = $vu ? (string)$vu->uuid : '';
        try {
            $user = $uid !== '' ? \App\Services\RealEstateAgency::get('users/' . $uid) : null;
            $found = $user && in_array($user['role'] ?? '', Partner::ROLES, true) ? Partner::partnerOf($uid) : null;
        } catch (\Throwable $e) {
            report($e);
            abort(503);
        }
        if (!$user || !in_array($user['role'] ?? '', Partner::ROLES, true)) {
            return redirect()->route('dashboard');   // not a partner account
        }
        if (!$found) {
            // the company (or this staff account) was switched off: signed out
            Auth::logout();
            $request->session()->invalidate();
            $staffOff = ($user['role'] ?? '') === 'partner_staff' && ($user['active'] ?? true) === false;
            return redirect()->route('login')->with('re_login_error', trans($staffOff ? 'lang.pt_staff_account_off' : 'lang.pt_partner_off'));
        }
        [$ptUser, $ptPartner] = $found;
        if ($only === 'owner' && !Partner::isOwner($ptUser)) {
            return redirect()->route('partner.dashboard')->with('re_error', trans('lang.pt_owner_only'));
        }
        if ($only === 'insurance' && Partner::type($ptPartner) !== 'insurance') {   // F11 phase 2
            return redirect()->route('partner.dashboard')->with('re_error', trans('lang.pi_insurance_only'));
        }
        if ($only === 'finance' && Partner::type($ptPartner) !== 'finance') {   // F11 phase 3
            return redirect()->route('partner.dashboard')->with('re_error', trans('lang.pf_finance_only'));
        }
        $request->attributes->set('ptUser', $ptUser);
        $request->attributes->set('ptPartner', $ptPartner);
        view()->share(['ptUser' => $ptUser, 'ptPartner' => $ptPartner]);
        return $next($request);
    }
}
