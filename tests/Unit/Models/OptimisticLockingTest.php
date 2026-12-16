<?php

namespace Tests\Unit\Models;

use App\Exceptions\StaleModelException;
use App\Models\Course;
use App\Models\Grade;
use App\Models\Quiz;
use App\Models\QuizResponse;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OptimisticLockingTest extends TestCase
{
    use RefreshDatabase;

    public function test_grade_increments_version_and_rejects_stale_concurrent_updates(): void
    {
        $student = User::factory()->create();
        $course = Course::factory()->create();

        $grade = Grade::factory()->create([
            'user_id' => $student->id,
            'course_id' => $course->id,
            'ca_score' => 75,
        ]);

        $this->assertSame(1, $grade->version);

        // Simulate two concurrent requests loading the same Grade row at version 1
        $graderA = Grade::query()->findOrFail($grade->id);
        $graderB = Grade::query()->findOrFail($grade->id);

        $graderA->update(['ca_score' => 82]);
        $this->assertSame(2, $graderA->fresh()->version);

        // Grader B still holds version 1 and attempts to overwrite
        $this->expectException(StaleModelException::class);
        $graderB->update(['ca_score' => 60]);
    }

    public function test_quiz_response_increments_version_and_rejects_stale_concurrent_updates(): void
    {
        $student = User::factory()->create();
        $course = Course::factory()->create();
        $quiz = Quiz::factory()->create(['course_id' => $course->id]);

        $response = QuizResponse::factory()->create([
            'quiz_id' => $quiz->id,
            'user_id' => $student->id,
            'score' => 50,
        ]);

        $this->assertSame(1, $response->version);

        $tabOne = QuizResponse::query()->findOrFail($response->id);
        $tabTwo = QuizResponse::query()->findOrFail($response->id);

        $tabOne->update(['score' => 85]);
        $this->assertSame(2, $tabOne->fresh()->version);

        $this->expectException(StaleModelException::class);
        $tabTwo->update(['score' => 40]);
    }
}
