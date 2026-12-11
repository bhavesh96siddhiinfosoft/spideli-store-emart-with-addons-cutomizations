<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

/**
 * F11 phase 2 (client, 9 Dec: the insurance partner decides its quotes and claims; user, 11 Dec: the Store panel asks the
 * admin's money engine instantly). The Partner Panel's insurance pages read Firestore here (REST client of RealEstateAgency,
 * extended for IN / array-contains queries) and send every action to the admin (POST {admin}/api/partner-bridge, signed with
 * a key derived from the Firebase service account both panels hold): the admin checks the partner owns the item and runs
 * the same code as its own buttons (ledger, audit, customer notification).
 */
class PartnerInsurance extends RealEstateAgency
{
    const CATEGORIES = ['health', 'life', 'auto', 'home', 'travel', 'business', 'agriculture', 'device', 'funeral'];
    const FREQUENCIES = ['annual', 'semiannual', 'quarterly', 'monthly'];
    const QUOTE_OPEN = ['requested'];
    const POLICY_WORK = ['pending_activation', 'cancellation_requested', 'renewal_due'];
    const CLAIM_OPEN = ['submitted', 'under_review', 'info_requested', 'approved'];

    /* ------------------------------------------------------------ reads */

    /** Documents whose $field is one of $values (Firestore IN, 30 values a query): [id => fields]. */
    public static function queryIn($collection, $field, array $values, $limit = 1000)
    {
        $out = [];
        foreach (array_chunk(array_values(array_unique(array_filter($values, 'is_string'))), 30) as $chunk) {
            $q = ['from' => [['collectionId' => $collection]], 'limit' => (int)$limit,
                'where' => ['fieldFilter' => ['field' => ['fieldPath' => $field], 'op' => 'IN', 'value' => ['arrayValue' => ['values' => array_map([self::class, 'encode'], $chunk)]]]]];
            $out += self::run($q);
        }
        return $out;
    }

    /** Documents whose array $field contains $value: [id => fields]. */
    public static function queryContains($collection, $field, $value, $limit = 500)
    {
        return self::run(['from' => [['collectionId' => $collection]], 'limit' => (int)$limit,
            'where' => ['fieldFilter' => ['field' => ['fieldPath' => $field], 'op' => 'ARRAY_CONTAINS', 'value' => self::encode($value)]]]);
    }

