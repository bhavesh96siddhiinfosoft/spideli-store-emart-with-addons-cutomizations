<?php

namespace App\Services;

use App\Services\RealEstateAgency as RA;

/**
 * Spideli Travel in the Store panel (client's answers 22 Dec 2026, decisions T1-T18 in the admin's docs/TRAVEL-PLAN.md).
 * Transport companies (T1: they work here, as the Real Estate agencies) sign up or are added by the admin; the owner adds
 * operators (counter and boarding staff). The company keeps its routes (T4 direct only; classes with price and seats, T16)
 * and their repeating times (T5); the departures are made from them here when a route is saved, and each hour by the
 * admin's job (travel:departures), with the same rules. Counter sales (T7: no commission, paid to the company), boarding
 * (T11: the ticket becomes used), counter tickets cancelled / moved (T10, T12, T17: no refund, fees set by the company,
 * within the ticket's validity T13), a departure cancelled by the company (T15: every ticket refunded in full; the
 * company's share comes back from its wallet, which may go below zero), withdrawals (T2) and reports.
 *
 * Data (as the admin's App\Helpers\Travel, which documents it):
 *   tr_companies/{id}     the company (verification, documents, adminCommission, rebookingFee, rescheduleFee, validityDays)
 *   users/{uid}           role transport_company (owner) | transport_operator, companyId; the owner's wallet_amount
 *   tr_routes/{id}        companyId, from {city, place}, to, durationMin, classes [{key, name, price, seats}], times [{time, days}], active
 *   tr_departures/{routeId}_{Ymd}_{Hi}  classes (copied), booked {classKey: n}, nextNumber, departAt (UTC), date, time, zone, status
 *   tr_bookings/{code}    the ticket (TRV-XXXXXX = its id and its QR code), passengers [{number, name, phone, class, className}]
 *   tr_withdrawals/{trw_...} + wallet/{id}_w   a withdrawal (as the agencies' re_withdrawals)
 * Firestore is reached with the REST client of RealEstateAgency (the service account).
 */
class Travel
{
    const FLAG = 'travel-service';
    const ROLES = ['transport_company', 'transport_operator'];
    const DAYS = ['mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun'];
    const FEE_TYPES = ['percentage', 'fixed'];
    const BOOKING_STATUSES = ['booked', 'boarded', 'open', 'expired', 'refunded'];
    const MAX_PASSENGERS = 10;
    const CODE_CHARS = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    /** The companies' documents: Document Management type "travel"; all approved = users.travelDocumentVerify (user, 22 Dec). */
    const DOC_TYPE = 'travel';
    const VERIFY_FIELD = 'travelDocumentVerify';

    /* ------------------------------------------------------------ the company of the signed-in user */

    /** [user, company] for a uid whose account is the owner or an operator of a company that exists and is switched on; null otherwise. */
    public static function companyOf($uid)
    {
        if (!is_string($uid) || !preg_match(RA::ID, $uid)) {
            return null;
        }
        $u = RA::get('users/' . $uid);
        if (!$u || !in_array($u['role'] ?? '', self::ROLES, true) || !preg_match(RA::ID, (string)($u['companyId'] ?? '')) || ($u['active'] ?? true) === false) {
            return null;
        }
        $c = RA::get('tr_companies/' . $u['companyId']);
        if (!$c || ($c['isActive'] ?? true) === false) {
            return null;
        }
        return [$u + ['id' => $uid], $c + ['id' => $u['companyId']]];
    }

    public static function isOwner(array $user)
    {
        return ($user['role'] ?? '') === 'transport_company';
    }

    public static function approved(array $company)
    {
        return ($company['verification']['status'] ?? 'pending') === 'approved' && ($company['isDocumentVerify'] ?? false) === true;
    }

    /** The company's owner (its wallet): users/{authorId}. */
    public static function ownerUid(array $company)
    {
        return preg_match(RA::ID, (string)($company['authorId'] ?? '')) ? (string)$company['authorId'] : '';
    }

    /* ------------------------------------------------------------ settings (as the admin's Travel::settings) */

    public static function settings($regionId)
    {
        $s = [];
        $region = [];
        if (is_string($regionId) && preg_match(RA::ID, $regionId)) {
            $s = RA::get('tr_settings/' . $regionId) ?: [];
            $region = RA::get('regions/' . $regionId) ?: [];
        }
        return self::clean($s, (string)($region['countryCode'] ?? ''));
    }

    public static function clean(array $s, $countryCode = '')
    {
        $c = is_array($s['commission'] ?? null) ? $s['commission'] : [];
        $tz = is_string($s['timezone'] ?? null) && in_array($s['timezone'], \DateTimeZone::listIdentifiers(), true) ? $s['timezone'] : '';
        return [
            'commission' => in_array($c['type'] ?? '', self::FEE_TYPES, true) && is_numeric($c['commission'] ?? null) && $c['commission'] >= 0
                ? ['type' => $c['type'], 'commission' => RA::num($c['commission'])] : ['type' => 'percentage', 'commission' => 0],
            'departuresAheadDays' => is_numeric($s['departuresAheadDays'] ?? null) ? max(1, min(180, (int)$s['departuresAheadDays'])) : 60,
            'validityDays' => is_numeric($s['validityDays'] ?? null) ? max(1, min(730, (int)$s['validityDays'])) : 90,
            'minWithdrawal' => is_numeric($s['minWithdrawal'] ?? null) && (float)$s['minWithdrawal'] > 0 ? RA::num($s['minWithdrawal']) : null,
            'zone' => $tz !== '' ? $tz : self::countryZone($countryCode),
        ];
    }

    public static function countryZone($countryCode)
    {
        $cc = strtoupper(trim((string)$countryCode));
        $zones = preg_match('/^[A-Z]{2}$/', $cc) ? \DateTimeZone::listIdentifiers(\DateTimeZone::PER_COUNTRY, $cc) : [];
        return $zones[0] ?? (string)config('app.timezone');
    }

    /** The company's ticket validity in days: its own (T13), else its region's. */
    public static function validityDays(array $company, array $settings)
    {
        return is_numeric($company['validityDays'] ?? null) && (int)$company['validityDays'] > 0 ? (int)$company['validityDays'] : (int)$settings['validityDays'];
    }

    /** A fee rule {type, value} (T13), or null. */
    public static function fee($rule)
    {
        return is_array($rule) && in_array($rule['type'] ?? '', self::FEE_TYPES, true) && is_numeric($rule['value'] ?? null) && (float)$rule['value'] >= 0
            ? ['type' => $rule['type'], 'value' => RA::num($rule['value'])] : null;
    }

    /** What a fee rule costs on a ticket of $amount, in the currency's unit (0 when there is no rule). */
    public static function feeOn($rule, $amount, $currency)
    {
        $r = self::fee($rule);
        if (!$r) {
            return 0;
        }
        $v = $r['type'] === 'percentage' ? (float)$amount * $r['value'] / 100 : (float)$r['value'];
        return RA::num(round($v, in_array($currency, RA::ZERO_DECIMAL, true) ? 0 : 2));
    }

    /* ------------------------------------------------------------ sign-up */

    /** The active Travel sections [id => ['name', 'regionIds']], the active regions [id => name], their ISO codes [id => 'CM']. */
    public static function signUpLists()
    {
        $sections = [];
        foreach (RA::query('sections', ['serviceTypeFlag' => self::FLAG], 100) as $id => $s) {
            if (($s['isActive'] ?? true) !== false) {
                $nm = (substr(app()->getLocale(), 0, 2) === 'fr' && !empty($s['names']['fr'])) ? $s['names']['fr'] : ($s['names']['en'] ?? ($s['name'] ?? $id));
                $sections[$id] = ['name' => (string)$nm, 'regionIds' => array_values(array_filter((array)($s['regionIds'] ?? []), 'is_string'))];
            }
        }
        $regions = $countries = [];
        foreach (RA::query('regions', [], 500) as $id => $r) {
            if (($r['isActive'] ?? true) !== false) {
                $regions[$id] = (string)($r['name'] ?? $id);
                $cc = strtoupper((string)($r['countryCode'] ?? ''));
                if (preg_match('/^[A-Z]{2}$/', $cc)) {
                    $countries[$id] = $cc;
                }
            }
        }
        asort($regions);
        return [$sections, $regions, $countries];
    }

