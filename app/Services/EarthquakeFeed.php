<?php

namespace App\Services;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class EarthquakeFeed
{
    private const PHILIPPINES_BOUNDS = [
        'minLatitude' => 4.0,
        'maxLatitude' => 22.0,
        'minLongitude' => 116.0,
        'maxLongitude' => 127.0,
    ];

    public const SOURCE_URL = 'https://earthquake.usgs.gov/fdsnws/event/1/query';

    public function data(bool $fresh = false): array
    {
        $events = $fresh
            ? $this->freshEvents()
            : Cache::remember('usgs.philippines-earthquakes.latest', now()->addMinutes(2), function (): array {
                return $this->fetchEvents();
            });

        return [
            'events' => $events,
            'stats' => $this->buildStats($events),
            'highPriorityCount' => collect($events)->filter(fn (array $event): bool => (float) $event['magnitude'] >= 5)->count(),
            'lastUpdated' => now()->timezone('Asia/Manila')->format('g:i A').' PHT',
            'sourceUrl' => self::SOURCE_URL,
        ];
    }

    private function freshEvents(): array
    {
        $events = $this->fetchEvents();

        Cache::put('usgs.philippines-earthquakes.latest', $events, now()->addMinutes(2));

        return $events;
    }

    private function fetchEvents(): array
    {
        try {
            $response = Http::timeout(8)->acceptJson()->get(self::SOURCE_URL, [
                'format' => 'geojson',
                'starttime' => now()->subMonth()->toDateString(),
                'minlatitude' => self::PHILIPPINES_BOUNDS['minLatitude'],
                'maxlatitude' => self::PHILIPPINES_BOUNDS['maxLatitude'],
                'minlongitude' => self::PHILIPPINES_BOUNDS['minLongitude'],
                'maxlongitude' => self::PHILIPPINES_BOUNDS['maxLongitude'],
                'minmagnitude' => 1.5,
                'eventtype' => 'earthquake',
                'orderby' => 'time',
                'limit' => 100,
            ]);

            if ($response->failed()) {
                return $this->fallbackEvents();
            }

            $events = collect($response->json('features', []))
                ->map(fn (array $feature): ?array => $this->mapFeature($feature))
                ->filter()
                ->values()
                ->all();

            return $events ?: $this->fallbackEvents();
        } catch (\Throwable) {
            return $this->fallbackEvents();
        }
    }

    private function mapFeature(array $feature): ?array
    {
        $coordinates = data_get($feature, 'geometry.coordinates', []);
        $longitude = Arr::get($coordinates, 0);
        $latitude = Arr::get($coordinates, 1);
        $depth = Arr::get($coordinates, 2);
        $magnitude = (float) data_get($feature, 'properties.mag', 0);
        $time = (int) data_get($feature, 'properties.time', 0);
        $tsunamiWarning = (int) data_get($feature, 'properties.tsunami', 0) === 1;

        if (! is_numeric($latitude) || ! is_numeric($longitude)) {
            return null;
        }

        return [
            'id' => data_get($feature, 'id'),
            'place' => data_get($feature, 'properties.place', 'Unknown location'),
            'time' => $this->formatEventTime($time),
            'timestamp' => $time,
            'date' => $this->formatEventDate($time),
            'magnitude' => number_format($magnitude, 1),
            'depth' => is_numeric($depth) ? number_format((float) $depth, 0).' km' : 'Unknown',
            'depthKm' => is_numeric($depth) ? (float) $depth : null,
            'latitude' => (float) $latitude,
            'longitude' => (float) $longitude,
            'rangeKm' => $this->estimateRangeKm($magnitude),
            'tone' => $this->toneForMagnitude($magnitude),
            'statusTone' => $this->statusToneForMagnitude($magnitude),
            'impact' => $this->impactForMagnitude($magnitude),
            'tsunamiWarning' => $tsunamiWarning,
            'tsunamiStatus' => $tsunamiWarning ? 'Tsunami warning issued' : 'No tsunami warning',
            'url' => data_get($feature, 'properties.url'),
        ];
    }

    private function buildStats(array $events): array
    {
        $magnitudes = collect($events)->pluck('magnitude')->map(fn (string $magnitude): float => (float) $magnitude);

        return [
            ['label' => 'Events found', 'value' => (string) count($events)],
            ['label' => 'Strongest', 'value' => $magnitudes->isNotEmpty() ? 'M'.number_format($magnitudes->max(), 1) : 'None'],
            ['label' => 'M4+ events', 'value' => (string) $magnitudes->filter(fn (float $magnitude): bool => $magnitude >= 4)->count()],
            ['label' => 'API source', 'value' => 'USGS'],
        ];
    }

    private function fallbackEvents(): array
    {
        return [
            [
                'id' => 'fallback-davao',
                'place' => 'Near Davao Oriental',
                'time' => 'Sample data',
                'timestamp' => 0,
                'date' => null,
                'magnitude' => '5.7',
                'depth' => '42 km',
                'depthKm' => 42,
                'latitude' => 7.1,
                'longitude' => 126.4,
                'rangeKm' => 180,
                'tone' => 'bg-red-500 border-red-200',
                'statusTone' => 'bg-red-100 text-red-800 dark:bg-red-400/15 dark:text-red-100',
                'impact' => 'Sample high priority',
                'tsunamiWarning' => false,
                'tsunamiStatus' => 'No tsunami warning',
                'url' => null,
            ],
        ];
    }

    private function formatEventTime(int $milliseconds): string
    {
        if ($milliseconds <= 0) {
            return 'Unknown time';
        }

        return now()->setTimestamp((int) floor($milliseconds / 1000))->timezone('Asia/Manila')->format('M j, g:i A').' PHT';
    }

    private function formatEventDate(int $milliseconds): ?string
    {
        if ($milliseconds <= 0) {
            return null;
        }

        return now()->setTimestamp((int) floor($milliseconds / 1000))->timezone('Asia/Manila')->toDateString();
    }

    private function estimateRangeKm(float $magnitude): int
    {
        return (int) round(max(20, min(260, $magnitude * 32)));
    }

    private function toneForMagnitude(float $magnitude): string
    {
        return match (true) {
            $magnitude >= 5 => 'bg-red-500 border-red-200',
            $magnitude >= 4 => 'bg-amber-400 border-amber-100',
            $magnitude >= 3 => 'bg-sky-400 border-sky-100',
            default => 'bg-teal-300 border-teal-100',
        };
    }

    private function statusToneForMagnitude(float $magnitude): string
    {
        return match (true) {
            $magnitude >= 5 => 'bg-red-100 text-red-800 dark:bg-red-400/15 dark:text-red-100',
            $magnitude >= 4 => 'bg-amber-100 text-amber-800 dark:bg-amber-400/15 dark:text-amber-100',
            $magnitude >= 3 => 'bg-sky-100 text-sky-800 dark:bg-sky-400/15 dark:text-sky-100',
            default => 'bg-teal-100 text-teal-800 dark:bg-teal-400/15 dark:text-teal-100',
        };
    }

    private function impactForMagnitude(float $magnitude): string
    {
        return match (true) {
            $magnitude >= 5 => 'High priority',
            $magnitude >= 4 => 'Felt range likely',
            $magnitude >= 3 => 'Under watch',
            default => 'Auto detected',
        };
    }
}
