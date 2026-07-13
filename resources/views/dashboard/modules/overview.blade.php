<section class="rounded-lg border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
    <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
        <div>
            <p class="text-sm font-medium text-teal-700 dark:text-teal-300">Alog Pinas live earthquake feed</p>
            <h1 class="mt-2 text-2xl font-semibold text-zinc-950 dark:text-white">Philippines seismic dashboard</h1>
            <p class="mt-2 max-w-3xl text-sm text-zinc-600 dark:text-zinc-300">
                Live alerts, history, map, safety guides, emergency contacts, and local monitoring settings.
            </p>
        </div>

        <div class="grid grid-cols-2 gap-3 text-sm sm:min-w-80">
            <div class="rounded-lg border border-zinc-200 p-3 dark:border-zinc-700">
                <p class="text-zinc-500 dark:text-zinc-400">Last sync</p>
                <p id="dashboard-last-updated" class="mt-1 font-semibold text-zinc-950 dark:text-white">{{ $lastUpdated }}</p>
            </div>
            <div class="rounded-lg border border-emerald-200 bg-emerald-50 p-3 text-emerald-900 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-100">
                <p class="text-emerald-700 dark:text-emerald-200">Source</p>
                <p class="mt-1 font-semibold">USGS API</p>
            </div>
            <button id="dashboard-enable-alerts" type="button" class="col-span-2 hidden rounded-lg border border-zinc-200 px-3 py-2 text-sm font-semibold text-zinc-700 transition hover:bg-zinc-50 dark:border-zinc-700 dark:text-zinc-200 dark:hover:bg-zinc-800">
                Enable alerts
            </button>
        </div>
    </div>
</section>

<section id="dashboard-summary-cards" class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
    @foreach ($summaryCards as $card)
        <div class="rounded-lg border p-4 shadow-sm {{ $card['tone'] }}">
            <p class="text-sm font-medium opacity-80">{{ $card['label'] }}</p>
            <p class="mt-3 text-3xl font-semibold">{{ $card['value'] }}</p>
            <p class="mt-2 truncate text-sm opacity-80">{{ $card['detail'] }}</p>
        </div>
    @endforeach
</section>
