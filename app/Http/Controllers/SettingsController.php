<?php

namespace App\Http\Controllers;

use App\Http\Requests\Settings\DeleteApiKeyRequest;
use App\Http\Requests\Settings\SaveApiKeyRequest;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        $stored = Setting::whereIn('key', Setting::ENCRYPTED_API_KEYS)
            ->pluck('value', 'key')
            ->toArray();

        $apiKeys = [
            [
                'key' => 'tomtom_api_key',
                'label' => 'TomTom API Key',
                'description' => 'Digunakan untuk menampilkan peta lokasi dan pembacaan alamat saat check-in lapangan.',
                'in_db' => ! empty($stored['tomtom_api_key']),
                'in_env' => ! empty(config('services.tomtom.key')),
            ],
            [
                'key' => 'gemini_api_key',
                'label' => 'Gemini API Key',
                'description' => 'Digunakan untuk layanan AI (koreksi ejaan dan bantuan temuan).',
                'in_db' => ! empty($stored['gemini_api_key']),
                'in_env' => ! empty(config('services.gemini.key')),
            ],
            [
                'key' => 'proxycheck_api_key',
                'label' => 'ProxyCheck API Key',
                'description' => 'Digunakan untuk deteksi jaringan VPN atau proxy saat verifikasi lokasi.',
                'in_db' => ! empty($stored['proxycheck_api_key']),
                'in_env' => ! empty(config('services.proxycheck.key')),
            ],
            [
                'key' => 'mars_sync_token',
                'label' => 'MARS Sync Token',
                'description' => 'Token otorisasi sinkronisasi MARSLite ke server utama ('.(config('services.mars_primary.url') ?: 'MARS_PRIMARY_URL').').',
                'in_db' => ! empty($stored['mars_sync_token']),
                'in_env' => ! empty(config('services.mars_primary.token')),
            ],
        ];

        return view('settings.index', compact('apiKeys'));
    }

    public function saveApiKey(SaveApiKeyRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $value = trim((string) ($data['value'] ?? ''));

        if ($value === '') {
            return redirect()->route('settings.index')
                ->with('warning', 'Kolom API key kosong — nilai lama tetap dipertahankan.');
        }

        Setting::setValue($data['key'], Crypt::encryptString($value));

        return redirect()->route('settings.index')
            ->with('success', 'API key berhasil disimpan dan dienkripsi.');
    }

    public function deleteApiKey(DeleteApiKeyRequest $request): RedirectResponse
    {
        $data = $request->validated();

        Setting::deleteValue($data['key']);

        return redirect()->route('settings.index')
            ->with('success', 'API key dari database dihapus — kembali memakai nilai bawaan di .env bila ada.');
    }
}
