<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-white dark:bg-zinc-800">
        <flux:sidebar sticky stashable class="border-e border-zinc-200 bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-900">
            <flux:sidebar.toggle class="lg:hidden" icon="x-mark" />

            <a href="{{ route('admin.overview') }}" class="me-5 flex items-center space-x-2 rtl:space-x-reverse" wire:navigate>
                <x-app-logo />
            </a>

            @php
                // Items waiting on the owner, shown as badges next to their section.
                $pending = [
                    'moderation' => \App\Models\Comment::pending()->count() + \App\Models\GuestbookEntry::pending()->count(),
                    'recommendations' => \App\Models\Recommendation::where('status', 'pending')->count(),
                    'messages' => \App\Models\ContactMessage::unread()->count(),
                    'garage' => \App\Models\CarDeadline::near()->count(),
                ];
            @endphp

            <flux:navlist variant="outline">
                <flux:navlist.group :heading="__('Admin')" class="grid">
                    <flux:navlist.item icon="layout-grid" :href="route('admin.overview')" :current="request()->routeIs('admin.overview')" wire:navigate>{{ __('Overview') }}</flux:navlist.item>
                </flux:navlist.group>

                <flux:navlist.group :heading="__('Write')" class="grid">
                    <flux:navlist.item icon="pencil-square" :href="route('admin.posts.index')" :current="request()->routeIs('admin.posts.*')" wire:navigate>{{ __('Blog posts') }}</flux:navlist.item>
                    <flux:navlist.item icon="bolt" :href="route('admin.gym')" :current="request()->routeIs('admin.gym')" wire:navigate>{{ __('Gym log') }}</flux:navlist.item>
                    <flux:navlist.item icon="wrench-screwdriver" :href="route('admin.garage')" :current="request()->routeIs('admin.garage')" :badge="$pending['garage'] ?: null" wire:navigate>{{ __('Car logbook') }}</flux:navlist.item>
                    <flux:navlist.item icon="computer-desktop" :href="route('admin.uses')" :current="request()->routeIs('admin.uses')" wire:navigate>{{ __('Uses') }}</flux:navlist.item>
                    <flux:navlist.item icon="star" :href="route('admin.curation')" :current="request()->routeIs('admin.curation')" wire:navigate>{{ __('Curation') }}</flux:navlist.item>
                </flux:navlist.group>

                <flux:navlist.group :heading="__('Community')" class="grid">
                    <flux:navlist.item icon="shield-check" :href="route('admin.moderation')" :current="request()->routeIs('admin.moderation')" :badge="$pending['moderation'] ?: null" wire:navigate>{{ __('Moderation') }}</flux:navlist.item>
                    <flux:navlist.item icon="light-bulb" :href="route('admin.recommendations')" :current="request()->routeIs('admin.recommendations')" :badge="$pending['recommendations'] ?: null" wire:navigate>{{ __('Recommendations') }}</flux:navlist.item>
                    <flux:navlist.item icon="inbox" :href="route('admin.messages')" :current="request()->routeIs('admin.messages')" :badge="$pending['messages'] ?: null" wire:navigate>{{ __('Messages') }}</flux:navlist.item>
                    <flux:navlist.item icon="users" :href="route('admin.users')" :current="request()->routeIs('admin.users')" wire:navigate>{{ __('Users') }}</flux:navlist.item>
                </flux:navlist.group>

                <flux:navlist.group :heading="__('Site')" class="grid">
                    <flux:navlist.item icon="arrow-path" :href="route('admin.integrations')" :current="request()->routeIs('admin.integrations')" wire:navigate>{{ __('Integrations') }}</flux:navlist.item>
                    <flux:navlist.item icon="cog-6-tooth" :href="route('admin.settings')" :current="request()->routeIs('admin.settings')" wire:navigate>{{ __('Site settings') }}</flux:navlist.item>
                </flux:navlist.group>
            </flux:navlist>

            <flux:spacer />

            <flux:navlist variant="outline">
                <flux:navlist.item icon="finger-print" :href="route('dashboard', ['own' => 1])">
                {{ __('Your own file') }}
                </flux:navlist.item>
                <flux:navlist.item icon="arrow-top-right-on-square" :href="route('home')">
                {{ __('View site') }}
                </flux:navlist.item>
            </flux:navlist>

            <!-- Desktop User Menu -->
            <flux:dropdown class="hidden lg:block" position="bottom" align="start">
                <flux:profile
                    :name="auth()->user()->name"
                    :initials="auth()->user()->initials()"
                    icon:trailing="chevrons-up-down"
                    data-test="sidebar-menu-button"
                />

                <flux:menu class="w-[220px]">
                    <flux:menu.radio.group>
                        <div class="p-0 text-sm font-normal">
                            <div class="flex items-center gap-2 px-1 py-1.5 text-start text-sm">
                                <span class="relative flex h-8 w-8 shrink-0 overflow-hidden rounded-lg">
                                    <span
                                        class="flex h-full w-full items-center justify-center rounded-lg bg-neutral-200 text-black dark:bg-neutral-700 dark:text-white"
                                    >
                                        {{ auth()->user()->initials() }}
                                    </span>
                                </span>

                                <div class="grid flex-1 text-start text-sm leading-tight">
                                    <span class="truncate font-semibold">{{ auth()->user()->name }}</span>
                                    <span class="truncate text-xs">{{ auth()->user()->email }}</span>
                                </div>
                            </div>
                        </div>
                    </flux:menu.radio.group>

                    <flux:menu.separator />

                    <flux:menu.radio.group>
                        <flux:menu.item :href="route('profile.edit')" icon="cog">{{ __('Settings') }}</flux:menu.item>
                    </flux:menu.radio.group>

                    <flux:menu.separator />

                    <form method="POST" action="{{ route('logout') }}" class="w-full">
                        @csrf
                        <flux:menu.item as="button" type="submit" icon="arrow-right-start-on-rectangle" class="w-full" data-test="logout-button">
                            {{ __('Log Out') }}
                        </flux:menu.item>
                    </form>
                </flux:menu>
            </flux:dropdown>
        </flux:sidebar>

        <!-- Mobile User Menu -->
        <flux:header class="lg:hidden">
            <flux:sidebar.toggle class="lg:hidden" icon="bars-2" inset="left" />

            <flux:spacer />

            <flux:dropdown position="top" align="end">
                <flux:profile
                    :initials="auth()->user()->initials()"
                    icon-trailing="chevron-down"
                />

                <flux:menu>
                    <flux:menu.radio.group>
                        <div class="p-0 text-sm font-normal">
                            <div class="flex items-center gap-2 px-1 py-1.5 text-start text-sm">
                                <span class="relative flex h-8 w-8 shrink-0 overflow-hidden rounded-lg">
                                    <span
                                        class="flex h-full w-full items-center justify-center rounded-lg bg-neutral-200 text-black dark:bg-neutral-700 dark:text-white"
                                    >
                                        {{ auth()->user()->initials() }}
                                    </span>
                                </span>

                                <div class="grid flex-1 text-start text-sm leading-tight">
                                    <span class="truncate font-semibold">{{ auth()->user()->name }}</span>
                                    <span class="truncate text-xs">{{ auth()->user()->email }}</span>
                                </div>
                            </div>
                        </div>
                    </flux:menu.radio.group>

                    <flux:menu.separator />

                    <flux:menu.radio.group>
                        <flux:menu.item :href="route('profile.edit')" icon="cog">{{ __('Settings') }}</flux:menu.item>
                    </flux:menu.radio.group>

                    <flux:menu.separator />

                    <form method="POST" action="{{ route('logout') }}" class="w-full">
                        @csrf
                        <flux:menu.item as="button" type="submit" icon="arrow-right-start-on-rectangle" class="w-full" data-test="logout-button">
                            {{ __('Log Out') }}
                        </flux:menu.item>
                    </form>
                </flux:menu>
            </flux:dropdown>
        </flux:header>

        {{ $slot }}

        @fluxScripts
    </body>
</html>
