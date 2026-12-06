<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('phone', 30)->nullable()->after('email');
            $table->boolean('is_active')->default(true)->after('remember_token');
            $table->timestamp('last_login_at')->nullable()->after('is_active');
            $table->softDeletes();
        });

        Schema::table('activity_log', function (Blueprint $table): void {
            $table->index(['created_at', 'causer_id'], 'idx_activity_created_causer');
            $table->index(['log_name', 'created_at'], 'idx_activity_log_created');
        });
    }

    public function down(): void
    {
        Schema::table('activity_log', function (Blueprint $table): void {
            $table->dropIndex('idx_activity_created_causer');
            $table->dropIndex('idx_activity_log_created');
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->dropSoftDeletes();
            $table->dropColumn(['phone', 'is_active', 'last_login_at']);
        });
    }
};
