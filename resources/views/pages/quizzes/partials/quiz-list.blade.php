<div class="rounded-xl border border-slate-200 bg-white shadow-xs dark:border-obsidian-border dark:bg-obsidian-surface">
    <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4 dark:border-obsidian-border">
        <div>
            <h2 class="text-sm font-semibold tracking-tight text-slate-900 dark:text-slate-50">
                {{ __('Instructor Quiz List') }}
            </h2>
            <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                {{ __('Quizzes & Questions') }}
            </p>
        </div>
        <span class="tabular-nums rounded-md bg-slate-100 px-2 py-0.5 text-xs font-semibold text-slate-700 dark:bg-obsidian-card dark:text-slate-300">
            {{ $this->quizzes->count() }}
        </span>
    </div>

    <div class="divide-y divide-slate-100 dark:divide-obsidian-border">
        @forelse ($this->quizzes as $quiz)
            @php
                $isSelected = (int) $this->selected_quiz_id === (int) $quiz->id;
                $allocatedPoints = (float) $quiz->questions->sum('points');
                $maxScore = (float) $quiz->max_score;
                $progressPercent = $maxScore > 0 ? min(100, round(($allocatedPoints / $maxScore) * 100)) : 0;
            @endphp

            <div
                wire:key="quiz-rail-{{ $quiz->id }}"
                class="p-4 transition {{ $isSelected ? 'bg-amber-50/40 dark:bg-obsidian-card/80' : 'hover:bg-slate-50/70 dark:hover:bg-obsidian-card/40' }}"
            >
                <div class="flex items-start justify-between gap-3">
                    <button
                        type="button"
                        wire:click="selectQuiz({{ $quiz->id }})"
                        class="min-w-0 flex-1 text-left focus:outline-none"
                    >
                        <div class="flex items-center gap-2">
                            <span class="size-2 shrink-0 rounded-full {{ $isSelected ? 'bg-amber-500' : 'bg-slate-300 dark:bg-slate-600' }}"></span>
                            <h3 class="truncate text-sm font-semibold text-slate-900 dark:text-slate-100">
                                {{ $quiz->title }}
                            </h3>
                        </div>

                        <div class="mt-1.5 flex flex-wrap items-center gap-x-3 gap-y-1 pl-4 text-xs text-slate-500 dark:text-slate-400">
                            <span class="tabular-nums">{{ __(':count questions', ['count' => $quiz->questions_count]) }}</span>
                            <span>·</span>
                            <span class="tabular-nums">{{ __(':count responses', ['count' => $quiz->responses_count]) }}</span>
                            @if ($quiz->time_limit_minutes)
                                <span>·</span>
                                <span class="tabular-nums">{{ __(':min min', ['min' => $quiz->time_limit_minutes]) }}</span>
                            @endif
                        </div>
                    </button>

                    <button
                        type="button"
                        wire:click="openGradingPanel({{ $quiz->id }})"
                        class="shrink-0 rounded-md border border-slate-200 bg-white px-2.5 py-1 text-xs font-medium text-slate-700 transition hover:border-slate-300 hover:bg-slate-50 dark:border-slate-700 dark:bg-obsidian-surface dark:text-slate-200 dark:hover:bg-obsidian-card"
                    >
                        {{ __('Open') }}
                    </button>
                </div>

                {{-- Allocated Points Progress Bar --}}
                <div class="mt-3 pl-4">
                    <div class="flex items-center justify-between text-[11px] font-medium">
                        <span class="text-slate-500 dark:text-slate-400">{{ __('Allocated Points') }}</span>
                        <span class="tabular-nums text-slate-700 dark:text-slate-300">
                            {{ rtrim(rtrim(number_format($allocatedPoints, 2), '0'), '.') }} / {{ rtrim(rtrim(number_format($maxScore, 2), '0'), '.') }} {{ __('pts') }}
                        </span>
                    </div>
                    <div class="mt-1.5 h-1.5 w-full overflow-hidden rounded-full bg-slate-200/80 dark:bg-slate-800">
                        <div
                            class="h-full rounded-full transition-all duration-300 {{ $allocatedPoints > $maxScore ? 'bg-rose-500' : ($progressPercent >= 100 ? 'bg-emerald-500' : 'bg-amber-500') }}"
                            style="width: {{ $progressPercent }}%"
                        ></div>
                    </div>
                </div>

                {{-- Expanded Question Cards for Selected Quiz --}}
                @if ($isSelected)
                    <div class="mt-4 space-y-2 border-t border-slate-200/80 pt-3 pl-4 dark:border-obsidian-border">
                        @forelse ($quiz->questions as $question)
                            @php
                                $isQuestionSelected = (int) $this->selected_question_id === (int) $question->id;
                                $typeLabel = $question->question_type === 'theory'
                                    ? __('Theory')
                                    : ($question->allows_multiple ? __('Multi') : __('MCQ'));
                            @endphp

                            <button
                                type="button"
                                wire:key="rail-question-{{ $question->id }}"
                                wire:click="selectQuestion({{ $question->id }})"
                                class="flex w-full items-start justify-between gap-2.5 rounded-lg border px-3 py-2 text-left transition {{ $isQuestionSelected ? 'border-slate-900 bg-white shadow-xs dark:border-amber-500/70 dark:bg-obsidian-surface' : 'border-slate-200/80 bg-white/70 hover:border-slate-300 dark:border-slate-800 dark:bg-obsidian-surface/60 dark:hover:border-slate-700' }}"
                            >
                                <div class="min-w-0 flex-1">
                                    <div class="flex items-center gap-2">
                                        <span class="font-mono-code text-[11px] font-semibold text-slate-400 dark:text-slate-500">
                                            Q{{ $loop->iteration }}
                                        </span>
                                        <span class="rounded bg-slate-100 px-1.5 py-0.5 text-[10px] font-semibold uppercase tracking-wider text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                                            {{ $typeLabel }}
                                        </span>
                                    </div>
                                    <p class="mt-1 line-clamp-2 text-xs font-medium text-slate-700 dark:text-slate-200">
                                        {{ $question->prompt }}
                                    </p>
                                </div>
                                <span class="tabular-nums shrink-0 text-[11px] font-semibold text-amber-700 dark:text-amber-400">
                                    {{ rtrim(rtrim(number_format((float) $question->points, 2), '0'), '.') }} {{ __('pts') }}
                                </span>
                            </button>
                        @empty
                            <p class="py-2 text-xs text-slate-500 dark:text-slate-400">
                                {{ __('No questions added yet.') }}
                            </p>
                        @endforelse

                        <button
                            type="button"
                            wire:click="$set('selected_question_id', null)"
                            class="mt-1 inline-flex w-full items-center justify-center gap-1.5 rounded-lg border border-dashed border-slate-300 bg-white/60 px-3 py-2 text-xs font-medium text-slate-700 transition hover:border-amber-500 hover:text-amber-700 dark:border-slate-700 dark:bg-obsidian-surface/40 dark:text-slate-300 dark:hover:border-amber-500 dark:hover:text-amber-400"
                        >
                            <flux:icon.plus class="size-3.5" />
                            <span>{{ __('Add Question') }}</span>
                        </button>
                    </div>
                @endif
            </div>
        @empty
            <div class="p-8 text-center">
                <flux:icon.document-text class="mx-auto size-8 text-slate-300 dark:text-slate-600" />
                <p class="mt-2 text-sm font-medium text-slate-700 dark:text-slate-300">
                    {{ __('No quizzes created for this course yet.') }}
                </p>
                <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                    {{ __('Click "Create New Quiz" above to author your first assessment.') }}
                </p>
            </div>
        @endforelse
    </div>
</div>
