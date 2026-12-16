<div wire:poll.15s="refreshNotifications" class="relative">
    <flux:dropdown position="bottom" align="end">
        <button
            type="button"
            aria-label="{{ __('Notifications') }}"
            class="relative inline-flex size-9 items-center justify-center rounded-lg border border-slate-200/80 bg-white text-slate-600 transition hover:border-amber-400 hover:text-slate-900 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-300 dark:hover:text-white"
        >
            <flux:icon.bell class="size-4.5" />

            @if ($this->unreadCount > 0)
                <span class="absolute -top-1 -end-1 inline-flex min-w-4.5 h-4.5 items-center justify-center rounded-full bg-amber-500 px-1 font-mono text-[10px] font-bold text-slate-950 shadow-xs ring-2 ring-white dark:ring-slate-950">
                    {{ $this->unreadCount > 9 ? '9+' : $this->unreadCount }}
                </span>
            @endif
        </button>

        <flux:menu class="w-80 sm:w-96 p-0 overflow-hidden shadow-xl border border-slate-200/80 dark:border-slate-800">
            <div class="flex items-center justify-between border-b border-slate-200/80 bg-slate-50 px-3.5 py-2.5 dark:border-slate-800 dark:bg-slate-900">
                <div class="flex items-center gap-2">
                    <span class="text-xs font-semibold uppercase tracking-wider text-slate-700 dark:text-slate-200">
                        {{ __('Notifications') }}
                    </span>
                    @if ($this->unreadCount > 0)
                        <span class="rounded-full bg-amber-500/15 px-1.5 py-0.5 font-mono text-[10px] font-bold text-amber-700 dark:text-amber-400">
                            {{ $this->unreadCount }} {{ __('new') }}
                        </span>
                    @endif
                </div>

                @if ($this->unreadCount > 0)
                    <button
                        type="button"
                        wire:click="markAllAsRead"
                        class="text-[11px] font-medium text-amber-600 hover:text-amber-500 dark:text-amber-400"
                    >
                        {{ __('Mark all read') }}
                    </button>
                @endif
            </div>

            <div class="max-h-80 overflow-y-auto divide-y divide-slate-100 dark:divide-slate-800/80">
                @forelse ($this->notifications as $notification)
                    @php
                        $data = $notification->data ?? [];
                        $isUnread = $notification->read_at === null;
                        $targetUrl = $data['url'] ?? (isset($data['course_id']) ? route('courses.home', $data['course_id']) : null);
                        $heading = $data['title']
                            ?? $data['assignment_title']
                            ?? __('Academic Update');
                        $body = $data['message']
                            ?? (isset($data['score'], $data['max_score'])
                                ? __('Graded: :score / :max', ['score' => $data['score'], 'max' => $data['max_score']])
                                : __('You have a new academic notification.'));
                    @endphp
                    <div class="flex items-start gap-2.5 px-3.5 py-3 transition {{ $isUnread ? 'bg-amber-50/40 dark:bg-amber-950/15' : 'bg-white dark:bg-slate-950' }}">
                        <span class="mt-1.5 size-2 shrink-0 rounded-full {{ $isUnread ? 'bg-amber-500' : 'bg-slate-300 dark:bg-slate-700' }}"></span>

                        <div class="min-w-0 flex-1">
                            <div class="text-xs font-semibold text-slate-900 dark:text-slate-100">
                                {{ $heading }}
                            </div>
                            <p class="mt-0.5 text-xs text-slate-600 dark:text-slate-400 line-clamp-2">
                                {{ $body }}
                            </p>
                            <div class="mt-1.5 flex items-center justify-between gap-2 text-[10px] text-slate-400">
                                <span>{{ $notification->created_at?->diffForHumans() }}</span>

                                <div class="flex items-center gap-2">
                                    @if ($targetUrl)
                                        <a
                                            href="{{ $targetUrl }}"
                                            wire:navigate
                                            wire:click="markAsRead('{{ $notification->id }}')"
                                            class="font-semibold text-amber-600 hover:underline dark:text-amber-400"
                                        >
                                            {{ __('Open') }}
                                        </a>
                                    @endif
                                    @if ($isUnread)
                                        <button
                                            type="button"
                                            wire:click="markAsRead('{{ $notification->id }}')"
                                            class="font-medium text-slate-500 hover:text-slate-800 dark:hover:text-slate-200"
                                        >
                                            {{ __('Mark read') }}
                                        </button>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="px-4 py-8 text-center text-xs text-slate-500">
                        {{ __('You are all caught up. No notifications yet.') }}
                    </div>
                @endforelse
            </div>
        </flux:menu>
    </flux:dropdown>
</div>
