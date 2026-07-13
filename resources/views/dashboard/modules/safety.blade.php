<section class="rounded-lg border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-lg font-semibold text-zinc-950 dark:text-white">Safety guide</h2>
                <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">Before, during, and after earthquake response cards</p>
            </div>
            <span class="rounded-full bg-teal-100 px-3 py-1 text-xs font-semibold text-teal-800 dark:bg-teal-400/15 dark:text-teal-100">Infographic ready</span>
        </div>

        <div class="mt-5 grid gap-4 lg:grid-cols-3">
            @foreach ($safetyGuides as $guide)
                <article class="rounded-lg border p-4 {{ $guide['tone'] }}">
                    <h3 class="font-semibold text-zinc-950 dark:text-white">{{ $guide['title'] }}</h3>
                    <ol data-safety-guide="{{ ['Before an earthquake' => 'before', 'During an earthquake' => 'during', 'After an earthquake' => 'after'][$guide['title']] ?? '' }}" class="mt-4 space-y-3 text-sm text-zinc-700 dark:text-zinc-200">
                        @foreach ($guide['items'] as $index => $item)
                            <li class="flex gap-3">
                                <span class="flex size-6 shrink-0 items-center justify-center rounded-full bg-white text-xs font-bold text-zinc-950 dark:bg-zinc-950 dark:text-white">{{ $index + 1 }}</span>
                                <span>{{ $item }}</span>
                            </li>
                        @endforeach
                    </ol>
                </article>
            @endforeach
        </div>
</section>
