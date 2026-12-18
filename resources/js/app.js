import Alpine from 'alpinejs';
import { Calendar } from '@fullcalendar/core';
import dayGridPlugin from '@fullcalendar/daygrid';
import timeGridPlugin from '@fullcalendar/timegrid';
import listPlugin from '@fullcalendar/list';
import interactionPlugin from '@fullcalendar/interaction';
import msLocale from '@fullcalendar/core/locales/ms';
import Sortable from 'sortablejs';
import { Timeline } from 'frappe-gantt/timeline';
import 'frappe-gantt/timeline.css';

window.Alpine = Alpine;
window.Sortable = Sortable;

function pad(n) { return String(n).padStart(2, '0'); }
function toLocalInputValue(date, allDay) {
    const d = new Date(date);
    if (Number.isNaN(d.getTime())) return '';
    if (allDay) return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}T00:00`;
    return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}T${pad(d.getHours())}:${pad(d.getMinutes())}`;
}
function formatDateRange(start, end, allDay, locale) {
    if (!start) return '';
    const optsDate = { year: 'numeric', month: 'short', day: 'numeric' };
    const optsDateTime = { year: 'numeric', month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit' };
    const loc = locale === 'ms' ? 'ms-MY' : 'en-GB';
    const s = new Date(start);
    const e = end ? new Date(end) : null;
    if (allDay) {
        const effectiveEnd = e ? new Date(e.getTime() - 86400000) : null;
        const sStr = s.toLocaleDateString(loc, optsDate);
        if (!effectiveEnd || effectiveEnd.toDateString() === s.toDateString()) return sStr;
        return `${sStr} – ${effectiveEnd.toLocaleDateString(loc, optsDate)}`;
    }
    const sStr = s.toLocaleString(loc, optsDateTime);
    if (!e) return sStr;
    const sameDay = s.toDateString() === e.toDateString();
    if (sameDay) return `${sStr} – ${e.toLocaleTimeString(loc, { hour: '2-digit', minute: '2-digit' })}`;
    return `${sStr} – ${e.toLocaleString(loc, optsDateTime)}`;
}
function googleCalendarUrl(event) {
    const base = 'https://calendar.google.com/calendar/render?action=TEMPLATE';
    const title = encodeURIComponent(event.title || '');
    const details = encodeURIComponent(event.extendedProps?.description || '');
    const location = encodeURIComponent(event.extendedProps?.location || '');
    let dates = '';
    const start = event.start ? new Date(event.start) : null;
    const end = event.end ? new Date(event.end) : null;
    if (!start) return base;
    if (event.allDay) {
        const fmt = (d) => `${d.getFullYear()}${pad(d.getMonth() + 1)}${pad(d.getDate())}`;
        const startStr = fmt(start);
        const endDate = end ? end : new Date(start.getTime() + 86400000);
        dates = `${startStr}/${fmt(endDate)}`;
    } else {
        const fmtUtc = (d) => d.toISOString().replace(/[-:]/g, '').replace(/\.\d{3}Z$/, 'Z');
        const endDate = end || new Date(start.getTime() + 3600000);
        dates = `${fmtUtc(start)}/${fmtUtc(endDate)}`;
    }
    return `${base}&text=${title}&dates=${encodeURIComponent(dates)}&details=${details}&location=${location}`;
}
function initCalendar() {
    const el = document.getElementById('layersoft-calendar');
    if (!el || el.dataset.initialized === '1') return;
    el.dataset.initialized = '1';

    // Jika navigasi SPA memasang semula halaman, bersihkan pendengar/instans lama.
    if (typeof window.__layersoftCalendarCleanup === 'function') {
        window.__layersoftCalendarCleanup();
        delete window.__layersoftCalendarCleanup;
    }

    const eventsUrl = el.dataset.eventsUrl;
    const locale = el.dataset.locale || 'en';
    const isAdmin = el.dataset.isAdmin === '1';
    const storeUrl = el.dataset.storeUrl;
    const updateTemplate = el.dataset.updateUrlTemplate;
    const destroyTemplate = el.dataset.destroyUrlTemplate;
    const i18n = window.__calendarI18n || {};
    const detailModal = document.getElementById('calendar-detail-modal');
    const eventModal = document.getElementById('calendar-event-modal');
    const eventForm = document.getElementById('calendar-event-form');

    const filterStorageKey = 'layersoft.calendar.filters';
    const defaultTypeFilters = {
        leave: true, meeting: true, event: true, holiday: true, deadline: true,
        project: true, milestone: true, card: false,
    };
    function loadTypeFilters() {
        try {
            const saved = JSON.parse(localStorage.getItem(filterStorageKey) || '{}');
            return { ...defaultTypeFilters, ...(saved && typeof saved === 'object' ? saved : {}) };
        } catch {
            return { ...defaultTypeFilters };
        }
    }
    let typeFilters = loadTypeFilters();
    function saveTypeFilters() {
        try { localStorage.setItem(filterStorageKey, JSON.stringify(typeFilters)); } catch { /* storan tidak tersedia */ }
    }
    function isTypeVisible(type) {
        return type ? typeFilters[type] !== false : true;
    }
    window.__layersoftCalendarGetFilters = () => ({ ...typeFilters });
    window.__layersoftCalendarSetFilters = (next) => {
        typeFilters = { ...defaultTypeFilters, ...(next || {}) };
        saveTypeFilters();
        if (!destroyed && rendered) calendar.refetchEvents();
    };

    const viewStorageKey = 'layersoft.calendar.view';
    const supportedViews = ['dayGridMonth', 'timeGridWeek', 'listMonth'];
    function savedView() {
        try {
            const view = localStorage.getItem(viewStorageKey);
            return supportedViews.includes(view) ? view : 'dayGridMonth';
        } catch {
            return 'dayGridMonth';
        }
    }
    function rememberView(view) {
        if (!supportedViews.includes(view)) return;
        try { localStorage.setItem(viewStorageKey, view); } catch { /* storan tidak tersedia */ }
    }

    let calendar = null;
    let rendered = false;
    let destroyed = false;
    let lastWidth = 0;
    let resizeObserver = null;

    const isVisible = () => el.isConnected && el.getClientRects().length > 0 && el.clientWidth > 0;

    function forceUpdateSize() {
        if (!destroyed && rendered && isVisible()) calendar.updateSize();
    }

    function renderWhenVisible() {
        // Jangan render semasa bekas disembunyikan (lebar 0) — itu punca grid runtuh.
        if (destroyed || rendered || !isVisible()) return;
        rendered = true;
        calendar.render();
        lastWidth = el.clientWidth;
        requestAnimationFrame(() => forceUpdateSize());
    }

    function refreshSize(force = false) {
        if (destroyed) return;
        if (!rendered) { renderWhenVisible(); return; }
        if (!isVisible()) return;
        const width = el.clientWidth;
        if (force || width !== lastWidth) {
            lastWidth = width;
            calendar.updateSize();
        }
    }

    function onSystemShown() {
        // Blade sudah guna $nextTick + requestAnimationFrame; satu rAF lagi
        // mengelak updateSize() sebelum layout selesai.
        requestAnimationFrame(() => refreshSize(true));
    }

    function openDetail(event) {
        if (!detailModal) return;
        const p = event.extendedProps || {};
        document.getElementById('detail-type').textContent = (i18n.types && i18n.types[p.type]) || p.type || '';
        document.getElementById('detail-title').textContent = event.title || '';
        document.getElementById('detail-when').textContent = formatDateRange(event.start, event.end, event.allDay, locale);
        const locRow = document.getElementById('detail-location-row');
        const loc = document.getElementById('detail-location');
        if (p.location) { loc.textContent = p.location; locRow.classList.remove('hidden'); } else { locRow.classList.add('hidden'); }
        const descRow = document.getElementById('detail-description-row');
        const desc = document.getElementById('detail-description');
        if (p.description) { desc.textContent = p.description; descRow.classList.remove('hidden'); } else { descRow.classList.add('hidden'); }
        document.getElementById('detail-google-link').href = googleCalendarUrl(event);
        const adminActions = document.getElementById('detail-admin-actions');
        if (isAdmin && p.can_manage && p.event_id) {
            adminActions.classList.remove('hidden'); adminActions.classList.add('flex');
            document.getElementById('detail-delete-form').action = destroyTemplate.replace('__ID__', p.event_id);
            document.getElementById('detail-edit-btn').onclick = () => { closeDetail(); openEventForm(event); };
        } else { adminActions.classList.add('hidden'); adminActions.classList.remove('flex'); }
        detailModal.classList.remove('hidden');
    }
    function closeDetail() { detailModal?.classList.add('hidden'); }
    detailModal?.querySelectorAll('[data-close-detail]').forEach(b => b.addEventListener('click', closeDetail));

    function openEventForm(eventOrDate) {
        if (!eventModal || !eventForm) return;
        const methodInput = document.getElementById('event-form-method');
        const titleEl = document.getElementById('event-modal-title');
        const isEdit = eventOrDate && eventOrDate.extendedProps && eventOrDate.extendedProps.event_id;
        eventForm.reset();
        if (isEdit) {
            const ev = eventOrDate; const p = ev.extendedProps || {};
            eventForm.action = updateTemplate.replace('__ID__', p.event_id);
            methodInput.value = 'PUT';
            titleEl.textContent = i18n.editEvent || (locale === 'ms' ? 'Kemaskini Acara' : 'Edit Event');
            document.getElementById('ev_title').value = ev.title || '';
            document.getElementById('ev_type').value = p.type || 'meeting';
            document.getElementById('ev_location').value = p.location || '';
            document.getElementById('ev_description').value = p.description || '';
            document.getElementById('ev_all_day').checked = !!ev.allDay;
            document.getElementById('ev_start_at').value = toLocalInputValue(ev.start, ev.allDay);
            let endVal = ev.end; if (ev.allDay && ev.end) endVal = new Date(ev.end.getTime() - 86400000);
            document.getElementById('ev_end_at').value = endVal ? toLocalInputValue(endVal, ev.allDay) : '';
        } else {
            eventForm.action = storeUrl; methodInput.value = 'POST';
            titleEl.textContent = i18n.addEvent || (locale === 'ms' ? 'Tambah Acara' : 'Add Event');
            const start = eventOrDate?.start || eventOrDate?.date || new Date();
            const allDay = !!(eventOrDate?.allDay);
            document.getElementById('ev_all_day').checked = allDay;
            document.getElementById('ev_start_at').value = toLocalInputValue(start, allDay);
            if (eventOrDate?.end) { let endVal = eventOrDate.end; if (allDay) endVal = new Date(endVal.getTime() - 86400000); document.getElementById('ev_end_at').value = toLocalInputValue(endVal, allDay); }
        }
        eventModal.classList.remove('hidden');
    }
    function closeEventModal() { eventModal?.classList.add('hidden'); }
    eventModal?.querySelectorAll('[data-close-event]').forEach(b => b.addEventListener('click', closeEventModal));
    function openCreateHandler() { if (!destroyed) openEventForm(null); }
    window.addEventListener('open-calendar-create', openCreateHandler);

    calendar = new Calendar(el, {
        plugins: [dayGridPlugin, timeGridPlugin, listPlugin, interactionPlugin],
        initialView: savedView(),
        locale: locale === 'ms' ? msLocale : undefined,
        firstDay: 1, height: 'auto', navLinks: true, nowIndicator: true, dayMaxEvents: true,
        headerToolbar: { left: 'prev,next today', center: 'title', right: 'dayGridMonth,timeGridWeek,listMonth' },
        buttonText: { today: i18n.today || 'Today', month: i18n.month || 'Month', week: i18n.week || 'Week', list: i18n.list || 'List' },
        noEventsText: i18n.noEvents || 'No events to display',
        events(fetchInfo, successCallback, failureCallback) {
            const url = new URL(eventsUrl, window.location.origin);
            url.searchParams.set('start', fetchInfo.startStr);
            url.searchParams.set('end', fetchInfo.endStr);
            // Card events are opt-in; propagate the toggle to the server.
            if (typeFilters.card) url.searchParams.set('include_project_cards', '1');
            fetch(url, { credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                .then(response => {
                    if (!response.ok) throw new Error('Failed to load calendar events');
                    return response.json();
                })
                .then(events => successCallback((events || []).filter(event => isTypeVisible(event?.extendedProps?.type))))
                .catch(failureCallback);
        },
        dateClick(info) { if (!isAdmin) return; openEventForm({ start: info.date, allDay: info.allDay }); },
        eventClick(info) {
            info.jsEvent.preventDefault();
            const url = info.event.url || (info.event.extendedProps && info.event.extendedProps.url);
            if (url) { window.location.href = url; return; }
            openDetail(info.event);
        },
        eventDidMount(info) { info.el.setAttribute('title', info.event.title); },
        viewDidMount(info) {
            rememberView(info.view.type);
            requestAnimationFrame(() => forceUpdateSize());
        }
    });

    window.addEventListener('calendar-system-shown', onSystemShown);
    window.addEventListener('calendar-tab-shown', onSystemShown); // event lama untuk keserasian
    window.addEventListener('resize', refreshSize);

    if (typeof ResizeObserver !== 'undefined') {
        resizeObserver = new ResizeObserver(() => refreshSize());
        resizeObserver.observe(el);
    }

    window.__layersoftCalendarCleanup = () => {
        destroyed = true;
        resizeObserver?.disconnect();
        window.removeEventListener('calendar-system-shown', onSystemShown);
        window.removeEventListener('calendar-tab-shown', onSystemShown);
        window.removeEventListener('resize', refreshSize);
        window.removeEventListener('open-calendar-create', openCreateHandler);
        delete window.__layersoftCalendarGetFilters;
        delete window.__layersoftCalendarSetFilters;
        if (rendered) calendar.destroy();
    };

    // Paparan lalai sudah kelihatan → render sekarang; jika tersembunyi,
    // ResizeObserver / event calendar-system-shown yang akan mencetusnya.
    renderWhenVisible();
}

function projectBoard(config) {
    return {
        config,
        boardLabels: config.labels || [],
        boardMembers: config.members || [],
        timelineData: config.timelineData || { board_start: null, board_end: null, lists: [], milestones: [] },
        timelineZoom: 'week',
        timelineColorBy: 'list',
        timelineCollapsed: {},
        timelineDrag: null,
        suppressBarClick: false,
        filters: { q: (config.filters?.q||''), member: (config.filters?.member||''), label: (config.filters?.label||''), due: (config.filters?.due||'') },
        newChecklistTitle: '',
        newItem: {},
        newComment: '',
        editingCommentId: null,
        editingCommentBody: '',
        toasts: [],
        toastSeq: 0,
        cardModal: { open: false, card: { id: null, title: '', description: '', member_ids: [], label_ids: [], due_at: '', is_done: false, labels: [], members: [], checklists: [], comments: [], attachments: [], activities: [] } },
        init() {
            this.initSortables();
            this.applyFilters();
            this.openFromQuery();
            if (this.config.viewMode === 'timeline') this.initTimeline();
        },
        csrf() { return this.config.csrf; },
        toast(message, type = 'success') {
            const id = ++this.toastSeq;
            const text = message || this.config.i18n?.saveError || 'Error';
            this.toasts.push({ id, message: text, type, show: true });
            setTimeout(() => this.dismissToast(id), 3500);
        },
        dismissToast(id) {
            const item = this.toasts.find(t => t.id === id);
            if (!item) return;
            item.show = false;
            setTimeout(() => { this.toasts = this.toasts.filter(t => t.id !== id); }, 200);
        },
        saved() { this.toast(this.config.i18n?.saved || 'Saved'); },
        async jsonFetch(url, options = {}) {
            const res = await fetch(url, {
                ...options,
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': this.csrf(),
                    'X-Requested-With': 'XMLHttpRequest',
                    ...(options.headers || {}),
                },
            });
            if (!res.ok) {
                let msg = this.config.i18n?.saveError || 'Error';
                try {
                    const j = await res.json();
                    const errors = j.errors ? Object.values(j.errors).flat() : [];
                    msg = errors.join(' ') || j.message || msg;
                } catch (_) {}
                throw new Error(msg);
            }
            return res.json();
        },
        openFromQuery() {
            const params = new URLSearchParams(window.location.search);
            const cardId = params.get('card');
            if (cardId) this.openCard(parseInt(cardId, 10));
        },
        applyFilters() {
            const q = (this.filters.q || '').toLowerCase().trim();
            const member = this.filters.member || '';
            const label = this.filters.label || '';
            const due = this.filters.due || '';
            const me = String(this.config.currentUserId || '');
            const url = new URL(window.location.href);
            ['q','member','label','due'].forEach(k => { const v = this.filters[k]; if (v) url.searchParams.set(k, v); else url.searchParams.delete(k); });
            window.history.replaceState({}, '', url);
            document.querySelectorAll('.board-card').forEach(el => {
                let visible = true;
                const hay = (el.dataset.search || el.dataset.title || '').toLowerCase();
                const memberIds = (el.dataset.memberIds || '').split(',').filter(Boolean);
                const labelIds = (el.dataset.labelIds || '').split(',').filter(Boolean);
                const dueBucket = el.dataset.dueBucket || 'none';
                if (q && !hay.includes(q)) visible = false;
                if (member === 'me') { if (!memberIds.includes(me)) visible = false; }
                else if (member) { if (!memberIds.includes(String(member))) visible = false; }
                if (label && !labelIds.includes(String(label))) visible = false;
                if (due && due !== dueBucket) visible = false;
                if (due === 'none' && dueBucket !== 'none') visible = false;
                el.style.display = visible ? '' : 'none';
                el.classList.toggle('opacity-40', false);
            });
            if (this.config.viewMode === 'timeline') this.refreshTimeline();
        },
        clearFilters() { this.filters = { q:'', member:'', label:'', due:'' }; this.applyFilters(); },
        // Pulihkan DOM ke kedudukan asal jika server menolak perubahan (optimistic UI rollback).
        restoreDomPosition(item, from, oldIndex, nextSibling = null) {
            if (!item || !from) return;
            const reference = nextSibling && nextSibling.parentElement === from
                ? nextSibling
                : (from.children[oldIndex] || null);
            if (item.parentElement) item.parentElement.removeChild(item);
            from.insertBefore(item, reference);
        },
        initSortables() {
            if (!this.config.canManageContent || typeof Sortable === 'undefined') return;
            const listsEl = document.getElementById('board-lists');
            if (listsEl) {
                Sortable.create(listsEl, {
                    animation: 150, handle: '.list-drag-handle', draggable: '.board-list', ghostClass: 'board-card-ghost', chosenClass: 'board-drop-active',
                    onStart: (evt) => {
                        evt.item._sortableRollback = { from: evt.from, next: evt.item.nextElementSibling };
                    },
                    onEnd: async (evt) => {
                        const snapshot = evt.item._sortableRollback || { from: evt.from, next: null };
                        const rollback = () => this.restoreDomPosition(evt.item, snapshot.from, evt.oldIndex, snapshot.next);
                        delete evt.item._sortableRollback;
                        if (evt.oldIndex === evt.newIndex) return;

                        // Backend MoveListRequest menjangka JSON: { position } — 0-based dalam senarai papan.
                        const listId = parseInt(evt.item.dataset.listId, 10);
                        if (!listId) {
                            rollback();
                            this.toast(this.config.i18n?.saveError || 'Error', 'error');
                            return;
                        }
                        try {
                            await this.jsonFetch(this.config.listMoveTemplate.replace('__ID__', listId), {
                                method: 'POST',
                                body: JSON.stringify({ position: evt.newIndex }),
                            });
                            this.saved();
                        } catch (e) {
                            rollback();
                            this.toast(e.message, 'error');
                        }
                    }
                });
            }
            document.querySelectorAll('.card-list').forEach((el) => {
                Sortable.create(el, {
                    group: 'board-cards', animation: 150, draggable: '.board-card', ghostClass: 'board-card-ghost', chosenClass: 'board-drop-active',
                    delay: 150, delayOnTouchOnly: true, touchStartThreshold: 5,
                    onStart: (evt) => {
                        evt.item._sortableRollback = { from: evt.from, next: evt.item.nextElementSibling };
                    },
                    onEnd: async (evt) => {
                        // Backend MoveCardRequest menjangka JSON: { board_list_id, position }.
                        // board_list_id = ID senarai sasaran (data-list-id pada .card-list);
                        // position = indeks 0-based kad selepas drop dalam senarai tersebut.
                        const snapshot = evt.item._sortableRollback || { from: evt.from, next: null };
                        const rollback = () => this.restoreDomPosition(evt.item, snapshot.from, evt.oldIndex, snapshot.next);
                        delete evt.item._sortableRollback;

                        const cardId = parseInt(evt.item.dataset.cardId, 10);
                        const targetEl = evt.to.closest('[data-list-id]') || evt.to;
                        const targetListId = parseInt(targetEl.dataset.listId, 10);
                        const position = evt.newIndex;
                        if (evt.from === evt.to && evt.oldIndex === position) return;

                        if (!cardId || !targetListId || !Number.isInteger(position) || position < 0) {
                            rollback();
                            this.toast(this.config.i18n?.saveError || 'Error', 'error');
                            return;
                        }

                        try {
                            await this.jsonFetch(this.config.cardMoveTemplate.replace('__ID__', cardId), {
                                method: 'POST',
                                body: JSON.stringify({ board_list_id: targetListId, position: position }),
                            });
                            evt.item.dataset.listId = String(targetListId);
                            this.updateListCounts();
                            this.saved();
                        } catch (e) {
                            rollback();
                            this.updateListCounts();
                            this.toast(e.message, 'error');
                        }
                    }
                });
            });
        },
        updateListCounts() {
            document.querySelectorAll('.board-list').forEach((list) => {
                const count = list.querySelectorAll('.card-list .board-card').length;
                const badge = list.querySelector('.rounded-full');
                if (badge) badge.textContent = count;
            });
        },
        async openCard(cardId) {
            try {
                const data = await this.jsonFetch(this.config.cardShowTemplate.replace('__ID__', cardId), { method: 'GET' });
                this.setCard(data.card);
                this.cardModal.open = true;
            } catch (e) { this.toast(e.message, 'error'); }
        },
        setCard(card) {
            this.cardModal.card = {
                ...card,
                member_ids: (card.members || []).map(m => m.id),
                label_ids: (card.labels || []).map(l => l.id),
                start_at: card.start_at || '',
                due_at: card.due_at || '',
            };
        },
        closeCard() { this.cardModal.open = false; },
        cardArchiveUrl(id) { return this.config.cardArchiveTemplate.replace('__ID__', id); },
        async saveCardField(field) {
            const c = this.cardModal.card; if (!c.id) return;
            const payload = {};
            if (field === 'title') payload.title = c.title;
            if (field === 'description') payload.description = c.description;
            if (field === 'due_at') payload.due_at = c.due_at || null;
            if (field === 'is_done') payload.is_done = !!c.is_done;
            try {
                const data = await this.jsonFetch(this.config.cardUpdateTemplate.replace('__ID__', c.id), { method: 'PATCH', body: JSON.stringify(payload) });
                this.applyCardToBoard(data.card);
                this.setCard(data.card);
                this.saved();
            } catch (e) { this.toast(e.message, 'error'); }
        },
        async saveCardDates() {
            const c = this.cardModal.card;
            if (!c.id) return;
            const payload = { start_at: c.start_at || null, due_at: c.due_at || null };
            const previous = { start_at: c.start_at, due_at: c.due_at };
            try {
                const data = await this.jsonFetch(this.config.cardDatesTemplate.replace('__ID__', c.id), {
                    method: 'PATCH',
                    body: JSON.stringify(payload),
                });
                this.applyCardToBoard(data.card);
                this.applyCardToTimeline(data.card);
                this.setCard(data.card);
                this.saved();
            } catch (e) {
                c.start_at = previous.start_at;
                c.due_at = previous.due_at;
                this.toast(e.message, 'error');
            }
        },
        async clearCardDates() {
            const c = this.cardModal.card;
            if (!c.id) return;
            c.start_at = '';
            c.due_at = '';
            await this.saveCardDates();
        },
        cardDurationText(card) {
            const start = card?.start_at;
            const due = card?.due_at;
            if (!start && !due) return '—';
            const days = card?.duration_days
                ?? (start && due ? Math.floor((new Date(due) - new Date(start)) / 86400000) + 1 : null);
            if (!days) return '—';
            return String(days);
        },
        async toggleCardMember(memberId, checked) { const ids = new Set(this.cardModal.card.member_ids || []); checked ? ids.add(memberId) : ids.delete(memberId); this.cardModal.card.member_ids = Array.from(ids); await this.syncCardArray('member_ids', this.cardModal.card.member_ids); },
        async toggleCardLabel(labelId, checked) { const ids = new Set(this.cardModal.card.label_ids || []); checked ? ids.add(labelId) : ids.delete(labelId); this.cardModal.card.label_ids = Array.from(ids); await this.syncCardArray('label_ids', this.cardModal.card.label_ids); },
        async syncCardArray(field, value) {
            const c = this.cardModal.card;
            try {
                const data = await this.jsonFetch(this.config.cardUpdateTemplate.replace('__ID__', c.id), { method: 'PATCH', body: JSON.stringify({ [field]: value }) });
                this.applyCardToBoard(data.card);
                this.setCard(data.card);
                this.saved();
            } catch (e) { this.toast(e.message, 'error'); }
        },
        // Checklist
        checklistProgressText(cl) { const items = cl.items || []; const done = items.filter(i=>i.is_done).length; return done + '/' + items.length; },
        checklistPercent(cl) { const items = cl.items || []; if (!items.length) return 0; return Math.round((items.filter(i=>i.is_done).length / items.length) * 100); },
        async addChecklist() {
            const title = (this.newChecklistTitle || '').trim(); if (!title) return;
            try { const data = await this.jsonFetch(this.config.checklistStoreTemplate.replace('__ID__', this.cardModal.card.id), { method:'POST', body: JSON.stringify({ title }) }); this.newChecklistTitle=''; this.applyCardToBoard(data.card); this.setCard(data.card); this.saved(); } catch(e){ this.toast(e.message, 'error'); }
        },
        async deleteChecklist(id) {
            if (!confirm(this.config.i18n.confirmDelete)) return;
            try { const data = await this.jsonFetch(this.config.checklistDeleteTemplate.replace('__ID__', id), { method:'DELETE' }); this.applyCardToBoard(data.card); this.setCard(data.card); this.saved(); } catch(e){ this.toast(e.message, 'error'); }
        },
        async addChecklistItem(checklistId) {
            const content = ((this.newItem[checklistId] || '')).trim(); if (!content) return;
            try { const data = await this.jsonFetch(this.config.checklistItemStoreTemplate.replace('__ID__', checklistId), { method:'POST', body: JSON.stringify({ content }) }); this.newItem[checklistId]=''; this.applyCardToBoard(data.card); this.setCard(data.card); this.saved(); } catch(e){ this.toast(e.message, 'error'); }
        },
        async toggleChecklistItem(item, checked) {
            try { const data = await this.jsonFetch(this.config.checklistItemUpdateTemplate.replace('__ID__', item.id), { method:'PATCH', body: JSON.stringify({ is_done: !!checked }) }); this.applyCardToBoard(data.card); this.setCard(data.card); this.saved(); } catch(e){ this.toast(e.message, 'error'); }
        },
        async renameChecklistItem(item, content) {
            const v = (content||'').trim(); if (!v || v === item.content) return;
            try { const data = await this.jsonFetch(this.config.checklistItemUpdateTemplate.replace('__ID__', item.id), { method:'PATCH', body: JSON.stringify({ content: v }) }); this.applyCardToBoard(data.card); this.setCard(data.card); this.saved(); } catch(e){ this.toast(e.message, 'error'); }
        },
        async deleteChecklistItem(id) {
            try { const data = await this.jsonFetch(this.config.checklistItemDeleteTemplate.replace('__ID__', id), { method:'DELETE' }); this.applyCardToBoard(data.card); this.setCard(data.card); this.saved(); } catch(e){ this.toast(e.message, 'error'); }
        },
        // Comments
        async addComment() {
            const body = (this.newComment||'').trim(); if (!body) return;
            try { const data = await this.jsonFetch(this.config.commentStoreTemplate.replace('__ID__', this.cardModal.card.id), { method:'POST', body: JSON.stringify({ body }) }); this.newComment=''; this.applyCardToBoard(data.card); this.setCard(data.card); this.saved(); } catch(e){ this.toast(e.message, 'error'); }
        },
        startEditComment(c) { this.editingCommentId = c.id; this.editingCommentBody = c.body; },
        cancelCommentEdit() { this.editingCommentId = null; this.editingCommentBody = ''; },
        async saveCommentEdit(id) {
            const body = (this.editingCommentBody||'').trim(); if (!body) return;
            try { const data = await this.jsonFetch(this.config.commentUpdateTemplate.replace('__ID__', id), { method:'PATCH', body: JSON.stringify({ body }) }); this.cancelCommentEdit(); this.applyCardToBoard(data.card); this.setCard(data.card); this.saved(); } catch(e){ this.toast(e.message, 'error'); }
        },
        async deleteComment(id) {
            if (!confirm(this.config.i18n.confirmDeleteComment || this.config.i18n.confirmDelete)) return;
            try { const data = await this.jsonFetch(this.config.commentDeleteTemplate.replace('__ID__', id), { method:'DELETE' }); this.applyCardToBoard(data.card); this.setCard(data.card); this.saved(); } catch(e){ this.toast(e.message, 'error'); }
        },
        // Attachments
        async uploadAttachment(event) {
            const file = event.target.files?.[0]; if (!file) return;
            const fd = new FormData(); fd.append('file', file);
            try {
                const res = await fetch(this.config.attachmentStoreTemplate.replace('__ID__', this.cardModal.card.id), { method:'POST', headers: { 'Accept':'application/json', 'X-CSRF-TOKEN': this.csrf(), 'X-Requested-With':'XMLHttpRequest' }, body: fd });
                if (!res.ok) { let msg='Error'; try { const j=await res.json(); msg=j.message || Object.values(j.errors||{})[0]?.[0] || msg; } catch(_){} throw new Error(msg); }
                const data = await res.json(); this.applyCardToBoard(data.card); this.setCard(data.card); this.saved();
            } catch(e){ this.toast(e.message, 'error'); }
            finally { if (this.$refs.attachmentInput) this.$refs.attachmentInput.value=''; }
        },
        async deleteAttachment(id) {
            if (!confirm(this.config.i18n.confirmDeleteAttachment || this.config.i18n.confirmDelete)) return;
            try { const data = await this.jsonFetch(this.config.attachmentDeleteTemplate.replace('__ID__', id), { method:'DELETE' }); this.applyCardToBoard(data.card); this.setCard(data.card); this.saved(); } catch(e){ this.toast(e.message, 'error'); }
        },
        activityText(a) {
            const m = a.meta || {};
            const map = (this.config.i18n && this.config.i18n.activity) || {};
            let text = (map[a.action] || a.action || '').trim();
            const parts = [];
            if (m.title) parts.push(m.title);
            if (m.from && m.to) parts.push(m.from + ' ? ' + m.to);
            if (m.file) parts.push(m.file);
            if (m.item) parts.push(m.item);
            if (m.checklist) parts.push(m.checklist);
            return ' ' + text + (parts.length ? ' ? ' + parts.join(' ? ') : '');
        },
        applyCardToBoard(card) {
            const el = document.querySelector(`.board-card[data-card-id="${card.id}"]`);
            if (!el) return;
            const title = el.querySelector('.card-title'); if (title) title.textContent = card.title;
            el.dataset.title = (card.title||'').toLowerCase();
            el.dataset.search = ((card.title||'') + ' ' + (card.description||'')).toLowerCase();
            el.dataset.memberIds = (card.members||[]).map(m=>m.id).join(',');
            el.dataset.labelIds = (card.labels||[]).map(l=>l.id).join(',');
            // due bucket
            let bucket = 'none';
            if (card.due_at) { if (card.is_overdue && !card.is_done) bucket='overdue'; else bucket='week'; }
            // better compute week on client roughly
            if (card.due_at) {
                const due = new Date(card.due_at);
                const now = new Date();
                const start = new Date(now); start.setDate(now.getDate() - ((now.getDay()+6)%7)); start.setHours(0,0,0,0);
                const end = new Date(start); end.setDate(start.getDate()+7);
                if (card.is_overdue && !card.is_done) bucket='overdue';
                else if (due >= start && due < end) bucket='week';
                else bucket='upcoming';
            } else { bucket='none'; }
            el.dataset.dueBucket = bucket;

            let labelsWrap = el.querySelector('.card-labels');
            if (labelsWrap) {
                labelsWrap.innerHTML = '';
                (card.labels || []).forEach(l => { const s = document.createElement('span'); s.className = 'inline-flex h-2.5 min-w-[2.25rem] rounded-full px-1.5'; s.style.background = l.bg; s.title = l.name || ''; labelsWrap.appendChild(s); });
                labelsWrap.classList.toggle('hidden', (card.labels || []).length === 0);
            }
            const due = el.querySelector('.card-due');
            if (due) {
                if (card.due_at_display) {
                    due.classList.remove('hidden');
                    const cls = card.is_done ? ['bg-green-100','text-green-700'] : (card.is_overdue ? ['bg-red-100','text-red-700'] : (card.is_due_soon ? ['bg-amber-100','text-amber-800'] : ['bg-gray-100','text-gray-700']));
                    due.className = 'card-due inline-flex items-center gap-1 rounded-md px-1.5 py-0.5 text-[11px] font-medium ' + cls.join(' ');
                    const txt = due.querySelector('.card-due-text'); if (txt) txt.textContent = card.due_at_display.substring(0,5);
                } else { due.classList.add('hidden'); }
            }
            // checklist
            const cl = el.querySelector('.card-checklist');
            if (cl) {
                const total = card.checklist_total || 0; const done = card.checklist_done || 0;
                if (total > 0) { cl.classList.remove('hidden'); cl.className = 'card-checklist inline-flex items-center gap-1 rounded-md px-1.5 py-0.5 ' + (done===total ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-700'); const t=cl.querySelector('.card-checklist-text'); if(t) t.textContent = done+'/'+total; }
                else { cl.classList.add('hidden'); }
            }
            const com = el.querySelector('.card-comments');
            if (com) { const n = card.comments_count||0; com.classList.toggle('hidden', n===0); const t=com.querySelector('.card-comments-text'); if(t) t.textContent=n; }
            const att = el.querySelector('.card-attachments');
            if (att) { const n = card.attachments_count||0; att.classList.toggle('hidden', n===0); const t=att.querySelector('.card-attachments-text'); if(t) t.textContent=n; }
            const membersWrap = el.querySelector('.card-members');
            if (membersWrap) {
                membersWrap.innerHTML = '';
                (card.members || []).slice(0,4).forEach(m => { const s = document.createElement('span'); s.className = 'inline-flex h-6 w-6 items-center justify-center rounded-full border border-white bg-brand-100 text-[9px] font-bold text-brand-700'; s.title = m.name; s.textContent = m.initials; membersWrap.appendChild(s); });
                membersWrap.classList.toggle('hidden', (card.members || []).length === 0);
            }
            this.applyFilters();
        },
        // ---- Timeline / Gantt (frappe-gantt/timeline) -----------------------
        timeline: null,
        timelineStyleEl: null,
        timelineDate(value) {
            if (!value) return null;
            const parts = String(value).slice(0, 10).split('-').map(Number);
            if (parts.length !== 3 || parts.some(Number.isNaN)) return null;
            return new Date(parts[0], parts[1] - 1, parts[2]);
        },
        timelineKey(date) {
            const y = date.getFullYear();
            const m = String(date.getMonth() + 1).padStart(2, '0');
            const d = String(date.getDate()).padStart(2, '0');
            return `${y}-${m}-${d}`;
        },
        timelineAddDays(date, days) {
            const copy = new Date(date.getTime());
            copy.setDate(copy.getDate() + days);
            return copy;
        },
        timelineDiffDays(from, to) {
            const a = this.timelineDate(from) || from;
            const b = this.timelineDate(to) || to;
            return Math.round((b.getTime() - a.getTime()) / 86400000);
        },
        timelinePalette(key = 'boardColors') {
            return Object.values(this.config[key] || {})
                .map(c => c?.hex || c?.color || c)
                .filter(Boolean);
        },
        escapeHtml(value) {
            return String(value ?? '').replace(/[&<>"']/g, ch => ({
                '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;',
            })[ch]);
        },
        injectTimelineStyles() {
            if (this.timelineStyleEl) return;
            const rules = [];
            this.timelinePalette('boardColors').forEach((hex, i) => {
                rules.push(`.timeline-color-list-${i}{--gantt-bar-color:${hex} !important;}`);
            });
            this.timelinePalette('labelColors').forEach((hex, i) => {
                rules.push(`.timeline-color-label-${i}{--gantt-bar-color:${hex} !important;}`);
            });
            rules.push('.timeline-milestone{--gantt-bar-color:#7c3aed !important;}');
            this.timelineStyleEl = document.createElement('style');
            this.timelineStyleEl.textContent = rules.join('\n');
            document.head.appendChild(this.timelineStyleEl);
        },
        timelineColorClass(card) {
            const palette = this.timelineColorBy === 'label'
                ? this.timelinePalette('labelColors')
                : this.timelinePalette('boardColors');
            const key = this.timelineColorBy === 'label'
                ? Number((card.label_ids || [])[0] || 0)
                : Number(card.list_id || 0);
            const index = palette.length ? key % palette.length : 0;
            return `timeline-color-${this.timelineColorBy}-${index}`;
        },
        timelineTasks() {
            const data = this.timelineData || {};
            const canManage = !!this.config.canManageContent;
            const tasks = (data.milestones || []).map(m => ({
                id: `milestone-${m.id}`,
                name: m.title,
                start: m.due_date,
                end: m.due_date,
                point: true,
                progress: m.is_done ? 100 : 0,
                done: !!m.is_done,
                editable: false,
                resizable: false,
                custom_class: 'timeline-milestone',
                milestone_id: m.id,
                board_id: data.board_id || null,
            }));
            (data.lists || []).forEach(list => {
                (list.cards || []).forEach(card => {
                    const start = card.start_at || card.due_at;
                    const end = card.due_at || card.start_at;
                    if (!start || !end) return;
                    tasks.push({
                        id: `card-${card.id}`,
                        name: card.title,
                        start,
                        end,
                        progress: Number(card.checklist_percent || 0),
                        done: !!card.is_done,
                        overdue: !!card.is_overdue && !card.is_done,
                        editable: canManage,
                        resizable: canManage,
                        custom_class: this.timelineColorClass(card),
                        notes: card.range_warning ? [['warning', this.config.i18n.rangeWarning || 'Outside project range']] : [],
                        card_id: card.id,
                        list_id: list.id,
                        member_ids: card.member_ids || [],
                        label_ids: card.label_ids || [],
                        search: card.search || (card.title || '').toLowerCase(),
                        due_bucket: card.due_bucket || 'none',
                    });
                });
            });
            return tasks;
        },
        timelineTaskVisible(task) {
            const q = (this.filters.q || '').toLowerCase().trim();
            if (String(task.id).startsWith('milestone-')) {
                return !q || task.name.toLowerCase().includes(q);
            }
            const member = this.filters.member || '';
            const label = this.filters.label || '';
            const due = this.filters.due || '';
            const me = String(this.config.currentUserId || '');
            if (q && !String(task.search || '').includes(q)) return false;
            if (member === 'me') { if (!task.member_ids.includes(me) && !task.member_ids.includes(Number(me))) return false; }
            else if (member && !task.member_ids.includes(Number(member)) && !task.member_ids.includes(String(member))) return false;
            if (label && !task.label_ids.includes(Number(label)) && !task.label_ids.includes(String(label))) return false;
            if (due && task.due_bucket !== due) return false;
            return true;
        },
        timelineRows() {
            const tasks = this.timelineTasks().filter(task => this.timelineTaskVisible(task));
            const rows = [];
            const milestones = tasks.filter(t => String(t.id).startsWith('milestone-'));
            rows.push({
                type: 'group',
                key: 'milestones',
                open: true,
                count: milestones.length,
                label_html: this.escapeHtml(this.config.i18n.milestones || 'Milestones'),
                span: milestones.length ? {
                    start: milestones[0].start,
                    end: milestones[milestones.length - 1].end,
                    tasks: milestones,
                } : null,
            });
            milestones.forEach(task => rows.push({ type: 'task', task, group: 'milestones' }));

            (this.timelineData?.lists || []).forEach(list => {
                const listTasks = tasks.filter(t => t.list_id === list.id);
                rows.push({
                    type: 'group',
                    key: `list-${list.id}`,
                    open: !this.timelineCollapsed[list.id],
                    count: listTasks.length,
                    label_html: this.escapeHtml(list.name),
                    span: listTasks.length ? {
                        start: listTasks[0].start,
                        end: listTasks[listTasks.length - 1].end,
                        tasks: listTasks,
                        gaps: true,
                    } : null,
                });
                listTasks.forEach(task => rows.push({ type: 'task', task, group: `list-${list.id}` }));
            });
            return rows;
        },
        timelineRange() {
            const data = this.timelineData || {};
            const dates = [new Date()];
            if (data.board_start) dates.push(this.timelineDate(data.board_start));
            if (data.board_end) dates.push(this.timelineDate(data.board_end));
            this.timelineTasks().forEach(task => {
                dates.push(this.timelineDate(task.start));
                dates.push(this.timelineDate(task.end));
            });
            const valid = dates.filter(Boolean);
            const min = this.timelineAddDays(new Date(Math.min(...valid.map(d => d.getTime()))), -3);
            const max = this.timelineAddDays(new Date(Math.max(...valid.map(d => d.getTime()))), 5);
            return { from: this.timelineKey(min), to: this.timelineKey(max) };
        },
        timelineZoomName() {
            return { day: 'Day', week: 'Week', month: 'Month' }[this.timelineZoom] || 'Week';
        },
        initTimeline() {
            if (this.config.viewMode !== 'timeline' || !this.$refs.frappeTimeline || this.timeline) return;
            this.injectTimelineStyles();
            this.timeline = new Timeline({
                parent: this.$refs.frappeTimeline,
                tasks: this.timelineTasks(),
                get_rows: () => this.timelineRows(),
                get_range: () => this.timelineRange(),
                get_empty: () => this.config.i18n.timelineEmpty || 'No dated cards or milestones to show yet.',
                column_label: this.config.i18n.list || this.config.i18n.colorByList || 'List',
                zoom: this.timelineZoomName(),
                language: document.documentElement.lang || 'en',
                week_start: 1,
                show_links: false,
                on_change: (task, dates) => this.onTimelineChange(task, dates),
                on_select: task => this.onTimelineSelect(task),
                on_toggle_group: key => {
                    if (!String(key).startsWith('list-')) return;
                    this.toggleTimelineList(Number(String(key).replace('list-', '')));
                },
            });
            this.timeline.render();
        },
        refreshTimeline() {
            if (!this.timeline) return;
            this.timeline.set_tasks(this.timelineTasks(), { keep_rows: true });
            this.timeline.render({ keep_scroll: true });
        },
        setTimelineZoom(mode) {
            this.timelineZoom = mode;
            this.timeline?.set_zoom(this.timelineZoomName());
        },
        setTimelineColorBy(mode) {
            this.timelineColorBy = mode;
            this.refreshTimeline();
        },
        toggleTimelineList(id) {
            this.timelineCollapsed[id] = !this.timelineCollapsed[id];
            this.timelineCollapsed = { ...this.timelineCollapsed };
            this.timeline?.render({ keep_scroll: true, keep_rows: true });
        },
        goToToday() {
            this.timeline?.scroll_to(this.timelineKey(new Date()), 'center', 'auto', { rows: true });
        },
        onTimelineSelect(task) {
            const id = String(task.id || '');
            if (id.startsWith('card-')) {
                this.openCard(Number(id.replace('card-', '')));
                return;
            }
            if (id.startsWith('milestone-') && task.board_id) {
                window.location.href = this.config.boardUrlTemplate.replace('__ID__', task.board_id);
            }
        },
        async onTimelineChange(task, dates) {
            const id = Number(String(task.id || '').replace('card-', ''));
            let cardData = null;
            (this.timelineData?.lists || []).forEach(list => {
                const found = (list.cards || []).find(c => c.id === id);
                if (found) cardData = found;
            });
            if (!cardData) return;
            const originalStart = cardData.start_at || null;
            const originalDue = cardData.due_at || null;
            cardData.start_at = dates.start || originalStart;
            cardData.due_at = dates.end || originalDue;
            this.refreshTimeline();
            const payload = {
                id,
                start_at: cardData.start_at,
                due_at: cardData.due_at,
                title: cardData.title,
            };
            await this.persistTimelineDates(payload, originalStart, originalDue);
        },
        async persistTimelineDates(card, originalStart, originalDue) {
            const body = {
                start_at: card.start_at ? `${card.start_at}T09:00` : null,
                due_at: card.due_at ? `${card.due_at}T17:00` : null,
            };
            try {
                const data = await this.jsonFetch(this.config.cardDatesTemplate.replace('__ID__', card.id), {
                    method: 'PATCH',
                    body: JSON.stringify(body),
                });
                this.applyCardToBoard(data.card);
                this.applyCardToTimeline(data.card);
                this.setCard(data.card);
                this.saved();
            } catch (e) {
                (this.timelineData?.lists || []).forEach(list => {
                    const found = (list.cards || []).find(c => c.id === card.id);
                    if (found) {
                        found.start_at = originalStart;
                        found.due_at = originalDue;
                    }
                });
                this.refreshTimeline();
                this.toast(e.message, 'error');
            }
        },
        applyCardToTimeline(card) {
            const start = card.start_at ? String(card.start_at).slice(0, 10) : null;
            const due = card.due_at ? String(card.due_at).slice(0, 10) : null;
            const total = Number(card.checklist_total || 0);
            const done = Number(card.checklist_done || 0);
            const dueDate = due ? this.timelineDate(due) : null;
            const today = new Date();
            const weekStart = new Date(today);
            weekStart.setDate(today.getDate() - ((today.getDay() + 6) % 7));
            weekStart.setHours(0, 0, 0, 0);
            const weekEnd = new Date(weekStart);
            weekEnd.setDate(weekStart.getDate() + 7);
            const bucket = !due ? 'none'
                : (card.is_overdue && !card.is_done ? 'overdue'
                    : (dueDate >= weekStart && dueDate < weekEnd ? 'week' : 'upcoming'));
            (this.timelineData?.lists || []).forEach(list => {
                const existing = (list.cards || []).find(c => c.id === card.id);
                if (!existing) return;
                existing.start_at = start;
                existing.due_at = due;
                existing.is_done = !!card.is_done;
                existing.is_overdue = !!card.is_overdue;
                existing.range_warning = card.range_warning || null;
                existing.member_ids = (card.members || []).map(m => m.id);
                existing.label_ids = (card.labels || []).map(l => l.id);
                existing.label_color = card.labels?.[0]?.bg || null;
                existing.search = ((card.title || '') + ' ' + (card.description || '')).toLowerCase();
                existing.due_bucket = bucket;
                existing.checklist_percent = total > 0 ? Math.round(done / total * 100) : (card.is_done ? 100 : 0);
            });
            this.refreshTimeline();
        }

    };
}
window.projectBoard = projectBoard;

document.addEventListener('DOMContentLoaded', initCalendar);
document.addEventListener('livewire:navigated', initCalendar);

/* --------------------------------------------------------------------------
   UI shell interactions
   -------------------------------------------------------------------------- */

function initNavigationProgress() {
    const bar = document.getElementById('nav-progress');
    if (!bar) return;

    let timer = null;

    const finish = () => {
        clearTimeout(timer);
        bar.classList.remove('is-active');
        bar.classList.add('is-done');
        window.setTimeout(() => {
            bar.classList.remove('is-done');
            bar.style.width = '0';
        }, 250);
    };

    const start = () => {
        bar.classList.remove('is-done');
        bar.style.width = '';
        // Force a reflow so the width transition restarts on quick navigations.
        void bar.offsetWidth;
        bar.classList.add('is-active');
        clearTimeout(timer);
        timer = window.setTimeout(finish, 8000);
    };

    const isNavigable = (anchor) => {
        if (!anchor || anchor.target === '_blank' || anchor.hasAttribute('download')) return false;
        if (anchor.closest('[data-no-progress]')) return false;
        const href = anchor.getAttribute('href') || '';
        if (!href || href.startsWith('#') || href.startsWith('mailto:') || href.startsWith('tel:') || href.startsWith('javascript:')) return false;
        const url = new URL(anchor.href, window.location.href);
        if (url.origin !== window.location.origin) return false;
        return !(url.pathname === window.location.pathname && url.search === window.location.search && url.hash);
    };

    document.addEventListener('click', (event) => {
        const anchor = event.target.closest('a[href]');
        if (!anchor || event.defaultPrevented || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
        if (isNavigable(anchor)) start();
    });

    document.addEventListener('submit', (event) => {
        if (!event.defaultPrevented) start();
    });

    window.addEventListener('pageshow', finish);
}

function initSubmitLoading() {
    document.addEventListener('submit', (event) => {
        if (event.defaultPrevented) return;
        const form = event.target;
        if (!(form instanceof HTMLFormElement)) return;

        const submitter = event.submitter;
        const button = submitter instanceof HTMLButtonElement
            ? submitter
            : form.querySelector('button[type="submit"]:not([disabled]), button:not([type])');
        if (!button || button.dataset.noLoading === 'true') return;

        if (!button.querySelector('.btn-spinner')) {
            const spinner = document.createElement('span');
            spinner.className = 'btn-spinner spinner h-4 w-4';
            spinner.setAttribute('aria-hidden', 'true');
            spinner.innerHTML = '<svg viewBox="0 0 24 24" fill="none" class="h-4 w-4"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 0 1 8-8v4a4 4 0 0 0-4 4H4Z"></path></svg>';
            button.appendChild(spinner);
        }

        button.classList.add('is-loading');
        button.setAttribute('aria-busy', 'true');

        // Disable after the submit event so any button value still reaches the payload.
        window.setTimeout(() => { button.disabled = true; }, 0);
    });
}

function initResponsiveTables() {
    document.querySelectorAll('.responsive-table').forEach((table) => {
        const headers = [...table.querySelectorAll('thead th')].map((th) => th.textContent.trim());
        table.querySelectorAll('tbody tr').forEach((row) => {
            [...row.children].forEach((cell, index) => {
                if (cell.tagName !== 'TD') return;
                if (cell.hasAttribute('colspan')) {
                    cell.dataset.label = '';
                    return;
                }
                if (!cell.dataset.label && headers[index]) cell.dataset.label = headers[index];
            });
        });
    });
}

initNavigationProgress();
initSubmitLoading();
initResponsiveTables();

Alpine.start();
