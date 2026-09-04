<?php

namespace App\Http\Controllers\Worker;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

/**
 * The worker Progressive Web App manifest. The app installs from the browser;
 * no private data is cached and the service worker never caches an
 * authenticated response.
 */
class PwaController extends Controller
{
    public function manifest(): JsonResponse
    {
        return response()->json([
            'name' => 'ShiftLink TZ — Worker',
            'short_name' => 'ShiftLink',
            'description' => 'Find flexible work, manage your shifts, record attendance and track earnings.',
            'start_url' => route('worker.dashboard', absolute: false),
            'scope' => '/worker',
            'display' => 'standalone',
            'orientation' => 'portrait',
            'background_color' => '#F4F6FA',
            'theme_color' => '#0A2342',
            'lang' => 'en',
            'dir' => 'ltr',
            'categories' => ['business', 'productivity'],
            'icons' => [
                [
                    'src' => asset('assets/icons/icon-192.png'),
                    'sizes' => '192x192',
                    'type' => 'image/png',
                    'purpose' => 'any',
                ],
                [
                    'src' => asset('assets/icons/icon-512.png'),
                    'sizes' => '512x512',
                    'type' => 'image/png',
                    'purpose' => 'any',
                ],
                [
                    'src' => asset('assets/icons/icon-maskable-512.png'),
                    'sizes' => '512x512',
                    'type' => 'image/png',
                    'purpose' => 'maskable',
                ],
            ],
            'shortcuts' => [
                [
                    'name' => 'My schedule',
                    'url' => route('worker.schedule', absolute: false),
                ],
                [
                    'name' => 'Recommended shifts',
                    'url' => route('worker.recommended', absolute: false),
                ],
            ],
        ])->header('Content-Type', 'application/manifest+json');
    }
}
