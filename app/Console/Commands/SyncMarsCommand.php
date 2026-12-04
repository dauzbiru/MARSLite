<?php

namespace App\Console\Commands;

use App\Services\Sync\PrimarySyncClient;
use Illuminate\Console\Command;

class SyncMarsCommand extends Command
{
    protected $signature = 'mars:sync {--pull : Tarik master data dari server utama} {--push : Kirim laporan yang belum tersinkron ke server utama}';

    protected $description = 'Sinkronisasi data antara MARSLite dan server utama MARS';

    public function handle(PrimarySyncClient $client): int
    {
        if (! $client->isConfigured()) {
            $this->error('MARS_PRIMARY_URL atau MARS_SYNC_TOKEN belum dikonfigurasi di .env.');

            return self::FAILURE;
        }

        $pull = (bool) $this->option('pull');
        $push = (bool) $this->option('push');

        if (! $pull && ! $push) {
            $pull = true;
            $push = true;
        }

        if ($pull) {
            $this->info('Menarik master data dari server utama...');
            $counts = $client->pullMaster();
            $this->info('Master data tersinkron: '.json_encode($counts));
        }

        if ($push) {
            $this->info('Mengirim laporan yang belum tersinkron...');
            $result = $client->pushPendingReports();
            $this->info("Terkirim: {$result['synced']}, Gagal: {$result['failed']}");
            foreach ($result['errors'] as $error) {
                $this->warn($error);
            }

            if ($result['failed'] > 0) {
                return self::FAILURE;
            }
        }

        return self::SUCCESS;
    }
}
