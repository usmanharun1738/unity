@php
    $progress = $this->courseProgress;
    $primarySyllabusFile = $this->syllabusFiles->first();
    $instructorUser = $course->facultyProfile?->user;
@endphp

<div class="grid gap-6 lg:grid-cols-3">
    <!-- Left 2/3 Column: Course Overview & Syllabus Breakdown -->
    <div class="space-y-6 lg:col-span-2">
        <!-- Course Overview Card -->
        <div class="rounded-xl border border-slate-200/80 bg-white p-6 shadow-xs dark:border-slate-800 dark:bg-slate-900">
            <h2 class="text-sm font-semibold text-slate-900 dark:text-white">{{ __('Course Overview') }}</h2>
            <p class="mt-2 text-sm leading-relaxed text-slate-600 dark:text-slate-300">
                {{ $course->description ?: __('No description provided yet.') }}
            </p>
        </div>

        <!-- Syllabus Breakdown Card -->
        <div class="rounded-xl border border-slate-200/80 bg-white p-6 shadow-xs dark:border-slate-800 dark:bg-slate-900">
            <div class="flex items-center justify-between gap-2">
                <h2 class="text-sm font-semibold text-slate-900 dark:text-white">{{ __('Syllabus Breakdown') }}</h2>
                @if ($course->syllabus_updated_at)
                    <span class="text-xs text-slate-400">{{ __('Updated') }} {{ $course->syllabus_updated_at->diffForHumans() }}</span>
                @endif
            </div>

            @if ($this->canAccessLearningContent)
                @if ($course->syllabus_content)
                    <div class="mt-3 whitespace-pre-line rounded-lg border border-slate-200/70 bg-slate-50/70 p-4 text-sm text-slate-700 dark:border-slate-800 dark:bg-slate-950/50 dark:text-slate-300">
                        {{ $course->syllabus_content }}
                    </div>
                @endif

                @if ($this->modules->isNotEmpty())
                    <div class="mt-4 space-y-2.5">
                        @foreach ($this->modules as $module)
                            <div x-data="{ expanded: false }" class="rounded-lg border border-slate-200/80 bg-white transition dark:border-slate-800 dark:bg-slate-950/60">
                                <button
                                    type="button"
                                    x-on:click="expanded = !expanded"
                                    class="flex w-full items-center justify-between gap-3 px-4 py-3 text-left"
                                >
                                    <div class="min-w-0">
                                        <div class="text-sm font-semibold text-slate-900 dark:text-white">
                                            @if ($module->week_number)
                                                <span class="text-amber-600 dark:text-amber-400">{{ __('Week :week:', ['week' => $module->week_number]) }}</span>
                                            @endif
                                            {{ $module->title }}
                                        </div>
                                        @if ($module->description)
                                            <p class="mt-0.5 truncate text-xs text-slate-500 dark:text-slate-400">{{ $module->description }}</p>
                                        @endif
                                    </div>
                                    <flux:icon.chevron-down class="size-4 shrink-0 text-slate-400 transition-transform" x-bind:class="expanded ? 'rotate-180' : ''" />
                                </button>

                                <div x-show="expanded" x-cloak class="border-t border-slate-100 px-4 py-3 text-xs text-slate-600 dark:border-slate-800 dark:text-slate-300">
                                    @if ($module->description)
                                        <p class="mb-2">{{ $module->description }}</p>
                                    @endif

                                    @if ($module->materials->isNotEmpty())
                                        <div class="space-y-1.5">
                                            @foreach ($module->materials as $material)
                                                <div class="flex items-center justify-between rounded-md bg-slate-50 px-2.5 py-1.5 dark:bg-slate-900">
                                                    <span class="font-medium text-slate-700 dark:text-slate-200">{{ $material->title }}</span>
                                                    <a
                                                        href="{{ route('courses.materials.download', [$course, $material]) }}"
                                                        class="font-semibold text-amber-600 hover:underline dark:text-amber-400"
                                                    >
                                                        {{ __('Download') }}
                                                    </a>
                                                </div>
                                            @endforeach
                                        </div>
                                    @else
                                        <span class="text-slate-400">{{ __('No materials attached to this module yet.') }}</span>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                @elseif (! $course->syllabus_content)
                    <div class="mt-4 rounded-lg border border-dashed border-slate-200 p-6 text-center text-sm text-slate-500 dark:border-slate-800">
                        {{ __('No syllabus published yet.') }}
                    </div>
                @endif

                @if ($this->syllabusFiles->isNotEmpty())
                    <div class="mt-4 space-y-2 border-t border-slate-100 pt-4 dark:border-slate-800">
                        <div class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('Syllabus Documents') }}</div>
                        @foreach ($this->syllabusFiles as $material)
                            <div class="flex items-center justify-between gap-2 rounded-lg border border-slate-200/80 px-3 py-2 text-xs dark:border-slate-800">
                                <div class="min-w-0">
                                    <div class="truncate font-semibold text-slate-800 dark:text-slate-200">{{ $material->title }}</div>
                                    <div class="truncate text-slate-400">{{ $material->original_name }}</div>
                                </div>
                                <div class="flex items-center gap-2 shrink-0">
                                    <flux:button size="xs" variant="ghost" icon="arrow-down-tray" :href="route('courses.materials.download', [$course, $material])">
                                        {{ __('Download') }}
                                    </flux:button>
                                    @if ($this->canManageCourse)
                                        <flux:button size="xs" variant="danger" wire:click="deleteMaterial({{ $material->id }})" wire:confirm="{{ __('Delete this file?') }}">
                                            {{ __('Delete') }}
                                        </flux:button>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            @else
                <div class="mt-3 rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800 dark:border-amber-900/40 dark:bg-amber-950/40 dark:text-amber-200">
                    {{ __('Enroll in this class to access syllabus and learning materials.') }}
                </div>
            @endif

            @if ($this->canManageCourse)
                <div class="mt-5 grid gap-4 border-t border-slate-200/80 pt-5 dark:border-slate-800">
                    <form wire:submit="saveSyllabus" class="space-y-3 rounded-lg border border-slate-200 p-4 dark:border-slate-800">
                        <label class="text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-300">{{ __('Edit Syllabus Content') }}</label>
                        <textarea wire:model="syllabus_content" rows="4" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm outline-none ring-amber-500 focus:ring dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100"></textarea>
                        <flux:button size="sm" variant="primary" type="submit">{{ __('Save syllabus') }}</flux:button>
                    </form>

                    <form wire:submit="uploadSyllabusFile" class="space-y-3 rounded-lg border border-slate-200 p-4 dark:border-slate-800">
                        <div class="text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-300">{{ __('Upload Syllabus File') }}</div>
                        <div class="grid gap-3 sm:grid-cols-2">
                            <flux:input wire:model="syllabus_file_title" size="sm" :label="__('Title')" type="text" required />
                            <flux:input wire:model="syllabus_file_description" size="sm" :label="__('Description')" type="text" />
                        </div>
                        <flux:input wire:model="syllabus_file" size="sm" :label="__('File')" type="file" required />
                        <flux:button size="sm" variant="primary" type="submit">{{ __('Upload syllabus file') }}</flux:button>
                    </form>
                </div>
            @endif
        </div>
    </div>

    <!-- Right 1/3 Sidebar: Instructor & Resources + Current Progress -->
    <div class="space-y-6">
        <!-- Instructor & Resources Card -->
        <div class="rounded-xl border border-slate-200/80 bg-white p-5 shadow-xs dark:border-slate-800 dark:bg-slate-900">
            <h2 class="text-sm font-semibold text-slate-900 dark:text-white">{{ __('Instructor & Resources') }}</h2>

            <div class="mt-3 space-y-1 text-xs text-slate-600 dark:text-slate-300">
                <div class="text-sm font-semibold text-slate-900 dark:text-white">
                    {{ $instructorUser?->name ?? __('Unassigned') }}
                </div>
                @if ($instructorUser?->email)
                    <div>{{ __('Email:') }} {{ $instructorUser->email }}</div>
                @endif
                @if ($course->facultyProfile?->title)
                    <div>{{ __('Title:') }} {{ $course->facultyProfile->title }}</div>
                @endif
            </div>

            <div class="mt-4 border-t border-slate-100 pt-3 text-xs text-slate-600 dark:border-slate-800 dark:text-slate-300">
                <div class="font-semibold text-slate-900 dark:text-white">{{ __('Schedule & Term') }}</div>
                <div class="mt-0.5">
                    {{ $course->semester ?: __('Current Term') }} · {{ $course->academic_year ?: '2026-2027' }}
                </div>
            </div>

            @if ($primarySyllabusFile)
                <div class="mt-4">
                    <flux:button
                        class="w-full"
                        size="sm"
                        variant="outline"
                        icon="arrow-down-tray"
                        :href="route('courses.materials.download', [$course, $primarySyllabusFile])"
                    >
                        {{ __('Download Syllabus') }}
                    </flux:button>
                </div>
            @endif
        </div>

        <!-- Current Progress Card -->
        <div class="rounded-xl border border-slate-200/80 bg-white p-5 shadow-xs dark:border-slate-800 dark:bg-slate-900">
            <h2 class="text-sm font-semibold text-slate-900 dark:text-white">{{ __('Current Progress') }}</h2>

            <div class="mt-3">
                <div class="flex items-center justify-between text-xs">
                    <span class="font-medium text-slate-600 dark:text-slate-300">{{ __('Course Progress') }}</span>
                    <span class="font-mono font-semibold text-slate-500 dark:text-slate-400">
                        {{ $progress['percent'] }}% {{ __('completed') }}
                    </span>
                </div>

                <div class="mt-2 h-2 w-full overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800">
                    <div
                        class="h-full rounded-full bg-slate-900 transition-all dark:bg-amber-500"
                        style="width: {{ $progress['percent'] }}%"
                    ></div>
                </div>
            </div>

            <div class="mt-4 border-t border-slate-100 pt-3 text-xs dark:border-slate-800">
                <div class="font-semibold text-slate-900 dark:text-white">{{ __('Upcoming Due Date') }}</div>
                @if ($progress['nextAssignment'])
                    <div class="mt-0.5 text-slate-600 dark:text-slate-300">
                        {{ $progress['nextAssignment']->title }} · {{ __('due :diff', ['diff' => $progress['nextAssignment']->due_date->diffForHumans()]) }}
                    </div>
                @else
                    <div class="mt-0.5 text-slate-400">{{ __('No upcoming deadlines.') }}</div>
                @endif
            </div>
        </div>
    </div>
</div>
