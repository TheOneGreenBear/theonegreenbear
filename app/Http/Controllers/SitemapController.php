<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Support\SitePages;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    private const PAGES = ['home', 'about', 'projects', 'games', 'anime', 'spotify', 'gym', 'garage', 'uses', 'blog.index', 'guestbook', 'contact', 'privacy'];

    public function __invoke(): Response
    {
        return response()
            ->view('sitemap', [
                'pages' => array_keys(SitePages::all()),
                'posts' => Post::published()->latest('published_at')->get(['slug', 'updated_at']),
            ])
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }
}
