<?php
declare(strict_types=1);

/**
 * Cron Job: Upcoming Appointment Reminders (Run every 1-4 hours on Hostinger hPanel)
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

$appointments = $db->fetchAll(
    "SELECT a.id, a.salon_id, a.booking_ref, a.appointment_date, a.start_time,
            c.id AS customer_id, c.full_name, c.phone, s.name AS salon_name
     FROM appointments a
     INNER JOIN customers c ON c.id = a.customer_id
     INNER JOIN salons s ON s.id = a.salon_id
     WHERE a.appointment_date = DATE_ADD(CURDATE(), INTERVAL 1 DAY)
       AND a.status IN ('booked','confirmed')"
);

$count = 0;
foreach ($appointments as $ap) {
    $msg = sprintf(
        "Reminder: %s, your appointment (%s) at %s is tomorrow at %s.",
        $ap['full_name'],
        $ap['booking_ref'],
        $ap['salon_name'],
        format_time($ap['start_time'])
    );
    $res = $notif->dispatch(
        (int) $ap['salon_id'],
        (int) $ap['customer_id'],
        'appointment_reminder',
        'whatsapp',
        $ap['phone'],
        $msg,
        'appt-rem-' . $ap['id'] . '-' . $ap['appointment_date'],
        false
    );
    if ($res !== 'duplicate_skipped') {
        $count++;
    }
}

echo "Processed {$count} appointment reminders.\n";
