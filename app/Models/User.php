<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use App\Models\Cart;
use App\Models\Review;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'avatar',
        'phone',
        'address',
        'address_line1',
        'address_line2',
        'postal_code',
        'city',
        'country',
        'customer_type',
        'newsletter_opt_in',
        'cart_reminders',
        'role',
        'permissions',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'newsletter_opt_in' => 'boolean',
            'cart_reminders' => 'boolean',
            'cart_reminder_for' => 'datetime',
            'cart_reminders_sent' => 'integer',
            'two_factor_enabled_at' => 'datetime',
            'permissions' => 'array',
            'can_report_issues' => 'boolean',
        ];
    }

    public function cartItems()
    {
        return $this->hasMany(Cart::class);
    }

    public function reviews()
    {
        return $this->hasMany(Review::class);
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    /** The admin sections a staff member can be given, in menu order. */
    public const PERMISSIONS = ['orders', 'returns', 'products', 'reviews', 'messages', 'coupons', 'newsletter', 'reports'];

    /**
     * The owner: everything in the admin panel, including users, staff,
     * background emails and the activity log.
     */
    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isStaff(): bool
    {
        return $this->role === 'staff';
    }

    /** Owner or staff: may open the admin panel at all. */
    public function canAccessAdmin(): bool
    {
        return $this->isAdmin() || $this->isStaff();
    }

    /** May use one admin section (see PERMISSIONS); the owner may use all. */
    public function canManage(string $section): bool
    {
        if ($this->isAdmin()) {
            return true;
        }

        return $this->isStaff() && in_array($section, $this->permissions ?? [], true);
    }

    /**
     * Two-step verification (a code by email at login) is for the admin
     * panel only: the owner and staff.
     */
    public function usesTwoFactor(): bool
    {
        return $this->canAccessAdmin() && $this->two_factor_enabled_at !== null;
    }

    /**
     * Profile photo URL on the media disk (local or R2), or null.
     */
    public function avatarUrl(): ?string
    {
        return \App\Support\Media::url($this->avatar);
    }

    /**
     * Branded, localised reset email instead of Laravel's default
     * notification (English, left-to-right).
     */
    public function sendPasswordResetNotification($token): void
    {
        \Illuminate\Support\Facades\Mail::to($this->email, $this->name)
            ->send(new \App\Mail\PasswordResetEmail($this, $token, app()->getLocale()));
    }
}
