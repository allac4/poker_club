async function api(action, data = {}) {
    const body = new URLSearchParams({ action, ...data });
    const res = await fetch('api.php', { method: 'POST', body, credentials: 'same-origin' });
    const json = await res.json();
    if (!json.ok) throw new Error(json.error || 'Ошибка');
    return json;
}

function escapeHtml(s) {
    return String(s).replace(/[&<>"']/g, c => ({
        '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'
    })[c]);
}

/* ====== ВКЛАДКИ ====== */
document.querySelectorAll('.admin-tab').forEach(tab => {
    tab.addEventListener('click', () => {
        document.querySelectorAll('.admin-tab').forEach(t => t.classList.remove('active'));
        document.querySelectorAll('.admin-section').forEach(s => s.classList.remove('active'));
        tab.classList.add('active');
        document.getElementById('tab-' + tab.dataset.tab).classList.add('active');
        if (tab.dataset.tab === 'rating') loadRating();
    });
});

/* ====== ТАЙМЕР / ЭКРАН СТОЛА ====== */
let timerState = null;
let timerTick = null;
let currentTournament = null;
let playersTimer = null;

function fmt(sec) {
    sec = Math.max(0, Math.floor(sec));
    const m = String(Math.floor(sec / 60)).padStart(2, '0');
    const s = String(sec % 60).padStart(2, '0');
    return `${m}:${s}`;
}

async function openTableScreen(tournamentId) {
    currentTournament = tournamentId;
    const screen = document.getElementById('table-screen');
    screen.classList.add('active');
    await loadTimer();
    await loadPlayers();
    await loadTables();
    if (!timerTick) startTimerTicker();
    if (playersTimer) clearInterval(playersTimer);
    playersTimer = setInterval(loadPlayers, 5000);
}

function closeTableScreen() {
    document.getElementById('table-screen').classList.remove('active');
    if (playersTimer) { clearInterval(playersTimer); playersTimer = null; }
}

async function loadTimer() {
    if (!currentTournament) return;
    try {
        const r = await api('timer_state', { tournament_id: currentTournament });
        timerState = r;
        renderTimer();
    } catch (e) { console.error('timer load:', e); }
}

function renderTimer() {
    if (!timerState) return;

    const tsTimer = document.getElementById('ts-timer');
    const tsLevel = document.getElementById('ts-level');
    const tsBlinds = document.getElementById('ts-blinds');
    const tsNext = document.getElementById('ts-next');

    if (tsTimer) {
        if (timerState.remaining <= 0) {
            tsTimer.textContent = '00:00';
            tsTimer.classList.add('time-up');
        } else {
            tsTimer.textContent = fmt(timerState.remaining);
            tsTimer.classList.remove('time-up');
        }
        tsTimer.classList.toggle('running', timerState.is_running && !timerState.is_paused);
    }

    if (tsLevel) {
        tsLevel.textContent = `Уровень ${timerState.current_level}` +
            (timerState.is_paused ? ' · пауза' : timerState.is_running ? ' · идёт' : ' · стоп');
    }

    const lvl = timerState.level;
    if (tsBlinds && lvl) {
        tsBlinds.textContent = `${Number(lvl.small_blind).toLocaleString('ru-RU')} / ${Number(lvl.big_blind).toLocaleString('ru-RU')}`;
    }

    const n = timerState.next_level;
    if (tsNext) {
        tsNext.textContent = n
            ? `Следующий: ${Number(n.small_blind).toLocaleString('ru-RU')} / ${Number(n.big_blind).toLocaleString('ru-RU')}`
            : 'Последний уровень';
    }
}

function startTimerTicker() {
    if (timerTick) clearInterval(timerTick);
    timerTick = setInterval(async () => {
        if (!timerState) return;
        if (timerState.is_running && !timerState.is_paused) {
            timerState.remaining--;
            if (timerState.remaining <= 0) {
                await loadTimer();
            } else {
                renderTimer();
            }
        }
    }, 1000);
}

async function timerAction(action) {
    if (!currentTournament) return;
    try {
        await api(action, { tournament_id: currentTournament });
        await loadTimer();
    } catch (e) { alert(e.message); }
}

