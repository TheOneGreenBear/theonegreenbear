<?php

use App\Models\CarDeadline;
use App\Models\LogbookEntry;
use App\Models\Setting;
use App\Support\CarManual;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Volt\Component;
use Livewire\WithPagination;

new #[Layout('components.layouts.app')] #[Title('Car logbook')] class extends Component {
    use WithPagination, \App\Livewire\Concerns\OwnerOnly;

    public ?int $editing = null;

    public bool $showForm = false;

    public string $done_on = '';
    public string $kind = 'service';
    public string $title = '';
    public string $notes = '';
    public ?int $mileage = null;
    public ?string $cost = null;
    public string $private_notes = '';

    /** @var list<string> Keys from the car manual. */
    public array $parts = [];

    /** For an MOT or a service: when the next one is due. Empty leaves that date as it is. */
    public string $next_due = '';

    /** @var array<string, string> Deadline name => date. */
    public array $deadlines = [];

    public string $plate = '';

    public bool $showCosts = false;

    public function mount(): void
    {
        $this->loadDeadlines();
        $this->plate = (string) Setting::get('garage.plate');
        $this->showCosts = (bool) Setting::get('garage.show_costs');
    }

    public function create(): void
    {
        $this->resetForm();
        $this->done_on = now()->toDateString();
        $this->showForm = true;
        $this->suggestNextDue();
    }

    public function edit(int $id): void
    {
        $entry = LogbookEntry::findOrFail($id);

        $this->resetForm();
        $this->editing = $entry->id;
        $this->done_on = $entry->done_on->toDateString();
        $this->kind = $entry->kind;
        $this->title = $entry->title;
        $this->notes = (string) $entry->notes;
        $this->mileage = $entry->mileage;
        $this->cost = $entry->cost_pence === null ? null : number_format($entry->cost_pence / 100, 2, '.', '');
        $this->private_notes = (string) $entry->private_notes;
        $this->parts = array_keys($entry->partNames());
        $this->showForm = true;
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['kind', 'done_on'], true) && ! $this->editing) {
            $this->suggestNextDue();
        }
    }

    private function suggestNextDue(): void
    {
        $day = Carbon::canBeCreatedFromFormat($this->done_on, 'Y-m-d') ? Carbon::parse($this->done_on) : null;

        $this->next_due = $day && $this->hasDeadline() ? (string) CarDeadline::nextAfter($this->kind, $day)?->toDateString() : '';
    }

    private function hasDeadline(): bool
    {
        return array_key_exists($this->kind, CarDeadline::NAMES);
    }

    public function save(): void
    {
        $validated = $this->validate([
            // A little room, as the site's clock can be an hour behind yours.
            'done_on' => ['required', 'date_format:Y-m-d', 'after:1990-01-01', 'before_or_equal:tomorrow'],
            'kind' => ['required', Rule::in(array_keys(LogbookEntry::KINDS))],
            'title' => ['required', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:3000'],
            'mileage' => ['nullable', 'integer', 'min:0', 'max:999999'],
            'cost' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:99999.99'],
            'private_notes' => ['nullable', 'string', 'max:3000'],
            'parts' => ['array', 'max:50'],
            'parts.*' => ['distinct', Rule::in(array_keys(CarManual::parts()))],
            'next_due' => ['nullable', 'date_format:Y-m-d', 'after:done_on', 'before:+10 years'],
        ], attributes: ['done_on' => __('date'), 'next_due' => __('next one')]);

        $entry = $this->editing ? LogbookEntry::findOrFail($this->editing) : new LogbookEntry;
        $entry->fill([
            'done_on' => $validated['done_on'],
            'kind' => $validated['kind'],
            'title' => trim($validated['title']),
            'notes' => trim($this->notes) ?: null,
            'mileage' => $validated['mileage'],
            'cost_pence' => is_numeric($this->cost) ? (int) round($this->cost * 100) : null,
            'private_notes' => trim($this->private_notes) ?: null,
            'parts' => array_values($this->parts),
        ])->save();

        if ($this->next_due !== '' && $this->hasDeadline()) {
            CarDeadline::updateOrCreate(['name' => $this->kind], ['due_on' => $this->next_due]);
            $this->loadDeadlines();
        }

        $this->resetForm();
        session()->flash('garage_status', __('Saved to the logbook.'));
    }

    public function delete(int $id): void
    {
        LogbookEntry::findOrFail($id)->delete();

        if ($this->editing === $id) {
            $this->resetForm();
        }
    }

    public function cancel(): void
    {
        $this->resetForm();
    }

    public function saveDeadlines(): void
    {
        $this->validate(
            ['deadlines.*' => ['nullable', 'date_format:Y-m-d', 'after:2000-01-01', 'before:+10 years']],
            attributes: collect(CarDeadline::NAMES)->mapWithKeys(fn (string $label, string $name) => ["deadlines.{$name}" => __($label)])->all(),
        );

        foreach (array_keys(CarDeadline::NAMES) as $name) {
            ($this->deadlines[$name] ?? '') !== ''
                ? CarDeadline::updateOrCreate(['name' => $name], ['due_on' => $this->deadlines[$name]])
                : CarDeadline::whereKey($name)->delete();
        }

        $this->loadDeadlines();
        session()->flash('garage_deadlines', __('Dates saved.'));
    }

    public function savePublic(): void
    {
        $this->plate = mb_strtoupper(trim(preg_replace('/\s+/', ' ', $this->plate)));
        $this->validate(['plate' => ['nullable', 'regex:/^[A-Z0-9 ]{2,8}$/'], 'showCosts' => ['boolean']]);

        Setting::putMany(['garage.plate' => $this->plate ?: null, 'garage.show_costs' => $this->showCosts]);
        session()->flash('garage_public', __('Saved.'));
    }

    private function loadDeadlines(): void
    {
        $saved = CarDeadline::all()->keyBy('name');
        $this->deadlines = array_map(fn () => '', CarDeadline::NAMES);

        foreach ($saved as $name => $deadline) {
            $this->deadlines[$name] = $deadline->due_on->toDateString();
        }
    }

    private function resetForm(): void
    {
        $this->reset('editing', 'showForm', 'done_on', 'kind', 'title', 'notes', 'mileage', 'cost', 'private_notes', 'parts', 'next_due');
        $this->resetValidation();
    }

    public function with(): array
    {
        $systems = CarManual::systems();

        return [
            'entries' => LogbookEntry::newestFirst()->paginate(15),
            'spent' => [
                __('This year') => (int) LogbookEntry::whereYear('done_on', now()->year)->sum('cost_pence'),
                __('In total') => (int) LogbookEntry::sum('cost_pence'),
            ],
            'saved' => CarDeadline::all()->keyBy('name'),
            'library' => $this->showForm
                ? collect(CarManual::parts())->map(fn (array $part, string $key) => ['key' => $key, 'name' => $part['name'], 'system' => $systems[$part['system']]])->values()->all()
                : [],
            'emails' => config('site.owner_email') && ! in_array(config('mail.default'), ['log', 'array'], true),
        ];
    }
}; ?>

