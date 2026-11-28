<?php

use App\Models\Workout;
use App\Models\WorkoutSet;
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

    /** @var list<array{exercise: string, sets: int|string, reps: int|string, weight_kg: float|string}> */
    public array $rows = [];

    public function create(): void
    {
        $this->resetForm();
        $this->performed_on = now()->toDateString();
        $this->rows = [$this->blankRow()];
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
        $this->rows = $workout->sets->map(fn (WorkoutSet $set) => $set->only('exercise', 'sets', 'reps', 'weight_kg'))->all() ?: [$this->blankRow()];
        $this->showForm = true;
    }

    public function addRow(): void
    {
        $last = end($this->rows) ?: $this->blankRow();
        $this->rows[] = ['exercise' => '', 'sets' => $last['sets'], 'reps' => $last['reps'], 'weight_kg' => 0];
    }

    public function removeRow(int $index): void
    {
        unset($this->rows[$index]);
        $this->rows = array_values($this->rows);
    }

    public function save(): void
    {
        // Rows with no exercise name are ignored rather than rejected.
        $this->rows = array_values(array_filter($this->rows, fn ($row) => trim((string) $row['exercise']) !== ''));

        $this->validate([
            'performed_on' => ['required', 'date'],
            'title' => ['required', 'string', 'max:120'],
            'focus' => ['required', Rule::in(array_keys(Workout::FOCUSES))],
            'duration_minutes' => ['nullable', 'integer', 'min:1', 'max:600'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'rows.*.exercise' => ['required', 'string', 'max:100'],
            'rows.*.sets' => ['required', 'integer', 'min:1', 'max:100'],
            'rows.*.reps' => ['required', 'integer', 'min:1', 'max:1000'],
            'rows.*.weight_kg' => ['nullable', 'numeric', 'min:0', 'max:1000'],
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
                $workout->sets()->create([
                    'exercise' => trim($row['exercise']),
                    'sets' => (int) $row['sets'],
                    'reps' => (int) $row['reps'],
                    'weight_kg' => (float) ($row['weight_kg'] ?: 0),
                    'position' => $position,
                ]);
            }
        });

        $this->resetForm();
        session()->flash('gym_status', __('Workout saved.'));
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

    private function blankRow(): array
    {
        return ['exercise' => '', 'sets' => 3, 'reps' => 8, 'weight_kg' => 0];
    }

    public function with(): array
    {
        return [
            'workouts' => Workout::with('sets')->latest('performed_on')->latest('id')->paginate(15),
            // Previously used names, offered as suggestions so spelling stays consistent for PBs.
            'exerciseNames' => WorkoutSet::query()->distinct()->orderBy('exercise')->pluck('exercise'),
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
        <form wire:submit="save" class="flex flex-col gap-5 rounded-xl border border-zinc-200 p-5 dark:border-zinc-700">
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
                <datalist id="exercise-names">
                    @foreach ($exerciseNames as $name)
                        <option value="{{ $name }}"></option>
                    @endforeach
                </datalist>

                <div class="mt-2 flex flex-col gap-2">
                    <div class="hidden grid-cols-[1fr_5rem_5rem_6rem_2.5rem] gap-2 px-1 text-xs text-zinc-500 sm:grid">
                        <span>{{ __('Exercise') }}</span><span>{{ __('Sets') }}</span><span>{{ __('Reps') }}</span><span>{{ __('Kg') }}</span><span></span>
                    </div>
                    @foreach ($rows as $i => $row)
                        <div wire:key="row-{{ $i }}" class="grid grid-cols-[1fr_4rem_4rem_5rem_2.5rem] gap-2 sm:grid-cols-[1fr_5rem_5rem_6rem_2.5rem]">
                            <flux:input wire:model="rows.{{ $i }}.exercise" list="exercise-names" :placeholder="__('Bench press')" :aria-label="__('Exercise')" />
                            <flux:input type="number" min="1" wire:model="rows.{{ $i }}.sets" :aria-label="__('Sets')" />
                            <flux:input type="number" min="1" wire:model="rows.{{ $i }}.reps" :aria-label="__('Reps')" />
                            <flux:input type="number" min="0" step="0.25" wire:model="rows.{{ $i }}.weight_kg" :aria-label="__('Weight in kg')" />
                            <flux:button type="button" variant="ghost" icon="x-mark" wire:click="removeRow({{ $i }})" :aria-label="__('Remove row')" />
                        </div>
                        @error("rows.$i.*") <flux:text size="sm" class="text-red-600">{{ $message }}</flux:text> @enderror
                    @endforeach
                </div>
                <flux:button type="button" size="sm" variant="ghost" icon="plus" wire:click="addRow" class="mt-2">{{ __('Add exercise') }}</flux:button>
                <flux:text size="sm" class="mt-1">{{ __('Leave Kg at 0 for bodyweight moves.') }}</flux:text>
            </div>

            <flux:textarea wire:model="notes" :label="__('Notes')" rows="2" />

            <div class="flex gap-2">
                <flux:button type="submit" variant="primary">{{ __('Save workout') }}</flux:button>
                <flux:button type="button" variant="ghost" wire:click="cancel">{{ __('Cancel') }}</flux:button>
            </div>
        </form>
    @endif

    <ul class="flex flex-col gap-3">
        @forelse ($workouts as $workout)
            <li wire:key="workout-{{ $workout->id }}" class="rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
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
                                {{ $workout->sets->map(fn ($s) => $s->exercise.' '.$s->sets.'×'.$s->reps.($s->weight_kg > 0 ? ' @ '.rtrim(rtrim(number_format($s->weight_kg, 2), '0'), '.').'kg' : ''))->implode(' · ') }}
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
            <li class="rounded-xl border border-dashed border-zinc-300 p-10 text-center text-sm text-zinc-500 dark:border-zinc-700">{{ __('No workouts logged yet.') }}</li>
        @endforelse
    </ul>

    {{ $workouts->links() }}
</div>
