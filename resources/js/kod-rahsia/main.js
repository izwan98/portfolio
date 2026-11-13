// Kod Rahsia online client. The server owns the game; this file renders the
// per-player view it returns and sends actions. State arrives by polling.

const app = document.getElementById('app');
const BASE = app.dataset.base.replace(/\/$/, '');
const API = BASE + '/api/rooms';
const HOME = app.dataset.home;

/* ---------------- copy ---------------- */
const T = {
    ms: {
        tagline: 'Dua pasukan, satu petunjuk. Jangan sampai kantoi.', kicker: 'Permainan perisik',
        clueTk: 'Petunjuk · {team}', newClue: 'Petunjuk baharu', no: 'No. {n}', result: 'Keputusan',
        mapPill: 'Peta rahsia · Ketua {team}',
        veilKick: 'Rahsia · Jangan tengok', veilTitle: 'Ketua {team}', veilSay: 'Anda nampak peta rahsia. Pastikan ejen tak nampak skrin anda.', veilBtn: 'Tunjuk peta rahsia',
        yourName: 'Nama anda', namePh: 'Contoh: Kak Long',
        create: 'Buat bilik', createHint: 'Anda dapat kod dan pautan untuk dikongsi dengan kawan. Tiada had pemain.',
        or: 'atau', joinTitle: 'Masuk bilik kawan', codePh: 'KOD', joinBtn: 'Masuk',
        joining: 'Masuk bilik {code}', inRoom: '{n} orang dalam bilik ini.', noRoom: 'Bilik tidak dijumpai. Mungkin kod salah atau bilik sudah tamat.',
        backHome: 'Kembali', help: 'Cara main', langBtn: 'EN', leave: 'Keluar', leaveAsk: 'Keluar dari bilik ini?',
        roomCode: 'Kod bilik', copy: 'Salin pautan', share: 'Kongsi', copied: 'Pautan disalin',
        shareText: 'Jom main Kod Rahsia! Kod bilik: {code}',
        r: 'Merah', b: 'Biru', spy: 'Ketua perisik', ag: 'Ejen', bot: 'Bot', you: 'anda', spectators: 'Penonton',
        takeSpy: 'Jadi ketua', takeAg: 'Jadi ejen', watch: 'Tonton', players: 'Pemain',
        lobbyTitle: 'Pilih tempat', lobbyHint: 'Setiap pasukan ada seorang ketua perisik dan berapa ramai ejen pun. Tempat kosong diisi bot.',
        start: 'Mula main', waitHost: 'Menunggu {name} mula permainan.',
        ownLabel: 'Guna perkataan pemain sendiri', ownHint: 'Setiap pemain tambah perkataan. Papan pilih secara rawak; kalau kurang 25, selebihnya dari senarai permainan. Orang lain tak nampak perkataan anda.',
        ownHostOnly: 'Hanya hos boleh tukar tetapan ini.',
        ownPh: 'Tambah perkataan', ownAdd: 'Tambah', ownCount: '{n} perkataan dalam bilik', ownRemove: 'Buang {w}',
        round: 'Pusingan {n}',
        left: 'jubin lagi', turn: 'Giliran',
        clueYou: 'Giliran anda. Beri petunjuk kepada ejen {team}.', clueWait: 'Ketua {team} sedang fikir petunjuk…', clueBot: 'Ketua {team} (bot) sedang fikir petunjuk…',
        agHuman: 'Ejen {team}, tandakan jubin, kemudian hantar. Baki tekaan: {k}', agWait: 'Ejen {team} sedang meneka. Baki tekaan: {k}',
        agBot: 'Ejen {team} (bot) sedang meneka…', agThink: 'Ejen {team} (bot) sedang berfikir…', opening: 'Membuka jubin…',
        submit: 'Hantar jawapan ({n})', endTurn: 'Tamat giliran',
        unsure: 'Bot tak pasti maksud petunjuk itu, jadi teka satu sahaja.', letterNote: 'Bot tak kenal perkataan ini, jadi dia beri huruf pertama sahaja.',
        clueLabel: 'Petunjuk (satu perkataan)', cluePh: 'Contoh: makanan', numLabel: 'Berapa jubin yang berkait?', give: 'Beri petunjuk',
        win: '{team} menang!', rAll: 'Semua jubin {team} sudah ditemui.', rKantoi: 'Kantoi! Pasukan {team} buka jubin kantoi.',
        again: 'Main lagi', toLobby: 'Tukar pasukan', waitAgain: 'Menunggu {name} mula pusingan baharu.',
        lgR: 'Merah', lgB: 'Biru', lgN: 'Orang awam', lgX: 'Kantoi', yourTeam: 'pasukan anda',
        offline: 'Sambungan terputus. Cuba lagi…',
        e: {
            eOne: 'Guna satu perkataan sahaja, huruf sahaja.', eBoard: 'Perkataan itu ada pada papan. Pilih petunjuk lain.', eNum: 'Pilih nombor 1 hingga 6.',
            ownErr: 'Guna 2 hingga 20 huruf, paling banyak tiga perkataan.', ownDup: 'Perkataan itu sudah ada dalam bilik.', ownMax: 'Paling banyak 30 perkataan setiap pemain.',
            badName: 'Masukkan nama, paling panjang 24 huruf.', taken: 'Tempat itu sudah diambil.', notHost: 'Hanya hos boleh buat itu.',
            notYourTurn: 'Bukan giliran anda.', needGuess: 'Teka sekurang-kurangnya satu jubin dahulu.', busy: 'Tunggu sekejap…',
            noRoom: 'Bilik tidak dijumpai.', notInRoom: 'Anda bukan dalam bilik ini lagi.', _: 'Ada masalah. Cuba lagi.',
        },
        helpTitle: 'Cara main', close: 'Faham',
        helpList: [
            'Buat bilik dan kongsi pautan. Setiap orang pilih pasukan (Merah atau Biru) dan peranan. Tempat kosong diisi bot.',
            'Papan ada 25 jubin perkataan. Di sebaliknya ada jubin Merah, jubin Biru, orang awam dan satu jubin kantoi.',
            'Hanya ketua perisik nampak warna setiap jubin. Dia beri satu perkataan petunjuk dan satu nombor, iaitu berapa jubin yang berkait.',
            'Ejen tandakan jubin (semua ejen pasukan nampak tanda yang sama), kemudian tekan Hantar jawapan. Kalau betul, boleh teruskan sampai nombor petunjuk tambah satu.',
            'Kena orang awam atau jubin lawan, giliran tamat. Buka jubin kantoi, pasukan anda terus kalah.',
            'Pasukan pertama yang jumpa semua jubinnya menang.',
        ],
    },
    en: {
        tagline: 'Two teams, one clue. Don’t get caught.', kicker: 'A spy game',
        clueTk: 'Clue · {team}', newClue: 'New clue', no: 'No. {n}', result: 'Result',
        mapPill: 'Secret map · {team} spymaster',
        veilKick: 'Secret · No peeking', veilTitle: '{team} spymaster', veilSay: 'You can see the secret map. Make sure no agent can see your screen.', veilBtn: 'Show secret map',
        yourName: 'Your name', namePh: 'Example: Kak Long',
        create: 'Create room', createHint: 'You get a code and a link to share with friends. No player limit.',
        or: 'or', joinTitle: 'Join a friend’s room', codePh: 'CODE', joinBtn: 'Join',
        joining: 'Join room {code}', inRoom: '{n} people in this room.', noRoom: 'Room not found. The code may be wrong or the room has expired.',
        backHome: 'Back', help: 'How to play', langBtn: 'BM', leave: 'Leave', leaveAsk: 'Leave this room?',
        roomCode: 'Room code', copy: 'Copy link', share: 'Share', copied: 'Link copied',
        shareText: 'Play Kod Rahsia with us! Room code: {code}',
        r: 'Red', b: 'Blue', spy: 'Spymaster', ag: 'Agents', bot: 'Bot', you: 'you', spectators: 'Spectators',
        takeSpy: 'Be spymaster', takeAg: 'Be an agent', watch: 'Watch', players: 'Players',
        lobbyTitle: 'Pick a seat', lobbyHint: 'Each team has one spymaster and any number of agents. Bots fill empty seats.',
        start: 'Start game', waitHost: 'Waiting for {name} to start the game.',
        ownLabel: 'Use the players’ own words', ownHint: 'Each player adds words. The board picks at random; with fewer than 25, the rest come from the game’s list. Nobody else sees your words.',
        ownHostOnly: 'Only the host can change this setting.',
        ownPh: 'Add a word', ownAdd: 'Add', ownCount: '{n} words in the room', ownRemove: 'Remove {w}',
        round: 'Round {n}',
        left: 'tiles left', turn: 'Turn',
        clueYou: 'Your turn. Give the {team} agents a clue.', clueWait: '{team} spymaster is thinking of a clue…', clueBot: '{team} spymaster (bot) is thinking of a clue…',
        agHuman: '{team} agents, flag your tiles, then submit. Guesses left: {k}', agWait: '{team} agents are guessing. Guesses left: {k}',
        agBot: '{team} agents (bots) are guessing…', agThink: '{team} agents (bots) are thinking…', opening: 'Opening tiles…',
        submit: 'Submit answer ({n})', endTurn: 'End turn',
        unsure: 'The bots weren’t sure about that clue, so they guessed once.', letterNote: 'The bot doesn’t know this word, so it gave only the first letter.',
        clueLabel: 'Clue (one word)', cluePh: 'Example: makanan', numLabel: 'How many tiles does it link to?', give: 'Give clue',
        win: '{team} wins!', rAll: 'All {team} tiles have been found.', rKantoi: 'Kantoi! Team {team} flipped the kantoi tile.',
        again: 'Play again', toLobby: 'Change teams', waitAgain: 'Waiting for {name} to start a new round.',
        lgR: 'Red', lgB: 'Blue', lgN: 'Bystander', lgX: 'Kantoi', yourTeam: 'your team',
        offline: 'Connection lost. Retrying…',
        e: {
            eOne: 'Use one word only, letters only.', eBoard: 'That word is on the board. Pick another clue.', eNum: 'Pick a number from 1 to 6.',
            ownErr: 'Use 2 to 20 letters, three words at most.', ownDup: 'That word is already in the room.', ownMax: 'At most 30 words per player.',
            badName: 'Enter a name, 24 characters at most.', taken: 'That seat is taken.', notHost: 'Only the host can do that.',
            notYourTurn: 'It’s not your turn.', needGuess: 'Guess at least one tile first.', busy: 'One moment…',
            noRoom: 'Room not found.', notInRoom: 'You’re no longer in this room.', _: 'Something went wrong. Try again.',
        },
        helpTitle: 'How to play', close: 'Got it',
        helpList: [
            'Create a room and share the link. Everyone picks a team (Red or Blue) and a role. Bots fill empty seats.',
            'The board has 25 word tiles. Behind them are Red tiles, Blue tiles, bystanders and one kantoi tile.',
            'Only the spymasters see each tile’s colour. A spymaster gives a one-word clue and a number: how many tiles link to it.',
            'Agents flag tiles (everyone on the team sees the same flags), then press Submit answer. A correct guess lets them continue, up to the clue number plus one.',
            'A bystander or an enemy tile ends the turn. Flip the kantoi tile and your team loses on the spot.',
            'The first team to find all of its tiles wins.',
        ],
    },
};

