<?php

use App\Enums\RoleName;
use App\Livewire\Concerns\HasToastFeedback;
use App\Models\Course;
use App\Models\Department;
use App\Models\FacultyProfile;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;
use Spatie\Permission\Models\Role;
use Symfony\Component\HttpFoundation\StreamedResponse;

new #[Title('Faculty Directory')] class extends Component
{
    use HasToastFeedback;
    use WithPagination;

    public string $search = '';

    public ?int $departmentFilter = null;

    public string $sortBy = 'newest';

    public string $viewMode = 'list';

    public ?int $user_id = null;

    public ?int $department_id = null;

    public string $employee_code = '';

    public string $title = 'Lecturer';

    public string $bio = '';

    public bool $showCreateForm = false;

    public function mount(): void
    {
        Gate::authorize('viewAny', FacultyProfile::class);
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
        if (! in_array($this->sortBy, ['newest', 'employee_code', 'courses_count'], true)) {
            $this->sortBy = 'newest';
        }

        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->search = '';
        $this->departmentFilter = null;
        $this->sortBy = 'newest';
        $this->resetPage();
    }

    #[Computed]
    public function stats(): array
    {
        return [
            'total_faculty' => FacultyProfile::query()->count(),
            'departments_represented' => FacultyProfile::query()->whereNotNull('department_id')->distinct('department_id')->count('department_id'),
            'teaching_sections' => Course::query()->whereNotNull('faculty_profile_id')->count(),
        ];
    }

    protected function filteredQuery(): Builder
    {
        return FacultyProfile::query()
            ->with(['user', 'department'])
            ->withCount('courses')
            ->when($this->search !== '', function (Builder $query): void {
                $query->where(function (Builder $builder): void {
                    $builder
                        ->where('employee_code', 'like', "%{$this->search}%")
                        ->orWhere('title', 'like', "%{$this->search}%")
                        ->orWhereHas('user', fn (Builder $userQuery) => $userQuery
                            ->where('name', 'like', "%{$this->search}%")
                            ->orWhere('email', 'like', "%{$this->search}%"))
                        ->orWhereHas('department', fn (Builder $deptQuery) => $deptQuery
                            ->where('name', 'like', "%{$this->search}%"));
                });
            })
            ->when($this->departmentFilter, fn (Builder $query) => $query->where('department_id', $this->departmentFilter))
            ->when($this->sortBy === 'newest', fn (Builder $query) => $query->latest())
            ->when($this->sortBy === 'employee_code', fn (Builder $query) => $query->orderBy('employee_code'))
            ->when($this->sortBy === 'courses_count', fn (Builder $query) => $query->orderByDesc('courses_count'));
    }

    #[Computed]
    public function facultyMembers()
    {
        return $this->filteredQuery()->paginate(9);
    }

    #[Computed]
    public function availableUsers()
    {
        return User::query()
            ->whereDoesntHave('facultyProfile')
            ->orderBy('name')
            ->get(['id', 'name', 'email']);
    }

    #[Computed]
    public function departments()
    {
        return Department::query()->orderBy('name')->get(['id', 'name']);
    }

    public function exportCsv(): StreamedResponse
    {
        Gate::authorize('viewAny', FacultyProfile::class);

        $facultyMembers = $this->filteredQuery()->get();
        $filename = 'faculty-directory-' . now()->format('Y-m-d') . '.csv';

        return response()->streamDownload(function () use ($facultyMembers): void {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Employee Code', 'Name', 'Email', 'Department', 'Title', 'Active Classes']);

            foreach ($facultyMembers as $faculty) {
                fputcsv($handle, [
                    $faculty->employee_code,
                    $faculty->user?->name ?? 'N/A',
                    $faculty->user?->email ?? 'N/A',
                    $faculty->department?->name ?? 'Unassigned',
                    $faculty->title ?: 'Lecturer',
                    $faculty->courses_count ?? 0,
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function createFacultyProfile(): void
    {
        Gate::authorize('create', FacultyProfile::class);

        $validated = $this->validate([
            'user_id' => ['required', 'exists:users,id', 'unique:faculty_profiles,user_id'],
            'department_id' => ['required', 'exists:departments,id'],
            'employee_code' => ['required', 'string', 'max:32', 'unique:faculty_profiles,employee_code'],
            'title' => ['nullable', 'string', 'max:100'],
            'bio' => ['nullable', 'string', 'max:2000'],
        ]);

        FacultyProfile::query()->create($validated);

        $user = User::query()->findOrFail($validated['user_id']);
        Role::findOrCreate(RoleName::Faculty->value, 'web');
        $user->assignRole(RoleName::Faculty->value);

        $this->reset(['user_id', 'department_id', 'employee_code', 'title', 'bio', 'showCreateForm']);
        $this->title = 'Lecturer';
        $this->successToast(__('Faculty profile created successfully.'));
        $this->dispatch('faculty-created');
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
                    {{ __('Faculty') }}
                </span>
            </nav>

            <div class="mt-2.5 flex items-center gap-3">
                <flux:heading size="xl" class="tracking-tight text-slate-900 dark:text-slate-50">
                    {{ __('Faculty Directory') }}
                </flux:heading>
                <span class="inline-flex items-center rounded-full border border-slate-200 bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-700 tabular-nums dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                    {{ $this->stats['total_faculty'] }}
                </span>
            </div>
            <flux:subheading class="mt-1 text-slate-500 dark:text-slate-400">
                {{ __('Academic instructors, departmental affiliations, and active teaching assignments.') }}
            </flux:subheading>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <flux:button variant="outline" icon="arrow-down-tray" wire:click="exportCsv">
                {{ __('Export Directory') }}
            </flux:button>
            <flux:button variant="primary" icon="plus" wire:click="$toggle('showCreateForm')">
                {{ __('Add Faculty Member') }}
            </flux:button>
        </div>
    </div>

    <!-- 4 KPI Cards -->
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-xl border border-slate-200/80 bg-white p-4 shadow-xs dark:border-slate-800 dark:bg-slate-900">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">{{ __('Total Faculty') }}</span>
                <span class="rounded-lg bg-slate-100 p-2 text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                    <flux:icon name="users" class="size-4" />
                </span>
            </div>
            <div class="mt-2 text-2xl font-semibold tracking-tight text-slate-900 tabular-nums dark:text-slate-50">
                {{ number_format($this->stats['total_faculty']) }}
            </div>
        </div>

        <div class="rounded-xl border border-slate-200/80 bg-white p-4 shadow-xs dark:border-slate-800 dark:bg-slate-900">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">{{ __('Departments Represented') }}</span>
                <span class="rounded-lg bg-blue-500/10 p-2 text-blue-600 dark:text-blue-400">
                    <flux:icon name="building-office-2" class="size-4" />
                </span>
            </div>
            <div class="mt-2 text-2xl font-semibold tracking-tight text-slate-900 tabular-nums dark:text-slate-50">
                {{ number_format($this->stats['departments_represented']) }}
            </div>
        </div>

        <div class="rounded-xl border border-slate-200/80 bg-white p-4 shadow-xs dark:border-slate-800 dark:bg-slate-900">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">{{ __('Teaching Sections') }}</span>
                <span class="rounded-lg bg-amber-500/10 p-2 text-amber-600 dark:text-amber-400">
                    <flux:icon name="book-open" class="size-4" />
                </span>
            </div>
            <div class="mt-2 text-2xl font-semibold tracking-tight text-slate-900 tabular-nums dark:text-slate-50">
                {{ number_format($this->stats['teaching_sections']) }}
            </div>
        </div>

        <div class="rounded-xl border border-slate-200/80 bg-white p-4 shadow-xs dark:border-slate-800 dark:bg-slate-900">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">{{ __('Status') }}</span>
                <span class="rounded-lg bg-emerald-500/10 p-2 text-emerald-600 dark:text-emerald-400">
                    <flux:icon name="check-badge" class="size-4" />
                </span>
            </div>
            <div class="mt-2 flex items-center gap-2 text-2xl font-semibold tracking-tight text-emerald-600 tabular-nums dark:text-emerald-400">
                {{ __('100% Active') }}
            </div>
        </div>
    </div>

    <!-- Create Faculty Profile Form -->
    @if ($showCreateForm)
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3 dark:border-slate-800">
                <div>
                    <flux:heading size="lg">{{ __('Create Faculty Profile') }}</flux:heading>
                    <p class="text-xs text-slate-500 dark:text-slate-400">{{ __('Assign a user account to an academic department and faculty role.') }}</p>
                </div>
                <flux:button size="sm" variant="ghost" icon="x-mark" wire:click="$set('showCreateForm', false)" />
            </div>

            <form wire:submit="createFacultyProfile" class="mt-4 grid gap-4 md:grid-cols-2">
                <flux:select wire:model="user_id" :label="__('User')" required>
                    <option value="">{{ __('Select user') }}</option>
                    @foreach ($this->availableUsers as $user)
                        <option value="{{ $user->id }}">{{ $user->name }} ({{ $user->email }})</option>
                    @endforeach
                </flux:select>

                <flux:select wire:model="department_id" :label="__('Department')" required>
                    <option value="">{{ __('Select department') }}</option>
                    @foreach ($this->departments as $department)
                        <option value="{{ $department->id }}">{{ $department->name }}</option>
                    @endforeach
                </flux:select>

                <flux:input wire:model="employee_code" :label="__('Employee code')" type="text" placeholder="e.g. FAC-1042" required />
                <flux:input wire:model="title" :label="__('Title')" type="text" placeholder="e.g. Associate Professor" />
                <flux:input wire:model="bio" :label="__('Bio')" type="text" class="md:col-span-2" placeholder="Research interests or academic background..." />

                <div class="md:col-span-2 flex items-center gap-3 pt-2">
                    <flux:button variant="primary" type="submit">{{ __('Save faculty') }}</flux:button>
                    <flux:button type="button" variant="ghost" wire:click="$set('showCreateForm', false)">{{ __('Cancel') }}</flux:button>
                    <x-action-message on="faculty-created">{{ __('Created.') }}</x-action-message>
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
                        :placeholder="__('Search faculty by name, email, or code...')"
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
                    <flux:select wire:model.live="sortBy" size="sm" class="w-40">
                        <option value="newest">{{ __('Newest') }}</option>
                        <option value="employee_code">{{ __('Employee Code') }}</option>
                        <option value="courses_count">{{ __('Active Classes') }}</option>
                    </flux:select>
                </div>

                @if ($this->search !== '' || $this->departmentFilter !== null || $this->sortBy !== 'newest')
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
                            <th class="px-4 py-3">{{ __('Faculty Member') }}</th>
                            <th class="px-4 py-3">{{ __('Email') }}</th>
                            <th class="px-4 py-3">{{ __('Department') }}</th>
                            <th class="px-4 py-3">{{ __('Role / Title') }}</th>
                            <th class="px-4 py-3">{{ __('Active Classes') }}</th>
                            <th class="px-4 py-3 text-right">{{ __('Action') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200/80 dark:divide-slate-800">
                        @forelse ($this->facultyMembers as $facultyProfile)
                            @php
                                $facultyName = $facultyProfile->user?->name ?? __('Unknown');
                                $initials = collect(explode(' ', $facultyName))
                                    ->filter()
                                    ->map(fn ($part) => mb_substr($part, 0, 1))
                                    ->take(2)
                                    ->implode('') ?: 'F';
                            @endphp
                            <tr class="transition-colors hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                                <td class="px-4 py-3.5">
                                    <div class="flex items-center gap-3">
                                        <span class="inline-flex size-9 shrink-0 items-center justify-center rounded-full border border-slate-200 bg-slate-100 text-xs font-semibold text-slate-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                                            {{ $initials }}
                                        </span>
                                        <div>
                                            <div class="font-semibold text-slate-900 dark:text-slate-100">{{ $facultyName }}</div>
                                            <div class="font-mono text-xs text-slate-500 dark:text-slate-400">{{ $facultyProfile->employee_code }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3.5 text-slate-600 dark:text-slate-400">
                                    {{ $facultyProfile->user?->email ?? '—' }}
                                </td>
                                <td class="px-4 py-3.5">
                                    <span class="inline-flex items-center rounded-full bg-blue-50 px-2.5 py-0.5 text-xs font-medium text-blue-700 dark:bg-blue-900/30 dark:text-blue-300">
                                        {{ $facultyProfile->department?->name ?? __('Unassigned') }}
                                    </span>
                                </td>
                                <td class="px-4 py-3.5">
                                    <span class="inline-flex items-center rounded-full border border-amber-500/20 bg-amber-500/10 px-2.5 py-0.5 text-xs font-medium text-amber-700 dark:text-amber-400">
                                        {{ $facultyProfile->title ?: __('Lecturer') }}
                                    </span>
                                </td>
                                <td class="px-4 py-3.5">
                                    <span class="inline-flex items-center rounded-md bg-slate-100 px-2 py-0.5 text-xs font-semibold text-slate-700 tabular-nums dark:bg-slate-800 dark:text-slate-300">
                                        {{ $facultyProfile->courses_count ?? 0 }} {{ __('classes') }}
                                    </span>
                                </td>
                                <td class="px-4 py-3.5 text-right">
                                    <flux:button size="sm" variant="ghost" icon-trailing="arrow-right" :href="route('faculty.show', $facultyProfile)" wire:navigate>
                                        {{ __('View Profile') }}
                                    </flux:button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-12 text-center text-slate-500 dark:text-slate-400">
                                    {{ __('No faculty records found.') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @else
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @forelse ($this->facultyMembers as $facultyProfile)
                @php
                    $facultyName = $facultyProfile->user?->name ?? __('Unknown');
                    $initials = collect(explode(' ', $facultyName))
                        ->filter()
                        ->map(fn ($part) => mb_substr($part, 0, 1))
                        ->take(2)
                        ->implode('') ?: 'F';
                @endphp
                <div class="flex flex-col justify-between overflow-hidden rounded-xl border border-slate-200/80 bg-white shadow-xs transition-shadow hover:shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <div class="h-1 w-full bg-gradient-to-r from-slate-800 to-amber-500 dark:from-amber-400 dark:to-amber-600"></div>
                    <div class="flex-1 p-5 space-y-4">
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex items-center gap-3">
                                <span class="inline-flex size-11 shrink-0 items-center justify-center rounded-full border border-slate-200 bg-slate-100 text-sm font-semibold text-slate-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                                    {{ $initials }}
                                </span>
                                <div>
                                    <h3 class="text-base font-semibold text-slate-900 dark:text-slate-100">{{ $facultyName }}</h3>
                                    <p class="font-mono text-xs text-slate-500 dark:text-slate-400">{{ $facultyProfile->employee_code }}</p>
                                </div>
                            </div>
                        </div>

                        <div class="space-y-1.5 text-xs text-slate-500 dark:text-slate-400">
                            <div class="flex items-center gap-2">
                                <flux:icon name="envelope" class="size-3.5 text-slate-400" />
                                <span class="truncate">{{ $facultyProfile->user?->email ?? '—' }}</span>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <span class="inline-flex items-center rounded-full bg-blue-50 px-2.5 py-0.5 text-xs font-medium text-blue-700 dark:bg-blue-900/30 dark:text-blue-300">
                                {{ $facultyProfile->department?->name ?? __('Unassigned') }}
                            </span>
                            <span class="inline-flex items-center rounded-full border border-amber-500/20 bg-amber-500/10 px-2.5 py-0.5 text-xs font-medium text-amber-700 dark:text-amber-400">
                                {{ $facultyProfile->title ?: __('Lecturer') }}
                            </span>
                        </div>
                    </div>

                    <div class="flex items-center justify-between border-t border-slate-100 bg-slate-50/50 px-5 py-3 dark:border-slate-800 dark:bg-slate-800/30">
                        <span class="text-xs font-medium text-slate-600 tabular-nums dark:text-slate-400">
                            {{ $facultyProfile->courses_count ?? 0 }} {{ __('Active Classes') }}
                        </span>
                        <flux:button size="sm" variant="ghost" icon-trailing="arrow-right" :href="route('faculty.show', $facultyProfile)" wire:navigate>
                            {{ __('View Profile') }}
                        </flux:button>
                    </div>
                </div>
            @empty
                <div class="col-span-full rounded-xl border border-slate-200/80 bg-white p-12 text-center text-slate-500 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-400">
                    {{ __('No faculty records found.') }}
                </div>
            @endforelse
        </div>
    @endif

    <div>
        {{ $this->facultyMembers->onEachSide(1)->links() }}
    </div>
</div>
