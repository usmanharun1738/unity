<div class="space-y-6">
    <div class="sr-only">{{ __('Student Quiz View') }}</div>

    @forelse ($this->quizzes as $quiz)
        @php
            $myResponse = $this->myResponsesByQuiz->get($quiz->id);
            $myResponseData = is_array($myResponse?->response_data) ? $myResponse->response_data : [];
            $allQuestions = $quiz->questions->values();
            $questionCount = $allQuestions->count();
            $hasActiveAttempt = $myResponse && ! $myResponse->submitted_at;
            $hasSubmittedAttempt = (bool) $myResponse?->submitted_at;
            $isExpired = $hasActiveAttempt && $myResponse->expires_at && $myResponse->expires_at->isPast();
            $remainingSeconds = $hasActiveAttempt && $myResponse?->expires_at ? max(0, now()->diffInSeconds($myResponse->expires_at)) : null;
        @endphp

        @if ($hasActiveAttempt && ! $isExpired && $allQuestions->isNotEmpty())
            @php
                $questionMeta = $allQuestions->map(function ($q) use ($quiz) {
                    return [
                        'id' => $q->id,
                        'type' => $q->question_type,
                        'allowsMultiple' => (bool) $q->allows_multiple,
                        'prompt' => $q->prompt,
                        'points' => (float) $q->points,
                    ];
                })->values();
            @endphp

            {{-- Full Take Quiz Runner --}}
            <div
                wire:key="quiz-runner-{{ $quiz->id }}"
                x-data="{
                    currentIndex: 0,
                    total: {{ $questionCount }},
                    questions: @js($questionMeta),
                    answers: $wire.entangle('attemptAnswers'),
                    flagged: $wire.entangle('flaggedQuestions'),
                    quizId: {{ $quiz->id }},
                    isAnswered(question) {
                        const quizAnswers = this.answers?.[this.quizId] ?? {};
                        const val = quizAnswers[question.id];
                        if (question.type === 'theory') {
                            return typeof val === 'string' && val.trim().length > 0;
                        }
                        if (question.allowsMultiple) {
                            return val && typeof val === 'object' && Object.values(val).some(Boolean);
                        }
                        return val !== null && val !== undefined && val !== '';
                    },
                    answeredCount() {
                        return this.questions.filter((q) => this.isAnswered(q)).length;
                    },
                    flaggedCount() {
                        return this.questions.filter((q) => Boolean(this.flagged?.[q.id])).length;
                    },
                    isFlagged(questionId) {
                        return Boolean(this.flagged?.[questionId]);
                    },
                    progressPercent() {
                        if (this.total === 0) return 0;
                        return Math.round(((this.currentIndex + 1) / this.total) * 100);
                    },
                }"
                class="space-y-6"
            >
                {{-- Breadcrumb & Quiz Title --}}
                <div>
                    <nav aria-label="{{ __('Breadcrumb') }}" class="flex items-center gap-2 text-xs font-medium text-slate-500 dark:text-slate-400">
                        <a href="{{ route('dashboard') }}" wire:navigate class="transition hover:text-slate-900 dark:hover:text-slate-200">{{ __('Dashboard') }}</a>
                        <flux:icon.chevron-right class="size-3.5 text-slate-400" />
                        <a href="{{ route('quizzes.index', ['course' => $this->selectedCourse->id]) }}" wire:navigate class="transition hover:text-slate-900 dark:hover:text-slate-200">{{ __('Quizzes & Exams') }}</a>
                        <flux:icon.chevron-right class="size-3.5 text-slate-400" />
                        <span class="text-slate-900 dark:text-slate-100">{{ __('Take Quiz') }}</span>
                    </nav>
                    <div class="mt-2 flex flex-col gap-1 sm:flex-row sm:items-baseline sm:justify-between">
                        <div>
                            <h1 class="text-2xl font-semibold tracking-tight text-slate-900 dark:text-slate-50">
                                {{ $quiz->title }}
                            </h1>
                            <p class="mt-0.5 text-sm text-slate-500 dark:text-slate-400">
                                {{ $this->selectedCourse->code }} · {{ $this->selectedCourse->title }}
                            </p>
                        </div>
                    </div>
                </div>

                {{-- Top Horizontal Metadata Strip --}}
                <div class="grid gap-3 rounded-xl border border-slate-200 bg-white p-4 shadow-xs sm:grid-cols-2 lg:grid-cols-4 dark:border-obsidian-border dark:bg-obsidian-surface">
                    {{-- Course --}}
                    <div class="flex items-center gap-3 border-b border-slate-100 pb-3 sm:border-b-0 sm:border-r sm:pb-0 sm:pr-4 dark:border-obsidian-border">
                        <div class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-slate-700 dark:bg-obsidian-card dark:text-slate-300">
                            <flux:icon.book-open class="size-4" />
                        </div>
                        <div class="min-w-0">
                            <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">{{ __('Course') }}</div>
                            <div class="truncate text-sm font-semibold text-slate-900 dark:text-slate-100">{{ $this->selectedCourse->code }}</div>
                        </div>
                    </div>

                    {{-- Progress --}}
                    <div class="flex flex-col justify-center border-b border-slate-100 pb-3 sm:border-b-0 lg:border-r sm:pb-0 lg:pr-4 dark:border-obsidian-border">
                        <div class="flex items-center justify-between text-xs">
                            <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">{{ __('Progress') }}</span>
                            <span class="tabular-nums font-semibold text-slate-800 dark:text-slate-200">
                                {{ __('Question') }} <span x-text="currentIndex + 1"></span> {{ __('of') }} {{ $questionCount }}
                            </span>
                        </div>
                        <div class="mt-2 h-1.5 w-full overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800">
                            <div class="h-full rounded-full bg-amber-500 transition-all duration-300" :style="`width: ${progressPercent()}%`"></div>
                        </div>
                    </div>

                    {{-- Score --}}
                    <div class="flex items-center gap-3 border-b border-slate-100 pb-3 sm:border-b-0 sm:border-r sm:pb-0 sm:pr-4 dark:border-obsidian-border">
                        <div class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-amber-50 text-amber-700 dark:bg-amber-950/40 dark:text-amber-300">
                            <flux:icon.star class="size-4" />
                        </div>
                        <div>
                            <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">{{ __('Score') }}</div>
                            <div class="tabular-nums text-sm font-semibold text-slate-900 dark:text-slate-100">
                                {{ $quiz->max_score }} {{ __('Max') }} · {{ $questionCount }} {{ Str::plural(__('Q'), $questionCount) }}
                            </div>
                        </div>
                    </div>

                    {{-- Time Remaining --}}
                    <div class="flex items-center justify-between sm:pl-1">
                        @if ($myResponse->expires_at)
                            <div
                                class="flex w-full items-center justify-between gap-2 rounded-lg border border-amber-200 bg-amber-50/70 px-3 py-2 dark:border-amber-900/50 dark:bg-amber-950/30"
                                x-data="{
                                    remaining: {{ $remainingSeconds ?? 0 }},
                                    display: '',
                                    format(value) {
                                        const hours = Math.floor(value / 3600);
                                        const minutes = Math.floor((value % 3600) / 60);
                                        const seconds = value % 60;
                                        return [hours, minutes, seconds].map((part) => String(part).padStart(2, '0')).join(':');
                                    },
                                    tick() {
                                        this.display = this.format(this.remaining);
                                        if (this.remaining > 0) {
                                            setTimeout(() => {
                                                this.remaining = Math.max(0, this.remaining - 1);
                                                this.tick();
                                            }, 1000);
                                        }
                                    },
                                }"
                                x-init="tick()"
                            >
                                <div class="flex items-center gap-2">
                                    <flux:icon.clock class="size-4 text-amber-600 dark:text-amber-400" />
                                    <span class="text-[11px] font-semibold uppercase tracking-wider text-amber-800 dark:text-amber-300">{{ __('Time Remaining') }}</span>
                                </div>
                                <span class="font-mono-code tabular-nums text-sm font-bold text-amber-900 dark:text-amber-200" x-text="display"></span>
                            </div>
                        @else
                            <div class="flex w-full items-center justify-between gap-2 rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 dark:border-slate-800 dark:bg-obsidian-card">
                                <div class="flex items-center gap-2">
                                    <flux:icon.clock class="size-4 text-slate-500" />
                                    <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">{{ __('Time Limit') }}</span>
                                </div>
                                <span class="text-xs font-semibold text-slate-700 dark:text-slate-200">{{ __('Untimed') }}</span>
                            </div>
                        @endif
                    </div>
                </div>

                {{-- 2-Column Quiz Runner Form --}}
                <form wire:submit.prevent="submitQuizAttempt({{ $quiz->id }})" class="grid gap-6 lg:grid-cols-4 lg:items-start">
                    {{-- Left 1/4: Assessment Navigator --}}
                    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs lg:sticky lg:top-6 dark:border-obsidian-border dark:bg-obsidian-surface">
                        <h2 class="text-sm font-semibold tracking-tight text-slate-900 dark:text-slate-50">
                            {{ __('Assessment Navigator') }}
                        </h2>

                        {{-- Status Count Pills --}}
                        <div class="mt-4 grid grid-cols-2 gap-2 text-xs">
                            <div class="rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-2 dark:border-slate-800 dark:bg-obsidian-card">
                                <div class="text-[10px] font-semibold uppercase tracking-wider text-slate-400">{{ __('Total') }}</div>
                                <div class="tabular-nums mt-0.5 text-sm font-bold text-slate-900 dark:text-slate-100">{{ $questionCount }}</div>
                            </div>
                            <div class="rounded-lg border border-emerald-200/80 bg-emerald-50/60 px-2.5 py-2 dark:border-emerald-900/40 dark:bg-emerald-950/20">
                                <div class="text-[10px] font-semibold uppercase tracking-wider text-emerald-700 dark:text-emerald-400">{{ __('Answered') }}</div>
                                <div class="tabular-nums mt-0.5 text-sm font-bold text-emerald-800 dark:text-emerald-300" x-text="answeredCount()"></div>
                            </div>
                            <div class="rounded-lg border border-slate-200 bg-white px-2.5 py-2 dark:border-slate-800 dark:bg-obsidian">
                                <div class="text-[10px] font-semibold uppercase tracking-wider text-slate-400">{{ __('Unanswered') }}</div>
                                <div class="tabular-nums mt-0.5 text-sm font-bold text-slate-700 dark:text-slate-300" x-text="total - answeredCount()"></div>
                            </div>
                            <div class="rounded-lg border border-amber-200/80 bg-amber-50/60 px-2.5 py-2 dark:border-amber-900/40 dark:bg-amber-950/20">
                                <div class="text-[10px] font-semibold uppercase tracking-wider text-amber-700 dark:text-amber-400">{{ __('Flagged') }}</div>
                                <div class="tabular-nums mt-0.5 text-sm font-bold text-amber-800 dark:text-amber-300" x-text="flaggedCount()"></div>
                            </div>
                        </div>

                        {{-- Numbered Question Grid --}}
                        <div class="mt-4 grid grid-cols-5 gap-2">
                            @foreach ($allQuestions as $qIndex => $qItem)
                                <button
                                    type="button"
                                    @click="currentIndex = {{ $qIndex }}"
                                    :class="{
                                        'ring-2 ring-slate-900 border-slate-900 dark:ring-amber-500 dark:border-amber-500': currentIndex === {{ $qIndex }},
                                        'bg-emerald-50 border-emerald-300 text-emerald-800 dark:bg-emerald-950/30 dark:border-emerald-800 dark:text-emerald-300': currentIndex !== {{ $qIndex }} && isAnswered(questions[{{ $qIndex }}]),
                                        'bg-white border-slate-200 text-slate-700 hover:bg-slate-50 dark:bg-obsidian-card dark:border-slate-700 dark:text-slate-300': currentIndex !== {{ $qIndex }} && !isAnswered(questions[{{ $qIndex }}])
                                    }"
                                    class="relative flex h-10 items-center justify-center rounded-lg border text-xs font-semibold transition"
                                >
                                    <span class="tabular-nums">{{ $qIndex + 1 }}</span>
                                    <span
                                        x-show="isFlagged({{ $qItem->id }})"
                                        class="absolute -right-1 -top-1 size-2.5 rounded-full border border-white bg-amber-500 dark:border-obsidian-surface"
                                    ></span>
                                </button>
                            @endforeach
                        </div>

                        {{-- Flag for Review Toggle for Current Question --}}
                        <div class="mt-4 border-t border-slate-100 pt-4 dark:border-obsidian-border">
                            @foreach ($allQuestions as $qIndex => $qItem)
                                <button
                                    type="button"
                                    x-show="currentIndex === {{ $qIndex }}"
                                    wire:click="toggleFlagQuestion({{ $qItem->id }})"
                                    class="flex w-full items-center justify-center gap-2 rounded-lg border px-3 py-2 text-xs font-medium transition {{ ($flaggedQuestions[$qItem->id] ?? false) ? 'border-amber-400 bg-amber-50 text-amber-800 dark:border-amber-600 dark:bg-amber-950/40 dark:text-amber-300' : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-obsidian-card dark:text-slate-200' }}"
                                >
                                    <flux:icon.flag class="size-3.5" />
                                    <span>{{ ($flaggedQuestions[$qItem->id] ?? false) ? __('Flagged for Review') : __('Flag for Review') }}</span>
                                </button>
                            @endforeach
                        </div>

                        {{-- Submit Quiz Button --}}
                        <div class="mt-4 space-y-2">
                            <button
                                type="submit"
                                class="flex w-full items-center justify-center gap-2 rounded-lg bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white shadow-xs transition hover:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-amber-500/70 dark:bg-amber-600 dark:text-slate-950 dark:hover:bg-amber-500"
                            >
                                <flux:icon.paper-airplane class="size-4" />
                                <span>{{ __('Submit Quiz') }}</span>
                            </button>
                            <p class="text-center text-[11px] text-slate-500 dark:text-slate-400">
                                <span class="tabular-nums font-semibold" x-text="total - answeredCount()"></span>
                                {{ __('remaining unanswered') }}
                            </p>
                        </div>
                    </div>

                    {{-- Right 3/4: Active Question Card --}}
                    <div class="space-y-4 lg:col-span-3">
                        @foreach ($allQuestions as $qIndex => $question)
                            @php
                                $typeBadge = $question->question_type === 'theory'
                                    ? __('Theory / Essay')
                                    : ($question->allows_multiple ? __('Multi-Select') : __('Multiple Choice'));
                            @endphp

                            <div
                                wire:key="quiz-{{ $quiz->id }}-question-{{ $question->id }}"
                                x-show="currentIndex === {{ $qIndex }}"
                                class="rounded-xl border border-slate-200 bg-white shadow-xs dark:border-obsidian-border dark:bg-obsidian-surface"
                            >
                                {{-- Question Header --}}
                                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 px-6 py-4 dark:border-obsidian-border">
                                    <div class="flex flex-wrap items-center gap-2 text-xs font-medium text-slate-500 dark:text-slate-400">
                                        <span class="font-semibold text-slate-900 dark:text-slate-100">
                                            {{ __('Question :num of :total', ['num' => $qIndex + 1, 'total' => $questionCount]) }}
                                        </span>
                                        <span>·</span>
                                        <span class="tabular-nums font-semibold text-amber-700 dark:text-amber-400">
                                            {{ rtrim(rtrim(number_format((float) $question->points, 2), '0'), '.') }} {{ __('pts') }}
                                        </span>
                                        <span>·</span>
                                        <span class="rounded-md bg-slate-100 px-2 py-0.5 text-[11px] font-semibold text-slate-700 dark:bg-obsidian-card dark:text-slate-300">
                                            {{ $typeBadge }}
                                        </span>
                                    </div>

                                    <button
                                        type="button"
                                        wire:click="toggleFlagQuestion({{ $question->id }})"
                                        class="inline-flex items-center gap-1.5 rounded-md border px-2.5 py-1 text-xs font-medium transition {{ ($flaggedQuestions[$question->id] ?? false) ? 'border-amber-400 bg-amber-50 text-amber-800 dark:border-amber-600 dark:bg-amber-950/40 dark:text-amber-300' : 'border-slate-200 text-slate-600 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-obsidian-card' }}"
                                    >
                                        <flux:icon.bookmark class="size-3.5" />
                                        <span>{{ ($flaggedQuestions[$question->id] ?? false) ? __('Bookmarked') : __('Bookmark / Flag for Review') }}</span>
                                    </button>
                                </div>

                                {{-- Question Prompt & Options --}}
                                <div class="p-6">
                                    <div class="text-base font-medium leading-relaxed text-slate-900 dark:text-slate-100">
                                        {{ $question->prompt }}
                                    </div>

                                    @if ($question->question_type === 'theory')
                                        <div class="mt-5">
                                            <textarea
                                                wire:model="attemptAnswers.{{ $quiz->id }}.{{ $question->id }}"
                                                rows="6"
                                                placeholder="{{ __('Type your answer...') }}"
                                                class="w-full rounded-xl border border-slate-300 bg-parchment px-4 py-3 text-sm leading-relaxed text-slate-900 placeholder-slate-400 outline-none transition focus:border-amber-500 focus:ring-2 focus:ring-amber-500/30 dark:border-slate-700 dark:bg-obsidian dark:text-slate-100"
                                            ></textarea>
                                        </div>
                                    @else
                                        <div class="mt-5 space-y-3">
                                            @foreach ($question->options as $optionIndex => $optionText)
                                                <label
                                                    wire:key="quiz-{{ $quiz->id }}-question-{{ $question->id }}-option-{{ $optionIndex }}"
                                                    class="flex cursor-pointer items-center gap-3.5 rounded-xl border border-slate-200 bg-white px-4 py-3.5 text-sm text-slate-800 transition hover:border-slate-300 hover:bg-slate-50/70 has-checked:border-slate-900 has-checked:bg-slate-50 has-checked:ring-1 has-checked:ring-slate-900/15 dark:border-slate-800 dark:bg-obsidian dark:text-slate-200 dark:hover:border-slate-700 dark:has-checked:border-amber-500 dark:has-checked:bg-amber-950/20 dark:has-checked:ring-amber-500/20"
                                                >
                                                    @if ($question->allows_multiple)
                                                        <input
                                                            type="checkbox"
                                                            wire:model="attemptAnswers.{{ $quiz->id }}.{{ $question->id }}.{{ $optionIndex }}"
                                                            class="size-4 rounded border-slate-300 text-slate-900 focus:ring-amber-500 dark:border-slate-600 dark:bg-obsidian-surface dark:text-amber-500"
                                                        />
                                                    @else
                                                        <input
                                                            type="radio"
                                                            wire:model="attemptAnswers.{{ $quiz->id }}.{{ $question->id }}"
                                                            value="{{ $optionIndex }}"
                                                            class="size-4 border-slate-300 text-slate-900 focus:ring-amber-500 dark:border-slate-600 dark:bg-obsidian-surface dark:text-amber-500"
                                                        />
                                                    @endif
                                                    <span class="font-mono-code text-xs font-semibold text-slate-400 dark:text-slate-500">
                                                        {{ chr(65 + $optionIndex) }}.
                                                    </span>
                                                    <span class="flex-1 font-medium">{{ $optionText }}</span>
                                                </label>
                                            @endforeach
                                        </div>
                                    @endif

                                    @error("attemptAnswers.{$quiz->id}.{$question->id}")
                                        <p class="mt-3 text-xs font-medium text-rose-600 dark:text-rose-400">{{ $message }}</p>
                                    @enderror
                                </div>

                                {{-- Previous / Next Controls --}}
                                <div class="flex items-center justify-between border-t border-slate-100 px-6 py-4 dark:border-obsidian-border">
                                    <button
                                        type="button"
                                        @click="currentIndex = Math.max(0, currentIndex - 1)"
                                        :disabled="currentIndex === 0"
                                        class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-40 dark:border-slate-700 dark:bg-obsidian-card dark:text-slate-200"
                                    >
                                        <flux:icon.arrow-left class="size-3.5" />
                                        <span>{{ __('Previous') }}</span>
                                    </button>

                                    <button
                                        type="button"
                                        x-show="currentIndex < total - 1"
                                        @click="currentIndex = Math.min(total - 1, currentIndex + 1)"
                                        class="inline-flex items-center gap-1.5 rounded-lg bg-slate-900 px-4 py-2 text-xs font-semibold text-white transition hover:bg-slate-800 dark:bg-amber-600 dark:text-slate-950 dark:hover:bg-amber-500"
                                    >
                                        <span>{{ __('Next Question') }}</span>
                                        <flux:icon.arrow-right class="size-3.5" />
                                    </button>

                                    <button
                                        type="submit"
                                        x-show="currentIndex === total - 1"
                                        class="inline-flex items-center gap-1.5 rounded-lg bg-slate-900 px-4 py-2 text-xs font-semibold text-white transition hover:bg-slate-800 dark:bg-amber-600 dark:text-slate-950 dark:hover:bg-amber-500"
                                    >
                                        <flux:icon.check class="size-3.5" />
                                        <span>{{ __('Finish & Submit') }}</span>
                                    </button>
                                </div>

                                {{-- Next Question Preview Bar & Auto-save Footer --}}
                                <div class="border-t border-slate-200 bg-slate-50/70 px-6 py-3 dark:border-obsidian-border dark:bg-obsidian/60">
                                    @if ($qIndex + 1 < $questionCount)
                                        <div class="flex items-center justify-between gap-4 text-xs">
                                            <div class="flex min-w-0 items-center gap-2 text-slate-600 dark:text-slate-400">
                                                <span class="shrink-0 font-semibold text-slate-800 dark:text-slate-200">
                                                    {{ __('Next Question:') }}
                                                </span>
                                                <span class="truncate">{{ $allQuestions[$qIndex + 1]->prompt }}</span>
                                            </div>
                                            <button
                                                type="button"
                                                @click="currentIndex = {{ $qIndex + 1 }}"
                                                class="shrink-0 font-semibold text-amber-700 hover:text-amber-800 dark:text-amber-400"
                                            >
                                                {{ __('Jump') }} →
                                            </button>
                                        </div>
                                    @else
                                        <div class="text-xs font-medium text-slate-500 dark:text-slate-400">
                                            {{ __('Final question reached. Review flagged items or submit your assessment.') }}
                                        </div>
                                    @endif

                                    <div class="mt-2 flex items-center gap-2 text-[11px] text-slate-400 dark:text-slate-500">
                                        <span class="size-1.5 rounded-full bg-emerald-500"></span>
                                        <span>{{ __('Status: In Progress · Auto-saving answers...') }}</span>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </form>
            </div>
        @else
            {{-- Quiz Overview Card (Not Started, Submitted, or Expired) --}}
            <div wire:key="quiz-card-{{ $quiz->id }}" class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs dark:border-obsidian-border dark:bg-obsidian-surface">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                    <div>
                        <h3 class="text-base font-semibold text-slate-900 dark:text-slate-100">{{ $quiz->title }}</h3>
                        <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                            {{ $quiz->description ?: __('No description provided.') }}
                        </p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2 text-xs">
                        <span class="tabular-nums rounded-md border border-slate-200 bg-slate-50 px-2.5 py-1 font-medium text-slate-700 dark:border-slate-700 dark:bg-obsidian-card dark:text-slate-300">
                            {{ __('Max: :max · :count questions', ['max' => $quiz->max_score, 'count' => $allQuestions->count()]) }}
                        </span>
                        @if ($quiz->time_limit_minutes)
                            <span class="tabular-nums rounded-md border border-amber-200 bg-amber-50 px-2.5 py-1 font-medium text-amber-800 dark:border-amber-900/50 dark:bg-amber-950/30 dark:text-amber-300">
                                {{ __(':minutes min', ['minutes' => $quiz->time_limit_minutes]) }}
                            </span>
                        @endif
                    </div>
                </div>

                @if ($allQuestions->isNotEmpty())
                    @if (! $myResponse)
                        <div class="mt-4 flex flex-col gap-3 rounded-xl border border-dashed border-slate-300 bg-slate-50/70 p-4 sm:flex-row sm:items-center sm:justify-between dark:border-slate-700 dark:bg-obsidian-card/50">
                            <div class="text-sm text-slate-600 dark:text-slate-300">
                                <p class="font-medium text-slate-800 dark:text-slate-100">{{ __('You have not started this quiz yet.') }}</p>
                                @if ($quiz->time_limit_minutes)
                                    <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                                        {{ __('Time limit: :minutes minutes', ['minutes' => $quiz->time_limit_minutes]) }}
                                    </p>
                                @endif
                            </div>
                            <button
                                type="button"
                                wire:click="startQuizAttempt({{ $quiz->id }})"
                                class="inline-flex shrink-0 items-center justify-center gap-2 rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white shadow-xs transition hover:bg-slate-800 dark:bg-amber-600 dark:text-slate-950 dark:hover:bg-amber-500"
                            >
                                <flux:icon.play class="size-4" />
                                <span>{{ __('Start Quiz') }}</span>
                            </button>
                        </div>
                    @elseif ($hasSubmittedAttempt)
                        <div class="mt-4 rounded-xl border border-emerald-200 bg-emerald-50/80 p-4 text-sm text-emerald-900 dark:border-emerald-900/40 dark:bg-emerald-950/20 dark:text-emerald-100">
                            {{ __('You have already submitted this quiz. It is no longer available for editing.') }}
                        </div>
                    @elseif ($isExpired)
                        <div class="mt-4 rounded-xl border border-rose-200 bg-rose-50/80 p-4 text-sm text-rose-900 dark:border-rose-900/40 dark:bg-rose-950/20 dark:text-rose-100">
                            {{ __('This quiz timer has expired. Your attempt is locked.') }}
                        </div>
                    @endif
                @endif

                <div class="mt-4 grid gap-3 rounded-xl border border-slate-200/80 bg-slate-50/60 p-4 text-xs sm:grid-cols-3 dark:border-obsidian-border dark:bg-obsidian-card/40">
                    <div>
                        <span class="text-slate-500 dark:text-slate-400">{{ __('Your score:') }}</span>
                        <span class="tabular-nums ml-1 font-semibold text-slate-900 dark:text-slate-100">
                            {{ $myResponse?->score ?? __('Not graded yet') }}
                        </span>
                    </div>
                    <div>
                        <span class="text-slate-500 dark:text-slate-400">{{ __('Submitted:') }}</span>
                        <span class="ml-1 font-medium text-slate-800 dark:text-slate-200">
                            {{ $myResponse?->submitted_at?->format('M d, Y H:i') ?? __('Not submitted') }}
                        </span>
                    </div>
                    <div>
                        <span class="text-slate-500 dark:text-slate-400">{{ __('Status:') }}</span>
                        <span class="ml-1 font-semibold text-slate-800 dark:text-slate-200">
                            {{ $myResponseData['grading_status'] ?? ($myResponse?->is_passed === null ? __('Pending') : ($myResponse->is_passed ? __('Passed') : __('Not passed'))) }}
                        </span>
                    </div>
                </div>
            </div>
        @endif
    @empty
        <div class="rounded-xl border border-dashed border-slate-300 bg-white p-10 text-center dark:border-obsidian-border dark:bg-obsidian-surface">
            <p class="text-sm text-slate-500 dark:text-slate-400">{{ __('No quizzes created for this course yet.') }}</p>
        </div>
    @endforelse
</div>
