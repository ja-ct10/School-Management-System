<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\User;
use App\Models\Students;

class Parents extends Model
{
    use HasFactory;

    protected $table = 'parent_infos';

    protected $fillable = [
        'user_id',
        'gender',
        'civil_status',
        'occupation',
        'house_no',
        'street_name',
        'barangay',
        'city_municipality',
        'province',
        'address',
        'house_no_street',
        'uuid',
        'created_by',
        'updated_by',
    ];

    /**
     * The parent belongs to a user account
     */
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Students linked to this parent
     */
    public function students()
    {
        return $this->hasMany(Students::class, 'parent_user_id', 'id');
        /* return $this->hasMany(Students::class, 'parent_info_id', 'id'); */
    }

    // Validation rules
    public static function rules($id = null)
    {
        $rules = [
            'gender' => [
                'required',
                'string',
                'in:Male,Female',
            ],
            'civil_status' => [
                'required',
                'string',
                'in:Single,Married,Widowed,Divorced',
            ],
            'occupation' => [
                'nullable',
                'string',
                'max:255',
                'regex:/^[a-zA-Z\s\-\.]+$/',
            ],
            'house_no' => [
                'nullable',
                'string',
                'max:255',
                'regex:/^[a-zA-Z0-9\s\-\.\,\#]+$/',
            ],
            'street_name' => [
                'nullable',
                'string',
                'max:255',
                'regex:/^[a-zA-Z0-9\s\-\.\,\#]+$/',
            ],
            'barangay' => [
                'nullable',
                'string',
                'max:255',
                'regex:/^[a-zA-Z\s\-\.]+$/',
            ],
            'city_municipality' => [
                'nullable',
                'string',
                'max:255',
                'regex:/^[a-zA-Z\s\-\.]+$/',
            ],
            'province' => [
                'nullable',
                'string',
                'max:255',
                'regex:/^[a-zA-Z\s\-\.]+$/',
            ],
            'address' => [
                'nullable',
                'string',
                'max:500',
            ],
            'uuid' => [
                'nullable',
                'uuid',
            ],
            'created_by' => [
                'nullable',
                'integer',
                'exists:users,id',
            ],
            'updated_by' => [
                'nullable',
                'integer',
                'exists:users,id',
            ],
        ];

        return $rules;
    }

    // Custom error messages
    public static $messages = [];
}
