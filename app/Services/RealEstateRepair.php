<?php

namespace App\Services;

/**
 * Real Estate RE5 repairs and complaints in the Store panel (client's answer 10 Dec, D15; user 10 Dec, D26-D29; spec R11).
 * Same data as the admin's App\Helpers\RealEstateRepair and the website's RealEstateRentShop:
 *
 *   re_tickets/{rtk_…}   the tenants' reports (website / app): the manager (the agency, or the owner who manages) answers in the
 *                        thread (messages [{at, by agency|owner, name, text, photos}]) and sets the status open | in_progress |
 *                        solved | closed; the owner sees the agency's ones read-only.
 *   re_repairs/{rrp_…}   recorded here by the manager: cost, invoice photo (required), done on, paid by agency | owner | tenant,
 *                        optionally for a report (its repairId). Paid by the agency on an OWNER'S property: "waiting_owner" until
 *                        the owner approves (D29: every one) -> "approved" (remaining = cost; taken from the owner's share of the
 *                        next rents and paid to the agency, D26, by the website's payment) or "refused" (only recorded). All other
 *                        repairs: "recorded" (D28).
 * D27: a rent the manager confirms / records as paid outside takes the approved repairs from the owner's part of it, outside
 * (outside(), called by RealEstateLease::settle()). "Who" is RealEstateListing's.
 */
class RealEstateRepair
{
    const TICKETS = 're_tickets';
    const REPAIRS = 're_repairs';
    const TICKET_STATUSES = ['open', 'in_progress', 'solved', 'closed'];
    const TICKET_OPEN = ['open', 'in_progress'];
    const REPAIR_STATUSES = ['waiting_owner', 'approved', 'refused', 'settled', 'recorded'];
    const PAID_BY = ['agency', 'owner', 'tenant'];
    const STORAGE = '#^https://firebasestorage\.googleapis\.com/[^\s"<>]+$#';
    const MESSAGE_PHOTOS = 4;

    public static function ticketState(array $t)
    {
        return in_array($t['status'] ?? '', self::TICKET_STATUSES, true) ? $t['status'] : 'open';
    }

    public static function repairState(array $r)
    {
        return in_array($r['status'] ?? '', self::REPAIR_STATUSES, true) ? $r['status'] : 'recorded';
    }

    /** Whether the lister manages this report / repair (the agency's; the owner's own when no agency). */
    public static function manages(array $who, array $d)
    {
        return RealEstateLease::manages($who, $d);
    }

    /** Whether the lister may see it: manages it, or is the property's owner (read-only). */
    public static function sees(array $who, array $d)
    {
        return self::manages($who, $d) || ($who['kind'] === 'owner' && (string)($d['ownerId'] ?? '') === RealEstateLease::whoId($who));
    }

    private static function rows(array $who, $collection)
    {
        $field = $who['kind'] === 'agency' ? 'agencyId' : 'ownerId';
        $rows = RealEstateAgency::query($collection, [$field => RealEstateLease::whoId($who)], 2000);
        foreach ($rows as $id => &$d) {
            $d['id'] = $id;
            $d['mine'] = self::manages($who, $d);
        }
        unset($d);
        return $rows;
    }

    /* ------------------------------------------------------------ the tenants' reports */

    /** The reports: open ones first (urgent first), then the newest. */
    public static function tickets(array $who)
    {
        $rows = self::rows($who, self::TICKETS);
        uasort($rows, function ($a, $b) {
            $oa = (int)in_array(self::ticketState($a), self::TICKET_OPEN, true);
            $ob = (int)in_array(self::ticketState($b), self::TICKET_OPEN, true);
            $ua = (int)(($a['urgency'] ?? '') === 'urgent' && $oa);
            $ub = (int)(($b['urgency'] ?? '') === 'urgent' && $ob);
            return $ob <=> $oa ?: $ub <=> $ua ?: RealEstateAgency::ts($b['createdAt'] ?? null) <=> RealEstateAgency::ts($a['createdAt'] ?? null);
        });
        return $rows;
    }

