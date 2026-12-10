<?php

namespace App\Services;

/**
 * Real Estate RE4 in the Store panel (client's answers, 10 Dec, D13 / D14): a property owner hands a property to an agency.
 * Same data as the admin's App\Helpers\RealEstateMandate (re_mandates/{rem_{ms}_{10}}): the owner asks (accepting the
 * agency's management fee) or withdraws the request; the agency's owner accepts (the property becomes managed by the
 * agency: managedBy agency, agencyId, mandateId) or refuses; either gives notice (the property goes back to its owner
 * after re_settings.mandateNoticeDays, by the admin's hourly job; 0 days = at once). Every change in one transaction.
 */
class RealEstateMandate
{
    const COLLECTION = 're_mandates';
    const STATUSES = ['requested', 'active', 'ending', 'ended', 'refused', 'cancelled'];
    const OPEN = ['requested', 'active', 'ending'];
    const RUNNING = ['active', 'ending'];
    const CLOSED_PROPERTY = ['sold', 'archived'];   // nothing to manage any more

    public static function fee($v)
    {
        return is_numeric($v) && $v >= 0 && $v <= 100 ? round((float)$v, 2) : null;
    }

    public static function agencyFee(array $agency = null)
    {
        return self::fee($agency['managementFee'] ?? null);
    }

    public static function state(array $m)
    {
        return in_array($m['status'] ?? '', self::STATUSES, true) ? $m['status'] : 'requested';
    }

    public static function pct($v)
    {
        return is_numeric($v) ? rtrim(rtrim(number_format((float)$v, 2, '.', ''), '0'), '.') . ' %' : '';
    }

    /** The region's notice period in days (the admin sets it; 30 by default; 0 = at once). */
    public static function noticeDays($regionId)
    {
        $s = is_string($regionId) && preg_match(RealEstateAgency::ID, $regionId) ? (RealEstateAgency::get('re_settings/' . $regionId) ?: []) : [];
        return is_numeric($s['mandateNoticeDays'] ?? null) ? max(0, min(365, (int)$s['mandateNoticeDays'])) : 30;
    }

    /** The agencies an owner may choose for a property: same section and region, switched on, approved, with a fee set. */
    public static function agenciesFor(array $property)
    {
        $out = [];
        if (!preg_match(RealEstateAgency::ID, (string)($property['sectionId'] ?? ''))) {
            return $out;
        }
        foreach (RealEstateAgency::query('re_agencies', ['sectionId' => (string)$property['sectionId']], 1000) as $id => $a) {
            if ((string)($a['regionId'] ?? '') === (string)($property['regionId'] ?? '') && ($a['isActive'] ?? true) !== false
                && RealEstateAgency::verified($a) && self::agencyFee($a) !== null) {
                $out[$id] = ['id' => $id, 'name' => (string)($a['name'] ?? $id), 'fee' => self::agencyFee($a), 'city' => (string)($a['city'] ?? '')];
            }
        }
        uasort($out, function ($a, $b) { return strcasecmp($a['name'], $b['name']); });
        return $out;
    }

    public static function ownerMandates($uid)
    {
        return self::sorted(RealEstateAgency::query(self::COLLECTION, ['ownerId' => (string)$uid], 2000));
    }

    public static function agencyMandates($agencyId)
    {
        return self::sorted(RealEstateAgency::query(self::COLLECTION, ['agencyId' => (string)$agencyId], 2000));
    }

    /** Open mandates first (waiting, running), then the newest. */
    private static function sorted(array $rows)
    {
        uasort($rows, function ($a, $b) {
            $ra = array_search(self::state($a), ['requested', 'active', 'ending', 'ended', 'refused', 'cancelled'], true);
            $rb = array_search(self::state($b), ['requested', 'active', 'ending', 'ended', 'refused', 'cancelled'], true);
            return $ra <=> $rb ?: RealEstateAgency::ts($b['createdAt'] ?? null) <=> RealEstateAgency::ts($a['createdAt'] ?? null);
        });
        return $rows;
    }

    /** A property's open mandate (waiting or running), or null. */
    public static function openFor($propertyId)
    {
        foreach (RealEstateAgency::query(self::COLLECTION, ['propertyId' => (string)$propertyId], 200) as $id => $m) {
            if (in_array(self::state($m), self::OPEN, true)) {
                return $m + ['id' => $id];
            }
        }
        return null;
    }

