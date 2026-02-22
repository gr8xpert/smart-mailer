<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\TwoFactorController;
use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboard;
use App\Http\Controllers\Admin\ClientController as AdminClientController;
use App\Http\Controllers\Admin\PlanController as AdminPlanController;
use App\Http\Controllers\Admin\GlobalSuppressionController;
use App\Http\Controllers\Client\DashboardController as ClientDashboard;
use App\Http\Controllers\Client\ContactController;
use App\Http\Controllers\Client\ListController;
use App\Http\Controllers\Client\TemplateController;
use App\Http\Controllers\Client\CampaignController;
use App\Http\Controllers\Client\AutomationController;
use App\Http\Controllers\Client\AnalyticsController;
use App\Http\Controllers\Client\TeamController;
use App\Http\Controllers\Client\SmtpAccountController;
use App\Http\Controllers\Client\BrandKitController;
use App\Http\Controllers\Client\ImageLibraryController;
use App\Http\Controllers\Client\SettingsController;
use App\Http\Controllers\Client\BillingController;
use App\Http\Controllers\Api\N8nCallbackController;
use App\Http\Controllers\Api\TrackingController;
use App\Http\Controllers\Api\UnsubscribeController;
use Illuminate\Support\Facades\Route;

// ─── Public Routes ────────────────────────────────────────────────────────────

Route::get('/', function () {
    return redirect()->route('login');
});


// Auth
Route::get('/login',          [LoginController::class, 'show'])->name('login');
Route::post('/login',         [LoginController::class, 'login'])->name('login.post');
Route::post('/logout',        [LoginController::class, 'logout'])->name('logout');
Route::get('/register',       [RegisterController::class, 'show'])->name('register');
Route::post('/register',      [RegisterController::class, 'register'])->name('register.post');
Route::get('/forgot-password',[ForgotPasswordController::class, 'show'])->name('password.request');
Route::post('/forgot-password',[ForgotPasswordController::class, 'send'])->name('password.email');
Route::get('/reset-password/{token}', [ForgotPasswordController::class, 'showReset'])->name('password.reset');
Route::post('/reset-password',[ForgotPasswordController::class, 'reset'])->name('password.update');

// 2FA
Route::get('/2fa',            [TwoFactorController::class, 'show'])->name('2fa.show');
Route::post('/2fa',           [TwoFactorController::class, 'verify'])->name('2fa.verify');

// Email Verification
Route::get('/email/verify',   function () { return view('auth.verify-email'); })
    ->middleware('auth')->name('verification.notice');
Route::get('/email/verify/{id}/{hash}', function (\Illuminate\Foundation\Auth\EmailVerificationRequest $request) {
    $request->fulfill();
    return redirect()->route('dashboard.home');
})->middleware(['auth', 'signed'])->name('verification.verify');
Route::post('/email/verification-notification', function (\Illuminate\Http\Request $request) {
    $request->user()->sendEmailVerificationNotification();
    return back()->with('status', 'Verification link sent!');
})->middleware(['auth', 'throttle:6,1'])->name('verification.send');

// n8n callback (no auth — verified internally by shared secret)
Route::post('/api/n8n/callback', [N8nCallbackController::class, 'handle'])->name('n8n.callback');

// Tracking (no auth needed)
Route::get('/t/o/{hash}',       [TrackingController::class, 'open'])->name('track.open');
Route::get('/t/c/{hash}',       [TrackingController::class, 'click'])->name('track.click');
Route::get('/unsubscribe/{token}', [UnsubscribeController::class, 'show'])->name('unsubscribe.show');
Route::post('/unsubscribe/{token}',[UnsubscribeController::class, 'process'])->name('unsubscribe.process');

// Account status pages
Route::view('/suspended', 'auth.suspended')->name('suspended');
Route::view('/cancelled', 'auth.cancelled')->name('cancelled');

// ─── Client Dashboard Routes ──────────────────────────────────────────────────

