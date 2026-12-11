<?php

namespace App\Services;

use App\Services\RealEstateAgency as RA;

/**
 * F11 Partner Panel (client, 9-11 Dec 2026; Option 1: it lives in the Store panel, like the Real Estate agencies). Finance,
 * insurance and project management companies sign up here, send their two documents and wait for the admin's approval
 * (Finance > Insurance > Partners); they can sign in at once but cannot sell or withdraw before it. The owner adds its staff.
 *
 * Data (the admin's App\Finance\Partners documents it):
 *   insurance_partners/{id}  the company (the existing partner list, extended with type, regionIds, authorId, verification,
 *                            documents, commissionPercent, payoutAccounts)
 *   users/{uid}              role "partner" (owner) or "partner_staff", partnerId
 *   financial_accounts/partner_{id}_{CUR}  the partner's money (Finance ledger, credited by its sales from phase 2)
 *   partner_withdrawals/{id} a withdrawal request (pending; the admin pays it outside Spideli and marks it paid, or rejects it)
 *
 * Firestore is reached with the REST client of RealEstateAgency (the service account).
 */
class Partner
{
    const ROLES = ['partner', 'partner_staff'];
    const TYPES = ['insurance', 'finance', 'project'];
    /** The two documents of the sign-up (both needed before the admin can approve the company): key => lang key. */
    const DOCUMENTS = ['registration' => 'pt_doc_registration', 'licence' => 'pt_doc_licence'];
    /** The names the admin shows (App\Finance\Partners::DOCUMENTS). */
    const DOCUMENT_NAMES = ['registration' => 'Company registration certificate', 'licence' => 'Operating licence or approval'];
    const PAYOUT_METHODS = ['mobile_money', 'bank', 'other'];

    /** [user, partner] for a uid whose account is a partner owner or staff of a company that exists and is switched on; null otherwise. */
    public static function partnerOf($uid)
    {
        if (!is_string($uid) || !preg_match(RA::ID, $uid)) {
            return null;
        }
        $u = RA::get('users/' . $uid);
        if (!$u || !in_array($u['role'] ?? '', self::ROLES, true) || !preg_match(RA::ID, (string)($u['partnerId'] ?? '')) || ($u['active'] ?? true) === false) {
            return null;
        }
        $p = RA::get('insurance_partners/' . $u['partnerId']);
        if (!$p || ($p['isActive'] ?? true) === false) {
            return null;
        }
        return [$u + ['id' => $uid], $p + ['id' => $u['partnerId']]];
    }

    public static function isOwner(array $user)
    {
        return ($user['role'] ?? '') === 'partner';
    }

    public static function approved(array $partner)
    {
        return ($partner['verification']['status'] ?? 'pending') === 'approved' && ($partner['isDocumentVerify'] ?? false) === true;
    }

    public static function type(array $partner)
    {
        return in_array($partner['type'] ?? '', self::TYPES, true) ? $partner['type'] : 'insurance';
    }

    /** The regions a partner may choose: the active regions where Spideli Finance is on [id => name]. */
    public static function regions()
    {
        $out = [];
        foreach (RA::query('regions', [], 500) as $id => $r) {
            if (($r['isActive'] ?? true) !== false && ($r['financeEnabled'] ?? false) === true) {
                $out[$id] = (string)($r['name'] ?? $id);
            }
        }
        asort($out);
        return $out;
    }