    /** Creates the company and its owner account for a Firebase sign-in just made in the browser (its token checked). Returns the company id. */
    public static function register($uid, $email, array $in)
    {
        $id = RA::newId();
        $cc = '+' . ltrim((string)$in['countryCode'], '+');
        $phone = preg_replace('/\s+/', '', (string)$in['phoneNumber']);
        RA::commit([
            ['path' => 'users/' . $uid, 'mode' => 'create', 'fields' => [
                'id' => $uid, 'firstName' => trim((string)$in['firstName']), 'lastName' => trim((string)($in['lastName'] ?? '')),
                'email' => strtolower($email), 'countryCode' => $cc, 'phoneNumber' => $phone, 'role' => 'transport_company', 'companyId' => $id,
                'regionId' => (string)$in['regionId'], 'active' => true, 'wallet_amount' => 0, 'provider' => 'email', 'appIdentifier' => 'web',
                'createdAt' => true, 'termsAcceptedAt' => new \DateTimeImmutable('now', new \DateTimeZone('UTC')),
            ]],
            ['path' => 'tr_companies/' . $id, 'mode' => 'create', 'fields' => [
                'id' => $id, 'name' => trim((string)$in['name']), 'legalName' => trim((string)($in['legalName'] ?? '')),
                'registrationNumber' => trim((string)($in['registrationNumber'] ?? '')), 'licenceNumber' => trim((string)($in['licenceNumber'] ?? '')),
                'description' => '', 'logo' => '', 'email' => strtolower(trim((string)$in['email'])), 'phone' => ['countryCode' => $cc, 'phoneNumber' => $phone],
                'address' => trim((string)$in['address']), 'city' => trim((string)($in['city'] ?? '')),
                'sectionId' => (string)$in['sectionId'], 'regionId' => (string)$in['regionId'], 'isActive' => true, 'authorId' => $uid,
                'verification' => ['status' => 'pending', 'reason' => ''], 'isDocumentVerify' => false, 'documents' => new \ArrayObject(),
                'adminCommission' => null, 'rebookingFee' => null, 'rescheduleFee' => null, 'validityDays' => null,
                'createdBy' => 'self:' . $uid, 'createdAt' => true, 'updatedAt' => true,
            ]],
        ]);
        return $id;
    }

    /* ------------------------------------------------------------ company, documents */

    /** Document Management documents of type "travel" (user, 22 Dec), enabled: [id => [title, frontSide, backSide]]. */
    public static function documentsAsked()
    {
        return RA::ownerDocumentsAsked(self::DOC_TYPE);
    }

    /** Where the company's documents stand (documents_verify/{owner}): [rows => [id, title, frontSide, backSide, status, images], complete]. */
    public static function documents(array $company)
    {
        $owner = self::ownerUid($company);
        return $owner !== '' ? RA::ownerDocuments($owner, self::documentsAsked()) : ['rows' => [], 'complete' => false];
    }

    /**
     * The company sends (or replaces) one document as the apps do (documents_verify/{owner}, status "uploaded"; the owner's
     * travelDocumentVerify false); the admin checks it on the shared review page. A company already approved goes back to
     * "to check" (as before: a new document takes the approval back).
     */
    public static function sendDocument(array $company, $docId, $front, $back, $uid)
    {
        RA::sendOwnerDocument(self::ownerUid($company), (string)$docId, (string)$front, (string)$back, self::DOC_TYPE, self::VERIFY_FIELD);
        if (($company['verification']['status'] ?? '') === 'approved') {
            RA::commit([['path' => 'tr_companies/' . $company['id'], 'mode' => 'update', 'fields' => [
                'verification' => ['status' => 'pending', 'reason' => '', 'at' => new \DateTimeImmutable('now', new \DateTimeZone('UTC')), 'by' => 'company:' . $uid],
                'isDocumentVerify' => false, 'updatedAt' => true]]]);
        }
    }

    /** The company's details, fees and validity (T13), and the owner's bank details (withdrawals). */
    public static function saveCompany(array $company, $ownerUid, array $in)
    {
        $cc = '+' . ltrim((string)$in['countryCode'], '+');
        $fee = function ($type, $value) {
            return in_array($type, self::FEE_TYPES, true) && is_numeric($value) ? ['type' => $type, 'value' => RA::num($value)] : null;
        };
        RA::commit([
            ['path' => 'tr_companies/' . $company['id'], 'mode' => 'update', 'fields' => [
                'name' => trim((string)$in['name']), 'legalName' => trim((string)($in['legalName'] ?? '')),
                'registrationNumber' => trim((string)($in['registrationNumber'] ?? '')), 'licenceNumber' => trim((string)($in['licenceNumber'] ?? '')),
                'description' => trim((string)($in['description'] ?? '')), 'logo' => (string)($in['logo'] ?? ''),
                'email' => strtolower(trim((string)$in['email'])), 'phone' => ['countryCode' => $cc, 'phoneNumber' => preg_replace('/\s+/', '', (string)$in['phoneNumber'])],
                'address' => trim((string)$in['address']), 'city' => trim((string)($in['city'] ?? '')),
                'rebookingFee' => $fee($in['rebookingFeeType'] ?? null, $in['rebookingFeeValue'] ?? null),
                'rescheduleFee' => $fee($in['rescheduleFeeType'] ?? null, $in['rescheduleFeeValue'] ?? null),
                'validityDays' => is_numeric($in['validityDays'] ?? null) ? (int)$in['validityDays'] : null,
                'updatedAt' => true,
            ]],
            ['path' => 'users/' . $ownerUid, 'mode' => 'update', 'fields' => ['userBankDetails' => RA::bankDetails(['userBankDetails' => (array)($in['bank'] ?? [])])]],
        ]);
    }

    /* ------------------------------------------------------------ operators */

    public static function operators($companyId)
    {
        $rows = RA::query('users', ['companyId' => (string)$companyId, 'role' => 'transport_operator'], 500);
        uasort($rows, function ($a, $b) { return RA::ts($b['createdAt'] ?? null) <=> RA::ts($a['createdAt'] ?? null); });
        return $rows;
    }

    /** Adds an operator: the sign-in first (e-mail free), then users/{uid}; the sign-in is removed if that fails. Uid, or 'exists'. */
    public static function addOperator(array $company, $ownerUid, array $in)
    {
        $email = strtolower(trim((string)$in['email']));
        $first = trim((string)$in['firstName']);
        $last = trim((string)($in['lastName'] ?? ''));
        $uid = RA::createLogin($email, (string)$in['password'], trim($first . ' ' . $last));
        if ($uid === 'exists') {
            return 'exists';
        }
        try {
            RA::commit([['path' => 'users/' . $uid, 'mode' => 'create', 'fields' => [
                'id' => $uid, 'firstName' => $first, 'lastName' => $last, 'email' => $email,
                'countryCode' => '+' . ltrim((string)$in['countryCode'], '+'), 'phoneNumber' => preg_replace('/\s+/', '', (string)$in['phoneNumber']),
                'role' => 'transport_operator', 'companyId' => (string)$company['id'], 'regionId' => (string)($company['regionId'] ?? ''),
                'active' => true, 'provider' => 'email', 'appIdentifier' => 'web', 'profilePictureURL' => '',
                'createdBy' => 'company:' . $ownerUid, 'createdAt' => true,
            ]]]);
        } catch (\Throwable $e) {
            try {
                RA::deleteLogin($uid);
            } catch (\Throwable $e2) {
                report($e2);
            }
            throw $e;
        }
        return $uid;
    }

    public static function setOperatorActive($uid, $on)
    {
        RA::setLoginDisabled($uid, !$on);
        try {
            RA::commit([['path' => 'users/' . $uid, 'mode' => 'update', 'fields' => ['active' => (bool)$on, 'updatedAt' => true]]]);
        } catch (\Throwable $e) {
            try {
                RA::setLoginDisabled($uid, (bool)$on);
            } catch (\Throwable $e2) {
                report($e2);
            }
            throw $e;
        }
    }

