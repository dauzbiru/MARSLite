<?php

namespace App\Services;

use App\Models\Setting;
use App\Models\User;
use App\Services\Permissions\PermissionCatalog;
use App\Services\Permissions\RequestPermissionMatcher;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use InvalidArgumentException;

class UserPermissionService
{
    public const ACCESS_NONE = 'none';

    public const ACCESS_VIEW = 'view';

    public const ACCESS_CRUD = 'crud';

    public const SETTING_KEY = 'role_permissions';

    public const CUSTOM_ROLES_SETTING_KEY = 'custom_roles';

    public const SYSTEM_ROLES = [
        'admin' => 'Admin',
        'guest' => 'Guest (Petugas)',
        'manajemen' => 'Manajemen',
        'trainer' => 'Trainer',
        'legal' => 'Legal',
    ];

    public const CONFIGURABLE_ROLES = self::SYSTEM_ROLES;

    private const WRITE_ACTIONS = ['create', 'edit', 'edit_info', 'delete', 'import', 'whatsapp'];

    /**
     * Daftar seluruh modul menu beserta daftar tombol aksi spesifik (actions) di dalamnya.
     */
    public function modules(): array
    {
        return PermissionCatalog::modules();
    }

    /**
     * @return array<string, string>
     */
    public function getCustomRoles(): array
    {
        $raw = Setting::getValue(self::CUSTOM_ROLES_SETTING_KEY);
        $decoded = is_string($raw) ? json_decode($raw, true) : null;
        if (! is_array($decoded)) {
            return [];
        }

        $clean = [];
        foreach ($decoded as $slug => $label) {
            if (is_string($slug) && is_string($label) && $slug !== '' && $label !== '' && ! isset(self::SYSTEM_ROLES[$slug]) && $slug !== 'superadmin') {
                $clean[$slug] = $label;
            }
        }

        return $clean;
    }

    /**
     * @return array<string, string>
     */
    public function getConfigurableRoles(): array
    {
        return array_merge(self::SYSTEM_ROLES, $this->getCustomRoles());
    }

    /**
     * @return array<string, string>
     */
    public function getAssignableRoles(bool $includeSuperAdmin = true): array
    {
        if (! $includeSuperAdmin) {
            return ['admin' => 'Admin', 'guest' => 'Guest'];
        }

        return array_merge(
            ['superadmin' => 'Superadmin'],
            self::SYSTEM_ROLES,
            $this->getCustomRoles(),
        );
    }

    public function roleLabel(string $roleKey): string
    {
        if ($roleKey === 'superadmin') {
            return 'Superadmin';
        }

        $all = $this->getConfigurableRoles();

        return $all[$roleKey] ?? ucfirst(str_replace(['_', '-'], ' ', $roleKey));
    }

    public function isSystemRole(string $roleKey): bool
    {
        return $roleKey === 'superadmin' || isset(self::SYSTEM_ROLES[$roleKey]);
    }

    public function createCustomRole(string $label, ?string $copyFromRole = null): string
    {
        $label = trim($label);
        $slug = Str::slug($label, '_');
        if ($slug === '' || mb_strlen($slug) > 20) {
            throw new InvalidArgumentException('Nama role tidak valid atau terlalu panjang (maks 20 karakter kode).');
        }

        if ($slug === 'superadmin' || isset(self::SYSTEM_ROLES[$slug])) {
            throw new InvalidArgumentException("Role '{$label}' sudah merupakan role bawaan sistem.");
        }

        $customRoles = $this->getCustomRoles();
        if (isset($customRoles[$slug])) {
            throw new InvalidArgumentException("Role '{$label}' sudah terdaftar.");
        }

        $customRoles[$slug] = $label;
        Setting::setValue(self::CUSTOM_ROLES_SETTING_KEY, json_encode($customRoles, JSON_UNESCAPED_UNICODE));

        $matrix = $this->getAllRoleActionPermissions();
        if ($copyFromRole !== null && isset($matrix[$copyFromRole])) {
            $matrix[$slug] = $matrix[$copyFromRole];
        } else {
            $matrix[$slug] = array_fill_keys(array_keys($this->modules()), []);
        }

        Setting::setValue(self::SETTING_KEY, json_encode($matrix, JSON_UNESCAPED_UNICODE));

        return $slug;
    }

    public function deleteCustomRole(string $roleKey): void
    {
        if ($this->isSystemRole($roleKey)) {
            throw new InvalidArgumentException('Role bawaan sistem tidak dapat dihapus.');
        }

        $customRoles = $this->getCustomRoles();
        if (! isset($customRoles[$roleKey])) {
            throw new InvalidArgumentException('Role tidak ditemukan.');
        }

        if (User::where('role', $roleKey)->exists()) {
            throw new InvalidArgumentException('Role ini masih digunakan oleh user. Ubah role user terkait terlebih dahulu sebelum menghapus.');
        }

        unset($customRoles[$roleKey]);
        Setting::setValue(self::CUSTOM_ROLES_SETTING_KEY, json_encode($customRoles, JSON_UNESCAPED_UNICODE));

        $savedRaw = Setting::getValue(self::SETTING_KEY);
        $saved = is_string($savedRaw) ? (json_decode($savedRaw, true) ?: []) : [];
        if (isset($saved[$roleKey])) {
            unset($saved[$roleKey]);
            Setting::setValue(self::SETTING_KEY, json_encode($saved, JSON_UNESCAPED_UNICODE));
        }
    }

