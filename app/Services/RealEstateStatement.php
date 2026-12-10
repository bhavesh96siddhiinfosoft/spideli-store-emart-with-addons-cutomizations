<?php

namespace App\Services;

/**
 * Real Estate RE9 in the Store panel (client's answers 10 Dec, D16 / D17; user D30-D32; spec R10): the owner's monthly
 * statement and the agency's monthly report, built from the records each time (D32). A month is the calendar month in UTC and
 * holds the rents PAID in it (by paidAt, D31); unpaid / late ones are listed apart. Printed / saved as PDF by the browser (D30).
 * The same rules as the admin's App\Helpers\RealEstateReports (its monthly summaries show the same figures):
 *   a paid rent's parts: through Spideli, from its split (the owner's net after the repairs; an agency's own property: the
 *   agency's share); outside, Spideli's commission owed by the manager, the lease mandate's fee % of the amount, the repairs
 *   taken, and the rest to settle between the agency and the owner (or kept by an owner who manages).
 */
class RealEstateStatement
{
    /** [Y-m, from, to] of a month in UTC (the current month when $ym is not valid). */
    public static function month($ym)
    {
        $utc = new \DateTimeZone('UTC');
        $d = is_string($ym) && preg_match('/^\d{4}-\d{2}$/', $ym) ? \DateTimeImmutable::createFromFormat('!Y-m-d', $ym . '-01', $utc) : false;
        if (!$d) {
            $d = (new \DateTimeImmutable('now', $utc))->modify('first day of this month')->setTime(0, 0);
        }
        return [$d->format('Y-m'), $d, $d->modify('+1 month')];
    }

    public static function months($n = 24)
    {
        [, $m] = self::month(null);
        $out = [];
        for ($i = 0; $i < $n; $i++) {
            $out[] = $m->modify('-' . $i . ' months')->format('Y-m');
        }
        return $out;
    }

    private static function in($at, \DateTimeInterface $from, \DateTimeInterface $to)
    {
        return $at instanceof \DateTimeInterface && $at->getTimestamp() >= $from->getTimestamp() && $at->getTimestamp() < $to->getTimestamp();
    }

    private static function round($v, $cur)
    {
        return round((float)$v, in_array(strtoupper((string)$cur), RealEstateAgency::ZERO_DECIMAL, true) ? 0 : 2);
    }

    private static function rows($collection, array $equals, $limit = 5000)
    {
        $rows = RealEstateAgency::query($collection, $equals, $limit);
        foreach ($rows as $id => &$d) {
            $d['id'] = $id;
        }
        unset($d);
        return $rows;
    }

    public static function rentLine(array $r, $feePercent = null)
    {
        $cur = (string)($r['currency'] ?? '');
        $amount = (float)($r['amount'] ?? 0);
        $repairs = 0.0;
        foreach ((array)($r['repairs'] ?? []) as $x) {
            $repairs += (float)($x['amount'] ?? 0);
        }
        $hasOwner = (string)($r['ownerId'] ?? '') !== '';
        $hasAgency = (string)($r['agencyId'] ?? '') !== '';
        if (($r['paidVia'] ?? '') === 'spideli' && is_array($r['split'] ?? null)) {
            $s = $r['split'];
            $commission = (float)($s['commission'] ?? 0);
            $fee = $hasOwner ? (float)($s['agencyShare'] ?? 0) : 0.0;
            $net = $hasOwner ? (float)($s['ownerShare'] ?? 0) : (float)($s['agencyShare'] ?? 0);
            $via = 'spideli';
        } else {
            $commission = (float)($r['commissionOwed'] ?? 0);
            $fee = $hasOwner && $hasAgency && is_numeric($feePercent) ? self::round($amount * (float)$feePercent / 100, $cur) : 0.0;
            $net = max(0.0, $amount - $commission - $fee - $repairs);
            $via = 'outside';
        }
        return ['rentId' => (string)($r['id'] ?? ''), 'period' => (string)($r['period'] ?? ''), 'paidAt' => $r['paidAt'] ?? null, 'via' => $via, 'currency' => $cur,
            'propertyId' => (string)($r['propertyId'] ?? ''), 'propertyTitle' => (string)($r['propertyTitle'] ?? ''), 'leaseId' => (string)($r['leaseId'] ?? ''),
            'amount' => self::round($amount, $cur), 'commission' => self::round($commission, $cur), 'fee' => self::round($fee, $cur),
            'repairs' => self::round($repairs, $cur), 'net' => self::round($net, $cur)];
    }

    public static function totals(array $lines)
    {
        $t = [];
        foreach ($lines as $l) {
            $c = $l['currency'];
            $t[$c] = $t[$c] ?? ['amount' => 0.0, 'commission' => 0.0, 'fee' => 0.0, 'repairs' => 0.0, 'net' => 0.0, 'count' => 0];
            foreach (['amount', 'commission', 'fee', 'repairs', 'net'] as $k) {
                $t[$c][$k] = self::round($t[$c][$k] + $l[$k], $c);
            }
            $t[$c]['count']++;
        }
        return $t;
    }

