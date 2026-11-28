<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Models\Setting;
use Illuminate\Http\Response;

/** RSS 2.0 feed of the latest blog posts. */
class FeedController extends Controller
{
    public function __invoke(): Response
    {
        $posts = Post::published()->latest('published_at')->limit(20)->get();

        return response()
            ->view('blog.feed', [
                'posts' => $posts,
                'description' => Setting::get('about.tagline'),
            ])
            ->header('Content-Type', 'application/rss+xml; charset=UTF-8');
    }
}
