<?php

use App\Http\Controllers\NotificationController;
use App\Http\Controllers\SuperAdmin\AdminUserController;
use App\Http\Controllers\SuperAdmin\BannerWinnerController;
use App\Http\Controllers\SuperAdmin\CashPaymentApprovalController;
use App\Http\Controllers\SuperAdmin\CompanyDeliveryController;
use App\Http\Controllers\SuperAdmin\CompanyWalletController;
use App\Http\Controllers\SuperAdmin\CompensationManagementController;
use App\Http\Controllers\SuperAdmin\DashboardNoticeController;
use App\Http\Controllers\SuperAdmin\DrawManagementController;
use App\Http\Controllers\SuperAdmin\DrawSettingsController;
use App\Http\Controllers\SuperAdmin\DummyEntryAssignmentController;
use App\Http\Controllers\SuperAdmin\DummyEntrySettingsController;
use App\Http\Controllers\SuperAdmin\EarningsVerificationController;
use App\Http\Controllers\SuperAdmin\FinancialSummaryController;
use App\Http\Controllers\SuperAdmin\LandingHeroController;
use App\Http\Controllers\SuperAdmin\MaintenanceController;
use App\Http\Controllers\SuperAdmin\MemberManagementController;
use App\Http\Controllers\SuperAdmin\MemberRestrictionController;
use App\Http\Controllers\SuperAdmin\MembershipPlanController;
use App\Http\Controllers\SuperAdmin\MetalRateController;
use App\Http\Controllers\SuperAdmin\PaymentSettingsController;
use App\Http\Controllers\SuperAdmin\PayoutRequestController;
use App\Http\Controllers\SuperAdmin\PayoutTdsSettingsController;
use App\Http\Controllers\SuperAdmin\PrivateDocumentController;
use App\Http\Controllers\SuperAdmin\ProfileChangeRequestController;
use App\Http\Controllers\SuperAdmin\RateBookingRequestController;
use App\Http\Controllers\SuperAdmin\ReportsController;
use App\Http\Controllers\SuperAdmin\RestockShipmentsController;
use App\Http\Controllers\SuperAdmin\RuleVersionController;
use App\Http\Controllers\SuperAdmin\StoreEmiBookingController;
use App\Http\Controllers\SuperAdmin\StoreManagementController;
use App\Http\Controllers\SuperAdmin\StoreWalletManagementController;
use App\Http\Controllers\SuperAdmin\UplineEarningsController;
use Illuminate\Support\Facades\Route;

