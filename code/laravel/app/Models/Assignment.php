<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Assignment extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'course_id',
        'title',
        'description',
        'due_date',
        'grade',
    ];

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }
}
