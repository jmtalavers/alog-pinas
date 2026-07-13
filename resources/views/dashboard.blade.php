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
    $today = now()->timezone('Asia/Manila')->toDateString();
    $currentMonth = now()->timezone('Asia/Manila')->format('Y-m');
    $earthquakeCollection = collect($events);
    $todayCount = $earthquakeCollection->filter(fn (array $event): bool => ($event['date'] ?? null) === $today)->count();
    $monthlyEvents = $earthquakeCollection->filter(fn (array $event): bool => str_starts_with((string) ($event['date'] ?? ''), $currentMonth));
    $strongestThisMonth = $monthlyEvents->sortByDesc(fn (array $event): float => (float) $event['magnitude'])->first();
    $averageMagnitude = $earthquakeCollection->isNotEmpty()
        ? number_format($earthquakeCollection->avg(fn (array $event): float => (float) $event['magnitude']), 1)
        : '0.0';
    $trendDays = collect(range(6, 0))->map(function (int $daysAgo) use ($earthquakeCollection): array {
        $date = now()->timezone('Asia/Manila')->subDays($daysAgo);

        return [
            'label' => $date->format('M j'),
            'date' => $date->toDateString(),
            'count' => $earthquakeCollection->filter(fn (array $event): bool => ($event['date'] ?? null) === $date->toDateString())->count(),
        ];
    });
    $maxTrendCount = max(1, $trendDays->max('count'));
    $magnitudeBuckets = [
        'M1.5-2.9' => $earthquakeCollection->filter(fn (array $event): bool => (float) $event['magnitude'] < 3)->count(),
        'M3.0-3.9' => $earthquakeCollection->filter(fn (array $event): bool => (float) $event['magnitude'] >= 3 && (float) $event['magnitude'] < 4)->count(),
        'M4.0-4.9' => $earthquakeCollection->filter(fn (array $event): bool => (float) $event['magnitude'] >= 4 && (float) $event['magnitude'] < 5)->count(),
        'M5.0+' => $earthquakeCollection->filter(fn (array $event): bool => (float) $event['magnitude'] >= 5)->count(),
    ];
    $maxMagnitudeBucket = max(1, max($magnitudeBuckets));
@endphp

<x-layouts::app :title="__('Dashboard')">
    <div class="flex h-full w-full flex-1 flex-col gap-6">
        @include('dashboard.modules.analytics')
    </div>

    @include('dashboard.modules.runtime')

</x-layouts::app>
