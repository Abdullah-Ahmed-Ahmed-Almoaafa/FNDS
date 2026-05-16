<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('analysis_sources', function (Blueprint $table) {
            $table->id();
            
            $table->unsignedBigInteger('analysis_id');
            $table->foreign('analysis_id')
                  ->references('id')
                  ->on('analyses')
                  ->onDelete('cascade');
            
            $table->string('source_name');
            $table->string('source_domain');
            $table->text('source_url');
            $table->string('source_api', 50);
            $table->decimal('source_reliability', 3, 2)->default(0.50);
            $table->string('title')->nullable();
            $table->text('snippet')->nullable();
            $table->text('image_url')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->decimal('similarity_score', 3, 2)->nullable();
            $table->enum('classification', ['supporting', 'contradicting', 'neutral'])->default('neutral');
            $table->timestamps();
            
            $table->index(['analysis_id', 'classification']);
            $table->index('source_api');
            $table->index('similarity_score');
            $table->index('source_domain');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('analysis_sources');
    }
};