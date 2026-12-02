// The moving background without a browser: the script runs against a canvas that only records what is drawn.
// Run: node tests/effects.cjs
const path = require('path');

let failed = 0;
const check = (ok, what, extra) => { console.log(`${ok ? 'PASS' : 'FAIL'} ${what}${ok || !extra ? '' : ' ' + JSON.stringify(extra)}`); if (!ok) failed++; };

const context = (log) => new Proxy({}, {
    get: (t, name) => (name in t ? t[name] : (...args) => { log.push([name, ...args]); }),
    set: (t, name, value) => { t[name] = value; return true; },
});
const canvas = (w, h) => {
    const log = [];
    return { log, width: 0, height: 0, style: {}, isConnected: true, dataset: {}, getContext: () => context(log), getBoundingClientRect: () => ({ width: w, height: h }) };
};
const made = [];
let queued = null;
global.window = { devicePixelRatio: 1, dispatchEvent() {} };
global.Event = class { constructor(type) { this.type = type; } };
global.matchMedia = () => ({ matches: false, addEventListener() {} });
global.document = { hidden: false, getElementById: () => null, addEventListener() {}, createElement: () => { const cv = canvas(0, 0); made.push(cv); return cv; }, documentElement: { classList: { contains: () => true, add() {}, remove() {} }, style: {} } };
global.requestAnimationFrame = (fn) => { queued = fn; return 1; };

require(path.join(__dirname, '..', 'resources', 'js', 'effects.js'));

const fx = global.window.SimplifyThemesFx;
const frame = (type, extra = {}) => {
    const cv = canvas(1200, 800);
    const run = fx.run(cv, () => ({ type, amount: 100, speed: 100, size: 100, glow: 0, dir: 180, strength: 100, col: '#ffffff', ...extra }));
    queued(1000); queued(1033);
    run.stop();
    return cv.log;
};

check(fx.types.includes('snow'), 'snow is one of the effects');
const snow = frame('snow');
const flakes = snow.filter(([name]) => name === 'drawImage');
const dots = snow.filter(([name]) => name === 'arc');
check(flakes.length > 10 && dots.length > 10, 'snow is flakes near and dots far', { flakes: flakes.length, dots: dots.length });
check(flakes.every(([, , x, y, w, h]) => w === h && x === -w / 2 && y === -h / 2 && w >= 9 && w <= 20), 'a flake is stamped around its own middle, larger than any dot', { sizes: flakes.slice(0, 4).map((f) => f[4]) });
check(dots.every(([, , , r]) => r < 1.9), 'the dots are the small pieces', { largest: Math.max(...dots.map((d) => d[3])) });
check(made.length >= 1 && made.length <= 3 && made.every((cv) => cv.log.filter(([name]) => name === 'rotate').length === 6 && cv.log.some(([name]) => name === 'stroke')), 'each flake shape is drawn once, with six arms', { made: made.length });
const before = made.length;
frame('snow');
check(made.length === before, 'a second canvas with the same colour stamps the same shapes');
frame('snow', { col: '#6f8fa3' });
check(made.length > before, 'another colour gets its own shapes');
const big = frame('snow', { size: 200 }).filter(([name]) => name === 'drawImage');
check(big.length > 0 && Math.min(...big.map((f) => f[4])) >= 18, 'Size makes the flakes larger', { smallest: Math.min(...big.map((f) => f[4])) });
check(frame('rain').every(([name]) => name !== 'drawImage'), 'the other effects draw as before');

// TH-B24: on a phone the browser's bar slides away and back while scrolling, which makes the page a little taller or
// shorter. The snow went on where it was; it used to start again with new flakes, so they jumped on every scroll.
{
    let h = 800, w = 390;
    const cv = canvas(0, 0);
    cv.getBoundingClientRect = () => ({ width: w, height: h });
    const run = fx.run(cv, () => ({ type: 'snow', amount: 100, speed: 100, size: 100, glow: 0, dir: 180, strength: 100, col: '#ffffff' }));
    queued(5000); queued(5040);
    const pieces = run.pieces, first = pieces && pieces[0] && { ...pieces[0] };
    h = 740; queued(5080);
    check(run.pieces === pieces && cv.height === 740, 'a page that only gets shorter (the browser bar) keeps its flakes', { same: run.pieces === pieces, height: cv.height });
    h = 800; queued(5120);
    check(run.pieces === pieces && Math.abs(run.pieces[0].x - first.x) < 5, 'and taller again: the same flakes, where they were', { same: run.pieces === pieces });
    w = 800; queued(5160);
    check(run.pieces !== pieces, 'a wider page (a turned phone) gets flakes for its new width');
    run.stop();
}

process.exit(failed ? 1 : 0);
