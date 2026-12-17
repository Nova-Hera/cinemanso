import test from 'node:test';
import assert from 'node:assert/strict';
import { imperialBank, prepareImperial, unpackImperial } from '../resources/js/emperor-audio.js';
import { cueTime, renderEmperorStop, renderSpin, spinProgress, spinScore } from '../resources/js/wheel-score.js';

const duration = 16000;
const start = 17;
const distance = 12 * 360 + 71;
// Setores 0–80°, 80–200° e 200–360°. O ponteiro lê o disco no sentido inverso.
const sectors = [40, 140, 280].map(centerAngle => ({ centerAngle }));
const angleAt = ms => distance * spinProgress(ms / duration);

test('o som acompanha as divisões desiguais e cada volta a partir da posição inicial', () => {
    const score = spinScore(start, distance, sectors, duration);
    assert.equal(score.duration, duration);
    assert.equal(score.hits.length, 36);
    for (const [i, ms] of score.hits.entries()) {
        const expected = Math.floor(i / 3) * 360 + [160, 280, 360][i % 3];
        assert.ok(Math.abs(start + angleAt(ms) - expected) < 1, 'divisão ' + i);
    }
    assert.equal(score.turns.length, 13);
    assert.equal(score.turns[0], 0);
    for (const [i, ms] of score.turns.entries()) {
        assert.ok(Math.abs(angleAt(ms) - i * 360) < 1, 'volta ' + i);
    }
    const laps = score.turns.slice(1).map((ms, i) => ms - score.turns[i]);
    assert.ok(laps[0] > laps[1]);
    assert.ok(laps.at(-1) > laps.at(-2));
});

test('a cadência limita os impactos em discos com muitas divisões', () => {
    const dense = Array.from({ length: 60 }, (_, i) => ({ centerAngle: 3 + i * 6 }));
    const { hits } = spinScore(start, distance, dense, duration);
    assert.ok(hits.length > 36);
    assert.ok(hits.every((ms, i) => ms >= 0 && ms <= duration && (!i || ms - hits[i - 1] > 62)));
});

const context = {
    createBuffer(numberOfChannels, length, sampleRate) {
        const channels = Array.from({ length: numberOfChannels }, () => new Float32Array(length));
        return { numberOfChannels, length, sampleRate, getChannelData: i => channels[i] };
    }
};

// A autocorrelação normalizada distingue timbres mesmo quando o volume muda.
function signature(samples) {
    return [1, 4, 12, 24, 48].map(lag => {
        let energy = 0, product = 0;
        for (let i = lag; i < samples.length; i++) {
            energy += samples[i] ** 2;
            product += samples[i] * samples[i - lag];
        }
        return product / energy;
    });
}

test('os cinco temas têm assinaturas distintas, sem saturação e com pausa antes da revelação', () => {
    const score = spinScore(start, distance, sectors, duration);
    const signatures = new Map();
    for (const theme of ['adaptation', 'cinema', 'christmas', 'orbit', 'emperor']) {
        const audio = renderSpin(context, theme, score);
        assert.equal(audio.numberOfChannels, 2, theme);
        assert.equal(audio.sampleRate, 24000, theme);
        assert.equal(audio.length, cueTime(theme, duration) * 24, theme);
        for (let ch = 0; ch < 2; ch++) {
            const samples = audio.getChannelData(ch);
            let peak = 0;
            for (const sample of samples) peak = Math.max(peak, Math.abs(sample));
            assert.ok(peak > 0 && peak < 1, theme + ' canal ' + ch + ' pico ' + peak);
            assert.ok(samples.subarray(-40 * 24).every(sample => sample === 0), theme + ' pausa');
        }
        const current = signature(audio.getChannelData(0));
        for (const [other, previous] of signatures) {
            assert.ok(current.some((value, i) => Math.abs(value - previous[i]) > 0.001), theme + ' e ' + other);
        }
        signatures.set(theme, current);
    }
});

test('os 24 pinos por volta seguem a posição do disco, qualquer que seja a lista de filmes', () => {
    const one = [{centerAngle:180}];
    const many = Array.from({length:70}, (_, i) => ({centerAngle:360 * (i + .5) / 70}));
    for (const start of [0, -23, 155.25, 381]) {
        const { pins } = spinScore(start, 4500, one, duration);
        assert.equal(pins.length, 300);
        assert.deepEqual(spinScore(start, 4500, many, duration).pins, pins);
        for (const [i, ms] of pins.entries()) {
            const angle = start + spinProgress(ms / duration) * 4500;
            const expected = 7.5 + 15 * (Math.ceil((start - 7.5) / 15) + i);
            assert.ok(Math.abs(angle - expected) < .06);
        }
        const gaps = pins.slice(1).map((ms, i) => ms - pins[i]);
        assert.ok(gaps[0] > gaps[3] && Math.min(...gaps) < 25);
        assert.ok(gaps.slice(-12).every((gap, i, tail) => !i || gap > tail[i - 1]));
    }
    // Neither the departure nor the exact destination should fire a spurious click.
    const aligned = spinScore(7.5, 360, one, duration).pins;
    assert.equal(aligned.length, 23);
    assert.ok(aligned[0] > 0 && aligned.at(-1) < duration);
});

