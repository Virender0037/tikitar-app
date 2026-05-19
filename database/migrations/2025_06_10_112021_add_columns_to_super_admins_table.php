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
        Schema::rename('super_admins', 'administration');
        Schema::table('administration', function (Blueprint $table) {
            $table->enum('role', ['administrator'])->default('administrator')->after('remember_token');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('administration', function (Blueprint $table) {
            $table->dropColumn('role');
        });
        Schema::rename('administration', 'super_admins');

    }
};
