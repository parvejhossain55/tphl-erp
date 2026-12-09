<?php

/**
 * WACloud WhatsApp Messaging Service
 *
 * Integrates with https://pro.wacloud.app/api using native PHP cURL (zero external dependencies).
 * Supports Bangladeshi & international E.164 phone normalization, dry-run testing mode,
 * device connection checks, and HTTP 429 Retry-After handling.
 */
class WaCloudService
{
    protected string $baseUrl;
    protected string $apiKey;
    protected string $instanceId;
    protected bool $globalTestingMode;
    protected int $timeout;
    protected bool $verifySsl;

    public function __construct(?array $overrideConfig = null)
    {
        $cfgFile = dirname(__DIR__) . '/config/wacloud.php';
        $cfg = is_file($cfgFile) ? (require $cfgFile) : [];
        if (is_array($overrideConfig)) {
            $cfg = array_merge($cfg, $overrideConfig);
        }

        $this->baseUrl           = rtrim((string)($cfg['base_url'] ?? 'https://pro.wacloud.app/api'), '/');
        $this->apiKey            = trim((string)($cfg['api_key'] ?? ''));
        $this->instanceId        = trim((string)($cfg['instance_id'] ?? ''));
        $this->globalTestingMode = !empty($cfg['testing_mode']);
        $this->timeout           = max(5, (int)($cfg['timeout'] ?? 30));
        $this->verifySsl         = !empty($cfg['verify_ssl']);
    }

    public function isConfigured(): bool
    {
        return $this->apiKey !== ''
            && $this->apiKey !== 'YOUR_WACLOUD_API_KEY'
            && strpos($this->apiKey, '•') === false
            && $this->instanceId !== '';
    }

    public function isTestingMode(): bool
    {
        return $this->globalTestingMode;
    }

    public function getInstanceId(): string
    {
        return $this->instanceId;
    }

    /**
     * Validate and normalize a phone number for WhatsApp (digits only with country code).
     *
     * Supports:
     * - Bangladeshi numbers: 01XXXXXXXXX, +8801..., 8801..., 008801..., 88001..., 1XXXXXXXXX -> 8801XXXXXXXXX
     * - International numbers: +49..., 0082..., 1813... (10-15 digits without leading 0)
     * - Bangla digits (০-৯), spaces/dashes, and comma/slash-separated multiple numbers.
     */
    public function validateWhatsAppNumber($phone): array
    {
        if (empty($phone) || trim((string)$phone) === '') {
            return [
                'valid'            => false,
                'normalized'       => '',
                'is_international' => false,
                'message'          => 'Client phone number is empty',
            ];
        }

        // Convert Bangla digits (০-৯) to English (0-9)
        $raw = str_replace(
            ['০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯'],
            ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'],
            trim((string)$phone)
        );

        $parts = preg_split('/[,\/;|\r\n]+/', $raw) ?: [$raw];
        $firstCleaned = '';

        foreach ($parts as $part) {
            $trimmedPart = trim($part);
            $hasPlus     = (strpos($trimmedPart, '+') === 0);
            $cleaned     = preg_replace('/[^\d]/', '', $trimmedPart);

            if ($cleaned === '') {
                continue;
            }
            if ($firstCleaned === '') {
                $firstCleaned = $cleaned;
            }

            // 1. Bangladeshi mobile formats -> 8801[3-9]XXXXXXXX (13 digits)
            if (strlen($cleaned) === 15 && substr($cleaned, 0, 5) === '00880' && preg_match('/^008801[3-9]\d{8}$/', $cleaned)) {
                return ['valid' => true, 'normalized' => substr($cleaned, 2), 'is_international' => false, 'message' => 'Valid BD WhatsApp number'];
            }
            if (strlen($cleaned) === 14 && substr($cleaned, 0, 5) === '88001' && preg_match('/^88001[3-9]\d{8}$/', $cleaned)) {
                return ['valid' => true, 'normalized' => '880' . substr($cleaned, 4), 'is_international' => false, 'message' => 'Valid BD WhatsApp number'];
            }
            if (strlen($cleaned) === 13 && preg_match('/^8801[3-9]\d{8}$/', $cleaned)) {
                return ['valid' => true, 'normalized' => $cleaned, 'is_international' => false, 'message' => 'Valid BD WhatsApp number'];
            }
            if (strlen($cleaned) === 11 && preg_match('/^01[3-9]\d{8}$/', $cleaned)) {
                return ['valid' => true, 'normalized' => '88' . $cleaned, 'is_international' => false, 'message' => 'Valid BD WhatsApp number'];
            }
            if (!$hasPlus && strlen($cleaned) === 10 && preg_match('/^1[3-9]\d{8}$/', $cleaned)) {
                return ['valid' => true, 'normalized' => '880' . $cleaned, 'is_international' => false, 'message' => 'Valid BD WhatsApp number'];
            }

            // 2. International E.164 formats (strip leading 00 if present)
            $intl = $cleaned;
            if (substr($intl, 0, 2) === '00') {
                $intl = substr($intl, 2);
            }

            // Reject local numbers starting with 0 (missing country code)
            if ($intl !== '' && $intl[0] !== '0' && strlen($intl) >= 10 && strlen($intl) <= 15) {
                return [
                    'valid'            => true,
                    'normalized'       => $intl,
                    'is_international' => (substr($intl, 0, 3) !== '880'),
                    'message'          => 'Valid international WhatsApp number',
                ];
            }
        }

        return [
            'valid'            => false,
            'normalized'       => $firstCleaned,
            'is_international' => false,
            'message'          => 'Invalid WhatsApp number (use BD 01XXXXXXXXX or international number with country code)',
        ];
    }

