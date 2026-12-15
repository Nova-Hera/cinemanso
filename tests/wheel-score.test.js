import test from 'node:test';
import assert from 'node:assert/strict';
import { cueTime, renderSpin, spinProgress, spinScore } from '../resources/js/wheel-score.js';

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

test('os quatro temas têm assinaturas distintas, sem saturação e com pausa antes da revelação', () => {
    const score = spinScore(start, distance, sectors, duration);
    const signatures = new Map();
    for (const theme of ['adaptation', 'cinema', 'christmas', 'orbit']) {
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
