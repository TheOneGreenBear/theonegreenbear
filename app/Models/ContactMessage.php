<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\HtmlString;

class ContactMessage extends Model
{
    use Prunable;

    protected $fillable = ['user_id', 'name', 'email', 'subject', 'body', 'ip_address', 'read_at'];

    protected function casts(): array
    {
        return ['read_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The message exactly as it was typed, for the HTML email: line breaks kept, everything else
     * plain text. Every line ends in <br>, because a blank line would let the Markdown mail
     * template read the rest as formatting, remote images and links included.
     */
    public function bodyAsHtml(): HtmlString
    {
        return new HtmlString(preg_replace('/\R/u', "<br>\n", e($this->body)));
    }

    public function scopeUnread(Builder $query): Builder
    {
        return $query->whereNull('read_at');
    }

    /** Messages past the retention period (config site.retention), deleted by model:prune. */
    public function prunable(): Builder
    {
        return static::where('created_at', '<', now()->subMonths(config('site.retention.contact_messages_months')));
    }

    /** Wipes sender IP addresses once they are no longer needed for dealing with abuse. */
    public static function forgetOldIpAddresses(): int
    {
        return static::whereNotNull('ip_address')
            ->where('created_at', '<', now()->subDays(config('site.retention.ip_address_days')))
            ->update(['ip_address' => null]);
    }
}
