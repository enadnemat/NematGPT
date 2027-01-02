<?php

use App\Models\Conversation;
use App\Models\User;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    Http::preventStrayRequests();
    config(['chat.default' => 'Ollama']);
    // Load the same database defaults as a user retrieved by the session guard.
    $this->user = User::factory()->create()->refresh();
});

test('a follow-up uses the saved provider, model and history and restores an archived chat', function (string $provider, string $endpoint) {
    config(["chat.providers.$provider.key" => 'test-key']);
    Http::fakeSequence($endpoint)
        ->push(['choices' => [['message' => ['content' => 'First answer']]]])
        ->push(['choices' => [['message' => ['content' => 'Second answer']]]]);

    $this->actingAs($this->user)->post('/chatgpt/ask', [
        'prompt' => 'First question',
        'provider' => $provider,
        'model' => 'test-model',
    ])->assertRedirect()->assertSessionHasNoErrors();

    $chat = Conversation::sole();
    expect($chat->user_id)->toBe($this->user->id)
        ->and($chat->provider)->toBe($provider)
        ->and($chat->model)->toBe('test-model');
    $this->patch("/chats/{$chat->id}", ['title' => 'My chat', 'archived' => true, 'pinned' => true])
        ->assertRedirect(route('dashboard', $chat));
    expect((bool) $chat->refresh()->archived)->toBeTrue();

    $this->post('/chatgpt/ask', ['chat_id' => $chat->id, 'prompt' => 'Follow-up'])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('dashboard', $chat));

    Http::assertSentCount(2);
    Http::assertSent(fn (Request $request) => $request->url() === $endpoint
        && $request->hasHeader('Authorization', 'Bearer test-key')
        && $request['model'] === 'test-model'
        && $request['messages'] === [
            ['role' => 'user', 'content' => 'First question'],
            ['role' => 'assistant', 'content' => 'First answer'],
            ['role' => 'user', 'content' => 'Follow-up'],
        ]);
    expect((bool) $chat->refresh()->archived)->toBeFalse()
        ->and((bool) $chat->pinned)->toBeTrue();
    $this->get(route('dashboard', $chat))->assertOk()
        ->assertSeeInOrder(['My chat', 'First question', 'First answer', 'Follow-up', 'Second answer']);
})->with([
    ['OpenRouter', 'https://openrouter.ai/api/v1/chat/completions'],
    ['OpenAI', 'https://api.openai.com/v1/chat/completions'],
    ['Groq', 'https://api.groq.com/openai/v1/chat/completions'],
    ['Gemini', 'https://generativelanguage.googleapis.com/v1beta/openai/chat/completions'],
]);

test('a provider error preserves the prompt without saving a partial chat', function () {
    Http::fake(['*' => Http::response([], 429)]);
    $this->actingAs($this->user)->from('/dashboard')
        ->post('/chatgpt/ask', ['prompt' => 'Try later'])
        ->assertRedirect('/dashboard')
        ->assertSessionHasErrors(['prompt' => 'Usage limit reached. Check your quota or retry later.'])
        ->assertSessionHasInput('prompt', 'Try later');

    $this->assertDatabaseHas('chat_events', ['provider' => 'Ollama', 'success' => false]);
    $this->assertDatabaseCount('conversations', 0);
    $this->assertDatabaseCount('messages', 0);
});

test('conversations are private across all chat routes', function () {
    Http::fake();
    $chat = Conversation::create(['user_id' => User::factory()->create()->id, 'title' => 'Private topic']);

    $this->get('/dashboard')->assertRedirect(route('login'));
    $this->actingAs($this->user)->get('/dashboard')->assertOk()->assertDontSee('Private topic');
    $this->get("/dashboard/{$chat->id}")->assertNotFound();
    $this->get("/chats/{$chat->id}/export")->assertNotFound();
    $this->post('/chatgpt/ask', ['chat_id' => $chat->id, 'prompt' => 'Hello'])->assertNotFound();
    $this->patch("/chats/{$chat->id}", ['title' => 'Changed'])->assertNotFound();
    $this->delete("/chats/{$chat->id}")->assertNotFound();
    Http::assertNothingSent();
    expect($chat->refresh()->title)->toBe('Private topic');
});

test('owners can export a conversation and delete it with its messages', function () {
    $user = $this->user;
    $chat = Conversation::create(['user_id' => $user->id, 'title' => 'My chat']);
    $chat->messages()->create(['user_id' => $user->id, 'role' => 'user', 'content' => 'Hello']);

    $this->actingAs($user)->get("/chats/{$chat->id}/export")
        ->assertDownload("chat-{$chat->id}.txt")
        ->assertStreamedContent("My chat\n\nUser\nHello\n\n");
    $this->delete("/chats/{$chat->id}")->assertRedirect(route('dashboard'));
    $this->assertModelMissing($chat);
    $this->assertDatabaseCount('messages', 0);
});

test('a local file summary uses the selected Ollama model and records its usage', function () {
    Http::fake([
        'http://127.0.0.1:11434/api/tags' => Http::response(['models' => [['name' => 'local:latest']]]),
        'http://127.0.0.1:11434/v1/chat/completions' => Http::response([
            'choices' => [['message' => ['content' => 'Summary']]],
            'usage' => ['total_tokens' => 42],
        ]),
    ]);

    $this->actingAs($this->user)->getJson('/ollama/models')->assertExactJson(['local:latest']);
    $this->post('/chatgpt/ask', [
        'attachment' => UploadedFile::fake()->createWithContent('notes.md', 'Meeting notes'),
        'model' => 'local:latest',
        'tool' => 'Summarize',
    ])->assertRedirect()->assertSessionHasNoErrors();

    Http::assertSent(fn (Request $request) => $request->method() === 'POST'
        && ! $request->hasHeader('Authorization')
        && $request['model'] === 'local:latest'
        && $request['messages'][0]['role'] === 'system'
        && str_contains($request['messages'][1]['content'], 'Meeting notes'));
    $this->assertDatabaseHas('chat_events', [
        'user_id' => $this->user->id, 'provider' => 'Ollama', 'model' => 'local:latest',
        'tool' => 'Summarize', 'uploaded' => true, 'success' => true, 'tokens' => 42,
    ]);
});

test('invalid files are rejected before contacting a provider', function () {
    Http::fake();
    $this->actingAs($this->user)->post('/chatgpt/ask', [
        'attachment' => UploadedFile::fake()->createWithContent('notes.txt', "a\0b"),
    ])->assertSessionHasErrors('attachment');
    Http::assertNothingSent();
    $this->assertDatabaseCount('chat_events', 0);
});

test('only administrators can view usage and pause chat access', function () {
    Http::fake();
    $admin = User::factory()->create();
    $this->artisan('nemat:admin', ['id' => $admin->id])->assertSuccessful();
    $access = "/admin/{$this->user->id}";

    $this->actingAs($this->user)->get('/admin')->assertForbidden();
    $this->patch($access, ['chat_enabled' => false])->assertForbidden();
    $this->actingAs($admin->refresh())->get('/admin')->assertOk()->assertSee('Model activity');
    $this->patch($access, ['chat_enabled' => false])->assertRedirect();

    $this->actingAs($this->user->refresh())->get('/dashboard')->assertSee('Chat access is paused');
    $this->post('/chatgpt/ask', ['prompt' => 'Hello'])->assertForbidden();
    Http::assertNothingSent();
});
