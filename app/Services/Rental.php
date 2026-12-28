<?php

namespace App\Services;

use App\Services\RealEstateAgency as RA;

/**
 * Car Rental marketplace in the Store panel (client's point 79, answers 28 Dec 2026; decisions R1-R14 in the admin's
 * docs/CAR-RENTAL-PLAN.md). Rental companies (R2: they work here, as the transport companies) sign up or are added by the admin,
 * send their documents (Document Management "Rental company") and wait for the admin's approval. The owner adds staff; the
 * company posts its vehicles (each one checked by the admin, R3), blocks days on their calendar (R7), answers the booking requests
 * (R8), records the pick-up and the return with photos (R9), adds the extras (R14) and reports damage within the region's window
 * (R11). The money is never moved here: the admin's job (rental:market) refunds and pays the company's wallet; the company
 * withdraws from that wallet (R10).
 *
 * Data (as the admin's App\Helpers\Rental, which documents it):
 *   rental_companies/{id}   the company (verification, isDocumentVerify, adminCommission {percent}, isActive)
 *   users/{uid}             role rental_company (owner) | rental_staff, companyId; the owner's wallet_amount
 *   rental_listings/{id}    ownerType "company", ownerId = companyId, the vehicle, prices, documents, status, active (the owner's pause)
 *   rental_blocks/{listingId}_{Ymd}   a day the company blocked
 *   rental_bookings/{id}    made on spideli.com / in the app; here only the company's steps (status, pickup, return, extras, damage)
 *   rental_withdrawals/{rmw_...} + wallet/{id}_w   a withdrawal (as the transport companies')
 * Firestore is reached with the REST client of RealEstateAgency (the service account).
 */
class Rental
{
    const FLAG = 'rental-service';
    const ROLES = ['rental_company', 'rental_staff'];
    const DOC_TYPE = 'rental';
    const VERIFY_FIELD = 'rentalDocumentVerify';
    const GEARBOXES = ['automatic', 'manual'];
    const FUELS = ['petrol', 'diesel', 'hybrid', 'electric', 'gas'];
    const FUEL_LEVELS = ['empty', 'quarter', 'half', 'three_quarters', 'full'];
    const PURPOSES = ['personal', 'business', 'event', 'airport', 'moving', 'tourism', 'other'];
    const BOOKING_STATUSES = ['requested', 'accepted', 'refused', 'expired', 'cancelled', 'picked_up', 'returned', 'disputed', 'completed'];
    /** A booking in these states holds its days. */
    const OPEN = ['requested', 'accepted', 'picked_up', 'returned', 'disputed'];
    /** Changing one of these on a published vehicle sends it back to the admin's check (R3). */
    const CHECKED_FIELDS = ['makeName', 'modelName', 'year', 'plate', 'photos', 'documents', 'withoutDriver', 'withDriver', 'vehicleTypeId'];
    const MAX_PHOTOS = 10;

    private static function now()
    {
        return new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
    }

    /* ------------------------------------------------------------ the company of the signed-in user */


    /** [user, company] for a uid whose account is the owner or a staff member of a company that exists and is switched on; null otherwise. */
    public static function companyOf($uid)
    {
        if (!is_string($uid) || !preg_match(RA::ID, $uid)) {
            return null;
        }
        $u = RA::get('users/' . $uid);
        if (!$u || !in_array($u['role'] ?? '', self::ROLES, true) || !preg_match(RA::ID, (string)($u['companyId'] ?? '')) || ($u['active'] ?? true) === false) {
            return null;
        }
        $c = RA::get('rental_companies/' . $u['companyId']);
        if (!$c || ($c['isActive'] ?? true) === false) {
            return null;
        }
        return [$u + ['id' => $uid], $c + ['id' => $u['companyId']]];
    }

