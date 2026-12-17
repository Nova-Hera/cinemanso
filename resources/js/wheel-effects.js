// The disc is animated by the browser. The pointer and sound follow its timeline.
import { imperialBank, prepareImperial } from './emperor-audio.js';
import { getContext, playXmasJingle } from './xmas-jingle.js';
import { spinScore, renderSpin, renderEmperorStop, cueTime, instruments } from './wheel-score.js';
export { spinProgress, cueTime } from './wheel-score.js';

const modes = {
    cinema: [392, 493.88, 587.33, 783.99],
    adaptation: [130.81, 196, 392],
    orbit: [329.63, 493.88, 739.99, 987.77, 1318.51],
};

function tone(hz, delay, duration, intensity, type = 'sine') {
    const context = getContext();
    if (!context || context.state !== 'running') return;
    const at = context.currentTime + delay;
    const osc = context.createOscillator();
    const gain = context.createGain();
    osc.frequency.value = hz;
    osc.type = type;
    gain.gain.setValueAtTime(0, at);
    gain.gain.linearRampToValueAtTime(intensity, at + .004);
    gain.gain.exponentialRampToValueAtTime(.0001, at + duration);
    osc.connect(gain).connect(context.destination);
    osc.start(at);
    osc.stop(at + duration + .01);
    return () => {
        gain.gain.cancelScheduledValues(context.currentTime);
        gain.gain.setTargetAtTime(0, context.currentTime, .008);
    };
}

let prepared;
function preload(url) {
    if (!url || prepared?.src === url) return;
    prepared = new Audio(url);
    prepared.preload = 'auto';
}

const reducedMotion = window.matchMedia?.('(prefers-reduced-motion: reduce)');

function chainLock(offsetMs) {
    if (reducedMotion?.matches || document.hidden) return;
    const context = getContext();
    if (context?.state !== 'running') return;
    try {
        const source = context.createBufferSource();
        source.buffer = renderEmperorStop(context, imperialBank());
        const gain = context.createGain();
        source.connect(gain).connect(context.destination);
        const now = context.currentTime;
        source.start(now, offsetMs / 1000);
        let stopped = false;
        function cleanup() {
            stopped = true;
            document.removeEventListener?.('visibilitychange', stop);
            reducedMotion?.removeEventListener?.('change', stop);
        }
        function stop() {
            if (stopped) return;
            cleanup();
            gain.gain.setTargetAtTime(0, context.currentTime, .004);
            source.stop(context.currentTime + .025);
        }
        source.onended = cleanup;
        document.addEventListener('visibilitychange', stop);
        reducedMotion?.addEventListener?.('change', stop);
        return stop;
    } catch (error) {
        console.warn('Som da corrente indisponível', error);
    }
}

function flourish(theme, url, offsetMs = 0) {
    if (theme === 'emperor') return chainLock(offsetMs);
    if (theme === 'christmas') return playXmasJingle(.23);
    let audio, stopped = false, notes = [];
    const synth = () => {
        if (!stopped) notes = (modes[theme] ?? modes.cinema).map((hz, i) => tone(hz, .13 * i, .75, .062));
    };
    if (theme === 'adaptation' && url) {
        audio = prepared?.src === url ? prepared : new Audio(url);
        prepared = null;
        if (offsetMs > 0) audio.currentTime = offsetMs / 1000;
        audio.play().catch(synth);
    } else synth();
    return () => {
        stopped = true;
        audio?.pause();
        notes.forEach(stop => stop?.());
    };
}

function warmUp(theme) {
    if (theme === 'emperor' && !document.hidden && !reducedMotion?.matches) {
        prepareImperial(getContext());
    }
    // Prepare the short instrument samples before the first frame when possible.
    window.requestIdleCallback?.(() => instruments(theme));
}