let lang = load('kr.lang') === 'en' ? 'en' : 'ms';

function t(k, v) {
    let s = T[lang][k] ?? T.ms[k] ?? k;
    if (v) for (const key in v) s = s.split('{' + key + '}').join(v[key]);
    return s;
}
function terr(code) { return T[lang].e[code] || T[lang].e._; }
function esc(s) { return String(s).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]); }
function $(id) { return document.getElementById(id); }
function store(k, v) { try { v === null ? localStorage.removeItem(k) : localStorage.setItem(k, v); } catch (e) { /* private mode */ } }
function load(k) { try { return localStorage.getItem(k); } catch (e) { return null; } }
/** Replace innerHTML only when it changed, so buttons and focus survive polls. */
function setHTML(el, html) { if (el && el._h !== html) { el._h = html; el.innerHTML = html; } }

const ICON = {
    r: '<svg viewBox="0 0 24 24" fill="currentColor"><circle cx="12" cy="5.6" r="4"/><circle cx="18.1" cy="10" r="4"/><circle cx="15.8" cy="17.2" r="4"/><circle cx="8.2" cy="17.2" r="4"/><circle cx="5.9" cy="10" r="4"/></svg>',
    b: '<svg viewBox="0 0 24 24" fill="currentColor"><path d="M12 1.5 21 10.5 12 15.5 3 10.5z"/><path d="M4.5 16.5c3.5 5.5 11.5 5.5 15 0-4 2.6-11 2.6-15 0z"/></svg>',
    n: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6"><circle cx="12" cy="12" r="7.5"/></svg>',
    x: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.4" stroke-linecap="round"><path d="M5 5l14 14M19 5 5 19"/></svg>',
};
function hero() {
    return '<div class="hero"><p class="kicker"><i aria-hidden="true"></i>' + t('kicker') + '</p>' +
        '<h1 aria-label="Kod Rahsia">KOD<br><span>RAHSIA</span></h1><p class="tagline">' + t('tagline') + '</p></div>';
}

