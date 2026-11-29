<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Casts\Attribute;

class Course extends Model
{
    protected $fillable = [
        'academy_id',
        'name',
        'description',
        'start_date',
        'end_date',
        'capacity',
    ];

    protected $appends = [
        'enrolled_students',
        'available_places',
    ];

    protected function enrolledStudents(): Attribute
    {
        return Attribute::get(
            fn ($value) => (int) ($value ?? $this->students()->count())
        );
    }

    protected function availablePlaces(): Attribute
    {
        return Attribute::get(
            fn () => $this->capacity - $this->enrolled_students
        );
    }

    public function academy(): BelongsTo
    {
        return $this->belongsTo(Academy::class);
    }

    public function students(): BelongsToMany
    {
        return $this->belongsToMany(Student::class)
            ->withPivot('enrolled_at')
            ->withTimestamps();
    }
}
