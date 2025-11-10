<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Parents extends Model
{
    use HasFactory;

    protected $table = 'parent_infos';

    protected $fillable = [
        'user_id',
        'first_name',
        'middle_name',
        'last_name',
        'suffix',
        'birthdate',
        'gender',
        'civil_status',
        'occupation',
        'house_no',
        'street_name',
        'barangay',
        'city',
        'province',
        'telephone',
        'cellphone',
        'email',
        'uuid',
        'created_by',
        'updated_by',
        'is_active',
        'is_deleted',
    ];

    /**
     * The parent belongs to a user account
     */
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * The parent belongs to a user account (alias for user)
     */
    public function parent()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Students linked to this parent
     */
    public function students()
    {
        return $this->hasMany(Students::class, 'parent_user_id', 'id');
    }

    // Validation rules
    public static function rules($id = null)
    {
        $rules = [
            'occupation' => [
                'nullable',
                'string',
                'max:255',
            ],
        ];

        return $rules;
    }

    // Custom error messages
    public static $messages = [];
}
