<?php

/**
 * Lightweight zero-dependency HS256 JWT Bearer Token utility.
 * Supports both `Authorization: Bearer <token>` header (API/AJAX)
 * and HttpOnly cookie (`erp_auth_token`) for seamless browser navigation.
 */
class JwtToken
{
    public const COOKIE_NAME = 'erp_auth_token';
    public const DEFAULT_TTL = 86400; // 24 hours (matches checkLogin session lifetime)

    private static ?string $secret = null;

    /**
     * Derive a stable environment-specific signing key from in-memory app config
     * without modifying config.php or hardcoding any static secret.
     */
    public static function initFromConfig(array $config = []): void
    {
        $envSecret = getenv('ERP_JWT_SECRET');
        if (is_string($envSecret) && strlen($envSecret) >= 16) {
            self::$secret = hash('sha256', $envSecret, true);
            return;
        }

        $rootPath = realpath(dirname(__DIR__, 2)) ?: dirname(__DIR__, 2);
        $material = json_encode($config) . '|' . $rootPath . '|TPHL_ERP_JWT_HS256_V1';
        self::$secret = hash('sha256', $material, true);
    }

    private static function getSecret(): string
    {
        if (self::$secret === null) {
            $rootPath = realpath(dirname(__DIR__, 2)) ?: dirname(__DIR__, 2);
            $configFile = $rootPath . '/app/config/config.php';
            $cfg = is_file($configFile) ? (array) (require $configFile) : [];
            self::initFromConfig($cfg);
        }
        return self::$secret;
    }

    private static function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private static function base64UrlDecode(string $data): string
    {
        $remainder = strlen($data) % 4;
        if ($remainder !== 0) {
            $data .= str_repeat('=', 4 - $remainder);
        }
        $decoded = base64_decode(strtr($data, '-_', '+/'), true);
        return $decoded === false ? '' : $decoded;
    }

    /**
     * Sign a payload as an HS256 JWT string.
     */
    public static function sign(array $payload, int $ttlSeconds = self::DEFAULT_TTL): string
    {
        $now = time();
        $header = ['alg' => 'HS256', 'typ' => 'JWT'];

        $claims = array_merge($payload, [
            'iat' => $now,
            'exp' => $now + max(60, $ttlSeconds),
        ]);

        $encodedHeader  = self::base64UrlEncode(json_encode($header, JSON_UNESCAPED_SLASHES));
        $encodedPayload = self::base64UrlEncode(json_encode($claims, JSON_UNESCAPED_SLASHES));
        $signingInput   = $encodedHeader . '.' . $encodedPayload;
        $signature      = hash_hmac('sha256', $signingInput, self::getSecret(), true);

        return $signingInput . '.' . self::base64UrlEncode($signature);
    }

    /**
     * Verify an HS256 JWT string and return decoded payload or null on failure.
     */
    public static function verify(?string $token): ?array
    {
        if (!is_string($token) || $token === '') {
            return null;
        }

        $parts = explode('.', trim($token));
        if (count($parts) !== 3) {
            return null;
        }

        [$encodedHeader, $encodedPayload, $encodedSig] = $parts;

        $headerJson = self::base64UrlDecode($encodedHeader);
        $header = json_decode($headerJson, true);
        if (!is_array($header) || ($header['alg'] ?? '') !== 'HS256') {
            return null;
        }

        $expectedSig = self::base64UrlEncode(
            hash_hmac('sha256', $encodedHeader . '.' . $encodedPayload, self::getSecret(), true)
        );
        if (!hash_equals($expectedSig, $encodedSig)) {
            return null;
        }

        $payloadJson = self::base64UrlDecode($encodedPayload);
        $payload = json_decode($payloadJson, true);
        if (!is_array($payload)) {
            return null;
        }

        if (!isset($payload['exp']) || (int) $payload['exp'] < time()) {
            return null;
        }

        if (empty($payload['sub']) || (int) $payload['sub'] <= 0) {
            return null;
        }

        return $payload;
    }

    /**
     * Extract Authorization: Bearer <token> header if sent on the request.
     */
    public static function extractBearerHeader(): ?string
    {
        $authHeader = $_SERVER['HTTP_AUTHORIZATION']
            ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION']
            ?? '';

        if ($authHeader === '' && function_exists('apache_request_headers')) {
            $headers = @apache_request_headers();
            if (is_array($headers)) {
                foreach ($headers as $k => $v) {
                    if (strtolower((string) $k) === 'authorization') {
                        $authHeader = (string) $v;
                        break;
                    }
                }
            }
        }

        if ($authHeader !== '' && preg_match('/^\s*Bearer\s+(\S+)\s*$/i', $authHeader, $m)) {
            return $m[1];
        }

        return null;
    }

    /**
     * Extract token in priority order: Bearer header -> HttpOnly cookie -> session.
     */
    public static function extractFromRequest(): ?string
    {
        $bearer = self::extractBearerHeader();
        if ($bearer !== null) {
            return $bearer;
        }

        if (!empty($_COOKIE[self::COOKIE_NAME]) && is_string($_COOKIE[self::COOKIE_NAME])) {
            return $_COOKIE[self::COOKIE_NAME];
        }

        if (!empty($_SESSION['auth_token']) && is_string($_SESSION['auth_token'])) {
            return $_SESSION['auth_token'];
        }

        return null;
    }

    /**
     * Issue a signed JWT for the given session user array and store in HttpOnly cookie + session.
     */
    public static function issueForSessionUser(array $user, int $permVersion = 1, int $ttlSeconds = self::DEFAULT_TTL): string
    {
        $payload = [
            'sub'               => (int) ($user['id'] ?? 0),
            'role_id'           => (int) ($user['role_id'] ?? 0),
            'primary_role_id'   => (int) ($user['primary_role_id'] ?? ($user['role_id'] ?? 0)),
            'secondary_role_id' => !empty($user['secondary_role_id']) ? (int) $user['secondary_role_id'] : null,
            'dept_id'           => !empty($user['department_id']) ? (int) $user['department_id'] : null,
            'pv'                => $permVersion,
        ];

        $token = self::sign($payload, $ttlSeconds);

        if (session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION['auth_token'] = $token;
            $_SESSION['rbac_perm_version'] = $permVersion;
        }

        self::setAuthCookie($token, time() + $ttlSeconds);

        return $token;
    }

    /**
     * Set HttpOnly cookie carrying the signed JWT for normal browser page navigation.
     */
    public static function setAuthCookie(string $token, int $expiresAt): void
    {
        if (headers_sent()) {
            return;
        }

        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443)
            || (strtolower($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

        $cookiePath = !empty($GLOBALS['base_url']) ? rtrim((string) $GLOBALS['base_url'], '/') . '/' : '/';

        setcookie(self::COOKIE_NAME, $token, [
            'expires'  => $expiresAt,
            'path'     => $cookiePath,
            'secure'   => $isHttps,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        $_COOKIE[self::COOKIE_NAME] = $token;
    }

    /**
     * Clear auth cookie and session token on logout or forced invalidation.
     */
    public static function clearCookie(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            unset($_SESSION['auth_token'], $_SESSION['rbac_perm_version']);
        }
        unset($_COOKIE[self::COOKIE_NAME]);

        if (headers_sent()) {
            return;
        }

        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443)
            || (strtolower($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

        $cookiePath = !empty($GLOBALS['base_url']) ? rtrim((string) $GLOBALS['base_url'], '/') . '/' : '/';

        setcookie(self::COOKIE_NAME, '', [
            'expires'  => time() - 3600,
            'path'     => $cookiePath,
            'secure'   => $isHttps,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }
}
