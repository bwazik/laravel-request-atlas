<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('atlas_traces', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('method');
            $table->string('uri');
            $table->integer('status')->nullable();
            
            // High precision timing
            $table->decimal('start_time', 16, 6)->unsigned(); // Microtime
            $table->decimal('end_time', 16, 6)->unsigned()->nullable();
            $table->decimal('duration_ms', 12, 4)->unsigned()->nullable();
            
            $table->unsignedBigInteger('memory_peak')->nullable();
            
            // JSON payloads
            $table->json('meta')->nullable();
            
            $table->timestamps();
            
            // Indexes for common queries
            $table->index('created_at');
            $table->index(['method', 'uri']);
        });

        Schema::create('atlas_nodes', function (Blueprint $table) {
            $table->string('id')->primary(); // string uniqid
            $table->foreignUuid('trace_id')->constrained('atlas_traces')->cascadeOnDelete();
            
            $table->string('parent_id')->nullable();
            $table->string('type');
            $table->string('label');
            
            $table->decimal('start_offset', 16, 6)->unsigned(); // Microseconds from start
            $table->decimal('duration_ms', 12, 4)->unsigned()->nullable();
            
            $table->string('severity')->default('info');
            $table->json('payload')->nullable();
            
            $table->timestamps();

            $table->index('trace_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('atlas_nodes');
        Schema::dropIfExists('atlas_traces');
    }
};
