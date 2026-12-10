<?php

namespace App\Services;

/**
 * Real Estate RE6 in the Store panel (client's answers 10 Dec, D18 / D19; user 10 Dec, D33-D36; spec R12): construction projects
 * and pre-sales. Same data as the admin's App\Helpers\RealEstateProject:
 *   re_projects, re_project_updates (private timeline), re_project_expenses (D33: recorded only, with an invoice),
 *   re_presale_units (available | reserved | sold), re_reservations (requested on spideli.com; the manager confirms with the
 *   deposit paid to them outside Spideli (D19), or refuses; a confirmed one can be cancelled: the unit is available again).
 * Who manages a project: the agency that created it (its owner and agents), or the owner for their own (no agency). D36: a
 * project an agency creates for an owner waits for the owner's acceptance; the owner sees everything of it (D18: the budget and
 * the spending too) but changes nothing, except accepting or refusing it. "Who" is RealEstateListing's.
 */
class RealEstateProjects
{
    const PROJECTS = 're_projects';
    const UPDATES = 're_project_updates';
    const EXPENSES = 're_project_expenses';
    const UNITS = 're_presale_units';
    const RESERVATIONS = 're_reservations';
    const STATUSES = ['active', 'completed', 'cancelled'];
    const UNIT_STATUSES = ['available', 'reserved', 'sold'];
    const RESERVATION_STATUSES = ['requested', 'confirmed', 'refused', 'cancelled'];
    const STORAGE = '#^https://firebasestorage\.googleapis\.com/[^\s"<>]+$#';
    const MAX_PHOTOS = 10;
    const UPDATE_PHOTOS = 6;
    const MAX_STAGES = 20;

    public static function state(array $p)
    {
        return in_array($p['status'] ?? '', self::STATUSES, true) ? $p['status'] : 'active';
    }

    /** D36: the owner's answer; '' when none is needed (an agency's own project, or an owner's own). */
    public static function ownerState(array $p)
    {
        if ((string)($p['ownerId'] ?? '') === '' || (string)($p['agencyId'] ?? '') === '') {
            return '';
        }
        return in_array($p['ownerStatus'] ?? '', ['pending', 'accepted', 'refused'], true) ? $p['ownerStatus'] : 'pending';
    }

    public static function whoId(array $who)
    {
        return $who['kind'] === 'agency' ? (string)$who['agency']['id'] : (string)$who['owner']['id'];
    }

    /** Whether the lister manages the project (changes it). */
    public static function manages(array $who, array $p)
    {
        return $who['kind'] === 'agency'
            ? (string)($p['agencyId'] ?? '') === self::whoId($who)
            : (string)($p['ownerId'] ?? '') === self::whoId($who) && (string)($p['agencyId'] ?? '') === '';
    }

    public static function sees(array $who, array $p)
    {
        return self::manages($who, $p) || ($who['kind'] === 'owner' && (string)($p['ownerId'] ?? '') === self::whoId($who));
    }

    public static function progress(array $stages)
    {
        $vals = array_map(function ($s) { return max(0, min(100, (int)($s['progress'] ?? 0))); }, array_values(array_filter($stages, 'is_array')));
        return $vals ? (int)round(array_sum($vals) / count($vals)) : 0;
    }

    private static function date($v, $past = null)
    {
        $v = (string)$v;
        $d = \DateTimeImmutable::createFromFormat('!Y-m-d', $v, new \DateTimeZone('UTC'));
        if (!$d || $d->format('Y-m-d') !== $v || $d < new \DateTimeImmutable('-5 years') || $d > new \DateTimeImmutable('+10 years')) {
            return null;
        }
        if ($past === true && $d > new \DateTimeImmutable('now', new \DateTimeZone('UTC'))) {
            return null;
        }
        return $v;
    }

    private static function photos($list, $max, &$e)
    {
        $out = [];
        foreach ((array)$list as $u) {
            if (!is_string($u) || $u === '') {
                continue;
            }
            if (strlen($u) > 1000 || !preg_match(self::STORAGE, $u)) {
                $e[] = trans('lang.rpj_err_photo');
                continue;
            }
            $out[] = $u;
        }
        $out = array_values(array_unique($out));
        if (count($out) > $max) {
            $e[] = trans('lang.rpj_err_photos_max', ['n' => $max]);
        }
        return array_slice($out, 0, $max);
    }

