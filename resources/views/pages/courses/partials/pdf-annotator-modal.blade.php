<div
    x-data="{
        open: false,
        url: '',
        isPdf: false,
        canAnnotate: @js($this->canManageCourse && auth()->user()->can('assignments.manage')),
        submissionId: null,
        annotations: [],
        pageNum: 1,
        pageCount: 1,
        scale: 1.25,
        loading: false,
        error: '',
        pdfDoc: null,
        draftPin: null,
        draftComment: '',

        async initPdf(detail) {
            this.open = true;
            this.url = detail.url;
            this.isPdf = Boolean(detail.isPdf);
            this.submissionId = @js($annotatingSubmissionId) ?? this.submissionId;
            this.annotations = Array.isArray(detail.annotations) ? JSON.parse(JSON.stringify(detail.annotations)) : [];
            this.pageNum = 1;
            this.pageCount = 1;
            this.draftPin = null;
            this.draftComment = '';
            this.error = '';

            if (!this.isPdf) {
                return;
            }

            this.loading = true;
            try {
                if (!window.pdfjsLib) {
                    await this.loadPdfJs();
                }
                const task = window.pdfjsLib.getDocument({ url: this.url, withCredentials: true });
                this.pdfDoc = await task.promise;
                this.pageCount = this.pdfDoc.numPages;
                await this.$nextTick();
                await this.renderPage(this.pageNum);
            } catch (e) {
                this.error = '{{ __('Unable to render PDF inline. You can still download the file directly.') }}';
            } finally {
                this.loading = false;
            }
        },

        loadPdfJs() {
            return new Promise((resolve, reject) => {
                const script = document.createElement('script');
                script.src = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js';
                script.onload = () => {
                    window.pdfjsLib.GlobalWorkerOptions.workerSrc =
                        'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';
                    resolve();
                };
                script.onerror = reject;
                document.head.appendChild(script);
            });
        },

        async renderPage(num) {
            if (!this.pdfDoc || !this.$refs.pdfCanvas) return;
            const page = await this.pdfDoc.getPage(num);
            const viewport = page.getViewport({ scale: this.scale });
            const canvas = this.$refs.pdfCanvas;
            const context = canvas.getContext('2d');
            canvas.height = viewport.height;
            canvas.width = viewport.width;
            await page.render({ canvasContext: context, viewport }).promise;
        },

        async changePage(delta) {
            const next = this.pageNum + delta;
            if (next < 1 || next > this.pageCount) return;
            this.pageNum = next;
            this.draftPin = null;
            await this.renderPage(this.pageNum);
        },

        async changeZoom(delta) {
            const next = Math.max(0.75, Math.min(2.25, +(this.scale + delta).toFixed(2)));
            if (next === this.scale) return;
            this.scale = next;
            await this.renderPage(this.pageNum);
        },

        placePin(event) {
            if (!this.canAnnotate || !this.isPdf) return;
            const rect = this.$refs.canvasWrapper.getBoundingClientRect();
            const x = ((event.clientX - rect.left) / rect.width) * 100;
            const y = ((event.clientY - rect.top) / rect.height) * 100;
            this.draftPin = {
                id: 'pin_' + Date.now(),
                page: this.pageNum,
                x: +x.toFixed(2),
                y: +y.toFixed(2),
            };
            this.draftComment = '';
        },

        confirmPin() {
            if (!this.draftPin || !this.draftComment.trim()) return;
            this.annotations.push({
                ...this.draftPin,
                comment: this.draftComment.trim(),
                author: @js(auth()->user()->name),
                created_at: new Date().toISOString(),
            });
            this.draftPin = null;
            this.draftComment = '';
        },

        removePin(id) {
            this.annotations = this.annotations.filter((pin) => pin.id !== id);
        },

        async persistAnnotations() {
            if (!this.canAnnotate) return;
            await $wire.saveSubmissionAnnotations($wire.annotatingSubmissionId, this.annotations);
        }
    }"
    x-on:open-pdf-annotator.window="initPdf($event.detail)"
    x-show="open"
    x-cloak
    class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/70 backdrop-blur-xs p-4"
