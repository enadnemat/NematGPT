<?php

use App\Models\User;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

test('personal keys are scoped to one account and removing one restores the server key', function () {
    config(['chat.providers.OpenRouter.key' => 'test-server-key']);
    Http::preventStrayRequests();
    Http::fake(['https://openrouter.ai/api/v1/key' => Http::response()]);
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $url = '/settings/keys/OpenRouter';

    $this->actingAs($owner)->post($url, ['api_key' => 'test-personal-key'])
        ->assertRedirect('/settings/keys')->assertSessionHasNoErrors();
    $this->get('/settings/keys')->assertOk()->assertSee('Personal key saved')
        ->assertDontSee('test-personal-key')->assertDontSee('test-server-key');
    $this->post($url, ['action' => 'check'])->assertRedirect('/settings/keys');
    $this->actingAs($other)->post($url, ['action' => 'check'])->assertRedirect('/settings/keys');
    $this->actingAs($owner)->delete($url)->assertRedirect('/settings/keys');
    $this->post($url, ['action' => 'check'])->assertRedirect('/settings/keys');

    Http::assertSentInOrder([
        fn (Request $request) => $request->hasHeader('Authorization', 'Bearer test-personal-key'),
        fn (Request $request) => $request->hasHeader('Authorization', 'Bearer test-server-key'),
        fn (Request $request) => $request->hasHeader('Authorization', 'Bearer test-server-key'),
    ]);
    $this->assertDatabaseCount('provider_keys', 0);
});

test('invalid keys are never flashed to the session', function () {
    $this->actingAs(User::factory()->create())
        ->post('/settings/keys/Groq', ['api_key' => 'too-short'])
        ->assertSessionHasErrors('api_key')
        ->assertSessionMissing('_old_input.api_key');
    $this->assertDatabaseCount('provider_keys', 0);
});
