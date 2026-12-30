<?php

namespace App\Services;

use App\Models\Reaction;
use App\Models\Setting;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * How far the bear trusts a visitor: a level, and the entries on their file that got them there.
 *
 * Both are worked out from what is on file right now, so nothing has to be handed out or taken back:
 * when a comment goes, the entry it earned goes too. Only discoveries are kept for this, because those
 * happen in the browser and leave no other trace.
 *
 * Nobody but the visitor gets to see any of it. In public, a level can give someone away: a missing
 * entry may mean that their account has no two-factor log-in.
 */
class Clearance
{
    /** Level => [entries needed, name, what the bear says about you, what you may read about the bear]. */
    public const LEVELS = [
        1 => [0, 'Walk-in', 'You came in off the street. The bear has opened a folder.', 'Subject is a bear. Green. It has declined to say why.'],
        2 => [3, 'Known associate', 'You keep coming up in the paperwork.', 'Lives in a computer the size of a sandwich and calls it a cave.'],
        3 => [6, 'Field agent', 'You can be sent out alone, and you come back with things.', 'Is not the only one. If you ever need more of them, say "honey" to the search box.'],
        4 => [9, 'Handler', 'You are in charge of the bear now. On paper.', 'Reads every guestbook note twice. Will deny it.'],
        5 => [12, 'Friend of the bear', 'There is no level 6. Stop looking.', 'There was never a handler. It was the bear all along.'],
    ];

    /** Entry => [name, what you did, the clue until then]. Names stay on the server until they're earned. */
    private const ENTRIES = [
        'note' => ['Paw print', 'Your note in the guestbook was allowed to stay.', 'There is a guestbook. It has a pen.'],
        'comment' => ['For the record', 'You said something under a post, and it held up.', 'There is room under every post.'],
        'posts' => ['Cross-referenced', 'Your name is under three different posts. A pattern is forming.', 'One name, three posts.'],
        'tip' => ['Credible source', 'The bear followed your tip and checked it out.', 'The bear takes tips on what to watch, play and hear. It follows some of them.'],
        'reactions' => ['Four faces', 'You have used all four reactions. The bear has one.', 'There are four reactions. Nobody needs all four.'],
        'favourites' => ['Magpie', 'You kept something from three different shelves. Shiny.', 'Save something from three different shelves.'],
        'locks' => ['Double-locked', 'A passkey or two-factor log-in on your account. Bears respect a good door.', 'Your own front door could be better.'],
        'hibernation' => ['Hibernation', 'You went quiet for three months, then came back and wrote something.', 'Go quiet for a season. Then come back and say so.'],
        'pinned' => ['Pinned to the wall', 'The bear put your note up where it can see it.', 'This one is up to the bear.'],
        'gate' => ['Left the gate open', 'You let the bear out. It came back by itself.', 'Say its name to the search box.'],
        'root' => ['Not in the sudoers file', 'You asked for root. This incident was reported. This is the report.', 'Ask the search box for more power than you have.'],
        'cable' => ['Loose cable', 'You shook the signal. It was like that when you got here.', 'The picture could be worse. The search box can arrange it.'],
        'fed' => ['Feeding time', 'You fed the bear by name. It eats light.', 'It eats light, and it takes orders at the search box.'],
        'bolts' => ['Bolts left over', 'You took the whole car apart. Nobody saw you put it back.', 'The car comes apart further than you think.'],
        'honey' => ['Honey', 'You said the word. All of them came.', 'The bear shares this word with people it trusts.'],
    ];

    /** The entries that a visitor finds rather than earns; resources/js/Discoveries.js reports them by these names. */
    public const DISCOVERIES = ['gate', 'root', 'cable', 'fed', 'bolts', 'honey'];

    /** What has to be switched on in Admin > Site settings (any one of these) before an entry can be earned. */
    private const NEEDS = [
        'note' => ['guestbook'],
        'comment' => ['comments'],
        'posts' => ['comments'],
        'tip' => ['recommendations'],
        'hibernation' => ['guestbook', 'comments'],
        'pinned' => ['guestbook'],
    ];

    /** How long something counts as new, in days. */
    private const NEW_FOR = 14;

    /** @param  array<string, CarbonInterface>  $since  Entry => since when it has been on file. */
    private function __construct(public readonly int $level, private readonly array $since) {}

