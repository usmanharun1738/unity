<?php

namespace App\Livewire\Pages\Students;

use App\Enums\RoleName;
use App\Livewire\Concerns\HasToastFeedback;
use App\Models\Department;
use App\Models\StudentProfile;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;
use Spatie\Permission\Models\Role;

#[Title('Student Directory')]
class Directory extends Component
{
    use AuthorizesRequests;
    use HasToastFeedback;
    use WithPagination;

    public string $search = '';

    public ?int $department_id = null;

    public ?int $year_level = null;

    public string $sort_by = 'name';

    public string $sort_direction = 'asc';

    public int $per_page = 15;

    public string $viewMode = 'list';

    public bool $showCreateModal = false;

    public string $new_name = '';

    public string $new_email = '';

    public string $new_student_number = '';

    public ?int $new_department_id = null;

    public string $new_major = '';

    public int $new_year_level = 1;

    public string $new_password = '';

    public function mount(): void
    {
        $this->authorize('viewAny', User::class);

        abort_unless(auth()->user()->can('students.view-any'), 403);

        $this->pullToastFromSession();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedDepartmentId(): void
    {
        if (empty($this->department_id)) {
            $this->department_id = null;
        }

        $this->resetPage();
    }

    public function updatedYearLevel(): void
    {
        if (empty($this->year_level)) {
            $this->year_level = null;
        }

        $this->resetPage();
    }

    public function updatedSortBy(): void
    {
        if (! in_array($this->sort_by, ['name', 'student_number', 'major'], true)) {
            $this->sort_by = 'name';
        }

        $this->resetPage();
    }

    public function updatedSortDirection(): void
    {
        if (! in_array($this->sort_direction, ['asc', 'desc'], true)) {
            $this->sort_direction = 'asc';
        }

        $this->resetPage();
    }

    public function updatedPerPage(): void
    {
        if (! in_array($this->per_page, [10, 15, 25, 50], true)) {
            $this->per_page = 15;
        }

        $this->resetPage();
    }

    public function setViewMode(string $mode): void
    {
        if (in_array($mode, ['list', 'grid'], true)) {
            $this->viewMode = $mode;
        }
    }

    public function openCreateModal(): void
    {
        abort_unless($this->canCreateStudent(), 403);

        $this->resetValidation();
        $this->new_student_number = $this->generateNextStudentNumber();
        $this->showCreateModal = true;
    }

    public function createStudent(): void
    {
        abort_unless($this->canCreateStudent(), 403);

        $validated = $this->validate([
            'new_name' => ['required', 'string', 'max:255'],
            'new_email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')],
            'new_student_number' => ['required', 'string', 'max:32', Rule::unique('student_profiles', 'student_number')],
            'new_department_id' => ['nullable', 'integer', Rule::exists('departments', 'id')],
            'new_major' => ['nullable', 'string', 'max:120'],
            'new_year_level' => ['required', 'integer', 'between:1,4'],
            'new_password' => ['required', 'string', 'min:8'],
        ]);

        $major = trim($validated['new_major'] ?? '');

        if ($major === '' && ! empty($validated['new_department_id'])) {
            $major = (string) Department::query()->whereKey($validated['new_department_id'])->value('name');
        }

        DB::transaction(function () use ($validated, $major): void {
            $user = User::query()->create([
                'name' => $validated['new_name'],
                'email' => $validated['new_email'],
                'password' => Hash::make($validated['new_password']),
            ]);

            $user->forceFill(['email_verified_at' => now()])->save();

            Role::findOrCreate(RoleName::Student->value, 'web');
            $user->assignRole(RoleName::Student->value);

            StudentProfile::query()->create([
                'user_id' => $user->id,
                'department_id' => $validated['new_department_id'],
                'student_number' => strtoupper(trim($validated['new_student_number'])),
                'major' => $major !== '' ? $major : null,
                'year_level' => $validated['new_year_level'],
            ]);
        });

