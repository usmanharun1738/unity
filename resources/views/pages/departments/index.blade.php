<?php

use App\Livewire\Concerns\HasToastFeedback;
use App\Models\Course;
use App\Models\Department;
use App\Models\Enrollment;
use App\Models\FacultyProfile;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;
use Symfony\Component\HttpFoundation\StreamedResponse;

new #[Title('Departments')] class extends Component
{
    use HasToastFeedback;
    use WithPagination;

    public string $search = '';

    public string $sortBy = 'name';

    public string $viewMode = 'list';

    public string $name = '';

    public string $code = '';

    public string $description = '';

    public bool $showCreateForm = false;

    public function mount(): void
    {
        Gate::authorize('viewAny', Department::class);
        $this->pullToastFromSession();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedSortBy(): void
    {
        if (! in_array($this->sortBy, ['name', 'courses_count', 'code'], true)) {
            $this->sortBy = 'name';
        }

        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->search = '';
        $this->sortBy = 'name';
        $this->resetPage();
    }

    #[Computed]
    public function stats(): array
    {
        return [
            'total_departments' => Department::query()->count(),
            'total_courses' => Course::query()->count(),
            'active_faculty' => FacultyProfile::query()->count(),
            'enrolled_students' => Enrollment::query()->distinct('user_id')->count('user_id'),
        ];
    }

    protected function filteredQuery(): Builder
    {
        return Department::query()
            ->withCount(['courses', 'facultyProfiles'])
            ->when($this->search !== '', function (Builder $query): void {
                $query->where(function (Builder $builder): void {
                    $builder
                        ->where('name', 'like', "%{$this->search}%")
                        ->orWhere('code', 'like', "%{$this->search}%")
                        ->orWhere('description', 'like', "%{$this->search}%");
                });
            })
            ->when(
                $this->sortBy === 'courses_count',
                fn (Builder $query) => $query->orderByDesc('courses_count')->orderBy('name'),
                fn (Builder $query) => $query->orderBy(in_array($this->sortBy, ['name', 'code'], true) ? $this->sortBy : 'name')
            );
    }

    #[Computed]
    public function departments()
    {
        return $this->filteredQuery()->paginate(9);
    }

    public function exportCsv(): StreamedResponse
    {
        Gate::authorize('viewAny', Department::class);

        $departments = $this->filteredQuery()->get();
        $filename = 'departments-' . now()->format('Y-m-d') . '.csv';

        return response()->streamDownload(function () use ($departments): void {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Code', 'Name', 'Faculty Count', 'Courses Count', 'Status', 'Description']);

            foreach ($departments as $department) {
                fputcsv($handle, [
                    $department->code,
                    $department->name,
                    $department->faculty_profiles_count,
                    $department->courses_count,
                    ($department->is_active ?? true) ? 'Active' : 'Inactive',
                    $department->description ?? '',
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function createDepartment(): void
    {
        Gate::authorize('create', Department::class);

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:16', 'unique:departments,code'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        Department::query()->create($validated + ['is_active' => true]);

        $this->reset(['name', 'code', 'description', 'showCreateForm']);
        $this->successToast(__('Department created successfully.'));
        $this->dispatch('department-created');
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
                    {{ __('Departments') }}
                </span>
            </nav>

            <div class="mt-2.5 flex items-center gap-3">
                <flux:heading size="xl" class="tracking-tight text-slate-900 dark:text-slate-50">
                    {{ __('Departments') }}
                </flux:heading>
                <span class="inline-flex items-center rounded-full border border-slate-200 bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-700 tabular-nums dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                    {{ $this->stats['total_departments'] }}
                </span>
            </div>
            <flux:subheading class="mt-1 text-slate-500 dark:text-slate-400">
                {{ __('Academic divisions, faculty distribution, and course structure across the institution.') }}
            </flux:subheading>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <flux:button variant="outline" icon="arrow-down-tray" wire:click="exportCsv">
                {{ __('Export Data') }}
            </flux:button>
            <flux:button variant="primary" icon="plus" wire:click="$toggle('showCreateForm')">
                {{ __('Add Department') }}
            </flux:button>
        </div>
    </div>

    <!-- 4-Metric Summary Strip -->
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-xl border border-slate-200/80 bg-white p-4 shadow-xs dark:border-slate-800 dark:bg-slate-900">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">{{ __('Total Departments') }}</span>
                <span class="rounded-lg bg-slate-100 p-2 text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                    <flux:icon name="building-office-2" class="size-4" />
                </span>
            </div>
            <div class="mt-2 text-2xl font-semibold tracking-tight text-slate-900 tabular-nums dark:text-slate-50">
                {{ number_format($this->stats['total_departments']) }}
            </div>
        </div>

        <div class="rounded-xl border border-slate-200/80 bg-white p-4 shadow-xs dark:border-slate-800 dark:bg-slate-900">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">{{ __('Total Courses') }}</span>
                <span class="rounded-lg bg-amber-500/10 p-2 text-amber-600 dark:text-amber-400">
                    <flux:icon name="book-open" class="size-4" />
                </span>
            </div>
            <div class="mt-2 text-2xl font-semibold tracking-tight text-slate-900 tabular-nums dark:text-slate-50">
                {{ number_format($this->stats['total_courses']) }}
            </div>
        </div>

        <div class="rounded-xl border border-slate-200/80 bg-white p-4 shadow-xs dark:border-slate-800 dark:bg-slate-900">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">{{ __('Active Faculty') }}</span>
                <span class="rounded-lg bg-emerald-500/10 p-2 text-emerald-600 dark:text-emerald-400">
                    <flux:icon name="users" class="size-4" />
                </span>
            </div>
            <div class="mt-2 text-2xl font-semibold tracking-tight text-slate-900 tabular-nums dark:text-slate-50">
                {{ number_format($this->stats['active_faculty']) }}
            </div>
        </div>

        <div class="rounded-xl border border-slate-200/80 bg-white p-4 shadow-xs dark:border-slate-800 dark:bg-slate-900">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">{{ __('Total Enrolled Students') }}</span>
                <span class="rounded-lg bg-blue-500/10 p-2 text-blue-600 dark:text-blue-400">
                    <flux:icon name="academic-cap" class="size-4" />
                </span>
            </div>
            <div class="mt-2 text-2xl font-semibold tracking-tight text-slate-900 tabular-nums dark:text-slate-50">
                {{ number_format($this->stats['enrolled_students']) }}
            </div>
        </div>
    </div>

    <!-- Create Department Drawer/Card -->
    @if ($showCreateForm)
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3 dark:border-slate-800">
                <div>
                    <flux:heading size="lg">{{ __('Create Department') }}</flux:heading>
                    <p class="text-xs text-slate-500 dark:text-slate-400">{{ __('Register a new academic department.') }}</p>
                </div>
                <flux:button size="sm" variant="ghost" icon="x-mark" wire:click="$set('showCreateForm', false)" />
            </div>

            <form wire:submit="createDepartment" class="mt-4 grid gap-4 md:grid-cols-3">
                <flux:input wire:model="name" :label="__('Name')" type="text" placeholder="e.g. Computer Science" required />
                <flux:input wire:model="code" :label="__('Code')" type="text" placeholder="e.g. CS" required />
                <flux:input wire:model="description" :label="__('Description')" type="text" placeholder="Brief overview of the department" />

                <div class="md:col-span-3 flex items-center gap-3 pt-2">
                    <flux:button variant="primary" type="submit">{{ __('Save department') }}</flux:button>
                    <flux:button type="button" variant="ghost" wire:click="$set('showCreateForm', false)">{{ __('Cancel') }}</flux:button>
                    <x-action-message on="department-created">{{ __('Created.') }}</x-action-message>
                </div>
            </form>
        </div>
    @endif

    <!-- Unified Filter & View Toolbar -->
    <div class="rounded-xl border border-slate-200/80 bg-white p-3.5 shadow-xs dark:border-slate-800 dark:bg-slate-900">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex flex-1 flex-wrap items-center gap-2.5">
                <div class="w-full sm:max-w-xs">
                    <flux:input
                        wire:model.live.debounce.300ms="search"
                        size="sm"
                        icon="magnifying-glass"
                        :placeholder="__('Search departments by name or code...')"
                        clearable
                    />
                </div>

                <div class="flex items-center gap-1.5">
                    <span class="text-xs font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400">{{ __('Sort') }}</span>
                    <flux:select wire:model.live="sortBy" size="sm" class="w-36">
                        <option value="name">{{ __('Name') }}</option>
                        <option value="courses_count">{{ __('Courses') }}</option>
                        <option value="code">{{ __('Code') }}</option>
                    </flux:select>
                </div>

                @if ($this->search !== '' || $this->sortBy !== 'name')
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
            <div class="inline-flex items-center self-start rounded-lg bg-slate-100 p-0.5 dark:bg-slate-800 sm:self-auto">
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
                            <th class="px-4 py-3">{{ __('Department Name') }}</th>
                            <th class="px-4 py-3">{{ __('Faculty') }}</th>
                            <th class="px-4 py-3">{{ __('Courses') }}</th>
                            <th class="px-4 py-3">{{ __('Description') }}</th>
                            <th class="px-4 py-3">{{ __('Status') }}</th>
                            <th class="px-4 py-3 text-right">{{ __('Action') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200/80 dark:divide-slate-800">
                        @forelse ($this->departments as $department)
                            <tr class="transition-colors hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                                <td class="px-4 py-3.5">
                                    <span class="font-mono inline-flex items-center rounded-md border border-amber-500/20 bg-amber-500/10 px-2 py-0.5 text-xs font-semibold uppercase tracking-wide text-amber-700 tabular-nums dark:text-amber-400">
                                        {{ $department->code }}
                                    </span>
                                </td>
                                <td class="px-4 py-3.5 font-semibold text-slate-900 dark:text-slate-100">
                                    {{ $department->name }}
                                </td>
                                <td class="px-4 py-3.5">
                                    <span class="inline-flex items-center gap-1 rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-700 tabular-nums dark:bg-slate-800 dark:text-slate-300">
                                        {{ $department->faculty_profiles_count }} {{ __('faculty') }}
                                    </span>
                                </td>
                                <td class="px-4 py-3.5">
                                    <span class="inline-flex items-center gap-1 rounded-full bg-blue-50 px-2.5 py-0.5 text-xs font-medium text-blue-700 tabular-nums dark:bg-blue-900/30 dark:text-blue-300">
                                        {{ $department->courses_count }} {{ __('courses') }}
                                    </span>
                                </td>
                                <td class="px-4 py-3.5 max-w-xs truncate text-slate-500 dark:text-slate-400">
                                    {{ str($department->description ?: __('No description provided.'))->limit(80) }}
                                </td>
                                <td class="px-4 py-3.5">
                                    @php $active = (bool) ($department->is_active ?? true); @endphp
                                    <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-medium {{ $active ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-300' : 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-400' }}">
                                        <span class="size-1.5 rounded-full {{ $active ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>
                                        {{ $active ? __('Active') : __('Inactive') }}
                                    </span>
                                </td>
                                <td class="px-4 py-3.5 text-right">
                                    <flux:button size="sm" variant="ghost" icon-trailing="arrow-right" :href="route('departments.show', $department)" wire:navigate>
                                        {{ __('Manage') }}
                                    </flux:button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-4 py-12 text-center text-slate-500 dark:text-slate-400">
                                    {{ __('No departments found.') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @else
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @forelse ($this->departments as $department)
                @php $active = (bool) ($department->is_active ?? true); @endphp
                <div class="flex flex-col justify-between overflow-hidden rounded-xl border border-slate-200/80 bg-white shadow-xs transition-shadow hover:shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <div class="h-1 w-full bg-gradient-to-r from-slate-800 via-slate-700 to-amber-500 dark:from-amber-500 dark:to-amber-600"></div>
                    <div class="flex-1 p-5">
                        <div class="flex items-start justify-between gap-3">
                            <span class="font-mono inline-flex items-center rounded-md border border-amber-500/20 bg-amber-500/10 px-2 py-0.5 text-xs font-semibold uppercase tracking-wide text-amber-700 tabular-nums dark:text-amber-400">
                                {{ $department->code }}
                            </span>
                            <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-medium {{ $active ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-300' : 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-400' }}">
                                <span class="size-1.5 rounded-full {{ $active ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>
                                {{ $active ? __('Active') : __('Inactive') }}
                            </span>
                        </div>

                        <h3 class="mt-3 text-base font-semibold text-slate-900 dark:text-slate-100">
                            {{ $department->name }}
                        </h3>
                        <p class="mt-1.5 line-clamp-2 text-sm text-slate-500 dark:text-slate-400">
                            {{ $department->description ?: __('No description provided.') }}
                        </p>

                        <div class="mt-4 flex flex-wrap items-center gap-2">
                            <span class="inline-flex items-center gap-1 rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-700 tabular-nums dark:bg-slate-800 dark:text-slate-300">
                                <flux:icon name="users" class="size-3.5 text-slate-400" />
                                {{ $department->faculty_profiles_count }} {{ __('Faculty') }}
                            </span>
                            <span class="inline-flex items-center gap-1 rounded-full bg-blue-50 px-2.5 py-0.5 text-xs font-medium text-blue-700 tabular-nums dark:bg-blue-900/30 dark:text-blue-300">
                                <flux:icon name="book-open" class="size-3.5 text-blue-500" />
                                {{ $department->courses_count }} {{ __('Courses') }}
                            </span>
                        </div>
                    </div>

                    <div class="flex items-center justify-end border-t border-slate-100 bg-slate-50/50 px-5 py-3 dark:border-slate-800 dark:bg-slate-800/30">
                        <flux:button size="sm" variant="ghost" icon-trailing="arrow-right" :href="route('departments.show', $department)" wire:navigate>
                            {{ __('View Details') }}
                        </flux:button>
                    </div>
                </div>
            @empty
                <div class="col-span-full rounded-xl border border-slate-200/80 bg-white p-12 text-center text-slate-500 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-400">
                    {{ __('No departments found.') }}
                </div>
            @endforelse
        </div>
    @endif

    <div>
        {{ $this->departments->onEachSide(1)->links() }}
    </div>
</div>
