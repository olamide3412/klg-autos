<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('page_visit_stats', function (Blueprint $table) {
            $table->id();
            $table->date('visit_date');
            $table->string('route_name', 120);
            $table->string('portal', 20)->default('public'); // public | admin
            $table->unsignedBigInteger('car_id')->default(0); // 0 = non-car page, >0 = specific car viewed
            $table->string('device_type', 16)->default('desktop'); // desktop | mobile | tablet
            $table->unsignedInteger('visits_count')->default(1);
            $table->timestamps();

            $table->unique(
                ['visit_date', 'route_name', 'car_id', 'device_type'],
                'page_visit_stats_daily_unique'
            );
            $table->index(['visit_date', 'portal']);
            $table->index(['car_id', 'visit_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('page_visit_stats');
    }
};
