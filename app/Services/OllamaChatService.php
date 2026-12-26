<?php

namespace App\Services;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

class OllamaChatService
{
    public function openStream(array $messages): Response
    {
        $baseUrl = rtrim((string) config('services.ollama.base_url'), '/');

        return Http::timeout((int) config('services.ollama.timeout', 240))
            ->withOptions(['stream' => true])
            ->post($baseUrl.'/api/chat', [
                'model' => config('services.ollama.model'),
                'messages' => $messages,
                'stream' => true,
            ]);
    }
}
