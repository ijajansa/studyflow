<?php
use App\Http\Controllers\AccountController;
use App\Http\Controllers\AdmissionController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\AppearanceController;
use App\Http\Controllers\AuditController;
use App\Http\Controllers\AutomationController;
use App\Http\Controllers\ComplaintController;
use App\Http\Controllers\FinanceController;
use App\Http\Controllers\NoticeController;
use App\Http\Controllers\MembershipController;
use App\Http\Controllers\LockerController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\BranchController;
use App\Http\Controllers\ManagerController;
use App\Http\Controllers\OwnerController;
use App\Http\Controllers\PanelController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PricingController;
use App\Http\Controllers\PublicController;
use App\Http\Controllers\SeatController;
use App\Http\Controllers\SlotController;
use Illuminate\Support\Facades\Route;

// Public student frontend (no login to browse)
Route::get('/', [PublicController::class, 'home'])->name('home');
Route::get('/branches', [PublicController::class, 'branches'])->name('branches.index');
Route::get('/plans-pricing', [PublicController::class, 'plansPricing'])->name('plans-pricing');
Route::get('/branches/{slug}', [PublicController::class, 'branch'])->name('branches.show');
Route::get('/study-library/{city}', [PublicController::class, 'city'])->name('city.show');
Route::get('/sitemap.xml', [PublicController::class, 'sitemap'])->name('sitemap');
Route::get('/branches/{slug}/book', [AdmissionController::class, 'book'])->name('branches.book');
Route::post('/branches/{slug}/book', [AdmissionController::class, 'store']);
Route::post('/branches/{slug}/waiting-list', [AdmissionController::class, 'joinWaitingList']);

// Auth
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'loginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:20,1');
    Route::get('/register', [AuthController::class, 'registerForm'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:20,1');
});
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// Student frontend account (students have NO backend panel)
Route::middleware(['auth', 'role:student'])->group(function () {
    Route::get('/account', [AccountController::class, 'profile'])->name('account');
    Route::post('/account', [AccountController::class, 'update']);
    Route::get('/account/memberships', [AdmissionController::class, 'myMemberships'])->name('account.memberships');
    Route::post('/account/memberships/{member}/cancel', [AdmissionController::class, 'cancelMine']);
    Route::post('/account/waiting-list/{entry}/leave', [AdmissionController::class, 'leaveWaitingList']);
    Route::get('/account/payments', [PaymentController::class, 'myPayments'])->name('account.payments');
    Route::get('/account/payments/{entry}/receipt', [PaymentController::class, 'receiptMine']);
    Route::post('/account/memberships/{member}/pay-dues', [PaymentController::class, 'payDuesMine']);
    Route::get('/account/memberships/{member}/renew', [PaymentController::class, 'renewPage'])->name('account.renew');
    Route::post('/account/memberships/{member}/renew', [PaymentController::class, 'renewMine']);
    Route::post('/account/memberships/{member}/verify-payment', [PaymentController::class, 'verifyRazorpay']);
    Route::get('/account/notifications', [AdmissionController::class, 'notifications'])->name('account.notifications');
    Route::post('/account/notifications/read', [AdmissionController::class, 'markNotificationsRead']);
    Route::get('/account/attendance', [AttendanceController::class, 'myAttendance'])->name('account.attendance');
    Route::post('/account/memberships/{member}/check-in', [AttendanceController::class, 'checkInMine']);
    Route::post('/account/attendance/{session}/{action}', [AttendanceController::class, 'sessionActionMine'])
        ->whereIn('action', ['break-start', 'break-end', 'check-out']);
    Route::get('/account/notices', [NoticeController::class, 'myNotices'])->name('account.notices');
    Route::get('/account/complaints', [ComplaintController::class, 'myComplaints'])->name('account.complaints');
    Route::post('/account/complaints', [ComplaintController::class, 'storeMine']);
    Route::post('/account/complaints/{complaint}/close', [ComplaintController::class, 'closeMine']);
});