/* ---------------- state ---------------- */
let code = (app.dataset.code || '').toUpperCase() || null;
let token = code ? load('kr.t.' + code) : null;
let V = null;              // last view from the server
let screen = null;         // 'home' | 'join' | 'room'
let pollTimer = null, polling = false, pickedN = 2, ctrlKey = '', boardKey = '', unveiled = '';

/* ---------------- network ---------------- */
async function api(method, path, body) {
    const res = await fetch(API + path, {
        method,
        headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', ...(token ? { 'X-KR-Token': token } : {}) },
        body: body ? JSON.stringify(body) : undefined,
    });
    let data = null;
    try { data = await res.json(); } catch (e) { /* empty */ }
    if (!res.ok) { const err = new Error((data && data.error) || 'http'); err.status = res.status; throw err; }
    return data;
}

async function act(type, data = {}) {
    try {
        const r = await api('POST', '/' + code + '/action', { type, ...data });
        if (r.state) apply(r.state);
        return true;
    } catch (e) {
        if (e.message === 'notInRoom') { forget(); showJoin(); return false; }
        toast(terr(e.message));
        return false;
    }
}

function schedulePoll(ms) { clearTimeout(pollTimer); pollTimer = setTimeout(poll, ms); }
function nextDelay() {
    if (document.hidden) return 5000;
    if (V && V.dueIn != null) return Math.min(1000, Math.max(150, V.dueIn + 60));
    return 1000;
}
async function poll() {
    if (screen !== 'room' || polling) return;
    polling = true;
    try {
        const r = await api('GET', '/' + code);
        offline(false);
        if (!r.state.me) { forget(); showJoin(); return; }
        apply(r.state);
    } catch (e) {
        if (e.status === 404) { forget(); showMissing(); return; }
        offline(true);
    } finally {
        polling = false;
        if (screen === 'room') schedulePoll(nextDelay());
    }
}
document.addEventListener('visibilitychange', () => { if (!document.hidden && screen === 'room') schedulePoll(0); });

function forget() { store('kr.t.' + code, null); token = null; }

