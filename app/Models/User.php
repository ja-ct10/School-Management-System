<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'first_name',
        'middle_name',
        'last_name',
        'tel_no',
        'cp_no',
        'email',
        'username',
        'password',
        'Profile',
        'Parents',
        'Users',
        'Students',
        'Enrollments',
        'Fees',
        'Payments',
        'Super_Admin',
        'uuid',
        'is_active',
        'is_deleted',
        'created_by',
        'updated_by',
        'token_api',
        'email_verified_at',
        'email_verification_token',
        'email_verification_token_expires_at'
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
    ];

    // --------------------
    // Relationships
    // --------------------

    /**
     * Parent info (one-to-one)
     */
    public function parentInfo()
    {
        return $this->hasOne(Parents::class);
    }

    /**
     * Student info (one-to-one)
     */
    public function studentInfo()
    {
        return $this->hasOne(Students::class);
    }

    /**
     * Enrollments for a student (one-to-many)
     */
    public function enrollments()
    {
        return $this->hasMany(Enrollments::class, 'student_id');
    }

    /**
     * Students of this parent (one-to-many)
     */
    public function students()
    {
        return $this->hasMany(User::class, 'parent_id', 'id'); // parent_id column in users table
    }
}
