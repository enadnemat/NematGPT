<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_admin')->default(false);
            $table->boolean('chat_enabled')->default(true);
        });
        Schema::table('conversations', function (Blueprint $table) {
            $table->string('provider')->nullable();
            $table->string('model')->nullable();
        });
        Schema::create('chat_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('provider');
            $table->string('model');
            $table->string('tool');
            $table->boolean('uploaded');
            $table->boolean('success');
            $table->unsignedInteger('tokens')->nullable();
            $table->unsignedInteger('duration_ms');
            $table->timestamp('created_at')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chat_events');
        Schema::table('conversations', fn (Blueprint $t) => $t->dropColumn(['provider','model']));
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['is_admin','chat_enabled']));
    }
};
