<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('api_error_logs', function (Blueprint $table): void {
            $table->id();
            $table->string('level', 20)->default('error')->index();
            $table->unsignedSmallInteger('status_code')->default(500)->index();
            $table->string('method', 12)->default('GET');
            $table->string('path', 500)->index();
            $table->text('url')->nullable();
            $table->string('exception_class', 255)->nullable();
            $table->text('message');
            $table->string('file', 500)->nullable();
            $table->unsignedInteger('line')->nullable();
            $table->longText('trace')->nullable();
            $table->json('validation_errors')->nullable();
            $table->json('request_payload')->nullable();
            $table->unsignedBigInteger('user_id')->nullable()->index();
            $table->string('user_role', 40)->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->timestamp('created_at')->useCurrent()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('api_error_logs');
    }
};
