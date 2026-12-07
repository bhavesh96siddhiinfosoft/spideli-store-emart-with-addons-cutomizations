<?php

namespace App\Services;

use Firebase\JWT\ExpiredException;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Google_Client;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * F39 (client, 4 Dec 2026): an account created by e-mail while the admin asks for it carries
 * users/{uid}.emailVerificationRequired = true, and signs in only once Firebase says its e-mail is verified.
 * The login page checks it; this is the server's check, in setToken: such an account needs a Firebase ID token of
 * that same account with email_verified = true (RS256, Google's securetoken keys, this project, not expired).
 * Uses the service account in storage/app/firebase/credentials.json (the same as the website's FirebaseAccounts).
 */
class EmailVerificationGate
{
    private const CERTS = 'https://www.googleapis.com/robot/v1/metadata/x509/securetoken@system.gserviceaccount.com';

    private $projectId;

    public function __construct($projectId = null)
    {
        $this->projectId = (string)($projectId ?: env('FIREBASE_PROJECT_ID'));
    }

    /** Null = let in; otherwise the refusal to return. When the profile cannot be read, the person is let in (the page checked it too). */
    public function refusal($uid, $idToken)
    {
        if (!is_string($uid) || $uid === '' || $this->required($uid) !== true) {
            return null;
        }
        $claims = $this->claims($idToken);
        if ($claims && ($claims['sub'] ?? null) === $uid && ($claims['email_verified'] ?? false) === true) {
            return null;
        }
        return ['access' => false, 'reason' => 'email_not_verified'];
    }

    /** users/{uid}.emailVerificationRequired: true / false, or null when the profile could not be read. */
    public function required($uid)
    {
        try {
            $res = Http::withToken($this->accessToken())->timeout(15)->get(
                'https://firestore.googleapis.com/v1/projects/' . $this->projectId . '/databases/(default)/documents/users/' . rawurlencode((string)$uid));
            if ($res->status() === 404) {
                return false;
            }
            if (!$res->successful()) {
                return null;
            }
            return ($res->json('fields.emailVerificationRequired.booleanValue') ?? false) === true;
        } catch (\Throwable $e) {
            report($e);
            return null;
        }
    }

    /** The token's claims, or null when it is missing, expired or not for this project. */
    public function claims($idToken)
    {
        $idToken = (string)$idToken;
        if (substr_count($idToken, '.') !== 2) {
            return null;
        }
        try {
            $keys = [];
            foreach ($this->certs() as $kid => $pem) {
                $keys[$kid] = new Key($pem, 'RS256');
            }
        } catch (\Throwable $e) {
            report($e);
            return null;
        }
        $previous = JWT::$leeway;
        JWT::$leeway = 60;
        try {
            $claims = (array)JWT::decode($idToken, $keys);
        } catch (ExpiredException $e) {
            return null;
        } catch (\Throwable $e) {
            return null;
        } finally {
            JWT::$leeway = $previous;
        }
        if (($claims['aud'] ?? null) !== $this->projectId || ($claims['iss'] ?? null) !== 'https://securetoken.google.com/' . $this->projectId
            || !is_string($claims['sub'] ?? null) || $claims['sub'] === '' || strlen($claims['sub']) > 128) {
            return null;
        }
        return $claims;
    }

    private function certs()
    {
        $cached = Cache::get('firebase_id_token_certs');
        if (is_array($cached) && $cached) {
            return $cached;
        }
        $res = Http::timeout(10)->get(self::CERTS);
        $certs = $res->successful() ? (array)$res->json() : [];
        if (!$certs) {
            throw new \RuntimeException('Google certificates unavailable');
        }
        preg_match('/max-age=(\d+)/', (string)$res->header('Cache-Control'), $m);
        Cache::put('firebase_id_token_certs', $certs, min(21600, max(60, (int)($m[1] ?? 3600))));
        return $certs;
    }

    private function accessToken()
    {
        return Cache::remember('firebase_admin_access_token', 3000, function () {
            $client = new Google_Client();
            $client->setAuthConfig(storage_path('app/firebase/credentials.json'));
            $client->addScope('https://www.googleapis.com/auth/cloud-platform');
            return $client->fetchAccessTokenWithAssertion()['access_token'] ?? '';
        });
    }
}