    private static function newId($prefix)
    {
        return $prefix . '_' . (int)floor(microtime(true) * 1000) . '_' . strtolower(\Illuminate\Support\Str::random(10));
    }

    /* ------------------------------------------------------------ reading */

    /** The lister's projects (an owner also gets the agencies' ones for them), waiting for the owner first, then the newest. */
    public static function projects(array $who)
    {
        $rows = $who['kind'] === 'agency'
            ? RealEstateAgency::query(self::PROJECTS, ['agencyId' => self::whoId($who)], 2000)
            : RealEstateAgency::query(self::PROJECTS, ['ownerId' => self::whoId($who)], 2000);
        foreach ($rows as $id => &$p) {
            $p['id'] = $id;
            $p['mine'] = self::manages($who, $p);
        }
        unset($p);
        uasort($rows, function ($a, $b) {
            $wa = (int)(self::ownerState($a) === 'pending');
            $wb = (int)(self::ownerState($b) === 'pending');
            return $wb <=> $wa ?: RealEstateAgency::ts($b['createdAt'] ?? null) <=> RealEstateAgency::ts($a['createdAt'] ?? null);
        });
        return $rows;
    }

    /** A project the lister may see, with its updates, expenses, units and reservations; null otherwise. */
    public static function project(array $who, $id)
    {
        $p = is_string($id) && preg_match(RealEstateAgency::ID, $id) ? RealEstateAgency::get(self::PROJECTS . '/' . $id) : null;
        if (!$p || !self::sees($who, $p)) {
            return null;
        }
        $p['id'] = $id;
        $p['mine'] = self::manages($who, $p);
        $list = function ($coll) use ($id) {
            $rows = RealEstateAgency::query($coll, ['projectId' => $id], 2000);
            foreach ($rows as $k => &$r) {
                $r['id'] = $k;
            }
            unset($r);
            return $rows;
        };
        $p['updates'] = $list(self::UPDATES);
        uasort($p['updates'], function ($a, $b) { return RealEstateAgency::ts($b['at'] ?? null) <=> RealEstateAgency::ts($a['at'] ?? null); });
        $p['expenses'] = $list(self::EXPENSES);
        uasort($p['expenses'], function ($a, $b) { return strcmp((string)($b['date'] ?? ''), (string)($a['date'] ?? '')); });
        $p['units'] = $list(self::UNITS);
        uasort($p['units'], function ($a, $b) { return strcmp((string)($a['title'] ?? ''), (string)($b['title'] ?? '')); });
        $p['reservations'] = $list(self::RESERVATIONS);
        uasort($p['reservations'], function ($a, $b) {
            $ra = (int)(($a['status'] ?? '') === 'requested');
            $rb = (int)(($b['status'] ?? '') === 'requested');
            return $rb <=> $ra ?: RealEstateAgency::ts($b['createdAt'] ?? null) <=> RealEstateAgency::ts($a['createdAt'] ?? null);
        });
        $cur = (string)($p['currency'] ?? '');
        $p['spent'] = round(array_sum(array_map(function ($x) { return (float)($x['amount'] ?? 0); }, $p['expenses'])), in_array($cur, RealEstateAgency::ZERO_DECIMAL, true) ? 0 : 2);
        return $p;
    }

    /** A property owner by e-mail or phone (D36): [uid, user] or null. */
    public static function findOwner($text)
    {
        $text = trim((string)$text);
        if ($text === '') {
            return null;
        }
        if (strpos($text, '@') !== false) {
            $tries = array_map(function ($e) { return ['email' => $e]; }, array_unique([$text, strtolower($text)]));
        } else {
            $d = preg_replace('/[^0-9]/', '', $text);
            if (strlen($d) < 6 || strlen($d) > 15) {
                return null;
            }
            $tries = [['phoneNumber' => '+' . $d], ['phoneNumber' => $d]];
        }
        foreach ($tries as $eq) {
            foreach (RealEstateAgency::query('users', $eq, 5) as $uid => $u) {
                if (RealEstateAgency::isPropertyOwner($u) && ($u['active'] ?? true) !== false) {
                    return [(string)$uid, $u];
                }
            }
        }
        return null;
    }