    public static function ticket(array $who, $id)
    {
        $t = is_string($id) && preg_match(RealEstateAgency::ID, $id) ? RealEstateAgency::get(self::TICKETS . '/' . $id) : null;
        if (!$t || !self::sees($who, $t)) {
            return null;
        }
        return $t + ['id' => $id, 'mine' => self::manages($who, $t)];
    }

    /**
     * The manager answers a report: a message (text and / or up to 4 photos) and / or a new status. Returns true;
     * RuntimeException otherwise.
     */
    public static function answer(array $who, $id, $text, $photos, $status, $name)
    {
        $text = mb_substr(trim((string)$text), 0, 2000);
        $list = [];
        foreach ((array)$photos as $u) {
            if (!is_string($u) || $u === '') {
                continue;
            }
            if (strlen($u) > 1000 || !preg_match(self::STORAGE, $u)) {
                throw new \RuntimeException(trans('lang.rrp_err_photo'));
            }
            $list[] = $u;
        }
        $list = array_values(array_unique($list));
        if (count($list) > self::MESSAGE_PHOTOS) {
            throw new \RuntimeException(trans('lang.rrp_err_photos_max', ['n' => self::MESSAGE_PHOTOS]));
        }
        $status = in_array($status, self::TICKET_STATUSES, true) ? $status : '';
        if ($text === '' && !$list && $status === '') {
            throw new \RuntimeException(trans('lang.rrp_err_message'));
        }
        if (!is_string($id) || !preg_match(RealEstateAgency::ID, $id)) {
            throw new \RuntimeException(trans('lang.re_not_found'));
        }
        return RealEstateAgency::transact(function ($read) use ($who, $id, $text, $list, $status, $name) {
            $t = $read([self::TICKETS . '/' . $id])[self::TICKETS . '/' . $id];
            if (!$t || !self::manages($who, $t)) {
                throw new \RuntimeException(trans('lang.re_not_found'));
            }
            if (self::ticketState($t) === 'closed' && ($status === '' || $status === 'closed')) {
                throw new \RuntimeException(trans('lang.rrp_err_closed'));
            }
            $f = [];
            if ($text !== '' || $list) {
                $m = is_array($t['messages'] ?? null) ? array_values($t['messages']) : [];
                $m[] = ['at' => new \DateTimeImmutable('now', new \DateTimeZone('UTC')), 'by' => $who['kind'], 'name' => mb_substr((string)$name, 0, 80), 'text' => $text, 'photos' => $list];
                $f['messages'] = $m;
            }
            if ($status !== '' && $status !== self::ticketState($t)) {
                $f['status'] = $status;
                $f['closedAt'] = $status === 'closed' ? new \DateTimeImmutable('now', new \DateTimeZone('UTC')) : null;
                if ($status === 'closed') {
                    $f['closedBy'] = $who['kind'];
                }
            }
            return ['result' => true, 'writes' => $f ? [['path' => self::TICKETS . '/' . $id, 'mode' => 'update', 'fields' => $f + ['updatedAt' => true]]] : []];
        });
    }

    /* ------------------------------------------------------------ repairs */

    /** The repairs, waiting for the owner first, then the newest. */
    public static function repairs(array $who)
    {
        $rows = self::rows($who, self::REPAIRS);
        uasort($rows, function ($a, $b) {
            $wa = (int)(self::repairState($a) === 'waiting_owner');
            $wb = (int)(self::repairState($b) === 'waiting_owner');
            return $wb <=> $wa ?: RealEstateAgency::ts($b['createdAt'] ?? null) <=> RealEstateAgency::ts($a['createdAt'] ?? null);
        });
        return $rows;
    }

    public static function repair(array $who, $id)
    {
        $r = is_string($id) && preg_match(RealEstateAgency::ID, $id) ? RealEstateAgency::get(self::REPAIRS . '/' . $id) : null;
        if (!$r || !self::sees($who, $r)) {
            return null;
        }
        return $r + ['id' => $id, 'mine' => self::manages($who, $r)];
    }

