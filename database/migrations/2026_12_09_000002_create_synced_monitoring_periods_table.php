<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('synced_monitoring_periods')) {
            return;
        }

        Schema::create('synced_monitoring_periods', function (Blueprint $table) {
            $table->unsignedBigInteger('gerai_id');
            $table->string('periode_label', 100);
            $table->unique(['gerai_id', 'periode_label']);
            $table->index('gerai_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('synced_monitoring_periods');
    }
};
