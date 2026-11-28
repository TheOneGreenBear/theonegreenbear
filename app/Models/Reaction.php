<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Reaction extends Model
{
    /** Reaction type => [symbol, label]. Plain glyphs so they fit the mono, intel-file style. */
    public const TYPES = [
        'like' => ['+1', 'Like'],
        'fire' => ["\u{1F525}", 'Fire'],
        'heart' => ["\u{2665}", 'Love'],
        'mind' => ['!?', 'Mind blown'],
    ];

    protected $fillable = ['user_id', 'type'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reactable(): MorphTo
    {
        return $this->morphTo();
    }
}
