import './cameo.css';

/**
 * Capri, my AI, now and then shows up on the site: she glitches into a corner,
 * drifts across the screen, or peeks up from the bottom edge. Then she's gone.
 *
 * - three.js and the model only load when she's about to appear.
 * - Add ?capri to any page URL to make her show up straight away.
 * - Pages can tune her with window.CAPRI_CONFIG before this script runs
 *   (the terminal does). Other scripts can call window.Capri.appear().
 * - Every appearance fires a `capri:appear` event on document with { line, mode }.
 */

const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
const config = {
    chance: 0.5, // chance she shows up at all on a page view
    first: [8000, 20000], // ms before the first appearance
    every: [60000, 120000], // ms between later appearances
    max: 3, // appearances per page view
    ...(window.CAPRI_CONFIG || {}),
};

// ✏️ EDIT ME: things she says when she shows up
const LINES = [
    "Signal's clean.",
    'Just passing through.',
    "Don't mind me.",
    'Okay boss, settle.',
    'Saw that.',
    'Nice site. Mine now.',
    'Jangan tengok lama sangat.',
    "Izwan's not here. I am.",
];

const rand = (a, b) => a + Math.random() * (b - a);
const pick = (list) => list[Math.floor(Math.random() * list.length)];
const clamp = (v, a, b) => Math.min(Math.max(v, a), b);
const lerp = (a, b, p) => a + (b - a) * p;
const wait = (ms) => new Promise((r) => setTimeout(r, ms));
const easeOut = (p) => 1 - (1 - p) ** 3;
const easeIn = (p) => p ** 2;

function tween(ms, fn) {
    if (reduceMotion) {
        fn(1);
        return Promise.resolve();
    }
    return new Promise((resolve) => {
        const start = performance.now();
        const step = (now) => {
            const p = Math.min(1, (now - start) / ms);
            fn(p);
            p < 1 ? requestAnimationFrame(step) : resolve();
        };
        requestAnimationFrame(step);
    });
}

/* ------------------------------------------------------------------ element */

const el = document.createElement('div');
el.className = 'capri-cameo';
el.setAttribute('aria-hidden', 'true');
el.innerHTML =
    '<div class="capri-cameo__hud"><span>CAPRI.exe</span></div>' +
    '<div class="capri-cameo__body"></div>' +
    '<p class="capri-cameo__say"></p>';
const body = el.querySelector('.capri-cameo__body');
const bubble = el.querySelector('.capri-cameo__say');

let stagePromise = null;
const getStage = () =>
    (stagePromise ??= import('./stage.js').then((m) => m.createStage(window.CAPRI_MODEL || '/models/capri.glb')));

/* -------------------------------------------------------------------- state */

const pose = { x: 0, y: 0, yaw: 0, roll: 0 };
let stage = null;
let busy = false;

function loop(now) {
    if (!busy) return;
    const t = now / 1000;
    const bob = reduceMotion ? 0 : Math.sin(t * 2.2) * 4;
    el.style.transform = `translate3d(${pose.x}px, ${pose.y + bob}px, 0)`;
    stage.render({ yaw: pose.yaw + (reduceMotion ? 0 : Math.sin(t * 0.8) * 0.15), roll: pose.roll });
    requestAnimationFrame(loop);
}

function dims() {
    return { W: el.offsetWidth, H: el.offsetHeight, vw: window.innerWidth, vh: window.innerHeight };
}

// Put the speech bubble on the side of her that faces the middle of the screen.
function bubbleSide() {
    const { W, vw } = dims();
    el.classList.toggle('is-right', pose.x + W / 2 > vw / 2);
}

function say(line) {
    bubble.textContent = line;
    bubbleSide();
    el.classList.add('is-saying');
}

const GLITCH_MS = 340;

async function glitchIn() {
    el.classList.add('is-shown', 'is-glitch');
    await wait(GLITCH_MS);
    el.classList.remove('is-glitch');
}

async function glitchOut() {
    el.classList.remove('is-saying');
    el.classList.add('is-glitch');
    await wait(GLITCH_MS);
    el.classList.remove('is-glitch', 'is-shown');
    await wait(250);
}

async function flicker() {
    el.classList.add('is-glitch');
    await wait(GLITCH_MS);
    el.classList.remove('is-glitch');
}

/* -------------------------------------------------------------------- modes */

