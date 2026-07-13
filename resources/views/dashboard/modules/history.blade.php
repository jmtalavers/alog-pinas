<section class="rounded-lg border border-zinc-200 bg-white shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
    <div class="border-b border-zinc-200 p-5 dark:border-zinc-700">
        <div class="flex flex-col gap-4 xl:flex-row xl:items-end xl:justify-between">
            <div>
                <h2 class="text-lg font-semibold text-zinc-950 dark:text-white">Earthquake history</h2>
                <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">Search by date, filter by magnitude, and inspect events on the map</p>
            </div>
            <div class="grid gap-3 sm:grid-cols-[1fr_10rem_10rem_8rem_auto]">
                <input id="dashboard-history-search" type="search" placeholder="Search location" class="rounded-lg border border-zinc-200 bg-white px-3 py-2 text-sm text-zinc-900 outline-none transition focus:border-teal-500 dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100" />
                <input id="dashboard-history-date" type="date" class="rounded-lg border border-zinc-200 bg-white px-3 py-2 text-sm text-zinc-900 outline-none transition focus:border-teal-500 dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100" />
                <select id="dashboard-history-magnitude" class="rounded-lg border border-zinc-200 bg-white px-3 py-2 text-sm text-zinc-900 outline-none transition focus:border-teal-500 dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100">
                    <option value="0">All magnitudes</option>
                    <option value="3">M3+</option>
                    <option value="4">M4+</option>
                    <option value="5">M5+</option>
                </select>
                <select id="dashboard-history-page-size" class="rounded-lg border border-zinc-200 bg-white px-3 py-2 text-sm text-zinc-900 outline-none transition focus:border-teal-500 dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100">
                    <option value="5">5 rows</option>
                    <option value="10" selected>10 rows</option>
                    <option value="25">25 rows</option>
                    <option value="50">50 rows</option>
                </select>
                <button id="dashboard-history-clear" type="button" class="rounded-lg border border-zinc-200 px-3 py-2 text-sm font-semibold text-zinc-700 transition hover:bg-zinc-50 dark:border-zinc-700 dark:text-zinc-200 dark:hover:bg-zinc-800">Clear</button>
            </div>
        </div>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full min-w-[60rem] text-left text-sm">
            <thead class="bg-zinc-50 text-xs uppercase text-zinc-500 dark:bg-zinc-800/70 dark:text-zinc-400">
                <tr>
                    <th class="px-5 py-3 font-semibold"><button type="button" class="dashboard-history-sort" data-sort="timestamp">Time <span data-sort-icon="timestamp"></span></button></th>
                    <th class="px-5 py-3 font-semibold"><button type="button" class="dashboard-history-sort" data-sort="place">Location <span data-sort-icon="place"></span></button></th>
                    <th class="px-5 py-3 font-semibold"><button type="button" class="dashboard-history-sort" data-sort="magnitude">Magnitude <span data-sort-icon="magnitude"></span></button></th>
                    <th class="px-5 py-3 font-semibold"><button type="button" class="dashboard-history-sort" data-sort="depthKm">Depth <span data-sort-icon="depthKm"></span></button></th>
                    <th class="px-5 py-3 font-semibold"><button type="button" class="dashboard-history-sort" data-sort="rangeKm">Range <span data-sort-icon="rangeKm"></span></button></th>
                    <th class="px-5 py-3 font-semibold">Tsunami</th>
                    <th class="px-5 py-3 font-semibold">Status</th>
                </tr>
            </thead>
            <tbody id="dashboard-recent-events" class="divide-y divide-zinc-200 dark:divide-zinc-700">
                @foreach ($events as $event)
                    <tr>
                        <td class="px-5 py-4 font-medium text-zinc-900 dark:text-zinc-100">{{ $event['time'] }}</td>
                        <td class="px-5 py-4 text-zinc-700 dark:text-zinc-300">{{ $event['place'] }}</td>
                        <td class="px-5 py-4 font-semibold text-zinc-950 dark:text-white">M{{ $event['magnitude'] }}</td>
                        <td class="px-5 py-4 text-zinc-700 dark:text-zinc-300">{{ $event['depth'] }}</td>
                        <td class="px-5 py-4 text-zinc-700 dark:text-zinc-300">{{ $event['rangeKm'] }} km</td>
                        <td class="px-5 py-4 text-zinc-700 dark:text-zinc-300">{{ $event['tsunamiStatus'] ?? 'No tsunami warning' }}</td>
                        <td class="px-5 py-4">
                            <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $event['statusTone'] ?? 'bg-teal-100 text-teal-800 dark:bg-teal-400/15 dark:text-teal-100' }}">{{ $event['impact'] }}</span>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="flex flex-col gap-3 border-t border-zinc-200 p-5 text-sm sm:flex-row sm:items-center sm:justify-between dark:border-zinc-700">
        <p id="dashboard-history-info" class="text-zinc-500 dark:text-zinc-400">Showing latest events</p>
        <div class="flex items-center gap-2">
            <button id="dashboard-history-prev" type="button" class="rounded-lg border border-zinc-200 px-3 py-2 font-semibold text-zinc-700 transition hover:bg-zinc-50 disabled:cursor-not-allowed disabled:opacity-40 dark:border-zinc-700 dark:text-zinc-200 dark:hover:bg-zinc-800">Previous</button>
            <span id="dashboard-history-page" class="min-w-24 text-center text-zinc-600 dark:text-zinc-300">Page 1</span>
            <button id="dashboard-history-next" type="button" class="rounded-lg border border-zinc-200 px-3 py-2 font-semibold text-zinc-700 transition hover:bg-zinc-50 disabled:cursor-not-allowed disabled:opacity-40 dark:border-zinc-700 dark:text-zinc-200 dark:hover:bg-zinc-800">Next</button>
        </div>
    </div>
</section>
