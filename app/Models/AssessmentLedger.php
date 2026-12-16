<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

#[Fillable([
    'grade_id',
    'user_id',
    'course_id',
    'actor_id',
    'action',
    'previous_scores',
    'new_scores',
    'previous_final_grade',
    'new_final_grade',
    'previous_grade_letter',
    'new_grade_letter',
    'reason',
    'ip_address',
    'created_at',
])]
class AssessmentLedger extends Model
{
    public $timestamps = false;

    protected static function booted(): void
    {
        static::updating(function (): void {
            throw new LogicException('AssessmentLedger records are append-only and cannot be updated.');
        });

        static::deleting(function (): void {
            throw new LogicException('AssessmentLedger records are append-only and cannot be deleted.');
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'previous_scores' => 'array',
            'new_scores' => 'array',
            'previous_final_grade' => 'decimal:2',
            'new_final_grade' => 'decimal:2',
            'created_at' => 'datetime',
        ];
    }

    public function grade(): BelongsTo
    {
        return $this->belongsTo(Grade::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
