<?php

namespace App\Services;

/**
 * Real Estate RE5 in the Store panel (client's answers 10 Dec, D11 / D12; user 10 Dec, D21-D25): the manager's side of a
 * lease. Same data as the admin's App\Helpers\RealEstateRent and the website's App\Services\RealEstateRentShop:
 *
 *   re_leases/{rel_{ms}_{10}}   recorded here by the property's manager (an agency for its own properties and those it
 *                               manages under a mandate; an owner for the ones they manage themselves), status "pending"
 *                               until the tenant (a Spideli customer, found by e-mail or phone) accepts it on the website
 *   re_rents/{leaseId}_{yyyy-mm} created by the admin's daily job; here the manager
 *                               - confirms or rejects a rent the tenant declared paid outside (D23),
 *                               - records a rent paid to them outside Spideli (cash, transfer...);
 *                               on both, Spideli's commission is recorded as OWED by the manager (D25: commissionOwed...).
 *
 * The deposit is only recorded (D22). An owner also sees, read-only, the leases an agency made on their properties.
 * "Who" is RealEstateListing's (['kind' => 'agency', 'agency', 'user'] or ['kind' => 'owner', 'owner', 'sectionId']).
 */
class RealEstateLease
{
    const LEASES = 're_leases';
    const RENTS = 're_rents';
    const LEASE_STATUSES = ['pending', 'active', 'refused', 'ended', 'cancelled'];
    const OPEN = ['pending', 'active'];
    const RENT_STATUSES = ['due', 'late', 'declared', 'paid'];
    const UNPAID = ['due', 'late'];
    const CLOSED_PROPERTY = ['sold', 'archived'];
    const STORAGE = '#^https://firebasestorage\.googleapis\.com/[^\s"<>]+$#';

    public static function leaseState(array $l)
    {
        return in_array($l['status'] ?? '', self::LEASE_STATUSES, true) ? $l['status'] : 'pending';
    }

    public static function rentState(array $r)
    {
        return in_array($r['status'] ?? '', self::RENT_STATUSES, true) ? $r['status'] : 'due';
    }

    public static function whoId(array $who)
    {
        return $who['kind'] === 'agency' ? (string)$who['agency']['id'] : (string)$who['owner']['id'];
    }

    /** Whether this lister manages the lease (recorded it, or its agency / owner manages it). */
    public static function manages(array $who, array $l)
    {
        return $who['kind'] === 'agency'
            ? (string)($l['agencyId'] ?? '') === (string)$who['agency']['id']
            : (string)($l['ownerId'] ?? '') === (string)$who['owner']['id'] && (string)($l['agencyId'] ?? '') === '';
    }

    /** A rent's due day ("05 Jan 2027") from its month and the lease's due day: no time zone involved. */
    public static function dueText(array $rent, array $lease)
    {
        $day = is_numeric($lease['dueDay'] ?? null) ? max(1, min(28, (int)$lease['dueDay'])) : 1;
        $d = preg_match('/^\d{4}-\d{2}$/', (string)($rent['period'] ?? '')) ? \DateTimeImmutable::createFromFormat('!Y-m-d', $rent['period'] . '-' . sprintf('%02d', $day)) : false;
        return $d ? $d->format('d M Y') : '';
    }

    public static function day($at)
    {
        return $at instanceof \DateTimeInterface ? \DateTimeImmutable::createFromInterface($at)->setTimezone(new \DateTimeZone(config('app.timezone')))->format('d M Y') : '';
    }

    /* ------------------------------------------------------------ reading */

