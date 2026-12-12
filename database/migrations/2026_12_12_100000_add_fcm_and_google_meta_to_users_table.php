<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('auth_provider', 32)->default('email')->after('google_id');
            $table->string('google_avatar_url', 512)->nullable()->after('auth_provider');
            $table->string('fcm_token', 512)->nullable()->after('google_avatar_url');
            $table->timestamp('fcm_token_updated_at')->nullable()->after('fcm_token');
            $table->timestamp('last_login_at')->nullable()->after('fcm_token_updated_at');

            $table->index('auth_provider', 'users_auth_provider_idx');
            $table->index('fcm_token_updated_at', 'users_fcm_token_updated_at_idx');
        });

        DB::table('users')
            ->whereNotNull('google_id')
            ->update(['auth_provider' => 'google']);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropIndex('users_auth_provider_idx');
            $table->dropIndex('users_fcm_token_updated_at_idx');
            $table->dropColumn([
                'auth_provider',
                'google_avatar_url',
                'fcm_token',
                'fcm_token_updated_at',
                'last_login_at',
            ]);
        });
    }
};
