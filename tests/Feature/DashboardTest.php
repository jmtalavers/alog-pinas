<?php

use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

test('guests are redirected to the login page', function () {
    $response = $this->get(route('dashboard'));
    $response->assertRedirect(route('login'));
});

test('authenticated users can visit the dashboard', function () {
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

    $user = User::factory()->create();
    $this->actingAs($user);

    $response = $this->get(route('dashboard'));
    $response->assertOk();
    $response->assertSee('Philippines seismic dashboard');
    $response->assertSee('dashboard-earthquake-map');
    $response->assertSee('Recent earthquakes');
    $response->assertSee('Mati, Davao Oriental');
});
