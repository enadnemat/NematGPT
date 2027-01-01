<?php

namespace App\Http\Controllers;

use App\Models\Conversation;
use App\Services\ChatService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ChatGPTController extends Controller
{
    private function chats()
    {
        return Conversation::where('user_id', auth()->id());
    }

    public function index(?int $id = null)
    {
        $chat = $id ? $this->chats()->findOrFail($id) : null;
        return view('dashboard', [
            'chat' => $chat,
            'chats' => $this->chats()->orderByDesc('pinned')->latest('updated_at')->latest('id')->get(),
            'messages' => $chat?->messages()->orderBy('id')->get() ?? collect(),
        ]);
    }

    public function ask(Request $request, ChatService $service)
    {
        $input = $request->validate(['prompt' => 'required|string|max:12000', 'chat_id' => 'nullable|integer|min:1']);
        $chat = isset($input['chat_id']) ? $this->chats()->findOrFail($input['chat_id']) : null;
        $prompt = $input['prompt'];
        $answer = $service->reply($chat, $prompt);

        $saved = DB::transaction(function () use ($chat, $prompt, $answer) {
            $current = $chat ? $this->chats()->lockForUpdate()->findOrFail($chat->id)
                : Conversation::create(['user_id' => auth()->id(), 'title' => Str::limit(Str::squish($prompt), 60)]);
            foreach (['user' => $prompt, 'assistant' => $answer] as $role => $content) {
                $current->messages()->create(compact('role', 'content') + ['user_id' => auth()->id()]);
            }
            $current->archived = false;
            $current->touch();
            return $current;
        });
        return to_route('dashboard', $saved->id);
    }

    public function update(Request $request, int $id)
    {
        $chat = $this->chats()->findOrFail($id);
        $chat->update($request->validate([
            'title' => 'sometimes|required|string|max:100',
            'pinned' => 'sometimes|boolean', 'archived' => 'sometimes|boolean',
        ]));
        return to_route('dashboard', $id);
    }

    public function destroy(int $id)
    {
        DB::transaction(function () use ($id) {
            $chat = $this->chats()->lockForUpdate()->findOrFail($id);
            $chat->messages()->delete();
            $chat->delete();
        });
        return to_route('dashboard');
    }

    public function export(int $id)
    {
        $chat = $this->chats()->findOrFail($id);
        return response()->streamDownload(function () use ($chat) {
            echo $chat->title."\n\n";
            foreach ($chat->messages()->orderBy('id')->cursor() as $message) {
                echo ucfirst($message->role)."\n".$message->content."\n\n";
            }
        }, "chat-$id.txt", ['Content-Type' => 'text/plain; charset=utf-8']);
    }
}