    /**
     * Creates the company and its owner account for a Firebase sign-in just made in the browser (its token checked: $uid,
     * $email). One commit; users/{uid} is created only if it does not exist yet. Returns the partner id.
     */
    public static function register($uid, $email, array $in)
    {
        $id = RA::newId();
        $cc = '+' . ltrim((string)$in['countryCode'], '+');
        $phone = preg_replace('/\s+/', '', (string)$in['phoneNumber']);
        $regionIds = array_values(array_unique(array_map('strval', (array)$in['regionIds'])));
        RA::commit([
            ['path' => 'users/' . $uid, 'mode' => 'create', 'fields' => [
                'id' => $uid, 'firstName' => trim((string)$in['firstName']), 'lastName' => trim((string)($in['lastName'] ?? '')),
                'email' => strtolower($email), 'countryCode' => $cc, 'phoneNumber' => $phone, 'role' => 'partner', 'partnerId' => $id,
                'regionId' => $regionIds[0] ?? '', 'active' => true, 'provider' => 'email', 'appIdentifier' => 'web',
                'createdAt' => true, 'termsAcceptedAt' => new \DateTimeImmutable('now', new \DateTimeZone('UTC')),
            ]],
            ['path' => 'insurance_partners/' . $id, 'mode' => 'create', 'fields' => [
                'id' => $id, 'type' => (string)$in['type'], 'name' => trim((string)$in['name']), 'legalName' => trim((string)($in['legalName'] ?? '')),
                'registrationNumber' => trim((string)($in['registrationNumber'] ?? '')), 'licenceNumber' => trim((string)($in['licenceNumber'] ?? '')),
                'email' => strtolower(trim((string)$in['email'])), 'phone' => ['countryCode' => $cc, 'phoneNumber' => $phone],
                'address' => trim((string)$in['address']), 'city' => trim((string)($in['city'] ?? '')), 'country' => trim((string)($in['country'] ?? '')),
                'contact' => '', 'description' => '', 'regionIds' => $regionIds, 'isActive' => true, 'authorId' => $uid,
                'verification' => ['status' => 'pending', 'reason' => ''], 'isDocumentVerify' => false, 'documents' => new \ArrayObject(),
                'commissionPercent' => null, 'payoutAccounts' => new \ArrayObject(), 'createdBy' => 'self:' . $uid, 'createdAt' => true, 'updatedAt' => true,
            ]],
        ]);
        return $id;
    }

    /** [rows => [key, name, status (missing|pending|approved|refused), url, reason, uploadedAt], complete] */
    public static function documents(array $partner)
    {
        $docs = is_array($partner['documents'] ?? null) ? $partner['documents'] : [];
        $rows = [];
        $complete = true;
        foreach (self::DOCUMENTS as $key => $lang) {
            $d = is_array($docs[$key] ?? null) ? $docs[$key] : null;
            $st = $d && !empty($d['url']) ? (string)($d['status'] ?? 'pending') : 'missing';
            $rows[] = ['key' => $key, 'name' => trans('lang.' . $lang), 'status' => $st, 'url' => (string)($d['url'] ?? ''), 'reason' => (string)($d['reason'] ?? ''),
                'uploadedAt' => $d['uploadedAt'] ?? null];
            if ($st !== 'approved') {
                $complete = false;
            }
        }
        return ['rows' => $rows, 'complete' => $complete];
    }

    /** Sends (or replaces) a document: it waits for the admin; a company already approved goes back to pending. */
    public static function sendDocument(array $partner, $key, $url, $uid)
    {
        $now = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
        $fields = [
            'documents.' . $key => ['name' => self::DOCUMENT_NAMES[$key], 'url' => $url, 'status' => 'pending', 'reason' => '', 'uploadedBy' => 'partner:' . $uid,
                'uploadedAt' => $now, 'reviewedAt' => null, 'reviewedBy' => ''],
            'updatedAt' => true,
        ];
        if (($partner['verification']['status'] ?? '') === 'approved') {
            $fields['verification'] = ['status' => 'pending', 'reason' => '', 'at' => $now, 'by' => 'partner:' . $uid];
            $fields['isDocumentVerify'] = false;
        }
        RA::commit([['path' => 'insurance_partners/' . $partner['id'], 'mode' => 'update', 'fields' => $fields]]);
    }

    /** The company details the owner changes (not its kind, which the admin changes). */
    public static function saveCompany(array $partner, array $in)
    {
        $cc = '+' . ltrim((string)$in['countryCode'], '+');
        RA::commit([['path' => 'insurance_partners/' . $partner['id'], 'mode' => 'update', 'fields' => [
            'name' => trim((string)$in['name']), 'legalName' => trim((string)($in['legalName'] ?? '')),
            'registrationNumber' => trim((string)($in['registrationNumber'] ?? '')), 'licenceNumber' => trim((string)($in['licenceNumber'] ?? '')),
            'email' => strtolower(trim((string)$in['email'])), 'phone' => ['countryCode' => $cc, 'phoneNumber' => preg_replace('/\s+/', '', (string)$in['phoneNumber'])],
            'address' => trim((string)$in['address']), 'city' => trim((string)($in['city'] ?? '')), 'country' => trim((string)($in['country'] ?? '')),
            'description' => trim((string)($in['description'] ?? '')), 'regionIds' => array_values(array_unique(array_map('strval', (array)$in['regionIds']))),
            'updatedAt' => true,
        ]]]);
    }