    public function groupedModules(): array
    {
        $grouped = [];
        foreach ($this->modules() as $key => $meta) {
            $grouped[$meta['group']][$key] = $meta;
        }

        return $grouped;
    }

    /**
     * Mengembalikan matriks daftar tombol/aksi aktif untuk setiap role:
     * [role => [moduleKey => ['view', 'create', ...]]].
     *
     * @return array<string, array<string, list<string>>>
     */
    public function getAllRoleActionPermissions(): array
    {
        $modules = $this->modules();
        $savedRaw = Setting::getValue(self::SETTING_KEY);
        $saved = is_string($savedRaw) ? (json_decode($savedRaw, true) ?: []) : [];

        $matrix = [];
        foreach (array_keys($this->getConfigurableRoles()) as $role) {
            foreach ($modules as $moduleKey => $meta) {
                $defaultActions = $meta['defaults'][$role] ?? [];
                $customVal = $saved[$role][$moduleKey] ?? null;
                $matrix[$role][$moduleKey] = $customVal !== null
                    ? $this->normalizeActions($moduleKey, $customVal)
                    : $this->normalizeActions($moduleKey, $defaultActions);
            }
        }

        return $matrix;
    }

    /**
     * Mengembalikan ringkasan level ('none' | 'view' | 'crud') per modul untuk semua role.
     *
     * @return array<string, array<string, string>>
     */
    public function getAllRolePermissions(): array
    {
        $actionMatrix = $this->getAllRoleActionPermissions();
        $summary = [];
        foreach ($actionMatrix as $role => $modMap) {
            foreach ($modMap as $modKey => $actions) {
                $summary[$role][$modKey] = $this->actionsToSummaryLevel($modKey, $actions);
            }
        }

        return $summary;
    }

    /**
     * @return list<string>
     */
    public function getRoleModuleActions(string $role, string $moduleKey): array
    {
        $modules = $this->modules();
        if (! isset($modules[$moduleKey])) {
            return [];
        }

        if ($role === 'superadmin') {
            return array_keys($modules[$moduleKey]['actions']);
        }

        $matrix = $this->getAllRoleActionPermissions();

        return $matrix[$role][$moduleKey] ?? [];
    }

    /**
     * Menyimpan perubahan hak akses role (menerima format array aksi maupun string 'none'|'view'|'crud').
     */
    public function saveRolePermissions(array $inputMatrix): void
    {
        $current = $this->getAllRoleActionPermissions();

        foreach (array_keys($this->getConfigurableRoles()) as $role) {
            if (! isset($inputMatrix[$role]) || ! is_array($inputMatrix[$role])) {
                continue;
            }
            foreach (array_keys($this->modules()) as $moduleKey) {
                if (! array_key_exists($moduleKey, $inputMatrix[$role])) {
                    continue;
                }
                $current[$role][$moduleKey] = $this->normalizeActions($moduleKey, $inputMatrix[$role][$moduleKey]);
            }
        }

        Setting::setValue(self::SETTING_KEY, json_encode($current, JSON_UNESCAPED_UNICODE));
    }

    public function resetRolePermissions(): void
    {
        Setting::setValue(self::SETTING_KEY, null);
    }

    /**
     * Membersihkan array izin kustom per user (mendukung array aksi per tombol maupun string level).
     *
     * @return array<string, list<string>>|null
     */
    public function sanitizeUserPermissions(?array $rawPermissions): ?array
    {
        if ($rawPermissions === null || $rawPermissions === []) {
            return null;
        }

        $clean = [];
        foreach ($this->modules() as $moduleKey => $meta) {
            $rawVal = $rawPermissions[$moduleKey] ?? [];
            $clean[$moduleKey] = $this->normalizeActions($moduleKey, $rawVal);
        }

        return $clean;
    }

    /**
     * Mengembalikan daftar aksi tombol yang diizinkan bagi seorang user pada suatu modul.
     *
     * @return list<string>
     */
    public function resolveUserActions(User $user, string $moduleKey): array
    {
        $modules = $this->modules();
        if (! isset($modules[$moduleKey])) {
            return [];
        }

        if ($user->isSuperAdmin()) {
            return array_keys($modules[$moduleKey]['actions']);
        }

        $userCustom = $user->permissions;
        if (is_array($userCustom) && array_key_exists($moduleKey, $userCustom)) {
            return $this->normalizeActions($moduleKey, $userCustom[$moduleKey]);
        }

        return $this->getRoleModuleActions((string) $user->role, $moduleKey);
    }

