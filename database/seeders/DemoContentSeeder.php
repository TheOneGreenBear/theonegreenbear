<?php

namespace Database\Seeders;

use App\Models\GuestbookEntry;
use App\Models\GymGoal;
use App\Models\Post;
use App\Models\Recommendation;
use App\Models\Tag;
use App\Models\User;
use App\Models\UsesItem;
use App\Models\Workout;
use Illuminate\Database\Seeder;

/**
 * Made-up content so every page has something on it during local development.
 * Run with: php artisan db:seed --class=DemoContentSeeder
 */
class DemoContentSeeder extends Seeder
{
    public function run(): void
    {
        $visitor = User::firstOrCreate(
            ['email' => 'visitor@example.com'],
            ['name' => 'Demo Visitor', 'password' => 'password', 'email_verified_at' => now()],
        );

        $this->posts($visitor);
        $this->uses();
        $this->workouts();

        GuestbookEntry::firstOrCreate(
            ['user_id' => $visitor->id, 'body' => 'Love the intel-file look. Great site!'],
            ['approved_at' => now()],
        );

        Recommendation::firstOrCreate(
            ['user_id' => $visitor->id, 'title' => 'An example anime'],
            ['category' => 'anime', 'url' => 'https://example.com/anime', 'note' => 'Great soundtrack.', 'status' => 'pending'],
        );
    }

    private function posts(User $visitor): void
    {
        $posts = [
            ['Building this site', 'laravel, meta', "This site pulls my games, anime, music and code into one place.\n\n## How it works\n\n- Steam, MyAnimeList, Spotify and GitHub sync on a schedule\n- Everything else is written in the admin area\n\n```php\nphp artisan site:sync\n```"],
            ['A month of training', 'gym', "Four sessions a week, mostly push / pull / legs.\n\n> Consistency beats intensity.\n\nThe **Gym** page tracks it all."],
            ['Backlog clearing', 'games, anime', 'Working through the backlog one weekend at a time.'],
        ];

        foreach ($posts as $i => [$title, $tags, $body]) {
            $post = Post::firstOrCreate(['title' => $title], [
                'body' => $body,
                'published_at' => now()->subDays(($i + 1) * 9),
            ]);
            $post->tags()->sync(Tag::fromList($tags)->pluck('id'));

            if ($i === 0 && $post->comments()->doesntExist()) {
                $post->comments()->create(['user_id' => $visitor->id, 'body' => 'Nice write-up!', 'approved_at' => now()]);
            }
        }

        Post::firstOrCreate(['title' => 'Draft: next steps'], ['body' => 'Still writing this one.']);
    }

    private function uses(): void
    {
        $items = [
            'Desk' => [['Mechanical keyboard', 'Tactile switches'], ['27" monitor', '1440p, 144 Hz'], ['Desk mic', 'For calls and streams']],
            'Software' => [['VS Code', 'Editor of choice'], ['Laravel Herd', 'Local PHP environment'], ['Spotify', 'Always on']],
            'Gym' => [['Lifting belt', null], ['Wrist wraps', null]],
        ];

        foreach ($items as $category => $list) {
            foreach ($list as $order => [$name, $description]) {
                UsesItem::firstOrCreate(['category' => $category, 'name' => $name], ['description' => $description, 'sort_order' => $order]);
            }
        }
    }

    private function workouts(): void
    {
        if (Workout::exists()) {
            return;
        }

        $plan = [
            ['Push day', 'push', [['Bench press', 3, 8, 70], ['Overhead press', 3, 8, 40], ['Dips', 3, 12, 0]]],
            ['Pull day', 'pull', [['Deadlift', 3, 5, 120], ['Pull-ups', 3, 8, 0], ['Barbell row', 3, 8, 60]]],
            ['Leg day', 'legs', [['Squat', 5, 5, 100], ['Romanian deadlift', 3, 10, 80], ['Leg press', 3, 12, 160]]],
        ];

        foreach (range(0, 20) as $i) {
            [$title, $focus, $sets] = $plan[$i % 3];
            $workout = Workout::create([
                'performed_on' => now()->subDays(40 - $i * 2),
                'title' => $title,
                'focus' => $focus,
                'duration_minutes' => 55 + ($i % 4) * 5,
            ]);

            foreach ($sets as $position => [$exercise, $setCount, $reps, $kg]) {
                // A little progression over time so personal bests move.
                $workout->sets()->create([
                    'exercise' => $exercise,
                    'sets' => $setCount,
                    'reps' => $reps,
                    'weight_kg' => $kg ? $kg + intdiv($i, 3) * 2.5 : 0,
                    'position' => $position,
                ]);
            }

            // A cardio finisher every other session.
            if ($i % 2 === 0) {
                $workout->sets()->create([
                    'exercise' => $i % 4 === 0 ? 'Rowing machine' : 'Treadmill',
                    'kind' => 'cardio',
                    'duration_minutes' => 10 + ($i % 3) * 5,
                    'distance_km' => $i % 4 === 0 ? 2 + ($i % 3) * 0.5 : null,
                    'position' => count($sets),
                ]);
            }
        }

        GymGoal::create(['exercise' => 'Deadlift', 'target_kg' => 140]);
        GymGoal::create(['exercise' => 'Bench press', 'target_kg' => 100]);
        GymGoal::create(['exercise' => 'Squat', 'target_kg' => 110]);
    }
}
