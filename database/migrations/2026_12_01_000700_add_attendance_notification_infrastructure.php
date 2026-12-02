<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('devotion_sessions', function (Blueprint $table): void {
            $table->timestamp('closed_at')->nullable()->after('status');
            $table->unsignedInteger('closure_sequence')->default(0)->after('closed_at');
        });

        Schema::create('notification_deliveries', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('event_key')->unique();
            $table->string('notification_type');
            $table->string('recipient');
            $table->string('channel', 32)->default('mail');
            $table->string('notifiable_type')->nullable();
            $table->string('notifiable_id')->nullable();
            $table->string('status', 24)->default('queued')->index();
            $table->unsignedInteger('attempt_count')->default(0);
            $table->timestamp('queued_at')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('failed_at')->nullable();
            $table->text('last_error')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index(['notification_type', 'status']);
            $table->index(['notifiable_type', 'notifiable_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_deliveries');

        Schema::table('devotion_sessions', function (Blueprint $table): void {
            $table->dropColumn(['closed_at', 'closure_sequence']);
        });
    }
};