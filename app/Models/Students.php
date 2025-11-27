<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

class Students extends Model
{
    use HasFactory;
    protected $table = 'student_infos';

    protected $fillable = [
        'user_id',
        'lrn',
        'parent_user_id',
        'parent_relation_id',  // 1 Father ; 2 Mother ; 3 Guardian
        'gender', // 0 Female ; 1 Male ; 2 Others???
        'date_of_birth',
        'address',
        'nationality',
        'religion',

        'uuid',
        'created_by',
        'updated_by',
        'is_active',
        'is_deleted',
    ];

    protected $casts = [
        'parent_user_ids' => 'array',
    ];

    // Validation rules
    public static function rules($id = null)
    {
        $rules = [
            //'parent_user_id' => ['required'],
            'parent_relation_id' => ['required'],
            'gender' => ['required'],
            'nationality' => ['required'],
            'religion' => ['required'],
            'address' => ['required'],
            'date_of_birth' => ['required', 'date', 'before:2023-01-01'],
            'lrn' => [
                'nullable',          // field can be empty
                'string',            // must be a string if present
                function($attribute, $value, $fail) {
                    if ($value && strtoupper($value) !== 'N/A' && !preg_match('/^[0-9]{12}$/', $value)) {
                        $fail('The ' . $attribute . ' must be 12 digits or N/A.');
                    }
                }
            ],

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
        return $this->belongsTo(User::class, 'user_id');
    }

    // Parent relationship
    public function parent()
    {
        return $this->belongsTo(Parents::class, 'parent_user_id');
    }

    public function enrollments()
    {
        return $this->hasMany(Enrollments::class, 'student_id', 'id');
    }
}
