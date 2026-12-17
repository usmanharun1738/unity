<div class="rounded-xl border border-slate-200 bg-white shadow-xs dark:border-obsidian-border dark:bg-obsidian-surface">
    <div class="flex flex-col gap-3 border-b border-slate-200 px-6 py-4 sm:flex-row sm:items-center sm:justify-between dark:border-obsidian-border">
        <div>
            <h2 class="text-base font-semibold tracking-tight text-slate-900 dark:text-slate-50">
                {{ __('Response Grading Panel') }}
            </h2>
            @if ($this->selectedQuiz)
                <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                    {{ __('Quiz: :title (Max :max)', ['title' => $this->selectedQuiz->title, 'max' => $this->selectedQuiz->max_score]) }}
                </p>
            @endif
        </div>

        @if ($this->quizzes->isNotEmpty())
            <div class="flex flex-wrap items-center gap-1.5">
                @foreach ($this->quizzes as $quizOption)
                    <button
                        type="button"
                        wire:click="openGradingPanel({{ $quizOption->id }})"
                        class="rounded-md px-2.5 py-1 text-xs font-medium transition {{ (int) $this->selected_quiz_id === (int) $quizOption->id ? 'bg-slate-900 text-white dark:bg-amber-600 dark:text-slate-950' : 'border border-slate-200 bg-slate-50 text-slate-600 hover:bg-slate-100 dark:border-slate-700 dark:bg-obsidian-card dark:text-slate-300' }}"
                    >
                        {{ $quizOption->title }}
                        <span class="tabular-nums ml-1 opacity-75">({{ $quizOption->responses_count }})</span>
                    </button>
                @endforeach
            </div>
        @endif
    </div>

    <div class="p-6">
        @if ($this->selectedQuiz)
            @php
                $theoryQuestions = $this->selectedQuizQuestions->where('question_type', 'theory')->values();
            @endphp

            <div class="space-y-4">
                @forelse ($this->selectedQuizResponses as $response)
                    @php
                        $responseData = is_array($response->response_data) ? $response->response_data : [];
                        $responseAnswers = is_array($responseData['answers'] ?? null) ? $responseData['answers'] : [];
                        $gradingStatus = $responseData['grading_status'] ?? ($response->score !== null ? 'graded' : 'in_progress');
                        $studentName = $response->student?->name ?? __('Unknown');
                        $initials = collect(explode(' ', $studentName))->filter()->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('');
                    @endphp

                    <div wire:key="grading-response-{{ $response->id }}" class="rounded-xl border border-slate-200 bg-slate-50/40 p-5 dark:border-obsidian-border dark:bg-obsidian-card/40">
                        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                            <div class="flex items-center gap-3">
                                <div class="flex size-10 shrink-0 items-center justify-center rounded-full bg-slate-900 text-xs font-semibold text-white dark:bg-amber-500/20 dark:text-amber-300">
                                    {{ $initials ?: 'ST' }}
                                </div>
                                <div>
                                    <div class="text-sm font-semibold text-slate-900 dark:text-slate-100">
                                        {{ $studentName }}
                                    </div>
                                    <div class="text-xs text-slate-500 dark:text-slate-400">
                                        {{ $response->submitted_at ? __('Submitted :date', ['date' => $response->submitted_at->format('M d, Y H:i')]) : __('In Progress') }}
                                    </div>
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center gap-3">
                                @if ($gradingStatus === 'pending_manual')
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-100 px-2.5 py-1 text-xs font-semibold text-amber-800 dark:bg-amber-950/60 dark:text-amber-300">
                                        <span class="size-1.5 rounded-full bg-amber-500"></span>
                                        {{ __('Pending Manual Grading') }}
                                    </span>
                                @elseif ($gradingStatus === 'graded')
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-semibold text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300">
                                        <span class="size-1.5 rounded-full bg-emerald-500"></span>
                                        {{ __('Graded') }}
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-slate-200 px-2.5 py-1 text-xs font-semibold text-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                        {{ __('Status: :status', ['status' => $gradingStatus]) }}
                                    </span>
                                @endif

                                <div class="flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-3 py-1.5 dark:border-slate-700 dark:bg-obsidian-surface">
                                    <label class="text-xs font-medium text-slate-500 dark:text-slate-400">{{ __('Overall') }}</label>
                                    <input
                                        wire:model="quizResponseScores.{{ $response->id }}"
                                        type="number"
                                        min="0"
                                        max="{{ $this->selectedQuiz->max_score }}"
                                        step="0.01"
                                        class="tabular-nums w-20 rounded border border-slate-300 bg-white px-2 py-1 text-xs font-semibold text-slate-900 outline-none focus:border-amber-500 dark:border-slate-700 dark:bg-obsidian dark:text-slate-100"
                                        placeholder="{{ $response->score ?? '0' }}"
                                    />
                                    <span class="tabular-nums text-xs text-slate-400">/ {{ $this->selectedQuiz->max_score }}</span>
                                    <button
                                        type="button"
                                        wire:click="gradeQuizResponse({{ $response->id }})"
                                        class="ml-1 rounded-md bg-slate-900 px-2.5 py-1 text-xs font-medium text-white transition hover:bg-slate-800 dark:bg-amber-600 dark:text-slate-950 dark:hover:bg-amber-500"
                                    >
                                        {{ __('Save Overall') }}
                                    </button>
                                </div>
                            </div>
                        </div>

                        @if ($theoryQuestions->isNotEmpty())
                            <div class="mt-4 space-y-3 border-t border-slate-200 pt-4 dark:border-obsidian-border">
                                <div class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                    {{ __('Theory & Essay Rubric Grading') }}
                                </div>

                                @foreach ($theoryQuestions as $question)
                                    @php
                                        $entry = $responseAnswers[(string) $question->id] ?? null;
                                    @endphp
                                    <div class="rounded-lg border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-obsidian-surface">
                                        <div class="flex items-start justify-between gap-3">
                                            <div class="text-sm font-medium text-slate-900 dark:text-slate-100">
                                                {{ $question->prompt }}
                                            </div>
                                            <span class="tabular-nums shrink-0 rounded bg-slate-100 px-2 py-0.5 text-xs font-semibold text-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                                {{ $question->points }} {{ __('pts') }}
                                            </span>
                                        </div>

                                        @if ($question->rubric_text)
                                            <div class="mt-2 rounded-md border border-amber-200/70 bg-amber-50/50 px-3 py-2 text-xs text-amber-900 dark:border-amber-900/40 dark:bg-amber-950/20 dark:text-amber-200">
                                                <span class="font-semibold">{{ __('Rubric:') }}</span> {{ $question->rubric_text }}
                                            </div>
                                        @endif

                                        <div class="mt-3 rounded-lg border border-slate-200/80 bg-parchment p-3 text-sm leading-relaxed text-slate-800 dark:border-slate-800 dark:bg-obsidian dark:text-slate-200">
                                            {{ $entry['answer_text'] ?? __('No answer submitted.') }}
                                        </div>

                                        <div class="mt-3 grid gap-3 sm:grid-cols-3">
                                            <div>
                                                <flux:input
                                                    wire:model="theoryQuestionScores.{{ $response->id }}.{{ $question->id }}"
                                                    :label="__('Awarded Points')"
                                                    type="number"
                                                    step="0.25"
                                                    min="0"
                                                    max="{{ $question->points }}"
                                                    placeholder="{{ $entry['awarded_points'] ?? '0' }}"
                                                />
                                            </div>
                                            <div class="sm:col-span-2">
                                                <label class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                                    {{ __('Feedback (optional)') }}
                                                </label>
                                                <textarea
                                                    wire:model="theoryQuestionFeedbacks.{{ $response->id }}.{{ $question->id }}"
                                                    rows="2"
                                                    placeholder="{{ __('Constructive feedback for the student...') }}"
                                                    class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 outline-none focus:border-amber-500 focus:ring-2 focus:ring-amber-500/30 dark:border-slate-700 dark:bg-obsidian dark:text-slate-100"
                                                ></textarea>
                                            </div>
                                        </div>

                                        <div class="mt-3 flex justify-end">
                                            <button
                                                type="button"
                                                wire:click="gradeTheoryResponse({{ $response->id }}, {{ $question->id }})"
                                                class="inline-flex items-center gap-1.5 rounded-lg bg-slate-900 px-3.5 py-1.5 text-xs font-medium text-white transition hover:bg-slate-800 dark:bg-amber-600 dark:text-slate-950 dark:hover:bg-amber-500"
                                            >
                                                <flux:icon.check class="size-3.5" />
                                                <span>{{ __('Save Theory Grade') }}</span>
                                            </button>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @empty
                    <div class="rounded-xl border border-dashed border-slate-300 p-10 text-center dark:border-obsidian-border">
                        <flux:icon.inbox class="mx-auto size-8 text-slate-300 dark:text-slate-600" />
                        <p class="mt-2 text-sm font-medium text-slate-700 dark:text-slate-300">
                            {{ __('No responses yet for the selected quiz.') }}
                        </p>
                    </div>
                @endforelse
            </div>
        @else
            <p class="text-sm text-slate-500 dark:text-slate-400">
                {{ __('Select a quiz from the instructor list to open grading.') }}
            </p>
        @endif
    </div>
</div>
