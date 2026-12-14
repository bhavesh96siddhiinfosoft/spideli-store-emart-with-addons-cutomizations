<?php

namespace App\Http\Controllers;

use App\Services\EmailVerificationGate;
use App\Services\Partner;
use App\Services\RealEstateAgency as RA;
use Illuminate\Http\Request;

/**
 * F11 Partner Panel, phase 1 (client, 9-11 Dec 2026; Option 1: in the Store panel). Sign-up of a finance, insurance or
 * project management company, its dashboard, its company details and regions, its two documents, its staff, and its wallet
 * (balances from the Finance ledger, payout accounts, withdrawal requests). The pages behind "partner" get the company from
 * the middleware; the selling (products, quotes, claims, funds, projects) comes in phases 2-4.
 */
class PartnerController extends Controller
{
    /* ------------------------------------------------------------ sign-up (public) */

    public function registerForm()
    {
        $regions = [];
        $error = null;
        try {
            $regions = Partner::regions();
        } catch (\Throwable $e) {
            report($e);
            $error = trans('lang.re_read_error');
        }
        return view('auth.register_partner', compact('regions', 'error'));
    }

    /** The browser has just made the Firebase sign-in and sends its ID token with the form. JSON. */
    public function register(Request $request)
    {
        $v = validator($request->all(), [
            'idToken' => 'required|string|max:4000',
            'type' => 'required|in:' . implode(',', Partner::TYPES),
            'name' => 'required|string|max:120',
            'legalName' => 'nullable|string|max:160',
            'registrationNumber' => 'nullable|string|max:80',
            'licenceNumber' => 'nullable|string|max:80',
            'email' => 'required|email|max:160',
            'countryCode' => ['required', 'string', 'max:6', 'regex:/^\+?[0-9]{1,4}$/'],
            'phoneNumber' => ['required', 'string', 'max:20', 'regex:/^[0-9 ]{4,20}$/'],
            'address' => 'required|string|max:300',
            'city' => 'nullable|string|max:80',
            'country' => 'nullable|string|max:80',
            'regionIds' => 'required|array|min:1|max:50',
            'regionIds.*' => ['string', 'regex:' . RA::ID],
            'firstName' => 'required|string|max:60',
            'lastName' => 'nullable|string|max:60',
            'loginEmail' => 'required|email|max:160',
            'acceptTerms' => 'accepted',
        ]);
        if ($v->fails()) {
            return response()->json(['ok' => false, 'message' => $v->errors()->first()], 422);
        }
        $in = $v->validated();
        $claims = app(EmailVerificationGate::class)->claims($in['idToken']);
        $uid = (string)($claims['sub'] ?? '');
        if ($uid === '' || strtolower((string)($claims['email'] ?? '')) !== strtolower(trim($in['loginEmail']))) {
            return response()->json(['ok' => false, 'message' => trans('lang.re_signup_token')], 403);
        }
        try {
            $regions = Partner::regions();
            if (array_diff($in['regionIds'], array_keys($regions))) {
                return response()->json(['ok' => false, 'message' => trans('lang.pt_signup_regions')], 422);
            }
            if (RA::get('users/' . $uid)) {
                return response()->json(['ok' => false, 'message' => trans('lang.re_signup_exists'), 'keep' => true], 409);
            }
            Partner::register($uid, (string)$claims['email'], $in);
        } catch (\Throwable $e) {
            report($e);
            return response()->json(['ok' => false, 'message' => trans('lang.re_save_failed')], 500);
        }
        session()->flash('re_login_ok', trans('lang.pt_signup_done'));
        return response()->json(['ok' => true, 'redirect' => route('login')]);
    }

    /* ------------------------------------------------------------ the company's pages */