    private static function run(array $q)
    {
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

    private static function newest(array $rows, $field = 'createdAt')
    {
        uasort($rows, function ($a, $b) use ($field) { return self::ts($b[$field] ?? null) <=> self::ts($a[$field] ?? null); });
        return $rows;
    }

    public static function products($partnerId)
    {
        $rows = self::query('insurance_products', ['partnerId' => (string)$partnerId], 500);
        uasort($rows, function ($a, $b) { return [(int)($a['order'] ?? 0), (string)($a['name'] ?? '')] <=> [(int)($b['order'] ?? 0), (string)($b['name'] ?? '')]; });
        return $rows;
    }

    /** One product of this partner, or null. */
    public static function product($partnerId, $id)
    {
        $p = is_string($id) && preg_match(self::ID, $id) ? self::get('insurance_products/' . $id) : null;
        return $p && ($p['partnerId'] ?? '') === $partnerId ? $p + ['id' => $id] : null;
    }

    public static function quotes(array $productIds)
    {
        return self::newest(self::queryIn('insurance_quotes', 'productId', $productIds));
    }

    public static function policies(array $productIds)
    {
        return self::newest(self::queryIn('insurance_policies', 'productId', $productIds));
    }

    public static function claims(array $policyIds)
    {
        return self::newest(self::queryIn('insurance_claims', 'policyId', $policyIds));
    }

    /** A quote / policy of one of these products, or a claim of one of these policies; null otherwise. */
    public static function owned($collection, $id, array $productIds, array $policyIds = [])
    {
        $d = is_string($id) && preg_match(self::ID, $id) ? self::get($collection . '/' . $id) : null;
        if (!$d) {
            return null;
        }
        $ok = $collection === 'insurance_claims' ? in_array($d['policyId'] ?? '', $policyIds, true) : in_array($d['productId'] ?? '', $productIds, true);
        return $ok ? $d + ['id' => $id] : null;
    }

    public static function premiums($policyId)
    {
        $rows = self::query('insurance_premiums', ['policyId' => (string)$policyId], 500);
        uksort($rows, function ($a, $b) { return (int)substr(strrchr($a, '_'), 1) <=> (int)substr(strrchr($b, '_'), 1); });
        return $rows;
    }

    /** [uid => "First Last"] of the customers (the name only). */
    public static function customers(array $uids)
    {
        $out = [];
        foreach (array_unique(array_filter($uids, 'is_string')) as $uid) {
            if (preg_match(self::ID, $uid)) {
                $u = self::get('users/' . $uid) ?: [];
                $out[$uid] = trim(($u['firstName'] ?? '') . ' ' . ($u['lastName'] ?? '')) ?: '—';
            }
        }
        return $out;
    }

    /** The partner's wallet movements in one currency (ledger postings on partner_{id}_{CUR}), the latest first. */
    public static function movements($partnerId, $currency)
    {
        $acc = 'partner_' . $partnerId . '_' . $currency;
        $out = [];
        foreach (self::newest(self::queryContains('ledger_transactions', 'accountIds', $acc, 300)) as $id => $tx) {
            $delta = 0;
            foreach ((array)($tx['lines'] ?? []) as $l) {
                if (($l['accountId'] ?? '') === $acc) {
                    $delta += ($l['direction'] ?? '') === 'credit' ? (int)$l['amount'] : -(int)$l['amount'];
                }
            }
            $out[$id] = ['at' => $tx['createdAt'] ?? null, 'type' => (string)($tx['type'] ?? ''), 'reference' => (string)($tx['reference'] ?? ''),
                'description' => (string)($tx['description'] ?? ''), 'delta' => $delta, 'status' => (string)($tx['status'] ?? '')];
        }
        return $out;
    }

    /** Minor units -> the amount typed in a form (12.50 USD, 1500 XAF). */
    public static function major($minor, $currency)
    {
        if ($minor === null || $minor === '') {
            return '';
        }
        $e = in_array($currency, self::ZERO_DECIMAL, true) ? 0 : 2;
        return number_format((int)$minor / (10 ** $e), $e, '.', '');
    }

    /** The helpers of the insurance pages ($piStatus, $piMoney, $piDay, $piBadge): a status label, money, a day, a badge. */
    public static function viewHelpers()
    {
        return [
            'piStatus' => function ($s) { $k = 'lang.pi_st_' . $s; $t = trans($k); return $t === $k ? (string)$s : $t; },
            'piMoney' => function ($minor, $cur) { return Partner::format((int)$minor, (string)$cur); },
            'piDay' => function ($v) { return $v instanceof \DateTimeInterface ? \DateTimeImmutable::createFromInterface($v)->setTimezone(new \DateTimeZone(config('app.timezone')))->format('d M Y') : (is_string($v) ? $v : ''); },
            'piBadge' => function ($s) {
                return in_array($s, ['active', 'paid', 'quoted', 'accepted', 'approved'], true) ? 'badge-success'
                    : (in_array($s, ['rejected', 'cancelled', 'lapsed', 'overdue', 'expired'], true) ? 'badge-danger'
                    : (in_array($s, ['requested', 'pending_activation', 'submitted', 'cancellation_requested', 'renewal_due', 'due', 'info_requested', 'under_review'], true) ? 'badge-warning' : 'badge-secondary'));
            },
        ];
    }

    /* ------------------------------------------------------------ the bridge to the admin */

    public static function bridgeUrl()
    {
        return rtrim((string)config('services.spideli_admin.url'), '/') . '/api/partner-bridge';
    }

    public static function bridgeKey()
    {
        $c = json_decode((string)@file_get_contents(storage_path('app/firebase/credentials.json')), true);
        $pk = (string)($c['private_key'] ?? '');
        if ($pk === '') {
            throw new \RuntimeException('No Firebase service account for the partner bridge.');
        }
        return hash_hmac('sha256', 'spideli-partner-bridge-v1', $pk);
    }

    /**
     * Asks the admin to do $action for the signed-in partner account $uid. Returns the admin's answer (message, id, url,
     * suggestion...). A refusal (the admin's message) is a DomainException; the admin unreachable is a RuntimeException.
     */
    public static function bridge($uid, $action, array $params = [])
    {
        $body = json_encode(['uid' => (string)$uid, 'action' => (string)$action, 'params' => $params]);
        $time = (string)time();
        $r = Http::withHeaders(['X-Bridge-Time' => $time, 'X-Bridge-Signature' => hash_hmac('sha256', $time . '.' . $body, self::bridgeKey()), 'Accept' => 'application/json'])
            ->withBody($body, 'application/json')->timeout(30)->post(self::bridgeUrl());
        $data = $r->json();
        if (is_array($data) && ($data['ok'] ?? false) === true) {
            return $data;
        }
        if (is_array($data) && isset($data['message']) && in_array($r->status(), [403, 422], true)) {
            throw new \DomainException((string)$data['message']);
        }
        throw new \RuntimeException('Partner bridge failed (' . $r->status() . ')');
    }
}
