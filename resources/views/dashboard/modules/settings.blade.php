<section class="rounded-lg border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
    <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h2 class="text-lg font-semibold text-zinc-950 dark:text-white">Settings</h2>
            <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">Local dashboard preferences saved in this browser</p>
        </div>
        <span id="dashboard-settings-status" class="text-sm font-medium text-teal-700 dark:text-teal-300">Auto-saved</span>
    </div>

    <div class="mt-5 grid gap-4 lg:grid-cols-5">
        <label class="grid gap-2 rounded-lg border border-zinc-200 p-4 dark:border-zinc-700">
            <span class="text-sm font-semibold text-zinc-950 dark:text-white">Alert threshold</span>
            <select id="dashboard-setting-threshold" class="rounded-lg border border-zinc-200 bg-white px-3 py-2 text-sm text-zinc-900 dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100">
                <option value="1.5">All detected</option>
                <option value="3">M3+</option>
                <option value="4">M4+</option>
                <option value="5">M5+</option>
            </select>
        </label>

        <label class="grid gap-2 rounded-lg border border-zinc-200 p-4 dark:border-zinc-700">
            <span class="text-sm font-semibold text-zinc-950 dark:text-white">Refresh interval</span>
            <select id="dashboard-setting-refresh" class="rounded-lg border border-zinc-200 bg-white px-3 py-2 text-sm text-zinc-900 dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100">
                <option value="15000">15 seconds</option>
                <option value="30000">30 seconds</option>
                <option value="60000">1 minute</option>
                <option value="120000">2 minutes</option>
            </select>
        </label>

        <label class="flex items-center justify-between gap-3 rounded-lg border border-zinc-200 p-4 dark:border-zinc-700">
            <span>
                <span class="block text-sm font-semibold text-zinc-950 dark:text-white">Heatmap default</span>
                <span class="mt-1 block text-xs text-zinc-500 dark:text-zinc-400">Show intensity layer on load</span>
            </span>
            <input id="dashboard-setting-heatmap" type="checkbox" class="size-5 rounded border-zinc-300 text-teal-600" />
        </label>

        <label class="grid gap-2 rounded-lg border border-zinc-200 p-4 dark:border-zinc-700">
            <span class="text-sm font-semibold text-zinc-950 dark:text-white">Local DRRM</span>
            <input id="dashboard-setting-drrm-contact" type="text" placeholder="Office / number" class="rounded-lg border border-zinc-200 bg-white px-3 py-2 text-sm text-zinc-900 dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100" />
        </label>

        <label class="grid gap-2 rounded-lg border border-zinc-200 p-4 dark:border-zinc-700">
            <span class="text-sm font-semibold text-zinc-950 dark:text-white">Family contacts</span>
            <input id="dashboard-setting-family-contact" type="text" placeholder="Name / number" class="rounded-lg border border-zinc-200 bg-white px-3 py-2 text-sm text-zinc-900 dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100" />
        </label>
    </div>

    <div class="mt-4 rounded-lg border border-zinc-200 p-4 dark:border-zinc-700">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h3 class="text-sm font-semibold text-zinc-950 dark:text-white">Notification sound</h3>
                <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">Test the same sound used for real-time earthquake alerts.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <button id="dashboard-test-alert-sound" type="button" class="rounded-lg bg-zinc-950 px-4 py-2 text-sm font-semibold text-white transition hover:bg-zinc-800 dark:bg-white dark:text-zinc-950 dark:hover:bg-zinc-200">
                    Test sound
                </button>
                <button id="dashboard-stop-alert-sound" type="button" class="rounded-lg border border-zinc-200 px-4 py-2 text-sm font-semibold text-zinc-700 transition hover:bg-zinc-50 dark:border-zinc-700 dark:text-zinc-200 dark:hover:bg-zinc-800">
                    Stop sound
                </button>
            </div>
        </div>
    </div>

    <div class="mt-4">
        <div class="rounded-lg border border-zinc-200 p-4 dark:border-zinc-700">
            <h3 class="text-sm font-semibold text-zinc-950 dark:text-white">Safety guidelines</h3>
            <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">Enter one instruction per line. Changes appear in the Safety Guide module and landing page.</p>

            <div class="mt-4 grid gap-4 xl:grid-cols-3">
                @foreach ([
                    ['id' => 'before', 'label' => 'Before an earthquake'],
                    ['id' => 'during', 'label' => 'During an earthquake'],
                    ['id' => 'after', 'label' => 'After an earthquake'],
                ] as $guideSetting)
                    <label class="grid gap-2">
                        <span class="text-sm font-medium text-zinc-700 dark:text-zinc-200">{{ $guideSetting['label'] }}</span>
                        <textarea id="dashboard-setting-safety-{{ $guideSetting['id'] }}" rows="7" class="resize-y rounded-lg border border-zinc-200 bg-white px-3 py-2 text-sm leading-6 text-zinc-900 dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100"></textarea>
                    </label>
                @endforeach
            </div>
        </div>
    </div>
</section>
