<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e(($title ?? 'Print Document') . ' — ' . ($brand['brand_name'] ?? 'Salon CRM')) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <?php $isThermal = ($format ?? 'a4') === 'thermal'; ?>
    <style>
        body { font-family: 'Inter', -apple-system, sans-serif; color: #1E293B; background: #F1F5F9; }
        .print-sheet {
            max-width: <?= $isThermal ? '340px' : '860px' ?>;
            margin: 24px auto;
            background: #fff;
            padding: <?= $isThermal ? '18px' : '36px' ?>;
            border-radius: 12px;
            box-shadow: 0 4px 16px rgba(0,0,0,0.06);
            <?= $isThermal ? 'font-size: 12px; font-family: ui-monospace, SFMono-Regular, Menlo, monospace;' : '' ?>
        }
        @media print {
            <?= $isThermal ? '@page { size: 80mm auto; margin: 4mm; }' : '@page { size: A4; margin: 12mm; }' ?>
            body { background: #fff; }
            .print-sheet { margin: 0; padding: 0; box-shadow: none; max-width: 100%; }
            .no-print { display: none !important; }
        }
    </style>
</head>
<body>
<div class="container py-3 no-print text-center d-flex justify-content-center gap-2 flex-wrap">
    <button onclick="window.print()" class="btn btn-primary btn-sm px-4">Print / Save PDF</button>
    <?php if (isset($invoice['id'])): ?>
        <?php $basePrint = strpos($_SERVER['REQUEST_URI'] ?? '', '/customer/') !== false ? '/customer/invoices/' . $invoice['id'] : '/receptionist/invoices/' . $invoice['id']; ?>
        <a href="<?= e(base_url($basePrint . ($isThermal ? '?print=1' : '?print=1&format=thermal'))) ?>" class="btn btn-outline-primary btn-sm">
            <?= $isThermal ? 'Switch to A4 Invoice' : 'Switch to 80mm Thermal Receipt' ?>
        </a>
        <a href="<?= e(base_url($basePrint . '/pdf')) ?>" class="btn btn-outline-dark btn-sm">Download PDF</a>
    <?php endif; ?>
    <button onclick="window.close()" class="btn btn-light border btn-sm">Close</button>
</div>
<div class="print-sheet">
    <?= $content ?>
</div>
</body>
</html>
