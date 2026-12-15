import test, { beforeEach } from 'node:test';
import assert from 'node:assert/strict';

// Simulate Web Audio without a sound device. Keep the actual sound generation code.
let notes = [], guizos = 0, silenced = 0, mp3 = [], paused = 0;
const node = () => ({
    gain: {
        setValueAtTime() {}, linearRampToValueAtTime() {}, exponentialRampToValueAtTime() {},
        cancelScheduledValues() {}, setTargetAtTime() { silenced++; }
    },
    frequency: {}, connect(other) { return other; }, start() {}, stop() {}
});
class AudioContext {
    state = 'running';
    sampleRate = 48000;
    currentTime = 0;
    createGain = node;
    createBiquadFilter = node;
    createOscillator() { const item = node(); notes.push(item); return item; }
    createBufferSource() {
        guizos++;
        return { ...node(), start(at, offset) { starts.push(offset); }, stop(at) { stops.push(at); } };
    }
    createBuffer(channels, size) { return { getChannelData: () => new Float32Array(size) }; }
}
globalThis.document = { addEventListener() {} };
globalThis.window = { AudioContext };
const played = [], starts = [], stops = [];
let pending;
globalThis.Audio = class {
    constructor(url) { mp3.push(url); this.url = url; }
    play() {
        played.push(this.url);
        if (this.url === 'pending.mp3') return pending.promise;
        if (this.url === 'missing.mp3') return Promise.reject(new Error('File missing'));
        return Promise.resolve();
    }
    pause() { paused++; }
};

beforeEach(() => {
    notes.length = mp3.length = played.length = starts.length = stops.length = 0;
    guizos = silenced = paused = 0;
    pending = undefined;
});
const { spinProgress } = await import('../resources/js/wheel-effects.js');
const { flourish, follow } = window.cinemaEffects;

test('o giro acelera, mantém a velocidade na junção e termina gradualmente em repouso', () => {
    assert.equal(spinProgress(0), 0);
    assert.equal(spinProgress(1), 1);
    const step = .001;
    const speeds = Array.from({length:1000}, (_, i) =>
        (spinProgress((i + 1) * step) - spinProgress(i * step)) / step);
    assert.ok(speeds.every(v => v > 0));
    assert.ok(speeds[0] < .02 && speeds.at(-1) < .001);
    assert.ok(Math.abs(speeds[99] - speeds[100]) < .02);
    assert.ok(speeds.slice(1,100).every((v,i) => v > speeds[i]));
    assert.ok(speeds.slice(101).every((v,i) => v < speeds[100+i]));
});

test('apenas Natal toca os sinos e guizos, mesmo quando existe o MP3 de Adaptação', () => {
    const stop = flourish('christmas', 'spin.mp3');
    assert.equal(mp3.length, 0);
    assert.equal(notes.length, 33);
    assert.ok(guizos > 0);
    stop();
    assert.equal(silenced, 1);
});

for (const url of ['spin.mp3', '']) {
    test('Cinema preserva o acorde B de quatro notas ' + (url ? 'mesmo com MP3' : 'sem MP3'), () => {
        const stop = flourish('cinema', url);
        assert.deepEqual(mp3, []);
        assert.deepEqual(notes.map(note => note.frequency.value), [392, 493.88, 587.33, 783.99]);
        assert.equal(guizos, 0);
        stop();
        assert.equal(silenced, 4);
    });
}

test('Adaptação toca o efeito A uma vez e permite interromper o MP3', () => {
    const stop = flourish('adaptation', 'spin.mp3');
    assert.deepEqual(mp3, ['spin.mp3']);
    assert.deepEqual(played, ['spin.mp3']);
    assert.equal(notes.length, 0);
    assert.equal(guizos, 0);
    assert.equal(paused, 0);
    stop();
    assert.equal(paused, 1);
});

for (const url of ['', 'missing.mp3']) {
    test('Adaptação usa três notas de reserva ' + (url ? 'se a reprodução falha' : 'sem MP3'), async () => {
        const stop = flourish('adaptation', url);
        await Promise.resolve();
        assert.deepEqual(mp3, url ? [url] : []);
        assert.deepEqual(played, mp3);
        assert.equal(notes.length, 3);
        assert.equal(guizos, 0);
        stop();
        assert.equal(silenced, 3);
    });
}

