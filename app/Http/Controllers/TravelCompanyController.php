<?php

namespace App\Http\Controllers;

use App\Services\EmailVerificationGate;
use App\Services\RealEstateAgency as RA;
use App\Services\Travel;
use Illuminate\Http\Request;

/**
 * Spideli Travel in the Store panel (client's answers 22 Dec 2026; docs/TRAVEL-PLAN.md T1-T18): transport companies sign up
 * here (or the admin adds them), send their documents and wait for the admin's approval. The owner keeps the company,
 * its fees and validity, its operators, routes, wallet and reports; the owner and the operators sell at the counter,
 * board passengers and look after the departures and bookings. The pages behind "travel" get the company from the middleware.
 */
class TravelCompanyController extends Controller
{
    private static function now()
    {
        return new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
    }

    private static function back($route, $params, $msg, $ok = true)
    {
        return redirect()->route($route, $params)->with($ok ? 're_ok' : 're_error', $msg);
    }

    /* ------------------------------------------------------------ sign-up (public) */

    public function registerForm()
    {
        $sections = $regions = $regionCountries = [];
        $error = null;
        try {
            [$sections, $regions, $regionCountries] = Travel::signUpLists();
        } catch (\Throwable $e) {
            report($e);
            $error = trans('lang.re_read_error');
        }
        return view('auth.register_travel', compact('sections', 'regions', 'regionCountries', 'error'));
    }

