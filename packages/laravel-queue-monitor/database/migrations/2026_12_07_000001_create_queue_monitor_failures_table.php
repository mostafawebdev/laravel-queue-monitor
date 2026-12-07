<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('queue_monitor_failures', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('connection')->nullable();
            $table->string('queue')->nullable();
            $table->string('job');
            $table->longText('payload')->nullable();
            $table->string('exception_class');
            $table->text('exception_message');
            $table->text('exception_preview')->nullable();
            $table->unsignedInteger('attempts')->default(0);
            $table->timestamp('failed_at');
            $table->timestamp('last_retried_at')->nullable();
            $table->unsignedInteger('retry_count')->default(0);
            $table->timestamp('resolved_at')->nullable();
            $table->string('resolved_reason')->nullable();
            $table->timestamp('alerted_at')->nullable();
            $table->timestamps();

            $table->index(['queue', 'failed_at']);
            $table->index(['job', 'failed_at']);
            $table->index('failed_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('queue_monitor_failures');
    }
};
