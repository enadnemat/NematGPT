<!doctype html><html lang="en"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Administration · NematGPT 2.0</title>
<style>@include('chatgpt.styles')
body{display:block;height:auto;background:var(--side)}.report{max-width:960px;margin:auto;padding:24px}
.panel{background:var(--bg);border:1px solid var(--line);border-radius:18px;padding:20px;overflow:auto;margin:14px 0}
table{width:100%;text-align:left;border-collapse:collapse}th,td{padding:10px;border-bottom:1px solid var(--line)}th{color:var(--sub);font-size:13px}
h2{font-size:18px;margin:0 0 12px}.row{display:flex;flex-wrap:wrap;gap:12px;align-items:center}.row b{color:var(--accent);font-size:22px}
</style></head><body>
<script>document.body.classList.toggle('dark',localStorage.theme==='dark')</script>
<div class="report"><a href="/dashboard">← NematGPT 2.0</a>
<h1>Administration</h1>
<small>Last 30 days · One request per send, including failures. Token totals include reported usage only.</small>
<div class="panel row"><b>{{ $providers->sum('requests') }}</b> Requests <b>{{ $providers->sum('replies') }}</b> Replies <b>{{ $uploads }}</b> Files <b>{{ $users->total() }}</b> Accounts</div>
<div class="panel"><h2>Model activity</h2>
<table><thead><tr><th>Provider</th><th>Model</th><th>Requests</th><th>Failures</th><th>Tokens</th><th>Avg. time</th></tr></thead>
@forelse($providers as $p)
<tr><td>{{ $p->provider }}</td><td>{{ $p->model }}</td><td>{{ $p->requests }}</td><td>{{ $p->requests-$p->replies }}</td><td>{{ $p->tokens ?? '—' }}</td><td>{{ round($p->latency/1000,2) }} s</td></tr>
@empty<tr><td colspan="6">Activity will appear after the first request.</td></tr>@endforelse
</table></div>
<div class="panel row"><h2>Tool usage</h2>@foreach($tools as $t)<span>{{ $t->tool }} · {{ $t->total }}</span>@endforeach</div>
<div class="panel"><h2>Chat access</h2>
<table>@foreach($users as $u)
<tr><td>#{{ $u->id }}</td><td>{{ $u->name }}</td><td>{{ $u->is_admin?'Administrator':($u->chat_enabled?'Active':'Paused') }}</td>
<td>@unless($u->is_admin)<form action="/admin/{{ $u->id }}" method="post">@csrf @method('PATCH')
<button class="new" name="chat_enabled" value="{{ (int)!$u->chat_enabled }}">{{ $u->chat_enabled?'Pause chat':'Enable chat' }}</button></form>@endunless</td></tr>
@endforeach</table>
<div class="row">@if($users->previousPageUrl())<a href="{{ $users->previousPageUrl() }}">Previous</a>@endif
@if($users->nextPageUrl())<a href="{{ $users->nextPageUrl() }}">Next</a>@endif</div>
</div></div></body></html>
