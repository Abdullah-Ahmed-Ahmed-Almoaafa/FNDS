<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{

    public function up(): void
    {
        Schema::create('chats', function (Blueprint $table) {
            $table->id();
            
            $table->foreignId('user_id')
                ->constrained()
                ->cascadeOnDelete();
            
            $table->string('title')->nullable();
            
            $table->text('summary')->nullable();
            
            $table->unsignedInteger('message_count')->default(0);
            
            $table->timestamp('last_message_at')->nullable();
            
            $table->boolean('is_pinned')->default(false);
            $table->boolean('is_archived')->default(false);
            
            $table->timestamps();
            
            $table->index('last_message_at');
            $table->index(['user_id', 'is_archived', 'last_message_at']);
        });
    }


    public function down(): void
    {
        Schema::dropIfExists('chats');
    }
};