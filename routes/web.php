<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AdminEmailController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookDemoController;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\ConsultantController;
use App\Http\Controllers\DemoAdminController;
use App\Http\Controllers\DemoController;
use App\Http\Controllers\DocumentCodeCheckController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\DocumentListExportController;
use App\Http\Controllers\FormsManualController;
use App\Http\Controllers\HelpController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MsManualController;
use App\Http\Controllers\RiskController;
use App\Http\Controllers\RiskDashboardController;
use App\Http\Controllers\RiskExportController;
use App\Http\Controllers\RiskMatrixSettingController;
use App\Http\Controllers\SectionsController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\SoarController;
use App\Http\Controllers\SupportDocumentController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\ResetPasswordController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/', [HomeController::class, 'welcome'])->name('welcome');
    Route::get('/faqs', [HomeController::class, 'faqs'])->name('faqs');
    Route::get('/pricing', [HomeController::class, 'pricing'])->name('pricing');
    Route::get('/book-demo', [BookDemoController::class, 'index'])->name('demo.index');
    Route::post('/book-demo', [BookDemoController::class, 'store'])->name('demo.store');
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);

    Route::get('/forgot-password', [ForgotPasswordController::class, 'create'])
        ->name('password.request');

    Route::post('/forgot-password', [ForgotPasswordController::class, 'store'])
        ->name('password.email');

    Route::get('/reset-password/{token}', [ResetPasswordController::class, 'create'])
        ->name('password.reset');

    Route::post('/reset-password', [ResetPasswordController::class, 'store'])
        ->name('password.update');
});

// Signed, expiring link printed by `php artisan demo:create`. Deliberately outside
// the guest group so it also works in a browser that's already logged in.
Route::get('/demo/{company}/enter', [DemoController::class, 'enter'])
    ->middleware(['signed', 'throttle:20,1'])
    ->name('demo.enter');

Route::get('/auth-check', function () {
    return response()->json(['ok' => true]);
})->middleware(['auth', 'active-account']);

