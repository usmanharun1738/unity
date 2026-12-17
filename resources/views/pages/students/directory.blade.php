<div class="space-y-6">
    <x-ui.toast :message="$toastMessage" :variant="$toastVariant" />

    <!-- Breadcrumb & Header -->
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div class="space-y-1.5">
            <nav aria-label="{{ __('Breadcrumb') }}" class="flex items-center gap-2 text-xs font-medium text-slate-500 dark:text-slate-400">
                <a href="{{ route('dashboard') }}" wire:navigate class="hover:text-slate-900 dark:hover:text-slate-200 transition-colors">
                    {{ __('Dashboard') }}
                </a>
                <span class="text-slate-300 dark:text-slate-600">/</span>
                <span class="text-slate-700 dark:text-slate-300">{{ __('Student Roster') }}</span>
            </nav>

            <div class="flex flex-wrap items-center gap-3">
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-slate-100">
                    {{ __('Student Directory') }}
                </h1>
                <span class="inline-flex items-center rounded-full border border-slate-200/80 bg-slate-100/80 px-2.5 py-0.5 font-mono text-xs font-semibold text-slate-700 tabular-nums dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                    {{ trans_choice('{0} 0 students|{1} :count student|[2,*] :count students', $this->students->total(), ['count' => $this->students->total()]) }}
                </span>
            </div>

            <p class="text-sm text-slate-500 dark:text-slate-400">
                {{ __('Search, filter, and oversee enrolled students, academic standing, and departmental rosters.') }}
            </p>
        </div>

        @if ($this->canCreateStudent)
            <div class="flex items-center gap-2 shrink-0">
                <flux:button
                    variant="primary"
                    icon="plus"
                    wire:click="openCreateModal"
                    class="shadow-xs"
                >
                    {{ __('Add Student') }}
                </flux:button>
            </div>
        @endif
    </div>

    <!-- 4 KPI Cards -->
    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <div class="rounded-xl border border-slate-200/80 bg-white p-4 shadow-xs dark:border-slate-800 dark:bg-slate-900/60">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                    {{ __('Total Students') }}
                </span>
                <div class="flex size-7 items-center justify-center rounded-lg bg-amber-500/10 text-amber-600 dark:text-amber-400">
                    <flux:icon icon="academic-cap" class="size-4" />
                </div>
            </div>
            <div class="mt-2.5 font-mono text-2xl font-bold tracking-tight text-slate-900 dark:text-slate-100 tabular-nums">
                {{ number_format($this->kpiStats['total_students']) }}
            </div>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ __('Registered student accounts') }}</p>
        </div>

        <div class="rounded-xl border border-slate-200/80 bg-white p-4 shadow-xs dark:border-slate-800 dark:bg-slate-900/60">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                    {{ __('Active Departments') }}
                </span>
                <div class="flex size-7 items-center justify-center rounded-lg bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                    <flux:icon icon="building-library" class="size-4" />
                </div>
            </div>
            <div class="mt-2.5 font-mono text-2xl font-bold tracking-tight text-slate-900 dark:text-slate-100 tabular-nums">
                {{ number_format($this->kpiStats['active_departments']) }}
            </div>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ __('Academic units offering majors') }}</p>
        </div>

        <div class="rounded-xl border border-slate-200/80 bg-white p-4 shadow-xs dark:border-slate-800 dark:bg-slate-900/60">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                    {{ __('Average Year Level') }}
                </span>
                <div class="flex size-7 items-center justify-center rounded-lg bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                    <flux:icon icon="chart-bar" class="size-4" />
                </div>
            </div>
            <div class="mt-2.5 font-mono text-2xl font-bold tracking-tight text-slate-900 dark:text-slate-100 tabular-nums">
                {{ $this->kpiStats['avg_year_level'] }}
            </div>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ __('Across all student cohorts') }}</p>
        </div>

        <div class="rounded-xl border border-slate-200/80 bg-white p-4 shadow-xs dark:border-slate-800 dark:bg-slate-900/60">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                    {{ __('Complete Profiles') }}
                </span>
                <div class="flex size-7 items-center justify-center rounded-lg bg-emerald-500/10 text-emerald-600 dark:text-emerald-400">
                    <flux:icon icon="check-badge" class="size-4" />
                </div>
            </div>
            <div class="mt-2.5 flex items-baseline gap-2">
                <span class="font-mono text-2xl font-bold tracking-tight text-slate-900 dark:text-slate-100 tabular-nums">
                    {{ number_format($this->kpiStats['complete_profiles']) }}
                </span>
                <span class="font-mono text-xs font-semibold text-emerald-600 dark:text-emerald-400 tabular-nums">
                    {{ $this->kpiStats['completion_rate'] }}%
                </span>
            </div>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ __('Verified ID, major & year') }}</p>
        </div>
    </div>

    <!-- Unified Filter & Toolbar Card -->
    <div class="rounded-xl border border-slate-200/80 bg-white p-3.5 shadow-xs dark:border-slate-800 dark:bg-slate-900/60">
        <div class="flex flex-col gap-3 xl:flex-row xl:items-center xl:justify-between">
            <!-- Left Controls: Search, Department, Year Level -->
            <div class="flex flex-1 flex-col gap-2.5 sm:flex-row sm:flex-wrap sm:items-center">
                <div class="relative flex-1 min-w-[220px] max-w-sm">
                    <flux:input
                        wire:model.live.debounce-300ms="search"
                        type="text"
                        size="sm"
                        icon="magnifying-glass"
                        :placeholder="__('Search name, email, or student ID...')"
                        clearable
                    />
                </div>

                <div class="w-full sm:w-48 shrink-0">
                    <flux:select wire:model.live="department_id" size="sm">
                        <option value="">{{ __('All departments') }}</option>
                        @foreach ($this->departments as $dept)
                            <option value="{{ $dept->id }}">{{ $dept->name }}</option>
                        @endforeach
                    </flux:select>
                </div>

                <div class="w-full sm:w-40 shrink-0">
                    <flux:select wire:model.live="year_level" size="sm">
                        <option value="">{{ __('All year levels') }}</option>
                        <option value="1">{{ __('Year 1') }}</option>
                        <option value="2">{{ __('Year 2') }}</option>
                        <option value="3">{{ __('Year 3') }}</option>
                        <option value="4">{{ __('Year 4') }}</option>
                    </flux:select>
                </div>
            </div>

            <!-- Right Controls: Sorting, Per Page, View Toggle & Reset -->
            <div class="flex flex-wrap items-center justify-between gap-2.5 border-t border-slate-100 pt-2.5 xl:justify-end xl:border-t-0 xl:pt-0 dark:border-slate-800 shrink-0">
                <div class="flex items-center gap-1.5">
                    <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-400 shrink-0">{{ __('Sort by') }}</span>
                    <flux:select wire:model.live="sort_by" size="sm" class="w-32">
                        <option value="name">{{ __('Name') }}</option>
                        <option value="student_number">{{ __('Student ID') }}</option>
                        <option value="major">{{ __('Major') }}</option>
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

                <div class="flex items-center gap-1.5">
                    <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-400 shrink-0">{{ __('Show') }}</span>
                    <flux:select wire:model.live="per_page" size="sm" class="w-20">
                        <option value="10">10</option>
                        <option value="15">15</option>
                        <option value="25">25</option>
                        <option value="50">50</option>
                    </flux:select>
                </div>

                <div class="hidden h-4 w-px bg-slate-200 dark:bg-slate-700 sm:block"></div>

                <!-- List / Grid View Toggle -->
                <div class="inline-flex items-center rounded-lg border border-slate-200/80 bg-slate-50 p-0.5 dark:border-slate-700 dark:bg-slate-800/80" role="group" aria-label="{{ __('View mode') }}">
                    <button
                        type="button"
                        wire:click="setViewMode('list')"
                        class="inline-flex items-center justify-center rounded-md px-2 py-1 text-xs font-medium transition {{ $viewMode === 'list' ? 'bg-white text-slate-900 shadow-xs dark:bg-slate-900 dark:text-slate-100' : 'text-slate-500 hover:text-slate-800 dark:text-slate-400 dark:hover:text-slate-200' }}"
                        aria-label="{{ __('List view') }}"
                    >
                        <flux:icon icon="bars-3" class="size-4" />
                    </button>
                    <button
                        type="button"
                        wire:click="setViewMode('grid')"
                        class="inline-flex items-center justify-center rounded-md px-2 py-1 text-xs font-medium transition {{ $viewMode === 'grid' ? 'bg-white text-slate-900 shadow-xs dark:bg-slate-900 dark:text-slate-100' : 'text-slate-500 hover:text-slate-800 dark:text-slate-400 dark:hover:text-slate-200' }}"
                        aria-label="{{ __('Grid view') }}"
                    >
                        <flux:icon icon="squares-2x2" class="size-4" />
                    </button>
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
            </div>
        </div>
    </div>

    <!-- Roster Content: List Table or Grid Cards -->
    @if ($viewMode === 'list')
        <div class="overflow-hidden rounded-xl border border-slate-200/80 bg-white shadow-xs dark:border-slate-800 dark:bg-slate-900/60">
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="border-b border-slate-200/80 bg-slate-50/80 dark:border-slate-800 dark:bg-slate-800/40">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                {{ __('Student') }}
                            </th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                {{ __('Student ID') }}
                            </th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                {{ __('Major / Department') }}
                            </th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                {{ __('Year Level') }}
                            </th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                {{ __('Academic Standing') }}
                            </th>
                            <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                {{ __('Actions') }}
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200/70 dark:divide-slate-800">
                        @forelse ($this->students as $student)
                            @php
                                $isHonors = $student->grades_avg_final_grade !== null && (float) $student->grades_avg_final_grade >= 90;
                                $majorDisplay = $student->studentProfile?->major ?? $student->studentProfile?->department?->name ?? '—';
                            @endphp
                            <tr class="transition-colors hover:bg-slate-50/80 dark:hover:bg-slate-800/40">
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-3">
                                        <flux:avatar :name="$student->name" size="sm" />
                                        <div class="min-w-0">
                                            <p class="font-semibold text-slate-900 dark:text-slate-100 truncate">{{ $student->name }}</p>
                                            <p class="text-xs text-slate-500 dark:text-slate-400 truncate">{{ $student->email }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <code class="font-mono text-xs bg-slate-100 text-slate-800 dark:bg-slate-800 dark:text-slate-200 px-2.5 py-1 rounded-md border border-slate-200/80 dark:border-slate-700 font-semibold tabular-nums tracking-wide">
                                        {{ $student->studentProfile?->student_number ?? '—' }}
                                    </code>
                                </td>
                                <td class="px-4 py-3 text-slate-700 dark:text-slate-300">
                                    <div class="font-medium">{{ $majorDisplay }}</div>
                                    @if ($student->studentProfile?->department?->name && $student->studentProfile?->major && $student->studentProfile->department->name !== $student->studentProfile->major)
                                        <div class="text-xs text-slate-400">{{ $student->studentProfile->department->name }}</div>
                                    @endif
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <flux:badge
                                        :color="$student->studentProfile?->year_level === 4 ? 'amber' : 'zinc'"
                                        size="sm"
                                        class="font-mono tabular-nums"
                                    >
                                        {{ __('Year :level', ['level' => $student->studentProfile?->year_level ?? '—']) }}
                                    </flux:badge>
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    @if ($isHonors)
                                        <span class="inline-flex items-center gap-1.5 rounded-full border border-amber-500/25 bg-amber-500/10 px-2.5 py-0.5 text-xs font-semibold text-amber-700 dark:text-amber-400">
                                            <span class="size-1.5 rounded-full bg-amber-500"></span>
                                            {{ __('Honors') }}
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1.5 rounded-full border border-emerald-500/20 bg-emerald-500/10 px-2.5 py-0.5 text-xs font-semibold text-emerald-700 dark:text-emerald-400">
                                            <span class="size-1.5 rounded-full bg-emerald-500"></span>
                                            {{ __('Good Standing') }}
                                        </span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                    <a
                                        href="{{ route('students.show', $student) }}"
                                        wire:navigate
                                        class="inline-flex items-center gap-1.5 rounded-lg bg-slate-900 px-3 py-1.5 text-xs font-semibold text-white shadow-xs transition hover:bg-slate-800 dark:bg-amber-500 dark:text-slate-950 dark:hover:bg-amber-400"
                                    >
                                        <span>{{ __('View Profile') }}</span>
                                        <span aria-hidden="true">&rarr;</span>
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-12 text-center">
                                    <div class="mx-auto flex max-w-sm flex-col items-center justify-center text-center">
                                        <div class="flex size-12 items-center justify-center rounded-full bg-slate-100 text-slate-400 dark:bg-slate-800 dark:text-slate-500">
                                            <flux:icon name="magnifying-glass" class="size-6" />
                                        </div>
                                        <h3 class="mt-3 text-sm font-semibold text-slate-900 dark:text-slate-100">{{ __('No students found') }}</h3>
                                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                                            @if ($this->hasActiveFilters)
                                                {{ __('No students match your active search or filters. Try adjusting your criteria.') }}
                                            @else
                                                {{ __('There are no registered students in the directory yet.') }}
                                            @endif
                                        </p>
                                        @if ($this->hasActiveFilters)
                                            <div class="mt-4">
                                                <flux:button size="sm" variant="outline" wire:click="resetFilters">
                                                    {{ __('Clear all filters') }}
                                                </flux:button>
                                            </div>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Pagination Footer -->
            <div class="flex flex-col items-center justify-between gap-3 border-t border-slate-200/80 bg-slate-50/50 px-4 py-3 sm:flex-row dark:border-slate-800 dark:bg-slate-900/40">
                <p class="text-xs text-slate-500 dark:text-slate-400">
                    {{ __('Showing :from to :to of :total results', [
                        'from' => $this->students->firstItem() ?? 0,
                        'to' => $this->students->lastItem() ?? 0,
                        'total' => $this->students->total(),
                    ]) }}
                </p>

                <div class="flex items-center gap-2">
                    <span class="me-1 font-mono text-xs text-slate-500 tabular-nums dark:text-slate-400">
                        {{ __('Page :current of :last', [
                            'current' => $this->students->currentPage(),
                            'last' => max(1, $this->students->lastPage()),
                        ]) }}
                    </span>

                    @if ($this->students->onFirstPage())
                        <flux:button variant="ghost" size="sm" icon="chevron-left" disabled />
                    @else
                        <flux:button
                            variant="ghost"
                            size="sm"
                            icon="chevron-left"
                            wire:click="previousPage"
                            aria-label="{{ __('Previous page') }}"
                        />
                    @endif

                    @if ($this->students->hasMorePages())
                        <flux:button
                            variant="ghost"
                            size="sm"
                            icon="chevron-right"
                            wire:click="nextPage"
                            aria-label="{{ __('Next page') }}"
                        />
                    @else
                        <flux:button variant="ghost" size="sm" icon="chevron-right" disabled />
                    @endif
                </div>
            </div>
        </div>
    @else
        <!-- Grid View -->
        <div class="space-y-4">
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @forelse ($this->students as $student)
                    @php
                        $isHonors = $student->grades_avg_final_grade !== null && (float) $student->grades_avg_final_grade >= 90;
                        $majorDisplay = $student->studentProfile?->major ?? $student->studentProfile?->department?->name ?? '—';
                    @endphp
                    <div class="flex flex-col justify-between rounded-xl border border-slate-200/80 bg-white p-5 shadow-xs transition hover:border-slate-300 dark:border-slate-800 dark:bg-slate-900/60 dark:hover:border-slate-700">
                        <div class="space-y-4">
                            <div class="flex items-start justify-between gap-3">
                                <div class="flex items-center gap-3 min-w-0">
                                    <flux:avatar :name="$student->name" size="md" />
                                    <div class="min-w-0">
                                        <h3 class="font-semibold text-slate-900 dark:text-slate-100 truncate">{{ $student->name }}</h3>
                                        <p class="text-xs text-slate-500 dark:text-slate-400 truncate">{{ $student->email }}</p>
                                    </div>
                                </div>
                                <code class="shrink-0 font-mono text-[11px] bg-slate-100 text-slate-800 dark:bg-slate-800 dark:text-slate-200 px-2 py-0.5 rounded-md border border-slate-200/80 dark:border-slate-700 font-semibold tabular-nums">
                                    {{ $student->studentProfile?->student_number ?? '—' }}
                                </code>
                            </div>

                            <div class="grid grid-cols-2 gap-3 rounded-lg border border-slate-100 bg-slate-50/70 p-3 text-xs dark:border-slate-800 dark:bg-slate-950/40">
                                <div>
                                    <span class="block text-[10px] font-semibold uppercase tracking-wider text-slate-400">{{ __('Major') }}</span>
                                    <span class="mt-0.5 block font-medium text-slate-800 dark:text-slate-200 truncate">{{ $majorDisplay }}</span>
                                </div>
                                <div>
                                    <span class="block text-[10px] font-semibold uppercase tracking-wider text-slate-400">{{ __('Year Level') }}</span>
                                    <span class="mt-0.5 block font-mono font-semibold text-slate-800 dark:text-slate-200">{{ __('Year :level', ['level' => $student->studentProfile?->year_level ?? '—']) }}</span>
                                </div>
                            </div>
                        </div>

                        <div class="mt-4 flex items-center justify-between border-t border-slate-100 pt-3.5 dark:border-slate-800">
                            @if ($isHonors)
                                <span class="inline-flex items-center gap-1.5 rounded-full border border-amber-500/25 bg-amber-500/10 px-2.5 py-0.5 text-xs font-semibold text-amber-700 dark:text-amber-400">
                                    <span class="size-1.5 rounded-full bg-amber-500"></span>
                                    {{ __('Honors') }}
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1.5 rounded-full border border-emerald-500/20 bg-emerald-500/10 px-2.5 py-0.5 text-xs font-semibold text-emerald-700 dark:text-emerald-400">
                                    <span class="size-1.5 rounded-full bg-emerald-500"></span>
                                    {{ __('Good Standing') }}
                                </span>
                            @endif

                            <a
                                href="{{ route('students.show', $student) }}"
                                wire:navigate
                                class="inline-flex items-center gap-1.5 rounded-lg bg-slate-900 px-3 py-1.5 text-xs font-semibold text-white shadow-xs transition hover:bg-slate-800 dark:bg-amber-500 dark:text-slate-950 dark:hover:bg-amber-400"
                            >
                                <span>{{ __('View Profile') }}</span>
                                <span aria-hidden="true">&rarr;</span>
                            </a>
                        </div>
                    </div>
                @empty
                    <div class="col-span-full rounded-xl border border-slate-200/80 bg-white px-4 py-12 text-center shadow-xs dark:border-slate-800 dark:bg-slate-900/60">
                        <div class="mx-auto flex max-w-sm flex-col items-center justify-center text-center">
                            <div class="flex size-12 items-center justify-center rounded-full bg-slate-100 text-slate-400 dark:bg-slate-800 dark:text-slate-500">
                                <flux:icon name="magnifying-glass" class="size-6" />
                            </div>
                            <h3 class="mt-3 text-sm font-semibold text-slate-900 dark:text-slate-100">{{ __('No students found') }}</h3>
                            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                                @if ($this->hasActiveFilters)
                                    {{ __('No students match your active search or filters. Try adjusting your criteria.') }}
                                @else
                                    {{ __('There are no registered students in the directory yet.') }}
                                @endif
                            </p>
                            @if ($this->hasActiveFilters)
                                <div class="mt-4">
                                    <flux:button size="sm" variant="outline" wire:click="resetFilters">
                                        {{ __('Clear all filters') }}
                                    </flux:button>
                                </div>
                            @endif
                        </div>
                    </div>
                @endforelse
            </div>

            <!-- Grid Pagination Footer -->
            <div class="flex flex-col items-center justify-between gap-3 rounded-xl border border-slate-200/80 bg-white px-4 py-3 shadow-xs sm:flex-row dark:border-slate-800 dark:bg-slate-900/60">
                <p class="text-xs text-slate-500 dark:text-slate-400">
                    {{ __('Showing :from to :to of :total results', [
                        'from' => $this->students->firstItem() ?? 0,
                        'to' => $this->students->lastItem() ?? 0,
                        'total' => $this->students->total(),
                    ]) }}
                </p>

                <div class="flex items-center gap-2">
                    <span class="me-1 font-mono text-xs text-slate-500 tabular-nums dark:text-slate-400">
                        {{ __('Page :current of :last', [
                            'current' => $this->students->currentPage(),
                            'last' => max(1, $this->students->lastPage()),
                        ]) }}
                    </span>

                    @if ($this->students->onFirstPage())
                        <flux:button variant="ghost" size="sm" icon="chevron-left" disabled />
                    @else
                        <flux:button variant="ghost" size="sm" icon="chevron-left" wire:click="previousPage" aria-label="{{ __('Previous page') }}" />
                    @endif

                    @if ($this->students->hasMorePages())
                        <flux:button variant="ghost" size="sm" icon="chevron-right" wire:click="nextPage" aria-label="{{ __('Next page') }}" />
                    @else
                        <flux:button variant="ghost" size="sm" icon="chevron-right" disabled />
                    @endif
                </div>
            </div>
        </div>
    @endif

    <!-- Add Student Modal (Admin & Department Staff Only) -->
    @if ($this->canCreateStudent)
        <flux:modal wire:model="showCreateModal" name="add-student-modal" focusable class="max-w-lg">
            <form wire:submit="createStudent" class="space-y-5">
                <div>
                    <flux:heading size="lg">{{ __('Add New Student') }}</flux:heading>
                    <flux:subheading>{{ __('Create a student user account and initialize their academic profile.') }}</flux:subheading>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <flux:input
                            wire:model="new_name"
                            :label="__('Full Name')"
                            type="text"
                            placeholder="e.g. Elena Rostova"
                            required
                        />
                    </div>

                    <div class="sm:col-span-2">
                        <flux:input
                            wire:model="new_email"
                            :label="__('University Email')"
                            type="email"
                            placeholder="elena.rostova@unity.edu"
                            required
                        />
                    </div>

                    <div>
                        <flux:input
                            wire:model="new_student_number"
                            :label="__('Student ID')"
                            type="text"
                            class="font-mono"
                            placeholder="STU-000001"
                            required
                        />
                    </div>

                    <div>
                        <flux:select wire:model="new_year_level" :label="__('Year Level')" required>
                            <option value="1">{{ __('Year 1') }}</option>
                            <option value="2">{{ __('Year 2') }}</option>
                            <option value="3">{{ __('Year 3') }}</option>
                            <option value="4">{{ __('Year 4') }}</option>
                        </flux:select>
                    </div>

                    <div>
                        <flux:select wire:model="new_department_id" :label="__('Department')">
                            <option value="">{{ __('Select department') }}</option>
                            @foreach ($this->departments as $dept)
                                <option value="{{ $dept->id }}">{{ $dept->name }}</option>
                            @endforeach
                        </flux:select>
                    </div>

                    <div>
                        <flux:input
                            wire:model="new_major"
                            :label="__('Major / Program')"
                            type="text"
                            placeholder="e.g. Computer Science"
                        />
                    </div>

                    <div class="sm:col-span-2">
                        <flux:input
                            wire:model="new_password"
                            :label="__('Temporary Password')"
                            type="password"
                            placeholder="Minimum 8 characters"
                            required
                        />
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2 border-t border-slate-200 pt-4 dark:border-slate-800">
                    <flux:modal.close>
                        <flux:button variant="ghost" type="button">{{ __('Cancel') }}</flux:button>
                    </flux:modal.close>
                    <flux:button variant="primary" type="submit">
                        {{ __('Create Student') }}
                    </flux:button>
                </div>
            </form>
        </flux:modal>
    @endif
</div>
