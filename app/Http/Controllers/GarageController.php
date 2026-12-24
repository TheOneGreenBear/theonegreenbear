<?php

namespace App\Http\Controllers;

use App\Support\CarManual;
use Illuminate\View\View;

class GarageController extends Controller
{
    public function __invoke(): View
    {
        $parts = collect(CarManual::parts());
        $faults = collect(CarManual::faults());
        $codes = collect(CarManual::codes());

        return view('garage', [
            'systems' => CarManual::systems(),
            'parts' => $parts,
            'partsBySystem' => $parts->groupBy('system', preserveKeys: true),
            'faults' => $faults,
            'codes' => $codes,
            'codesByFault' => $codes->keys()->groupBy(fn (string $code) => $codes[$code]['fault']),
            // Part key => the faults that check it, for the links on each part.
            'faultsByPart' => $parts->map(fn (array $part, string $key) => $faults
                ->filter(fn (array $fault) => in_array($key, array_column($fault['checks'], 'part'), true))
                ->map(fn (array $fault) => $fault['title'])),
        ]);
    }
}
