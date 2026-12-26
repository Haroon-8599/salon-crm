<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Request;
use App\Helpers\Branding;
use App\Services\NotificationService;

class MarketingController extends Controller
{
    public function index(Request $request): void
    {
        $salonId = $this->salonId();

        $campaigns = $this->db()->fetchAll(
            "SELECT * FROM marketing_campaigns WHERE salon_id = ? ORDER BY created_at DESC LIMIT 30",
            [$salonId]
        );
        $templates = $this->db()->fetchAll(
            "SELECT * FROM message_templates WHERE salon_id = ? AND is_active = 1 ORDER BY name ASC",
            [$salonId]
        );
        $logs = $this->db()->fetchAll(
            "SELECT nl.*, c.full_name AS customer_name
             FROM notification_logs nl
             LEFT JOIN customers c ON c.id = nl.customer_id
             WHERE nl.salon_id = ? ORDER BY nl.sent_at DESC LIMIT 40",
            [$salonId]
        );

        // Quick manual WhatsApp triggers (Birthdays this month, Expiring memberships, Revisit reminders)
        $birthdays = $this->db()->fetchAll(
            "SELECT id, full_name, phone, date_of_birth FROM customers
             WHERE salon_id = ? AND status = 'active' AND MONTH(date_of_birth) = MONTH(CURDATE()) LIMIT 10",
            [$salonId]
        );
        $expiring = $this->db()->fetchAll(
            "SELECT cm.end_date, c.full_name, c.phone, mp.name AS plan_name
             FROM customer_memberships cm
             INNER JOIN customers c ON c.id = cm.customer_id
             INNER JOIN membership_plans mp ON mp.id = cm.plan_id
             WHERE cm.salon_id = ? AND cm.status = 'active' AND cm.end_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 15 DAY)
             LIMIT 10",
            [$salonId]
        );

        $brand = Branding::current();
        $isLiveWa = !empty($brand['whatsapp_api_enabled']) && !empty(env('WHATSAPP_ACCESS_TOKEN', ''));
        $isLiveSms = !empty($brand['sms_api_enabled']) && !empty(env('SMS_API_KEY', ''));

        $this->view('admin/marketing/index', [
            'title'       => 'Marketing & Notifications',
            'breadcrumbs' => [['label' => 'Admin', 'url' => '/admin/dashboard'], ['label' => 'Marketing']],
            'campaigns'   => $campaigns,
            'templates'   => $templates,
            'logs'        => $logs,
            'birthdays'   => $birthdays,
            'expiring'    => $expiring,
            'isLiveWa'    => $isLiveWa,
            'isLiveSms'   => $isLiveSms,
        ]);
    }

    public function storeCampaign(Request $request): void
    {
        $salonId = $this->salonId();
        $name = trim((string) $request->input('name', ''));
        $body = trim((string) $request->input('message_body', ''));
        $segment = (string) $request->input('target_segment', 'all');
        $channel = (string) $request->input('channel', 'whatsapp');
        $actionMode = (string) $request->input('send_mode', 'send_now');
        $scheduledAt = $request->input('scheduled_at') ?: null;

        if ($name === '' || $body === '') {
            $this->flash('error', 'Campaign name and message content are required.');
            $this->redirect('/admin/marketing');
        }

        $status = $actionMode === 'schedule' && $scheduledAt ? 'scheduled' : 'completed';

        $this->db()->transaction(function ($db) use ($salonId, $name, $body, $segment, $channel, $status, $scheduledAt, $request) {
            $db->execute(
                "INSERT INTO marketing_campaigns (salon_id, name, campaign_type, message_body, target_segment, channel, scheduled_at, sent_at, status, created_by)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
                [
                    $salonId,
                    $name,
                    $request->input('campaign_type', 'promotional'),
                    $body,
                    $segment,
                    $channel,
                    $scheduledAt,
                    $status === 'completed' ? date('Y-m-d H:i:s') : null,
                    $status,
                    (int) $this->authUser()['id'],
                ]
            );
            $campId = $db->lastInsertId();

            // Resolve recipients
            $sql = "SELECT id, full_name, phone, email FROM customers WHERE salon_id = ? AND status = 'active'";
            $params = [$salonId];
            if (in_array($segment, ['new', 'regular', 'vip', 'inactive'], true)) {
                $sql .= " AND segment = ?";
                $params[] = $segment;
            } elseif ($segment === 'birthday_month') {
                $sql .= " AND MONTH(date_of_birth) = MONTH(CURDATE())";
            }
            $recipients = $db->fetchAll($sql, $params);

            $notifSvc = new NotificationService();
            $delivered = 0;

            foreach ($recipients as $cust) {
                $dest = $channel === 'email' ? ($cust['email'] ?: '') : $cust['phone'];
                if ($dest === '') {
                    continue;
                }
                $msg = str_replace('{{name}}', $cust['full_name'], $body);

                if ($status === 'completed') {
                    $resStatus = $notifSvc->dispatch($salonId, (int) $cust['id'], 'campaign_' . $campId, $channel, $dest, $msg, "camp-{$campId}-{$cust['id']}", true);
                    $recStatus = $resStatus === 'skipped_no_consent' ? 'skipped_no_consent' : ($resStatus === 'simulated' ? 'simulated' : 'sent');
                    if (in_array($recStatus, ['sent', 'simulated'], true)) {
                        $delivered++;
                    }
                    $db->execute(
                        "INSERT IGNORE INTO campaign_recipients (salon_id, campaign_id, customer_id, destination, status, sent_at) VALUES (?, ?, ?, ?, ?, NOW())",
                        [$salonId, $campId, (int) $cust['id'], $dest, $recStatus]
                    );
                } else {
                    $db->execute(
                        "INSERT IGNORE INTO campaign_recipients (salon_id, campaign_id, customer_id, destination, status) VALUES (?, ?, ?, ?, 'pending')",
                        [$salonId, $campId, (int) $cust['id'], $dest]
                    );
                }
            }

            $db->execute(
                "UPDATE marketing_campaigns SET recipient_count = ?, delivered_count = ? WHERE id = ?",
                [count($recipients), $delivered, $campId]
            );
        });

        $this->flash('success', $status === 'scheduled' ? 'Campaign scheduled for cron delivery.' : 'Campaign processed (respecting customer consents).');
        $this->redirect('/admin/marketing');
    }

    public function storeTemplate(Request $request): void
    {
        $salonId = $this->salonId();
        $name = trim((string) $request->input('name', ''));
        $body = trim((string) $request->input('body', ''));
        if ($name === '' || $body === '') {
            $this->redirect('/admin/marketing');
        }

        $this->db()->execute(
            "INSERT INTO message_templates (salon_id, code, name, channel, body, is_active) VALUES (?, ?, ?, ?, ?, 1)
             ON DUPLICATE KEY UPDATE body = VALUES(body)",
            [$salonId, str_slug($name), $name, $request->input('channel', 'whatsapp'), $body]
        );
        $this->flash('success', 'Message template saved.');
        $this->redirect('/admin/marketing');
    }
}