/* ---------------- chrome ---------------- */
function topBar(withRoom) {
    return '<header class="top"><div class="brand"><a class="logo" href="' + esc(withRoom ? BASE : HOME) + '">KOD <span>RAHSIA</span></a>' +
        (withRoom ? '<span class="rolepill" id="rolePill" hidden></span>' : '') + '</div><div class="top-actions">' +
        '<button class="ghost" id="helpBtn" type="button" aria-label="' + esc(t('help')) + '"><span class="lbl">' + t('help') + '</span><span class="q" aria-hidden="true">?</span></button>' +
        '<button class="ghost sq" id="langBtn" type="button" aria-label="Tukar bahasa / Change language">' + t('langBtn') + '</button>' +
        (withRoom ? '<button class="ghost" id="leaveBtn" type="button">' + t('leave') + '</button>' : '') +
        '</div></header>';
}
function wireTop() {
    $('helpBtn').onclick = () => { const d = $('help'); d.showModal ? d.showModal() : d.setAttribute('open', ''); };
    $('langBtn').onclick = () => { lang = lang === 'ms' ? 'en' : 'ms'; store('kr.lang', lang); applyLang(); };
    if ($('leaveBtn')) $('leaveBtn').onclick = async () => {
        if (!confirm(t('leaveAsk'))) return;
        await act('leave'); forget(); location.href = BASE;
    };
}
function applyLang() {
    document.documentElement.lang = lang;
    $('helpTitle').textContent = t('helpTitle');
    $('helpClose').textContent = t('close');
    $('helpList').innerHTML = T[lang].helpList.map((x) => '<li>' + esc(x) + '</li>').join('');
    if (screen === 'home') showHome();
    else if (screen === 'join') showJoin();
    else if (screen === 'room') { buildRoom(); if (V) apply(V); }
}
$('helpClose').onclick = () => { const d = $('help'); d.close ? d.close() : d.removeAttribute('open'); };

let toastTimer = null;
function toast(msg) {
    let el = $('toast');
    if (!el) { el = document.createElement('div'); el.id = 'toast'; el.className = 'toast'; el.setAttribute('role', 'status'); document.body.appendChild(el); }
    el.textContent = msg; el.hidden = false;
    clearTimeout(toastTimer); toastTimer = setTimeout(() => { el.hidden = true; }, 2600);
}
function offline(on) {
    let el = $('offline');
    if (!el) { el = document.createElement('div'); el.id = 'offline'; el.className = 'offline'; el.hidden = true; document.body.appendChild(el); }
    el.textContent = t('offline'); el.hidden = !on;
}

/* ---------------- home + join ---------------- */
function showHome() {
    screen = 'home';
    app.innerHTML = topBar(false) + '<section class="home">' + hero() +
        '<div class="card stack"><label for="nameIn"><h2>' + t('yourName') + '</h2></label>' +
        '<input class="field" id="nameIn" maxlength="24" autocomplete="nickname" placeholder="' + esc(t('namePh')) + '">' +
        '<button class="btn big" id="createBtn" type="button">' + t('create') + '</button>' +
        '<p class="hint" style="margin:0">' + t('createHint') + '</p><p class="err" id="homeErr" role="alert" hidden></p></div>' +
        '<div class="or">' + t('or') + '</div>' +
        '<div class="card"><h2><label for="codeIn">' + t('joinTitle') + '</label></h2><div class="inrow">' +
        '<input class="field code-in" id="codeIn" maxlength="8" autocomplete="off" autocapitalize="characters" spellcheck="false" placeholder="' + t('codePh') + '">' +
        '<button class="btn alt" id="goBtn" type="button">' + t('joinBtn') + '</button></div></div></section>';
    wireTop();
    $('nameIn').value = load('kr.name') || '';
    $('createBtn').onclick = createRoom;
    $('nameIn').onkeydown = (e) => { if (e.key === 'Enter') createRoom(); };
    const go = () => { const c = $('codeIn').value.trim().toUpperCase(); if (/^[A-Z]{4,8}$/.test(c)) location.href = BASE + '/' + c; };
    $('goBtn').onclick = go;
    $('codeIn').onkeydown = (e) => { if (e.key === 'Enter') go(); };
}

async function createRoom() {
    const name = $('nameIn').value.trim(), err = $('homeErr'), btn = $('createBtn');
    if (!name) { err.textContent = terr('badName'); err.hidden = false; $('nameIn').focus(); return; }
    btn.disabled = true;
    try {
        const r = await api('POST', '', { name });
        store('kr.name', name);
        code = r.state.code; token = r.token; store('kr.t.' + code, token);
        history.pushState(null, '', BASE + '/' + code);
        enterRoom(r.state);
    } catch (e) {
        err.textContent = terr(e.message); err.hidden = false;
    } finally { btn.disabled = false; }
}

async function showJoin() {
    screen = 'join';
    veil(false);
    clearTimeout(pollTimer);
    app.innerHTML = topBar(false) + '<section class="home">' + hero() +
        '<div class="card stack"><h2>' + t('joining', { code: esc(code) }) + '</h2><p class="hint" id="joinInfo" style="margin:0"></p>' +
        '<label for="nameIn" class="seat-name"><b>' + t('yourName') + '</b></label>' +
        '<input class="field" id="nameIn" maxlength="24" autocomplete="nickname" placeholder="' + esc(t('namePh')) + '">' +
        '<button class="btn big" id="joinBtn" type="button">' + t('joinBtn') + '</button><p class="err" id="joinErr" role="alert" hidden></p></div></section>';
    wireTop();
    $('nameIn').value = load('kr.name') || '';
    $('joinBtn').onclick = joinRoom;
    $('nameIn').onkeydown = (e) => { if (e.key === 'Enter') joinRoom(); };
    try {
        const r = await api('GET', '/' + code);
        if (screen === 'join' && $('joinInfo')) $('joinInfo').textContent = t('inRoom', { n: r.state.players.length });
    } catch (e) { if (e.status === 404) showMissing(); }
}

