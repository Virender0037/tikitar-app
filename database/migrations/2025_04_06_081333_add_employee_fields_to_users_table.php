<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedBigInteger('reporting_to')->nullable();
            $table->unsignedBigInteger('department_id')->nullable();
            $table->string('employee_id')->nullable();
            $table->string('first_name');
            $table->string('last_name');
            $table->string('designation');
            $table->string('mobile');
            $table->string('password_plain')->nullable();
            $table->enum('role', ['admin', 'sales_manager', 'sales', 'account'])->default('sales');
            $table->enum('web_meeting_form', ['yes', 'no'])->default('no');
            $table->text('address_line1')->nullable();
            $table->text('address_line2')->nullable();
            $table->string('city')->nullable();
            $table->string('state')->nullable();
            $table->string('country')->nullable();
            $table->string('zip')->nullable();
            $table->enum('location_interval', ['15min', '30min', '60min', '120min'])->default('60min');
            $table->json('assign_forms')->nullable();
            $table->integer('meeting_target')->default(0);
            $table->integer('calling_target')->default(0);
            $table->integer('target_completion')->default(0);
            $table->string('profile_image')->nullable();
            $table->enum('web_access', ['yes', 'no'])->default('yes');
            $table->json('email_reports')->nullable();
        });

        // Update existing records with a default employee_id
        DB::table('users')->whereNull('employee_id')->update([
            'employee_id' => DB::raw("CONCAT('EMP', LPAD(id, 6, '0'))")
        ]);

        // Add unique constraint after updating existing records
        Schema::table('users', function (Blueprint $table) {
            $table->unique('employee_id');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreign('reporting_to')->references('id')->on('users')->onDelete('set null');
            $table->foreign('department_id')->references('id')->on('departments')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['reporting_to']);
            $table->dropForeign(['department_id']);
            $table->dropUnique(['employee_id']);
            $table->dropColumn([
                'reporting_to',
                'department_id',
                'employee_id',
                'first_name',
                'last_name',
                'designation',
                'mobile',
                'password_plain',
                'role',
                'web_meeting_form',
                'address_line1',
                'address_line2',
                'city',
                'state',
                'country',
                'zip',
                'location_interval',
                'assign_forms',
                'meeting_target',
                'calling_target',
                'target_completion',
                'profile_image',
                'web_access',
                'email_reports'
            ]);
        });
    }
};
