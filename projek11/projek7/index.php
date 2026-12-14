<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>WebAmp</title>
    <style>
        :root {
            --page: #e4e2dc;
            --ink: #2a2a28;
            --sub: #6b6a64;
            box-sizing: border-box;
            padding-top: env(safe-area-inset-top, 0px);
            padding-bottom: env(safe-area-inset-bottom, 0px)
        }

        @media (prefers-color-scheme:dark) {
            :root:not([data-theme="light"]) {
                --page: #16171a;
                --ink: #d8d8d2;
                --sub: #8a8a84
            }
        }

        :root[data-theme="dark"] {
            --page: #16171a;
            --ink: #d8d8d2;
            --sub: #8a8a84
        }

        * {
            box-sizing: border-box
        }

        html {
            scroll-padding-top: env(safe-area-inset-top, 0px)
        }

        body {
            margin: 0;
            background: var(--page);
            color: var(--ink);
            font-family: "Trebuchet MS", Verdana, sans-serif;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 20px 12px
        }

        #wrap {
            width: 100%;
            max-width: 380px;
            display: flex;
            flex-direction: column;
            gap: 3px
        }

        .win {
            background: linear-gradient(#4a4d5c, #2c2e3a);
            border: 2px solid;
            border-color: #7a7e92 #15161c #15161c #7a7e92;
            padding: 0 0 6px;
            color: #c9ccd8;
            user-select: none
        }

        .tb {
            height: 16px;
            background: linear-gradient(90deg, #1b2a5e, #3a56b8 50%, #1b2a5e);
            font-size: 10px;
            font-weight: bold;
            letter-spacing: 2px;
            text-align: center;
            color: #e8ecff;
            line-height: 16px;
            margin-bottom: 6px
        }

        .row {
            display: flex;
            gap: 6px;
            padding: 0 6px
        }

        .led {
            background: #000;
            border: 2px solid;
            border-color: #15161c #7a7e92 #7a7e92 #15161c;
            font-family: "Courier New", monospace;
            color: #2cff5a
        }

        #time {
            width: 100px;
            height: 50px;
            font-size: 26px;
            line-height: 46px;
            text-align: center;
            letter-spacing: 1px;
            cursor: pointer;
            flex: none
        }

        #viz {
            flex: 1;
            height: 50px;
            min-width: 0;
            display: block;
            width: 100%
        }

        #marq {
            margin: 6px 6px 0;
            height: 20px;
            overflow: hidden;
            white-space: nowrap;
            font-size: 13px;
            line-height: 18px;
            padding: 0 4px
        }

        #marq span {
            display: inline-block;
            padding-left: 100%;
            animation: sc 14s linear infinite
        }

        @keyframes sc {
            to {
                transform: translateX(-100%)
            }
        }

        @media (prefers-reduced-motion:reduce) {
            #marq span {
                animation: none;
                padding-left: 0
            }
        }

        .info {
            margin: 4px 6px 0;
            font-size: 10px;
            display: flex;
            gap: 10px;
            color: #2cff5a;
            font-family: "Courier New", monospace;
            background: #000;
            border: 2px solid;
            border-color: #15161c #7a7e92 #7a7e92 #15161c;
            padding: 1px 4px
        }

        input[type=range] {
            -webkit-appearance: none;
            appearance: none;
            background: transparent;
            height: 12px;
            margin: 0;
            cursor: pointer
        }

        input[type=range]::-webkit-slider-runnable-track {
            height: 8px;
            background: #0a0b10;
            border: 1px solid #6a6e82;
            border-radius: 0
        }

        input[type=range]::-moz-range-track {
            height: 8px;
            background: #0a0b10;
            border: 1px solid #6a6e82
        }

        input[type=range]::-webkit-slider-thumb {
            -webkit-appearance: none;
            width: 16px;
            height: 12px;
            margin-top: -3px;
            background: linear-gradient(#d9dbe6, #8a8ea4);
            border: 1px solid #15161c
        }

        input[type=range]::-moz-range-thumb {
            width: 14px;
            height: 10px;
            border-radius: 0;
            background: linear-gradient(#d9dbe6, #8a8ea4);
            border: 1px solid #15161c
        }

        input[type=range]:focus-visible,
        button:focus-visible {
            outline: 2px solid #2cff5a;
            outline-offset: 1px
        }

        #seek {
            width: calc(100% - 12px);
            margin: 8px 6px 0;
            display: block
        }

        .ctl {
            display: flex;
            align-items: center;
            gap: 3px;
            padding: 0 6px;
            margin-top: 8px
        }

        button {
            font: inherit;
            background: linear-gradient(#aeb2c6, #6a6e82);
            color: #10111a;
            border: 2px solid;
            border-color: #e0e2ee #3a3c4c #3a3c4c #e0e2ee;
            height: 22px;
            min-width: 30px;
            font-size: 12px;
            cursor: pointer;
            padding: 0 4px
        }

        button:active {
            border-color: #3a3c4c #e0e2ee #e0e2ee #3a3c4c
        }

        button.on {
            background: linear-gradient(#52ff7e, #1c9c3c)
        }

        #vol {
            width: 70px;
            margin-left: auto
        }

        .sp {
            width: 6px
        }

        #eq {
            display: none
        }

        #eq.show {
            display: block
        }

        .bands {
            display: flex;
            justify-content: space-between;
            padding: 0 10px;
            height: 90px
        }

        .band {
            display: flex;
            flex-direction: column;
            align-items: center;
            font-size: 9px;
            gap: 4px
        }

        .band input {
            writing-mode: vertical-lr;
            direction: rtl;
            width: 12px;
            height: 70px;
            -webkit-appearance: slider-vertical;
            appearance: auto
        }

        #pl .list {
            background: #000;
            margin: 0 6px;
            border: 2px solid;
            border-color: #15161c #7a7e92 #7a7e92 #15161c;
            height: 200px;
            overflow-y: auto
        }

        .it {
            display: flex;
            padding: 2px 6px;
            font-size: 12px;
            color: #2cff5a;
            cursor: pointer;
            gap: 8px;
            font-family: Verdana, sans-serif
        }

        .it .n {
            flex: 1;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap
        }

        .it.cur {
            color: #fff;
            background: #0a2a8a
        }

        .it:hover {
            background: #12183a
        }

        .empty {
            color: #6b9a77;
            font-size: 12px;
            padding: 14px;
            line-height: 1.5
        }

        .hint {
            margin-top: 12px;
            font-size: 12px;
            color: var(--sub);
            max-width: 380px;
            text-align: center;
            line-height: 1.5
        }

        #drop {
            position: fixed;
            inset: 0;
            background: rgba(10, 42, 138, .7);
            display: none;
            align-items: center;
            justify-content: center;
            color: #fff;
            font-size: 22px;
            z-index: 9
        }
    </style>