>
    <div
        x-on:click.outside="open = false"
        class="flex h-[88vh] w-full max-w-6xl flex-col overflow-hidden rounded-xl border border-slate-200 bg-white shadow-2xl dark:border-slate-800 dark:bg-slate-950"
    >
        <!-- Top Toolbar -->
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 bg-slate-50 px-4 py-3 dark:border-slate-800 dark:bg-slate-900">
            <div class="min-w-0">
                <div class="text-[11px] font-semibold uppercase tracking-wider text-amber-600 dark:text-amber-400">
                    {{ __('In-Browser Document Review') }}
                </div>
                <h3 class="truncate text-sm font-semibold text-slate-900 dark:text-slate-100">
                    {{ $annotatingSubmissionTitle ?: __('Submission Viewer') }}
                </h3>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <template x-if="isPdf">
                    <div class="flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-2 py-1 text-xs dark:border-slate-700 dark:bg-slate-800">
                        <button type="button" x-on:click="changePage(-1)" :disabled="pageNum <= 1" class="px-1.5 py-0.5 rounded hover:bg-slate-100 disabled:opacity-40 dark:hover:bg-slate-700">‹</button>
                        <span class="font-mono tabular-nums" x-text="`Page ${pageNum} / ${pageCount}`"></span>
                        <button type="button" x-on:click="changePage(1)" :disabled="pageNum >= pageCount" class="px-1.5 py-0.5 rounded hover:bg-slate-100 disabled:opacity-40 dark:hover:bg-slate-700">›</button>
                        <span class="mx-1 text-slate-300 dark:text-slate-600">|</span>
                        <button type="button" x-on:click="changeZoom(-0.2)" class="px-1.5 py-0.5 rounded hover:bg-slate-100 dark:hover:bg-slate-700">-</button>
                        <span class="font-mono tabular-nums" x-text="`${Math.round(scale * 100)}%`"></span>
                        <button type="button" x-on:click="changeZoom(0.2)" class="px-1.5 py-0.5 rounded hover:bg-slate-100 dark:hover:bg-slate-700">+</button>
                    </div>
                </template>

                <a
                    :href="url.replace('inline=1', 'inline=0')"
                    class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"
                >
                    {{ __('Download Copy') }}
                </a>

                <template x-if="canAnnotate">
                    <button
                        type="button"
                        x-on:click="persistAnnotations()"
                        class="inline-flex items-center gap-1.5 rounded-lg bg-amber-500 px-3 py-1.5 text-xs font-semibold text-slate-950 hover:bg-amber-400"
                    >
                        {{ __('Save Annotations') }}
                    </button>
                </template>

                <button
                    type="button"
                    x-on:click="open = false"
                    class="rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs font-medium text-slate-600 hover:bg-slate-100 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800"
                >
                    {{ __('Close') }}
                </button>
            </div>
        </div>

        <!-- Body: Canvas + Annotations Sidebar -->
        <div class="grid flex-1 overflow-hidden lg:grid-cols-4">
            <div class="relative overflow-auto bg-slate-100 p-4 dark:bg-slate-900/60 lg:col-span-3 flex items-start justify-center">
                <template x-if="loading">
                    <div class="py-12 text-sm text-slate-500">{{ __('Rendering document...') }}</div>
                </template>

                <template x-if="!isPdf">
                    <div class="max-w-md rounded-xl border border-slate-200 bg-white p-6 text-center dark:border-slate-800 dark:bg-slate-900">
                        <p class="text-sm font-medium text-slate-800 dark:text-slate-200">
                            {{ __('Inline canvas annotation is available for PDF files.') }}
                        </p>
                        <p class="mt-1 text-xs text-slate-500">
                            {{ __('Use the Download Copy button above to inspect this document format.') }}
                        </p>
                    </div>
                </template>

                <template x-if="error">
                    <div class="rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-700 dark:border-rose-900/40 dark:bg-rose-950/30 dark:text-rose-300" x-text="error"></div>
                </template>

                <div
                    x-show="isPdf && !loading && !error"
                    x-ref="canvasWrapper"
                    x-on:click="placePin($event)"
                    class="relative inline-block shadow-lg"
                    :class="canAnnotate ? 'cursor-crosshair' : 'cursor-default'"
                >
                    <canvas x-ref="pdfCanvas" class="block rounded-sm bg-white"></canvas>

                    <!-- Saved Pins for Current Page -->
                    <template x-for="(pin, idx) in annotations.filter(a => a.page === pageNum)" :key="pin.id">
                        <div
                            class="absolute -translate-x-1/2 -translate-y-1/2 flex size-6 items-center justify-center rounded-full border-2 border-white bg-amber-500 text-[11px] font-bold text-slate-950 shadow-md"
                            :style="`left: ${pin.x}%; top: ${pin.y}%;`"
                            :title="pin.comment"
                            x-text="idx + 1"
                        ></div>
                    </template>

                    <!-- Draft Pin -->
                    <template x-if="draftPin && draftPin.page === pageNum">
                        <div
                            class="absolute -translate-x-1/2 -translate-y-1/2 flex size-6 animate-pulse items-center justify-center rounded-full border-2 border-white bg-indigo-600 text-[11px] font-bold text-white shadow-md"
                            :style="`left: ${draftPin.x}%; top: ${draftPin.y}%;`"
                        >+</div>
                    </template>
                </div>
            </div>

            <!-- Annotations Rail -->
            <div class="flex flex-col border-t border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-950 lg:border-t-0 lg:border-s overflow-y-auto">
                <div class="flex items-center justify-between">
                    <h4 class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('Pinned Comments') }}</h4>
                    <span class="rounded-full bg-amber-500/15 px-2 py-0.5 font-mono text-[11px] font-semibold text-amber-700 dark:text-amber-400" x-text="annotations.length"></span>
                </div>

                <template x-if="canAnnotate && isPdf">
                    <p class="mt-1 text-[11px] text-slate-500">{{ __('Click anywhere on the PDF page to drop an annotation pin.') }}</p>
                </template>

                <!-- Draft Pin Form -->
                <template x-if="draftPin">
                    <div class="mt-3 rounded-lg border border-indigo-200 bg-indigo-50/60 p-3 dark:border-indigo-900/50 dark:bg-indigo-950/30">
                        <div class="text-[11px] font-semibold text-indigo-700 dark:text-indigo-300" x-text="`New Pin (Page ${draftPin.page})`"></div>
                        <textarea
                            x-model="draftComment"
                            rows="2"
                            placeholder="{{ __('Enter inline feedback...') }}"
                            class="mt-1.5 w-full rounded-md border border-slate-300 bg-white px-2.5 py-1.5 text-xs dark:border-slate-700 dark:bg-slate-900"
                        ></textarea>
                        <div class="mt-2 flex items-center justify-end gap-1.5">
                            <button type="button" x-on:click="draftPin = null" class="px-2 py-1 text-xs text-slate-500 hover:text-slate-700">{{ __('Cancel') }}</button>
                            <button type="button" x-on:click="confirmPin()" class="rounded-md bg-indigo-600 px-2.5 py-1 text-xs font-semibold text-white hover:bg-indigo-500">{{ __('Add Pin') }}</button>
                        </div>
                    </div>
                </template>

                <!-- Annotations List -->
                <div class="mt-3 space-y-2.5">
                    <template x-if="annotations.length === 0">
                        <div class="rounded-lg border border-dashed border-slate-200 p-4 text-center text-xs text-slate-500 dark:border-slate-800">
                            {{ __('No inline annotations yet.') }}
                        </div>
                    </template>

                    <template x-for="(pin, index) in annotations" :key="pin.id">
                        <div class="rounded-lg border border-slate-200 p-2.5 text-xs dark:border-slate-800">
                            <div class="flex items-center justify-between gap-2">
                                <button
                                    type="button"
                                    x-on:click="if (pin.page !== pageNum) { pageNum = pin.page; renderPage(pageNum); }"
                                    class="font-mono text-[11px] font-semibold text-amber-600 hover:underline dark:text-amber-400"
                                    x-text="`#${index + 1} · Page ${pin.page}`"
                                ></button>
                                <template x-if="canAnnotate">
                                    <button type="button" x-on:click="removePin(pin.id)" class="text-[11px] text-rose-500 hover:underline">
                                        {{ __('Remove') }}
                                    </button>
                                </template>
                            </div>
                            <p class="mt-1 text-slate-700 dark:text-slate-300" x-text="pin.comment"></p>
                            <div class="mt-1 text-[10px] text-slate-400" x-text="pin.author"></div>
                        </div>
                    </template>
                </div>
            </div>
        </div>
    </div>
</div>
