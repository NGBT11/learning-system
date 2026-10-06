<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('users', function (Blueprint $table) {
            $table->string('login')->unique()->after('name');
            $table->enum('role', ['admin', 'methodist'])->default('methodist')->after('login');
            $table->enum('status', ['active', 'blocked'])->default('active')->after('role');
            $table->timestamp('last_login_at')->nullable()->after('status');
            $table->softDeletes();
        });
    }

    public function down(): void {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['login', 'role', 'status', 'last_login_at', 'deleted_at']);
        });
    }
};