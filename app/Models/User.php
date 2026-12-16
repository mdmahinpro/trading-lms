<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    public const PENDING = 'pending';
    public const APPROVED = 'approved';
    public const REJECTED = 'rejected';

    protected $fillable = [
        'name',
        'email',
        'phone',
        'password',
        'status',
        'is_admin',
        'approved_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'approved_at' => 'datetime',
            'password' => 'hashed',
            'is_admin' => 'boolean',
        ];
    }

    public function isApproved(): bool
    {
        return $this->status === self::APPROVED;
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    public function approvedEnrollments(): HasMany
    {
        return $this->enrollments()->where('status', Enrollment::APPROVED);
    }

    public function progress(): HasMany
    {
        return $this->hasMany(LessonProgress::class);
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }

    /** Certificates issued to this user. */
    public function certificates(): HasMany
    {
        return $this->hasMany(Certificate::class);
    }

    /** Lessons completed by this user. */
    public function completedLessonIds(): array
    {
        return $this->progress()->whereNotNull('completed_at')->pluck('lesson_id')->all();
    }

    /** Total watch time in seconds across all lessons. */
    public function totalWatchSeconds(): int
    {
        return (int) $this->progress()->sum('watch_seconds');
    }

    /**
     * Send the password reset link.
     *
     * Laravel's password broker calls this to build the emailed link. The
     * site owner manages the site without a developer, so recovering a
     * forgotten password must not need a terminal.
     */
    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new \App\Notifications\ResetPasswordNotification($token));
    }
}