Route::middleware(['auth', 'tenant', 'verified'])
    ->prefix('dashboard')
    ->name('dashboard.')
    ->group(function () {

    Route::get('/', [ClientDashboard::class, 'index'])->name('index');
    Route::get('', [ClientDashboard::class, 'index'])->name('home');

    // Contacts (custom routes BEFORE resource to avoid {contact} catching them)
    Route::post('contacts/import',       [ContactController::class, 'import'])->name('contacts.import');
    Route::get('contacts/export',        [ContactController::class, 'export'])->name('contacts.export');
    Route::post('contacts/bulk-action',  [ContactController::class, 'bulkAction'])->name('contacts.bulk-action');
    Route::resource('contacts', ContactController::class);

    // Lists
    Route::resource('lists', ListController::class);

    // Templates
    Route::resource('templates', TemplateController::class);
    Route::post('templates/{template}/duplicate', [TemplateController::class, 'duplicate'])->name('templates.duplicate');
    Route::get('templates/{template}/versions',   [TemplateController::class, 'versions'])->name('templates.versions');
    Route::post('templates/{template}/restore/{version}', [TemplateController::class, 'restore'])->name('templates.restore');
    Route::post('templates/ai-generate',          [TemplateController::class, 'aiGenerate'])->name('templates.ai-generate');

    // Campaigns
    Route::resource('campaigns', CampaignController::class);
    Route::post('campaigns/{campaign}/schedule',  [CampaignController::class, 'schedule'])->name('campaigns.schedule');
    Route::post('campaigns/{campaign}/send-now',  [CampaignController::class, 'sendNow'])->name('campaigns.send-now');
    Route::post('campaigns/{campaign}/pause',     [CampaignController::class, 'pause'])->name('campaigns.pause');
    Route::post('campaigns/{campaign}/cancel',    [CampaignController::class, 'cancel'])->name('campaigns.cancel');
    Route::post('campaigns/{campaign}/test-send', [CampaignController::class, 'testSend'])->name('campaigns.test-send');
    Route::get('campaigns/{campaign}/preview',    [CampaignController::class, 'preview'])->name('campaigns.preview');
    Route::get('campaigns/{campaign}/stats',      [CampaignController::class, 'stats'])->name('campaigns.stats');

    // Automations
    Route::resource('automations', AutomationController::class);
    Route::post('automations/{automation}/activate',        [AutomationController::class, 'activate'])->name('automations.activate');
    Route::post('automations/{automation}/pause',           [AutomationController::class, 'pause'])->name('automations.pause');
    Route::post('automations/{automation}/steps',           [AutomationController::class, 'addStep'])->name('automations.steps.store');
    Route::delete('automations/{automation}/steps/{step}',  [AutomationController::class, 'removeStep'])->name('automations.steps.destroy');

    // Analytics
    Route::get('analytics',            [AnalyticsController::class, 'index'])->name('analytics.index');
    Route::get('analytics/campaigns',  [AnalyticsController::class, 'campaigns'])->name('analytics.campaigns');
    Route::get('analytics/contacts',   [AnalyticsController::class, 'contacts'])->name('analytics.contacts');

    // Team
    Route::resource('team', TeamController::class);

    // SMTP Accounts
    Route::resource('smtp-accounts', SmtpAccountController::class);
    Route::post('smtp-accounts/{smtpAccount}/test',        [SmtpAccountController::class, 'test'])->name('smtp-accounts.test');
    Route::post('smtp-accounts/{smtpAccount}/set-default', [SmtpAccountController::class, 'setDefault'])->name('smtp-accounts.set-default');

    // Brand Kit
    Route::get('brand-kit',  [BrandKitController::class, 'edit'])->name('brand-kit.edit');
    Route::put('brand-kit',  [BrandKitController::class, 'update'])->name('brand-kit.update');

    // Image Library
    Route::get('images',          [ImageLibraryController::class, 'index'])->name('images.index');
    Route::post('images/upload',  [ImageLibraryController::class, 'upload'])->name('images.upload');
    Route::delete('images/{id}',  [ImageLibraryController::class, 'destroy'])->name('images.destroy');

    // Settings
    Route::get('settings',                         [SettingsController::class, 'index'])->name('settings.index');
    Route::put('settings',                         [SettingsController::class, 'update'])->name('settings.update');
    Route::post('settings/api-keys/regenerate',    [SettingsController::class, 'regenerateApiKey'])->name('settings.api-keys.regenerate');

    // Billing
    Route::get('billing',            [BillingController::class, 'index'])->name('billing.index');
    Route::post('billing/subscribe', [BillingController::class, 'subscribe'])->name('billing.subscribe');
    Route::post('billing/cancel',    [BillingController::class, 'cancel'])->name('billing.cancel');

    // 2FA Setup
    Route::get('2fa/setup',  [TwoFactorController::class, 'setup'])->name('2fa.setup');
    Route::post('2fa/enable',[TwoFactorController::class, 'enable'])->name('2fa.enable');
    Route::post('2fa/disable',[TwoFactorController::class, 'disable'])->name('2fa.disable');
});

// ─── Super Admin Routes ───────────────────────────────────────────────────────

Route::middleware(['auth', 'role:super_admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {

    Route::get('/', [AdminDashboard::class, 'index'])->name('dashboard');
    Route::resource('clients', AdminClientController::class);
    Route::post('clients/{client}/suspend',     [AdminClientController::class, 'suspend'])->name('clients.suspend');
    Route::post('clients/{client}/activate',    [AdminClientController::class, 'activate'])->name('clients.activate');
    Route::post('clients/{client}/impersonate', [AdminClientController::class, 'impersonate'])->name('clients.impersonate');
    Route::get('stop-impersonating',            [AdminClientController::class, 'stopImpersonating'])->name('stop-impersonating');
    Route::resource('plans', AdminPlanController::class);
    Route::get('global-suppressions', [GlobalSuppressionController::class, 'index'])->name('suppressions.index');
    Route::post('global-suppressions', [GlobalSuppressionController::class, 'store'])->name('suppressions.store');
    Route::delete('global-suppressions/{id}', [GlobalSuppressionController::class, 'destroy'])->name('suppressions.destroy');
});