    public static function isOwner(array $user)
    {
        return ($user['role'] ?? '') === 'rental_company';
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

    /* ------------------------------------------------------------ settings (as the admin's Rental::settings) */


    /** The active Rental sections [id => ['name', 'regionIds']], the active regions [id => name], their ISO codes [id => 'CM']. */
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
                'email' => strtolower($email), 'countryCode' => $cc, 'phoneNumber' => $phone, 'role' => 'rental_company', 'companyId' => $id,
                'regionId' => (string)$in['regionId'], 'active' => true, 'wallet_amount' => 0, 'provider' => 'email', 'appIdentifier' => 'web',
                'createdAt' => true, 'termsAcceptedAt' => new \DateTimeImmutable('now', new \DateTimeZone('UTC')),
            ]],
            ['path' => 'rental_companies/' . $id, 'mode' => 'create', 'fields' => [
                'id' => $id, 'name' => trim((string)$in['name']), 'legalName' => trim((string)($in['legalName'] ?? '')),
                'registrationNumber' => trim((string)($in['registrationNumber'] ?? '')),
                'description' => '', 'logo' => '', 'email' => strtolower(trim((string)$in['email'])), 'phone' => ['countryCode' => $cc, 'phoneNumber' => $phone],
                'address' => trim((string)$in['address']), 'city' => trim((string)($in['city'] ?? '')),
                'sectionId' => (string)$in['sectionId'], 'regionId' => (string)$in['regionId'], 'isActive' => true, 'authorId' => $uid,
                'verification' => ['status' => 'pending', 'reason' => ''], 'isDocumentVerify' => false, 'documents' => new \ArrayObject(),
                'adminCommission' => null,
                'createdBy' => 'self:' . $uid, 'createdAt' => true, 'updatedAt' => true,
            ]],
        ]);
        return $id;
    }

    /* ------------------------------------------------------------ company, documents */

    /** Document Management documents of type "rental", enabled: [id => [title, frontSide, backSide]]. */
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
     * rentalDocumentVerify false); the admin checks it on the shared review page. A company already approved goes back to
     * "to check" (as before: a new document takes the approval back).
     */
    public static function sendDocument(array $company, $docId, $front, $back, $uid)
    {
        RA::sendOwnerDocument(self::ownerUid($company), (string)$docId, (string)$front, (string)$back, self::DOC_TYPE, self::VERIFY_FIELD);
        if (($company['verification']['status'] ?? '') === 'approved') {
            RA::commit([['path' => 'rental_companies/' . $company['id'], 'mode' => 'update', 'fields' => [
                'verification' => ['status' => 'pending', 'reason' => '', 'at' => new \DateTimeImmutable('now', new \DateTimeZone('UTC')), 'by' => 'company:' . $uid],
                'isDocumentVerify' => false, 'updatedAt' => true]]]);
        }
    }

    /** The company's details and the owner's bank details (withdrawals). */
    public static function saveCompany(array $company, $ownerUid, array $in)
    {
        $cc = '+' . ltrim((string)$in['countryCode'], '+');
        RA::commit([
            ['path' => 'rental_companies/' . $company['id'], 'mode' => 'update', 'fields' => [
                'name' => trim((string)$in['name']), 'legalName' => trim((string)($in['legalName'] ?? '')),
                'registrationNumber' => trim((string)($in['registrationNumber'] ?? '')),
                'description' => trim((string)($in['description'] ?? '')), 'logo' => (string)($in['logo'] ?? ''),
                'email' => strtolower(trim((string)$in['email'])), 'phone' => ['countryCode' => $cc, 'phoneNumber' => preg_replace('/\s+/', '', (string)$in['phoneNumber'])],
                'address' => trim((string)$in['address']), 'city' => trim((string)($in['city'] ?? '')),
                'updatedAt' => true,
            ]],
            ['path' => 'users/' . $ownerUid, 'mode' => 'update', 'fields' => ['userBankDetails' => RA::bankDetails(['userBankDetails' => (array)($in['bank'] ?? [])])]],
        ]);
    }

    /* ------------------------------------------------------------ staff */

    public static function staff($companyId)
    {
        $rows = RA::query('users', ['companyId' => (string)$companyId, 'role' => 'rental_staff'], 500);
        uasort($rows, function ($a, $b) { return RA::ts($b['createdAt'] ?? null) <=> RA::ts($a['createdAt'] ?? null); });
        return $rows;
    }

    /** Adds a staff member: the sign-in first (e-mail free), then users/{uid}; the sign-in is removed if that fails. Uid, or 'exists'. */
    public static function addStaff(array $company, $ownerUid, array $in)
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
                'role' => 'rental_staff', 'companyId' => (string)$company['id'], 'regionId' => (string)($company['regionId'] ?? ''),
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

    public static function setStaffActive($uid, $on)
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
     * Changes a staff member (as Travel): name, login e-mail, phone, and the password when one is given. The sign-in first
     * (an e-mail used by another account gives 'exists'), then users/{uid}; the old e-mail is put back if that fails. True or 'exists'.
     */
    public static function updateStaff($uid, array $op, array $in, $phoneCode)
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

    /** Removes a staff member (as Travel): the sign-in is switched off, then deleted, then users/{uid}. Past sales keep their e-mail. */
    public static function deleteStaff($uid)
    {
        RA::setLoginDisabled($uid, true);
        RA::deleteLogin($uid);
        RA::commit([['path' => 'users/' . $uid, 'mode' => 'delete']]);
    }

    /** The phone code of the company's region (as Travel: fixed on the staff member form, with its flag): ['code' => '91', 'iso' => 'IN']. */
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

    /* ------------------------------------------------------------ withdrawals (R10; as the transport companies') */

    public static function withdrawals($companyId)
    {
        $rows = RA::query('rental_withdrawals', ['companyId' => (string)$companyId], 500);
        uasort($rows, function ($a, $b) { return RA::ts($b['createdAt'] ?? null) <=> RA::ts($a['createdAt'] ?? null); });
        return $rows;
    }

    /**
     * Asks for a withdrawal, in ONE transaction that reads the owner's balance: users.wallet_amount - amount, the line
     * wallet/{id}_w (pending) and rental_withdrawals/{id} (pending); the admin pays it or rejects it (Car Rental > Withdrawals).
     */
    public static function requestWithdrawal(array $company, $ownerUid, $amount, $method, $note)
    {
        if (!self::approved($company)) {
            throw new \DomainException(trans('lang.rms_not_approved_action'));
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
        $id = 'rmw_' . (int)round(microtime(true) * 1000) . '_' . strtolower(substr(preg_replace('/[^a-z0-9]/i', '', RA::newId() . RA::newId()), 0, 10));
        $note = mb_substr(trim((string)$note), 0, 500);
        $res = RA::transact(function ($read) use ($ownerUid, $amount, $d, $id, $method, $methods, $note, $company, $currency) {
            $u = $read(['users/' . $ownerUid])['users/' . $ownerUid];
            if (!$u || ($u['role'] ?? '') !== 'rental_company') {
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
                ['path' => 'rental_withdrawals/' . $id, 'mode' => 'create', 'fields' => [
                    'id' => $id, 'companyId' => (string)$company['id'], 'userId' => (string)$ownerUid, 'amount' => RA::num($amount), 'currency' => $currency,
                    'method' => $method, 'details' => $methods[$method]['details'], 'note' => $note, 'status' => 'pending',
                    'adminNote' => '', 'paymentReference' => '', 'regionId' => (string)($company['regionId'] ?? ''), 'sectionId' => (string)($company['sectionId'] ?? ''),
                    'createdAt' => true, 'updatedAt' => true]],
            ]];
        });
        if ($res === 'low') {
            throw new \DomainException(trans('lang.re_wd_err_balance'));
        }
        if (!is_string($res) || strpos($res, 'rmw_') !== 0) {
            throw new \RuntimeException('withdrawal: ' . json_encode($res));
        }
        return $res;
    }

    /* ------------------------------------------------------------ reports (statistics) */

    /* ------------------------------------------------------------ settings (as the admin's Rental::settings) */

    public static function settings($regionId)
    {
        $s = is_string($regionId) && preg_match(RA::ID, $regionId) ? (RA::get('rental_settings/' . $regionId) ?: []) : [];
        return self::clean($s);
    }

    public static function clean(array $s)
    {
        $int = function ($k, $min, $max, $def) use ($s) { return is_numeric($s[$k] ?? null) ? max($min, min($max, (int)$s[$k])) : $def; };
        return [
            'commissionPercent' => is_numeric($s['commissionPercent'] ?? null) ? max(0, min(100, RA::num($s['commissionPercent']))) : 0,
            'acceptMinutes' => $int('acceptMinutes', 5, 2880, 120),
            'freeCancelHours' => $int('freeCancelHours', 0, 720, 48),
            'damageHours' => $int('damageHours', 1, 168, 24),
            'hourMin' => $int('hourMin', 1, 24, 2),
            'inspectionRequired' => ($s['inspectionRequired'] ?? false) === true,
            'minWithdrawal' => is_numeric($s['minWithdrawal'] ?? null) && (float)$s['minWithdrawal'] > 0 ? RA::num($s['minWithdrawal']) : null,
        ];
    }

    /** The company's commission %: its own, else the region's. */
    public static function commissionPercent(array $company, array $settings)
    {
        $p = $company['adminCommission']['percent'] ?? null;
        return is_numeric($p) ? RA::num($p) : $settings['commissionPercent'];
    }

    /** The time zone of the company's region (its country), for the dates shown and the calendar. */
    public static function zone(array $company)
    {
        $rid = (string)($company['regionId'] ?? '');
        $cc = $rid !== '' && preg_match(RA::ID, $rid) ? strtoupper((string)((RA::get('regions/' . $rid) ?: [])['countryCode'] ?? '')) : '';
        $zones = preg_match('/^[A-Z]{2}$/', $cc) ? \DateTimeZone::listIdentifiers(\DateTimeZone::PER_COUNTRY, $cc) : [];
        return $zones[0] ?? (string)config('app.timezone');
    }

    /* ------------------------------------------------------------ the admin's lists (R4) */

    /** [vehicle types [id => name], features [id => name] (active ones), makes [names]] */
    public static function lists()
    {
        $types = $features = $makes = [];
        foreach (RA::query('rental_vehicle_type', [], 200) as $id => $t) {
            if (($t['isEnabled'] ?? ($t['enable'] ?? true)) !== false) {
                $types[$id] = (string)($t['name'] ?? $id);
            }
        }
        asort($types);
        $rows = RA::query('rental_features', [], 500);
        uasort($rows, function ($a, $b) { return ((int)($a['order'] ?? 0) <=> (int)($b['order'] ?? 0)) ?: strcasecmp((string)($a['name'] ?? ''), (string)($b['name'] ?? '')); });
        foreach ($rows as $id => $f) {
            if (($f['active'] ?? true) !== false) {
                $features[$id] = (string)($f['name'] ?? $id);
            }
        }
        foreach (RA::query('car_make', [], 500) as $m) {
            if (trim((string)($m['name'] ?? '')) !== '') {
                $makes[] = trim((string)$m['name']);
            }
        }
        sort($makes);
        return [$types, $features, array_values(array_unique($makes))];
    }

    /* ------------------------------------------------------------ vehicles (R1, R3, R7, R14) */

    public static function listings($companyId)
    {
        $rows = array_filter(RA::query('rental_listings', ['companyId' => (string)$companyId], 1000), function ($l) { return ($l['ownerType'] ?? '') === 'company'; });
        uasort($rows, function ($a, $b) { return RA::ts($b['createdAt'] ?? null) <=> RA::ts($a['createdAt'] ?? null); });
        return $rows;
    }

    public static function listing($companyId, $id)
    {
        if (!is_string($id) || !preg_match(RA::ID, $id)) {
            return null;
        }
        $l = RA::get('rental_listings/' . $id);
        return $l && ($l['ownerType'] ?? '') === 'company' && ($l['companyId'] ?? '') === (string)$companyId ? $l + ['id' => $id] : null;
    }

    public static function status(array $l)
    {
        return in_array($l['status'] ?? '', ['pending', 'approved', 'refused', 'hidden'], true) ? $l['status'] : 'pending';
    }

    public static function vehicleName(array $l)
    {
        $n = trim((string)($l['makeName'] ?? '') . ' ' . (string)($l['modelName'] ?? ''));
        return trim($n . (!empty($l['year']) ? ' (' . $l['year'] . ')' : '')) ?: (string)($l['id'] ?? '');
    }

    /** A Firebase Storage link (the uploads of this panel), or ''. */
    public static function storageUrl($u)
    {
        $u = trim((string)$u);
        return $u !== '' && strlen($u) <= 1000 && preg_match('#^https://firebasestorage\.googleapis\.com/#', $u) ? $u : '';
    }

    /**
     * The vehicle's fields from the form (already validated by the controller), in the currency's unit: [fields, errors]. The
     * documents: registration {url}, insurance {url, expiresAt}, inspection {url, expiresAt} (R3).
     */
    public static function listingFields(array $in, array $lists, array $settings, $currency, \DateTimeZone $zone)
    {
        [$types, $features] = $lists;
        $err = [];
        $m = function ($k) use ($in, $currency) { return isset($in[$k]) && $in[$k] !== '' && $in[$k] !== null ? RA::money($in[$k], $currency) : null; };
        $without = !empty($in['withoutDriver']);
        $with = !empty($in['withDriver']);
        if (!$without && !$with) {
            $err['withoutDriver'] = trans('lang.rms_err_mode');
        }
        $prices = ['dayNoDriver' => $without ? $m('dayNoDriver') : null, 'dayWithDriver' => $with ? $m('dayWithDriver') : null, 'hour' => $m('hour'),
            'hourMin' => isset($in['hourMin']) && $in['hourMin'] !== '' && $in['hourMin'] !== null ? max((int)$settings['hourMin'], (int)$in['hourMin']) : (int)$settings['hourMin'],
            'deliveryFee' => !empty($in['delivery']) ? $m('deliveryFee') : null, 'deposit' => $without ? $m('deposit') : null,   // P2: deposit only without driver
            'extraHour' => $m('extraHour'), 'extraKm' => $m('extraKm'), 'kmPerDay' => isset($in['kmPerDay']) && $in['kmPerDay'] !== '' && $in['kmPerDay'] !== null ? (int)$in['kmPerDay'] : null];
        if ($without && !($prices['dayNoDriver'] > 0)) {
            $err['dayNoDriver'] = trans('lang.rms_err_price');
        }
        if ($with && !($prices['dayWithDriver'] > 0)) {
            $err['dayWithDriver'] = trans('lang.rms_err_price');
        }
        if (!isset($types[$in['vehicleTypeId'] ?? ''])) {
            $err['vehicleTypeId'] = trans('lang.rms_err_type');
        }
        $photos = array_values(array_unique(array_filter(array_map([self::class, 'storageUrl'], (array)($in['photos'] ?? [])))));
        if (!$photos) {
            $err['photos'] = trans('lang.rms_err_photos');
        }
        $docs = [];
        foreach (['registration', 'insurance', 'inspection'] as $k) {
            $url = self::storageUrl($in['doc_' . $k] ?? '');
            $exp = null;
            if ($k !== 'registration' && !empty($in['doc_' . $k . '_expires'])) {
                $exp = \DateTimeImmutable::createFromFormat('!Y-m-d', (string)$in['doc_' . $k . '_expires'], $zone) ?: null;
            }
            if ($url !== '') {
                $docs[$k] = ['url' => $url] + ($k !== 'registration' ? ['expiresAt' => $exp ? $exp->setTime(23, 59, 59)->setTimezone(new \DateTimeZone('UTC')) : null] : []);
            }
        }
        if (empty($docs['registration'])) {
            $err['doc_registration'] = trans('lang.rms_err_registration');
        }
        if (empty($docs['insurance']) || empty($docs['insurance']['expiresAt'])) {
            $err['doc_insurance'] = trans('lang.rms_err_insurance');
        } elseif ($docs['insurance']['expiresAt'] < self::now()) {
            $err['doc_insurance'] = trans('lang.rms_err_insurance_ended');
        }
        if ($settings['inspectionRequired'] && empty($docs['inspection'])) {
            $err['doc_inspection'] = trans('lang.rms_err_inspection');
        }
        $fields = [
            'vehicleTypeId' => (string)($in['vehicleTypeId'] ?? ''), 'makeName' => trim((string)$in['makeName']), 'modelName' => trim((string)$in['modelName']),
            'year' => (int)$in['year'], 'color' => trim((string)($in['color'] ?? '')), 'plate' => strtoupper(trim((string)$in['plate'])), 'seats' => (int)$in['seats'],
            'gearbox' => in_array($in['gearbox'] ?? '', self::GEARBOXES, true) ? $in['gearbox'] : 'manual',
            'fuel' => in_array($in['fuel'] ?? '', self::FUELS, true) ? $in['fuel'] : 'petrol',
            'features' => array_values(array_intersect(array_map('strval', (array)($in['features'] ?? [])), array_keys($features))),
            'photos' => array_slice($photos, 0, self::MAX_PHOTOS), 'description' => trim((string)($in['description'] ?? '')),
            'withoutDriver' => $without, 'withDriver' => $with, 'prices' => $prices,
            'location' => ['address' => trim((string)$in['address']), 'city' => trim((string)$in['city']),
                'latitude' => is_numeric($in['latitude'] ?? null) ? (float)$in['latitude'] : null, 'longitude' => is_numeric($in['longitude'] ?? null) ? (float)$in['longitude'] : null],
            'delivery' => !empty($in['delivery']), 'instantBooking' => !empty($in['instantBooking']), 'documents' => $docs ?: new \ArrayObject(),
        ];
        return [$fields, $err];
    }

    /** A value made comparable: dates as their timestamp (a date read back and the same date typed again compare equal), maps sorted. */
    public static function plain($v)
    {
        if ($v instanceof \DateTimeInterface) {
            return $v->getTimestamp();
        }
        if ($v instanceof \ArrayObject) {
            return [];
        }
        if (is_array($v)) {
            $v = array_map([self::class, 'plain'], $v);
            if ($v && array_keys($v) !== range(0, count($v) - 1)) {
                ksort($v);
            }
        }
        return is_float($v) && floor($v) == $v ? (int)$v : $v;
    }

    public static function same($a, $b)
    {
        return json_encode(self::plain($a)) === json_encode(self::plain($b));
    }

    /** True when a checked field changed (R3: the admin checks the vehicle again). */
    public static function needsCheck(array $old, array $new)
    {
        foreach (self::CHECKED_FIELDS as $k) {
            if (!self::same($old[$k] ?? null, $new[$k] ?? null)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Saves a vehicle. New: "pending" (to check). Changed: back to "pending" when a checked field changed (R3), else its status
     * stays (prices and the description can change without a new check). Returns [id, status].
     */
    public static function saveListing(array $company, $id, array $fields, array $old = null)
    {
        $status = 'pending';
        if ($old) {
            $status = self::status($old);
            if (in_array($status, ['approved', 'refused'], true) && self::needsCheck($old, $fields)) {
                $status = 'pending';
            } elseif ($status === 'hidden' && ($old['hiddenReason'] ?? '') === 'insurance_expired' && !self::same($old['documents'] ?? null, $fields['documents'])) {
                $status = 'pending';   // new insurance sent: checked again
            }
        }
        $fields += ['status' => $status, 'updatedAt' => true];
        if ($status === 'pending' && (!$old || self::status($old) !== 'pending')) {
            $fields['submittedAt'] = self::now();
        }
        if (!$old) {
            $id = RA::newId();
            $fields += ['id' => $id, 'ownerType' => 'company', 'ownerId' => (string)$company['id'], 'companyId' => (string)$company['id'],
                'regionId' => (string)($company['regionId'] ?? ''), 'sectionId' => (string)($company['sectionId'] ?? ''), 'currency' => RA::currencyOf((string)($company['regionId'] ?? '')),
                'active' => true, 'rating' => null, 'reviewsCount' => 0, 'createdAt' => true];
            RA::commit([['path' => 'rental_listings/' . $id, 'mode' => 'create', 'fields' => $fields]]);
        } else {
            RA::commit([['path' => 'rental_listings/' . $id, 'mode' => 'update', 'fields' => $fields]]);
        }
        return [$id, $status];
    }

    /** The owner pauses / offers again a vehicle (shown to customers only when approved and active). */
    public static function setListingActive($id, $on)
    {
        RA::commit([['path' => 'rental_listings/' . $id, 'mode' => 'update', 'fields' => ['active' => (bool)$on, 'updatedAt' => true]]]);
    }

    /** Open bookings of a vehicle (requested, accepted, picked up, returned, disputed). */
    public static function openBookings($listingId)
    {
        return array_filter(RA::query('rental_bookings', ['listingId' => (string)$listingId], 1000), function ($b) { return in_array(self::state($b), self::OPEN, true); });
    }

    /** Deletes a vehicle with no open booking, and its blocked days. False when it has open bookings. */
    public static function deleteListing($id)
    {
        if (self::openBookings($id)) {
            return false;
        }
        $writes = [['path' => 'rental_listings/' . $id, 'mode' => 'delete']];
        foreach (array_keys(RA::query('rental_blocks', ['listingId' => (string)$id], 2000)) as $bid) {
            $writes[] = ['path' => 'rental_blocks/' . $bid, 'mode' => 'delete'];
        }
        foreach (array_chunk($writes, 400) as $chunk) {
            RA::commit($chunk);
        }
        return true;
    }

    /* ------------------------------------------------------------ calendar (R7) */

    /** The days the company blocked: ['Y-m-d' => true]. */
    public static function blocks($listingId)
    {
        $out = [];
        foreach (RA::query('rental_blocks', ['listingId' => (string)$listingId], 2000) as $b) {
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($b['date'] ?? ''))) {
                $out[$b['date']] = true;
            }
        }
        return $out;
    }

    /** The days taken by open bookings, in the zone: ['Y-m-d' => booking code]. */
    public static function bookedDays($listingId, \DateTimeZone $zone)
    {
        $out = [];
        foreach (self::openBookings($listingId) as $id => $b) {
            $a = $b['startAt'] ?? null;
            $z = $b['endAt'] ?? null;
            if (!$a instanceof \DateTimeInterface || !$z instanceof \DateTimeInterface) {
                continue;
            }
            $d = \DateTimeImmutable::createFromInterface($a)->setTimezone($zone)->setTime(0, 0);
            $last = \DateTimeImmutable::createFromInterface($z)->setTimezone($zone);
            for ($i = 0; $i < 400 && $d <= $last; $i++, $d = $d->modify('+1 day')) {
                $out[$d->format('Y-m-d')] = (string)($b['code'] ?? $id);
            }
        }
        return $out;
    }

    /** Blocks ($on) or frees days of a vehicle: rental_blocks/{listingId}_{Ymd}. Days in the past are ignored. Returns the count. */
    public static function setBlocks(array $company, $listingId, array $dates, $on, \DateTimeZone $zone)
    {
        $today = self::now()->setTimezone($zone)->format('Y-m-d');
        $have = self::blocks($listingId);
        $writes = [];
        foreach (array_slice(array_unique($dates), 0, 400) as $date) {
            $date = (string)$date;
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || !\DateTimeImmutable::createFromFormat('!Y-m-d', $date) || $date < $today) {
                continue;
            }
            $path = 'rental_blocks/' . $listingId . '_' . str_replace('-', '', $date);
            if ($on && !isset($have[$date])) {
                $writes[] = ['path' => $path, 'mode' => 'create', 'fields' => ['listingId' => (string)$listingId, 'companyId' => (string)$company['id'], 'date' => $date, 'createdAt' => true]];
            } elseif (!$on && isset($have[$date])) {
                $writes[] = ['path' => $path, 'mode' => 'delete'];
            }
        }
        foreach (array_chunk($writes, 400) as $chunk) {
            RA::commit($chunk);
        }
        return count($writes);
    }

    /* ------------------------------------------------------------ bookings (R8, R9, R11, R12, R14) */

    public static function state(array $b)
    {
        return in_array($b['status'] ?? '', self::BOOKING_STATUSES, true) ? $b['status'] : 'requested';
    }

    public static function bookings($companyId)
    {
        $rows = RA::query('rental_bookings', ['companyId' => (string)$companyId], 5000);
        uasort($rows, function ($a, $b) { return RA::ts($b['createdAt'] ?? null) <=> RA::ts($a['createdAt'] ?? null); });
        return $rows;
    }

    /** One booking of the company: its companyId AND its vehicle's company must be this company. */
    public static function booking($companyId, $id)
    {
        if (!is_string($id) || !preg_match(RA::ID, $id)) {
            return null;
        }
        $b = RA::get('rental_bookings/' . $id);
        if (!$b || ($b['companyId'] ?? '') !== (string)$companyId || !self::listing($companyId, (string)($b['listingId'] ?? ''))) {
            return null;
        }
        return $b + ['id' => $id];
    }

    /** The photo links given (Firebase Storage only), at most 10. */
    public static function photos($list)
    {
        return array_slice(array_values(array_unique(array_filter(array_map([self::class, 'storageUrl'], (array)$list)))), 0, self::MAX_PHOTOS);
    }

    /**
     * One step on a booking, in a transaction that reads it (and its vehicle) first: $step(booking, listing) returns the fields
     * to write, or a lang key (string) when the step is not allowed now. Returns '' or that key.
     */
    private static function step(array $company, $id, callable $step)
    {
        $r = RA::transact(function ($read) use ($company, $id, $step) {
            $got = $read(['rental_bookings/' . $id]);
            $b = $got['rental_bookings/' . $id];
            if (!$b || ($b['companyId'] ?? '') !== (string)$company['id']) {
                return ['writes' => [], 'result' => 'rms_not_found'];
            }
            $l = $read(['rental_listings/' . ($b['listingId'] ?? '_')])['rental_listings/' . ($b['listingId'] ?? '_')];
            if (!$l || ($l['companyId'] ?? '') !== (string)$company['id']) {
                return ['writes' => [], 'result' => 'rms_not_found'];
            }
            $fields = $step($b, $l);
            if (is_string($fields)) {
                return ['writes' => [], 'result' => $fields];
            }
            return ['result' => '', 'writes' => [['path' => 'rental_bookings/' . $id, 'mode' => 'update', 'fields' => $fields + ['updatedAt' => true]]]];
        });
        return is_string($r) ? $r : '';
    }

    /** R8: accept a paid request within the answer time. */
    public static function accept(array $company, array $user, $id)
    {
        $now = self::now();
        return self::step($company, $id, function ($b) use ($user, $now) {
            if (self::state($b) !== 'requested') {
                return 'rms_err_state';
            }
            if (($b['paymentStatus'] ?? '') !== 'paid') {
                return 'rms_err_not_paid';
            }
            if (($b['acceptBy'] ?? null) instanceof \DateTimeInterface && $now >= $b['acceptBy']) {
                return 'rms_err_too_late';
            }
            return ['status' => 'accepted', 'acceptedAt' => $now, 'acceptedBy' => (string)($user['email'] ?? $user['id'])];
        });
    }

    /** R8: refuse a request (the customer is refunded in full by the admin's job). */
    public static function refuse(array $company, array $user, $id, $reason)
    {
        $now = self::now();
        return self::step($company, $id, function ($b) use ($user, $now, $reason) {
            return self::state($b) !== 'requested' ? 'rms_err_state'
                : ['status' => 'refused', 'refusedAt' => $now, 'refusedBy' => (string)($user['email'] ?? $user['id']), 'refuseReason' => mb_substr(trim((string)$reason), 0, 300)];
        });
    }

    /** R12: the company cancels an accepted booking before pick-up (full refund by the job; counted on the company). */
    public static function cancel(array $company, array $user, $id, $reason)
    {
        $now = self::now();
        $r = self::step($company, $id, function ($b) use ($user, $now, $reason) {
            return self::state($b) !== 'accepted' ? 'rms_err_state'
                : ['status' => 'cancelled', 'cancelledBy' => 'owner', 'cancelledAt' => $now, 'cancelledByUser' => (string)($user['email'] ?? $user['id']), 'cancelReason' => mb_substr(trim((string)$reason), 0, 300)];
        });
        if ($r === '') {
            try {
                $c = RA::get('rental_companies/' . $company['id']) ?: [];
                RA::commit([['path' => 'rental_companies/' . $company['id'], 'mode' => 'update', 'fields' => ['ownerCancellations' => (int)($c['ownerCancellations'] ?? 0) + 1, 'updatedAt' => true]]]);
            } catch (\Throwable $e) {
                report($e);
            }
        }
        return $r;
    }

    /** The pick-up / return record (R9): photos, fuel level, km, when and by whom. */
    private static function handover(array $user, array $in, \DateTimeInterface $now)
    {
        return ['photos' => self::photos($in['photos'] ?? []), 'fuel' => in_array($in['fuel'] ?? '', self::FUEL_LEVELS, true) ? $in['fuel'] : '',
            'km' => is_numeric($in['km'] ?? null) ? (int)$in['km'] : null, 'note' => mb_substr(trim((string)($in['note'] ?? '')), 0, 500),
            'at' => $now, 'by' => (string)($user['email'] ?? $user['id'])];
    }

    /** R9: the customer takes the vehicle (from 24 hours before the booked start). */
    public static function pickup(array $company, array $user, $id, array $in)
    {
        $now = self::now();
        return self::step($company, $id, function ($b) use ($user, $in, $now) {
            if (self::state($b) !== 'accepted') {
                return 'rms_err_state';
            }
            if (($b['startAt'] ?? null) instanceof \DateTimeInterface && $now < $b['startAt']->modify('-24 hours')) {
                return 'rms_err_too_early';
            }
            if (!self::photos($in['photos'] ?? [])) {
                return 'rms_err_photos';
            }
            return ['status' => 'picked_up', 'pickedUpAt' => $now, 'pickup' => self::handover($user, $in, $now)];
        });
    }

    /** R9: the vehicle comes back; then the job pays the company, and the deposit waits for the damage window. */
    public static function giveBack(array $company, array $user, $id, array $in)
    {
        $now = self::now();
        return self::step($company, $id, function ($b) use ($user, $in, $now) {
            if (self::state($b) !== 'picked_up') {
                return 'rms_err_state';
            }
            if (!self::photos($in['photos'] ?? [])) {
                return 'rms_err_photos';
            }
            return ['status' => 'returned', 'returnedAt' => $now, 'return' => self::handover($user, $in, $now)];
        });
    }

    /** R14: an extra (late hours or extra km) at the vehicle's prices; the customer pays it on spideli.com or in the app. */
    public static function addExtra(array $company, array $user, $id, $kind, $qty)
    {
        $now = self::now();
        return self::step($company, $id, function ($b, $l) use ($user, $kind, $qty, $now) {
            if (!in_array(self::state($b), ['returned', 'disputed'], true)) {
                return 'rms_err_state';
            }
            $unit = $kind === 'km' ? ($l['prices']['extraKm'] ?? null) : ($kind === 'hour' ? ($l['prices']['extraHour'] ?? null) : null);
            if (!is_numeric($unit) || (float)$unit <= 0) {
                return 'rms_err_no_extra_price';
            }
            $qty = (int)$qty;
            if ($qty < 1 || $qty > ($kind === 'km' ? 100000 : 720)) {
                return 'rms_err_qty';
            }
            $extras = array_values((array)($b['extras'] ?? []));
            if (count($extras) >= 20) {
                return 'rms_err_qty';
            }
            $amount = RA::money((float)$unit * $qty, (string)($b['currency'] ?? ''));
            $extras[] = ['id' => 'x' . (count($extras) + 1), 'kind' => $kind, 'qty' => $qty, 'unitPrice' => RA::num($unit), 'amount' => $amount, 'paid' => false,
                'addedAt' => $now, 'addedBy' => (string)($user['email'] ?? $user['id'])];
            return ['extras' => $extras];
        });
    }

    /** R11: damage reported within the region's window after the return, at most the deposit; the admin decides. */
    public static function reportDamage(array $company, array $user, $id, array $in, array $settings)
    {
        $now = self::now();
        return self::step($company, $id, function ($b) use ($user, $in, $settings, $now) {
            if (self::state($b) !== 'returned' || !empty($b['damage']['reported'])) {
                return 'rms_err_state';
            }
            if ((float)($b['deposit'] ?? 0) <= 0 || ($b['depositStatus'] ?? '') !== 'held') {
                return 'rms_err_no_deposit';
            }
            $ret = $b['returnedAt'] ?? null;
            if (!$ret instanceof \DateTimeInterface || $now->getTimestamp() > $ret->getTimestamp() + 3600 * (int)$settings['damageHours']) {
                return 'rms_err_damage_late';
            }
            $claimed = RA::money($in['claimed'] ?? null, (string)($b['currency'] ?? ''));
            if ($claimed === null || $claimed <= 0 || $claimed > (float)$b['deposit']) {
                return 'rms_err_claim';
            }
            if (trim((string)($in['note'] ?? '')) === '' || !self::photos($in['photos'] ?? [])) {
                return 'rms_err_damage_proof';
            }
            return ['status' => 'disputed', 'damage' => ['reported' => true, 'reportedAt' => $now, 'reportedBy' => (string)($user['email'] ?? $user['id']),
                'note' => mb_substr(trim((string)$in['note']), 0, 1000), 'photos' => self::photos($in['photos']), 'claimed' => $claimed]];
        });
    }

    /* ------------------------------------------------------------ display */

    public static function badge($status)
    {
        return ['pending' => 'badge-warning', 'approved' => 'badge-success', 'refused' => 'badge-danger', 'hidden' => 'badge-secondary', 'missing' => 'badge-light',
            'requested' => 'badge-warning', 'accepted' => 'badge-info', 'expired' => 'badge-secondary', 'cancelled' => 'badge-secondary', 'picked_up' => 'badge-primary',
            'returned' => 'badge-info', 'disputed' => 'badge-danger', 'completed' => 'badge-success'][$status] ?? 'badge-secondary';
    }

    public static function display($at, \DateTimeZone $zone = null, $format = 'd M Y, H:i')
    {
        return $at instanceof \DateTimeInterface ? \DateTimeImmutable::createFromInterface($at)->setTimezone($zone ?: new \DateTimeZone(config('app.timezone')))->format($format) : '';
    }
}
