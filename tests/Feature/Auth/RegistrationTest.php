<?php

use App\Models\User;
use App\Providers\RouteServiceProvider;

test('registration screen can be rendered', function () {
    $response = $this->get('/register');

    $response->assertStatus(200);
});

test('only the first account in desktop mode is automatically an administrator', function (bool $desktop, bool $existingUser, bool $admin) {
    config(['chat.desktop' => $desktop]);
    if ($existingUser) {
        User::factory()->create();
    }

    $response = $this->post('/register', [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect(RouteServiceProvider::HOME);
    expect((bool) auth()->user()->refresh()->is_admin)->toBe($admin);
})->with([
    'web registration' => [false, false, false],
    'first desktop account' => [true, false, true],
    'subsequent desktop account' => [true, true, false],
]);
