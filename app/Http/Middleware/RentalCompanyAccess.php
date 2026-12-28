<?php

namespace App\Http\Middleware;

use App\Models\VendorUsers;
use App\Services\Rental;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Car Rental pages of the Store panel (client's point 79, R2): only for a signed-in rental company owner or staff member
 * whose company exists and is switched on, checked on the server (users/{uid} role + rental_companies/{companyId}).
 * "rental:owner" is for the company's owner only. The user and the company are given to the controller and the views.
 */
class RentalCompanyAccess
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
            $found = $user && in_array($user['role'] ?? '', Rental::ROLES, true) ? Rental::companyOf($uid) : null;
        } catch (\Throwable $e) {
            report($e);
            abort(503);
        }
        if (!$user || !in_array($user['role'] ?? '', Rental::ROLES, true)) {
            return redirect()->route('dashboard');   // not a rental company account
        }
        if (!$found) {
            // the company (or this operator) was switched off: signed out
            Auth::logout();
            $request->session()->invalidate();
            $staffOff = ($user['role'] ?? '') === 'rental_staff' && ($user['active'] ?? true) === false;
            return redirect()->route('login')->with('re_login_error', trans($staffOff ? 'lang.rms_staff_account_off' : 'lang.rms_company_off'));
        }
        [$rmUser, $rmCompany] = $found;
        if ($only === 'owner' && !Rental::isOwner($rmUser)) {
            return redirect()->route('rm.dashboard')->with('re_error', trans('lang.rms_owner_only'));
        }
        $request->attributes->set('rmUser', $rmUser);
        $request->attributes->set('rmCompany', $rmCompany);
        view()->share(['rmUser' => $rmUser, 'rmCompany' => $rmCompany]);
        return $next($request);
    }
}