    /* ------------------------------------------------------------ creating a project */

    /** The project form: [fields, errors]. Stages from stage_title[] / stage_end[]. */
    public static function form(array $in, $currency)
    {
        $e = [];
        $title = mb_substr(trim((string)($in['title'] ?? '')), 0, 120);
        $city = mb_substr(trim((string)($in['city'] ?? '')), 0, 80);
        if ($title === '') {
            $e[] = trans('lang.rpj_err_title');
        }
        if ($city === '') {
            $e[] = trans('lang.rpj_err_city');
        }
        $budget = null;
        $b = trim((string)($in['budget'] ?? ''));
        if ($b !== '') {
            $budget = is_numeric($b) && (float)$b <= 1e12 ? RealEstateAgency::money($b, $currency) : null;
            if ($budget === null || $budget <= 0) {
                $e[] = trans('lang.rpj_err_budget');
                $budget = null;
            }
        }
        $end = trim((string)($in['expectedEnd'] ?? '')) === '' ? '' : self::date($in['expectedEnd']);
        if ($end === null) {
            $e[] = trans('lang.rpj_err_date');
            $end = '';
        }
        $stages = [];
        $titles = (array)($in['stage_title'] ?? []);
        $ends = (array)($in['stage_end'] ?? []);
        foreach ($titles as $i => $t) {
            $t = mb_substr(trim((string)$t), 0, 80);
            if ($t === '') {
                continue;
            }
            $se = trim((string)($ends[$i] ?? '')) === '' ? '' : self::date($ends[$i]);
            if ($se === null) {
                $e[] = trans('lang.rpj_err_date');
                $se = '';
            }
            $stages[] = ['id' => 'st' . (count($stages) + 1), 'title' => $t, 'plannedEnd' => $se, 'doneOn' => '', 'progress' => 0, 'note' => ''];
        }
        if (count($stages) > self::MAX_STAGES) {
            $e[] = trans('lang.rpj_err_stages_max', ['n' => self::MAX_STAGES]);
        }
        $photos = self::photos($in['photos'] ?? [], self::MAX_PHOTOS, $e);
        return [['title' => $title, 'city' => $city, 'address' => mb_substr(trim((string)($in['address'] ?? '')), 0, 200),
            'description' => mb_substr(trim((string)($in['description'] ?? '')), 0, 3000), 'photos' => $photos, 'budget' => $budget, 'expectedEnd' => $end,
            'stages' => array_slice($stages, 0, self::MAX_STAGES)], array_values(array_unique($e))];
    }

    /** Creates a project. An agency may name an owner (D36: pending until accepted). Returns the id; RuntimeException otherwise. */
    public static function create(array $who, array $f, $ownerText, $byUid)
    {
        $isAgency = $who['kind'] === 'agency';
        $ownerId = '';
        if ($isAgency && trim((string)$ownerText) !== '') {
            $o = self::findOwner($ownerText);
            if (!$o) {
                throw new \RuntimeException(trans('lang.rpj_err_owner'));
            }
            $ownerId = $o[0];
        }
        [$sectionId, $regionId] = RealEstateListing::place($who);
        $currency = RealEstateAgency::currencyOf($regionId);
        if ($regionId === '' || $currency === '') {
            throw new \RuntimeException(trans('lang.rpj_err_region'));
        }
        $id = self::newId('rpj');
        RealEstateAgency::commit([['path' => self::PROJECTS . '/' . $id, 'mode' => 'create', 'fields' => $f + [
            'id' => $id, 'agencyId' => $isAgency ? self::whoId($who) : '', 'ownerId' => $isAgency ? $ownerId : self::whoId($who),
            'ownerStatus' => $isAgency && $ownerId !== '' ? 'pending' : 'accepted', 'progress' => self::progress($f['stages']),
            'sectionId' => $sectionId, 'regionId' => $regionId, 'currency' => $currency, 'status' => 'active', 'hidden' => null,
            'createdBy' => ($isAgency ? 'agency:' : 'owner:') . $byUid, 'createdAt' => true, 'updatedAt' => true,
        ]]]);
        return $id;
    }

    /* ------------------------------------------------------------ changes (one transaction each) */

