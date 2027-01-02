<?php

use App\Models\Conversation;
use App\Models\User;
use App\Services\ProviderKeys;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;

beforeEach(function () {
    Http::preventStrayRequests();
    config(['chat.default' => 'Ollama', 'chat.providers.OpenAI.key' => 'server-key']);
    $this->actingAs(User::factory()->create()->refresh());
});

function chatEvents(TestResponse $response): array
{
    $response->assertOk()->assertStreamed()
        ->assertHeader('Content-Type', 'application/x-ndjson')
        ->assertHeader('X-Accel-Buffering', 'no');

    return array_map(fn ($line) => json_decode($line, true, flags: JSON_THROW_ON_ERROR),
        explode("\n", trim($response->streamedContent())));
}

test('streamed replies emit ordered text, persist once, and retain history and token usage', function () {
    $endpoint = 'https://api.openai.com/v1/chat/completions';
    $stream = <<<'SSE'
: keep-alive

data: {"choices":[{"delta":{"role":"assistant"}}]}

data: {"choices":[{"delta":{"content":"Hello "}}]}

data: {"choices":[{"delta":{"content":"🌱\n<script>"}}]}

data: {"choices":[{"delta":{},"finish_reason":"stop"}]}

data: {"choices":[],"usage":{"total_tokens":41}}

data: [DONE]

SSE;
    Http::fakeSequence($endpoint)
        ->push(str_replace("\n", "\r\n", $stream), 200, ['Content-Type' => 'text/event-stream'])
        ->push("data: {\"choices\":[{\"delta\":{\"content\":\"OK\"},\"finish_reason\":\"stop\"}]}\n\n", 200, ['Content-Type' => 'text/event-stream']);

    $events = chatEvents($this->postJson('/chatgpt/ask', [
        'prompt' => 'Say hello', 'stream' => true, 'provider' => 'OpenAI', 'model' => 'test-model',
    ]));

    $chat = Conversation::sole();
    $answer = "Hello 🌱\n<script>";
    expect(array_column($events, 'type'))->toBe(['start', 'delta', 'delta', 'done'])
        ->and(array_column($events, 'text'))->toBe(['Hello ', "🌱\n<script>"])
        ->and($events[3]['url'])->toBe("/dashboard/{$chat->id}")
        ->and($events[3]['chat']['title'])->toBe('Say hello')
        ->and($chat->messages()->orderBy('id')->pluck('content')->all())->toBe(['Say hello', $answer]);
    $this->assertDatabaseHas('chat_events', ['success' => true, 'tokens' => 41]);
    $this->get($events[3]['url'])->assertSee($answer);

    $chat->update(['archived' => true]);
    $next = chatEvents($this->postJson('/chatgpt/ask', [
        'prompt' => 'Again', 'chat_id' => $chat->id, 'stream' => true,
    ]));
    expect($next[2]['chat']['id'])->toBe($chat->id)
        ->and((bool) $chat->refresh()->archived)->toBeFalse();
    Http::assertSent(fn (Request $request) => $request['stream'] === true
        && $request['stream_options']['include_usage'] && $request['model'] === 'test-model'
        && $request->hasHeader('Authorization', 'Bearer server-key')
        && $request['messages'] === [
            ['role' => 'user', 'content' => 'Say hello'],
            ['role' => 'assistant', 'content' => $answer],
            ['role' => 'user', 'content' => 'Again'],
        ]);
    $this->assertDatabaseCount('messages', 4);
    $this->assertDatabaseCount('chat_events', 2);
});

test('an interrupted stream never saves a partial turn or retries the prompt', function (string $ending) {
    $partial = 'data: {"choices":[{"delta":{"content":"So far"}}]}';
    Http::fake(['*' => Http::response($partial."\n\n".$ending, 200, ['Content-Type' => 'text/event-stream'])]);
    $events = chatEvents($this->postJson('/chatgpt/ask', ['prompt' => 'Help', 'stream' => true]));

    expect(array_column($events, 'type'))->toBe(['start', 'delta', 'error'])
        ->and($events[2]['message'])->not->toContain('internal details');
    Http::assertSentCount(1);
    $this->assertDatabaseCount('messages', 0);
    $this->assertDatabaseCount('conversations', 0);
    $this->assertDatabaseHas('chat_events', ['success' => false]);
})->with([
    'early EOF' => '',
    'malformed data' => 'data: {',
    'provider error' => 'data: {"error":{"message":"internal details"}}'."\n\ndata: [DONE]\n\n",
]);

test('uploads work when the provider returns one JSON completion instead of a stream', function () {
    Http::fake(['*' => Http::response(['choices' => [['message' => ['content' => 'Summary']]]])]);
    $events = chatEvents($this->withHeader('Accept', 'application/json')->post('/chatgpt/ask', [
        'stream' => '1', 'tool' => 'Summarize',
        'attachment' => UploadedFile::fake()->createWithContent('notes.txt', 'Project details'),
    ]));

    expect($events[0]['prompt'])->toContain('Project details')
        ->and($events[1])->toBe(['type' => 'delta', 'text' => 'Summary'])
        ->and($events[2]['chat']['provider'])->toBe('Ollama');
    $this->assertDatabaseHas('chat_events', ['success' => true, 'uploaded' => true, 'tool' => 'Summarize']);
});

test('streaming enforces validation and ownership before calling a provider', function () {
    Http::fake();
    $other = Conversation::create(['user_id' => User::factory()->create()->id, 'title' => 'Private']);
    $this->postJson('/chatgpt/ask', ['stream' => true])->assertUnprocessable();
    $this->postJson('/chatgpt/ask', ['stream' => true, 'prompt' => 'Hi', 'chat_id' => $other->id])->assertNotFound();
    auth()->user()->chat_enabled = false;
    $this->postJson('/chatgpt/ask', ['stream' => true, 'prompt' => 'Hi'])->assertForbidden();
    Http::assertNothingSent();
});

test('cloud streams use the selected provider and personal key without exposing it', function (string $provider) {
    $endpoint = config("chat.providers.$provider.endpoint");
    config(["chat.providers.$provider.key" => 'server-key']);
    app(ProviderKeys::class)->save($provider, 'personal-test-key');
    $chunk = '{"choices":[{"delta":{"content":"Hello"}}]}';
    Http::fake([$endpoint => Http::response("data: $chunk\n\ndata: [DONE]\n\n", 200, ['Content-Type' => 'text/event-stream'])]);

    $events = chatEvents($this->postJson('/chatgpt/ask', ['stream' => true, 'provider' => $provider, 'prompt' => 'Hi']));
    expect(array_column($events, 'type'))->toBe(['start', 'delta', 'done'])
        ->and(json_encode($events))->not->toContain('personal-test-key', 'server-key');
    Http::assertSent(fn (Request $request) => $request->url() === $endpoint
        && $request['stream'] === true && $request->hasHeader('Authorization', 'Bearer personal-test-key'));
})->with(['OpenRouter', 'OpenAI', 'Gemini', 'Groq']);

test('provider failures are shown safely without saving a new chat', function () {
    Http::fake(['*' => Http::response(['message' => 'internal details'], 429)]);
    $events = chatEvents($this->postJson('/chatgpt/ask', ['stream' => true, 'prompt' => 'Hello']));
    expect(array_column($events, 'type'))->toBe(['start', 'error'])
        ->and($events[1]['message'])->toContain('Usage limit')->not->toContain('internal details');
    $this->assertDatabaseCount('conversations', 0);
});
