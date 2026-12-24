<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Models\Tag;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BlogController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));

        $posts = Post::published()
            ->with('tags')
            ->withCount(['comments' => fn ($q) => $q->approved()])
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('title', 'like', "%{$search}%")
                ->orWhere('body', 'like', "%{$search}%")))
            ->latest('published_at')
            ->paginate(9)
            ->withQueryString();
        abort_if($posts->currentPage() > $posts->lastPage(), 404);

        return view('blog.index', [
            'posts' => $posts,
            'search' => $search,
            'tag' => null,
            'tags' => $this->tagCloud(),
            'total' => Post::published()->count(),
        ]);
    }

    public function tag(Tag $tag): View
    {
        $posts = $tag->posts()->published()
            ->with('tags')
            ->withCount(['comments' => fn ($q) => $q->approved()])
            ->latest('published_at')
            ->paginate(9);
        abort_if($posts->currentPage() > $posts->lastPage(), 404);

        return view('blog.index', [
            'posts' => $posts,
            'search' => '',
            'tag' => $tag,
            'tags' => $this->tagCloud(),
            'total' => Post::published()->count(),
        ]);
    }

    public function show(Request $request, Post $post): View
    {
        // Drafts and scheduled posts are only visible to the owner, as a preview.
        abort_unless($post->isPublished() || $request->user()?->isOwner(), 404);

        if ($post->isPublished()) {
            // Straight on the table, so a view doesn't count as an edit (updated_at feeds the sitemap).
            Post::whereKey($post->getKey())->toBase()->increment('views');
        }

        $published = Post::published()->latest('published_at');

        return view('blog.show', [
            'post' => $post->load('tags'),
            'article' => $post->article(),
            'related' => $post->related(),
            'newer' => $post->isPublished() ? (clone $published)->where('published_at', '>', $post->published_at)->reorder('published_at')->first() : null,
            'older' => $post->isPublished() ? (clone $published)->where('published_at', '<', $post->published_at)->first() : null,
        ]);
    }

    /** Tags with at least one live post, most used first. */
    private function tagCloud()
    {
        return Tag::whereHas('posts', fn ($q) => $q->published())
            ->withCount(['posts' => fn ($q) => $q->published()])
            ->orderByDesc('posts_count')
            ->orderBy('name')
            ->get();
    }
}
