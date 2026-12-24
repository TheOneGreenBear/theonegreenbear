<?php

namespace App\Models;

use App\Models\Concerns\Curatable;
use App\Models\Concerns\HasFavourites;
use App\Models\Concerns\HasReactions;
use Illuminate\Database\Eloquent\Model;

class AnimeEntry extends Model
{
    use Curatable, HasFavourites, HasReactions;

    /** List statuses in display order => label. */
    public const STATUSES = [
        'watching' => 'Watching',
        'completed' => 'Completed',
        'on_hold' => 'On hold',
        'dropped' => 'Dropped',
        'plan_to_watch' => 'Plan to watch',
    ];

    protected $fillable = [
        'mal_id',
        'title',
        'image_url',
        'media_type',
        'num_episodes',
        'mean',
        'status',
        'score',
        'episodes_watched',
        'is_rewatching',
        'list_updated_at',
        'finished_on',
    ];

    protected function casts(): array
    {
        return [
            'mal_id' => 'integer',
            'num_episodes' => 'integer',
            'mean' => 'float',
            'score' => 'integer',
            'episodes_watched' => 'integer',
            'is_rewatching' => 'boolean',
            'list_updated_at' => 'datetime',
            'finished_on' => 'date',
        ];
    }

    public function malUrl(): string
    {
        return "https://myanimelist.net/anime/{$this->mal_id}";
    }

    /** Watched share as a percentage, or null when the episode count isn't known yet. */
    public function progressPercent(): ?float
    {
        if ($this->num_episodes < 1) {
            return null;
        }

        return min(100, round($this->episodes_watched / $this->num_episodes * 100, 1));
    }

    public function favouriteLabel(): string
    {
        return $this->title;
    }

    public function favouriteUrl(): string
    {
        return $this->malUrl();
    }
}
