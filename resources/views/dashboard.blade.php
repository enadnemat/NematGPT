<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $chat?->title ?? 'New chat' }} · NematGPT</title>
<style>@include('chatgpt.styles')</style>
</head>
<body>
<script>document.body.classList.toggle('dark',localStorage.theme==='dark')</script>
@php
$icons=['panel'=>'M3 4h18v16H3z M9 4v16','plus'=>'M5 12h14M12 5v14','search'=>'M17 10a7 7 0 1 1-14 0 7 7 0 1 1 14 0M15 15l6 6','moon'=>'M20 15A9 9 0 0 1 9 3a9 9 0 1 0 11 12Z','send'=>'M12 20V4M5 11l7-7 7 7','write'=>'M4 20l4-1L21 6l-3-3L5 16zM15 6l3 3','code'=>'M7 7l-5 5 5 5M17 7l5 5-5 5M14 4l-4 16','idea'=>'M9 21h6M9 17c0-4-4-4-4-9a7 7 0 0 1 14 0c0 5-4 5-4 9z','copy'=>'M8 8h12v13H8zM15 5V3H4v13h1','chat'=>'M3 4h18v13H9l-6 4z'];
$icon=fn($name)=>new Illuminate\Support\HtmlString('<svg aria-hidden="true" viewBox="0 0 24 24"><path d="'.$icons[$name].'"/></svg>');
@endphp
<aside>
<div class="brand"><span class="logo">N</span>NematGPT<button aria-label="Toggle sidebar" class="toggle">{{ $icon('panel') }}</button></div>
<a class="new" href="/dashboard">{{ $icon('plus') }} New chat</a>
<label>{{ $icon('search') }}<input id="search" placeholder="Search chats" aria-label="Search titles"></label>
<nav>
@foreach([0=>'Recent',1=>'Archived'] as $archive=>$heading)
<h4>{{ $heading }}</h4>
@forelse($chats->where('archived',$archive) as $item)
<a class="thread {{ $chat?->id === $item->id ? 'active':'' }}" href="{{ route('dashboard',$item->id) }}">{{ $icon('chat') }}<span>{{ $item->title }}</span>{{ $item->pinned?'★':'' }}</a>
@empty
<small>No {{ strtolower($heading) }} chats</small>
@endforelse
@endforeach
</nav>
<div class="account"><b>{{ mb_strtoupper(mb_substr(auth()->user()->name,0,1)) }}</b><span>{{ auth()->user()->name }}</span><form method="post" action="/logout">@csrf<button>Sign out</button></form></div>
</aside>
<button class="veil toggle" aria-label="Close sidebar"></button>
<main>
<header><button class="toggle open" aria-label="Show sidebar">{{ $icon('panel') }}</button>
<strong>{{ $chat?->title ?? 'New chat' }}</strong>
<button id="theme" title="Switch theme" aria-label="Switch theme">{{ $icon('moon') }}</button>
@if($chat)
<details><summary aria-label="Conversation options">•••</summary><section>
<form method="post" action="{{ route('chat.update',$chat->id) }}">@csrf @method('PATCH')
<button type="button" id="rename">Rename</button>
<button name="pinned" value="{{ (int)!$chat->pinned }}">{{ $chat->pinned?'Unpin':'Pin' }}</button>
<button name="archived" value="{{ (int)!$chat->archived }}">{{ $chat->archived?'Restore':'Archive' }}</button>
</form>
<a href="{{ route('chat.export',$chat->id) }}">Export text</a>
<form method="post" action="{{ route('chat.delete',$chat->id) }}" onsubmit="return confirm('Delete this conversation and all its messages?')">@csrf @method('DELETE')<button style="color:#df5959">Delete</button></form>
</section></details>
@endif
</header>
<div id="feed"><div class="wrap">
@if(!$chat)
<div class="intro">
<div class="mark"><i></i><i></i><i></i><i></i><i></i></div>
<h1>What can I help with?</h1>
<div class="cards">
@foreach(['write'=>['Write','Draft a friendly follow-up email'], 'idea'=>['Brainstorm','Suggest ideas for a side project'], 'code'=>['Code','Explain how a REST API works']] as $name=>[$title,$text])
<button class="card">{{ $icon($name) }}<b>{{ $title }}</b><span>{{ $text }}</span></button>
@endforeach
</div></div>
@endif
@foreach($messages as $message)
<article class="{{ $message->role }}"><b>{{ $message->role==='user'?'You':'NematGPT' }}</b><div>{{ $message->content }}</div><button class="copy">{{ $icon('copy') }} Copy</button></article>
@endforeach
</div></div>
<footer class="wrap">
<div role="alert">{{ $errors->first() ?: (blank(config('chat.key'))?'Replies are off. Set OPENROUTER_API_KEY or OPENAI_API_KEY in the server environment to enable chat.':'') }}</div>
<form id="composer" method="post" action="{{ route('chatgpt.ask') }}">@csrf
<input type="hidden" name="chat_id" value="{{ $chat?->id }}">
<textarea name="prompt" rows="1" placeholder="Message NematGPT" maxlength="12000" required aria-label="Message">{{ old('prompt') }}</textarea>
<div class="bar"><small>{{ config('chat.provider') }} · {{ config('chat.model') }}</small><small id="status" role="status"></small><button aria-label="Send message">{{ $icon('send') }}</button></div>
</form>
<center>Enter to send · Shift + Enter for a new line</center>
</footer>
</main>
<script>
const $=s=>document.querySelector(s), all=s=>document.querySelectorAll(s);
all('.toggle').forEach(b=>b.onclick=()=>document.body.classList.toggle('flip'));
$('#theme').onclick=()=>localStorage.theme=document.body.classList.toggle('dark')?'dark':'light';
$('#search').oninput=e=>all('.thread').forEach(a=>a.hidden=!a.textContent.toLowerCase().includes(e.target.value.toLowerCase()));
if($('#rename')) $('#rename').onclick=e=>{
 const name=prompt('Conversation title',$('strong').textContent);
 if(!name?.trim())return;
 const input=document.createElement('input');input.name='title';input.value=name.trim().slice(0,100);
 e.target.form.append(input);e.target.form.submit();
};
all('.copy').forEach(b=>b.onclick=async()=>{await navigator.clipboard.writeText(b.previousElementSibling.textContent);b.textContent='Copied'});
const box=$('textarea'),form=$('#composer');
box.oninput=()=>{box.style.height='auto';box.style.height=box.scrollHeight+'px'};
box.oninput();
all('.card').forEach(b=>b.onclick=()=>{box.value=b.querySelector('span').textContent;box.oninput();box.focus()});
box.onkeydown=e=>{if(e.key==='Enter'&&!e.shiftKey&&!e.isComposing){e.preventDefault();form.requestSubmit()}};
form.onsubmit=e=>{
 if(!box.value.trim()||box.readOnly)return e.preventDefault();
 box.readOnly=true;form.querySelector('button').disabled=true;$('#status').textContent='Waiting for a reply…';
};
$('#feed').scrollTop=$('#feed').scrollHeight;
</script></body></html>
