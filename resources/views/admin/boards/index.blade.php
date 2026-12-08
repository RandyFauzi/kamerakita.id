<x-app-layout>
    <x-slot name="title">Papan Tugas Admin</x-slot>

    <div
        x-data="window.createAdminTaskBoard({
            initialSnapshot: @js($initialSnapshot),
            routes: {
                snapshot: '{{ route('admin.boards.snapshot') }}',
                storeBoard: '{{ route('admin.boards.store') }}',
                destroyBoard: '{{ route('admin.boards.destroy', ['board' => '__BOARD__']) }}',
                storeTask: '{{ route('admin.boards.tasks.store', ['board' => '__BOARD__']) }}',
                moveTask: '{{ route('admin.boards.tasks.move', ['task' => '__TASK__']) }}',
                updateDescription: '{{ route('admin.boards.tasks.description', ['task' => '__TASK__']) }}',
                destroyTask: '{{ route('admin.boards.tasks.destroy', ['task' => '__TASK__']) }}',
                storeComment: '{{ route('admin.boards.tasks.comments.store', ['task' => '__TASK__']) }}',
                toggleChecklist: '{{ route('admin.boards.checklists.toggle', ['checklist' => '__CHECKLIST__']) }}',
                report: '{{ route('admin.boards.report', ['board' => '__BOARD__']) }}',
            }
        })"
        x-init="init()"
        x-cloak
        class="relative"
    >
        <div class="flex flex-col lg:flex-row gap-5 items-start">
            {{-- MAIN WORKSPACE COLUMN --}}
            <div class="flex-1 min-w-0 w-full space-y-5">
                {{-- Top Page Header --}}
                <div class="bg-white/90 backdrop-blur border border-slate-200/80 rounded-2xl p-5 shadow-sm">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                        <div class="min-w-0">
                            <div class="flex items-center gap-2 text-xs font-semibold uppercase tracking-wider text-slate-400">
                                <button type="button" @click="openOverview()" class="hover:text-blue-600 transition-colors">
                                    Workspace Admin
                                </button>
                                <template x-if="currentBoard">
                                    <span class="flex items-center gap-2">
                                        <span>/</span>
                                        <span class="text-slate-600 truncate" x-text="currentBoard.name"></span>
                                    </span>
                                </template>
                            </div>
                            <h1 class="text-2xl font-extrabold tracking-tight text-slate-900 mt-1" x-text="currentBoard ? currentBoard.name : 'Papan Tugas & Timeline Admin'"></h1>
                            <p class="text-sm text-slate-500 mt-0.5" x-text="currentBoard ? (currentBoard.description || 'Kelola tugas operasional, PIC tiap todo list, dan timeline tim.') : 'Koordinasi pekerjaan internal tim admin KameraKita ala Trello dengan PIC per todo & timeline.'"></p>
                        </div>

                        <div class="flex items-center gap-2.5 shrink-0 flex-wrap">
                            <template x-if="!currentBoard">
                                <button type="button" @click="openBoardModal()" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-slate-900 text-white text-sm font-semibold hover:bg-slate-800 shadow-sm">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                                    Board Baru
                                </button>
                            </template>

                            <template x-if="currentBoard">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <button type="button" @click="openOverview()" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl border border-slate-200 bg-white text-slate-700 text-xs font-semibold hover:bg-slate-50">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                                        Semua Board
                                    </button>
                                    <button type="button" @click="openBoardModal(currentBoard)" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl border border-slate-200 bg-white text-slate-700 text-xs font-semibold hover:bg-slate-50" title="Pengaturan Board">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                        Pengaturan
                                    </button>
                                    <button type="button" @click="openNewTask('backlog')" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-blue-600 text-white text-xs font-semibold hover:bg-blue-700 shadow-sm">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                                        Kartu Baru
                                    </button>
                                </div>
                            </template>
                        </div>
                    </div>

                    {{-- Board Tabs --}}
                    <template x-if="currentBoard">
                        <div class="mt-5 pt-3 border-t border-slate-100 flex items-center justify-between gap-4 overflow-x-auto">
                            <nav class="flex items-center gap-1.5">
                                <button type="button" @click="switchTab('board')" :class="view === 'board' ? 'bg-slate-900 text-white' : 'text-slate-600 hover:bg-slate-100'" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-semibold whitespace-nowrap">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17V7m0 10a2 2 0 01-2 2H5a2 2 0 01-2-2V7a2 2 0 012-2h2a2 2 0 012 2m0 10a2 2 0 002 2h2a2 2 0 002-2M9 7a2 2 0 012-2h2a2 2 0 012 2m0 10V7m0 10a2 2 0 002 2h2a2 2 0 002-2V7a2 2 0 00-2-2h-2a2 2 0 00-2 2"/></svg>
                                    Papan Tugas
                                </button>
                                <button type="button" @click="switchTab('timeline')" :class="view === 'timeline' ? 'bg-slate-900 text-white' : 'text-slate-600 hover:bg-slate-100'" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-semibold whitespace-nowrap">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                    Timeline
                                </button>
                                <button type="button" @click="switchTab('list')" :class="view === 'list' ? 'bg-slate-900 text-white' : 'text-slate-600 hover:bg-slate-100'" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-semibold whitespace-nowrap">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
                                    Daftar
                                </button>
                                <button type="button" @click="switchTab('activity')" :class="view === 'activity' ? 'bg-slate-900 text-white' : 'text-slate-600 hover:bg-slate-100'" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-semibold whitespace-nowrap">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                    Aktivitas
                                </button>
                                <button type="button" @click="switchTab('report')" :class="view === 'report' ? 'bg-slate-900 text-white' : 'text-slate-600 hover:bg-slate-100'" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-semibold whitespace-nowrap">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                    Laporan WA
                                </button>
                            </nav>

                            <div class="text-xs text-slate-500 font-medium whitespace-nowrap">
                                <span x-text="boardTasks.length"></span> kartu ·
                                <span class="text-emerald-600 font-semibold" x-text="boardTasks.filter(t => t.status === 'done').length + ' selesai'"></span>
                            </div>
                        </div>
                    </template>
                </div>

                {{-- ================= OVERVIEW VIEW ================= --}}
                <template x-if="!currentBoard">
                    <div class="space-y-5">
                        {{-- Quick Stats --}}
                        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3.5">
                            <div class="bg-white border border-slate-200/80 rounded-2xl p-4 shadow-sm">
                                <div class="text-xs font-semibold text-slate-500">Total Board</div>
                                <div class="text-2xl font-extrabold text-slate-900 mt-1" x-text="overviewStats.boards"></div>
                            </div>
                            <div class="bg-white border border-slate-200/80 rounded-2xl p-4 shadow-sm">
                                <div class="text-xs font-semibold text-slate-500">Sedang Dikerjakan</div>
                                <div class="text-2xl font-extrabold text-blue-600 mt-1" x-text="overviewStats.inProgress"></div>
                            </div>
                            <div class="bg-white border border-slate-200/80 rounded-2xl p-4 shadow-sm">
                                <div class="text-xs font-semibold text-slate-500">Terhambat</div>
                                <div class="text-2xl font-extrabold text-amber-600 mt-1" x-text="overviewStats.blocked"></div>
                            </div>
                            <div class="bg-white border border-slate-200/80 rounded-2xl p-4 shadow-sm">
                                <div class="text-xs font-semibold text-slate-500">Kartu Selesai</div>
                                <div class="text-2xl font-extrabold text-emerald-600 mt-1" x-text="overviewStats.done"></div>
                            </div>
                        </div>

                        {{-- Board Grid --}}
                        <template x-if="snapshot.boards.length > 0">
                            <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-4">
                                <template x-for="b in snapshot.boards" :key="b.id">
                                    <div class="group relative bg-white border border-slate-200/80 rounded-2xl p-5 shadow-sm hover:shadow-md hover:border-slate-300 transition-all">
                                        <button type="button" @click="openBoard(b.id, 'board')" class="w-full text-left block">
                                            <div class="flex items-start justify-between gap-3 mb-4 pr-8">
                                                <div class="w-11 h-11 rounded-xl bg-gradient-to-br text-white font-bold text-lg grid place-items-center shadow-sm" :class="boardGradient(b.color)" x-text="b.name.slice(0,1).toUpperCase()"></div>
                                                <span class="text-[11px] font-semibold px-2.5 py-1 rounded-lg bg-slate-100 text-slate-600" x-text="boardProgress(b.id).total + ' kartu'"></span>
                                            </div>
                                            <h3 class="text-base font-bold text-slate-900 group-hover:text-blue-600 transition-colors" x-text="b.name"></h3>
                                            <p class="text-xs text-slate-500 mt-1.5 line-clamp-2 min-h-[32px]" x-text="b.description || 'Board siap digunakan untuk koordinasi tugas tim.'"></p>

                                            <div class="mt-5">
                                                <div class="h-1.5 w-full bg-slate-100 rounded-full overflow-hidden">
                                                    <div class="h-full bg-slate-900 rounded-full transition-all duration-300" :style="'width: ' + boardProgress(b.id).percent + '%'"></div>
                                                </div>
                                                <div class="flex items-center justify-between text-[11px] text-slate-500 mt-2 font-medium">
                                                    <span x-text="boardProgress(b.id).done + ' / ' + boardProgress(b.id).total + ' selesai'"></span>
                                                    <span x-text="boardProgress(b.id).percent + '%'"></span>
                                                </div>
                                            </div>
                                        </button>

                                        <button type="button" @click.stop="askDeleteBoard(b)" class="absolute top-4 right-4 p-1.5 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition-colors" title="Hapus Board">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                        </button>
                                    </div>
                                </template>
                            </div>
                        </template>

                        <template x-if="snapshot.boards.length === 0">
                            <div class="bg-white border border-dashed border-slate-300 rounded-2xl p-12 text-center">
                                <div class="w-12 h-12 rounded-2xl bg-blue-50 text-blue-600 grid place-items-center mx-auto mb-3">
                                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17V7m0 10a2 2 0 01-2 2H5a2 2 0 01-2-2V7a2 2 0 012-2h2a2 2 0 012 2m0 10a2 2 0 002 2h2a2 2 0 002-2M9 7a2 2 0 012-2h2a2 2 0 012 2m0 10V7m0 10a2 2 0 002 2h2a2 2 0 002-2V7a2 2 0 00-2-2h-2a2 2 0 00-2 2"/></svg>
                                </div>
                                <h2 class="text-lg font-bold text-slate-900">Belum ada board tugas</h2>
                                <p class="text-sm text-slate-500 max-w-md mx-auto mt-1">Buat board pertama untuk mulai mengatur pekerjaan admin, menetapkan PIC per item todo list, dan memantau timeline.</p>
                                <button type="button" @click="openBoardModal()" class="mt-5 inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-slate-900 text-white text-sm font-semibold hover:bg-slate-800">
                                    Buat Board Pertama
                                </button>
                            </div>
                        </template>
                    </div>
                </template>

                {{-- ================= BOARD WORKSPACE VIEWS ================= --}}
                <template x-if="currentBoard">
                    <div class="space-y-4">
                        {{-- Filter Toolbar (for Board, Timeline, List) --}}
                        <template x-if="['board', 'timeline', 'list'].includes(view)">
                            <div class="bg-white border border-slate-200/80 rounded-2xl p-3.5 shadow-sm flex flex-wrap items-center justify-between gap-3">
                                <div class="flex flex-wrap items-center gap-2.5 flex-1 min-w-0">
                                    <div class="relative flex-1 min-w-[180px] max-w-xs">
                                        <svg class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                                        <input type="text" x-model="searchQuery" placeholder="Cari kartu, todo, atau PIC..." class="w-full pl-9 pr-3 py-1.5 text-xs rounded-xl border border-slate-200 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/15">
                                    </div>

                                    <select x-model="filterPic" class="text-xs rounded-xl border border-slate-200 py-1.5 pl-3 pr-8 bg-white text-slate-700">
                                        <option value="">Semua PIC (Kartu & Todo)</option>
                                        <template x-for="m in snapshot.teamMembers" :key="m.id">
                                            <option :value="String(m.id)" x-text="m.name"></option>
                                        </template>
                                    </select>

                                    <select x-model="filterPriority" class="text-xs rounded-xl border border-slate-200 py-1.5 pl-3 pr-8 bg-white text-slate-700">
                                        <option value="">Semua Prioritas</option>
                                        <template x-for="(label, key) in snapshot.priorities" :key="key">
                                            <option :value="key" x-text="label"></option>
                                        </template>
                                    </select>
                                </div>

                                <template x-if="view === 'timeline'">
                                    <div class="flex items-center gap-2">
                                        <button type="button" @click="shiftTimeline(-7)" class="px-2.5 py-1.5 rounded-lg border border-slate-200 text-xs font-semibold hover:bg-slate-50">&larr; 7H</button>
                                        <button type="button" @click="resetTimelineToday()" class="px-2.5 py-1.5 rounded-lg bg-blue-50 text-blue-700 text-xs font-semibold hover:bg-blue-100">Hari Ini</button>
                                        <button type="button" @click="shiftTimeline(7)" class="px-2.5 py-1.5 rounded-lg border border-slate-200 text-xs font-semibold hover:bg-slate-50">7H &rarr;</button>
                                        <select x-model.number="timelineDays" class="text-xs rounded-lg border border-slate-200 py-1.5 pl-2.5 pr-7 bg-white">
                                            <option value="14">14 Hari</option>
                                            <option value="21">21 Hari</option>
                                            <option value="30">30 Hari</option>
                                        </select>
                                    </div>
                                </template>
                            </div>
                        </template>

                        {{-- 1. KANBAN BOARD VIEW --}}
                        <template x-if="view === 'board'">
                            <div id="kk-board-canvas" class="overflow-x-auto pb-4">
                                <div class="grid grid-cols-6 gap-3.5 min-w-[1140px]">
                                    <template x-for="(statusLabel, statusKey) in snapshot.statuses" :key="statusKey">
                                        <section
                                            @dragover="onDragOver($event)"
                                            @dragleave="onDragLeave($event)"
                                            @drop="onDrop($event, statusKey)"
                                            class="bg-slate-100/90 border border-slate-200/80 rounded-2xl p-2.5 min-h-[420px] flex flex-col transition-colors"
                                        >
                                            <div class="flex items-center gap-2 px-1.5 py-1.5 mb-2.5">
                                                <span class="w-2 h-2 rounded-full" :class="statusInfo(statusKey).dot"></span>
                                                <h3 class="text-xs font-bold text-slate-800" x-text="statusLabel"></h3>
                                                <span class="ml-auto text-[11px] font-semibold text-slate-500 bg-white px-2 py-0.5 rounded-md border border-slate-200/70" x-text="filteredTasks.filter(t => t.status === statusKey).length"></span>
                                            </div>

                                            <div class="space-y-2.5 flex-1">
                                                <template x-for="task in filteredTasks.filter(t => t.status === statusKey)" :key="task.id">
                                                    <div
                                                        :data-task-card="task.id"
                                                        draggable="true"
                                                        @dragstart="onDragStart($event, task)"
                                                        @click="openTask(task)"
                                                        :class="editingTaskId === task.id ? 'ring-2 ring-slate-900 border-slate-900' : 'border-slate-200/90 hover:border-slate-300'"
                                                        class="group relative bg-white border rounded-xl p-3.5 shadow-sm hover:shadow cursor-pointer transition-all select-none"
                                                    >
                                                        <div class="flex items-center justify-between gap-2 mb-2 pr-6">
                                                            <div class="flex items-center gap-1.5 flex-wrap">
                                                                <span class="w-2 h-2 rounded-full shrink-0" :class="priorityInfo(task.priority).dot" :title="'Prioritas: ' + priorityInfo(task.priority).label"></span>
                                                                <template x-if="task.labels && task.labels.length > 0">
                                                                    <span class="text-[10px] font-semibold uppercase tracking-wide px-1.5 py-0.5 rounded bg-slate-100 text-slate-600" x-text="task.labels[0]"></span>
                                                                </template>
                                                            </div>
                                                        </div>

                                                        <button type="button" @click.stop="askDeleteTask(task)" class="opacity-0 group-hover:opacity-100 absolute top-2.5 right-2.5 p-1 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition-all" title="Hapus Kartu">
                                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                                        </button>

                                                        <div class="text-xs font-semibold text-slate-900 leading-relaxed mb-3 break-words" x-text="task.title"></div>

                                                        {{-- Todo List Progress + Per-Todo PIC Avatars --}}
                                                        <template x-if="task.checklists && task.checklists.length > 0">
                                                            <div class="mb-3 space-y-1.5">
                                                                <div class="flex items-center justify-between text-[10px] text-slate-500 font-medium">
                                                                    <span>Todo List</span>
                                                                    <span x-text="task.checklists.filter(c => c.isDone).length + '/' + task.checklists.length"></span>
                                                                </div>
                                                                <div class="h-1 bg-slate-100 rounded-full overflow-hidden">
                                                                    <div class="h-full bg-emerald-500 rounded-full" :style="'width: ' + Math.round((task.checklists.filter(c => c.isDone).length / task.checklists.length) * 100) + '%'"></div>
                                                                </div>
                                                                <template x-if="checklistPicSummary(task).length > 0">
                                                                    <div class="flex items-center gap-1 flex-wrap pt-0.5">
                                                                        <span class="text-[9px] text-slate-400 mr-0.5">PIC Todo:</span>
                                                                        <template x-for="p in checklistPicSummary(task)" :key="p.picId">
                                                                            <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-md bg-blue-50 text-blue-700 text-[9px] font-semibold" :title="p.name + ' (' + p.done + '/' + p.total + ' todo)'">
                                                                                <span x-text="p.initials"></span>
                                                                                <span class="text-blue-400" x-text="p.done + '/' + p.total"></span>
                                                                            </span>
                                                                        </template>
                                                                    </div>
                                                                </template>
                                                            </div>
                                                        </template>

                                                        <div class="flex items-center justify-between gap-2 pt-2 border-t border-slate-100 text-[10px] text-slate-500">
                                                            <div class="flex items-center gap-1.5 min-w-0">
                                                                <span class="w-5 h-5 rounded-full bg-slate-200 text-slate-700 font-bold text-[9px] grid place-items-center shrink-0" x-text="task.picInitials || '-'"></span>
                                                                <span class="truncate font-medium" x-text="task.picName || 'Tanpa PIC'"></span>
                                                            </div>
                                                            <span class="shrink-0 font-medium" x-text="task.dueDate ? formatDate(task.dueDate) : (task.startDate ? formatDate(task.startDate) : 'Tanpa jadwal')"></span>
                                                        </div>
                                                    </div>
                                                </template>
                                            </div>

                                            <button type="button" @click="openNewTask(statusKey)" class="mt-2.5 w-full flex items-center gap-1.5 px-2 py-2 rounded-xl text-xs font-semibold text-slate-500 hover:text-slate-800 hover:bg-slate-200/70 transition-colors">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                                                Tambah tugas
                                            </button>
                                        </section>
                                    </template>
                                </div>
                            </div>
                        </template>

                        {{-- 2. TIMELINE VIEW (GANTT) --}}
                        <template x-if="view === 'timeline'">
                            <div class="space-y-4">
                                <div class="bg-white border border-slate-200/80 rounded-2xl shadow-sm overflow-hidden">
                                    <div class="overflow-x-auto">
                                        <div class="min-w-[920px]">
                                            {{-- Timeline Header --}}
                                            <div class="grid border-b border-slate-200 bg-slate-50/80" style="grid-template-columns: 240px minmax(0, 1fr)">
                                                <div class="px-4 py-3 text-xs font-bold text-slate-700 border-r border-slate-200 flex items-center justify-between">
                                                    <span>Kartu & PIC</span>
                                                    <span class="text-[10px] font-medium text-slate-400" x-text="scheduledTimelineTasks.length + ' terjadwal'"></span>
                                                </div>
                                                <div class="grid" :style="'grid-template-columns: repeat(' + timelineDays + ', minmax(0, 1fr))'">
                                                    <template x-for="d in timelineDates" :key="d.iso">
                                                        <div class="py-2 text-center border-r border-slate-100 last:border-r-0" :class="d.isToday ? 'bg-blue-50/90' : (d.isWeekend ? 'bg-slate-100/60' : '')">
                                                            <div class="text-[9px] uppercase font-semibold" :class="d.isToday ? 'text-blue-600' : 'text-slate-400'" x-text="d.weekday"></div>
                                                            <div class="text-xs font-bold mt-0.5" :class="d.isToday ? 'text-blue-700' : 'text-slate-700'" x-text="d.dayNum"></div>
                                                        </div>
                                                    </template>
                                                </div>
                                            </div>

                                            {{-- Timeline Rows --}}
                                            <template x-if="scheduledTimelineTasks.length === 0">
                                                <div class="p-10 text-center text-sm text-slate-500">
                                                    Belum ada kartu yang memiliki Tanggal Mulai atau Tenggat. Klik kartu di bawah untuk menambahkan jadwal.
                                                </div>
                                            </template>

                                            <template x-for="task in scheduledTimelineTasks" :key="task.id">
                                                <div class="grid border-b border-slate-100 hover:bg-slate-50/60 transition-colors" style="grid-template-columns: 240px minmax(0, 1fr)">
                                                    <button type="button" @click="openTask(task)" class="px-4 py-3 text-left border-r border-slate-200 flex items-center gap-2.5 min-w-0">
                                                        <span class="w-2 h-2 rounded-full shrink-0" :class="statusInfo(task.status).dot"></span>
                                                        <div class="min-w-0 flex-1">
                                                            <div class="text-xs font-semibold text-slate-900 truncate" x-text="task.title"></div>
                                                            <div class="text-[10px] text-slate-500 flex items-center gap-1.5 mt-0.5">
                                                                <span x-text="task.picName || 'Tanpa PIC'"></span>
                                                                <template x-if="task.checklists.length > 0">
                                                                    <span class="text-emerald-600 font-semibold" x-text="'· ' + task.checklists.filter(c => c.isDone).length + '/' + task.checklists.length + ' todo'"></span>
                                                                </template>
                                                            </div>
                                                        </div>
                                                    </button>

                                                    <div class="relative py-2.5 px-0 flex items-center">
                                                        {{-- Background Grid Columns --}}
                                                        <div class="absolute inset-0 grid pointer-events-none" :style="'grid-template-columns: repeat(' + timelineDays + ', minmax(0, 1fr))'">
                                                            <template x-for="d in timelineDates" :key="d.iso">
                                                                <div class="border-r border-slate-100/80 last:border-r-0 h-full" :class="d.isToday ? 'bg-blue-50/50 border-x border-blue-200/60' : (d.isWeekend ? 'bg-slate-50/70' : '')"></div>
                                                            </template>
                                                        </div>

                                                        {{-- Task Timeline Bar --}}
                                                        <template x-if="timelineBarStyle(task)">
                                                            <button
                                                                type="button"
                                                                @click="openTask(task)"
                                                                :style="timelineBarStyle(task)"
                                                                :class="statusInfo(task.status).bar"
                                                                class="relative z-10 h-8 rounded-lg text-white px-2.5 flex items-center justify-between gap-2 shadow-sm hover:opacity-95 transition-opacity overflow-hidden text-left"
                                                                :title="task.title + ' (' + formatDate(task.startDate || task.dueDate) + ' - ' + formatDate(task.dueDate || task.startDate) + ')'"
                                                            >
                                                                <span class="text-[11px] font-semibold truncate" x-text="task.title"></span>
                                                                <span class="text-[10px] font-bold bg-white/20 px-1.5 py-0.5 rounded shrink-0" x-text="task.picInitials || 'PIC'"></span>
                                                            </button>
                                                        </template>

                                                        <template x-if="!timelineBarStyle(task)">
                                                            <span class="relative z-10 px-3 text-[10px] text-slate-400 italic" x-text="'Di luar rentang (' + formatDate(task.startDate || task.dueDate) + ')'"></span>
                                                        </template>
                                                    </div>
                                                </div>
                                            </template>
                                        </div>
                                    </div>
                                </div>

                                {{-- Unscheduled Tasks --}}
                                <template x-if="unscheduledTimelineTasks.length > 0">
                                    <div class="bg-white border border-slate-200/80 rounded-2xl p-4 shadow-sm">
                                        <h3 class="text-xs font-bold text-slate-700 mb-2.5">Belum Dijadwalkan (<span x-text="unscheduledTimelineTasks.length"></span>)</h3>
                                        <div class="flex flex-wrap gap-2">
                                            <template x-for="task in unscheduledTimelineTasks" :key="task.id">
                                                <button type="button" @click="openTask(task)" class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl border border-slate-200 bg-slate-50 hover:bg-white text-xs font-medium text-slate-700">
                                                    <span class="w-2 h-2 rounded-full" :class="statusInfo(task.status).dot"></span>
                                                    <span x-text="task.title"></span>
                                                    <span class="text-[10px] text-blue-600 font-semibold">+ Atur Tanggal</span>
                                                </button>
                                            </template>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </template>

                        {{-- 3. LIST VIEW --}}
                        <template x-if="view === 'list'">
                            <div class="bg-white border border-slate-200/80 rounded-2xl shadow-sm overflow-hidden">
                                <div class="overflow-x-auto">
                                    <table class="w-full text-left border-collapse text-xs">
                                        <thead>
                                            <tr class="border-b border-slate-200 bg-slate-50/70 text-[11px] font-semibold text-slate-500 uppercase tracking-wider">
                                                <th class="py-3 px-4">Kartu</th>
                                                <th class="py-3 px-4">Status</th>
                                                <th class="py-3 px-4">PIC Utama & Todo</th>
                                                <th class="py-3 px-4">Prioritas</th>
                                                <th class="py-3 px-4">Jadwal</th>
                                                <th class="py-3 px-4">Todo</th>
                                                <th class="py-3 px-4 text-right">Aksi</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-slate-100">
                                            <template x-if="filteredTasks.length === 0">
                                                <tr>
                                                    <td colspan="7" class="py-10 text-center text-slate-500">Tidak ada kartu yang cocok dengan filter.</td>
                                                </tr>
                                            </template>
                                            <template x-for="task in filteredTasks" :key="task.id">
                                                <tr class="hover:bg-slate-50/70 transition-colors">
                                                    <td class="py-3 px-4">
                                                        <button type="button" @click="openTask(task)" class="font-semibold text-slate-900 hover:text-blue-600 text-left" x-text="task.title"></button>
                                                    </td>
                                                    <td class="py-3 px-4">
                                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg font-semibold text-[11px]" :class="statusInfo(task.status).badge">
                                                            <span class="w-1.5 h-1.5 rounded-full" :class="statusInfo(task.status).dot"></span>
                                                            <span x-text="statusInfo(task.status).label"></span>
                                                        </span>
                                                    </td>
                                                    <td class="py-3 px-4">
                                                        <div class="font-medium text-slate-800" x-text="task.picName || 'Tanpa PIC'"></div>
                                                        <template x-if="checklistPicSummary(task).length > 0">
                                                            <div class="text-[10px] text-slate-500 mt-0.5">
                                                                Todo: <span x-text="checklistPicSummary(task).map(p => p.name + ' (' + p.done + '/' + p.total + ')').join(', ')"></span>
                                                            </div>
                                                        </template>
                                                    </td>
                                                    <td class="py-3 px-4">
                                                        <span class="px-2 py-0.5 rounded-md font-semibold text-[11px]" :class="priorityInfo(task.priority).badge" x-text="priorityInfo(task.priority).label"></span>
                                                    </td>
                                                    <td class="py-3 px-4 text-slate-600 whitespace-nowrap">
                                                        <span x-text="(task.startDate ? formatDate(task.startDate) : '-') + ' → ' + (task.dueDate ? formatDate(task.dueDate) : '-')"></span>
                                                    </td>
                                                    <td class="py-3 px-4 font-semibold text-slate-700" x-text="task.checklists.length ? task.checklists.filter(c => c.isDone).length + '/' + task.checklists.length : '-'"></td>
                                                    <td class="py-3 px-4 text-right">
                                                        <button type="button" @click="askDeleteTask(task)" class="p-1.5 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50" title="Hapus">
                                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                                        </button>
                                                    </td>
                                                </tr>
                                            </template>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </template>

                        {{-- 4. ACTIVITY VIEW --}}
                        <template x-if="view === 'activity'">
                            <div class="bg-white border border-slate-200/80 rounded-2xl p-5 shadow-sm">
                                <h2 class="text-base font-bold text-slate-900 mb-4">Riwayat Aktivitas Board</h2>
                                <template x-if="boardActivities.length === 0">
                                    <p class="text-sm text-slate-500">Belum ada aktivitas tercatat di board ini.</p>
                                </template>
                                <div class="divide-y divide-slate-100">
                                    <template x-for="act in boardActivities" :key="act.id">
                                        <div class="py-3 flex items-start gap-3">
                                            <span class="w-7 h-7 rounded-full bg-slate-100 text-slate-700 text-[10px] font-bold grid place-items-center shrink-0 mt-0.5" x-text="act.actorInitials"></span>
                                            <div class="min-w-0 flex-1">
                                                <div class="text-xs font-bold text-slate-900" x-text="act.actor"></div>
                                                <p class="text-xs text-slate-600 mt-0.5 whitespace-pre-wrap break-words" x-text="act.message"></p>
                                                <div class="text-[10px] text-slate-400 mt-1" x-text="formatTime(act.createdAt)"></div>
                                            </div>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </template>

                        {{-- 5. REPORT VIEW --}}
                        <template x-if="view === 'report'">
                            <div class="bg-white border border-slate-200/80 rounded-2xl p-5 shadow-sm space-y-4">
                                <div class="flex items-center justify-between gap-3">
                                    <div>
                                        <h2 class="text-base font-bold text-slate-900">Laporan Siap Salin (WhatsApp)</h2>
                                        <p class="text-xs text-slate-500 mt-0.5">Ringkasan seluruh kartu, PIC utama, dan PIC setiap item todo list.</p>
                                    </div>
                                    <button type="button" @click="copyReport()" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-slate-900 text-white text-xs font-semibold hover:bg-slate-800">
                                        Salin Laporan
                                    </button>
                                </div>
                                <pre class="bg-slate-50 border border-slate-200 rounded-xl p-4 text-xs text-slate-800 whitespace-pre-wrap font-mono leading-relaxed" x-text="loadingReport ? 'Menyiapkan laporan...' : reportText"></pre>
                            </div>
                        </template>
                    </div>
                </template>
            </div>

            {{-- ================= NON-MODAL SLIDE-OVER TASK INSPECTOR ================= --}}
            <aside
                x-show="inspectorOpen && taskForm"
                x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="opacity-0 translate-x-4"
                x-transition:enter-end="opacity-100 translate-x-0"
                x-transition:leave="transition ease-in duration-150"
                x-transition:leave-start="opacity-100 translate-x-0"
                x-transition:leave-end="opacity-0 translate-x-4"
                class="w-full lg:w-[440px] shrink-0 bg-white border border-slate-200 rounded-2xl shadow-lg lg:sticky lg:top-20 max-h-[calc(100vh-6rem)] overflow-y-auto"
            >
                <template x-if="taskForm">
                    <div class="p-5 space-y-5">
                        {{-- Sticky Inspector Header --}}
                        <div class="flex items-center justify-between gap-2 pb-3 border-b border-slate-100">
                            <h2 class="text-base font-bold text-slate-900" x-text="taskForm.id ? 'Detail Kartu' : 'Kartu Baru'"></h2>
                            <div class="flex items-center gap-1">
                                <template x-if="selectedTask">
                                    <button type="button" @click="askDeleteTask(selectedTask)" class="p-1.5 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50" title="Hapus Kartu">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                    </button>
                                </template>
                                <button type="button" @click="closeInspector()" class="p-1.5 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100" title="Tutup (Esc)">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                </button>
                            </div>
                        </div>

                        <form @submit.prevent="saveTask()" class="space-y-4">
                            <div>
                                <label class="block text-[11px] font-semibold text-slate-600 mb-1">Judul Kartu</label>
                                <input x-ref="taskTitleInput" type="text" x-model="taskForm.title" required maxlength="255" placeholder="Apa yang perlu dikerjakan?" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm font-semibold text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/15">
                            </div>

                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-[11px] font-semibold text-slate-600 mb-1">Status</label>
                                    <select x-model="taskForm.status" class="w-full rounded-xl border border-slate-200 px-2.5 py-2 text-xs bg-white">
                                        <template x-for="(label, key) in snapshot.statuses" :key="key">
                                            <option :value="key" x-text="label"></option>
                                        </template>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-[11px] font-semibold text-slate-600 mb-1">PIC Utama Kartu</label>
                                    <select x-model="taskForm.picId" class="w-full rounded-xl border border-slate-200 px-2.5 py-2 text-xs bg-white">
                                        <option value="">Belum ditentukan</option>
                                        <template x-for="m in snapshot.teamMembers" :key="m.id">
                                            <option :value="String(m.id)" x-text="m.name"></option>
                                        </template>
                                    </select>
                                </div>
                            </div>

                            <div class="grid grid-cols-3 gap-2.5">
                                <div>
                                    <label class="block text-[11px] font-semibold text-slate-600 mb-1">Prioritas</label>
                                    <select x-model="taskForm.priority" class="w-full rounded-xl border border-slate-200 px-2 py-2 text-xs bg-white">
                                        <template x-for="(label, key) in snapshot.priorities" :key="key">
                                            <option :value="key" x-text="label"></option>
                                        </template>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-[11px] font-semibold text-slate-600 mb-1">Tgl Mulai</label>
                                    <input type="date" x-model="taskForm.startDate" class="w-full rounded-xl border border-slate-200 px-2 py-2 text-xs bg-white">
                                </div>
                                <div>
                                    <label class="block text-[11px] font-semibold text-slate-600 mb-1">Tenggat</label>
                                    <input type="date" x-model="taskForm.dueDate" class="w-full rounded-xl border border-slate-200 px-2 py-2 text-xs bg-white">
                                </div>
                            </div>

                            <div>
                                <label class="block text-[11px] font-semibold text-slate-600 mb-1">Deskripsi</label>
                                <textarea x-model="taskForm.description" rows="3" maxlength="15000" placeholder="Tambahkan detail, link referensi, atau catatan pengerjaan..." class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs text-slate-800 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/15"></textarea>
                            </div>

                            {{-- TODO LIST WITH PER-ITEM PIC --}}
                            <div class="pt-3 border-t border-slate-100 space-y-2.5">
                                <div class="flex items-center justify-between">
                                    <span class="text-xs font-bold text-slate-800">
                                        Todo List & PIC
                                        <span class="text-slate-400 font-medium ml-1" x-text="taskForm.checklists.filter(c => c.isDone).length + '/' + taskForm.checklists.length"></span>
                                    </span>
                                    <button type="button" @click="addChecklistItem()" class="text-xs font-semibold text-blue-600 hover:text-blue-700">+ Tambah Todo</button>
                                </div>

                                <div class="space-y-2">
                                    <template x-for="(item, idx) in taskForm.checklists" :key="idx">
                                        <div class="bg-slate-50 border border-slate-200/80 rounded-xl p-2.5 space-y-2">
                                            <div class="flex items-center gap-2">
                                                <input type="checkbox" :checked="item.isDone" @change="toggleSavedChecklist(item, idx)" class="rounded border-slate-300 text-slate-900 focus:ring-slate-900">
                                                <input type="text" x-model="item.title" maxlength="255" placeholder="Nama item todo..." :class="item.isDone ? 'line-through text-slate-400' : 'text-slate-800'" class="flex-1 min-w-0 bg-white rounded-lg border border-slate-200 px-2.5 py-1 text-xs">
                                                <button type="button" @click="removeChecklistItem(idx)" class="p-1 text-slate-400 hover:text-rose-600" title="Hapus item">
                                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                                </button>
                                            </div>
                                            <div class="grid grid-cols-2 gap-2 pl-6">
                                                <select x-model="item.picId" class="w-full rounded-lg border border-slate-200 bg-white px-2 py-1 text-[11px] text-slate-700">
                                                    <option value="">PIC Todo (opsional)</option>
                                                    <template x-for="m in snapshot.teamMembers" :key="m.id">
                                                        <option :value="String(m.id)" x-text="'PIC: ' + m.name"></option>
                                                    </template>
                                                </select>
                                                <input type="date" x-model="item.dueDate" class="w-full rounded-lg border border-slate-200 bg-white px-2 py-1 text-[11px] text-slate-700" title="Tenggat item todo">
                                            </div>
                                        </div>
                                    </template>
                                </div>
                            </div>

                            <div>
                                <label class="block text-[11px] font-semibold text-slate-600 mb-1">Label (pisahkan dengan koma)</label>
                                <input type="text" x-model="taskForm.labelsText" placeholder="Contoh: QC, Payroll, Urgent" class="w-full rounded-xl border border-slate-200 px-3 py-1.5 text-xs">
                            </div>

                            <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2">
                                <button type="button" @click="closeInspector()" class="px-3.5 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-600 hover:bg-slate-50">Tutup</button>
                                <button type="submit" :disabled="savingTask" class="px-4 py-2 rounded-xl bg-slate-900 text-white text-xs font-semibold hover:bg-slate-800 disabled:opacity-50" x-text="savingTask ? 'Menyimpan...' : 'Simpan Kartu'"></button>
                            </div>
                        </form>

                        {{-- Comments & Activity History (Progressive Disclosure) --}}
                        <template x-if="selectedTask">
                            <div class="pt-3 border-t border-slate-100 space-y-3">
                                <h3 class="text-xs font-bold text-slate-800">Catatan & Diskusi</h3>

                                <div class="space-y-2.5 max-h-48 overflow-y-auto">
                                    <template x-if="selectedTask.comments.length === 0">
                                        <p class="text-[11px] text-slate-400">Belum ada catatan pada kartu ini.</p>
                                    </template>
                                    <template x-for="cm in selectedTask.comments" :key="cm.id">
                                        <div class="flex items-start gap-2.5 text-xs">
                                            <span class="w-6 h-6 rounded-full bg-slate-100 text-slate-700 text-[9px] font-bold grid place-items-center shrink-0" x-text="cm.userInitials"></span>
                                            <div class="min-w-0 flex-1 bg-slate-50 rounded-xl p-2.5 border border-slate-100">
                                                <div class="flex items-center justify-between gap-2">
                                                    <span class="font-bold text-slate-900 text-[11px]" x-text="cm.userName"></span>
                                                    <span class="text-[10px] text-slate-400" x-text="formatTime(cm.createdAt)"></span>
                                                </div>
                                                <p class="text-slate-700 mt-1 whitespace-pre-wrap break-words" x-text="cm.body"></p>
                                            </div>
                                        </div>
                                    </template>
                                </div>

                                <form @submit.prevent="addComment()" class="flex gap-2">
                                    <input type="text" x-model="commentBody" required placeholder="Tulis catatan..." class="flex-1 min-w-0 rounded-xl border border-slate-200 px-3 py-1.5 text-xs">
                                    <button type="submit" :disabled="savingComment" class="px-3 py-1.5 rounded-xl bg-blue-600 text-white text-xs font-semibold hover:bg-blue-700">Kirim</button>
                                </form>

                                <details class="pt-2 border-t border-slate-100">
                                    <summary class="text-xs font-semibold text-slate-600 cursor-pointer select-none">
                                        Riwayat Aktivitas Kartu (<span x-text="selectedTaskActivities.length"></span>)
                                    </summary>
                                    <div class="mt-2 space-y-2 max-h-40 overflow-y-auto">
                                        <template x-for="act in selectedTaskActivities" :key="act.id">
                                            <div class="text-[11px] text-slate-600 border-l-2 border-slate-200 pl-2.5 py-0.5">
                                                <span class="font-semibold text-slate-800" x-text="act.actor"></span>:
                                                <span x-text="act.message"></span>
                                                <div class="text-[10px] text-slate-400" x-text="formatTime(act.createdAt)"></div>
                                            </div>
                                        </template>
                                    </div>
                                </details>
                            </div>
                        </template>
                    </div>
                </template>
            </aside>
        </div>

        {{-- BOARD CREATE / EDIT MODAL --}}
        <div x-show="boardModalOpen" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 backdrop-blur-xs p-4">
            <div @click.outside="boardModalOpen = false" class="bg-white border border-slate-200 rounded-2xl shadow-xl w-full max-w-md p-6 space-y-4">
                <div class="flex items-center justify-between">
                    <h2 class="text-lg font-bold text-slate-900" x-text="boardForm.id ? 'Pengaturan Board' : 'Buat Board Baru'"></h2>
                    <button type="button" @click="boardModalOpen = false" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <form @submit.prevent="saveBoard()" class="space-y-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Board</label>
                        <input type="text" x-model="boardForm.name" required maxlength="180" placeholder="Contoh: Operasional Harian Admin" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Deskripsi</label>
                        <textarea x-model="boardForm.description" rows="2" maxlength="2000" placeholder="Fokus pekerjaan board ini..." class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs"></textarea>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Warna Aksen</label>
                        <select x-model="boardForm.color" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs bg-white">
                            <option value="blue">Biru</option>
                            <option value="indigo">Indigo</option>
                            <option value="emerald">Hijau Emerald</option>
                            <option value="amber">Amber</option>
                            <option value="rose">Rose</option>
                            <option value="slate">Slate Monokrom</option>
                        </select>
                    </div>
                    <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                        <button type="button" @click="boardModalOpen = false" class="px-4 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-600 hover:bg-slate-50">Batal</button>
                        <button type="submit" :disabled="savingBoard" class="px-4 py-2 rounded-xl bg-slate-900 text-white text-xs font-semibold hover:bg-slate-800" x-text="savingBoard ? 'Menyimpan...' : 'Simpan Board'"></button>
                    </div>
                </form>
            </div>
        </div>

        {{-- SAFE DELETE CONFIRMATION DIALOG (Default focus on Batal) --}}
        <div x-show="confirmDialog.open" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 backdrop-blur-xs p-4">
            <div @click.outside="closeConfirm()" class="bg-white border border-slate-200 rounded-2xl shadow-2xl w-full max-w-sm p-6">
                <div class="w-10 h-10 rounded-xl bg-rose-50 text-rose-600 grid place-items-center mb-4">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                </div>
                <h2 class="text-lg font-extrabold text-slate-900" x-text="confirmDialog.title"></h2>
                <p class="text-sm font-semibold text-slate-700 mt-1" x-text="confirmDialog.message"></p>
                <p class="text-xs text-slate-500 mt-1.5 leading-relaxed" x-text="confirmDialog.detail"></p>
                <div class="flex items-center justify-end gap-2 mt-6 pt-4 border-t border-slate-100">
                    <button x-ref="confirmCancelBtn" type="button" @click="closeConfirm()" class="px-4 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-700 hover:bg-slate-50">Batal</button>
                    <button type="button" @click="runConfirm()" class="px-4 py-2 rounded-xl bg-rose-600 text-white text-xs font-semibold hover:bg-rose-700">Hapus</button>
                </div>
            </div>
        </div>

        {{-- TOAST --}}
        <div
            x-show="toast.visible"
            x-transition
            :class="toast.isError ? 'bg-rose-700' : 'bg-slate-900'"
            class="fixed bottom-6 left-1/2 -translate-x-1/2 z-50 px-4 py-2.5 rounded-xl text-white text-xs font-semibold shadow-lg"
            x-text="toast.message"
        ></div>
    </div>
</x-app-layout>
