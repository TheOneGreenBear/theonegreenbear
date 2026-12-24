<?php

namespace App\Actions\Sync;

use App\Models\ProviderSnapshot;
use App\Services\Spotify\SpotifyClient;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

class SyncSpotify
{
    /** Cache key holding the time Spotify told us to wait until after a 429. */
    public const PAUSE_KEY = 'spotify:paused-until';

    /** Shortest and longest pause after a 429, whatever Spotify's Retry-After says. */
    public const MIN_PAUSE_SECONDS = 600;

    public const MAX_PAUSE_SECONDS = 6 * 3600;

    /** Top tracks, top artists and playlists barely change, so they are only re-fetched this often. */
    public const SLOW_DATA_HOURS = 6;

    public function __construct(private readonly SpotifyClient $client) {}

    /**
     * Store a snapshot of what the owner is listening to.
     *
     * @return int|null Number of items stored, or null when Spotify isn't configured or connected.
     *
     * @throws SyncSkipped While Spotify has asked us to back off.
     */
    public function __invoke(): ?int
    {
        if (! $this->client->isConfigured() || ! $this->client->isConnected()) {
            return null;
        }

        if ($until = self::pausedUntil()) {
            throw new SyncSkipped(__('Spotify asked us to slow down, so syncing is paused until :time UTC.', [
                'time' => $until->format('H:i'),
            ]));
        }

        try {
            return $this->sync();
        } catch (RequestException $e) {
            if ($e->response->status() === 429) {
                $this->pause((int) $e->response->header('Retry-After'));
            }

            throw $e;
        }
    }

    /** When syncing may start again after a 429, or null if it isn't paused. */
    public static function pausedUntil(): ?Carbon
    {
        $until = Cache::get(self::PAUSE_KEY);

        return $until && now()->lt($until) ? Carbon::parse($until) : null;
    }

    private function pause(int $retryAfter): void
    {
        $seconds = min(max($retryAfter, self::MIN_PAUSE_SECONDS), self::MAX_PAUSE_SECONDS);

        Cache::put(self::PAUSE_KEY, now()->addSeconds($seconds)->toIso8601String(), $seconds);
    }

    private function sync(): int
    {
        $previous = ProviderSnapshot::for(SpotifyClient::PROVIDER)?->payload ?? [];
        $slowFresh = isset($previous['slow_synced_at'])
            && Carbon::parse($previous['slow_synced_at'])->gt(now()->subHours(self::SLOW_DATA_HOURS));

        // Fetch everything first, so a failed request leaves the old snapshot intact.
        $current = $this->client->currentlyPlaying();
        $recent = $this->client->recentlyPlayed();

        $payload = [
            'now_playing' => ($current['item'] ?? null) && ($current['item']['type'] ?? 'track') === 'track'
                ? [
                    'is_playing' => (bool) ($current['is_playing'] ?? false),
                    'track' => $this->track($current['item']),
                ]
                : null,
            'recent' => array_map(fn ($item) => [
                ...$this->track($item['track']),
                'played_at' => $item['played_at'] ?? null,
            ], $recent),
            ...($slowFresh ? $this->keepSlowData($previous) : $this->fetchSlowData()),
        ];

        $yearInMusic = $slowFresh ? null : $this->fetchYearInMusic();

        ProviderSnapshot::store(SpotifyClient::PROVIDER, $payload);

        if ($yearInMusic) {
            ProviderSnapshot::store(self::yearKey(now()->year), $yearInMusic);
        }

        return count($payload['recent']) + count($payload['top_tracks']) + count($payload['top_artists']) + count($payload['playlists']);
    }

    private function keepSlowData(array $previous): array
    {
        return [
            'top_tracks' => $previous['top_tracks'] ?? [],
            'top_artists' => $previous['top_artists'] ?? [],
            'playlists' => $previous['playlists'] ?? [],
            'slow_synced_at' => $previous['slow_synced_at'],
        ];
    }

    /** Where a year's music is kept. It stops changing when the year ends, as the next one gets its own. */
    public static function yearKey(int $year): string
    {
        return SpotifyClient::PROVIDER.'-'.$year;
    }

    /** Spotify's "long term" covers roughly the last twelve months. */
    private function fetchYearInMusic(): array
    {
        return [
            'top_artists' => array_map($this->artist(...), $this->client->topArtists(5, 'long_term')),
            'top_tracks' => array_map($this->track(...), $this->client->topTracks(5, 'long_term')),
        ];
    }

    private function fetchSlowData(): array
    {
        return [
            'top_tracks' => array_map($this->track(...), $this->client->topTracks()),
            'top_artists' => array_map($this->artist(...), $this->client->topArtists()),
            'playlists' => array_map(fn ($playlist) => [
                'id' => $playlist['id'],
                'name' => $playlist['name'],
                'image' => $this->image($playlist['images'] ?? []),
                'url' => $playlist['external_urls']['spotify'] ?? null,
                'tracks' => $playlist['tracks']['total'] ?? null,
            ], $this->client->ownPublicPlaylists()),
            'slow_synced_at' => now()->toIso8601String(),
        ];
    }

    private function artist(array $artist): array
    {
        return [
            'id' => $artist['id'],
            'name' => $artist['name'],
            'image' => $this->image($artist['images'] ?? []),
            'url' => $artist['external_urls']['spotify'] ?? null,
            'genres' => array_slice($artist['genres'] ?? [], 0, 2),
        ];
    }

    private function track(array $track): array
    {
        return [
            'id' => $track['id'] ?? null,
            'name' => $track['name'] ?? 'Unknown track',
            'artists' => implode(', ', array_column($track['artists'] ?? [], 'name')),
            'album' => $track['album']['name'] ?? null,
            'image' => $this->image($track['album']['images'] ?? []),
            'url' => $track['external_urls']['spotify'] ?? null,
        ];
    }

    /** Spotify lists images largest first; pick a mid-size one (~300px) when available. */
    private function image(array $images): ?string
    {
        return ($images[1] ?? $images[0] ?? [])['url'] ?? null;
    }
}
