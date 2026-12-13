<?php

namespace Ai;

require_once dirname(__DIR__, 2) . '/ai/PropertyAiBrain.php';

use Controller;
use ai\PropertyAiBrain;

/**
 * PropertyChatController
 *
 * Public REST API endpoint for Website and Mobile App Property AI Assistant.
 * Endpoint: POST /api/property-ai-chat
 */
class PropertyChatController extends Controller
{
    protected $db;

    public function __construct($db = null)
    {
        if ($db instanceof \mysqli) {
            $this->db = $db;
        } elseif (!empty($GLOBALS['db']) && $GLOBALS['db'] instanceof \mysqli) {
            $this->db = $GLOBALS['db'];
        }
    }

    /**
     * POST /api/property-ai-chat
     */
    public function handleMessage(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: POST, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With, X-Api-Key, Accept');

        $method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
        if ($method === 'OPTIONS') {
            http_response_code(204);
            return;
        }

        if ($method !== 'POST') {
            http_response_code(405);
            echo json_encode([
                'success' => false,
                'message' => 'Method not allowed. Send a POST request with JSON body: {"message": "..."}',
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            return;
        }

        // Parse JSON body (fallback to $_POST for form-encoded clients)
        $rawBody = file_get_contents('php://input');
        $input   = json_decode((string) $rawBody, true);
        if (!is_array($input)) {
            $input = $_POST;
        }

        $message         = trim((string) ($input['message'] ?? ''));
        $sessionId       = isset($input['session_id']) ? (string) $input['session_id'] : null;
        $clearHistory    = !empty($input['clear_history']);
        $externalHistory = (isset($input['history']) && is_array($input['history'])) ? $input['history'] : null;
        $language        = strtolower(trim((string) ($input['language'] ?? 'auto')));
        if (!in_array($language, ['auto', 'bn', 'en'], true)) {
            $language = 'auto';
        }

        if (!$this->db instanceof \mysqli) {
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'message' => 'Database connection is unavailable.',
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            return;
        }

        // Handle clear history request
        if ($clearHistory || $message === 'clear_session_history_request') {
            $clearedId = PropertyAiBrain::clearSession($sessionId);
            echo json_encode([
                'success'    => true,
                'session_id' => $clearedId,
                'reply'      => $language === 'en' ? 'Chat history cleared.' : 'চ্যাট হিস্টোরি ক্লিয়ার করা হয়েছে।',
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            return;
        }

        // Handle initial greeting / bootstrap payload
        if ($message === 'init') {
            $welcome = PropertyAiBrain::getWelcomePayload($this->db, $sessionId, $language);
            echo json_encode($welcome, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            return;
        }

        // Validate message
        if ($message === '') {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => $language === 'en' ? 'Message cannot be empty.' : 'বার্তাটি খালি! অনুগ্রহ করে কিছু লিখুন।',
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            return;
        }

        if (mb_strlen($message) > 1000) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => $language === 'en' ? 'Message is too long (max 1000 characters).' : 'বার্তাটি অনেক বড় (সর্বোচ্চ ১০০০ অক্ষর)। অনুগ্রহ করে সংক্ষেপে লিখুন।',
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            return;
        }

        // Public API IP rate limit
        $clientIp = $this->resolveClientIp();
        if (!PropertyAiBrain::checkRateLimit($clientIp)) {
            $contact = PropertyAiBrain::getOfficialContact($this->db);
            $booking = PropertyAiBrain::getBookingUrls('book_consultation');
            http_response_code(429);
            echo json_encode(PropertyAiBrain::buildResponse(
                false,
                PropertyAiBrain::resolveSessionId($sessionId),
                $language === 'en'
                    ? "Too many requests. Please wait a minute or call our agent directly at {$contact['phone']}."
                    : "অনেকগুলো রিকোয়েস্ট পাঠানো হয়েছে। অনুগ্রহ করে ১ মিনিট পর আবার চেষ্টা করুন অথবা সরাসরি কল করুন: {$contact['phone']}",
                false,
                'contact_agent',
                false,
                'rate_limited',
                $contact,
                $booking,
                ['projects' => [], 'flats' => []]
            ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            return;
        }

        // Process query with real-time DB tools & Gemini
        $response = PropertyAiBrain::handleMessage($message, $this->db, $sessionId, $externalHistory, $language);

        echo json_encode($response, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    private function resolveClientIp(): string
    {
        if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            $parts = explode(',', (string) $_SERVER['HTTP_X_FORWARDED_FOR']);
            $ip    = trim($parts[0]);
            if ($ip !== '') {
                return $ip;
            }
        }
        return (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
    }
}
