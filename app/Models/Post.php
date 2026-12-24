<?php

namespace App\Models;

use App\Models\Concerns\HasFavourites;
use App\Models\Concerns\HasReactions;
use App\Support\Article;
use Database\Factories\PostFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

class Post extends Model
{
    /** @use HasFactory<PostFactory> */
    use HasFactory, HasFavourites, HasReactions;

    protected $fillable = ['title', 'slug', 'excerpt', 'body', 'cover_url', 'published_at'];

    protected function casts(): array
    {
        return ['published_at' => 'datetime', 'views' => 'integer'];
    }

    protected static function booted(): void
    {
        static::saving(function (Post $post) {
            $post->slug = Str::slug($post->slug ?: $post->title);
        });

        // Polymorphic rows have no foreign key to cascade, so clear them up here.
        static::deleting(function (Post $post) {
            $post->comments()->delete();
            $post->favourites()->delete();
            $post->reactions()->delete();
        });
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class);
    }

    public function comments(): MorphMany
    {
        return $this->morphMany(Comment::class, 'commentable');
    }

    /** Live posts: published and not scheduled for later. */
    public function scopePublished(Builder $query): Builder
    {
        return $query->whereNotNull('published_at')->where('published_at', '<=', now());
    }

    public function isPublished(): bool
    {
        return $this->published_at !== null && $this->published_at->isPast();
    }

    public function isPubliclyVisible(): bool
    {
        return $this->isPublished();
    }

    public function status(): string
    {
        return match (true) {
            $this->published_at === null => 'draft',
            $this->published_at->isFuture() => 'scheduled',
            default => 'published',
        };
    }

    /** Body rendered from markdown; raw HTML is escaped and unsafe links dropped. */
    public function html(): HtmlString
    {
        return new HtmlString(Article::render($this->body));
    }

    /** The body as its own page shows it, with linkable headings and a list of them. */
    public function article(): Article
    {
        return Article::fromMarkdown($this->body);
    }

    /**
     * Other live posts that share the most tags with this one, newest first among equals.
     *
     * @return Collection<int, Post>
     */
    public function related(int $limit = 2): Collection
    {
        $sharesTag = fn (Builder $tags) => $tags->whereKey($this->tags->modelKeys());

        return static::published()
            ->whereKeyNot($this->getKey())
            ->whereHas('tags', $sharesTag)
            ->withCount(['tags as shared_tags_count' => $sharesTag])
            ->orderByDesc('shared_tags_count')
            ->latest('published_at')
            ->with('tags')
            ->limit($limit)
            ->get();
    }

    public function summary(): string
    {
        return $this->excerpt ?: Str::limit(trim(strip_tags($this->html())), 180);
    }

    /** The post's details in the form search engines read (schema.org), safe to print inside a <script> tag. */
    public function structuredData(): HtmlString
    {
        $site = ['@type' => 'Person', 'name' => config('app.name'), 'url' => route('home')];

        return new HtmlString(json_encode(array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'BlogPosting',
            'headline' => $this->title,
            'description' => $this->summary(),
            'image' => $this->cover_url ?: asset('img/social-card.jpg'),
            'datePublished' => $this->published_at?->toIso8601String(),
            'dateModified' => $this->updated_at?->toIso8601String(),
            'mainEntityOfPage' => route('blog.show', $this),
            'author' => $site,
            'publisher' => $site,
        ]), JSON_HEX_TAG | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
    }

    public function readingMinutes(): int
    {
        return max(1, (int) ceil($this->wordCount() / 220));
    }

    public function wordCount(): int
    {
        return str_word_count(strip_tags($this->body));
    }

    public function favouriteLabel(): string
    {
        return $this->title;
    }

    public function favouriteUrl(): string
    {
        return route('blog.show', $this);
    }
}
