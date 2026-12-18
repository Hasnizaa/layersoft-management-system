<?php

use App\Http\Controllers\Admin\ClaimController as AdminClaimController;
use App\Http\Controllers\Admin\LeaveBalanceController as AdminLeaveBalanceController;
use App\Http\Controllers\Admin\LeaveRequestController as AdminLeaveRequestController;
use App\Http\Controllers\Admin\MemoController as AdminMemoController;
use App\Http\Controllers\Admin\ModuleAccessController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\CalendarController;
use App\Http\Controllers\ClaimController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\LeaveController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\MemoController;
use App\Http\Controllers\ModulePlaceholderController;
use App\Http\Controllers\Helpdesk\PublicTicketController;
use App\Http\Controllers\Helpdesk\TicketController;
use App\Http\Controllers\Admin\HelpdeskSettingController;
use App\Http\Controllers\Admin\MailSettingsController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\NotificationSettingsController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Project\ActivityController;
use App\Http\Controllers\Project\AttachmentController;
use App\Http\Controllers\Project\BoardListController;
use App\Http\Controllers\Project\BoardMemberController;
use App\Http\Controllers\Project\CardController;
use App\Http\Controllers\Project\ChecklistController;
use App\Http\Controllers\Project\CommentController;
use App\Http\Controllers\Project\LabelController;
use App\Http\Controllers\Project\MilestoneController;
use App\Http\Controllers\Project\ProjectBoardController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (auth()->check()) {
        return redirect()->route('dashboard');
    }

    return redirect()->route('login');
});

Route::post('/locale', [LocaleController::class, 'update'])->name('locale.update');

Route::get('/support', [PublicTicketController::class, 'create'])->name('helpdesk.public.create');
Route::post('/support', [PublicTicketController::class, 'store'])->name('helpdesk.public.store');
Route::get('/support/thanks', [PublicTicketController::class, 'thanks'])->name('helpdesk.public.thanks');
Route::get('/support/track', [PublicTicketController::class, 'trackForm'])->name('helpdesk.track.form');
Route::post('/support/track', [PublicTicketController::class, 'trackLookup'])->name('helpdesk.track.lookup');
Route::get('/support/track/{token}', [PublicTicketController::class, 'show'])->name('helpdesk.track.show');
Route::post('/support/track/{token}/reply', [PublicTicketController::class, 'reply'])->name('helpdesk.track.reply');
Route::post('/support/track/{token}/close', [PublicTicketController::class, 'close'])->name('helpdesk.track.close');
Route::get('/support/track/{token}/files/{attachment}', [PublicTicketController::class, 'attachment'])->name('helpdesk.track.attachment');

Route::get('/dashboard', DashboardController::class)
    ->middleware(['auth', 'verified', 'active'])
    ->name('dashboard');

