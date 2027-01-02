<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $chat?->title ?? 'New chat' }} · NematGPT 2.0</title>
<style>@include('chatgpt.styles')</style>
</head>
<body>
<script>document.body.classList.toggle('dark',localStorage.theme==='dark')</script>
@php
$icons=['panel'=>'M3 4h18v16H3z M9 4v16','plus'=>'M5 12h14M12 5v14','search'=>'M17 10a7 7 0 1 1-14 0 7 7 0 1 1 14 0M15 15l6 6','moon'=>'M20 15A9 9 0 0 1 9 3a9 9 0 1 0 11 12Z','send'=>'M12 20V4M5 11l7-7 7 7','write'=>'M4 20l4-1L21 6l-3-3L5 16zM15 6l3 3','code'=>'M7 7l-5 5 5 5M17 7l5 5-5 5M14 4l-4 16','idea'=>'M9 21h6M9 17c0-4-4-4-4-9a7 7 0 0 1 14 0c0 5-4 5-4 9z','copy'=>'M8 8h12v13H8zM15 5V3H4v13h1','chat'=>'M3 4h18v13H9l-6 4z'];
$icon=fn($name)=>new Illuminate\Support\HtmlString('<svg aria-hidden="true" viewBox="0 0 24 24"><path d="'.$icons[$name].'"/></svg>');
@endphp
<aside>
<div class="brand"><span class="logo">N</span>NematGPT 2.0<button aria-label="Toggle sidebar" class="toggle">{{ $icon('panel') }}</button></div>
<a class="new" href="/dashboard">{{ $icon('plus') }} New chat</a>
<label>{{ $icon('search') }}<input id="search" placeholder="Search chats" aria-label="Search titles"></label>
<nav>
@foreach([0=>'Recent',1=>'Archived'] as $archive=>$heading)
<h4>{{ $heading }}</h4>
<div id="{{ strtolower($heading) }}">
@foreach($chats->where('archived',$archive) as $item)
<a class="thread {{ $chat?->id === $item->id ? 'active':'' }}" data-pinned="{{ (int)$item->pinned }}" href="{{ route('dashboard',$item->id) }}">{{ $icon('chat') }}<span>{{ $item->title }}</span>{{ $item->pinned?'★':'' }}</a>
@endforeach
<small>No {{ strtolower($heading) }} chats</small>
</div>
@endforeach
</nav>
<a href="/settings/keys">API keys ↗</a>
@if(auth()->user()->is_admin)<a href="/admin">Administration ↗</a>@endif
<div class="account"><b>{{ mb_strtoupper(mb_substr(auth()->user()->name,0,1)) }}</b><span>{{ auth()->user()->name }}</span><form method="post" action="/logout">@csrf<button>Sign out</button></form></div>
</aside>
<button class="veil toggle" aria-label="Close sidebar"></button>
<main>
<header><button class="toggle open" aria-label="Show sidebar">{{ $icon('panel') }}</button>
<strong>{{ $chat?->title ?? 'New chat' }}</strong>
<a href="/settings/keys" style="margin-left:auto;font-size:13px;white-space:nowrap">API keys</a>
<button id="theme" style="margin-left:0" title="Switch theme" aria-label="Switch theme">{{ $icon('moon') }}</button>
<details id="options" @if(!$chat) hidden @endif><summary aria-label="Conversation options">•••</summary><section>
<form method="post" action="{{ $chat ? route('chat.update',$chat->id) : '' }}">@csrf @method('PATCH')
<button type="button" id="rename">Rename</button>
<button name="pinned" value="{{ (int)!$chat?->pinned }}">{{ $chat?->pinned?'Unpin':'Pin' }}</button>
<button name="archived" value="{{ (int)!$chat?->archived }}">{{ $chat?->archived?'Restore':'Archive' }}</button>
</form>
<a href="{{ $chat ? route('chat.export',$chat->id) : '#' }}">Export text</a>
<form method="post" action="{{ $chat ? route('chat.delete',$chat->id) : '' }}" onsubmit="return confirm('Delete this conversation and all its messages?')">@csrf @method('DELETE')<button style="color:#df5959">Delete</button></form>
</section></details>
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
@include('chatgpt.composer')
</footer>
</main>
<template id="new-thread"><a class="thread active" data-pinned="0">{{ $icon('chat') }}<span></span></a></template>
<template id="new-message"><article><b></b><div></div><button class="copy">{{ $icon('copy') }} Copy</button></article></template>
<script>
const $=s=>document.querySelector(s), all=s=>document.querySelectorAll(s);
all('.toggle').forEach(b=>b.onclick=()=>document.body.classList.toggle('flip'));
$('#theme').onclick=()=>localStorage.theme=document.body.classList.toggle('dark')?'dark':'light';
function filterThreads() {
 const query = $('#search').value.toLowerCase();
 all('.thread').forEach(a => a.hidden = !a.textContent.toLowerCase().includes(query));
}
$('#search').oninput=filterThreads;
if($('#rename')) $('#rename').onclick=e=>{
 const name=prompt('Conversation title',$('strong').textContent);
 if(!name?.trim())return;
 const input=document.createElement('input');input.name='title';input.value=name.trim().slice(0,100);
 e.target.form.append(input);e.target.form.submit();
};
$('#feed').onclick=async e=>{
 const b=e.target.closest('.copy');
 if(!b)return;
 await navigator.clipboard.writeText(b.previousElementSibling.textContent);
 b.textContent='Copied';
};
const box=$('textarea'),form=$('#composer');
if(form){
box.oninput=()=>{box.style.height='auto';box.style.height=box.scrollHeight+'px'};
box.oninput();
all('.card').forEach(b=>b.onclick=()=>{box.value=b.querySelector('span').textContent;box.oninput();box.focus()});
box.onkeydown=e=>{if(e.key==='Enter'&&!e.shiftKey&&!e.isComposing){e.preventDefault();form.requestSubmit()}};
@include('chatgpt.controls', ['active'=>$chat?->provider ?? config('chat.default')])
@include('chatgpt.stream')
}
$('#feed').scrollTop=$('#feed').scrollHeight;
</script></body></html>