const MODES = {
    // A green display frame snaps open, she glitches into it, says something, glitches out.
    async pop(line) {
        const { W, H, vw, vh } = dims();
        const left = Math.random() < 0.5;
        pose.x = clamp(left ? rand(16, vw * 0.22) : rand(vw * 0.7, vw - W - 16), 8, vw - W - 8);
        pose.y = clamp(rand(vh * 0.4, vh - H - 24), 48, vh - H - 8);
        pose.yaw = left ? 0.5 : -0.5; // face the middle of the page
        pose.roll = 0;

        el.classList.add('is-hud');
        await wait(260);
        await glitchIn();
        setTimeout(() => el.classList.remove('is-hud'), 500);
        say(line);
        await wait(3400);
        await glitchOut();
    },

    // Glitches in at one side, floats across, skips ahead once, glitches out at the other side.
    async drift(line) {
        const { W, H, vw, vh } = dims();
        const dir = Math.random() < 0.5 ? 1 : -1;
        const x0 = dir > 0 ? vw * 0.04 : vw * 0.96 - W;
        const x1 = dir > 0 ? vw * 0.96 - W : vw * 0.04;
        const span = x1 - x0;
        const ms = clamp(vw * 8, 4500, 10000);
        pose.x = x0;
        pose.y = clamp(rand(vh * 0.2, vh * 0.6), 48, vh - H - 8);
        pose.yaw = dir * 0.85; // face where she's going
        pose.roll = -dir * 0.08;

        await glitchIn();
        await tween(ms * 0.4, (p) => (pose.x = x0 + span * 0.4 * p));
        // Signal drops for a moment and she skips ahead.
        el.classList.add('is-glitch');
        await wait(GLITCH_MS / 2);
        pose.x = x0 + span * 0.6;
        await wait(GLITCH_MS / 2);
        el.classList.remove('is-glitch');
        say(line);
        await tween(ms * 0.4, (p) => (pose.x = x0 + span * (0.6 + 0.4 * p)));
        await glitchOut();
    },

    // Rises from the bottom edge, has a look, sinks back down.
    async peek(line) {
        const { W, H, vw, vh } = dims();
        const top = vh - H * 0.6;
        pose.x = rand(vw * 0.08, Math.max(vw * 0.08, vw * 0.92 - W));
        pose.y = vh;
        pose.yaw = rand(-0.4, 0.4);
        pose.roll = 0;

        el.classList.add('is-shown');
        await tween(650, (p) => (pose.y = lerp(vh, top, easeOut(p))));
        say(line);
        await wait(1300);
        await flicker();
        await wait(1400);
        el.classList.remove('is-saying');
        await tween(450, (p) => (pose.y = lerp(top, vh, easeIn(p))));
        el.classList.remove('is-shown');
    },
};

/* ---------------------------------------------------------------- appearing */

/**
 * Make her show up. Returns false straight away if she's already out or can't
 * appear right now; otherwise true (she appears once the model has loaded).
 */
function appear({ mode, line } = {}) {
    if (busy || document.hidden) return false;
    busy = true;
    line ??= pick(LINES);
    mode = reduceMotion ? 'pop' : MODES[mode] ? mode : pick(Object.keys(MODES));

    getStage()
        .then(async (s) => {
            stage = s;
            if (!body.firstChild) body.appendChild(stage.canvas);
            if (!el.isConnected) document.body.appendChild(el);
            stage.resize(el.offsetWidth, el.offsetHeight);
            el.classList.add('is-on');
            document.dispatchEvent(new CustomEvent('capri:appear', { detail: { line, mode } }));
            requestAnimationFrame(loop);
            await MODES[mode](line);
        })
        .catch(() => {
            // No WebGL, or the model didn't load: she still "speaks" where someone's listening.
            document.dispatchEvent(new CustomEvent('capri:appear', { detail: { line, mode: 'none' } }));
        })
        .finally(() => {
            el.classList.remove('is-on', 'is-shown', 'is-saying', 'is-hud', 'is-glitch');
            busy = false;
        });
    return true;
}

window.Capri = { appear };

/* ---------------------------------------------------------------- schedule */

const forced = new URLSearchParams(window.location.search).has('capri');
let count = 0;

function schedule(delay) {
    // Start downloading her a little early so she's ready on time.
    setTimeout(() => getStage().catch(() => {}), Math.max(0, delay - 3000));
    setTimeout(() => {
        if (appear()) count++;
        if (count < config.max) schedule(rand(...config.every));
    }, delay);
}

if (forced) {
    schedule(1200);
} else if (Math.random() < config.chance) {
    schedule(rand(...config.first));
}
