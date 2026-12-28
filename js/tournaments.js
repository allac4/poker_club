async function registerTournament(id) {
    try {
        const res = await fetch('register_tournament.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `action=register&tournament_id=${id}`,
            credentials: 'same-origin'
        });
        const json = await res.json();
        if (!json.ok) throw new Error(json.error);
        location.reload();
    } catch (e) { alert(e.message); }
}

async function unregisterTournament(id) {
    if (!confirm('Отменить запись?')) return;
    try {
        const res = await fetch('register_tournament.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `action=unregister&tournament_id=${id}`,
            credentials: 'same-origin'
        });
        const json = await res.json();
        if (!json.ok) throw new Error(json.error);
        location.reload();
    } catch (e) { alert(e.message); }
}