Route::middleware(['auth', 'active'])->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Cuti peribadi (user sahaja; admin dialihkan ke kelulusan)
    Route::middleware('can.access:leave')->group(function () {
        Route::get('/leave', [LeaveController::class, 'index'])
            ->middleware('user.only:admin.leave-requests.index,redirect.admin_leave')
            ->name('modules.leave');
        Route::get('/leave/create', [LeaveController::class, 'create'])
            ->middleware('user.only:admin.leave-requests.index,redirect.admin_leave')
            ->name('leave.create');
        Route::post('/leave', [LeaveController::class, 'store'])->name('leave.store');
        Route::delete('/leave/{leaveRequest}', [LeaveController::class, 'destroy'])->name('leave.destroy');
        Route::get('/leave/{leaveRequest}/attachment', [LeaveController::class, 'downloadAttachment'])
            ->name('leave.attachment');
    });

    // Memo awam (dalam sistem) ÔÇö muat turun/pratonton disemak oleh MemoPolicy
    Route::middleware('can.access:memo')->group(function () {
        Route::get('/memos', [MemoController::class, 'index'])->name('modules.memo');
        Route::get('/memos/{memo}', [MemoController::class, 'show'])->name('memos.show');
        Route::get('/memos/{memo}/download', [MemoController::class, 'download'])->name('memos.download');
        Route::get('/memos/{memo}/preview', [MemoController::class, 'preview'])->name('memos.preview');
    });

    Route::middleware('can.access:documents')->group(function () {
        Route::get('/documents', [DocumentController::class, 'index'])->name('modules.documents');
        Route::get('/documents/create', [DocumentController::class, 'create'])->name('documents.create');
        Route::post('/documents', [DocumentController::class, 'store'])->name('documents.store');

        // Perlu didaftarkan sebelum /documents/{document} agar tidak ditangkap sebagai ID dokumen
        Route::get('/documents/customers', [CustomerController::class, 'index'])->name('documents.customers.index');
        Route::get('/documents/customers/create', [CustomerController::class, 'create'])->name('documents.customers.create');
        Route::post('/documents/customers', [CustomerController::class, 'store'])->name('documents.customers.store');
        Route::get('/documents/customers/{customer}/edit', [CustomerController::class, 'edit'])->name('documents.customers.edit');
        Route::put('/documents/customers/{customer}', [CustomerController::class, 'update'])->name('documents.customers.update');
        Route::delete('/documents/customers/{customer}', [CustomerController::class, 'destroy'])->name('documents.customers.destroy');

        Route::get('/documents/{document}', [DocumentController::class, 'show'])->name('documents.show');
        Route::get('/documents/{document}/edit', [DocumentController::class, 'edit'])->name('documents.edit');
        Route::put('/documents/{document}', [DocumentController::class, 'update'])->name('documents.update');
        Route::post('/documents/{document}/mark-issued', [DocumentController::class, 'issue'])->name('documents.issue');
        Route::post('/documents/{document}/revise', [DocumentController::class, 'revise'])->name('documents.revise');
        Route::post('/documents/{document}/void', [DocumentController::class, 'void'])->name('documents.void');
        Route::get('/documents/{document}/pdf', [DocumentController::class, 'downloadPdf'])->name('documents.pdf');
        Route::get('/documents/{document}/docx', [DocumentController::class, 'downloadDocx'])->name('documents.docx');
    });

    // Tuntutan peribadi (user sahaja; admin dialihkan ke kelulusan)
    Route::middleware('can.access:claim')->group(function () {
        Route::get('/claims', [ClaimController::class, 'index'])
            ->middleware('user.only:admin.claims.index,redirect.admin_claim')
            ->name('modules.claim');
        Route::get('/claims/create', [ClaimController::class, 'create'])
            ->middleware('user.only:admin.claims.index,redirect.admin_claim')
            ->name('claims.create');
        Route::post('/claims', [ClaimController::class, 'store'])->name('claims.store');
        Route::get('/claims/{claim}', [ClaimController::class, 'show'])->name('claims.show');
        Route::get('/claims/{claim}/edit', [ClaimController::class, 'edit'])->name('claims.edit');
        Route::put('/claims/{claim}', [ClaimController::class, 'update'])->name('claims.update');
        Route::delete('/claims/{claim}', [ClaimController::class, 'destroy'])->name('claims.destroy');
        Route::get('/claims/{claim}/items/{item}/receipt', [ClaimController::class, 'downloadReceipt'])
            ->name('claims.items.receipt');
    });

    Route::middleware('can.access:calendar')->group(function () {
        Route::get('/calendar', [CalendarController::class, 'index'])->name('modules.calendar');
        Route::get('/calendar/events', [CalendarController::class, 'events'])->name('calendar.events');
    });

    Route::middleware('can.access:project')->group(function () {
        Route::get('/projects', [ProjectBoardController::class, 'index'])->name('modules.project');
        Route::post('/projects', [ProjectBoardController::class, 'store'])->name('projects.boards.store');
        Route::get('/projects/{board}', [ProjectBoardController::class, 'show'])->name('projects.boards.show');
        Route::patch('/projects/{board}', [ProjectBoardController::class, 'update'])->name('projects.boards.update');
        Route::patch('/projects/{board}/timeline', [ProjectBoardController::class, 'updateTimeline'])->name('projects.boards.timeline');
        Route::post('/projects/{board}/milestones', [MilestoneController::class, 'store'])->name('projects.boards.milestones.store');
        Route::patch('/projects/milestones/{milestone}', [MilestoneController::class, 'update'])->name('projects.milestones.update');
        Route::delete('/projects/milestones/{milestone}', [MilestoneController::class, 'destroy'])->name('projects.milestones.destroy');
        Route::post('/projects/{board}/archive', [ProjectBoardController::class, 'archive'])->name('projects.boards.archive');
        Route::get('/projects/{board}/activities', [ActivityController::class, 'index'])->name('projects.boards.activities');

        Route::post('/projects/{board}/members', [BoardMemberController::class, 'store'])->name('projects.boards.members.store');
        Route::delete('/projects/{board}/members/{user}', [BoardMemberController::class, 'destroy'])->name('projects.boards.members.destroy');

        Route::post('/projects/{board}/labels', [LabelController::class, 'store'])->name('projects.boards.labels.store');
        Route::patch('/projects/labels/{label}', [LabelController::class, 'update'])->name('projects.labels.update');
        Route::delete('/projects/labels/{label}', [LabelController::class, 'destroy'])->name('projects.labels.destroy');

        Route::post('/projects/{board}/lists', [BoardListController::class, 'store'])->name('projects.boards.lists.store');
        Route::patch('/projects/lists/{list}', [BoardListController::class, 'update'])->name('projects.lists.update');
        Route::post('/projects/lists/{list}/move', [BoardListController::class, 'move'])->name('projects.lists.move');
        Route::post('/projects/lists/{list}/archive', [BoardListController::class, 'archive'])->name('projects.lists.archive');
        Route::post('/projects/lists/{list}/restore', [BoardListController::class, 'restore'])->name('projects.lists.restore');

        Route::post('/projects/lists/{list}/cards', [CardController::class, 'store'])->name('projects.lists.cards.store');
        Route::get('/projects/cards/{card}', [CardController::class, 'show'])->name('projects.cards.show');
        Route::patch('/projects/cards/{card}', [CardController::class, 'update'])->name('projects.cards.update');
        Route::patch('/projects/cards/{card}/dates', [CardController::class, 'updateDates'])->name('projects.cards.dates');
        Route::post('/projects/cards/{card}/move', [CardController::class, 'move'])->name('projects.cards.move');
        Route::post('/projects/cards/{card}/archive', [CardController::class, 'archive'])->name('projects.cards.archive');
        Route::post('/projects/cards/{card}/restore', [CardController::class, 'restore'])->name('projects.cards.restore');

        Route::post('/projects/cards/{card}/checklists', [ChecklistController::class, 'store'])->name('projects.cards.checklists.store');
        Route::delete('/projects/checklists/{checklist}', [ChecklistController::class, 'destroy'])->name('projects.checklists.destroy');
        Route::post('/projects/checklists/{checklist}/items', [ChecklistController::class, 'storeItem'])->name('projects.checklists.items.store');
        Route::patch('/projects/checklist-items/{item}', [ChecklistController::class, 'updateItem'])->name('projects.checklist-items.update');
        Route::delete('/projects/checklist-items/{item}', [ChecklistController::class, 'destroyItem'])->name('projects.checklist-items.destroy');

        Route::post('/projects/cards/{card}/comments', [CommentController::class, 'store'])->name('projects.cards.comments.store');
        Route::patch('/projects/comments/{comment}', [CommentController::class, 'update'])->name('projects.comments.update');
        Route::delete('/projects/comments/{comment}', [CommentController::class, 'destroy'])->name('projects.comments.destroy');

        Route::post('/projects/cards/{card}/attachments', [AttachmentController::class, 'store'])->name('projects.cards.attachments.store');
        Route::get('/projects/attachments/{attachment}', [AttachmentController::class, 'show'])->name('projects.attachments.show');
        Route::get('/projects/attachments/{attachment}/download', [AttachmentController::class, 'download'])->name('projects.attachments.download');
        Route::delete('/projects/attachments/{attachment}', [AttachmentController::class, 'destroy'])->name('projects.attachments.destroy');
    });

    // Notifikasi dalam sistem
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::get('/notifications/feed', [NotificationController::class, 'feed'])->name('notifications.feed');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllAsRead'])->name('notifications.read-all');
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'markAsRead'])->name('notifications.read');
    Route::post('/notifications/{notification}/unread', [NotificationController::class, 'markAsUnread'])->name('notifications.unread');
    Route::delete('/notifications/{notification}', [NotificationController::class, 'destroy'])->name('notifications.destroy');

    // Tetapan notifikasi peribadi
    Route::get('/settings/notifications', [NotificationSettingsController::class, 'edit'])->name('settings.notifications.edit');
    Route::put('/settings/notifications', [NotificationSettingsController::class, 'update'])->name('settings.notifications.update');
    Route::post('/settings/notifications/reset', [NotificationSettingsController::class, 'reset'])->name('settings.notifications.reset');


    Route::middleware('can.access:helpdesk')->group(function () {
        Route::get('/helpdesk', [TicketController::class, 'index'])->name('modules.helpdesk');
        Route::get('/helpdesk/{ticket}', [TicketController::class, 'show'])->name('helpdesk.tickets.show');
        Route::patch('/helpdesk/{ticket}', [TicketController::class, 'update'])->name('helpdesk.tickets.update');
        Route::post('/helpdesk/{ticket}/reply', [TicketController::class, 'reply'])->name('helpdesk.tickets.reply');
        Route::post('/helpdesk/{ticket}/reopen', [TicketController::class, 'reopen'])->name('helpdesk.tickets.reopen');
        Route::get('/helpdesk/{ticket}/attachments/{attachment}', [TicketController::class, 'attachment'])->name('helpdesk.tickets.attachment');
    });

    // Placeholder untuk modul yang belum dibina
    $implementedModules = ['leave', 'claim', 'memo', 'documents', 'calendar', 'project', 'helpdesk'];
    foreach (array_keys(config('modules', [])) as $moduleKey) {
        if (in_array($moduleKey, $implementedModules, true)) {
            continue;
        }

        Route::get('/'.$moduleKey, [ModulePlaceholderController::class, '__invoke'])
            ->defaults('module', $moduleKey)
            ->middleware('can.access:'.$moduleKey)
            ->name('modules.'.$moduleKey);
    }

    // Pentadbiran ÔÇö admin sahaja
    Route::middleware('admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/helpdesk', [HelpdeskSettingController::class, 'index'])->name('helpdesk.settings');

        Route::get('/mail-settings', [MailSettingsController::class, 'index'])->name('mail-settings.index');
        Route::post('/mail-settings/test', [MailSettingsController::class, 'sendTest'])
            ->middleware('throttle:3,1')
            ->name('mail-settings.test');
        Route::post('/helpdesk/categories', [HelpdeskSettingController::class, 'storeCategory'])->name('helpdesk.categories.store');
        Route::put('/helpdesk/categories/{category}', [HelpdeskSettingController::class, 'updateCategory'])->name('helpdesk.categories.update');
        Route::post('/helpdesk/canned', [HelpdeskSettingController::class, 'storeCanned'])->name('helpdesk.canned.store');
        Route::put('/helpdesk/canned/{cannedResponse}', [HelpdeskSettingController::class, 'updateCanned'])->name('helpdesk.canned.update');
        Route::delete('/helpdesk/canned/{cannedResponse}', [HelpdeskSettingController::class, 'destroyCanned'])->name('helpdesk.canned.destroy');
        Route::get('/leave-requests', [AdminLeaveRequestController::class, 'index'])->name('leave-requests.index');
        Route::patch('/leave-requests/{leaveRequest}/approve', [AdminLeaveRequestController::class, 'approve'])->name('leave-requests.approve');
        Route::patch('/leave-requests/{leaveRequest}/reject', [AdminLeaveRequestController::class, 'reject'])->name('leave-requests.reject');

        Route::get('/leave-balances', [AdminLeaveBalanceController::class, 'index'])->name('leave-balances.index');
        Route::post('/leave-balances', [AdminLeaveBalanceController::class, 'update'])->name('leave-balances.update');

        Route::get('/claims', [AdminClaimController::class, 'index'])->name('claims.index');
        Route::get('/claims/{claim}', [AdminClaimController::class, 'show'])->name('claims.show');
        Route::patch('/claims/{claim}/approve', [AdminClaimController::class, 'approve'])->name('claims.approve');
        Route::patch('/claims/{claim}/reject', [AdminClaimController::class, 'reject'])->name('claims.reject');

        Route::get('/memos', [AdminMemoController::class, 'index'])->name('memos.index');
        Route::get('/memos/create', [AdminMemoController::class, 'create'])->name('memos.create');
        Route::post('/memos', [AdminMemoController::class, 'store'])->name('memos.store');
        Route::get('/memos/{memo}/edit', [AdminMemoController::class, 'edit'])->name('memos.edit');
        Route::put('/memos/{memo}', [AdminMemoController::class, 'update'])->name('memos.update');
        Route::delete('/memos/{memo}', [AdminMemoController::class, 'destroy'])->name('memos.destroy');

        Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');
        Route::get('/users/create', [AdminUserController::class, 'create'])->name('users.create');
        Route::post('/users', [AdminUserController::class, 'store'])->name('users.store');
        Route::get('/users/{user}/edit', [AdminUserController::class, 'edit'])->name('users.edit');
        Route::put('/users/{user}', [AdminUserController::class, 'update'])->name('users.update');
        Route::patch('/users/{user}/toggle-active', [AdminUserController::class, 'toggleActive'])->name('users.toggle-active');

        Route::get('/access', [ModuleAccessController::class, 'index'])->name('access.index');
        Route::post('/access', [ModuleAccessController::class, 'update'])->name('access.update');

        Route::post('/calendar-events', [CalendarController::class, 'store'])->name('calendar-events.store');
        Route::put('/calendar-events/{calendarEvent}', [CalendarController::class, 'update'])->name('calendar-events.update');
        Route::delete('/calendar-events/{calendarEvent}', [CalendarController::class, 'destroy'])->name('calendar-events.destroy');
    });
});

require __DIR__.'/auth.php';

