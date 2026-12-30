<?php

namespace App\Services;

use App\Actions\Sync\SiteSync;
use App\Models\CarDeadline;
use App\Models\Comment;
use App\Models\ContactMessage;
use App\Models\GuestbookEntry;
use App\Models\Post;
use App\Models\Recommendation;
use App\Models\Setting;
use App\Models\StationReading;
use App\Models\SyncRun;
use App\Models\User;
use App\Models\Workout;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/** What the owner sees on the admin overview: what needs them, what is coming and how the site is doing. */
class ControlRoom
{
    /** How many weeks the little charts go back, this week included. */
    public const WEEKS = 12;

    public function __construct(private readonly User $owner) {}

    /** "Good evening", going by the clock where the owner is. */
    public function greeting(): string
    {
        $hour = now(config('site.timezone'))->hour;

        return match (true) {
            $hour < 5 => __('Still up'),
            $hour < 12 => __('Good morning'),
            $hour < 18 => __('Good afternoon'),
            default => __('Good evening'),
        };
    }

    /**
     * Everything waiting for the owner, with how long the oldest one has been waiting.
     *
     * @return Collection<int, array{count: int, label: string, since: ?Carbon, href: string}>
     */
    public function waiting(): Collection
    {
        $row = fn (Builder $query, string $label, string $href): array => [
            'count' => $count = $query->count(),
            'label' => trans_choice($label, $count),
            'since' => Carbon::make($query->min('created_at')),
            'href' => $href,
        ];
        $failing = collect(SiteSync::providers())->filter(fn (string $provider) => SyncRun::latestFor($provider)?->failed())->count();

        return collect([
            $row(Comment::pending(), 'comment to review|comments to review', route('admin.moderation')),
            $row(GuestbookEntry::pending(), 'guestbook note to review|guestbook notes to review', route('admin.moderation', ['tab' => 'guestbook'])),
            $row(ContactMessage::unread(), 'unread message|unread messages', route('admin.messages')),
            $row(Recommendation::where('status', 'pending'), 'new recommendation|new recommendations', route('admin.recommendations')),
            ['since' => null] + $row(CarDeadline::near(), 'car date coming up or gone by|car dates coming up or gone by', route('admin.garage')),
            ['count' => $failing, 'label' => trans_choice('failing sync|failing syncs', $failing), 'since' => null, 'href' => route('admin.integrations')],
        ])->filter(fn (array $row) => $row['count'] > 0)->values();
    }

    /**
     * Posts that will go live and dates about the car, soonest first. A date that has gone by stays on top.
     *
     * @return Collection<int, array{title: string, kind: string, at: Carbon, when: string, late: bool, href: string}>
     */
    public function ahead(int $limit = 6): Collection
    {
        return collect()
            ->merge(CarDeadline::all()->map(fn (CarDeadline $deadline) => [
                'title' => $deadline->label(), 'kind' => __('Car'), 'at' => $deadline->due_on, 'when' => $deadline->when(),
                'late' => $deadline->daysLeft() < 0, 'href' => route('admin.garage'),
            ]))
            ->merge(Post::where('published_at', '>', now())->get()->map(fn (Post $post) => [
                'title' => $post->title, 'kind' => __('Post'), 'at' => $post->published_at, 'when' => __('in :time', ['time' => $post->published_at->diffForHumans(syntax: true)]),
                'late' => false, 'href' => route('admin.posts.edit', $post),
            ]))
            ->sortBy('at')->take($limit)->values();
    }

    /**
     * The headline numbers. "weeks" is how many there were in each of the last weeks, oldest first.
     *
     * @return list<array{label: string, value: int, context: string, weeks: ?Collection<string, int>, href: string}>
     */
    public function numbers(): array
    {
        $month = now()->startOfMonth();
        $workouts = Workout::where('performed_on', '>=', $month)->count();
        $before = Workout::whereBetween('performed_on', [$month->copy()->subMonth(), now()->subMonthNoOverflow()->endOfDay()])->count();
        $mostRead = Post::published()->where('views', '>', 0)->orderByDesc('views')->first();
        $visitors = fn (): Builder => User::whereKeyNot($this->owner->id);
        $words = fn (string $since): int => $this->byVisitors(Comment::query())->where('created_at', '>=', $since)->count()
            + $this->byVisitors(GuestbookEntry::query())->where('created_at', '>=', $since)->count();

        return [
            [
                'label' => __('Workouts this month'), 'value' => $workouts,
                'context' => match ($workouts <=> $before) {
                    1 => __(':count more than by this day last month', ['count' => $workouts - $before]),
                    0 => __('As many as by this day last month'),
                    -1 => __(':count fewer than by this day last month', ['count' => $before - $workouts]),
                },
                'weeks' => $this->perWeek(Workout::query(), 'performed_on'), 'href' => route('admin.gym'),
            ],
            [
                'label' => __('Visitor accounts'), 'value' => $visitors()->count(),
                'context' => __(':count new this month', ['count' => $visitors()->where('created_at', '>=', $month)->count()]),
                'weeks' => $this->perWeek($visitors()), 'href' => route('admin.users'),
            ],
            [
                'label' => __('Comments and notes'), 'value' => $words('1970-01-01'),
                'context' => __(':count this month', ['count' => $words($month->toDateTimeString())]),
                'weeks' => $this->perWeek($this->byVisitors(Comment::query()))->mergeRecursive($this->perWeek($this->byVisitors(GuestbookEntry::query())))->map(fn (array $counts) => array_sum($counts)),
                'href' => route('admin.moderation'),
            ],
            [
                'label' => __('Post views'), 'value' => (int) Post::sum('views'),
                'context' => $mostRead ? __('Most read: :title', ['title' => $mostRead->title]) : __('Nothing read yet'),
                // Only the total is kept, on purpose: nothing about who read what, or when.
                'weeks' => null, 'href' => route('admin.posts.index'),
            ],
        ];
    }

