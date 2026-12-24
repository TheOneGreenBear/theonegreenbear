<?php

use App\Models\Setting;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Volt\Component;

new #[Layout('components.layouts.app')] #[Title('Site settings')] class extends Component {
    use \App\Livewire\Concerns\OwnerOnly;

    public string $tagline = '';
    public string $role = '';
    public string $location = '';
    public string $skills = '';
    public string $aboutBody = '';
    public string $nowBody = '';

    /** @var array<string, string> */
    public array $socials = [];

    public string $privacyController = '';
    public string $privacyEmail = '';
    public string $privacyNotes = '';

    public bool $registration = true;
    public bool $guestbook = true;
    public bool $comments = true;
    public bool $recommendations = true;
    public bool $station = true;
    public bool $maintenance = false;
    public string $maintenanceMessage = '';

    public function mount(): void
    {
        $this->tagline = (string) Setting::get('about.tagline');
        $this->role = (string) Setting::get('about.role');
        $this->location = (string) Setting::get('about.location');
        $this->skills = (string) Setting::get('about.skills');
        $this->aboutBody = (string) Setting::get('about.body');
        $this->nowBody = (string) Setting::get('now.body');

        $saved = Setting::get('socials', []);
        $this->socials = collect(config('site.social_networks'))->mapWithKeys(fn ($label, $key) => [$key => (string) ($saved[$key] ?? '')])->all();

        $this->privacyController = (string) Setting::get('privacy.controller');
        $this->privacyEmail = (string) Setting::get('privacy.email');
        $this->privacyNotes = (string) Setting::get('privacy.notes');

        $this->registration = (bool) Setting::get('registration.enabled');
        $this->guestbook = (bool) Setting::get('guestbook.enabled');
        $this->comments = (bool) Setting::get('comments.enabled');
        $this->recommendations = (bool) Setting::get('recommendations.enabled');
        $this->station = (bool) Setting::get('station.enabled');
        $this->maintenance = (bool) Setting::get('maintenance.enabled');
        $this->maintenanceMessage = (string) Setting::get('maintenance.message');
    }

    public function saveProfile(): void
    {
        $this->validate([
            'tagline' => ['required', 'string', 'max:160'],
            'role' => ['nullable', 'string', 'max:80'],
            'location' => ['nullable', 'string', 'max:80'],
            'skills' => ['nullable', 'string', 'max:500'],
            'aboutBody' => ['required', 'string', 'max:10000'],
        ]);

        Setting::putMany([
            'about.tagline' => $this->tagline,
            'about.role' => $this->role,
            'about.location' => $this->location,
            'about.skills' => $this->skills,
            'about.body' => $this->aboutBody,
        ]);

        $this->dispatch('profile-saved');
    }

    public function saveNow(): void
    {
        $this->validate(['nowBody' => ['required', 'string', 'max:5000']]);

        Setting::putMany(['now.body' => $this->nowBody, 'now.updated_on' => now()->toDateString()]);

        $this->dispatch('now-saved');
    }

    public function saveSocials(): void
    {
        $this->validate(['socials.*' => ['nullable', 'url:http,https', 'max:255']], [], ['socials.*' => __('link')]);

        Setting::put('socials', array_filter($this->socials));

        $this->dispatch('socials-saved');
    }

    public function savePrivacy(): void
    {
        $this->validate([
            'privacyController' => ['required', 'string', 'max:120'],
            'privacyEmail' => ['nullable', 'email', 'max:255'],
            'privacyNotes' => ['nullable', 'string', 'max:5000'],
        ]);

        Setting::putMany([
            'privacy.controller' => $this->privacyController,
            'privacy.email' => $this->privacyEmail,
            'privacy.notes' => $this->privacyNotes,
            'privacy.reviewed_on' => now()->toDateString(),
        ]);

        $this->dispatch('privacy-saved');
    }

    public function saveSwitches(): void
    {
        $this->validate(['maintenanceMessage' => ['required', 'string', 'max:255']]);

        Setting::putMany([
            'registration.enabled' => $this->registration,
            'guestbook.enabled' => $this->guestbook,
            'comments.enabled' => $this->comments,
            'recommendations.enabled' => $this->recommendations,
            'station.enabled' => $this->station,
            'maintenance.enabled' => $this->maintenance,
            'maintenance.message' => $this->maintenanceMessage,
        ]);

        $this->dispatch('switches-saved');
    }
}; ?>