async function joinRoom() {
    const name = $('nameIn').value.trim(), err = $('joinErr'), btn = $('joinBtn');
    if (!name) { err.textContent = terr('badName'); err.hidden = false; return; }
    btn.disabled = true;
    try {
        const r = await api('POST', '/' + code + '/join', { name });
        store('kr.name', name);
        token = r.token; store('kr.t.' + code, token);
        enterRoom(r.state);
    } catch (e) {
        if (e.status === 404) return showMissing();
        err.textContent = terr(e.message); err.hidden = false;
    } finally { btn.disabled = false; }
}

function showMissing() {
    screen = 'missing';
    clearTimeout(pollTimer);
    app.innerHTML = topBar(false) + '<section class="home">' + hero() + '<div class="card stack"><p style="margin:0;font-weight:600">' + t('noRoom') + '</p>' +
        '<a class="btn" href="' + esc(BASE) + '">' + t('backHome') + '</a></div></section>';
    wireTop();
}

/* ---------------- room ---------------- */
function enterRoom(state) {
    screen = 'room';
    buildRoom();
    apply(state);
    schedulePoll(nextDelay());
}

function buildRoom() {
    ctrlKey = ''; boardKey = '';
    app.innerHTML = topBar(true) +
        '<div class="roombar"><div><div class="rlabel">' + t('roomCode') + '</div><div class="rcode" id="rcode"></div></div>' +
        '<div class="grow"><div class="rlabel" id="rround"></div><div class="rscore" id="rscore"></div></div>' +
        '<button class="btn sm alt" id="copyBtn" type="button">' + t('copy') + '</button>' +
        (navigator.share ? '<button class="btn sm" id="shareBtn" type="button">' + t('share') + '</button>' : '') + '</div>' +
        '<section class="lobby" id="lobby" hidden>' +
        '<div class="card"><div class="lobby-head"><h2>' + t('lobbyTitle') + '</h2><p>' + t('lobbyHint') + '</p></div><div class="seats" id="seatsL" style="margin-top:12px"></div><div class="spect" id="spectL"></div></div>' +
        '<div class="card own"><label class="check"><input type="checkbox" id="ownOn"><span>' + t('ownLabel') + '</span></label>' +
        '<p class="hint" id="ownHostNote" style="margin:6px 0 0" hidden>' + t('ownHostOnly') + '</p>' +
        '<div id="ownBox"><p class="hint" style="margin:8px 0 10px">' + t('ownHint') + '</p>' +
        '<div class="inrow"><input class="field" id="ownIn" maxlength="20" autocomplete="off" spellcheck="false" placeholder="' + esc(t('ownPh')) + '" aria-label="' + esc(t('ownPh')) + '">' +
        '<button class="btn alt" id="ownAdd" type="button">' + t('ownAdd') + '</button></div>' +
        '<ul class="chips" id="ownList"></ul><p class="hint count" id="ownCount"></p></div></div>' +
        '<div class="startrow" id="startRow"></div></section>' +
        '<section class="game" id="game" hidden>' +
        '<div class="score" id="score"></div><div class="status ticket" id="status" aria-live="polite"></div>' +
        '<div class="board-wrap"><div class="board" id="board"></div></div>' +
        '<div class="controls" id="controls"></div><ol class="log" id="log"></ol>' +
        '<details class="people card" id="people"><summary id="peopleSum"></summary><div class="seats" id="seatsG"></div><div class="spect" id="spectG"></div></details>' +
        '</section>';
    wireTop();

    const link = () => BASE + '/' + code;
    $('copyBtn').onclick = async () => {
        try { await navigator.clipboard.writeText(link()); toast(t('copied')); } catch (e) { prompt(t('copy'), link()); }
    };
    if ($('shareBtn')) $('shareBtn').onclick = () => navigator.share({ title: 'Kod Rahsia', text: t('shareText', { code }), url: link() }).catch(() => {});

    const onSeat = (e) => {
        const b = e.target.closest('button[data-seat]'); if (!b) return;
        const [team, role] = b.dataset.seat.split(':');
        act('seat', team === '-' ? { team: null, role: null } : { team, role });
    };
    ['seatsL', 'spectL', 'seatsG', 'spectG'].forEach((id) => $(id).addEventListener('click', onSeat));

    $('ownOn').onchange = function () { act('settings', { own: this.checked }); };
    const addWord = async () => {
        const v = $('ownIn').value.trim(); if (!v) return;
        if (await act('word.add', { word: v })) { $('ownIn').value = ''; $('ownIn').focus(); }
    };
    $('ownAdd').onclick = addWord;
    $('ownIn').onkeydown = (e) => { if (e.key === 'Enter') addWord(); };
    $('ownList').addEventListener('click', (e) => { const b = e.target.closest('button[data-w]'); if (b) act('word.remove', { word: b.dataset.w }); });

    $('board').addEventListener('click', (e) => {
        const b = e.target.closest('.tile'); if (!b || b.disabled || !canGuess()) return;
        const i = +b.dataset.i, f = V.game.flags, at = f.indexOf(i);
        if (at >= 0) f.splice(at, 1); else if (f.length < V.game.left) f.push(i); else return;
        renderGame();   // optimistic; the server reply replaces it
        act('flag', { i });
    });
}