    /** The browser has made the Firebase sign-in; its ID token comes with the form and the company is created here. JSON. */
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
            'sectionId' => ['required', 'string', 'regex:' . RA::ID],
            'regionId' => ['required', 'string', 'regex:' . RA::ID],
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
            [$sections, $regions] = Travel::signUpLists();
            $sec = $sections[$in['sectionId']] ?? null;
            if (!$sec || !isset($regions[$in['regionId']]) || ($sec['regionIds'] && !in_array($in['regionId'], $sec['regionIds'], true))) {
                return response()->json(['ok' => false, 'message' => trans('lang.re_signup_section_region')], 422);
            }
            if (RA::get('users/' . $uid)) {
                return response()->json(['ok' => false, 'message' => trans('lang.re_signup_exists'), 'keep' => true], 409);
            }
            Travel::register($uid, (string)$claims['email'], $in);
        } catch (\Throwable $e) {
            report($e);
            return response()->json(['ok' => false, 'message' => trans('lang.re_save_failed')], 500);
        }
        session()->flash('re_login_ok', trans('lang.trs_signup_done'));
        return response()->json(['ok' => true, 'redirect' => route('login')]);
    }

    /* ------------------------------------------------------------ dashboard */

    public function dashboard(Request $request)
    {
        $company = $request->attributes->get('trCompany');
        $now = self::now();
        $error = null;
        $today = $next = [];
        $c = ['routes' => 0, 'departures' => 0, 'seatsToday' => 0, 'soldToday' => 0, 'ticketsMonth' => 0, 'counterMonth' => 0, 'onlineMonth' => 0, 'toBoard' => 0];
        $docs = ['rows' => [], 'complete' => false];
        $balance = null;
        $currency = '';
        try {
            $s = Travel::settings((string)($company['regionId'] ?? ''));
            $docs = Travel::documents($company);   // Document Management, type "travel" (user, 22 Dec)
            $currency = RA::currencyOf((string)($company['regionId'] ?? ''));
            $c['routes'] = count(array_filter(Travel::routes($company['id']), function ($r) { return ($r['active'] ?? false) === true; }));
            $zone = new \DateTimeZone($s['zone']);
            $dayStart = $now->setTimezone($zone)->setTime(0, 0)->setTimezone(new \DateTimeZone('UTC'));
            $dayEnd = $dayStart->modify('+1 day');
            foreach (Travel::departures($company['id'], $dayStart, $now->modify('+7 days')) as $id => $d) {
                if (($d['status'] ?? '') !== 'scheduled' && ($d['status'] ?? '') !== 'departed') {
                    continue;
                }
                if ($d['departAt'] < $dayEnd) {
                    $today[$id] = $d;
                    $c['seatsToday'] += array_sum(array_map(function ($x) { return (int)($x['seats'] ?? 0); }, (array)($d['classes'] ?? [])));
                    $c['soldToday'] += Travel::soldOn($d);
                }
                if ($d['departAt'] > $now && ($d['status'] ?? '') === 'scheduled') {
                    $c['departures']++;
                    if (count($next) < 10) {
                        $next[$id] = $d;
                    }
                }
            }
            $monthStart = $now->setTimezone($zone)->modify('first day of this month')->setTime(0, 0)->setTimezone(new \DateTimeZone('UTC'));
            foreach (Travel::bookings($company['id']) as $b) {
                if (Travel::state($b) === 'booked' && isset($today[(string)($b['departureId'] ?? '')])) {
                    $c['toBoard'] += count((array)($b['passengers'] ?? []));
                }
                if (($b['createdAt'] ?? null) instanceof \DateTimeInterface && $b['createdAt'] >= $monthStart) {
                    $c['ticketsMonth']++;
                    $c[($b['channel'] ?? '') === 'counter' ? 'counterMonth' : 'onlineMonth']++;
                }
            }
            if (Travel::isOwner($request->attributes->get('trUser'))) {
                $u = RA::get('users/' . $request->attributes->get('trUser')['id']) ?: [];
                $balance = is_numeric($u['wallet_amount'] ?? null) ? (float)$u['wallet_amount'] : 0.0;
            }
        } catch (\Throwable $e) {
            report($e);
            $error = trans('lang.re_read_error');
        }
        return view('travel.dashboard', compact('c', 'today', 'next', 'docs', 'balance', 'currency', 'error'));
    }

    /* ------------------------------------------------------------ company, documents (owner) */

    public function company(Request $request)
    {
        $company = $request->attributes->get('trCompany');
        $currency = $sectionName = $regionName = '';
        $settings = Travel::clean([]);
        try {
            $currency = RA::currencyOf((string)($company['regionId'] ?? ''));
            $sec = preg_match(RA::ID, (string)($company['sectionId'] ?? '')) ? RA::get('sections/' . $company['sectionId']) : null;
            $sectionName = (string)($sec['name'] ?? '');
            $reg = preg_match(RA::ID, (string)($company['regionId'] ?? '')) ? RA::get('regions/' . $company['regionId']) : null;
            $regionName = (string)($reg['name'] ?? '');
            $settings = Travel::settings((string)($company['regionId'] ?? ''));
        } catch (\Throwable $e) {
            report($e);
        }
        $bank = RA::bankDetails(RA::get('users/' . $request->attributes->get('trUser')['id']) ?: []);
        return view('travel.company', compact('currency', 'sectionName', 'regionName', 'settings', 'bank'));
    }

    public function saveCompany(Request $request)
    {
        $company = $request->attributes->get('trCompany');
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
            'rebookingFeeType' => 'nullable|in:percentage,fixed',
            'rebookingFeeValue' => 'nullable|numeric|min:0|max:100000000',
            'rescheduleFeeType' => 'nullable|in:percentage,fixed',
            'rescheduleFeeValue' => 'nullable|numeric|min:0|max:100000000',
            'validityDays' => 'nullable|integer|min:1|max:730',
            'bank.holderName' => 'nullable|string|max:120',
            'bank.bankName' => 'nullable|string|max:120',
            'bank.branchName' => 'nullable|string|max:120',
            'bank.accountNumber' => ['nullable', 'string', 'max:40', 'regex:/^[A-Za-z0-9 \-]{1,40}$/'],
            'bank.otherDetails' => 'nullable|string|max:300',
        ]);
        foreach (['rebookingFee', 'rescheduleFee'] as $k) {
            if (($data[$k . 'Type'] ?? null) === 'percentage' && (float)($data[$k . 'Value'] ?? 0) > 100) {
                throw \Illuminate\Validation\ValidationException::withMessages([$k . 'Value' => trans('lang.trs_percent_max')]);
            }
        }
        try {
            Travel::saveCompany($company, $request->attributes->get('trUser')['id'], $data + ['bank' => (array)$request->input('bank', [])]);
        } catch (\Throwable $e) {
            report($e);
            return back()->withInput()->with('re_error', trans('lang.re_save_failed'));
        }
        return self::back('tr.company', [], trans('lang.trs_company_saved'));
    }

    public function documents(Request $request)
    {
        $company = $request->attributes->get('trCompany');
        $error = null;
        $docs = ['rows' => [], 'complete' => false];
        try {
            $docs = Travel::documents($company);
        } catch (\Throwable $e) {
            report($e);
            $error = trans('lang.re_read_error');
        }
        return view('travel.documents', compact('docs', 'error'));
    }

    /** One document sent: its images are in Firebase Storage, their https links come here (front and / or back). */
    public function saveDocument(Request $request, $docId)
    {
        $company = $request->attributes->get('trCompany');
        $front = (string)$request->input('frontImage', '');
        $back = (string)$request->input('backImage', '');
        foreach ([$front, $back] as $url) {
            if ($url !== '' && (!preg_match('#^https://firebasestorage\.googleapis\.com/#', $url) || strlen($url) > 1000)) {
                return self::back('tr.documents', [], trans('lang.re_doc_bad_link'), false);
            }
        }
        try {
            $doc = Travel::documentsAsked()[$docId] ?? null;
            if (!$doc) {
                return self::back('tr.documents', [], trans('lang.re_doc_unknown'), false);
            }
            if (($front === '' || !$doc['frontSide']) && ($back === '' || !$doc['backSide'])) {
                return self::back('tr.documents', [], trans('lang.re_doc_bad_link'), false);
            }
            Travel::sendDocument($company, (string)$docId, $doc['frontSide'] ? $front : '', $doc['backSide'] ? $back : '', $request->attributes->get('trUser')['id']);
        } catch (\Throwable $e) {
            report($e);
            return self::back('tr.documents', [], trans('lang.re_save_failed'), false);
        }
        return self::back('tr.documents', [], trans('lang.re_doc_sent'));
    }

    /* ------------------------------------------------------------ operators (owner) */

    public function operators(Request $request)
    {
        $company = $request->attributes->get('trCompany');
        $error = null;
        $operators = [];
        try {
            $operators = Travel::operators($company['id']);
        } catch (\Throwable $e) {
            report($e);
            $error = trans('lang.re_read_error');
        }
        return view('travel.operators', compact('operators', 'error'));
    }

    /** The page to add an operator, or to change one (user, 22 Dec): the phone code is the region's, with its flag. */
    public function operatorForm(Request $request, $id = null)
    {
        $company = $request->attributes->get('trCompany');
        $operator = null;
        if ($id !== null) {
            $operator = Travel::operators($company['id'])[$id] ?? null;
            if (!$operator) {
                return self::back('tr.operators', [], trans('lang.trs_not_found'), false);
            }
            $operator['id'] = (string)$id;
        }
        $phone = Travel::regionPhone($company);
        return view('travel.operator_form', compact('operator', 'phone'));
    }

    private static function operatorRules($new)
    {
        return [
            'firstName' => 'required|string|max:60',
            'lastName' => 'nullable|string|max:60',
            'email' => 'required|email|max:160',
            'phoneNumber' => ['required', 'string', 'max:20', 'regex:/^[0-9 ]{4,20}$/'],
            'password' => ($new ? 'required' : 'nullable') . '|string|min:8|max:64|confirmed',
        ];
    }

    public function addOperator(Request $request)
    {
        $company = $request->attributes->get('trCompany');
        $data = $request->validate(self::operatorRules(true));
        $data['countryCode'] = Travel::regionPhone($company)['code'];
        try {
            $uid = Travel::addOperator($company, $request->attributes->get('trUser')['id'], $data);
        } catch (\Throwable $e) {
            report($e);
            return back()->withInput($request->except('password', 'password_confirmation'))->with('re_error', trans('lang.re_save_failed'));
        }
        if ($uid === 'exists') {
            return back()->withInput($request->except('password', 'password_confirmation'))->with('re_error', trans('lang.re_email_in_use'));
        }
        return self::back('tr.operators', [], trans('lang.trs_operator_added'));
    }

    public function updateOperator(Request $request, $id)
    {
        $company = $request->attributes->get('trCompany');
        $op = Travel::operators($company['id'])[$id] ?? null;
        if (!$op) {
            return self::back('tr.operators', [], trans('lang.trs_not_found'), false);
        }
        $data = $request->validate(self::operatorRules(false));
        try {
            $r = Travel::updateOperator((string)$id, $op, $data, Travel::regionPhone($company)['code']);
        } catch (\Throwable $e) {
            report($e);
            return back()->withInput($request->except('password', 'password_confirmation'))->with('re_error', trans('lang.re_save_failed'));
        }
        if ($r === 'exists') {
            return back()->withInput($request->except('password', 'password_confirmation'))->with('re_error', trans('lang.re_email_in_use'));
        }
        return self::back('tr.operators', [], trans('lang.trs_operator_saved'));
    }

    /** Deletes one operator or the ticked ones (ids[]): only the company's own operators. */
    public function deleteOperators(Request $request)
    {
        $company = $request->attributes->get('trCompany');
        $ids = array_values(array_filter(array_map('strval', (array)$request->input('ids', [])), function ($i) { return preg_match(RA::ID, $i); }));
        if (!$ids) {
            return self::back('tr.operators', [], trans('lang.trs_select_one'), false);
        }
        $mine = Travel::operators($company['id']);
        $done = 0;
        foreach (array_slice(array_unique($ids), 0, 100) as $uid) {
            if (!isset($mine[$uid])) {
                continue;
            }
            try {
                Travel::deleteOperator($uid);
                $done++;
            } catch (\Throwable $e) {
                report($e);
            }
        }
        return self::back('tr.operators', [], trans('lang.trs_operators_deleted', ['n' => $done]), $done > 0);
    }

    public function operatorActive(Request $request, $id)
    {
        $company = $request->attributes->get('trCompany');
        $op = Travel::operators($company['id'])[$id] ?? null;
        if (!$op) {
            return self::back('tr.operators', [], trans('lang.trs_not_found'), false);
        }
        $on = $request->input('active') === '1';
        try {
            Travel::setOperatorActive((string)$id, $on);
        } catch (\Throwable $e) {
            report($e);
            return self::back('tr.operators', [], trans('lang.re_save_failed'), false);
        }
        return self::back('tr.operators', [], trans($on ? 'lang.trs_operator_on' : 'lang.trs_operator_off'));
    }

    /* ------------------------------------------------------------ routes (owner) */

    public function routes(Request $request)
    {
        $company = $request->attributes->get('trCompany');
        $error = null;
        $routes = [];
        $currency = '';
        try {
            $routes = Travel::routes($company['id']);
            $currency = RA::currencyOf((string)($company['regionId'] ?? ''));
        } catch (\Throwable $e) {
            report($e);
            $error = trans('lang.re_read_error');
        }
        return view('travel.routes.index', compact('routes', 'currency', 'error'));
    }

    public function routeForm(Request $request, $id = null)
    {
        $company = $request->attributes->get('trCompany');
        $route = $id !== null ? Travel::route($company['id'], (string)$id) : null;
        if ($id !== null && !$route) {
            return self::back('tr.routes', [], trans('lang.trs_not_found'), false);
        }
        $currency = RA::currencyOf((string)($company['regionId'] ?? ''));
        $countryIso = Travel::regionPhone($company)['iso'];
        return view('travel.routes.form', compact('route', 'currency', 'countryIso'));
    }

    public function routeSave(Request $request, $id = null)
    {
        $company = $request->attributes->get('trCompany');
        if ($id !== null && !Travel::route($company['id'], (string)$id)) {
            return self::back('tr.routes', [], trans('lang.trs_not_found'), false);
        }
        $currency = RA::currencyOf((string)($company['regionId'] ?? ''));
        [$fields, $err] = Travel::routeFields($request->all(), $currency);
        if ($err !== '') {
            return back()->withInput()->with('re_error', $err);
        }
        try {
            $rid = Travel::saveRoute($company, $id !== null ? (string)$id : null, $fields, self::now());
        } catch (\Throwable $e) {
            report($e);
            return back()->withInput()->with('re_error', trans('lang.re_save_failed'));
        }
        $msg = trans('lang.trs_route_saved') . (Travel::approved($company) ? '' : ' ' . trans('lang.trs_route_saved_pending'));
        return self::back('tr.routes', [], $msg);
    }

    /** Puts a route on sale / off sale from the list (its departures follow, as when the form is saved). */
    public function routeActive(Request $request, $id)
    {
        $company = $request->attributes->get('trCompany');
        $route = Travel::route($company['id'], (string)$id);
        if (!$route) {
            return self::back('tr.routes', [], trans('lang.trs_not_found'), false);
        }
        $on = $request->input('active') === '1';
        try {
            Travel::saveRoute($company, (string)$id, ['active' => $on] + Travel::routeOwnFields($route), self::now());
        } catch (\Throwable $e) {
            report($e);
            return self::back('tr.routes', [], trans('lang.re_save_failed'), false);
        }
        return self::back('tr.routes', [], trans($on ? 'lang.trs_route_now_on' : 'lang.trs_route_now_off'));
    }

    /** Deletes one route or the ticked ones (ids[]); a route with tickets still to honour is kept (switch it off instead). */
    public function deleteRoutes(Request $request)
    {
        $company = $request->attributes->get('trCompany');
        $ids = array_values(array_unique(array_filter(array_map('strval', (array)$request->input('ids', [])), function ($i) { return preg_match(RA::ID, $i); })));
        if (!$ids) {
            return self::back('tr.routes', [], trans('lang.trs_select_one'), false);
        }
        $done = 0;
        $kept = [];
        $now = self::now();
        foreach (array_slice($ids, 0, 100) as $rid) {
            $route = Travel::route($company['id'], $rid);
            if (!$route) {
                continue;
            }
            try {
                $r = Travel::deleteRoute($company, $rid, $route, $now);
            } catch (\Throwable $e) {
                report($e);
                $r = false;
            }
            if ($r === true) {
                $done++;
            } else {
                $kept[] = Travel::place($route['from'] ?? []) . ' → ' . Travel::place($route['to'] ?? []) . (is_int($r) ? ' (' . trans('lang.trs_n_tickets_left', ['n' => $r]) . ')' : '');
            }
        }
        if ($kept) {
            $msg = ($done ? trans('lang.trs_routes_deleted', ['n' => $done]) . ' ' : '') . trans('lang.trs_routes_kept', ['list' => implode('; ', $kept)]);
            return self::back('tr.routes', [], $msg, false);
        }
        return self::back('tr.routes', [], trans('lang.trs_routes_deleted', ['n' => $done]), $done > 0);
    }

    /* ------------------------------------------------------------ departures */

    private static function range(Request $request, $zone, $defaultDays)
    {
        $tz = new \DateTimeZone($zone);
        $a = \DateTimeImmutable::createFromFormat('!Y-m-d', (string)$request->query('from', ''), $tz);
        $b = \DateTimeImmutable::createFromFormat('!Y-m-d', (string)$request->query('to', ''), $tz);
        if (!$a || !$b) {
            $a = self::now()->setTimezone($tz)->setTime(0, 0);
            $b = $a->modify('+' . $defaultDays . ' days');
        }
        if ($a > $b) {
            [$a, $b] = [$b, $a];
        }
        return [$a, $b->setTime(23, 59, 59)];
    }

    public function departures(Request $request)
    {
        $company = $request->attributes->get('trCompany');
        $s = Travel::settings((string)($company['regionId'] ?? ''));
        [$from, $to] = self::range($request, $s['zone'], 6);
        $status = in_array($request->query('status'), ['scheduled', 'cancelled', 'departed'], true) ? $request->query('status') : '';
        $route = is_string($request->query('route')) && preg_match(RA::ID, $request->query('route')) ? $request->query('route') : '';
        $rows = [];
        $routes = [];
        $error = null;
        try {
            $routes = Travel::routes($company['id']);
            $rows = array_filter(Travel::departures($company['id'], $from, $to), function ($d) use ($status, $route) {
                return ($status === '' || ($d['status'] ?? '') === $status) && ($route === '' || ($d['routeId'] ?? '') === $route);
            });
        } catch (\Throwable $e) {
            report($e);
            $error = trans('lang.re_read_error');
        }
        return view('travel.departures.index', ['rows' => $rows, 'status' => $status, 'route' => $route, 'routes' => $routes, 'from' => $from->format('Y-m-d'), 'to' => $to->format('Y-m-d'), 'zone' => $s['zone'], 'error' => $error]);
    }

    public function departure(Request $request, $id)
    {
        $company = $request->attributes->get('trCompany');
        $dep = Travel::departure($company['id'], (string)$id);
        if (!$dep) {
            return self::back('tr.departures', [], trans('lang.trs_not_found'), false);
        }
        $manifest = Travel::manifest($company['id'], (string)$id);
        return view('travel.departures.show', compact('dep', 'manifest'));
    }

    public function cancelDeparture(Request $request, $id)
    {
        $company = $request->attributes->get('trCompany');
        try {
            $n = Travel::cancelDeparture($company, $request->attributes->get('trUser'), (string)$id, $request->input('reason'), self::now());
        } catch (\DomainException $e) {
            return self::back('tr.departures.show', [$id], $e->getMessage(), false);
        } catch (\Throwable $e) {
            report($e);
            return self::back('tr.departures.show', [$id], trans('lang.re_save_failed'), false);
        }
        return self::back('tr.departures.show', [$id], trans('lang.trs_departure_cancelled_done', ['online' => $n['online'], 'counter' => $n['counter']]));
    }

    /* ------------------------------------------------------------ bookings, counter sales, boarding */

    public function bookings(Request $request)
    {
        $company = $request->attributes->get('trCompany');
        $f = ['status' => in_array($request->query('status'), Travel::BOOKING_STATUSES, true) ? $request->query('status') : '',
            'channel' => in_array($request->query('channel'), ['app', 'website', 'counter'], true) ? $request->query('channel') : '',
            'q' => mb_substr(trim((string)$request->query('q', '')), 0, 60)];
        $rows = [];
        $error = null;
        try {
            $q = mb_strtolower($f['q']);
            foreach (Travel::bookings($company['id']) as $code => $b) {
                if (($f['status'] !== '' && Travel::state($b) !== $f['status']) || ($f['channel'] !== '' && ($b['channel'] ?? '') !== $f['channel'])) {
                    continue;
                }
                if ($q !== '') {
                    $hay = mb_strtolower($code . ' ' . implode(' ', array_map(function ($p) { return ($p['name'] ?? '') . ' ' . ($p['phone'] ?? ''); }, (array)($b['passengers'] ?? []))));
                    if (mb_strpos($hay, $q) === false && mb_strpos(str_replace(' ', '', $hay), str_replace(' ', '', $q)) === false) {
                        continue;
                    }
                }
                $rows[$code] = $b;
            }
        } catch (\Throwable $e) {
            report($e);
            $error = trans('lang.re_read_error');
        }
        return view('travel.bookings.index', ['rows' => array_slice($rows, 0, 1000, true), 'f' => $f, 'error' => $error]);
    }

    public function booking(Request $request, $code)
    {
        $company = $request->attributes->get('trCompany');
        $b = Travel::booking($company['id'], (string)$code);
        if (!$b) {
            return self::back('tr.bookings', [], trans('lang.trs_err_ticket'), false);
        }
        $now = self::now();
        return view('travel.bookings.show', ['b' => $b, 'missed' => Travel::missed($b, $now), 'valid' => Travel::valid($b, $now)]);
    }

    /** The counter: the departures to come (7 days, or a chosen day) with the seats left per class; one chosen: the sale form. */
    public function sellForm(Request $request)
    {
        $company = $request->attributes->get('trCompany');
        $s = Travel::settings((string)($company['regionId'] ?? ''));
        [$from, $to] = self::range($request, $s['zone'], 6);
        $now = self::now();
        $rows = [];
        $error = null;
        $dep = null;
        try {
            if (preg_match(RA::ID, (string)$request->query('departure', ''))) {
                $dep = Travel::departure($company['id'], (string)$request->query('departure'));
            }
            $rows = array_filter(Travel::departures($company['id'], max($from, $now), $to), function ($d) { return ($d['status'] ?? '') === 'scheduled'; });
        } catch (\Throwable $e) {
            report($e);
            $error = trans('lang.re_read_error');
        }
        return view('travel.sell', ['rows' => $rows, 'dep' => $dep && ($dep['status'] ?? '') === 'scheduled' && $dep['departAt'] > $now ? $dep : null,
            'from' => $from->format('Y-m-d'), 'to' => $to->format('Y-m-d'), 'error' => $error]);
    }

    public function sell(Request $request)
    {
        $company = $request->attributes->get('trCompany');
        $dep = (string)$request->input('departureId');
        if (!preg_match(RA::ID, $dep)) {
            return self::back('tr.sell', [], trans('lang.trs_err_departure'), false);
        }
        try {
            $code = Travel::sell($company, $request->attributes->get('trUser'), $dep, (string)$request->input('classKey'), (array)$request->input('passengers', []), self::now());
        } catch (\DomainException $e) {
            return redirect()->route('tr.sell', ['departure' => $dep])->withInput()->with('re_error', $e->getMessage());
        } catch (\Throwable $e) {
            report($e);
            return redirect()->route('tr.sell', ['departure' => $dep])->withInput()->with('re_error', trans('lang.re_save_failed'));
        }
        return self::back('tr.bookings.show', [$code], trans('lang.trs_sold', ['code' => $code]));
    }

    /** Boarding (T11): the code typed or scanned (a scanner types it as a keyboard) shows the ticket; "Confirm boarding" uses it. */
    public function boarding(Request $request)
    {
        $company = $request->attributes->get('trCompany');
        $raw = (string)$request->query('code', '');
        $b = null;
        $error = null;
        if (trim($raw) !== '') {
            try {
                $b = Travel::booking($company['id'], $raw);
            } catch (\Throwable $e) {
                report($e);
            }
            if (!$b) {
                $error = trans('lang.trs_err_ticket');
            }
        }
        $now = self::now();
        $s = Travel::settings((string)($company['regionId'] ?? ''));
        // the departure's local date (departureDate, in the region's zone) against today there
        $today = $b && (string)($b['departureDate'] ?? '') === $now->setTimezone(new \DateTimeZone($s['zone']))->format('Y-m-d');
        return view('travel.boarding', ['b' => $b, 'code' => $raw, 'error' => $error, 'today' => $today]);
    }

    public function board(Request $request, $code)
    {
        $company = $request->attributes->get('trCompany');
        try {
            $code = Travel::board($company, $request->attributes->get('trUser'), (string)$code, self::now());
        } catch (\DomainException $e) {
            return redirect()->route('tr.boarding', ['code' => $code])->with('re_error', $e->getMessage());
        } catch (\Throwable $e) {
            report($e);
            return redirect()->route('tr.boarding', ['code' => $code])->with('re_error', trans('lang.re_save_failed'));
        }
        return redirect()->route('tr.boarding')->with('re_ok', trans('lang.trs_boarded', ['code' => $code]));
    }

    public function cancelTicket(Request $request, $code)
    {
        $company = $request->attributes->get('trCompany');
        try {
            Travel::cancelTicket($company, $request->attributes->get('trUser'), (string)$code, self::now());
        } catch (\DomainException $e) {
            return self::back('tr.bookings.show', [$code], $e->getMessage(), false);
        } catch (\Throwable $e) {
            report($e);
            return self::back('tr.bookings.show', [$code], trans('lang.re_save_failed'), false);
        }
        return self::back('tr.bookings.show', [$code], trans('lang.trs_ticket_cancelled'));
    }

    /** The departures a counter ticket can move to: the same route, to come, within its validity, with what it costs. */
    public function moveForm(Request $request, $code)
    {
        $company = $request->attributes->get('trCompany');
        $b = Travel::booking($company['id'], (string)$code);
        $now = self::now();
        if (!$b || ($b['channel'] ?? '') !== 'counter' || !in_array(Travel::state($b), ['booked', 'open'], true) || !Travel::valid($b, $now)) {
            return self::back($b ? 'tr.bookings.show' : 'tr.bookings', $b ? [$code] : [], trans('lang.trs_err_move_state'), false);
        }
        $n = count((array)($b['passengers'] ?? []));
        $options = [];
        foreach (Travel::departures($company['id'], $now, ($b['validUntil'] ?? null) instanceof \DateTimeInterface ? $b['validUntil'] : null) as $id => $d) {
            if (($d['routeId'] ?? '') !== ($b['routeId'] ?? '') || ($d['status'] ?? '') !== 'scheduled' || $id === ($b['departureId'] ?? '')) {
                continue;
            }
            [$class, $left] = Travel::classOf($d, (string)($b['classKey'] ?? ''));
            if ($class && $left >= $n) {
                $options[$id] = ['dep' => $d, 'left' => $left, 'cost' => Travel::moveCost($company, $b, $d, $now)];
            }
            if (count($options) >= 200) {
                break;
            }
        }
        return view('travel.bookings.move', ['b' => $b, 'options' => $options]);
    }

    public function move(Request $request, $code)
    {
        $company = $request->attributes->get('trCompany');
        $to = (string)$request->input('departureId');
        if (!preg_match(RA::ID, $to)) {
            return self::back('tr.bookings.move', [$code], trans('lang.trs_err_departure'), false);
        }
        try {
            $cost = Travel::moveTicket($company, $request->attributes->get('trUser'), (string)$code, $to, self::now());
        } catch (\DomainException $e) {
            return self::back('tr.bookings.move', [$code], $e->getMessage(), false);
        } catch (\Throwable $e) {
            report($e);
            return self::back('tr.bookings.move', [$code], trans('lang.re_save_failed'), false);
        }
        $b = Travel::booking($company['id'], (string)$code);
        $cur = (string)($b['currency'] ?? '');
        $due = (float)$cost['fee'] + (float)$cost['diff'];
        return self::back('tr.bookings.show', [$code], trans('lang.trs_moved') . ' ' . ($due > 0 ? trans('lang.trs_moved_due', ['amount' => RA::amount($due, $cur)]) : trans('lang.trs_moved_free')));
    }

    /* ------------------------------------------------------------ wallet, withdrawals, reports (owner) */

    public function wallet(Request $request)
    {
        $company = $request->attributes->get('trCompany');
        $user = $request->attributes->get('trUser');
        $balance = 0.0;
        $lines = $methods = $withdrawals = [];
        $currency = '';
        $minimum = null;
        $error = null;
        try {
            $u = RA::get('users/' . $user['id']) ?: [];
            $balance = is_numeric($u['wallet_amount'] ?? null) ? (float)$u['wallet_amount'] : 0.0;
            $lines = RA::query('wallet', ['user_id' => (string)$user['id']], 500);
            uasort($lines, function ($a, $b) { return RA::ts($b['date'] ?? null) <=> RA::ts($a['date'] ?? null); });
            $currency = RA::currencyOf((string)($company['regionId'] ?? ''));
            $methods = RA::withdrawMethods($user['id'], $u);
            $minimum = Travel::settings((string)($company['regionId'] ?? ''))['minWithdrawal'];
            $withdrawals = Travel::withdrawals($company['id']);
        } catch (\Throwable $e) {
            report($e);
            $error = trans('lang.re_read_error');
        }
        return view('travel.wallet', compact('balance', 'lines', 'currency', 'error', 'methods', 'minimum', 'withdrawals'));
    }

    public function withdraw(Request $request)
    {
        $company = $request->attributes->get('trCompany');
        try {
            Travel::requestWithdrawal($company, $request->attributes->get('trUser')['id'], $request->input('amount'), (string)$request->input('method'), (string)$request->input('note'));
        } catch (\DomainException $e) {
            return redirect()->route('tr.wallet')->withInput()->with('re_error', $e->getMessage());
        } catch (\Throwable $e) {
            report($e);
            return redirect()->route('tr.wallet')->withInput()->with('re_error', trans('lang.re_save_failed'));
        }
        return self::back('tr.wallet', [], trans('lang.re_wd_sent'));
    }

    public function reports(Request $request)
    {
        $company = $request->attributes->get('trCompany');
        $s = Travel::settings((string)($company['regionId'] ?? ''));
        $tz = new \DateTimeZone($s['zone']);
        $a = \DateTimeImmutable::createFromFormat('!Y-m-d', (string)$request->query('from', ''), $tz);
        $b = \DateTimeImmutable::createFromFormat('!Y-m-d', (string)$request->query('to', ''), $tz);
        if (!$a || !$b) {
            $b = self::now()->setTimezone($tz)->setTime(0, 0);
            $a = $b->modify('first day of this month');
        }
        if ($a > $b) {
            [$a, $b] = [$b, $a];
        }
        $report = null;
        $error = null;
        try {
            $report = Travel::report($company, $a, $b->setTime(23, 59, 59));
        } catch (\Throwable $e) {
            report($e);
            $error = trans('lang.re_read_error');
        }
        return view('travel.reports', ['report' => $report, 'from' => $a->format('Y-m-d'), 'to' => $b->format('Y-m-d'),
            'currency' => RA::currencyOf((string)($company['regionId'] ?? '')), 'error' => $error]);
    }
}
