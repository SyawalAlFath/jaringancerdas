<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>Catur</title>
    <style>
        :root {
            --bg: #e9edf2;
            --fg: #17212c;
            --card: #fff;
            --light: #dfe6ee;
            --dark: #7a93ad;
            --mute: #566474;
            --accent: #2c4a6b;
            --line: #b9c4d0;
            box-sizing: border-box;
            padding-top: env(safe-area-inset-top, 0px);
            padding-bottom: env(safe-area-inset-bottom, 0px)
        }

        @media (prefers-color-scheme:dark) {
            :root:not([data-theme="light"]) {
                --bg: #141a21;
                --fg: #e6ebf0;
                --card: #1f2832;
                --light: #b7c3d0;
                --dark: #566f89;
                --mute: #9aa8b6;
                --line: #34414f
            }
        }

        :root[data-theme="dark"] {
            --bg: #141a21;
            --fg: #e6ebf0;
            --card: #1f2832;
            --light: #b7c3d0;
            --dark: #566f89;
            --mute: #9aa8b6;
            --line: #34414f
        }

        html {
            scroll-padding-top: env(safe-area-inset-top, 0px)
        }

        body {
            margin: 0;
            background: var(--bg);
            color: var(--fg);
            font: 16px/1.4 Georgia, "Times New Roman", serif
        }

        .wrap {
            max-width: 560px;
            margin: 0 auto;
            padding: 12px
        }

        h1 {
            font-size: 1.5rem;
            margin: 4px 0 10px;
            letter-spacing: .01em
        }

        .bar {
            display: flex;
            gap: 6px;
            flex-wrap: wrap;
            margin-bottom: 8px
        }

        select,
        button {
            font: inherit;
            font-size: .9rem;
            padding: 6px 10px;
            border-radius: 6px;
            border: 1px solid var(--line);
            background: var(--card);
            color: var(--fg)
        }

        button {
            cursor: pointer
        }

        button.p {
            background: var(--accent);
            border-color: var(--accent);
            color: #fff
        }

        :focus-visible {
            outline: 3px solid #e6a800;
            outline-offset: 2px
        }

        #status {
            font-weight: 700;
            margin: 8px 0;
            min-height: 1.4em
        }

        #board {
            display: grid;
            grid-template-columns: repeat(8, minmax(0, 1fr));
            grid-template-rows: repeat(8, minmax(0, 1fr));
            width: 100%;
            aspect-ratio: 1;
            border-radius: 4px;
            overflow: hidden;
            user-select: none;
            box-shadow: 0 0 2px var(--line)
        }

        .sq {
            position: relative;
            min-width: 0;
            min-height: 0;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            font-size: min(10.5vw, 56px);
            line-height: 1
        }

        .sq.l {
            background: var(--light)
        }

        .sq.d {
            background: var(--dark)
        }

        .sq.last::before {
            content: "";
            position: absolute;
            inset: 0;
            background: rgba(255, 196, 0, .45)
        }

        .sq.sel {
            box-shadow: inset 0 0 0 4px #e6a800
        }

        .sq.chk {
            box-shadow: inset 0 0 0 4px #d32f2f, inset 0 0 10px 4px #d32f2f
        }

        .sq.hint::after {
            content: "";
            position: absolute;
            width: 28%;
            height: 28%;
            border-radius: 50%;
            background: rgba(0, 0, 0, .3)
        }

        .sq.hint.cap::after {
            width: 88%;
            height: 88%;
            background: none;
            border: 5px solid rgba(0, 0, 0, .3)
        }

        .pc {
            position: relative;
            z-index: 1;
            pointer-events: none
        }

        .pw {
            color: #fff;
            text-shadow: 0 0 2px #000, 0 0 2px #000, 0 1px 3px #000
        }

        .pb {
            color: #10151b;
            text-shadow: 0 0 2px rgba(255, 255, 255, .45)
        }

        .pw svg {
            fill: #fff;
            stroke: #000
        }

        .pb svg {
            fill: #10151b;
            stroke: rgba(255, 255, 255, .7)
        }

        .co {
            position: absolute;
            font-size: 10px;
            font-weight: 700;
            color: #000;
            opacity: .55;
            pointer-events: none;
            font-family: system-ui, sans-serif
        }

        .co.r {
            top: 2px;
            left: 3px
        }

        .co.f {
            bottom: 1px;
            right: 3px
        }

        #moves {
            margin-top: 10px;
            background: var(--card);
            border: 1px solid var(--line);
            border-radius: 6px;
            padding: 8px 10px;
            font-size: .9rem;
            max-height: 110px;
            overflow: auto;
            color: var(--mute)
        }

        .hint-t {
            font-size: .85rem;
            color: var(--mute);
            margin-top: 8px
        }

        .modal {
            position: fixed;
            inset: 0;
            background: rgba(0, 0, 0, .55);
            display: none;
            align-items: center;
            justify-content: center;
            z-index: 5
        }

        .modal.on {
            display: flex
        }

        .modal>div {
            background: var(--card);
            padding: 14px;
            border-radius: 10px;
            display: flex;
            gap: 8px;
            align-items: center;
            flex-wrap: wrap;
            justify-content: center
        }

        .modal button {
            font-size: 2.2rem;
            padding: 2px 12px;
            line-height: 1.2
        }
    </style>