    /* ------------------------------------------------------------ staff */

    public static function staff($partnerId)
    {
        $rows = RA::query('users', ['partnerId' => (string)$partnerId, 'role' => 'partner_staff'], 500);
        uasort($rows, function ($a, $b) { return RA::ts($b['createdAt'] ?? null) <=> RA::ts($a['createdAt'] ?? null); });
        return $rows;
    }

    /** Adds a staff member: the sign-in first (e-mail free), then users/{uid}; the sign-in is removed if that fails. Uid, or 'exists'. */
    public static function addStaff(array $partner, $ownerUid, array $in)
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
                'role' => 'partner_staff', 'partnerId' => (string)$partner['id'], 'regionId' => (string)(((array)($partner['regionIds'] ?? []))[0] ?? ''),
                'active' => true, 'provider' => 'email', 'appIdentifier' => 'web', 'profilePictureURL' => '',
                'createdBy' => 'partner:' . $ownerUid, 'createdAt' => true,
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

    /** Switches a staff member off / on: the sign-in first, then users.active (the sign-in put back if that fails). */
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

    /* ------------------------------------------------------------ money */

    public static function exponent($currency)
    {
        return in_array($currency, RA::ZERO_DECIMAL, true) ? 0 : 2;
    }

    /** Minor units as the currency's amount, e.g. 1250 USD -> "12.50 USD". */
    public static function format($minor, $currency)
    {
        $e = self::exponent($currency);
        return trim(number_format((int)$minor / (10 ** $e), $e, '.', ',') . ' ' . $currency);
    }

    /** The partner's balances from the Finance ledger: [CUR => minor units]. */
    public static function balances($partnerId)
    {
        $out = [];
        foreach (RA::query('financial_accounts', ['kind' => 'partner', 'partnerId' => (string)$partnerId], 50) as $a) {
            if (preg_match('/^[A-Z]{3}$/', (string)($a['currency'] ?? ''))) {
                $out[$a['currency']] = (int)($a['balance'] ?? 0);
            }
        }
        ksort($out);
        return $out;
    }

    public static function withdrawals($partnerId)
    {
        $rows = RA::query('partner_withdrawals', ['partnerId' => (string)$partnerId], 500);
        uasort($rows, function ($a, $b) { return RA::ts($b['createdAt'] ?? null) <=> RA::ts($a['createdAt'] ?? null); });
        return $rows;
    }

    /** The accounts the partner is paid to: [method => fields], only the complete ones. */
    public static function payoutAccounts(array $partner)
    {
        $a = is_array($partner['payoutAccounts'] ?? null) ? $partner['payoutAccounts'] : [];
        $out = [];
        $mm = is_array($a['mobile_money'] ?? null) ? $a['mobile_money'] : [];
        if (trim((string)($mm['operator'] ?? '')) !== '' && trim((string)($mm['number'] ?? '')) !== '') {
            $out['mobile_money'] = ['operator' => trim((string)$mm['operator']), 'number' => trim((string)$mm['number']), 'holderName' => trim((string)($mm['holderName'] ?? ''))];
        }
        $b = is_array($a['bank'] ?? null) ? $a['bank'] : [];
        if (trim((string)($b['holderName'] ?? '')) !== '' && trim((string)($b['bankName'] ?? '')) !== '' && trim((string)($b['accountNumber'] ?? '')) !== '') {
            $out['bank'] = ['holderName' => trim((string)$b['holderName']), 'bankName' => trim((string)$b['bankName']), 'branchName' => trim((string)($b['branchName'] ?? '')),
                'accountNumber' => trim((string)$b['accountNumber']), 'otherDetails' => trim((string)($b['otherDetails'] ?? ''))];
        }
        $o = is_array($a['other'] ?? null) ? $a['other'] : [];
        if (trim((string)($o['details'] ?? '')) !== '') {
            $out['other'] = ['details' => trim((string)$o['details'])];
        }
        return $out;
    }

