<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Throwable;

class License extends Model
{
    public const CACHE_KEY = 'licenses.current';

    public const STATUS_TRIAL = 'trial';

    public const STATUS_ACTIVE = 'active';

    public const STATUS_SUSPENDED = 'suspended';

    public const STATUS_EXPIRED = 'expired';

    protected $fillable = [
        'status',
        'trial_ends_at',
        'expires_at',
        'white_label_enabled',
        'company_label',
        'notes',
        'updated_by',
    ];

    protected $casts = [
        'trial_ends_at' => 'datetime',
        'expires_at' => 'datetime',
        'white_label_enabled' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget(self::CACHE_KEY));
        static::deleted(fn () => Cache::forget(self::CACHE_KEY));
    }

    /**
     * @return list<string>
     */
    public static function statuses(): array
    {
        return [
            self::STATUS_TRIAL,
            self::STATUS_ACTIVE,
            self::STATUS_SUSPENDED,
            self::STATUS_EXPIRED,
        ];
    }

    public static function current(): self
    {
        try {
            $id = Cache::rememberForever(self::CACHE_KEY, function () {
                return Schema::hasTable('licenses')
                    ? static::query()->value('id')
                    : null;
            });
        } catch (Throwable) {
            $id = null;
        }

        $license = $id ? static::query()->find($id) : null;

        return $license ?? new static([
            'status' => self::STATUS_ACTIVE,
            'white_label_enabled' => false,
        ]);
    }

    public static function firstOrCreateSingleton(): self
    {
        return static::query()->first()
            ?? static::query()->create([
                'status' => self::STATUS_TRIAL,
                'white_label_enabled' => false,
                'trial_ends_at' => now()->addDays(14),
            ]);
    }

    public function updatedBy()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function allowsWhiteLabel(): bool
    {
        return (bool) $this->white_label_enabled && $this->isUsable();
    }

    public function isUsable(): bool
    {
        if ($this->status === self::STATUS_SUSPENDED || $this->status === self::STATUS_EXPIRED) {
            return false;
        }

        if ($this->status === self::STATUS_TRIAL) {
            return $this->trial_ends_at === null || $this->trial_ends_at->isFuture();
        }

        if ($this->status === self::STATUS_ACTIVE && $this->expires_at !== null) {
            return $this->expires_at->isFuture();
        }

        return $this->status === self::STATUS_ACTIVE;
    }

    public function blockReason(): ?string
    {
        if ($this->isUsable()) {
            return null;
        }

        return match (true) {
            $this->status === self::STATUS_SUSPENDED => __('La licencia de esta instalación está suspendida.'),
            $this->status === self::STATUS_EXPIRED => __('La licencia de esta instalación expiró.'),
            $this->status === self::STATUS_TRIAL && $this->trial_ends_at instanceof Carbon && $this->trial_ends_at->isPast()
                => __('El período de prueba terminó. Contacte a Arzen para activar la licencia.'),
            $this->status === self::STATUS_ACTIVE && $this->expires_at instanceof Carbon && $this->expires_at->isPast()
                => __('La licencia expiró. Contacte a Arzen para renovarla.'),
            default => __('El acceso a esta instalación no está disponible.'),
        };
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_TRIAL => __('Prueba'),
            self::STATUS_ACTIVE => __('Activa'),
            self::STATUS_SUSPENDED => __('Suspendida'),
            self::STATUS_EXPIRED => __('Expirada'),
            default => (string) $this->status,
        };
    }
}
