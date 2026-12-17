<?php

use App\Enums\RoleName;
use App\Models\Course;
use App\Models\Department;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Course Catalog')] class extends Component
{
    use WithPagination;

    public string $search = '';

    public ?int $department_id = null;

    public string $semester = '';

    public bool $my_only = true;

    public bool $show_archived = false;

    public string $sort_by = 'created_at';

    public string $sort_direction = 'desc';

    public int $per_page = 9;

    public string $viewMode = 'grid';

    public function mount(): void
    {
        if (! auth()->user()->can('courses.view-any')) {
            abort(403);
        }
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedDepartmentId(): void
    {
        $this->resetPage();
    }

    public function updatedSemester(): void
    {
        $this->resetPage();
    }

    public function updatedMyOnly(): void
    {
        $this->resetPage();
    }

    public function updatedShowArchived(): void
    {
        $this->resetPage();
    }

    public function updatedSortBy(): void
    {
        if (! in_array($this->sort_by, ['created_at', 'title', 'code', 'semester', 'enrollments_count'], true)) {
            $this->sort_by = 'created_at';
        }

        $this->resetPage();
    }

    public function updatedSortDirection(): void
    {
        if (! in_array($this->sort_direction, ['asc', 'desc'], true)) {
            $this->sort_direction = 'desc';
        }

        $this->resetPage();
    }

    public function updatedPerPage(): void
    {
        if (! in_array($this->per_page, [6, 9, 12, 24], true)) {
            $this->per_page = 9;
        }

        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->search = '';
        $this->department_id = null;
        $this->semester = '';
        $this->show_archived = false;
        $this->sort_by = 'created_at';
        $this->sort_direction = 'desc';
        $this->per_page = 9;
        $this->resetPage();
    }

    #[Computed]
    public function hasActiveFilters(): bool
    {
        return $this->search !== ''
            || $this->department_id !== null
            || $this->semester !== ''
            || $this->show_archived
            || $this->sort_by !== 'created_at'
            || $this->sort_direction !== 'desc'
            || $this->per_page !== 9;
    }

    #[Computed]
    public function isManager(): bool
    {
        return auth()->user()->hasAnyRole([RoleName::Admin->value, RoleName::DepartmentStaff->value]);
    }

    #[Computed]
    public function isFaculty(): bool
    {
        return auth()->user()->hasRole(RoleName::Faculty->value);
    }

    #[Computed]
    public function departments()
    {
        return Department::query()->orderBy('name')->get(['id', 'name']);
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

    #[Computed]
    public function enrolledCourseIds(): array
    {
        return auth()->user()->enrollments()->pluck('course_id')->all();
    }

    #[Computed]
    public function courses()
    {
        return Course::query()
            ->with(['department', 'facultyProfile.user'])
            ->withCount('enrollments')
            ->when($this->search !== '', function (Builder $query): void {
                $query->where(function (Builder $builder): void {
                    $builder
                        ->where('title', 'like', "%{$this->search}%")
                        ->orWhere('code', 'like', "%{$this->search}%")
                        ->orWhereHas('department', fn (Builder $departmentQuery) => $departmentQuery->where('name', 'like', "%{$this->search}%"));
                });
            })
            ->when($this->department_id, fn (Builder $query) => $query->where('department_id', $this->department_id))
            ->when($this->semester !== '', fn (Builder $query) => $query->where('semester', $this->semester))
            ->when(! $this->isManager, function (Builder $query): void {
                $query->where(function (Builder $builder): void {
                    $builder
                        ->where('is_active', true)
                        ->orWhereHas('enrollments', fn (Builder $enrollmentQuery) => $enrollmentQuery->where('user_id', auth()->id()));
                });
            })
            ->when($this->isManager && ! $this->show_archived, fn (Builder $query) => $query->where('is_active', true))
            ->when($this->my_only, function (Builder $query): void {
                if ($this->isFaculty) {
                    $query->whereHas('facultyProfile', fn (Builder $facultyQuery) => $facultyQuery->where('user_id', auth()->id()));

                    return;
                }

                $query->whereHas('enrollments', fn (Builder $enrollmentQuery) => $enrollmentQuery->where('user_id', auth()->id()));
            })
            ->orderBy(
                in_array($this->sort_by, ['created_at', 'title', 'code', 'semester', 'enrollments_count'], true)
                    ? $this->sort_by
                    : 'created_at',
                in_array($this->sort_direction, ['asc', 'desc'], true)
                    ? $this->sort_direction
                    : 'desc',
            )
            ->paginate($this->per_page);
    }
}; ?>

<div class="mx-auto w-full max-w-7xl space-y-6 p-4 sm:p-6 lg:p-8">
    <!-- Header -->
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <nav class="flex items-center gap-2 text-xs font-medium text-slate-500 dark:text-slate-400">
                <a href="{{ route('dashboard') }}" wire:navigate class="hover:text-slate-900 dark:hover:text-slate-100 transition-colors">
                    {{ __('Dashboard') }}
                </a>
                <flux:icon name="chevron-right" class="size-3.5 text-slate-400" />
                <span>{{ __('Courses') }}</span>
                <flux:icon name="chevron-right" class="size-3.5 text-slate-400" />
                <span class="rounded-md bg-slate-100 px-2 py-0.5 text-slate-900 dark:bg-slate-800 dark:text-slate-100">
                    {{ __('Course Catalog') }}
                </span>
            </nav>

            <div class="mt-2.5 flex items-center gap-3">
                <flux:heading size="xl" class="tracking-tight text-slate-900 dark:text-slate-50">
                    {{ __('Course Catalog') }}
                </flux:heading>
                <span class="inline-flex items-center rounded-full border border-slate-200 bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-700 tabular-nums dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                    {{ $this->courses->total() }}
                </span>
            </div>
            <flux:subheading class="mt-1 text-slate-500 dark:text-slate-400">
                {{ __('Browse available classes, check seat availability, and open course homepages.') }}
            </flux:subheading>
        </div>
    </div>

    <!-- Unified Filter & View Toolbar -->
    <div class="rounded-xl border border-slate-200/80 bg-white p-4 shadow-xs dark:border-slate-800 dark:bg-slate-900 space-y-3">
        <!-- Top Row: Search & Filters -->
        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <div class="sm:col-span-2">
                <flux:input
                    wire:model.live.debounce.300ms="search"
                    size="sm"
                    icon="magnifying-glass"
                    :placeholder="__('Search classes by title, code, or department...')"
                    clearable
                />
            </div>

            <div>
                <flux:select wire:model.live="department_id" size="sm">
                    <option value="">{{ __('All departments') }}</option>
                    @foreach ($this->departments as $department)
                        <option value="{{ $department->id }}">{{ $department->name }}</option>
                    @endforeach
                </flux:select>
            </div>

            <div>
                <flux:select wire:model.live="semester" size="sm">
                    <option value="">{{ __('All semesters') }}</option>
                    @foreach ($this->semesters as $semester)
                        <option value="{{ $semester }}">{{ $semester }}</option>
                    @endforeach
                </flux:select>
            </div>
        </div>

        <!-- Bottom Row: Toggles, Sorting, Per Page & View Mode -->
        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-3 text-sm dark:border-slate-800">
            <div class="flex flex-wrap items-center gap-4">
                <flux:checkbox wire:model.live="my_only" :label="__('My Classes Only')" />
                @if ($this->isManager)
                    <flux:checkbox wire:model.live="show_archived" :label="__('Show archived')" />
                @endif
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <!-- Sort Group -->
                <div class="flex items-center gap-1.5">
                    <span class="text-xs font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400 shrink-0">{{ __('Sort') }}</span>
                    <flux:select wire:model.live="sort_by" size="sm" class="w-36">
                        <option value="created_at">{{ __('Newest') }}</option>
                        <option value="title">{{ __('Title') }}</option>
                        <option value="code">{{ __('Code') }}</option>
                        <option value="semester">{{ __('Semester') }}</option>
                        <option value="enrollments_count">{{ __('Enrollments') }}</option>
                    </flux:select>
                    <flux:button
                        size="sm"
                        variant="subtle"
                        wire:click="$set('sort_direction', $sort_direction === 'asc' ? 'desc' : 'asc')"
                        :icon="$sort_direction === 'asc' ? 'arrow-up' : 'arrow-down'"
                        :tooltip="$sort_direction === 'asc' ? __('Ascending') : __('Descending')"
                        aria-label="{{ __('Toggle sort direction') }}"
                    />
                </div>

                <div class="hidden h-4 w-px bg-slate-200 dark:bg-slate-700 sm:block"></div>

                <!-- Per Page -->
                <div class="flex items-center gap-1.5">
                    <span class="text-xs font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400 shrink-0">{{ __('Show') }}</span>
                    <flux:select wire:model.live="per_page" size="sm" class="w-20">
                        <option value="6">6</option>
                        <option value="9">9</option>
                        <option value="12">12</option>
                        <option value="24">24</option>
                    </flux:select>
                </div>

                @if ($this->hasActiveFilters)
                    <div class="hidden h-4 w-px bg-slate-200 dark:bg-slate-700 sm:block"></div>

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

                <div class="hidden h-4 w-px bg-slate-200 dark:bg-slate-700 sm:block"></div>

                <!-- Grid / List View Toggle -->
                <div class="inline-flex items-center rounded-lg bg-slate-100 p-0.5 dark:bg-slate-800">
                    <button
                        type="button"
                        wire:click="$set('viewMode', 'grid')"
                        class="inline-flex items-center gap-1.5 rounded-md px-2.5 py-1 text-xs font-medium transition-all {{ $viewMode === 'grid' ? 'bg-white text-slate-900 shadow-xs dark:bg-slate-900 dark:text-slate-100' : 'text-slate-500 hover:text-slate-900 dark:text-slate-400 dark:hover:text-slate-100' }}"
                    >
                        <flux:icon name="squares-2x2" class="size-3.5" />
                        {{ __('Grid') }}
                    </button>
                    <button
                        type="button"
                        wire:click="$set('viewMode', 'list')"
                        class="inline-flex items-center gap-1.5 rounded-md px-2.5 py-1 text-xs font-medium transition-all {{ $viewMode === 'list' ? 'bg-white text-slate-900 shadow-xs dark:bg-slate-900 dark:text-slate-100' : 'text-slate-500 hover:text-slate-900 dark:text-slate-400 dark:hover:text-slate-100' }}"
                    >
                        <flux:icon name="bars-3" class="size-3.5" />
                        {{ __('List') }}
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Content: Grid (default) or List -->
    @if ($viewMode === 'grid')
        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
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
                    <!-- Colored Top Accent Bar -->
                    <div class="h-1.5 w-full {{ $course->is_active ? 'bg-gradient-to-r from-slate-800 via-slate-700 to-amber-500 dark:from-amber-400 dark:to-amber-600' : 'bg-slate-300 dark:bg-slate-700' }}"></div>

                    <div class="flex-1 p-5 space-y-3.5">
                        <div class="flex items-start justify-between gap-2">
                            <div class="flex flex-wrap items-center gap-1.5 text-xs">
                                <span class="font-mono font-semibold uppercase tracking-wider text-amber-700 dark:text-amber-400">
                                    {{ $course->code }}
                                </span>
                                @if ($course->department)
                                    <span class="text-slate-300 dark:text-slate-600">&middot;</span>
                                    <span class="font-medium text-slate-600 dark:text-slate-300">{{ $course->department->name }}</span>
                                @endif
                            </div>

                            <span class="inline-flex shrink-0 items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-medium {{ $course->is_active ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-300' : 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-400' }}">
                                <span class="size-1.5 rounded-full {{ $course->is_active ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>
                                {{ $course->is_active ? __('Active') : __('Archived') }}
                            </span>
                        </div>

                        <h3 class="text-base font-semibold leading-snug text-slate-900 dark:text-slate-100">
                            {{ $course->title }}
                        </h3>

                        <div class="flex items-center justify-between text-xs text-slate-500 dark:text-slate-400">
                            <div class="flex items-center gap-2">
                                <span class="inline-flex size-6 shrink-0 items-center justify-center rounded-full bg-slate-100 text-[11px] font-semibold text-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                    {{ $teacherInitials }}
                                </span>
                                <span class="font-medium text-slate-700 dark:text-slate-300">{{ $teacherName ?? __('Unassigned') }}</span>
                            </div>
                            <span class="inline-flex items-center rounded-md bg-slate-100 px-2 py-0.5 font-medium text-slate-700 tabular-nums dark:bg-slate-800 dark:text-slate-300">
                                {{ $course->credits ?? 3 }} {{ __('Credits') }}
                            </span>
                        </div>

                        <div class="space-y-1.5 pt-1 text-xs">
                            <div class="flex items-center justify-between text-slate-500 dark:text-slate-400">
                                <span>{{ __('Semester') }}: <strong class="font-medium text-slate-700 dark:text-slate-300">{{ $course->semester ?: '—' }}</strong></span>
                                <span class="tabular-nums">{{ __('Enrolled') }}: <strong class="font-medium text-slate-800 dark:text-slate-200">{{ $enrolled }} / {{ $cap ?? '∞' }}</strong></span>
                            </div>
                            @if ($cap)
                                <div class="h-1.5 w-full overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800">
                                    <div class="h-full rounded-full {{ $fillPct >= 90 ? 'bg-amber-500' : 'bg-slate-700 dark:bg-amber-400' }}" style="width: {{ $fillPct }}%"></div>
                                </div>
                            @endif
                        </div>
                    </div>

                    <div class="flex items-center justify-between gap-2 border-t border-slate-100 bg-slate-50/50 px-5 py-3 dark:border-slate-800 dark:bg-slate-800/30">
                        <flux:button size="sm" variant="primary" icon-trailing="arrow-right" :href="route('courses.home', $course)" wire:navigate>
                            {{ __('Open Course') }}
                        </flux:button>

                        @if ($this->isManager)
                            <flux:button size="sm" variant="ghost" :href="route('courses.show', $course)" wire:navigate>
                                {{ __('Manage') }}
                            </flux:button>
                        @endif
                    </div>
                </div>
            @empty
                <div class="col-span-full rounded-xl border border-slate-200/80 bg-white p-12 text-center text-slate-500 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-400">
                    {{ __('No classes matched your filters.') }}
                </div>
            @endforelse
        </div>
    @else
        <div class="overflow-hidden rounded-xl border border-slate-200/80 bg-white shadow-xs dark:border-slate-800 dark:bg-slate-900">
            <div class="overflow-x-auto">
                <table class="min-w-full text-left text-sm">
                    <thead class="border-b border-slate-200/80 bg-slate-50/80 text-xs font-semibold uppercase tracking-wider text-slate-500 dark:border-slate-800 dark:bg-slate-800/50 dark:text-slate-400">
                        <tr>
                            <th class="px-4 py-3">{{ __('Course') }}</th>
                            <th class="px-4 py-3">{{ __('Department') }}</th>
                            <th class="px-4 py-3">{{ __('Instructor') }}</th>
                            <th class="px-4 py-3">{{ __('Semester') }}</th>
                            <th class="px-4 py-3">{{ __('Enrolled') }}</th>
                            <th class="px-4 py-3">{{ __('Status') }}</th>
                            <th class="px-4 py-3 text-right">{{ __('Action') }}</th>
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
                            @endphp
                            <tr class="transition-colors hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                                <td class="px-4 py-3.5">
                                    <div class="font-semibold text-slate-900 dark:text-slate-100">{{ $course->title }}</div>
                                    <div class="mt-0.5 flex items-center gap-2 font-mono text-xs uppercase tracking-wider text-amber-700 dark:text-amber-400">
                                        <span>{{ $course->code }}</span>
                                        <span class="text-slate-400">&middot; {{ $course->credits ?? 3 }} {{ __('Cr') }}</span>
                                    </div>
                                </td>
                                <td class="px-4 py-3.5">
                                    <span class="inline-flex items-center rounded-full bg-blue-50 px-2.5 py-0.5 text-xs font-medium text-blue-700 dark:bg-blue-900/30 dark:text-blue-300">
                                        {{ $course->department?->name ?? __('Unassigned') }}
                                    </span>
                                </td>
                                <td class="px-4 py-3.5">
                                    @if ($teacherName)
                                        <div class="flex items-center gap-2">
                                            <span class="inline-flex size-6 shrink-0 items-center justify-center rounded-full bg-slate-100 text-[11px] font-semibold text-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                                {{ $teacherInitials }}
                                            </span>
                                            <span class="text-slate-700 dark:text-slate-300">{{ $teacherName }}</span>
                                        </div>
                                    @else
                                        <span class="text-xs italic text-slate-400">{{ __('Unassigned') }}</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 text-slate-600 dark:text-slate-400">
                                    {{ $course->semester ?: '—' }}
                                </td>
                                <td class="px-4 py-3.5 tabular-nums text-slate-700 dark:text-slate-300">
                                    {{ $enrolled }} / {{ $cap ?? '∞' }}
                                </td>
                                <td class="px-4 py-3.5">
                                    <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-medium {{ $course->is_active ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-300' : 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-400' }}">
                                        <span class="size-1.5 rounded-full {{ $course->is_active ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>
                                        {{ $course->is_active ? __('Active') : __('Archived') }}
                                    </span>
                                </td>
                                <td class="px-4 py-3.5 text-right">
                                    <div class="inline-flex items-center justify-end gap-1">
                                        <flux:button size="sm" variant="primary" :href="route('courses.home', $course)" wire:navigate>
                                            {{ __('Open Course') }}
                                        </flux:button>
                                        @if ($this->isManager)
                                            <flux:button size="sm" variant="ghost" :href="route('courses.show', $course)" wire:navigate>
                                                {{ __('Manage') }}
                                            </flux:button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-4 py-12 text-center text-slate-500 dark:text-slate-400">
                                    {{ __('No classes matched your filters.') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <div>
        {{ $this->courses->onEachSide(1)->links() }}
    </div>
</div>