        $this->reset([
            'new_name',
            'new_email',
            'new_student_number',
            'new_department_id',
            'new_major',
            'new_password',
        ]);
        $this->new_year_level = 1;
        $this->showCreateModal = false;
        $this->resetPage();
        $this->successToast(__('Student added to the directory.'));
    }

    public function resetFilters(): void
    {
        $this->reset(['search', 'department_id', 'year_level', 'sort_by', 'sort_direction', 'per_page']);
        $this->resetPage();
    }

    #[Computed]
    public function canCreateStudent(): bool
    {
        return auth()->user()->hasAnyRole([RoleName::Admin->value, RoleName::DepartmentStaff->value]);
    }

    #[Computed]
    public function hasActiveFilters(): bool
    {
        return ! empty($this->search)
            || ! empty($this->department_id)
            || ! empty($this->year_level)
            || $this->sort_by !== 'name'
            || $this->sort_direction !== 'asc'
            || $this->per_page !== 15;
    }

    #[Computed]
    public function departments()
    {
        return Department::query()->orderBy('name')->get(['id', 'name', 'code']);
    }

    #[Computed]
    public function kpiStats(): array
    {
        $totalStudents = User::query()
            ->whereHas('roles', fn (Builder $q) => $q->where('name', RoleName::Student->value))
            ->count();

        $activeDepartments = Department::query()
            ->where('is_active', true)
            ->count();

        $avgYearLevel = StudentProfile::query()
            ->whereNotNull('year_level')
            ->avg('year_level');

        $completeProfiles = User::query()
            ->whereHas('roles', fn (Builder $q) => $q->where('name', RoleName::Student->value))
            ->whereHas('studentProfile', function (Builder $q): void {
                $q->whereNotNull('student_number')
                    ->whereNotNull('year_level')
                    ->where(function (Builder $mq): void {
                        $mq->whereNotNull('department_id')->orWhereNotNull('major');
                    });
            })
            ->count();

        $completionRate = $totalStudents > 0
            ? (int) round(($completeProfiles / $totalStudents) * 100)
            : 0;

        return [
            'total_students' => $totalStudents,
            'active_departments' => $activeDepartments,
            'avg_year_level' => $avgYearLevel !== null ? number_format((float) $avgYearLevel, 1) : '—',
            'complete_profiles' => $completeProfiles,
            'completion_rate' => $completionRate,
        ];
    }

    #[Computed]
    public function students()
    {
        $departmentName = null;

        if (! empty($this->department_id)) {
            $departmentName = Department::query()
                ->whereKey($this->department_id)
                ->value('name');
        }

        return User::query()
            ->with(['studentProfile.department'])
            ->withAvg('grades', 'final_grade')
            ->whereHas('roles', function (Builder $query): void {
                $query->where('name', RoleName::Student->value);
            })
            ->when($this->search, function (Builder $query): void {
                $query->where(function (Builder $q): void {
                    $q->where('name', 'like', "%{$this->search}%")
                        ->orWhere('email', 'like', "%{$this->search}%")
                        ->orWhereHas('studentProfile', function (Builder $subQuery): void {
                            $subQuery->where('student_number', 'like', "%{$this->search}%");
                        });
                });
            })
            ->when(! empty($this->department_id), function (Builder $query) use ($departmentName): void {
                $query->whereHas('studentProfile', function (Builder $subQuery) use ($departmentName): void {
                    $subQuery->where(function (Builder $q) use ($departmentName): void {
                        $q->where('department_id', $this->department_id)
                            ->when($departmentName, fn (Builder $mq) => $mq->orWhere('major', 'like', "%{$departmentName}%"));
                    });
                });
            })
            ->when(! empty($this->year_level), function (Builder $query): void {
                $query->whereHas('studentProfile', function (Builder $subQuery): void {
                    $subQuery->where('year_level', $this->year_level);
                });
            })
            ->when($this->sort_by === 'name', function (Builder $query): void {
                $query->orderBy('name', $this->sort_direction);
            })
            ->when($this->sort_by === 'student_number', function (Builder $query): void {
                $query->orderByRaw(
                    "COALESCE((SELECT student_number FROM student_profiles WHERE student_profiles.user_id = users.id), '') {$this->sort_direction}"
                );
            })
            ->when($this->sort_by === 'major', function (Builder $query): void {
                $query->orderByRaw(
                    "COALESCE((SELECT major FROM student_profiles WHERE student_profiles.user_id = users.id), '') {$this->sort_direction}"
                );
            })
            ->paginate($this->per_page);
    }

    private function generateNextStudentNumber(): string
    {
        $nextId = (int) StudentProfile::query()->max('id') + 1;

        do {
            $candidate = 'STU-'.str_pad((string) $nextId, 6, '0', STR_PAD_LEFT);
            $exists = StudentProfile::query()->where('student_number', $candidate)->exists();
            $nextId++;
        } while ($exists);

        return $candidate;
    }

    public function render()
    {
        return view('pages.students.directory');
    }
}