</head>

<body>
    <div class="wrap">
        <h1>Catur</h1>
        <div class="bar">
            <select id="mode" aria-label="Mode">
                <option value="w">Kamu Putih, lawan komputer</option>
                <option value="b">Kamu Hitam (komputer jalan duluan)</option>
                <option value="2">2 pemain</option>
            </select>
            <select id="lvl" aria-label="Tingkat">
                <option value="1">Mudah</option>
                <option value="2" selected>Sedang</option>
                <option value="3">Sulit</option>
            </select>
        </div>
        <div class="bar">
            <button class="p" id="new">Permainan baru</button>
            <button id="undo">Batalkan</button>
            <button id="flip">Putar papan</button>
        </div>
        <div id="status"></div>
        <div id="board"></div>
        <div class="hint-t">Klik bidak, lalu klik petak tujuan.</div>
    </div>
    <div class="modal" id="promo">
        <div>Promosi menjadi:</div><span id="pbtns"></span>
    </div>
    <script>
        const G = {
            P: '♟',
            N: '♞',
            B: '♝',
            R: '♜',
            Q: '♛',
            K: '♚'
        };
        const V = {
            p: 100,
            n: 320,
            b: 330,
            r: 500,
            q: 900,
            k: 0
        };
        const KN = [
            [-1, 2],
            [1, 2],
            [-2, 1],
            [2, 1],
            [-1, -2],
            [1, -2],
            [-2, -1],
            [2, -1]
        ];
        const ORTH = [
                [-1, 0],
                [1, 0],
                [0, 1],
                [0, -1]
            ],
            DIA = [
                [1, 1],
                [1, -1],
                [-1, 1],
                [-1, -1]
            ],
            KG = ORTH.concat(DIA);
        const isW = p => p === p.toUpperCase();
        const nm = i => 'abcdefgh' [i & 7] + (8 - (i >> 3));
        const PAWN = '<svg viewBox="0 0 45 45" width="0.82em" height="0.82em" style="display:block"><path stroke-width="1.6" stroke-linecap="round" d="M22.5 9c-2.21 0-4 1.79-4 4 0 .89.29 1.71.78 2.38C17.33 16.5 16 18.59 16 21c0 2.03.94 3.84 2.41 5.03-3 1.06-7.41 5.55-7.41 13.47h23c0-7.92-4.41-12.41-7.41-13.47 1.47-1.19 2.41-3 2.41-5.03 0-2.41-1.33-4.5-3.28-5.62.49-.67.78-1.49.78-2.38 0-2.21-1.79-4-4-4z"/></svg>';
        const glyph = p => p.toUpperCase() === 'P' ? PAWN : G[p.toUpperCase()] + '\uFE0E';

        function init() {
            const b = [...'rnbqkbnr', ...Array(8).fill('p'), ...Array(32).fill(''), ...Array(8).fill('P'), ...'RNBQKBNR'];
            return {
                b,
                turn: 'w',
                castle: {
                    K: 1,
                    Q: 1,
                    k: 1,
                    q: 1
                },
                ep: -1,
                half: 0
            };
        }

        function attacked(b, sq, byW) {
            const r = sq >> 3,
                c = sq & 7;
            const at = (rr, cc) => rr >= 0 && rr < 8 && cc >= 0 && cc < 8 ? b[(rr << 3) + cc] : '';
            const pr = byW ? r + 1 : r - 1,
                p = byW ? 'P' : 'p';
            if (at(pr, c - 1) === p || at(pr, c + 1) === p) return true;
            const N = byW ? 'N' : 'n',
                K = byW ? 'K' : 'k';
            for (const [dr, dc] of KN)
                if (at(r + dr, c + dc) === N) return true;
            for (const [dr, dc] of KG)
                if (at(r + dr, c + dc) === K) return true;
            const R = byW ? 'R' : 'r',
                B = byW ? 'B' : 'b',
                Q = byW ? 'Q' : 'q';
            for (const [dirs, X] of [
                    [ORTH, R],
                    [DIA, B]
                ])
                for (const [dr, dc] of dirs) {
                    let rr = r + dr,
                        cc = c + dc;
                    while (rr >= 0 && rr < 8 && cc >= 0 && cc < 8) {
                        const p = b[(rr << 3) + cc];
                        if (p) {
                            if (p === Q || p === X) return true;
                            break;
                        }
                        rr += dr;
                        cc += dc;
                    }
                }
            return false;
        }

        function pseudo(s) {
            const b = s.b,
                w = s.turn === 'w',
                out = [];
            for (let f = 0; f < 64; f++) {
                const p = b[f];
                if (!p || isW(p) !== w) continue;
                const r = f >> 3,
                    c = f & 7,
                    t = p.toLowerCase();
                if (t === 'p') {
                    const d = w ? -1 : 1,
                        pr = r + d;
                    if (pr < 0 || pr > 7) continue;
                    const push = (to, ep) => (w ? pr === 0 : pr === 7) ? ['q', 'r', 'b', 'n'].forEach(q => out.push({
                        f,
                        t: to,
                        p: q
                    })) : out.push({
                        f,
                        t: to,
                        ep
                    });
                    if (!b[(pr << 3) + c]) {
                        push((pr << 3) + c);
                        if ((r === (w ? 6 : 1)) && !b[((r + 2 * d) << 3) + c]) out.push({
                            f,
                            t: ((r + 2 * d) << 3) + c
                        });
                    }
                    for (const dc of [-1, 1]) {
                        const cc = c + dc;
                        if (cc < 0 || cc > 7) continue;
                        const to = (pr << 3) + cc;
                        if (b[to] && isW(b[to]) !== w) push(to);
                        else if (to === s.ep) push(to, 1);
                    }
                } else if (t === 'n' || t === 'k') {
                    for (const [dr, dc] of(t === 'n' ? KN : KG)) {
                        const rr = r + dr,
                            cc = c + dc;
                        if (rr < 0 || rr > 7 || cc < 0 || cc > 7) continue;
                        const q = b[(rr << 3) + cc];
                        if (!q || isW(q) !== w) out.push({
                            f,
                            t: (rr << 3) + cc
                        });
                    }
                    if (t === 'k' && (w ? f === 60 : f === 4)) {
                        const [ks, qs] = w ? ['K', 'Q'] : ['k', 'q'];
                        const a = i => attacked(b, i, !w);
                        if (s.castle[ks] && !b[f + 1] && !b[f + 2] && !a(f) && !a(f + 1) && !a(f + 2)) out.push({
                            f,
                            t: f + 2,
                            cs: 1
                        });
                        if (s.castle[qs] && !b[f - 1] && !b[f - 2] && !b[f - 3] && !a(f) && !a(f - 1) && !a(f - 2)) out.push({
                            f,
                            t: f - 2,
                            cs: 1
                        });
                    }
                } else {
                    for (const [dr, dc] of(t === 'r' ? ORTH : t === 'b' ? DIA : KG)) {
                        let rr = r + dr,
                            cc = c + dc;
                        while (rr >= 0 && rr < 8 && cc >= 0 && cc < 8) {
                            const q = b[(rr << 3) + cc];
                            if (!q) out.push({
                                f,
                                t: (rr << 3) + cc
                            });
                            else {
                                if (isW(q) !== w) out.push({
                                    f,
                                    t: (rr << 3) + cc
                                });
                                break;
                            }
                            rr += dr;
                            cc += dc;
                        }
                    }
                }
            }
            return out;
        }

        function apply(s, m) {
            const b = s.b.slice(),
                w = s.turn === 'w',
                p = b[m.f],
                cap = b[m.t];
            b[m.t] = m.p ? (w ? m.p.toUpperCase() : m.p) : b[m.f];
            b[m.f] = '';
            if (m.ep) b[m.t + (w ? 8 : -8)] = '';
            if (m.cs) {
                const [a, z] = m.t === 62 ? [63, 61] : m.t === 58 ? [56, 59] : m.t === 6 ? [7, 5] : [0, 3];
                b[z] = b[a];
                b[a] = '';
            }
            const c = {
                ...s.castle
            };
            if (p === 'K') {
                c.K = 0;
                c.Q = 0;
            }
            if (p === 'k') {
                c.k = 0;
                c.q = 0;
            }
            for (const i of [m.f, m.t]) {
                if (i === 63) c.K = 0;
                if (i === 56) c.Q = 0;
                if (i === 7) c.k = 0;
                if (i === 0) c.q = 0;
            }
            const pawn = p.toLowerCase() === 'p';
            return {
                b,
                turn: w ? 'b' : 'w',
                castle: c,
                ep: pawn && Math.abs(m.t - m.f) === 16 ? (m.f + m.t) / 2 : -1,
                half: (cap || pawn) ? 0 : s.half + 1
            };
        }

        function legal(s) {
            const w = s.turn === 'w';
            return pseudo(s).filter(m => {
                const n = apply(s, m);
                return !attacked(n.b, n.b.indexOf(w ? 'K' : 'k'), !w)
            });
        }

        function inCheck(s) {
            const w = s.turn === 'w';
            return attacked(s.b, s.b.indexOf(w ? 'K' : 'k'), !w)
        }

        function evalS(s) {
            let v = 0;
            for (let i = 0; i < 64; i++) {
                const p = s.b[i];
                if (!p) continue;
                const w = isW(p),
                    t = p.toLowerCase(),
                    r = i >> 3,
                    c = i & 7;
                const cen = 14 - Math.abs(2 * r - 7) - Math.abs(2 * c - 7);
                let x = V[t];
                if (t === 'n' || t === 'b') x += cen * 3;
                if (t === 'p') x += cen * 1.5 + (w ? 6 - r : r - 1) * 5;
                v += w ? x : -x;
            }
            return v;
        }

        function order(s, ms) {
            const sc = m => (s.b[m.t] ? V[s.b[m.t].toLowerCase()] * 10 - V[s.b[m.f].toLowerCase()] / 10 : 0) + (m.p ? 500 : 0);
            return ms.sort((a, b) => sc(b) - sc(a));
        }

        function nega(s, d, a, b) {
            const ms = legal(s);
            if (!ms.length) return inCheck(s) ? -99999 - d : 0;
            if (d === 0) return (s.turn === 'w' ? 1 : -1) * evalS(s);
            for (const m of order(s, ms)) {
                const v = -nega(apply(s, m), d - 1, -b, -a);
                if (v >= b) return b;
                if (v > a) a = v;
            }
            return a;
        }
        const LV = {
            1: {
                d: 1,
                n: 80
            },
            2: {
                d: 2,
                n: 10
            },
            3: {
                d: 3,
                n: 3
            }
        };

        function best(s, L) {
            let bv = -Infinity,
                bm = null;
            for (const m of order(s, legal(s))) {
                const v = -nega(apply(s, m), L.d - 1, -1e9, 1e9) + Math.random() * L.n;
                if (v > bv) {
                    bv = v;
                    bm = m;
                }
            }
            return bm;
        }

        let H = [{
                s: init()
            }],
            sel = -1,
            flipped = false,
            busy = false,
            over = false,
            gen = 0,
            pending = null;
        const $ = id => document.getElementById(id);
        const cur = () => H[H.length - 1].s;
        const human = () => $('mode').value === '2' ? null : $('mode').value;
        const humanTurn = () => {
            const h = human();
            return !h || cur().turn === h;
        };

        function render() {
            const s = cur(),
                L = legal(s),
                chk = inCheck(s),
                w = s.turn === 'w';
            const tg = new Set(L.filter(m => m.f === sel).map(m => m.t));
            const lm = H.length > 1 ? H[H.length - 1].m : null,
                ks = chk ? s.b.indexOf(w ? 'K' : 'k') : -1;
            let h = '';
            for (let k = 0; k < 64; k++) {
                const i = flipped ? 63 - k : k,
                    r = i >> 3,
                    c = i & 7,
                    p = s.b[i];
                let cls = 'sq ' + ((r + c) % 2 ? 'd' : 'l');
                if (i === sel) cls += ' sel';
                if (lm && (i === lm.f || i === lm.t)) cls += ' last';
                if (tg.has(i)) cls += ' hint' + (p || (i === s.ep && s.b[sel] && s.b[sel].toLowerCase() === 'p') ? ' cap' : '');
                if (i === ks) cls += ' chk';
                h += '<div class="' + cls + '" data-i="' + i + '">' + (k % 8 === 0 ? '<span class="co r">' + (8 - r) + '</span>' : '') + (k >= 56 ? '<span class="co f">' + 'abcdefgh' [c] + '</span>' : '') + (p ? '<span class="pc ' + (isW(p) ? 'pw' : 'pb') + '">' + (glyph(p)) + '</span>' : '') + '</div>';
            }
            $('board').innerHTML = h;
            let t = '';
            if (!L.length) {
                over = true;
                t = chk ? 'Skakmat! ' + (w ? 'Hitam' : 'Putih') + ' menang.' : 'Remis (pat).';
            } else if (s.half >= 100) {
                over = true;
                t = 'Remis (aturan 50 langkah).';
            } else {
                over = false;
                t = 'Giliran ' + (w ? 'Putih' : 'Hitam') + (chk ? ' - Skak!' : '') + (busy ? ' (komputer berpikir...)' : '');
            }
            $('status').textContent = t;
        }

        function doMove(m) {
            const s = cur(),
                p = s.b[m.f],
                ns = apply(s, m);
            let san = m.cs ? (m.t === 62 ? 'O-O' : 'O-O-O') : (p.toUpperCase() === 'P' ? '' : p.toUpperCase()) + nm(m.f) + ((s.b[m.t] || m.ep) ? 'x' : '-') + nm(m.t) + (m.p ? '=' + m.p.toUpperCase() : '');
            const has = legal(ns).length === 0,
                ck = inCheck(ns);
            san += has && ck ? '#' : ck ? '+' : '';
            H.push({
                s: ns,
                m,
                san
            });
            sel = -1;
            render();
            maybeAI();
        }

        function maybeAI() {
            if (over || humanTurn()) return;
            busy = true;
            render();
            const g = gen;
            setTimeout(() => {
                if (g !== gen) return;
                const m = best(cur(), LV[$('lvl').value]);
                busy = false;
                doMove(m);
            }, 60);
        }

        function click(i) {
            if (over || busy || !humanTurn()) return;
            const s = cur(),
                mv = legal(s).filter(m => m.f === sel && m.t === i);
            if (mv.length) {
                if (mv[0].p) {
                    pending = mv;
                    const w = s.turn === 'w';
                    $('pbtns').innerHTML = ['q', 'r', 'b', 'n'].map(q => '<button data-q="' + q + '" aria-label="' + q + '">' + (glyph(w ? q.toUpperCase() : q)) + '</button>').join('');
                    $('promo').classList.add('on');
                    return;
                }
                doMove(mv[0]);
                return;
            }
            const p = s.b[i];
            sel = (p && isW(p) === (s.turn === 'w')) ? i : -1;
            render();
        }

        function newGame() {
            H = [{
                s: init()
            }];
            sel = -1;
            gen++;
            busy = false;
            flipped = $('mode').value === 'b';
            render();
            maybeAI();
        }
        $('board').onclick = e => {
            const q = e.target.closest('.sq');
            if (q) click(+q.dataset.i);
        };
        $('pbtns').onclick = e => {
            const b = e.target.closest('button');
            if (!b || !pending) return;
            const m = pending.find(x => x.p === b.dataset.q) || pending[0];
            pending = null;
            $('promo').classList.remove('on');
            doMove(m);
        };
        $('new').onclick = newGame;
        $('mode').onchange = newGame;
        $('lvl').onchange = newGame;
        $('flip').onclick = () => {
            flipped = !flipped;
            render();
        };
        $('undo').onclick = () => {
            if (H.length < 2) return;
            H.pop();
            if (human() && H.length > 1 && !humanTurn()) H.pop();
            gen++;
            busy = false;
            sel = -1;
            render();
            maybeAI();
        };
        render();
    </script>
</body>

</html>