    /**
     * The lister's leases, open ones first then the newest: [id => lease + ['unpaid' => n, 'late' => n, 'declared' => n,
     * 'mine' => bool (managed here), 'currency']]. An owner also gets the leases an agency made on their properties.
     */
    public static function leases(array $who)
    {
        $rows = $who['kind'] === 'agency'
            ? RealEstateAgency::query(self::LEASES, ['agencyId' => self::whoId($who)], 2000)
            : RealEstateAgency::query(self::LEASES, ['ownerId' => self::whoId($who)], 2000);
        $field = $who['kind'] === 'agency' ? 'agencyId' : 'ownerId';
        $counts = [];
        foreach (RealEstateAgency::query(self::RENTS, [$field => self::whoId($who)], 5000) as $r) {
            $counts[(string)($r['leaseId'] ?? '')][self::rentState($r)] = ($counts[(string)($r['leaseId'] ?? '')][self::rentState($r)] ?? 0) + 1;
        }
        foreach ($rows as $id => &$l) {
            $c = $counts[$id] ?? [];
            $l += ['id' => $id];
            $l['late'] = $c['late'] ?? 0;
            $l['declared'] = $c['declared'] ?? 0;
            $l['unpaid'] = ($c['due'] ?? 0) + ($c['late'] ?? 0);
            $l['mine'] = self::manages($who, $l);
        }
        unset($l);
        uasort($rows, function ($a, $b) {
            $oa = (int)in_array(self::leaseState($a), self::OPEN, true);
            $ob = (int)in_array(self::leaseState($b), self::OPEN, true);
            return $ob <=> $oa ?: RealEstateAgency::ts($b['createdAt'] ?? null) <=> RealEstateAgency::ts($a['createdAt'] ?? null);
        });
        return $rows;
    }

    /** One lease the lister may see (manages, or owns the property), with its rents newest first; null otherwise. */
    public static function lease(array $who, $id)
    {
        $l = is_string($id) && preg_match(RealEstateAgency::ID, $id) ? RealEstateAgency::get(self::LEASES . '/' . $id) : null;
        if (!$l) {
            return null;
        }
        $l['id'] = $id;
        $sees = self::manages($who, $l) || ($who['kind'] === 'owner' && (string)($l['ownerId'] ?? '') === self::whoId($who));
        if (!$sees) {
            return null;
        }
        $l['mine'] = self::manages($who, $l);
        $rents = RealEstateAgency::query(self::RENTS, ['leaseId' => $id], 1000);
        uasort($rents, function ($a, $b) { return strcmp((string)($b['period'] ?? ''), (string)($a['period'] ?? '')); });
        $l['rents'] = $rents;
        return $l;
    }

    /** The properties the lister manages that can get a lease now: not sold / archived, no waiting or running lease. */
    public static function leasable(array $who)
    {
        $props = $who['kind'] === 'agency'
            ? RealEstateAgency::properties(self::whoId($who))
            : array_filter(RealEstateAgency::ownerProperties(self::whoId($who)), function ($p) { return ($p['managedBy'] ?? 'owner') === 'owner' && (string)($p['agencyId'] ?? '') === ''; });
        $open = [];
        foreach (self::leases($who) as $l) {
            if (in_array(self::leaseState($l), self::OPEN, true)) {
                $open[(string)($l['propertyId'] ?? '')] = true;
            }
        }
        return array_filter($props, function ($p, $id) use ($open) {
            return !in_array($p['status'] ?? '', self::CLOSED_PROPERTY, true) && !isset($open[$id]);
        }, ARRAY_FILTER_USE_BOTH);
    }

    /* ------------------------------------------------------------ the tenant */

    /** A Spideli customer by e-mail or phone (with or without the country code): [uid, user] or null. */
    public static function findTenant($text)
    {
        $text = trim((string)$text);
        if ($text === '') {
            return null;
        }
        $tries = [];
        if (strpos($text, '@') !== false) {
            foreach (array_unique([$text, strtolower($text)]) as $e) {
                $tries[] = ['email' => $e];
            }
        } else {
            $digits = preg_replace('/[^0-9]/', '', $text);
            if (strlen($digits) < 6 || strlen($digits) > 15) {
                return null;
            }
            foreach (array_unique(['+' . $digits, $digits]) as $p) {
                $tries[] = ['phoneNumber' => $p];
            }
        }
        foreach ($tries as $eq) {
            foreach (RealEstateAgency::query('users', $eq, 5) as $uid => $u) {
                if (($u['role'] ?? '') === 'customer' && ($u['active'] ?? true) !== false) {
                    return [(string)$uid, $u];
                }
            }
        }
        return null;
    }

