<?php

namespace App\Support;

/**
 * The garage page's reference data for the car: parts, faults and fault codes.
 *
 * It lives in resources/garage/*.json so it can be added to without touching code:
 *  - systems.json: system key => name;
 *  - parts.json: part key => system, name, where, does, signs, and optional specs (Jaguar's own figures),
 *    done (work already carried out on this car), marked (the number read off this car's own part),
 *    checked (photo or owner: how the part was checked on this car) and manual (car: its place matches
 *    Jaguar's XF workshop manual; engine: it matches the manual's pages for this engine in another car);
 *    Each part also needs a shape with the same key in resources/js/garage (the README lists the files);
 *  - numbers.json: part key => the Jaguar part numbers for this car, each with the sellers that list it for
 *    the 2.2 diesel. Leave out numbers that sellers disagree on or that only fit other cars;
 *  - fuses.json: fuse box part key => its fuses, each with the parts it feeds;
 *  - faults.json: fault key => title, group, urgency (stop, soon or plan), summary, safety, keywords and
 *    checks in the order to do them. A check's optional "goto" is the key of another fault;
 *  - codes.json: diagnostic code => meaning and the fault to open.
 */
final class CarManual
{
    /** @return array<string, string> */
    public static function systems(): array
    {
        return self::read('systems');
    }

    /** @return array<string, array{system: string, name: string, where: string, does: string, signs: string, specs?: list<array{label: string, value: string}>, done?: string, marked?: string, checked?: string, manual?: string}> */
    public static function parts(): array
    {
        return self::read('parts');
    }

    /** @return array<string, list<array{name: string, number: string, sellers: list<string>, note?: string}>> */
    public static function numbers(): array
    {
        return self::read('numbers');
    }

    /** @return array<string, list<array{fuse: string, amps: int, colour: ?string, circuit: string, parts: list<string>}>> */
    public static function fuses(): array
    {
        return self::read('fuses');
    }

    /** @return array<string, array{title: string, group: string, urgency: string, summary: string, safety: ?string, keywords: string, checks: list<array{part: string, title: string, how: string, fix: string, goto?: string}>}> */
    public static function faults(): array
    {
        return self::read('faults');
    }

    /** @return array<string, array{meaning: string, fault: string}> */
    public static function codes(): array
    {
        return self::read('codes');
    }

    private static function read(string $file): array
    {
        return once(fn () => json_decode((string) file_get_contents(resource_path("garage/{$file}.json")), true, flags: JSON_THROW_ON_ERROR));
    }
}
