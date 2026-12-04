"""Música original (sin derechos de terceros) para los 3 anuncios.
Uso: python3 music.py  -> escribe A.wav, B.wav, C.wav en esta carpeta.
"""
import wave
import numpy as np

SR = 44100
rng = np.random.default_rng(7)


def note(n):  # MIDI -> Hz
    return 440.0 * 2 ** ((n - 69) / 12)


def env(n, a=0.005, d=0.2):
    t = np.arange(n) / SR
    return np.minimum(t / a, 1) * np.exp(-t / d)


def put(buf, start, sig, gain=1.0):
    i = int(start * SR)
    if i >= len(buf):
        return
    sig = sig[: len(buf) - i]
    buf[i:i + len(sig)] += sig * gain


def kick(dur=0.35, f0=150, f1=45):
    n = int(dur * SR); t = np.arange(n) / SR
    f = f1 + (f0 - f1) * np.exp(-t * 25)
    return np.sin(2 * np.pi * np.cumsum(f) / SR) * env(n, 0.002, 0.12)


def noise_hit(dur, decay, hp=True):
    n = int(dur * SR); x = rng.standard_normal(n)
    if hp:
        x = np.diff(x, prepend=0)
    return x * env(n, 0.001, decay)


def clap():
    return noise_hit(0.25, 0.06, hp=False) * 0.6 + noise_hit(0.25, 0.03) * 0.4


def hat():
    return noise_hit(0.08, 0.015) * 0.5


def pluck(n_, dur=0.3, d=0.12, bright=3):
    n = int(dur * SR); t = np.arange(n) / SR; f = note(n_)
    s = sum(np.sin(2 * np.pi * f * k * t) / k ** 1.3 * np.exp(-t * k * bright) for k in range(1, 6))
    return s * env(n, 0.003, d)


def bass(n_, dur, saw=True):
    n = int(dur * SR); t = np.arange(n) / SR; f = note(n_)
    s = sum(np.sin(2 * np.pi * f * k * t) / k for k in range(1, 5)) if saw else np.sin(2 * np.pi * f * t)
    e = np.minimum(t / 0.01, 1) * np.minimum((dur - t) / 0.03, 1).clip(0, 1)
    return s * e


def bell(n_, dur=1.2):
    n = int(dur * SR); t = np.arange(n) / SR; f = note(n_)
    s = np.sin(2 * np.pi * f * t + 1.8 * np.sin(2 * np.pi * f * 3.5 * t) * np.exp(-t * 4))
    return s * env(n, 0.002, 0.45)


def swish(dur=1.6):  # brush sweep: band-ish noise with swell
    n = int(dur * SR); x = rng.standard_normal(n)
    x = np.convolve(np.diff(x, prepend=0), np.ones(6) / 6, mode='same')
    t = np.arange(n) / SR
    return x * np.sin(np.pi * t / dur) ** 2 * (0.6 + 0.4 * np.sin(2 * np.pi * 9 * t))


def riser(dur):
    n = int(dur * SR); t = np.arange(n) / SR
    x = np.diff(rng.standard_normal(n), prepend=0)
    return x * (t / dur) ** 2


def sleigh(dur=0.12):
    n = int(dur * SR); t = np.arange(n) / SR
    s = sum(np.sin(2 * np.pi * f * t) for f in (5200, 6300, 7400)) / 3
    return (s * 0.5 + noise_hit(dur, 0.03) * 0.5) * env(n, 0.001, 0.04)


def master(buf, path, fade_out=0.8):
    n = len(buf); fo = int(fade_out * SR)
    buf[-fo:] *= np.linspace(1, 0, fo)
    buf[: int(0.02 * SR)] *= np.linspace(0, 1, int(0.02 * SR))
    buf = np.tanh(buf * 1.3)  # soft clip / glue
    buf /= np.max(np.abs(buf)) / 0.89
    st = np.stack([buf, buf], 1)
    with wave.open(path, 'wb') as w:
        w.setnchannels(2); w.setsampwidth(2); w.setframerate(SR)
        w.writeframes((st * 32767).astype('<i2').tobytes())


