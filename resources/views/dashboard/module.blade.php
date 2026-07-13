@php
    $strongest = collect($events)->sortByDesc(fn (array $event): float => (float) $event['magnitude'])->first();
    $shallowCount = collect($events)->filter(fn (array $event): bool => (int) $event['rangeKm'] >= 120)->count();
    $summaryCards = [
        [
            'label' => 'Detected events',
            'value' => $stats[0]['value'] ?? '0',
            'detail' => 'Last 30 days, PH bounds',
            'tone' => 'border-teal-200 bg-teal-50 text-teal-900 dark:border-teal-500/30 dark:bg-teal-500/10 dark:text-teal-100',
        ],
        [
            'label' => 'Strongest quake',
            'value' => $stats[1]['value'] ?? 'None',
            'detail' => $strongest['place'] ?? 'No event',
            'tone' => 'border-red-200 bg-red-50 text-red-900 dark:border-red-500/30 dark:bg-red-500/10 dark:text-red-100',
        ],
        [
            'label' => 'M4+ events',
            'value' => $stats[2]['value'] ?? '0',
            'detail' => 'Needs closer monitoring',
            'tone' => 'border-amber-200 bg-amber-50 text-amber-900 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-100',
        ],
        [
            'label' => 'Wide ranges',
            'value' => (string) $shallowCount,
            'detail' => 'Estimated 120km+ radius',
            'tone' => 'border-sky-200 bg-sky-50 text-sky-900 dark:border-sky-500/30 dark:bg-sky-500/10 dark:text-sky-100',
        ],
    ];
    $safetyGuides = [
        [
            'title' => 'Before an earthquake',
            'items' => ['Secure heavy furniture and appliances.', 'Prepare water, food, flashlight, radio, first aid, and power banks.', 'Agree on a family meeting point and emergency contact tree.'],
            'tone' => 'border-teal-200 bg-teal-50 dark:border-teal-500/30 dark:bg-teal-500/10',
        ],
        [
            'title' => 'During an earthquake',
            'items' => ['Drop, cover, and hold on.', 'Stay away from glass, shelves, and unstable walls.', 'If outside, move to an open area away from posts and buildings.'],
            'tone' => 'border-amber-200 bg-amber-50 dark:border-amber-500/30 dark:bg-amber-500/10',
        ],
        [
            'title' => 'After an earthquake',
            'items' => ['Check for injuries and hazards before moving.', 'Expect aftershocks and evacuate damaged structures.', 'Follow official updates from PHIVOLCS, LGU, and DRRM offices.'],
            'tone' => 'border-sky-200 bg-sky-50 dark:border-sky-500/30 dark:bg-sky-500/10',
        ],
    ];
    $emergencyContacts = [
        ['label' => 'Police', 'number' => '911 / local PNP station'],
        ['label' => 'Fire Department', 'number' => '911 / local BFP station'],
        ['label' => 'Ambulance', 'number' => '911 / city emergency response'],
        ['label' => 'Local DRRM Office', 'number' => 'Set city/municipal DRRMO number'],
        ['label' => 'Family emergency contacts', 'number' => 'Add household contacts in Settings'],
    ];
@endphp

<x-layouts::app :title="$moduleTitle">
    <div class="flex h-full w-full flex-1 flex-col gap-6">
        <section class="rounded-lg border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
            <p class="text-sm font-medium text-teal-700 dark:text-teal-300">Alog Pinas module</p>
            <h1 class="mt-2 text-2xl font-semibold text-zinc-950 dark:text-white">{{ $moduleTitle }}</h1>
            <p class="mt-2 text-sm text-zinc-600 dark:text-zinc-300">
                @if ($module === 'alerts')
                    Combined alert packet, push notifications, live map, color coding, heatmap, and watchlist.
                @elseif ($module === 'ai-assistant')
                    Location-aware earthquake preparedness guidance powered by AI.
                @else
                    Separated monitoring workspace for this module.
                @endif
            </p>
        </section>

        @switch($module)
            @case('alerts')
                @include('dashboard.modules.alerts-map')
                @break

            @case('history')
                @include('dashboard.modules.history')
                @break

            @case('safety')
                @include('dashboard.modules.safety')
                @break

            @case('contacts')
                @include('dashboard.modules.contacts')
                @break

            @case('ai-assistant')
                @include('dashboard.modules.ai-assistant')
                @break

            @case('monitor-settings')
                @include('dashboard.modules.settings')
                @break
        @endswitch
    </div>

    @include('dashboard.modules.runtime')
</x-layouts::app>
