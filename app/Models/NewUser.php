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
                Rule::unique('users')->where(function ($query) use ($id) {
                    return $query->where('uuid', '!=', $id);
                }),
            ],
            'email' => [
                'required',
                'max:255',
                Rule::unique('users')->where(function ($query) use ($id) {
                    return $query->where('uuid', '!=', $id);
                }),
            ],
        ];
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
