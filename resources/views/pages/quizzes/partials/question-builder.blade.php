@if ($this->selectedQuiz)
    <div class="space-y-6">
        {{-- Question Authoring Card --}}
        <div class="rounded-xl border border-slate-200 bg-white shadow-xs dark:border-obsidian-border dark:bg-obsidian-surface">
            <div class="flex flex-col gap-4 border-b border-slate-200 px-6 py-4 sm:flex-row sm:items-center sm:justify-between dark:border-obsidian-border">
                <div>
                    <h2 class="text-base font-semibold tracking-tight text-slate-900 dark:text-slate-50">
                        {{ __('Question Authoring') }}
                    </h2>
                    <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                        {{ __('Adding questions to: :quiz', ['quiz' => $this->selectedQuiz->title]) }}
                    </p>
                </div>

                {{-- Question Type Selector Tabs --}}
                <div class="inline-flex rounded-lg border border-slate-200 bg-slate-100/80 p-1 dark:border-obsidian-border dark:bg-obsidian">
                    <button
                        type="button"
                        wire:click="selectQuestionType('mcq')"
                        class="rounded-md px-3 py-1.5 text-xs font-medium transition {{ $builder_question_type === 'mcq' ? 'bg-white text-slate-900 shadow-xs dark:bg-obsidian-card dark:text-slate-50' : 'text-slate-600 hover:text-slate-900 dark:text-slate-400 dark:hover:text-slate-200' }}"
                    >
                        {{ __('Multiple Choice') }}
                    </button>
                    <button
                        type="button"
                        wire:click="selectQuestionType('multi')"
                        class="rounded-md px-3 py-1.5 text-xs font-medium transition {{ $builder_question_type === 'multi' ? 'bg-white text-slate-900 shadow-xs dark:bg-obsidian-card dark:text-slate-50' : 'text-slate-600 hover:text-slate-900 dark:text-slate-400 dark:hover:text-slate-200' }}"
                    >
                        {{ __('Multi-Select') }}
                    </button>
                    <button
                        type="button"
                        wire:click="selectQuestionType('theory')"
                        class="rounded-md px-3 py-1.5 text-xs font-medium transition {{ $builder_question_type === 'theory' ? 'bg-white text-slate-900 shadow-xs dark:bg-obsidian-card dark:text-slate-50' : 'text-slate-600 hover:text-slate-900 dark:text-slate-400 dark:hover:text-slate-200' }}"
                    >
                        {{ __('Theory / Essay') }}
                    </button>
                </div>
            </div>

            <div class="p-6">
                @if ($builder_question_type !== 'theory')
                    <form wire:submit="addObjectiveQuestion" class="space-y-5">
                        <div class="grid gap-4 sm:grid-cols-4">
                            <div class="sm:col-span-3">
                                <label class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                    {{ __('Question Prompt') }}
                                </label>
                                <textarea
                                    wire:model="question_prompt"
                                    rows="3"
                                    placeholder="{{ __('Enter a clear, unambiguous question prompt...') }}"
                                    class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 placeholder-slate-400 outline-none transition focus:border-amber-500 focus:ring-2 focus:ring-amber-500/30 dark:border-slate-700 dark:bg-obsidian dark:text-slate-100"
                                ></textarea>
                                @error('question_prompt')
                                    <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <flux:input
                                    wire:model="question_points"
                                    :label="__('Points')"
                                    type="number"
                                    step="0.25"
                                    min="0.25"
                                    required
                                />
                                <label class="mt-3 flex items-center gap-2 text-xs text-slate-600 dark:text-slate-300">
                                    <input
                                        wire:model="question_allows_multiple"
                                        type="checkbox"
                                        class="rounded border-slate-300 text-amber-600 focus:ring-amber-500 dark:border-slate-700 dark:bg-obsidian"
                                    />
                                    <span>{{ __('Allow multiple correct') }}</span>
                                </label>
                            </div>
                        </div>

                        <div>
                            <div class="mb-2.5 flex items-center justify-between">
                                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                    {{ __('Answer Options') }}
                                </span>
                                @if (count($question_options) < 8)
                                    <button
                                        type="button"
                                        wire:click="addOptionSlot"
                                        class="inline-flex items-center gap-1 text-xs font-medium text-amber-700 transition hover:text-amber-800 dark:text-amber-400 dark:hover:text-amber-300"
                                    >
                                        <flux:icon.plus class="size-3.5" />
                                        <span>{{ __('Add Option') }}</span>
                                    </button>
                                @endif
                            </div>

                            <div class="grid gap-3 md:grid-cols-2">
                                @foreach ($question_options as $index => $option)
                                    @php
                                        $isCorrectChecked = in_array($index, array_map('intval', $question_correct_options), true);
                                    @endphp
                                    <div
                                        wire:key="author-option-{{ $index }}"
                                        class="rounded-xl border p-3.5 transition {{ $isCorrectChecked ? 'border-emerald-500/60 bg-emerald-50/40 dark:border-emerald-500/40 dark:bg-emerald-950/20' : 'border-slate-200 bg-slate-50/40 dark:border-slate-800 dark:bg-obsidian/60' }}"
                                    >
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="font-mono-code text-[11px] font-semibold uppercase text-slate-500 dark:text-slate-400">
                                                {{ __('Option :letter', ['letter' => chr(65 + $index)]) }}
                                            </span>
                                            @if (count($question_options) > 2)
                                                <button
                                                    type="button"
                                                    wire:click="removeOptionSlot({{ $index }})"
                                                    class="text-xs text-slate-400 transition hover:text-rose-600 dark:hover:text-rose-400"
                                                    title="{{ __('Remove option') }}"
                                                >
                                                    <flux:icon.x-mark class="size-3.5" />
                                                </button>
                                            @endif
                                        </div>

                                        <div class="mt-2">
                                            <flux:input
                                                wire:model="question_options.{{ $index }}"
                                                type="text"
                                                placeholder="{{ __('Option :n', ['n' => $index + 1]) }}"
                                                required
                                            />
                                        </div>

                                        <label class="mt-2.5 flex cursor-pointer items-center gap-2 text-xs font-medium text-slate-700 dark:text-slate-200">
                                            <input
                                                wire:model="question_correct_options"
                                                type="checkbox"
                                                value="{{ $index }}"
                                                class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500 dark:border-slate-700 dark:bg-obsidian"
                                            />
                                            <span>{{ __('Mark as correct') }}</span>
                                        </label>
                                    </div>
                                @endforeach
                            </div>

                            @error('question_options')
                                <p class="mt-1.5 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                            @enderror
                            @error('question_correct_options')
                                <p class="mt-1.5 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="flex items-center justify-end border-t border-slate-100 pt-4 dark:border-obsidian-border">
                            <button
                                type="submit"
                                class="inline-flex items-center gap-2 rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white shadow-xs transition hover:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-amber-500/70 dark:bg-amber-600 dark:text-slate-950 dark:hover:bg-amber-500"
                            >
                                <flux:icon.check class="size-4" />
                                <span>{{ __('Save Question') }}</span>
                            </button>
                        </div>
                    </form>
                @else
                    <form wire:submit="addTheoryQuestion" class="space-y-5">
                        <div class="grid gap-4 sm:grid-cols-4">
                            <div class="sm:col-span-3">
                                <label class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                    {{ __('Theory Prompt') }}
                                </label>
                                <textarea
                                    wire:model="theory_question_prompt"
                                    rows="4"
                                    placeholder="{{ __('Enter essay or short-answer prompt requiring manual grading...') }}"
                                    class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 placeholder-slate-400 outline-none transition focus:border-amber-500 focus:ring-2 focus:ring-amber-500/30 dark:border-slate-700 dark:bg-obsidian dark:text-slate-100"
                                ></textarea>
                                @error('theory_question_prompt')
                                    <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <flux:input
                                    wire:model="theory_question_points"
                                    :label="__('Points')"
                                    type="number"
                                    step="0.25"
                                    min="0.25"
                                    required
                                />
                            </div>
                        </div>

                        <div>
                            <label class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                {{ __('Grading rubric (optional)') }}
                            </label>
                            <textarea
                                wire:model="theory_question_rubric"
                                rows="2"
                                placeholder="{{ __('Key concepts, marking criteria, or expected keywords for graders...') }}"
                                class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 placeholder-slate-400 outline-none transition focus:border-amber-500 focus:ring-2 focus:ring-amber-500/30 dark:border-slate-700 dark:bg-obsidian dark:text-slate-100"
                            ></textarea>
                        </div>

                        <div class="flex items-center justify-end border-t border-slate-100 pt-4 dark:border-obsidian-border">
                            <button
                                type="submit"
                                class="inline-flex items-center gap-2 rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white shadow-xs transition hover:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-amber-500/70 dark:bg-amber-600 dark:text-slate-950 dark:hover:bg-amber-500"
                            >
                                <flux:icon.check class="size-4" />
                                <span>{{ __('Save Question') }}</span>
                            </button>
                        </div>
                    </form>
                @endif
            </div>
        </div>

        {{-- Quiz Settings Bar --}}
        <form wire:submit="saveQuizSettings" class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs dark:border-obsidian-border dark:bg-obsidian-surface">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h3 class="text-sm font-semibold text-slate-900 dark:text-slate-50">
                        {{ __('Quiz Settings') }}
                    </h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400">
                        {{ __('Configure scoring thresholds and timing for :quiz.', ['quiz' => $this->selectedQuiz->title]) }}
                    </p>
                </div>

                <button
                    type="submit"
                    class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-3.5 py-1.5 text-xs font-semibold text-slate-800 shadow-xs transition hover:bg-slate-50 dark:border-slate-700 dark:bg-obsidian-card dark:text-slate-100 dark:hover:bg-slate-800"
                >
                    {{ __('Save Settings') }}
                </button>
            </div>

            <div class="mt-4 grid gap-4 sm:grid-cols-4">
                <flux:input
                    wire:model="edit_quiz_max_score"
                    :label="__('Max Score')"
                    type="number"
                    step="0.01"
                    min="1"
                    required
                />
                <flux:input
                    wire:model="edit_quiz_pass_score"
                    :label="__('Pass Score')"
                    type="number"
                    step="0.01"
                    min="0"
                />
                <flux:input
                    wire:model="edit_quiz_time_limit_minutes"
                    :label="__('Time Limit (min)')"
                    type="number"
                    min="1"
                />
                <div class="flex items-end pb-1.5">
                    <label class="flex cursor-pointer items-center gap-2 text-xs font-medium text-slate-700 dark:text-slate-200">
                        <input
                            wire:model="edit_quiz_show_results_immediately"
                            type="checkbox"
                            class="rounded border-slate-300 text-amber-600 focus:ring-amber-500 dark:border-slate-700 dark:bg-obsidian"
                        />
                        <span>{{ __('Show results immediately') }}</span>
                    </label>
                </div>
            </div>
        </form>
    </div>
@else
    <div class="rounded-xl border border-dashed border-slate-300 bg-white p-12 text-center dark:border-obsidian-border dark:bg-obsidian-surface">
        <flux:icon.academic-cap class="mx-auto size-10 text-slate-300 dark:text-slate-600" />
        <h3 class="mt-3 text-sm font-semibold text-slate-900 dark:text-slate-100">
            {{ __('Select or create a quiz') }}
        </h3>
        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
            {{ __('Choose an assessment from the left rail to author questions and manage settings.') }}
        </p>
    </div>
@endif
