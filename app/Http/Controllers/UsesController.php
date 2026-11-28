<?php

namespace App\Http\Controllers;

use App\Models\UsesItem;
use Illuminate\View\View;

class UsesController extends Controller
{
    public function __invoke(): View
    {
        $items = UsesItem::orderBy('category')->orderBy('sort_order')->orderBy('name')->get();

        return view('uses', [
            'groups' => $items->groupBy('category'),
            'total' => $items->count(),
        ]);
    }
}