    /**
     * Reads the project, checks the lister manages it (or, for 'answer', is its owner), applies $rule => writes. Returns the
     * rule's result. $more = other documents to read first.
     */
    private static function change(array $who, $id, callable $rule, array $more = [], $ownerAction = false)
    {
        if (!is_string($id) || !preg_match(RealEstateAgency::ID, $id)) {
            throw new \RuntimeException(trans('lang.re_not_found'));
        }
        return RealEstateAgency::transact(function ($read) use ($who, $id, $rule, $more, $ownerAction) {
            $docs = $read(array_merge([self::PROJECTS . '/' . $id], $more));
            $p = $docs[self::PROJECTS . '/' . $id];
            $allowed = $p && ($ownerAction ? $who['kind'] === 'owner' && (string)($p['ownerId'] ?? '') === self::whoId($who) : self::manages($who, $p));
            if (!$allowed) {
                throw new \RuntimeException(trans('lang.re_not_found'));
            }
            return $rule($p + ['id' => $id], $docs);
        });
    }

    /** D36: the owner accepts or refuses a project an agency created for them. */
    public static function answer(array $who, $id, $accept)
    {
        return self::change($who, $id, function ($p, $docs = null) use ($accept) {
            if (self::ownerState($p) !== 'pending') {
                throw new \RuntimeException(trans('lang.rpj_err_answered'));
            }
            return ['result' => $accept ? 'accepted' : 'refused', 'writes' => [['path' => self::PROJECTS . '/' . $p['id'], 'mode' => 'update',
                'fields' => ['ownerStatus' => $accept ? 'accepted' : 'refused', 'ownerAnsweredAt' => new \DateTimeImmutable('now', new \DateTimeZone('UTC')), 'updatedAt' => true]]]];
        }, [], true);
    }

    private static function activeOnly(array $p)
    {
        if (self::state($p) !== 'active') {
            throw new \RuntimeException(trans('lang.rpj_err_closed'));
        }
    }

    /** A progress update on a stage (progress %, a note, photos): the private timeline; the stage's progress (done at 100 %). */
    public static function postUpdate(array $who, $id, array $in, $byUid)
    {
        $e = [];
        $photos = self::photos($in['photos'] ?? [], self::UPDATE_PHOTOS, $e);
        $text = mb_substr(trim((string)($in['text'] ?? '')), 0, 2000);
        $prog = trim((string)($in['progress'] ?? ''));
        if ($prog !== '' && (!ctype_digit($prog) || (int)$prog > 100)) {
            $e[] = trans('lang.rpj_err_progress');
        }
        if ($text === '' && !$photos && $prog === '') {
            $e[] = trans('lang.rpj_err_update');
        }
        if ($e) {
            throw new \RuntimeException(implode(' ', array_unique($e)));
        }
        $stageId = (string)($in['stageId'] ?? '');
        $uid = self::newId('rpu');
        return self::change($who, $id, function ($p, $docs = null) use ($stageId, $prog, $text, $photos, $uid, $who, $byUid) {
            self::activeOnly($p);
            $stages = is_array($p['stages'] ?? null) ? array_values($p['stages']) : [];
            $found = false;
            foreach ($stages as &$s) {
                if (($s['id'] ?? '') === $stageId) {
                    $found = true;
                    if ($prog !== '') {
                        $s['progress'] = (int)$prog;
                        $s['doneOn'] = (int)$prog === 100 ? ($s['doneOn'] ?: gmdate('Y-m-d')) : '';
                    }
                    if ($text !== '') {
                        $s['note'] = $text;
                    }
                }
            }
            unset($s);
            if ($stageId !== '' && !$found) {
                throw new \RuntimeException(trans('lang.rpj_err_stage'));
            }
            $now = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
            return ['result' => $uid, 'writes' => [
                ['path' => self::UPDATES . '/' . $uid, 'mode' => 'create', 'fields' => ['id' => $uid, 'projectId' => $p['id'], 'stageId' => $stageId,
                    'progress' => $prog === '' ? null : (int)$prog, 'text' => $text, 'photos' => $photos, 'by' => ($who['kind'] === 'agency' ? 'agency:' : 'owner:') . $byUid, 'at' => $now]],
                ['path' => self::PROJECTS . '/' . $p['id'], 'mode' => 'update', 'fields' => ['stages' => $stages, 'progress' => self::progress($stages), 'updatedAt' => true]],
            ]];
        });
    }

