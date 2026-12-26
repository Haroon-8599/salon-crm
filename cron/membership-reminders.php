<?php
declare(strict_types=1);

/**
 * Cron Job: Membership Expiry Reminders (Run daily on Hostinger hPanel)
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

// Auto-expire past memberships
$db->execute("UPDATE customer_memberships SET status = 'expired' WHERE status = 'active' AND end_date < CURDATE()");

$expiring = $db->fetchAll(
    "SELECT cm.id, cm.salon_id, cm.end_date, c.id AS customer_id, c.full_name, c.phone, mp.name AS plan_name
     FROM customer_memberships cm
     INNER JOIN customers c ON c.id = cm.customer_id
     INNER JOIN membership_plans mp ON mp.id = cm.plan_id
     WHERE cm.status = 'active' AND cm.end_date = DATE_ADD(CURDATE(), INTERVAL 7 DAY)"
);

$count = 0;
foreach ($expiring as $m) {
    $msg = "Hi {$m['full_name']}, your {$m['plan_name']} membership expires in 7 days (" . format_date($m['end_date']) . "). Renew at reception to continue enjoying member benefits!";
    $res = $notif->dispatch(
        (int) $m['salon_id'],
        (int) $m['customer_id'],
        'membership_expiry_reminder',
        'whatsapp',
        $m['phone'],
        $msg,
        'mem-exp-' . $m['id'] . '-' . $m['end_date'],
        true
    );
    if ($res !== 'duplicate_skipped') {
        $count++;
    }
}

echo "Processed {$count} membership expiry reminders.\n";
