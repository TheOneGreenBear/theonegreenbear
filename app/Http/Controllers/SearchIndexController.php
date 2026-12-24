<?php

namespace App\Http\Controllers;

use App\Services\SearchIndex;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/** The list behind quick search. The browser fetches it once and does the searching itself. */
class SearchIndexController extends Controller
{
    public function __invoke(Request $request, SearchIndex $index): Response
    {
        // A plain response rather than response()->json(), so the page cache can keep it.
        return response(
            json_encode($index->groupsFor($request->user()), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            headers: ['Content-Type' => 'application/json'],
        );
    }
}
