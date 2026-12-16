<div class="space-y-4">
    <!-- Breadcrumbs -->
    <div class="text-xs font-medium text-slate-500 dark:text-slate-400">
        <a href="{{ route('dashboard') }}" wire:navigate class="hover:text-slate-800 hover:underline dark:hover:text-slate-200">{{ __('Dashboard') }}</a>
        <span class="mx-2 text-slate-300 dark:text-slate-600">/</span>
        <a href="{{ route('courses.browse') }}" wire:navigate class="hover:text-slate-800 hover:underline dark:hover:text-slate-200">{{ __('Classes') }}</a>
        <span class="mx-2 text-slate-300 dark:text-slate-600">/</span>
        <span class="text-slate-700 dark:text-slate-300">{{ __('Course Home') }}</span>
    </div>

    <!-- Course Title & Code -->
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-white">{{ $course->title }}</h1>
        <p class="mt-0.5 text-sm text-slate-500 dark:text-slate-400">
            {{ $course->department?->name }} · <span class="font-mono font-semibold text-slate-600 dark:text-slate-300">{{ $course->code }}</span>
            @if ($course->section_code)
                · <span>{{ $course->section_code }}</span>
            @endif
        </p>
    </div>

    <!-- Unified Horizontal Course Metadata Strip -->
    <div class="flex flex-col gap-4 rounded-xl border border-slate-200/80 bg-white px-5 py-4 shadow-xs dark:border-slate-800 dark:bg-slate-900 lg:flex-row lg:items-center lg:justify-between">
        <div class="grid flex-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="flex items-center gap-3">
                <div class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                    <flux:icon.user class="size-4.5" />
                </div>
                <div class="min-w-0">
                    <div class="text-[11px] font-medium text-slate-500 dark:text-slate-400">{{ __('Instructor') }}</div>
                    <div class="truncate text-sm font-semibold text-slate-900 dark:text-white">
                        {{ $course->facultyProfile?->user?->name ?? __('Unassigned') }}
                    </div>
                </div>
            </div>

            <div class="flex items-center gap-3">
                <div class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                    <flux:icon.building-office-2 class="size-4.5" />
                </div>
                <div class="min-w-0">
                    <div class="text-[11px] font-medium text-slate-500 dark:text-slate-400">{{ __('Department') }}</div>
                    <div class="truncate text-sm font-semibold text-slate-900 dark:text-white">
                        {{ $course->department?->name ?? '—' }}
                    </div>
                </div>
            </div>

            <div class="flex items-center gap-3">
                <div class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                    <flux:icon.users class="size-4.5" />
                </div>
                <div class="min-w-0">
                    <div class="text-[11px] font-medium text-slate-500 dark:text-slate-400">{{ __('Capacity') }}</div>
                    <div class="font-mono text-sm font-semibold tabular-nums text-slate-900 dark:text-white">
                        {{ $course->capacity ?? '—' }}
                    </div>
                </div>
            </div>

            <div class="flex items-center gap-3">
                <div class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                    <flux:icon.check-circle class="size-4.5" />
                </div>
                <div class="min-w-0">
                    <div class="text-[11px] font-medium text-slate-500 dark:text-slate-400">{{ __('Enrollment status') }}</div>
                    <div class="text-sm font-semibold text-slate-900 dark:text-white">
                        {{ $this->isEnrolled ? __('Enrolled') : ($this->canManageCourse ? __('Instructor') : ($course->is_active ? __('Open') : __('Archived'))) }}
                    </div>
                </div>
            </div>
        </div>

        @if ($this->canManageCourse || $this->isEnrolled)
            <div class="shrink-0">
                <flux:button
                    size="sm"
                    variant="outline"
                    :href="route('quizzes.index', ['course' => $course->id])"
                    wire:navigate
                    icon="arrow-top-right-on-square"
                >
                    {{ __('Open Quiz Module') }}
                </flux:button>
            </div>
        @endif
    </div>
</div>