    /** The owner's properties that can be handed to an agency now: managed by the owner, not sold / archived, nothing open. */
    public static function handable($uid)
    {
        $open = [];
        foreach (self::ownerMandates($uid) as $m) {
            if (in_array(self::state($m), self::OPEN, true)) {
                $open[(string)($m['propertyId'] ?? '')] = true;
            }
        }
        return array_filter(RealEstateAgency::ownerProperties($uid), function ($p, $id) use ($open) {
            return ($p['managedBy'] ?? 'owner') === 'owner' && !in_array($p['status'] ?? '', self::CLOSED_PROPERTY, true) && !isset($open[$id]);
        }, ARRAY_FILTER_USE_BOTH);
    }

    private static function event($by, $action, $note = '')
    {
        return ['at' => new \DateTimeImmutable('now', new \DateTimeZone('UTC')), 'by' => (string)$by, 'action' => (string)$action, 'note' => mb_substr(trim((string)$note), 0, 300)];
    }

    private static function history(array $m, array $event)
    {
        $h = is_array($m['history'] ?? null) ? array_values($m['history']) : [];
        $h[] = $event;
        return $h;
    }

    /** The owner asks an agency to manage a property, accepting its fee. Returns the mandate id; RuntimeException otherwise. */
    public static function ask($ownerUid, $propertyId, $agencyId, $feeAccepted)
    {
        if (!$feeAccepted) {
            throw new \RuntimeException(trans('lang.rem_err_accept_fee'));
        }
        $p = preg_match(RealEstateAgency::ID, (string)$propertyId) ? RealEstateAgency::get('re_properties/' . $propertyId) : null;
        if (!$p || (string)($p['ownerId'] ?? '') !== (string)$ownerUid) {
            throw new \RuntimeException(trans('lang.re_not_found'));
        }
        if (!isset(self::handable($ownerUid)[$propertyId])) {
            throw new \RuntimeException(trans('lang.rem_err_property'));
        }
        $agencies = self::agenciesFor($p);
        if (!isset($agencies[(string)$agencyId])) {
            throw new \RuntimeException(trans('lang.rem_err_agency'));
        }
        $id = 'rem_' . (int)floor(microtime(true) * 1000) . '_' . strtolower(\Illuminate\Support\Str::random(10));
        $now = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
        return RealEstateAgency::transact(function ($read) use ($id, $propertyId, $agencyId, $ownerUid, $now) {
            $docs = $read(['re_properties/' . $propertyId, 're_agencies/' . $agencyId]);
            $p = $docs['re_properties/' . $propertyId];
            $a = $docs['re_agencies/' . $agencyId];
            if (!$p || ($p['managedBy'] ?? 'owner') !== 'owner' || (string)($p['ownerId'] ?? '') !== (string)$ownerUid || !$a || self::agencyFee($a) === null) {
                throw new \RuntimeException(trans('lang.rem_err_property'));
            }
            $fee = self::agencyFee($a);   // the fee read now is the one the owner accepts
            return ['writes' => [['path' => self::COLLECTION . '/' . $id, 'mode' => 'create', 'fields' => [
                'id' => $id, 'propertyId' => (string)$propertyId, 'propertyTitle' => mb_substr((string)($p['title'] ?? ''), 0, 160), 'ownerId' => (string)$ownerUid,
                'agencyId' => (string)$agencyId, 'agencyName' => (string)($a['name'] ?? ''), 'sectionId' => (string)($p['sectionId'] ?? ''), 'regionId' => (string)($p['regionId'] ?? ''),
                'feePercent' => $fee, 'status' => 'requested', 'requestedAt' => $now,
                'history' => [self::event('owner', 'requested', self::pct($fee))], 'createdAt' => true, 'updatedAt' => true,
            ]]], 'result' => $id];
        });
    }

    /** The owner withdraws a request the agency has not answered. */
    public static function cancel($ownerUid, $id)
    {
        return self::change($id, function (array $m) use ($ownerUid) {
            if ((string)($m['ownerId'] ?? '') !== (string)$ownerUid || self::state($m) !== 'requested') {
                throw new \RuntimeException(trans('lang.rem_err_state'));
            }
            return [['status' => 'cancelled', 'history' => self::history($m, self::event('owner', 'cancelled'))], null];
        });
    }

