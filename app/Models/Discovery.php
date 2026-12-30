<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One of the site's hidden jokes, put on file by the visitor who found it (see Clearance). */
class Discovery extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['name'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
