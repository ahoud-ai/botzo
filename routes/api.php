<?php

use App\Http\Middleware\AuthenticateBearerToken;
use App\Http\Middleware\DeveloperApiTiming;
use Illuminate\Support\Facades\Route;

require base_path('routes/api/public.php');
require base_path('routes/api/utilities.php');
require base_path('routes/api/widget.php');
require base_path('routes/api/salla.php');

Route::middleware([DeveloperApiTiming::class, AuthenticateBearerToken::class, 'throttle:developer-api'])->group(function () {
    require base_path('routes/api/messages.php');
    require base_path('routes/api/campaigns.php');
    require base_path('routes/api/contacts.php');
    require base_path('routes/api/contact-groups.php');
    require base_path('routes/api/canned-replies.php');
    require base_path('routes/api/templates.php');
    require base_path('routes/api/verification.php');
    require base_path('routes/api/catalog.php');
});

Route::middleware([DeveloperApiTiming::class, AuthenticateBearerToken::class, 'throttle:assistant-api'])->group(function () {
    require base_path('routes/api/assistant.php');
});