    /**
     * Changes an operator (user, 22 Dec): name, login e-mail, phone, and the password when one is given. The sign-in first
     * (an e-mail used by another account gives 'exists'), then users/{uid}; the old e-mail is put back if that fails. True or 'exists'.
     */
    public static function updateOperator($uid, array $op, array $in, $phoneCode)
    {
        $email = strtolower(trim((string)$in['email']));
        $first = trim((string)$in['firstName']);
        $last = trim((string)($in['lastName'] ?? ''));
        $oldEmail = strtolower((string)($op['email'] ?? ''));
        $login = ['displayName' => trim($first . ' ' . $last)];
        if ($email !== $oldEmail) {
            $login['email'] = $email;
        }
        if ((string)($in['password'] ?? '') !== '') {
            $login['password'] = (string)$in['password'];
        }
        if (RA::updateLogin($uid, $login) === 'exists') {
            return 'exists';
        }
        try {
            RA::commit([['path' => 'users/' . $uid, 'mode' => 'update', 'fields' => [
                'firstName' => $first, 'lastName' => $last, 'email' => $email,
                'countryCode' => '+' . ltrim((string)$phoneCode, '+'), 'phoneNumber' => preg_replace('/\s+/', '', (string)$in['phoneNumber']), 'updatedAt' => true,
            ]]]);
        } catch (\Throwable $e) {
            if (isset($login['email']) && $oldEmail !== '') {
                try {
                    RA::updateLogin($uid, ['email' => $oldEmail]);
                } catch (\Throwable $e2) {
                    report($e2);
                }
            }
            throw $e;
        }
        return true;
    }

    /** Removes an operator (user, 22 Dec): the sign-in is switched off, then deleted, then users/{uid}. Past sales keep their e-mail. */
    public static function deleteOperator($uid)
    {
        RA::setLoginDisabled($uid, true);
        RA::deleteLogin($uid);
        RA::commit([['path' => 'users/' . $uid, 'mode' => 'delete']]);
    }

    /** The phone code of the company's region (user, 22 Dec: fixed on the operator form, with its flag): ['code' => '91', 'iso' => 'IN']. */
    public static function regionPhone(array $company)
    {
        $iso = '';
        $rid = (string)($company['regionId'] ?? '');
        if ($rid !== '' && preg_match(RA::ID, $rid)) {
            $cc = strtoupper((string)((RA::get('regions/' . $rid) ?: [])['countryCode'] ?? ''));
            $iso = preg_match('/^[A-Z]{2}$/', $cc) ? $cc : '';
        }
        $code = $iso !== '' ? (string)(RA::phoneCodes(['r' => $iso])['r'] ?? '') : '';
        if ($code === '') {
            $code = ltrim((string)($company['phone']['countryCode'] ?? ''), '+');
        }
        return ['code' => $code, 'iso' => $iso];
    }

    /* ------------------------------------------------------------ routes (T2-T5, T16) */

