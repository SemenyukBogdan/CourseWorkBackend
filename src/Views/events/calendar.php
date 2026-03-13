<?php
/**
 * Календарне представлення подій
 */
$pageTitle = 'Календар';
$currentPage = 'calendar';
require __DIR__ . '/../layouts/header.php';
?>

<div class="page-header">
    <h1><i class="fas fa-calendar"></i> Календар подій</h1>
    <div class="page-actions">
        <a href="/events" class="btn btn-outline"><i class="fas fa-list"></i> Список</a>
        <a href="/events/create" class="btn btn-primary"><i class="fas fa-plus"></i> Нова подія</a>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <div class="calendar-controls">
            <button class="btn btn-outline" id="prevMonth"><i class="fas fa-chevron-left"></i></button>
            <h2 id="calendarTitle"></h2>
            <button class="btn btn-outline" id="nextMonth"><i class="fas fa-chevron-right"></i></button>
            <button class="btn btn-sm btn-primary" id="todayBtn">Сьогодні</button>
        </div>
        <div class="calendar-grid" id="calendarGrid">
            <div class="calendar-header-row">
                <div class="calendar-header-cell">Пн</div>
                <div class="calendar-header-cell">Вт</div>
                <div class="calendar-header-cell">Ср</div>
                <div class="calendar-header-cell">Чт</div>
                <div class="calendar-header-cell">Пт</div>
                <div class="calendar-header-cell">Сб</div>
                <div class="calendar-header-cell">Нд</div>
            </div>
            <div id="calendarBody"></div>
        </div>
    </div>
</div>

<!-- Модальне вікно деталей -->
<div class="modal" id="eventModal" style="display: none;">
    <div class="modal-overlay" onclick="closeModal()"></div>
    <div class="modal-content">
        <div class="modal-header">
            <h3 id="modalTitle"></h3>
            <button class="modal-close" onclick="closeModal()">&times;</button>
        </div>
        <div class="modal-body" id="modalBody"></div>
        <div class="modal-footer">
            <a href="#" id="modalViewLink" class="btn btn-primary">Переглянути</a>
            <button class="btn btn-outline" onclick="closeModal()">Закрити</button>
        </div>
    </div>
</div>

<script>
let currentDate = new Date();
let events = [];

const monthNames = [
    'Січень', 'Лютий', 'Березень', 'Квітень', 'Травень', 'Червень',
    'Липень', 'Серпень', 'Вересень', 'Жовтень', 'Листопад', 'Грудень'
];

async function loadEvents(year, month) {
    const start = `${year}-${String(month + 1).padStart(2, '0')}-01`;
    const lastDay = new Date(year, month + 1, 0).getDate();
    const end = `${year}-${String(month + 1).padStart(2, '0')}-${lastDay}`;

    try {
        const resp = await fetch(`/api/calendar-data?start=${start}&end=${end}`);
        events = await resp.json();
    } catch (e) {
        events = [];
    }
    renderCalendar();
}

function renderCalendar() {
    const year = currentDate.getFullYear();
    const month = currentDate.getMonth();
    const today = new Date();

    document.getElementById('calendarTitle').textContent = `${monthNames[month]} ${year}`;

    const firstDay = new Date(year, month, 1);
    let startDay = firstDay.getDay() - 1;
    if (startDay < 0) startDay = 6;

    const daysInMonth = new Date(year, month + 1, 0).getDate();
    let html = '';

    // Порожні клітинки
    for (let i = 0; i < startDay; i++) {
        html += '<div class="calendar-cell empty"></div>';
    }

    for (let day = 1; day <= daysInMonth; day++) {
        const dateStr = `${year}-${String(month + 1).padStart(2, '0')}-${String(day).padStart(2, '0')}`;
        const isToday = today.getFullYear() === year && today.getMonth() === month && today.getDate() === day;
        const dayEvents = events.filter(e => e.start.startsWith(dateStr));

        html += `<div class="calendar-cell ${isToday ? 'today' : ''}" data-date="${dateStr}">`;
        html += `<div class="calendar-day-number">${day}</div>`;

        dayEvents.forEach(e => {
            const time = e.start.substring(11, 16);
            html += `<div class="calendar-event" onclick="showEvent(${e.id})" style="background-color: ${e.color || '#667eea'}20; border-left: 3px solid ${e.color || '#667eea'}; color: ${e.color || '#667eea'}">
                        <small>${time}</small> ${escapeHtml(e.title)}
                     </div>`;
        });

        html += '</div>';
    }

    document.getElementById('calendarBody').innerHTML = html;
}

function showEvent(id) {
    const event = events.find(e => e.id === id);
    if (!event) return;

    document.getElementById('modalTitle').textContent = event.title;
    document.getElementById('modalBody').innerHTML = `
        <p><i class="fas fa-calendar"></i> <strong>Дата:</strong> ${formatDate(event.start)}</p>
        ${event.location ? `<p><i class="fas fa-map-marker-alt"></i> <strong>Місце:</strong> ${escapeHtml(event.location)}</p>` : ''}
        ${event.category ? `<p><i class="fas fa-tag"></i> <strong>Категорія:</strong> ${escapeHtml(event.category)}</p>` : ''}
        ${event.description ? `<p><i class="fas fa-align-left"></i> ${escapeHtml(event.description)}</p>` : ''}
    `;
    document.getElementById('modalViewLink').href = `/events/show?id=${id}`;
    document.getElementById('eventModal').style.display = 'flex';
}

function closeModal() {
    document.getElementById('eventModal').style.display = 'none';
}

function formatDate(dateStr) {
    const d = new Date(dateStr);
    return d.toLocaleString('uk-UA', { day: '2-digit', month: '2-digit', year: 'numeric', hour: '2-digit', minute: '2-digit' });
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

document.getElementById('prevMonth').addEventListener('click', () => {
    currentDate.setMonth(currentDate.getMonth() - 1);
    loadEvents(currentDate.getFullYear(), currentDate.getMonth());
});

document.getElementById('nextMonth').addEventListener('click', () => {
    currentDate.setMonth(currentDate.getMonth() + 1);
    loadEvents(currentDate.getFullYear(), currentDate.getMonth());
});

document.getElementById('todayBtn').addEventListener('click', () => {
    currentDate = new Date();
    loadEvents(currentDate.getFullYear(), currentDate.getMonth());
});

// Ініціалізація
loadEvents(currentDate.getFullYear(), currentDate.getMonth());
</script>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
