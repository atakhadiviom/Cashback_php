<?php

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Jalali;

$notes = $notes ?? [];
$canWrite = $canWrite ?? false;
$isAdmin = Auth::isAdmin();
$currentUserId = (int) (Auth::id() ?? 0);
?>
<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <div class="text-muted small">پیگیری فروش</div>
        <h1 class="h3 mb-0"><i class="bi bi-bell"></i> یادداشت‌های مدیر / سرپرست</h1>
    </div>
    <a class="btn btn-outline-secondary" href="<?= e(url('/followups')) ?>">فهرست پیگیری‌ها</a>
</div>

<div class="alert alert-info small">
    یادداشت‌هایی که مدیر یا سرپرست روی پیگیری‌ها نوشته و هنوز انجام نشده‌اند.
    <?= $canWrite ? 'برای نوشتن یادداشت جدید، صفحهٔ هر پیگیری را باز کن.' : 'بعد از انجام، دکمهٔ «انجام شد» را بزن تا از این فهرست حذف شود.' ?>
</div>

<div class="card">
    <div class="card-header bg-white fw-bold"><?= e((string) count($notes)) ?> یادداشت باز</div>
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr><th>مشتری</th><th>یادداشت</th><th>نویسنده</th><th>تاریخ</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($notes as $note): ?>
                <?php $followupId = (int) ($note['followup_id'] ?? 0); ?>
                <tr>
                    <td>
                        <a href="<?= e(url('/customers/show?id=' . (int) ($note['customer_id'] ?? 0))) ?>">
                            <?= e(trim(((string) ($note['first_name'] ?? '')) . ' ' . ((string) ($note['last_name'] ?? '')))) ?>
                        </a>
                        <div class="text-muted small ltr"><?= e((string) ($note['phone_number'] ?? '')) ?></div>
                    </td>
                    <td class="small">
                        <?= nl2br(e(mb_substr((string) $note['body'], 0, 220))) ?>
                        <?php if ($followupId > 0): ?>
                            <div class="mt-1"><a href="<?= e(url('/followups/show?id=' . $followupId)) ?>">باز کردن پیگیری ←</a></div>
                        <?php endif; ?>
                    </td>
                    <td class="small"><?= e((string) ($note['author_name'] ?? '-')) ?></td>
                    <td class="small ltr"><?= e(Jalali::formatDateTime($note['created_at'])) ?></td>
                    <td class="text-nowrap">
                        <?php if ($isAdmin || (int) ($note['operator_id'] ?? 0) === $currentUserId): ?>
                            <form method="post" action="<?= e(url('/followups/notes/done')) ?>" class="d-flex gap-1">
                                <input type="hidden" name="_csrf" value="<?= e(Csrf::token()) ?>">
                                <input type="hidden" name="id" value="<?= e($note['id']) ?>">
                                <input class="form-control form-control-sm" name="response" placeholder="پاسخ (اختیاری)" style="min-width:140px">
                                <button class="btn btn-sm btn-success">انجام شد</button>
                            </form>
                        <?php else: ?>
                            <a class="btn btn-sm btn-outline-secondary" href="<?= e(url('/followups/show?id=' . $followupId)) ?>">مشاهده</a>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if ($notes === []): ?>
                <tr><td colspan="5" class="text-muted">یادداشت بازی وجود ندارد.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
