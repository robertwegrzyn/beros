<?php
declare(strict_types=1);

/**
 * Weryfikacja tokenu Google Identity Services (ID Token JWT, RS256)
 * w czystym PHP (OpenSSL + publiczne certyfikaty Google z lokalnym cache).
 */

function base64UrlDecode(string $input): string
{
    $remainder = strlen($input) % 4;
    if ($remainder !== 0) {
        $input .= str_repeat('=', 4 - $remainder);
    }
    $decoded = base64_decode(strtr($input, '-_', '+/'), true);
    if ($decoded === false) {
        throw new RuntimeException('Nieprawidłowe kodowanie base64url w tokenie.');
    }
    return $decoded;
}

/**
 * Pobiera publiczne certyfikaty Google X.509 (kid => PEM) z lokalnym cache.
 *
 * @return array<string, string>
 */
function fetchGoogleCerts(bool $forceRefresh = false): array
{
    $cacheFile = rtrim(sys_get_temp_dir(), '/\\') . '/beros_google_oauth_certs.json';

    if (!$forceRefresh && is_file($cacheFile)) {
        $cached = json_decode((string) file_get_contents($cacheFile), true);
        if (
            is_array($cached)
            && isset($cached['expires_at'], $cached['certs'])
            && is_array($cached['certs'])
            && (int) $cached['expires_at'] > time()
        ) {
            return $cached['certs'];
        }
    }

    $url = 'https://www.googleapis.com/oauth2/v1/certs';
    $body = null;
    $maxAge = 3600;

    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        $responseHeaders = [];
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 8,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_HEADERFUNCTION => static function ($curl, string $headerLine) use (&$responseHeaders): int {
                $parts = explode(':', $headerLine, 2);
                if (count($parts) === 2) {
                    $responseHeaders[strtolower(trim($parts[0]))] = trim($parts[1]);
                }
                return strlen($headerLine);
            },
        ]);
        $result = curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        if ($result !== false && $httpCode === 200) {
            $body = (string) $result;
            if (isset($responseHeaders['cache-control']) && preg_match('/max-age=(\d+)/i', $responseHeaders['cache-control'], $m)) {
                $maxAge = max(300, min(86400, (int) $m[1]));
            }
        }
    } else {
        $ctx = stream_context_create([
            'http' => [
                'timeout' => 8,
                'ignore_errors' => true,
            ],
        ]);
        $result = @file_get_contents($url, false, $ctx);
        if ($result !== false) {
            $body = $result;
        }
    }

    if ($body === null) {
        throw new RuntimeException('Nie udało się pobrać kluczy publicznych Google.');
    }

    $certs = json_decode($body, true);
    if (!is_array($certs) || $certs === []) {
        throw new RuntimeException('Nieprawidłowa odpowiedź z endpointu certyfikatów Google.');
    }

    @file_put_contents($cacheFile, json_encode([
        'expires_at' => time() + $maxAge,
        'certs' => $certs,
    ]), LOCK_EX);

    return $certs;
}

/**
 * Weryfikuje Google ID Token (JWT) i zwraca zweryfikowany payload.
 *
 * @param callable|null $certsProvider Opcjonalny provider certyfikatów (np. do testów jednostkowych).
 * @return array<string, mixed>
 */
function verifyGoogleIdToken(string $jwt, string $expectedClientId, ?callable $certsProvider = null): array
{
    if ($expectedClientId === '' || str_contains($expectedClientId, 'GOOGLE_OAUTH_CLIENT_ID') || str_contains($expectedClientId, 'UZUPELNIMY')) {
        throw new RuntimeException('Google Client ID nie jest jeszcze skonfigurowane w api/config.php.');
    }

    $parts = explode('.', trim($jwt));
    if (count($parts) !== 3) {
        throw new InvalidArgumentException('Nieprawidłowa struktura tokenu JWT.');
    }

    [$headerB64, $payloadB64, $signatureB64] = $parts;

    $header = json_decode(base64UrlDecode($headerB64), true);
    $payload = json_decode(base64UrlDecode($payloadB64), true);
    $signature = base64UrlDecode($signatureB64);

    if (!is_array($header) || !is_array($payload)) {
        throw new InvalidArgumentException('Nie udało się zdekodować tokenu JWT.');
    }

    if (($header['alg'] ?? '') !== 'RS256') {
        throw new InvalidArgumentException('Nieobsługiwany algorytm podpisu JWT.');
    }

    $kid = (string) ($header['kid'] ?? '');
    if ($kid === '') {
        throw new InvalidArgumentException('Brak identyfikatora klucza (kid) w nagłówku JWT.');
    }

    $provider = $certsProvider ?? static fn (bool $forceRefresh): array => fetchGoogleCerts($forceRefresh);
    $certs = $provider(false);
    if (!isset($certs[$kid])) {
        $certs = $provider(true);
    }

    if (!isset($certs[$kid]) || !is_string($certs[$kid])) {
        throw new InvalidArgumentException('Nie znaleziono pasującego klucza publicznego Google.');
    }

    $pubKey = openssl_pkey_get_public($certs[$kid]);
    if ($pubKey === false) {
        throw new RuntimeException('Nie udało się wczytać klucza publicznego Google.');
    }

    $signingInput = $headerB64 . '.' . $payloadB64;
    $verified = openssl_verify($signingInput, $signature, $pubKey, OPENSSL_ALGO_SHA256);
    if ($verified !== 1) {
        throw new InvalidArgumentException('Nieprawidłowy podpis tokenu Google.');
    }

    $iss = (string) ($payload['iss'] ?? '');
    if ($iss !== 'https://accounts.google.com' && $iss !== 'accounts.google.com') {
        throw new InvalidArgumentException('Nieprawidłowy wystawca tokenu (iss).');
    }

    if ((string) ($payload['aud'] ?? '') !== $expectedClientId) {
        throw new InvalidArgumentException('Token nie jest przeznaczony dla tej aplikacji (aud).');
    }

    $now = time();
    $exp = (int) ($payload['exp'] ?? 0);
    if ($exp <= ($now - 60)) {
        throw new InvalidArgumentException('Token Google wygasł.');
    }

    $iat = (int) ($payload['iat'] ?? 0);
    if ($iat > ($now + 300)) {
        throw new InvalidArgumentException('Token Google ma nieprawidłowy czas wystawienia (iat).');
    }

    $email = strtolower(trim((string) ($payload['email'] ?? '')));
    $emailVerified = ($payload['email_verified'] ?? false) === true;

    if ($email === '' || !$emailVerified) {
        throw new InvalidArgumentException('Konto Google nie ma zweryfikowanego adresu e-mail.');
    }

    $payload['email'] = $email;
    return $payload;
}
