<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Flash;
use App\Core\View;
use App\Repositories\FollowupManagerNoteRepository;
use App\Repositories\FollowupRepository;
use App\Services\ActivityLogger;

/**
 * Manager/supervisor notes on sales follow-ups. A supervisor writes a note from
 * the follow-up page; the operator sees it as a notification in the header and
 * on the dashboard until they acknowledge it with a short response.
 */
final class FollowupNoteController
{
    /** Supervisors: admins and user managers. */
    public static function canWrite(): bool
    {
        return Auth::isAdmin() || Auth::can('manage_users');
    }

    public function index(): void
    {
        $userId = (int) (Auth::id() ?? 0);
        $isAdmin = Auth::isAdmin();

        View::render('followups/notes', [
            'notes' => (new FollowupManagerNoteRepository())->openForUser($userId, $isAdmin),
            'canWrite' => self::canWrite(),
        ]);
    }

    public function store(): void
    {
        Csrf::requireValid();

        if (!self::canWrite()) {
            Flash::set('danger', 'ثبت نظرات مدیر فقط برای مدیر یا سرپرست مجاز است.');
            \redirect('/followups');
            return;
        }

        $followupId = (int) ($_POST['followup_id'] ?? 0);
        $body = trim((string) ($_POST['body'] ?? ''));
        $followup = (new FollowupRepository())->find($followupId);

        if ($followup === null) {
            Flash::set('danger', 'پیگیری فروش یافت نشد.');
            \redirect('/followups');
            return;
        }
        if (mb_strlen($body) < 3) {
            Flash::set('danger', 'متن یادداشت خیلی کوتاه است.');
            \redirect('/followups/show?id=' . $followupId);
            return;
        }

        $id = (new FollowupManagerNoteRepository())->create($followup, (int) Auth::id(), mb_substr($body, 0, 5000));
        if ($id === null) {
            Flash::set('danger', 'ثبت یادداشت انجام نشد (مهاجرت ۰۳۷ اجرا شده است؟).');
            \redirect('/followups/show?id=' . $followupId);
            return;
        }

        (new ActivityLogger())->log('settings_update', 'یادداشت مدیر روی پیگیری #' . $followupId . ' ثبت شد.', (int) ($followup['customer_id'] ?? 0));
        Flash::set('success', 'یادداشت ثبت شد و برای اپراتور پیگیری نمایش داده می‌شود.');
        \redirect('/followups/show?id=' . $followupId);
    }

    public function done(): void
    {
        Csrf::requireValid();

        $id = (int) ($_POST['id'] ?? 0);
        $response = mb_substr(trim((string) ($_POST['response'] ?? '')), 0, 2000);
        $note = (new FollowupManagerNoteRepository())->find($id);

        if ($note === null) {
            Flash::set('danger', 'یادداشت یافت نشد.');
            \redirect('/followups');
            return;
        }

        $userId = (int) (Auth::id() ?? 0);
        $allowed = Auth::isAdmin() || (int) ($note['operator_id'] ?? 0) === $userId;
        if (!$allowed) {
            Flash::set('danger', 'این یادداشت برای اپراتور دیگری ثبت شده است.');
            \redirect('/followups/show?id=' . (int) $note['followup_id']);
            return;
        }

        $ok = (new FollowupManagerNoteRepository())->markDone($id, $userId, $response);
        if (!$ok) {
            Flash::set('danger', 'ثبت «انجام شد» انجام نشد؛ دوباره تلاش کنید.');
            \redirect('/followups/show?id=' . (int) $note['followup_id']);
            return;
        }

        (new ActivityLogger())->log('settings_update', 'یادداشت مدیر #' . $id . ' انجام شد.');
        Flash::set('success', 'یادداشت به‌عنوان انجام‌شده ثبت شد.');
        \redirect('/followups/show?id=' . (int) $note['followup_id']);
    }

    public function delete(): void
    {
        Csrf::requireValid();

        if (!Auth::isAdmin()) {
            Flash::set('danger', 'حذف یادداشت فقط با مدیر است.');
            \redirect('/followups/notes');
            return;
        }

        $id = (int) ($_POST['id'] ?? 0);
        $note = (new FollowupManagerNoteRepository())->find($id);
        (new FollowupManagerNoteRepository())->delete($id);
        Flash::set('success', 'یادداشت حذف شد.');

        if ($note !== null) {
            \redirect('/followups/show?id=' . (int) $note['followup_id']);
        }
        \redirect('/followups/notes');
    }
}
