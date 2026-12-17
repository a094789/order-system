<x-app-layout>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
        <div class="flex items-baseline gap-3 mb-4">
            <h1 class="text-2xl font-bold text-gray-900 dark:text-white">訂餐</h1>
            <span x-data="liveClock()" x-text="time" class="text-sm text-gray-400 dark:text-gray-500 tabular-nums"></span>
        </div>

        <div x-data="{ ...menuFilter(), hasMore: {{ $hasMore ? 'true' : 'false' }}, lastDate: '{{ $lastDate }}' }"
             class="mb-6 bg-white dark:bg-gray-800 rounded-xl shadow-sm p-4 space-y-3">
            <div class="flex flex-wrap gap-2">
                <button @click="toggleStatus('orderable')" :class="filters.orderable ? 'bg-green-500 text-white' : 'bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300'" class="px-3 py-1.5 rounded-full text-sm font-medium transition">訂餐中</button>
                <button @click="toggleStatus('preview')" :class="filters.preview ? 'bg-blue-500 text-white' : 'bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300'" class="px-3 py-1.5 rounded-full text-sm font-medium transition">預告</button>
                <button @click="toggleStatus('passed')" :aria-pressed="filters.passed.toString()" :class="filters.passed ? 'bg-gray-400 text-white' : 'bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300'" class="px-3 py-1.5 rounded-full text-sm font-medium transition">已截止</button>
                <div class="flex items-center gap-2 ml-auto">
                    <label class="text-xs text-gray-500 dark:text-gray-400">從</label>
                    <input type="date" x-model="dateFrom" class="text-sm border border-gray-300 dark:border-gray-600 rounded-sm bg-white dark:bg-gray-700 text-gray-900 dark:text-white px-2 py-1">
                    <label class="text-xs text-gray-500 dark:text-gray-400">到</label>
                    <input type="date" x-model="dateTo" class="text-sm border border-gray-300 dark:border-gray-600 rounded-sm bg-white dark:bg-gray-700 text-gray-900 dark:text-white px-2 py-1">
                    <button x-show="dateFrom || dateTo" @click="dateFrom=''; dateTo=''" class="text-xs text-red-500 hover:text-red-700">清除</button>
                </div>
            </div>

            <div x-show="!anyVisible() && !past.loading" x-cloak class="text-gray-500 dark:text-gray-400 text-center py-8">
                <template x-if="!filters.passed && {{ $schedules->isEmpty() ? 'true' : 'false' }}">
                    <p>目前沒有訂餐中或預告的排程。<button type="button" @click="toggleStatus('passed')" class="text-indigo-600 dark:text-indigo-400 hover:underline">查看已截止的排程</button></p>
                </template>
                <template x-if="filters.passed || {{ $schedules->isEmpty() ? 'false' : 'true' }}">
                    <p>沒有符合篩選條件的排程。</p>
                </template>
            </div>

            {{-- 過去的已截止排程：開啟「已截止」時才向伺服器載入，由新到舊 --}}
            <div x-show="filters.passed" x-cloak>
                <div x-ref="pastContainer"></div>
                <div class="flex justify-center py-2">
                    <svg x-show="past.loading" class="w-5 h-5 animate-spin text-gray-400 dark:text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                    </svg>
                    <button type="button" x-show="past.loaded && past.hasMore && !past.loading" @click="loadPast()"
                            class="text-sm text-indigo-600 dark:text-indigo-400 hover:underline">載入更早的排程</button>
                </div>
                <p x-show="past.error" class="text-sm text-red-500 text-center">已截止的排程載入失敗，請重新整理再試一次。</p>
                <div x-show="past.loaded && {{ $schedules->isEmpty() ? 'false' : 'true' }}" class="border-t border-gray-200 dark:border-gray-700 my-2"></div>
            </div>

            <div x-ref="scheduleContainer">
                @include('menu.partials.schedule-groups')
            </div>

            <div x-ref="sentinel" class="flex justify-center py-3 min-h-px">
                <svg x-show="loading" class="w-5 h-5 animate-spin text-gray-400 dark:text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                </svg>
            </div>
        </div>
    </div>
