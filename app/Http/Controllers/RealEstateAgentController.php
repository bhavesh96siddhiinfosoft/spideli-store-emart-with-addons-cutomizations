<?php

namespace App\Http\Controllers;

use App\Services\RealEstateAgency;
use Illuminate\Http\Request;

/**
 * Spideli Real Estate in the Store panel, part 3 (user, 9 Dec): the agency's agents. Only the agency's owner (middleware
 * "re.agency:owner") lists, adds and switches them off / on. Agents sign in with "Real estate agency" and work on the
 * agency's properties and requests (re.agency); My agency, Documents and Agents stay the owner's.
 */
class RealEstateAgentController extends Controller
{
    public function index(Request $request)
    {
        $agency = $request->attributes->get('reAgency');
        $agents = [];
        $counts = [];
        $error = null;
        try {
            $agents = RealEstateAgency::agents($agency['id']);
            foreach (RealEstateAgency::properties($agency['id']) as $p) {
                $a = (string)($p['agentId'] ?? '');
                $counts[$a] = ($counts[$a] ?? 0) + 1;
            }
        } catch (\Throwable $e) {
            report($e);
            $error = trans('lang.re_read_error');
        }
        $phone = is_array($agency['phone'] ?? null) ? $agency['phone'] : [];
        $defaultCode = (string)($phone['countryCode'] ?? '');
        return view('realestate.agents', compact('agents', 'counts', 'error', 'defaultCode'));
    }

    public function store(Request $request)
    {
        $agency = $request->attributes->get('reAgency');
        $owner = $request->attributes->get('reUser');
        $data = $request->validate([
            'firstName' => 'required|string|max:60',
            'lastName' => 'nullable|string|max:60',
            'email' => 'required|email|max:160',
            'countryCode' => ['required', 'string', 'max:6', 'regex:/^\+?[0-9]{1,4}$/'],
            'phoneNumber' => ['required', 'string', 'max:20', 'regex:/^[0-9 ]{4,20}$/'],
            'password' => 'required|string|min:8|max:64|confirmed',
        ]);
        try {
            $uid = RealEstateAgency::addAgent($agency, $owner['id'], $data);
        } catch (\Throwable $e) {
            report($e);
            return back()->withInput($request->except('password', 'password_confirmation'))->with('re_error', trans('lang.re_save_failed'));
        }
        if ($uid === 'exists') {
            return back()->withInput($request->except('password', 'password_confirmation'))->with('re_error', trans('lang.re_email_in_use'));
        }
        return redirect()->route('re.agents')->with('re_ok', trans('lang.re_agent_added', ['email' => strtolower(trim($data['email']))]));
    }

    /** Switch an agent off (cannot sign in any more) or on again. */
    public function active(Request $request, $id)
    {
        $agency = $request->attributes->get('reAgency');
        $on = $request->boolean('active');
        try {
            $u = preg_match(RealEstateAgency::ID, (string)$id) ? RealEstateAgency::get('users/' . $id) : null;
            if (!$u || ($u['role'] ?? '') !== 'agency_agent' || ($u['agencyId'] ?? '') !== $agency['id']) {
                return redirect()->route('re.agents')->with('re_error', trans('lang.re_not_found'));
            }
            RealEstateAgency::setAgentActive($agency, $id, $on);
        } catch (\Throwable $e) {
            report($e);
            return redirect()->route('re.agents')->with('re_error', trans('lang.re_save_failed'));
        }
        $name = trim(($u['firstName'] ?? '') . ' ' . ($u['lastName'] ?? ''));
        return redirect()->route('re.agents')->with('re_ok', trans($on ? 'lang.re_agent_on' : 'lang.re_agent_off', ['name' => $name]));
    }
}
