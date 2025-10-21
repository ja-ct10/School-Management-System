<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

class EnrollmentFees extends Model
{
    use HasFactory;
    protected $table = 'enrollment_fees';

    protected $fillable = [
        'fee_id',
        'enrollment_id',
        'amount',
        'is_installment',
        'downpayment',
        'monthly',
        'months',
        'due_at',
        'due_every',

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
            'enrollment_id' => ['required'],
            'fee_id' => ['required'],
        ];

        return $rules;
    }

    // Custom error messages
    public static $messages = [
        // 'name.unique' => 'The name field must be unique.',
        // Add other custom error messages as needed
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function enrollment()
    {
        return $this->belongsTo(Enrollments::class, 'enrollment_id');
    }

    public function fee()
    {
        return $this->belongsTo(Fees::class, 'fee_id');
    }

    public function payments()
    {
        return $this->hasMany(Payments::class, 'enrollment_fee_id');
    }
}
