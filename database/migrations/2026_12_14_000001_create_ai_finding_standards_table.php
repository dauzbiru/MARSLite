<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('ai_finding_standards')) {
            return;
        }

        Schema::create('ai_finding_standards', function (Blueprint $table) {
            $table->id();
            $table->text('finding');
            $table->text('answer');
            $table->string('normalized_hash', 64)->nullable()->index();
            $table->unsignedInteger('usage_count')->default(0);
            $table->timestamp('last_used_at')->nullable();
            $table->string('source_report_type', 50)->nullable();
            $table->unsignedBigInteger('source_report_id')->nullable();
            $table->unsignedBigInteger('created_by_user_id')->nullable();
            $table->unsignedBigInteger('updated_by_user_id')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_finding_standards');
    }
};
