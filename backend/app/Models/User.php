<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    public const ROLE_CUSTOMER = 'customer';

    public const CUSTOMER_SESSION_DAYS = 30;

    public const STAFF_ROLES = ['admin', 'manager', 'staff'];

    protected $fillable = [
        'name',
        'email',
        'password',
        'google_id',
        'role', // admin, manager, staff, customer
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Signs a customer in on one browser.
     *
     * @return array{status: string, token: string, user: array<string, string>}
     */
    public function startCustomerSession(): array
    {
        return [
            'status' => 'success',
            'token' => $this->createToken('customer-token', ['*'], now()->addDays(self::CUSTOMER_SESSION_DAYS))->plainTextToken,
            'user' => $this->only(['name', 'email']),
        ];
    }

    public function isStaff(): bool
    {
        return in_array($this->role, self::STAFF_ROLES, true);
    }

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
}