    public static function key($name)
    {
        $k = trim(preg_replace('/[^a-z0-9]+/', '_', strtolower(iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', (string)$name) ?: (string)$name)), '_');
        return substr($k !== '' ? $k : 'class', 0, 30);
    }

    public static function routes($companyId)
    {
        $rows = RA::query('tr_routes', ['companyId' => (string)$companyId], 500);
        uasort($rows, function ($a, $b) { return strcasecmp(self::place($a['from'] ?? []) . self::place($a['to'] ?? []), self::place($b['from'] ?? []) . self::place($b['to'] ?? [])); });
        return $rows;
    }

    public static function route($companyId, $id)
    {
        $r = is_string($id) && preg_match(RA::ID, $id) ? RA::get('tr_routes/' . $id) : null;
        return $r && ($r['companyId'] ?? '') === (string)$companyId ? $r + ['id' => $id] : null;
    }

    /**
     * The route's fields from the form: classes [{key, name, price, seats}] (an edited class keeps its key) and times
     * [{time, days}]. Returns [fields, error message or ''].
     */
    public static function routeFields(array $in, $currency)
    {
        $classes = [];
        $seen = [];
        foreach (array_values((array)($in['classes'] ?? [])) as $c) {
            $name = is_array($c) ? trim((string)($c['name'] ?? '')) : '';
            if ($name === '') {
                continue;
            }
            $price = RA::money($c['price'] ?? null, $currency);
            $seats = is_numeric($c['seats'] ?? null) ? (int)$c['seats'] : 0;
            if ($price === null || $seats < 1 || $seats > 500) {
                return [null, trans('lang.trs_err_class', ['name' => $name])];
            }
            $key = preg_match('/^[a-z0-9_]{1,30}$/', (string)($c['key'] ?? '')) ? $c['key'] : self::key($name);
            for ($base = $key, $i = 2; isset($seen[$key]); $i++) {
                $key = substr($base, 0, 26) . '_' . $i;
            }
            $seen[$key] = true;
            $classes[] = ['key' => $key, 'name' => mb_substr($name, 0, 40), 'price' => $price, 'seats' => $seats];
        }
        if (!$classes || count($classes) > 6) {
            return [null, trans('lang.trs_err_classes')];
        }
        $times = [];
        foreach (array_values((array)($in['times'] ?? [])) as $t) {
            $time = is_array($t) ? trim((string)($t['time'] ?? '')) : '';
            if ($time === '') {
                continue;
            }
            if (!preg_match('/^([01][0-9]|2[0-3]):([0-5][0-9])$/', $time)) {
                return [null, trans('lang.trs_err_time', ['time' => $time])];
            }
            $days = array_values(array_intersect(self::DAYS, (array)($t['days'] ?? [])));
            $times[$time] = ['time' => $time, 'days' => count($days) === 7 ? [] : $days];   // [] = every day
        }
        ksort($times);
        if (!$times || count($times) > 24) {
            return [null, trans('lang.trs_err_times')];
        }
        $from = self::placeFields($in, 'from');
        $to = self::placeFields($in, 'to');
        if ($from['city'] === '' || $to['city'] === '') {
            return [null, trans('lang.trs_err_cities')];
        }
        $h = is_numeric($in['durationHours'] ?? null) ? (int)$in['durationHours'] : 0;
        $m = is_numeric($in['durationMinutes'] ?? null) ? (int)$in['durationMinutes'] : 0;
        return [['from' => $from, 'to' => $to, 'durationMin' => max(0, min(72 * 60, $h * 60 + $m)), 'classes' => $classes, 'times' => array_values($times),
            'active' => !empty($in['active'])], ''];
    }

    /**
     * A route's end from the form: the city, the place, and (user, 22 Dec: Google place suggestions) the place's full address
     * and its latitude / longitude when one was chosen from the suggestions. Departures copy it (website and app).
     */
    public static function placeFields(array $in, $side)
    {
        $p = ['city' => mb_substr(trim((string)($in[$side . 'City'] ?? '')), 0, 80), 'place' => mb_substr(trim((string)($in[$side . 'Place'] ?? '')), 0, 120)];
        $lat = $in[$side . 'Lat'] ?? null;
        $lng = $in[$side . 'Lng'] ?? null;
        if (is_numeric($lat) && is_numeric($lng) && abs((float)$lat) <= 90 && abs((float)$lng) <= 180 && ((float)$lat != 0 || (float)$lng != 0)) {
            $p['address'] = mb_substr(trim((string)($in[$side . 'Address'] ?? '')), 0, 200);
            $p['lat'] = round((float)$lat, 7);
            $p['lng'] = round((float)$lng, 7);
        }
        return $p;
    }

    /** Saves a route (new when $id is null) and brings its departures in line with it. Returns the route id. */
    public static function saveRoute(array $company, $id, array $fields, \DateTimeInterface $now)
    {
        $currency = RA::currencyOf((string)($company['regionId'] ?? ''));
        $fields += ['companyId' => (string)$company['id'], 'sectionId' => (string)($company['sectionId'] ?? ''), 'regionId' => (string)($company['regionId'] ?? ''), 'currency' => $currency];
        if ($id === null) {
            $id = RA::newId();
            RA::commit([['path' => 'tr_routes/' . $id, 'mode' => 'create', 'fields' => $fields + ['id' => $id, 'createdAt' => true, 'updatedAt' => true]]]);
        } else {
            RA::commit([['path' => 'tr_routes/' . $id, 'mode' => 'update', 'fields' => $fields + ['updatedAt' => true]]]);
        }
        self::syncDepartures($company, $id, $fields + ['id' => $id], $now);
        return $id;
    }

    /** The fields a route is saved from (used to switch it on / off without the form). */
    public static function routeOwnFields(array $route)
    {
        return array_intersect_key($route, array_flip(['from', 'to', 'durationMin', 'classes', 'times', 'active']));
    }

    /**
     * What stops a route from being deleted (user, 22 Dec): tickets still to be honoured, i.e. booked or open tickets of the
     * route within their validity (a coming departure, or one to rebook). Their number; 0 = the route can go.
     */
    public static function routeTicketsLeft($routeId, \DateTimeInterface $now)
    {
        return count(array_filter(RA::query('tr_bookings', ['routeId' => (string)$routeId], 5000), function ($b) use ($now) {
            return in_array(self::state($b), ['booked', 'open'], true) && self::valid($b, $now);
        }));
    }

    /**
     * Deletes a route without tickets left: its coming departures (none sold) go first, as when it is switched off, then the
     * route. Past departures and tickets stay for the history and the reports. True, or the number of tickets left.
     */
    public static function deleteRoute(array $company, $routeId, array $route, \DateTimeInterface $now)
    {
        $left = self::routeTicketsLeft($routeId, $now);
        if ($left > 0) {
            return $left;
        }
        self::syncDepartures($company, $routeId, ['active' => false] + $route, $now);
        RA::commit([['path' => 'tr_routes/' . $routeId, 'mode' => 'delete']]);
        return true;
    }

    /* ------------------------------------------------------------ departures (T5; the same plan as the admin's job) */

    public static function departureId($routeId, \DateTimeInterface $localAt)
    {
        return $routeId . '_' . $localAt->format('Ymd') . '_' . $localAt->format('Hi');
    }

    /** The departures of one route for [from, from + days) in the zone: [id => fields] (as the admin's Travel::plan). */
    public static function plan(array $route, $routeId, \DateTimeInterface $from, $days, $zone)
    {
        $tz = new \DateTimeZone($zone);
        $start = \DateTimeImmutable::createFromInterface($from);
        $day = $start->setTimezone($tz)->setTime(0, 0);
        $classes = [];
        foreach ((array)($route['classes'] ?? []) as $c) {
            if (is_array($c) && preg_match('/^[a-z0-9_]{1,30}$/', (string)($c['key'] ?? '')) && is_numeric($c['seats'] ?? null) && (int)$c['seats'] > 0 && is_numeric($c['price'] ?? null)) {
                $classes[] = ['key' => $c['key'], 'name' => (string)($c['name'] ?? $c['key']), 'price' => RA::num($c['price']), 'seats' => (int)$c['seats']];
            }
        }
        if (!$classes) {
            return [];
        }
        $out = [];
        for ($i = 0; $i < $days; $i++) {
            $d = $day->modify('+' . $i . ' days');
            $dow = self::DAYS[(int)$d->format('N') - 1];
            foreach ((array)($route['times'] ?? []) as $t) {
                if (!is_array($t) || !preg_match('/^([01][0-9]|2[0-3]):([0-5][0-9])$/', (string)($t['time'] ?? ''), $m)) {
                    continue;
                }
                $on = array_values(array_intersect((array)($t['days'] ?? self::DAYS), self::DAYS));
                if (!in_array($dow, $on ?: self::DAYS, true)) {
                    continue;
                }
                $local = $d->setTime((int)$m[1], (int)$m[2]);
                if ($local <= $start) {
                    continue;
                }
                $id = self::departureId($routeId, $local);
                $out[$id] = [
                    'id' => $id, 'routeId' => (string)$routeId, 'companyId' => (string)($route['companyId'] ?? ''), 'sectionId' => (string)($route['sectionId'] ?? ''),
                    'regionId' => (string)($route['regionId'] ?? ''), 'currency' => (string)($route['currency'] ?? ''),
                    'from' => $route['from'] ?? [], 'to' => $route['to'] ?? [], 'durationMin' => (int)($route['durationMin'] ?? 0),
                    'departAt' => $local->setTimezone(new \DateTimeZone('UTC')), 'date' => $local->format('Y-m-d'), 'time' => $local->format('H:i'), 'zone' => $zone,
                    'classes' => $classes, 'booked' => array_fill_keys(array_column($classes, 'key'), 0), 'nextNumber' => 1, 'status' => 'scheduled',
                ];
            }
        }
        return $out;
    }

    public static function soldOn(array $dep)
    {
        return array_sum(array_map('intval', (array)($dep['booked'] ?? [])));
    }

    /**
     * After a route is saved: its future departures WITHOUT bookings follow the route (new times, prices, seats; removed
     * when the route no longer makes them or is switched off); the missing ones are made (an approved, switched-on company
     * only). A departure with bookings is never changed: the company cancels it if needed (T15). One transaction per 150.
     */
    public static function syncDepartures(array $company, $routeId, array $route, \DateTimeInterface $now)
    {
        $want = [];
        if (self::approved($company) && ($company['isActive'] ?? true) !== false && ($route['active'] ?? false) === true) {
            $s = self::settings((string)($company['regionId'] ?? ''));
            $want = self::plan($route, $routeId, $now, $s['departuresAheadDays'], $s['zone']);
        }
        $existing = array_keys(array_filter(RA::query('tr_departures', ['routeId' => (string)$routeId], 5000), function ($d) use ($now) {
            return ($d['status'] ?? '') === 'scheduled' && ($d['departAt'] ?? null) instanceof \DateTimeInterface && $d['departAt'] > $now;
        }));
        $ids = array_values(array_unique(array_merge($existing, array_keys($want))));
        $result = ['created' => 0, 'updated' => 0, 'removed' => 0];
        foreach (array_chunk($ids, 150) as $chunk) {
            $r = RA::transact(function ($read) use ($chunk, $want) {
                $docs = $read(array_map(function ($id) { return 'tr_departures/' . $id; }, $chunk));
                $writes = [];
                $n = ['created' => 0, 'updated' => 0, 'removed' => 0];
                foreach ($chunk as $id) {
                    $have = $docs['tr_departures/' . $id];
                    if ($have && (self::soldOn($have) > 0 || ($have['status'] ?? '') !== 'scheduled')) {
                        continue;   // sold seats or no longer scheduled: kept as it is
                    }
                    if (isset($want[$id])) {
                        $writes[] = ['path' => 'tr_departures/' . $id, 'mode' => $have ? 'update' : 'create', 'fields' => $want[$id] + ($have ? ['updatedAt' => true] : ['createdAt' => true])];
                        $n[$have ? 'updated' : 'created']++;
                    } elseif ($have) {
                        $writes[] = ['path' => 'tr_departures/' . $id, 'mode' => 'delete'];
                        $n['removed']++;
                    }
                }
                return ['writes' => $writes, 'result' => $n];
            });
            foreach ((array)$r as $k => $v) {
                $result[$k] += (int)$v;
            }
        }
        return $result;
    }

    /** The company's departures between two UTC instants, the earliest first: [id => departure]. */
    public static function departures($companyId, \DateTimeInterface $from = null, \DateTimeInterface $to = null)
    {
        $rows = array_filter(RA::query('tr_departures', ['companyId' => (string)$companyId], 10000), function ($d) use ($from, $to) {
            $at = $d['departAt'] ?? null;
            return $at instanceof \DateTimeInterface && (!$from || $at >= $from) && (!$to || $at <= $to);
        });
        uasort($rows, function ($a, $b) { return RA::ts($a['departAt'] ?? null) <=> RA::ts($b['departAt'] ?? null); });
        return $rows;
    }

    public static function departure($companyId, $id)
    {
        $d = is_string($id) && preg_match(RA::ID, $id) ? RA::get('tr_departures/' . $id) : null;
        return $d && ($d['companyId'] ?? '') === (string)$companyId ? $d + ['id' => $id] : null;
    }

    /** The departure's class {key, name, price, seats} and the seats left in it. */
    public static function classOf(array $dep, $key)
    {
        foreach ((array)($dep['classes'] ?? []) as $c) {
            if (($c['key'] ?? '') === $key) {
                return [$c, max(0, (int)$c['seats'] - (int)(($dep['booked'] ?? [])[$key] ?? 0))];
            }
        }
        return [null, 0];
    }

    /** The tickets on a departure (booked, boarded, refunded; not a cancelled one, which left it), by passenger number: [code => booking]. */
    public static function manifest($companyId, $departureId)
    {
        $rows = array_filter(RA::query('tr_bookings', ['companyId' => (string)$companyId, 'departureId' => (string)$departureId], 1000), function ($b) {
            return in_array(self::state($b), ['booked', 'boarded', 'refunded'], true);
        });
        uasort($rows, function ($a, $b) { return ((int)(($a['passengers'][0]['number'] ?? 0))) <=> ((int)(($b['passengers'][0]['number'] ?? 0))); });
        return $rows;
    }

    /* ------------------------------------------------------------ bookings */

    public static function newCode()
    {
        $s = '';
        for ($i = 0; $i < 6; $i++) {
            $s .= self::CODE_CHARS[random_int(0, strlen(self::CODE_CHARS) - 1)];
        }
        return 'TRV-' . $s;
    }

    /** A code as typed or scanned (spaces, small letters, without "TRV-"). */
    public static function normalizeCode($code)
    {
        $c = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string)$code));
        if (strpos($c, 'TRV') === 0) {
            $c = substr($c, 3);
        }
        return preg_match('/^[A-Z0-9]{6}$/', $c) ? 'TRV-' . $c : '';
    }

