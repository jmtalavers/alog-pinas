<section>
    <div class="rounded-lg border border-red-200 bg-red-50 p-5 shadow-sm dark:border-red-500/30 dark:bg-red-500/10">
        <div class="flex items-start justify-between gap-4">
            <div>
                <p class="text-sm font-medium text-red-700 dark:text-red-200">Real-time earthquake alerts</p>
                <h2 class="mt-2 text-lg font-semibold text-zinc-950 dark:text-white">Latest alert packet</h2>
            </div>
            <span id="dashboard-alert-badge" class="rounded-full bg-red-100 px-3 py-1 text-xs font-semibold text-red-800 dark:bg-red-400/15 dark:text-red-100">Monitoring</span>
        </div>

        <div id="dashboard-alert-details" class="mt-5 grid gap-3 sm:grid-cols-2">
            <div class="rounded-lg border border-white/70 bg-white/70 p-3 dark:border-zinc-700 dark:bg-zinc-900/70">
                <p class="text-xs text-zinc-500 dark:text-zinc-400">Magnitude</p>
                <p class="mt-1 text-2xl font-semibold text-zinc-950 dark:text-white">{{ isset($events[0]) ? 'M'.$events[0]['magnitude'] : 'None' }}</p>
            </div>
            <div class="rounded-lg border border-white/70 bg-white/70 p-3 dark:border-zinc-700 dark:bg-zinc-900/70">
                <p class="text-xs text-zinc-500 dark:text-zinc-400">Epicenter location</p>
                <p class="mt-1 font-semibold text-zinc-950 dark:text-white">{{ $events[0]['place'] ?? 'No recent earthquake' }}</p>
            </div>
            <div class="rounded-lg border border-white/70 bg-white/70 p-3 dark:border-zinc-700 dark:bg-zinc-900/70">
                <p class="text-xs text-zinc-500 dark:text-zinc-400">Depth</p>
                <p class="mt-1 font-semibold text-zinc-950 dark:text-white">{{ $events[0]['depth'] ?? 'Unknown' }}</p>
            </div>
            <div class="rounded-lg border border-white/70 bg-white/70 p-3 dark:border-zinc-700 dark:bg-zinc-900/70">
                <p class="text-xs text-zinc-500 dark:text-zinc-400">Tsunami warning</p>
                <p class="mt-1 font-semibold text-zinc-950 dark:text-white">{{ $events[0]['tsunamiStatus'] ?? 'No tsunami warning' }}</p>
            </div>
        </div>
    </div>
</section>
