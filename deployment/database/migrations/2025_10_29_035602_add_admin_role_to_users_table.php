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
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_admin')->default(false)->after('email_verified_at');
            $table->timestamp('admin_since')->nullable()->after('is_admin');
            $table->string('admin_role', 50)->nullable()->after('admin_since'); // super_admin, admin, moderator
            $table->timestamp('last_login_at')->nullable()->after('admin_role');
            $table->string('status', 20)->default('active')->after('last_login_at'); // active, suspended, banned
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['is_admin', 'admin_since', 'admin_role', 'last_login_at', 'status']);
        });
    }
};
