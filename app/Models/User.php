<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Services\UserPermissionService;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ALLOWED_MARSLITE_ROLES = ['superadmin', 'admin', 'guest'];

    protected $fillable = ['name', 'username', 'password', 'role', 'permissions', 'is_active'];

    public function canAccessMarsLite(): bool
    {
        return in_array($this->role, self::ALLOWED_MARSLITE_ROLES, true);
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === 'superadmin';
    }

    public function isAdmin(): bool
    {
        return in_array($this->role, ['admin', 'superadmin'], true);
    }

    public function isTrainer(): bool
    {
        return $this->role === 'trainer';
    }

    public function isManajemen(): bool
    {
        return $this->role === 'manajemen';
    }

    public function isLegal(): bool
    {
        return $this->role === 'legal';
    }

    public function isReadOnly(?string $module = null): bool
    {
        if ($this->isSuperAdmin()) {
            return false;
        }

        if ($module !== null) {
            return $this->moduleAccess($module) === UserPermissionService::ACCESS_VIEW;
        }

        if (app()->bound('request')) {
            $detected = app(UserPermissionService::class)->detectModuleFromRequest(request());
            if ($detected !== null) {
                return $this->moduleAccess($detected) === UserPermissionService::ACCESS_VIEW;
            }
        }

        return in_array($this->role, ['trainer', 'manajemen', 'legal'], true);
    }

    public function hasCustomPermissions(): bool
    {
        return is_array($this->permissions) && $this->permissions !== [];
    }

    public function moduleAccess(string $module): string
    {
        return app(UserPermissionService::class)->resolveAccess($this, $module);
    }

    public function canViewModule(string $module): bool
    {
        return in_array($this->moduleAccess($module), [
            UserPermissionService::ACCESS_VIEW,
            UserPermissionService::ACCESS_CRUD,
        ], true);
    }

    public function canCrudModule(string $module): bool
    {
        return $this->moduleAccess($module) === UserPermissionService::ACCESS_CRUD;
    }

    public function canAction(string $module, string $action): bool
    {
        return app(UserPermissionService::class)->canUserAction($this, $module, $action);
    }

    /**
     * @return list<string>
     */
    public function enabledActions(string $module): array
    {
        return app(UserPermissionService::class)->resolveUserActions($this, $module);
    }

    public function isGuest(): bool
    {
        return $this->role === 'guest';
    }

    public function isActive(): bool
    {
        return (bool) $this->is_active;
    }

    public function monitoringReports(): HasMany
    {
        return $this->hasMany(MonitoringReport::class);
    }

    public function praMonitoringReports(): HasMany
    {
        return $this->hasMany(PraMonitoringReport::class);
    }

    public function reMonitoringReports(): HasMany
    {
        return $this->hasMany(ReMonitoringReport::class);
    }

    public function evaluasiReports(): HasMany
    {
        return $this->hasMany(EvaluasiReport::class);
    }

    public function results(): HasMany
    {
        return $this->hasMany(Result::class);
    }

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'permissions' => 'array',
        ];
    }
}
