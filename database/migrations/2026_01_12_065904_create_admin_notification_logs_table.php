<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('admin_notification_logs', function (Blueprint $table) {
            $table->id();

            $table->unsignedBigInteger('admin_notification_id');
            $table->unsignedBigInteger('user_id')->nullable();
            $table->text('token')->nullable();

            $table->enum('result', ['success', 'failed', 'skipped'])->default('success');
            $table->text('error')->nullable();
            $table->timestamp('sent_at')->nullable();

            $table->timestamps();

            $table->index(['admin_notification_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_notification_logs');
    }
};