    public static function bookings($companyId)
    {
        $rows = RA::query('tr_bookings', ['companyId' => (string)$companyId], 20000);
        uasort($rows, function ($a, $b) { return RA::ts($b['createdAt'] ?? null) <=> RA::ts($a['createdAt'] ?? null); });
        return $rows;
    }

    public static function booking($companyId, $code)
    {
        $code = self::normalizeCode($code);
        $b = $code !== '' ? RA::get('tr_bookings/' . $code) : null;
        return $b && ($b['companyId'] ?? '') === (string)$companyId ? $b + ['id' => $code] : null;
    }

    public static function state(array $b)
    {
        return in_array($b['status'] ?? '', self::BOOKING_STATUSES, true) ? $b['status'] : 'booked';
    }

    /** A booked ticket whose departure has gone without boarding: it can still be rebooked within its validity (T10). */
    public static function missed(array $b, \DateTimeInterface $now)
    {
        return self::state($b) === 'booked' && ($b['departAt'] ?? null) instanceof \DateTimeInterface && $b['departAt'] < $now;
    }

    public static function valid(array $b, \DateTimeInterface $now)
    {
        return !(($b['validUntil'] ?? null) instanceof \DateTimeInterface) || $b['validUntil'] >= $now;
    }

    /**
     * A counter sale (T7: paid at the counter, no commission): $n passengers in one class of a scheduled departure to come;
     * each passenger gets the next number of the departure (T16). One transaction (the seats read again). Returns the code;
     * a DomainException's message is shown.
     */
    public static function sell(array $company, array $user, $departureId, $classKey, array $passengers, \DateTimeInterface $now)
    {
        if (!self::approved($company)) {
            throw new \DomainException(trans('lang.trs_not_approved_action'));
        }
        $list = [];
        foreach (array_values($passengers) as $p) {
            $name = is_array($p) ? mb_substr(trim((string)($p['name'] ?? '')), 0, 80) : '';
            if ($name !== '') {
                $list[] = ['name' => $name, 'phone' => mb_substr(preg_replace('/[^0-9+ ]/', '', (string)($p['phone'] ?? '')), 0, 20)];
            }
        }
        if (!$list || count($list) > self::MAX_PASSENGERS) {
            throw new \DomainException(trans('lang.trs_err_passengers', ['max' => self::MAX_PASSENGERS]));
        }
        $settings = self::settings((string)($company['regionId'] ?? ''));
        $validUntil = \DateTimeImmutable::createFromInterface($now)->modify('+' . self::validityDays($company, $settings) . ' days');
        $by = (string)($user['email'] ?? $user['id']);
        $res = RA::transact(function ($read) use ($company, $departureId, $classKey, $list, $now, $validUntil, $user, $by) {
            $dep = $read(['tr_departures/' . $departureId])['tr_departures/' . $departureId];
            if (!$dep || ($dep['companyId'] ?? '') !== (string)$company['id'] || ($dep['status'] ?? '') !== 'scheduled' || !(($dep['departAt'] ?? null) instanceof \DateTimeInterface) || $dep['departAt'] <= $now) {
                return ['writes' => [], 'result' => 'departure'];
            }
            [$class, $left] = self::classOf($dep, $classKey);
            if (!$class) {
                return ['writes' => [], 'result' => 'class'];
            }
            if ($left < count($list)) {
                return ['writes' => [], 'result' => 'seats:' . $left];
            }
            $code = self::newCode();
            $next = max(1, (int)($dep['nextNumber'] ?? 1));
            $pax = [];
            foreach ($list as $i => $p) {
                $pax[] = ['number' => $next + $i, 'name' => $p['name'], 'phone' => $p['phone'], 'class' => $class['key'], 'className' => $class['name']];
            }
            $amount = RA::num(round((float)$class['price'] * count($pax), in_array($dep['currency'] ?? '', RA::ZERO_DECIMAL, true) ? 0 : 2));
            return ['result' => $code, 'writes' => [
                ['path' => 'tr_departures/' . $departureId, 'mode' => 'update', 'fields' => [
                    'booked.' . $class['key'] => (int)(($dep['booked'] ?? [])[$class['key']] ?? 0) + count($pax), 'nextNumber' => $next + count($pax), 'updatedAt' => true]],
                ['path' => 'tr_bookings/' . $code, 'mode' => 'create', 'fields' => [
                    'id' => $code, 'code' => $code, 'companyId' => (string)$company['id'], 'sectionId' => (string)($dep['sectionId'] ?? ''), 'regionId' => (string)($dep['regionId'] ?? ''),
                    'currency' => (string)($dep['currency'] ?? ''), 'routeId' => (string)($dep['routeId'] ?? ''), 'departureId' => (string)$departureId,
                    'departureDate' => (string)($dep['date'] ?? ''), 'departureTime' => (string)($dep['time'] ?? ''), 'departAt' => $dep['departAt'],
                    'from' => $dep['from'] ?? [], 'to' => $dep['to'] ?? [], 'classKey' => $class['key'], 'className' => $class['name'],
                    'passengers' => $pax, 'unitPrice' => $class['price'], 'amount' => $amount, 'commission' => 0, 'companyShare' => 0,
                    'channel' => 'counter', 'status' => 'booked', 'customerId' => '', 'soldBy' => (string)$user['id'], 'soldByName' => $by,
                    'validUntil' => $validUntil, 'history' => [], 'createdAt' => true, 'updatedAt' => true]],
            ]];
        });
        if ($res === 'departure') {
            throw new \DomainException(trans('lang.trs_err_departure'));
        }
        if ($res === 'class') {
            throw new \DomainException(trans('lang.trs_err_class_missing'));
        }
        if (is_string($res) && strpos($res, 'seats:') === 0) {
            throw new \DomainException(trans('lang.trs_err_seats', ['n' => (int)substr($res, 6)]));
        }
        if (!is_string($res) || strpos($res, 'TRV-') !== 0) {
            throw new \RuntimeException('sell: ' . json_encode($res));
        }
        return $res;
    }

    /** Boarding (T11): the operator confirms it and the ticket is used. A DomainException's message is shown. */
    public static function board(array $company, array $user, $code, \DateTimeInterface $now)
    {
        $code = self::normalizeCode($code);
        $res = RA::transact(function ($read) use ($company, $user, $code, $now) {
            $b = $code !== '' ? $read(['tr_bookings/' . $code])['tr_bookings/' . $code] : null;
            if (!$b || ($b['companyId'] ?? '') !== (string)$company['id']) {
                return ['writes' => [], 'result' => 'missing'];
            }
            if (self::state($b) !== 'booked') {
                return ['writes' => [], 'result' => 'state:' . self::state($b)];
            }
            $dep = $read(['tr_departures/' . $b['departureId']])['tr_departures/' . $b['departureId']];
            if (!$dep || ($dep['status'] ?? '') === 'cancelled') {
                return ['writes' => [], 'result' => 'cancelled'];
            }
            return ['result' => 'ok', 'writes' => [['path' => 'tr_bookings/' . $code, 'mode' => 'update', 'fields' => [
                'status' => 'boarded', 'boardedAt' => \DateTimeImmutable::createFromInterface($now), 'boardedBy' => (string)($user['email'] ?? $user['id']),
                'boardedById' => (string)$user['id'], 'updatedAt' => true]]]];
        });
        if ($res === 'missing') {
            throw new \DomainException(trans('lang.trs_err_ticket'));
        }
        if ($res === 'cancelled') {
            throw new \DomainException(trans('lang.trs_err_board_cancelled'));
        }
        if (is_string($res) && strpos($res, 'state:') === 0) {
            throw new \DomainException(trans('lang.trs_err_board_state', ['state' => trans('lang.trs_booking_' . substr($res, 6))]));
        }
        return $code;
    }