Route::middleware(['auth', 'active-account', 'nocache', 'client-context', 'demo-guard'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::post('/demo/switch', [DemoController::class, 'switchPersona'])->name('demo.switch');

    Route::get('/dashboard', [HomeController::class, 'index'])->name('dashboard')->middleware('auth');
    // Route::get('/dashboard', function () {return redirect('/');})->middleware('auth');

    // ===== Document Routes =====
    Route::get('/documents', [DocumentController::class, 'index'])->name('document.index');
    Route::get('/documents/system-procedures', [DocumentController::class, 'system_procedures'])->name('document.system_procedures');
    Route::get('/documents/system-procedures/data', [DocumentController::class, 'getDocuments'])->name('documents.system_procedures.data');
    Route::get('/documents/system-procedures/export', [DocumentListExportController::class, 'systemProcedures'])->name('document.system_procedures.export');
    Route::get('/documents/system-procedures/create', [DocumentController::class, 'sp_create'])->name('document.system_procedures.create');
    Route::post('/documents/system-procedures', [DocumentController::class, 'sp_store'])->name('document.system_procedures.store');

    Route::get('/documents/system-procedures/{doc}/view-pdf', [DocumentController::class, 'sp_view'])->name('document.system_procedures.view_pdf');

    Route::get('/documents/system-procedures/{doc}/edit', [DocumentController::class, 'sp_edit'])->name('document.system_procedures.edit');
    Route::put('/documents/system-procedures/{doc}', [DocumentController::class, 'sp_update'])->name('document.system_procedures.update');
    Route::put('/documents/system-procedures/{doc}/sendForReview', [DocumentController::class, 'sp_forReview'])->name('document.system_procedures.forReview');
    Route::put('/documents/system-procedures/{doc}/reviewDecision', [DocumentController::class, 'sp_reviewPassOrFail'])->name('document.system_procedures.reviewPassOrFail');
    Route::put('/documents/system-procedures/{doc}/approvalDecision', [DocumentController::class, 'sp_approveOrNot'])->name('document.system_procedures.approveOrNot');

    Route::put('/documents/system-procedures/{doc}/assign-code', [DocumentController::class, 'assignCode'])->name('document.system_procedures.assignCode');

    Route::delete('/documents/{doc}', [DocumentController::class, 'destroy'])->name('document.system_procedures.destroy');

    Route::get('section/documents', [DocumentController::class, 'getSectionDocuments']);

    Route::get('/documents/sytem-procedures/section/{code}/revision-history', [DocumentController::class, 'sp_document_history'])->name('document.system_procedures.rev_history');

    Route::get('/documents/system-procedures/{doc}/dirf/edit', [DocumentController::class, 'dirf_edit'])->name('document.system_procedures.dirf_edit');
    Route::put('/documents/system-procedures/{doc}/dirf/update', [DocumentController::class, 'dirf_update'])->name('document.system_procedures.dirf_update');
    Route::get('/documents/system-procedures/{doc}/dirf', [DocumentController::class, 'dirf_generate'])->name('document.system_procedures.dirf_generate');
    Route::get('/documents/system-procedures/{doc}/comment', [DocumentController::class, 'showCommentForm'])->name('document.system_procedures.showComment');
    Route::get('/documents/system-procedures/{doc}/preview', [DocumentController::class, 'preview'])->name('document.system_procedures.sp_preview');
    Route::get('/documents/system-procedures/{doc}/download-word', [DocumentController::class, 'sp_download_word'])->name('document.system_procedures.download_word');
    Route::post('/documents/system-procedures/{doc}/comment', [DocumentController::class, 'storeComment'])->name('document.system_procedures.storeComment');

    Route::post('/documents/system-procedures/{doc}/acknowledge-receipt', [DocumentController::class, 'acknowledgeReceipt'])->name('document.system_procedures.acknowledge_receipt');
    Route::post('/documents/system-procedures/{doc}/acknowledge-orientation', [DocumentController::class, 'acknowledgeOrientation'])->name('document.system_procedures.acknowledge_orientation');
    Route::post('/documents/{doc}/distribution/sync', [DocumentController::class, 'syncDistributionUsers'])
    ->name('document.distribution.sync');

    Route::get('/users/search', [UserController::class, 'search']);

    Route::put('/document/system-procedures/{section}', [SectionsController::class, 'update'])->name('document.system_procedures_section.update');

    Route::get('/documents/ms-manual', [MsManualController::class, 'index'])->name('document.ms_manual.index');
    Route::get('/documents/ms-manual/create', [MsManualController::class, 'create'])->name('document.ms_manual.create');
    Route::post('/documents/ms-manual', [MsManualController::class, 'store'])->name('document.ms_manual.store');
    Route::get('/documents/ms-manual/{doc}', [MsManualController::class, 'view'])->name('document.ms_manual.view');
    Route::get('/documents/ms-manual/{doc}/edit', [MsManualController::class, 'edit'])->name('document.ms_manual.edit');
    Route::put('/documents/ms-manual/{doc}', [MsManualController::class, 'update'])->name('document.ms_manual.update');
    Route::put('/documents/ms-manual/{doc}/sendForReview', [MsManualController::class, 'sp_forReview'])->name('document.ms_manual.forReview');
    Route::put('/documents/ms-manual/{doc}/reviewDecision', [MsManualController::class, 'sp_reviewPassOrFail'])->name('document.ms_manual.reviewPassOrFail');
    Route::put('/documents/ms-manual/{doc}/approvalDecision', [MsManualController::class, 'sp_approveOrNot'])->name('document.ms_manual.approveOrNot');

    Route::get('/documents/ms-manual/{doc}/revision-history', [MsManualController::class, 'ms_document_history'])->name('document.ms_manual.rev_history');
    Route::delete('/documents/ms-manual/{doc}/destroy', [MsManualController::class, 'destroy'])->name('document.ms_manual.destroy');

    Route::get('/documents/support-documents', [SupportDocumentController::class, 'index'])->name('document.support_document.index');
    Route::get('/documents/support-documents/export', [DocumentListExportController::class, 'supportDocuments'])->name('document.support_document.export');
    Route::get('/documents/support-documents/create', [SupportDocumentController::class, 'create'])->name('document.support_document.create');
    Route::get('/documents/support-documents/check-code', [DocumentCodeCheckController::class, 'supportDocuments'])->name('document.support_document.checkCode');
    Route::post('/documents/support-documents', [SupportDocumentController::class, 'store'])->name('document.support_document.store');
    Route::get('/documents/support-documents/{doc}', [SupportDocumentController::class, 'view'])->name('document.support_document.view');
    Route::get('/documents/support-documents/{doc}/edit', [SupportDocumentController::class, 'edit'])->name('document.support_document.edit');
    Route::put('/documents/support-documents/{doc}', [SupportDocumentController::class, 'update'])->name('document.support_document.update');
    Route::put('/documents/support-documents/{doc}/sendForReview', [SupportDocumentController::class, 'forReview'])->name('document.support_document.forReview');
    Route::put('/documents/support-documents/{doc}/reviewDecision', [SupportDocumentController::class, 'reviewPassOrFail'])->name('document.support_document.reviewPassOrFail');
    Route::put('/documents/support-documents/{doc}/approvalDecision', [SupportDocumentController::class, 'approveOrNot'])->name('document.support_document.approveOrNot');
    Route::put('/documents/support-documents/{doc}/assign-code', [SupportDocumentController::class, 'assignCode'])->name('document.support_document.assignCode');

    Route::get('/documents/support-documents/section/{code}/revision-history', [SupportDocumentController::class, 'revisionHistory'])->name('document.support_document.rev_history');
    Route::delete('/documents/support-documents/{doc}/destroy', [SupportDocumentController::class, 'destroy'])->name('document.support_document.destroy');
    Route::get('section/sp/documents', [SupportDocumentController::class, 'getSpSectionDocuments']);

    Route::get('/documents/forms', [FormsManualController::class, 'index'])->name('document.forms.index');
    Route::get('/documents/forms/export', [DocumentListExportController::class, 'forms'])->name('document.forms.export');
    Route::get('/documents/forms/create', [FormsManualController::class, 'create'])->name('document.forms.create');
    Route::get('/documents/forms/check-code', [DocumentCodeCheckController::class, 'forms'])->name('document.forms.checkCode');
    Route::post('/documents/forms', [FormsManualController::class, 'store'])->name('document.forms.store');
    Route::get('/documents/forms/{doc}', [FormsManualController::class, 'view'])->name('document.forms.view');
    Route::get('/documents/forms/{doc}/edit', [FormsManualController::class, 'edit'])->name('document.forms.edit');
    Route::put('/documents/forms/{doc}', [FormsManualController::class, 'update'])->name('document.forms.update');
    Route::put('/documents/forms/{doc}/sendForReview', [FormsManualController::class, 'forReview'])->name('document.forms.forReview');
    Route::put('/documents/forms/{doc}/reviewDecision', [FormsManualController::class, 'reviewPassOrFail'])->name('document.forms.reviewPassOrFail');
    Route::put('/documents/forms/{doc}/approvalDecision', [FormsManualController::class, 'approveOrNot'])->name('document.forms.approveOrNot');
    Route::put('/documents/forms/{doc}/assign-code', [FormsManualController::class, 'assignCode'])->name('document.forms.assignCode');
    Route::get('/documents/forms/section/{code}/revision-history', [FormsManualController::class, 'revisionHistory'])->name('document.forms.rev_history');
    Route::delete('/documents/forms/{doc}/destroy', [FormsManualController::class, 'destroy'])->name('document.forms.destroy');
    Route::get('section/form/documents', [FormsManualController::class, 'getFormsSectionDocuments']);

    // Risk Management is for FCU's own space only for now (see the risk-module gate).
    Route::middleware('can:risk-module')->group(function () {
        // ===== Risk Management Routes =====
        Route::get('/risk-management', [RiskController::class, 'index'])->name('risk.index');
        Route::get('/risk-management/dashboard', [RiskDashboardController::class, 'index'])->name('risk.dashboard');
        Route::get('/risk-management/create', [RiskController::class, 'create'])->name('risk.create');
        Route::post('/risk-management', [RiskController::class, 'store'])->name('risk.store');
        Route::get('/risk-management/export/pdf', [RiskExportController::class, 'pdfRegister'])->name('risk.export.pdf');
        Route::get('/risk-management/export/csv', [RiskExportController::class, 'csv'])->name('risk.export.csv');

        Route::get('/risk-management/{risk}', [RiskController::class, 'show'])->name('risk.show');
        Route::get('/risk-management/{risk}/edit', [RiskController::class, 'edit'])->name('risk.edit');
        Route::put('/risk-management/{risk}', [RiskController::class, 'update'])->name('risk.update');
        Route::delete('/risk-management/{risk}', [RiskController::class, 'destroy'])->name('risk.destroy');
        Route::get('/risk-management/{risk}/history', [RiskController::class, 'history'])->name('risk.history');
        Route::get('/risk-management/{risk}/export/pdf', [RiskExportController::class, 'pdfSingle'])->name('risk.export.pdf.single');

        Route::post('/risk-management/{risk}/assessments', [RiskController::class, 'storeAssessment'])->name('risk.assessments.store');
        Route::post('/risk-management/{risk}/treatments', [RiskController::class, 'storeTreatment'])->name('risk.treatments.store');
        Route::put('/risk-management/{risk}/treatments/{treatment}/status', [RiskController::class, 'updateTreatmentStatus'])->name('risk.treatments.status');
        Route::put('/risk-management/{risk}/treatments/{treatment}/verify', [RiskController::class, 'verifyTreatment'])->name('risk.treatments.verify');
        Route::put('/risk-management/{risk}/close', [RiskController::class, 'close'])->name('risk.close');

        Route::get('/risk-management-matrix-settings', [RiskMatrixSettingController::class, 'edit'])->name('risk.matrix-settings.edit');
        Route::put('/risk-management-matrix-settings', [RiskMatrixSettingController::class, 'update'])->name('risk.matrix-settings.update');

        // ===== SOAR Routes =====
        Route::get('/soar', [SoarController::class, 'index'])->name('soar.index');
        Route::post('/soar', [SoarController::class, 'store'])->name('soar.store');
        Route::put('/soar/{soar}', [SoarController::class, 'update'])->name('soar.update');
        Route::delete('/soar/{soar}', [SoarController::class, 'destroy'])->name('soar.destroy');
        Route::post('/soar/{soar}/generate-risk', [SoarController::class, 'generateRisk'])->name('soar.generateRisk');
    });

    // Profile Routes
    Route::get('/profie/{user}/edit', [UserController::class, 'profile'])->name('profile.edit');
    Route::put('/profile/{user}', [UserController::class, 'update'])->name('profile.update');
    Route::put('/profile/{user}/password', [UserController::class, 'updatePassword'])->name('profile.password.update');

    // Help Routes
    Route::get('/help', [HelpController::class, 'index'])->name('help.index');
    Route::get('/help/{article}', [HelpController::class, 'show'])->name('help.show');

    // ADMIN ROUTES
    Route::get('/admin', [AdminController::class, 'index'])->name('admin.index');

    Route::get('/admin/emails', [AdminEmailController::class, 'create'])->name('admin.emails.create');
    Route::post('/admin/emails', [AdminEmailController::class, 'send'])->name('admin.emails.send');

    Route::get('/admin/demos', [DemoAdminController::class, 'index'])->name('admin.demos.index');
    Route::post('/admin/demos', [DemoAdminController::class, 'store'])->name('admin.demos.store');
    Route::put('/admin/demos/{demo}/extend', [DemoAdminController::class, 'extend'])->name('admin.demos.extend');
    Route::put('/admin/demos/{demo}/end', [DemoAdminController::class, 'end'])->name('admin.demos.end');
    Route::post('/admin/demos/{demo}/send', [DemoAdminController::class, 'send'])->name('admin.demos.send');

    Route::get('/admin/clients/onboard', [ClientController::class, 'create'])->name('admin.client.create');
    Route::post('/admin/clients/onboard', [ClientController::class, 'store'])->name('admin.client.store');
    Route::get('/admin/clients/{client}/view', [ClientController::class, 'view'])->name('admin.client.view');
    Route::get('/admin/clients/{client}/edit', [ClientController::class, 'edit'])->name('admin.client.edit');
    Route::put('/admin/clients/{client}', [ClientController::class, 'update'])->name('admin.client.update');
    Route::post('/admin/clients/{client}/sections', [ClientController::class, 'storeSection'])->name('admin.client.sections.store');
    Route::put('/admin/clients/{client}/sections/{section}', [ClientController::class, 'updateSection'])->name('admin.client.sections.update');

    Route::put('/admin/clients/{client}/users/{user}/status', [ClientController::class, 'toggleUserStatus'])->name('admin.client.users.status');
    Route::post('/admin/clients/{client}/invite', [ClientController::class, 'invite'])->name('admin.client.invite');
    Route::post('/invitations/{invitation}/send', [ClientController::class, 'send'])->name('admin.client.send-invite');

    Route::post('/admin/clients/{client}/consultants', [ClientController::class, 'assignConsultant'])->name('admin.client.consultants.assign');
    Route::put('/admin/clients/consultants/{clientUser}/revoke', [ClientController::class, 'revokeConsultant'])->name('admin.client.consultants.revoke');

    // CONSULTANT ROUTES
    Route::get('/consultant/clients', [ConsultantController::class, 'index'])->name('consultant.clients');
    Route::post('/consultant/clients/{client}/enter', [ConsultantController::class, 'enter'])->name('consultant.clients.enter');
    Route::post('/consultant/exit', [ConsultantController::class, 'exit'])->name('consultant.exit');

    Route::get('/activity-logs', [HomeController::class, 'showLogs'])->name('activity.index');

    Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index');
    Route::put('/settings', [SettingsController::class, 'update'])->name('settings.update');
});


