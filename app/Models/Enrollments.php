<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;
use App\Models\Students;
use App\Models\SchoolYears;

class Enrollments extends Model
{
    use HasFactory;
    protected $table = 'enrollments';

    protected $fillable = [
        'student_id',
        'is_new',
        'previous_school',
        'admitted_to',
        'school_year_id',
        'grade_level',
        'fee_info_id',
        'notes',
        'status',
        'remarks',

        'uuid',
        'created_by',
        'updated_by',
        'is_active',
        'is_deleted',
    ];

    // Validation rules
    public static function rules($request)
    {
        $id = $request->id;
        $rules = [
            'student_id' => [
                'required'
            ],
            'is_new' => ['required'],
            'school_year_id' => [
                'required'
            ],
            'grade_level' => ['required'],
            'status' => ['required', Rule::in(['Pending', 'Approved', 'Rejected'])],
        ];

        return $rules;
    }

    // Custom error messages
    public static $messages = [
        // 'name.unique' => 'The name field must be unique.',
        // Add other custom error messages as needed
    ];

    public function student()
    {
        return $this->belongsTo(Students::class, 'student_id');
    }

    public function school_year()
    {
        return $this->belongsTo(SchoolYears::class, 'school_year_id');
    }

    public function enrollment_fees()
    {
        return $this->hasMany(EnrollmentFees::class, 'enrollment_id');
    }

    public function documents()
    {
        return $this->hasMany(Document::class, 'enrollment_id');
    }
}
