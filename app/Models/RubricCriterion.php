<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'assignment_id',
    'title',
    'description',
    'max_points',
    'levels',
    'display_order',
])]
class RubricCriterion extends Model
{
    use HasFactory;

    protected $table = 'rubric_criteria';

    protected function casts(): array
    {
        return [
            'max_points' => 'decimal:2',
            'levels' => 'array',
            'display_order' => 'integer',
        ];
    }

    public function assignment(): BelongsTo
    {
        return $this->belongsTo(Assignment::class);
    }

    public function scores(): HasMany
    {
        return $this->hasMany(SubmissionRubricScore::class, 'rubric_criterion_id');
    }
}
