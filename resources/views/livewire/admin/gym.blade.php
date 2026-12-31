<?php

use App\Models\GymGoal;
use App\Models\Workout;
use App\Models\WorkoutSet;
use App\Support\ExerciseCatalogue;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Volt\Component;
use Livewire\WithPagination;

new #[Layout('components.layouts.app')] #[Title('Gym log')] class extends Component {
    use WithPagination, \App\Livewire\Concerns\OwnerOnly;

    public ?int $editing = null;

    public bool $showForm = false;

    public string $performed_on = '';
    public string $title = '';
    public string $focus = 'push';
    public ?int $duration_minutes = null;
    public string $notes = '';

    /**
     * Strength rows use sets, reps and weight_kg; cardio rows use duration_minutes and distance_km.
     *
     * @var list<array{exercise: string, kind: string, sets: int|string|null, reps: int|string|null, weight_kg: float|string|null, duration_minutes: int|string|null, distance_km: float|string|null}>
     */
    public array $rows = [];

    public string $goal_exercise = '';
    public string $goal_kg = '';

    public function create(): void
    {
        $this->resetForm();
        $this->performed_on = now()->toDateString();
        $this->showForm = true;
    }

    /** Start a new session from an old one: same exercises, today's date. */
    public function repeat(int $id): void
    {
        $this->edit($id);
        $this->editing = null;
        $this->performed_on = now()->toDateString();
        $this->notes = '';
    }

    public function edit(int $id): void
    {
        $workout = Workout::with('sets')->findOrFail($id);

        $this->editing = $workout->id;
        $this->performed_on = $workout->performed_on->toDateString();
        $this->title = $workout->title;
        $this->focus = $workout->focus;
        $this->duration_minutes = $workout->duration_minutes;
        $this->notes = (string) $workout->notes;
        $this->rows = $workout->sets->map(fn (WorkoutSet $set) => $set->only(self::FIELDS))->all();
        $this->showForm = true;
    }

    private const FIELDS = ['exercise', 'kind', 'sets', 'reps', 'weight_kg', 'duration_minutes', 'distance_km'];

    /**
     * Add an exercise picked from the library (or typed in as a new one). Its numbers start from
     * the last time it was logged, so a repeat session needs only the changes.
     */
    public function addExercise(string $name, string $kind = 'strength'): void
    {
        $name = mb_substr(trim($name), 0, 100);
        if ($name === '') {
            return;
        }

        $kind = array_key_exists($kind, WorkoutSet::KINDS) ? $kind : 'strength';

        $last = WorkoutSet::query()
            ->whereRaw('lower(exercise) = ?', [mb_strtolower($name)])
            ->where('kind', $kind)
            ->latest('id')
            ->first();

        $this->rows[] = $last
            ? ['exercise' => $name] + $last->only(self::FIELDS)
            : $this->blankRow($name, $kind);
    }

    public function removeRow(int $index): void
    {
        unset($this->rows[$index]);
        $this->rows = array_values($this->rows);
    }

    public function save(): void
    {
        // Rows with no exercise name are ignored rather than rejected.
        // Rows without a kind count as weights.
        $this->rows = array_values(array_map(
            fn ($row) => $row + ['kind' => 'strength'] + array_fill_keys(self::FIELDS, null),
            array_filter($this->rows, fn ($row) => trim((string) ($row['exercise'] ?? '')) !== ''),
        ));

        $this->validate([
            'performed_on' => ['required', 'date'],
            'title' => ['required', 'string', 'max:120'],
            'focus' => ['required', Rule::in(array_keys(Workout::FOCUSES))],
            'duration_minutes' => ['nullable', 'integer', 'min:1', 'max:600'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'rows.*.exercise' => ['required', 'string', 'max:100'],
            'rows.*.kind' => ['required', Rule::in(array_keys(WorkoutSet::KINDS))],
            'rows.*.sets' => ['exclude_unless:rows.*.kind,strength', 'required', 'integer', 'min:1', 'max:100'],
            'rows.*.reps' => ['exclude_unless:rows.*.kind,strength', 'required', 'integer', 'min:1', 'max:1000'],
            'rows.*.weight_kg' => ['exclude_unless:rows.*.kind,strength', 'nullable', 'numeric', 'min:0', 'max:1000'],
            'rows.*.duration_minutes' => ['exclude_unless:rows.*.kind,cardio', 'nullable', 'required_without:rows.*.distance_km', 'integer', 'min:1', 'max:1440'],
            'rows.*.distance_km' => ['exclude_unless:rows.*.kind,cardio', 'nullable', 'numeric', 'min:0.01', 'max:1000'],
        ], [
            'rows.*.duration_minutes.required_without' => __('Give a cardio entry its minutes, its distance, or both.'),
        ]);

        DB::transaction(function () {
            $workout = $this->editing ? Workout::findOrFail($this->editing) : new Workout;
            $workout->fill([
                'performed_on' => $this->performed_on,
                'title' => $this->title,
                'focus' => $this->focus,
                'duration_minutes' => $this->duration_minutes ?: null,
                'notes' => $this->notes ?: null,
            ])->save();

            $workout->sets()->delete();
            foreach ($this->rows as $position => $row) {
                $cardio = $row['kind'] === 'cardio';

                $workout->sets()->create([
                    'exercise' => trim($row['exercise']),
                    'kind' => $row['kind'],
                    'sets' => $cardio ? null : (int) $row['sets'],
                    'reps' => $cardio ? null : (int) $row['reps'],
                    'weight_kg' => $cardio ? 0 : (float) ($row['weight_kg'] ?: 0),
                    'duration_minutes' => $cardio && $row['duration_minutes'] ? (int) $row['duration_minutes'] : null,
                    'distance_km' => $cardio && $row['distance_km'] ? (float) $row['distance_km'] : null,
                    'position' => $position,
                ]);
            }
        });

        // The best kind of message to get after a session.
        $reached = GymGoal::board()
            ->filter(fn (array $standing) => $standing['reached_on']?->isSameDay(Carbon::parse($this->performed_on)))
            ->map(fn (array $standing) => $standing['goal']->exercise.' '.WorkoutSet::trimNumber($standing['goal']->target_kg).' kg');

        $this->resetForm();
        session()->flash('gym_status', $reached->isEmpty() ? __('Workout saved.') : __('Workout saved. Goal reached: :goals. The bear is impressed.', ['goals' => $reached->implode(', ')]));
    }

    /** A goal is for a lift that is in the log already, so its name always matches, and has to be a step up. */
    public function addGoal(): void
    {
        $best = WorkoutSet::progress()->mapWithKeys(fn (array $lift) => [$lift['exercise'] => $lift['points']->max('kg')]);

        $this->validate([
            'goal_exercise' => ['required', Rule::in($best->keys())],
            'goal_kg' => ['bail', 'required', 'numeric', 'decimal:0,2', 'max:1000', 'gt:'.$best->get($this->goal_exercise, 0)],
        ], [
            'goal_kg.gt' => __('Your best is :value kg already. Aim higher.'),
        ], ['goal_exercise' => __('exercise'), 'goal_kg' => __('goal')]);

        GymGoal::firstOrCreate(['exercise' => $this->goal_exercise, 'target_kg' => (float) $this->goal_kg]);

        $this->reset('goal_exercise', 'goal_kg');
        session()->flash('gym_status', __('Goal set.'));
    }

    public function deleteGoal(int $id): void
    {
        GymGoal::findOrFail($id)->delete();
    }

    public function delete(int $id): void
    {
        Workout::findOrFail($id)->delete();
    }

    public function cancel(): void
    {
        $this->resetForm();
    }

    private function resetForm(): void
    {
        $this->reset('editing', 'showForm', 'performed_on', 'title', 'focus', 'duration_minutes', 'notes', 'rows');
        $this->resetValidation();
    }

    private function blankRow(string $name, string $kind): array
    {
        return $kind === 'cardio'
            ? ['exercise' => $name, 'kind' => 'cardio', 'sets' => null, 'reps' => null, 'weight_kg' => null, 'duration_minutes' => 20, 'distance_km' => null]
            : ['exercise' => $name, 'kind' => 'strength', 'sets' => 3, 'reps' => 8, 'weight_kg' => 0, 'duration_minutes' => null, 'distance_km' => null];
    }

    /**
     * The picker's choices: the built-in library, then exercises logged before that aren't in it
     * (under "Yours"), so spelling stays consistent for personal bests.
     *
     * @return list<array{name: string, equipment: string, kind: string}>
     */
    private function library(): array
    {
        $library = ExerciseCatalogue::all();
        $known = array_map(fn ($item) => mb_strtolower($item['name']), $library);

        $logged = WorkoutSet::query()->select('exercise', 'kind')->distinct()->orderBy('exercise')->get()
            ->reject(fn (WorkoutSet $set) => in_array(mb_strtolower(trim($set->exercise)), $known, true))
            ->unique(fn (WorkoutSet $set) => mb_strtolower(trim($set->exercise)))
            ->map(fn (WorkoutSet $set) => ['name' => trim($set->exercise), 'equipment' => 'yours', 'kind' => $set->kind]);

        return [...$logged->values()->all(), ...$library];
    }

    public function with(): array
    {
        $progress = WorkoutSet::progress();

        return [
            'goals' => GymGoal::board($progress),
            'lifts' => $progress->map(fn (array $lift) => ['name' => $lift['exercise'], 'best' => $lift['points']->max('kg')])->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE),
            'workouts' => Workout::with('sets')->latest('performed_on')->latest('id')->paginate(15),
            'library' => $this->showForm ? $this->library() : [],
        ];
    }
}; ?>

