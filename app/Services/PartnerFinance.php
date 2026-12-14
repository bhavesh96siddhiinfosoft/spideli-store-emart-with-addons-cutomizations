<?php

namespace App\Services;

/**
 * F11 phase 3 (client: a finance company manages investment funds, IPOs, stock collections and securities; user, 14 Dec:
 * the partner's own commission on its funds, redemptions paid from its wallet, IPOs information only, the admin as backup).
 * Reads for the finance pages of the Partner Panel; every action goes to the admin's engine through the signed bridge of
 * PartnerInsurance (fund.*, subscription.*, redemption.*, report.add, content.*).
 */
class PartnerFinance extends PartnerInsurance
{
    const ASSET_CLASSES = ['money_market', 'bonds', 'equities', 'real_estate', 'agriculture', 'infrastructure', 'mixed'];
    const FUND_STATUSES = ['open', 'closed', 'suspended'];
    const CONTENT = ['securities' => 'market_securities', 'ipos' => 'ipo_listings', 'collections' => 'stock_collections'];
    const PERFORMANCE = ['ytd', 'oneYear', 'threeYears', 'fiveYears', 'sinceInception'];

    public static function funds($partnerId)
    {
        $rows = self::query('investment_funds', ['partnerId' => (string)$partnerId], 500);
        uasort($rows, function ($a, $b) { return [(int)($a['order'] ?? 0), (string)($a['name'] ?? '')] <=> [(int)($b['order'] ?? 0), (string)($b['name'] ?? '')]; });
        return $rows;
    }

    public static function fund($partnerId, $id)
    {
        $f = is_string($id) && preg_match(self::ID, $id) ? self::get('investment_funds/' . $id) : null;
        return $f && ($f['partnerId'] ?? '') === $partnerId ? $f + ['id' => $id] : null;
    }

    /** Subscriptions or redemptions of these funds, the latest first. */
    public static function orders($collection, array $fundIds)
    {
        $rows = self::queryIn($collection, 'fundId', $fundIds);
        uasort($rows, function ($a, $b) { return self::ts($b['createdAt'] ?? null) <=> self::ts($a['createdAt'] ?? null); });
        return $rows;
    }

    /** The fund's holders with units: [holdingId => holding]. */
    public static function holders($fundId)
    {
        return array_filter(self::query('investment_holdings', ['fundId' => (string)$fundId], 2000), function ($h) { return (float)($h['units'] ?? 0) > 0 && empty($h['demo']); });
    }

    public static function reports($partnerId)
    {
        $rows = self::query('investment_reports', ['partnerId' => (string)$partnerId], 500);
        uasort($rows, function ($a, $b) { return self::ts($b['createdAt'] ?? null) <=> self::ts($a['createdAt'] ?? null); });
        return $rows;
    }

    /** The partner's own securities / IPOs / collections. */
    public static function content($kind, $partnerId)
    {
        return self::query(self::CONTENT[$kind], ['partnerId' => (string)$partnerId], 1000);
    }

    /** Securities a collection may hold: the published ones and the partner's own: [id => "SYMBOL · name"]. */
    public static function securityChoices($partnerId)
    {
        $out = [];
        foreach (self::query('market_securities', [], 2000) as $id => $s) {
            if (!empty($s['published']) || ($s['partnerId'] ?? '') === $partnerId) {
                $out[$id] = trim(($s['symbol'] ?? '') . ' · ' . ($s['name'] ?? ''));
            }
        }
        asort($out);
        return $out;
    }

    /** A unit price (minor units, up to 4 extra decimals) as typed / shown: 1043.5 minor USD -> "10.435". */
    public static function nav($minor, $currency)
    {
        $e = in_array($currency, self::ZERO_DECIMAL, true) ? 0 : 2;
        $s = number_format((float)$minor / (10 ** $e), $e + 4, '.', '');
        return rtrim(rtrim($s, '0'), '.');
    }

    public static function units($u)
    {
        return rtrim(rtrim(number_format((float)$u, 6, '.', ','), '0'), '.');
    }

    /** A content value for the lists and forms. */
    public static function show($v)
    {
        if ($v instanceof \DateTimeInterface) {
            return \DateTimeImmutable::createFromInterface($v)->setTimezone(new \DateTimeZone(config('app.timezone')))->format('Y-m-d');
        }
        if (is_bool($v)) {
            return $v ? '✓' : '';
        }
        return is_scalar($v) ? (string)$v : '';
    }
}
