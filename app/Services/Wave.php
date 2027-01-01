<?php

namespace App\Services;

use App\Helpers\FirestoreHelper;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;

/**
 * F78 (client point 79): Wave (docs.wave.com/business), for this panel's plan payments: the website's App\Services\Wave, with this panel's own pages and no Firestore
 * trace (the signed webhook goes to the website, which keeps it). Like the #92 gateways.
 *
 *  - settings/wave_settings: apiKey, signingSecret (optional: Wave's request signing), webhookSecret, country, currency
 *    XOF, regionIds, isEnabled, isWithdrawEnabled (admin > Payment Methods > Wave).
 *  - A payment is a Wave checkout session (POST https://api.wave.com/v1/checkout/sessions, Bearer API key): the customer
 *    opens wave_launch_url (in the phone's browser, not a web view), pays in the Wave app, and comes back to our return
 *    page, which asks Wave for the session (GET /v1/checkout/sessions/{id}) and accepts it only when complete and
 *    succeeded for the same reference, amount and currency.
 *  - The webhook (checkout.session.completed / payment_failed) is signed: Wave-Signature t=..,v1=.. = hex
 *    HMAC-SHA256(webhook secret, t + raw body); kept in wave_transactions/{reference}.
 *  - Wave has no sandbox: every key is live. Amounts are whole XOF, sent as strings.
 */
class Wave
{
    const BASE = 'https://api.wave.com';
    const CURRENCY = 'XOF';
    const SESSION = 'wave_payment';
    const SIGNATURE_HEADER = 'Wave-Signature';
    const WEBHOOK_TOLERANCE = 300;   // seconds (Wave: reject older than 5 minutes)

    public static function settings()
    {
        try {
            return FirestoreHelper::getDocument('settings/wave_settings');
        } catch (\Throwable $e) {
            Log::warning('Wave settings could not be read: ' . $e->getMessage());
            return null;
        }
    }

    public static function enabled(array $s = null)
    {
        return $s && (($s['isEnabled'] ?? null) === true || ($s['enable'] ?? null) === true) && trim((string)($s['apiKey'] ?? '')) !== '';
    }

    /** Wave's request signature (when the key has signing on): t=<ts>,v1=<hex HMAC-SHA256(secret, ts + body)>. */
    public static function requestSignature($secret, $body, $ts = null)
    {
        $ts = $ts ?? time();
        return 't=' . $ts . ',v1=' . hash_hmac('sha256', $ts . $body, (string)$secret);
    }

    protected static function call(array $s, $method, $path, array $body = null, $idempotencyKey = null)
    {
        $raw = $body === null ? '' : json_encode($body, JSON_UNESCAPED_SLASHES);
        $headers = ['Authorization' => 'Bearer ' . trim((string)$s['apiKey']), 'Accept' => 'application/json'];
        $secret = trim((string)($s['signingSecret'] ?? ''));
        if ($secret !== '') {
            $headers['Wave-Signature'] = self::requestSignature($secret, $raw);   // a GET signs the timestamp alone (empty body)
        }
        if ($idempotencyKey) {
            $headers['Idempotency-Key'] = $idempotencyKey;
        }
        $req = Http::timeout(30)->withHeaders($headers);
        $r = $method === 'POST' ? $req->withBody($raw, 'application/json')->post(self::BASE . $path) : $req->get(self::BASE . $path);
        $json = $r->json();
        if (!$r->successful() || !is_array($json)) {
            // Never log the key: the error code and message only.
            Log::warning('Wave API refused', ['http' => $r->status(), 'code' => is_array($json) ? ($json['code'] ?? null) : null,
                'message' => is_array($json) ? ($json['message'] ?? null) : null, 'path' => $path]);
            return null;
        }
        return $json;
    }