<div class="flex w-full flex-col gap-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <flux:heading size="xl" level="1">{{ __('Gym log') }}</flux:heading>
            <flux:text class="mt-1">{{ __('Everything here shows on the public Gym page. Personal bests are worked out from your heaviest sets.') }}</flux:text>
        </div>
        @unless ($showForm)
            <flux:button variant="primary" icon="plus" wire:click="create">{{ __('Log workout') }}</flux:button>
        @endunless
    </div>

    @if (session('gym_status'))
        <flux:callout variant="success" icon="check-circle" :heading="session('gym_status')" />
    @endif

    @if ($showForm)
        <form wire:submit="save" class="panel flex flex-col gap-5 p-5">
            <flux:heading size="lg" level="2">{{ $editing ? __('Edit workout') : __('New workout') }}</flux:heading>

            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <flux:input type="date" wire:model="performed_on" :label="__('Date')" required />
                <flux:input wire:model="title" :label="__('Title')" :placeholder="__('e.g. Push day')" required />
                <flux:select wire:model="focus" :label="__('Focus')">
                    @foreach (\App\Models\Workout::FOCUSES as $key => $label)
                        <option value="{{ $key }}">{{ __($label) }}</option>
                    @endforeach
                </flux:select>
                <flux:input type="number" min="1" wire:model="duration_minutes" :label="__('Minutes')" />
            </div>

            <div>
                <flux:label>{{ __('Exercises') }}</flux:label>

                {{-- This session's exercises. --}}
                @if ($rows)
                    <ol class="mt-2 flex flex-col gap-2">
                        @foreach ($rows as $i => $row)
                            @php $kind = $row['kind'] ?? 'strength'; $cardio = $kind === 'cardio'; @endphp
                            <li wire:key="row-{{ $i }}" class="rounded-lg border border-zinc-200 p-3 dark:border-zinc-700">
                                <div class="flex flex-wrap items-end gap-2">
                                    <div class="min-w-48 flex-1">
                                        <div class="mb-1 flex items-center gap-2 text-xs text-zinc-500">
                                            <span>{{ $loop->iteration }}.</span>
                                            <flux:badge size="sm" :color="$cardio ? 'sky' : 'zinc'">{{ __(WorkoutSet::KINDS[$kind] ?? $kind) }}</flux:badge>
                                        </div>
                                        <flux:input size="sm" wire:model="rows.{{ $i }}.exercise" :aria-label="__('Exercise')" />
                                    </div>
                                    @if ($cardio)
                                        <flux:input size="sm" class="w-24" type="number" min="1" wire:model="rows.{{ $i }}.duration_minutes" :label="__('Minutes')" />
                                        <flux:input size="sm" class="w-24" type="number" min="0" step="0.01" wire:model="rows.{{ $i }}.distance_km" :label="__('Km')" />
                                    @else
                                        <flux:input size="sm" class="w-20" type="number" min="1" wire:model="rows.{{ $i }}.sets" :label="__('Sets')" />
                                        <flux:input size="sm" class="w-20" type="number" min="1" wire:model="rows.{{ $i }}.reps" :label="__('Reps')" />
                                        <flux:input size="sm" class="w-24" type="number" min="0" step="0.25" wire:model="rows.{{ $i }}.weight_kg" :label="__('Kg')" />
                                    @endif
                                    <flux:button type="button" size="sm" variant="ghost" icon="x-mark" wire:click="removeRow({{ $i }})" :aria-label="__('Remove :name', ['name' => $row['exercise']])" />
                                </div>
                                @error("rows.$i.*") <flux:text size="sm" class="mt-1 text-red-600 dark:text-red-400">{{ $message }}</flux:text> @enderror
                            </li>
                        @endforeach
                    </ol>
                    <flux:text size="sm" class="mt-1">{{ __('Leave Kg at 0 for bodyweight moves. Cardio needs minutes, distance or both.') }}</flux:text>
                @endif

                {{-- Exercise picker: browse by equipment or search. Filtering happens in the browser. --}}
                <div
                    x-data="{
                        query: '',
                        equipment: '',
                        items: @js($library),
                        get matches() {
                            const q = this.query.trim().toLowerCase();
                            return this.items.filter(i => (! this.equipment || i.equipment === this.equipment) && (! q || i.name.toLowerCase().includes(q)));
                        },
                        get exact() {
                            const q = this.query.trim().toLowerCase();
                            return this.items.some(i => i.name.toLowerCase() === q);
                        },
                        add(name, kind) {
                            $wire.addExercise(name, kind);
                            this.query = '';
                            this.$refs.search.focus();
                        },
                    }"
                    class="mt-3 rounded-lg border border-dashed border-zinc-300 p-3 dark:border-zinc-600"
                >
                    <flux:input
                        size="sm" icon="magnifying-glass" x-ref="search" x-model="query"
                        x-on:keydown.enter.prevent="matches.length ? add(matches[0].name, matches[0].kind) : (query.trim() && add(query, 'strength'))"
                        :placeholder="__('Search exercises or equipment, e.g. row, treadmill')" :aria-label="__('Search exercises')"
                    />

                    @php
                        $groups = (collect($library)->contains('equipment', 'yours') ? ['yours' => __('Yours')] : [])
                            + array_map(fn ($label) => __($label), ExerciseCatalogue::EQUIPMENT);
                    @endphp
                    <div class="mt-2 flex flex-wrap gap-1" role="group" aria-label="{{ __('Filter by equipment') }}">
                        <button type="button" x-on:click="equipment = ''" :aria-pressed="equipment === ''"
                                :class="equipment === '' ? 'bg-zinc-800 text-white dark:bg-white dark:text-zinc-900' : 'bg-zinc-100 dark:bg-zinc-800'"
                                class="rounded-full px-2.5 py-1 text-xs">{{ __('All') }}</button>
                        @foreach ($groups as $key => $label)
                            <button type="button" x-on:click="equipment = equipment === @js($key) ? '' : @js($key)" :aria-pressed="equipment === @js($key)"
                                    :class="equipment === @js($key) ? 'bg-zinc-800 text-white dark:bg-white dark:text-zinc-900' : 'bg-zinc-100 dark:bg-zinc-800'"
                                    class="rounded-full px-2.5 py-1 text-xs">{{ $label }}</button>
                        @endforeach
                    </div>

                    <ul class="mt-3 grid max-h-64 grid-cols-1 gap-1 overflow-y-auto sm:grid-cols-2 lg:grid-cols-3">
                        <template x-for="item in matches" :key="item.equipment + item.name">
                            <li>
                                <button type="button" x-on:click="add(item.name, item.kind)"
                                        class="flex w-full items-center justify-between gap-2 rounded-md px-2 py-1.5 text-left text-sm hover:bg-zinc-100 dark:hover:bg-zinc-800">
                                    <span x-text="item.name"></span>
                                    <span class="flex items-center gap-1 text-xs text-zinc-500">
                                        <span x-show="item.kind === 'cardio'" class="text-sky-600 dark:text-sky-400">{{ __('cardio') }}</span>
                                        <flux:icon.plus variant="micro" />
                                    </span>
                                </button>
                            </li>
                        </template>
                    </ul>

                    {{-- Not in the library: add it as a new exercise of either kind. --}}
                    <div x-show="query.trim() && ! exact" x-cloak class="mt-2 flex flex-wrap items-center gap-2 border-t border-zinc-200 pt-2 text-sm dark:border-zinc-700">
                        <span class="text-zinc-500">{{ __('Add') }} “<span x-text="query.trim()"></span>” {{ __('as') }}</span>
                        <flux:button type="button" size="xs" x-on:click="add(query, 'strength')">{{ __('Weights') }}</flux:button>
                        <flux:button type="button" size="xs" x-on:click="add(query, 'cardio')">{{ __('Cardio') }}</flux:button>
                    </div>
                    <p x-show="! matches.length && ! query.trim()" class="mt-2 text-sm text-zinc-500">{{ __('Nothing here yet.') }}</p>
                </div>
            </div>

            <flux:textarea wire:model="notes" :label="__('Notes')" rows="2" />

            <div class="flex gap-2">
                <flux:button type="submit" variant="primary">{{ __('Save workout') }}</flux:button>
                <flux:button type="button" variant="ghost" wire:click="cancel">{{ __('Cancel') }}</flux:button>
            </div>
        </form>
    @endif

    @if ($lifts->isNotEmpty())
        <section class="panel p-5" aria-labelledby="goals-heading">
            <flux:heading size="lg" level="2" id="goals-heading">{{ __('Goals') }}</flux:heading>
            <flux:text size="sm" class="mt-1">{{ __('A weight to lift one day. The Gym page shows how close you are and roughly when you will get there. Reaching one goes by the log, so there is nothing to tick off.') }}</flux:text>

            @if ($goals->isNotEmpty())
                <ul class="mt-4 divide-y divide-zinc-200 border-y border-zinc-200 dark:divide-zinc-700 dark:border-zinc-700">
                    @foreach ($goals as $standing)
                        <li wire:key="goal-{{ $standing['goal']->id }}" class="flex items-center justify-between gap-3 py-2.5">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-medium">{{ $standing['goal']->exercise }} {{ WorkoutSet::trimNumber($standing['goal']->target_kg) }} kg <span class="font-normal text-zinc-500">&middot; {{ $standing['share'] }}%</span></p>
                                <flux:text size="sm">{{ $standing['outlook'] }}</flux:text>
                            </div>
                            <flux:button size="sm" variant="ghost" icon="trash" wire:click="deleteGoal({{ $standing['goal']->id }})" wire:confirm="{{ __('Delete this goal?') }}" :tooltip="__('Delete')" />
                        </li>
                    @endforeach
                </ul>
            @endif

            <form wire:submit="addGoal" class="mt-4 grid items-start gap-3 sm:grid-cols-[minmax(0,1fr)_10rem_auto]">
                <flux:field>
                    <flux:label>{{ __('Exercise') }}</flux:label>
                    <flux:select wire:model="goal_exercise">
                        <option value="">{{ __('Pick a lift') }}</option>
                        @foreach ($lifts as $lift)
                            <option value="{{ $lift['name'] }}">{{ $lift['name'] }} ({{ __('best :kg kg', ['kg' => WorkoutSet::trimNumber($lift['best'])]) }})</option>
                        @endforeach
                    </flux:select>
                    <flux:error name="goal_exercise" />
                </flux:field>
                <flux:field>
                    <flux:label>{{ __('Goal in kg') }}</flux:label>
                    <flux:input type="number" min="0" max="1000" step="any" wire:model="goal_kg" />
                    <flux:error name="goal_kg" />
                </flux:field>
                <flux:button type="submit" class="sm:mt-[25px]">{{ __('Set goal') }}</flux:button>
            </form>
        </section>
    @endif

    <ul class="flex flex-col gap-3">
        @forelse ($workouts as $workout)
            <li wire:key="workout-{{ $workout->id }}" class="panel p-4">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-medium">{{ $workout->title }}</span>
                            <flux:badge size="sm">{{ $workout->focusLabel() }}</flux:badge>
                        </div>
                        <flux:text size="sm" class="mt-0.5">
                            {{ $workout->performed_on->format('D j M Y') }}
                            @if ($workout->duration_minutes) · {{ $workout->duration_minutes }} {{ __('min') }} @endif
                            · {{ trans_choice(':count exercise|:count exercises', $workout->sets->count()) }}
                        </flux:text>
                        @if ($workout->sets->isNotEmpty())
                            <flux:text size="sm" class="mt-1">
                                {{ $workout->sets->map->summary()->implode(' · ') }}
                            </flux:text>
                        @endif
                    </div>
                    <div class="flex shrink-0 gap-1">
                        <flux:button size="sm" variant="ghost" icon="document-duplicate" wire:click="repeat({{ $workout->id }})" :tooltip="__('Repeat today')" />
                        <flux:button size="sm" variant="ghost" icon="pencil-square" wire:click="edit({{ $workout->id }})" :tooltip="__('Edit')" />
                        <flux:button size="sm" variant="ghost" icon="trash" wire:click="delete({{ $workout->id }})" wire:confirm="{{ __('Delete this workout?') }}" :tooltip="__('Delete')" />
                    </div>
                </div>
            </li>
        @empty
            <li class="panel-empty p-10 text-center text-sm text-zinc-500">{{ __('No workouts logged yet.') }}</li>
        @endforelse
    </ul>

    {{ $workouts->links() }}
</div>