    /* ------------------------------------------------------------ recording a lease */

    /** The form read and checked: [fields, errors]. Amounts in the currency's unit. */
    public static function form(array $in, $currency)
    {
        $e = [];
        $money = function ($k, $required) use ($in, $currency, &$e) {
            $v = trim((string)($in[$k] ?? ''));
            if ($v === '' && !$required) {
                return 0;
            }
            $m = is_numeric($v) && (float)$v <= 1000000000 ? RealEstateAgency::money($v, $currency) : null;
            if ($m === null || ($required && $m <= 0)) {
                $e[] = trans('lang.rel_err_' . $k);
                return 0;
            }
            return $m;
        };
        $f = ['rent' => $money('rent', true), 'charges' => $money('charges', false), 'deposit' => $money('deposit', false)];
        $day = trim((string)($in['dueDay'] ?? ''));
        if (!ctype_digit($day) || (int)$day < 1 || (int)$day > 28) {
            $e[] = trans('lang.rel_err_due_day');
        }
        $f['dueDay'] = ctype_digit($day) ? max(1, min(28, (int)$day)) : 1;
        $utc = new \DateTimeZone('UTC');
        $date = function ($k) use ($in, $utc) {
            $v = (string)($in[$k] ?? '');
            $d = \DateTimeImmutable::createFromFormat('!Y-m-d', $v, $utc);
            return $d && $d->format('Y-m-d') === $v ? $d : null;
        };
        $start = $date('startDate');
        if (!$start || $start < new \DateTimeImmutable('-1 year', $utc) || $start > new \DateTimeImmutable('+1 year', $utc)) {
            $e[] = trans('lang.rel_err_start');
        }
        $end = trim((string)($in['endDate'] ?? '')) === '' ? null : $date('endDate');
        if (trim((string)($in['endDate'] ?? '')) !== '' && (!$end || ($start && $end <= $start))) {
            $e[] = trans('lang.rel_err_end');
        }
        $f['startDate'] = $start;
        $f['endDate'] = $end;
        $doc = trim((string)($in['document'] ?? ''));
        if ($doc !== '' && (strlen($doc) > 1000 || !preg_match(self::STORAGE, $doc))) {
            $e[] = trans('lang.rel_err_document');
        }
        $f['document'] = $doc !== '' ? ['url' => $doc] : null;
        return [$f, array_values(array_unique($e))];
    }

