<?php

namespace App\Support;

/** The built-in exercise library offered when logging a workout, grouped by equipment. */
final class ExerciseCatalogue
{
    public const EQUIPMENT = [
        'barbell' => 'Barbell',
        'dumbbell' => 'Dumbbell',
        'machine' => 'Machine',
        'cable' => 'Cable',
        'kettlebell' => 'Kettlebell',
        'bodyweight' => 'Bodyweight',
        'cardio' => 'Cardio',
    ];

    private const EXERCISES = [
        'barbell' => [
            'Bench press', 'Incline bench press', 'Close-grip bench press', 'Squat', 'Front squat', 'Deadlift',
            'Romanian deadlift', 'Sumo deadlift', 'Overhead press', 'Barbell row', 'Hip thrust', 'Barbell curl',
            'Good morning', 'Barbell lunge',
        ],
        'dumbbell' => [
            'Dumbbell bench press', 'Incline dumbbell press', 'Dumbbell shoulder press', 'Arnold press', 'Lateral raise',
            'Rear delt fly', 'Dumbbell fly', 'Dumbbell row', 'Bicep curl', 'Hammer curl', 'Tricep extension',
            'Goblet squat', 'Dumbbell lunge', 'Bulgarian split squat', 'Dumbbell Romanian deadlift', 'Shrug',
        ],
        'machine' => [
            'Leg press', 'Hack squat', 'Smith machine squat', 'Leg extension', 'Leg curl', 'Calf raise machine',
            'Hip abductor', 'Hip adductor', 'Chest press machine', 'Pec deck', 'Shoulder press machine',
            'Lat pulldown', 'Seated row machine', 'Assisted pull-up', 'Back extension',
        ],
        'cable' => [
            'Cable fly', 'Tricep pushdown', 'Overhead cable extension', 'Cable curl', 'Face pull', 'Seated cable row',
            'Cable lateral raise', 'Straight-arm pulldown', 'Cable crunch', 'Woodchopper',
        ],
        'kettlebell' => [
            'Kettlebell swing', 'Kettlebell goblet squat', 'Kettlebell clean and press', 'Turkish get-up',
        ],
        'bodyweight' => [
            'Pull-ups', 'Chin-ups', 'Push-ups', 'Dips', 'Inverted row', 'Sit-ups', 'Hanging leg raise', 'Lunges',
            'Burpees',
        ],
        'cardio' => [
            'Treadmill', 'Running', 'Walking', 'Exercise bike', 'Spin bike', 'Assault bike', 'Cycling',
            'Rowing machine', 'Cross trainer', 'Stair climber', 'Ski erg', 'Swimming', 'Skipping',
        ],
    ];

    /** @return list<array{name: string, equipment: string, kind: string}> */
    public static function all(): array
    {
        $items = [];
        foreach (self::EXERCISES as $equipment => $names) {
            foreach ($names as $name) {
                $items[] = ['name' => $name, 'equipment' => $equipment, 'kind' => $equipment === 'cardio' ? 'cardio' : 'strength'];
            }
        }

        return $items;
    }

    /** The library entry with this name, ignoring case and surrounding spaces. */
    public static function find(string $name): ?array
    {
        $key = mb_strtolower(trim($name));

        foreach (self::all() as $item) {
            if (mb_strtolower($item['name']) === $key) {
                return $item;
            }
        }

        return null;
    }
}
