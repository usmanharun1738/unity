<?php

use App\Actions\Courses\EnrollStudentInCourse;
use App\Livewire\Concerns\HasToastFeedback;
use App\Models\Course;
use App\Models\Enrollment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Enrollments')] class extends Component
{
    use HasToastFeedback;

    public ?int $course_id = null;

    public string $enrollment_key = '';

    public string $email = '';

    public string $mySearch = '';

    public string $statusFilter = 'all';

    public function mount(): void
    {
        Gate::authorize('viewAny', Enrollment::class);

        if (! auth()->user()->can('enrollments.view-any')) {
            abort(403);
        }

        $this->pullToastFromSession();
        $this->email = auth()->user()->email;
    }

    public function setStatusFilter(string $status): void
    {
        if (in_array($status, ['all', 'active', 'completed'], true)) {
            $this->statusFilter = $status;
        }
    }

    #[Computed]
    public function courses()
    {
        return Course::query()
            ->where('is_active', true)
            ->orderBy('title')
            ->get(['id', 'title', 'code']);
    }

    #[Computed]
    public function myEnrollments()
    {
        return Enrollment::query()
            ->with('course.department')
            ->where('user_id', auth()->id())
            ->when($this->mySearch !== '', function (Builder $query): void {
                $search = trim($this->mySearch);
                $query->whereHas('course', function (Builder $courseQuery) use ($search): void {
                    $courseQuery->where('title', 'like', "%{$search}%")
                        ->orWhere('code', 'like', "%{$search}%")
                        ->orWhereHas('department', function (Builder $deptQuery) use ($search): void {
                            $deptQuery->where('name', 'like', "%{$search}%")
                                ->orWhere('code', 'like', "%{$search}%");
                        });
                });
            })
            ->when($this->statusFilter === 'active', function (Builder $query): void {
                $query->whereIn('status', ['enrolled', 'active']);
            })
            ->when($this->statusFilter === 'completed', function (Builder $query): void {
                $query->where('status', 'completed');
            })
            ->latest('enrolled_at')
            ->get();
    }

    #[Computed]
    public function canSelfEnroll(): bool
    {
        return auth()->user()->studentProfile()->exists();
    }

    public function enroll(): void
    {
        Gate::authorize('create', Enrollment::class);

        if (! auth()->user()->can('enrollments.create')) {
            abort(403);
        }

        $validated = $this->validate([
            'course_id' => [
                'required',
                Rule::exists('courses', 'id')->where(fn ($query) => $query->where('is_active', true)),
                Rule::unique('enrollments', 'course_id')->where(fn ($query) => $query->where('user_id', auth()->id())),
            ],
            'enrollment_key' => ['required', 'string', 'max:32'],
        ]);

        $course = Course::query()->findOrFail($validated['course_id']);

        try {
            app(EnrollStudentInCourse::class)->handle(auth()->user(), $course, $validated['enrollment_key']);
        } catch (ValidationException $exception) {
            foreach ($exception->errors() as $field => $messages) {
                foreach ($messages as $message) {
                    $this->addError($field, $message);
                }
            }

            $this->errorToast(__('Enrollment failed. Please check the enrollment key.'));

            return;
        }

        $this->reset('course_id', 'enrollment_key');
        $this->successToast(__('Enrollment completed successfully.'));
        $this->dispatch('enrollment-created');
    }
}; ?>

