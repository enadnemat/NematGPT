<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

/*
|--------------------------------------------------------------------------
| Console Routes
|--------------------------------------------------------------------------
|
| This file is where you may define all of your Closure based console
| commands. Each Closure is bound to a command instance allowing a
| simple approach to interacting with each command's IO methods.
|
*/

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('nemat:admin {id}', function () {
    $user = \App\Models\User::findOrFail($this->argument('id'));
    $user->is_admin = true;
    $user->chat_enabled = true;
    $user->save();
    $this->info('Administrator enabled.');
});
