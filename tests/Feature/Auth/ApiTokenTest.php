<?php

use App\Models\User;

test('a Sanctum token authenticates the API user', function () {
    $user = User::factory()->create();
    $token = $user->createToken('test')->plainTextToken;

    $this->getJson('/api/user')->assertUnauthorized();
    $this->withToken($token)->getJson('/api/user')->assertOk()->assertJsonPath('id', $user->id);
});