<div class="flex w-full max-w-4xl flex-col gap-8">
    <div>
        <flux:heading size="xl" level="1">{{ __('Site settings') }}</flux:heading>
        <flux:text class="mt-1">{{ __('Copy for the About and Now pages, your social links, the privacy notice and site-wide switches.') }}</flux:text>
    </div>

    <!-- Profile -->
    <form wire:submit="saveProfile" class="flex flex-col gap-4 rounded-xl border border-zinc-200 p-5 dark:border-zinc-700">
        <flux:heading size="lg" level="2">{{ __('About me') }}</flux:heading>
        <flux:input wire:model="tagline" :label="__('Tagline')" :description="__('One line, used on the home page, About page and in search results.')" />
        <div class="grid gap-4 sm:grid-cols-2">
            <flux:input wire:model="role" :label="__('Role')" />
            <flux:input wire:model="location" :label="__('Based in')" />
        </div>
        <flux:input wire:model="skills" :label="__('Toolkit')" :description="__('Comma separated.')" />
        <flux:textarea wire:model="aboutBody" :label="__('Bio (Markdown)')" rows="10" class="font-mono text-sm" />
        <div class="flex items-center gap-3">
            <flux:button type="submit" variant="primary">{{ __('Save') }}</flux:button>
            <x-action-message on="profile-saved" class="text-sm">{{ __('Saved.') }}</x-action-message>
            <flux:button variant="ghost" size="sm" :href="route('about')" target="_blank" icon="arrow-top-right-on-square">{{ __('View') }}</flux:button>
        </div>
    </form>

    <!-- Now -->
    <form wire:submit="saveNow" class="flex flex-col gap-4 rounded-xl border border-zinc-200 p-5 dark:border-zinc-700">
        <flux:heading size="lg" level="2">{{ __('Now') }}</flux:heading>
        <flux:text>{{ __('What you\'re focused on at the moment. Saving stamps today\'s date on it.') }}</flux:text>
        <flux:textarea wire:model="nowBody" :label="__('Now (Markdown)')" rows="6" class="font-mono text-sm" />
        <div class="flex items-center gap-3">
            <flux:button type="submit" variant="primary">{{ __('Save') }}</flux:button>
            <x-action-message on="now-saved" class="text-sm">{{ __('Saved.') }}</x-action-message>
        </div>
    </form>

    <!-- Socials -->
    <form wire:submit="saveSocials" class="flex flex-col gap-4 rounded-xl border border-zinc-200 p-5 dark:border-zinc-700">
        <flux:heading size="lg" level="2">{{ __('Social links') }}</flux:heading>
        <flux:text>{{ __('Shown on the home page, About and Contact. Leave a box empty to hide that network.') }}</flux:text>
        <div class="grid gap-4 sm:grid-cols-2">
            @foreach (config('site.social_networks') as $key => $label)
                <flux:input wire:model="socials.{{ $key }}" type="url" :label="$label" placeholder="https://" />
            @endforeach
        </div>
        <div class="flex items-center gap-3">
            <flux:button type="submit" variant="primary">{{ __('Save') }}</flux:button>
            <x-action-message on="socials-saved" class="text-sm">{{ __('Saved.') }}</x-action-message>
        </div>
    </form>

    <!-- Privacy -->
    <form wire:submit="savePrivacy" class="flex flex-col gap-4 rounded-xl border border-zinc-200 p-5 dark:border-zinc-700">
        <flux:heading size="lg" level="2">{{ __('Privacy notice') }}</flux:heading>
        <flux:text>{{ __('The notice describes what the site actually does and quotes the retention periods from config. Fill in who runs the site, then save: saving stamps today\'s date as "last reviewed".') }}</flux:text>
        <flux:input wire:model="privacyController" :label="__('Who runs the site')" :description="__('Your name or trading name. UK GDPR requires the data controller to be named.')" />
        <flux:input wire:model="privacyEmail" type="email" :label="__('Email for privacy requests (optional)')" :description="__('Shown on the notice. The contact form is always offered.')" />
        <flux:textarea wire:model="privacyNotes" :label="__('Extra notes (Markdown, optional)')" :description="__('Added under \'Who else handles it\'. Name your hosting and email providers here, e.g. \'Hosting: Wasmer\'.')" rows="4" class="font-mono text-sm" />
        <div class="flex items-center gap-3">
            <flux:button type="submit" variant="primary">{{ __('Save') }}</flux:button>
            <x-action-message on="privacy-saved" class="text-sm">{{ __('Saved.') }}</x-action-message>
            <flux:button variant="ghost" size="sm" :href="route('privacy')" target="_blank" icon="arrow-top-right-on-square">{{ __('View') }}</flux:button>
        </div>
    </form>

    <!-- Switches -->
    <form wire:submit="saveSwitches" class="flex flex-col gap-4 rounded-xl border border-zinc-200 p-5 dark:border-zinc-700">
        <flux:heading size="lg" level="2">{{ __('Switches') }}</flux:heading>
        <flux:switch wire:model="registration" :label="__('Allow new registrations')" align="left" />
        <flux:switch wire:model="comments" :label="__('Allow blog comments')" align="left" />
        <flux:switch wire:model="guestbook" :label="__('Allow guestbook signing')" align="left" />
        <flux:switch wire:model="recommendations" :label="__('Allow recommendations')" align="left" />
        <flux:switch wire:model="station" :label="__('Show the field station')" :description="__('A public page with the temperature, load and uptime of the computer this site runs on. No names, addresses or versions.')" align="left" />

        <flux:separator />

        <flux:switch wire:model.live="maintenance" :label="__('Maintenance mode')" :description="__('Everyone except you sees a holding page. You can still log in.')" align="left" />
        <flux:input wire:model="maintenanceMessage" :label="__('Holding page message')" />

        <div class="flex items-center gap-3">
            <flux:button type="submit" variant="primary">{{ __('Save') }}</flux:button>
            <x-action-message on="switches-saved" class="text-sm">{{ __('Saved.') }}</x-action-message>
        </div>
    </form>
</div>
