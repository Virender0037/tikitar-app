<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('admin_notifications', function (Blueprint $table) {
            $table->id();

            // Targeting
            $table->enum('target_type', ['all', 'team', 'individual']);
            $table->unsignedBigInteger('team_manager_id')->nullable(); // for team (reporting_to)
            $table->json('user_ids')->nullable();                      // for individual

            // Content
            $table->string('title');
            $table->text('body_template');

            // Send options
            $table->boolean('send_immediately')->default(false);
            $table->timestamp('scheduled_at')->nullable(); // for one-time scheduled

            // Recurrence
            $table->boolean('send_once')->default(true);   // true = one-time, false = recurring
            $table->boolean('recurring_daily')->default(false);
            $table->string('recurring_time')->nullable();  // "HH:MM"

            // Status
            $table->enum('status', ['draft', 'scheduled', 'sent', 'paused'])->default('draft');
            $table->timestamp('last_sent_at')->nullable();

            $table->unsignedBigInteger('created_by');
            $table->timestamps();

            $table->index(['status', 'scheduled_at']);
            $table->index(['status', 'recurring_daily', 'recurring_time']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_notifications');
    }
};
