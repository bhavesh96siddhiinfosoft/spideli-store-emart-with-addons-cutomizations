<?php

namespace App\Http\Controllers;

use App\Services\EmailVerificationGate;
use App\Services\RealEstateAgency;
use Illuminate\Http\Request;

/**
 * Spideli Real Estate agencies in the Store panel (client's answer, 8 Dec 2026: agencies and their agents sign up, sign
 * in and work here; the admin keeps Real Estate > Agencies and approves them). Part 1: sign-up, dashboard, the agency's
 * profile (with its estimate price) and its documents. The pages behind "re.agency" get the agency from the middleware.
 */
class RealEstateAgencyController extends Controller
{
    /* ------------------------------------------------------------ sign-up (public) */

    public function registerForm()
    {
        $sections = $regions = $regionCountries = [];
        $error = null;
        try {
            [$sections, $regions, $regionCountries] = RealEstateAgency::signUpLists();
        } catch (\Throwable $e) {
            report($e);
            $error = trans('lang.re_read_error');
        }
        return view('auth.register_agency', compact('sections', 'regions', 'regionCountries', 'error'));
    }

    /**
     * The browser has just made the Firebase sign-in (e-mail and password) and sends its ID token with the form: the
     * agency and its owner account are created here, together. JSON; on an error the browser removes the sign-in.
     */
    public function register(Request $request)
    {
        $v = validator($request->all(), [
            'idToken' => 'required|string|max:4000',
            'name' => 'required|string|max:120',
            'legalName' => 'nullable|string|max:160',
            'registrationNumber' => 'nullable|string|max:80',
            'licenceNumber' => 'nullable|string|max:80',
            'email' => 'required|email|max:160',
            'countryCode' => ['required', 'string', 'max:6', 'regex:/^\+?[0-9]{1,4}$/'],
            'phoneNumber' => ['required', 'string', 'max:20', 'regex:/^[0-9 ]{4,20}$/'],
            'address' => 'required|string|max:300',
            'city' => 'nullable|string|max:80',
            'zipCode' => ['nullable', 'string', 'max:20', 'regex:/^[A-Za-z0-9 \-]{1,20}$/'],
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'sectionId' => ['required', 'string', 'regex:' . RealEstateAgency::ID],
            'regionId' => ['required', 'string', 'regex:' . RealEstateAgency::ID],
            'firstName' => 'required|string|max:60',
            'lastName' => 'nullable|string|max:60',
            'loginEmail' => 'required|email|max:160',
            'acceptTerms' => 'accepted',
        ]);
        if ($v->fails()) {
            return response()->json(['ok' => false, 'message' => $v->errors()->first()], 422);
        }
        $in = $v->validated();
        $claims = app(EmailVerificationGate::class)->claims($in["idToken"]);
        $uid = (string)($claims['sub'] ?? '');
        if ($uid === '' || strtolower((string)($claims['email'] ?? '')) !== strtolower(trim($in['loginEmail']))) {
            return response()->json(['ok' => false, 'message' => trans('lang.re_signup_token')], 403);
        }
        try {
            [$sections, $regions] = RealEstateAgency::signUpLists();
            $sec = $sections[$in['sectionId']] ?? null;
            if (!$sec || !isset($regions[$in['regionId']]) || ($sec['regionIds'] && !in_array($in['regionId'], $sec['regionIds'], true))) {
                return response()->json(['ok' => false, 'message' => trans('lang.re_signup_section_region')], 422);
            }
            if (RealEstateAgency::get('users/' . $uid)) {
                return response()->json(['ok' => false, 'message' => trans('lang.re_signup_exists'), 'keep' => true], 409);
            }
            RealEstateAgency::register($uid, (string)$claims['email'], $in);
        } catch (\Throwable $e) {
            report($e);
            return response()->json(['ok' => false, 'message' => trans('lang.re_save_failed')], 500);
        }
        session()->flash('re_login_ok', trans('lang.re_signup_done'));
        return response()->json(['ok' => true, 'redirect' => route('login')]);
    }