<div class="flex w-full flex-col gap-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <flux:heading size="xl" level="1">{{ __('Car logbook') }}</flux:heading>
            <flux:text class="mt-1">{{ __('What has been done to the car. It shows on the public Garage page, except for your private notes. Costs only show if you switch that on below.') }}</flux:text>
        </div>
        @unless ($showForm)
            <flux:button variant="primary" icon="plus" wire:click="create">{{ __('Log work') }}</flux:button>
        @endunless
    </div>

    @if (session('garage_status'))
        <flux:callout variant="success" icon="check-circle" :heading="session('garage_status')" />
    @endif

    @if ($showForm)
        <form wire:submit="save" class="flex flex-col gap-5 rounded-xl border border-zinc-200 p-5 dark:border-zinc-700">
            <flux:heading size="lg" level="2">{{ $editing ? __('Edit entry') : __('New entry') }}</flux:heading>

            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <flux:input type="date" wire:model.live="done_on" :label="__('Date')" required />
                <flux:select wire:model.live="kind" :label="__('Kind')">
                    @foreach (LogbookEntry::KINDS as $key => $label)
                        <option value="{{ $key }}">{{ __($label) }}</option>
                    @endforeach
                </flux:select>
                <flux:input type="number" min="0" max="999999" wire:model="mileage" :label="__('Mileage')" />
                <flux:input inputmode="decimal" wire:model="cost" :label="__('Cost in £')" :placeholder="__('e.g. 249.99')" />
            </div>

            <flux:input wire:model="title" :label="__('What was done')" :placeholder="__('e.g. Front brake discs and pads')" maxlength="120" required />

            <div>
                <flux:label>{{ __('Parts') }}</flux:label>
                <flux:text size="sm">{{ __('These light up on the 3D car.') }}</flux:text>

                {{-- Chosen parts and a search box over the car manual. Filtering happens in the browser. --}}
                <div
                    x-data="{
                        query: '',
                        items: @js($library),
                        chosen: $wire.entangle('parts'),
                        get matches() {
                            const words = this.query.toLowerCase().split(/\s+/).filter(Boolean);
                            return words.length ? this.items.filter(i => ! this.chosen.includes(i.key) && words.every(w => (i.name + ' ' + i.system).toLowerCase().includes(w))).slice(0, 12) : [];
                        },
                        nameOf(key) { return this.items.find(i => i.key === key)?.name ?? key; },
                        add(key) {
                            this.chosen = [...this.chosen, key];
                            this.query = '';
                            this.$refs.search.focus();
                        },
                    }"
                    class="mt-2 rounded-lg border border-dashed border-zinc-300 p-3 dark:border-zinc-600"
                >
                    <ul x-show="chosen.length" x-cloak class="mb-3 flex flex-wrap gap-1.5">
                        <template x-for="key in chosen" :key="key">
                            <li>
                                <button type="button" x-on:click="chosen = chosen.filter(k => k !== key)" :aria-label="'{{ __('Remove') }} ' + nameOf(key)"
                                        class="flex items-center gap-1.5 rounded-full bg-zinc-800 px-2.5 py-1 text-xs text-white dark:bg-white dark:text-zinc-900">
                                    <span x-text="nameOf(key)"></span>
                                    <flux:icon.x-mark variant="micro" />
                                </button>
                            </li>
                        </template>
                    </ul>

                    <flux:input
                        size="sm" icon="magnifying-glass" x-ref="search" x-model="query"
                        x-on:keydown.enter.prevent="matches.length && add(matches[0].key)"
                        :placeholder="__('Search parts, e.g. brake disc, oil filter')" :aria-label="__('Search parts')"
                    />

                    <ul class="mt-2 grid grid-cols-1 gap-1 sm:grid-cols-2 lg:grid-cols-3">
                        <template x-for="item in matches" :key="item.key">
                            <li>
                                <button type="button" x-on:click="add(item.key)"
                                        class="flex w-full items-center justify-between gap-2 rounded-md px-2 py-1.5 text-left text-sm hover:bg-zinc-100 dark:hover:bg-zinc-800">
                                    <span x-text="item.name"></span>
                                    <span class="shrink-0 text-xs text-zinc-500" x-text="item.system"></span>
                                </button>
                            </li>
                        </template>
                    </ul>
                    <p x-show="query.trim() && ! matches.length" x-cloak class="mt-2 text-sm text-zinc-500">{{ __('No part goes by that name.') }}</p>
                </div>
                <flux:error name="parts" />
                <flux:error name="parts.*" />
            </div>

            <flux:textarea wire:model="notes" :label="__('Notes')" :description="__('Shown on the Garage page.')" rows="3" />
            <flux:textarea wire:model="private_notes" :label="__('Private notes')" :description="__('Only you see these: the garage, invoice numbers, the warranty.')" rows="2" />

            @if (array_key_exists($kind, CarDeadline::NAMES))
                <flux:input type="date" class="max-w-xs" wire:model="next_due" :label="__('Next one due')" :description="__('Changes the date below that you get reminders for. Leave it empty to keep that date as it is.')" />
            @endif

            <div class="flex gap-2">
                <flux:button type="submit" variant="primary">{{ __('Save entry') }}</flux:button>
                <flux:button type="button" variant="ghost" wire:click="cancel">{{ __('Cancel') }}</flux:button>
            </div>
        </form>
    @endif

    <form wire:submit="saveDeadlines" class="flex flex-col gap-4 rounded-xl border border-zinc-200 p-5 dark:border-zinc-700">
        <div>
            <flux:heading size="lg" level="2">{{ __('What runs out when') }}</flux:heading>
            <flux:text size="sm" class="mt-1">{{ $emails
                ? __('You get an email 30 days, 7 days and 1 day before each date, and one when it has gone by. Visitors never see these.')
                : __('Email isn\'t set up on this site, so watch the to-do list in the overview: a date appears there 30 days ahead. Visitors never see these.') }}</flux:text>
        </div>

        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            @foreach (CarDeadline::NAMES as $name => $label)
                <div>
                    <flux:input type="date" wire:model="deadlines.{{ $name }}" :label="__($label)" />
                    @isset($saved[$name])
                        <flux:text size="sm" class="mt-1 {{ $saved[$name]->daysLeft() <= 7 ? 'font-medium text-red-600 dark:text-red-400' : '' }}">{{ ucfirst($saved[$name]->when()) }}</flux:text>
                    @endisset
                </div>
            @endforeach
        </div>

        <div class="flex items-center gap-3">
            <flux:button type="submit">{{ __('Save dates') }}</flux:button>
            @if (session('garage_deadlines')) <flux:text size="sm" role="status">{{ session('garage_deadlines') }}</flux:text> @endif
        </div>
    </form>

    <ul class="flex flex-col gap-3">
        @forelse ($entries as $entry)
            <li wire:key="entry-{{ $entry->id }}" class="rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-medium">{{ $entry->title }}</span>
                            <flux:badge size="sm">{{ $entry->kindLabel() }}</flux:badge>
                        </div>
                        <flux:text size="sm" class="mt-0.5">
                            {{ collect([$entry->done_on->format('D j M Y'), $entry->mileage === null ? null : __(':count miles', ['count' => number_format($entry->mileage)]), $entry->cost_pence === null ? null : LogbookEntry::pounds($entry->cost_pence)])->filter()->implode(' · ') }}
                        </flux:text>
                        @if ($entry->partNames())
                            <flux:text size="sm" class="mt-1">{{ implode(', ', $entry->partNames()) }}</flux:text>
                        @endif
                        @if ($entry->private_notes)
                            <flux:text size="sm" class="mt-1 flex items-start gap-1.5"><flux:icon.lock-closed variant="micro" class="mt-0.5 shrink-0" aria-hidden="true" /><span class="min-w-0 whitespace-pre-line break-words">{{ $entry->private_notes }}</span></flux:text>
                        @endif
                    </div>
                    <div class="flex shrink-0 gap-1">
                        <flux:button size="sm" variant="ghost" icon="pencil-square" wire:click="edit({{ $entry->id }})" :tooltip="__('Edit')" />
                        <flux:button size="sm" variant="ghost" icon="trash" wire:click="delete({{ $entry->id }})" wire:confirm="{{ __('Delete this entry?') }}" :tooltip="__('Delete')" />
                    </div>
                </div>
            </li>
        @empty
            <li class="rounded-xl border border-dashed border-zinc-300 p-10 text-center text-sm text-zinc-500 dark:border-zinc-700">{{ __('Nothing logged yet.') }}</li>
        @endforelse
    </ul>

    {{ $entries->links() }}

    @if ($spent[__('In total')] > 0)
        <dl class="flex flex-wrap gap-x-8 gap-y-2 text-sm">
            @foreach ($spent as $label => $pence)
                <div class="flex gap-2"><dt class="text-zinc-500">{{ $label }}</dt><dd class="font-medium tabular-nums">{{ LogbookEntry::pounds($pence) }}</dd></div>
            @endforeach
        </dl>
    @endif

    <form wire:submit="savePublic" class="flex flex-col gap-4 rounded-xl border border-zinc-200 p-5 dark:border-zinc-700">
        <div>
            <flux:heading size="lg" level="2">{{ __('What visitors see') }}</flux:heading>
            <flux:text size="sm" class="mt-1">{{ __('Dates, mileage, notes and parts always show on the Garage page. These only if you want them to.') }}</flux:text>
        </div>

        <flux:input wire:model="plate" :label="__('Number plate')" :description="__('Leave it empty to keep it private. Anyone can look up a car\'s MOT history with its plate.')" maxlength="8" class="max-w-xs" autocomplete="off" />
        <flux:switch wire:model="showCosts" :label="__('Show what everything cost')" align="left" />

        <div class="flex items-center gap-3">
            <flux:button type="submit">{{ __('Save') }}</flux:button>
            @if (session('garage_public')) <flux:text size="sm" role="status">{{ session('garage_public') }}</flux:text> @endif
        </div>
    </form>
</div>
