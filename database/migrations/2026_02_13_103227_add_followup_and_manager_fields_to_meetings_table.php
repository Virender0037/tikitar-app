<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('meetings', function (Blueprint $table) {
        $table->enum('meeting_type', ['solo', 'with_manager'])->default('solo')->after('meeting_date');
        $table->unsignedBigInteger('with_manager_id')->nullable()->after('meeting_type');
        $table->boolean('follow_up_needed')->default(false)->after('with_manager_id');
        $table->date('follow_up_date')->nullable()->after('follow_up_needed');
        $table->time('follow_up_time')->nullable()->after('follow_up_date');
        $table->index(['meeting_type', 'with_manager_id'], 'meetings_meeting_type_manager_idx');
        $table->index(['follow_up_needed', 'follow_up_date'], 'meetings_followup_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('meetings', function (Blueprint $table) {
        $table->dropIndex('meetings_meeting_type_manager_idx');
        $table->dropIndex('meetings_followup_idx');
        $table->dropColumn([
            'meeting_type',
            'with_manager_id',
            'follow_up_needed',
            'follow_up_date',
            'follow_up_time',
        ]);
        });
    }
};
