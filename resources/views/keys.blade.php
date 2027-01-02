<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>API keys · NematGPT 2.0</title>
<style>@include('chatgpt.styles')
body{display:block;background:var(--side);height:auto}.wrap{padding:24px 0}
section.key{position:static;width:auto;padding:20px;margin:14px 0;box-shadow:none}
.key h2{font-size:18px;margin:0 auto 0 0}.key button{width:auto;font-size:14px}
.key input{border:1px solid var(--line);padding:10px;border-radius:9px;flex:1;min-width:140px}
.key input:focus{outline:2px solid var(--accent)}.row{display:flex;gap:8px;align-items:center;flex-wrap:wrap}
.key a{font-size:14px;color:var(--accent);padding-left:0}.notice{background:var(--tint);padding:14px;border-radius:12px}
p{color:var(--sub)}h1{margin-bottom:8px}.key .row+form{margin:14px 0 4px}
</style></head><body>
<script>document.body.classList.toggle('dark',localStorage.theme==='dark')</script>
<div class="wrap">
<a href="/dashboard">← New chat</a>
<h1>API keys</h1>
<p>Personal keys are encrypted on this computer and take priority over server keys for your account. Removing a key here does not revoke it with the provider.</p>
@if(session('notice') || $errors->any())<div role="status" class="notice">{{ session('notice') ?: $errors->first() }}</div>@endif
@foreach(config('chat.providers') as $name=>$settings)
@continue(!isset($settings['portal']))
@php($personal = in_array($name,$saved,true))
<section class="key">
<div class="row"><h2>{{ $name }}</h2><small>{{ $personal?'Personal key saved':(filled($settings['key'])?'Server key active':'No key configured') }}</small></div>
<form class="row" action="/settings/keys/{{ $name }}" method="post" autocomplete="off">@csrf
<input type="password" name="api_key" autocomplete="new-password" aria-label="{{ $name }} API key" placeholder="Paste {{ $name }} API key" minlength="12" maxlength="2048" required>
<button class="new">{{ $personal?'Replace key':'Save key' }}</button>
</form>
<div class="row">
<a href="{{ $settings['portal'] }}" target="_blank" rel="noopener noreferrer">Get a key ↗</a>
@if($personal || filled($settings['key']))
<form action="/settings/keys/{{ $name }}" method="post">@csrf<button name="action" value="check">Test connection</button></form>
@endif
@if($personal)
<form action="/settings/keys/{{ $name }}" method="post" onsubmit="return confirm('Remove this personal key?')">@csrf @method('DELETE')<button>Remove</button></form>
@endif
</div></section>
@endforeach
<p>Ollama runs on your computer without an API key. Choose it in a new chat.</p>
</div></body></html>