    /** The fee % of each lease's mandate: [leaseId => feePercent|null]. */
    private static function fees(array $leases)
    {
        $cache = [];
        $out = [];
        foreach ($leases as $id => $l) {
            $mid = (string)($l['mandateId'] ?? '');
            if ($mid !== '' && preg_match(RealEstateAgency::ID, $mid) && !array_key_exists($mid, $cache)) {
                $m = RealEstateAgency::get('re_mandates/' . $mid);
                $cache[$mid] = $m['feePercent'] ?? null;
            }
            $out[$id] = $cache[$mid] ?? null;
        }
        return $out;
    }

    /** D16: the owner's statement for a month (every property of theirs, the agency-managed ones too). */
    public static function owner($ownerId, $ym)
    {
        [$ym, $from, $to] = self::month($ym);
        $fees = self::fees(self::rows('re_leases', ['ownerId' => (string)$ownerId]));
        $lines = $unpaid = [];
        foreach (self::rows('re_rents', ['ownerId' => (string)$ownerId]) as $r) {
            if (($r['status'] ?? '') === 'paid' && self::in($r['paidAt'] ?? null, $from, $to)) {
                $lines[] = self::rentLine($r, $fees[(string)($r['leaseId'] ?? '')] ?? null);
            } elseif (in_array($r['status'] ?? 'due', ['due', 'late', 'declared'], true) && (string)($r['period'] ?? '') <= $ym) {
                $unpaid[] = $r;
            }
        }
        usort($lines, function ($a, $b) { return strcmp($a['propertyTitle'] . $a['period'], $b['propertyTitle'] . $b['period']); });
        usort($unpaid, function ($a, $b) { return strcmp((string)($a['period'] ?? ''), (string)($b['period'] ?? '')); });
        $props = [];
        foreach ($lines as $l) {
            $props[$l['propertyId']]['title'] = $l['propertyTitle'];
            $props[$l['propertyId']]['lines'][] = $l;
        }
        foreach ($props as &$p) {
            $p['totals'] = self::totals($p['lines']);
        }
        unset($p);
        $repairs = array_values(array_filter(self::rows('re_repairs', ['ownerId' => (string)$ownerId]), function ($x) use ($ym) {
            return ($x['paidBy'] ?? '') === 'owner' && substr((string)($x['doneOn'] ?? ''), 0, 7) === $ym;
        }));
        return ['month' => $ym, 'properties' => $props, 'totals' => self::totals($lines), 'lines' => $lines, 'unpaid' => $unpaid, 'ownerRepairs' => $repairs];
    }

    /** D17: the agency's month. */
    public static function agency($agencyId, $ym)
    {
        [$ym, $from, $to] = self::month($ym);
        $leases = self::rows('re_leases', ['agencyId' => (string)$agencyId]);
        $fees = self::fees($leases);
        $lines = $owed = $unpaid = [];
        foreach (self::rows('re_rents', ['agencyId' => (string)$agencyId]) as $r) {
            if (($r['status'] ?? '') === 'paid' && self::in($r['paidAt'] ?? null, $from, $to)) {
                $lines[] = self::rentLine($r, $fees[(string)($r['leaseId'] ?? '')] ?? null);
            }
            if (($r['commissionStatus'] ?? '') === 'owed') {
                $c = (string)($r['currency'] ?? '');
                $owed[$c] = self::round(($owed[$c] ?? 0) + (float)($r['commissionOwed'] ?? 0), $c);
            }
            if (in_array($r['status'] ?? 'due', ['due', 'late'], true)) {
                $unpaid[] = $r;
            }
        }
        usort($lines, function ($a, $b) { return strcmp($a['propertyTitle'] . $a['period'], $b['propertyTitle'] . $b['period']); });
        $estimates = array_values(array_filter(self::rows('re_requests', ['agencyId' => (string)$agencyId]), function ($q) use ($from, $to) {
            return ($q['kind'] ?? '') === 'estimate' && ($q['status'] ?? '') === 'done' && self::in($q['answeredAt'] ?? null, $from, $to);
        }));
        $props = count(RealEstateAgency::query('re_properties', ['agencyId' => (string)$agencyId], 2000));
        $active = count(array_filter($leases, function ($l) { return ($l['status'] ?? '') === 'active'; }));
        return ['month' => $ym, 'lines' => $lines, 'totals' => self::totals($lines), 'owed' => $owed, 'unpaid' => $unpaid, 'estimates' => $estimates,
            'properties' => $props, 'rented' => $active, 'leases' => count($leases)];
    }
}
