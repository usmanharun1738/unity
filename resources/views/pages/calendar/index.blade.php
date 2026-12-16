<div class="mx-auto w-full max-w-6xl space-y-6 p-4 sm:p-6 lg:p-8">
    <!-- Header & Controls -->
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <div class="text-xs font-semibold uppercase tracking-wider text-amber-600 dark:text-amber-400">
                {{ __('Academic Schedule') }}
            </div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-white">
                {{ __('Global Academic Calendar') }}
            </h1>
            <p class="mt-0.5 text-sm text-slate-500 dark:text-slate-400">
                {{ __('Consolidated assignment deadlines, quiz windows, and course milestones.') }}
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <flux:select wire:model.live="filterType" size="sm" class="w-40">
                <option value="all">{{ __('All Events') }}</option>
                <option value="assignments">{{ __('Assignments') }}</option>
                <option value="quizzes">{{ __('Quizzes') }}</option>
            </flux:select>

            <div class="inline-flex items-center rounded-lg border border-slate-200 bg-white p-0.5 dark:border-slate-800 dark:bg-slate-900">
                <flux:button size="sm" variant="ghost" icon="chevron-left" wire:click="previousMonth" />
                <flux:button size="sm" variant="ghost" wire:click="goToToday">{{ __('Today') }}</flux:button>
                <span class="px-2.5 text-xs font-semibold text-slate-800 dark:text-slate-200 min-w-[115px] text-center">
                    {{ $this->currentMonthLabel }}
                </span>
                <flux:button size="sm" variant="ghost" icon="chevron-right" wire:click="nextMonth" />
            </div>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-4">
        <!-- Month Grid -->
        <div class="lg:col-span-3 rounded-xl border border-slate-200/80 bg-white overflow-hidden shadow-xs dark:border-slate-800 dark:bg-slate-950">
            <div class="grid grid-cols-7 border-b border-slate-200 bg-slate-50 text-center text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:border-slate-800 dark:bg-slate-900">
                @foreach (['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'] as $weekday)
                    <div class="py-2.5">{{ __($weekday) }}</div>
                @endforeach
            </div>

            <div class="grid grid-cols-7 divide-x divide-y divide-slate-200/80 dark:divide-slate-800/80">
                @foreach ($this->calendarDays as $day)
                    <div class="min-h-[108px] p-2 {{ $day['inMonth'] ? 'bg-white dark:bg-slate-950' : 'bg-slate-50/60 text-slate-400 dark:bg-slate-900/30' }}">
                        <div class="flex items-center justify-between">
                            <span class="inline-flex size-6 items-center justify-center rounded-md font-mono text-xs font-semibold {{ $day['isToday'] ? 'bg-amber-500 text-slate-950' : 'text-slate-700 dark:text-slate-300' }}">
                                {{ $day['date']->day }}
                            </span>
                        </div>

                        <div class="mt-1.5 space-y-1">
                            @foreach ($day['events']->take(3) as $event)
                                <a
                                    href="{{ route('courses.home', $event['course_id']) }}"
                                    wire:navigate
                                    class="block truncate rounded px-1.5 py-0.5 text-[11px] font-medium transition {{ $event['type'] === 'assignment' ? 'bg-amber-500/15 text-amber-800 hover:bg-amber-500/25 dark:text-amber-300' : 'bg-indigo-500/15 text-indigo-800 hover:bg-indigo-500/25 dark:text-indigo-300' }}"
                                    title="{{ $event['course_code'] }}: {{ $event['title'] }}"
                                >
                                    <span class="font-mono font-bold">{{ $event['course_code'] }}</span>
                                    {{ $event['title'] }}
                                </a>
                            @endforeach

                            @if ($day['events']->count() > 3)
                                <div class="px-1 text-[10px] font-medium text-slate-400">
                                    +{{ $day['events']->count() - 3 }} {{ __('more') }}
                                </div>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- Upcoming Agenda Rail -->
        <div class="rounded-xl border border-slate-200/80 bg-white p-4 shadow-xs dark:border-slate-800 dark:bg-slate-950">
            <h2 class="text-xs font-semibold uppercase tracking-wider text-slate-500">
                {{ __('Upcoming Agenda') }}
            </h2>

            <div class="mt-3 space-y-2.5">
                @forelse ($this->events->filter(fn (array $e): bool => $e['date']->greaterThanOrEqualTo(now()->startOfDay()))->take(10) as $event)
                    <a
                        href="{{ route('courses.home', $event['course_id']) }}"
                        wire:navigate
                        class="block rounded-lg border border-slate-200/80 p-3 transition hover:border-amber-400 dark:border-slate-800 dark:hover:border-amber-500/50"
                    >
                        <div class="flex items-center justify-between gap-2">
                            <span class="rounded bg-slate-100 px-1.5 py-0.5 font-mono text-[10px] font-semibold text-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                {{ $event['course_code'] }}
                            </span>
                            <span class="font-mono text-[11px] text-slate-400">
                                {{ $event['date']->format('M d') }}
                            </span>
                        </div>
                        <div class="mt-1.5 text-xs font-semibold text-slate-900 dark:text-slate-100">
                            {{ $event['title'] }}
                        </div>
                        <div class="mt-1 text-[11px] {{ $event['type'] === 'assignment' ? 'text-amber-600 dark:text-amber-400' : 'text-indigo-600 dark:text-indigo-400' }}">
                            {{ ucfirst($event['type']) }} · {{ $event['badge'] }}
                        </div>
                    </a>
                @empty
                    <div class="rounded-lg border border-dashed border-slate-200 p-4 text-center text-xs text-slate-500 dark:border-slate-800">
                        {{ __('No upcoming deadlines or quiz windows.') }}
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</div>
