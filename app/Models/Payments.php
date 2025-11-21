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
        'proof_of_payment',
        'status',
        'remarks',
        'uuid',
        'created_by',
        'updated_by',
        'is_active',
        'is_deleted',
    ];

    // Validation rules
    public static function rules($id = null)
    {
        return [
            'status' => ['required', Rule::in(['Pending', 'Approved', 'Rejected'])],
            'remarks' => 'nullable|string',
            'proof_of_payment' => 'required|file|mimes:png,jpeg,jpg|max:2048'
        ];
    }

    // Custom error messages
    public static $messages = [
        // 'name.unique' => 'The name field must be unique.',
        // Add other custom error messages as needed
    ];

    public function enrollmentFee()
    {
        return $this->belongsTo(EnrollmentFees::class, 'enrollment_fee_id');
    }
}
