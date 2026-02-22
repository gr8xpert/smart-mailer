<?php

use App\Http\Controllers\Api\WebhookController;
use App\Http\Controllers\Api\BounceController;
use App\Http\Controllers\Api\ContactApiController;
use App\Http\Controllers\Billing\StripeWebhookController;
use Illuminate\Support\Facades\Route;

// Stripe webhook (separate auth — Stripe signs requests)
Route::post('/webhooks/stripe', [StripeWebhookController::class, 'handle'])
    ->name('stripe.webhook');

// API routes authenticated by API key
Route::middleware('api.key')->prefix('v1')->group(function () {

    // Contacts API
    Route::get('contacts',         [ContactApiController::class, 'index']);
    Route::post('contacts',        [ContactApiController::class, 'store']);
    Route::get('contacts/{id}',    [ContactApiController::class, 'show']);
    Route::put('contacts/{id}',    [ContactApiController::class, 'update']);
    Route::delete('contacts/{id}', [ContactApiController::class, 'destroy']);
    Route::post('contacts/tags',   [ContactApiController::class, 'addTags']);

    // Lists API
    Route::get('lists',                    [ContactApiController::class, 'lists']);
    Route::post('lists/{id}/contacts',     [ContactApiController::class, 'addToList']);

    // Webhooks from n8n
    Route::post('webhooks/campaign-status', [WebhookController::class, 'campaignStatus']);
    Route::post('webhooks/bounce',          [BounceController::class, 'handle']);
    Route::post('webhooks/complaint',       [BounceController::class, 'complaint']);
});
