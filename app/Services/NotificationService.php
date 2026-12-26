<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

class NotificationService
{
    private Database $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    public function hasConsent(int $salonId, int $customerId, string $channel): bool
    {
        $map = [
            'whatsapp' => 'marketing_whatsapp',
            'sms'      => 'marketing_sms',
            'email'    => 'marketing_email',
        ];
        if (!isset($map[$channel])) {
            return true;
        }
        $granted = $this->db->fetchColumn(
            "SELECT is_granted FROM customer_consents WHERE salon_id = ? AND customer_id = ? AND consent_type = ?",
            [$salonId, $customerId, $map[$channel]]
        );
        return (int) $granted === 1;
    }

    public function dispatch(
        int $salonId,
        ?int $customerId,
        string $eventType,
        string $channel,
        string $recipient,
        string $messageBody,
        ?string $dedupKey = null,
        bool $isMarketing = false
    ): string {
        if ($dedupKey) {
            $exists = $this->db->fetchColumn(
                "SELECT id FROM notification_logs WHERE salon_id = ? AND dedup_key = ?",
                [$salonId, $dedupKey]
            );
            if ($exists) {
                return 'duplicate_skipped';
            }
        }

        if ($isMarketing && $customerId !== null && !$this->hasConsent($salonId, $customerId, $channel)) {
            $this->db->execute(
                "INSERT INTO notification_logs (salon_id, customer_id, event_type, dedup_key, channel, recipient, message_body, delivery_mode, status, provider_response)
                 VALUES (?, ?, ?, ?, ?, ?, ?, 'simulation', 'skipped', 'Customer marketing consent not granted')",
                [$salonId, $customerId, $eventType, $dedupKey, $channel, $recipient, $messageBody]
            );
            return 'skipped_no_consent';
        }

        $settings = $this->db->fetch("SELECT whatsapp_api_enabled, sms_api_enabled FROM salon_settings WHERE salon_id = ?", [$salonId]);
        $config = require BASE_PATH . '/config/app.php';
        $msgCfg = $config['messaging'];

        $mode = 'simulation';
        $status = 'simulated';
        $response = 'Simulated delivery (configure provider credentials in .env & Settings for live delivery)';

        if ($channel === 'whatsapp' && !empty($settings['whatsapp_api_enabled']) && !empty($msgCfg['whatsapp_access_token']) && !empty($msgCfg['whatsapp_phone_number_id'])) {
            $mode = 'live';
            $status = 'queued';
            $response = 'WhatsApp Cloud API configured';
        } elseif ($channel === 'sms' && !empty($settings['sms_api_enabled']) && !empty($msgCfg['sms_api_key'])) {
            $mode = 'live';
            $status = 'queued';
            $response = 'SMS gateway configured';
        }

        $this->db->execute(
            "INSERT INTO notification_logs (salon_id, customer_id, event_type, dedup_key, channel, recipient, message_body, delivery_mode, status, provider_response)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
            [$salonId, $customerId, $eventType, $dedupKey, $channel, $recipient, $messageBody, $mode, $status, $response]
        );

        return $status;
    }

    public static function whatsappClickToChatUrl(string $phone, string $message): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';
        if (strlen($digits) === 10) {
            $digits = '91' . $digits;
        }
        return 'https://wa.me/' . $digits . '?text=' . rawurlencode($message);
    }
}