    /**
     * Records a lease for a property the lister manages and a tenant found by e-mail / phone: "pending" until the tenant
     * accepts it on spideli.com. Returns the lease id; RuntimeException otherwise.
     */
    public static function create(array $who, $propertyId, $tenantText, array $fields, $byUid)
    {
        $leasable = self::leasable($who);
        if (!is_string($propertyId) || !isset($leasable[$propertyId])) {
            throw new \RuntimeException(trans('lang.rel_err_property'));
        }
        $t = self::findTenant($tenantText);
        if (!$t) {
            throw new \RuntimeException(trans('lang.rel_err_tenant'));
        }
        [$tenantId, $tenant] = $t;
        if (in_array($tenantId, [(string)$byUid, (string)($leasable[$propertyId]['ownerId'] ?? '')], true)) {
            throw new \RuntimeException(trans('lang.rel_err_tenant_self'));
        }
        $id = 'rel_' . (int)floor(microtime(true) * 1000) . '_' . strtolower(\Illuminate\Support\Str::random(10));
        return RealEstateAgency::transact(function ($read) use ($who, $propertyId, $tenantId, $tenant, $fields, $byUid, $id) {
            $p = $read(['re_properties/' . $propertyId])['re_properties/' . $propertyId];
            $mine = $p && ($who['kind'] === 'agency' ? (string)($p['agencyId'] ?? '') === self::whoId($who)
                : (string)($p['ownerId'] ?? '') === self::whoId($who) && ($p['managedBy'] ?? 'owner') === 'owner' && (string)($p['agencyId'] ?? '') === '');
            if (!$mine || in_array($p['status'] ?? '', self::CLOSED_PROPERTY, true)) {
                throw new \RuntimeException(trans('lang.rel_err_property'));
            }
            $regionId = (string)($p['regionId'] ?? '');
            $currency = RealEstateAgency::currencyOf($regionId);
            if ($currency === '') {
                throw new \RuntimeException(trans('lang.rel_err_property'));
            }
            $isAgency = $who['kind'] === 'agency';
            return ['result' => $id, 'writes' => [['path' => self::LEASES . '/' . $id, 'mode' => 'create', 'fields' => [
                'id' => $id, 'propertyId' => (string)$propertyId, 'propertyTitle' => mb_substr((string)($p['title'] ?? ''), 0, 160),
                'ownerId' => (string)($p['ownerId'] ?? ''), 'agencyId' => $isAgency ? self::whoId($who) : '',
                'mandateId' => $isAgency && ($p['managedBy'] ?? '') === 'agency' ? (string)($p['mandateId'] ?? '') : '',
                'managedBy' => $isAgency ? 'agency' : 'owner', 'tenantId' => $tenantId,
                'tenantName' => mb_substr(trim(($tenant['firstName'] ?? '') . ' ' . ($tenant['lastName'] ?? '')), 0, 120),
                'sectionId' => (string)($p['sectionId'] ?? ''), 'regionId' => $regionId, 'currency' => $currency,
                'rent' => $fields['rent'], 'charges' => $fields['charges'], 'deposit' => $fields['deposit'], 'dueDay' => $fields['dueDay'],
                'startDate' => $fields['startDate'], 'endDate' => $fields['endDate'], 'document' => $fields['document'],
                'status' => 'pending', 'createdBy' => ($isAgency ? 'agency:' : 'owner:') . $byUid, 'createdAt' => true, 'updatedAt' => true,
            ]]]];
        });
    }

    /**
     * The manager cancels a lease the tenant has not answered, or ends a running one (reason required): no more rents are
     * made; the unpaid ones stay. A property marked rented by this lease is listed again ("published").
     */
    public static function close(array $who, $id, $reason, $byUid)
    {
        $reason = mb_substr(trim((string)$reason), 0, 300);
        if (!is_string($id) || !preg_match(RealEstateAgency::ID, $id)) {
            throw new \RuntimeException(trans('lang.re_not_found'));
        }
        return RealEstateAgency::transact(function ($read) use ($who, $id, $reason, $byUid) {
            $l = $read([self::LEASES . '/' . $id])[self::LEASES . '/' . $id];
            if (!$l || !self::manages($who, $l)) {
                throw new \RuntimeException(trans('lang.re_not_found'));
            }
            $st = self::leaseState($l);
            if (!in_array($st, self::OPEN, true)) {
                throw new \RuntimeException(trans('lang.rel_err_state'));
            }
            if ($st === 'active' && $reason === '') {
                throw new \RuntimeException(trans('lang.rel_err_reason'));
            }
            $now = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
            $writes = [['path' => self::LEASES . '/' . $id, 'mode' => 'update', 'fields' => ['status' => $st === 'pending' ? 'cancelled' : 'ended', 'endedAt' => $now,
                'endedBy' => ($who['kind'] === 'agency' ? 'agency:' : 'owner:') . $byUid, 'endReason' => $reason, 'updatedAt' => true]]];
            $pid = (string)($l['propertyId'] ?? '');
            $p = preg_match(RealEstateAgency::ID, $pid) ? $read(['re_properties/' . $pid])['re_properties/' . $pid] : null;
            if ($p && ($p['status'] ?? '') === 'rented' && (string)($p['leaseId'] ?? '') === $id) {
                $writes[] = ['path' => 're_properties/' . $pid, 'mode' => 'update', 'fields' => ['status' => 'published', 'leaseId' => '', 'updatedAt' => true]];
            }
            return ['writes' => $writes, 'result' => $st === 'pending' ? 'cancelled' : 'ended'];
        });
    }

    /* ------------------------------------------------------------ rents paid outside Spideli */

