<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;

class PwaManifestController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $logo = (string) config('branding.logo');
        $logoType = match (strtolower(pathinfo($logo, PATHINFO_EXTENSION))) {
            'webp' => 'image/webp',
            'svg' => 'image/svg+xml',
            'ico' => 'image/x-icon',
            default => 'image/png',
        };

        return response()->json([
            'id' => '/',
            'name' => config('branding.name'),
            'short_name' => config('branding.short_name'),
            'description' => config('branding.tagline'),
            'lang' => 'pt-BR',
            'start_url' => '/login',
            'scope' => '/',
            'display' => 'standalone',
            'background_color' => '#f6f4ec',
            'theme_color' => config('branding.theme_color'),
            'icons' => [
                [
                    'src' => asset($logo),
                    'type' => $logoType,
                    'purpose' => 'any',
                ],
                [
                    'src' => asset('favicon.ico'),
                    'type' => 'image/x-icon',
                    'purpose' => 'any',
                ],
            ],
        ])->header('Content-Type', 'application/manifest+json')
            ->header('Cache-Control', 'no-cache, must-revalidate');
    }
}