// Backend panel: superadmin + owner + branch manager only
Route::middleware(['auth', 'role:superadmin,owner,manager'])->prefix('panel')->group(function () {
    Route::get('/', [PanelController::class, 'dashboard'])->name('panel.dashboard');

    Route::get('/branches', [BranchController::class, 'index'])->name('panel.branches');
    Route::get('/branches/create', [BranchController::class, 'create']);
    Route::post('/branches', [BranchController::class, 'store']);
    Route::get('/branches/{branch}/edit', [BranchController::class, 'edit']);
    Route::post('/branches/{branch}', [BranchController::class, 'update']);
    Route::post('/branches/{branch}/toggle', [BranchController::class, 'toggle']);

    Route::get('/seats', [SeatController::class, 'index'])->name('panel.seats');
    Route::post('/seats/bulk', [SeatController::class, 'bulk']);
    Route::post('/seats', [SeatController::class, 'store']);
    Route::post('/seats/{seat}', [SeatController::class, 'update']);
    Route::get('/seat-map', [SeatController::class, 'map'])->name('panel.seat-map');
    Route::get('/lockers', [LockerController::class, 'index'])->name('panel.lockers');
    Route::post('/lockers', [LockerController::class, 'store']);
    Route::post('/lockers/{locker}', [LockerController::class, 'update']);
    Route::post('/lockers/assign/{member}', [LockerController::class, 'assign']);

    Route::get('/slots', [SlotController::class, 'index'])->name('panel.slots');
    Route::post('/slots', [SlotController::class, 'store']);
    Route::post('/slots/{slot}', [SlotController::class, 'update']);
    Route::post('/slots/{slot}/delete', [SlotController::class, 'destroy']);

    Route::get('/members', [MembershipController::class, 'index'])->name('panel.members');
    Route::get('/members/admission', [MembershipController::class, 'create'])->name('panel.admission');
    Route::post('/members/admission', [MembershipController::class, 'store']);
    Route::get('/members/{member}', [MembershipController::class, 'show']);
    Route::get('/members/{member}/id-card', [MembershipController::class, 'idCard']);
    Route::post('/members/{member}/approve', [MembershipController::class, 'approve']);
    Route::post('/members/{member}/reject', [MembershipController::class, 'reject']);
    Route::post('/members/{member}/cancel', [MembershipController::class, 'cancel']);
    Route::post('/members/{member}/pause', [MembershipController::class, 'pause']);
    Route::post('/members/{member}/resume', [MembershipController::class, 'resume']);
    Route::post('/members/{member}/reallocate', [MembershipController::class, 'reallocate']);
    Route::post('/members/{member}/payment', [MembershipController::class, 'recordPayment']);
    Route::post('/members/{member}/renew', [PaymentController::class, 'renewBackend']);
    Route::post('/members/{member}/charge', [PaymentController::class, 'addCharge']);
    Route::post('/members/{member}/refund', [PaymentController::class, 'addRefund']);
    Route::post('/members/{member}/settle-deposit', [PaymentController::class, 'settleDeposit']);
    Route::get('/receipts/{entry}', [PaymentController::class, 'receiptPanel']);
    Route::get('/collections', [PaymentController::class, 'collections'])->name('panel.collections');
    Route::get('/collections/export', [PaymentController::class, 'exportPayments']);
    Route::post('/collections/branch-settings/{branch}', [PaymentController::class, 'updateBranchSettings']);
    Route::post('/collections/apply-late-fees', [PaymentController::class, 'applyLateFees']);
    Route::get('/waiting-list', [MembershipController::class, 'waitingList'])->name('panel.waiting-list');
    Route::post('/waiting-list/{entry}', [MembershipController::class, 'waitingAction']);

    Route::get('/attendance', [AttendanceController::class, 'panelIndex'])->name('panel.attendance');
    Route::post('/attendance/check-in', [AttendanceController::class, 'manualCheckIn']);
    Route::post('/attendance/{session}/{action}', [AttendanceController::class, 'sessionActionPanel'])
        ->whereIn('action', ['break-start', 'break-end', 'check-out']);
    Route::get('/attendance/export', [AttendanceController::class, 'exportRegister']);
    Route::get('/notices', [NoticeController::class, 'panelIndex'])->name('panel.notices');
    Route::post('/notices', [NoticeController::class, 'storeNotice']);
    Route::post('/notices/{notice}', [NoticeController::class, 'updateNotice']);
    Route::post('/notices/{notice}/delete', [NoticeController::class, 'deleteNotice']);
    Route::post('/holidays', [NoticeController::class, 'storeHoliday']);
    Route::post('/holidays/{holiday}/delete', [NoticeController::class, 'deleteHoliday']);
    Route::get('/complaints', [ComplaintController::class, 'panelIndex'])->name('panel.complaints');
    Route::post('/complaints/{complaint}', [ComplaintController::class, 'updatePanel']);

    Route::get('/expenses', [FinanceController::class, 'expenses'])->name('panel.expenses');
    Route::post('/expenses', [FinanceController::class, 'storeExpense']);
    Route::post('/expenses/{expense}', [FinanceController::class, 'updateExpense']);
    Route::post('/expenses/{expense}/delete', [FinanceController::class, 'deleteExpense']);
    Route::post('/expenses/templates', [FinanceController::class, 'storeTemplate']);
    Route::post('/expenses/templates/{template}/toggle', [FinanceController::class, 'toggleTemplate']);
    Route::post('/expenses/templates/{template}/delete', [FinanceController::class, 'deleteTemplate']);
    Route::get('/reports', [FinanceController::class, 'reports'])->name('panel.reports');
    Route::get('/reports/export', [FinanceController::class, 'exportReports']);
    Route::get('/appearance', [AppearanceController::class, 'index'])->name('panel.appearance');
    Route::post('/appearance', [AppearanceController::class, 'update']);
    Route::post('/appearance/reset', [AppearanceController::class, 'reset']);
    Route::get('/automations', [AutomationController::class, 'index'])->name('panel.automations');
    Route::post('/automations/branches/{branch}', [AutomationController::class, 'updateToggles']);
    Route::post('/automations/run', [AutomationController::class, 'runNow']);
    Route::get('/audit', [AuditController::class, 'index'])->name('panel.audit');

    Route::get('/pricing', [PricingController::class, 'index'])->name('panel.pricing');
    Route::post('/pricing', [PricingController::class, 'update']);
});

// Superadmin parity tools
Route::middleware(['auth', 'role:superadmin'])->prefix('panel')->group(function () {
    Route::get('/owners', [OwnerController::class, 'index'])->name('panel.owners');
    Route::post('/owners', [OwnerController::class, 'store']);
    Route::post('/owners/{owner}', [OwnerController::class, 'update']);
    Route::post('/owners/{owner}/reset-password', [OwnerController::class, 'resetPassword']);
});
Route::middleware(['auth', 'role:superadmin,owner'])->prefix('panel')->group(function () {
    Route::get('/managers', [ManagerController::class, 'index'])->name('panel.managers');
    Route::post('/managers', [ManagerController::class, 'store']);
    Route::post('/managers/{manager}', [ManagerController::class, 'update']);
});

// Branch QR check-in (token printed at the door)
Route::get('/checkin/{token}', [AttendanceController::class, 'qrCheckIn'])->name('checkin.qr');

// Razorpay webhook (signature-verified in controller)
Route::post('/webhooks/razorpay', [PaymentController::class, 'razorpayWebhook']);
