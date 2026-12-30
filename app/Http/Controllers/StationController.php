<?php

namespace App\Http\Controllers;

use App\Actions\Sync\SiteSync;
use App\Models\Setting;
use App\Models\StationReading;
use App\Models\SyncRun;
use App\Support\Release;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/** The computer the site runs on. No names, addresses or versions: those only help someone break in. */
class StationController extends Controller
{
    /** Each point on the chart is the average over this many minutes. */
    private const MINUTES_PER_POINT = 30;

    public function __invoke(): View
    {
        abort_unless(Setting::get('station.enabled'), 404);

        return view('station', [
            'latest' => StationReading::latest('id')->first(),
            'temperatures' => $this->temperatures(),
            'updatedAt' => Release::updatedAt(),
            'syncs' => collect(SiteSync::providers())
                ->mapWithKeys(fn (string $provider) => [SiteSync::LABELS[$provider] => SyncRun::latestFor($provider, SyncRun::SUCCEEDED)?->created_at])
                ->filter(),
        ]);
    }

    /**
     * The last 24 hours as evenly spaced averages, oldest first. A stretch without readings is null.
     *
     * @return Collection<int, array{at: Carbon, value: ?float}>
     */
    private function temperatures(): Collection
    {
        $step = self::MINUTES_PER_POINT * 60;
        $end = intdiv(now()->timestamp, $step);
        $points = intdiv(86400, $step);

        $averages = StationReading::where('created_at', '>=', Carbon::createFromTimestamp(($end - $points + 1) * $step))
            ->whereNotNull('temperature')
            ->get(['temperature', 'created_at'])
            ->groupBy(fn (StationReading $reading) => intdiv($reading->created_at->timestamp, $step))
            ->map(fn (Collection $readings) => round($readings->avg('temperature'), 1));

        return collect(range($end - $points + 1, $end))->map(fn (int $slot) => [
            'at' => Carbon::createFromTimestamp($slot * $step),
            'value' => $averages->get($slot),
        ]);
    }
}
