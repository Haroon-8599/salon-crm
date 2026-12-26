<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Request;

class ExpenseController extends Controller
{
    public function index(Request $request): void
    {
        $salonId = $this->salonId();
        $expenses = $this->db()->fetchAll(
            "SELECT e.*, u.full_name AS recorded_by_name
             FROM expenses e
             LEFT JOIN users u ON u.id = e.recorded_by
             WHERE e.salon_id = ? ORDER BY e.expense_date DESC, e.id DESC LIMIT 100",
            [$salonId]
        );

        $monthlyTotal = (float) $this->db()->fetchColumn(
            "SELECT COALESCE(SUM(amount), 0) FROM expenses WHERE salon_id = ? AND DATE_FORMAT(expense_date, '%Y-%m') = DATE_FORMAT(CURDATE(), '%Y-%m')",
            [$salonId]
        );

        $this->view('admin/expenses/index', [
            'title'        => 'Business Expenses',
            'breadcrumbs'  => [['label' => 'Admin', 'url' => '/admin/dashboard'], ['label' => 'Expenses']],
            'expenses'     => $expenses,
            'monthlyTotal' => $monthlyTotal,
        ]);
    }

    public function store(Request $request): void
    {
        $salonId = $this->salonId();
        $title = trim((string) $request->input('title', ''));
        $amount = (float) $request->input('amount', 0);
        if ($title === '' || $amount <= 0) {
            $this->flash('error', 'Expense title and positive amount are required.');
            $this->redirect('/admin/expenses');
        }

        $this->db()->execute(
            "INSERT INTO expenses (salon_id, category, title, amount, expense_date, payment_method, vendor_name, notes, recorded_by)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)",
            [
                $salonId,
                $request->input('category', 'General'),
                $title,
                $amount,
                $request->input('expense_date') ?: date('Y-m-d'),
                $request->input('payment_method', 'cash'),
                $request->input('vendor_name') ?: null,
                $request->input('notes') ?: null,
                (int) $this->authUser()['id'],
            ]
        );

        $this->flash('success', 'Expense recorded.');
        $this->redirect('/admin/expenses');
    }
}
