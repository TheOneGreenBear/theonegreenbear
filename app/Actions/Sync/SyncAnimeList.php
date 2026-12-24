<?php

namespace App\Actions\Sync;

use App\Models\AnimeEntry;
use App\Models\DayLog;
use App\Services\MyAnimeList\MyAnimeListClient;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class SyncAnimeList
{
    public function __construct(private readonly MyAnimeListClient $client) {}

    /**
     * Mirror the MyAnimeList list into the anime_entries table.
     *
     * @return int|null Number of entries stored, or null when MyAnimeList isn't configured.
     */
    public function __invoke(): ?int
    {
        if (! $this->client->isConfigured()) {
            return null;
        }

        $finishedBefore = AnimeEntry::whereNotNull('finished_on')->pluck('finished_on', 'mal_id');

        // Fetch everything first, so a failed request leaves the old data intact.
        $rows = collect($this->client->animeList())->map(function (array $entry) use ($finishedBefore) {
            $node = $entry['node'];
            $status = $entry['list_status'] ?? [];
            $updatedAt = isset($status['updated_at']) ? Carbon::parse($status['updated_at']) : null;

            return [
                'mal_id' => $node['id'],
                'title' => $node['title'],
                'image_url' => $node['main_picture']['large'] ?? $node['main_picture']['medium'] ?? null,
                'media_type' => $node['media_type'] ?? null,
                'num_episodes' => $node['num_episodes'] ?? 0,
                'mean' => $node['mean'] ?? null,
                'status' => $status['status'] ?? 'plan_to_watch',
                'score' => $status['score'] ?? 0,
                'episodes_watched' => $status['num_episodes_watched'] ?? 0,
                'is_rewatching' => $status['is_rewatching'] ?? false,
                'list_updated_at' => $updatedAt,
                // The date on the list if it has one; otherwise the day the show was first seen as
                // completed, so changing its score later doesn't move it.
                'finished_on' => ($status['status'] ?? null) === 'completed'
                    ? $this->day($status['finish_date'] ?? null) ?? $finishedBefore->get($node['id']) ?? $updatedAt?->startOfDay()
                    : null,
                'created_at' => now(),
                'updated_at' => now(),
            ];
        });

        DB::transaction(fn () => DayLog::track(
            AnimeEntry::class,
            dateColumn: 'list_updated_at',
            progress: fn (AnimeEntry $old, AnimeEntry $new) => $new->episodes_watched - $old->episodes_watched,
            write: fn () => $this->store($rows),
        ));

        return $rows->count();
    }

    private function store(Collection $rows): void
    {
        // Entries removed from the list on MAL are removed here too.
        AnimeEntry::whereNotIn('mal_id', $rows->pluck('mal_id'))->delete();

        foreach ($rows->chunk(200) as $chunk) {
            AnimeEntry::upsert(
                $chunk->values()->all(),
                uniqueBy: ['mal_id'],
                update: ['title', 'image_url', 'media_type', 'num_episodes', 'mean', 'status', 'score', 'episodes_watched', 'is_rewatching', 'list_updated_at', 'finished_on', 'updated_at'],
            );
        }
    }

    /** A full date from MyAnimeList, which also allows just a year or a month (those don't say which day). */
    private function day(?string $date): ?Carbon
    {
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $date) ? Carbon::parse($date) : null;
    }
}