    /**
     * The latest from other people, newest first.
     *
     * @return Collection<int, array{kind: string, who: string, text: ?string, at: Carbon, waiting: bool, href: string}>
     */
    public function visitors(int $limit = 8): Collection
    {
        $entry = fn (string $kind, ?string $who, ?string $text, Carbon $at, bool $waiting, string $href): array => [
            'kind' => $kind, 'who' => $who ?? __('Someone'), 'text' => $text === null ? null : Str::limit(Str::squish($text), 110), 'at' => $at, 'waiting' => $waiting, 'href' => $href,
        ];
        $newest = fn (Builder $query): Collection => $query->latest()->latest('id')->take($limit)->get();

        return collect()
            ->merge($newest($this->byVisitors(Comment::with('user')))->map(fn (Comment $comment) => $entry(__('Comment'), $comment->user?->name, $comment->body, $comment->created_at, ! $comment->isApproved(), route('admin.moderation'))))
            ->merge($newest($this->byVisitors(GuestbookEntry::with('user')))->map(fn (GuestbookEntry $note) => $entry(__('Note'), $note->user?->name, $note->body, $note->created_at, ! $note->isApproved(), route('admin.moderation', ['tab' => 'guestbook']))))
            ->merge($newest(Recommendation::with('user'))->map(fn (Recommendation $tip) => $entry(__('Tip'), $tip->user?->name, "{$tip->categoryLabel()}: {$tip->title}", $tip->created_at, $tip->status === 'pending', route('admin.recommendations'))))
            ->merge($newest(ContactMessage::query())->map(fn (ContactMessage $message) => $entry(__('Message'), $message->name, $message->subject, $message->created_at, $message->read_at === null, route('admin.messages', ['open' => $message->id]))))
            ->merge($newest(User::whereKeyNot($this->owner->id))->map(fn (User $user) => $entry(__('Account'), $user->name, null, $user->created_at, false, route('admin.users'))))
            ->sortByDesc('at')->take($limit)->values();
    }

    /** The last look at the gauges of the computer the site runs on; null when the field station is off. */
    public function machine(): ?StationReading
    {
        return Setting::get('station.enabled') ? StationReading::latest('id')->first() : null;
    }

    /**
     * How each sync went last time. "ok" is null when it isn't set up or has never run.
     *
     * @return Collection<string, array{ok: ?bool, at: ?Carbon}> by the name of the service
     */
    public function syncs(): Collection
    {
        return collect(SiteSync::LABELS)->mapWithKeys(function (string $label, string $provider) {
            $run = SyncRun::latestFor($provider);
            $ran = $run && $run->status !== SyncRun::SKIPPED;

            return [$label => ['ok' => $ran ? $run->succeeded() : null, 'at' => $ran ? $run->created_at : null]];
        });
    }

    /** Rows with a user_id that isn't the owner's. */
    private function byVisitors(Builder $query): Builder
    {
        return $query->where('user_id', '!=', $this->owner->id);
    }

    /** @return Collection<string, int> how many rows in each week, by the date of its Monday */
    private function perWeek(Builder $query, string $column = 'created_at'): Collection
    {
        $first = now()->startOfWeek()->subWeeks(self::WEEKS - 1);
        $counts = $query->where($column, '>=', $first)->pluck($column)->countBy(fn ($date) => Carbon::parse($date)->startOfWeek()->toDateString());

        return collect(range(0, self::WEEKS - 1))->mapWithKeys(fn (int $week) => [
            $day = $first->copy()->addWeeks($week)->toDateString() => $counts->get($day, 0),
        ]);
    }
}
