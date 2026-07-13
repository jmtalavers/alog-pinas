<section class="grid gap-6 xl:grid-cols-[1.35fr_0.65fr]">
    <div class="overflow-hidden rounded-lg border border-zinc-200 bg-white shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
        <div class="flex flex-col gap-2 border-b border-zinc-200 p-5 sm:flex-row sm:items-center sm:justify-between dark:border-zinc-700">
            <div>
                <h2 class="text-lg font-semibold text-zinc-950 dark:text-white">Live earthquake map</h2>
                <p class="text-sm text-zinc-500 dark:text-zinc-400">Color-coded latest earthquakes with optional heatmap view</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <button id="dashboard-map-visibility-toggle" type="button" class="rounded-lg border border-zinc-200 px-3 py-1.5 text-xs font-semibold text-zinc-700 transition hover:bg-zinc-50 dark:border-zinc-700 dark:text-zinc-200 dark:hover:bg-zinc-800">Hide map</button>
                <button id="dashboard-heatmap-toggle" type="button" class="rounded-lg border border-zinc-200 px-3 py-1.5 text-xs font-semibold text-zinc-700 transition hover:bg-zinc-50 dark:border-zinc-700 dark:text-zinc-200 dark:hover:bg-zinc-800">Heatmap off</button>
                <span id="dashboard-high-priority-count" class="w-fit rounded-full bg-red-100 px-3 py-1 text-xs font-semibold text-red-700 dark:bg-red-400/15 dark:text-red-100">{{ $highPriorityCount }} high priority</span>
            </div>
        </div>

        <div id="dashboard-map-panel" class="relative h-[34rem] bg-zinc-950">
            <div id="dashboard-earthquake-map" class="absolute inset-0"></div>
        </div>
    </div>

    <div class="rounded-lg border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
        <h2 class="text-lg font-semibold text-zinc-950 dark:text-white">Watchlist</h2>
        <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">Events ranked by magnitude</p>
        <div id="dashboard-watchlist" class="mt-5 space-y-3">
            @foreach (collect($events)->sortByDesc(fn (array $event): float => (float) $event['magnitude'])->take(5) as $event)
                <article class="rounded-lg border border-zinc-200 p-4 dark:border-zinc-700">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <h3 class="font-semibold text-zinc-950 dark:text-white">{{ $event['place'] }}</h3>
                            <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">{{ $event['time'] }} | {{ $event['depth'] }}</p>
                        </div>
                        <span class="rounded-lg bg-zinc-950 px-2 py-1 text-sm font-bold text-white dark:bg-white dark:text-zinc-950">M{{ $event['magnitude'] }}</span>
                    </div>
                    <p class="mt-3 text-sm text-teal-700 dark:text-teal-300">{{ $event['impact'] }} | Range: {{ $event['rangeKm'] }} km</p>
                </article>
            @endforeach
        </div>
    </div>
</section>
