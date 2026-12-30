<?php

namespace App\Http\Controllers;

use App\Services\Clearance;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Hidden jokes a visitor puts on their file, with the button on the slip that appears when they find
 * one (components/discoveries). Anyone can claim one without finding it. That's fine: nobody else
 * ever sees it, so there is nobody to fool.
 */
class DiscoveryController extends Controller
{
    public function store(Request $request, string $name): JsonResponse
    {
        $user = $request->user();
        $before = Clearance::of($user);
        $user->discoveries()->firstOrCreate(['name' => $name]);
        $after = Clearance::of($user);
        $entry = $after->entries()[$name];

        return response()->json([
            'name' => __($entry['name']),
            'text' => __($entry['text']),
            'raised' => $after->level > $before->level ? __('Clearance raised to level :level: :name.', ['level' => $after->level, 'name' => __($after->name())]) : null,
        ]);
    }

    public function destroy(Request $request): RedirectResponse
    {
        $request->user()->discoveries()->delete();

        return back()->with('favourite_status', __('Shredded. The bear remembers nothing.'));
    }
}
