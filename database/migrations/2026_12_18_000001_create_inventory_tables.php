<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('makes', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('slug')->unique();
            $table->string('logo')->nullable();
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('car_models', function (Blueprint $table) {
            $table->id();
            $table->foreignId('make_id')->constrained('makes')->cascadeOnDelete();
            $table->string('name');
            $table->string('slug');
            $table->timestamps();

            $table->unique(['make_id', 'slug']);
        });

        Schema::create('cars', function (Blueprint $table) {
            $table->id();
            $table->foreignId('make_id')->constrained('makes')->restrictOnDelete();
            $table->foreignId('car_model_id')->constrained('car_models')->restrictOnDelete();
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('variant')->nullable();
            $table->unsignedSmallInteger('year')->index();
            $table->unsignedBigInteger('price')->index(); // NGN whole Naira
            $table->unsignedInteger('mileage')->nullable(); // km
            $table->string('condition', 30)->index(); // new | foreign_used | nigerian_used
            $table->string('body_type', 60)->nullable()->index();
            $table->string('fuel_type', 40)->nullable()->index();
            $table->string('transmission', 40)->nullable()->index();
            $table->string('engine', 100)->nullable();
            $table->string('drivetrain', 40)->nullable();
            $table->string('exterior_color', 60)->nullable();
            $table->string('interior_color', 60)->nullable();
            $table->string('vin', 64)->nullable();
            $table->longText('description')->nullable();
            $table->json('features')->nullable();
            $table->string('status', 20)->default('available')->index(); // available | reserved | sold
            $table->boolean('is_featured')->default(false)->index();
            $table->boolean('is_sample')->default(false)->index();
            $table->string('model_3d_path')->nullable();
            $table->timestamps();

            $table->index(['status', 'is_featured']);
        });

        Schema::create('car_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('car_id')->constrained('cars')->cascadeOnDelete();
            $table->string('path');
            $table->string('alt')->nullable();
            $table->integer('sort_order')->default(0);
            $table->boolean('is_primary')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('car_images');
        Schema::dropIfExists('cars');
        Schema::dropIfExists('car_models');
        Schema::dropIfExists('makes');
    }
};
