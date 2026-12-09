<?php

namespace App\Http\Middleware;

use App\Models\VendorUsers;
use App\Services\RealEstateAgency;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Real Estate agency pages of the Store panel (client, 8 Dec): only for a signed-in agency owner or agent whose agency
 * exists and is switched on, checked on the server (users/{uid} role + re_agencies/{agencyId}). "re.agency:owner" is
 * for the owner only (profile, documents, agents). The agency and the user are given to the controller and the views.
 */
class RealEstateAgencyAccess
{
    public function handle(Request $request, Closure $next, $only = null)
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }
        $vu = VendorUsers::where('user_id', Auth::id())->first();
        $uid = $vu ? (string)$vu->uuid : '';
        try {
            $user = $uid !== '' ? RealEstateAgency::get('users/' . $uid) : null;
            $found = $user && in_array($user['role'] ?? '', RealEstateAgency::ROLES, true) ? RealEstateAgency::agencyOf($uid) : null;
        } catch (\Throwable $e) {
            report($e);
            abort(503);
        }
        if (!$user || !in_array($user['role'] ?? '', RealEstateAgency::ROLES, true)) {
            return redirect()->route('dashboard');   // a store owner or employee: not here
        }
        if (!$found) {
            // the agency (or the account) was switched off by the admin: signed out
            Auth::logout();
            $request->session()->invalidate();
            // an agent switched off by the agency's owner (part 3) gets its own message
            $agentOff = ($user['role'] ?? '') === 'agency_agent' && ($user['active'] ?? true) === false;
            return redirect()->route('login')->with('re_login_error', trans($agentOff ? 'lang.re_agent_account_off' : 'lang.re_agency_off'));
        }
        [$reUser, $reAgency] = $found;
        if ($only === 'owner' && !RealEstateAgency::isOwner($reUser)) {
            return redirect()->route('re.dashboard')->with('re_error', trans('lang.re_owner_only'));
        }
        $request->attributes->set('reUser', $reUser);
        $request->attributes->set('reAgency', $reAgency);
        view()->share(['reUser' => $reUser, 'reAgency' => $reAgency]);
        return $next($request);
    }
}
