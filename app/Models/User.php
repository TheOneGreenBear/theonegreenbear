<?php

namespace App\Models;

use App\Notifications\AccountNotice;
use Database\Factories\UserFactory;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;

class User extends Authenticatable implements MustVerifyEmail, PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'two_factor_secret',
        'two_factor_recovery_codes',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'banned_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    protected static function booted(): void
    {
        // Comments, favourites and the rest go with the account through the database. Contact
        // messages only lose their link there, so they are erased here too (right to erasure),
        // along with any unused password reset link and the browsers it was used in.
        static::deleting(function (User $user) {
            $user->contactMessages()->delete();
            $user->sessions()->delete();
            Password::deleteToken($user);
        });
    }

    /**
     * Only a few an hour: the address may belong to someone who never asked for them. Sent once the
     * page has been returned, so trouble with the mail server doesn't look like a failed sign-up.
     */
    public function sendEmailVerificationNotification(): void
    {
        RateLimiter::attempt("verification-email:{$this->id}", 5, fn () => defer(fn () => parent::sendEmailVerificationNotification()), 3600);
    }

    /**
     * Sent once the page has been returned, so the wait for the mail server doesn't show that the
     * address has an account.
     */
    public function sendPasswordResetNotification(#[\SensitiveParameter] $token): void
    {
        defer(fn () => $this->notify(new ResetPassword($token)));
    }

    /** Once the page has been returned. Not to an unconfirmed address: that may be someone else's. */
    public function tellAboutAccount(AccountNotice $notice): void
    {
        if ($this->hasVerifiedEmail()) {
            defer(fn () => $this->notify($notice));
        }
    }

    public function contactMessages(): HasMany
    {
        return $this->hasMany(ContactMessage::class);
    }

    /** Where the account is in use: Laravel's own session table, which has no model. */
    public function sessions(): Builder
    {
        return DB::table('sessions')->where('user_id', $this->id);
    }

    public function isOwner(): bool
    {
        return $this->can('site-owner');
    }

    public function isBanned(): bool
    {
        return $this->banned_at !== null;
    }

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    public function guestbookEntries(): HasMany
    {
        return $this->hasMany(GuestbookEntry::class);
    }

    public function favourites(): HasMany
    {
        return $this->hasMany(Favourite::class);
    }

    public function reactions(): HasMany
    {
        return $this->hasMany(Reaction::class);
    }

    public function discoveries(): HasMany
    {
        return $this->hasMany(Discovery::class);
    }

    public function recommendations(): HasMany
    {
        return $this->hasMany(Recommendation::class);
    }

    /**
     * Get the user's initials
     */
    public function initials(): string
    {
        return Str::of($this->name)
            ->explode(' ')
            ->take(2)
            ->map(fn ($word) => Str::substr($word, 0, 1))
            ->implode('');
    }
}