    /* ------------------------------------------------------------ the agency's pages */

    public function dashboard(Request $request)
    {
        $agency = $request->attributes->get('reAgency');
        $error = null;
        $props = $reqs = [];
        $settings = RealEstateAgency::settings('');
        try {
            $settings = RealEstateAgency::settings((string)($agency['regionId'] ?? ''));
            $props = RealEstateAgency::properties($agency['id']);
            $reqs = RealEstateAgency::requests($agency['id']);
        } catch (\Throwable $e) {
            report($e);
            $error = trans('lang.re_read_error');
        }
        $byStatus = [];
        foreach ($props as $p) {
            $s = (string)($p['status'] ?? 'draft');
            $byStatus[$s] = ($byStatus[$s] ?? 0) + 1;
        }
        $newRequests = count(array_filter($reqs, function ($r) { return ($r['status'] ?? 'new') === 'new'; }));
        $docs = RealEstateAgency::documents($agency, $settings['agencyDocuments']);
        return view('realestate.dashboard', compact('byStatus', 'newRequests', 'docs', 'error') + ['propertyCount' => count($props), 'requestCount' => count($reqs)]);
    }

    public function profile(Request $request)
    {
        $agency = $request->attributes->get('reAgency');
        $currency = '';
        $sectionName = '';
        $regionChoices = $regionCountries = $regionPhones = [];
        try {
            $currency = RealEstateAgency::currencyOf((string)($agency['regionId'] ?? ''));
            $sec = preg_match(RealEstateAgency::ID, (string)($agency['sectionId'] ?? '')) ? RealEstateAgency::get('sections/' . $agency['sectionId']) : null;
            $sectionName = (string)($sec['name'] ?? '');
            // the agency changes its region here (user, 9 Dec); only the regions of its Real Estate section
            [$regionChoices, $regionCountries, $regionPhones] = RealEstateAgency::regionChoices((string)($agency['sectionId'] ?? ''), (string)($agency['regionId'] ?? ''));
        } catch (\Throwable $e) {
            report($e);
        }
        $bank = RealEstateAgency::bankDetails(RealEstateAgency::get('users/' . $request->attributes->get('reUser')['id']) ?: []);   // withdrawals (user, 9 Dec)
        return view('realestate.profile', compact('currency', 'sectionName', 'regionChoices', 'regionCountries', 'regionPhones', 'bank'));
    }

