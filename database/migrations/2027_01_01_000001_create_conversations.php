<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('conversations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->boolean('pinned')->default(false);
            $table->boolean('archived')->default(false);
            $table->timestamps();
        });
        Schema::table('messages', function (Blueprint $table) {
            $table->index(['user_id', 'chat_id']);
        });
        foreach (DB::table('messages')->distinct()->pluck('user_id') as $user) {
            $id = DB::table('conversations')->insertGetId([
                'user_id' => $user, 'title' => 'Earlier messages',
                'created_at' => now(), 'updated_at' => now(),
            ]);
            DB::table('messages')->where('user_id', $user)->update(['chat_id' => $id]);
        }
    }

    public function down(): void
    {
        Schema::table('messages', fn (Blueprint $table) => $table->dropIndex(['user_id', 'chat_id']));
        Schema::dropIfExists('conversations');
    }
};