async function setTsDuration() {
    if (!currentTournament) return;
    const minutes = parseInt(document.getElementById('ts-duration').value, 10);
    if (!minutes || minutes < 1) { alert('Минимум 1 минута'); return; }
    try {
        await api('timer_set_duration', { tournament_id: currentTournament, minutes });
        await loadTimer();
    } catch (e) { alert(e.message); }
}

/* ====== ИГРОКИ ТУРНИРА ====== */
async function loadPlayers() {
    if (!currentTournament) return;
    const list = document.getElementById('ts-players-list');
    const countEl = document.getElementById('ts-players-count');
    const resultsList = document.getElementById('ts-results-list');
    if (!list) return;

    try {
        const r = await api('tournament_players', { tournament_id: currentTournament });
        const total = r.total || 0;
        if (countEl) countEl.textContent = total;

        const active = r.players.filter(p => !p.place);
        const eliminated = r.players.filter(p => p.place);

        if (!active.length) {
            list.innerHTML = '<p class="muted">Нет активных игроков.</p>';
        } else {
            list.innerHTML = active.map(p => `
                <div class="ts-player">
                    <span class="ts-player-name">${escapeHtml(p.name)}</span>
                    <button class="btn btn-outline btn-sm" onclick="eliminatePlayer(${p.id})">ВЫБЫЛ</button>
                </div>
            `).join('');
        }

        if (!eliminated.length) {
            resultsList.innerHTML = '<p class="muted">Пока никто не выбыл.</p>';
        } else {
            eliminated.sort((a, b) => Number(a.place) - Number(b.place));
            resultsList.innerHTML = eliminated.map(p => `
                <div class="ts-result">
                    <span class="ts-result-place">${p.place} место</span>
                    <span class="ts-result-name">${escapeHtml(p.name)}</span>
                    <button class="ts-result-restore" onclick="restorePlayer(${p.id})" title="Вернуть">×</button>
                </div>
            `).join('');
        }
    } catch (e) {
        list.innerHTML = `<p class="muted">Ошибка: ${e.message}</p>`;
    }
}

async function eliminatePlayer(playerId) {
    if (!currentTournament) return;
    if (!confirm('Отметить игрока как выбывшего?')) return;
    try {
        await api('player_eliminate', { tournament_id: currentTournament, player_id: playerId });
        await loadPlayers();
    } catch (e) { alert(e.message); }
}

async function restorePlayer(playerId) {
    if (!currentTournament) return;
    try {
        await api('player_restore', { tournament_id: currentTournament, player_id: playerId });
        await loadPlayers();
    } catch (e) { alert(e.message); }
}

/* ====== СТОЛЫ ====== */
async function loadTables() {
    if (!currentTournament) return;
    const container = document.getElementById('ts-tables-container');
    container.innerHTML = '<p class="muted">Загрузка столов…</p>';
    try {
        const r = await api('list_tables', { tournament_id: currentTournament });
        if (!r.tables.length) {
            container.innerHTML = '<p class="muted">Нет столов. Создайте первый.</p>';
            return;
        }
        if (!window.__players) {
            const pr = await api('list_players');
            window.__players = pr.players;
        }
        container.innerHTML = '';
        for (const t of r.tables) {
            const card = document.createElement('div');
            card.className = 'table-card';
            card.innerHTML = `
                <div class="table-card-head">
                    <h3>Стол #${t.table_number}</h3>
                    <button class="btn btn-danger btn-sm" onclick="deleteTable(${t.id})">Удалить</button>
                </div>
                <div class="table-seats" id="seats-${t.id}">
                    <p class="muted">Загрузка мест…</p>
                </div>
                <form class="add-player-form" onsubmit="addPlayerToTable(event, ${t.id})">
                    <select name="player_id" required>
                        <option value="" disabled selected>Игрок</option>
                        ${window.__players.map(p => `<option value="${p.id}">${escapeHtml(p.name)} · ${escapeHtml(p.email)}</option>`).join('')}
                    </select>
                    <input type="number" name="seat" min="1" max="11" placeholder="Место 1–11" required>
                    <button type="submit" class="btn btn-sm">Посадить</button>
                </form>
            `;
            container.appendChild(card);
            loadSeats(t.id);
        }
    } catch (e) {
        container.innerHTML = `<p class="muted">Ошибка: ${e.message}</p>`;
    }
}