</x-app-layout>

<script>
function liveClock() {
    return {
        time: '',
        init() {
            const fmt = () => {
                const now = new Date();
                const d = ['日','一','二','三','四','五','六'][now.getDay()];
                const mm = String(now.getMonth()+1).padStart(2,'0');
                const dd = String(now.getDate()).padStart(2,'0');
                const hh = String(now.getHours()).padStart(2,'0');
                const mi = String(now.getMinutes()).padStart(2,'0');
                const ss = String(now.getSeconds()).padStart(2,'0');
                this.time = `${mm}/${dd}（${d}）${hh}:${mi}:${ss}`;
            };
            fmt();
            setInterval(fmt.bind(this), 1000);
        }
    };
}

function menuFilter() {
    return {
        filters: { orderable: true, preview: true, passed: false },
        dateFrom: '',
        dateTo: '',
        hasMore: false,
        lastDate: '',
        loading: false,
        // 過去的已截止排程
        past: { loaded: false, loading: false, hasMore: true, before: '', error: false },
        domVersion: 0,
        init() {
            if (!('IntersectionObserver' in window)) return;
            const observer = new IntersectionObserver((entries) => {
                if (entries[0].isIntersecting && this.hasMore && !this.loading) {
                    this.loadMore();
                }
            }, { rootMargin: '0px' });
            this.$nextTick(() => observer.observe(this.$refs.sentinel));
            // 選了今天以前的起始日時，把已截止排程載到那一天為止
            this.$watch('dateFrom', () => this.loadPastUntilFrom());
        },
        toggleStatus(s) {
            this.filters[s] = !this.filters[s];
            if (s === 'passed' && this.filters.passed && !this.past.loaded) this.loadPast();
        },
        async loadPast() {
            if (this.past.loading || !this.past.hasMore) return;
            this.past.loading = true;
            this.past.error = false;
            try {
                const res = await fetch('{{ route('menu.past') }}' + (this.past.before ? '?before=' + this.past.before : ''), { headers: { Accept: 'application/json' } });
                if (!res.ok) throw new Error(res.status);
                const data = await res.json();
                this.$refs.pastContainer.insertAdjacentHTML('beforeend', data.html);
                this.past.hasMore = data.hasMore;
                this.past.before = data.before || '';
                this.past.loaded = true;
                this.domVersion++;
            } catch (e) {
                this.past.error = true;
            } finally {
                this.past.loading = false;
            }
        },
        async loadPastUntilFrom() {
            if (!this.filters.passed || !this.dateFrom) return;
            for (let i = 0; i < 20 && this.past.hasMore && !this.past.error && (!this.past.loaded || this.past.before > this.dateFrom); i++) {
                await this.loadPast();
            }
        },
        showCard(statusKey, dateStr) {
            if (!this.filters[statusKey]) return false;
            if (this.dateFrom && dateStr < this.dateFrom) return false;
            if (this.dateTo && dateStr > this.dateTo) return false;
            return true;
        },
        showDate(dateStr, statuses) {
            if (this.dateFrom && dateStr < this.dateFrom) return false;
            if (this.dateTo && dateStr > this.dateTo) return false;
            return statuses.some(s => this.filters[s]);
        },
        anyVisible() {
            void this.hasMore; void this.domVersion;
            const groups = Array.from(document.querySelectorAll('[data-date-group]'));
            if (!groups.length) return false;
            return groups.some(g => {
                const dateStr = g.dataset.date;
                const statuses = JSON.parse(g.dataset.statuses || '[]');
                return this.showDate(dateStr, statuses);
            });
        },
        async loadMore() {
            if (!this.hasMore || this.loading) return;
            this.loading = true;
            try {
                const res = await fetch('/menu/more?after=' + this.lastDate);
                const data = await res.json();
                const container = this.$refs.scheduleContainer;
                const temp = document.createElement('div');
                temp.innerHTML = data.html;
                while (temp.firstChild) container.appendChild(temp.firstChild);
                this.domVersion++;
                this.hasMore = data.hasMore;
                this.lastDate = data.lastDate;
            } finally {
                this.loading = false;
            }
        }
    };
}
</script>