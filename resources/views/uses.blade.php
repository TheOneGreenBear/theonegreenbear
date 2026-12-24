<x-layouts.site :title="__('Uses')" :description="__('The hardware, software and desk kit I use every day.')">
    <x-glass-panel class="w-full max-w-6xl p-6 md:p-10">
        <x-file-header
            number="08"
            :title="__('Uses')"
            :subtitle="__('The hardware, software and desk kit I use every day.')"
            :stats="$total ? [__('Items') => $total, __('Categories') => $groups->count()] : []"
        />

        @if (! $total)
            <x-empty-state :title="__('Nothing listed yet.')" :body="__('The setup list is being put together.')" />
        @else
            @php
                // Stack each category into whichever column is shorter so sections sit snugly instead of
                // lining up in rows (a one-item category next to a long one left a big gap). The heading
                // counts as roughly two rows.
                $columns = [[], []];
                $heights = [0, 0];
                $number = 0;
                foreach ($groups as $category => $items) {
                    $target = $heights[0] <= $heights[1] ? 0 : 1;
                    $columns[$target][] = [++$number, $category, $items];
                    $heights[$target] += $items->count() + 2;
                }
            @endphp

            <div class="grid items-start gap-x-12 gap-y-8 md:grid-cols-2">
                @foreach ($columns as $column)
                    <div class="flex flex-col gap-8">
                @foreach ($column as [$number, $category, $items])
                    <section aria-labelledby="uses-{{ Str::slug($category) }}">
                        <h2 id="uses-{{ Str::slug($category) }}" class="jump-target mb-2 flex items-center gap-3 font-mono text-sm uppercase tracking-wider text-ink">
                            <span class="bg-ink px-1.5 py-0.5 text-[10px] text-paper">{{ str_pad($number, 2, '0', STR_PAD_LEFT) }}</span>
                            {{ $category }}
                            <span class="ms-auto text-[10px] text-ink/40">{{ trans_choice(':count item|:count items', $items->count()) }}</span>
                        </h2>

                        <ul class="divide-y divide-dashed divide-ink/15 border-y border-ink/15">
                            @foreach ($items as $item)
                                <li class="flex items-start justify-between gap-4 py-2 font-mono">
                                    <div class="min-w-0">
                                        @if ($item->url)
                                            <a href="{{ $item->url }}" target="_blank" rel="noopener nofollow" class="text-sm text-ink underline decoration-ink/20 underline-offset-4 transition hover:text-azuki hover:decoration-azuki">{{ $item->name }}</a>
                                        @else
                                            <span class="text-sm text-ink">{{ $item->name }}</span>
                                        @endif
                                        @if ($item->description)
                                            <p class="mt-1 text-xs leading-relaxed text-ink/60">{{ $item->description }}</p>
                                        @endif
                                    </div>
                                    <span class="shrink-0 text-[10px] text-ink/30">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endforeach
                    </div>
                @endforeach
            </div>
        @endif
    </x-glass-panel>
</x-layouts.site>
