<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

class NewUser extends Model
{
    use HasFactory;
    protected $table = 'users';
    protected $fillable = [
        'name',
        'first_name',
        'middle_name',
        'last_name',
        'suffix',
        'tel_no',
        'cp_no',
        'email',
        'username',
        /** Start Privilege */
        'Profile', // 0 Admin ; 1 Parent ; 2 Student
        'Parents',
        'Users',
        'Students',
        'Enrollments',
        'Fees',
        'Payments',
        'Super_Admin',
        /** End Privilege */
        'email_verified_at',
        'password',
        'uuid',
        'is_active',
        'is_deleted',
        'created_by',
        'updated_by',
    ];

    // Validation rules
    public static function rules($id = null, $profile = null)
    {
        $rules = [
            'first_name' => [
                'required',
                'max:50',
            ],
            'last_name' => [
                'required',
                'max:50',
            ],
            'username' => [
                'required',
                'max:50',
                Rule::unique('users')->where('Profile', 2)->ignore($id)
            ],
        ];

        // Email uniqueness based on profile
        if ($profile == 2) { // Student profile
            $rules['email'] = [
                'required',
                'email',
                'max:255',
                Rule::unique('users')->where('Profile', 2)->ignore($id),
            ];
        } elseif ($profile == 1) { // Parent profile
            $rules['email'] = [
                'required',
                'email',
                'max:255',
                Rule::unique('users')->where('Profile', 1)->ignore($id),
            ];
        } else {
            // Default for other profiles
            $rules['email'] = [
                'required',
                'email',
                'max:255',
                Rule::unique('users')->ignore($id, 'uuid'),
            ];
        }

        // if ($profile == null) {
        //     $rules['profile'] = ['required'];
        // }

        return $rules;
    }

    // Custom error messages
    public static $messages = [
        // Add other custom error messages as needed
    ];
}
