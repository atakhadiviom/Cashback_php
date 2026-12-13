<?php

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Jalali;

$notes = $notes ?? [];
$canWriteNotes = $canWriteNotes ?? false;
$currentUserId = (int) (Auth::id() ?? 0);
$isAdmin = Auth::isAdmin();
$openNotes = count(array_filter($notes, static fn (array $note): bool => ($note['status'] ?? '') === 'open'));
?>
<div class="card mb-4" id="manager-notes">
    <div class="card-header bg-white d-flex justify-content-between align-items-center flex-wrap gap-2">
        <span class="fw-bold"><i class="bi bi-clipboard-check"></i> نظرات مدیر / سرپرست</span>
        <?php if ($openNotes > 0): ?>
            <span class="badge text-bg-danger"><?= e((string) $openNotes) ?> یادداشت باز</span>
        <?php endif; ?>
    </div>
    <div class="card-body">
        <div class="text-muted small mb-3">
            این بخش برای نکته‌ها، سؤال‌ها و دستورهای مدیر روی همین پیگیری است. اپراتور پیگیری این یادداشت‌ها را در نوتیف بالای صفحه می‌بیند و بعد از انجام، وضعیت آن را «انجام‌شده» می‌کند.
        </div>

        <?php foreach ($notes as $note): ?>
            <?php
            $isOpen = ($note['status'] ?? '') === 'open';
            $mine = (int) ($note['operator_id'] ?? 0) === $currentUserId;
            ?>
            <div class="border rounded p-3 mb-2 <?= $isOpen ? 'border-warning' : '' ?>">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
                    <div class="small">
                        <strong><?= e((string) ($note['author_name'] ?? 'مدیر')) ?></strong>
                        <span class="text-muted">— <?= e(Jalali::formatDateTime($note['created_at'])) ?></span>
                    </div>
                    <div class="d-flex gap-2 align-items-center">
                        <?php if ($isOpen): ?>
                            <span class="badge text-bg-warning">در انتظار اقدام</span>
                            <?php if (!empty($note['seen_at'])): ?>
                                <span class="badge text-bg-light border">دیده شد <?= e(Jalali::formatDateTime($note['seen_at'])) ?></span>
                            <?php endif; ?>
                        <?php else: ?>
                            <span class="badge text-bg-success">انجام شد</span>
                        <?php endif; ?>
                        <?php if ($isAdmin): ?>
                            <form method="post" action="<?= e(url('/followups/notes/delete')) ?>" class="d-inline" data-confirm="این یادداشت حذف شود؟">
                                <input type="hidden" name="_csrf" value="<?= e(Csrf::token()) ?>">
                                <input type="hidden" name="id" value="<?= e($note['id']) ?>">
                                <button class="btn btn-sm btn-link text-danger p-0">حذف</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
                <div><?= nl2br(e((string) $note['body'])) ?></div>

                <?php if (!$isOpen && !empty($note['response'])): ?>
                    <div class="alert alert-light border mt-2 mb-0 small">
                        <strong>پاسخ اپراتور<?= !empty($note['done_by_name']) ? ' (' . e((string) $note['done_by_name']) . ')' : '' ?>:</strong>
                        <?= nl2br(e((string) $note['response'])) ?>
                        <div class="text-muted mt-1"><?= e(Jalali::formatDateTime($note['done_at'])) ?></div>
                    </div>
                <?php endif; ?>

                <?php if ($isOpen && ($isAdmin || $mine)): ?>
                    <form method="post" action="<?= e(url('/followups/notes/done')) ?>" class="row g-2 mt-2">
                        <input type="hidden" name="_csrf" value="<?= e(Csrf::token()) ?>">
                        <input type="hidden" name="id" value="<?= e($note['id']) ?>">
                        <div class="col-md-9">
                            <input class="form-control form-control-sm" name="response" placeholder="پاسخ کوتاه یا نتیجهٔ انجام (اختیاری)">
                        </div>
                        <div class="col-md-3">
                            <button class="btn btn-sm btn-success w-100"><i class="bi bi-check2"></i> انجام شد</button>
                        </div>
                    </form>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>

        <?php if ($notes === []): ?>
            <div class="text-muted small mb-3">هنوز یادداشتی ثبت نشده است.</div>
        <?php endif; ?>

        <?php if ($canWriteNotes): ?>
            <form method="post" action="<?= e(url('/followups/notes')) ?>" class="mt-3">
                <input type="hidden" name="_csrf" value="<?= e(Csrf::token()) ?>">
                <input type="hidden" name="followup_id" value="<?= e($followup['id']) ?>">
                <label class="form-label small mb-1">یادداشت جدید برای اپراتور این پیگیری</label>
                <textarea class="form-control" name="body" rows="3" placeholder="مثلاً: مشتری را تا پایان هفته پیگیری کن و پیش‌فاکتور اصلاح‌شده را بفرست." required></textarea>
                <div class="d-flex gap-2 mt-2">
                    <button class="btn btn-sm btn-primary"><i class="bi bi-chat-left-text"></i> ثبت یادداشت</button>
                    <span class="form-text mb-0">یادداشت فوراً در نوتیف اپراتور نمایش داده می‌شود.</span>
                </div>
            </form>
        <?php endif; ?>
    </div>
</div>
