<?php

namespace App\Livewire\Pages\Calendar;

use App\Enums\RoleName;
use App\Models\Assignment;
use App\Models\Course;
use App\Models\Quiz;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Academic Calendar')]
class Index extends Component
{
    public int $year;

    public int $month;

    public string $filterType = 'all';

    public function mount(): void
    {
        $now = CarbonImmutable::now();
        $this->year = $now->year;
        $this->month = $now->month;
    }

    public function previousMonth(): void
    {
        $date = CarbonImmutable::create($this->year, $this->month, 1)->subMonth();
        $this->year = $date->year;
        $this->month = $date->month;
    }

    public function nextMonth(): void
    {
        $date = CarbonImmutable::create($this->year, $this->month, 1)->addMonth();
        $this->year = $date->year;
        $this->month = $date->month;
    }

    public function goToToday(): void
    {
        $now = CarbonImmutable::now();
        $this->year = $now->year;
        $this->month = $now->month;
    }

    #[Computed]
    public function currentMonthLabel(): string
    {
        return CarbonImmutable::create($this->year, $this->month, 1)->format('F Y');
    }

    /**
     * @return Collection<int, array{id: string, type: string, title: string, course_code: string, course_title: string, course_id: int, date: CarbonImmutable, badge: string}>
     */
    #[Computed]
    public function events(): Collection
    {
        $user = auth()->user();
        $courseIds = $this->scopedCourseIds($user);

        if ($courseIds->isEmpty()) {
            return collect();
        }

        $items = collect();

        if (in_array($this->filterType, ['all', 'assignments'], true)) {
            Assignment::query()
                ->whereIn('course_id', $courseIds)
                ->whereNotNull('due_date')
                ->with('course:id,code,title')
                ->get()
                ->each(function (Assignment $assignment) use ($items): void {
                    $items->push([
                        'id' => 'assignment-'.$assignment->id,
                        'type' => 'assignment',
                        'title' => $assignment->title,
                        'course_code' => (string) $assignment->course?->code,
                        'course_title' => (string) $assignment->course?->title,
                        'course_id' => (int) $assignment->course_id,
                        'date' => CarbonImmutable::parse($assignment->due_date),
                        'badge' => __('Due :time', ['time' => $assignment->due_date->format('H:i')]),
                    ]);
                });
        }

        if (in_array($this->filterType, ['all', 'quizzes'], true)) {
            Quiz::query()
                ->whereIn('course_id', $courseIds)
                ->with('course:id,code,title')
                ->get()
                ->each(function (Quiz $quiz) use ($items): void {
                    $quizDate = CarbonImmutable::parse($quiz->created_at ?? now());
                    $items->push([
                        'id' => 'quiz-'.$quiz->id,
                        'type' => 'quiz',
                        'title' => $quiz->title,
                        'course_code' => (string) $quiz->course?->code,
                        'course_title' => (string) $quiz->course?->title,
                        'course_id' => (int) $quiz->course_id,
                        'date' => $quizDate,
                        'badge' => $quiz->time_limit_minutes
                            ? __(':mins min window', ['mins' => $quiz->time_limit_minutes])
                            : __('Quiz window'),
                    ]);
                });
        }

        return $items->sortBy('date')->values();
    }

    /**
     * @return Collection<int, array{date: CarbonImmutable, inMonth: bool, isToday: bool, events: Collection}>
     */
    #[Computed]
    public function calendarDays(): Collection
    {
        $firstOfMonth = CarbonImmutable::create($this->year, $this->month, 1);
        $gridStart = $firstOfMonth->startOfWeek(CarbonImmutable::SUNDAY);
        $gridEnd = $firstOfMonth->endOfMonth()->endOfWeek(CarbonImmutable::SATURDAY);
        $today = CarbonImmutable::today();

        $eventsByDate = $this->events->groupBy(fn (array $event): string => $event['date']->format('Y-m-d'));

        $days = collect();
        $cursor = $gridStart;

        while ($cursor->lessThanOrEqualTo($gridEnd)) {
            $key = $cursor->format('Y-m-d');
            $days->push([
                'date' => $cursor,
                'inMonth' => $cursor->month === $this->month,
                'isToday' => $cursor->isSameDay($today),
                'events' => $eventsByDate->get($key, collect()),
            ]);
            $cursor = $cursor->addDay();
        }

        return $days;
    }

    /**
     * @return Collection<int, int>
     */
    private function scopedCourseIds(User $user): Collection
    {
        if ($user->hasAnyRole([RoleName::Admin->value, RoleName::DepartmentStaff->value])) {
            return Course::query()->where('is_active', true)->pluck('id');
        }

        if ($user->hasRole(RoleName::Faculty->value) && $user->facultyProfile) {
            return Course::query()
                ->where('faculty_profile_id', $user->facultyProfile->id)
                ->pluck('id');
        }

        return $user->enrollments()
            ->whereIn('status', ['active', 'enrolled'])
            ->pluck('course_id');
    }

    public function render()
    {
        return view('pages.calendar.index')
            ->layout('layouts.app');
    }
}