function apply(state) {
    V = state;
    if (!V.me) return;
    $('rcode').textContent = V.code;
    document.title = 'Kod Rahsia · ' + V.code;
    $('rround').textContent = V.round ? t('round', { n: V.round }) : '';
    $('rscore').innerHTML = V.round ? '<span class="r">' + t('r') + ' ' + V.score.r + '</span> · <span class="b">' + t('b') + ' ' + V.score.b + '</span>' : '';
    const inLobby = V.phase === 'lobby';
    $('lobby').hidden = !inLobby;
    $('game').hidden = inLobby;
    renderSeats(inLobby ? 'seatsL' : 'seatsG', inLobby ? 'spectL' : 'spectG');
    if (inLobby) renderLobby(); else renderGame();
    const spyInGame = !inLobby && V.phase !== 'over' && V.me.role === 'spy' && V.me.team;
    $('rolePill').hidden = !spyInGame;
    if (spyInGame) $('rolePill').textContent = t('mapPill', { team: t(V.me.team) });
    veil(spyInGame && unveiled !== V.round + ':' + V.me.team);
}

/** Full-screen cover shown to a spymaster at the start of each round, so the key isn't on show by surprise. */
function veil(on) {
    let el = $('veil');
    document.body.style.overflow = on ? 'hidden' : '';
    if (!on) { if (el) el.remove(); return; }
    const c = V.me.team, key = c + lang;
    if (el && el.dataset.key === key) return;
    if (!el) { el = document.createElement('div'); el.id = 'veil'; el.setAttribute('role', 'dialog'); el.setAttribute('aria-modal', 'true'); el.setAttribute('aria-labelledby', 'veilTitle'); document.body.appendChild(el); }
    el.dataset.key = key;
    el.className = 'veil ' + c;
    el.innerHTML = '<div class="eye" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="#1B1A17" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">' +
        '<path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/><path d="M3 3l18 18"/></svg></div>' +
        '<div class="txt"><p class="kick">' + t('veilKick') + '</p><h2 id="veilTitle">' + esc(t('veilTitle', { team: t(c) })) + '</h2><p class="say">' + t('veilSay') + '</p></div>' +
        '<button class="btn big" id="veilBtn" type="button">' + t('veilBtn') + '</button>';
    $('veilBtn').onclick = () => { unveiled = V.round + ':' + V.me.team; veil(false); };
    $('veilBtn').focus();
}

function hostName() { const h = V.players.find((p) => p.id === V.hostId); return h ? h.name : '?'; }
function nameOf(p) { return esc(p.name) + (p.id === V.me.id ? ' (' + t('you') + ')' : ''); }
function nameLi(p) { return '<li class="' + (p.id === V.me.id ? 'me' : '') + (p.active ? '' : ' away') + '">' + nameOf(p) + '</li>'; }

function renderSeats(seatsId, spectId) {
    const me = V.me;
    const html = ['r', 'b'].map((c) => {
        const spy = V.players.filter((p) => p.team === c && p.role === 'spy');
        const ags = V.players.filter((p) => p.team === c && p.role === 'ag');
        const spyActive = spy.some((p) => p.active && p.id !== me.id);
        const amSpy = me.team === c && me.role === 'spy', amAg = me.team === c && me.role === 'ag';
        const botLi = '<li class="bot">' + t('bot') + '</li>';
        return '<div class="tcard ' + c + '"><h3>' + t(c) + '</h3><div class="tbody">' +
            '<div class="slot"><div class="slot-name">' + t('spy') + '</div><ul class="names">' + (spy.length ? spy.map(nameLi).join('') : botLi) + '</ul>' +
            (amSpy || spyActive ? '' : '<button class="btn sm alt" type="button" data-seat="' + c + ':spy">' + t('takeSpy') + '</button>') + '</div>' +
            '<div class="slot"><div class="slot-name">' + t('ag') + '</div><ul class="names">' + (ags.length ? ags.map(nameLi).join('') : botLi) + '</ul>' +
            (amAg ? '' : '<button class="btn sm alt" type="button" data-seat="' + c + ':ag">' + t('takeAg') + '</button>') + '</div></div></div>';
    }).join('');
    setHTML($(seatsId), html);

    const spec = V.players.filter((p) => !p.team);
    setHTML($(spectId), '<div class="slot-name">' + t('spectators') + '</div><ul class="names">' + spec.map(nameLi).join('') + '</ul>' +
        (me.team ? '<button class="btn sm alt" type="button" data-seat="-:-">' + t('watch') + '</button>' : ''));
    if (seatsId === 'seatsG') $('peopleSum').textContent = t('players') + ' (' + V.players.length + ')';
}

