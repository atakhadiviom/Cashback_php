<div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-4">
    <div>
        <div class="text-muted small mb-1">نمای کلی سیستم</div>
        <h2 class="h3 fw-bold mb-0">داشبورد مدیریتی</h2>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        <a class="btn btn-primary" href="<?= e(url('/customers/create')) ?>"><i class="bi bi-person-plus"></i> افزودن مشتری</a>
        <a class="btn btn-outline-primary" href="<?= e(url('/purchases/create')) ?>"><i class="bi bi-receipt"></i> ثبت خرید</a>
        <a class="btn btn-outline-secondary" href="<?= e(url('/guide')) ?>"><i class="bi bi-mortarboard"></i> آموزش و مثال‌ها</a>
    </div>
</div>
<?php $followupDue = $followupDue ?? ['today' => 0, 'overdue' => 0]; ?>
<?php if (($followupDue['today'] ?? 0) > 0): ?>
<div class="alert alert-danger d-flex justify-content-between align-items-center flex-wrap gap-2">
    <div>
        <i class="bi bi-telephone-outbound"></i>
        <strong>امروز <?= e((string) $followupDue['today']) ?> پیگیری فروش باید انجام دهی.</strong>
        <?php if (($followupDue['overdue'] ?? 0) > 0): ?>
            <span class="small">(<?= e((string) $followupDue['overdue']) ?> مورد هم از روزهای قبل عقب افتاده)</span>
        <?php endif; ?>
    </div>
    <div class="d-flex gap-2">
        <a class="btn btn-sm btn-danger" href="<?= e(url('/followups?due=today')) ?>">پیگیری‌های امروز</a>
        <?php if (($followupDue['overdue'] ?? 0) > 0): ?>
            <a class="btn btn-sm btn-outline-danger" href="<?= e(url('/followups?due=overdue')) ?>">عقب‌افتاده‌ها</a>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>
<?php if (!empty($managerNotes)): ?>
<div class="card border-warning mb-3">
    <div class="card-header bg-white fw-bold d-flex justify-content-between align-items-center flex-wrap gap-2">
        <span><i class="bi bi-bell text-warning"></i> یادداشت‌های مدیر / سرپرست</span>
        <a class="small" href="<?= e(url('/followups/notes')) ?>">همهٔ یادداشت‌ها ←</a>
    </div>
    <div class="list-group list-group-flush">
        <?php foreach ($managerNotes as $note): ?>
            <a class="list-group-item list-group-item-action" href="<?= e(url('/followups/show?id=' . (int) $note['followup_id'])) ?>">
                <div class="d-flex justify-content-between align-items-start gap-2">
                    <div class="small">
                        <strong><?= e(trim(((string) ($note['first_name'] ?? '')) . ' ' . ((string) ($note['last_name'] ?? '')))) ?></strong>
                        — <?= e(mb_substr((string) $note['body'], 0, 120)) ?>
                    </div>
                    <span class="badge text-bg-warning text-nowrap">در انتظار اقدام</span>
                </div>
            </a>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>
<div class="row g-3">
    <?php
    $reportsUrl = url('/reports');
    $monthReportsUrl = url('/reports?' . http_build_query([
        'date_from' => date('Y-m-01'),
        'date_to' => date('Y-m-d'),
    ]));
    $cards = [
        ['مشتریان', $stats['customers'], 'bi-people', url('/customers')],
        ['خریدهای فعال', $stats['purchases'], 'bi-bag-check', $reportsUrl],
        ['جمع خرید', money($stats['purchase_amount']) . ' ریال', 'bi-cash-stack', $reportsUrl],
        ['جمع کش‌بک', money($stats['cashback']) . ' ریال', 'bi-stars', $reportsUrl],
        ['موجودی کیف پول‌ها', money($stats['wallets']) . ' ریال', 'bi-wallet2', $reportsUrl],
        ['کش‌بک این ماه', money($stats['cashback_month'] ?? 0) . ' ریال', 'bi-calendar-month', $monthReportsUrl],
        ['کسر این ماه', money($stats['reductions_month'] ?? 0) . ' ریال', 'bi-arrow-down-circle', $monthReportsUrl],
        ['بدهی کیف پول (تعهد)', money($stats['outstanding_liability'] ?? 0) . ' ریال', 'bi-piggy-bank', $reportsUrl],
        ['تولدهای امروز', $stats['birthdays_today'], 'bi-gift', $reportsUrl],
        ['پیگیری‌های امروز', $reminderStats['today'] ?? 0, 'bi-calendar-check', url('/reminders?scope=today')],
        ['پیگیری‌های معوق', $reminderStats['overdue'] ?? 0, 'bi-exclamation-triangle', url('/reminders?scope=overdue')],
        ['یادآوری‌های باز', $reminderStats['pending'] ?? 0, 'bi-bell', url('/reminders?status=pending')],
        ['سررسیدهای امروز', $dueDateStats['today_count'] ?? 0, 'bi-calendar-day', url('/due-dates?scope=today')],
        ['سررسیدهای فردا', $dueDateStats['tomorrow_count'] ?? 0, 'bi-calendar2', url('/due-dates?scope=tomorrow')],
        ['سررسیدهای معوق', $dueDateStats['overdue_count'] ?? 0, 'bi-calendar-x', url('/due-dates?scope=overdue')],
        ['مجموع مبلغ امروز', money($dueDateStats['today_amount'] ?? 0) . ' ریال', 'bi-cash', url('/due-dates?scope=today')],
        ['چک‌های در انتظار', $dueDateStats['pending_checks'] ?? 0, 'bi-bank', url('/due-dates?due_type=check&status=pending')],
        ['اقساط معوق', $dueDateStats['overdue_installments'] ?? 0, 'bi-exclamation-circle', url('/due-dates?due_type=installment&status=overdue')],
    ];
    foreach ($cards as $card): ?>
        <?php [$label, $value, $icon, $link] = $card; ?>
        <div class="col-md-4 col-xl-3">
            <a class="card stat h-100 text-decoration-none text-reset d-block" href="<?= e($link) ?>">
                <div class="card-body">
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted small"><?= e($label) ?></span>
                        <i class="bi <?= e($icon) ?>"></i>
                    </div>
                    <div class="fs-5 fw-bold"><?= e($value) ?></div>
                </div>
            </a>
        </div>
    <?php endforeach; ?>
</div>
