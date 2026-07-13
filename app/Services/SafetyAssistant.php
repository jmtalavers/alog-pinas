<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class SafetyAssistant
{
    public function __construct(private readonly EarthquakeFeed $earthquakeFeed) {}

    /**
     * @param  array<int, array{role: string, content: string}>  $history
     */
    public function respond(string $message, ?string $location, array $history): string
    {
        $apiKey = config('services.openai.key');

        if (! is_string($apiKey) || $apiKey === '') {
            throw new RuntimeException('The AI assistant is not configured.');
        }

        $earthquakeContext = collect($this->earthquakeFeed->data()['events'] ?? [])
            ->take(5)
            ->map(fn (array $event): string => sprintf(
                '- M%s near %s; depth %s; detected %s; tsunami: %s',
                $event['magnitude'] ?? 'unknown',
                $event['place'] ?? 'unknown location',
                $event['depth'] ?? 'unknown',
                $event['time'] ?? 'unknown time',
                $event['tsunamiStatus'] ?? 'no warning reported',
            ))
            ->implode("\n");

        $conversation = collect($history)
            ->take(-8)
            ->map(fn (array $item): array => [
                'role' => $item['role'],
                'content' => $item['content'],
            ])
            ->push(['role' => 'user', 'content' => $message])
            ->values()
            ->all();

        try {
            $response = Http::withToken($apiKey)
                ->acceptJson()
                ->timeout(45)
                ->retry(2, 500, throw: false)
                ->post('https://api.openai.com/v1/responses', [
                    'model' => config('services.openai.model', 'gpt-5-mini'),
                    'instructions' => $this->instructions($location, $earthquakeContext),
                    'input' => $conversation,
                    'max_output_tokens' => 700,
                ]);
        } catch (ConnectionException $exception) {
            report($exception);
            throw new RuntimeException('The AI service could not be reached.');
        }

        if ($response->failed()) {
            report(new RuntimeException('OpenAI request failed with status '.$response->status()));
            throw new RuntimeException('The AI assistant is temporarily unavailable.');
        }

        $outputText = collect($response->json('output', []))
            ->flatMap(fn (array $output): array => $output['content'] ?? [])
            ->firstWhere('type', 'output_text');
        $text = is_array($outputText) ? ($outputText['text'] ?? null) : null;

        if (! is_string($text) || trim($text) === '') {
            throw new RuntimeException('The AI assistant returned an empty response.');
        }

        return trim($text);
    }

    private function instructions(?string $location, string $earthquakeContext): string
    {
        $userLocation = $location ?: 'Not provided';

        return <<<PROMPT
You are Alog Pinas AI Safety Assistant, focused only on earthquake preparedness and immediate safety guidance in the Philippines.
Reply in clear Filipino or Taglish matching the user's language. Be concise, calm, practical, and use short numbered steps when useful.

User-provided location: {$userLocation}

Latest available USGS feed context (may be delayed or incomplete):
{$earthquakeContext}

Rules:
- Personalize recommendations using the provided location, but never claim exact distance, building safety, tsunami risk, or official alert status unless the supplied context establishes it.
- Clearly distinguish general preparedness advice from live official warnings.
- For active shaking: lead with Drop, Cover, and Hold On. For coastal users after strong or long shaking: advise moving inland or to higher ground and following PHIVOLCS/LGU instructions.
- Never invent emergency phone numbers, evacuation centers, earthquake predictions, or official advisories.
- For danger, injury, fire, structural damage, or suspected tsunami, tell the user to contact 911/local responders and follow PHIVOLCS, NDRRMC, and LGU advisories.
- Do not diagnose injuries or replace emergency professionals. Do not say earthquakes can be predicted.
- If location is missing and location matters, give useful general advice and ask only for city/province, not an exact address.
- Refuse unrelated requests briefly and redirect to earthquake preparedness.
PROMPT;
    }
}
