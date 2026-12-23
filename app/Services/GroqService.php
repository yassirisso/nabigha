<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class GroqService
{
    public function generateJson(
        string $systemPrompt,
        string $userPrompt,
        array $schema
    ): array {
        $key = config('services.groq.key');

        if (blank($key)) {
            throw new RuntimeException('Groq API key is missing.');
        }

        $request = Http::withToken($key)
            ->acceptJson()
            ->connectTimeout(15)
            ->timeout(90);

        $proxy = config('services.groq.proxy');

        if (filled($proxy)) {
            $request = $request->withOptions([
                'proxy' => $proxy,
            ]);
        }

        $response = $request->post(
            config('services.groq.url') . '/chat/completions',
            [
                'model' => config('services.groq.model'),

                'messages' => [
                    [
                        'role' => 'system',
                        'content' => $systemPrompt,
                    ],
                    [
                        'role' => 'user',
                        'content' => $userPrompt,
                    ],
                ],

                'max_completion_tokens' => 4000,

                'response_format' => [
                    'type' => 'json_schema',
                    'json_schema' => [
                        'name' => 'nabigha_response',
                        'strict' => false,
                        'schema' => $schema,
                    ],
                ],
            ]
        )->throw();

        $content = $response->json(
            'choices.0.message.content'
        );

        if (
            $response->json('choices.0.finish_reason') !== 'stop'
            || !is_string($content)
        ) {
            throw new RuntimeException(
                'AI returned an incomplete response.'
            );
        }

        return json_decode(
            $content,
            true,
            512,
            JSON_THROW_ON_ERROR
        );
    }
}