    /** One payout account as a text the admin reads in the request. */
    public static function payoutText($method, array $acc)
    {
        if ($method === 'mobile_money') {
            return trim($acc['operator'] . ': ' . $acc['number'] . ($acc['holderName'] !== '' ? ' (' . $acc['holderName'] . ')' : ''));
        }
        if ($method === 'bank') {
            return implode("\n", array_filter([$acc['holderName'], $acc['bankName'] . ($acc['branchName'] !== '' ? ', ' . $acc['branchName'] : ''), $acc['accountNumber'], $acc['otherDetails']], 'strlen'));
        }
        return (string)($acc['details'] ?? '');
    }

    /** Saves the payout accounts (all three, blank = none). */
    public static function savePayoutAccounts(array $partner, array $in)
    {
        $clip = function ($v, $n) { return mb_substr(trim((string)$v), 0, $n); };
        RA::commit([['path' => 'insurance_partners/' . $partner['id'], 'mode' => 'update', 'fields' => [
            'payoutAccounts' => [
                'mobile_money' => ['operator' => $clip($in['mm_operator'] ?? '', 60), 'number' => $clip($in['mm_number'] ?? '', 30), 'holderName' => $clip($in['mm_holder'] ?? '', 120)],
                'bank' => ['holderName' => $clip($in['bank_holder'] ?? '', 120), 'bankName' => $clip($in['bank_name'] ?? '', 120), 'branchName' => $clip($in['bank_branch'] ?? '', 120),
                    'accountNumber' => $clip($in['bank_account'] ?? '', 60), 'otherDetails' => $clip($in['bank_other'] ?? '', 300)],
                'other' => ['details' => $clip($in['other_details'] ?? '', 500)],
            ],
            'updatedAt' => true,
        ]]]);
    }

    /**
     * Asks for a withdrawal: an amount of one currency it holds, at most its balance minus the requests still pending. Nothing
     * leaves the account now: the admin takes it out when it pays (Finance > Payouts and receipts > Partner withdrawals).
     * Returns the id; a DomainException's message is shown to the partner.
     */
    public static function requestWithdrawal(array $partner, $ownerUid, $currency, $amount, $method, $note)
    {
        if (!self::approved($partner)) {
            throw new \DomainException(trans('lang.pt_not_approved_action'));
        }
        $currency = strtoupper((string)$currency);
        $balances = self::balances($partner['id']);
        if (!isset($balances[$currency])) {
            throw new \DomainException(trans('lang.pt_wd_err_currency'));
        }
        $e = self::exponent($currency);
        $amount = trim(str_replace(',', '.', (string)$amount));
        if (!is_numeric($amount) || (float)$amount <= 0 || round((float)$amount, $e) != (float)$amount) {
            throw new \DomainException(trans('lang.pt_wd_err_amount'));
        }
        $minor = (int)round((float)$amount * (10 ** $e));
        $accounts = self::payoutAccounts($partner);
        if (!isset($accounts[$method])) {
            throw new \DomainException(trans('lang.pt_wd_err_method'));
        }
        $pending = 0;
        foreach (self::withdrawals($partner['id']) as $w) {
            if (($w['status'] ?? '') === 'pending' && ($w['currency'] ?? '') === $currency) {
                $pending += (int)($w['amountMinor'] ?? 0);
            }
        }
        if ($minor > $balances[$currency] - $pending) {
            throw new \DomainException(trans('lang.pt_wd_err_balance', ['amount' => self::format(max(0, $balances[$currency] - $pending), $currency)]));
        }
        $id = 'pw_' . (int)round(microtime(true) * 1000) . '_' . strtolower(substr(preg_replace('/[^a-z0-9]/i', '', RA::newId() . RA::newId()), 0, 10));
        RA::commit([['path' => 'partner_withdrawals/' . $id, 'mode' => 'create', 'fields' => [
            'id' => $id, 'partnerId' => (string)$partner['id'], 'partnerName' => (string)($partner['name'] ?? ''), 'userId' => (string)$ownerUid,
            'currency' => $currency, 'amountMinor' => $minor, 'method' => $method, 'methodLabel' => trans('lang.pt_payout_' . $method),
            'methodDetails' => self::payoutText($method, $accounts[$method]), 'details' => $accounts[$method],
            'note' => mb_substr(trim((string)$note), 0, 500), 'status' => 'pending', 'adminNote' => '', 'paymentReference' => '',
            'createdAt' => true, 'updatedAt' => true,
        ]]]);
        return $id;
    }
}
