<?php

namespace App\Http\Middleware;

use App\Models\VendorUsers;
use App\Services\Travel;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Spideli Travel pages of the Store panel (client's answers 22 Dec): only for a signed-in transport company owner or
 * operator whose company exists and is switched on, checked on the server (users/{uid} role + tr_companies/{companyId}).
 * "travel:owner" is for the company's owner only. The user and the company are given to the controller and the views.
 */
class TravelCompanyAccess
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
            $found = $user && in_array($user['role'] ?? '', Travel::ROLES, true) ? Travel::companyOf($uid) : null;
        } catch (\Throwable $e) {
            report($e);
            abort(503);
        }
        if (!$user || !in_array($user['role'] ?? '', Travel::ROLES, true)) {
            return redirect()->route('dashboard');   // not a transport company account
        }
        if (!$found) {
            // the company (or this operator) was switched off: signed out
            Auth::logout();
            $request->session()->invalidate();
            $opOff = ($user['role'] ?? '') === 'transport_operator' && ($user['active'] ?? true) === false;
            return redirect()->route('login')->with('re_login_error', trans($opOff ? 'lang.trs_operator_account_off' : 'lang.trs_company_off'));
        }
        [$trUser, $trCompany] = $found;
        if ($only === 'owner' && !Travel::isOwner($trUser)) {
            return redirect()->route('tr.dashboard')->with('re_error', trans('lang.trs_owner_only'));
        }
        $request->attributes->set('trUser', $trUser);
        $request->attributes->set('trCompany', $trCompany);
        view()->share(['trUser' => $trUser, 'trCompany' => $trCompany]);
        return $next($request);
    }
}
