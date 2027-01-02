<?php

use App\Models\Conversation;
use App\Models\User;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    Http::preventStrayRequests();
    config(['chat.key' => 'test-key', 'chat.model' => 'test-model']);
});

test('a follow-up sends the saved conversation in order and restores an archived chat', function (string $endpoint) {
    config(['chat.endpoint' => $endpoint]);
    Http::fakeSequence($endpoint)
        ->push(['choices' => [['message' => ['content' => 'First answer']]]])
        ->push(['choices' => [['message' => ['content' => 'Second answer']]]]);

    $user = User::factory()->create();
    $this->actingAs($user)->post('/chatgpt/ask', ['prompt' => 'First question'])
        ->assertSessionHasNoErrors();

    $chat = Conversation::sole();
    expect($chat->user_id)->toBe($user->id);
    $this->patch("/chats/{$chat->id}", ['title' => 'My chat', 'archived' => true, 'pinned' => true])
        ->assertRedirect(route('dashboard', $chat));
    expect((bool) $chat->refresh()->archived)->toBeTrue();

    $this->post('/chatgpt/ask', ['chat_id' => $chat->id, 'prompt' => 'Follow-up'])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('dashboard', $chat));

    Http::assertSent(fn (Request $request) => $request->hasHeader('Authorization', 'Bearer test-key')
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
    'OpenRouter' => 'https://openrouter.ai/api/v1/chat/completions',
    'OpenAI' => 'https://api.openai.com/v1/chat/completions',
]);

test('a provider error preserves the prompt without saving a partial chat', function () {
    Http::fake(['*' => Http::response([], 429)]);
    $this->actingAs(User::factory()->create())->from('/dashboard')
        ->post('/chatgpt/ask', ['prompt' => 'Try later'])
        ->assertRedirect('/dashboard')
        ->assertSessionHasErrors('prompt')
        ->assertSessionHasInput('prompt', 'Try later');

    $this->assertDatabaseCount('conversations', 0);
    $this->assertDatabaseCount('messages', 0);
});

test('conversations are private across all chat routes', function () {
    Http::fake();
    $chat = Conversation::create(['user_id' => User::factory()->create()->id, 'title' => 'Private topic']);

    $this->get('/dashboard')->assertRedirect(route('login'));
    $this->actingAs(User::factory()->create())->get('/dashboard')->assertOk()->assertDontSee('Private topic');
    $this->get("/dashboard/{$chat->id}")->assertNotFound();
    $this->get("/chats/{$chat->id}/export")->assertNotFound();
    $this->post('/chatgpt/ask', ['chat_id' => $chat->id, 'prompt' => 'Hello'])->assertNotFound();
    $this->patch("/chats/{$chat->id}", ['title' => 'Changed'])->assertNotFound();
    $this->delete("/chats/{$chat->id}")->assertNotFound();
    Http::assertNothingSent();
    expect($chat->refresh()->title)->toBe('Private topic');
});

test('owners can export a conversation and delete it with its messages', function () {
    $user = User::factory()->create();
    $chat = Conversation::create(['user_id' => $user->id, 'title' => 'My chat']);
    $chat->messages()->create(['user_id' => $user->id, 'role' => 'user', 'content' => 'Hello']);

    $this->actingAs($user)->get("/chats/{$chat->id}/export")
        ->assertDownload("chat-{$chat->id}.txt")
        ->assertStreamedContent("My chat\n\nUser\nHello\n\n");
    $this->delete("/chats/{$chat->id}")->assertRedirect(route('dashboard'));
    $this->assertModelMissing($chat);
    $this->assertDatabaseCount('messages', 0);
});