    /** A counter ticket cancelled (T10: no refund; it stays "to rebook" until the end of its validity; its seats are freed). */
    public static function cancelTicket(array $company, array $user, $code, \DateTimeInterface $now)
    {
        $res = RA::transact(function ($read) use ($company, $user, $code, $now) {
            $b = $read(['tr_bookings/' . $code])['tr_bookings/' . $code];
            if (!$b || ($b['companyId'] ?? '') !== (string)$company['id'] || ($b['channel'] ?? '') !== 'counter') {
                return ['writes' => [], 'result' => 'missing'];
            }
            if (self::state($b) !== 'booked' || self::missed($b, $now)) {
                return ['writes' => [], 'result' => 'state'];
            }
            $dep = $read(['tr_departures/' . $b['departureId']])['tr_departures/' . $b['departureId']];
            $writes = [];
            $n = count((array)($b['passengers'] ?? []));
            if ($dep && ($dep['status'] ?? '') === 'scheduled') {
                $writes[] = ['path' => 'tr_departures/' . $b['departureId'], 'mode' => 'update', 'fields' => [
                    'booked.' . $b['classKey'] => max(0, (int)(($dep['booked'] ?? [])[$b['classKey']] ?? 0) - $n), 'updatedAt' => true]];
            }
            $history = array_values((array)($b['history'] ?? []));
            $history[] = ['kind' => 'cancel', 'at' => \DateTimeImmutable::createFromInterface($now), 'by' => (string)($user['email'] ?? $user['id']), 'from' => (string)$b['departureId']];
            $writes[] = ['path' => 'tr_bookings/' . $code, 'mode' => 'update', 'fields' => ['status' => 'open', 'history' => $history, 'updatedAt' => true]];
            return ['result' => 'ok', 'writes' => $writes];
        });
        if ($res !== 'ok') {
            throw new \DomainException(trans($res === 'missing' ? 'lang.trs_err_ticket' : 'lang.trs_err_cancel_state'));
        }
    }

    /**
     * What moving a ticket to another departure costs (T10 rebook / T12 reschedule / T17): the company's fee (rescheduling
     * a ticket still booked, rebooking a cancelled or missed one) and the price difference when the new class price is
     * higher (nothing back when lower). ['kind', 'fee', 'diff', 'newAmount'].
     */
    public static function moveCost(array $company, array $b, array $newDep, \DateTimeInterface $now)
    {
        $cur = (string)($b['currency'] ?? '');
        $kind = self::state($b) === 'booked' && !self::missed($b, $now) ? 'reschedule' : 'rebook';
        $fee = self::feeOn($company[$kind === 'reschedule' ? 'rescheduleFee' : 'rebookingFee'] ?? null, $b['amount'] ?? 0, $cur);
        [$class] = self::classOf($newDep, (string)($b['classKey'] ?? ''));
        $newTotal = $class ? round((float)$class['price'] * count((array)($b['passengers'] ?? [])), in_array($cur, RA::ZERO_DECIMAL, true) ? 0 : 2) : 0;
        $diff = max(0, $newTotal - (float)($b['amount'] ?? 0));
        return ['kind' => $kind, 'fee' => $fee, 'diff' => RA::num($diff), 'newAmount' => RA::num(max((float)($b['amount'] ?? 0), $newTotal))];
    }

    /**
     * A counter ticket moved to another departure of the same route, within its validity (T10, T12: as many times as
     * wanted). The fee and the difference are paid at the counter; they are written in the ticket's history. New numbers
     * on the new departure; the seats of the old one are freed. Returns the cost; a DomainException's message is shown.
     */
    public static function moveTicket(array $company, array $user, $code, $newDepartureId, \DateTimeInterface $now)
    {
        $res = RA::transact(function ($read) use ($company, $user, $code, $newDepartureId, $now) {
            $b = $read(['tr_bookings/' . $code])['tr_bookings/' . $code];
            if (!$b || ($b['companyId'] ?? '') !== (string)$company['id'] || ($b['channel'] ?? '') !== 'counter') {
                return ['writes' => [], 'result' => 'missing'];
            }
            if (!in_array(self::state($b), ['booked', 'open'], true) || !self::valid($b, $now)) {
                return ['writes' => [], 'result' => 'state'];
            }
            if ((string)$newDepartureId === (string)$b['departureId']) {
                return ['writes' => [], 'result' => 'same'];
            }
            $paths = ['tr_departures/' . $newDepartureId, 'tr_departures/' . $b['departureId']];
            $docs = $read($paths);
            $new = $docs[$paths[0]];
            $old = $docs[$paths[1]];
            if (!$new || ($new['companyId'] ?? '') !== (string)$company['id'] || ($new['routeId'] ?? '') !== (string)($b['routeId'] ?? '') || ($new['status'] ?? '') !== 'scheduled'
                || !(($new['departAt'] ?? null) instanceof \DateTimeInterface) || $new['departAt'] <= $now) {
                return ['writes' => [], 'result' => 'departure'];
            }
            if (($b['validUntil'] ?? null) instanceof \DateTimeInterface && $new['departAt'] > $b['validUntil']) {
                return ['writes' => [], 'result' => 'validity'];
            }
            $n = count((array)($b['passengers'] ?? []));
            [$class, $left] = self::classOf($new, (string)$b['classKey']);
            if (!$class) {
                return ['writes' => [], 'result' => 'class'];
            }
            if ($left < $n) {
                return ['writes' => [], 'result' => 'seats:' . $left];
            }
            $cost = self::moveCost($company, $b, $new, $now);
            $writes = [];
            if ($cost['kind'] === 'reschedule' && $old && ($old['status'] ?? '') === 'scheduled') {
                $writes[] = ['path' => $paths[1], 'mode' => 'update', 'fields' => [
                    'booked.' . $b['classKey'] => max(0, (int)(($old['booked'] ?? [])[$b['classKey']] ?? 0) - $n), 'updatedAt' => true]];
            }
            $next = max(1, (int)($new['nextNumber'] ?? 1));
            $pax = [];
            foreach (array_values((array)$b['passengers']) as $i => $p) {
                $pax[] = ['number' => $next + $i, 'name' => (string)($p['name'] ?? ''), 'phone' => (string)($p['phone'] ?? ''), 'class' => $class['key'], 'className' => $class['name']];
            }
            $writes[] = ['path' => $paths[0], 'mode' => 'update', 'fields' => [
                'booked.' . $class['key'] => (int)(($new['booked'] ?? [])[$class['key']] ?? 0) + $n, 'nextNumber' => $next + $n, 'updatedAt' => true]];
            $history = array_values((array)($b['history'] ?? []));
            $history[] = ['kind' => $cost['kind'], 'at' => \DateTimeImmutable::createFromInterface($now), 'by' => (string)($user['email'] ?? $user['id']),
                'from' => (string)$b['departureId'], 'to' => (string)$newDepartureId, 'toLabel' => trim(($new['date'] ?? '') . ' ' . ($new['time'] ?? '')),
                'fee' => $cost['fee'], 'diff' => $cost['diff'], 'paidAt' => 'counter'];
            $writes[] = ['path' => 'tr_bookings/' . $code, 'mode' => 'update', 'fields' => [
                'status' => 'booked', 'departureId' => (string)$newDepartureId, 'departureDate' => (string)($new['date'] ?? ''), 'departureTime' => (string)($new['time'] ?? ''),
                'departAt' => $new['departAt'], 'passengers' => $pax, 'amount' => $cost['newAmount'], 'history' => $history, 'updatedAt' => true]];
            return ['result' => $cost, 'writes' => $writes];
        });
        if (is_array($res)) {
            return $res;
        }
        if (is_string($res) && strpos($res, 'seats:') === 0) {
            throw new \DomainException(trans('lang.trs_err_seats', ['n' => (int)substr($res, 6)]));
        }
        $msg = ['missing' => 'trs_err_ticket', 'state' => 'trs_err_move_state', 'same' => 'trs_err_move_same', 'departure' => 'trs_err_departure',
            'validity' => 'trs_err_move_validity', 'class' => 'trs_err_class_missing'][$res] ?? 'trs_err_ticket';
        throw new \DomainException(trans('lang.' . $msg));
    }

