@php
    $stats = $this->gradeStats;
    $canManageAssessments = auth()->user()->can('students.manage-assessments') && auth()->user()->can('grades.manage');
@endphp

<div class="mx-auto w-full max-w-6xl space-y-6 p-4 sm:p-6 lg:p-8">
    <!-- Back Link -->
    <div>
        <button
            type="button"
            onclick="history.back()"
            class="inline-flex items-center gap-1.5 text-xs font-medium text-slate-500 transition hover:text-slate-900 dark:text-slate-400 dark:hover:text-white"
        >
            <flux:icon.arrow-left class="size-3.5" />
            <span>{{ __('Back') }}</span>
        </button>
    </div>

    <!-- Student Identity & Metadata Card -->
    <div class="rounded-xl border border-slate-200/80 bg-white p-6 shadow-xs dark:border-slate-800 dark:bg-slate-900">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex items-center gap-4">
                <div class="flex size-14 shrink-0 items-center justify-center rounded-full bg-sky-50 text-lg font-bold text-sky-700 ring-1 ring-sky-200/80 dark:bg-sky-950/50 dark:text-sky-300 dark:ring-sky-900">
                    {{ $user->initials() }}
                </div>
                <div>
                    <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-white">{{ $user->name }}</h1>
                    <p class="text-sm text-slate-500 dark:text-slate-400">{{ $user->email }}</p>
                </div>
            </div>
        </div>

        <div class="mt-6 grid gap-4 border-t border-slate-100 pt-5 sm:grid-cols-2 lg:grid-cols-4 dark:border-slate-800">
            <div class="flex items-center gap-3">
                <div class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                    <flux:icon.identification class="size-4.5" />
                </div>
                <div class="min-w-0">
                    <div class="text-[11px] font-medium text-slate-500 dark:text-slate-400">{{ __('Student Number') }}</div>
                    <div class="font-mono text-sm font-semibold tabular-nums text-slate-900 dark:text-white">
                        {{ $this->studentProfile?->student_number ?? '—' }}
                    </div>
                </div>
            </div>

            <div class="flex items-center gap-3">
                <div class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                    <flux:icon.building-office-2 class="size-4.5" />
                </div>
                <div class="min-w-0">
                    <div class="text-[11px] font-medium text-slate-500 dark:text-slate-400">{{ __('Major / Department') }}</div>
                    <div class="truncate text-sm font-semibold text-slate-900 dark:text-white">
                        {{ $this->studentProfile?->department?->name ?? $this->studentProfile?->major ?? '—' }}
                    </div>
                </div>
            </div>

            <div class="flex items-center gap-3">
                <div class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                    <flux:icon.academic-cap class="size-4.5" />
                </div>
                <div class="min-w-0">
                    <div class="text-[11px] font-medium text-slate-500 dark:text-slate-400">{{ __('Year Level') }}</div>
                    <div class="text-sm font-semibold text-slate-900 dark:text-white">
                        {{ $this->studentProfile?->year_level ? __('Year :level', ['level' => $this->studentProfile->year_level]) : '—' }}
                    </div>
                </div>
            </div>

            <div class="flex items-center gap-3">
                <div class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                    <flux:icon.book-open class="size-4.5" />
                </div>
                <div class="min-w-0">
                    <div class="text-[11px] font-medium text-slate-500 dark:text-slate-400">{{ __('Enrolled Courses') }}</div>
                    <div class="text-sm font-semibold text-slate-900 dark:text-white">
                        {{ __(':count Active', ['count' => $this->enrolledCourses->count()]) }}
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Segmented Tab Navigation -->
    <div class="flex flex-wrap items-center gap-2 border-b border-slate-200/80 pb-3 dark:border-slate-800">
        <button
            type="button"
            wire:click="setTab('overview')"
            class="inline-flex items-center gap-2 rounded-lg px-3.5 py-2 text-xs font-semibold transition {{ $activeTab === 'overview' ? 'bg-slate-900 text-white shadow-xs dark:bg-amber-500 dark:text-slate-950' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 dark:text-slate-400 dark:hover:bg-slate-800/70 dark:hover:text-slate-100' }}"
        >
            <flux:icon.squares-2x2 class="size-4" />
            <span>{{ __('Overview & Enrollments') }}</span>
        </button>

        <button
            type="button"
            wire:click="setTab('grades')"
            class="inline-flex items-center gap-2 rounded-lg px-3.5 py-2 text-xs font-semibold transition {{ $activeTab === 'grades' ? 'bg-slate-900 text-white shadow-xs dark:bg-amber-500 dark:text-slate-950' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 dark:text-slate-400 dark:hover:bg-slate-800/70 dark:hover:text-slate-100' }}"
        >
            <flux:icon.chart-bar class="size-4" />
            <span>{{ __('Grade Summary') }}</span>
            <span class="rounded-full px-2 py-0.5 font-mono text-[10px] font-bold {{ $activeTab === 'grades' ? 'bg-white/20 text-white dark:bg-slate-950/20 dark:text-slate-950' : 'bg-slate-200 text-slate-700 dark:bg-slate-800 dark:text-slate-300' }}">
                {{ $stats['gradedCount'] }} {{ __('Courses') }}
            </span>
        </button>

        <button
            type="button"
            wire:click="setTab('attendance')"
            class="inline-flex items-center gap-2 rounded-lg px-3.5 py-2 text-xs font-semibold transition {{ $activeTab === 'attendance' ? 'bg-slate-900 text-white shadow-xs dark:bg-amber-500 dark:text-slate-950' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 dark:text-slate-400 dark:hover:bg-slate-800/70 dark:hover:text-slate-100' }}"
        >
            <flux:icon.calendar-days class="size-4" />
            <span>{{ __('Attendance Record') }}</span>
            <span class="rounded-full px-2 py-0.5 font-mono text-[10px] font-bold {{ $activeTab === 'attendance' ? 'bg-white/20 text-white dark:bg-slate-950/20 dark:text-slate-950' : 'bg-slate-200 text-slate-700 dark:bg-slate-800 dark:text-slate-300' }}">
                {{ $this->attendanceRecords->count() }} {{ __('Courses') }}
            </span>
        </button>
    </div>

    <!-- Feedback Banners -->
    @if ($assessment_message)
        <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800 dark:border-emerald-900/50 dark:bg-emerald-950/30 dark:text-emerald-300">
            {{ $assessment_message }}
        </div>
    @endif

    @if ($approval_message)
        <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800 dark:border-emerald-900/50 dark:bg-emerald-950/30 dark:text-emerald-300">
            {{ $approval_message }}
        </div>
    @endif

    <!-- TAB 1: GRADE SUMMARY -->
    @if ($activeTab === 'grades')
        <div class="space-y-5">
            <!-- 4 KPI Cards -->
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div class="rounded-xl border border-slate-200/80 bg-white p-4 shadow-xs dark:border-slate-800 dark:bg-slate-900">
                    <div class="text-xs font-medium text-slate-500 dark:text-slate-400">{{ __('Cumulative GPA') }}</div>
                    <div class="mt-1 font-mono text-2xl font-bold tabular-nums text-slate-900 dark:text-white">
                        {{ $stats['gpa'] }} <span class="text-sm font-normal text-slate-400">/ 4.00</span>
                    </div>
                    <div class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                        {{ __('Overall Average:') }} <span class="font-mono font-semibold">{{ $stats['average'] }}%</span>
                    </div>
                </div>

                <div class="flex items-center gap-3.5 rounded-xl border border-slate-200/80 bg-white p-4 shadow-xs dark:border-slate-800 dark:bg-slate-900">
                    <div class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-emerald-50 text-emerald-600 dark:bg-emerald-950/40 dark:text-emerald-400">
                        <flux:icon.check-circle class="size-5" />
                    </div>
                    <div>
                        <div class="text-xs font-medium text-slate-500 dark:text-slate-400">{{ __('Approved Grades') }}</div>
                        <div class="mt-0.5 text-xl font-bold text-slate-900 dark:text-white">
                            {{ $stats['approvedCount'] }} {{ \Illuminate\Support\Str::plural('Course', $stats['approvedCount']) }}
                        </div>
                    </div>
                </div>

                <div class="flex items-center gap-3.5 rounded-xl border border-slate-200/80 bg-white p-4 shadow-xs dark:border-slate-800 dark:bg-slate-900">
                    <div class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-amber-50 text-amber-600 dark:bg-amber-950/40 dark:text-amber-400">
                        <flux:icon.clock class="size-5" />
                    </div>
                    <div>
                        <div class="text-xs font-medium text-slate-500 dark:text-slate-400">{{ __('Pending Approval') }}</div>
                        <div class="mt-0.5 text-xl font-bold text-slate-900 dark:text-white">
                            {{ $stats['pendingCount'] }} {{ \Illuminate\Support\Str::plural('Course', $stats['pendingCount']) }}
                        </div>
                    </div>
                </div>

                <div class="rounded-xl border border-slate-200/80 bg-white p-4 shadow-xs dark:border-slate-800 dark:bg-slate-900">
                    <div class="text-xs font-medium text-slate-500 dark:text-slate-400">{{ __('Total Credits Enrolled') }}</div>
                    <div class="mt-1 font-mono text-2xl font-bold tabular-nums text-slate-900 dark:text-white">
                        {{ $stats['totalCredits'] }} {{ __('Units') }}
                    </div>
                </div>
            </div>

            <!-- Grades Table -->
            <div class="overflow-hidden rounded-xl border border-slate-200/80 bg-white shadow-xs dark:border-slate-800 dark:bg-slate-900">
                @if ($this->studentGrades->isNotEmpty())
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead class="border-b border-slate-200/80 bg-slate-50/70 text-xs font-semibold text-slate-500 dark:border-slate-800 dark:bg-slate-950/40 dark:text-slate-400">
                                <tr>
                                    <th class="px-5 py-3.5 text-left">{{ __('Course') }}</th>
                                    <th class="px-5 py-3.5 text-left">{{ __('Grade Breakdown / Components') }}</th>
                                    <th class="px-5 py-3.5 text-left">{{ __('Overall Score') }}</th>
                                    <th class="px-5 py-3.5 text-left">{{ __('Approval Status') }}</th>
                                    <th class="px-5 py-3.5 text-right">{{ __('Actions') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200/70 dark:divide-slate-800">
                                @foreach ($this->studentGrades as $courseId => $grades)
                                    @php
                                        $grade = $grades->first();
                                        $course = $this->enrolledCourses->firstWhere('id', $courseId) ?? $grade->course;
                                    @endphp
                                    <tr class="transition hover:bg-slate-50/60 dark:hover:bg-slate-800/30">
                                        <td class="px-5 py-4 align-top">
                                            <div class="font-semibold text-slate-900 dark:text-white">
                                                @if ($course?->code)
                                                    <span class="font-mono text-xs text-amber-600 dark:text-amber-400">{{ $course->code }}</span>
                                                    <span class="mx-1 text-slate-300">·</span>
                                                @endif
                                                {{ $course?->title ?? __('Unknown Course') }}
                                            </div>
                                            <div class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                                                {{ $course?->department?->name ?? __('General') }}
                                                @if ($course?->semester)
                                                    · {{ $course->semester }} {{ $course->academic_year ?? '2026' }}
                                                @endif
                                            </div>
                                        </td>

                                        <td class="px-5 py-4 align-top">
                                            <div class="grid max-w-md grid-cols-3 gap-1.5 text-[11px]">
                                                <span class="rounded-md border border-slate-200/80 bg-slate-50 px-2 py-1 font-mono text-slate-700 dark:border-slate-700 dark:bg-slate-800/70 dark:text-slate-300">
                                                    CW: <strong>{{ $grade->ca_score !== null ? number_format((float) $grade->ca_score, 2) : '—' }}</strong>
                                                </span>
                                                <span class="rounded-md border border-slate-200/80 bg-slate-50 px-2 py-1 font-mono text-slate-700 dark:border-slate-700 dark:bg-slate-800/70 dark:text-slate-300">
                                                    Tests: <strong>{{ $grade->test_score !== null ? number_format((float) $grade->test_score, 2) : '—' }}</strong>
                                                </span>
                                                <span class="rounded-md border border-slate-200/80 bg-slate-50 px-2 py-1 font-mono text-slate-700 dark:border-slate-700 dark:bg-slate-800/70 dark:text-slate-300">
                                                    Assignments: <strong>{{ $grade->assignment_score !== null ? number_format((float) $grade->assignment_score, 2) : '—' }}</strong>
                                                </span>
                                                <span class="rounded-md border border-slate-200/80 bg-slate-50 px-2 py-1 font-mono text-slate-700 dark:border-slate-700 dark:bg-slate-800/70 dark:text-slate-300">
                                                    Quizzes: <strong>{{ $grade->quiz_score !== null ? number_format((float) $grade->quiz_score, 2) : '—' }}</strong>
                                                </span>
                                                <span class="rounded-md border border-slate-200/80 bg-slate-50 px-2 py-1 font-mono text-slate-700 dark:border-slate-700 dark:bg-slate-800/70 dark:text-slate-300">
                                                    Projects: <strong>{{ $grade->project_score !== null ? number_format((float) $grade->project_score, 2) : '—' }}</strong>
                                                </span>
                                                <span class="rounded-md border border-slate-200/80 bg-slate-50 px-2 py-1 font-mono text-slate-700 dark:border-slate-700 dark:bg-slate-800/70 dark:text-slate-300">
                                                    Exam: <strong>{{ $grade->exam_score !== null ? number_format((float) $grade->exam_score, 2) : '—' }}</strong>
                                                </span>
                                            </div>
                                        </td>

                                        <td class="px-5 py-4 align-top">
                                            <div class="font-mono text-lg font-bold tabular-nums text-slate-900 dark:text-white">
                                                {{ number_format((float) $grade->final_grade, 2) }}%
                                            </div>
                                            <div class="font-mono text-xs font-semibold text-slate-500 dark:text-slate-400">
                                                {{ $grade->grade_letter ?? 'N/A' }}
                                            </div>
                                        </td>

                                        <td class="px-5 py-4 align-top">
                                            @if ($grade->is_approved_by_admin)
                                                <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700 ring-1 ring-emerald-200/80 dark:bg-emerald-950/40 dark:text-emerald-300 dark:ring-emerald-900">
                                                    {{ __('Approved') }} ✓
                                                </span>
                                            @else
                                                <span class="inline-flex items-center gap-1 rounded-full bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-700 ring-1 ring-amber-200/80 dark:bg-amber-950/40 dark:text-amber-300 dark:ring-amber-900">
                                                    {{ __('Pending Approval') }}
                                                </span>
                                            @endif
                                        </td>

                                        <td class="px-5 py-4 align-top text-right">
                                            <div class="inline-flex items-center gap-1.5">
                                                @if ($this->canApproveGrades && ! $grade->is_approved_by_admin)
                                                    <flux:button size="xs" variant="primary" wire:click="approveGrade({{ $grade->id }})">
                                                        {{ __('Review & Approve') }} →
                                                    </flux:button>
                                                @elseif ($canManageAssessments && $course)
                                                    <flux:button size="xs" variant="outline" wire:click="openAssessmentForm({{ $course->id }})">
                                                        {{ __('Update Scores') }} →
                                                    </flux:button>
                                                @elseif ($course)
                                                    <flux:button size="xs" variant="outline" :href="route('courses.home', $course->id)" wire:navigate>
                                                        {{ __('View Details') }} →
                                                    </flux:button>
                                                @endif

                                                @if ($this->canApproveGrades && $grade->is_approved_by_admin)
                                                    <flux:button size="xs" variant="ghost" wire:click="revokeGradeApproval({{ $grade->id }})">
                                                        {{ __('Reset') }}
                                                    </flux:button>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="border-t border-slate-100 bg-slate-50/50 px-5 py-3 text-xs text-slate-500 dark:border-slate-800 dark:bg-slate-950/30 dark:text-slate-400">
                        {{ __('Showing :count graded courses for :name.', ['count' => $stats['gradedCount'], 'name' => $user->name]) }}
                    </div>
                @else
                    <div class="p-10 text-center text-sm text-slate-500 dark:text-slate-400">
                        {{ __('No grade records recorded yet for this student.') }}
                    </div>
                @endif
            </div>
        </div>
    @endif

    <!-- TAB 2: OVERVIEW & ENROLLMENTS -->
    @if ($activeTab === 'overview')
        <div class="rounded-xl border border-slate-200/80 bg-white p-6 shadow-xs dark:border-slate-800 dark:bg-slate-900">
            <div class="flex items-center justify-between gap-2">
                <h2 class="text-sm font-semibold text-slate-900 dark:text-white">{{ __('Enrolled Courses') }}</h2>
                <span class="font-mono text-xs text-slate-500">{{ $this->enrolledCourses->count() }} {{ __('Active') }}</span>
            </div>

            @if ($this->enrolledCourses->isNotEmpty())
                <div class="mt-4 space-y-3">
                    @foreach ($this->enrolledCourses as $course)
                        @php
                            $grade = $this->studentGrades->get($course->id)?->first();
                        @endphp
                        <div class="flex flex-col gap-3 rounded-xl border border-slate-200/80 p-4 transition hover:bg-slate-50/60 sm:flex-row sm:items-center sm:justify-between dark:border-slate-800 dark:hover:bg-slate-800/30">
                            <div>
                                <div class="font-semibold text-slate-900 dark:text-white">{{ $course->title }}</div>
                                <div class="mt-0.5 font-mono text-xs uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                    {{ $course->code }} · {{ $course->department?->name ?? __('General') }}
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center gap-2">
                                @if ($grade)
                                    <flux:badge
                                        :color="match($grade->grade_letter) {
                                            'A' => 'emerald',
                                            'B' => 'blue',
                                            'C' => 'amber',
                                            'D' => 'orange',
                                            'F' => 'red',
                                            default => 'zinc'
                                        }"
                                        size="sm"
                                        class="font-mono font-semibold"
                                    >
                                        {{ $grade->grade_letter ?? 'N/A' }} - {{ number_format((float) $grade->final_grade, 2) }}%
                                    </flux:badge>
                                @else
                                    <flux:badge size="sm" color="zinc">{{ __('No Grade') }}</flux:badge>
                                @endif

                                @if ($canManageAssessments)
                                    <flux:button
                                        size="xs"
                                        variant="outline"
                                        icon="pencil"
                                        wire:click="openAssessmentForm({{ $course->id }})"
                                    >
                                        {{ __('Log Assessment') }}
                                    </flux:button>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="py-10 text-center text-sm text-slate-500 dark:text-slate-400">
                    {{ __('No enrolled courses') }}
                </div>
            @endif
        </div>
    @endif

    <!-- TAB 3: ATTENDANCE RECORD -->
    @if ($activeTab === 'attendance')
        <div class="rounded-xl border border-slate-200/80 bg-white p-6 shadow-xs dark:border-slate-800 dark:bg-slate-900">
            <h2 class="text-sm font-semibold text-slate-900 dark:text-white">{{ __('Attendance Record') }}</h2>

            @if ($this->attendanceRecords->isNotEmpty())
                <div class="mt-4 grid gap-4 md:grid-cols-2">
                    @foreach ($this->attendanceRecords as $courseId => $records)
                        @php
                            $total = $records->count();
                            $present = $records->whereIn('status', ['present', 'late'])->count();
                            $percentage = $total > 0 ? ($present / $total) * 100 : 0;
                            $course = $this->enrolledCourses->firstWhere('id', $courseId) ?? $records->first()?->course;
                        @endphp
                        <div class="rounded-xl border border-slate-200/80 p-4 dark:border-slate-800">
                            <div class="flex items-center justify-between gap-2">
                                <div>
                                    <div class="font-semibold text-slate-900 dark:text-white">
                                        {{ $course?->title ?? __('Unknown Course') }}
                                    </div>
                                    <div class="font-mono text-xs text-slate-500">{{ $course?->code }}</div>
                                </div>
                                <flux:badge :color="$percentage >= 75 ? 'emerald' : 'red'" size="sm" class="font-mono font-bold">
                                    {{ number_format($percentage, 0) }}%
                                </flux:badge>
                            </div>

                            <div class="mt-3 h-2 w-full overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800">
                                <div
                                    class="h-full rounded-full {{ $percentage >= 75 ? 'bg-emerald-500' : 'bg-rose-500' }}"
                                    style="width: {{ min(100, round($percentage)) }}%"
                                ></div>
                            </div>

                            <div class="mt-2 text-xs text-slate-500 dark:text-slate-400">
                                {{ __(':present of :total sessions attended', ['present' => $present, 'total' => $total]) }}
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="py-10 text-center text-sm text-slate-500 dark:text-slate-400">
                    {{ __('No attendance sessions recorded yet.') }}
                </div>
            @endif
        </div>
    @endif

    <!-- Assessment Score Modal -->
    @if ($show_assessment_form)
        <flux:modal wire:model="show_assessment_form" class="max-w-lg">
            @php
                $selectedCourse = $this->enrolledCourses->firstWhere('id', $selected_course_id);
                $currentGrade = $this->studentGrades->get($selected_course_id)?->first();
            @endphp

            <div class="space-y-4">
                <div>
                    <flux:heading level="2" size="lg">{{ __('Log Assessment Scores') }}</flux:heading>
                    @if ($selectedCourse)
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                            {{ __('Recording scores for') }}: <strong class="text-slate-800 dark:text-slate-200">{{ $selectedCourse->title }}</strong>
                        </p>
                    @endif
                </div>

                @if ($errors->any())
                    <div class="rounded-lg border border-rose-200 bg-rose-50 p-3 text-xs text-rose-800 dark:border-rose-900/50 dark:bg-rose-950/30 dark:text-rose-200">
                        <ul class="list-disc space-y-1 ps-4">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="grid grid-cols-2 gap-3">
                    <flux:input wire:model="ca_score" :label="__('CA (25%)')" type="number" step="0.01" min="0" max="100" :placeholder="$currentGrade?->ca_score ?? '0'" />
                    <flux:input wire:model="test_score" :label="__('Tests (15%)')" type="number" step="0.01" min="0" max="100" :placeholder="$currentGrade?->test_score ?? '0'" />
                    <flux:input wire:model="quiz_score" :label="__('Quizzes (10%)')" type="number" step="0.01" min="0" max="100" :placeholder="$currentGrade?->quiz_score ?? '0'" />
                    <flux:input wire:model="assignment_score" :label="__('Assignments (10%)')" type="number" step="0.01" min="0" max="100" :placeholder="$currentGrade?->assignment_score ?? '0'" />
                    <flux:input wire:model="project_score" :label="__('Projects (10%)')" type="number" step="0.01" min="0" max="100" :placeholder="$currentGrade?->project_score ?? '0'" />
                    <flux:input wire:model="exam_score" :label="__('Exam (30%)')" type="number" step="0.01" min="0" max="100" :placeholder="$currentGrade?->exam_score ?? '0'" />
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <flux:button variant="ghost" wire:click="closeAssessmentForm">{{ __('Cancel') }}</flux:button>
                    <flux:button variant="primary" wire:click="saveAssessmentScores">{{ __('Save Scores') }}</flux:button>
                </div>
            </div>
        </flux:modal>
    @endif
</div>