    public function dashboard(Request $request)
    {
        $partner = $request->attributes->get('ptPartner');
        $error = null;
        $balances = [];
        $staffCount = 0;
        $pending = 0;
        try {
            $balances = Partner::balances($partner['id']);
            $staffCount = count(Partner::staff($partner['id']));
            foreach (Partner::withdrawals($partner['id']) as $w) {
                $pending += ($w['status'] ?? '') === 'pending' ? 1 : 0;
            }
            if (Partner::type($partner) === 'finance') {   // F11 phase 3: the work waiting
                $pf = \App\Services\PartnerFinance::class;
                $ids = array_keys($pf::funds($partner['id']));
                $fwork = [
                    'funds' => count($ids),
                    'subscriptions' => count(array_filter($pf::orders('investment_subscriptions', $ids), function ($s) { return ($s['status'] ?? '') === 'paid'; })),
                    'redemptions' => count(array_filter($pf::orders('investment_redemptions', $ids), function ($r) { return in_array($r['status'] ?? '', ['submitted', 'settling'], true); })),
                ];
            }
            if (Partner::type($partner) === 'insurance') {   // F11 phase 2: the work waiting
                $pi = \App\Services\PartnerInsurance::class;
                $ids = array_keys($pi::products($partner['id']));
                $policies = $pi::policies($ids);
                $work = [
                    'products' => count($ids),
                    'quotes' => count(array_filter($pi::quotes($ids), function ($q) use ($pi) { return in_array($q['status'] ?? '', $pi::QUOTE_OPEN, true); })),
                    'policies' => count(array_filter($policies, function ($p) use ($pi) { return in_array($p['status'] ?? '', $pi::POLICY_WORK, true); })),
                    'claims' => count(array_filter($pi::claims(array_keys($policies)), function ($c) use ($pi) { return in_array($c['status'] ?? '', $pi::CLAIM_OPEN, true); })),
                ];
            }
        } catch (\Throwable $e) {
            report($e);
            $error = trans('lang.re_read_error');
        }
        $docs = Partner::documents($partner);
        $work = $work ?? null;
        $fwork = $fwork ?? null;
        return view('partner.dashboard', compact('balances', 'staffCount', 'pending', 'docs', 'error', 'work', 'fwork'));
    }

    public function company(Request $request)
    {
        $regions = [];
        $error = null;
        try {
            $regions = Partner::regions();
        } catch (\Throwable $e) {
            report($e);
            $error = trans('lang.re_read_error');
        }
        // a region switched off since stays in the list
        foreach ((array)($request->attributes->get('ptPartner')['regionIds'] ?? []) as $rid) {
            if (is_string($rid) && !isset($regions[$rid])) {
                $regions[$rid] = $rid;
            }
        }
        return view('partner.company', compact('regions', 'error'));
    }

    public function saveCompany(Request $request)
    {
        $partner = $request->attributes->get('ptPartner');
        $request->validate([
            'name' => 'required|string|max:120',
            'legalName' => 'nullable|string|max:160',
            'registrationNumber' => 'nullable|string|max:80',
            'licenceNumber' => 'nullable|string|max:80',
            'email' => 'required|email|max:160',
            'countryCode' => ['required', 'string', 'max:6', 'regex:/^\+?[0-9]{1,4}$/'],
            'phoneNumber' => ['required', 'string', 'max:20', 'regex:/^[0-9 ]{4,20}$/'],
            'address' => 'required|string|max:300',
            'city' => 'nullable|string|max:80',
            'country' => 'nullable|string|max:80',
            'description' => 'nullable|string|max:2000',
            'regionIds' => 'required|array|min:1|max:50',
            'regionIds.*' => ['string', 'regex:' . RA::ID],
        ]);
        try {
            $allowed = array_keys(Partner::regions());
            $kept = (array)($partner['regionIds'] ?? []);   // a region switched off since may stay, not be added
            if (array_diff($request->input('regionIds'), array_merge($allowed, $kept))) {
                return back()->withInput()->with('re_error', trans('lang.pt_signup_regions'));
            }
            Partner::saveCompany($partner, $request->all());
        } catch (\Throwable $e) {
            report($e);
            return back()->withInput()->with('re_error', trans('lang.re_save_failed'));
        }
        return redirect()->route('partner.company')->with('re_ok', trans('lang.pt_company_saved'));
    }

    public function documents(Request $request)
    {
        $docs = Partner::documents($request->attributes->get('ptPartner'));
        return view('partner.documents', compact('docs'));
    }

    /** One document sent (the file is in Firebase Storage; its https link comes here). */
    public function saveDocument(Request $request, $key)
    {
        $partner = $request->attributes->get('ptPartner');
        $user = $request->attributes->get('ptUser');
        $url = (string)$request->input('url');
        if (!isset(Partner::DOCUMENTS[$key])) {
            return redirect()->route('partner.documents')->with('re_error', trans('lang.re_doc_unknown'));
        }
        if (!preg_match('#^https://firebasestorage\.googleapis\.com/#', $url) || strlen($url) > 1000) {
            return redirect()->route('partner.documents')->with('re_error', trans('lang.re_doc_bad_link'));
        }
        try {
            Partner::sendDocument($partner, (string)$key, $url, $user['id']);
        } catch (\Throwable $e) {
            report($e);
            return redirect()->route('partner.documents')->with('re_error', trans('lang.re_save_failed'));
        }
        return redirect()->route('partner.documents')->with('re_ok', trans('lang.re_doc_sent'));
    }

