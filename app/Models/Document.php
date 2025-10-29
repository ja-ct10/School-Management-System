<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Document extends Model
{
    use HasFactory;

    protected $fillable = [
        'enrollment_id',
        'document_type',
        'file_path',
        'file_size',
    ];

    public function enrollment()
    {
        return $this->belongsTo(Enrollments::class);
    }
}