<div class="space-y-6">
    <x-ui.toast :message="$toastMessage" :variant="$toastVariant" />

    <!-- Breadcrumb & Page Header -->
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div class="space-y-1.5">
            <nav aria-label="{{ __('Breadcrumb') }}" class="flex items-center gap-2 text-xs font-medium text-slate-500 dark:text-slate-400">
                <a href="{{ route('dashboard') }}" wire:navigate class="hover:text-slate-900 dark:hover:text-slate-200 transition-colors">
                    {{ __('Dashboard') }}
                </a>
                <span class="text-slate-300 dark:text-slate-600">/</span>
                <span class="text-slate-700 dark:text-slate-300">{{ __('Enrollments') }}</span>
            </nav>

            <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-slate-100">
                {{ __('Enroll in a Class') }}
            </h1>
            <p class="text-sm text-slate-500 dark:text-slate-400">
                {{ __('Manage your active course registrations or join a new section using an instructor enrollment key.') }}
            </p>
        </div>

        <div class="shrink-0">
            <a
                href="{{ route('courses.browse') }}"
                wire:navigate
                class="inline-flex items-center gap-2 rounded-lg border border-slate-200/80 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 shadow-xs transition hover:border-slate-300 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 dark:hover:bg-slate-800"
            >
                <flux:icon icon="book-open" class="size-4 text-slate-500 dark:text-slate-400" />
                <span>{{ __('Browse Course Catalog') }}</span>
                <span aria-hidden="true">&rarr;</span>
            </a>
        </div>
    </div>

    <!-- 2-Column Enterprise Layout -->
    <div class="grid gap-6 lg:grid-cols-3 lg:items-start">
        <!-- Left 2/3: My Enrollments -->
        <div class="lg:col-span-2 overflow-hidden rounded-xl border border-slate-200/80 bg-white shadow-xs dark:border-slate-800 dark:bg-slate-900/60">
            <div class="flex flex-col gap-3 border-b border-slate-200/80 px-5 py-4 sm:flex-row sm:items-center sm:justify-between dark:border-slate-800">
                <div class="flex items-center gap-2.5">
                    <h2 class="text-base font-bold tracking-tight text-slate-900 dark:text-slate-100">
                        {{ __('My Enrollments') }}
                    </h2>
                    <span class="rounded-full bg-slate-100 px-2 py-0.5 font-mono text-xs font-semibold text-slate-600 tabular-nums dark:bg-slate-800 dark:text-slate-300">
                        {{ $this->myEnrollments->count() }}
                    </span>
                </div>

                <!-- Status Filter Pills -->
                <div class="inline-flex items-center gap-1 rounded-lg border border-slate-200/80 bg-slate-50 p-1 dark:border-slate-700 dark:bg-slate-800/70" role="group" aria-label="{{ __('Enrollment status filter') }}">
                    @foreach (['all' => __('All'), 'active' => __('Active'), 'completed' => __('Completed')] as $key => $label)
                        <button
                            type="button"
                            wire:click="setStatusFilter('{{ $key }}')"
                            class="rounded-md px-2.5 py-1 text-xs font-semibold transition {{ $statusFilter === $key ? 'bg-white text-slate-900 shadow-xs dark:bg-slate-900 dark:text-slate-100' : 'text-slate-500 hover:text-slate-800 dark:text-slate-400 dark:hover:text-slate-200' }}"
                        >
                            {{ $label }}
                        </button>
                    @endforeach
                </div>
            </div>

            <!-- Search Bar -->
            <div class="border-b border-slate-100 bg-slate-50/40 px-5 py-3 dark:border-slate-800/80 dark:bg-slate-900/40">
                <flux:input
                    wire:model.live.debounce-300ms="mySearch"
                    type="text"
                    size="sm"
                    icon="magnifying-glass"
                    :placeholder="__('Search enrolled classes by title, code, or department...')"
                    clearable
                />
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-slate-200/80 bg-slate-50/80 dark:border-slate-800 dark:bg-slate-800/40">
                        <tr>
                            <th class="px-5 py-3 text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                {{ __('Course') }}
                            </th>
                            <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                {{ __('Department') }}
                            </th>
                            <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                {{ __('Status') }}
                            </th>
                            <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                {{ __('Enrolled At') }}
                            </th>
                            <th class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                {{ __('Action') }}
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200/70 dark:divide-slate-800">
                        @forelse ($this->myEnrollments as $enrollment)
                            @php
                                $deptCode = $enrollment->course?->department?->code ?? $enrollment->course?->code ?? 'CLS';
                                $isCompleted = $enrollment->status === 'completed';
                            @endphp
                            <tr class="transition-colors hover:bg-slate-50/80 dark:hover:bg-slate-800/40">
                                <td class="px-5 py-3.5">
                                    <div class="flex items-center gap-3">
                                        <span class="inline-flex shrink-0 items-center justify-center rounded-md border border-slate-200/80 bg-slate-100 px-2 py-1 font-mono text-[11px] font-bold text-slate-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                            {{ $deptCode }}
                                        </span>
                                        <div class="min-w-0">
                                            <p class="font-semibold text-slate-900 dark:text-slate-100 truncate">
                                                {{ $enrollment->course?->title }}
                                            </p>
                                            @if ($enrollment->course?->code)
                                                <p class="font-mono text-xs text-slate-500 dark:text-slate-400">
                                                    {{ $enrollment->course->code }}
                                                </p>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3.5 text-slate-600 dark:text-slate-300">
                                    {{ $enrollment->course?->department?->name ?? '—' }}
                                </td>
                                <td class="px-4 py-3.5 whitespace-nowrap">
                                    @if ($isCompleted)
                                        <span class="inline-flex items-center gap-1.5 rounded-full border border-slate-300/70 bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                            <span class="size-1.5 rounded-full bg-slate-500"></span>
                                            {{ __('Completed') }}
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1.5 rounded-full border border-emerald-500/20 bg-emerald-500/10 px-2.5 py-0.5 text-xs font-semibold text-emerald-700 dark:text-emerald-400">
                                            <span class="size-1.5 rounded-full bg-emerald-500"></span>
                                            {{ ucfirst($enrollment->status) }}
                                        </span>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 whitespace-nowrap font-mono text-xs text-slate-500 tabular-nums dark:text-slate-400">
                                    {{ optional($enrollment->enrolled_at)->format('M d, Y') ?? '—' }}
                                </td>
                                <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                    <a
                                        href="{{ route('courses.home', $enrollment->course_id) }}"
                                        wire:navigate
                                        class="inline-flex items-center gap-1 text-xs font-semibold text-slate-900 hover:text-amber-600 dark:text-amber-400 dark:hover:text-amber-300 transition-colors"
                                    >
                                        <span>{{ __('Go to Class') }}</span>
                                        <span aria-hidden="true">&rarr;</span>
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-12 text-center">
                                    <div class="mx-auto flex max-w-xs flex-col items-center justify-center">
                                        <div class="flex size-11 items-center justify-center rounded-full bg-slate-100 text-slate-400 dark:bg-slate-800 dark:text-slate-500">
                                            <flux:icon icon="academic-cap" class="size-5" />
                                        </div>
                                        <p class="mt-3 text-sm font-semibold text-slate-900 dark:text-slate-100">
                                            {{ __('No enrollments found') }}
                                        </p>
                                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                                            {{ $mySearch !== '' || $statusFilter !== 'all' ? __('Try clearing your search or status filter.') : __('Use the enrollment form to join your first class.') }}
                                        </p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Right 1/3: Enroll in a Class Form Card -->
        <div class="lg:col-span-1">
            @if ($this->canSelfEnroll)
                <div class="overflow-hidden rounded-xl border border-slate-200/80 bg-white shadow-xs dark:border-slate-800 dark:bg-slate-900/60">
                    <div class="border-b border-slate-200/80 bg-slate-50/70 px-5 py-4 dark:border-slate-800 dark:bg-slate-800/40">
                        <div class="flex items-center gap-2.5">
                            <div class="flex size-8 items-center justify-center rounded-lg bg-amber-500/10 text-amber-600 dark:text-amber-400">
                                <flux:icon icon="ticket" class="size-4" />
                            </div>
                            <div>
                                <h2 class="text-sm font-bold text-slate-900 dark:text-slate-100">
                                    {{ __('Enroll in a Class') }}
                                </h2>
                                <p class="text-xs text-slate-500 dark:text-slate-400">
                                    {{ __('Enter your section & key') }}
                                </p>
                            </div>
                        </div>
                    </div>

                    <form wire:submit="enroll" class="space-y-4 p-5">
                        <flux:select wire:model="course_id" :label="__('Select Class')" required>
                            <option value="">{{ __('Choose a class...') }}</option>
                            @foreach ($this->courses as $course)
                                <option value="{{ $course->id }}">
                                    {{ $course->code ? $course->code.' — ' : '' }}{{ $course->title }}
                                </option>
                            @endforeach
                        </flux:select>

                        <flux:input
                            wire:model="email"
                            :label="__('Email Address')"
                            type="email"
                            readonly
                        />

                        <flux:input
                            wire:model="enrollment_key"
                            :label="__('Enrollment Key')"
                            type="text"
                            placeholder="e.g. CS101-UNITY"
                            class="font-mono"
                            required
                        />

                        @error('code')
                            <p class="text-xs font-medium text-rose-600 dark:text-rose-400">{{ $message }}</p>
                        @enderror

                        <div class="pt-1">
                            <button
                                type="submit"
                                class="inline-flex w-full items-center justify-center gap-2 rounded-lg bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white shadow-xs transition hover:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-slate-900/20 dark:bg-amber-500 dark:text-slate-950 dark:hover:bg-amber-400"
                            >
                                <span>{{ __('Enroll in Course') }}</span>
                                <span aria-hidden="true">&rarr;</span>
                            </button>
                            <x-action-message on="enrollment-created" class="mt-2 text-center text-xs text-emerald-600 dark:text-emerald-400">
                                {{ __('Enrolled successfully.') }}
                            </x-action-message>
                        </div>
                    </form>

                    <div class="border-t border-slate-100 bg-slate-50/60 px-5 py-3.5 text-xs text-slate-500 dark:border-slate-800 dark:bg-slate-950/30 dark:text-slate-400">
                        <div class="flex items-start gap-2">
                            <flux:icon icon="shield-check" class="mt-0.5 size-4 shrink-0 text-amber-600 dark:text-amber-400" />
                            <p>{{ __('Need an enrollment key? Contact your course instructor or department office for the current semester code.') }}</p>
                        </div>
                    </div>
                </div>
            @else
                <div class="rounded-xl border border-amber-200/80 bg-amber-50/80 p-5 text-sm text-amber-900 shadow-xs dark:border-amber-900/40 dark:bg-amber-950/40 dark:text-amber-200">
                    <div class="flex items-start gap-3">
                        <flux:icon icon="information-circle" class="mt-0.5 size-5 shrink-0 text-amber-600 dark:text-amber-400" />
                        <div class="space-y-1">
                            <p class="font-semibold">{{ __('Student Profile Required') }}</p>
                            <p class="text-xs leading-relaxed text-amber-800/90 dark:text-amber-200/80">
                                {{ __('Self-enrollment is only available for student accounts. Administrators and faculty can manage enrollments from the class management page.') }}
                            </p>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>