function renderLobby() {
    const own = !!V.settings.own;
    $('ownOn').checked = own;
    $('ownOn').disabled = !V.me.host;
    $('ownHostNote').hidden = V.me.host;
    $('ownBox').hidden = !own;
    setHTML($('ownList'), V.me.words.map((w) => '<li>' + esc(w) + '<button type="button" data-w="' + esc(w) + '" aria-label="' + esc(t('ownRemove', { w })) + '">×</button></li>').join(''));
    $('ownCount').textContent = t('ownCount', { n: V.wordsTotal });
    setHTML($('startRow'), V.me.host
        ? '<button class="btn big" type="button" id="startBtn">' + t('start') + '</button>'
        : '<p class="hint">' + t('waitHost', { name: esc(hostName()) }) + '</p>');
    if ($('startBtn')) $('startBtn').onclick = () => act('start');
}

/* ---------------- game ---------------- */
function canClue() { const g = V.game; return V.phase === 'clue' && g.actor === 'human' && V.me.team === g.turn && V.me.role === 'spy'; }
function canGuess() { const g = V.game; return V.phase === 'guess' && g.actor === 'human' && V.me.team === g.turn && V.me.role === 'ag' && !g.revealing; }
function colourName(c) { return t(c === 'r' ? 'lgR' : c === 'b' ? 'lgB' : c === 'n' ? 'lgN' : 'lgX'); }

function renderGame() {
    renderScore(); renderStatus(); renderBoard(); renderControls(); renderLog();
}

function renderScore() {
    const g = V.game;
    setHTML($('score'), ['r', 'b'].map((c) => {
        const on = V.phase !== 'over' && g.turn === c;
        return '<div class="team ' + c + (on || g.winner === c ? ' on' : '') + '"><span class="tname">' + t(c) +
            (V.me.team === c ? '<span class="mine">' + t('you') + '</span>' : '') +
            '<small>' + (on ? t('turn') : t('left')) + '</small></span><span class="tnum">' + g.remaining[c] + '</span></div>';
    }).join(''));
}

function renderStatus() {
    const g = V.game, team = t(g.turn);
    const no = V.phase === 'clue' ? g.log.length + 1 : g.log.length;
    let h = '<div class="tk-head"><span>' + (V.phase === 'over' ? t('result') : t('clueTk', { team })) + '</span>' +
        (V.phase === 'over' ? '' : '<span>' + t('no', { n: String(no).padStart(2, '0') }) + '</span>') + '</div>';
    if (V.phase === 'over') {
        h += '<p class="win ' + g.winner + '">' + t('win', { team: t(g.winner) }) + '</p><p class="msg">' +
            (g.reason === 'kantoi' ? t('rKantoi', { team: t(g.loser) }) : t('rAll', { team: t(g.winner) })) + '</p>';
    } else if (V.phase === 'clue') {
        h += '<p class="who ' + g.turn + '">' + (g.actor === 'bot' ? t('clueBot', { team }) : canClue() ? t('clueYou', { team }) : t('clueWait', { team })) + '</p>';
    } else {
        const msg = g.revealing ? t('opening')
            : g.actor === 'bot' ? t(g.thinking ? 'agThink' : 'agBot', { team })
            : canGuess() ? t('agHuman', { team, k: g.left }) : t('agWait', { team, k: g.left });
        h += '<p class="clue"><span class="cw">' + esc(g.clue.word) + '</span><span class="cn">' + g.clue.n + '</span></p><p class="msg">' + msg + '</p>';
        if (g.note === 'unsure') h += '<p class="note">' + t('unsure') + '</p>';
        if (g.clue.by === 'bot' && g.clue.word.slice(-1) === '…') h += '<p class="note">' + t('letterNote') + '</p>';
    }
    setHTML($('status'), h);
}

function renderBoard() {
    const g = V.game, key = V.round + '|' + g.tiles.map((x) => x.w).join('|');
    if (key !== boardKey) {
        boardKey = key;
        $('board').innerHTML = g.tiles.map((tl, i) =>
            '<button class="tile" type="button" data-i="' + i + '"><span class="inner">' +
            '<span class="face front"><span class="w">' + esc(tl.w) + '</span><span class="mark" aria-hidden="true"></span></span>' +
            '<span class="face back"><span class="ico" aria-hidden="true"></span><span class="w">' + esc(tl.w) + '</span></span>' +
            '</span></button>').join('');
    }
    const guess = canGuess(), els = $('board').children;
    g.tiles.forEach((tl, i) => {
        const el = els[i];
        if (tl.rev) {
            if (!el.classList.contains('rev')) { el.dataset.c = tl.c; el.querySelector('.ico').innerHTML = ICON[tl.c]; el.classList.add('rev'); }
            el.removeAttribute('data-k'); el.disabled = true;
            el.querySelector('.front').removeAttribute('data-f'); el.removeAttribute('aria-pressed');
            el.setAttribute('aria-label', tl.w + ', ' + colourName(tl.c));
            return;
        }
        if (el.classList.contains('rev')) { el.classList.remove('rev'); el.removeAttribute('data-c'); }
        if (tl.c) {
            if (el.dataset.k !== tl.c) { el.dataset.k = tl.c; el.querySelector('.mark').innerHTML = ICON[tl.c]; }
            el.setAttribute('aria-label', tl.w + ', ' + colourName(tl.c));
        } else {
            el.removeAttribute('data-k'); el.querySelector('.mark').innerHTML = ''; el.setAttribute('aria-label', tl.w);
        }
        el.disabled = !guess;
        const fi = g.flags.indexOf(i), fr = el.querySelector('.front');
        if (fi >= 0) { fr.dataset.f = String(fi + 1); el.setAttribute('aria-pressed', 'true'); }
        else { fr.removeAttribute('data-f'); guess ? el.setAttribute('aria-pressed', 'false') : el.removeAttribute('aria-pressed'); }
    });
}

