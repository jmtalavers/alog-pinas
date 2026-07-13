<?php

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

test('returns a successful response', function () {
    Cache::forget('usgs.philippines-earthquakes.latest');

    Http::fake([
        'earthquake.usgs.gov/*' => Http::response([
            'features' => [
                [
                    'id' => 'us-test-1',
                    'geometry' => [
                        'coordinates' => [126.4, 7.1, 42],
                    ],
                    'properties' => [
                        'mag' => 5.7,
                        'place' => 'Mati, Davao Oriental',
                        'time' => 1782097560000,
                        'url' => 'https://earthquake.usgs.gov/earthquakes/eventpage/us-test-1',
                    ],
                ],
            ],
        ]),
    ]);

    $response = $this->get(route('home'));

    $response->assertOk();
    $response->assertSee('Live earthquake map');
    $response->assertSee('earthquake-map');
    $response->assertSee('Real-time earthquake map for the Philippines.');
    $response->assertSee('Mati, Davao Oriental');
    $response->assertSee('Range: 182 km');
});
