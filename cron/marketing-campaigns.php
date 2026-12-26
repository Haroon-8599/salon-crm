<?php
declare(strict_types=1);

/**
 * Cron Job: Scheduled Marketing Campaigns & Revisit Reminders (Run every 15-30 mins)
 */
define('BASE_PATH', dirname(__DIR__));
require_once BASE_PATH . '/app/Core/Env.php';
require_once BASE_PATH . '/app/Core/Database.php';
require_once BASE_PATH . '/app/Helpers/functions.php';
require_once BASE_PATH . '/app/Services/NotificationService.php';

App\Core\Env::load(BASE_PATH . '/.env');

if (PHP_SAPI !== 'cli') {
    $secret = (string) env('CRON_SECRET', '');
    if ($secret === '' || !hash_equals($secret, (string) ($_GET['token'] ?? ''))) {
        http_response_code(403);
        exit('Forbidden');
    }
}

$db = App\Core\Database::getInstance();
$notif = new App\Services\NotificationService();

$due = $db->fetchAll(
    "SELECT * FROM marketing_campaigns WHERE status = 'scheduled' AND scheduled_at <= NOW()"
);

$processed = 0;
foreach ($due as $camp) {
    $campId = (int) $camp['id'];
    $salonId = (int) $camp['salon_id'];
    $db->execute("UPDATE marketing_campaigns SET status = 'processing' WHERE id = ?", [$campId]);

    $recipients = $db->fetchAll(
        "SELECT cr.*, c.full_name FROM campaign_recipients cr
         INNER JOIN customers c ON c.id = cr.customer_id
         WHERE cr.campaign_id = ? AND cr.status = 'pending'",
        [$campId]
    );

    $delivered = 0;
    foreach ($recipients as $rec) {
        $msg = str_replace('{{name}}', $rec['full_name'], $camp['message_body']);
        $resStatus = $notif->dispatch($salonId, (int) $rec['customer_id'], 'campaign_' . $campId, $camp['channel'], $rec['destination'], $msg, "camp-{$campId}-{$rec['customer_id']}", true);
        $recStatus = $resStatus === 'skipped_no_consent' ? 'skipped_no_consent' : ($resStatus === 'simulated' ? 'simulated' : 'sent');
        if (in_array($recStatus, ['sent', 'simulated'], true)) {
            $delivered++;
        }
        $db->execute("UPDATE campaign_recipients SET status = ?, sent_at = NOW() WHERE id = ?", [$recStatus, (int) $rec['id']]);
    }

    $db->execute(
        "UPDATE marketing_campaigns SET status = 'completed', sent_at = NOW(), delivered_count = delivered_count + ? WHERE id = ?",
        [$delivered, $campId]
    );
    $processed++;
}

echo "Processed {$processed} scheduled marketing campaigns.\n";
