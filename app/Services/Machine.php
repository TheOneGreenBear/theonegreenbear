<?php

namespace App\Services;

use Illuminate\Support\Carbon;

/**
 * Reads the gauges of the computer the site runs on. They are plain files that Linux keeps up to
 * date. A gauge this computer doesn't have is null, so this also works on a laptop.
 */
class Machine
{
    /** @param  string  $root  Where the system's files start; tests point this at made-up ones. */
    public function __construct(private readonly string $root = '') {}

    /** @return array{temperature: ?float, processor: ?int, memory: ?int, disk: ?int, up_since: ?Carbon} */
    public function measure(): array
    {
        $temperature = $this->read('/sys/class/thermal/thermal_zone0/temp');
        $uptime = $this->read('/proc/uptime');

        return [
            'temperature' => is_numeric($temperature) ? round($temperature / 1000, 1) : null,
            'processor' => $this->processor(),
            'memory' => $this->memory(),
            'disk' => $this->disk(),
            'up_since' => $uptime ? now()->subSeconds((int) $uptime) : null,
        ];
    }

    /** Work over the last five minutes as a share of what all processor cores can do. */
    private function processor(): ?int
    {
        $load = explode(' ', (string) $this->read('/proc/loadavg'))[1] ?? null;
        $cores = preg_match_all('/^processor\s*:/m', (string) $this->read('/proc/cpuinfo'));

        return is_numeric($load) && $cores ? $this->percent($load / $cores) : null;
    }

    private function memory(): ?int
    {
        preg_match_all('/^(MemTotal|MemAvailable):\s+(\d+)/m', (string) $this->read('/proc/meminfo'), $matches);
        $kilobytes = array_combine($matches[1], $matches[2]);

        return isset($kilobytes['MemTotal'], $kilobytes['MemAvailable'])
            ? $this->percent(1 - $kilobytes['MemAvailable'] / $kilobytes['MemTotal'])
            : null;
    }

    private function disk(): ?int
    {
        $total = @disk_total_space(base_path());
        $free = @disk_free_space(base_path());

        return $total && $free !== false ? $this->percent(1 - $free / $total) : null;
    }

    private function percent(float $share): int
    {
        return (int) round(min(1, max(0, $share)) * 100);
    }

    private function read(string $file): ?string
    {
        $contents = @file_get_contents($this->root.$file);

        return $contents === false ? null : trim($contents);
    }
}