    /** D5: Spideli's rate: the agency's own, else the Real Estate section's admin commission when on, else none. */
    public static function rate(array $agency = null, array $section = null)
    {
        $own = is_array($agency['adminCommission'] ?? null) ? $agency['adminCommission'] : null;
        if ($own && in_array($own['type'] ?? '', ['percentage', 'fixed'], true) && is_numeric($own['commission'] ?? null)) {
            return ['type' => $own['type'], 'commission' => RealEstateAgency::num($own['commission'])];
        }
        $section = \App\Helpers\SectionRegion::forRegion($section, (string)($agency['regionId'] ?? ''));   // F113: the agency's region
        $sc = is_array($section['adminCommision'] ?? null) ? $section['adminCommision'] : null;
        if ($sc && in_array($sc['enable'] ?? null, [true, 'true', 1, '1'], true) && is_numeric($sc['commission'] ?? null)) {
            return ['type' => stripos((string)($sc['type'] ?? ''), 'percent') !== false ? 'percentage' : 'fixed', 'commission' => RealEstateAgency::num($sc['commission'])];
        }
        return ['type' => 'fixed', 'commission' => 0];
    }

    /**
     * D25 (user, 10 Dec): on a rent paid outside, Spideli's commission is recorded as OWED by the manager (the agency when the
     * rent has one, else the owner); the admin marks it received. The same fields as the admin's RealEstateRent::owed().
     */
    public static function owed(array $rent, array $agency = null, array $section = null)
    {
        $agencyId = (string)($rent['agencyId'] ?? '');
        $rate = self::rate($agencyId !== '' ? $agency : null, $section);
        $amount = max(0.0, (float)($rent['amount'] ?? 0));
        $c = $rate['type'] === 'percentage' ? $amount * (float)$rate['commission'] / 100 : (float)$rate['commission'];
        $c = round(min(max(0.0, $c), $amount), in_array(strtoupper((string)($rent['currency'] ?? '')), RealEstateAgency::ZERO_DECIMAL, true) ? 0 : 2);
        return ['commissionOwed' => RealEstateAgency::num($c), 'commissionRate' => $rate, 'commissionOwedBy' => $agencyId !== '' ? 'agency' : 'owner',
            'commissionOwedById' => $agencyId !== '' ? $agencyId : (string)($rent['ownerId'] ?? ''), 'commissionStatus' => $c > 0 ? 'owed' : 'none'];
    }

    /** The "paid outside" form: [fields, errors]. */
    public static function outsideForm(array $in)
    {
        $e = [];
        $method = mb_substr(trim((string)($in['method'] ?? '')), 0, 60);
        if ($method === '') {
            $e[] = trans('lang.rel_err_method');
        }
        $utc = new \DateTimeZone('UTC');
        $v = (string)($in['paidOn'] ?? '');
        $on = \DateTimeImmutable::createFromFormat('!Y-m-d', $v, $utc);
        if (!$on || $on->format('Y-m-d') !== $v || $on > new \DateTimeImmutable('now', $utc) || $on < new \DateTimeImmutable('-2 years', $utc)) {
            $e[] = trans('lang.rel_err_paid_on');
            $on = null;
        }
        $proof = trim((string)($in['proof'] ?? ''));
        if ($proof !== '' && (strlen($proof) > 1000 || !preg_match(self::STORAGE, $proof))) {
            $e[] = trans('lang.rel_err_proof');
        }
        return [['paymentMethod' => $method, 'paymentReference' => mb_substr(trim((string)($in['reference'] ?? '')), 0, 100), 'paidAt' => $on,
            'proof' => $proof !== '' ? ['url' => $proof] : null], $e];
    }