    /** Adds a stage (title, planned end). */
    public static function addStage(array $who, $id, array $in)
    {
        $t = mb_substr(trim((string)($in['title'] ?? '')), 0, 80);
        $end = trim((string)($in['plannedEnd'] ?? '')) === '' ? '' : self::date($in['plannedEnd']);
        if ($t === '' || $end === null) {
            throw new \RuntimeException(trans($t === '' ? 'lang.rpj_err_stage_title' : 'lang.rpj_err_date'));
        }
        return self::change($who, $id, function ($p, $docs = null) use ($t, $end) {
            self::activeOnly($p);
            $stages = is_array($p['stages'] ?? null) ? array_values($p['stages']) : [];
            if (count($stages) >= self::MAX_STAGES) {
                throw new \RuntimeException(trans('lang.rpj_err_stages_max', ['n' => self::MAX_STAGES]));
            }
            $n = 1;
            $ids = array_column($stages, 'id');
            while (in_array('st' . $n, $ids, true)) {
                $n++;
            }
            $stages[] = ['id' => 'st' . $n, 'title' => $t, 'plannedEnd' => $end, 'doneOn' => '', 'progress' => 0, 'note' => ''];
            return ['result' => true, 'writes' => [['path' => self::PROJECTS . '/' . $p['id'], 'mode' => 'update', 'fields' => ['stages' => $stages, 'progress' => self::progress($stages), 'updatedAt' => true]]]];
        });
    }

    /** D33: records an expense (title, amount, date, invoice required). */
    public static function addExpense(array $who, $id, array $in, $byUid)
    {
        $e = [];
        $title = mb_substr(trim((string)($in['title'] ?? '')), 0, 120);
        if ($title === '') {
            $e[] = trans('lang.rpj_err_expense_title');
        }
        $date = self::date($in['date'] ?? '', true);
        if ($date === null) {
            $e[] = trans('lang.rpj_err_expense_date');
        }
        $inv = trim((string)($in['invoice'] ?? ''));
        if ($inv === '' || strlen($inv) > 1000 || !preg_match(self::STORAGE, $inv)) {
            $e[] = trans('lang.rpj_err_invoice');
        }
        $amountIn = trim((string)($in['amount'] ?? ''));
        $xid = self::newId('rpx');
        return self::change($who, $id, function ($p, $docs = null) use ($title, $date, $inv, $amountIn, $e, $xid, $who, $byUid, $in) {
            self::activeOnly($p);
            $cur = (string)($p['currency'] ?? '');
            $amount = is_numeric($amountIn) && (float)$amountIn <= 1e12 ? RealEstateAgency::money($amountIn, $cur) : null;
            if ($amount === null || $amount <= 0) {
                $e[] = trans('lang.rpj_err_amount');
            }
            if ($e) {
                throw new \RuntimeException(implode(' ', array_unique($e)));
            }
            $stageId = in_array((string)($in['stageId'] ?? ''), array_column((array)($p['stages'] ?? []), 'id'), true) ? (string)$in['stageId'] : '';
            return ['result' => $xid, 'writes' => [['path' => self::EXPENSES . '/' . $xid, 'mode' => 'create', 'fields' => ['id' => $xid, 'projectId' => $p['id'],
                'title' => $title, 'amount' => $amount, 'currency' => $cur, 'date' => $date, 'invoice' => ['url' => $inv], 'stageId' => $stageId,
                'by' => ($who['kind'] === 'agency' ? 'agency:' : 'owner:') . $byUid, 'createdAt' => true]]]];
        });
    }

    /** The project's status: completed or cancelled (reason), or active again. */
    public static function setStatus(array $who, $id, $status, $reason)
    {
        if (!in_array($status, self::STATUSES, true)) {
            throw new \RuntimeException(trans('lang.re_not_found'));
        }
        $reason = mb_substr(trim((string)$reason), 0, 300);
        if ($status === 'cancelled' && $reason === '') {
            throw new \RuntimeException(trans('lang.rpj_err_reason'));
        }
        return self::change($who, $id, function ($p, $docs = null) use ($status, $reason) {
            if (self::state($p) === $status) {
                return ['result' => $status, 'writes' => []];
            }
            return ['result' => $status, 'writes' => [['path' => self::PROJECTS . '/' . $p['id'], 'mode' => 'update', 'fields' => ['status' => $status,
                'statusReason' => $reason, 'statusAt' => new \DateTimeImmutable('now', new \DateTimeZone('UTC')), 'updatedAt' => true]]]];
        });
    }

