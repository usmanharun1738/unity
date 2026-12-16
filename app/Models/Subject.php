<?php

namespace App\Models;

use Database\Factories\SubjectFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['department_id', 'code', 'title', 'description', 'credits'])]
class Subject extends Model
{
    /** @use HasFactory<SubjectFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'credits' => 'integer',
        ];
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function courses(): HasMany
    {
        return $this->hasMany(Course::class);
    }

    /**
     * Subjects that must be passed before enrolling in this subject.
     *
     * @return BelongsToMany<Subject, Subject>
     */
    public function prerequisites(): BelongsToMany
    {
        return $this->belongsToMany(self::class, 'prerequisites', 'subject_id', 'prerequisite_subject_id')
            ->withPivot('minimum_grade_letter')
            ->withTimestamps();
    }

    /**
     * Subjects that require this subject as a prerequisite.
     *
     * @return BelongsToMany<Subject, Subject>
     */
    public function requiredForSubjects(): BelongsToMany
    {
        return $this->belongsToMany(self::class, 'prerequisites', 'prerequisite_subject_id', 'subject_id')
            ->withPivot('minimum_grade_letter')
            ->withTimestamps();
    }
}
