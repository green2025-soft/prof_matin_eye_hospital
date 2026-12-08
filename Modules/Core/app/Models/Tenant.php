<?php

namespace Modules\Core\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Storage;
use Modules\Core\Models\Concerns\HasCrudContract;
use Modules\Core\Policies\TenantPolicy;
use Modules\Core\Services\ContextCache;
use Spatie\Multitenancy\Models\Tenant as BaseTenant;

#[Fillable(['name', 'slug', 'address', 'phone', 'has_branches'])]
#[Hidden(['database_token', 'database_username', 'database_password'])]
#[UsePolicy(TenantPolicy::class)]
class Tenant extends BaseTenant
{
    use HasCrudContract;

    public const STATUS_PENDING = 'pending';

    public const STATUS_PROVISIONING = 'provisioning';

    public const STATUS_ACTIVE = 'active';

    public const STATUS_FAILED = 'failed';

    public const STATUS_SUSPENDED = 'suspended';

    public const STATUS_DELETING = 'deleting';

    public const STATUSES = [
        self::STATUS_PENDING => 'Pending',
        self::STATUS_PROVISIONING => 'Provisioning',
        self::STATUS_ACTIVE => 'Active',
        self::STATUS_FAILED => 'Failed',
        self::STATUS_SUSPENDED => 'Suspended',
        self::STATUS_DELETING => 'Deleting',
    ];

    protected $attributes = ['status' => self::STATUS_PENDING, 'has_branches' => false];

    protected array $exposed = ['id', 'name', 'slug', 'owner_email', 'address', 'phone', 'logo_path', 'has_branches', 'status', 'created_at'];

    protected array $filterable = ['status' => self::STATUSES];

    protected array $listWith = ['domains:id,tenant_id,domain'];

    protected array $exposedRelations = ['domains' => ['id', 'tenant_id', 'domain']];

    protected static function booted(): void
    {
        $clearContext = static fn (self $tenant) => app(ContextCache::class)->flush($tenant->getConnectionName(), 'tenant-domains');
        static::saved($clearContext);
        static::deleted($clearContext);
    }

    public function domains(): HasMany
    {
        return $this->hasMany(Domain::class);
    }

    public function smsAccount(): HasOne
    {
        return $this->hasOne(SmsAccount::class);
    }

    public function subscription(): HasOne
    {
        return $this->hasOne(Subscription::class);
    }

    protected function casts(): array
    {
        return ['has_branches' => 'boolean', 'database_username' => 'encrypted', 'database_password' => 'encrypted'];
    }

    public function getLogoUrlAttribute(): ?string
    {
        return $this->logo_path === null ? null : Storage::disk('public')->url($this->logo_path);
    }

    public function isReady(): bool
    {
        return in_array($this->status, [self::STATUS_ACTIVE, self::STATUS_SUSPENDED], true);
    }

    public function statusOptions(): array
    {
        return $this->isReady()
            ? array_intersect_key(self::STATUSES, array_flip([self::STATUS_ACTIVE, self::STATUS_SUSPENDED]))
            : [$this->status => self::STATUSES[$this->status] ?? ucfirst($this->status)];
    }
}
