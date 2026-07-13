<section class="rounded-lg border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
    <h2 class="text-lg font-semibold text-zinc-950 dark:text-white">Emergency contacts</h2>
    <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">Quick references for response and family coordination</p>

    <div id="dashboard-emergency-contacts" class="mt-5 grid gap-3 md:grid-cols-2 xl:grid-cols-3">
        @foreach ($emergencyContacts as $contact)
            <div class="flex items-center justify-between gap-4 rounded-lg border border-zinc-200 p-3 dark:border-zinc-700">
                <div>
                    <p class="font-semibold text-zinc-950 dark:text-white">{{ $contact['label'] }}</p>
                    <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">{{ $contact['number'] }}</p>
                </div>
                <span class="rounded-full bg-zinc-100 px-3 py-1 text-xs font-semibold text-zinc-700 dark:bg-zinc-800 dark:text-zinc-200">Contact</span>
            </div>
        @endforeach
    </div>
</section>
