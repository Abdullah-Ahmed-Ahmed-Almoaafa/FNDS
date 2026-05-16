<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{

    public function up(): void
    {
        Schema::create('analyses', function (Blueprint $table) {
            $table->id();
            
            $table->foreignId('message_id')
                  ->constrained()
                  ->onDelete('cascade');
            
            $table->enum('status', ['موثوق', 'غير موثوق', 'غير مؤكد', 'متناقض', 'خطأ في التحليل'])->nullable();
            $table->decimal('confidence', 3, 2)->nullable();
            $table->text('reason')->nullable();

            $table->string('action')->nullable();
            $table->text('action_message')->nullable();

            
            $table->enum('language_detected', ['ar', 'en', 'mixed', 'unknown'])->default('unknown');
            $table->decimal('language_confidence', 3, 2)->nullable();
            
            $table->json('keywords_extracted')->nullable();
            $table->text('normalized_text')->nullable();
            $table->string('content_hash', 64)->nullable();
            
            $table->unsignedInteger('sources_count')->default(0);
            $table->unsignedInteger('supporting_count')->default(0);
            $table->unsignedInteger('contradicting_count')->default(0);
            $table->unsignedInteger('neutral_count')->default(0);
            
            $table->unsignedInteger('processing_time_ms')->nullable();
            $table->json('apis_used')->nullable();
            $table->boolean('was_cached')->default(false);
            $table->text('error_message')->nullable();
            
            $table->timestamps();
            
            $table->index('status');
            $table->index('language_detected');
            $table->index('content_hash');
            $table->index('created_at');
        });
    }


    public function down(): void
    {
        Schema::dropIfExists('analyses');
    }
};