<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('parent_id')->nullable()->constrained('categories')->cascadeOnDelete();
            $table->string('name', 120);
            $table->string('slug', 150)->unique();
            $table->string('subtitle', 180)->nullable();
            $table->string('image_path', 500)->nullable();
            $table->boolean('is_accordion')->default(false);
            $table->string('filter_type', 24)->default('all'); // all | refill | package | accessory
            $table->foreignId('brand_id')->nullable()->constrained('brands')->nullOnDelete();
            $table->string('search_keyword', 100)->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['parent_id', 'is_active', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('categories');
    }
};
