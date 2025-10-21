<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

class FeeInstallments extends Model
{
    use HasFactory;
    protected $table = 'fee_installments';

    protected $fillable = [
        'fee_id',
        'downpayment',
        'monthly',
        'months',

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
            'fee_id' => ['required'],
            'downpayment' => ['required'],
            'monthly' => ['required'],
            'months' => ['required'],
        ];

        return $rules;
    }

    // Custom error messages
    public static $messages = [
        // 'name.unique' => 'The name field must be unique.',
        // Add other custom error messages as needed
    ];

    public function fee()
    {
        return $this->belongsTo(Fees::class, 'fee_id');
    }
}
