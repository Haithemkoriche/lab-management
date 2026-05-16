<?php

namespace App\Http\Controllers\Api\Concerns;

use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;

trait ValidatesDownloadToken
{
    /**
     * Validate the ?api_token= query param for browser-based file downloads.
     * Aborts with 401 if the token is missing or invalid.
     */
    protected function authorizeDownload(Request $request): void
    {
        $raw = $request->query('api_token');

        if (!$raw) {
            abort(401, 'Missing api_token.');
        }

        // Sanctum token format: "{id}|{token}"
        $parts = explode('|', $raw, 2);
        if (count($parts) !== 2) {
            abort(401, 'Invalid token format.');
        }

        $token = PersonalAccessToken::findToken($raw);

        if (!$token || !$token->tokenable) {
            abort(401, 'Invalid or expired token.');
        }
    }
}