    /**
     * Send a WhatsApp message via WACloud POST /send-message
     */
    public function sendMessage(string $phone, string $content, ?string $mediaUrl = null, bool $isTestingMode = false, ?string $instanceId = null): array
    {
        $val = $this->validateWhatsAppNumber($phone);
        $targetInstanceId = ($instanceId !== null && trim($instanceId) !== '') ? trim($instanceId) : $this->instanceId;

        if ($isTestingMode || $this->globalTestingMode) {
            return [
                'success'    => true,
                'testing'    => true,
                'http_code'  => 200,
                'message_id' => null,
                'message'    => 'Skipped WhatsApp dispatch (Testing Mode ON)',
                'response'   => 'Skipped WhatsApp dispatch (Testing Mode ON)',
            ];
        }

        if (!$val['valid']) {
            return [
                'success'    => false,
                'testing'    => false,
                'http_code'  => 0,
                'message_id' => null,
                'message'    => $val['message'],
                'response'   => $val['message'],
            ];
        }

        if (!$this->isConfigured() || $targetInstanceId === '') {
            $err = 'WACloud API key or Instance ID is not configured in app/config/wacloud.php';
            return [
                'success'    => false,
                'testing'    => false,
                'http_code'  => 0,
                'message_id' => null,
                'message'    => $err,
                'response'   => $err,
            ];
        }

        $payload = [
            'instance_id' => $targetInstanceId,
            'recipient'   => $val['normalized'],
            'content'     => $content,
        ];
        if ($mediaUrl !== null && trim($mediaUrl) !== '') {
            $payload['media_url'] = trim($mediaUrl);
        }

        $res      = $this->request('POST', '/send-message', $payload);
        $httpCode = (int)($res['_http_code'] ?? 0);
        $rawBody  = (string)($res['_raw_body'] ?? '');
        $curlErr  = (string)($res['_curl_error'] ?? '');

        if ($curlErr !== '') {
            return [
                'success'     => false,
                'testing'     => false,
                'http_code'   => 0,
                'retry_after' => null,
                'message_id'  => null,
                'message'     => 'cURL Error: ' . $curlErr,
                'response'    => 'cURL Error: ' . $curlErr,
            ];
        }

        $isHttpOk  = ($httpCode >= 200 && $httpCode < 300);
        $bodyFail  = (isset($res['success']) && $res['success'] === false)
            || (isset($res['status']) && in_array(strtolower((string)$res['status']), ['error', 'failed'], true));
        $succeeded = $isHttpOk && !$bodyFail;

        $messageId = $res['message_id']
            ?? ($res['data']['message_id'] ?? ($res['data']['id'] ?? ($res['id'] ?? null)));

        $apiMsg = $res['message']
            ?? ($res['error'] ?? ($succeeded ? 'WhatsApp message sent' : ("WACloud HTTP {$httpCode}")));

        return [
            'success'     => $succeeded,
            'testing'     => false,
            'http_code'   => $httpCode,
            'retry_after' => $res['_retry_after'] ?? null,
            'message_id'  => $messageId !== null ? (string)$messageId : null,
            'message'     => (string)$apiMsg,
            'response'    => $rawBody !== '' ? mb_substr($rawBody, 0, 500) : (string)$apiMsg,
        ];
    }