    public static function of(User $user): self
    {
        $since = array_filter(self::evidence($user));
        $level = collect(self::LEVELS)->filter(fn (array $level) => $level[0] <= count($since))->keys()->last();

        return new self($level, $since);
    }

    public function name(): string
    {
        return self::LEVELS[$this->level][1];
    }

    public function aboutYou(): string
    {
        return self::LEVELS[$this->level][2];
    }

    /** How many more entries the next level takes, or null at the top. */
    public function untilNext(): ?int
    {
        return isset(self::LEVELS[$this->level + 1]) ? self::LEVELS[$this->level + 1][0] - count($this->since) : null;
    }

    /** @return array<int, ?string> Level => the line about the bear, or null when it is still classified. */
    public function aboutTheBear(): array
    {
        return array_map(fn (int $level) => $level <= $this->level ? self::LEVELS[$level][3] : null, array_combine(range(1, 5), range(1, 5)));
    }

    /**
     * What is on file, latest first, and then what isn't. An entry that isn't has no name or text, only
     * its clue: the page source shouldn't give away more than the page does.
     *
     * @return Collection<string, array{name: ?string, text: ?string, clue: string, since: ?CarbonInterface, isNew: bool}>
     */
    public function entries(): Collection
    {
        return collect(self::ENTRIES)
            ->map(function (array $entry, string $key) {
                $since = $this->since[$key] ?? null;

                return [
                    'name' => $since ? $entry[0] : null,
                    'text' => $since ? $entry[1] : null,
                    'clue' => self::isOpen($key) ? $entry[2] : 'This one is closed at the moment.',
                    'since' => $since,
                    'isNew' => $since !== null && $since->isAfter(now()->subDays(self::NEW_FOR)),
                ];
            })
            ->sortByDesc(fn (array $entry) => $entry['since']?->getTimestamp() ?? 0);
    }

    private static function isOpen(string $entry): bool
    {
        $needs = self::NEEDS[$entry] ?? null;

        return $needs === null || collect($needs)->contains(fn (string $feature) => (bool) Setting::get("{$feature}.enabled"));
    }

    /**
     * Since when each entry has been true, or null if it isn't. These are queries of their own: loading
     * only part of $user->comments onto the user would leave that part behind for whoever reads it next.
     *
     * @return array<string, ?CarbonInterface>
     */
    private static function evidence(User $user): array
    {
        $notes = $user->guestbookEntries()->approved()->oldest('approved_at')->get(['is_pinned', 'approved_at', 'created_at', 'updated_at']);
        $comments = $user->comments()->approved()->oldest('approved_at')->get(['commentable_type', 'commentable_id', 'approved_at', 'created_at']);
        $reactions = $user->reactions()->groupBy('type')->selectRaw('type, min(created_at) as since')->pluck('since', 'type')->only(array_keys(Reaction::TYPES));
        $favourites = $user->favourites()->groupBy('favouritable_type')->selectRaw('favouritable_type, min(created_at) as since')->pluck('since')->sort()->values();
        $discoveries = $user->discoveries()->whereIn('name', self::DISCOVERIES)->pluck('created_at', 'name');

        return [
            'note' => $notes->first()?->approved_at,
            'comment' => $comments->first()?->approved_at,
            'posts' => $comments->unique(fn ($comment) => $comment->commentable_type.$comment->commentable_id)->values()->get(2)?->approved_at,
            'tip' => Carbon::make($user->recommendations()->where('status', 'done')->min('done_at')),
            'reactions' => $reactions->count() === count(Reaction::TYPES) ? Carbon::make($reactions->max()) : null,
            'favourites' => Carbon::make($favourites->get(2)),
            'locks' => collect([$user->passkeys()->min('created_at'), $user->two_factor_confirmed_at])->filter()->map(fn ($date) => Carbon::make($date))->min(),
            'hibernation' => self::backAfterMonthsAway($notes->concat($comments)),
            'pinned' => $notes->where('is_pinned', true)->min('updated_at'),
            ...$discoveries->all(),
        ];
    }

    /** When something appeared that was written three months or more after the one before it. */
    private static function backAfterMonthsAway(Collection $written): ?CarbonInterface
    {
        return $written->sortBy('created_at')->values()->sliding(2)
            ->map(fn (Collection $pair) => $pair->values())
            ->first(fn (Collection $pair) => $pair[0]->created_at->diffInDays($pair[1]->created_at) >= 90)
            ?->get(1)->approved_at;
    }
}
