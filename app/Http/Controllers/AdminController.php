<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminController extends Controller
{
    public function index()
    {
        abort_unless(auth()->user()->is_admin, 403);
        $events = DB::table('chat_events')->where('created_at', '>=', now()->subDays(30));
        return view('admin', [
            'users' => DB::table('users')->select('id','name','chat_enabled','is_admin')->orderBy('id')->paginate(25),
            'providers' => (clone $events)->selectRaw('provider, model, count(*) as requests, sum(case when success = 1 then 1 else 0 end) as replies, sum(tokens) as tokens, avg(duration_ms) as latency')->groupBy('provider','model')->get(),
            'tools' => (clone $events)->selectRaw('tool, count(*) as total')->groupBy('tool')->orderByDesc('total')->get(),
            'uploads' => (clone $events)->where('uploaded', true)->count(),
        ]);
    }

    public function access(Request $request, int $id)
    {
        abort_unless(auth()->user()->is_admin, 403);
        $data = $request->validate(['chat_enabled'=>'required|boolean']);
        DB::table('users')->where('id', $id)->where('is_admin', false)->update($data);
        return back();
    }
}