    /**
     * List all WhatsApp devices/connections configured on this WACloud account (GET /devices).
     */
    public function getDevices(): array
    {
        if (!$this->isConfigured()) {
            return [
                'success'         => false,
                'devices'         => [],
                'total_count'     => 0,
                'connected_count' => 0,
                'message'         => 'WACloud API key is not configured in app/config/wacloud.php',
            ];
        }

        $res      = $this->request('GET', '/devices');
        $httpCode = (int)($res['_http_code'] ?? 0);
        $curlErr  = (string)($res['_curl_error'] ?? '');

        if ($curlErr !== '') {
            return [
                'success'         => false,
                'devices'         => [],
                'total_count'     => 0,
                'connected_count' => 0,
                'message'         => 'cURL Error: ' . $curlErr,
            ];
        }

        if ($httpCode < 200 || $httpCode >= 300) {
            return [
                'success'         => false,
                'devices'         => [],
                'total_count'     => 0,
                'connected_count' => 0,
                'message'         => (string)($res['message'] ?? ($res['error'] ?? "WACloud HTTP {$httpCode}")),
            ];
        }

        // Normalize response structure (supports {"data": [...]}, {"devices": [...]}, or flat list [...])
        $rawList = [];
        if (isset($res['devices']) && is_array($res['devices'])) {
            $rawList = $res['devices'];
        } elseif (isset($res['data']) && is_array($res['data'])) {
            $rawList = isset($res['data']['devices']) && is_array($res['data']['devices'])
                ? $res['data']['devices']
                : $res['data'];
        } else {
            foreach ($res as $k => $v) {
                if (is_int($k) && is_array($v)) {
                    $rawList[] = $v;
                }
            }
        }

        $devices = [];
        $connectedCount = 0;
        foreach ($rawList as $item) {
            if (!is_array($item)) {
                continue;
            }
            $instId = trim((string)($item['instance_id'] ?? ($item['instanceId'] ?? ($item['id'] ?? ''))));
            if ($instId === '') {
                continue;
            }
            $phone  = trim((string)($item['phone'] ?? ($item['phone_number'] ?? ($item['number'] ?? ''))));
            $name   = trim((string)($item['name'] ?? ($item['device_name'] ?? ($item['label'] ?? ''))));
            $status = strtolower(trim((string)($item['status'] ?? ($item['connection_status'] ?? 'unknown'))));
            $isConn = ($status === 'connected' || $status === 'online' || $status === 'ready' || !empty($item['connected']));
            if ($isConn) {
                $connectedCount++;
            }
            $devices[] = [
                'instance_id' => $instId,
                'phone'       => $phone,
                'name'        => $name,
                'status'      => $status,
                'connected'   => $isConn,
            ];
        }

        return [
            'success'         => true,
            'devices'         => $devices,
            'total_count'     => count($devices),
            'connected_count' => $connectedCount,
            'message'         => 'Loaded ' . count($devices) . ' device(s)',
        ];
    }

    /**
     * Check connected status of the configured WhatsApp device/instance.
     */
    public function getDeviceStatus(): array
    {
        if (!$this->isConfigured()) {
            return [
                'success'   => false,
                'connected' => false,
                'status'    => 'not_configured',
                'message'   => 'WACloud API key is not configured.',
            ];
        }

        $res      = $this->request('GET', '/device-status/' . rawurlencode($this->instanceId));
        $httpCode = (int)($res['_http_code'] ?? 0);
        $status   = strtolower((string)($res['status'] ?? ($res['data']['status'] ?? 'unknown')));
        $connected = ($httpCode >= 200 && $httpCode < 300)
            && ($status === 'connected' || !empty($res['connected']) || !empty($res['data']['connected']));

        return [
            'success'   => ($httpCode >= 200 && $httpCode < 300),
            'connected' => $connected,
            'status'    => $status,
            'http_code' => $httpCode,
            'message'   => (string)($res['message'] ?? ($connected ? 'Device connected' : "Device status: {$status}")),
        ];
    }

    /**
     * Low-level cURL helper for WACloud API.
     */
    protected function request(string $method, string $endpoint, array $data = []): array
    {
        $retryAfter = null;
        $ch = curl_init($this->baseUrl . $endpoint);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => $this->timeout,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_SSL_VERIFYPEER => $this->verifySsl,
            CURLOPT_SSL_VERIFYHOST => $this->verifySsl ? 2 : 0,
            CURLOPT_HTTPHEADER     => [
                'API-Key: ' . $this->apiKey,
                'Content-Type: application/json',
                'Accept: application/json',
            ],
            CURLOPT_HEADERFUNCTION => function ($curl, $header) use (&$retryAfter) {
                $len = strlen($header);
                if (stripos($header, 'Retry-After:') === 0) {
                    $val = trim(substr($header, 12));
                    if (is_numeric($val)) {
                        $retryAfter = (int)$val;
                    }
                }
                return $len;
            },
        ]);

        if (strtoupper($method) === 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data, JSON_UNESCAPED_UNICODE));
        }

        $rawBody   = curl_exec($ch);
        $curlError = curl_error($ch);
        $httpCode  = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $decoded = is_string($rawBody) ? json_decode($rawBody, true) : null;
        $result  = is_array($decoded) ? $decoded : [];
        $result['_http_code']   = $httpCode;
        $result['_raw_body']    = is_string($rawBody) ? $rawBody : '';
        $result['_curl_error']  = $curlError;
        $result['_retry_after'] = $retryAfter;

        return $result;
    }
}
