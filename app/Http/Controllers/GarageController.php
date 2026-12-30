<?php

namespace App\Http\Controllers;

use App\Models\LogbookEntry;
use App\Models\Setting;
use App\Support\CarManual;
use Illuminate\View\View;

class GarageController extends Controller
{
    public function __invoke(): View
    {
        $parts = collect(CarManual::parts());
        $faults = collect(CarManual::faults());
        $codes = collect(CarManual::codes());

        $fuses = collect(CarManual::fuses());
        $logbook = LogbookEntry::newestFirst()->get();

        return view('garage', [
            'systems' => CarManual::systems(),
            'parts' => $parts,
            'partsBySystem' => $parts->groupBy('system', preserveKeys: true),
            'numbers' => CarManual::numbers(),
            'fuses' => $fuses,
            // Part key => the fuses that feed it, each with the key of its fuse box.
            'fusesByPart' => $fuses
                ->flatMap(fn (array $list, string $box) => array_map(fn (array $fuse) => $fuse + ['box' => $box], $list))
                ->reduce(function (array $byPart, array $fuse) {
                    foreach ($fuse['parts'] as $part) {
                        $byPart[$part][] = $fuse;
                    }

                    return $byPart;
                }, []),
            'faults' => $faults,
            'codes' => $codes,
            'codesByFault' => $codes->keys()->groupBy(fn (string $code) => $codes[$code]['fault']),
            // Part key => the faults that check it, for the links on each part.
            'faultsByPart' => $parts->map(fn (array $part, string $key) => $faults
                ->filter(fn (array $fault) => in_array($key, array_column($fault['checks'], 'part'), true))
                ->map(fn (array $fault) => $fault['title'])),
            'logbook' => $logbook,
            // Part key => the entries about it.
            'logbookByPart' => $parts->map(fn (array $part, string $key) => $logbook->filter(fn (LogbookEntry $entry) => in_array($key, $entry->parts, true))),
            'plate' => Setting::get('garage.plate'),
            'showCosts' => (bool) Setting::get('garage.show_costs'),
        ]);
    }
}