    /**
     * A departure cancelled by the company (T15): each ticket still on it is refunded in full. Paid through Spideli (website,
     * app): the customer's wallet gets what was paid (paidTotal, else amount); the company's share comes back from its
     * owner's wallet (which may go below zero) and Spideli gives its commission back; the customer is told. At the counter:
     * marked refunded, the company pays it back at its counter. One transaction. Returns ['online' => n, 'counter' => n].
     */
    public static function cancelDeparture(array $company, array $user, $departureId, $reason, \DateTimeInterface $now)
    {
        $reason = mb_substr(trim((string)$reason), 0, 300);
        if ($reason === '') {
            throw new \DomainException(trans('lang.trs_err_reason'));
        }
        $ids = array_keys(array_filter(RA::query('tr_bookings', ['departureId' => (string)$departureId], 1000), function ($b) use ($company) {
            return ($b['companyId'] ?? '') === (string)$company['id'] && self::state($b) === 'booked';
        }));
        $owner = self::ownerUid($company);
        $res = RA::transact(function ($read) use ($company, $user, $departureId, $reason, $now, $ids, $owner) {
            $dep = $read(['tr_departures/' . $departureId])['tr_departures/' . $departureId];
            if (!$dep || ($dep['companyId'] ?? '') !== (string)$company['id']) {
                return ['writes' => [], 'result' => 'missing'];
            }
            if (($dep['status'] ?? '') !== 'scheduled') {
                return ['writes' => [], 'result' => 'state'];
            }
            $docs = $ids ? $read(array_map(function ($id) { return 'tr_bookings/' . $id; }, $ids)) : [];
            $refunds = [];   // customer uid => amount
            $share = 0.0;
            $writes = [];
            $count = ['online' => 0, 'counter' => 0];
            $stamp = \DateTimeImmutable::createFromInterface($now);
            $cur = (string)($dep['currency'] ?? '');
            $d = in_array($cur, RA::ZERO_DECIMAL, true) ? 0 : 2;
            $notes = [];
            foreach ($docs as $path => $b) {
                if (!$b || self::state($b) !== 'booked' || ($b['departureId'] ?? '') !== (string)$departureId) {
                    continue;   // moved or used since the list was read
                }
                $code = substr($path, strlen('tr_bookings/'));
                $online = ($b['channel'] ?? '') !== 'counter' && preg_match(RA::ID, (string)($b['customerId'] ?? ''));
                $paid = round((float)($b['paidTotal'] ?? $b['amount'] ?? 0), $d);
                $writes[] = ['path' => $path, 'mode' => 'update', 'fields' => [
                    'status' => 'refunded', 'refunded' => RA::num($paid), 'refundedAt' => $stamp, 'refundedBy' => 'company',
                    'refundReason' => 'departure_cancelled', 'refundTo' => $online ? 'wallet' : 'counter', 'updatedAt' => true]];
                if ($online) {
                    $count['online']++;
                    $cid = (string)$b['customerId'];
                    $refunds[$cid] = ($refunds[$cid] ?? 0) + $paid;
                    $s = round((float)($b['companyShareTotal'] ?? $b['companyShare'] ?? 0), $d);
                    $share += $s;
                    $writes[] = ['path' => 'wallet/' . $code . '_rf', 'mode' => 'create', 'fields' => [
                        'id' => $code . '_rf', 'user_id' => $cid, 'amount' => RA::num($paid), 'isTopUp' => true, 'note' => 'Travel departure cancelled: refund',
                        'payment_method' => 'Wallet', 'payment_status' => 'success', 'transactionUser' => 'customer', 'serviceType' => self::FLAG, 'order_id' => $code, 'date' => true]];
                    if ($s > 0 && $owner !== '') {
                        $writes[] = ['path' => 'wallet/' . $code . '_rc', 'mode' => 'create', 'fields' => [
                            'id' => $code . '_rc', 'user_id' => $owner, 'amount' => RA::num($s), 'isTopUp' => false, 'note' => 'Travel departure cancelled: ticket refunded',
                            'payment_method' => 'Wallet', 'payment_status' => 'success', 'transactionUser' => 'company', 'serviceType' => self::FLAG, 'order_id' => $code, 'date' => true]];
                    }
                    $notes[] = [$cid, $code];
                } else {
                    $count['counter']++;
                }
            }
            $users = $read(array_merge(array_map(function ($u) { return 'users/' . $u; }, array_keys($refunds)), $share > 0 && $owner !== '' ? ['users/' . $owner] : []));
            foreach ($refunds as $cid => $amount) {
                $u = $users['users/' . $cid] ?? null;
                if (!$u) {
                    return ['writes' => [], 'result' => 'customer'];
                }
                $bal = is_numeric($u['wallet_amount'] ?? null) ? (float)$u['wallet_amount'] : 0.0;
                $writes[] = ['path' => 'users/' . $cid, 'mode' => 'update', 'fields' => ['wallet_amount' => RA::num(round($bal + $amount, $d))]];
            }
            if ($share > 0 && $owner !== '') {
                $u = $users['users/' . $owner] ?? null;
                if (!$u) {
                    return ['writes' => [], 'result' => 'owner'];
                }
                $bal = is_numeric($u['wallet_amount'] ?? null) ? (float)$u['wallet_amount'] : 0.0;
                $writes[] = ['path' => 'users/' . $owner, 'mode' => 'update', 'fields' => ['wallet_amount' => RA::num(round($bal - $share, $d))]];   // may go below zero (T15)
            }
            $when = trim(($dep['date'] ?? '') . ' ' . ($dep['time'] ?? ''));
            $line = self::place($dep['from'] ?? []) . ' - ' . self::place($dep['to'] ?? []);
            foreach ($notes as [$cid, $code]) {
                $writes[] = ['path' => 'users/' . $cid . '/notifications/' . RA::newId(), 'mode' => 'create', 'fields' => [
                    'type' => 'tr_departure_cancelled', 'title' => 'Your trip was cancelled',
                    'body' => (string)($company['name'] ?? '') . ' cancelled the departure ' . $line . ' of ' . $when . '. Ticket ' . $code . ' was refunded in full to your Spideli wallet.',
                    'category' => 'account', 'source' => 'travel', 'read' => false, 'createdAt' => true, 'data' => ['type' => 'tr_departure_cancelled', 'bookingId' => $code]]];
            }
            if (count($writes) > 480) {
                return ['writes' => [], 'result' => 'large'];
            }
            array_unshift($writes, ['path' => 'tr_departures/' . $departureId, 'mode' => 'update', 'fields' => [
                'status' => 'cancelled', 'cancelledAt' => $stamp, 'cancelledBy' => (string)($user['email'] ?? $user['id']), 'cancelReason' => $reason, 'updatedAt' => true]]);
            return ['result' => $count, 'writes' => $writes];
        });
        if (is_array($res)) {
            return $res;
        }
        if ($res === 'state') {
            throw new \DomainException(trans('lang.trs_err_cancel_departure_state'));
        }
        if ($res === 'missing') {
            throw new \DomainException(trans('lang.trs_err_departure'));
        }
        throw new \RuntimeException('cancelDeparture: ' . json_encode($res));
    }

    /* ------------------------------------------------------------ withdrawals (T2; as the agencies') */

    public static function withdrawals($companyId)
    {
        $rows = RA::query('tr_withdrawals', ['companyId' => (string)$companyId], 500);
        uasort($rows, function ($a, $b) { return RA::ts($b['createdAt'] ?? null) <=> RA::ts($a['createdAt'] ?? null); });
        return $rows;
    }

