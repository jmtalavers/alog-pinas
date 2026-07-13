<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

test('guests cannot use the safety assistant', function () {
    $this->postJson(route('monitoring.ai-assistant.chat'), [
        'message' => 'Ano ang gagawin habang lumilindol?',
    ])->assertRedirect(route('login'));
});

test('authenticated users can ask for earthquake preparedness advice', function () {
    config()->set('services.openai.key', 'test-key');
    config()->set('services.openai.model', 'gpt-5-mini');

    Http::fake([
        'earthquake.usgs.gov/*' => Http::response(['features' => []]),
        'api.openai.com/v1/responses' => Http::response([
            'output' => [[
                'type' => 'message',
                'content' => [[
                    'type' => 'output_text',
                    'text' => 'Drop, Cover, and Hold On. Lumayo sa salamin.',
                ]],
            ]],
        ]),
    ]);

    $response = $this->actingAs(User::factory()->create())
        ->postJson(route('monitoring.ai-assistant.chat'), [
            'message' => 'Ano ang gagawin habang lumilindol?',
            'location' => 'Quezon City',
            'history' => [],
        ]);

    $response
        ->assertOk()
        ->assertJson([
            'reply' => 'Drop, Cover, and Hold On. Lumayo sa salamin.',
        ]);

    Http::assertSent(fn ($request): bool =>
        $request->url() === 'https://api.openai.com/v1/responses'
        && $request['model'] === 'gpt-5-mini'
        && str_contains($request['instructions'], 'Quezon City')
    );
});
