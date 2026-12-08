export default function createAdminTaskBoard(config) {
    const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content || '';

    const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#39;',
    }[c]));

    const statusMeta = {
        backlog: { label: 'Development', dot: 'bg-slate-400', bar: 'bg-slate-600', badge: 'bg-slate-100 text-slate-700' },
        ready: { label: 'Siap', dot: 'bg-sky-500', bar: 'bg-sky-600', badge: 'bg-sky-50 text-sky-700' },
        in_progress: { label: 'Dikerjakan', dot: 'bg-blue-600', bar: 'bg-blue-600', badge: 'bg-blue-50 text-blue-700' },
        review: { label: 'Perlu Review', dot: 'bg-violet-500', bar: 'bg-violet-600', badge: 'bg-violet-50 text-violet-700' },
        done: { label: 'Selesai', dot: 'bg-emerald-500', bar: 'bg-emerald-600', badge: 'bg-emerald-50 text-emerald-700' },
        blocked: { label: 'Terhambat', dot: 'bg-amber-600', bar: 'bg-amber-600', badge: 'bg-amber-50 text-amber-800' },
    };

    const priorityMeta = {
        low: { label: 'Rendah', dot: 'bg-slate-300', badge: 'bg-slate-100 text-slate-600' },
        normal: { label: 'Normal', dot: 'bg-blue-400', badge: 'bg-blue-50 text-blue-700' },
        high: { label: 'Tinggi', dot: 'bg-orange-500', badge: 'bg-orange-50 text-orange-700' },
        urgent: { label: 'Mendesak', dot: 'bg-rose-600', badge: 'bg-rose-50 text-rose-700' },
    };

    const boardColors = {
        blue: 'from-blue-600 to-indigo-600',
        indigo: 'from-indigo-600 to-violet-600',
        emerald: 'from-emerald-600 to-teal-600',
        amber: 'from-amber-500 to-orange-600',
        rose: 'from-rose-500 to-pink-600',
        slate: 'from-slate-700 to-slate-900',
    };

    const motionEnabled = () =>
        typeof Element.prototype.animate === 'function' &&
        !window.matchMedia?.('(prefers-reduced-motion: reduce)').matches;

    function captureCards(root) {
        const positions = new Map();
        if (!motionEnabled() || !root) return positions;
        root.querySelectorAll('[data-task-card]').forEach((card) => {
            positions.set(card.dataset.taskCard, card.getBoundingClientRect());
        });
        return positions;
    }

    function moveCards(root, positions, origins = new Map()) {
        if (!motionEnabled() || !root || (!positions.size && !origins.size)) return;
        root.querySelectorAll('[data-task-card]').forEach((card) => {
            const id = card.dataset.taskCard;
            const old = origins.get(id) || positions.get(id);
            const rect = card.getBoundingClientRect();
            if (!old) {
                card.animate(
                    [{ opacity: 0, transform: 'translateY(12px) scale(.98)' }, { opacity: 1, transform: 'translateY(0) scale(1)' }],
                    { duration: 260, easing: 'cubic-bezier(.16,1,.3,1)' }
                );
                return;
            }
            const dx = old.left - rect.left;
            const dy = old.top - rect.top;
            if (Math.abs(dx) + Math.abs(dy) < 1) return;
            card.style.position = 'relative';
            card.style.zIndex = '10';
            const anim = card.animate(
                [
                    { transform: `translate(${dx}px, ${dy}px)`, boxShadow: '0 12px 28px rgba(15,23,42,.14)' },
                    { transform: 'translate(0, 0)', boxShadow: '0 1px 3px rgba(15,23,42,.05)' },
                ],
                { duration: 380, easing: 'cubic-bezier(.16,1,.3,1)' }
            );
            anim.finished.finally(() => {
                card.style.position = '';
                card.style.zIndex = '';
            });
        });
    }

    async function apiRequest(url, options = {}) {
        const res = await fetch(url, {
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrf(),
                ...(options.headers || {}),
            },
            ...options,
        });
        const data = await res.json().catch(() => ({}));
        if (!res.ok) {
            const firstError = data?.errors ? Object.values(data.errors).flat()[0] : null;
            throw new Error(firstError || data?.message || 'Terjadi kesalahan pada server.');
        }
        return data;
    }

    function formatShortDate(iso) {
        if (!iso) return 'Tanpa tenggat';
        const d = new Date(`${iso}T00:00:00`);
        if (Number.isNaN(d.getTime())) return iso;
        return d.toLocaleDateString('id-ID', { day: 'numeric', month: 'short' });
    }

    function formatDateTime(iso) {
        if (!iso) return '';
        const d = new Date(iso);
        if (Number.isNaN(d.getTime())) return iso;
        return d.toLocaleString('id-ID', {
            timeZone: 'Asia/Makassar',
            day: 'numeric',
            month: 'short',
            hour: '2-digit',
            minute: '2-digit',
        }) + ' WITA';
    }

    function addDays(date, days) {
        const copy = new Date(date.getTime());
        copy.setDate(copy.getDate() + days);
        return copy;
    }

    function toIsoDate(date) {
        const y = date.getFullYear();
        const m = String(date.getMonth() + 1).padStart(2, '0');
        const d = String(date.getDate()).padStart(2, '0');
        return `${y}-${m}-${d}`;
    }

    return {
        snapshot: config.initialSnapshot,
        routes: config.routes,
        boardId: null,
        view: 'overview', // overview | board | timeline | list | activity | report
        searchQuery: '',
        filterPic: '',
        filterPriority: '',
        inspectorOpen: false,
        editingTaskId: null,
        taskForm: null,
        commentBody: '',
        savingTask: false,
        savingComment: false,
        reportText: '',
        loadingReport: false,
        boardModalOpen: false,
        boardForm: { id: null, name: '', description: '', color: 'blue' },
        savingBoard: false,
        confirmDialog: { open: false, title: '', message: '', detail: '', onConfirm: null },
        toast: { visible: false, message: '', isError: false, timer: null },
        dragTaskId: null,
        dragOrigin: null,
        timelineStartIso: toIsoDate(addDays(new Date(), -3)),
        timelineDays: 21,
        timelineGroupBy: 'status', // status | pic

        init() {
            const urlParams = new URLSearchParams(window.location.search);
            const bid = Number(urlParams.get('board'));
            if (bid && this.snapshot.boards.some((b) => b.id === bid)) {
                this.boardId = bid;
                this.view = ['board', 'timeline', 'list', 'activity', 'report'].includes(urlParams.get('tab'))
                    ? urlParams.get('tab')
                    : 'board';
            }
            window.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') {
                    if (this.confirmDialog.open) {
                        this.closeConfirm();
                    } else if (this.boardModalOpen) {
                        this.boardModalOpen = false;
                    } else if (this.inspectorOpen) {
                        this.closeInspector();
                    }
                }
            });
        },

        showToast(message, isError = false) {
            clearTimeout(this.toast.timer);
            this.toast.message = message;
            this.toast.isError = isError;
            this.toast.visible = true;
            this.toast.timer = setTimeout(() => {
                this.toast.visible = false;
            }, isError ? 5500 : 3500);
        },

        get currentBoard() {
            return this.snapshot.boards.find((b) => b.id === this.boardId) || null;
        },

        get boardTasks() {
            if (!this.boardId) return [];
            return this.snapshot.tasks.filter((t) => t.boardId === this.boardId);
        },

        get filteredTasks() {
            const q = this.searchQuery.trim().toLowerCase();
            const picFilter = this.filterPic ? Number(this.filterPic) : null;
            return this.boardTasks.filter((t) => {
                if (picFilter) {
                    const matchCardPic = t.picId === picFilter;
                    const matchChecklistPic = t.checklists.some((c) => c.picId === picFilter);
                    if (!matchCardPic && !matchChecklistPic) return false;
                }
                if (this.filterPriority && t.priority !== this.filterPriority) {
                    return false;
                }
                if (q) {
                    const hay = `${t.title} ${t.description} ${(t.labels || []).join(' ')} ${t.picName || ''} ${t.checklists.map((c) => `${c.title} ${c.picName || ''}`).join(' ')}`.toLowerCase();
                    if (!hay.includes(q)) return false;
                }
                return true;
            });
        },

        get boardActivities() {
            if (!this.boardId) return [];
            return this.snapshot.activities.filter((a) => a.boardId === this.boardId);
        },

        get selectedTask() {
            if (!this.editingTaskId) return null;
            return this.snapshot.tasks.find((t) => t.id === this.editingTaskId) || null;
        },

        get selectedTaskActivities() {
            if (!this.editingTaskId) return [];
            return this.snapshot.activities.filter((a) => a.taskId === this.editingTaskId);
        },

        get overviewStats() {
            const all = this.snapshot.tasks;
            return {
                boards: this.snapshot.boards.length,
                inProgress: all.filter((t) => t.status === 'in_progress').length,
                blocked: all.filter((t) => t.status === 'blocked').length,
                done: all.filter((t) => t.status === 'done').length,
            };
        },

        boardProgress(boardId) {
            const list = this.snapshot.tasks.filter((t) => t.boardId === boardId);
            const done = list.filter((t) => t.status === 'done').length;
            const total = list.length;
            const percent = total ? Math.round((done / total) * 100) : 0;
            return { done, total, percent };
        },

        checklistPicSummary(task) {
            const counts = new Map();
            for (const item of task.checklists || []) {
                if (!item.picId) continue;
                const key = item.picId;
                const cur = counts.get(key) || {
                    picId: item.picId,
                    name: item.picName || 'Admin',
                    initials: item.picInitials || 'AD',
                    total: 0,
                    done: 0,
                };
                cur.total += 1;
                if (item.isDone) cur.done += 1;
                counts.set(key, cur);
            }
            return Array.from(counts.values());
        },

        statusInfo(status) {
            return statusMeta[status] || statusMeta.backlog;
        },

        priorityInfo(priority) {
            return priorityMeta[priority] || priorityMeta.normal;
        },

        boardGradient(color) {
            return boardColors[color] || boardColors.blue;
        },

        formatDate(iso) {
            return formatShortDate(iso);
        },

        formatTime(iso) {
            return formatDateTime(iso);
        },

        syncUrl() {
            const url = new URL(window.location.href);
            if (this.boardId && this.view !== 'overview') {
                url.searchParams.set('board', String(this.boardId));
                url.searchParams.set('tab', this.view);
            } else {
                url.searchParams.delete('board');
                url.searchParams.delete('tab');
            }
            window.history.replaceState({}, '', url);
        },

        openOverview() {
            this.closeInspector();
            this.boardId = null;
            this.view = 'overview';
            this.syncUrl();
        },

        openBoard(id, tab = 'board') {
            this.closeInspector();
            this.boardId = id;
            this.view = tab;
            this.searchQuery = '';
            this.filterPic = '';
            this.filterPriority = '';
            this.syncUrl();
            if (tab === 'report') {
                this.loadReport();
            }
        },

        switchTab(tab) {
            this.closeInspector();
            this.view = tab;
            this.syncUrl();
            if (tab === 'report') {
                this.loadReport();
            }
        },

        openBoardModal(board = null) {
            if (board) {
                this.boardForm = {
                    id: board.id,
                    name: board.name,
                    description: board.description || '',
                    color: board.color || 'blue',
                };
            } else {
                this.boardForm = { id: null, name: '', description: '', color: 'blue' };
            }
            this.boardModalOpen = true;
        },

        async saveBoard() {
            if (!this.boardForm.name.trim() || this.savingBoard) return;
            this.savingBoard = true;
            try {
                const res = await apiRequest(this.routes.storeBoard, {
                    method: 'POST',
                    body: JSON.stringify(this.boardForm),
                });
                this.snapshot = res.snapshot;
                this.boardModalOpen = false;
                if (!this.boardForm.id) {
                    this.openBoard(res.board.id, 'board');
                }
                this.showToast('Board berhasil disimpan.');
            } catch (err) {
                this.showToast(err.message, true);
            } finally {
                this.savingBoard = false;
            }
        },

        askDeleteBoard(board) {
            this.confirmDialog = {
                open: true,
                title: 'Hapus Board?',
                message: `Board "${board.name}" akan dihapus permanen.`,
                detail: 'Seluruh kartu, todo list, komentar, dan riwayat aktivitas di board ini ikut terhapus.',
                onConfirm: async () => {
                    try {
                        const res = await apiRequest(this.routes.destroyBoard.replace('__BOARD__', board.id), {
                            method: 'DELETE',
                        });
                        this.snapshot = res.snapshot;
                        if (this.boardId === board.id) {
                            this.openOverview();
                        }
                        this.showToast('Board dihapus.');
                    } catch (err) {
                        this.showToast(err.message, true);
                    }
                },
            };
            this.$nextTick(() => this.$refs.confirmCancelBtn?.focus());
        },

        openNewTask(status = 'backlog') {
            if (!this.boardId) return;
            this.editingTaskId = null;
            this.commentBody = '';
            this.taskForm = {
                id: null,
                title: '',
                description: '',
                status,
                priority: 'normal',
                startDate: toIsoDate(new Date()),
                dueDate: '',
                picId: '',
                labelsText: '',
                checklists: [],
            };
            this.inspectorOpen = true;
            this.$nextTick(() => this.$refs.taskTitleInput?.focus());
        },

        openTask(task) {
            this.editingTaskId = task.id;
            this.commentBody = '';
            this.taskForm = {
                id: task.id,
                title: task.title,
                description: task.description || '',
                status: task.status,
                priority: task.priority,
                startDate: task.startDate || '',
                dueDate: task.dueDate || '',
                picId: task.picId ? String(task.picId) : '',
                labelsText: (task.labels || []).join(', '),
                checklists: (task.checklists || []).map((c) => ({
                    id: c.id,
                    title: c.title,
                    isDone: !!c.isDone,
                    picId: c.picId ? String(c.picId) : '',
                    dueDate: c.dueDate || '',
                })),
            };
            this.inspectorOpen = true;
        },

        closeInspector() {
            this.inspectorOpen = false;
            this.editingTaskId = null;
            this.taskForm = null;
        },

        addChecklistItem() {
            if (!this.taskForm) return;
            this.taskForm.checklists.push({
                id: null,
                title: '',
                isDone: false,
                picId: this.taskForm.picId || '',
                dueDate: '',
            });
        },

        removeChecklistItem(index) {
            if (!this.taskForm) return;
            this.taskForm.checklists.splice(index, 1);
        },

        async toggleSavedChecklist(item, index) {
            if (!item.id) {
                item.isDone = !item.isDone;
                return;
            }
            const prev = item.isDone;
            item.isDone = !prev;
            try {
                const res = await apiRequest(this.routes.toggleChecklist.replace('__CHECKLIST__', item.id), {
                    method: 'PATCH',
                });
                this.snapshot = res.snapshot;
                const updated = this.selectedTask?.checklists?.[index];
                if (updated) {
                    item.isDone = updated.isDone;
                }
            } catch (err) {
                item.isDone = prev;
                this.showToast(err.message, true);
            }
        },

        async saveTask() {
            if (!this.taskForm || !this.taskForm.title.trim() || this.savingTask) return;
            this.savingTask = true;
            const root = document.getElementById('kk-board-canvas');
            const positions = captureCards(root);
            const scrollLeft = root?.scrollLeft || 0;

            try {
                const payload = {
                    id: this.taskForm.id,
                    title: this.taskForm.title.trim(),
                    description: this.taskForm.description,
                    status: this.taskForm.status,
                    priority: this.taskForm.priority,
                    start_date: this.taskForm.startDate || null,
                    due_date: this.taskForm.dueDate || null,
                    pic_id: this.taskForm.picId ? Number(this.taskForm.picId) : null,
                    labels: this.taskForm.labelsText
                        .split(',')
                        .map((s) => s.trim())
                        .filter(Boolean),
                    checklists: this.taskForm.checklists
                        .filter((c) => c.title.trim() !== '')
                        .map((c) => ({
                            id: c.id || null,
                            title: c.title.trim(),
                            is_done: !!c.isDone,
                            pic_id: c.picId ? Number(c.picId) : null,
                            due_date: c.dueDate || null,
                        })),
                };

                const res = await apiRequest(this.routes.storeTask.replace('__BOARD__', this.boardId), {
                    method: 'POST',
                    body: JSON.stringify(payload),
                });
                this.snapshot = res.snapshot;
                const saved = this.snapshot.tasks.find((t) => t.id === res.taskId);
                if (saved) {
                    this.openTask(saved);
                }
                this.$nextTick(() => {
                    if (root) root.scrollLeft = scrollLeft;
                    moveCards(root, positions);
                });
                this.showToast('Kartu berhasil disimpan.');
            } catch (err) {
                this.showToast(err.message, true);
            } finally {
                this.savingTask = false;
            }
        },

        askDeleteTask(task) {
            this.confirmDialog = {
                open: true,
                title: 'Hapus Kartu?',
                message: `Kartu "${task.title}" akan dihapus permanen.`,
                detail: 'Semua todo list dan catatan di kartu ini juga akan dihapus.',
                onConfirm: async () => {
                    try {
                        const res = await apiRequest(this.routes.destroyTask.replace('__TASK__', task.id), {
                            method: 'DELETE',
                        });
                        this.snapshot = res.snapshot;
                        if (this.editingTaskId === task.id) {
                            this.closeInspector();
                        }
                        this.showToast('Kartu dihapus.');
                    } catch (err) {
                        this.showToast(err.message, true);
                    }
                },
            };
            this.$nextTick(() => this.$refs.confirmCancelBtn?.focus());
        },

        async addComment() {
            if (!this.editingTaskId || !this.commentBody.trim() || this.savingComment) return;
            this.savingComment = true;
            try {
                const res = await apiRequest(this.routes.storeComment.replace('__TASK__', this.editingTaskId), {
                    method: 'POST',
                    body: JSON.stringify({ body: this.commentBody.trim() }),
                });
                this.snapshot = res.snapshot;
                this.commentBody = '';
                this.showToast('Catatan ditambahkan.');
            } catch (err) {
                this.showToast(err.message, true);
            } finally {
                this.savingComment = false;
            }
        },

        onDragStart(event, task) {
            this.dragTaskId = task.id;
            const rect = event.currentTarget.getBoundingClientRect();
            this.dragOrigin = {
                left: rect.left,
                top: rect.top,
                offsetX: event.clientX - rect.left,
                offsetY: event.clientY - rect.top,
            };
            event.dataTransfer.effectAllowed = 'move';
            event.dataTransfer.setData('text/plain', String(task.id));
        },

        onDragOver(event) {
            event.preventDefault();
            event.currentTarget.classList.add('ring-2', 'ring-blue-500', 'bg-blue-50/70');
        },

        onDragLeave(event) {
            if (!event.currentTarget.contains(event.relatedTarget)) {
                event.currentTarget.classList.remove('ring-2', 'ring-blue-500', 'bg-blue-50/70');
            }
        },

        async onDrop(event, targetStatus) {
            event.preventDefault();
            event.currentTarget.classList.remove('ring-2', 'ring-blue-500', 'bg-blue-50/70');
            const taskId = this.dragTaskId;
            this.dragTaskId = null;
            if (!taskId) return;

            const task = this.snapshot.tasks.find((t) => t.id === taskId);
            if (!task || task.status === targetStatus) return;

            const root = document.getElementById('kk-board-canvas');
            const positions = captureCards(root);
            const origins = new Map();
            if (this.dragOrigin) {
                origins.set(String(task.id), {
                    left: event.clientX - this.dragOrigin.offsetX,
                    top: event.clientY - this.dragOrigin.offsetY,
                });
            }
            const scrollLeft = root?.scrollLeft || 0;

            // Optimistic update
            const oldStatus = task.status;
            task.status = targetStatus;
            if (this.editingTaskId === task.id && this.taskForm) {
                this.taskForm.status = targetStatus;
            }

            this.$nextTick(() => {
                if (root) root.scrollLeft = scrollLeft;
                moveCards(root, positions, origins);
            });

            try {
                const res = await apiRequest(this.routes.moveTask.replace('__TASK__', task.id), {
                    method: 'PATCH',
                    body: JSON.stringify({ status: targetStatus }),
                });
                this.snapshot = res.snapshot;
                this.showToast(`Dipindahkan ke ${this.statusInfo(targetStatus).label}.`);
            } catch (err) {
                task.status = oldStatus;
                this.showToast(err.message, true);
            }
        },

        async loadReport() {
            if (!this.boardId) return;
            this.loadingReport = true;
            try {
                const res = await apiRequest(this.routes.report.replace('__BOARD__', this.boardId));
                this.reportText = res.report;
            } catch (err) {
                this.showToast(err.message, true);
            } finally {
                this.loadingReport = false;
            }
        },

        async copyReport() {
            if (!this.reportText) return;
            try {
                await navigator.clipboard.writeText(this.reportText);
                this.showToast('Laporan disalin ke clipboard.');
            } catch {
                this.showToast('Gagal menyalin laporan.', true);
            }
        },

        closeConfirm() {
            this.confirmDialog.open = false;
            this.confirmDialog.onConfirm = null;
        },

        async runConfirm() {
            const fn = this.confirmDialog.onConfirm;
            this.closeConfirm();
            if (typeof fn === 'function') {
                await fn();
            }
        },

        // --- Timeline Helpers ---
        get timelineDates() {
            const start = new Date(`${this.timelineStartIso}T00:00:00`);
            const todayIso = toIsoDate(new Date());
            const list = [];
            for (let i = 0; i < this.timelineDays; i++) {
                const d = addDays(start, i);
                const iso = toIsoDate(d);
                list.push({
                    iso,
                    dayNum: d.getDate(),
                    weekday: d.toLocaleDateString('id-ID', { weekday: 'short' }),
                    month: d.toLocaleDateString('id-ID', { month: 'short' }),
                    isToday: iso === todayIso,
                    isWeekend: d.getDay() === 0 || d.getDay() === 6,
                });
            }
            return list;
        },

        shiftTimeline(days) {
            const d = new Date(`${this.timelineStartIso}T00:00:00`);
            this.timelineStartIso = toIsoDate(addDays(d, days));
        },

        resetTimelineToday() {
            this.timelineStartIso = toIsoDate(addDays(new Date(), -3));
        },

        get scheduledTimelineTasks() {
            return this.filteredTasks.filter((t) => t.startDate || t.dueDate);
        },

        get unscheduledTimelineTasks() {
            return this.filteredTasks.filter((t) => !t.startDate && !t.dueDate);
        },

        timelineBarStyle(task) {
            const startWindow = new Date(`${this.timelineStartIso}T00:00:00`);
            const endWindow = addDays(startWindow, this.timelineDays - 1);
            const rawStart = task.startDate ? new Date(`${task.startDate}T00:00:00`) : new Date(`${task.dueDate}T00:00:00`);
            const rawEnd = task.dueDate ? new Date(`${task.dueDate}T00:00:00`) : new Date(`${task.startDate}T00:00:00`);

            const effectiveStart = rawStart < startWindow ? startWindow : rawStart;
            const effectiveEnd = rawEnd > endWindow ? endWindow : rawEnd;

            if (effectiveEnd < startWindow || effectiveStart > endWindow) {
                return null;
            }

            const dayMs = 86400000;
            const offsetDays = Math.round((effectiveStart - startWindow) / dayMs);
            const spanDays = Math.max(1, Math.round((effectiveEnd - effectiveStart) / dayMs) + 1);
            const leftPct = (offsetDays / this.timelineDays) * 100;
            const widthPct = (spanDays / this.timelineDays) * 100;

            return `left: ${leftPct}%; width: ${widthPct}%;`;
        },
    };
}