function follow(spin, needle, start, distance, segments, sound, scene = sound) {
    const duration = spin.effect.getTiming().duration;
    const score = spinScore(start, distance, segments, duration);
    let index = 0, lastHits, lastMs = -1, playing, finished = false, failed = false;
    let lastTheme, imperialTrack, recorded;
    const stopTrack = () => {
        if (!playing) return;
        const { context, source, gain } = playing;
        playing = null;
        gain.gain.cancelScheduledValues(context.currentTime);
        gain.gain.setTargetAtTime(0, context.currentTime, .004);
        source.stop(context.currentTime + .025);
    };
    const stop = () => {
        finished = true;
        document.removeEventListener?.('visibilitychange', sync);
        reducedMotion?.removeEventListener?.('change', sync);
        stopTrack();
    };
    const sync = () => {
        if (finished || failed) return;
        if (!needle?.isConnected) return stop();
        const theme = sound();
        const ms = spin.currentTime || 0;
        if (!theme || spin.playState !== 'running' || ms >= cueTime(theme, duration)
            || (theme === 'emperor' && (duration < 1000 || reducedMotion?.matches || document.hidden))) {
            stopTrack();
            return;
        }
        const context = getContext();
        if (theme !== lastTheme) {
            if (theme === 'emperor') prepareImperial(context);
            lastTheme = theme;
        }
        if (context?.state !== 'running') {
            stopTrack();
            return;
        }
        // A quick first spin can precede the MP3 decode. Join the recorded
        // performance at the disc's current offset, without restarting it.
        if (theme === 'emperor' && !recorded && imperialBank() && duration - ms > 250) {
            recorded = imperialBank();
            imperialTrack = null;
            stopTrack();
        }
        if (playing) {
            const clock = (context.currentTime - playing.origin) * 1000;
            if (theme === playing.theme && Math.abs(ms - clock) < 120) return;
            stopTrack();
        }
        try {
            const source = context.createBufferSource();
            // Keep the same performance on a late join or clock correction.
            if (theme === 'emperor') imperialTrack ??= renderSpin(context, theme, score, recorded);
            source.buffer = theme === 'emperor' ? imperialTrack : renderSpin(context, theme, score);
            const gain = context.createGain();
            source.connect(gain);
            gain.connect(context.destination);
            const now = context.currentTime;
            const offset = ms / 1000;
            if (offset > .02) {
                gain.gain.setValueAtTime(0, now);
                gain.gain.linearRampToValueAtTime(1, now + .016);
            }
            source.start(now, offset);
            playing = { source, context, gain, theme, origin: now - offset };
        } catch (error) {
            // Audio restrictions or a closed device must never block the draw.
            failed = true;
            console.warn('Som de giro indisponível', error);
        }
    };
    const step = () => {
        if (finished || !needle?.isConnected || !['running','paused'].includes(spin.playState)) return stop();
        const ms = spin.currentTime || 0;
        // Skip past crossings on a late join instead of replaying a burst.
        const imperial = scene() === 'emperor';
        const hits = imperial ? score.pins : score.hits;
        if (hits !== lastHits || ms < lastMs) index = 0;
        lastHits = hits;
        while (index < hits.length && hits[index] <= ms) index++;
        const hit = hits[index - 1];
        if (hit > lastMs && ms - hit < 62) {
            const t = ms / duration;
            const gap = (hits[index] ?? duration) - hit;
            const rebound = Math.min(165, 65 + 105*t*t);
            const angle = imperial ? Math.min(8, 2.8 + gap * .055) : 8;
            needle.animate([{transform:'rotate(-' + angle + 'deg)'},{transform:'rotate(' + angle / 4 + 'deg)'},{transform:'rotate(0deg)'}],
                {duration:imperial ? Math.min(rebound, gap) : rebound, easing:'ease-out'});
        }
        lastMs = ms;
        sync();
        requestAnimationFrame(step);
    };
    document.addEventListener('visibilitychange', sync);
    reducedMotion?.addEventListener?.('change', sync);
    spin.addEventListener?.('cancel', stop, { once: true });
    spin.addEventListener?.('finish', stop, { once: true });
    sync();
    requestAnimationFrame(step);
    return { stop, sync };
}

// The original clip's strongest resonance is 770 ms in.
function adaptationMotion(spin, ring, glow) {
    if (!ring || !glow) return;
    const duration = spin.effect.getTiming().duration;
    if (duration < 1000) return;
    const onset = cueTime('adaptation', duration);
    const still = 'rotate(0deg)';
    const tracks = [
        ring.animate([
            { transform: still },
            { transform: still, offset: (onset + 260) / duration, easing: 'cubic-bezier(.40,0,.23,1)' },
            { transform: 'rotate(45deg)' }
        ], { id: 'adaptation-step', duration }),
        glow.animate([
            { opacity: 0 },
            { opacity: 0, offset: 1 - 1000 / duration },
            { opacity: .38, offset: (onset + 260) / duration, easing: 'ease-in' },
            { opacity: 1 }
        ], { id: 'adaptation-flash', duration }),
    ];
    for (const track of tracks) track.currentTime = spin.currentTime || 0;
    spin.addEventListener('cancel', () => tracks.forEach(a => a.cancel()), { once: true });
}

window.cinemaEffects = { follow, flourish, preload, cueTime, adaptationMotion, warmUp };
