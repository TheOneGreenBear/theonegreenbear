<?php

namespace App\Http\Controllers;

use App\Models\Post;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    private const PAGES = ['home', 'about', 'projects', 'games', 'anime', 'spotify', 'gym', 'debrief', 'uses', 'blog.index', 'guestbook', 'contact', 'privacy'];

    public function __invoke(): Response
    {
        return response()
            ->view('sitemap', [
                'pages' => self::PAGES,
                'posts' => Post::published()->latest('published_at')->get(['slug', 'updated_at']),
            ])
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }
}