    /* ------------------------------------------------------------ pre-sales (D34, D19) */

    /** Adds a unit for pre-sale (type, title, area, bedrooms, price). */
    public static function addUnit(array $who, $id, array $in, array $types)
    {
        $e = [];
        $title = mb_substr(trim((string)($in['title'] ?? '')), 0, 80);
        if ($title === '') {
            $e[] = trans('lang.rpj_err_unit_title');
        }
        $typeId = (string)($in['typeId'] ?? '');
        if (!isset($types[$typeId])) {
            $e[] = trans('lang.rpj_err_type');
        }
        $area = trim((string)($in['area'] ?? ''));
        if ($area !== '' && (!is_numeric($area) || (float)$area <= 0 || (float)$area > 100000)) {
            $e[] = trans('lang.rpj_err_area');
        }
        $bed = trim((string)($in['bedrooms'] ?? ''));
        if ($bed !== '' && (!ctype_digit($bed) || (int)$bed > 50)) {
            $e[] = trans('lang.rpj_err_bedrooms');
        }
        $priceIn = trim((string)($in['price'] ?? ''));
        $uid = self::newId('rpn');
        return self::change($who, $id, function ($p, $docs = null) use ($title, $typeId, $area, $bed, $priceIn, $e, $uid) {
            self::activeOnly($p);
            $cur = (string)($p['currency'] ?? '');
            $price = is_numeric($priceIn) && (float)$priceIn <= 1e12 ? RealEstateAgency::money($priceIn, $cur) : null;
            if ($price === null || $price <= 0) {
                $e[] = trans('lang.rpj_err_price');
            }
            if ($e) {
                throw new \RuntimeException(implode(' ', array_unique($e)));
            }
            return ['result' => $uid, 'writes' => [['path' => self::UNITS . '/' . $uid, 'mode' => 'create', 'fields' => ['id' => $uid, 'projectId' => $p['id'],
                'projectTitle' => (string)($p['title'] ?? ''), 'agencyId' => (string)($p['agencyId'] ?? ''), 'ownerId' => (string)($p['ownerId'] ?? ''),
                'sectionId' => (string)($p['sectionId'] ?? ''), 'regionId' => (string)($p['regionId'] ?? ''), 'typeId' => $typeId, 'title' => $title,
                'area' => $area === '' ? null : RealEstateAgency::num(round((float)$area, 2)), 'bedrooms' => $bed === '' ? null : (int)$bed,
                'price' => $price, 'currency' => $cur, 'status' => 'available', 'reservationId' => '', 'createdAt' => true, 'updatedAt' => true]]]];
        });
    }