function legend() {
    return '<ul class="legend">' + ['r', 'b', 'n', 'x'].map((c) => '<li class="' + c + '"><i>' + ICON[c] + '</i>' + colourName(c) + '</li>').join('') + '</ul>';
}

function renderControls() {
    const g = V.game, el = $('controls');
    const mode = V.phase === 'over' ? 'over' : canClue() ? 'clue' : canGuess() || (V.phase === 'guess' && g.revealing && V.me.team === g.turn && V.me.role === 'ag') ? 'guess' : 'none';
    const key = [V.round, V.phase, g.turnNo, mode, lang, g.seesKey, V.me.host].join('|');

    if (mode === 'guess') {
        if (key !== ctrlKey) {
            el.innerHTML = '<div class="row"><button class="btn" id="subBtn" type="button"></button><button class="btn alt" id="endBtn" type="button">' + t('endTurn') + '</button></div>';
            $('subBtn').onclick = () => act('submit');
            $('endBtn').onclick = () => act('end');
            ctrlKey = key;
        }
        $('subBtn').textContent = t('submit', { n: g.flags.length });
        $('subBtn').disabled = !g.flags.length || g.revealing;
        $('endBtn').disabled = g.guessed < 1 || g.revealing;
        return;
    }
    if (key === ctrlKey) return;
    ctrlKey = key;

    if (mode === 'over') {
        el.innerHTML = (V.me.host
            ? '<div class="row"><button class="btn" id="againBtn" type="button">' + t('again') + '</button><button class="btn alt" id="lobbyBtn" type="button">' + t('toLobby') + '</button></div>'
            : '<p class="over-msg">' + t('waitAgain', { name: esc(hostName()) }) + '</p>') + legend();
        if ($('againBtn')) { $('againBtn').onclick = () => act('start'); $('lobbyBtn').onclick = () => act('lobby'); }
    } else if (mode === 'clue') {
        let nums = '';
        for (let i = 1; i <= 6; i++) nums += '<button type="button" data-n="' + i + '" aria-pressed="' + (i === pickedN) + '">' + i + '</button>';
        el.innerHTML = '<div class="cluefield ticket"><div class="tk-head"><span>' + t('newClue') + '</span><span>' + t('no', { n: String(g.log.length + 1).padStart(2, '0') }) + '</span></div><label for="clueIn">' + t('clueLabel') + '</label>' +
            '<input class="field" id="clueIn" type="text" maxlength="20" autocomplete="off" autocapitalize="off" spellcheck="false" placeholder="' + esc(t('cluePh')) + '">' +
            '<label id="numLab">' + t('numLabel') + '</label><div class="nums" id="nums" role="group" aria-labelledby="numLab">' + nums + '</div>' +
            '<p class="err" id="clueErr" role="alert" hidden></p>' +
            '<button class="btn big" id="giveBtn" type="button">' + t('give') + '</button></div>' + legend();
        $('nums').onclick = (e) => {
            const b = e.target.closest('button'); if (!b) return;
            pickedN = +b.dataset.n;
            [...$('nums').children].forEach((x) => x.setAttribute('aria-pressed', String(+x.dataset.n === pickedN)));
        };
        $('giveBtn').onclick = submitClue;
        $('clueIn').onkeydown = (e) => { if (e.key === 'Enter') submitClue(); };
    } else {
        el.innerHTML = g.seesKey ? legend() : '';
    }
}

async function submitClue() {
    const v = $('clueIn').value.trim(), err = $('clueErr');
    let ok;
    try { ok = /^\p{L}{2,20}$/u.test(v); } catch (e) { ok = /^[A-Za-z]{2,20}$/.test(v); }
    if (!ok) { err.textContent = terr('eOne'); err.hidden = false; return; }
    try {
        const r = await api('POST', '/' + code + '/action', { type: 'clue', word: v, n: pickedN });
        apply(r.state);
    } catch (e) {
        if (!$('clueErr')) return toast(terr(e.message));
        err.textContent = terr(e.message); err.hidden = false;
    }
}

function renderLog() {
    setHTML($('log'), V.game.log.slice().reverse().map((e) =>
        '<li class="' + e.team + '"><span class="lclue">' + esc(e.word) + ' ' + e.n + '</span>' +
        e.guesses.map((x) => '<i class="g ' + x.c + '">' + esc(x.w) + '</i>').join('') + '</li>').join(''));
}

/* ---------------- boot ---------------- */
window.addEventListener('popstate', () => location.reload());
applyLang();
if (!code) showHome();
else if (!token) showJoin();
else {
    (async () => {
        try {
            const r = await api('GET', '/' + code);
            if (r.state.me) enterRoom(r.state); else { forget(); showJoin(); }
        } catch (e) {
            if (e.status === 404) { forget(); showMissing(); } else showJoin();
        }
    })();
}
