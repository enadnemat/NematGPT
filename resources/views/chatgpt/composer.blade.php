@php
$providers = config('chat.providers');
$savedKeys = app(\App\Services\ProviderKeys::class)->available();
$active = $chat?->provider ?? old('provider',$savedKeys[0] ?? config('chat.default'));
if (!isset($providers[$active])) $active = config('chat.default');
@endphp
<div id="chat-error" role="alert">{{ $errors->first() }}</div>
@if(auth()->user()->chat_enabled)
<form id="composer" enctype="multipart/form-data" method="post" action="{{ route('chatgpt.ask') }}">@csrf
<input type="hidden" name="chat_id" value="{{ $chat?->id }}">
<textarea name="prompt" rows="1" placeholder="Message NematGPT" maxlength="12000" aria-label="Message">{{ old('prompt') }}</textarea>
<div class="bar">
<label title="Attach text, Markdown, CSV, JSON or log" class="attach">{{ $icon('plus') }}<input type="file" name="attachment" accept=".txt,.md,.csv,.json,.log" aria-label="Attach a file"></label>
<select name="tool" aria-label="AI tool">@foreach(config('chat.tools') as $tool=>$description)<option @selected(old('tool')===$tool)>{{ $tool }}</option>@endforeach</select>
<small id="current-model" @if(!$chat?->provider) hidden @endif>{{ $active }} · {{ $chat?->model }}</small>
@if(!$chat?->provider)
<select name="provider" aria-label="Provider">@foreach($providers as $name=>$settings)
<option data-model="{{ $settings['model'] }}" data-ready="{{ (int)($name==='Ollama'||in_array($name,$savedKeys,true)||filled($settings['key']??null)) }}" @selected($active===$name)>{{ $name }}</option>
@endforeach</select>
<select id="picker" aria-label="Choose a model" style="flex:1;min-width:112px;max-width:100%"></select>
<input name="model" aria-label="Custom model ID" placeholder="Model ID" maxlength="120" value="{{ old('model',$providers[$active]['model']) }}">
<script type="application/json" id="catalog">{!! json_encode(collect($providers)->map(fn($p)=>$p['models']??[]), JSON_HEX_TAG) !!}</script>
@endif
<button type="submit" aria-label="Send message">{{ $icon('send') }}</button>
</div>
<small id="status" role="status"></small>
</form>
<div class="hint" id="hint"></div>
<div class="hint" id="filename"></div>
@else
<p>Chat access is paused. Contact your administrator.</p>
@endif