    /**
     * A unit or one of its reservations: 'confirm' (a requested reservation on an available unit, with the deposit paid outside
     * Spideli: amount, date, method, reference; the unit becomes reserved), 'refuse' (reason), 'cancel' (a confirmed one: the
     * unit is available again), 'sold' (a reserved unit).
     */
    public static function unitAction(array $who, $id, $unitId, $action, array $in, $byUid)
    {
        if (!is_string($unitId) || !preg_match(RealEstateAgency::ID, $unitId)) {
            throw new \RuntimeException(trans('lang.re_not_found'));
        }
        $resId = (string)($in['reservationId'] ?? '');
        $more = [self::UNITS . '/' . $unitId];
        if ($resId !== '' && preg_match(RealEstateAgency::ID, $resId)) {
            $more[] = self::RESERVATIONS . '/' . $resId;
        }
        return self::change($who, $id, function ($p, $docs = null) use ($unitId, $resId, $action, $in, $byUid, $who) {
            $u = $docs[self::UNITS . '/' . $unitId] ?? null;
            if (!$u || (string)($u['projectId'] ?? '') !== (string)$p['id']) {
                throw new \RuntimeException(trans('lang.re_not_found'));
            }
            $r = $resId !== '' ? ($docs[self::RESERVATIONS . '/' . $resId] ?? null) : null;
            if ($resId !== '' && (!$r || (string)($r['unitId'] ?? '') !== $unitId)) {
                throw new \RuntimeException(trans('lang.re_not_found'));
            }
            $ust = in_array($u['status'] ?? '', self::UNIT_STATUSES, true) ? $u['status'] : 'available';
            $rst = $r && in_array($r['status'] ?? '', self::RESERVATION_STATUSES, true) ? $r['status'] : 'requested';
            $now = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
            $by = ($who['kind'] === 'agency' ? 'agency:' : 'owner:') . $byUid;
            $U = self::UNITS . '/' . $unitId;
            $R = self::RESERVATIONS . '/' . $resId;
            switch ($action) {
                case 'confirm':
                    if (!$r || $rst !== 'requested' || $ust !== 'available') {
                        throw new \RuntimeException(trans('lang.rpj_err_unit_state'));
                    }
                    $amt = trim((string)($in['depositAmount'] ?? ''));
                    $amount = $amt === '' ? 0 : (is_numeric($amt) ? RealEstateAgency::money($amt, (string)($u['currency'] ?? '')) : null);
                    $paidOn = trim((string)($in['depositPaidOn'] ?? '')) === '' ? '' : self::date($in['depositPaidOn'], true);
                    if ($amount === null || $paidOn === null || ($amount > 0 && $paidOn === '')) {
                        throw new \RuntimeException(trans('lang.rpj_err_deposit'));
                    }
                    return ['result' => 'confirmed', 'writes' => [
                        ['path' => $R, 'mode' => 'update', 'fields' => ['status' => 'confirmed', 'deposit' => ['amount' => $amount, 'paidOn' => $paidOn,
                            'method' => mb_substr(trim((string)($in['depositMethod'] ?? '')), 0, 60), 'reference' => mb_substr(trim((string)($in['depositReference'] ?? '')), 0, 100)],
                            'answer' => mb_substr(trim((string)($in['note'] ?? '')), 0, 300), 'answeredBy' => $by, 'answeredAt' => true, 'updatedAt' => true]],
                        ['path' => $U, 'mode' => 'update', 'fields' => ['status' => 'reserved', 'reservationId' => $resId, 'updatedAt' => true]],
                    ]];
                case 'refuse':
                    $reason = mb_substr(trim((string)($in['note'] ?? '')), 0, 300);
                    if (!$r || $rst !== 'requested') {
                        throw new \RuntimeException(trans('lang.rpj_err_unit_state'));
                    }
                    if ($reason === '') {
                        throw new \RuntimeException(trans('lang.rpj_err_reason'));
                    }
                    return ['result' => 'refused', 'writes' => [['path' => $R, 'mode' => 'update', 'fields' => ['status' => 'refused', 'answer' => $reason, 'answeredBy' => $by,
                        'answeredAt' => true, 'updatedAt' => true]]]];
                case 'cancel':
                    $reason = mb_substr(trim((string)($in['note'] ?? '')), 0, 300);
                    if (!$r || $rst !== 'confirmed' || $ust !== 'reserved' || (string)($u['reservationId'] ?? '') !== $resId) {
                        throw new \RuntimeException(trans('lang.rpj_err_unit_state'));
                    }
                    if ($reason === '') {
                        throw new \RuntimeException(trans('lang.rpj_err_reason'));
                    }
                    return ['result' => 'cancelled', 'writes' => [
                        ['path' => $R, 'mode' => 'update', 'fields' => ['status' => 'cancelled', 'answer' => $reason, 'cancelledBy' => $by, 'cancelledAt' => $now, 'updatedAt' => true]],
                        ['path' => $U, 'mode' => 'update', 'fields' => ['status' => 'available', 'reservationId' => '', 'updatedAt' => true]],
                    ]];
                case 'sold':
                    if ($ust !== 'reserved') {
                        throw new \RuntimeException(trans('lang.rpj_err_unit_state'));
                    }
                    return ['result' => 'sold', 'writes' => [['path' => $U, 'mode' => 'update', 'fields' => ['status' => 'sold', 'soldAt' => $now, 'updatedAt' => true]]]];
            }
            throw new \RuntimeException(trans('lang.re_not_found'));
        }, $more);
    }
}
