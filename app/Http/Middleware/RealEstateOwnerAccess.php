<?php

namespace App\Http\Middleware;

use App\Models\VendorUsers;
use App\Services\RealEstateAgency;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Real Estate property owner pages of the Store panel (user, 9 Dec): only for a signed-in owner of the Owners module
 * with the Real Estate service (users/{uid} role driver + isOwner + serviceTypes), checked on the server. A switched-off
 * account is signed out. The owner is given to the controller and the views.
 */
class RealEstateOwnerAccess
{
    public function handle(Request $request, Closure $next)
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }
        $vu = VendorUsers::where('user_id', Auth::id())->first();
        $uid = $vu ? (string)$vu->uuid : '';
        try {
            $user = $uid !== '' && preg_match(RealEstateAgency::ID, $uid) ? RealEstateAgency::get('users/' . $uid) : null;
        } catch (\Throwable $e) {
            report($e);
            abort(503);
        }
        if (!RealEstateAgency::isPropertyOwner($user)) {
            return redirect()->route('dashboard');   // a store, an employee or an agency: not here
        }
        if (($user['active'] ?? true) === false) {
            Auth::logout();
            $request->session()->invalidate();
            return redirect()->route('login')->with('re_login_error', trans('lang.reo_account_off'));
        }
        $reOwner = $user + ['id' => $uid];
        $request->attributes->set('reOwner', $reOwner);
        view()->share(['reOwner' => $reOwner]);
        return $next($request);
    }
}
