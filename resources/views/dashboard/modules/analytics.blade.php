<section class="rounded-lg border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
    <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
        <div>
            <p class="text-sm font-medium text-teal-700 dark:text-teal-300">Analytics Dashboard</p>
            <h1 class="mt-2 text-2xl font-semibold text-zinc-950 dark:text-white">Earthquake analytics and statistics</h1>
            <p class="mt-2 max-w-3xl text-sm text-zinc-600 dark:text-zinc-300">
                Daily activity, strongest monthly event, trend movement, and magnitude distribution from the live USGS feed.
            </p>
        </div>

        <div class="grid grid-cols-2 gap-3 text-sm sm:min-w-80">
            <div class="rounded-lg border border-zinc-200 p-3 dark:border-zinc-700">
                <p class="text-zinc-500 dark:text-zinc-400">Last sync</p>
                <p id="dashboard-last-updated" class="mt-1 font-semibold text-zinc-950 dark:text-white">{{ $lastUpdated }}</p>
            </div>
            <div class="rounded-lg border border-emerald-200 bg-emerald-50 p-3 text-emerald-900 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-100">
                <p class="text-emerald-700 dark:text-emerald-200">Data range</p>
                <p class="mt-1 font-semibold">Last 30 days</p>
            </div>
        </div>
    </div>
</section>

<section id="dashboard-analytics-cards" class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
    <div class="rounded-lg border border-teal-200 bg-teal-50 p-4 text-teal-900 shadow-sm dark:border-teal-500/30 dark:bg-teal-500/10 dark:text-teal-100">
        <p class="text-sm font-medium opacity-80">Earthquakes today</p>
        <p id="analytics-today-count" class="mt-3 text-3xl font-semibold">{{ $todayCount }}</p>
        <p class="mt-2 text-sm opacity-80">{{ now()->timezone('Asia/Manila')->format('M j, Y') }}</p>
    </div>

    <div class="rounded-lg border border-red-200 bg-red-50 p-4 text-red-900 shadow-sm dark:border-red-500/30 dark:bg-red-500/10 dark:text-red-100">
        <p class="text-sm font-medium opacity-80">Strongest this month</p>
        <p id="analytics-strongest-month" class="mt-3 text-3xl font-semibold">{{ $strongestThisMonth ? 'M'.$strongestThisMonth['magnitude'] : 'None' }}</p>
        <p id="analytics-strongest-place" class="mt-2 truncate text-sm opacity-80">{{ $strongestThisMonth['place'] ?? 'No monthly event' }}</p>
    </div>

    <div class="rounded-lg border border-amber-200 bg-amber-50 p-4 text-amber-900 shadow-sm dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-100">
        <p class="text-sm font-medium opacity-80">Average magnitude</p>
        <p id="analytics-average-magnitude" class="mt-3 text-3xl font-semibold">M{{ $averageMagnitude }}</p>
        <p class="mt-2 text-sm opacity-80">Across loaded events</p>
    </div>

    <div class="rounded-lg border border-sky-200 bg-sky-50 p-4 text-sky-900 shadow-sm dark:border-sky-500/30 dark:bg-sky-500/10 dark:text-sky-100">
        <p class="text-sm font-medium opacity-80">Events analyzed</p>
        <p id="analytics-total-events" class="mt-3 text-3xl font-semibold">{{ count($events) }}</p>
        <p class="mt-2 text-sm opacity-80">USGS Philippines bounds</p>
    </div>
</section>

<section class="grid gap-6 xl:grid-cols-[1.25fr_0.75fr]">
    <div class="rounded-lg border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
        <div class="flex items-center justify-between gap-4">
            <div>
                <h2 class="text-lg font-semibold text-zinc-950 dark:text-white">Earthquake trends</h2>
                <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">Daily event count for the last 7 days</p>
            </div>
            <span class="rounded-full bg-zinc-100 px-3 py-1 text-xs font-semibold text-zinc-700 dark:bg-zinc-800 dark:text-zinc-200">Trend</span>
        </div>

        <div id="analytics-trend-chart" class="mt-6 grid h-72 grid-cols-7 items-end gap-3">
            @foreach ($trendDays as $day)
                <div class="flex h-full flex-col justify-end gap-2">
                    <div class="flex flex-1 items-end">
                        <div
                            class="w-full rounded-t-lg bg-teal-500/80 transition-all dark:bg-teal-300/80"
                            style="height: {{ max(8, (int) round(($day['count'] / $maxTrendCount) * 100)) }}%"
                            title="{{ $day['count'] }} events"
                        ></div>
                    </div>
                    <div class="text-center">
                        <p class="text-sm font-semibold text-zinc-950 dark:text-white">{{ $day['count'] }}</p>
                        <p class="text-xs text-zinc-500 dark:text-zinc-400">{{ $day['label'] }}</p>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <div class="rounded-lg border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
        <h2 class="text-lg font-semibold text-zinc-950 dark:text-white">Magnitude distribution</h2>
        <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">Grouped by reported magnitude</p>

        <div id="analytics-magnitude-chart" class="mt-6 space-y-4">
            @foreach ($magnitudeBuckets as $label => $count)
                <div>
                    <div class="mb-2 flex items-center justify-between text-sm">
                        <span class="font-medium text-zinc-700 dark:text-zinc-200">{{ $label }}</span>
                        <span class="text-zinc-500 dark:text-zinc-400">{{ $count }}</span>
                    </div>
                    <div class="h-3 overflow-hidden rounded-full bg-zinc-100 dark:bg-zinc-800">
                        <div class="h-full rounded-full bg-sky-500 dark:bg-sky-300" style="width: {{ max(4, (int) round(($count / $maxMagnitudeBucket) * 100)) }}%"></div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>

<section class="rounded-lg border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
    <h2 class="text-lg font-semibold text-zinc-950 dark:text-white">Charts and statistics</h2>
    <div id="analytics-statistics" class="mt-5 grid gap-4 md:grid-cols-3">
        <div class="rounded-lg border border-zinc-200 p-4 dark:border-zinc-700">
            <p class="text-sm text-zinc-500 dark:text-zinc-400">M4+ events</p>
            <p class="mt-2 text-2xl font-semibold text-zinc-950 dark:text-white">{{ $stats[2]['value'] ?? 0 }}</p>
        </div>
        <div class="rounded-lg border border-zinc-200 p-4 dark:border-zinc-700">
            <p class="text-sm text-zinc-500 dark:text-zinc-400">Wide-range events</p>
            <p class="mt-2 text-2xl font-semibold text-zinc-950 dark:text-white">{{ $shallowCount }}</p>
        </div>
        <div class="rounded-lg border border-zinc-200 p-4 dark:border-zinc-700">
            <p class="text-sm text-zinc-500 dark:text-zinc-400">Latest event</p>
            <p class="mt-2 truncate text-2xl font-semibold text-zinc-950 dark:text-white">{{ $events[0]['place'] ?? 'None' }}</p>
        </div>
    </div>
</section>
