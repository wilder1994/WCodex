<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Support\Access\ModuleAccess;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    public const ROLE_ADMIN = 'ADMIN';

    public const ROLE_RESPONSABLE = 'RESPONSABLE';

    public const ROLE_AUDITOR = 'AUDITOR';

    public const ROLE_ALMACEN = 'ALMACEN';

    public const KIND_PLATFORM = 'platform';

    public const KIND_FIELD = 'field';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'first_name',
        'last_name',
        'email',
        'document_type',
        'document',
        'phone',
        'photo_path',
        'password',
        'must_change_password',
        'role',
        'account_kind',
        'zone',
        'field_owner_id',
        'field_shared',
        'field_day_start',
        'field_day_end',
        'field_period_months',
        'field_period_start',
        'field_access_secret',
        'field_notified_period',
        'position_id',
        'is_active',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    /**
     * @var array<string, string>|null
     */
    private ?array $moduleLevelsCache = null;

    protected $hidden = [
        'password',
        'remember_token',
        'field_access_secret',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'must_change_password' => 'boolean',
        'field_shared' => 'boolean',
        'field_period_start' => 'date',
        'is_active' => 'boolean',
        'is_support' => 'boolean',
    ];

    /**
     * @return array<string, string>
     */
    public static function documentTypeLabels(): array
    {
        return collect(Client::documentTypeLabels())->except('NIT')->all();
    }

    public function portraitUrl(): ?string
    {
        return $this->photo_path && $this->exists
            ? route('users.portrait', $this).'?v='.($this->updated_at?->timestamp ?? 0)
            : null;
    }

    public function position()
    {
        return $this->belongsTo(Position::class);
    }

    public function moduleGrants()
    {
        return $this->hasMany(UserModuleGrant::class);
    }

    /**
     * Rol con nombre visible, igual que en Zentra.
     *
     * @return array<string, string>
     */
    public static function roleLabels(): array
    {
        return [
            self::ROLE_ADMIN => __('Administrador'),
            self::ROLE_RESPONSABLE => __('Responsable'),
            self::ROLE_AUDITOR => __('Auditor'),
            self::ROLE_ALMACEN => __('Almacén (Chalecos)'),
        ];
    }

    public function roleLabel(): string
    {
        if ($this->isSupport()) {
            return __('Soporte');
        }

        return self::roleLabels()[$this->role] ?? (string) $this->role;
    }

    /**
     * Usuarios visibles en directorios, selects y reportes de personas.
     */
    public function scopeDirectoryVisible(Builder $query): Builder
    {
        return $query->where($query->getModel()->getTable().'.is_support', false);
    }

    /**
     * Administradores operativos (no cuenta de soporte).
     */
    public function scopeOperationalAdmins(Builder $query): Builder
    {
        return $query->directoryVisible()->where('role', self::ROLE_ADMIN);
    }

    public function scopePlatformDirectory(Builder $query): Builder
    {
        return $query->directoryVisible()->where('account_kind', self::KIND_PLATFORM);
    }

    /**
     * Matriz efectiva: la guardada para el usuario o, si no tiene, la del rol.
     *
     * @return array<string, string>
     */
    public function moduleLevels(): array
    {
        if ($this->hasFullAccess()) {
            return ModuleAccess::defaultsForRole(self::ROLE_ADMIN);
        }

        if ($this->moduleLevelsCache !== null) {
            return $this->moduleLevelsCache;
        }

        $levels = ModuleAccess::defaultsForRole($this->role);
        $grants = $this->relationLoaded('moduleGrants') ? $this->moduleGrants : $this->moduleGrants()->get();

        if ($grants->isNotEmpty()) {
            $levels = array_fill_keys(ModuleAccess::keys(), ModuleAccess::NONE);

            foreach ($grants as $grant) {
                if (array_key_exists($grant->module, $levels) && ModuleAccess::isValidLevel($grant->level)) {
                    $levels[$grant->module] = $grant->level;
                }
            }
        }

        return $this->moduleLevelsCache = $levels;
    }

    public function moduleLevel(string $module): string
    {
        return $this->moduleLevels()[$module] ?? ModuleAccess::NONE;
    }

    public function canViewModule(string $module): bool
    {
        return $this->moduleLevel($module) !== ModuleAccess::NONE;
    }

    public function canManageModule(string $module): bool
    {
        return $this->moduleLevel($module) === ModuleAccess::MANAGE;
    }

    /**
     * @param  array<string, string>  $levels
     */
    public function syncModuleLevels(array $levels): void
    {
        $this->moduleGrants()->delete();

        foreach (ModuleAccess::keys() as $module) {
            $level = $levels[$module] ?? ModuleAccess::NONE;

            if ($level !== ModuleAccess::NONE && ModuleAccess::isValidLevel($level)) {
                $this->moduleGrants()->create(['module' => $module, 'level' => $level]);
            }
        }

        $this->moduleGrants()->firstOrCreate(['module' => '_matrix'], ['level' => 'set']);
        $this->moduleLevelsCache = null;
        $this->unsetRelation('moduleGrants');
    }

    public function clients()
    {
        return $this->belongsToMany(Client::class, 'user_clients')->withTimestamps();
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isSupport(): bool
    {
        return (bool) $this->is_support;
    }

    public function isDirectoryVisible(): bool
    {
        return ! $this->isSupport();
    }

    public function hasFullAccess(): bool
    {
        return $this->isAdmin() || $this->isSupport();
    }

    public function directoryDisplayName(): string
    {
        return $this->isSupport() ? __('Sistema') : (string) $this->name;
    }

    /**
     * Nombre que puede verse en avisos y tiempo real. La cuenta de soporte no se identifica.
     */
    public static function actorLabelFor(mixed $actor): string
    {
        if (! $actor instanceof self) {
            return 'System';
        }

        return $actor->isSupport() ? (string) __('Sistema') : (string) $actor->name;
    }

    protected static function booted(): void
    {
        static::saving(function (User $user): void {
            if (! $user->is_support) {
                return;
            }

            $taken = static::query()->where('is_support', true);
            if ($user->exists) {
                $taken->whereKeyNot($user->id);
            }

            if ($taken->exists()) {
                throw new \RuntimeException('Ya existe la cuenta de soporte.');
            }
        });
    }

    public function isField(): bool
    {
        return $this->account_kind === self::KIND_FIELD;
    }

    public function fieldAccessOpen(): bool
    {
        return \App\Support\FieldAccessSchedule::isOpen($this);
    }

    /**
     * Guarda cifrada la contraseña vigente del usuario de campo para poder incluirla en los avisos de habilitación.
     */
    public function rememberFieldPassword(?string $plain): void
    {
        $this->forceFill([
            'field_access_secret' => $plain !== null && $plain !== '' ? \Illuminate\Support\Facades\Crypt::encryptString($plain) : null,
        ])->save();
    }

    public function fieldPasswordPlain(): ?string
    {
        if (! $this->field_access_secret) {
            return null;
        }

        try {
            return \Illuminate\Support\Facades\Crypt::decryptString($this->field_access_secret);
        } catch (\Throwable) {
            return null;
        }
    }

    public function fieldOwner()
    {
        return $this->belongsTo(self::class, 'field_owner_id');
    }

    public function fieldSharedResponsibles()
    {
        return $this->belongsToMany(self::class, 'field_user_responsibles', 'field_user_id', 'responsible_user_id')->withTimestamps();
    }

    public function fieldWeapons()
    {
        return $this->belongsToMany(Weapon::class, 'field_user_weapons', 'field_user_id', 'weapon_id')
            ->withPivot('assigned_by_user_id')
            ->withTimestamps();
    }

    public function canAssignFieldUser(self $actor): bool
    {
        if (! $this->isField() || ! $this->is_active) {
            return false;
        }

        if ($actor->isAdmin()) {
            return true;
        }

        if (! $actor->isResponsibleLevelOne()) {
            return false;
        }

        if ((int) $this->field_owner_id === (int) $actor->id) {
            return true;
        }

        return $this->field_shared
            && $this->fieldSharedResponsibles()->where('users.id', $actor->id)->exists();
    }

    public function isResponsible(): bool
    {
        return $this->role === self::ROLE_RESPONSABLE && ! $this->isField();
    }

    public function isAuditor(): bool
    {
        return $this->role === self::ROLE_AUDITOR;
    }

    public function isAlmacen(): bool
    {
        return $this->role === self::ROLE_ALMACEN;
    }

    public function canAccessVestModule(): bool
    {
        return $this->isAdmin()
            || $this->isResponsible()
            || $this->isAuditor()
            || $this->isAlmacen();
    }

    public function hasGlobalVestScope(): bool
    {
        return $this->isAdmin() || $this->isAuditor() || $this->isAlmacen();
    }

    public function canManageAllVests(): bool
    {
        return $this->isAdmin() || $this->isAlmacen();
    }

    /**
     * Antiguo nivel de responsabilidad, derivado de la matriz: Gestionar armas = 1, Ver armas = 2.
     */
    public function responsibilityLevelNumber(): ?int
    {
        return match ($this->moduleLevel('weapons')) {
            ModuleAccess::MANAGE => 1,
            ModuleAccess::VIEW => 2,
            default => null,
        };
    }

    public function isResponsibleLevelOne(): bool
    {
        return $this->isResponsible() && $this->responsibilityLevelNumber() === 1;
    }

    public function hasClientInPortfolio(int $clientId): bool
    {
        return $this->clients()->whereKey($clientId)->exists();
    }

    /**
     * Responsable válido para custodia/taller en un cliente: nivel 1 con cartera o ADMIN con cartera.
     */
    public function isCustodyResponsibleForClient(int $clientId): bool
    {
        if ($clientId <= 0 || ! $this->hasClientInPortfolio($clientId)) {
            return false;
        }

        return $this->isResponsibleLevelOne() || $this->isAdmin();
    }

    public function isResponsibleReadOnly(): bool
    {
        return $this->isResponsible() && $this->responsibilityLevelNumber() === 2;
    }

    public function isReadOnlyOperator(): bool
    {
        return $this->isAuditor() || $this->isResponsibleReadOnly();
    }
}