test('interromper Adaptação antes da falha do MP3 impede o acorde tardio', async () => {
    pending = Promise.withResolvers();
    const stop = flourish('adaptation', 'pending.mp3');
    assert.deepEqual(played, ['pending.mp3']);
    stop();
    pending.reject(new Error('Playback cancelled'));
    await Promise.resolve();
    assert.equal(paused, 1);
    assert.equal(notes.length, 0);
    assert.equal(guizos, 0);
});

test('Órbita tem acorde próprio e o controle de silêncio interrompe todas as notas', () => {
    flourish('orbit', 'spin.mp3')();
    assert.equal(guizos, 0);
    assert.equal(notes.length, 5);
    assert.equal(silenced, 5);
    assert.equal(mp3.length, 0);
});

test('o ponteiro reage às divisões até no modo silencioso e encerra ao cancelar', () => {
    let animate = 0, queued;
    globalThis.requestAnimationFrame = next => { queued = next; };
    const spin = { playState: 'running', currentTime: 0, effect: { getTiming: () => ({duration:16000}) } };
    const needle = {isConnected: true, animate() { animate++; }};
    follow(spin, needle, 0, 12 * 360, [{centerAngle:90}, {centerAngle:270}], () => null);
    for(let ms = 0; ms < 16000; ms += 16) { spin.currentTime = ms; queued(); }
    assert.equal(animate, 24);
    assert.equal(notes.length, 0);
    spin.playState = 'idle';
    const last = queued;
    queued = null;
    last();
    assert.equal(queued, null);
});

test('só Adaptação espera o instante de ressonância do giro original', () => {
    const { cueTime } = window.cinemaEffects;
    assert.equal(cueTime('adaptation', 16000), 15230);
    for (const theme of ['cinema', 'orbit', 'christmas']) assert.equal(cueTime(theme, 16000), 14000);
    assert.equal(cueTime('adaptation', 250), 100);
});

test('o aro retoma o giro no ponto correto e avança exatamente um oitavo de volta', () => {
    const tracks = [];
    const node = { animate(frames, options) {
        const track = { frames, ...options, cancel() { this.cancelled = true; } };
        tracks.push(track);
        return track;
    } };
    let cancel;
    const spin = {
        currentTime: 15700,
        effect: { getTiming: () => ({duration: 16000}) },
        addEventListener(name, callback) { if (name === 'cancel') cancel = callback; }
    };
    window.cinemaEffects.adaptationMotion(spin, node, node);
    assert.equal(tracks.length, 2);
    const [ring, light] = tracks;
    assert.equal(ring.frames[1].offset * ring.duration, 15490);
    assert.equal(ring.frames.at(-1).transform, 'rotate(45deg)');
    assert.equal(light.frames.at(-1).opacity, 1);
    assert.ok(tracks.every(track => track.currentTime === 15700));
    cancel();
    assert.ok(tracks.every(track => track.cancelled));
});

test('com movimento reduzido o aro também fica parado', () => {
    const spin = { effect: { getTiming: () => ({duration: 250}) } };
    const target = { animate() { assert.fail('Não animar o aro'); } };
    window.cinemaEffects.adaptationMotion(spin, target, target);
});

test('trocas de tema, silêncio e retorno respeitam a posição do disco', async () => {
    const { getContext } = await import('../resources/js/xmas-jingle.js');
    const context = getContext();
    let next, theme = 'cinema';
    globalThis.requestAnimationFrame = callback => { next = callback; };
    const spin = { playState:'running', currentTime:3200, effect:{ getTiming:() => ({duration:16000}) } };
    const needle = { isConnected:true, animate() {} };
    const track = follow(spin, needle, 0, 4450, [{centerAngle:90}, {centerAngle:270}], () => theme);
    assert.deepEqual(starts, [3.2]);
    context.currentTime = 1;
    spin.currentTime = 4200;
    next();
    assert.deepEqual(starts, [3.2]);
    theme = 'adaptation';
    track.sync();
    assert.equal(stops.length, 1);
    theme = null;
    track.sync();
    assert.equal(stops.length, 2);
    context.state = 'suspended';
    theme = 'orbit';
    next();
    assert.deepEqual(starts, [3.2, 4.2]);
    context.state = 'running';
    spin.currentTime = 6950;
    next();
    assert.deepEqual(starts, [3.2, 4.2, 6.95]);
    spin.currentTime = 14000;
    next();
    assert.equal(stops.length, 3);
    assert.deepEqual(mp3, []);
    theme = 'adaptation';
    track.sync();
    assert.equal(starts.at(-1), 14);
    track.stop();
    track.sync();
    next();
    assert.equal(stops.length, 4);
    assert.equal(starts.length, 4);
    context.currentTime = 0;
});