test('a reserva mecânica também termina no último pino, sem quique adicional', () => {
    assert.equal(cueTime('emperor', duration), duration);
    const audio = renderSpin(context, 'emperor', {duration, pins:[180, 520, 15000]});
    for (let ch = 0; ch < 2; ch++) {
        const samples = audio.getChannelData(ch);
        assert.ok(samples.subarray(15000 * 24, 15050 * 24).some(x => Math.abs(x) > .02));
        assert.ok(samples.subarray(15200 * 24).every(s => s === 0));
    }
});

test('o fecho é estéreo e breve, com impacto central antes da cauda de ressonância', () => {
    const audio = renderEmperorStop(context);
    const left = audio.getChannelData(0);
    const right = audio.getChannelData(1);
    assert.ok(audio.length <= 1.5 * audio.sampleRate);
    assert.ok(left.some((sample, i) => Math.abs(right[i] - sample) > .01));
    for (const samples of [left, right]) {
        let peak = 0, attack = 0, tail = 0;
        for (const [i, sample] of samples.entries()) {
            peak = Math.max(peak, Math.abs(sample));
            if (i < .25 * audio.sampleRate) attack += sample ** 2;
            if (i >= audio.sampleRate) tail += sample ** 2;
        }
        assert.equal(Math.abs(samples[0]), 0);
        assert.equal(samples.at(-1), 0);
        assert.ok(peak > .2 && peak < .45, 'pico ' + peak);
        assert.ok(attack > 0 && attack < .08 ** 2 * audio.sampleRate * .25);
        assert.ok(tail > 0 && tail < .01 * attack);
    }
});

test('o banco estéreo respeita a taxa do aparelho e separa os oito estalos do trovão', () => {
    assert.throws(() => unpackImperial({numberOfChannels:1}));
    for (const sampleRate of [24000, 44100, 48000]) {
        const decoded = context.createBuffer(2, Math.round(4.92 * sampleRate), sampleRate);
        for (let ch = 0; ch < 2; ch++) {
            const raw = decoded.getChannelData(ch);
            raw.fill(.025);
            raw.fill(.22 + ch * .07, Math.round(1.92 * sampleRate));
        }
        const bank = unpackImperial(decoded);
        assert.equal(bank.clicks.length, 8);
        assert.ok(bank.clicks.every(click => click.length === 3360));
        const end = renderEmperorStop(context, bank);
        assert.equal(end.length, 72000);
        for (let ch = 0; ch < 2; ch++) {
            const y = end.getChannelData(ch);
            assert.ok(Math.abs(y[120] - (.22 + ch * .07)) < .001);
            assert.equal(y.at(-1), 0);
        }
        const spin = renderSpin(context, 'emperor', spinScore(start, distance, sectors, duration), bank);
        assert.equal(spin.length, 384000);
        assert.ok(spin.getChannelData(0).subarray(-1200).every(s => s === 0));
        assert.ok(spin.getChannelData(0).some(s => s > 0));
    }
});

test('o carregamento falho mantém a síntese e o próximo pedido reutiliza uma só decodificação', async t => {
    let requests = 0;
    const previous = globalThis.fetch;
    t.after(() => { globalThis.fetch = previous; });
    globalThis.fetch = async url => {
        assert.ok(url.href.endsWith('/audio/imperador.mp3'));
        requests++;
        return {ok:requests > 1, arrayBuffer:async () => new ArrayBuffer(1)};
    };
    const ctx = {decodeAudioData:async () => context.createBuffer(2,118080,24000)};
    await prepareImperial(ctx);
    assert.equal(imperialBank(), undefined);
    assert.ok(renderEmperorStop(context, imperialBank()).getChannelData(0).some(s => s > .02));
    await Promise.all([prepareImperial(ctx), prepareImperial(ctx)]);
    await prepareImperial(ctx);
    assert.equal(requests, 2);
    assert.equal(imperialBank().stop[0].length, 72000);
});

test('a lingueta só soa nos pinos e acompanha mudanças de duração sem cortar a parada', () => {
    const bank = {clicks: [new Float32Array([.16, .12, .03, 0])]};
    for (const duration of [8000, 16000, 18000]) {
        const score = spinScore(start, distance, sectors, duration);
        const spin = renderSpin(context, 'emperor', score, bank);
        const channel = spin.getChannelData(0);
        assert.equal(channel.length, duration * 24);
        for (const ms of score.pins) assert.ok(channel[Math.round(ms * 24)] > .04);
        assert.ok(channel.subarray(Math.round((score.pins.at(-1) + 20) * 24)).every(x => x === 0));
        assert.ok(channel.subarray(0, Math.round(score.pins[0] * 24)).every(x => x === 0));
        assert.ok(channel.subarray(-1200).every(x => x === 0));
    }
});
