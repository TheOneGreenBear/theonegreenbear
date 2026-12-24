<?php

namespace App\Http\Controllers;

use App\Services\Debrief;
use Illuminate\View\View;

class DebriefController extends Controller
{
    public function __invoke(Debrief $debrief, ?int $year = null): View
    {
        $years = Debrief::years();
        $year ??= Debrief::currentYear();
        abort_unless($years->contains($year), 404);

        return view('debrief', $debrief->of($year) + ['years' => $years]);
    }
}
