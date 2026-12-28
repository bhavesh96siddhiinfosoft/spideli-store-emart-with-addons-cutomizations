<?php

namespace App\Http\Controllers;

use App\Services\EmailVerificationGate;
use App\Services\RealEstateAgency as RA;
use App\Services\Rental;
use Illuminate\Http\Request;

/**
 * Car Rental marketplace in the Store panel (client's point 79, answers 28 Dec 2026; docs/CAR-RENTAL-PLAN.md R1-R14): rental
 * companies sign up here (or the admin adds them), send their documents and wait for the admin's approval. The owner keeps the
 * company, its staff, its vehicles (each checked by the admin) and its wallet; the owner and the staff answer the booking
 * requests, record pick-ups and returns, add extras, report damage and block days. The pages behind "rental" get the company
 * from the middleware.
 */
class RentalCompanyController extends Controller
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
            [$sections, $regions, $regionCountries] = Rental::signUpLists();
        } catch (\Throwable $e) {
            report($e);
            $error = trans('lang.re_read_error');
        }
        return view('auth.register_rental', compact('sections', 'regions', 'regionCountries', 'error'));
    }

    /** The browser has made the Firebase sign-in; its ID token comes with the form and the company is created here. JSON. */
    public function register(Request $request)
    {
        $v = validator($request->all(), [
            'idToken' => 'required|string|max:4000',
            'name' => 'required|string|max:120',
            'legalName' => 'nullable|string|max:160',
            'registrationNumber' => 'nullable|string|max:80',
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
            [$sections, $regions] = Rental::signUpLists();
            $sec = $sections[$in['sectionId']] ?? null;
            if (!$sec || !isset($regions[$in['regionId']]) || ($sec['regionIds'] && !in_array($in['regionId'], $sec['regionIds'], true))) {
                return response()->json(['ok' => false, 'message' => trans('lang.re_signup_section_region')], 422);
            }
            if (RA::get('users/' . $uid)) {
                return response()->json(['ok' => false, 'message' => trans('lang.re_signup_exists'), 'keep' => true], 409);
            }
            Rental::register($uid, (string)$claims['email'], $in);
        } catch (\Throwable $e) {
            report($e);
            return response()->json(['ok' => false, 'message' => trans('lang.re_save_failed')], 500);
        }
        session()->flash('re_login_ok', trans('lang.rms_signup_done'));
        return response()->json(['ok' => true, 'redirect' => route('login')]);
    }

    /* ------------------------------------------------------------ dashboard */

    public function dashboard(Request $request)
    {
        $company = $request->attributes->get('rmCompany');
        $now = self::now();
        $error = null;
        $c = ['listings' => 0, 'published' => 0, 'toCheck' => 0, 'requests' => 0, 'out' => 0, 'pickups' => 0, 'month' => 0];
        $requests = $soon = [];
        $docs = ['rows' => [], 'complete' => false];
        $balance = null;
        $currency = '';
        $zone = new \DateTimeZone(config('app.timezone'));
        try {
            $zone = new \DateTimeZone(Rental::zone($company));
            $docs = Rental::documents($company);
            $currency = RA::currencyOf((string)($company['regionId'] ?? ''));
            foreach (Rental::listings($company['id']) as $l) {
                $c['listings']++;
                $st = Rental::status($l);
                $c['published'] += $st === 'approved' && ($l['active'] ?? true) !== false ? 1 : 0;
                $c['toCheck'] += $st === 'pending' ? 1 : 0;
            }
            $monthStart = $now->setTimezone($zone)->modify('first day of this month')->setTime(0, 0);
            foreach (Rental::bookings($company['id']) as $id => $b) {
                $st = Rental::state($b);
                if ($st === 'requested' && ($b['paymentStatus'] ?? '') === 'paid') {
                    $c['requests']++;
                    $requests[$id] = $b;
                }
                $c['out'] += $st === 'picked_up' ? 1 : 0;
                if ($st === 'accepted' && ($b['startAt'] ?? null) instanceof \DateTimeInterface && $b['startAt'] < $now->modify('+3 days')) {
                    $c['pickups']++;
                    $soon[$id] = $b;
                }
                if (($b['createdAt'] ?? null) instanceof \DateTimeInterface && $b['createdAt'] >= $monthStart) {
                    $c['month']++;
                }
            }
            if (Rental::isOwner($request->attributes->get('rmUser'))) {
                $u = RA::get('users/' . $request->attributes->get('rmUser')['id']) ?: [];
                $balance = is_numeric($u['wallet_amount'] ?? null) ? (float)$u['wallet_amount'] : 0.0;
            }
        } catch (\Throwable $e) {
            report($e);
            $error = trans('lang.re_read_error');
        }
        return view('rental.dashboard', compact('c', 'requests', 'soon', 'docs', 'balance', 'currency', 'zone', 'error'));
    }

    /* ------------------------------------------------------------ vehicles (owner) */

    public function listings(Request $request)
    {
        $company = $request->attributes->get('rmCompany');
        $rows = $types = [];
        $error = null;
        try {
            $rows = Rental::listings($company['id']);
            [$types] = Rental::lists();
        } catch (\Throwable $e) {
            report($e);
            $error = trans('lang.re_read_error');
        }
        return view('rental.listings.index', compact('rows', 'types', 'error'));
    }

    public function listingForm(Request $request, $id = null)
    {
        $company = $request->attributes->get('rmCompany');
        $l = null;
        if ($id !== null) {
            $l = Rental::listing($company['id'], (string)$id);
            if (!$l) {
                return self::back('rm.listings', [], trans('lang.rms_not_found'), false);
            }
        }
        $types = $features = $makes = [];
        $error = null;
        try {
            [$types, $features, $makes] = Rental::lists();
        } catch (\Throwable $e) {
            report($e);
            $error = trans('lang.re_read_error');
        }
        $settings = Rental::settings((string)($company['regionId'] ?? ''));
        $currency = RA::currencyOf((string)($company['regionId'] ?? ''));
        $zone = new \DateTimeZone(Rental::zone($company));
        $country = '';
        try {
            $rid = (string)($company['regionId'] ?? '');
            $country = $rid !== '' && preg_match(RA::ID, $rid) ? strtoupper((string)((RA::get('regions/' . $rid) ?: [])['countryCode'] ?? '')) : '';
        } catch (\Throwable $e) {
            report($e);
        }
        return view('rental.listings.form', compact('l', 'types', 'features', 'makes', 'settings', 'currency', 'zone', 'country', 'error'));
    }

    public function listingSave(Request $request, $id = null)
    {
        $company = $request->attributes->get('rmCompany');
        $old = null;
        if ($id !== null) {
            $old = Rental::listing($company['id'], (string)$id);
            if (!$old) {
                return self::back('rm.listings', [], trans('lang.rms_not_found'), false);
            }
        }
        $money = 'nullable|numeric|min:0|max:1000000000';
        $data = $request->validate([
            'vehicleTypeId' => ['required', 'string', 'regex:' . RA::ID],
            'makeName' => 'required|string|max:60', 'modelName' => 'required|string|max:60',
            'year' => 'required|integer|min:1950|max:' . ((int)date('Y') + 1), 'color' => 'nullable|string|max:40',
            'plate' => 'required|string|max:20', 'seats' => 'required|integer|min:1|max:60',
            'gearbox' => 'required|in:' . implode(',', Rental::GEARBOXES), 'fuel' => 'required|in:' . implode(',', Rental::FUELS),
            'features' => 'nullable|array|max:50', 'features.*' => ['string', 'regex:' . RA::ID],
            'photos' => 'nullable|array|max:' . Rental::MAX_PHOTOS, 'photos.*' => 'string|max:1000',
            'description' => 'nullable|string|max:2000',
            'withoutDriver' => 'nullable|boolean', 'withDriver' => 'nullable|boolean',
            'dayNoDriver' => $money, 'dayWithDriver' => $money, 'hour' => $money, 'hourMin' => 'nullable|integer|min:1|max:24',
            'deliveryFee' => $money, 'deposit' => $money, 'extraHour' => $money, 'extraKm' => $money, 'kmPerDay' => 'nullable|integer|min:1|max:5000',
            'delivery' => 'nullable|boolean', 'instantBooking' => 'nullable|boolean',
            'address' => 'required|string|max:300', 'city' => 'required|string|max:80',
            'latitude' => 'nullable|numeric|between:-90,90', 'longitude' => 'nullable|numeric|between:-180,180',
            'doc_registration' => 'nullable|string|max:1000', 'doc_insurance' => 'nullable|string|max:1000', 'doc_insurance_expires' => 'nullable|date_format:Y-m-d',
            'doc_inspection' => 'nullable|string|max:1000', 'doc_inspection_expires' => 'nullable|date_format:Y-m-d',
        ]);
        try {
            $lists = Rental::lists();
            $settings = Rental::settings((string)($company['regionId'] ?? ''));
            [$fields, $err] = Rental::listingFields($data, $lists, $settings, RA::currencyOf((string)($company['regionId'] ?? '')), new \DateTimeZone(Rental::zone($company)));
            if ($err) {
                throw \Illuminate\Validation\ValidationException::withMessages($err);
            }
            [$newId, $status] = Rental::saveListing($company, $old ? $old['id'] : null, $fields, $old);
        } catch (\Illuminate\Validation\ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            report($e);
            return back()->withInput()->with('re_error', trans('lang.re_save_failed'));
        }
        return self::back('rm.listings', [], trans($status === 'pending' ? 'lang.rms_listing_sent' : 'lang.rms_listing_saved'));
    }

    public function listingActive(Request $request, $id)
    {
        $company = $request->attributes->get('rmCompany');
        if (!Rental::listing($company['id'], (string)$id)) {
            return self::back('rm.listings', [], trans('lang.rms_not_found'), false);
        }
        $on = $request->input('active') === '1';
        try {
            Rental::setListingActive((string)$id, $on);
        } catch (\Throwable $e) {
            report($e);
            return self::back('rm.listings', [], trans('lang.re_save_failed'), false);
        }
        return self::back('rm.listings', [], trans($on ? 'lang.rms_listing_on' : 'lang.rms_listing_off'));
    }

    public function listingDelete(Request $request, $id)
    {
        $company = $request->attributes->get('rmCompany');
        if (!Rental::listing($company['id'], (string)$id)) {
            return self::back('rm.listings', [], trans('lang.rms_not_found'), false);
        }
        try {
            $ok = Rental::deleteListing((string)$id);
        } catch (\Throwable $e) {
            report($e);
            return self::back('rm.listings', [], trans('lang.re_save_failed'), false);
        }
        return self::back('rm.listings', [], trans($ok ? 'lang.rms_listing_deleted' : 'lang.rms_listing_has_bookings'), $ok);
    }

    /* ------------------------------------------------------------ calendar (R7; owner and staff) */

    public function calendar(Request $request)
    {
        $company = $request->attributes->get('rmCompany');
        $zone = new \DateTimeZone(Rental::zone($company));
        $listings = $blocks = $booked = [];
        $error = null;
        $month = \DateTimeImmutable::createFromFormat('!Y-m', (string)$request->query('month', ''), $zone) ?: self::now()->setTimezone($zone)->modify('first day of this month')->setTime(0, 0);
        try {
            $listings = Rental::listings($company['id']);
        } catch (\Throwable $e) {
            report($e);
            $error = trans('lang.re_read_error');
        }
        $lid = (string)$request->query('vehicle', (string)(array_key_first($listings) ?? ''));
        if ($lid !== '' && !isset($listings[$lid])) {
            $lid = (string)(array_key_first($listings) ?? '');
        }
        if ($lid !== '') {
            try {
                $blocks = Rental::blocks($lid);
                $booked = Rental::bookedDays($lid, $zone);
            } catch (\Throwable $e) {
                report($e);
                $error = trans('lang.re_read_error');
            }
        }
        $today = self::now()->setTimezone($zone)->format('Y-m-d');
        return view('rental.calendar', compact('listings', 'lid', 'blocks', 'booked', 'month', 'today', 'error'));
    }

    public function calendarSave(Request $request)
    {
        $company = $request->attributes->get('rmCompany');
        $lid = (string)$request->input('vehicle');
        $month = (string)$request->input('month');
        if (!Rental::listing($company['id'], $lid)) {
            return self::back('rm.calendar', [], trans('lang.rms_not_found'), false);
        }
        $dates = array_map('strval', (array)$request->input('dates', []));
        $on = $request->input('action') === 'block';
        try {
            $n = Rental::setBlocks($company, $lid, $dates, $on, new \DateTimeZone(Rental::zone($company)));
        } catch (\Throwable $e) {
            report($e);
            return self::back('rm.calendar', ['vehicle' => $lid, 'month' => $month], trans('lang.re_save_failed'), false);
        }
        return self::back('rm.calendar', ['vehicle' => $lid, 'month' => $month], trans($on ? 'lang.rms_days_blocked' : 'lang.rms_days_freed', ['n' => $n]), $n > 0);
    }

    /* ------------------------------------------------------------ bookings (owner and staff) */

    public function bookings(Request $request)
    {
        $company = $request->attributes->get('rmCompany');
        $rows = $listings = [];
        $error = null;
        $status = in_array($request->query('status'), Rental::BOOKING_STATUSES, true) ? $request->query('status') : '';
        try {
            $rows = Rental::bookings($company['id']);
            $listings = Rental::listings($company['id']);
        } catch (\Throwable $e) {
            report($e);
            $error = trans('lang.re_read_error');
        }
        if ($status !== '') {
            $rows = array_filter($rows, function ($b) use ($status) { return Rental::state($b) === $status; });
        }
        $zone = new \DateTimeZone(Rental::zone($company));
        return view('rental.bookings.index', compact('rows', 'listings', 'status', 'zone', 'error'));
    }

    public function booking(Request $request, $id)
    {
        $company = $request->attributes->get('rmCompany');
        $b = Rental::booking($company['id'], (string)$id);
        if (!$b) {
            return self::back('rm.bookings', [], trans('lang.rms_not_found'), false);
        }
        $l = Rental::listing($company['id'], (string)$b['listingId']);
        $customer = preg_match(RA::ID, (string)($b['customerId'] ?? '')) ? (RA::get('users/' . $b['customerId']) ?: null) : null;
        $settings = Rental::settings((string)($company['regionId'] ?? ''));
        $zone = new \DateTimeZone(Rental::zone($company));
        $percent = Rental::commissionPercent($company, $settings);
        return view('rental.bookings.show', compact('b', 'l', 'customer', 'settings', 'zone', 'percent'));
    }

    /** accept | refuse | cancel | pickup | return | extra | damage, each checked on the server (Rental::step). */
    public function bookingAction(Request $request, $id, $action)
    {
        $company = $request->attributes->get('rmCompany');
        $user = $request->attributes->get('rmUser');
        if (!Rental::booking($company['id'], (string)$id)) {
            return self::back('rm.bookings', [], trans('lang.rms_not_found'), false);
        }
        $in = $request->all();
        if (in_array($action, ['refuse', 'cancel'], true) && trim((string)$request->input('reason')) === '') {
            return self::back('rm.bookings.show', $id, trans('lang.rms_reason_required'), false);
        }
        try {
            switch ($action) {
                case 'accept': $r = Rental::accept($company, $user, $id); break;
                case 'refuse': $r = Rental::refuse($company, $user, $id, $request->input('reason')); break;
                case 'cancel': $r = Rental::cancel($company, $user, $id, $request->input('reason')); break;
                case 'pickup': $r = Rental::pickup($company, $user, $id, $in); break;
                case 'return': $r = Rental::giveBack($company, $user, $id, $in); break;
                case 'extra': $r = Rental::addExtra($company, $user, $id, (string)$request->input('kind'), $request->input('qty')); break;
                case 'damage': $r = Rental::reportDamage($company, $user, $id, $in, Rental::settings((string)($company['regionId'] ?? ''))); break;
                default: return self::back('rm.bookings.show', $id, trans('lang.rms_not_found'), false);
            }
        } catch (\Throwable $e) {
            report($e);
            return self::back('rm.bookings.show', $id, trans('lang.re_save_failed'), false);
        }
        if ($r !== '') {
            return redirect()->route('rm.bookings.show', $id)->withInput()->with('re_error', trans('lang.' . $r));
        }
        return self::back('rm.bookings.show', $id, trans('lang.rms_done_' . $action));
    }

    /* ------------------------------------------------------------ company, documents (owner) */

    public function company(Request $request)
    {
        $company = $request->attributes->get('rmCompany');
        $currency = $sectionName = $regionName = '';
        $settings = Rental::clean([]);
        try {
            $currency = RA::currencyOf((string)($company['regionId'] ?? ''));
            $sec = preg_match(RA::ID, (string)($company['sectionId'] ?? '')) ? RA::get('sections/' . $company['sectionId']) : null;
            $sectionName = (string)($sec['name'] ?? '');
            $reg = preg_match(RA::ID, (string)($company['regionId'] ?? '')) ? RA::get('regions/' . $company['regionId']) : null;
            $regionName = (string)($reg['name'] ?? '');
            $settings = Rental::settings((string)($company['regionId'] ?? ''));
        } catch (\Throwable $e) {
            report($e);
        }
        $bank = RA::bankDetails(RA::get('users/' . $request->attributes->get('rmUser')['id']) ?: []);
        return view('rental.company', compact('currency', 'sectionName', 'regionName', 'settings', 'bank'));
    }

    public function saveCompany(Request $request)
    {
        $company = $request->attributes->get('rmCompany');
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'legalName' => 'nullable|string|max:160',
            'registrationNumber' => 'nullable|string|max:80',
                        'description' => 'nullable|string|max:2000',
            'logo' => ['nullable', 'string', 'max:1000', 'regex:#^https://#i'],
            'email' => 'required|email|max:160',
            'countryCode' => ['required', 'string', 'max:6', 'regex:/^\+?[0-9]{1,4}$/'],
            'phoneNumber' => ['required', 'string', 'max:20', 'regex:/^[0-9 ]{4,20}$/'],
            'address' => 'required|string|max:300',
            'city' => 'nullable|string|max:80',
            'bank.holderName' => 'nullable|string|max:120',
            'bank.bankName' => 'nullable|string|max:120',
            'bank.branchName' => 'nullable|string|max:120',
            'bank.accountNumber' => ['nullable', 'string', 'max:40', 'regex:/^[A-Za-z0-9 \-]{1,40}$/'],
            'bank.otherDetails' => 'nullable|string|max:300',
        ]);
        try {
            Rental::saveCompany($company, $request->attributes->get('rmUser')['id'], $data + ['bank' => (array)$request->input('bank', [])]);
        } catch (\Throwable $e) {
            report($e);
            return back()->withInput()->with('re_error', trans('lang.re_save_failed'));
        }
        return self::back('rm.company', [], trans('lang.rms_company_saved'));
    }

    public function documents(Request $request)
    {
        $company = $request->attributes->get('rmCompany');
        $error = null;
        $docs = ['rows' => [], 'complete' => false];
        try {
            $docs = Rental::documents($company);
        } catch (\Throwable $e) {
            report($e);
            $error = trans('lang.re_read_error');
        }
        return view('rental.documents', compact('docs', 'error'));
    }

    /** One document sent: its images are in Firebase Storage, their https links come here (front and / or back). */
    public function saveDocument(Request $request, $docId)
    {
        $company = $request->attributes->get('rmCompany');
        $front = (string)$request->input('frontImage', '');
        $back = (string)$request->input('backImage', '');
        foreach ([$front, $back] as $url) {
            if ($url !== '' && (!preg_match('#^https://firebasestorage\.googleapis\.com/#', $url) || strlen($url) > 1000)) {
                return self::back('rm.documents', [], trans('lang.re_doc_bad_link'), false);
            }
        }
        try {
            $doc = Rental::documentsAsked()[$docId] ?? null;
            if (!$doc) {
                return self::back('rm.documents', [], trans('lang.re_doc_unknown'), false);
            }
            if (($front === '' || !$doc['frontSide']) && ($back === '' || !$doc['backSide'])) {
                return self::back('rm.documents', [], trans('lang.re_doc_bad_link'), false);
            }
            Rental::sendDocument($company, (string)$docId, $doc['frontSide'] ? $front : '', $doc['backSide'] ? $back : '', $request->attributes->get('rmUser')['id']);
        } catch (\Throwable $e) {
            report($e);
            return self::back('rm.documents', [], trans('lang.re_save_failed'), false);
        }
        return self::back('rm.documents', [], trans('lang.re_doc_sent'));
    }

    /* ------------------------------------------------------------ staff (owner) */

    public function staff(Request $request)
    {
        $company = $request->attributes->get('rmCompany');
        $error = null;
        $staff = [];
        try {
            $staff = Rental::staff($company['id']);
        } catch (\Throwable $e) {
            report($e);
            $error = trans('lang.re_read_error');
        }
        return view('rental.staff', compact('staff', 'error'));
    }

    /** The page to add a staff member, or to change one (as Travel): the phone code is the region's, with its flag. */
    public function staffForm(Request $request, $id = null)
    {
        $company = $request->attributes->get('rmCompany');
        $staff = null;
        if ($id !== null) {
            $staff = Rental::staff($company['id'])[$id] ?? null;
            if (!$staff) {
                return self::back('rm.staff', [], trans('lang.rms_not_found'), false);
            }
            $staff['id'] = (string)$id;
        }
        $phone = Rental::regionPhone($company);
        return view('rental.staff_form', compact('staff', 'phone'));
    }

    private static function staffRules($new)
    {
        return [
            'firstName' => 'required|string|max:60',
            'lastName' => 'nullable|string|max:60',
            'email' => 'required|email|max:160',
            'phoneNumber' => ['required', 'string', 'max:20', 'regex:/^[0-9 ]{4,20}$/'],
            'password' => ($new ? 'required' : 'nullable') . '|string|min:8|max:64|confirmed',
        ];
    }

    public function addStaff(Request $request)
    {
        $company = $request->attributes->get('rmCompany');
        $data = $request->validate(self::staffRules(true));
        $data['countryCode'] = Rental::regionPhone($company)['code'];
        try {
            $uid = Rental::addStaff($company, $request->attributes->get('rmUser')['id'], $data);
        } catch (\Throwable $e) {
            report($e);
            return back()->withInput($request->except('password', 'password_confirmation'))->with('re_error', trans('lang.re_save_failed'));
        }
        if ($uid === 'exists') {
            return back()->withInput($request->except('password', 'password_confirmation'))->with('re_error', trans('lang.re_email_in_use'));
        }
        return self::back('rm.staff', [], trans('lang.rms_staff_added'));
    }

    public function updateStaff(Request $request, $id)
    {
        $company = $request->attributes->get('rmCompany');
        $op = Rental::staff($company['id'])[$id] ?? null;
        if (!$op) {
            return self::back('rm.staff', [], trans('lang.rms_not_found'), false);
        }
        $data = $request->validate(self::staffRules(false));
        try {
            $r = Rental::updateStaff((string)$id, $op, $data, Rental::regionPhone($company)['code']);
        } catch (\Throwable $e) {
            report($e);
            return back()->withInput($request->except('password', 'password_confirmation'))->with('re_error', trans('lang.re_save_failed'));
        }
        if ($r === 'exists') {
            return back()->withInput($request->except('password', 'password_confirmation'))->with('re_error', trans('lang.re_email_in_use'));
        }
        return self::back('rm.staff', [], trans('lang.rms_staff_saved'));
    }

    /** Deletes one staff or the ticked ones (ids[]): only the company's own staff. */
    public function deleteStaff(Request $request)
    {
        $company = $request->attributes->get('rmCompany');
        $ids = array_values(array_filter(array_map('strval', (array)$request->input('ids', [])), function ($i) { return preg_match(RA::ID, $i); }));
        if (!$ids) {
            return self::back('rm.staff', [], trans('lang.rms_select_one'), false);
        }
        $mine = Rental::staff($company['id']);
        $done = 0;
        foreach (array_slice(array_unique($ids), 0, 100) as $uid) {
            if (!isset($mine[$uid])) {
                continue;
            }
            try {
                Rental::deleteStaff($uid);
                $done++;
            } catch (\Throwable $e) {
                report($e);
            }
        }
        return self::back('rm.staff', [], trans('lang.rms_staff_deleted', ['n' => $done]), $done > 0);
    }

    public function staffActive(Request $request, $id)
    {
        $company = $request->attributes->get('rmCompany');
        $op = Rental::staff($company['id'])[$id] ?? null;
        if (!$op) {
            return self::back('rm.staff', [], trans('lang.rms_not_found'), false);
        }
        $on = $request->input('active') === '1';
        try {
            Rental::setStaffActive((string)$id, $on);
        } catch (\Throwable $e) {
            report($e);
            return self::back('rm.staff', [], trans('lang.re_save_failed'), false);
        }
        return self::back('rm.staff', [], trans($on ? 'lang.rms_staff_on' : 'lang.rms_staff_off'));
    }

    /* ------------------------------------------------------------ routes (owner) */

    /* ------------------------------------------------------------ wallet, withdrawals, reports (owner) */

    public function wallet(Request $request)
    {
        $company = $request->attributes->get('rmCompany');
        $user = $request->attributes->get('rmUser');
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
            $minimum = Rental::settings((string)($company['regionId'] ?? ''))['minWithdrawal'];
            $withdrawals = Rental::withdrawals($company['id']);
        } catch (\Throwable $e) {
            report($e);
            $error = trans('lang.re_read_error');
        }
        return view('rental.wallet', compact('balance', 'lines', 'currency', 'error', 'methods', 'minimum', 'withdrawals'));
    }

    public function withdraw(Request $request)
    {
        $company = $request->attributes->get('rmCompany');
        try {
            Rental::requestWithdrawal($company, $request->attributes->get('rmUser')['id'], $request->input('amount'), (string)$request->input('method'), (string)$request->input('note'));
        } catch (\DomainException $e) {
            return redirect()->route('rm.wallet')->withInput()->with('re_error', $e->getMessage());
        } catch (\Throwable $e) {
            report($e);
            return redirect()->route('rm.wallet')->withInput()->with('re_error', trans('lang.re_save_failed'));
        }
        return self::back('rm.wallet', [], trans('lang.re_wd_sent'));
    }
}
