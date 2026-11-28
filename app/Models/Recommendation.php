<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Something a visitor suggests the owner should watch, play or listen to. */
class Recommendation extends Model
{
    public const CATEGORIES = [
        'anime' => 'Anime',
        'game' => 'Game',
        'music' => 'Music',
        'other' => 'Other',
    ];

    /** Status => [label, badge colour]. */
    public const STATUSES = [
        'pending' => ['Pending', 'zinc'],
        'considering' => ['On the list', 'yellow'],
        'done' => ['Checked out', 'green'],
        'declined' => ['Passed', 'red'],
    ];

    protected $fillable = ['user_id', 'category', 'title', 'url', 'note', 'status', 'reply'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status][0] ?? ucfirst($this->status);
    }

    public function statusColor(): string
    {
        return self::STATUSES[$this->status][1] ?? 'zinc';
    }

    public function categoryLabel(): string
    {
        return self::CATEGORIES[$this->category] ?? ucfirst($this->category);
    }
}
