<div class="rounded-2xl border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
    <div class="flex items-center justify-between gap-2">
        <h2 class="text-base font-semibold text-zinc-900 dark:text-zinc-100">{{ __('Assignments') }}</h2>
        <flux:button
            size="sm"
            variant="ghost"
            wire:click="toggleAssignmentsCollapsed"
            :icon="$is_assignments_collapsed ? 'chevron-down' : 'chevron-up'"
        >
            {{ $is_assignments_collapsed ? __('Expand') : __('Collapse') }}
        </flux:button>
    </div>

    @if (! $is_assignments_collapsed)
        @if ($this->canAccessLearningContent)
            @if ($this->canManageCourse && auth()->user()->can('assignments.manage'))
                <form wire:submit="createAssignment" class="mt-4 grid gap-4 rounded-xl border border-zinc-200 p-4 dark:border-zinc-700 md:grid-cols-2">
                    <flux:input wire:model="assignment_title" :label="__('Title')" type="text" required />
                    <flux:input wire:model="assignment_due_date" :label="__('Due date')" type="datetime-local" required />
                    <flux:input wire:model="assignment_max_score" :label="__('Max score')" type="number" min="1" max="999.99" step="0.01" required />
                    <div class="md:col-span-2 space-y-1">
                        <label class="text-sm font-medium text-zinc-700 dark:text-zinc-200">{{ __('Description') }}</label>
                        <textarea
                            wire:model="assignment_description"
                            rows="4"
                            required
                            class="w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm outline-none ring-indigo-500 focus:ring dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100"
                        ></textarea>
                    </div>
                    <div class="md:col-span-2">
                        <flux:button variant="primary" type="submit">{{ __('Create assignment') }}</flux:button>
                    </div>
                </form>
            @endif

            @if ($this->isEnrolled && auth()->user()->studentProfile()->exists())
                <form wire:submit="submitAssignment" class="mt-4 grid gap-4 rounded-xl border border-zinc-200 p-4 dark:border-zinc-700 md:grid-cols-2">
                    <flux:select wire:model="submission_assignment_id" :label="__('Assignment')" required>
                        <option value="">{{ __('Select assignment') }}</option>
                        @foreach ($this->assignments as $assignmentOption)
                            <option value="{{ $assignmentOption->id }}">{{ $assignmentOption->title }}</option>
                        @endforeach
                    </flux:select>
                    <flux:input wire:model="submission_file" :label="__('Submission file')" type="file" required />
                    <div class="md:col-span-2">
                        <flux:button variant="primary" type="submit">{{ __('Submit assignment') }}</flux:button>
                    </div>
                </form>
            @endif

            <div class="mt-4 space-y-3">
                @forelse ($this->assignments as $assignment)
                    @php
                        $mySubmission = $this->myAssignmentSubmissions->get($assignment->id);
                    @endphp
                    <div class="rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
                        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                            <div>
                                <h3 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">{{ $assignment->title }}</h3>
                                <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-300">{{ $assignment->description }}</p>
                                <div class="mt-2 text-xs text-zinc-500">
                                    {{ __('Due: :due · Max score: :max', ['due' => $assignment->due_date?->format('M d, Y h:i A'), 'max' => $assignment->max_score]) }}
                                </div>
                            </div>
                            <div class="flex flex-wrap items-center gap-2">
                                @if ($this->canManageCourse)
                                    <flux:badge>{{ __('Submissions: :count', ['count' => $assignment->submissions_count]) }}</flux:badge>
                                @endif

                                @if ($mySubmission)
                                    <flux:badge :variant="$mySubmission->is_late ? 'warning' : 'success'">
                                        {{ $mySubmission->is_late ? __('Submitted late') : __('Submitted') }}
                                    </flux:badge>

                                    @if ($mySubmission->file_path)
                                        <flux:button
                                            size="xs"
                                            variant="ghost"
                                            icon="eye"
                                            wire:click="openSubmissionAnnotator({{ $mySubmission->id }})"
                                        >
                                            {{ __('View & Annotations') }}
                                            @if (count($mySubmission->annotations ?? []) > 0)
                                                ({{ count($mySubmission->annotations) }})
                                            @endif
                                        </flux:button>
                                        <flux:button
                                            size="xs"
                                            variant="ghost"
                                            icon="arrow-down-tray"
                                            :href="route('courses.assignments.submissions.download', ['course' => $this->course->id, 'submission' => $mySubmission->id])"
                                        >
                                            {{ __('My File') }}
                                        </flux:button>
                                    @endif

                                    @if ($mySubmission->score !== null)
                                        <flux:badge variant="success">{{ __('Score: :score', ['score' => $mySubmission->score]) }}</flux:badge>
                                    @endif
                                @endif

                                @if ($this->canManageCourse && auth()->user()->can('assignments.manage'))
                                    <flux:button
                                        size="sm"
                                        variant="ghost"
                                        icon="adjustments-horizontal"
                                        wire:click="openRubricBuilder({{ $assignment->id }})"
                                    >
                                        {{ __('Rubric (:count)', ['count' => $assignment->rubricCriteria->count()]) }}
                                    </flux:button>
                                    <flux:button
                                        size="sm"
                                        variant="danger"
                                        wire:click="deleteAssignment({{ $assignment->id }})"
                                        wire:confirm="{{ __('Delete this assignment and all submissions?') }}"
                                    >
                                        {{ __('Delete') }}
                                    </flux:button>
                                @endif
                            </div>
                        </div>

                        {{-- Rubric Criteria Overview / Builder --}}
                        @if ($assignment->rubricCriteria->isNotEmpty() || ($this->canManageCourse && $rubric_assignment_id === $assignment->id))
                            <div class="mt-3 rounded-lg border border-slate-200/80 bg-slate-50/70 p-3 dark:border-slate-800 dark:bg-slate-900/50">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-400">
                                        {{ __('Grading Rubric') }}
                                    </span>
                                    <span class="font-mono text-xs text-slate-500">
                                        {{ __('Total: :pts pts', ['pts' => number_format((float) $assignment->rubricCriteria->sum('max_points'), 2)]) }}
                                    </span>
                                </div>

                                @if ($assignment->rubricCriteria->isNotEmpty())
                                    <div class="mt-2 grid gap-2 sm:grid-cols-2">
                                        @foreach ($assignment->rubricCriteria as $criterion)
                                            <div class="flex items-start justify-between gap-2 rounded-md border border-slate-200 bg-white px-2.5 py-2 text-xs dark:border-slate-700 dark:bg-slate-900">
                                                <div>
                                                    <div class="font-semibold text-slate-800 dark:text-slate-200">{{ $criterion->title }}</div>
                                                    @if ($criterion->description)
                                                        <div class="mt-0.5 text-slate-500">{{ $criterion->description }}</div>
                                                    @endif
                                                </div>
                                                <div class="flex items-center gap-1.5 shrink-0">
                                                    <span class="rounded bg-amber-500/15 px-1.5 py-0.5 font-mono font-semibold text-amber-700 dark:text-amber-400">
                                                        {{ $criterion->max_points }} pts
                                                    </span>
                                                    @if ($this->canManageCourse && auth()->user()->can('assignments.manage'))
                                                        <button
                                                            type="button"
                                                            wire:click="deleteRubricCriterion({{ $criterion->id }})"
                                                            class="text-rose-500 hover:text-rose-700"
                                                            title="{{ __('Remove criterion') }}"
                                                        >×</button>
                                                    @endif
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                @endif

                                @if ($this->canManageCourse && auth()->user()->can('assignments.manage') && $rubric_assignment_id === $assignment->id)
                                    <form wire:submit="addRubricCriterion" class="mt-3 grid gap-2 border-t border-slate-200 pt-3 dark:border-slate-800 sm:grid-cols-4">
                                        <flux:input wire:model="rubric_criterion_title" size="sm" :placeholder="__('Criterion title (e.g. Methodology)')" required />
                                        <flux:input wire:model="rubric_criterion_description" size="sm" :placeholder="__('Description (optional)')" class="sm:col-span-2" />
                                        <div class="flex items-center gap-2">
                                            <flux:input wire:model="rubric_criterion_max_points" size="sm" type="number" step="0.5" min="0.5" required />
                                            <flux:button size="sm" variant="primary" type="submit">{{ __('Add') }}</flux:button>
                                        </div>
                                    </form>
                                @endif
                            </div>
                        @endif

                        {{-- Student's Rubric Score Breakdown --}}
                        @if ($mySubmission && $mySubmission->rubricScores->isNotEmpty())
                            <div class="mt-3 rounded-lg border border-emerald-200/70 bg-emerald-50/40 p-3 dark:border-emerald-900/40 dark:bg-emerald-950/20">
                                <div class="text-xs font-semibold uppercase tracking-wider text-emerald-700 dark:text-emerald-400">
                                    {{ __('Rubric Breakdown') }}
                                </div>
                                <div class="mt-2 grid gap-2 sm:grid-cols-2">
                                    @foreach ($mySubmission->rubricScores as $rubricScore)
                                        <div class="flex items-center justify-between rounded bg-white/80 px-2.5 py-1.5 text-xs dark:bg-slate-900/70">
                                            <div>
                                                <span class="font-medium text-slate-800 dark:text-slate-200">{{ $rubricScore->criterion?->title }}</span>
                                                @if ($rubricScore->comment)
                                                    <p class="text-[11px] text-slate-500">{{ $rubricScore->comment }}</p>
                                                @endif
                                            </div>
                                            <span class="font-mono font-semibold text-emerald-700 dark:text-emerald-400">
                                                {{ $rubricScore->points_awarded }} / {{ $rubricScore->criterion?->max_points }}
                                            </span>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        @if ($this->canManageCourse && auth()->user()->can('assignments.manage'))
                            <div class="mt-4 space-y-3 border-t border-zinc-200 pt-4 dark:border-zinc-700">
                                <h4 class="text-xs font-semibold uppercase tracking-wide text-zinc-500">{{ __('Submission Grading') }}</h4>

                                @forelse ($assignment->submissions as $submission)
                                    <div class="rounded-lg border border-zinc-200 p-3 dark:border-zinc-700">
                                        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                                            <div class="text-sm">
                                                <div class="font-medium text-zinc-900 dark:text-zinc-100 flex items-center gap-2">
                                                    <span>{{ $submission->student?->name }}</span>
                                                    @if ($submission->student?->studentProfile?->student_number)
                                                        <span class="font-mono text-xs text-slate-500 dark:text-slate-400 tabular-nums font-semibold">({{ $submission->student->studentProfile->student_number }})</span>
                                                    @endif
                                                </div>
                                                <div class="text-xs text-zinc-500">{{ $submission->student?->email }}</div>
                                                <div class="mt-1 text-xs text-zinc-500">
                                                    {{ __('Submitted: :date', ['date' => $submission->submission_date?->format('M d, Y h:i A')]) }}
                                                </div>
                                            </div>
                                            <div class="flex items-center gap-2">
                                                @if ($submission->file_path)
                                                    <flux:button
                                                        size="sm"
                                                        variant="primary"
                                                        icon="eye"
                                                        wire:click="openSubmissionAnnotator({{ $submission->id }})"
                                                    >
                                                        {{ __('Review & Annotate') }}
                                                        @if (count($submission->annotations ?? []) > 0)
                                                            ({{ count($submission->annotations) }})
                                                        @endif
                                                    </flux:button>
                                                    <flux:button
                                                        size="sm"
                                                        variant="ghost"
                                                        icon="arrow-down-tray"
                                                        :href="route('courses.assignments.submissions.download', ['course' => $this->course->id, 'submission' => $submission->id])"
                                                    >
                                                        {{ __('Download') }}
                                                    </flux:button>
                                                @endif
                                                @if ($submission->is_late)
                                                    <flux:badge variant="warning">{{ __('Late') }}</flux:badge>
                                                @endif
                                                @if ($submission->graded_at)
                                                    <flux:badge variant="success">{{ __('Graded') }}</flux:badge>
                                                @endif
                                            </div>
                                        </div>

                                        @if ($assignment->rubricCriteria->isNotEmpty())
                                            <div class="mt-3 space-y-2 rounded-lg border border-slate-200/80 bg-slate-50/60 p-3 dark:border-slate-800 dark:bg-slate-900/40">
                                                <div class="text-xs font-semibold text-slate-600 dark:text-slate-300">
                                                    {{ __('Score by Rubric Criterion (auto-totals into submission score)') }}
                                                </div>
                                                @foreach ($assignment->rubricCriteria as $criterion)
                                                    @php
                                                        $existingRubricScore = $submission->rubricScores->firstWhere('rubric_criterion_id', $criterion->id);
                                                    @endphp
                                                    <div class="grid gap-2 sm:grid-cols-3 items-center">
                                                        <div class="text-xs font-medium text-slate-700 dark:text-slate-200">
                                                            {{ $criterion->title }}
                                                            <span class="font-mono text-slate-400">(max {{ $criterion->max_points }})</span>
                                                        </div>
                                                        <flux:input
                                                            wire:model="submissionRubricPoints.{{ $submission->id }}.{{ $criterion->id }}"
                                                            size="sm"
                                                            type="number"
                                                            min="0"
                                                            max="{{ $criterion->max_points }}"
                                                            step="0.5"
                                                            placeholder="{{ $existingRubricScore?->points_awarded ?? '0' }}"
                                                        />
                                                        <flux:input
                                                            wire:model="submissionRubricComments.{{ $submission->id }}.{{ $criterion->id }}"
                                                            size="sm"
                                                            type="text"
                                                            placeholder="{{ $existingRubricScore?->comment ?? __('Criterion note') }}"
                                                        />
                                                    </div>
                                                @endforeach
                                            </div>
                                        @endif

                                        <div class="mt-3 grid gap-3 md:grid-cols-3">
                                            @if ($assignment->rubricCriteria->isEmpty())
                                                <flux:input
                                                    wire:model="submissionScores.{{ $submission->id }}"
                                                    :label="__('Score (out of :max)', ['max' => $assignment->max_score])"
                                                    type="number"
                                                    min="0"
                                                    max="{{ $assignment->max_score }}"
                                                    step="0.01"
                                                    placeholder="{{ $submission->score }}"
                                                />
                                            @else
                                                <div class="flex flex-col justify-center rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 dark:border-slate-800 dark:bg-slate-900">
                                                    <span class="text-[11px] uppercase tracking-wider text-slate-500">{{ __('Computed Total') }}</span>
                                                    <span class="font-mono text-lg font-bold text-slate-900 dark:text-white">
                                                        {{ $submission->score ?? '—' }} <span class="text-xs font-normal text-slate-400">/ {{ $assignment->max_score }}</span>
                                                    </span>
                                                </div>
                                            @endif

                                            <div class="md:col-span-2 space-y-1">
                                                <label class="text-sm font-medium text-zinc-700 dark:text-zinc-200">{{ __('Feedback') }}</label>
                                                <textarea
                                                    wire:model="submissionFeedbacks.{{ $submission->id }}"
                                                    rows="2"
                                                    class="w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm outline-none ring-indigo-500 focus:ring dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100"
                                                    placeholder="{{ $submission->feedback ?? __('Optional feedback') }}"
                                                ></textarea>
                                            </div>
                                        </div>

                                        <div class="mt-3 flex justify-end">
                                            <flux:button size="sm" variant="primary" wire:click="gradeAssignmentSubmission({{ $submission->id }})">
                                                {{ __('Save score & feedback') }}
                                            </flux:button>
                                        </div>
                                    </div>
                                @empty
                                    <div class="text-sm text-zinc-500">{{ __('No submissions yet for this assignment.') }}</div>
                                @endforelse
                            </div>
                        @endif
                    </div>
                @empty
                    <div class="rounded-xl border border-zinc-200 p-4 text-sm text-zinc-500 dark:border-zinc-700">
                        {{ __('No assignments published yet.') }}
                    </div>
                @endforelse
            </div>
        @else
            <div class="mt-3 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800 dark:border-amber-900/40 dark:bg-amber-950/40 dark:text-amber-200">
                {{ __('Enroll in this class to access assignments.') }}
            </div>
        @endif
    @endif

    @include('pages.courses.partials.pdf-annotator-modal')
</div>