    /** The properties the lister manages (a repair can be recorded on them): agency: its own and the managed ones; owner: theirs. */
    public static function properties(array $who)
    {
        return $who['kind'] === 'agency'
            ? RealEstateAgency::properties(RealEstateLease::whoId($who))
            : array_filter(RealEstateAgency::ownerProperties(RealEstateLease::whoId($who)), function ($p) { return ($p['managedBy'] ?? 'owner') === 'owner' && (string)($p['agencyId'] ?? '') === ''; });
    }

    /** Who can pay for a repair: an agency (on an owner's property: the agency, the owner or the tenant); an owner: owner or tenant. */
    public static function payers(array $who)
    {
        return $who['kind'] === 'agency' ? self::PAID_BY : ['owner', 'tenant'];
    }

    /** The repair form: [fields, errors]. */
    public static function form(array $who, array $in, $currency)
    {
        $e = [];
        $title = mb_substr(trim((string)($in['title'] ?? '')), 0, 120);
        if ($title === '') {
            $e[] = trans('lang.rrp_err_title');
        }
        $v = trim((string)($in['cost'] ?? ''));
        $cost = is_numeric($v) && (float)$v <= 1000000000 ? RealEstateAgency::money($v, $currency) : null;
        if ($cost === null || $cost <= 0) {
            $e[] = trans('lang.rrp_err_cost');
        }
        $utc = new \DateTimeZone('UTC');
        $d = (string)($in['doneOn'] ?? '');
        $on = \DateTimeImmutable::createFromFormat('!Y-m-d', $d, $utc);
        if (!$on || $on->format('Y-m-d') !== $d || $on > new \DateTimeImmutable('now', $utc) || $on < new \DateTimeImmutable('-2 years', $utc)) {
            $e[] = trans('lang.rrp_err_done_on');
        }
        $paidBy = in_array($in['paidBy'] ?? '', self::payers($who), true) ? $in['paidBy'] : '';
        if ($paidBy === '') {
            $e[] = trans('lang.rrp_err_paid_by');
        }
        $inv = trim((string)($in['invoice'] ?? ''));
        if ($inv === '' || strlen($inv) > 1000 || !preg_match(self::STORAGE, $inv)) {
            $e[] = trans('lang.rrp_err_invoice');
        }
        return [['title' => $title, 'description' => mb_substr(trim((string)($in['description'] ?? '')), 0, 2000), 'cost' => $cost ?: 0, 'doneOn' => $on ? $d : '',
            'paidBy' => $paidBy, 'invoice' => ['url' => $inv]], array_values(array_unique($e))];
    }

