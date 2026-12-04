<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('username')->unique();
            $table->string('password');
            $table->string('role')->default('guest');
            $table->json('permissions')->nullable();
            $table->boolean('is_active')->default(true);
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });

        Schema::create('gerais', function (Blueprint $table) {
            $table->id();
            $table->string('kode_gerai')->nullable()->index();
            $table->string('nama_gerai');
            $table->string('franchisee')->nullable();
            $table->string('user_franchisee')->nullable();
            $table->string('kategori_gerai')->nullable();
            $table->integer('jumlah_karyawan')->nullable();
            $table->text('alamat')->nullable();
            $table->string('email')->nullable();
            $table->string('no_telepon')->nullable();
            $table->date('opening_at')->nullable();
            $table->string('nama_kota')->nullable();
            $table->string('area')->nullable();
            $table->string('lokasi')->nullable();
            $table->text('google_maps_url')->nullable();
            $table->double('latitude')->nullable();
            $table->double('longitude')->nullable();
            $table->boolean('is_active')->default(true);
            $table->date('closed_at')->nullable();
            $table->string('public_token', 64)->nullable();
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('parent_id')->nullable()->index();
            $table->string('name');
            $table->integer('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('category_id')->index();
            $table->string('name');
            $table->decimal('bobot', 8, 2)->default(0);
            $table->integer('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('criteria', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('item_id')->index();
            $table->text('description');
            $table->integer('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('semester_periods', function (Blueprint $table) {
            $table->id();
            $table->integer('start_month');
            $table->integer('end_month');
            $table->integer('year');
            $table->string('poster_path')->nullable();
            $table->string('poster_pdf_path')->nullable();
            $table->timestamps();
        });

        Schema::create('penjelasan_formulir', function (Blueprint $table) {
            $table->id();
            $table->string('formulir');
            $table->string('kondisi')->nullable();
            $table->text('penjelasan')->nullable();
            $table->integer('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('pgs', function (Blueprint $table) {
            $table->id();
            $table->string('nama_pg');
            $table->string('kota')->nullable();
            $table->string('no_telepon')->nullable();
            $table->timestamps();
        });

        $createReportTable = function (Blueprint $table, bool $hasType, bool $hasPairing, bool $hasTds, bool $hasPenjelasanIsi) {
            $table->id();
            $table->uuid('sync_uuid')->unique();
            $table->unsignedBigInteger('gerai_id')->index();
            $table->unsignedBigInteger('user_id')->index();
            $table->string('petugas_name')->nullable();
            if ($hasType) {
                $table->string('type')->nullable();
            }
            $table->string('location')->nullable();
            $table->decimal('nilai', 8, 2)->nullable();
            $table->string('grade', 10)->nullable();
            if ($hasType) {
                $table->string('periode_label')->nullable();
            }
            $table->timestamp('checkin_at')->nullable();
            $table->timestamp('submit_at')->nullable();
            if ($hasPairing) {
                $table->boolean('is_pairing')->default(false);
            }
            $table->integer('tz_offset')->nullable();
            $table->unsignedBigInteger('editing_user_id')->nullable();
            $table->timestamp('editing_at')->nullable();
            $table->json('editing_snapshot')->nullable();
            $table->text('major')->nullable();
            $table->text('minor')->nullable();
            $table->text('peringatan_awal')->nullable();
            $table->string('ttd_petugas')->nullable();
            $table->string('ttd_pimpinan')->nullable();
            if ($hasPenjelasanIsi) {
                $table->json('penjelasan_isi')->nullable();
            }
            $table->json('penjelasan_isi_3')->nullable();
            $table->string('pengawas')->nullable();
            $table->string('rata_rata_aj')->nullable();
            if ($hasTds) {
                $table->string('tds')->nullable();
            }
            $table->string('mesin_ozon')->nullable();
            $table->text('note')->nullable();
            $table->string('kondisi_cat')->nullable();
            $table->string('kondisi_awning')->nullable();
            $table->string('kondisi_vinyl')->nullable();
            $table->string('kondisi_stiker_kaca')->nullable();
            $table->timestamp('synced_at')->nullable()->index();
            $table->unsignedBigInteger('primary_report_id')->nullable();
            $table->text('sync_error')->nullable();
            $table->timestamps();
        };

        Schema::create('monitoring_reports', fn (Blueprint $table) => $createReportTable($table, true, true, true, true));
        Schema::create('pra_monitoring_reports', fn (Blueprint $table) => $createReportTable($table, false, true, false, false));
        Schema::create('re_monitoring_reports', fn (Blueprint $table) => $createReportTable($table, false, false, true, true));

        Schema::create('results', function (Blueprint $table) {
            $table->id();
            $table->string('reportable_type');
            $table->unsignedBigInteger('reportable_id');
            $table->unsignedBigInteger('item_id')->index();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedBigInteger('criterion_id')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['reportable_type', 'reportable_id']);
        });

        Schema::create('temuan_gerai_blocks', function (Blueprint $table) {
            $table->id();
            $table->string('reportable_type');
            $table->unsignedBigInteger('reportable_id');
            $table->unsignedBigInteger('user_id')->nullable();
            $table->text('keterangan')->nullable();
            $table->integer('sort_order')->default(0);
            $table->timestamps();
            $table->index(['reportable_type', 'reportable_id']);
        });

        Schema::create('temuan_gerai_photos', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('block_id')->index();
            $table->string('foto');
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('temuan_gerai_photos');
        Schema::dropIfExists('temuan_gerai_blocks');
        Schema::dropIfExists('results');
        Schema::dropIfExists('re_monitoring_reports');
        Schema::dropIfExists('pra_monitoring_reports');
        Schema::dropIfExists('monitoring_reports');
        Schema::dropIfExists('pgs');
        Schema::dropIfExists('penjelasan_formulir');
        Schema::dropIfExists('semester_periods');
        Schema::dropIfExists('criteria');
        Schema::dropIfExists('items');
        Schema::dropIfExists('categories');
        Schema::dropIfExists('gerais');
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('users');
    }
};
