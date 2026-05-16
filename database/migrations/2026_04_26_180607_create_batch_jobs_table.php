<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('batch_jobs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('filename');
            $table->text('search_text');
            
            $table->integer('total_rows')->default(0);
            $table->integer('processed_rows')->default(0);
            
            $table->enum('status', ['pending', 'reading', 'analyzing', 'completed', 'failed', 'no_match'])->default('pending');
            $table->json('results_summary')->nullable();
            
            $table->string('result_file_path')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('batch_jobs');
    }
};