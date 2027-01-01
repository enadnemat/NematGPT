<?php

namespace App\Services;

use App\Models\Conversation;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

class ChatService
{
    public function reply(?Conversation $chat, string $prompt): string
    {
        $token = config('chat.key');
        if (blank($token)) {
            throw ValidationException::withMessages(['prompt' => 'Set OPENROUTER_API_KEY or OPENAI_API_KEY in the server environment to enable replies.']);
        }

        $history = [];
        $remaining = 32000;
        foreach ($chat?->messages()->latest('id')->limit(20)->get() ?? [] as $message) {
            $remaining -= mb_strlen($message->content);
            if ($remaining < 0) break;
            $history[] = $message->only('role', 'content');
        }
        $messages = array_reverse($history);
        if (($messages[0]['role'] ?? null) === 'assistant') array_shift($messages);
        $messages[] = ['role' => 'user', 'content' => $prompt];

        try {
            $client = Http::withToken($token)->withoutRedirecting()->acceptJson()->connectTimeout(8)->timeout(40);
            for ($attempt = 0; $attempt < 2; $attempt++) {
                $response = $client->post(config('chat.endpoint'), [
                    'model' => config('chat.model'), 'messages' => $messages,
                ]);
                if (!$response->serverError() || $attempt === 1) break;
                usleep(400000);
            }
        } catch (ConnectionException $e) {
            throw ValidationException::withMessages(['prompt' => 'Could not reach the chat provider. Check your connection and retry.']);
        }

        $answer = $response->json('choices.0.message.content');
        if ($response->successful() && is_string($answer) && filled($answer)) return $answer;

        throw ValidationException::withMessages(['prompt' => match ($response->status()) {
            401 => 'The chat provider rejected the API key.',
            403, 404 => 'Check your access to the model selected for this provider.',
            429 => 'Provider usage limit reached. Check your quota or try again later.',
            default => 'The chat provider could not answer. Please try again.',
        }]);
    }
}
