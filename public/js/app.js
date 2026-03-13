/**
 * Система автоматичного нагадування про події
 * Головний JavaScript файл
 */
document.addEventListener('DOMContentLoaded', () => {

    // ==========================================
    // Мобільне меню (toggle)
    // ==========================================
    const navToggle = document.querySelector('.navbar-toggle');
    const navMenu = document.querySelector('.navbar-nav');
    if (navToggle && navMenu) {
        navToggle.addEventListener('click', () => {
            navMenu.classList.toggle('active');
        });

        // Закрити меню при кліку поза ним
        document.addEventListener('click', (e) => {
            if (!navToggle.contains(e.target) && !navMenu.contains(e.target)) {
                navMenu.classList.remove('active');
            }
        });
    }

    // ==========================================
    // Автозакриття повідомлень (alerts)
    // ==========================================
    document.querySelectorAll('.alert').forEach(alert => {
        // Кнопка закриття
        const closeBtn = alert.querySelector('.close-alert');
        if (closeBtn) {
            closeBtn.addEventListener('click', () => {
                alert.style.opacity = '0';
                alert.style.transform = 'translateY(-10px)';
                setTimeout(() => alert.remove(), 300);
            });
        }

        // Автозакриття через 5 секунд
        setTimeout(() => {
            if (alert.parentElement) {
                alert.style.opacity = '0';
                alert.style.transform = 'translateY(-10px)';
                setTimeout(() => alert.remove(), 300);
            }
        }, 5000);
    });

    // ==========================================
    // CSRF токен для AJAX-запитів
    // ==========================================
    function getCsrfToken() {
        const meta = document.querySelector('meta[name="csrf-token"]');
        return meta ? meta.getAttribute('content') : '';
    }

    // ==========================================
    // Перевірка нових сповіщень (polling)
    // ==========================================
    const notifBadge = document.querySelector('.nav-badge');
    if (notifBadge) {
        setInterval(async () => {
            try {
                const res = await fetch('/api/notifications');
                if (res.ok) {
                    const data = await res.json();
                    const count = data.unread_count || 0;
                    if (count > 0) {
                        notifBadge.textContent = count > 99 ? '99+' : count;
                        notifBadge.style.display = 'inline-block';
                    } else {
                        notifBadge.style.display = 'none';
                    }
                }
            } catch (e) {
                // Тихо ігноруємо помилки polling
            }
        }, 30000); // Кожні 30 секунд
    }

    // ==========================================
    // Підтвердження видалення
    // ==========================================
    document.querySelectorAll('[data-confirm]').forEach(el => {
        el.addEventListener('click', (e) => {
            const msg = el.getAttribute('data-confirm') || 'Ви впевнені?';
            if (!confirm(msg)) {
                e.preventDefault();
            }
        });
    });

    // ==========================================
    // Модальні вікна
    // ==========================================
    document.querySelectorAll('[data-modal]').forEach(trigger => {
        trigger.addEventListener('click', (e) => {
            e.preventDefault();
            const modalId = trigger.getAttribute('data-modal');
            const modal = document.getElementById(modalId);
            if (modal) {
                modal.classList.add('active');
            }
        });
    });

    document.querySelectorAll('.modal-overlay').forEach(overlay => {
        // Закрити при кліку на overlay
        overlay.addEventListener('click', (e) => {
            if (e.target === overlay) {
                overlay.classList.remove('active');
            }
        });

        // Кнопка закриття
        const closeBtn = overlay.querySelector('.modal-close');
        if (closeBtn) {
            closeBtn.addEventListener('click', () => {
                overlay.classList.remove('active');
            });
        }
    });

    // Закрити модалку по Escape
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            document.querySelectorAll('.modal-overlay.active').forEach(modal => {
                modal.classList.remove('active');
            });
        }
    });

    // ==========================================
    // Живий пошук подій
    // ==========================================
    const searchInput = document.getElementById('event-search');
    const searchResults = document.getElementById('search-results');
    let searchTimeout;

    if (searchInput && searchResults) {
        searchInput.addEventListener('input', () => {
            clearTimeout(searchTimeout);
            const query = searchInput.value.trim();

            if (query.length < 2) {
                searchResults.innerHTML = '';
                searchResults.style.display = 'none';
                return;
            }

            searchTimeout = setTimeout(async () => {
                try {
                    const res = await fetch(`/events/search?q=${encodeURIComponent(query)}`);
                    if (res.ok) {
                        const events = await res.json();
                        if (events.length === 0) {
                            searchResults.innerHTML = '<div class="search-no-results">Нічого не знайдено</div>';
                        } else {
                            searchResults.innerHTML = events.map(ev => `
                                <a href="/events/${ev.id}" class="search-result-item">
                                    <strong>${escapeHtml(ev.title)}</strong>
                                    <small>${formatDate(ev.event_date)}</small>
                                </a>
                            `).join('');
                        }
                        searchResults.style.display = 'block';
                    }
                } catch (e) {
                    // Ігноруємо помилки пошуку
                }
            }, 300);
        });

        // Закрити результати при кліку поза ними
        document.addEventListener('click', (e) => {
            if (!searchInput.contains(e.target) && !searchResults.contains(e.target)) {
                searchResults.style.display = 'none';
            }
        });
    }

    // ==========================================
    // Календар
    // ==========================================
    const calendarGrid = document.getElementById('calendar-grid');
    const calendarTitle = document.getElementById('calendar-title');
    const prevMonthBtn = document.getElementById('prev-month');
    const nextMonthBtn = document.getElementById('next-month');
    const todayBtn = document.getElementById('today-btn');

    if (calendarGrid && calendarTitle) {
        let currentDate = new Date();
        let calendarEvents = [];

        async function loadCalendarEvents(year, month) {
            try {
                const res = await fetch(`/api/calendar?year=${year}&month=${month + 1}`);
                if (res.ok) {
                    calendarEvents = await res.json();
                } else {
                    calendarEvents = [];
                }
            } catch (e) {
                calendarEvents = [];
            }
        }

        async function renderCalendar() {
            const year = currentDate.getFullYear();
            const month = currentDate.getMonth();

            const months = [
                'Січень', 'Лютий', 'Березень', 'Квітень', 'Травень', 'Червень',
                'Липень', 'Серпень', 'Вересень', 'Жовтень', 'Листопад', 'Грудень'
            ];
            calendarTitle.textContent = `${months[month]} ${year}`;

            await loadCalendarEvents(year, month);

            const firstDay = new Date(year, month, 1);
            const lastDay = new Date(year, month + 1, 0);
            let startDay = firstDay.getDay();
            // Починаємо з понеділка
            startDay = startDay === 0 ? 6 : startDay - 1;

            const today = new Date();
            const todayStr = `${today.getFullYear()}-${String(today.getMonth() + 1).padStart(2, '0')}-${String(today.getDate()).padStart(2, '0')}`;

            let html = '';

            // Назви днів тижня
            const dayNames = ['Пн', 'Вт', 'Ср', 'Чт', 'Пт', 'Сб', 'Нд'];
            dayNames.forEach(name => {
                html += `<div class="calendar-day-name">${name}</div>`;
            });

            // Дні попереднього місяця
            const prevMonthLastDay = new Date(year, month, 0).getDate();
            for (let i = startDay - 1; i >= 0; i--) {
                const day = prevMonthLastDay - i;
                html += `<div class="calendar-day other-month"><span class="day-number">${day}</span></div>`;
            }

            // Дні поточного місяця
            for (let day = 1; day <= lastDay.getDate(); day++) {
                const dateStr = `${year}-${String(month + 1).padStart(2, '0')}-${String(day).padStart(2, '0')}`;
                const isToday = dateStr === todayStr;
                const dayEvents = calendarEvents.filter(ev => ev.date === dateStr);

                html += `<div class="calendar-day${isToday ? ' today' : ''}">`;
                html += `<span class="day-number">${day}</span>`;

                dayEvents.forEach(ev => {
                    html += `<a href="/events/${ev.id}" class="calendar-event priority-${ev.priority}" title="${escapeHtml(ev.title)}">${escapeHtml(ev.title)}</a>`;
                });

                html += '</div>';
            }

            // Дні наступного місяця (заповнення до кінця рядка)
            const totalCells = startDay + lastDay.getDate();
            const remaining = totalCells % 7 === 0 ? 0 : 7 - (totalCells % 7);
            for (let i = 1; i <= remaining; i++) {
                html += `<div class="calendar-day other-month"><span class="day-number">${i}</span></div>`;
            }

            calendarGrid.innerHTML = html;
        }

        if (prevMonthBtn) {
            prevMonthBtn.addEventListener('click', () => {
                currentDate.setMonth(currentDate.getMonth() - 1);
                renderCalendar();
            });
        }

        if (nextMonthBtn) {
            nextMonthBtn.addEventListener('click', () => {
                currentDate.setMonth(currentDate.getMonth() + 1);
                renderCalendar();
            });
        }

        if (todayBtn) {
            todayBtn.addEventListener('click', () => {
                currentDate = new Date();
                renderCalendar();
            });
        }

        renderCalendar();
    }

    // ==========================================
    // Помічні функції
    // ==========================================
    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    function formatDate(dateStr) {
        const date = new Date(dateStr);
        return date.toLocaleDateString('uk-UA', {
            day: 'numeric',
            month: 'short',
            year: 'numeric',
            hour: '2-digit',
            minute: '2-digit'
        });
    }

    // ==========================================
    // Автовибір поточної дати/часу у формах
    // ==========================================
    const dateTimeInputs = document.querySelectorAll('input[type="datetime-local"]');
    dateTimeInputs.forEach(input => {
        if (!input.value && input.dataset.default === 'now') {
            const now = new Date();
            now.setHours(now.getHours() + 1);
            now.setMinutes(0);
            input.value = now.toISOString().slice(0, 16);
        }
    });

    // ==========================================
    // Анімація чисел (статистика)
    // ==========================================
    function animateNumbers() {
        document.querySelectorAll('.stat-info h3[data-count]').forEach(el => {
            const target = parseInt(el.getAttribute('data-count'));
            const duration = 1000;
            const step = target / (duration / 16);
            let current = 0;

            const timer = setInterval(() => {
                current += step;
                if (current >= target) {
                    el.textContent = target;
                    clearInterval(timer);
                } else {
                    el.textContent = Math.floor(current);
                }
            }, 16);
        });
    }

    // Запуск анімації при видимості
    const observer = new IntersectionObserver(entries => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                animateNumbers();
                observer.disconnect();
            }
        });
    });

    const statsGrid = document.querySelector('.stats-grid');
    if (statsGrid) {
        observer.observe(statsGrid);
    }

    // ==========================================
    // Tooltip для скорочених текстів
    // ==========================================
    document.querySelectorAll('[data-tooltip]').forEach(el => {
        el.style.position = 'relative';
        el.style.cursor = 'help';

        el.addEventListener('mouseenter', () => {
            const tooltip = document.createElement('div');
            tooltip.className = 'tooltip-popup';
            tooltip.textContent = el.getAttribute('data-tooltip');
            tooltip.style.cssText = `
                position: absolute;
                bottom: 100%;
                left: 50%;
                transform: translateX(-50%);
                background: var(--gray-800);
                color: white;
                padding: 6px 12px;
                border-radius: 6px;
                font-size: 0.8rem;
                white-space: nowrap;
                z-index: 9999;
                margin-bottom: 4px;
            `;
            el.appendChild(tooltip);
        });

        el.addEventListener('mouseleave', () => {
            const tooltip = el.querySelector('.tooltip-popup');
            if (tooltip) tooltip.remove();
        });
    });

});