    /**
     * Mengembalikan semua daftar aksi tombol untuk seluruh modul milik user.
     *
     * @return array<string, list<string>>
     */
    public function getAllUserActionPermissions(User $user): array
    {
        $result = [];
        foreach (array_keys($this->modules()) as $modKey) {
            $result[$modKey] = $this->resolveUserActions($user, $modKey);
        }

        return $result;
    }

    public function canUserAction(User $user, string $moduleKey, string $action): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        $actions = $this->resolveUserActions($user, $moduleKey);

        return in_array($action, $actions, true);
    }

    /**
     * Menentukan ringkasan hak akses efektif seorang user pada suatu modul ('none' | 'view' | 'crud').
     */
    public function resolveAccess(User $user, string $moduleKey): string
    {
        $modules = $this->modules();
        if (! isset($modules[$moduleKey])) {
            return $user->isSuperAdmin() ? self::ACCESS_CRUD : self::ACCESS_NONE;
        }

        if ($user->isSuperAdmin()) {
            return $modules[$moduleKey]['supports_crud'] ? self::ACCESS_CRUD : self::ACCESS_VIEW;
        }

        $actions = $this->resolveUserActions($user, $moduleKey);

        return $this->actionsToSummaryLevel($moduleKey, $actions);
    }

    public function homePathForUser(User $user): string
    {
        if ($user->isSuperAdmin()) {
            return '/dashboard';
        }

        if ($user->role === 'guest' && ! $user->canViewModule('dashboard')) {
            return '/guest';
        }

        if ($user->canViewModule('dashboard')) {
            return '/dashboard';
        }

        foreach ($this->modules() as $modKey => $meta) {
            if ($user->canViewModule($modKey)) {
                return $meta['home_url'];
            }
        }

        return '/guest';
    }

    public function detectModuleFromRequest(Request $request): ?string
    {
        return RequestPermissionMatcher::detectModuleFromRequest($request);
    }

    public function detectRequiredAction(Request $request, string $moduleKey): string
    {
        return RequestPermissionMatcher::detectRequiredAction($request, $moduleKey, $this->modules());
    }

    public function checkRequestAccess(User $user, Request $request): ?bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        if ($request->is('report/ambil-data*')) {
            return null;
        }

        if ($request->is(
            'report/export-*',
            'report/excel-detail*',
            'report/checklist-tidak-sempurna*',
        )) {
            foreach (['report_monitoring', 'report_pra_monitoring', 'report_re_monitoring', 'report_evaluasi'] as $mod) {
                if ($this->canUserAction($user, $mod, 'export') || $user->canViewModule($mod)) {
                    return true;
                }
            }

            return false;
        }

        $module = $this->detectModuleFromRequest($request);
        if ($module === null) {
            return null;
        }

        if (! $this->canUserAction($user, $module, 'view')) {
            return false;
        }

        $requiredAction = $this->detectRequiredAction($request, $module);

        return $this->canUserAction($user, $module, $requiredAction);
    }

    /**
     * Mengonversi input (string 'none'|'view'|'crud' atau array aksi) menjadi list kode aksi yang valid.
     *
     * @return list<string>
     */
    public function normalizeActions(string $moduleKey, mixed $raw): array
    {
        $modules = $this->modules();
        $validActions = array_keys($modules[$moduleKey]['actions'] ?? ['view' => 'Lihat']);

        if (is_string($raw)) {
            if ($raw === self::ACCESS_NONE || $raw === '') {
                return [];
            }
            if ($raw === self::ACCESS_CRUD) {
                return array_values(array_diff($validActions, ['edit_info']));
            }
            if ($raw === self::ACCESS_VIEW) {
                return array_values(array_intersect($validActions, ['view', 'export']));
            }

            return [];
        }

        if (! is_array($raw)) {
            return [];
        }

        $chosen = [];
        foreach ($raw as $k => $v) {
            if (is_int($k) && is_string($v)) {
                $chosen[] = $v;
            } elseif (is_string($k) && filter_var($v, FILTER_VALIDATE_BOOLEAN)) {
                $chosen[] = $k;
            }
        }

        $filtered = array_values(array_intersect($validActions, array_unique($chosen)));
        if (! in_array('view', $filtered, true)) {
            return [];
        }

        return $filtered;
    }

    /**
     * @param  list<string>  $actions
     */
    private function actionsToSummaryLevel(string $moduleKey, array $actions): string
    {
        if (! in_array('view', $actions, true)) {
            return self::ACCESS_NONE;
        }

        $modules = $this->modules();
        if (empty($modules[$moduleKey]['supports_crud'])) {
            return self::ACCESS_VIEW;
        }

        foreach (self::WRITE_ACTIONS as $writeAction) {
            if (in_array($writeAction, $actions, true)) {
                return self::ACCESS_CRUD;
            }
        }

        return self::ACCESS_VIEW;
    }
}
