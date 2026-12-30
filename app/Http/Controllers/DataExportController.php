<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\Clearance;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Everything the site holds about the logged-in user, as a JSON download
 * (UK GDPR rights of access and data portability).
 */
class DataExportController extends Controller
{
    public function __invoke(Request $request): StreamedResponse
    {
        $data = self::for($request->user());
        $filename = config('app.name').'-my-data-'.now()->format('Y-m-d').'.json';

        return response()->streamDownload(
            fn () => print (json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)),
            str_replace(' ', '-', $filename),
            ['Content-Type' => 'application/json'],
        );
    }

    /** @return array<string, mixed> */
    public static function for(User $user): array
    {
        $clearance = Clearance::of($user);
        $user->load(['passkeys', 'comments.commentable', 'guestbookEntries', 'favourites.favouritable', 'reactions.reactable', 'recommendations', 'contactMessages']);

        return [
            'exported_at' => now()->toIso8601String(),
            'account' => [
                'name' => $user->name,
                'email' => $user->email,
                'email_verified_at' => $user->email_verified_at?->toIso8601String(),
                'two_factor_enabled' => $user->two_factor_confirmed_at !== null,
                'created_at' => $user->created_at?->toIso8601String(),
            ],
            'clearance' => [
                'level' => $clearance->level,
                'name' => $clearance->name(),
                // Hidden finds are among these.
                'entries' => $clearance->entries()->whereNotNull('since')->values()->map(fn (array $entry) => [
                    'name' => $entry['name'],
                    'text' => $entry['text'],
                    'since' => $entry['since']->toIso8601String(),
                ]),
            ],
            'devices' => $user->sessions()->orderByDesc('last_activity')->get()->map(fn (object $session) => [
                'browser' => $session->user_agent,
                'ip_address' => $session->ip_address,
                'last_active_at' => Carbon::createFromTimestamp($session->last_activity)->toIso8601String(),
            ]),
            'passkeys' => $user->passkeys->map(fn ($passkey) => [
                'name' => $passkey->name,
                'created_at' => $passkey->created_at?->toIso8601String(),
                'last_used_at' => $passkey->last_used_at?->toIso8601String(),
            ]),
            'comments' => $user->comments->map(fn ($comment) => [
                'on' => self::label($comment->commentable),
                'body' => $comment->body,
                'approved' => $comment->approved_at !== null,
                'created_at' => $comment->created_at?->toIso8601String(),
            ]),
            'guestbook_entries' => $user->guestbookEntries->map(fn ($entry) => [
                'body' => $entry->body,
                'approved' => $entry->approved_at !== null,
                'created_at' => $entry->created_at?->toIso8601String(),
            ]),
            'favourites' => $user->favourites->map(fn ($favourite) => [
                'type' => $favourite->favouritable_type,
                'item' => self::label($favourite->favouritable),
                'saved_at' => $favourite->created_at?->toIso8601String(),
            ]),
            'reactions' => $user->reactions->map(fn ($reaction) => [
                'type' => $reaction->type,
                'on' => self::label($reaction->reactable),
                'created_at' => $reaction->created_at?->toIso8601String(),
            ]),
            'recommendations' => $user->recommendations->map(fn ($rec) => [
                'category' => $rec->category,
                'title' => $rec->title,
                'url' => $rec->url,
                'note' => $rec->note,
                'status' => $rec->statusLabel(),
                'reply' => $rec->reply,
                'created_at' => $rec->created_at?->toIso8601String(),
            ]),
            'contact_messages' => $user->contactMessages->map(fn ($message) => [
                'name' => $message->name,
                'email' => $message->email,
                'subject' => $message->subject,
                'body' => $message->body,
                'ip_address' => $message->ip_address,
                'created_at' => $message->created_at?->toIso8601String(),
            ]),
        ];
    }

    /** The item's name, or null when it has been deleted or taken off the site since. */
    private static function label(?Model $item): ?string
    {
        return $item?->isPubliclyVisible() ? $item->favouriteLabel() : null;
    }
}
