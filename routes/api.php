<?php

use App\Http\Controllers\Api\V1\AccountExportController;
use App\Http\Controllers\Api\V1\AssistantController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\DailyIntentionController;
use App\Http\Controllers\Api\V1\DayLogController;
use App\Http\Controllers\Api\V1\EmailVerificationController;
use App\Http\Controllers\Api\V1\FeedbackController;
use App\Http\Controllers\Api\V1\FocusAlarmController;
use App\Http\Controllers\Api\V1\FocusSessionController;
use App\Http\Controllers\Api\V1\GoogleAuthController;
use App\Http\Controllers\Api\V1\GoogleDeletionController;
use App\Http\Controllers\Api\V1\HabitController;
use App\Http\Controllers\Api\V1\HealthController;
use App\Http\Controllers\Api\V1\ImportController;
use App\Http\Controllers\Api\V1\MeController;
use App\Http\Controllers\Api\V1\NoteController;
use App\Http\Controllers\Api\V1\PasswordResetController;
use App\Http\Controllers\Api\V1\PushSubscriptionController;
use App\Http\Controllers\Api\V1\ReminderController;
use App\Http\Controllers\Api\V1\ReminderSchedulerController;
use App\Http\Controllers\Api\V1\ScheduleCheckinController;
use App\Http\Controllers\Api\V1\ScheduleController;
use App\Http\Controllers\Api\V1\ScheduleExceptionController;
use App\Http\Controllers\Api\V1\ScheduleItemController;
use App\Http\Controllers\Api\V1\StatsSummaryController;
use App\Http\Controllers\Api\V1\StreakController;
use App\Http\Controllers\Api\V1\TodoController;
use App\Http\Controllers\Api\V1\TodoRestoreController;
use App\Http\Controllers\Api\V1\TrackerStatsController;
use App\Http\Middleware\RequireGoogleDeletionContext;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::get('health', HealthController::class)->middleware('throttle:health')->name('health');
    Route::post('internal/run-scheduler', ReminderSchedulerController::class)
        ->middleware('throttle:scheduler')->name('internal.reminder-scheduler');

    Route::post('feedback', [FeedbackController::class, 'store'])->middleware('throttle:feedback')->name('feedback.store');

    Route::middleware('throttle:auth')->prefix('auth')->group(function () {
        Route::post('register', [AuthController::class, 'register'])->name('auth.register');
        Route::post('login', [AuthController::class, 'login'])->name('auth.login');
        Route::get('google/redirect', [GoogleAuthController::class, 'redirect'])->name('auth.google.redirect');
        Route::get('google/callback', [GoogleAuthController::class, 'callback'])->name('auth.google.callback');
        Route::post('google/exchange', [GoogleAuthController::class, 'exchange'])->name('auth.google.exchange');
        Route::post('email/verify', [EmailVerificationController::class, 'verify'])->name('auth.email.verify');
        Route::post('password/forgot', [PasswordResetController::class, 'forgot'])->name('auth.password.forgot');
        Route::post('password/reset', [PasswordResetController::class, 'reset'])->name('auth.password.reset');
    });

    Route::middleware(['auth:sanctum', 'throttle:api'])->whereUuid(['item', 'todo', 'focusSession', 'note'])->group(function () {
        Route::post('auth/logout', [AuthController::class, 'logout'])->name('auth.logout');
        Route::post('auth/email/resend', [EmailVerificationController::class, 'resend'])
            ->middleware('throttle:verification')
            ->name('auth.email.resend');
        Route::get('me', [AuthController::class, 'me'])->name('me');
        Route::patch('me', [MeController::class, 'update'])->name('me.update');
        Route::post('me/survey', [MeController::class, 'survey'])->name('me.survey');
        Route::get('me/export', AccountExportController::class)->middleware('throttle:export')->name('me.export');
        Route::post('me/deletion/google/challenge', [GoogleDeletionController::class, 'start'])
            ->middleware(RequireGoogleDeletionContext::class.':start')->name('me.deletion.google.challenge');
        Route::post('me/deletion/google/verify', [GoogleDeletionController::class, 'verify'])
            ->middleware(RequireGoogleDeletionContext::class.':verify')->name('me.deletion.google.verify');
        Route::delete('me', [MeController::class, 'destroy'])
            ->middleware(RequireGoogleDeletionContext::class.':final')->name('me.destroy');

        Route::post('import', [ImportController::class, 'store'])->name('import');

        Route::get('days/{date}/intention', [DailyIntentionController::class, 'show'])->name('days.intention.show');
        Route::put('days/{date}/intention', [DailyIntentionController::class, 'update'])->name('days.intention.update');
        Route::get('days/{date}/intentions', [DailyIntentionController::class, 'index'])->name('days.intentions.index');
        Route::put('days/{date}/intentions', [DailyIntentionController::class, 'replace'])->name('days.intentions.replace');
        Route::get('days/{date}/log', [DayLogController::class, 'show'])->name('days.log.show');
        Route::put('days/{date}/log', [DayLogController::class, 'update'])->name('days.log.update');

        Route::get('habits', [HabitController::class, 'index'])->name('habits.index');
        Route::put('habits', [HabitController::class, 'replace'])->name('habits.replace');
        Route::put('habits/{habit}/checks/{date}', [HabitController::class, 'check'])->whereUuid('habit')->name('habits.checks.store');
        Route::delete('habits/{habit}/checks/{date}', [HabitController::class, 'uncheck'])->whereUuid('habit')->name('habits.checks.destroy');

        Route::post('assistant/messages', AssistantController::class)->middleware('throttle:assistant')->name('assistant.messages');

        Route::get('stats/summary', StatsSummaryController::class)->name('stats.summary');
        Route::get('stats/trackers', TrackerStatsController::class)->name('stats.trackers');
        Route::get('streak', [StreakController::class, 'show'])->name('streak');

        Route::get('todos', [TodoController::class, 'index'])->name('todos.index');
        Route::post('todos', [TodoController::class, 'store'])->name('todos.store');
        Route::patch('todos/{todo}', [TodoController::class, 'update'])->name('todos.update');
        Route::delete('todos/{todo}', [TodoController::class, 'destroy'])->name('todos.destroy');
        Route::post('todos/{todo}/restore', TodoRestoreController::class)->name('todos.restore');
        Route::post('todos/{todo}/done', [TodoController::class, 'markDone'])->name('todos.done');
        Route::delete('todos/{todo}/done', [TodoController::class, 'markUndone'])->name('todos.undone');

        Route::get('notes', [NoteController::class, 'index'])->name('notes.index');
        Route::post('notes', [NoteController::class, 'store'])->name('notes.store');
        Route::get('notes/{note}', [NoteController::class, 'show'])->name('notes.show');
        Route::patch('notes/{note}', [NoteController::class, 'update'])->name('notes.update');
        Route::delete('notes/{note}', [NoteController::class, 'destroy'])->name('notes.destroy');
        Route::post('notes/{note}/restore', [NoteController::class, 'restore'])->name('notes.restore');

        Route::get('focus-sessions', [FocusSessionController::class, 'index'])->name('focus-sessions.index');
        Route::post('focus-sessions', [FocusSessionController::class, 'store'])->name('focus-sessions.store');
        Route::get('focus-sessions/{focusSession}', [FocusSessionController::class, 'show'])->name('focus-sessions.show');
        Route::delete('focus-sessions/{focusSession}', [FocusSessionController::class, 'destroy'])->name('focus-sessions.destroy');
        Route::post('focus-sessions/{focusSession}/restore', [FocusSessionController::class, 'restore'])->name('focus-sessions.restore');
        Route::put('focus-alarm', [FocusAlarmController::class, 'update'])->name('focus-alarm.update');

        Route::get('reminders/due', [ReminderController::class, 'due'])->name('reminders.due');
        Route::post('todos/{todo}/reminder/dismiss', [ReminderController::class, 'dismiss'])->name('reminders.dismiss');
        Route::post('todos/{todo}/reminder/snooze', [ReminderController::class, 'snooze'])->name('reminders.snooze');

        Route::get('push/public-key', [PushSubscriptionController::class, 'publicKey'])->name('push.public-key');
        Route::post('push/subscriptions', [PushSubscriptionController::class, 'store'])->name('push.subscriptions.store');
        Route::delete('push/subscriptions', [PushSubscriptionController::class, 'destroy'])->name('push.subscriptions.destroy');

        Route::get('schedule/items', [ScheduleItemController::class, 'index'])->name('schedule.items.index');
        Route::post('schedule/items', [ScheduleItemController::class, 'store'])->name('schedule.items.store');
        Route::patch('schedule/items/{item}', [ScheduleItemController::class, 'update'])->name('schedule.items.update');
        Route::delete('schedule/items/{item}', [ScheduleItemController::class, 'destroy'])->name('schedule.items.destroy');

        Route::get('schedule/day', [ScheduleController::class, 'day'])->name('schedule.day');
        Route::get('schedule/week', [ScheduleController::class, 'week'])->name('schedule.week');
        Route::get('schedule/now', [ScheduleController::class, 'now'])->name('schedule.now');
        Route::post('schedule/copy-day', [ScheduleController::class, 'copyDay'])->name('schedule.copy-day');

        Route::put('schedule/items/{item}/exceptions/{date}', [ScheduleExceptionController::class, 'put'])->name('schedule.exceptions.put');
        Route::delete('schedule/items/{item}/exceptions/{date}', [ScheduleExceptionController::class, 'destroy'])->name('schedule.exceptions.destroy');
        Route::post('schedule/items/{item}/checkins/{date}', [ScheduleCheckinController::class, 'store'])->name('schedule.checkins.store');
        Route::delete('schedule/items/{item}/checkins/{date}', [ScheduleCheckinController::class, 'destroy'])->name('schedule.checkins.destroy');
    });
});