    public function saveProfile(Request $request)
    {
        $agency = $request->attributes->get('reAgency');
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'legalName' => 'nullable|string|max:160',
            'registrationNumber' => 'nullable|string|max:80',
            'licenceNumber' => 'nullable|string|max:80',
            'description' => 'nullable|string|max:2000',
            'logo' => ['nullable', 'string', 'max:1000', 'regex:#^https://#i'],
            'email' => 'required|email|max:160',
            'countryCode' => ['required', 'string', 'max:6', 'regex:/^\+?[0-9]{1,4}$/'],
            'phoneNumber' => ['required', 'string', 'max:20', 'regex:/^[0-9 ]{4,20}$/'],
            'address' => 'required|string|max:300',
            'city' => 'nullable|string|max:80',
            'zipCode' => ['nullable', 'string', 'max:20', 'regex:/^[A-Za-z0-9 \-]{1,20}$/'],
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'estimatePrice' => 'nullable|numeric|min:0|max:1000000000',
            'managementFee' => 'nullable|numeric|min:0|max:100',   // RE4 (client, 10 Dec, D14): % of the rent for managing an owner's property
            'regionId' => ['required', 'string', 'regex:' . RealEstateAgency::ID],
            'bank.holderName' => 'nullable|string|max:120',
            'bank.bankName' => 'nullable|string|max:120',
            'bank.branchName' => 'nullable|string|max:120',
            'bank.accountNumber' => ['nullable', 'string', 'max:40', 'regex:/^[A-Za-z0-9 \-]{1,40}$/'],
            'bank.otherDetails' => 'nullable|string|max:300',
        ]);
        $note = null;
        try {
            [$regionChoices] = RealEstateAgency::regionChoices((string)($agency['sectionId'] ?? ''), (string)($agency['regionId'] ?? ''));
            if (!isset($regionChoices[$data['regionId']])) {
                return back()->withInput()->with('re_error', trans('lang.re_signup_section_region'));
            }
            $oldCurrency = RealEstateAgency::currencyOf((string)($agency['regionId'] ?? ''));
            $currency = $data['regionId'] === (string)($agency['regionId'] ?? '') ? $oldCurrency : RealEstateAgency::currencyOf($data['regionId']);
            $cc = '+' . ltrim($data['countryCode'], '+');
            $price = ($data['estimatePrice'] ?? '') === '' || $data['estimatePrice'] === null ? null : RealEstateAgency::money($data['estimatePrice'], $currency);
            if ($currency !== $oldCurrency && $price !== null) {
                $price = null;   // the price was typed in the old region's currency: the agency sets it again
                $note = trans('lang.re_region_price_reset', ['currency' => $currency]);
            }
            $writes = [['path' => 're_agencies/' . $agency['id'], 'mode' => 'update', 'fields' => [
                'name' => trim($data['name']), 'legalName' => trim((string)($data['legalName'] ?? '')),
                'registrationNumber' => trim((string)($data['registrationNumber'] ?? '')), 'licenceNumber' => trim((string)($data['licenceNumber'] ?? '')),
                'description' => trim((string)($data['description'] ?? '')), 'logo' => (string)($data['logo'] ?? ''),
                'email' => strtolower(trim($data['email'])), 'phone' => ['countryCode' => $cc, 'phoneNumber' => preg_replace('/\s+/', '', $data['phoneNumber'])],
                'address' => trim($data['address']), 'city' => trim((string)($data['city'] ?? '')),
                'zipCode' => trim((string)($data['zipCode'] ?? '')),
                // the place chosen in Google's suggestions; an address typed without choosing keeps the old one only if unchanged
                'location' => RealEstateAgency::location($data) ?? (trim($data['address']) === trim((string)($agency['address'] ?? '')) ? ($agency['location'] ?? null) : null),
                // the price of an estimate (client, 8 Dec: paid; user: each agency sets its own); empty = no estimates
                'estimatePrice' => $price !== null && $price > 0 ? $price : null,
                'managementFee' => is_numeric($data['managementFee'] ?? null) ? round((float)$data['managementFee'], 2) : null,
                'regionId' => $data['regionId'],
                'updatedAt' => true,
            ]]];
            // the owner's account: the agency's region (written at sign-up) and the bank details for withdrawals (user, 9 Dec),
            // in users.userBankDetails as for stores and owners
            $ownerFields = ['userBankDetails' => RealEstateAgency::bankDetails(['userBankDetails' => (array)($data['bank'] ?? [])])];
            if ($data['regionId'] !== (string)($agency['regionId'] ?? '')) {
                $ownerFields['regionId'] = $data['regionId'];
            }
            $writes[] = ['path' => 'users/' . $request->attributes->get('reUser')['id'], 'mode' => 'update', 'fields' => $ownerFields];
            RealEstateAgency::commit($writes);
        } catch (\Throwable $e) {
            report($e);
            return back()->withInput()->with('re_error', trans('lang.re_save_failed'));
        }
        return redirect()->route('re.profile')->with('re_ok', trans('lang.re_profile_saved') . ($note ? ' ' . $note : ''));
    }

    public function documents(Request $request)
    {
        $agency = $request->attributes->get('reAgency');
        $error = null;
        $docs = ['rows' => [], 'complete' => false];
        try {
            $docs = RealEstateAgency::documents($agency, RealEstateAgency::settings((string)($agency['regionId'] ?? ''))['agencyDocuments']);
        } catch (\Throwable $e) {
            report($e);
            $error = trans('lang.re_read_error');
        }
        return view('realestate.documents', compact('docs', 'error'));
    }

    /** One document sent (the file is in Firebase Storage; its https link comes here). */
    public function saveDocument(Request $request, $key)
    {
        $agency = $request->attributes->get('reAgency');
        $user = $request->attributes->get('reUser');
        $url = (string)$request->input('url');
        if (!preg_match('#^https://firebasestorage\.googleapis\.com/#', $url) || strlen($url) > 1000) {
            return redirect()->route('re.documents')->with('re_error', trans('lang.re_doc_bad_link'));
        }
        try {
            $asked = array_column(RealEstateAgency::settings((string)($agency['regionId'] ?? ''))['agencyDocuments'], 'name', 'key');
            if (!isset($asked[$key])) {
                return redirect()->route('re.documents')->with('re_error', trans('lang.re_doc_unknown'));
            }
            RealEstateAgency::sendDocument($agency, (string)$key, $asked[$key], $url, $user['id']);
        } catch (\Throwable $e) {
            report($e);
            return redirect()->route('re.documents')->with('re_error', trans('lang.re_save_failed'));
        }
        return redirect()->route('re.documents')->with('re_ok', trans('lang.re_doc_sent'));
    }
    /**
     * The agency's wallet (owner only; the paid estimate, user 9 Dec): the balance of the agency owner's Spideli wallet
     * (users.wallet_amount, where the agency's share of each answered estimate goes) and its lines (wallet, user_id).
     * Withdrawals come in a later step.
     */
    public function wallet(Request $request)
    {
        $agency = $request->attributes->get('reAgency');
        $user = $request->attributes->get('reUser');
        $balance = 0.0;
        $lines = [];
        $currency = '';
        $error = null;
        try {
            $u = RealEstateAgency::get('users/' . $user['id']) ?: [];
            $balance = is_numeric($u['wallet_amount'] ?? null) ? (float)$u['wallet_amount'] : 0.0;
            $lines = RealEstateAgency::query('wallet', ['user_id' => (string)$user['id']], 500);
            uasort($lines, function ($a, $b) { return RealEstateAgency::ts($b['date'] ?? null) <=> RealEstateAgency::ts($a['date'] ?? null); });
            $currency = RealEstateAgency::currencyOf((string)($agency['regionId'] ?? ''));
            // withdrawals (user, 9 Dec): the ways to be paid, the region's minimum, the requests
            $methods = RealEstateAgency::withdrawMethods($user['id'], $u);
            $minimum = RealEstateAgency::settings((string)($agency['regionId'] ?? ''))['minWithdrawal'];
            $withdrawals = RealEstateAgency::withdrawals($agency['id']);
        } catch (\Throwable $e) {
            report($e);
            $error = trans('lang.re_read_error');
        }
        $methods = $methods ?? [];
        $minimum = $minimum ?? null;
        $withdrawals = $withdrawals ?? [];
        return view('realestate.wallet', compact('balance', 'lines', 'currency', 'error', 'methods', 'minimum', 'withdrawals'));
    }

    /** The agency's owner asks to withdraw money from the wallet (the amount leaves it now; the admin pays or rejects). */
    public function withdraw(Request $request)
    {
        $agency = $request->attributes->get('reAgency');
        $user = $request->attributes->get('reUser');
        try {
            RealEstateAgency::requestWithdrawal($agency, $user['id'], $request->input('amount'), (string)$request->input('method'), (string)$request->input('note'));
        } catch (\RuntimeException $e) {
            return redirect()->route('re.wallet')->withInput()->with('re_error', $e->getMessage());
        } catch (\Throwable $e) {
            report($e);
            return redirect()->route('re.wallet')->withInput()->with('re_error', trans('lang.re_save_failed'));
        }
        return redirect()->route('re.wallet')->with('re_ok', trans('lang.re_wd_sent'));
    }
}
