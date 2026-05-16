<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('api_logs', function (Blueprint $table) {
            $table->id();
            
            $table->unsignedBigInteger('analysis_id')->nullable();
            $table->foreign('analysis_id')
                  ->references('id')
                  ->on('analyses')
                  ->onDelete('set null');
            
            $table->string('api_name');
            $table->string('endpoint');
            $table->string('method', 10)->default('GET');
            $table->json('request_params')->nullable();
            $table->unsignedSmallInteger('response_status')->nullable();
            $table->json('response_body')->nullable();
            $table->unsignedInteger('latency_ms')->nullable();
            $table->boolean('is_success')->default(false);
            $table->boolean('was_cached')->default(false);
            $table->text('error_message')->nullable();
            $table->timestamp('created_at')->nullable();
            
            $table->index('api_name');
            $table->index('is_success');
            $table->index('was_cached');
            $table->index('created_at');
            $table->index(['api_name', 'is_success', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('api_logs');
    }
};