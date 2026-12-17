<?php

use App\Livewire\Concerns\HasToastFeedback;
use App\Models\Course;
use App\Models\Department;
use App\Models\FacultyProfile;
use App\Models\Subject;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;
use Symfony\Component\HttpFoundation\StreamedResponse;

new #[Title('Subjects Catalog')] class extends Component
{
    use HasToastFeedback;
    use WithPagination;

    public string $search = '';

    public ?int $departmentFilter = null;

    public string $sortBy = 'title';

    public string $viewMode = 'list';

    public string $title = '';

    public string $code = '';

    public ?int $department_id = null;

    public ?int $faculty_profile_id = null;

    public string $description = '';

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

    public function updatedSortBy(): void
    {
        if (! in_array($this->sortBy, ['code', 'title', 'credits'], true)) {
            $this->sortBy = 'title';
        }

        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->search = '';
        $this->departmentFilter = null;
        $this->sortBy = 'title';
        $this->resetPage();
    }

    #[Computed]
    public function stats(): array
    {
        return [
            'total_subjects' => Course::query()->count(),
            'active_departments' => Department::query()->where('is_active', true)->count(),
            'average_credits' => number_format((float) (Course::query()->avg('credits') ?? 0), 1),
            'course_sections' => Subject::query()->count() ?: Course::query()->where('is_active', true)->count(),
        ];
    }

    protected function filteredQuery(): Builder
    {
        return Course::query()
            ->with('department')
            ->when($this->search !== '', function (Builder $query): void {
                $query->where(function (Builder $builder): void {
                    $builder
                        ->where('title', 'like', "%{$this->search}%")
                        ->orWhere('code', 'like', "%{$this->search}%")
                        ->orWhere('description', 'like', "%{$this->search}%")
                        ->orWhereHas('department', fn (Builder $departmentQuery) => $departmentQuery->where('name', 'like', "%{$this->search}%"));
                });
            })
            ->when($this->departmentFilter, fn (Builder $query) => $query->where('department_id', $this->departmentFilter))
            ->orderBy(in_array($this->sortBy, ['code', 'title', 'credits'], true) ? $this->sortBy : 'title');
    }

    #[Computed]
    public function subjects()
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
        return FacultyProfile::query()->with('user:id,name')->orderBy('employee_code')->get();
    }

    public function exportCsv(): StreamedResponse
    {
        Gate::authorize('viewAny', Course::class);

        $subjects = $this->filteredQuery()->get();
        $filename = 'subjects-catalog-' . now()->format('Y-m-d') . '.csv';

        return response()->streamDownload(function () use ($subjects): void {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Code', 'Subject Title', 'Department', 'Credits', 'Description']);

            foreach ($subjects as $subject) {
                fputcsv($handle, [
                    $subject->code,
                    $subject->title,
                    $subject->department?->name ?? 'Unassigned',
                    $subject->credits ?? 3,
                    $subject->description ?? '',
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function createSubject(): void
    {
        Gate::authorize('create', Course::class);

        $validated = $this->validate([
            'title' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:20', 'unique:courses,code'],
            'department_id' => ['required', 'exists:departments,id'],
            'faculty_profile_id' => ['nullable', 'exists:faculty_profiles,id'],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);

        $subject = Subject::firstOrCreate(
            ['code' => $validated['code']],
            [
                'department_id' => $validated['department_id'],
                'title' => $validated['title'],
                'description' => $validated['description'] ?? null,
                'credits' => 3,
            ]
        );

        Course::query()->create($validated + [
            'subject_id' => $subject->id,
            'credits' => 3,
            'is_active' => true,
        ]);

        $this->reset([
            'title',
            'code',
            'department_id',
            'faculty_profile_id',
            'description',
            'showCreateForm',
        ]);

        $this->successToast(__('Subject created successfully.'));
        $this->dispatch('subject-created');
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
                    {{ __('Subjects') }}
                </span>
            </nav>

            <div class="mt-2.5 flex items-center gap-3">
                <flux:heading size="xl" class="tracking-tight text-slate-900 dark:text-slate-50">
                    {{ __('Subjects Catalog') }}
                </flux:heading>
                <span class="inline-flex items-center rounded-full border border-slate-200 bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-700 tabular-nums dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                    {{ $this->stats['total_subjects'] }}
                </span>
            </div>
            <flux:subheading class="mt-1 text-slate-500 dark:text-slate-400">
                {{ __('Curriculum master catalog, credit units, and departmental subject mapping.') }}
            </flux:subheading>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <flux:button variant="outline" icon="arrow-down-tray" wire:click="exportCsv">
                {{ __('Export CSV') }}
            </flux:button>
            <flux:button variant="primary" icon="plus" wire:click="$toggle('showCreateForm')">
                {{ __('Add Subject') }}
            </flux:button>
        </div>
    </div>

    <!-- 4 KPI Cards -->
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-xl border border-slate-200/80 bg-white p-4 shadow-xs dark:border-slate-800 dark:bg-slate-900">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">{{ __('Total Subjects') }}</span>
                <span class="rounded-lg bg-slate-100 p-2 text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                    <flux:icon name="book-open" class="size-4" />
                </span>
            </div>
            <div class="mt-2 text-2xl font-semibold tracking-tight text-slate-900 tabular-nums dark:text-slate-50">
                {{ number_format($this->stats['total_subjects']) }}
            </div>
        </div>

        <div class="rounded-xl border border-slate-200/80 bg-white p-4 shadow-xs dark:border-slate-800 dark:bg-slate-900">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">{{ __('Active Departments') }}</span>
                <span class="rounded-lg bg-blue-500/10 p-2 text-blue-600 dark:text-blue-400">
                    <flux:icon name="building-office-2" class="size-4" />
                </span>
            </div>
            <div class="mt-2 text-2xl font-semibold tracking-tight text-slate-900 tabular-nums dark:text-slate-50">
                {{ number_format($this->stats['active_departments']) }}
            </div>
        </div>

        <div class="rounded-xl border border-slate-200/80 bg-white p-4 shadow-xs dark:border-slate-800 dark:bg-slate-900">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">{{ __('Average Credits') }}</span>
                <span class="rounded-lg bg-amber-500/10 p-2 text-amber-600 dark:text-amber-400">
                    <flux:icon name="sparkles" class="size-4" />
                </span>
            </div>
            <div class="mt-2 text-2xl font-semibold tracking-tight text-slate-900 tabular-nums dark:text-slate-50">
                {{ $this->stats['average_credits'] }}
            </div>
        </div>

        <div class="rounded-xl border border-slate-200/80 bg-white p-4 shadow-xs dark:border-slate-800 dark:bg-slate-900">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">{{ __('Associated Course Sections') }}</span>
                <span class="rounded-lg bg-emerald-500/10 p-2 text-emerald-600 dark:text-emerald-400">
                    <flux:icon name="rectangle-stack" class="size-4" />
                </span>
            </div>
            <div class="mt-2 text-2xl font-semibold tracking-tight text-slate-900 tabular-nums dark:text-slate-50">
                {{ number_format($this->stats['course_sections']) }}
            </div>
        </div>
    </div>

    <!-- Create Subject Card -->
    @if ($showCreateForm)
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3 dark:border-slate-800">
                <div>
                    <flux:heading size="lg">{{ __('Create Subject') }}</flux:heading>
                    <p class="text-xs text-slate-500 dark:text-slate-400">{{ __('Add a new subject to the academic catalog.') }}</p>
                </div>
                <flux:button size="sm" variant="ghost" icon="x-mark" wire:click="$set('showCreateForm', false)" />
            </div>

            <form wire:submit="createSubject" class="mt-4 grid gap-4 md:grid-cols-2">
                <flux:input wire:model="title" :label="__('Subject name')" type="text" placeholder="e.g. Data Structures & Algorithms" required />
                <flux:input wire:model="code" :label="__('Code')" type="text" placeholder="e.g. CS201" required />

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

                <flux:input wire:model="description" :label="__('Description')" type="text" class="md:col-span-2" placeholder="Course syllabus summary or learning outcomes..." />

                <div class="md:col-span-2 flex items-center gap-3 pt-2">
                    <flux:button variant="primary" type="submit">{{ __('Save subject') }}</flux:button>
                    <flux:button type="button" variant="ghost" wire:click="$set('showCreateForm', false)">{{ __('Cancel') }}</flux:button>
                    <x-action-message on="subject-created">{{ __('Created.') }}</x-action-message>
                </div>
            </form>
        </div>
    @endif

    <!-- Unified Filter & View Toolbar -->
    <div class="rounded-xl border border-slate-200/80 bg-white p-3.5 shadow-xs dark:border-slate-800 dark:bg-slate-900">
        <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
            <div class="flex flex-1 flex-wrap items-center gap-2.5">
                <div class="w-full sm:max-w-xs">
                    <flux:input
                        wire:model.live.debounce.300ms="search"
                        size="sm"
                        icon="magnifying-glass"
                        :placeholder="__('Search subjects by name or code...')"
                        clearable
                    />
                </div>

                <flux:select wire:model.live="departmentFilter" size="sm" class="w-full sm:w-48">
                    <option value="">{{ __('All departments') }}</option>
                    @foreach ($this->departments as $department)
                        <option value="{{ $department->id }}">{{ $department->name }}</option>
                    @endforeach
                </flux:select>

                <div class="flex items-center gap-1.5">
                    <span class="text-xs font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400">{{ __('Sort') }}</span>
                    <flux:select wire:model.live="sortBy" size="sm" class="w-32">
                        <option value="title">{{ __('Title') }}</option>
                        <option value="code">{{ __('Code') }}</option>
                        <option value="credits">{{ __('Credits') }}</option>
                    </flux:select>
                </div>

                @if ($this->search !== '' || $this->departmentFilter !== null || $this->sortBy !== 'title')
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
            <div class="inline-flex items-center self-start rounded-lg bg-slate-100 p-0.5 dark:bg-slate-800 lg:self-auto">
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
                            <th class="px-4 py-3">{{ __('Code') }}</th>
                            <th class="px-4 py-3">{{ __('Subject Name') }}</th>
                            <th class="px-4 py-3">{{ __('Department') }}</th>
                            <th class="px-4 py-3">{{ __('Description') }}</th>
                            <th class="px-4 py-3">{{ __('Credits') }}</th>
                            <th class="px-4 py-3 text-right">{{ __('Action') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200/80 dark:divide-slate-800">
                        @forelse ($this->subjects as $subject)
                            <tr class="transition-colors hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                                <td class="px-4 py-3.5">
                                    <span class="font-mono inline-flex items-center rounded-md border border-amber-500/20 bg-amber-500/10 px-2 py-0.5 text-xs font-semibold uppercase tracking-wide text-amber-700 tabular-nums dark:text-amber-400">
                                        {{ $subject->code }}
                                    </span>
                                </td>
                                <td class="px-4 py-3.5 font-semibold text-slate-900 dark:text-slate-100">
                                    {{ $subject->title }}
                                </td>
                                <td class="px-4 py-3.5">
                                    <span class="inline-flex items-center rounded-full bg-blue-50 px-2.5 py-0.5 text-xs font-medium text-blue-700 dark:bg-blue-900/30 dark:text-blue-300">
                                        {{ $subject->department?->name ?? __('Unassigned') }}
                                    </span>
                                </td>
                                <td class="px-4 py-3.5 max-w-xs truncate text-slate-500 dark:text-slate-400">
                                    {{ str($subject->description ?: __('No description provided.'))->limit(80) }}
                                </td>
                                <td class="px-4 py-3.5">
                                    <span class="inline-flex items-center rounded-md bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-700 tabular-nums dark:bg-slate-800 dark:text-slate-300">
                                        {{ $subject->credits ?? 3 }} {{ __('Units') }}
                                    </span>
                                </td>
                                <td class="px-4 py-3.5 text-right">
                                    <flux:button size="sm" variant="ghost" icon-trailing="arrow-right" :href="route('subjects.show', $subject)" wire:navigate>
                                        {{ __('View Details') }}
                                    </flux:button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-12 text-center text-slate-500 dark:text-slate-400">
                                    {{ __('No subjects found.') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @else
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @forelse ($this->subjects as $subject)
                <div class="flex flex-col justify-between overflow-hidden rounded-xl border border-slate-200/80 bg-white shadow-xs transition-shadow hover:shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <div class="h-1 w-full bg-gradient-to-r from-amber-500 to-slate-800 dark:from-amber-400 dark:to-amber-600"></div>
                    <div class="flex-1 p-5">
                        <div class="flex items-start justify-between gap-3">
                            <span class="font-mono inline-flex items-center rounded-md border border-amber-500/20 bg-amber-500/10 px-2 py-0.5 text-xs font-semibold uppercase tracking-wide text-amber-700 tabular-nums dark:text-amber-400">
                                {{ $subject->code }}
                            </span>
                            <span class="inline-flex items-center rounded-md bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-700 tabular-nums dark:bg-slate-800 dark:text-slate-300">
                                {{ $subject->credits ?? 3 }} {{ __('Units') }}
                            </span>
                        </div>

                        <h3 class="mt-3 text-base font-semibold text-slate-900 dark:text-slate-100">
                            {{ $subject->title }}
                        </h3>

                        <div class="mt-2">
                            <span class="inline-flex items-center rounded-full bg-blue-50 px-2.5 py-0.5 text-xs font-medium text-blue-700 dark:bg-blue-900/30 dark:text-blue-300">
                                {{ $subject->department?->name ?? __('Unassigned') }}
                            </span>
                        </div>

                        <p class="mt-2.5 line-clamp-2 text-sm text-slate-500 dark:text-slate-400">
                            {{ $subject->description ?: __('No description provided.') }}
                        </p>
                    </div>

                    <div class="flex items-center justify-end border-t border-slate-100 bg-slate-50/50 px-5 py-3 dark:border-slate-800 dark:bg-slate-800/30">
                        <flux:button size="sm" variant="ghost" icon-trailing="arrow-right" :href="route('subjects.show', $subject)" wire:navigate>
                            {{ __('View Details') }}
                        </flux:button>
                    </div>
                </div>
            @empty
                <div class="col-span-full rounded-xl border border-slate-200/80 bg-white p-12 text-center text-slate-500 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-400">
                    {{ __('No subjects found.') }}
                </div>
            @endforelse
        </div>
    @endif

    <div>
        {{ $this->subjects->onEachSide(1)->links() }}
    </div>
</div>