    /**
     * Records a repair on a property the lister manages, optionally for one of its reports. An agency's repair on an owner's
     * property waits for the owner; all others are only recorded. Returns the id; RuntimeException otherwise.
     */
    public static function create(array $who, $propertyId, $ticketId, array $f, $byUid)
    {
        $props = self::properties($who);
        if (!is_string($propertyId) || !isset($props[$propertyId])) {
            throw new \RuntimeException(trans('lang.rrp_err_property'));
        }
        $id = 'rrp_' . (int)floor(microtime(true) * 1000) . '_' . strtolower(\Illuminate\Support\Str::random(10));
        $ticketId = is_string($ticketId) && preg_match(RealEstateAgency::ID, $ticketId) ? $ticketId : '';
        return RealEstateAgency::transact(function ($read) use ($who, $propertyId, $ticketId, $f, $byUid, $id) {
            $paths = ['re_properties/' . $propertyId];
            if ($ticketId !== '') {
                $paths[] = self::TICKETS . '/' . $ticketId;
            }
            $docs = $read($paths);
            $p = $docs['re_properties/' . $propertyId];
            $mine = $p && ($who['kind'] === 'agency' ? (string)($p['agencyId'] ?? '') === RealEstateLease::whoId($who)
                : (string)($p['ownerId'] ?? '') === RealEstateLease::whoId($who) && ($p['managedBy'] ?? 'owner') === 'owner' && (string)($p['agencyId'] ?? '') === '');
            if (!$mine) {
                throw new \RuntimeException(trans('lang.rrp_err_property'));
            }
            $t = $ticketId !== '' ? $docs[self::TICKETS . '/' . $ticketId] : null;
            if ($ticketId !== '' && (!$t || !self::manages($who, $t) || (string)($t['propertyId'] ?? '') !== (string)$propertyId)) {
                throw new \RuntimeException(trans('lang.rrp_err_ticket'));
            }
            $ownerId = (string)($p['ownerId'] ?? '');
            $isAgency = $who['kind'] === 'agency';
            $waits = $isAgency && $f['paidBy'] === 'agency' && $ownerId !== '';
            $writes = [['path' => self::REPAIRS . '/' . $id, 'mode' => 'create', 'fields' => $f + [
                'id' => $id, 'propertyId' => (string)$propertyId, 'propertyTitle' => mb_substr((string)($p['title'] ?? ''), 0, 160), 'leaseId' => (string)($t['leaseId'] ?? ($p['leaseId'] ?? '')),
                'ticketId' => $ticketId, 'ownerId' => $ownerId, 'agencyId' => $isAgency ? RealEstateLease::whoId($who) : '', 'sectionId' => (string)($p['sectionId'] ?? ''),
                'regionId' => (string)($p['regionId'] ?? ''), 'currency' => RealEstateAgency::currencyOf((string)($p['regionId'] ?? '')),
                'status' => $waits ? 'waiting_owner' : 'recorded', 'remaining' => 0, 'deductions' => [],
                'recordedBy' => ($isAgency ? 'agency:' : 'owner:') . $byUid, 'createdAt' => true, 'updatedAt' => true,
            ]]];
            if ($t) {
                $writes[] = ['path' => self::TICKETS . '/' . $ticketId, 'mode' => 'update', 'fields' => ['repairId' => $id, 'updatedAt' => true]];
            }
            return ['result' => $id, 'writes' => $writes];
        });
    }

    /** D29: the owner approves (it is then taken from their share of the next rents, D26) or refuses an agency's repair. */
    public static function ownerAnswer(array $who, $id, $approve, $note)
    {
        if ($who['kind'] !== 'owner' || !is_string($id) || !preg_match(RealEstateAgency::ID, $id)) {
            throw new \RuntimeException(trans('lang.re_not_found'));
        }
        $note = mb_substr(trim((string)$note), 0, 300);
        if (!$approve && $note === '') {
            throw new \RuntimeException(trans('lang.rrp_err_reason'));
        }
        return RealEstateAgency::transact(function ($read) use ($who, $id, $approve, $note) {
            $r = $read([self::REPAIRS . '/' . $id])[self::REPAIRS . '/' . $id];
            if (!$r || (string)($r['ownerId'] ?? '') !== RealEstateLease::whoId($who)) {
                throw new \RuntimeException(trans('lang.re_not_found'));
            }
            if (self::repairState($r) !== 'waiting_owner') {
                throw new \RuntimeException(trans('lang.rrp_err_answered'));
            }
            $now = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
            $f = ['ownerAnswer' => ['at' => $now, 'note' => $note], 'updatedAt' => true];
            $f += $approve ? ['status' => 'approved', 'remaining' => RealEstateAgency::num($r['cost'] ?? 0), 'approvedAt' => $now] : ['status' => 'refused'];
            return ['result' => $approve ? 'approved' : 'refused', 'writes' => [['path' => self::REPAIRS . '/' . $id, 'mode' => 'update', 'fields' => $f]]];
        });
    }

    /* ------------------------------------------------------------ D27: a rent paid outside */

