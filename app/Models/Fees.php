<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

class Fees extends Model
{
    use HasFactory;
    protected $table = 'fees';

    protected $fillable = [
        'name',
        'amount',
        'grade_level',
        'discount_type',
        'discount_value',

        'uuid',
        'created_by',
        'updated_by',
        'is_active',
        'is_deleted',
    ];

    // Validation rules
    public static function rules($id = null, $grade_level = null)
    {
        $rules = [
            'name' => [
                'required',
                Rule::unique('fees')->where(function ($query) use ($id, $grade_level) {
                    $wheres = [
                        ['uuid', '!=', $id],
                    ];
                    if ($grade_level) {
                        $wheres[] = ["grade_level", $grade_level];
                    }
                    return $query->where($wheres);
                }),
            ],
        ];

        return $rules;
    }

    // Custom error messages
    public static $messages = [
        // 'name.unique' => 'The name field must be unique.',
        // Add other custom error messages as needed
    ];

    public function installments()
{
    return $this->hasMany(FeeInstallments::class, 'fee_id', 'id');
}

    public function enrollment_fees()
    {
        return $this->hasMany(EnrollmentFees::class, 'fee_id');
    }
}