    /**
     * Changes one rent of a lease the lister manages, in a transaction that reads the rent (and the agency and the section for
     * the commission): $action 'confirm' | 'reject' (a declared rent, D23) or 'outside' (a due / late rent paid to the manager).
     */
    public static function settle(array $who, $leaseId, $rentId, $action, array $data, $byUid)
    {
        if (!is_string($rentId) || !preg_match(RealEstateAgency::ID, $rentId) || strpos($rentId, (string)$leaseId . '_') !== 0) {
            throw new \RuntimeException(trans('lang.re_not_found'));
        }
        // RE5 repairs D27: the repairs that may wait on the property (queries cannot run inside the transaction)
        $pre = in_array($action, ['confirm', 'outside'], true) ? (RealEstateAgency::get(self::RENTS . '/' . $rentId) ?: []) : [];
        $repairIds = $pre ? RealEstateRepair::candidates((string)($pre['propertyId'] ?? '')) : [];
        return RealEstateAgency::transact(function ($read) use ($who, $leaseId, $rentId, $action, $data, $byUid, $repairIds) {
            $docs = $read([self::LEASES . '/' . $leaseId, self::RENTS . '/' . $rentId]);
            $l = $docs[self::LEASES . '/' . $leaseId];
            $r = $docs[self::RENTS . '/' . $rentId];
            if (!$l || !$r || !self::manages($who, $l) || (string)($r['leaseId'] ?? '') !== (string)$leaseId) {
                throw new \RuntimeException(trans('lang.re_not_found'));
            }
            $st = self::rentState($r);
            $by = ($who['kind'] === 'agency' ? 'agency:' : 'owner:') . $byUid;
            $more = [];
            if (preg_match(RealEstateAgency::ID, (string)($r['agencyId'] ?? ''))) {
                $more[] = 're_agencies/' . $r['agencyId'];
            }
            if (preg_match(RealEstateAgency::ID, (string)($r['sectionId'] ?? ''))) {
                $more[] = 'sections/' . $r['sectionId'];
            }
            $x = $more ? $read($more) : [];
            $owed = self::owed($r, $x['re_agencies/' . ($r['agencyId'] ?? '')] ?? null, $x['sections/' . ($r['sectionId'] ?? '')] ?? null);
            if ($action === 'confirm' || $action === 'reject') {
                if ($st !== 'declared') {
                    throw new \RuntimeException(trans('lang.rel_err_not_declared'));
                }
                if ($action === 'confirm') {
                    $f = ['status' => 'paid', 'paidVia' => 'outside', 'paidAt' => $r['declaredAt'] ?? new \DateTimeImmutable('now', new \DateTimeZone('UTC')), 'confirmedBy' => $by] + $owed;
                } else {
                    $reason = mb_substr(trim((string)($data['reason'] ?? '')), 0, 300);
                    if ($reason === '') {
                        throw new \RuntimeException(trans('lang.rel_err_reason'));
                    }
                    $late = !empty($r['lateAt']) || ($r['status'] ?? '') === 'late';
                    $f = ['status' => $late ? 'late' : 'due', 'rejectReason' => $reason, 'confirmedBy' => $by];
                }
            } elseif ($action === 'outside') {
                if (!in_array($st, self::UNPAID, true)) {
                    throw new \RuntimeException(trans('lang.rel_err_not_unpaid'));
                }
                $f = ['status' => 'paid', 'paidVia' => 'outside', 'paidAt' => $data['paidAt'], 'paymentMethod' => $data['paymentMethod'],
                    'paymentReference' => $data['paymentReference'], 'recordedBy' => $by, 'rejectReason' => ''] + ($data['proof'] ? ['proof' => $data['proof']] : []) + $owed;
            } else {
                throw new \RuntimeException(trans('lang.re_not_found'));
            }
            $writes = [['path' => self::RENTS . '/' . $rentId, 'mode' => 'update', 'fields' => $f + ['updatedAt' => true]]];
            if (($f['status'] ?? '') === 'paid') {
                // D27: the approved repairs are taken from the owner's part of this rent, outside Spideli
                [$lines, $rw] = RealEstateRepair::outside($read, $r + ['id' => $rentId], $l, $owed['commissionOwed'], $repairIds);
                if ($lines) {
                    $writes[0]['fields']['repairs'] = $lines;
                }
                $writes = array_merge($writes, $rw);
            }
            return ['writes' => $writes, 'result' => $action];
        });
    }
}