    /**
     * Asks for a withdrawal, in ONE transaction that reads the owner's balance: users.wallet_amount - amount, the line
     * wallet/{id}_w (pending) and tr_withdrawals/{id} (pending); the admin pays it or rejects it (Travel > Withdrawals).
     */
    public static function requestWithdrawal(array $company, $ownerUid, $amount, $method, $note)
    {
        if (!self::approved($company)) {
            throw new \DomainException(trans('lang.trs_not_approved_action'));
        }
        $currency = RA::currencyOf((string)($company['regionId'] ?? ''));
        $d = in_array($currency, RA::ZERO_DECIMAL, true) ? 0 : 2;
        if (!is_numeric($amount) || (float)$amount <= 0) {
            throw new \DomainException(trans('lang.re_wd_err_amount'));
        }
        $amount = round((float)$amount, $d);
        $min = self::settings((string)($company['regionId'] ?? ''))['minWithdrawal'];
        if ($min !== null && $amount < $min) {
            throw new \DomainException(trans('lang.re_wd_err_min', ['amount' => RA::amount($min, $currency)]));
        }
        $methods = RA::withdrawMethods($ownerUid);
        if (!isset($methods[$method])) {
            throw new \DomainException(trans('lang.re_wd_err_method'));
        }
        $id = 'trw_' . (int)round(microtime(true) * 1000) . '_' . strtolower(substr(preg_replace('/[^a-z0-9]/i', '', RA::newId() . RA::newId()), 0, 10));
        $note = mb_substr(trim((string)$note), 0, 500);
        $res = RA::transact(function ($read) use ($ownerUid, $amount, $d, $id, $method, $methods, $note, $company, $currency) {
            $u = $read(['users/' . $ownerUid])['users/' . $ownerUid];
            if (!$u || ($u['role'] ?? '') !== 'transport_company') {
                return ['writes' => [], 'result' => 'noowner'];
            }
            $balance = is_numeric($u['wallet_amount'] ?? null) ? (float)$u['wallet_amount'] : 0.0;
            if ($balance + 0.0001 < $amount) {
                return ['writes' => [], 'result' => 'low'];
            }
            return ['result' => $id, 'writes' => [
                ['path' => 'users/' . $ownerUid, 'mode' => 'update', 'fields' => ['wallet_amount' => RA::num(round($balance - $amount, $d))]],
                ['path' => 'wallet/' . $id . '_w', 'mode' => 'create', 'fields' => [
                    'id' => $id . '_w', 'user_id' => (string)$ownerUid, 'amount' => RA::num($amount), 'isTopUp' => false,
                    'note' => 'Withdrawal request', 'payment_method' => $methods[$method]['label'], 'payment_status' => 'Pending',
                    'transactionUser' => 'company', 'serviceType' => self::FLAG, 'order_id' => $id, 'date' => true]],
                ['path' => 'tr_withdrawals/' . $id, 'mode' => 'create', 'fields' => [
                    'id' => $id, 'companyId' => (string)$company['id'], 'userId' => (string)$ownerUid, 'amount' => RA::num($amount), 'currency' => $currency,
                    'method' => $method, 'details' => $methods[$method]['details'], 'note' => $note, 'status' => 'pending',
                    'adminNote' => '', 'paymentReference' => '', 'regionId' => (string)($company['regionId'] ?? ''), 'sectionId' => (string)($company['sectionId'] ?? ''),
                    'createdAt' => true, 'updatedAt' => true]],
            ]];
        });
        if ($res === 'low') {
            throw new \DomainException(trans('lang.re_wd_err_balance'));
        }
        if (!is_string($res) || strpos($res, 'trw_') !== 0) {
            throw new \RuntimeException('withdrawal: ' . json_encode($res));
        }
        return $res;
    }

    /* ------------------------------------------------------------ reports (statistics) */

    /** The company's figures for [from, to] (UTC): per route, per channel, money and activity. */
    public static function report(array $company, \DateTimeInterface $from, \DateTimeInterface $to)
    {
        $in = function ($at) use ($from, $to) { return $at instanceof \DateTimeInterface && $at >= $from && $at <= $to; };
        $routes = self::routes($company['id']);
        $byRoute = [];
        foreach (self::departures($company['id'], $from, $to) as $d) {
            if (($d['status'] ?? '') === 'cancelled') {
                $byRoute[(string)($d['routeId'] ?? '')]['cancelled'] = ($byRoute[(string)($d['routeId'] ?? '')]['cancelled'] ?? 0) + 1;
                continue;
            }
            $k = (string)($d['routeId'] ?? '');
            $r = &$byRoute[$k];
            $r = ($r ?? []) + ['departures' => 0, 'seats' => 0, 'sold' => 0, 'cancelled' => 0, 'name' => self::place($d['from'] ?? []) . ' → ' . self::place($d['to'] ?? [])];
            $r['departures']++;
            $r['seats'] += array_sum(array_map(function ($c) { return (int)($c['seats'] ?? 0); }, (array)($d['classes'] ?? [])));
            $r['sold'] += self::soldOn($d);
            unset($r);
        }
        $byChannel = [];
        $money = ['online' => 0.0, 'commission' => 0.0, 'share' => 0.0, 'counter' => 0.0, 'fees' => 0.0, 'refunded' => 0.0];
        $act = ['tickets' => 0, 'passengers' => 0, 'boarded' => 0, 'moves' => 0, 'cancelled' => 0, 'refunded' => 0];
        foreach (self::bookings($company['id']) as $b) {
            if (!$in($b['createdAt'] ?? null)) {
                continue;
            }
            $ch = in_array($b['channel'] ?? '', ['app', 'website', 'counter'], true) ? $b['channel'] : 'app';
            $st = self::state($b);
            $n = count((array)($b['passengers'] ?? []));
            $x = &$byChannel[$ch];
            $x = ($x ?? []) + ['tickets' => 0, 'passengers' => 0, 'amount' => 0.0];
            $x['tickets']++;
            $x['passengers'] += $n;
            $act['tickets']++;
            $act['passengers'] += $n;
            $act['boarded'] += $st === 'boarded' ? 1 : 0;
            $act['refunded'] += $st === 'refunded' ? 1 : 0;
            foreach ((array)($b['history'] ?? []) as $h) {
                $act[($h['kind'] ?? '') === 'cancel' ? 'cancelled' : 'moves']++;
                $money['fees'] += (float)($h['fee'] ?? 0);
            }
            if ($st === 'refunded') {
                $money['refunded'] += (float)($b['refunded'] ?? 0);
            } else {
                $x['amount'] += (float)($b['amount'] ?? 0);
                if ($ch === 'counter') {
                    $money['counter'] += (float)($b['amount'] ?? 0);
                } else {
                    $money['online'] += (float)($b['amount'] ?? 0);
                    $money['commission'] += (float)($b['commission'] ?? 0);
                    $money['share'] += (float)($b['companyShare'] ?? 0);
                }
            }
            unset($x);
        }
        return ['routes' => $routes, 'byRoute' => $byRoute, 'byChannel' => $byChannel, 'money' => $money, 'activity' => $act];
    }

    /* ------------------------------------------------------------ display */

    public static function place($p)
    {
        if (!is_array($p)) {
            return (string)$p;
        }
        return trim((string)($p['city'] ?? '') . (!empty($p['place']) ? ' (' . $p['place'] . ')' : ''));
    }

    public static function duration($min)
    {
        $min = (int)$min;
        return $min > 0 ? intdiv($min, 60) . 'h' . str_pad((string)($min % 60), 2, '0', STR_PAD_LEFT) : '';
    }

    public static function badge($status)
    {
        return ['booked' => 'badge-primary', 'boarded' => 'badge-success', 'open' => 'badge-warning', 'expired' => 'badge-secondary', 'refunded' => 'badge-dark',
            'scheduled' => 'badge-info', 'cancelled' => 'badge-danger', 'departed' => 'badge-secondary',
            'pending' => 'badge-warning', 'approved' => 'badge-success', 'refused' => 'badge-danger', 'missing' => 'badge-light'][$status] ?? 'badge-secondary';
    }
}
