<?php

use App\Livewire\Concerns\HasToastFeedback;
use App\Models\Course;
use App\Models\Department;
use App\Models\Enrollment;
use App\Models\FacultyProfile;
use App\Models\Subject;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;
use Symfony\Component\HttpFoundation\StreamedResponse;

new #[Title('Course Sections')] class extends Component
{
    use HasToastFeedback;
    use WithPagination;

    public string $search = '';

    public ?int $departmentFilter = null;

    public string $semesterFilter = '';

    public string $statusFilter = '';

    public string $sortBy = 'newest';

    public string $viewMode = 'list';

    public string $title = '';

    public string $code = '';

    public string $enrollment_key = '';

    public ?int $department_id = null;

    public ?int $faculty_profile_id = null;

    public string $description = '';

    public int $credits = 3;

    public ?int $capacity = null;

    public string $semester = '';

    public bool $showCreateForm = false;

    public function mount(): void
    {
        Gate::authorize('viewAny', Course::class);
        $this->pullToastFromSession();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedDepartmentFilter(): void
    {
        $this->resetPage();
    }

    public function updatedSemesterFilter(): void
    {
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatedSortBy(): void
    {
        if (! in_array($this->sortBy, ['newest', 'title', 'code', 'enrollments_count'], true)) {
            $this->sortBy = 'newest';
        }

        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->search = '';
        $this->departmentFilter = null;
        $this->semesterFilter = '';
        $this->statusFilter = '';
        $this->sortBy = 'newest';
        $this->resetPage();
    }

    #[Computed]
    public function hasActiveFilters(): bool
    {
        return $this->search !== ''
            || $this->departmentFilter !== null
            || $this->semesterFilter !== ''
            || $this->statusFilter !== ''
            || $this->sortBy !== 'newest';
    }

    #[Computed]
    public function stats(): array
    {
        return [
            'total_sections' => Course::query()->count(),
            'total_capacity' => (int) Course::query()->sum('capacity'),
            'enrolled_students' => Enrollment::query()->count(),
            'assigned_teachers' => Course::query()
                ->whereNotNull('faculty_profile_id')
                ->distinct('faculty_profile_id')
                ->count('faculty_profile_id'),
        ];
    }

    #[Computed]
    public function semesters(): array
    {
        return Course::query()
            ->whereNotNull('semester')
            ->where('semester', '!=', '')
            ->distinct()
            ->orderBy('semester')
            ->pluck('semester')
            ->all();
    }

    protected function filteredQuery(): Builder
    {
        return Course::query()
            ->with(['department', 'facultyProfile.user'])
            ->withCount('enrollments')
            ->when($this->search !== '', function (Builder $query): void {
                $query->where(function (Builder $builder): void {
                    $builder
                        ->where('title', 'like', "%{$this->search}%")
                        ->orWhere('code', 'like', "%{$this->search}%")
                        ->orWhere('enrollment_key', 'like', "%{$this->search}%")
                        ->orWhereHas('department', fn (Builder $departmentQuery) => $departmentQuery->where('name', 'like', "%{$this->search}%"));
                });
            })
            ->when($this->departmentFilter, fn (Builder $query) => $query->where('department_id', $this->departmentFilter))
            ->when($this->semesterFilter !== '', fn (Builder $query) => $query->where('semester', $this->semesterFilter))
            ->when($this->statusFilter === 'active', fn (Builder $query) => $query->where('is_active', true))
            ->when($this->statusFilter === 'inactive', fn (Builder $query) => $query->where('is_active', false))
            ->when($this->sortBy === 'newest', fn (Builder $query) => $query->latest())
            ->when($this->sortBy === 'title', fn (Builder $query) => $query->orderBy('title'))
            ->when($this->sortBy === 'code', fn (Builder $query) => $query->orderBy('code'))
            ->when($this->sortBy === 'enrollments_count', fn (Builder $query) => $query->orderByDesc('enrollments_count'));
    }

    #[Computed]
    public function courses()
    {
        return $this->filteredQuery()->paginate(9);
    }

    #[Computed]
    public function departments()
    {
        return Department::query()->orderBy('name')->get(['id', 'name']);
    }

    #[Computed]
    public function facultyProfiles()
    {
        return FacultyProfile::query()
            ->with('user:id,name')
            ->orderBy('employee_code')
            ->get();
    }

    public function exportCsv(): StreamedResponse
    {
        Gate::authorize('viewAny', Course::class);

        $courses = $this->filteredQuery()->get();
        $filename = 'course-sections-' . now()->format('Y-m-d') . '.csv';

        return response()->streamDownload(function () use ($courses): void {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Code', 'Title', 'Department', 'Semester', 'Teacher', 'Enrollment Key', 'Enrolled', 'Capacity', 'Status']);

            foreach ($courses as $course) {
                fputcsv($handle, [
                    $course->code,
                    $course->title,
                    $course->department?->name ?? 'Unassigned',
                    $course->semester ?: 'N/A',
                    $course->facultyProfile?->user?->name ?? 'Unassigned',
                    $course->enrollment_key,
                    $course->enrollments_count,
                    $course->capacity ?? 'Unlimited',
                    $course->is_active ? 'Active' : 'Inactive',
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function createCourse(): void
    {
        Gate::authorize('create', Course::class);

        $validated = $this->validate([
            'title' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:20', 'unique:courses,code'],
            'enrollment_key' => ['required', 'string', 'max:32', 'unique:courses,enrollment_key'],
            'department_id' => ['required', 'exists:departments,id'],
            'faculty_profile_id' => ['nullable', 'exists:faculty_profiles,id'],
            'description' => ['nullable', 'string', 'max:2000'],
            'credits' => ['required', 'integer', 'between:1,12'],
            'capacity' => ['nullable', 'integer', 'min:1', 'max:10000'],
            'semester' => ['nullable', 'string', 'max:50'],
        ]);

        $subject = Subject::firstOrCreate(
            ['code' => $validated['code']],
            [
                'department_id' => $validated['department_id'],
                'title' => $validated['title'],
                'description' => $validated['description'] ?? null,
                'credits' => $validated['credits'],
            ]
        );

        Course::query()->create($validated + [
            'subject_id' => $subject->id,
            'is_active' => true,
        ]);

        $this->reset([
            'title',
            'code',
            'enrollment_key',
            'department_id',
            'faculty_profile_id',
            'description',
            'credits',
            'capacity',
            'semester',
            'showCreateForm',
        ]);

        $this->credits = 3;

        $this->successToast(__('Class created successfully.'));
        $this->dispatch('course-created');
    }
}; ?>

<div class="mx-auto w-full max-w-7xl space-y-6 p-4 sm:p-6 lg:p-8">
    <x-ui.toast :message="$toastMessage" :variant="$toastVariant" />

    <!-- Header & Actions -->
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <nav class="flex items-center gap-2 text-xs font-medium text-slate-500 dark:text-slate-400">
                <a href="{{ route('dashboard') }}" wire:navigate class="hover:text-slate-900 dark:hover:text-slate-100 transition-colors">
                    {{ __('Dashboard') }}
                </a>
                <flux:icon name="chevron-right" class="size-3.5 text-slate-400" />
                <span class="rounded-md bg-slate-100 px-2 py-0.5 text-slate-900 dark:bg-slate-800 dark:text-slate-100">
                    {{ __('Classes') }}
                </span>
            </nav>

            <div class="mt-2.5 flex items-center gap-3">
                <flux:heading size="xl" class="tracking-tight text-slate-900 dark:text-slate-50">
                    {{ __('Course Sections') }}
                </flux:heading>
                <span class="inline-flex items-center rounded-full border border-slate-200 bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-700 tabular-nums dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                    {{ $this->stats['total_sections'] }}
                </span>
            </div>
            <flux:subheading class="mt-1 text-slate-500 dark:text-slate-400">
                {{ __('Manage active class sections, instructor assignments, enrollment keys, and seat capacity.') }}
            </flux:subheading>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <flux:button variant="outline" icon="arrow-down-tray" wire:click="exportCsv">
                {{ __('Export CSV') }}
            </flux:button>
            <flux:button variant="primary" icon="plus" wire:click="$toggle('showCreateForm')">
                {{ __('Create Class Section') }}
            </flux:button>
        </div>
    </div>

    <!-- 4 KPI Cards -->
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-xl border border-slate-200/80 bg-white p-4 shadow-xs dark:border-slate-800 dark:bg-slate-900">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">{{ __('Total Sections') }}</span>
                <span class="rounded-lg bg-slate-100 p-2 text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                    <flux:icon name="rectangle-stack" class="size-4" />
                </span>
            </div>
            <div class="mt-2 text-2xl font-semibold tracking-tight text-slate-900 tabular-nums dark:text-slate-50">
                {{ number_format($this->stats['total_sections']) }}
            </div>
        </div>

        <div class="rounded-xl border border-slate-200/80 bg-white p-4 shadow-xs dark:border-slate-800 dark:bg-slate-900">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">{{ __('Total Capacity') }}</span>
                <span class="rounded-lg bg-amber-500/10 p-2 text-amber-600 dark:text-amber-400">
                    <flux:icon name="chart-bar" class="size-4" />
                </span>
            </div>
            <div class="mt-2 text-2xl font-semibold tracking-tight text-slate-900 tabular-nums dark:text-slate-50">
                {{ number_format($this->stats['total_capacity']) }}
            </div>
        </div>

        <div class="rounded-xl border border-slate-200/80 bg-white p-4 shadow-xs dark:border-slate-800 dark:bg-slate-900">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">{{ __('Enrolled Students') }}</span>
                <span class="rounded-lg bg-blue-500/10 p-2 text-blue-600 dark:text-blue-400">
                    <flux:icon name="academic-cap" class="size-4" />
                </span>
            </div>
            <div class="mt-2 text-2xl font-semibold tracking-tight text-slate-900 tabular-nums dark:text-slate-50">
                {{ number_format($this->stats['enrolled_students']) }}
            </div>
        </div>

        <div class="rounded-xl border border-slate-200/80 bg-white p-4 shadow-xs dark:border-slate-800 dark:bg-slate-900">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">{{ __('Assigned Teachers') }}</span>
                <span class="rounded-lg bg-emerald-500/10 p-2 text-emerald-600 dark:text-emerald-400">
                    <flux:icon name="users" class="size-4" />
                </span>
            </div>
            <div class="mt-2 text-2xl font-semibold tracking-tight text-slate-900 tabular-nums dark:text-slate-50">
                {{ number_format($this->stats['assigned_teachers']) }}
            </div>
        </div>
    </div>

    <!-- Create Class Section Form -->
    @if ($showCreateForm)
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3 dark:border-slate-800">
                <div>
                    <flux:heading size="lg">{{ __('Create Class Section') }}</flux:heading>
                    <p class="text-xs text-slate-500 dark:text-slate-400">{{ __('Configure a new course section, enrollment key, and instructor.') }}</p>
                </div>
                <flux:button size="sm" variant="ghost" icon="x-mark" wire:click="$set('showCreateForm', false)" />
            </div>

            <form wire:submit="createCourse" class="mt-4 grid gap-4 md:grid-cols-2">
                <flux:input wire:model="title" :label="__('Class name')" type="text" placeholder="e.g. Introduction to Algorithms - Sec A" required />
                <flux:input wire:model="code" :label="__('Class code')" type="text" placeholder="e.g. CS301A" required />
                <flux:input wire:model="enrollment_key" :label="__('Enrollment key')" type="text" placeholder="e.g. CS301A-FALL" required />

                <flux:select wire:model="department_id" :label="__('Department')" required>
                    <option value="">{{ __('Select department') }}</option>
                    @foreach ($this->departments as $department)
                        <option value="{{ $department->id }}">{{ $department->name }}</option>
                    @endforeach
                </flux:select>

                <flux:select wire:model="faculty_profile_id" :label="__('Teacher')">
                    <option value="">{{ __('Unassigned') }}</option>
                    @foreach ($this->facultyProfiles as $faculty)
                        <option value="{{ $faculty->id }}">{{ $faculty->user?->name }} ({{ $faculty->employee_code }})</option>
                    @endforeach
                </flux:select>

                <flux:input wire:model="credits" :label="__('Credits')" type="number" min="1" max="12" required />
                <flux:input wire:model="capacity" :label="__('Capacity')" type="number" min="1" placeholder="e.g. 40" />
                <flux:input wire:model="semester" :label="__('Semester')" type="text" placeholder="e.g. Fall 2026" />
                <flux:input wire:model="description" :label="__('Description')" type="text" class="md:col-span-2" />

                <div class="md:col-span-2 flex items-center gap-3 pt-2">
                    <flux:button variant="primary" type="submit">{{ __('Save class') }}</flux:button>
                    <flux:button type="button" variant="ghost" wire:click="$set('showCreateForm', false)">{{ __('Cancel') }}</flux:button>
                    <x-action-message on="course-created">{{ __('Created.') }}</x-action-message>
                </div>
            </form>
        </div>
    @endif

    <!-- Unified Filter & View Toolbar -->
    <div class="rounded-xl border border-slate-200/80 bg-white p-3.5 shadow-xs dark:border-slate-800 dark:bg-slate-900 space-y-3">
        <div class="grid gap-2.5 sm:grid-cols-2 lg:grid-cols-4">
            <flux:input
                wire:model.live.debounce.300ms="search"
                size="sm"
                icon="magnifying-glass"
                :placeholder="__('Search classes by name, code, or key...')"
                clearable
            />

            <flux:select wire:model.live="departmentFilter" size="sm">
                <option value="">{{ __('All departments') }}</option>
                @foreach ($this->departments as $department)
                    <option value="{{ $department->id }}">{{ $department->name }}</option>
                @endforeach
            </flux:select>

            <flux:select wire:model.live="semesterFilter" size="sm">
                <option value="">{{ __('All semesters') }}</option>
                @foreach ($this->semesters as $sem)
                    <option value="{{ $sem }}">{{ $sem }}</option>
                @endforeach
            </flux:select>

            <flux:select wire:model.live="statusFilter" size="sm">
                <option value="">{{ __('All statuses') }}</option>
                <option value="active">{{ __('Active') }}</option>
                <option value="inactive">{{ __('Inactive') }}</option>
            </flux:select>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-3 dark:border-slate-800">
            <div class="flex flex-wrap items-center gap-2.5">
                <div class="flex items-center gap-1.5">
                    <span class="text-xs font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400">{{ __('Sort') }}</span>
                    <flux:select wire:model.live="sortBy" size="sm" class="w-40">
                        <option value="newest">{{ __('Newest') }}</option>
                        <option value="title">{{ __('Class Name') }}</option>
                        <option value="code">{{ __('Code') }}</option>
                        <option value="enrollments_count">{{ __('Most Enrolled') }}</option>
                    </flux:select>
                </div>

                @if ($this->hasActiveFilters)
                    <flux:button
                        size="sm"
                        variant="ghost"
                        wire:click="resetFilters"
                        icon="arrow-path"
                        class="text-slate-500 hover:text-slate-900 dark:text-slate-400 dark:hover:text-slate-100"
                    >
                        {{ __('Reset') }}
                    </flux:button>
                @endif
            </div>

            <!-- List / Grid View Toggle -->
            <div class="inline-flex items-center rounded-lg bg-slate-100 p-0.5 dark:bg-slate-800">
                <button
                    type="button"
                    wire:click="$set('viewMode', 'list')"
                    class="inline-flex items-center gap-1.5 rounded-md px-2.5 py-1 text-xs font-medium transition-all {{ $viewMode === 'list' ? 'bg-white text-slate-900 shadow-xs dark:bg-slate-900 dark:text-slate-100' : 'text-slate-500 hover:text-slate-900 dark:text-slate-400 dark:hover:text-slate-100' }}"
                >
                    <flux:icon name="bars-3" class="size-3.5" />
                    {{ __('List') }}
                </button>
                <button
                    type="button"
                    wire:click="$set('viewMode', 'grid')"
                    class="inline-flex items-center gap-1.5 rounded-md px-2.5 py-1 text-xs font-medium transition-all {{ $viewMode === 'grid' ? 'bg-white text-slate-900 shadow-xs dark:bg-slate-900 dark:text-slate-100' : 'text-slate-500 hover:text-slate-900 dark:text-slate-400 dark:hover:text-slate-100' }}"
                >
                    <flux:icon name="squares-2x2" class="size-3.5" />
                    {{ __('Grid') }}
                </button>
            </div>
        </div>
    </div>

    <!-- Content: List Table or Grid Cards -->
    @if ($viewMode === 'list')
        <div class="overflow-hidden rounded-xl border border-slate-200/80 bg-white shadow-xs dark:border-slate-800 dark:bg-slate-900">
            <div class="overflow-x-auto">
                <table class="min-w-full text-left text-sm">
                    <thead class="border-b border-slate-200/80 bg-slate-50/80 text-xs font-semibold uppercase tracking-wider text-slate-500 dark:border-slate-800 dark:bg-slate-800/50 dark:text-slate-400">
                        <tr>
                            <th class="px-4 py-3">{{ __('Class Name') }}</th>
                            <th class="px-4 py-3">{{ __('Department') }}</th>
                            <th class="px-4 py-3">{{ __('Teacher') }}</th>
                            <th class="px-4 py-3">{{ __('Enrollment Key') }}</th>
                            <th class="px-4 py-3">{{ __('Capacity & Fill') }}</th>
                            <th class="px-4 py-3">{{ __('Status') }}</th>
                            <th class="px-4 py-3 text-right">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200/80 dark:divide-slate-800">
                        @forelse ($this->courses as $course)
                            @php
                                $teacherName = $course->facultyProfile?->user?->name;
                                $teacherInitials = $teacherName
                                    ? collect(explode(' ', $teacherName))->filter()->map(fn ($p) => mb_substr($p, 0, 1))->take(2)->implode('')
                                    : '—';
                                $enrolled = $course->enrollments_count ?? 0;
                                $cap = $course->capacity;
                                $fillPct = ($cap && $cap > 0) ? min(100, (int) round(($enrolled / $cap) * 100)) : 0;
                            @endphp
                            <tr class="transition-colors hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                                <td class="px-4 py-3.5">
                                    <div class="font-semibold text-slate-900 dark:text-slate-100">{{ $course->title }}</div>
                                    <div class="mt-0.5 flex items-center gap-1.5 font-mono text-xs uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                        <span>{{ $course->code }}</span>
                                        @if ($course->semester)
                                            <span>&middot;</span>
                                            <span>{{ $course->semester }}</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-4 py-3.5">
                                    <span class="inline-flex items-center rounded-full bg-blue-50 px-2.5 py-0.5 text-xs font-medium text-blue-700 dark:bg-blue-900/30 dark:text-blue-300">
                                        {{ $course->department?->name ?? __('Unassigned') }}
                                    </span>
                                </td>
                                <td class="px-4 py-3.5">
                                    @if ($teacherName)
                                        <div class="flex items-center gap-2.5">
                                            <span class="inline-flex size-7 shrink-0 items-center justify-center rounded-full bg-slate-100 text-xs font-semibold text-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                                {{ $teacherInitials }}
                                            </span>
                                            <span class="font-medium text-slate-800 dark:text-slate-200">{{ $teacherName }}</span>
                                        </div>
                                    @else
                                        <span class="text-xs italic text-slate-400">{{ __('Unassigned') }}</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5">
                                    <span class="font-mono inline-flex items-center rounded-md border border-slate-200 bg-slate-50 px-2 py-0.5 text-xs font-medium text-slate-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                        {{ $course->enrollment_key }}
                                    </span>
                                </td>
                                <td class="px-4 py-3.5">
                                    <div class="w-32 space-y-1">
                                        <div class="flex items-center justify-between text-xs tabular-nums">
                                            <span class="font-medium text-slate-700 dark:text-slate-300">{{ $enrolled }} / {{ $cap ?? '∞' }}</span>
                                            @if ($cap)
                                                <span class="text-slate-400">{{ $fillPct }}%</span>
                                            @endif
                                        </div>
                                        @if ($cap)
                                            <div class="h-1.5 w-full overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800">
                                                <div
                                                    class="h-full rounded-full {{ $fillPct >= 90 ? 'bg-amber-500' : 'bg-slate-700 dark:bg-amber-400' }}"
                                                    style="width: {{ $fillPct }}%"
                                                ></div>
                                            </div>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-4 py-3.5">
                                    <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-medium {{ $course->is_active ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-300' : 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-400' }}">
                                        <span class="size-1.5 rounded-full {{ $course->is_active ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>
                                        {{ $course->is_active ? __('Active') : __('Inactive') }}
                                    </span>
                                </td>
                                <td class="px-4 py-3.5 text-right">
                                    <div class="inline-flex items-center justify-end gap-1">
                                        <flux:button size="sm" variant="ghost" :href="route('courses.home', $course)" wire:navigate>
                                            {{ __('View') }}
                                        </flux:button>
                                        <flux:button size="sm" variant="ghost" icon-trailing="arrow-right" :href="route('courses.show', $course)" wire:navigate>
                                            {{ __('Manage') }}
                                        </flux:button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-4 py-12 text-center text-slate-500 dark:text-slate-400">
                                    {{ __('No classes found.') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @else
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @forelse ($this->courses as $course)
                @php
                    $teacherName = $course->facultyProfile?->user?->name;
                    $teacherInitials = $teacherName
                        ? collect(explode(' ', $teacherName))->filter()->map(fn ($p) => mb_substr($p, 0, 1))->take(2)->implode('')
                        : '—';
                    $enrolled = $course->enrollments_count ?? 0;
                    $cap = $course->capacity;
                    $fillPct = ($cap && $cap > 0) ? min(100, (int) round(($enrolled / $cap) * 100)) : 0;
                @endphp
                <div class="flex flex-col justify-between overflow-hidden rounded-xl border border-slate-200/80 bg-white shadow-xs transition-shadow hover:shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <div class="h-1 w-full {{ $course->is_active ? 'bg-gradient-to-r from-slate-800 to-amber-500 dark:from-amber-400 dark:to-amber-600' : 'bg-slate-300 dark:bg-slate-700' }}"></div>
                    <div class="flex-1 p-5 space-y-3">
                        <div class="flex items-start justify-between gap-2">
                            <span class="font-mono text-xs font-semibold uppercase tracking-wider text-amber-700 dark:text-amber-400">
                                {{ $course->code }} @if ($course->semester) &middot; {{ $course->semester }} @endif
                            </span>
                            <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-medium {{ $course->is_active ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-300' : 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-400' }}">
                                <span class="size-1.5 rounded-full {{ $course->is_active ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>
                                {{ $course->is_active ? __('Active') : __('Inactive') }}
                            </span>
                        </div>

                        <div>
                            <h3 class="text-base font-semibold text-slate-900 dark:text-slate-100">{{ $course->title }}</h3>
                            <div class="mt-1.5">
                                <span class="inline-flex items-center rounded-full bg-blue-50 px-2.5 py-0.5 text-xs font-medium text-blue-700 dark:bg-blue-900/30 dark:text-blue-300">
                                    {{ $course->department?->name ?? __('Unassigned') }}
                                </span>
                            </div>
                        </div>

                        <div class="flex items-center justify-between text-xs text-slate-500 dark:text-slate-400">
                            <div class="flex items-center gap-2">
                                <span class="inline-flex size-6 items-center justify-center rounded-full bg-slate-100 text-[11px] font-semibold text-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                    {{ $teacherInitials }}
                                </span>
                                <span class="text-slate-700 dark:text-slate-300">{{ $teacherName ?? __('Unassigned') }}</span>
                            </div>
                            <span class="font-mono rounded border border-slate-200 bg-slate-50 px-1.5 py-0.5 text-[11px] text-slate-600 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                {{ $course->enrollment_key }}
                            </span>
                        </div>

                        <div class="space-y-1 pt-1">
                            <div class="flex items-center justify-between text-xs tabular-nums">
                                <span class="text-slate-500 dark:text-slate-400">{{ __('Enrolled') }}</span>
                                <span class="font-medium text-slate-800 dark:text-slate-200">{{ $enrolled }} / {{ $cap ?? '∞' }}</span>
                            </div>
                            @if ($cap)
                                <div class="h-1.5 w-full overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800">
                                    <div class="h-full rounded-full {{ $fillPct >= 90 ? 'bg-amber-500' : 'bg-slate-700 dark:bg-amber-400' }}" style="width: {{ $fillPct }}%"></div>
                                </div>
                            @endif
                        </div>
                    </div>

                    <div class="flex items-center justify-between border-t border-slate-100 bg-slate-50/50 px-5 py-3 dark:border-slate-800 dark:bg-slate-800/30">
                        <flux:button size="sm" variant="ghost" :href="route('courses.home', $course)" wire:navigate>
                            {{ __('View') }}
                        </flux:button>
                        <flux:button size="sm" variant="ghost" icon-trailing="arrow-right" :href="route('courses.show', $course)" wire:navigate>
                            {{ __('Manage') }}
                        </flux:button>
                    </div>
                </div>
            @empty
                <div class="col-span-full rounded-xl border border-slate-200/80 bg-white p-12 text-center text-slate-500 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-400">
                    {{ __('No classes found.') }}
                </div>
            @endforelse
        </div>
    @endif

    <div>
        {{ $this->courses->onEachSide(1)->links() }}
    </div>
</div>
