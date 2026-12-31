<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\WhatsAppController;

Route::get('/webhooks/whatsapp', [
    WhatsAppController::class,
    'verify'
]);

Route::post('/webhooks/whatsapp', [
    WhatsAppController::class,
    'receive'
]);