    /**
     * Starts a payment for the current checkout and returns Wave's launch URL. Same arguments as MyCoolPay::start().
     */
    public static function start($flow, $amount, $currency, $reason, array $customer, $successUrl, $failUrl)
    {
        $s = self::settings();
        if (!self::enabled($s)) {
            throw new \RuntimeException(trans('lang.wave_unavailable'));
        }
        if (strtoupper((string)$currency) !== self::CURRENCY) {
            throw new \RuntimeException(trans('lang.mycoolpay_wrong_currency', ['currency' => strtoupper((string)$currency)]));
        }
        $amount = (int)round((float)$amount);   // XOF has no decimals
        if ($amount <= 0) {
            throw new \RuntimeException(trans('lang.mycoolpay_wrong_amount'));
        }
        $reference = 'SPDW-' . strtoupper(bin2hex(random_bytes(8)));
        $data = self::call($s, 'POST', '/v1/checkout/sessions', [
            'amount' => (string)$amount,
            'currency' => self::CURRENCY,
            'success_url' => route('wave.return'),
            'error_url' => route('wave.return', ['failed' => 1]),
            'client_reference' => $reference,
        ]);
        $url = (string)($data['wave_launch_url'] ?? '');
        if (!$data || $url === '' || !preg_match('#^https://#', $url) || empty($data['id'])) {
            throw new \RuntimeException(trans('lang.wave_start_failed'));
        }
        Session::put(self::SESSION, [
            'flow' => $flow, 'sessionId' => (string)$data['id'], 'reference' => $reference, 'amount' => $amount, 'currency' => self::CURRENCY,
            'successUrl' => $successUrl, 'failUrl' => $failUrl, 'confirmToken' => bin2hex(random_bytes(16)), 'confirmed' => false, 'startedAt' => time(),
        ]);
        Session::save();
        return $url;
    }

    /** The checkout session as Wave knows it, or null. */
    public static function retrieve($sessionId)
    {
        $s = self::settings();
        if (!$s || trim((string)($s['apiKey'] ?? '')) === '' || !preg_match('/^[A-Za-z0-9_-]{4,40}$/', (string)$sessionId)) {
            return null;
        }
        return self::call($s, 'GET', '/v1/checkout/sessions/' . rawurlencode($sessionId));
    }

    /** Wave's session proves the pending payment: complete and succeeded, same reference, amount and currency. */
    public static function proves(array $session = null, array $pending = null)
    {
        if (!$session || !$pending) {
            return false;
        }
        return ($session['checkout_status'] ?? '') === 'complete' && ($session['payment_status'] ?? '') === 'succeeded'
            && (string)($session['id'] ?? '') === (string)$pending['sessionId']
            && (!isset($session['client_reference']) || (string)$session['client_reference'] === (string)$pending['reference'])
            && strtoupper((string)($session['currency'] ?? '')) === self::CURRENCY
            && abs((float)($session['amount'] ?? -1) - (float)$pending['amount']) < 0.01;
    }

    /**
     * Wave-Signature of a webhook: "t=<ts>,v1=<hex>[,v1=<hex>]"; valid when one v1 equals HMAC-SHA256(secret, ts + raw
     * body) and the timestamp is within 5 minutes.
     */
    public static function verifyWebhook($rawBody, $header, $secret, $now = null)
    {
        $secret = trim((string)$secret);
        if (!is_string($header) || $header === '' || $secret === '') {
            return false;
        }
        $ts = null;
        $sigs = [];
        foreach (explode(',', $header) as $part) {
            [$k, $v] = array_pad(explode('=', trim($part), 2), 2, '');
            if ($k === 't') {
                $ts = $v;
            } elseif ($k === 'v1' && $v !== '') {
                $sigs[] = strtolower($v);
            }
        }
        if ($ts === null || !ctype_digit((string)$ts) || !$sigs || abs(($now ?? time()) - (int)$ts) > self::WEBHOOK_TOLERANCE) {
            return false;
        }
        $expected = hash_hmac('sha256', $ts . (string)$rawBody, $secret);
        foreach ($sigs as $sig) {
            if (hash_equals($expected, $sig)) {
                return true;
            }
        }
        return false;
    }

    /** Once, for $flow's success page: the confirmed payment, or false. */
    public static function confirmed($token, $flow)
    {
        $p = Session::get(self::SESSION);
        if (!$p || empty($p['confirmed']) || ($p['flow'] ?? '') !== $flow || !is_string($token) || !hash_equals((string)$p['confirmToken'], $token)) {
            return false;
        }
        Session::forget(self::SESSION);
        Session::save();
        return $p;
    }
}
