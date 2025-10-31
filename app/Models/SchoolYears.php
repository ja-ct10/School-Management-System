<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

class SchoolYears extends Model
{
    use HasFactory;
    protected $table = 'school_year';

    protected $fillable = [
        'name',
        'uuid',
        'created_by',
        'updated_by',
        'is_active',
        'is_deleted',
    ];

    // Validation rules
    public static function rules($id = null)
    {
        $rules = [];

        return $rules;
    }

    // Custom error messages
    public static $messages = [
        // 'name.unique' => 'The name field must be unique.',
        // Add other custom error messages as needed
    ];

    public function enrollments()
    {
        return $this->hasMany(Enrollments::class, 'school_year_id');
    }
}
