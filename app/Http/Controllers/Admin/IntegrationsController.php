<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Sync\SiteSync;
use App\Http\Controllers\Controller;
use App\Models\SyncRun;
use App\Services\GitHub\GitHubClient;
use App\Services\MyAnimeList\MyAnimeListClient;
use App\Services\Spotify\SpotifyClient;
use App\Services\Steam\SteamClient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Illuminate\View\View;

class IntegrationsController extends Controller
{
    /** Provider name => client used to check its config. */
    private const CLIENTS = [
        'steam' => SteamClient::class,
        'mal' => MyAnimeListClient::class,
        'spotify' => SpotifyClient::class,
        'github' => GitHubClient::class,
    ];

    public function show(): View
    {
        $providers = collect(SiteSync::providers())->map(fn (string $name) => [
            'name' => $name,
            'label' => SiteSync::LABELS[$name],
            'configured' => app(self::CLIENTS[$name])->isConfigured(),
            'lastRun' => SyncRun::latestFor($name),
            'lastSuccess' => SyncRun::latestFor($name, SyncRun::SUCCEEDED),
        ]);

        return view('admin.integrations', [
            'providers' => $providers,
            'spotifyConnected' => app(SpotifyClient::class)->isConnected(),
        ]);
    }

    /** Run one provider's sync straight away. */
    public function sync(string $provider, SiteSync $sync): RedirectResponse
    {
        $run = $sync->run($provider);
        $label = SiteSync::LABELS[$provider];

        return to_route('admin.integrations')->with(...match ($run->status) {
            SyncRun::SUCCEEDED => ['sync_status', __(':provider synced :count :items.', [
                'provider' => $label,
                'count' => number_format($run->items),
                'items' => Str::plural('item', $run->items),
            ])],
            SyncRun::SKIPPED => ['sync_error', $run->error
                ? __(':provider was skipped. :reason', ['provider' => $label, 'reason' => $run->error])
                : __(':provider was skipped because it isn\'t set up yet.', ['provider' => $label])],
            SyncRun::FAILED => ['sync_error', __(':provider sync failed: :error', ['provider' => $label, 'error' => $run->error])],
        });
    }
}
