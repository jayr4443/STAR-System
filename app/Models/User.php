<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use LdapRecord\Laravel\Auth\HasLdapUser;
use LdapRecord\Laravel\Auth\LdapAuthenticatable;
use LdapRecord\Laravel\Auth\AuthenticatesWithLdap;

class User extends Authenticatable implements LdapAuthenticatable
{
    protected $table = 'tbl_users';

    use HasApiTokens;
    use HasFactory;
    use Notifiable;
    use AuthenticatesWithLdap;
    use HasLdapUser;

    protected $fillable = [
        'name',
        'email',
        'username',
        'password',
        'company',
        'position',
        'department',
        'employee_id',
        'role_id',
        'is_active',
        'guid',
        'domain',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'is_active'         => 'boolean',
    ];

    public function role()
    {
        return $this->belongsTo(Role::class);
    }

    public function bookings()
    {
        return $this->hasMany(Booking::class, 'created_by');
    }

    public function hasRole(string|array $roles): bool
    {
        if (is_string($roles)) {
            $roles = [$roles];
        }
        return in_array($this->role?->slug, $roles);
    }

public function isAdmin(): bool
{
    return $this->hasRole('admin');
}

public function isSalesAdmin(): bool
{
    return $this->hasRole(['admin', 'sales_admin']);
}

public function isWarehouse(): bool
{
    return $this->hasRole(['admin', 'warehouse']);
}

public function isDpc(): bool
{
    return $this->hasRole(['admin', 'dpc']);
}

public function isFinance(): bool
{
    return $this->hasRole(['admin', 'finance']);
}

public function isIndustrial(): bool
{
    return $this->hasRole(['admin', 'industrial']);
}

public function isFairbanks(): bool
{
    return $this->hasRole(['admin', 'fairbanks']);
}

public function isProjects(): bool
{
    return $this->hasRole(['admin', 'projects']);
}

public function isService(): bool
{
    return $this->hasRole(['admin', 'service']);
}

public function isNewMarket(): bool
{
    return $this->hasRole(['admin', 'new_market']);
}

public function isWebSales(): bool
{
    return $this->hasRole(['admin', 'web_sales']);
}

public function isCmcu(): bool
{
    return $this->hasRole(['admin', 'cmcu']);
}

    /** Query scope: User::role('dpc')->get() */
public function scopeWithRoleSlug($query, string|array $slugs)
{
    $slugs = is_array($slugs) ? $slugs : [$slugs];

    return $query->whereHas('role', function ($q) use ($slugs) {
        $q->whereIn('slug', $slugs);
    });
}
    /**
     * Override so Laravel's Notifiable trait writes to tbl_notifications
     * (keeping this project's tbl_ naming convention) instead of the
     * default `notifications` table.
     */
    public function notifications()
    {
        return $this->morphMany(\App\Models\DatabaseNotification::class, 'notifiable')
            ->orderBy('created_at', 'desc');
    }
}