<?php

namespace App\Http\Controllers;

use App\Models\SocialAccount;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class OAuthController extends Controller
{
    // ─── YouTube ─────────────────────────────────────────────────────────────

    public function youtubeRedirect()
    {
        $params = http_build_query([
            'client_id'     => config('clipcut.youtube_client_id'),
            'redirect_uri'  => config('clipcut.youtube_redirect_uri'),
            'response_type' => 'code',
            'scope'         => 'https://www.googleapis.com/auth/youtube.upload https://www.googleapis.com/auth/youtube',
            'access_type'   => 'offline',
            'prompt'        => 'consent',
        ]);

        return redirect('https://accounts.google.com/o/oauth2/v2/auth?' . $params);
    }

    public function youtubeCallback(Request $request)
    {
        $tokenResponse = Http::post('https://oauth2.googleapis.com/token', [
            'code'          => $request->code,
            'client_id'     => config('clipcut.youtube_client_id'),
            'client_secret' => config('clipcut.youtube_client_secret'),
            'redirect_uri'  => config('clipcut.youtube_redirect_uri'),
            'grant_type'    => 'authorization_code',
        ]);

        $tokens = $tokenResponse->json();

        // Get channel info
        $channelResponse = Http::withToken($tokens['access_token'])
            ->get('https://www.googleapis.com/youtube/v3/channels?part=snippet&mine=true');

        $channel = $channelResponse->json('items.0.snippet');

        SocialAccount::updateOrCreate(
            ['platform' => 'youtube', 'account_id' => $channelResponse->json('items.0.id')],
            [
                'account_name'     => $channel['title'] ?? 'My Channel',
                'access_token'     => $tokens['access_token'],
                'refresh_token'    => $tokens['refresh_token'] ?? null,
                'token_expires_at' => now()->addSeconds($tokens['expires_in'] ?? 3600),
                'is_active'        => true,
            ]
        );

        return redirect()->route('accounts.index')->with('success', 'YouTube account connected!');
    }

    // ─── Facebook / Instagram ─────────────────────────────────────────────────

    public function facebookRedirect()
    {
        $params = http_build_query([
            'client_id'     => config('clipcut.facebook_app_id'),
            'redirect_uri'  => config('clipcut.facebook_redirect_uri'),
            'scope'         => 'pages_manage_posts,pages_read_engagement,instagram_basic,instagram_content_publish',
            'response_type' => 'code',
        ]);

        return redirect('https://www.facebook.com/v19.0/dialog/oauth?' . $params);
    }

    public function facebookCallback(Request $request)
    {
        $tokenResponse = Http::get('https://graph.facebook.com/v19.0/oauth/access_token', [
            'client_id'     => config('clipcut.facebook_app_id'),
            'client_secret' => config('clipcut.facebook_app_secret'),
            'redirect_uri'  => config('clipcut.facebook_redirect_uri'),
            'code'          => $request->code,
        ]);

        $userToken = $tokenResponse->json('access_token');

        // Exchange for long-lived token
        $longTokenResponse = Http::get('https://graph.facebook.com/v19.0/oauth/access_token', [
            'grant_type'        => 'fb_exchange_token',
            'client_id'         => config('clipcut.facebook_app_id'),
            'client_secret'     => config('clipcut.facebook_app_secret'),
            'fb_exchange_token' => $userToken,
        ]);
        $longToken = $longTokenResponse->json('access_token');

        // Get pages
        $pagesResponse = Http::get('https://graph.facebook.com/v19.0/me/accounts', [
            'access_token' => $longToken,
        ]);

        foreach ($pagesResponse->json('data', []) as $page) {
            SocialAccount::updateOrCreate(
                ['platform' => 'facebook', 'account_id' => $page['id']],
                [
                    'account_name'  => $page['name'],
                    'access_token'  => $longToken,
                    'extra_data'    => ['page_id' => $page['id'], 'page_token' => $page['access_token']],
                    'is_active'     => true,
                ]
            );
        }

        return redirect()->route('accounts.index')->with('success', 'Facebook Pages connected!');
    }
}
