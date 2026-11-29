<?php
// app/Models/Identity/User.php 

namespace App\Models\Identity;

use App\Enums\Identity\UserStatus;
use App\Models\Concerns\HasAuditUsers;
use App\Models\Contact\Email;
use App\Models\EntityStructures\Role;
use App\Models\EntityStructures\UserRole;
use App\Models\People\Person;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOne; 
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * User
 */
class User extends Authenticatable
{
    use HasFactory;
    use HasUuids;
    use Notifiable;
    use HasAuditUsers;

    protected $fillable = [
        'person_id',
        'username',
        'login_email_id',
        'password',
        'preferred_locale',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * casts
     *
     * @return array
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'status' => UserStatus::class,
        ];
    }

    /**
     * person
     * 
     * Person associated with the user. 
     *
     * @return BelongsTo
     */
    public function person(): BelongsTo
    {
        return $this->belongsTo(Person::class);
    }
    
    /**
     * loginEmail
     * 
     * Login email associated with the user. 
     *
     * @return BelongsTo
     */
    public function loginEmail(): BelongsTo
    {
        return $this->belongsTo(Email::class, 'login_email_id'); 
    }

    /**
     * statistics
     * 
     * Statistics associated with the user. 
     *
     * @return HasOne
     */
    public function statistics(): HasOne
    {
        return $this->hasOne(UserStatistic::class); 
    }

    /**
     * User role methods
     */

    /**
     * roles
     * 
     * Roles assigned directly to the user. 
     * Assignments can be global or scoped to a club or stable. 
     *
     * @return BelongsToMany
     */
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(
            Role::class,
            'user_roles',
            'user_id',
            'role_id'
        )
            ->using(UserRole::class)
            ->withPivot([
                'id', 
                'club_id',
                'stable_id',
                'created_by',
                'updated_by',
            ])
            ->withTimestamps();
    }

    /**
     * hasRole
     * 
     * Check whether the user has a specific role. 
     * Checks all assignments, regardless of scope. 
     *
     * @param string $role
     * @return bool
     */
    public function hasRole(string $role): bool
    {
        return $this->roles()
            ->where('name', $role)
            ->exists();
    }

    /**
     * hasAnyRole
     * 
     * Check whether the user has at least one of the specified roles. 
     *
     * @param array $roles
     * @return bool
     */
    public function hasAnyRole(array $roles): bool
    {
        return $this->roles()
            ->whereIn('name', $roles)
            ->exists();
    }

    /**
     * isSuperAdmin
     * 
     * Check whether the user has the global super administrator role.
     *
     * @return bool
     */
    public function isSuperAdmin(): bool
    {
        return $this->roles()
            ->where('name', Role::SUPER_ADMIN)
            ->wherePivotNull('club_id')
            ->wherePivotNull('stable_id')
            ->exists();
    }

    /**
     * isAdmin
     * 
     * Check whether the user has the global administrator role. 
     *
     * @return bool
     */
    public function isAdmin(): bool
    {
        return $this->roles()
            ->where('name', Role::ADMIN)
            ->wherePivotNull('club_id')
            ->wherePivotNull('stable_id')
            ->exists() || $this->isSuperAdmin();
    }

    /**
     * isAdminForClub
     * 
     * Check whether the user is an administrator of a specific club.
     *
     * @param string $clubId
     * @return bool
     */
    public function isAdminForClub(string $clubId): bool 
    {
        return $this->isSuperAdmin() 
            || $this->roles()
                ->where('name', Role::ADMIN)
                ->wherePivot('club_id', $clubId)
                ->wherePivotNull('stable_id')
                ->exists(); 
    }

    /**
     * isAdminForStable
     * 
     * Check whether the user is an administrator of a specific stable.
     *
     * @param string $stableId
     * @return bool
     */
    public function isAdminForStable(string $stableId): bool 
    {
        return $this->isSuperAdmin() 
            || $this->roles()
                ->where('name', Role::ADMIN)
                ->wherePivot('stable_id', $stableId)
                ->wherePivotNull('club_id')
                ->exists(); 
    }

    /**
     * User status methods
     */

    /**
     * isActive
     * 
     * Check whether the user is active. 
     *
     * @return bool
     */
    public function isActive(): bool
    {
        return $this->status === UserStatus::ACTIVE;
    }

    /**
     * isInactive
     * 
     * Check whether the user is inactive. 
     *
     * @return bool
     */
    public function isInactive(): bool
    {
        return $this->status === UserStatus::INACTIVE;
    }

    /**
     * isBlocked
     * 
     * Check whether the user is blocked. 
     *
     * @return bool
     */
    public function isBlocked(): bool
    {
        return $this->status === UserStatus::BLOCKED;
    }

    /**
     * isBanned
     * 
     * Check whether the user is banned. 
     *
     * @return bool
     */
    public function isBanned(): bool
    {
        return $this->status === UserStatus::BANNED;
    }

    /**
     * isClosed
     * 
     * Check whether the user is closed. 
     *
     * @return bool
     */
    public function isClosed(): bool
    {
        return $this->status === UserStatus::CLOSED;
    }
}
