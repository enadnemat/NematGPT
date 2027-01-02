<?php

namespace App\Http\Controllers;

use App\Services\ProviderKeys;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Http\Client\ConnectionException;

class KeyController extends Controller
{
    public function index(ProviderKeys $keys)
    {
        return response()->view('keys', ['saved' => $keys->available()])
            ->header('Cache-Control', 'private, no-store');
    }

    public function change(Request $request, string $provider, ProviderKeys $keys)
    {
        $settings = config('chat.providers')[$provider] ?? null;
        abort_unless($settings && isset($settings['portal']), 404);
        if ($request->isMethod('delete')) {
            $keys->remove($provider);
            return redirect('/settings/keys')->with('notice', "$provider personal key removed. Server settings apply again.");
        }
        if ($request->input('action') === 'check') {
            $key = $keys->get($provider);
            abort_unless(filled($key), 422);
            $url = $provider === 'OpenRouter' ? 'https://openrouter.ai/api/v1/key'
                : str_replace('/chat/completions', '/models', $settings['endpoint']);
            try {
                $result = Http::withoutRedirecting()->withToken($key)->timeout(10)->get($url);
                $status = $result->successful() ? 'Connection succeeded. Model access and credits may vary.'
                    : (in_array($result->status(), [401,403]) ? 'Access denied. Check the key and its permissions.' : 'Could not verify access right now.');
            } catch (ConnectionException $e) {
                $status = 'Connection failed. Check your network.';
            }
            return redirect('/settings/keys')->with('notice', "$provider · $status");
        }
        $request->validate(['api_key' => ['required','string','min:12','max:2048','regex:/^[!-~]+$/D']]);
        $keys->save($provider, $request->input('api_key'));
        return redirect('/settings/keys')->with('notice', "$provider key saved. Choose Test connection to verify it.");
    }
}
