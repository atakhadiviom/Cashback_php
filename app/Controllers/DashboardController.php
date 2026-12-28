<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\View;
use App\Repositories\DueDateRepository;
use App\Repositories\ReminderRepository;
use App\Repositories\ReportRepository;
use Throwable;

final class DashboardController
{
    public function index(): void
    {
        $managerNotes = [];
        $followupDue = ['today' => 0, 'overdue' => 0];
        try {
            $userId = (int) (\App\Core\Auth::id() ?? 0);
            if ($userId > 0) {
                $managerNotes = (new \App\Repositories\FollowupManagerNoteRepository())
                    ->recentForUser($userId, \App\Core\Auth::isAdmin(), 5);
                $followupDue = (new \App\Repositories\FollowupRepository())
                    ->dueCounts($userId, \App\Core\Auth::isAdmin());
            }
        } catch (Throwable) {
            $managerNotes = [];
        }

        View::render('dashboard/index', [
            'stats' => (new ReportRepository())->dashboard(),
            'reminderStats' => (new ReminderRepository())->dashboardCounts(),
            'dueDateStats' => $this->dueDateStats(),
            'managerNotes' => $managerNotes,
            'followupDue' => $followupDue,
        ]);
    }

    /** @return array<string, int|float> */
    private function dueDateStats(): array
    {
        try {
            return (new DueDateRepository())->dashboardStats();
        } catch (Throwable) {
            return [
                'today_count' => 0,
                'tomorrow_count' => 0,
                'overdue_count' => 0,
                'today_amount' => 0.0,
                'pending_checks' => 0,
                'overdue_installments' => 0,
            ];
        }
    }
}