</head>

<body>
    <div id="wrap">
        <div class="win" id="main">
            <div class="tb">WEBAMP</div>
            <div class="row">
                <div class="led" id="time">00:00</div>
                <div class="led" style="flex:1;min-width:0"><canvas id="viz" width="190" height="46"></canvas></div>
            </div>
            <div class="led" id="marq"><span id="title">Tambahkan lagu untuk mulai</span></div>
            <div class="info"><span id="fmt">---</span><span id="st">STOP</span><span id="cnt">0 lagu</span></div>
            <input type="range" id="seek" min="0" max="1000" value="0" aria-label="Posisi lagu">
            <div class="ctl">
                <button id="prev" title="Sebelumnya">◀|</button>
                <button id="play" title="Putar">▶</button>
                <button id="pause" title="Jeda">▌▌</button>
                <button id="stop" title="Berhenti">■</button>
                <button id="next" title="Berikutnya">|▶</button>
                <button id="add" title="Tambah file">▣</button>
                <span class="sp"></span>
                <button id="shuf" title="Acak">SH</button>
                <button id="rep" title="Ulang">RP</button>
                <input type="range" id="vol" min="0" max="100" value="75" aria-label="Volume">
            </div>
            <div class="ctl" style="margin-top:6px">
                <button id="eqb" class="on">EQ</button>
                <button id="plb" class="on">PL</button>
                <span style="font-size:10px;margin-left:auto">Spasi: putar/jeda · ←/→: maju/mundur</span>
            </div>
        </div>
        <div class="win" id="eq" style="display:block">
            <div class="tb">EQUALIZER</div>
            <div class="row" style="margin-bottom:6px"><button id="eqon" class="on">ON</button><button id="eqreset">RESET</button></div>
            <div class="bands" id="bands"></div>
        </div>
        <div class="win" id="pl">
            <div class="tb">PLAYLIST</div>
            <div class="list" id="list"></div>
            <div class="row" style="margin-top:6px">
                <button id="add2">+ TAMBAH</button><button id="rm">- HAPUS</button><button id="clr">BERSIHKAN</button>
            </div>
        </div>
    </div>
    <p class="hint">Pilih atau seret file MP3, OGG, WAV, atau FLAC ke halaman ini. File tetap di perangkat Anda dan tidak diunggah.</p>
    <div id="drop">Lepas file musik di sini</div>
    <input type="file" id="file" accept="audio/*" multiple hidden>
    <script>
        const $ = id => document.getElementById(id);
        const audio = new Audio();
        audio.preload = "metadata";
        let list = [],
            cur = -1,
            sel = -1,
            shuffle = false,
            repeat = false,
            ctx, analyser, filters = [],
            eqOn = true,
            peaks = new Array(19).fill(0);
        const FREQS = [60, 170, 310, 600, 1000, 3000, 6000, 12000, 14000, 16000];
        const LBL = ["60", "170", "310", "600", "1K", "3K", "6K", "12K", "14K", "16K"];

        // Equalizer UI
        const bands = $("bands");
        FREQS.forEach((f, i) => {
            const d = document.createElement("div");
            d.className = "band";
            d.innerHTML = '<input type="range" min="-12" max="12" step="0.5" value="0" aria-label="EQ ' + LBL[i] + '"><span>' + LBL[i] + '</span>';
            d.firstChild.addEventListener("input", applyEq);
            bands.appendChild(d);
        });

        function applyEq() {
            if (!filters.length) return;
            [...bands.querySelectorAll("input")].forEach((el, i) => {
                filters[i].gain.value = eqOn ? +el.value : 0
            });
        }
        $("eqon").onclick = e => {
            eqOn = !eqOn;
            e.target.classList.toggle("on", eqOn);
            applyEq()
        };
        $("eqreset").onclick = () => {
            bands.querySelectorAll("input").forEach(el => el.value = 0);
            applyEq()
        };

        // Web Audio graph (dibuat saat interaksi pertama)
        function initAudio() {
            if (ctx) return;
            ctx = new(window.AudioContext || window.webkitAudioContext)();
            const src = ctx.createMediaElementSource(audio);
            let node = src;
            FREQS.forEach(f => {
                const b = ctx.createBiquadFilter();
                b.type = "peaking";
                b.frequency.value = f;
                b.Q.value = 1.2;
                b.gain.value = 0;
                node.connect(b);
                node = b;
                filters.push(b)
            });
            analyser = ctx.createAnalyser();
            analyser.fftSize = 128;
            analyser.smoothingTimeConstant = .8;
            node.connect(analyser);
            analyser.connect(ctx.destination);
            applyEq();
        }

        // Playlist
        function fmt(s) {
            if (!isFinite(s)) return "--:--";
            s = Math.floor(s);
            return String(Math.floor(s / 60)).padStart(2, "0") + ":" + String(s % 60).padStart(2, "0")
        }

        function render() {
            const L = $("list");
            if (!list.length) {
                L.innerHTML = '<div class="empty">Playlist kosong. Tekan ▣ atau seret file musik ke sini.</div>';
            } else {
                L.innerHTML = "";
                list.forEach((t, i) => {
                    const d = document.createElement("div");
                    d.className = "it" + (i === cur ? " cur" : "") + (i === sel && i !== cur ? " sel" : "");
                    d.innerHTML = '<span class="n"></span><span>' + fmt(t.dur) + '</span>';
                    d.firstChild.textContent = (i + 1) + ". " + t.name;
                    d.onclick = () => {
                        sel = i
                    };
                    d.ondblclick = () => playIdx(i);
                    if (i === sel && i !== cur) d.style.outline = "1px dotted #2cff5a";
                    L.appendChild(d);
                })
            }
            $("cnt").textContent = list.length + " lagu";
        }

        function addFiles(files) {
            [...files].filter(f => f.type.startsWith("audio/") || /\.(mp3|ogg|wav|flac|m4a|aac|opus)$/i.test(f.name)).forEach(f => {
                const t = {
                    name: f.name.replace(/\.[^.]+$/, ""),
                    ext: (f.name.split(".").pop() || "").toUpperCase(),
                    url: URL.createObjectURL(f),
                    dur: NaN,
                    size: f.size
                };
                list.push(t);
                const a = new Audio();
                a.preload = "metadata";
                a.src = t.url;
                a.onloadedmetadata = () => {
                    t.dur = a.duration;
                    render()
                };
            });
            render();
            if (cur < 0 && list.length) playIdx(0);
        }

        function playIdx(i) {
            if (i < 0 || i >= list.length) return;
            initAudio();
            ctx.resume();
            cur = i;
            sel = i;
            const t = list[i];
            audio.src = t.url;
            audio.play().catch(() => {});
            $("title").textContent = (i + 1) + ". " + t.name + " (" + fmt(t.dur) + ") *** ";
            $("fmt").textContent = t.ext + " " + (t.size / 1048576).toFixed(1) + "MB";
            render();
        }

        function nextIdx(dir) {
            if (!list.length) return -1;
            if (shuffle && list.length > 1) {
                let n;
                do {
                    n = Math.floor(Math.random() * list.length)
                } while (n === cur);
                return n
            }
            let n = cur + dir;
            if (n >= list.length) return repeat ? 0 : -1;
            if (n < 0) return repeat ? list.length - 1 : 0;
            return n;
        }

        // Kontrol
        $("play").onclick = () => {
            if (cur < 0) {
                playIdx(sel >= 0 ? sel : 0)
            } else {
                initAudio();
                ctx.resume();
                audio.play()
            }
        };
        $("pause").onclick = () => audio.paused ? audio.play() : audio.pause();
        $("stop").onclick = () => {
            audio.pause();
            audio.currentTime = 0
        };
        $("next").onclick = () => {
            const n = nextIdx(1);
            if (n >= 0) playIdx(n)
        };
        $("prev").onclick = () => {
            if (audio.currentTime > 3) {
                audio.currentTime = 0
            } else {
                const n = nextIdx(-1);
                if (n >= 0) playIdx(n)
            }
        };
        $("add").onclick = $("add2").onclick = () => $("file").click();
        $("file").onchange = e => {
            addFiles(e.target.files);
            e.target.value = ""
        };
        $("shuf").onclick = e => {
            shuffle = !shuffle;
            e.target.classList.toggle("on", shuffle)
        };
        $("rep").onclick = e => {
            repeat = !repeat;
            e.target.classList.toggle("on", repeat)
        };
        $("eqb").onclick = e => {
            const el = $("eq");
            const s = el.style.display === "none";
            el.style.display = s ? "block" : "none";
            e.target.classList.toggle("on", s)
        };
        $("plb").onclick = e => {
            const el = $("pl");
            const s = el.style.display === "none";
            el.style.display = s ? "block" : "none";
            e.target.classList.toggle("on", s)
        };
        $("rm").onclick = () => {
            if (sel < 0 || sel >= list.length) return;
            URL.revokeObjectURL(list[sel].url);
            list.splice(sel, 1);
            if (sel === cur) {
                audio.pause();
                audio.removeAttribute("src");
                cur = -1;
                $("title").textContent = "Tambahkan lagu untuk mulai"
            } else if (sel < cur) cur--;
            sel = Math.min(sel, list.length - 1);
            render();
        };
        $("clr").onclick = () => {
            list.forEach(t => URL.revokeObjectURL(t.url));
            list = [];
            cur = sel = -1;
            audio.pause();
            audio.removeAttribute("src");
            $("title").textContent = "Tambahkan lagu untuk mulai";
            render()
        };
        $("vol").oninput = e => audio.volume = e.target.value / 100;
        audio.volume = .75;
        let seeking = false,
            remain = false;
        $("seek").oninput = () => {
            seeking = true;
            if (audio.duration) audio.currentTime = $("seek").value / 1000 * audio.duration
        };
        $("seek").onchange = () => seeking = false;
        $("time").onclick = () => remain = !remain;
        audio.onended = () => {
            const n = nextIdx(1);
            if (n >= 0) playIdx(n);
            else {
                $("st").textContent = "STOP"
            }
        };
        audio.onplay = () => $("st").textContent = "PLAY";
        audio.onpause = () => $("st").textContent = audio.currentTime === 0 ? "STOP" : "PAUSE";
        audio.ontimeupdate = () => {
            const d = audio.duration,
                c = audio.currentTime;
            $("time").textContent = (remain && isFinite(d) ? "-" : "") + fmt(remain && isFinite(d) ? d - c : c);
            if (!seeking && d) $("seek").value = c / d * 1000;
        };
        audio.onerror = () => {
            if (cur >= 0) $("title").textContent = "Gagal memutar file ini. *** "
        };

        // Spektrum
        const cv = $("viz"),
            g = cv.getContext("2d");

        function draw() {
            requestAnimationFrame(draw);
            const w = cv.width,
                h = cv.height;
            g.clearRect(0, 0, w, h);
            const bw = Math.floor(w / 19);
            let data = null;
            if (analyser && !audio.paused) {
                data = new Uint8Array(analyser.frequencyBinCount);
                analyser.getByteFrequencyData(data)
            }
            for (let i = 0; i < 19; i++) {
                let v = 0;
                if (data) {
                    const s = Math.floor(Math.pow(i / 19, 1.6) * 40) + 1;
                    let m = 0;
                    for (let k = s; k < s + 3; k++) m = Math.max(m, data[k] || 0);
                    v = m / 255
                }
                const bh = Math.round(v * h);
                peaks[i] = Math.max(bh, peaks[i] - .6);
                for (let y = 0; y < bh; y += 3) {
                    const r = y / h;
                    g.fillStyle = r < .5 ? "#2cff5a" : r < .8 ? "#e8e22a" : "#ff3b2f";
                    g.fillRect(i * bw + 1, h - y - 2, bw - 2, 2);
                }
                g.fillStyle = "#d8d8d2";
                g.fillRect(i * bw + 1, h - peaks[i] - 3, bw - 2, 2);
            }
        }
        draw();

        // Seret & lepas, keyboard
        let dc = 0;
        addEventListener("dragenter", e => {
            e.preventDefault();
            dc++;
            $("drop").style.display = "flex"
        });
        addEventListener("dragleave", e => {
            dc--;
            if (dc <= 0) {
                dc = 0;
                $("drop").style.display = "none"
            }
        });
        addEventListener("dragover", e => e.preventDefault());
        addEventListener("drop", e => {
            e.preventDefault();
            dc = 0;
            $("drop").style.display = "none";
            addFiles(e.dataTransfer.files)
        });
        addEventListener("keydown", e => {
            if (e.target.tagName === "INPUT" && e.target.type !== "range") return;
            if (e.code === "Space" && e.target.tagName !== "BUTTON") {
                e.preventDefault();
                audio.paused ? $("play").click() : audio.pause()
            } else if (e.code === "ArrowRight" && e.target.type !== "range") audio.currentTime += 5;
            else if (e.code === "ArrowLeft" && e.target.type !== "range") audio.currentTime -= 5;
        });
        render();
    </script>
</body>

</html>