async function loadSeats(tableId) {
    const box = document.getElementById('seats-' + tableId);
    if (!box) return;
    try {
        const r = await api('list_seats', { table_id: tableId });
        box.innerHTML = '';
        for (let i = 1; i <= 11; i++) {
            const seat = r.seats.find(s => Number(s.seat_number) === i);
            const div = document.createElement('div');
            div.className = 'seat' + (seat ? ' seat-occupied' : '');
            div.innerHTML = `
                <span class="seat-num">${i}</span>
                ${seat
                    ? `<span class="seat-player">${escapeHtml(seat.player_name)}</span>
                       <button class="seat-remove" onclick="removePlayer(${seat.id})">×</button>`
                    : `<span class="seat-empty">свободно</span>`}
            `;
            box.appendChild(div);
        }
    } catch (e) {
        box.innerHTML = `<p class="muted">Ошибка мест: ${e.message}</p>`;
    }
}

async function createTable() {
    if (!currentTournament) { alert('Сначала откройте турнир'); return; }
    try { await api('create_table', { tournament_id: currentTournament }); loadTables(); }
    catch (e) { alert(e.message); }
}

async function deleteTable(id) {
    if (!confirm('Удалить стол?')) return;
    try { await api('delete_table', { id }); loadTables(); }
    catch (e) { alert(e.message); }
}

async function addPlayerToTable(e, tableId) {
    e.preventDefault();
    const f = e.target;
    try {
        await api('add_player', {
            table_id: tableId,
            player_id: f.player_id.value,
            seat: f.seat.value
        });
        loadSeats(tableId);
        f.reset();
    } catch (err) { alert(err.message); }
}

async function removePlayer(seatId) {
    if (!confirm('Убрать игрока?')) return;
    try { await api('remove_player', { seat_id: seatId }); loadTables(); }
    catch (e) { alert(e.message); }
}

/* ====== ТУРНИРЫ ====== */
async function createTournament(e) {
    e.preventDefault();
    const f = e.target;
    try {
        await api('create_tournament', {
            title: f.title.value,
            event_date: f.event_date.value,
            description: f.description.value
        });
        location.reload();
    } catch (err) { alert(err.message); }
}

async function updateTournament(e, id) {
    e.preventDefault();
    const f = e.target;
    try {
        await api('update_tournament', {
            id,
            title: f.title.value,
            event_date: f.event_date.value,
            description: f.description.value,
            status: f.status.value
        });
        location.reload();
    } catch (err) { alert(err.message); }
}

async function deleteTournament(id) {
    if (!confirm('Удалить турнир?')) return;
    try { await api('delete_tournament', { id }); location.reload(); }
    catch (e) { alert(e.message); }
}

async function showParticipants(id) {
    const modal = document.getElementById('participants-modal');
    const body = document.getElementById('modal-body');
    document.getElementById('modal-title').textContent = 'Участники турнира';
    body.innerHTML = '<p class="muted">Загрузка…</p>';
    modal.classList.add('active');
    try {
        const r = await api('tournament_participants', { id });
        if (!r.participants.length) {
            body.innerHTML = '<p class="muted">Пока никто не записался.</p>';
            return;
        }
        body.innerHTML = `
            <table class="rating-table">
                <thead><tr><th>#</th><th>Игрок</th><th>Email</th><th>Дата записи</th></tr></thead>
                <tbody>
                    ${r.participants.map((p, i) => `
                        <tr>
                            <td>${i + 1}</td>
                            <td>${escapeHtml(p.name)}</td>
                            <td>${escapeHtml(p.email)}</td>
                            <td>${new Date(p.created_at).toLocaleString('ru-RU')}</td>
                        </tr>
                    `).join('')}
                </tbody>
            </table>
        `;
    } catch (e) {
        body.innerHTML = `<p class="muted">Ошибка: ${e.message}</p>`;
    }
}

function closeModal(id) {
    document.getElementById(id).classList.remove('active');
}

/* ====== УРОВНИ (SB / BB / МИНУТЫ) ====== */
async function openLevels(tournamentId) {
    const modal = document.getElementById('levels-modal');
    const body = document.getElementById('levels-body');
    body.innerHTML = '<p class="muted">Загрузка…</p>';
    modal.classList.add('active');
    await renderLevels(tournamentId);
}

