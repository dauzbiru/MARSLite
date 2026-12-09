<?php

namespace App\Services\Permissions;

use Illuminate\Http\Request;

class RequestPermissionMatcher
{
    public static function detectModuleFromRequest(Request $request): ?string
    {
        if ($request->path() === 'user' && $request->isMethod('PUT')) {
            return null;
        }

        if ($request->is('dashboard*')) {
            return 'dashboard';
        }
        if ($request->is('user-franchisees*')) {
            return 'user_franchisee';
        }
        if ($request->is('user', 'user/*')) {
            return 'user';
        }
        if ($request->is('gerais*')) {
            return 'gerai';
        }
        if ($request->is('pgs*')) {
            return 'pg';
        }
        if ($request->is('categories*', 'items*', 'tugas/penjelasan-formulir*')) {
            return 'tugas';
        }
        if ($request->is('komplain*')) {
            return 'komplain';
        }
        if ($request->is('hasil-uji-lab*')) {
            return 'lab_result';
        }
        if ($request->is('temuan-gerai*')) {
            return 'temuan_gerai';
        }
        if ($request->is('harga-lab*')) {
            return 'harga_lab';
        }
        if ($request->is('harga-air-baku*')) {
            return 'harga_air_baku';
        }
        if ($request->is('daftar-nilai/peringkat*')) {
            return 'peringkat_monitoring';
        }
        if ($request->is('daftar-nilai*', 'import*')) {
            return 'daftar_nilai';
        }
        if ($request->is('gerai-pendampingan*')) {
            return 'gerai_pendampingan';
        }
        if ($request->is('reminder-monitoring*')) {
            return 'reminder_monitoring';
        }
        if ($request->is('jadwal-monitoring*')) {
            return 'jadwal_monitoring';
        }
        if ($request->is('nilai-pairing*')) {
            return 'nilai_pairing';
        }
        if ($request->is('semester-periods*')) {
            return 'semester_periods';
        }
        if ($request->is('report/monitoring*', 'monitoring*')) {
            return 'report_monitoring';
        }
        if ($request->is('report/pra-monitoring*', 'pra-monitoring*')) {
            return 'report_pra_monitoring';
        }
        if ($request->is('report/re-monitoring*', 're-monitoring*')) {
            return 'report_re_monitoring';
        }
        if ($request->is('report/evaluasi*', 'evaluasi*')) {
            return 'report_evaluasi';
        }
        if ($request->is('performa-petugas*')) {
            return 'performa_petugas';
        }
        if ($request->is('data-analytics*')) {
            return 'data_analytics';
        }
        if ($request->is('whatsapp*')) {
            return 'whatsapp';
        }

        return null;
    }

    /**
     * Mendeteksi aksi spesifik ('view'|'create'|'edit'|'delete'|'import'|'export'|'whatsapp') dari HTTP Request.
     *
     * @param  array<string, array<string, mixed>>  $modules
     */
    public static function detectRequiredAction(Request $request, string $moduleKey, array $modules): string
    {
        $supportedActions = array_keys($modules[$moduleKey]['actions'] ?? ['view' => 'Lihat']);

        $pickIfSupported = function (string $preferred, string $fallback = 'edit') use ($supportedActions): string {
            if (in_array($preferred, $supportedActions, true)) {
                return $preferred;
            }
            if (in_array($fallback, $supportedActions, true)) {
                return $fallback;
            }

            return 'view';
        };

        // 1. Delete operations
        if ($request->isMethod('DELETE') || $request->is('*/hapus-periode', '*/delete', '*/clear')) {
            return $pickIfSupported('delete');
        }

        // 2. Import / Sync operations
        if ($request->is('*/import', '*/import/*', 'import', 'import/*', '*/sync')) {
            return $pickIfSupported('import');
        }

        // 3. WhatsApp / Template WA operations
        if ($moduleKey !== 'whatsapp' && $request->is('*/whatsapp', '*/wa-template*', '*/mark-sent', '*/retry', '*/template')) {
            if ($request->isMethod('POST') || $request->is('*/wa-template*')) {
                return $pickIfSupported('whatsapp');
            }
        }

        // 4. Export / Download operations
        if ($request->is('*/export*', '*/pdf*', '*/excel*', '*/qrcode*', '*/qr-all*', '*/download*')) {
            return $pickIfSupported('export', 'view');
        }

        // 5. Create operations
        if (
            $request->is('*/create', 'monitoring', 'pra-monitoring', 're-monitoring', 'evaluasi', '*/checkin/*')
            || ($request->isMethod('POST') && in_array($request->path(), [
                'user',
                'gerais',
                'pgs',
                'categories',
                'harga-lab',
                'harga-air-baku',
                'komplain',
                'komplain-categories',
                'hasil-uji-lab',
                'semester-periods',
            ], true))
            || ($request->isMethod('POST') && $request->is('categories/*/items', 'items/*/criteria*', 'tugas/penjelasan-formulir/*', 'temuan-gerai/*/*/block', 'temuan-gerai/*/*/photo'))
        ) {
            return $pickIfSupported('create');
        }

        // 6. Edit / Update operations
        if ($request->is('*/info') && $request->isMethod('PUT')) {
            return $pickIfSupported('edit_info', 'edit');
        }

        if (! $request->isMethodSafe() || $request->is('*/edit', '*/assessment*', '*/temuan*')) {
            if ($request->is('report/export-jobs*')) {
                return $pickIfSupported('export', 'view');
            }

            return $pickIfSupported('edit');
        }

        return 'view';
    }
}
