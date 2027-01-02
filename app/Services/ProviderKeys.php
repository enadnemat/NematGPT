<?php

namespace App\Services;

use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

class ProviderKeys
{
    private function mine()
    {
        return DB::table('provider_keys')->where('user_id', auth()->id());
    }

    public function available(): array
    {
        return $this->mine()->orderByDesc('updated_at')->pluck('provider')->all();
    }

    public function get(string $provider): ?string
    {
        $secret = $this->mine()->where('provider', $provider)->value('secret');
        return $secret ? Crypt::decryptString($secret) : (config('chat.providers')[$provider]['key'] ?? null);
    }

    public function save(string $provider, string $key): void
    {
        DB::table('provider_keys')->updateOrInsert(
            ['user_id' => auth()->id(), 'provider' => $provider],
            ['secret' => Crypt::encryptString($key), 'updated_at' => now()]
        );
    }

    public function remove(string $provider): void
    {
        $this->mine()->where('provider', $provider)->delete();
    }
}