# ---------- A: house 120 BPM, Am F C G; swishes on each brush sweep; drop at kit reveal ----------
def track_a(dur=15.0):
    b = np.zeros(int(dur * SR)); beat = 0.5
    chords = [(57, [69, 72, 76]), (53, [65, 69, 72]), (48, [64, 67, 72]), (55, [62, 67, 71])]
    nb = int(dur / beat)
    for i in range(nb):
        t = i * beat; bar = i // 4; root, ch = chords[bar % 4]
        full = t >= 2.4
        if full or i % 2 == 0:
            put(b, t, kick(), 0.9)
        if full and i % 2 == 1:
            put(b, t, clap(), 0.35)
        if full:
            put(b, t + beat / 2, hat(), 0.35)
            put(b, t + beat / 2, bass(root - 12, beat / 2 - 0.02), 0.22)
        for k in range(2):  # 8th-note arpeggio
            put(b, t + k * beat / 2, pluck(ch[(i * 2 + k) % 3], 0.4), 0.16 if full else 0.1)
    for s in (2.6, 4.8, 7.0):
        put(b, s, swish(1.7), 0.22)
    put(b, 7.0, riser(2.0), 0.12)  # build into reveal at 9 s
    put(b, 9.0, noise_hit(1.2, 0.5, hp=False), 0.25)  # impact
    put(b, 13.0, bell(81, 1.5), 0.25)  # CTA ding
    return b


# ---------- B: trap 95 BPM; sparse intro on the hook, beat drops at the split demo (3 s) ----------
def track_b(dur=12.0):
    b = np.zeros(int(dur * SR)); beat = 60 / 95
    prog = [50, 50, 46, 48]  # D D Bb C
    put(b, 0.0, bass(38, 1.4, saw=False), 0.55)
    put(b, 1.4, bass(38, 1.4, saw=False), 0.55)
    for t in np.arange(0, 3.0, beat):
        put(b, t, pluck(74, 0.5, 0.25, 2), 0.13)
    put(b, 2.4, riser(0.6), 0.18)
    i = 0; t = 3.0
    while t < dur:
        bar = i // 4; r = prog[bar % 4]
        if i % 4 in (0, 3) or (i % 8 == 6):
            put(b, t, kick(0.5, 120, 40), 0.9)
            put(b, t, bass(r - 12, beat * 0.95, saw=False), 0.5)
        if i % 4 == 2:
            put(b, t, clap(), 0.5)
        roll = 4 if i % 8 == 7 else 2
        for k in range(roll):
            put(b, t + k * beat / roll, hat(), 0.32)
        put(b, t, pluck(r + 24, 0.4, 0.15), 0.1)
        i += 1; t = 3.0 + i * beat
    put(b, 8.4, bell(86, 1.2), 0.2)  # "Soy detailer en Roca"
    return b


# ---------- C: festive 128 BPM, sleigh bells + original bell melody in C ----------
def track_c(dur=10.0):
    b = np.zeros(int(dur * SR)); beat = 60 / 128
    chords = [(48, [60, 64, 67]), (45, [57, 60, 64]), (53, [57, 60, 65]), (55, [59, 62, 67])]
    melody = [76, 79, 81, 79, 76, 74, 72, 74, 76, 76, 79, 84, 83, 81, 79, None]  # original
    nb = int(dur / beat)
    for i in range(nb):
        t = i * beat; root, ch = chords[(i // 4) % 4]
        put(b, t, kick(0.3), 0.7)
        if i % 2 == 1:
            put(b, t, clap(), 0.25)
        put(b, t + beat / 2, sleigh(), 0.35); put(b, t + beat / 4 * 3, sleigh(), 0.2)
        put(b, t, bass(root - 12, beat * 0.9, saw=False), 0.3)
        put(b, t, pluck(ch[i % 3] + 12, 0.3), 0.08)
        m = melody[i % 16]
        if m and t >= 1.8:  # melody enters when the box opens
            put(b, t, bell(m, 1.0), 0.22)
    put(b, 1.6, riser(0.5), 0.15)
    return b


if __name__ == '__main__':
    import os
    here = os.path.dirname(os.path.abspath(__file__))
    for name, fn in (('A', track_a), ('B', track_b), ('C', track_c)):
        master(fn(), os.path.join(here, f'{name}.wav'))
        print('ok', name)
