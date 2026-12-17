// Short stereo bank, one request on the Imperial wheel only. See audio/imperador.txt.
// Browsers decode at the device's rate. Keep the same 24 kHz clock as wheel-score.
const rate = 24000;
// Eight 192 ms slots, then a guard interval before the unchanged stereo stop.
const stopAt = 1.92;
const bankSeconds = stopAt + 3;
const url = new URL('../audio/imperador.mp3', import.meta.url);
let bank, loading;

export function unpackImperial(decoded) {
    if (decoded.numberOfChannels !== 2 || !Number.isFinite(decoded.sampleRate)
        || !Number.isFinite(decoded.length) || Math.abs(decoded.length / decoded.sampleRate - bankSeconds) > .12) {
        throw new Error('Formato inesperado do áudio imperial');
    }
    const step = decoded.sampleRate / rate;
    const channels = [0, 1].map(c => decoded.getChannelData(c));
    // Some decoders retain MP3 priming. The first pin has an immediate transient.
    const first = channels[0].findIndex(s => Math.abs(s) > .003);
    const start = first > .018 * decoded.sampleRate ? Math.max(0, first - .002 * decoded.sampleRate) : 0;
    const pcm = channels.map(src => {
        const out = new Float32Array(Math.round(rate * bankSeconds));
        for (let i = 0; i < out.length; i++) {
            const pos = start + i * step, j = Math.floor(pos);
            if (j + 1 >= src.length) break;
            out[i] = src[j] + (src[j + 1] - src[j]) * (pos - j);
        }
        return out;
    });
    function clip(at, length) {
        const offset = Math.round(at * rate), size = Math.round(length * rate);
        return pcm.map(data => {
            const samples = data.subarray(offset, offset + size);
            // Suppress codec bleed at slice boundaries.
            for (let k = 0; k < 240; k++) {
                if (k < 24) samples[k] *= k / 24;
                samples[size - 1 - k] *= k / 240;
            }
            return samples;
        });
    }
    return {
        clicks: Array.from({length: 8}, (_, i) => clip(i * .192, .14)[0]),
        stop: clip(stopAt, 3),
    };
}

export function prepareImperial(context) {
    if (bank || !context?.decodeAudioData || typeof fetch !== 'function') return;
    if (loading) return loading;
    loading = fetch(url).then(response => {
        if (!response.ok) throw new Error('HTTP ' + response.status);
        return response.arrayBuffer();
    }).then(bytes => context.decodeAudioData(bytes))
      .then(decoded => { bank = unpackImperial(decoded); })
      .catch(() => { /* The synthesized kit remains available offline. */ })
      .finally(() => { loading = null; });
    return loading;
}

export function imperialBank() {
    return bank;
}