// DOMAIN_LOGIC.md §2 (29-09-2026): the company portal is shared by Super Admin and the company Admin; the few
// Super-Admin-only pages sit in the nested `role:super_admin` groups below.
Route::middleware(['auth', 'role:super_admin,admin'])->prefix('super-admin')->name('super-admin.')->group(function () {
    // T-244 — the Hinglish Help / Guide (Super-Admin-only topics hidden for the company Admin on the page).
    Route::inertia('help', 'super-admin/help')->name('help');

    Route::get('cash-payments', [CashPaymentApprovalController::class, 'index'])->name('cash-payments.index');
    Route::post('cash-payments/{payment}/approve', [CashPaymentApprovalController::class, 'approve'])->name('cash-payments.approve');
    Route::post('cash-payments/{payment}/reject', [CashPaymentApprovalController::class, 'reject'])->name('cash-payments.reject');

    // T-206 — private proof files (GPay/UPI screenshot, bank proof), never on the public disk.
    Route::get('payments/{payment}/screenshot', [PrivateDocumentController::class, 'paymentScreenshot'])->name('payments.screenshot');
    Route::get('members/{member}/bank-proof', [PrivateDocumentController::class, 'bankProof'])->name('members.bank-proof');

    // T-140 — Notifications page (cash payments awaiting approval, requests, ...).
    Route::get('notifications', [NotificationController::class, 'index'])->defaults('portal', 'super-admin')->name('notifications.index');

    // S02 — Admin Users & Permissions.
    Route::get('admin-users', [AdminUserController::class, 'index'])->name('admin-users.index');
    Route::post('admin-users/find-member', [AdminUserController::class, 'findMember'])->name('admin-users.find-member');
    Route::post('admin-users', [AdminUserController::class, 'store'])->name('admin-users.store');
    Route::patch('admin-users/{admin_user}', [AdminUserController::class, 'update'])->name('admin-users.update');

    // S03 — Compensation Rule Versions (also Admin Compensation Management's config page, see below).
    // T-132 (20-09-2026) — the compensation % are the most sensitive setting in the product, so both the page and the publish endpoint
    // require the Super Admin's own password re-entered within the last 5 minutes (300 s; `password.confirm`'s app-wide default is 3 h).
    // Super Admin only (29-09-2026): Rule Versions, Dummy Entry Settings/Assignment, Financial Summary.
    Route::middleware('role:super_admin')->group(function () {
        // Opening the page redirects to the password screen; a save past the 5 minutes instead asks for the password
        // inside the form (`password.fresh`, 26-11-2026), so a filled form is never lost on the way.
        Route::middleware('password.confirm:password.confirm,300')->group(function () {
            Route::get('rule-versions', [RuleVersionController::class, 'index'])->name('rule-versions.index');

            // T-237 — Membership Plans (DOMAIN_LOGIC.md §3.3): prices are as sensitive as the compensation rules.
            Route::get('membership-plans', [MembershipPlanController::class, 'index'])->name('membership-plans.index');
        });

        Route::middleware('password.fresh:300')->group(function () {
            Route::post('rule-versions', [RuleVersionController::class, 'store'])->name('rule-versions.store');
            Route::post('membership-plans', [MembershipPlanController::class, 'store'])->name('membership-plans.store');
            Route::patch('membership-plans/{plan}', [MembershipPlanController::class, 'update'])->name('membership-plans.update');
        });

        // T-196 — company GPay/UPI details (UPI ID + QR) shown on every payment step.
        Route::get('payment-settings', [PaymentSettingsController::class, 'index'])->name('payment-settings.index');
        Route::post('payment-settings', [PaymentSettingsController::class, 'update'])->name('payment-settings.update');

        // S04 — Daily Dummy Entry Settings.
        Route::get('dummy-entry-settings', [DummyEntrySettingsController::class, 'index'])->name('dummy-entry-settings.index');
        Route::post('dummy-entry-settings', [DummyEntrySettingsController::class, 'update'])->name('dummy-entry-settings.update');
        Route::post('dummy-entry-settings/generate', [DummyEntrySettingsController::class, 'generateNow'])->name('dummy-entry-settings.generate');

        // S05 — Dummy Entry Assignment.
        Route::get('dummy-entry-assignment', [DummyEntryAssignmentController::class, 'index'])->name('dummy-entry-assignment.index');
        Route::post('dummy-entry-assignment', [DummyEntryAssignmentController::class, 'store'])->name('dummy-entry-assignment.store');

        Route::get('financial-summary', [FinancialSummaryController::class, 'index'])->name('financial-summary.index');

        // T-238 — Upline Earnings: every earning that went up the network because of one member (DOMAIN_LOGIC.md §12.3).
        Route::get('upline-earnings', [UplineEarningsController::class, 'index'])->name('upline-earnings.index');

        // Only a Super Admin can create a company Admin.
        Route::post('company-admins', [AdminUserController::class, 'storeCompanyAdmin'])->name('company-admins.store');

        // T-174 — System Maintenance (insert an entry directly under the root).
        Route::get('maintenance', [MaintenanceController::class, 'index'])->name('maintenance.index');
        Route::post('maintenance', [MaintenanceController::class, 'store'])->name('maintenance.store');

        // T-231 — Payout Hold and Account Block (DOMAIN_LOGIC.md §2.3). Each change re-asks the password.
        Route::get('member-restrictions', [MemberRestrictionController::class, 'index'])->name('member-restrictions.index');
        Route::post('member-restrictions/apply', [MemberRestrictionController::class, 'apply'])->name('member-restrictions.apply');
        Route::post('member-restrictions/lift', [MemberRestrictionController::class, 'lift'])->name('member-restrictions.lift');

        // T-252 — move a not-yet-active member to a new sponsor and/or side (DOMAIN_LOGIC.md §3.5); asks the password
        // inside the dialog when the last confirmation is older than 5 minutes.
        Route::post('members/{member}/change-placement', [MemberManagementController::class, 'changePlacement'])
            ->middleware('password.fresh:300')
            ->name('members.change-placement');
    });

    // S06 — Draw Master Settings + Admin Draw Management.
    Route::get('draw-settings', [DrawSettingsController::class, 'index'])->name('draw-settings.index');
    Route::post('draw-settings', [DrawSettingsController::class, 'update'])->name('draw-settings.update');
    Route::get('draw-management', [DrawManagementController::class, 'index'])->name('draw-management.index');
    Route::post('draw-management/{execution}/reconcile', [DrawManagementController::class, 'reconcile'])->name('draw-management.reconcile');
    Route::post('draw-management/groups/{group}/month-prize', [DrawManagementController::class, 'setMonthPrize'])->name('draw-management.month-prize');
    Route::post('draw-management/groups/{group}/manual-result', [DrawManagementController::class, 'recordManualResult'])->name('draw-management.manual-result');

    // S07 — Gold & Silver Rate Settings.
    Route::get('metal-rates', [MetalRateController::class, 'index'])->name('metal-rates.index');
    Route::post('metal-rates', [MetalRateController::class, 'store'])->name('metal-rates.store');

    // S08 — Payout & TDS Settings.
    Route::get('payout-tds-settings', [PayoutTdsSettingsController::class, 'index'])->name('payout-tds-settings.index');
    Route::post('payout-tds-settings', [PayoutTdsSettingsController::class, 'update'])->name('payout-tds-settings.update');

    // T-115 — Public landing page's editable hero copy.
    Route::get('landing-hero', [LandingHeroController::class, 'index'])->name('landing-hero.index');
    Route::post('landing-hero', [LandingHeroController::class, 'update'])->name('landing-hero.update');

    // T-245 — offers, events and notices on the member dashboard (Super Admin and company Admin).
    Route::get('dashboard-notices', [DashboardNoticeController::class, 'index'])->name('dashboard-notices.index');
    Route::post('dashboard-notices', [DashboardNoticeController::class, 'store'])->name('dashboard-notices.store');
    Route::patch('dashboard-notices/{notice}', [DashboardNoticeController::class, 'update'])->name('dashboard-notices.update');
    Route::delete('dashboard-notices/{notice}', [DashboardNoticeController::class, 'destroy'])->name('dashboard-notices.destroy');

    // T-248 — draw winners shown on the member login banner (display only; Super Admin and company Admin).
    Route::get('banner-winners', [BannerWinnerController::class, 'index'])->name('banner-winners.index');
    Route::post('banner-winners', [BannerWinnerController::class, 'store'])->name('banner-winners.store');
    Route::patch('banner-winners/{winner}', [BannerWinnerController::class, 'update'])->name('banner-winners.update');
    Route::delete('banner-winners/{winner}', [BannerWinnerController::class, 'destroy'])->name('banner-winners.destroy');

    // S09 — Store Management.
    Route::get('store-management', [StoreManagementController::class, 'index'])->name('store-management.index');
    Route::post('store-management', [StoreManagementController::class, 'store'])->name('store-management.store');
    Route::get('store-management/{store}', [StoreManagementController::class, 'show'])->name('store-management.show');
    Route::post('store-management/{store}/reassign-owner', [StoreManagementController::class, 'reassignOwner'])->name('store-management.reassign-owner');
    Route::post('store-management/{store}/reset-password', [StoreManagementController::class, 'resetPassword'])->name('store-management.reset-password');
    Route::post('store-management/{store}/status', [StoreManagementController::class, 'updateStatus'])->name('store-management.status');
    Route::post('store-management/{store}/inventory', [StoreManagementController::class, 'allocateInventory'])->name('store-management.inventory.store');

    // S10 — Store Wallet Management.
    Route::get('store-wallets', [StoreWalletManagementController::class, 'index'])->name('store-wallets.index');
    Route::get('store-wallets/{store}', [StoreWalletManagementController::class, 'show'])->name('store-wallets.show');
    Route::post('store-wallets/{store}/topup', [StoreWalletManagementController::class, 'topup'])->name('store-wallets.topup');

    // Restock Shipments (T-152, DOMAIN_LOGIC.md §16.12).
    Route::get('restock-shipments', [RestockShipmentsController::class, 'index'])->name('restock-shipments.index');
    Route::post('restock-shipments/{shipment}/send', [RestockShipmentsController::class, 'markSent'])->name('restock-shipments.send');

    // Company Wallet (T-153, DOMAIN_LOGIC.md §12.2(b)).
    Route::get('company-wallet', [CompanyWalletController::class, 'index'])->name('company-wallet.index');
    Route::post('company-wallet/top-up', [CompanyWalletController::class, 'topUp'])->name('company-wallet.top-up');

    // Admin Member Management.
    Route::get('members', [MemberManagementController::class, 'index'])->name('members.index');
    Route::get('members/export', [MemberManagementController::class, 'export'])->name('members.export');
    Route::get('members/{member}', [MemberManagementController::class, 'show'])->name('members.show');
    Route::patch('members/{member}', [MemberManagementController::class, 'update'])->name('members.update');
    Route::patch('members/{member}/reset-password', [MemberManagementController::class, 'resetPassword'])->name('members.reset-password');
    // T-242 — Super Admin or the company Admin records a member's cash EMI received at the office.
    Route::post('members/{member}/record-cash-emi', [MemberManagementController::class, 'recordCashEmi'])->name('members.record-cash-emi');
    Route::post('members/{member}/verify-bank-detail', [MemberManagementController::class, 'verifyBankDetail'])->name('members.verify-bank-detail');
    Route::post('members/{member}/revert-current-rate', [MemberManagementController::class, 'revertCurrentRate'])->name('members.revert-current-rate');
    // T-251 — Super Admin or the company Admin adds IDs for this member's person (DOMAIN_LOGIC.md §3.4).
    Route::post('members/{member}/add-ids', [MemberManagementController::class, 'addIds'])->name('members.add-ids');
    // T-256 — Super Admin or the company Admin deletes a not-yet-active ID with its request (DOMAIN_LOGIC.md §2.2a);
    // asks the password inside the dialog when the last confirmation is older than 5 minutes.
    Route::delete('members/{member}', [MemberManagementController::class, 'destroy'])
        ->middleware('password.fresh:300')
        ->name('members.destroy');

    // Company plan-jewellery delivery + bills (T-171).
    Route::get('company-deliveries', [CompanyDeliveryController::class, 'index'])->name('company-deliveries.index');
    Route::post('company-deliveries', [CompanyDeliveryController::class, 'store'])->name('company-deliveries.store');
    Route::get('company-deliveries/{delivery}/invoice', [CompanyDeliveryController::class, 'invoice'])->name('company-deliveries.invoice');
    Route::get('store-sales/{sale}/invoice', [CompanyDeliveryController::class, 'storeSaleInvoice'])->name('store-sales.invoice');

    // Current Rate booking requests (T-166).
    Route::get('rate-booking-requests', [RateBookingRequestController::class, 'index'])->name('rate-booking-requests.index');
    Route::post('rate-booking-requests/{bookingRequest}/approve', [RateBookingRequestController::class, 'approve'])->name('rate-booking-requests.approve');
    Route::post('rate-booking-requests/{bookingRequest}/cancel', [RateBookingRequestController::class, 'cancel'])->name('rate-booking-requests.cancel');

    // Repurchase on EMI requests (T-185a).
    Route::get('store-emi-bookings', [StoreEmiBookingController::class, 'index'])->name('store-emi-bookings.index');
    Route::post('store-emi-bookings/{booking}/approve', [StoreEmiBookingController::class, 'approve'])->name('store-emi-bookings.approve');
    Route::post('store-emi-bookings/{booking}/cancel', [StoreEmiBookingController::class, 'cancel'])->name('store-emi-bookings.cancel');

    // Admin Compensation Management.
    Route::get('compensation/config', [CompensationManagementController::class, 'config'])->name('compensation.config');
    Route::get('compensation/audit', [CompensationManagementController::class, 'audit'])->name('compensation.audit');
    Route::get('earnings-verification', [EarningsVerificationController::class, 'index'])->name('earnings-verification.index');

    // T-109 — Payout Requests queue (ProcessPayoutRequest/FailPayoutRequest/RejectPayoutRequest have existed since T-009 with no page wired to them).
    Route::get('payout-requests', [PayoutRequestController::class, 'index'])->name('payout-requests.index');
    Route::post('payout-requests/{payout_request}/process', [PayoutRequestController::class, 'process'])->name('payout-requests.process');
    Route::post('payout-requests/{payout_request}/fail', [PayoutRequestController::class, 'fail'])->name('payout-requests.fail');
    Route::post('payout-requests/{payout_request}/reject', [PayoutRequestController::class, 'reject'])->name('payout-requests.reject');
    Route::post('payout-requests/{payout_request}/cancel', [PayoutRequestController::class, 'cancel'])->name('payout-requests.cancel');

    // T-109 — Profile Change Requests queue (Approve/RejectProfileChangeRequest have existed since T-012 with no page wired to them).
    Route::get('profile-change-requests', [ProfileChangeRequestController::class, 'index'])->name('profile-change-requests.index');
    Route::post('profile-change-requests/{profile_change_request}/approve', [ProfileChangeRequestController::class, 'approve'])->name('profile-change-requests.approve');
    Route::post('profile-change-requests/{profile_change_request}/reject', [ProfileChangeRequestController::class, 'reject'])->name('profile-change-requests.reject');

    // T-018 — Reports (full cross-role, cross-module catalog + queued exports).
    Route::get('reports', [ReportsController::class, 'index'])->name('reports.index');
    Route::post('reports', [ReportsController::class, 'store'])->name('reports.store');
    Route::get('reports/{export}/download', [ReportsController::class, 'download'])->name('reports.download');
});