    /** The repair ids that may wait on a property (read again inside the transaction). */
    public static function candidates($propertyId)
    {
        return is_string($propertyId) && preg_match(RealEstateAgency::ID, $propertyId)
            ? array_keys(RealEstateAgency::query(self::REPAIRS, ['propertyId' => $propertyId], 500)) : [];
    }

    /**
     * Inside a transaction: the approved repairs a rent paid outside takes from the owner's part of it (the amount less the
     * commission owed and the running mandate's fee), oldest approved first. Returns [rent repair lines, writes].
     */
    public static function outside(callable $read, array $rent, array $lease, $commission, array $ids)
    {
        $agencyId = (string)($rent['agencyId'] ?? '');
        $ownerId = (string)($rent['ownerId'] ?? '');
        if (!$ids || $agencyId === '' || $ownerId === '') {
            return [[], []];
        }
        $paths = array_map(function ($x) { return self::REPAIRS . '/' . $x; }, $ids);
        $mid = (string)($lease['mandateId'] ?? '');
        if (preg_match(RealEstateAgency::ID, $mid)) {
            $paths[] = 're_mandates/' . $mid;
        }
        $docs = $read($paths);
        $mandate = $mid !== '' ? ($docs['re_mandates/' . $mid] ?? null) : null;
        $waiting = [];
        foreach ($ids as $x) {
            $r = $docs[self::REPAIRS . '/' . $x] ?? null;
            if ($r && self::repairState($r) === 'approved' && (float)($r['remaining'] ?? 0) > 0 && (string)($r['agencyId'] ?? '') === $agencyId
                && (string)($r['ownerId'] ?? '') === $ownerId && (string)($r['propertyId'] ?? '') === (string)($rent['propertyId'] ?? '')) {
                $waiting[] = $r + ['id' => $x];
            }
        }
        if (!$waiting) {
            return [[], []];
        }
        usort($waiting, function ($a, $b) { return RealEstateAgency::ts($a['approvedAt'] ?? null) <=> RealEstateAgency::ts($b['approvedAt'] ?? null) ?: strcmp($a['id'], $b['id']); });
        $cur = strtoupper((string)($rent['currency'] ?? ''));
        $dec = in_array($cur, RealEstateAgency::ZERO_DECIMAL, true) ? 0 : 2;
        $amount = (float)($rent['amount'] ?? 0);
        $fee = 0.0;
        if ($mandate && in_array($mandate['status'] ?? '', ['active', 'ending'], true) && is_numeric($mandate['feePercent'] ?? null) && (string)($mandate['agencyId'] ?? '') === $agencyId) {
            $fee = round($amount * (float)$mandate['feePercent'] / 100, $dec);
        }
        $left = round(max(0.0, $amount - (float)$commission - $fee), $dec);
        $now = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
        $lines = $writes = [];
        foreach ($waiting as $r) {
            if ($left <= 0) {
                break;
            }
            $take = round(min((float)$r['remaining'], $left), $dec);
            if ($take <= 0) {
                continue;
            }
            $left = round($left - $take, $dec);
            $remaining = round(max(0.0, (float)$r['remaining'] - $take), $dec);
            $ded = is_array($r['deductions'] ?? null) ? array_values($r['deductions']) : [];
            $ded[] = ['rentId' => (string)($rent['id'] ?? ''), 'period' => (string)($rent['period'] ?? ''), 'amount' => RealEstateAgency::num($take), 'via' => 'outside', 'at' => $now];
            $writes[] = ['path' => self::REPAIRS . '/' . $r['id'], 'mode' => 'update', 'fields' => ['remaining' => RealEstateAgency::num($remaining), 'deductions' => $ded,
                'status' => $remaining > 0 ? 'approved' : 'settled', 'updatedAt' => true] + ($remaining > 0 ? [] : ['settledAt' => $now])];
            $lines[] = ['repairId' => $r['id'], 'title' => (string)($r['title'] ?? ''), 'amount' => RealEstateAgency::num($take), 'via' => 'outside'];
        }
        return [$lines, $writes];
    }
}