    /** The agency accepts: the mandate runs, the property becomes managed by the agency (in the same transaction). */
    public static function accept($agencyId, $id)
    {
        return self::change($id, function (array $m, array $p = null) use ($agencyId, $id) {
            if ((string)($m['agencyId'] ?? '') !== (string)$agencyId || self::state($m) !== 'requested') {
                throw new \RuntimeException(trans('lang.rem_err_state'));
            }
            if (!$p || (string)($p['ownerId'] ?? '') !== (string)($m['ownerId'] ?? '') || ($p['managedBy'] ?? 'owner') !== 'owner'
                || in_array($p['status'] ?? '', self::CLOSED_PROPERTY, true)) {
                throw new \RuntimeException(trans('lang.rem_err_property_changed'));
            }
            $now = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
            return [['status' => 'active', 'answeredAt' => $now, 'startedAt' => $now, 'history' => self::history($m, self::event('agency', 'accepted'))],
                ['managedBy' => 'agency', 'agencyId' => (string)$agencyId, 'agentId' => '', 'mandateId' => (string)$id]];
        }, true);
    }

    /** The agency refuses a request (a reason is optional; the owner sees it). */
    public static function refuse($agencyId, $id, $reason)
    {
        return self::change($id, function (array $m) use ($agencyId, $reason) {
            if ((string)($m['agencyId'] ?? '') !== (string)$agencyId || self::state($m) !== 'requested') {
                throw new \RuntimeException(trans('lang.rem_err_state'));
            }
            return [['status' => 'refused', 'answeredAt' => new \DateTimeImmutable('now', new \DateTimeZone('UTC')), 'refuseReason' => mb_substr(trim((string)$reason), 0, 300),
                'history' => self::history($m, self::event('agency', 'refused', $reason))], null];
        });
    }

    /**
     * The owner or the agency gives notice on a running mandate: it ends after the region's notice period (the admin's
     * hourly job then gives the property back); with 0 days it ends at once here. $by: "owner" (with the owner's uid) or
     * "agency" (with the agency id).
     */
    public static function notice($by, $whoId, $id, $reason)
    {
        return self::change($id, function (array $m, array $p = null) use ($by, $whoId, $id, $reason) {
            $mine = $by === 'owner' ? (string)($m['ownerId'] ?? '') === (string)$whoId : (string)($m['agencyId'] ?? '') === (string)$whoId;
            if (!$mine || self::state($m) !== 'active') {
                throw new \RuntimeException(trans('lang.rem_err_state'));
            }
            $now = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
            $days = self::noticeDays((string)($m['regionId'] ?? ''));
            $reason = mb_substr(trim((string)$reason), 0, 300);
            $history = self::history($m, self::event($by, 'notice', $reason));
            if ($days === 0) {   // no notice period in this region: back to the owner now
                $history[] = self::event('system', 'ended', 'no notice period');
                return [['status' => 'ended', 'noticeBy' => $by, 'noticeAt' => $now, 'endsAt' => $now, 'endedAt' => $now, 'endedBy' => $by, 'endReason' => $reason, 'history' => $history],
                    $p && (string)($p['mandateId'] ?? '') === (string)$id ? ['managedBy' => 'owner', 'agencyId' => '', 'agentId' => '', 'mandateId' => ''] : null];
            }
            return [['status' => 'ending', 'noticeBy' => $by, 'noticeAt' => $now, 'endsAt' => $now->modify('+' . $days . ' days'), 'endReason' => $reason, 'history' => $history], null];
        }, true);
    }

    /** Reads the mandate (and its property), applies $rule => [mandate fields, property fields|null], writes both in one go. */
    private static function change($id, callable $rule, $withProperty = false)
    {
        if (!preg_match(RealEstateAgency::ID, (string)$id)) {
            throw new \RuntimeException(trans('lang.re_not_found'));
        }
        return RealEstateAgency::transact(function ($read) use ($id, $rule, $withProperty) {
            $m = $read([self::COLLECTION . '/' . $id])[self::COLLECTION . '/' . $id];
            if (!$m) {
                throw new \RuntimeException(trans('lang.re_not_found'));
            }
            $pid = (string)($m['propertyId'] ?? '');
            $p = $withProperty && preg_match(RealEstateAgency::ID, $pid) ? $read(['re_properties/' . $pid])['re_properties/' . $pid] : null;
            [$mf, $pf] = $rule($m, $p);
            $writes = [['path' => self::COLLECTION . '/' . $id, 'mode' => 'update', 'fields' => $mf + ['updatedAt' => true]]];
            if ($pf) {
                $writes[] = ['path' => 're_properties/' . $pid, 'mode' => 'update', 'fields' => $pf + ['updatedAt' => true]];
            }
            return ['writes' => $writes, 'result' => true];
        });
    }
}