    public function staff(Request $request)
    {
        $partner = $request->attributes->get('ptPartner');
        $staff = [];
        $error = null;
        try {
            $staff = Partner::staff($partner['id']);
        } catch (\Throwable $e) {
            report($e);
            $error = trans('lang.re_read_error');
        }
        $defaultCode = (string)($partner['phone']['countryCode'] ?? '');
        return view('partner.staff', compact('staff', 'error', 'defaultCode'));
    }

    public function addStaff(Request $request)
    {
        $partner = $request->attributes->get('ptPartner');
        $request->validate([
            'firstName' => 'required|string|max:60',
            'lastName' => 'nullable|string|max:60',
            'email' => 'required|email|max:160',
            'countryCode' => ['required', 'string', 'max:6', 'regex:/^\+?[0-9]{1,4}$/'],
            'phoneNumber' => ['required', 'string', 'max:20', 'regex:/^[0-9 ]{4,20}$/'],
            'password' => 'required|string|min:8|max:64|confirmed',
        ]);
        try {
            $uid = Partner::addStaff($partner, $request->attributes->get('ptUser')['id'], $request->all());
        } catch (\Throwable $e) {
            report($e);
            return back()->withInput($request->except('password', 'password_confirmation'))->with('re_error', trans('lang.re_save_failed'));
        }
        if ($uid === 'exists') {
            return back()->withInput($request->except('password', 'password_confirmation'))->with('re_error', trans('lang.re_email_in_use'));
        }
        return redirect()->route('partner.staff')->with('re_ok', trans('lang.pt_staff_added'));
    }

    public function staffActive(Request $request, $uid)
    {
        $partner = $request->attributes->get('ptPartner');
        try {
            $staff = Partner::staff($partner['id']);
            if (!isset($staff[$uid])) {
                return redirect()->route('partner.staff')->with('re_error', trans('lang.re_not_found'));
            }
            $on = $request->input('active') === '1';
            Partner::setStaffActive((string)$uid, $on);
        } catch (\Throwable $e) {
            report($e);
            return redirect()->route('partner.staff')->with('re_error', trans('lang.re_save_failed'));
        }
        return redirect()->route('partner.staff')->with('re_ok', trans($on ? 'lang.pt_staff_on' : 'lang.pt_staff_off'));
    }

    public function wallet(Request $request)
    {
        $partner = $request->attributes->get('ptPartner');
        $balances = $withdrawals = [];
        $error = null;
        try {
            $balances = Partner::balances($partner['id']);
            $withdrawals = Partner::withdrawals($partner['id']);
            foreach (array_keys($balances) as $cur) {   // F11 phase 2: the wallet's movements (premiums, claims, refunds, withdrawals)
                $movements[$cur] = \App\Services\PartnerInsurance::movements($partner['id'], $cur);
            }
        } catch (\Throwable $e) {
            report($e);
            $error = trans('lang.re_read_error');
        }
        $accounts = Partner::payoutAccounts($partner);
        $saved = is_array($partner['payoutAccounts'] ?? null) ? $partner['payoutAccounts'] : [];
        $movements = $movements ?? [];
        return view('partner.wallet', compact('balances', 'withdrawals', 'accounts', 'saved', 'error', 'movements'));
    }

    public function savePayout(Request $request)
    {
        try {
            Partner::savePayoutAccounts($request->attributes->get('ptPartner'), $request->all());
        } catch (\Throwable $e) {
            report($e);
            return back()->withInput()->with('re_error', trans('lang.re_save_failed'));
        }
        return redirect()->route('partner.wallet')->with('re_ok', trans('lang.pt_payout_saved'));
    }

    public function withdraw(Request $request)
    {
        $partner = $request->attributes->get('ptPartner');
        try {
            Partner::requestWithdrawal($partner, $request->attributes->get('ptUser')['id'], (string)$request->input('currency'), $request->input('amount'),
                (string)$request->input('method'), (string)$request->input('note'));
        } catch (\DomainException $e) {
            return redirect()->route('partner.wallet')->withInput()->with('re_error', $e->getMessage());
        } catch (\Throwable $e) {
            report($e);
            return redirect()->route('partner.wallet')->withInput()->with('re_error', trans('lang.re_save_failed'));
        }
        return redirect()->route('partner.wallet')->with('re_ok', trans('lang.pt_wd_sent'));
    }
}