async function renderLevels(tournamentId) {
    const body = document.getElementById('levels-body');
    try {
        const r = await api('levels_list', { tournament_id: tournamentId });
        const rows = r.levels.map(l => `
            <tr data-level-id="${l.id}">
                <td>${l.level_number}</td>
                <td><input type="number" class="lvl-sb" value="${l.small_blind}" min="1"></td>
                <td><input type="number" class="lvl-bb" value="${l.big_blind}" min="1"></td>
                <td><input type="number" class="lvl-min" value="${Math.round(l.duration_sec / 60)}" min="1"></td>
                <td>
                    <button class="btn btn-outline btn-sm" onclick="updateLevel(${l.id}, ${tournamentId})">Сохранить</button>
                    <button class="btn btn-danger btn-sm" onclick="deleteLevel(${l.id}, ${tournamentId})">×</button>
                </td>
            </tr>
        `).join('');

        body.innerHTML = `
            <div class="table-wrap">
                <table class="levels-table">
                    <thead>
                        <tr><th>№</th><th>SB</th><th>BB</th><th>Длительность (мин)</th><th></th></tr>
                    </thead>
                    <tbody>${rows}</tbody>
                </table>
            </div>
            <form class="level-add-form" onsubmit="addLevel(event, ${tournamentId})">
                <input type="number" name="small_blind" placeholder="SB" value="100" min="1" required>
                <input type="number" name="big_blind" placeholder="BB" value="200" min="1" required>
                <input type="number" name="minutes" placeholder="Минут" value="10" min="1" required>
                <button type="submit" class="btn btn-sm">+ Уровень</button>
            </form>
        `;
    } catch (e) {
        body.innerHTML = `<p class="muted">Ошибка: ${e.message}</p>`;
    }
}

async function addLevel(e, tournamentId) {
    e.preventDefault();
    const f = e.target;
    try {
        await api('level_add', {
            tournament_id: tournamentId,
            small_blind: f.small_blind.value,
            big_blind: f.big_blind.value,
            minutes: f.minutes.value
        });
        renderLevels(tournamentId);
    } catch (err) { alert(err.message); }
}

async function updateLevel(id, tournamentId) {
    const row = document.querySelector(`tr[data-level-id="${id}"]`);
    if (!row) return;
    try {
        await api('level_update', {
            id,
            small_blind: row.querySelector('.lvl-sb').value,
            big_blind: row.querySelector('.lvl-bb').value,
            minutes: row.querySelector('.lvl-min').value
        });
        renderLevels(tournamentId);
    } catch (err) { alert(err.message); }
}

async function deleteLevel(id, tournamentId) {
    if (!confirm('Удалить уровень? Это действие нельзя отменить.')) return;
    try {
        await api('level_delete', { id });
        renderLevels(tournamentId);
    } catch (err) { alert(err.message); }
}

/* ====== РЕЙТИНГ ====== */
async function loadRating() {
    const tbody = document.getElementById('rating-tbody');
    if (!tbody) return;
    try {
        const r = await api('rating_table');
        if (!r.players.length) {
            tbody.innerHTML = '<tr><td colspan="4" class="muted">Игроков пока нет.</td></tr>';
            return;
        }
        tbody.innerHTML = r.players.map((p, i) => `
            <tr>
                <td>${i + 1}</td>
                <td>${escapeHtml(p.name)}</td>
                <td>${p.tournaments_played}</td>
                <td class="accent">${p.total_points}</td>
            </tr>
        `).join('');
    } catch (e) {
        tbody.innerHTML = `<tr><td colspan="4" class="muted">Ошибка: ${e.message}</td></tr>`;
    }
}

async function awardRating(mode) {
    if (!confirm('Начислить очки по регламенту?')) return;
    try {
        await api('award_rating', { mode });
        alert('Очки начислены');
        loadRating();
    } catch (e) { alert(e.message); }
}
async function finishTournament() {
    if (!currentTournament) return;
    if (!confirm('Завершить турнир? Очки будут начислены по регламенту, турнир станет завершённым.')) return;
    try {
        await api('finish_tournament', { tournament_id: currentTournament });
        alert('Турнир завершён, очки начислены');
        closeTableScreen();
        location.reload();
    } catch (e) {
        alert(e.message);
    }
}
/* ====== СТАРТ ====== */
document.addEventListener('DOMContentLoaded', () => {
    loadRating();
});
