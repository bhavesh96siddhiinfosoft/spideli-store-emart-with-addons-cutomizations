<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Spideli Real Estate in the Store panel (client's answer, 8 Dec 2026: agencies and their agents sign up, sign in and
 * work in the existing Store panel; the admin keeps Real Estate > Agencies). Same data as the admin:
 *
 *   re_agencies/{id}             the agency (the admin approves it: verification.status, isDocumentVerify)
 *   users/{uid}                  role "agency" (the agency's owner) or "agency_agent" (an agent), agencyId
 *   re_properties/{id}           the agency's listings (agencyId, managedBy "agency"); the agency writes "draft" or
 *                                "pending" (sent for review); only the admin publishes / refuses / archives / features
 *   re_properties/{id}/private/ownership   the proof of ownership (never public)
 *   re_requests/{id}             the clients' requests to the agency (agencyId): the agency answers them
 *   re_settings/{regionId}       the region's settings (documents asked, photos, proofs, days)
 *
 * Firestore is reached with the service account (REST), never from the browser.
 */
class RealEstateAgency
{
    const FLAG = 'real-estate-service';
    const ID = '/^[A-Za-z0-9_-]{1,128}$/';
    const ROLES = ['agency', 'agency_agent'];
    const PURPOSES = ['rent', 'sale', 'both'];
    const ZERO_DECIMAL = ['XAF', 'XOF', 'GNF', 'RWF'];
    /** the statuses a request can be moved to by the agency, from each status */
    const ANSWER_FLOW = [
        'new' => ['in_progress', 'visit_planned', 'done', 'refused'],
        'in_progress' => ['visit_planned', 'done', 'refused'],
        'visit_planned' => ['done', 'refused'],
    ];

    /* ------------------------------------------------------------ REST (as AdvertPayment) */

    protected static function projectId()
    {
        return json_decode(file_get_contents(storage_path('app/firebase/credentials.json')), true)['project_id'] ?? '';
    }

    protected static function base()
    {
        return 'https://firestore.googleapis.com/v1/projects/' . self::projectId() . '/databases/(default)/documents';
    }

    protected static function name($path)
    {
        return 'projects/' . self::projectId() . '/databases/(default)/documents/' . $path;
    }

    protected static function http()
    {
        $token = Cache::remember('real_estate_agency_sa_token', 3000, function () {
            $client = new \Google_Client();
            $client->setAuthConfig(storage_path('app/firebase/credentials.json'));
            $client->addScope('https://www.googleapis.com/auth/datastore');
            $client->refreshTokenWithAssertion();
            $t = $client->getAccessToken()['access_token'] ?? '';
            if ($t === '') {
                throw new \RuntimeException('no service account token');
            }
            return $t;
        });
        return Http::withToken($token)->acceptJson()->timeout(20);
    }

    public static function encode($v)
    {
        if (is_bool($v)) return ['booleanValue' => $v];
        if (is_int($v)) return ['integerValue' => (string)$v];
        if (is_float($v)) return ['doubleValue' => $v];
        if ($v === null) return ['nullValue' => null];
        if ($v instanceof \ArrayObject) return ['mapValue' => ['fields' => new \stdClass()]];   // an empty map
        if ($v instanceof \DateTimeInterface) return ['timestampValue' => \DateTimeImmutable::createFromInterface($v)->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d\TH:i:s.u\Z')];
        if (is_array($v)) {
            if ($v === [] || array_keys($v) === range(0, count($v) - 1)) {
                return ['arrayValue' => ['values' => array_map([self::class, 'encode'], $v)]];
            }
            return ['mapValue' => ['fields' => array_map([self::class, 'encode'], $v)]];
        }
        return ['stringValue' => (string)$v];
    }

    public static function decode(array $v)
    {
        $k = array_key_first($v);
        $x = $v[$k];
        switch ($k) {
            case 'integerValue': return (int)$x;
            case 'doubleValue': return (float)$x;
            case 'booleanValue': return (bool)$x;
            case 'nullValue': return null;
            case 'timestampValue': return new \DateTimeImmutable($x);
            case 'arrayValue': return array_map([self::class, 'decode'], $x['values'] ?? []);
            case 'mapValue': return array_map([self::class, 'decode'], (array)($x['fields'] ?? []));
            default: return $x;
        }
    }

    public static function get($path)
    {
        $r = self::http()->get(self::base() . '/' . $path);
        if ($r->status() === 404) {
            return null;
        }
        if (!$r->successful()) {
            throw new \RuntimeException('Firestore read failed (' . $r->status() . ')');
        }
        return array_map([self::class, 'decode'], $r->json()['fields'] ?? []);
    }

    /** Documents of a collection matching equality filters: [id => fields]. */
    public static function query($collection, array $equals, $limit = 1000)
    {
        $filters = [];
        foreach ($equals as $field => $value) {
            $filters[] = ['fieldFilter' => ['field' => ['fieldPath' => $field], 'op' => 'EQUAL', 'value' => self::encode($value)]];
        }
        $q = ['from' => [['collectionId' => $collection]], 'limit' => (int)$limit];
        if (count($filters) === 1) {
            $q['where'] = $filters[0];
        } elseif ($filters) {
            $q['where'] = ['compositeFilter' => ['op' => 'AND', 'filters' => $filters]];
        }
        $r = self::http()->post(self::base() . ':runQuery', ['structuredQuery' => $q]);
        if (!$r->successful()) {
            throw new \RuntimeException('Firestore query failed (' . $r->status() . ')');
        }
        $out = [];
        foreach ((array)$r->json() as $row) {
            if (!empty($row['document']['name'])) {
                $out[basename($row['document']['name'])] = array_map([self::class, 'decode'], $row['document']['fields'] ?? []);
            }
        }
        return $out;
    }

    /**
     * Writes in one commit (all or nothing). Each write: ['path' => ..., 'fields' => [...], 'mode' => 'merge' | 'create'
     * | 'update']; merge and update only touch the given fields (update needs the document to exist, create needs it
     * not to exist). Timestamps 'createdAt' / 'updatedAt' given as true become the server time.
     */
    public static function commit(array $writes, $transaction = null)
    {
        $body = ['writes' => []];
        if ($transaction !== null) {
            $body['transaction'] = $transaction;
        }
        foreach ($writes as $w) {
            if (($w['mode'] ?? '') === 'delete') {   // Travel (22 Dec): a departure without bookings that its route no longer makes
                $body['writes'][] = ['delete' => self::name($w['path'])];
                continue;
            }
            $fields = $w['fields'];
            $stamps = [];
            foreach ($fields as $k => $v) {
                if ($v === true && in_array($k, ['createdAt', 'updatedAt', 'answeredAt', 'uploadedAt', 'date', 'settledAt', 'refundedAt'], true)) {
                    $stamps[] = $k;
                    unset($fields[$k]);
                }
            }
            // "documents.key" is sent nested (documents: {key: ...}); the mask names the dotted path, so only that key changes
            $nested = [];
            foreach ($fields as $k => $v) {
                $ref = &$nested;
                $parts = explode('.', $k);
                foreach ($parts as $i => $p) {
                    if ($i === count($parts) - 1) {
                        $ref[$p] = $v;
                    } else {
                        $ref[$p] = isset($ref[$p]) && is_array($ref[$p]) ? $ref[$p] : [];
                        $ref = &$ref[$p];
                    }
                }
                unset($ref);
            }
            $one = ['update' => ['name' => self::name($w['path']), 'fields' => $nested ? array_map([self::class, 'encode'], $nested) : new \stdClass()]];
            if (($w['mode'] ?? 'merge') !== 'create') {
                $one['updateMask'] = ['fieldPaths' => array_map(function ($k) { return implode('.', array_map(function ($p) { return preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $p) ? $p : '`' . str_replace('`', '\\`', $p) . '`'; }, explode('.', $k))); }, array_keys($fields))];
            }
            if (($w['mode'] ?? '') === 'create') {
                $one['currentDocument'] = ['exists' => false];
            } elseif (($w['mode'] ?? '') === 'update') {
                $one['currentDocument'] = ['exists' => true];
            }
            if ($stamps) {
                $one['updateTransforms'] = array_map(function ($k) { return ['fieldPath' => $k, 'setToServerValue' => 'REQUEST_TIME']; }, $stamps);
            }
            $body['writes'][] = $one;
        }
        $r = self::http()->post(self::base() . ':commit', $body);
        if (!$r->successful()) {
            if ($transaction !== null && in_array($r->status(), [409, 400], true)) {
                return false;   // the transaction lost a race (or a document changed): the caller tries again
            }
            throw new \RuntimeException('Firestore write failed (' . $r->status() . ')');
        }
        return true;
    }

    /**
     * A read-write transaction (the paid estimate, user 9 Dec): $work($read) reads with $read([paths]) => [path => fields
     * or null] (all reads first), then returns the writes (as for commit), or null to write nothing. Retried when another
     * write got there first. Returns what $work returned as its second value (['writes' => [...], 'result' => x]).
     */
    public static function transact(callable $work, $attempts = 3)
    {
        for ($i = 1; $i <= $attempts; $i++) {
            $tx = self::http()->post(self::base() . ':beginTransaction', ['options' => ['readWrite' => new \stdClass()]])->json('transaction');
            if (!$tx) {
                throw new \RuntimeException('Firestore transaction refused');
            }
            $read = function (array $paths) use ($tx) {
                $out = array_fill_keys($paths, null);
                $r = self::http()->post(self::base() . ':batchGet', ['transaction' => $tx, 'documents' => array_map([self::class, 'name'], $paths)]);
                if (!$r->successful()) {
                    throw new \RuntimeException('Firestore read failed (' . $r->status() . ')');
                }
                foreach ((array)$r->json() as $row) {
                    if (!empty($row['found']['name'])) {
                        $path = substr($row['found']['name'], strlen(self::name('')));
                        $out[$path] = array_map([self::class, 'decode'], $row['found']['fields'] ?? []);
                    }
                }
                return $out;
            };
            $plan = $work($read);
            if ($plan === null || empty($plan['writes'])) {
                self::http()->post(self::base() . ':rollback', ['transaction' => $tx]);
                return $plan['result'] ?? null;
            }
            if (self::commit($plan['writes'], $tx)) {
                return $plan['result'] ?? true;
            }
        }
        throw new \RuntimeException('Firestore transaction failed after ' . $attempts . ' tries');
    }

    /* ------------------------------------------------------------ the agency of the signed-in user */

    /**
     * [user, agency] for a Firebase uid whose users/{uid} is an agency owner or agent with an existing agency; null
     * otherwise. A switched-off agency (isActive false) or account (active false) is refused.
     */
    public static function agencyOf($uid)
    {
        if (!is_string($uid) || !preg_match(self::ID, $uid)) {
            return null;
        }
        $u = self::get('users/' . $uid);
        if (!$u || !in_array($u['role'] ?? '', self::ROLES, true) || !preg_match(self::ID, (string)($u['agencyId'] ?? ''))
            || ($u['active'] ?? true) === false) {
            return null;
        }
        $a = self::get('re_agencies/' . $u['agencyId']);
        if (!$a || ($a['isActive'] ?? true) === false) {
            return null;
        }
        return [$u + ['id' => $uid], $a + ['id' => $u['agencyId']]];
    }

    public static function isOwner(array $user)
    {
        return ($user['role'] ?? '') === 'agency';
    }

    public static function verified(array $agency)
    {
        return ($agency['verification']['status'] ?? 'pending') === 'approved' && ($agency['isDocumentVerify'] ?? false) === true;
    }

    /* ------------------------------------------------------------ settings, types, currency */

    /** The region's settings (as the admin's RealEstate::settings), with the defaults. */
    public static function settings($regionId)
    {
        $s = is_string($regionId) && preg_match(self::ID, $regionId) ? (self::get('re_settings/' . $regionId) ?: []) : [];
        $docs = [];
        foreach ((array)($s['agencyDocuments'] ?? [
            ['key' => 'business_registration', 'name' => 'Business registration', 'required' => true],
            ['key' => 'agency_licence', 'name' => 'Real estate agency licence', 'required' => true],
        ]) as $row) {
            if (is_array($row) && trim((string)($row['name'] ?? '')) !== '' && preg_match('/^[a-z0-9_]{1,60}$/', (string)($row['key'] ?? ''))) {
                $docs[] = ['key' => $row['key'], 'name' => trim((string)$row['name']), 'required' => ($row['required'] ?? true) !== false];
            }
        }
        return [
            'reviewProperties' => array_key_exists('reviewProperties', $s) ? $s['reviewProperties'] !== false : true,
            'maxPhotos' => max(1, min(50, (int)($s['maxPhotos'] ?? 15))),
            'estimateAnswerDays' => max(1, min(60, (int)($s['estimateAnswerDays'] ?? 7))),
            'minWithdrawal' => is_numeric($s['minWithdrawal'] ?? null) && (float)$s['minWithdrawal'] > 0 ? (float)$s['minWithdrawal'] : null,   // agency withdrawals (admin setting)
            'mandateNoticeDays' => is_numeric($s['mandateNoticeDays'] ?? null) ? max(0, min(365, (int)$s['mandateNoticeDays'])) : 30,   // RE4 (admin setting)
            // F100 (V3): Spideli's % of a visit fee in this region (admin setting, A204)
            'visitFeeCommissionPercent' => is_numeric($s['visitFeeCommissionPercent'] ?? null) ? max(0.0, min(100.0, (float)$s['visitFeeCommissionPercent'])) : 0.0,
            'agencyDocuments' => $docs,
            'ownershipProofs' => is_array($s['ownershipProofs'] ?? null)
                ? array_values(array_filter(array_map('strval', $s['ownershipProofs']), 'strlen')) : ['Land title', 'Sale deed', 'Other proof of ownership'],
        ];
    }

    /** Active property types, in order: [id => type]. */
    public static function types()
    {
        $t = array_filter(self::query('re_property_types', [], 200), function ($t) { return ($t['isActive'] ?? true) !== false; });
        uasort($t, function ($a, $b) { return ((int)($a['order'] ?? 0)) <=> ((int)($b['order'] ?? 0)); });
        return $t;
    }

    public static function typeName(array $type = null)
    {
        if (!$type) {
            return '';
        }
        $names = (array)($type['names'] ?? []);
        $lang = substr((string)app()->getLocale(), 0, 2);
        return (string)($names[$lang] ?? '') !== '' ? (string)$names[$lang] : (string)($names['en'] ?? '');
    }

    /** The currency code of a region ('' when unknown). */
    public static function currencyOf($regionId)
    {
        $r = is_string($regionId) && preg_match(self::ID, $regionId) ? self::get('regions/' . $regionId) : null;
        $c = $r && preg_match(self::ID, (string)($r['currencyId'] ?? '')) ? self::get('currencies/' . $r['currencyId']) : null;
        return strtoupper((string)($c['code'] ?? ''));
    }

    public static function amount($v, $currency = '')
    {
        if (!is_numeric($v)) {
            return '';
        }
        $v = (float)$v;
        $s = floor($v) == $v ? number_format($v, 0, '.', ',') : number_format($v, 2, '.', ',');
        return trim($s . ' ' . $currency);
    }

    /** A number as Firestore keeps amounts: an integer when whole, else a float. */
    public static function num($v)
    {
        $f = (float)$v;
        return floor($f) == $f && abs($f) < PHP_INT_MAX ? (int)$f : $f;
    }

    /** An amount in the currency's unit: whole for XAF, XOF, GNF, RWF; at most 2 decimals otherwise. Null if not a number >= 0. */
    public static function money($v, $currency)
    {
        if (!is_numeric($v) || (float)$v < 0) {
            return null;
        }
        return self::num(round((float)$v, in_array($currency, self::ZERO_DECIMAL, true) ? 0 : 2));
    }

    public static function newId()
    {
        return substr(str_replace(['+', '/', '='], '', base64_encode(random_bytes(24))), 0, 20);
    }

    public static function display($at)
    {
        return $at instanceof \DateTimeInterface
            ? \DateTimeImmutable::createFromInterface($at)->setTimezone(new \DateTimeZone(config('app.timezone')))->format('d M Y, H:i') : '';
    }

    public static function badge($status)
    {
        return [
            'draft' => 'badge-secondary', 'pending' => 'badge-warning', 'published' => 'badge-success', 'refused' => 'badge-danger',
            'rented' => 'badge-info', 'sold' => 'badge-info', 'archived' => 'badge-secondary',
            'new' => 'badge-warning', 'in_progress' => 'badge-info', 'visit_planned' => 'badge-info', 'done' => 'badge-success', 'cancelled' => 'badge-secondary', 'expired' => 'badge-dark',
            'approved' => 'badge-success', 'missing' => 'badge-light',
            'unpaid' => 'badge-light', 'paid' => 'badge-info', 'refunded' => 'badge-secondary', 'settled' => 'badge-success',
        ][$status] ?? 'badge-secondary';
    }

    /* ------------------------------------------------------------ properties */

    /** The agency's properties: [id => property], the latest first. */
    public static function properties($agencyId)
    {
        $rows = self::query('re_properties', ['agencyId' => (string)$agencyId], 2000);
        uasort($rows, function ($a, $b) { return self::ts($b['updatedAt'] ?? null) <=> self::ts($a['updatedAt'] ?? null); });
        return $rows;
    }

    /** One property of the agency (null when it is not the agency's). */
    public static function property($agencyId, $id)
    {
        if (!is_string($id) || !preg_match(self::ID, $id)) {
            return null;
        }
        $p = self::get('re_properties/' . $id);
        return $p && ($p['agencyId'] ?? '') === $agencyId ? $p + ['id' => $id] : null;
    }

    /**
     * The status after the agency saves a property: a new or draft one stays a draft unless sent; sent = "pending"
     * (the admin reviews it). Only when the region does not review properties AND the agency is verified AND the proof
     * of ownership is there (the admin's publish rule) is it "published" at once. A published or refused one that is
     * changed goes back to review. Rented / sold / archived ones are the admin's (null: not editable here).
     */
    public static function nextStatus($old, $send, $reviewProperties, $canPublish)
    {
        if (in_array($old, ['rented', 'sold', 'archived'], true)) {
            return null;
        }
        if (!$send && in_array($old, ['', 'draft'], true)) {
            return 'draft';
        }
        return !$reviewProperties && $canPublish ? 'published' : 'pending';
    }

    public static function ts($v)
    {
        return $v instanceof \DateTimeInterface ? $v->getTimestamp() : 0;
    }

    /* ------------------------------------------------------------ sign-up */

    /**
     * The active Real Estate sections [id => ['name', 'regionIds']], the active regions [id => name] and their ISO
     * country codes [id => 'IN'] (regions.countryCode: the phone's country code and the address suggestions follow it).
     */
    public static function signUpLists()
    {
        $sections = [];
        foreach (self::query('sections', ['serviceTypeFlag' => self::FLAG], 100) as $id => $s) {
            if (($s['isActive'] ?? true) !== false) {
                // F62: the section's name in the panel's language (names.fr in French, else the English one)
                $nm = (substr(app()->getLocale(), 0, 2) === 'fr' && !empty($s['names']['fr'])) ? $s['names']['fr'] : ($s['names']['en'] ?? ($s['name'] ?? $id));
                $sections[$id] = ['name' => (string)$nm, 'regionIds' => array_values(array_filter((array)($s['regionIds'] ?? []), 'is_string'))];
            }
        }
        $regions = [];
        $countries = [];
        foreach (self::query('regions', [], 500) as $id => $r) {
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

    /**
     * The regions an account of a Real Estate section may choose (user, 9 Dec: agencies and owners change their region
     * in their profile): [regions [id => name], countries [id => ISO], phones [id => phone code]]. The section's
     * regions (all active ones when it lists none); the current region is kept in the list even if switched off since.
     */
    public static function regionChoices($sectionId, $currentRegionId = '')
    {
        [$sections, $regions, $countries] = self::signUpLists();
        $only = $sections[$sectionId]['regionIds'] ?? [];
        $out = [];
        foreach ($regions as $id => $name) {
            if (!$only || in_array($id, $only, true)) {
                $out[$id] = $name;
            }
        }
        if (is_string($currentRegionId) && $currentRegionId !== '' && !isset($out[$currentRegionId]) && preg_match(self::ID, $currentRegionId)) {
            $r = self::get('regions/' . $currentRegionId);
            if ($r) {
                $out[$currentRegionId] = (string)($r['name'] ?? $currentRegionId);
                $cc = strtoupper((string)($r['countryCode'] ?? ''));
                if (preg_match('/^[A-Z]{2}$/', $cc)) {
                    $countries[$currentRegionId] = $cc;
                }
            }
        }
        asort($out);
        $countries = array_intersect_key($countries, $out);
        return [$out, $countries, self::phoneCodes($countries)];
    }

    /** [regionId => phone code without "+"] from the regions' ISO codes (public/countriesdata.json, as the sign-up page). */
    public static function phoneCodes(array $countries)
    {
        static $byIso = null;
        if ($byIso === null) {
            $byIso = [];
            foreach ((array)json_decode((string)@file_get_contents(public_path('countriesdata.json')), true) as $c) {
                if (!empty($c['code']) && !empty($c['phoneCode'])) {
                    $byIso[strtoupper($c['code'])] = (string)$c['phoneCode'];
                }
            }
        }
        $out = [];
        foreach ($countries as $id => $iso) {
            if (isset($byIso[$iso])) {
                $out[$id] = $byIso[$iso];
            }
        }
        return $out;
    }

    /**
     * Creates the agency and its owner account for a Firebase sign-in just made in the browser (its ID token already
     * checked: $uid, $email). One commit, created only if users/{uid} does not exist yet. Returns the agency id.
     */
    public static function register($uid, $email, array $in)
    {
        $id = self::newId();
        $cc = '+' . ltrim((string)$in['countryCode'], '+');
        $phone = preg_replace('/\s+/', '', (string)$in['phoneNumber']);
        self::commit([
            ['path' => 'users/' . $uid, 'mode' => 'create', 'fields' => [
                'id' => $uid, 'firstName' => trim((string)$in['firstName']), 'lastName' => trim((string)($in['lastName'] ?? '')),
                'email' => strtolower($email), 'countryCode' => $cc, 'phoneNumber' => $phone, 'role' => 'agency', 'agencyId' => $id,
                'regionId' => (string)$in['regionId'], 'active' => true, 'provider' => 'email', 'appIdentifier' => 'web',
                'createdAt' => true, 'termsAcceptedAt' => new \DateTimeImmutable('now', new \DateTimeZone('UTC')),
            ]],
            ['path' => 're_agencies/' . $id, 'mode' => 'create', 'fields' => [
                'id' => $id, 'name' => trim((string)$in['name']), 'legalName' => trim((string)($in['legalName'] ?? '')),
                'registrationNumber' => trim((string)($in['registrationNumber'] ?? '')), 'licenceNumber' => trim((string)($in['licenceNumber'] ?? '')),
                'description' => '', 'logo' => '', 'email' => strtolower(trim((string)$in['email'])),
                'phone' => ['countryCode' => $cc, 'phoneNumber' => $phone], 'address' => trim((string)$in['address']), 'city' => trim((string)($in['city'] ?? '')),
                'zipCode' => trim((string)($in['zipCode'] ?? '')), 'location' => self::location($in),
                'sectionId' => (string)$in['sectionId'], 'regionId' => (string)$in['regionId'], 'isActive' => true, 'authorId' => $uid,
                'verification' => ['status' => 'pending', 'reason' => ''], 'isDocumentVerify' => false, 'documents' => new \ArrayObject(),
                'adminCommission' => null, 'createdBy' => 'self:' . $uid, 'createdAt' => true, 'updatedAt' => true,
            ]],
        ]);
        return $id;
    }

    /** {latitude, longitude} from the address chosen in Google's suggestions, or null when none was chosen. */
    public static function location(array $in)
    {
        $lat = $in['latitude'] ?? null;
        $lng = $in['longitude'] ?? null;
        if (!is_numeric($lat) || !is_numeric($lng) || abs((float)$lat) > 90 || abs((float)$lng) > 180) {
            return null;
        }
        return ['latitude' => (float)$lat, 'longitude' => (float)$lng];
    }

    /* ------------------------------------------------------------ documents */

    /**
     * Where the agency's documents stand against the region's list: [rows => [key, name, required, status, url,
     * reason], complete => every required one approved].
     */
    public static function documents(array $agency, array $asked)
    {
        $docs = is_array($agency['documents'] ?? null) ? $agency['documents'] : [];
        $rows = [];
        $complete = true;
        foreach ($asked as $a) {
            $d = is_array($docs[$a['key']] ?? null) ? $docs[$a['key']] : null;
            $st = $d && !empty($d['url']) ? (string)($d['status'] ?? 'pending') : 'missing';
            $rows[] = $a + ['status' => $st, 'url' => (string)($d['url'] ?? ''), 'reason' => (string)($d['reason'] ?? ''), 'uploadedAt' => $d['uploadedAt'] ?? null];
            if ($a['required'] && $st !== 'approved') {
                $complete = false;
            }
        }
        return ['rows' => $rows, 'complete' => $complete];
    }

    /**
     * The agency sends (or replaces) one document: it waits for the admin's check; an agency already approved goes back
     * to "pending" (as the admin does when a document changes).
     */
    public static function sendDocument(array $agency, $key, $name, $url, $uid)
    {
        $fields = [
            'documents.' . $key => ['name' => $name, 'url' => $url, 'status' => 'pending', 'reason' => '', 'uploadedBy' => 'agency:' . $uid,
                'uploadedAt' => new \DateTimeImmutable('now', new \DateTimeZone('UTC')), 'reviewedAt' => null, 'reviewedBy' => ''],
            'updatedAt' => true,
        ];
        if (($agency['verification']['status'] ?? '') === 'approved') {
            $fields['verification'] = ['status' => 'pending', 'reason' => '', 'at' => new \DateTimeImmutable('now', new \DateTimeZone('UTC')), 'by' => 'agency:' . $uid];
            $fields['isDocumentVerify'] = false;
        }
        self::commit([['path' => 're_agencies/' . $agency['id'], 'mode' => 'update', 'fields' => $fields]]);
    }

    /* ------------------------------------------------------------ requests */

    /** The clients' requests to the agency: [id => request], the latest first. */
    public static function requests($agencyId)
    {
        $rows = self::query('re_requests', ['agencyId' => (string)$agencyId], 2000);
        uasort($rows, function ($a, $b) { return self::ts($b['createdAt'] ?? null) <=> self::ts($a['createdAt'] ?? null); });
        return $rows;
    }

    public static function request($agencyId, $id)
    {
        if (!is_string($id) || !preg_match(self::ID, $id)) {
            return null;
        }
        $r = self::get('re_requests/' . $id);
        return $r && ($r['agencyId'] ?? '') === $agencyId ? $r + ['id' => $id] : null;
    }

    /* ------------------------------------------------------------ agents (part 3, user 9 Dec) */
    /*
     * An agent = users/{uid} role "agency_agent" + agencyId, created by the agency's owner on the Agents page. The sign-in
     * is created on the server (Identity Toolkit with the service account, as the admin's AuthAccounts::create), so the
     * owner's own browser session is not touched. Switching an agent off = users.active false + the sign-in disabled.
     */

    protected static function authToken()
    {
        return Cache::remember('real_estate_auth_token', 3000, function () {
            $client = new \Google_Client();
            $client->setAuthConfig(storage_path('app/firebase/credentials.json'));
            $client->addScope('https://www.googleapis.com/auth/cloud-platform');
            $t = $client->fetchAccessTokenWithAssertion()['access_token'] ?? '';
            if ($t === '') {
                throw new \RuntimeException('no service account token');
            }
            return $t;
        });
    }

    protected static function auth($method, array $body)
    {
        return Http::withToken(self::authToken())->acceptJson()->timeout(15)
            ->post('https://identitytoolkit.googleapis.com/v1/projects/' . self::projectId() . '/' . $method, $body);
    }

    /** A new e-mail / password sign-in: its uid, or 'exists' when the e-mail is already used. Throws otherwise. */
    public static function createLogin($email, $password, $displayName = '')
    {
        $r = self::auth('accounts', array_filter(['email' => (string)$email, 'password' => (string)$password, 'displayName' => (string)$displayName], 'strlen'));
        if ($r->successful() && is_string($r->json('localId')) && preg_match(self::ID, $r->json('localId'))) {
            return $r->json('localId');
        }
        if (strpos((string)$r->json('error.message'), 'EMAIL_EXISTS') !== false) {
            return 'exists';
        }
        throw new \RuntimeException('Firebase Authentication refused accounts (' . $r->status() . ')');
    }

    /** Turns a sign-in off / on. True, or 'missing' when there is none; throws when Firebase refuses. */
    public static function setLoginDisabled($uid, $disabled)
    {
        $r = self::auth('accounts:update', ['localId' => (string)$uid, 'disableUser' => (bool)$disabled]);
        if ($r->successful()) {
            return true;
        }
        if (strpos((string)$r->json('error.message'), 'USER_NOT_FOUND') !== false) {
            return 'missing';
        }
        throw new \RuntimeException('Firebase Authentication refused accounts:update (' . $r->status() . ')');
    }

    /** Changes a sign-in (email, password, displayName). True, 'exists' (the e-mail is used by another account) or 'missing'; throws otherwise. */
    public static function updateLogin($uid, array $changes)
    {
        $r = self::auth('accounts:update', ['localId' => (string)$uid] + $changes);
        if ($r->successful()) {
            return true;
        }
        $m = (string)$r->json('error.message');
        if (strpos($m, 'EMAIL_EXISTS') !== false) {
            return 'exists';
        }
        if (strpos($m, 'USER_NOT_FOUND') !== false) {
            return 'missing';
        }
        throw new \RuntimeException('Firebase Authentication refused accounts:update (' . $r->status() . ')');
    }

    public static function deleteLogin($uid)
    {
        $r = self::auth('accounts:delete', ['localId' => (string)$uid]);
        return $r->successful();
    }

    /** The agency's agents (not its owner), the latest first: [uid => user]. */
    public static function agents($agencyId)
    {
        $rows = self::query('users', ['agencyId' => (string)$agencyId, 'role' => 'agency_agent'], 500);
        uasort($rows, function ($a, $b) { return self::ts($b['createdAt'] ?? null) <=> self::ts($a['createdAt'] ?? null); });
        return $rows;
    }

    /**
     * Adds an agent: the sign-in first (the e-mail must be free), then users/{uid} (create only); if that write fails the
     * sign-in is removed again. Returns the uid, or 'exists'.
     */
    public static function addAgent(array $agency, $ownerUid, array $in)
    {
        $email = strtolower(trim((string)$in['email']));
        $first = trim((string)$in['firstName']);
        $last = trim((string)($in['lastName'] ?? ''));
        $uid = self::createLogin($email, (string)$in['password'], trim($first . ' ' . $last));
        if ($uid === 'exists') {
            return 'exists';
        }
        try {
            self::commit([['path' => 'users/' . $uid, 'mode' => 'create', 'fields' => [
                'id' => $uid, 'firstName' => $first, 'lastName' => $last, 'email' => $email,
                'countryCode' => '+' . ltrim((string)$in['countryCode'], '+'), 'phoneNumber' => preg_replace('/\s+/', '', (string)$in['phoneNumber']),
                'role' => 'agency_agent', 'agencyId' => (string)$agency['id'], 'regionId' => (string)($agency['regionId'] ?? ''),
                'active' => true, 'provider' => 'email', 'appIdentifier' => 'web', 'profilePictureURL' => '',
                'createdBy' => 'agency:' . $ownerUid, 'createdAt' => true,
            ]]]);
        } catch (\Throwable $e) {
            try {
                self::deleteLogin($uid);   // no sign-in without its agent
            } catch (\Throwable $e2) {
                report($e2);
            }
            throw $e;
        }
        return $uid;
    }

    /** Switches an agent of this agency off / on: the sign-in first, then users.active (the sign-in put back if that fails). */
    public static function setAgentActive(array $agency, $uid, $on)
    {
        self::setLoginDisabled($uid, !$on);
        try {
            self::commit([['path' => 'users/' . $uid, 'mode' => 'update', 'fields' => ['active' => (bool)$on, 'updatedAt' => true]]]);
        } catch (\Throwable $e) {
            try {
                self::setLoginDisabled($uid, (bool)$on);
            } catch (\Throwable $e2) {
                report($e2);
            }
            throw $e;
        }
    }

    /* ------------------------------------------------------------ withdrawals (user, 9 Dec) */
    /*
     * The agency's owner withdraws money from its Spideli wallet: by bank transfer (the bank details of My agency,
     * users.userBankDetails as for stores and owners) or to an account of the stores' Withdraw methods page
     * (withdraw_method, userId = the owner; switched on in settings/{x}Settings.isWithdrawEnabled). The amount leaves the
     * wallet at once; the admin pays it by hand and accepts, or rejects it (back to the wallet), in Real Estate > Withdrawals.
     */
    const WITHDRAW_SETTINGS = ['stripe' => 'stripeSettings', 'razorpay' => 'razorpaySettings', 'paypal' => 'paypalSettings', 'flutterwave' => 'flutterWave',
        'wave' => 'wave_settings', 'kratos' => 'kratos_settings'];   // F78
    const WITHDRAW_LABELS = ['bank' => 'Bank transfer', 'stripe' => 'Stripe', 'razorpay' => 'RazorPay', 'paypal' => 'PayPal', 'flutterwave' => 'Flutterwave',
        'wave' => 'Wave', 'kratos' => 'Kratos Pay Mobile Money'];   // F78

    /** The bank details of an account (users.userBankDetails), trimmed; complete = holder, bank and account number given. */
    public static function bankDetails(array $u = null)
    {
        $b = is_array($u['userBankDetails'] ?? null) ? $u['userBankDetails'] : [];
        $out = [];
        foreach (['holderName', 'bankName', 'branchName', 'accountNumber', 'otherDetails'] as $k) {
            $out[$k] = trim((string)($b[$k] ?? ''));
        }
        return $out;
    }

    public static function bankComplete(array $b)
    {
        return $b['holderName'] !== '' && $b['bankName'] !== '' && $b['accountNumber'] !== '';
    }

    /** The ways this owner can be paid now: [method => ['label', 'details' (the account, copied into the request)]]. */
    public static function withdrawMethods($uid, array $user = null)
    {
        $out = [];
        $bank = self::bankDetails($user ?? self::get('users/' . $uid));
        if (self::bankComplete($bank)) {
            $out['bank'] = ['label' => self::WITHDRAW_LABELS['bank'], 'details' => $bank];
        }
        $wm = self::query('withdraw_method', ['userId' => (string)$uid], 5);
        $wm = $wm ? reset($wm) : [];
        foreach (self::WITHDRAW_SETTINGS as $m => $doc) {
            $acc = is_array($wm[$m] ?? null) ? $wm[$m] : null;
            if (!$acc || ($acc['enable'] ?? false) !== true) {
                continue;
            }
            $s = self::get('settings/' . $doc) ?: [];
            if (($s['isWithdrawEnabled'] ?? false) !== true) {
                continue;
            }
            $details = array_filter(['accountId' => (string)($acc['accountId'] ?? ''), 'email' => (string)($acc['email'] ?? ''),
                'accountNumber' => (string)($acc['accountNumber'] ?? ''), 'bankCode' => (string)($acc['bankCode'] ?? ''),
                // F78: Wave (mobile) and Kratos Pay Mobile Money (provider + phone), with the account holder's name
                'accountName' => (string)($acc['accountName'] ?? ''), 'mobile' => (string)($acc['mobile'] ?? ''),
                'provider' => (string)($acc['provider'] ?? ''), 'phone' => (string)($acc['phone'] ?? '')], 'strlen');
            if ($details) {
                $out[$m] = ['label' => self::WITHDRAW_LABELS[$m], 'details' => $details];
            }
        }
        return $out;
    }

    /** The agency's withdrawal requests, the latest first. */
    public static function withdrawals($agencyId)
    {
        $rows = self::query('re_withdrawals', ['agencyId' => (string)$agencyId], 500);
        uasort($rows, function ($a, $b) { return self::ts($b['createdAt'] ?? null) <=> self::ts($a['createdAt'] ?? null); });
        return $rows;
    }

    /**
     * Asks for a withdrawal, in ONE transaction that reads the owner's balance: users.wallet_amount - amount, the line
     * wallet/{id}_w (pending) and re_withdrawals/{id} (pending). Returns the id, or a RuntimeException whose message is shown.
     */
    public static function requestWithdrawal(array $agency, $ownerUid, $amount, $method, $note)
    {
        $currency = self::currencyOf((string)($agency['regionId'] ?? ''));
        $d = in_array($currency, self::ZERO_DECIMAL, true) ? 0 : 2;
        if (!is_numeric($amount) || (float)$amount <= 0) {
            throw new \RuntimeException(trans('lang.re_wd_err_amount'));
        }
        $amount = round((float)$amount, $d);
        $min = self::settings((string)($agency['regionId'] ?? ''))['minWithdrawal'];
        if ($min !== null && $amount < $min) {
            throw new \RuntimeException(trans('lang.re_wd_err_min', ['amount' => self::amount($min, $currency)]));
        }
        $methods = self::withdrawMethods($ownerUid);
        if (!isset($methods[$method])) {
            throw new \RuntimeException(trans('lang.re_wd_err_method'));
        }
        $id = 'rew_' . (int)round(microtime(true) * 1000) . '_' . strtolower(substr(preg_replace('/[^a-z0-9]/i', '', self::newId() . self::newId()), 0, 10));
        $note = mb_substr(trim((string)$note), 0, 500);
        $res = self::transact(function ($read) use ($ownerUid, $amount, $d, $id, $method, $methods, $note, $agency, $currency) {
            $u = $read(['users/' . $ownerUid])['users/' . $ownerUid];
            if (!$u || ($u['role'] ?? '') !== 'agency') {
                return ['writes' => [], 'result' => 'noowner'];
            }
            $balance = is_numeric($u['wallet_amount'] ?? null) ? (float)$u['wallet_amount'] : 0.0;
            if ($balance + 0.0001 < $amount) {
                return ['writes' => [], 'result' => 'low'];
            }
            return ['result' => $id, 'writes' => [
                ['path' => 'users/' . $ownerUid, 'mode' => 'update', 'fields' => ['wallet_amount' => self::num(round($balance - $amount, $d))]],
                ['path' => 'wallet/' . $id . '_w', 'mode' => 'create', 'fields' => [
                    'id' => $id . '_w', 'user_id' => (string)$ownerUid, 'amount' => self::num($amount), 'isTopUp' => false,
                    'note' => 'Withdrawal request', 'payment_method' => $methods[$method]['label'], 'payment_status' => 'Pending',
                    'transactionUser' => 'agency', 'serviceType' => self::FLAG, 'order_id' => $id, 'date' => true]],
                ['path' => 're_withdrawals/' . $id, 'mode' => 'create', 'fields' => [
                    'id' => $id, 'agencyId' => (string)$agency['id'], 'userId' => (string)$ownerUid, 'amount' => self::num($amount), 'currency' => $currency,
                    'method' => $method, 'details' => $methods[$method]['details'], 'note' => $note, 'status' => 'pending',
                    'adminNote' => '', 'paymentReference' => '', 'regionId' => (string)($agency['regionId'] ?? ''), 'sectionId' => (string)($agency['sectionId'] ?? ''),
                    'createdAt' => true, 'updatedAt' => true]],
            ]];
        });
        if ($res === 'low') {
            throw new \RuntimeException(trans('lang.re_wd_err_balance'));
        }
        if ($res === 'noowner' || !is_string($res) || strpos($res, 'rew_') !== 0) {
            throw new \RuntimeException(trans('lang.re_save_failed'));
        }
        return $res;
    }

    /* ------------------------------------------------------------ property owners (user, 9 Dec) */
    /*
     * A property owner is an owner of the EXISTING Owners module (decided 8 Dec): users/{uid} role "driver", isOwner
     * true, the Real Estate section in sectionIds / serviceTypes / sectionNames, exactly as the admin's Owners > Create
     * writes it. They sign up and sign in here (user, 9 Dec); the admin approves them in Owners > Approval Pending
     * Owners with the Document Management "owner" documents (documents_verify/{uid}, as the driver app sends them).
     */

    /** Whether users/{uid} is an owner with the Real Estate service. */
    public static function isPropertyOwner(array $u = null)
    {
        return $u && ($u['role'] ?? '') === 'driver' && ($u['isOwner'] ?? false) === true
            && in_array(self::FLAG, (array)($u['serviceTypes'] ?? []), true);
    }

    /** users/{uid} (+ id) of a property owner whose account is on; null otherwise. */
    public static function propertyOwnerOf($uid)
    {
        if (!is_string($uid) || !preg_match(self::ID, $uid)) {
            return null;
        }
        $u = self::get('users/' . $uid);
        return self::isPropertyOwner($u) && ($u['active'] ?? true) !== false ? $u + ['id' => $uid] : null;
    }

    /** Approved as the admin's Owners menus show it: documents verified, or auto-verified. */
    public static function ownerApproved(array $u)
    {
        return ($u['isDocumentVerify'] ?? false) === true || ($u['isAutoVerify'] ?? false) === true;
    }

    /** As the admin's owner form: auto-verified only when owner verification is switched off. */
    public static function ownerAutoVerify()
    {
        $s = self::get('settings/document_verification_settings') ?: [];
        return ($s['isOwnerVerification'] ?? true) === false;
    }

    /** The phone number without its country code (users.phoneNumber holds both, as the admin writes it). */
    public static function localPhone(array $u)
    {
        $p = (string)($u['phoneNumber'] ?? '');
        $cc = (string)($u['countryCode'] ?? '');
        return $cc !== '' && strpos($p, $cc) === 0 ? substr($p, strlen($cc)) : $p;
    }

    /**
     * Creates the owner's account (users/{uid}, only if it does not exist yet) for a Firebase sign-in just made in the
     * browser. The fields are the admin's Owners > Create ones; the address is kept apart (ownerAddress), because a
     * driver's "location" is its position on the map.
     */
    public static function registerOwner($uid, $email, array $in, $sectionName, $autoVerify)
    {
        $cc = '+' . ltrim((string)$in['countryCode'], '+');
        $phone = preg_replace('/\s+/', '', (string)$in['phoneNumber']);
        $sid = (string)$in['sectionId'];
        self::commit([['path' => 'users/' . $uid, 'mode' => 'create', 'fields' => [
            'id' => $uid, 'appIdentifier' => 'web', 'firstName' => trim((string)$in['firstName']), 'lastName' => trim((string)($in['lastName'] ?? '')),
            'email' => strtolower($email), 'provider' => 'email', 'countryCode' => $cc, 'phoneNumber' => $cc . $phone, 'profilePictureURL' => '',
            'role' => 'driver', 'isOwner' => true, 'ownerId' => null, 'vendorID' => null, 'active' => true, 'isActive' => false,
            'isDocumentVerify' => false, 'isAutoVerify' => (bool)$autoVerify, 'wallet_amount' => 0,
            'userBankDetails' => ['bankName' => '', 'branchName' => '', 'holderName' => '', 'accountNumber' => '', 'otherDetails' => ''],
            'sectionIds' => [$sid], 'serviceTypes' => [self::FLAG], 'sectionNames' => [$sid => (string)$sectionName], 'vehicleDetails' => null,
            'regionId' => (string)$in['regionId'], 'ownerAddress' => self::ownerAddress($in),
            'createdBy' => 'self:' . $uid, 'createdAt' => true, 'termsAcceptedAt' => new \DateTimeImmutable('now', new \DateTimeZone('UTC')),
        ]]]);
    }

    /** {address, city, zipCode, location} of an owner, from a form. */
    public static function ownerAddress(array $in)
    {
        return ['address' => trim((string)($in['address'] ?? '')), 'city' => trim((string)($in['city'] ?? '')),
            'zipCode' => trim((string)($in['zipCode'] ?? '')), 'location' => self::location($in)];
    }

    /** The owner documents of Document Management (type "owner", enabled), by title: [id => [title, frontSide, backSide]].
     *  $type: another Document Management type (Travel's transport companies: "travel", 22 Dec). */
    public static function ownerDocumentsAsked($type = 'owner')
    {
        $out = [];
        foreach (self::query('documents', ['type' => (string)$type], 100) as $id => $d) {
            if (($d['enable'] ?? false) === true && trim((string)($d['title'] ?? '')) !== '') {
                $front = ($d['frontSide'] ?? false) === true;
                $back = ($d['backSide'] ?? false) === true;
                $out[$id] = ['title' => trim((string)$d['title']), 'frontSide' => $front || !$back, 'backSide' => $back];
            }
        }
        uasort($out, function ($a, $b) { return strcasecmp($a['title'], $b['title']); });
        return $out;
    }

    /**
     * Where the owner's documents stand (documents_verify/{uid}.documents): [rows => [id, title, frontSide, backSide,
     * status missing|uploaded|approved|rejected, frontImage, backImage], complete => every one approved].
     */
    public static function ownerDocuments($uid, array $asked)
    {
        $sent = [];
        foreach ((array)((self::get('documents_verify/' . $uid) ?: [])['documents'] ?? []) as $d) {
            if (is_array($d) && isset($d['documentId'])) {
                $sent[(string)$d['documentId']] = $d;
            }
        }
        $rows = [];
        $complete = true;
        foreach ($asked as $id => $a) {
            $d = $sent[$id] ?? null;
            $has = $d && ((string)($d['frontImage'] ?? '') !== '' || (string)($d['backImage'] ?? '') !== '');
            $st = $has ? (in_array($d['status'] ?? '', ['approved', 'rejected', 'uploaded'], true) ? $d['status'] : 'uploaded') : 'missing';
            $rows[] = $a + ['id' => $id, 'status' => $st, 'frontImage' => (string)($d['frontImage'] ?? ''), 'backImage' => (string)($d['backImage'] ?? '')];
            if ($st !== 'approved') {
                $complete = false;
            }
        }
        return ['rows' => $rows, 'complete' => $complete];
    }

    /**
     * The owner sends (or replaces) one document, as the driver app does: its entry in documents_verify/{uid}.documents
     * becomes "uploaded" with the new images (a side not sent keeps its image), and the owner waits for the admin again
     * (isDocumentVerify false, as the admin's own check would set it).
     */
    public static function sendOwnerDocument($uid, $docId, $front, $back, $type = 'owner', $verifyField = 'isDocumentVerify')
    {
        $cur = self::get('documents_verify/' . $uid);
        $list = array_values(array_filter((array)($cur['documents'] ?? []), 'is_array'));
        $entry = ['backImage' => '', 'documentId' => (string)$docId, 'frontImage' => '', 'status' => 'uploaded'];
        $at = null;
        foreach ($list as $i => $d) {
            if ((string)($d['documentId'] ?? '') === (string)$docId) {
                $entry = $d;
                $at = $i;
                break;
            }
        }
        if ($front !== '') {
            $entry['frontImage'] = $front;
        }
        if ($back !== '') {
            $entry['backImage'] = $back;
        }
        $entry['status'] = 'uploaded';
        if ($at === null) {
            $list[] = $entry;
        } else {
            $list[$at] = $entry;
        }
        $fields = ['id' => $uid, 'documents' => $list];
        if (!$cur) {
            $fields['type'] = (string)$type;
        }
        self::commit([
            ['path' => 'documents_verify/' . $uid, 'mode' => 'merge', 'fields' => $fields],
            ['path' => 'users/' . $uid, 'mode' => 'update', 'fields' => [(string)$verifyField => false]],   // Travel: travelDocumentVerify
        ]);
    }

    /** The owner's properties (re_properties ownerId, their own and those an agency manages for them), the latest first. */
    public static function ownerProperties($uid)
    {
        $rows = self::query('re_properties', ['ownerId' => (string)$uid], 2000);
        uasort($rows, function ($a, $b) { return self::ts($b['updatedAt'] ?? null) <=> self::ts($a['updatedAt'] ?? null); });
        return $rows;
    }

    /** The clients' requests on the owner's properties: [id => request], the latest first. */
    public static function ownerRequests($uid)
    {
        $rows = self::query('re_requests', ['ownerId' => (string)$uid], 2000);
        uasort($rows, function ($a, $b) { return self::ts($b['createdAt'] ?? null) <=> self::ts($a['createdAt'] ?? null); });
        return $rows;
    }
}
