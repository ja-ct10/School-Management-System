<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

class Payments extends Model
{
    use HasFactory;
    protected $table = 'payments';

    protected $fillable = [
        'enrollment_fee_id',
        'amount',
        'mop_id',

        'uuid',
        'created_by',
        'updated_by',
        'is_active',
        'is_deleted',
    ];

    // Validation rules
    public static function rules($id = null)
    {
        $rules = [
            // 'student_id' => ['required'],
        ];

        return $rules;
    }

    // Custom error messages
    public static $messages = [
        // 'name.unique' => 'The name field must be unique.',
        // Add other custom error messages as needed
    ];
}
