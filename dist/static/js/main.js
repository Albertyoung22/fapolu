
window.openAudioDock = function() {
    const dock = document.getElementById('audioDock');
    if (dock) {
        dock.classList.add('active');
    }
};

window.closeAudioDock = function() {
    const dock = document.getElementById('audioDock');
    if (dock) {
        dock.classList.remove('active');
        dock.classList.remove('expanded');
    }
    if (audioTourState && audioTourState.audio) {
        audioTourState.audio.pause();
        audioTourState.isPlaying = false;
        if (typeof updatePlayButtonUI === 'function') updatePlayButtonUI();
    }
    if (typeof StudioBgmEngine !== 'undefined' && StudioBgmEngine.bgmEnabled) {
        StudioBgmEngine.stopAmbient();
    }
};

/**
 * 法寶實業有限公司 - 沉浸式互動核心引擎
 * FAPO ENTERPRISE Interactive Experience & Edge-TTS Audio Engine
 */

document.addEventListener('DOMContentLoaded', () => {
    // Force view to top on fresh launch or reload to guarantee hero section appears upfront
    if (!window.location.hash) {
        window.scrollTo(0, 0);
        setTimeout(() => window.scrollTo(0, 0), 60);
        setTimeout(() => window.scrollTo(0, 0), 240);
    }
    initLatticeCanvas();
    initPageRouter();
    initAudioTour();
    initSpecsExplorer();
    initHardnessCalculator();
    initContactForm();
    initProductFilters();
    initAboutTabs();
    initTechTabs();
    initMobileUI();
    initDynamicInteractions();
    initInquiryCart();
});

function initAboutTabs() {
    const tabBar = document.getElementById('aboutTabBar');
    if (!tabBar) return;
    const buttons = tabBar.querySelectorAll('[data-about-tab]');
    const panels = document.querySelectorAll('[data-about-panel]');

    buttons.forEach(btn => {
        btn.addEventListener('click', () => {
            const target = btn.dataset.aboutTab;
            buttons.forEach(b => b.classList.remove('active'));
            btn.classList.add('active');

            panels.forEach(p => {
                const match = target === 'all' || p.dataset.aboutPanel === target;
                p.style.display = match ? '' : 'none';
            });
        });
    });
}

function initTechTabs() {
    const tabBar = document.getElementById('techTabBar');
    if (!tabBar) return;
    const buttons = tabBar.querySelectorAll('[data-tech-tab]');
    const panels = document.querySelectorAll('[data-tech-panel]');

    buttons.forEach(btn => {
        btn.addEventListener('click', () => {
            const target = btn.dataset.techTab;
            buttons.forEach(b => b.classList.remove('active'));
            btn.classList.add('active');

            panels.forEach(p => {
                const match = target === 'all' || p.dataset.techPanel === target;
                p.style.display = match ? '' : 'none';
            });
        });
    });
}

window.filterChemTable = function (val) {
    const query = (val || '').toLowerCase().trim();
    const rows = document.querySelectorAll('#chemTableBody tr');
    rows.forEach(r => {
        const text = r.textContent.toLowerCase();
        r.style.display = text.includes(query) ? '' : 'none';
    });
};

window.closeMobileMenu = function () {
    const overlay = document.getElementById('mobileNavOverlay');
    const menuBtn = document.getElementById('mobileMenuBtn');
    if (overlay) overlay.classList.remove('open');
    if (menuBtn) {
        menuBtn.textContent = '☰';
        menuBtn.setAttribute('aria-expanded', 'false');
    }
};

function initMobileUI() {
    const menuBtn = document.getElementById('mobileMenuBtn');
    const overlay = document.getElementById('mobileNavOverlay');
    if (menuBtn && overlay) {
        menuBtn.addEventListener('click', () => {
            const isOpen = overlay.classList.toggle('open');
            menuBtn.textContent = isOpen ? '✕' : '☰';
            menuBtn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        });
        overlay.addEventListener('click', (e) => {
            if (e.target === overlay) window.closeMobileMenu();
        });
        overlay.querySelectorAll('.mobile-nav-link').forEach(link => {
            link.addEventListener('click', () => window.closeMobileMenu());
        });
    }

    // Mobile Audio Dock Expandable Controls Toggle
    const dock = document.getElementById('audioDock');
    const moreBtn = document.getElementById('dockMoreBtn');
    if (dock && moreBtn) {
        moreBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            const isExp = dock.classList.toggle('expanded');
            moreBtn.textContent = isExp ? '收合 ▾' : '音訊 ▴';
        });
        document.addEventListener('click', (e) => {
            if (dock.classList.contains('expanded') && !dock.contains(e.target)) {
                dock.classList.remove('expanded');
                moreBtn.textContent = '音訊 ▴';
            }
        });
    }
}

/* ==========================================================================
   1. Ink-Wash Mountain Mist & Golden Bodhi Light Canvas
      (水墨宣紙遠山雲霧 · 蓮華背光暗紋 · 飄落金色菩提微光特效)
   ========================================================================== */
function initLatticeCanvas() {
    const canvas = document.getElementById('latticeCanvas');
    if (!canvas) return;
    const ctx = canvas.getContext('2d');

    let width = window.innerWidth;
    let height = window.innerHeight;

    function resizeCanvas() {
        width = window.innerWidth;
        height = window.innerHeight;
        const dpr = Math.min(window.devicePixelRatio || 1, 2);
        canvas.width = width * dpr;
        canvas.height = height * dpr;
        ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
    }
    resizeCanvas();
    window.addEventListener('resize', resizeCanvas);

    const mouse = { x: width * 0.5, y: height * 0.4, radius: 140 };
    const ripples = [];
    let lastRippleTime = 0;

    function addRipple(x, y) {
        const now = performance.now();
        if (now - lastRippleTime > 260) {
            lastRippleTime = now;
            ripples.push({ x, y, r: 4, alpha: 0.24 });
            if (ripples.length > 8) ripples.shift();
        }
    }

    window.addEventListener('mousemove', (e) => {
        mouse.x = e.clientX;
        mouse.y = e.clientY;
        addRipple(e.clientX, e.clientY);
    });

    window.addEventListener('touchstart', (e) => {
        if (e.touches && e.touches[0]) {
            addRipple(e.touches[0].clientX, e.touches[0].clientY);
        }
    }, { passive: true });

    // Drifting mountain mist clouds
    const mists = Array.from({ length: 5 }, (_, i) => ({
        x: Math.random() * width,
        y: height * (0.58 + i * 0.08),
        rx: width * (0.28 + Math.random() * 0.22),
        ry: 48 + Math.random() * 42,
        vx: (i % 2 === 0 ? 1 : -1) * (0.14 + Math.random() * 0.12)
    }));

    // Floating Golden Bodhi Light Motes & Ink Dust
    const moteCount = Math.min(54, Math.floor((width * height) / 22000));
    const motes = Array.from({ length: moteCount }, (_, i) => ({
        x: Math.random() * width,
        y: Math.random() * height,
        vx: (Math.random() - 0.5) * 0.28,
        vy: -0.15 - Math.random() * 0.28,
        radius: Math.random() * 2.4 + 1.2,
        phase: Math.random() * Math.PI * 2,
        isGold: i % 5 !== 0
    }));

    let lotusAngle = 0;
    let timeTick = 0;

    function drawSacredLotusWatermark(cx, cy, maxR) {
        ctx.save();
        ctx.translate(cx, cy);
        ctx.rotate(lotusAngle);

        // 1. Concentric Dharma Circles (法輪同心圓輪 - 明顯強化線條與色澤)
        ctx.strokeStyle = 'rgba(175, 128, 42, 0.20)';
        ctx.lineWidth = 1.4;
        [maxR * 0.22, maxR * 0.52, maxR * 0.78].forEach(r => {
            ctx.beginPath();
            ctx.arc(0, 0, r, 0, Math.PI * 2);
            ctx.stroke();
        });

        // 2. Outer Celestial dotted Dharma perimeter ring (外圍吉祥珠輪)
        ctx.save();
        ctx.strokeStyle = 'rgba(180, 132, 45, 0.24)';
        ctx.lineWidth = 1.6;
        ctx.setLineDash([4, 6]);
        ctx.beginPath();
        ctx.arc(0, 0, maxR * 0.98, 0, Math.PI * 2);
        ctx.stroke();
        ctx.restore();

        // 3. Central 8-Spoke Dharmachakra (八吉祥 · 八正道法輪輻條)
        const spokes = 8;
        ctx.strokeStyle = 'rgba(180, 128, 40, 0.22)';
        ctx.lineWidth = 1.6;
        for (let s = 0; s < spokes; s++) {
            ctx.save();
            ctx.rotate((Math.PI * 2 * s) / spokes);
            ctx.beginPath();
            ctx.moveTo(0, maxR * 0.06);
            ctx.lineTo(0, maxR * 0.52);
            ctx.stroke();
            // Spoke tip jewel
            ctx.beginPath();
            ctx.arc(0, maxR * 0.52, 2.5, 0, Math.PI * 2);
            ctx.fillStyle = 'rgba(180, 128, 40, 0.28)';
            ctx.fill();
            ctx.restore();
        }

        // 4. Outer 12-Petal Sacred Lotus Geometry (外層十二瓣金蓮華)
        const petals = 12;
        ctx.strokeStyle = 'rgba(178, 124, 38, 0.24)';
        ctx.lineWidth = 1.8;
        for (let i = 0; i < petals; i++) {
            ctx.save();
            ctx.rotate((Math.PI * 2 * i) / petals);
            ctx.beginPath();
            ctx.moveTo(0, maxR * 0.18);
            ctx.quadraticCurveTo(maxR * 0.30, maxR * 0.58, 0, maxR * 0.96);
            ctx.quadraticCurveTo(-maxR * 0.30, maxR * 0.58, 0, maxR * 0.18);
            ctx.stroke();
            ctx.restore();
        }

        // 5. Inner 12 Interlaced Petals (內層交疊蓮瓣，增強立體層次)
        ctx.strokeStyle = 'rgba(195, 142, 48, 0.20)';
        ctx.lineWidth = 1.4;
        const innerPetals = 12;
        const offsetAngle = Math.PI / innerPetals;
        for (let j = 0; j < innerPetals; j++) {
            ctx.save();
            ctx.rotate((Math.PI * 2 * j) / innerPetals + offsetAngle);
            ctx.beginPath();
            ctx.moveTo(0, maxR * 0.12);
            ctx.quadraticCurveTo(maxR * 0.20, maxR * 0.42, 0, maxR * 0.68);
            ctx.quadraticCurveTo(-maxR * 0.20, maxR * 0.42, 0, maxR * 0.12);
            ctx.stroke();
            ctx.restore();
        }

        // 6. Center Bindu / Golden Core (蓮心金光種子)
        ctx.beginPath();
        ctx.arc(0, 0, maxR * 0.07, 0, Math.PI * 2);
        ctx.strokeStyle = 'rgba(185, 130, 40, 0.30)';
        ctx.lineWidth = 1.8;
        ctx.stroke();

        ctx.restore();
    }

    function drawInkMountainLayer(baseYRatio, amp, freq1, freq2, speedOffset, inkRgba) {
        const baseY = height * baseYRatio;
        const grad = ctx.createLinearGradient(0, baseY - amp * 1.4, 0, height);
        grad.addColorStop(0, inkRgba);
        grad.addColorStop(0.65, 'rgba(232, 224, 206, 0.18)');
        grad.addColorStop(1, 'rgba(244, 238, 225, 0.02)');

        ctx.beginPath();
        ctx.moveTo(0, height);
        for (let x = 0; x <= width + 24; x += 24) {
            const y = baseY
                - Math.sin(x * freq1 + speedOffset) * amp * 0.62
                - Math.cos(x * freq2 - speedOffset * 0.6) * amp * 0.38
                - Math.sin(x * freq1 * 2.3 + 1.4) * (amp * 0.16);
            ctx.lineTo(x, y);
        }
        ctx.lineTo(width, height);
        ctx.closePath();
        ctx.fillStyle = grad;
        ctx.fill();
    }

    function animate() {
        ctx.clearRect(0, 0, width, height);
        timeTick += 0.004;
        lotusAngle += 0.0008;

        // 1. Sacred Lotus & Dharmachakra halo watermark (佛教神聖蓮華法輪圖騰 · 莊嚴清澈)
        const lotusCenterY = Math.min(height * 0.48, 480);
        const lotusRadius = Math.min(width * 0.42, Math.min(height * 0.48, 520));
        drawSacredLotusWatermark(width * 0.5, lotusCenterY, lotusRadius);

        // 2. Three layered ink-wash distant mountain silhouettes (遠山淡墨三疊)
        drawInkMountainLayer(0.73, 68, 0.0019, 0.0033, timeTick * 0.35, 'rgba(96, 92, 82, 0.075)');
        drawInkMountainLayer(0.82, 54, 0.0026, 0.0044, -timeTick * 0.45 + 2.1, 'rgba(74, 68, 58, 0.095)');
        drawInkMountainLayer(0.90, 40, 0.0034, 0.0056, timeTick * 0.55 + 4.0, 'rgba(54, 48, 40, 0.115)');

        // 3. Drifting valley mist clouds (山嵐雲氣)
        for (let i = 0; i < mists.length; i++) {
            const m = mists[i];
            m.x += m.vx;
            if (m.x - m.rx > width) m.x = -m.rx;
            if (m.x + m.rx < 0) m.x = width + m.rx;

            const g = ctx.createRadialGradient(m.x, m.y, 10, m.x, m.y, m.rx);
            g.addColorStop(0, 'rgba(253, 250, 243, 0.55)');
            g.addColorStop(1, 'rgba(253, 250, 243, 0)');
            ctx.save();
            ctx.translate(m.x, m.y);
            ctx.scale(1, m.ry / m.rx);
            ctx.translate(-m.x, -m.y);
            ctx.fillStyle = g;
            ctx.beginPath();
            ctx.arc(m.x, m.y, m.rx, 0, Math.PI * 2);
            ctx.fill();
            ctx.restore();
        }

        // 4. Cursor Zen water ripples
        for (let i = ripples.length - 1; i >= 0; i--) {
            const rp = ripples[i];
            rp.r += 0.9;
            rp.alpha *= 0.965;
            if (rp.alpha < 0.01) {
                ripples.splice(i, 1);
                continue;
            }
            ctx.beginPath();
            ctx.arc(rp.x, rp.y, rp.r, 0, Math.PI * 2);
            ctx.strokeStyle = `rgba(180, 128, 40, ${rp.alpha})`;
            ctx.lineWidth = 1;
            ctx.stroke();
        }

        // 5. Floating Golden Bodhi Light Motes (金色菩提微光與淡墨微塵)
        for (let i = 0; i < motes.length; i++) {
            const p = motes[i];
            p.phase += 0.025;
            p.x += p.vx + Math.sin(p.phase) * 0.18;
            p.y += p.vy;

            if (p.y < -12) { p.y = height + 12; p.x = Math.random() * width; }
            if (p.x < -12) p.x = width + 12;
            if (p.x > width + 12) p.x = -12;

            // Gentle breeze away from cursor
            const dx = mouse.x - p.x;
            const dy = mouse.y - p.y;
            const dist = Math.sqrt(dx * dx + dy * dy);
            if (dist < mouse.radius && dist > 1) {
                const force = (mouse.radius - dist) / mouse.radius;
                p.x -= (dx / dist) * force * 0.9;
                p.y -= (dy / dist) * force * 0.9;
            }

            const shimmer = 0.35 + (Math.sin(p.phase) + 1) * 0.25;
            if (p.isGold) {
                const glow = ctx.createRadialGradient(p.x, p.y, 0, p.x, p.y, p.radius * 3.8);
                glow.addColorStop(0, `rgba(208, 152, 42, ${shimmer * 0.85})`);
                glow.addColorStop(0.5, `rgba(218, 168, 62, ${shimmer * 0.3})`);
                glow.addColorStop(1, 'rgba(218, 168, 62, 0)');
                ctx.beginPath();
                ctx.arc(p.x, p.y, p.radius * 3.8, 0, Math.PI * 2);
                ctx.fillStyle = glow;
                ctx.fill();
            } else {
                ctx.beginPath();
                ctx.arc(p.x, p.y, p.radius * 0.85, 0, Math.PI * 2);
                ctx.fillStyle = `rgba(92, 82, 68, ${shimmer * 0.32})`;
                ctx.fill();
            }
        }

        requestAnimationFrame(animate);
    }
    animate();
}

/* ==========================================================================
   2. Studio Acoustic BGM & Edge-TTS Audio Tour Engine
      (真人錄音室實錄背景輕音樂：貝森朵夫平台鋼琴 / 古典木吉他 / 傳統古琴 + 智慧語音避讓)
   ========================================================================== */
const BGM_TRACKS = {
    piano: {
        url: '/static/audio/bgm_piano.mp3',
        label: '🎹 典雅鋼琴 · 巴哈 C 大調前奏曲'
    },
    guitar: {
        url: '/static/audio/bgm_guitar.mp3',
        label: '🎸 溫潤木吉他 · 薩提《吉姆諾佩蒂》'
    },
    guqin: {
        url: '/static/audio/bgm_guqin.mp3',
        label: '🍵 東方古琴 · 《陽關三疊》'
    }
};

const StudioBgmEngine = {
    audio: null,
    fadeTimer: null,
    outroTimer: null,
    currentTrack: 'piano',
    bgmEnabled: true,
    standaloneMode: false,
    isAmbientPlaying: false,
    isInFinaleOutro: false,
    bowlVisualEnergy: 0,

    _clearTimers() {
        this.isInFinaleOutro = false;
        if (this.fadeTimer) {
            clearInterval(this.fadeTimer);
            this.fadeTimer = null;
        }
        if (this.outroTimer) {
            clearTimeout(this.outroTimer);
            this.outroTimer = null;
        }
    },

    ensureAudio() {
        if (!this.audio) {
            this.audio = new Audio();
            this.audio.loop = true;
            this.audio.preload = 'none';
            this.audio.volume = 0;
            this.audio.src = BGM_TRACKS[this.currentTrack].url;
        }
        return this.audio;
    },

    _fadeTo(targetVol, durationMs = 550, onDone = null) {
        const a = this.ensureAudio();
        if (this.fadeTimer) {
            clearInterval(this.fadeTimer);
            this.fadeTimer = null;
        }
        const startVol = a.volume;
        const steps = 16;
        const stepMs = Math.max(20, Math.floor(durationMs / steps));
        let count = 0;

        this.fadeTimer = setInterval(() => {
            count++;
            const ratio = Math.min(1, count / steps);
            a.volume = Math.max(0, Math.min(1, startVol + (targetVol - startVol) * ratio));
            if (count >= steps) {
                clearInterval(this.fadeTimer);
                this.fadeTimer = null;
                if (onDone) onDone();
            }
        }, stepMs);
    },

    startAmbient(isSpeaking = false) {
        if (!this.bgmEnabled || this.currentTrack === 'off' || !BGM_TRACKS[this.currentTrack]) return;
        this._clearTimers();
        const a = this.ensureAudio();
        const expectedUrl = BGM_TRACKS[this.currentTrack].url;
        if (!a.src || !a.src.endsWith(expectedUrl)) {
            a.src = expectedUrl;
        }
        const targetVol = isSpeaking ? 0.16 : 0.38;
        if (a.paused) {
            a.volume = 0.01;
            a.play().then(() => {
                this.isAmbientPlaying = true;
                this._fadeTo(targetVol, 700);
            }).catch(() => { });
        } else {
            this.isAmbientPlaying = true;
            this._fadeTo(targetVol, 500);
        }
    },

    setDucking(isSpeaking) {
        if (!this.audio || !this.isAmbientPlaying) return;
        if (isSpeaking) {
            this.isInFinaleOutro = false;
            this._fadeTo(0.16, 450);
        } else if (this.isInFinaleOutro) {
            return;
        } else if (this.standaloneMode && this.bgmEnabled && this.currentTrack !== 'off') {
            this._fadeTo(0.38, 600);
        } else {
            this.stopAmbient();
        }
    },

    playFinaleOutro() {
        if (!this.audio || !this.isAmbientPlaying || this.standaloneMode) return;
        this._clearTimers();
        this.isInFinaleOutro = true;
        // Gently swell music for a warm 2.6s closing cadence, then smoothly fade out to silence
        this._fadeTo(0.28, 700, () => {
            this.outroTimer = setTimeout(() => {
                this.isAmbientPlaying = false;
                this.isInFinaleOutro = false;
                this._fadeTo(0.0, 2200, () => {
                    if (!this.isAmbientPlaying && this.audio) {
                        this.audio.pause();
                    }
                });
            }, 2600);
        });
    },

    setTrack(trackKey, isVoiceActive = false) {
        if (trackKey === 'off') {
            this.currentTrack = 'off';
            this.bgmEnabled = false;
            this.standaloneMode = false;
            this.stopAmbient();
            return;
        }
        if (!BGM_TRACKS[trackKey]) return;
        this.currentTrack = trackKey;
        this.bgmEnabled = true;
        const a = this.ensureAudio();
        const wasPlaying = this.isAmbientPlaying && !a.paused;
        a.pause();
        a.src = BGM_TRACKS[trackKey].url;
        a.currentTime = 0;
        if (wasPlaying || isVoiceActive || this.standaloneMode) {
            this.startAmbient(isVoiceActive);
        }
    },

    stopAmbient() {
        this.isAmbientPlaying = false;
        if (!this.audio || this.audio.paused) return;
        this._fadeTo(0.0, 420, () => {
            if (!this.isAmbientPlaying && this.audio) {
                this.audio.pause();
            }
        });
    }
};

let audioTourState = {
    audio: new Audio(),
    cardAudio: null,
    isCardPlaying: false,
    lastCardText: '',
    lastCardBtn: null,
    chimeAdvanceTimer: null,
    isPlaying: false,
    currentChapter: 0,
    chapters: [],
    voice: 'zen-male',
    speed: 1.0,
    analyser: null,
    audioCtx: null
};

const TOUR_CHAPTERS_I18N = {
    "zh-TW": [
        {
            "title": "法寶實業 · 企業簡介",
            "script": "歡迎蒞臨法寶實業有限公司。法寶實業創立於 1986 年，深耕台灣近四十載。我們致力於建構全方位、彈性且穩健的鋁合金材料供應鏈與加工整合服務平台，秉持以鋁為本、服務為先的理念，誠摯成為各產業客戶最信賴的材料夥伴。"
        },
        {
            "title": "關於我們 · 沿革與願景",
            "script": "法寶實業自 1986 年創立以來，由早期進出口貿易穩健轉型為具備豐富常備庫存與精密裁切加工整合能力的綜合材料供應商。我們秉持誠信立基、整合共榮的經營理念，橫跨鋁材、不鏽鋼、鎂合金、銅材與加工整合九大營業範疇，服務涵蓋機械、機電、光電與各類精密製造產業。"
        },
        {
            "title": "北中南服務網絡佈局",
            "script": "為了滿足全台客戶調料與裁切需求，法寶實業建立了綿密的北中南服務網。包括台北松山總公司、鄰近沙鹿交流道的台中物流裁切中心、以及台南佳里一廠與麻豆二廠雙廠區編制，搭配常備現貨與物流車隊，提供高效率的材料調撥與配送服務。"
        },
        {
            "title": "精選鋁材與合金介紹",
            "script": "在材料供應方面，我們引進日本原裝 UACJ 5052 貼膜鋁板，具良好壓延平整度，有助降低殘留應力與加工變形風險；同時供應 7075 高強度鋁合金、6061 結構鋁板、5083 耐蝕鋁板，以及兩千、五千、六千與七千系列鋁擠型型材。庫存動態變動，實際現貨與裁切排程依業務核對為準。"
        },
        {
            "title": "現貨與模具規格檢索",
            "script": "在現貨與模具規格方面，法寶實業建置了超過三千零七十項的規格檢索資料庫，涵蓋五百一十四項常備鋁板、圓棒與扁條規格，以及兩千五百五十七種鋁擠型標準斷面模具，可由業務依規格比對確認報價條件。您只需輸入材質、尺寸或模具編號，即可查詢並一鍵帶入詢價單。"
        },
        {
            "title": "加工整合與製程服務",
            "script": "法寶實業除提供原材供應與定寸裁切外，亦整合銑床、車床、沖床、五軸與龍門等機械加工配合，以及拋光拉絲與陽極等表面處理服務。歡迎提供圖面、材質與公差要求，由業務與工程團隊協助評估報價與交期排程。"
        },
        {
            "title": "國際硬度換算與技術辭典",
            "script": "為了協助研發與採購工程師快速比對材料規範，我們特別整理了國際標準金屬硬度即時試算器，支援布氏、洛氏、維氏與肖氏硬度對照，並提供鋁合金熱處理與調質代號辭典，成為您日常選材的得力助手。"
        },
        {
            "title": "即時諮詢與圓滿結語",
            "script": "感謝您撥冗聆聽法寶實業企業導覽。無論您需要特殊規格調料、現貨精密切斷，或是圖面加工估價，歡迎直接填寫本頁線上估價單，或於營業時間致電台北總公司、台中廠與台南雙廠區，我們的業務團隊將儘速與您聯繫服務。法寶實業，以鋁為本、服務為先，誠摯期盼與您攜手合作，敬祝您事業順心、謝謝您！"
        }
    ],
    "en": [
        {
            "title": "FAPO Enterprise · Corporate Overview",
            "script": "Welcome to FAPO Enterprise Co., Ltd. Founded in 1986 and rooted in Taiwan for nearly four decades, we are dedicated to building a comprehensive, flexible aluminum alloy supply chain and machining coordination platform. Guided by our core philosophy of alloy expertise and service first, FAPO is a reliable materials partner for industrial manufacturers."
        },
        {
            "title": "About Us · History & Vision",
            "script": "Since 1986, FAPO Enterprise has steadily evolved from international metals trading into an integrated materials supplier with extensive stock inventory and precision cutting capabilities. Guided by integrity and mutual growth, we cover nine core service domains across aluminum, stainless steel, copper alloys, and machining coordination."
        },
        {
            "title": "Nationwide Logistics & Branches",
            "script": "To support customer material and cutting needs across Taiwan, FAPO operates a nationwide service network including our Taipei Songshan Headquarters, Taichung Logistics and Cutting Center near Shalu Interchange, and our dual plants in Tainan Jiali and Madou."
        },
        {
            "title": "Featured Aluminum & Specialty Alloys",
            "script": "In material supply, we offer genuine Japanese UACJ 5052 masked aluminum plates engineered for flatness and reduced residual stress during machining, alongside 7075 high-strength alloys, 6061 structural plates, 5083 corrosion-resistant plates, and diverse extrusion profiles. Stock availability and cutting schedules are confirmed dynamically by our sales team."
        },
        {
            "title": "Stock & Extrusion Profile Database",
            "script": "FAPO provides a searchable database of over 3,070 items, including 514 standard plate, rod, and flat bar specifications alongside 2,557 standard extrusion mold profiles for sales review and quotation matching. Search by alloy, dimension, or mold number to add items directly to your inquiry."
        },
        {
            "title": "Machining & Surface Treatment Coordination",
            "script": "Beyond raw materials and precision sawing, FAPO coordinates milling, turning, stamping, 5-axis, and gantry machining as well as brushing, polishing, and anodizing surface treatments based on customer drawings and tolerance requirements."
        },
        {
            "title": "Hardness Conversion & Metallurgy Dict",
            "script": "To assist R&D and procurement engineers in cross-referencing metal specifications, we provide an interactive hardness calculator supporting Brinell, Rockwell, Vickers, and Shore scales, along with a metallurgical temper designation dictionary."
        },
        {
            "title": "Direct Inquiry & Closing Remarks",
            "script": "Thank you for listening to the FAPO Enterprise audio guide. Whether you need custom dimensions, precision cutting, or drawing-based quotation, please submit an inquiry form or contact our Taipei, Taichung, and Tainan offices during business hours. Our sales team will respond promptly. Thank you!"
        }
    ],
    "ja": [
        {
            "title": "法宝実業 · 企業概要",
            "script": "法宝実業有限公司の音声ガイドへようこそ。1986年創立以来、台湾で40年近くの信頼を築いてまいりました。アルミニウム材料サプライチェーンと加工コーディネート体制を構築し、「アルミを原点に、サービス最優先」の理念で製造業のお客様を支えています。"
        },
        {
            "title": "会社概要 · 沿革とビジョン",
            "script": "1986年の設立以来、法宝実業は国際貿易から豊富な在庫と精密切断加工対応力を備えた総合材料サプライヤーへと発展しました。誠実と共栄を掲げ、アルミニウム、ステンレス、銅合金、加工連携など9大事業を展開しています。"
        },
        {
            "title": "台湾全域サービス拠点",
            "script": "台湾各地のお客様の素材調達と切断ニーズに応えるため、台北本社、台中物流切断センター、台南佳里・麻豆の二工場を展開し、効率的な手配と配送体制を整えています。"
        },
        {
            "title": "主要アルミニウム材料紹介",
            "script": "材料供給では、日本原装のUACJ 5052保護フィルム付きアルミ板をはじめ、7075高強度合金、6061構造用厚板、5083耐食アルミ板、各種押出形材を取り扱っています。在庫状況や切断スケジュールは営業担当にて最新状況を確認のうえご案内いたします。"
        },
        {
            "title": "規格・押出金型データベース検索",
            "script": "3,070件以上の規格検索データベースを構築し、514項目の板材・丸棒・平角棒規格と、2,557種類の標準押出断面金型（お見積り条件は営業担当にて照合・確認）を網羅。材質・寸法・型番から検索し、そのまま見積り依頼へ追加できます。"
        },
        {
            "title": "加工連携と表面処理サービス",
            "script": "素材供給と精密切断に加え、フライス加工、旋盤、プレス、5軸・門型加工、ヘアライン・研磨、アルマイト処理などの加工コーディネートにも対応。図面と公差条件をご提示いただければ、営業・技術チームが最適な見積りと納期をご案内します。"
        },
        {
            "title": "国際硬度換算と調質記号辞書",
            "script": "研究開発および購買担当者向けに、ブリネル、ロックウェル、ビッカース、ショア硬度に対応したリアルタイム換算ツールと、アルミニウム調質記号辞典を完備しています。"
        },
        {
            "title": "お問い合わせと結びの挨拶",
            "script": "法宝実業の音声ガイドをお聞きいただきありがとうございました。特注寸法の手配、精密切断、図面加工のお見積りは、本ページのフォームまたは営業時間内に各拠点までお問い合わせください。担当より速やかにご連絡いたします。"
        }
    ],
    "ko": [
        {
            "title": "법보실업 · 기업 개요",
            "script": "법보실업 유한회사에 오신 것을 환영합니다. 1986년 설립 이래 약 40년간 대만에서 신뢰를 쌓아온 법보실업은 알루미늄 소재 공급망과 가공 통합 서비스를 제공하며, 고객 최우선의 신념으로 산업 현장의 든든한 파트너가 되고 있습니다."
        },
        {
            "title": "회사소개 · 연혁 및 비전",
            "script": "1986년 설립 이후 법보실업은 비철금속 무역에서 풍부한 재고와 정밀 절단 역량을 갖춘 종합 소재 기업으로 성장했습니다. 신뢰와 상생을 바탕으로 알루미늄, 스테인리스, 동합금 및 가공 연계 등 9대 사업 영역을 운영합니다."
        },
        {
            "title": "대만 전국 물류 거점망",
            "script": "신속한 자재 수급과 절단 수요에 대응하기 위해 타이베이 본사, 타이중 물류 절단 센터, 타이난 자리 및 마두 공장을 연결하는 전국 서비스망을 운영하고 있습니다."
        },
        {
            "title": "주요 알루미늄 소재 소개",
            "script": "일본 정품 UACJ 5052 필름 알루미늄 판재를 비롯해 7075 고강도 합금, 6061 구조용 판재, 5083 내식 판재 및 다양한 압출 형재를 공급합니다. 실제 재고 및 절단 일정은 영업 담당자 확인을 기준으로 안내됩니다."
        },
        {
            "title": "규격 및 압출 금형 검색",
            "script": "3,070개 이상의 규격 검색 데이터베이스를 통해 514종의 판재·환봉·평철 규격과 2,557종의 표준 알루미늄 압출 단면 금형을 제공합니다. 견적 조건은 영업 담당자가 규격 대조 후 안내해 드리며, 검색 후 바로 견적 문의에 추가할 수 있습니다."
        },
        {
            "title": "가공 연계 및 표면처리 서비스",
            "script": "소재 공급과 정밀 절단 외에도 밀링, 선반, 프레스, 5축 및 갠트리 가공, 헤어라인·연마, 아노다이징 표면처리 연계 서비스를 지원합니다. 도면과 공차 조건을 보내주시면 담당 팀이 검토 후 견적과 일정을 안내해 드립니다."
        },
        {
            "title": "국제 경도 환산 및 기술 사전",
            "script": "연구개발 및 구매 엔지니어를 위해 브리넬, 로크웰, 비커스, 쇼어 경도를 실시간 환산하는 계산기와 알루미늄 조질 기호 사전을 제공합니다."
        },
        {
            "title": "문의 안내 및 맺음말",
            "script": "법보실업 음성 가이드를 경청해 주셔서 감사합니다. 특수 규격 조달, 정밀 절단 또는 도면 가공 견적은 온라인 문의 양식을 작성하시거나 영업시간 내 각 거점으로 연락해 주시면 신속히 안내해 드리겠습니다. 감사합니다!"
        }
    ]
};

function getLocalizedChapter(index, lang) {
    if (!lang) lang = window.getCurrentLanguage ? window.getCurrentLanguage() : 'zh-TW';
    const langDict = TOUR_CHAPTERS_I18N[lang] || TOUR_CHAPTERS_I18N['zh-TW'];
    if (langDict && langDict[index]) {
        return langDict[index];
    }
    const defaultCh = (audioTourState.chapters && audioTourState.chapters[index]) || {};
    return {
        title: defaultCh.title || `Chapter ${index + 1}`,
        script: defaultCh.script || ''
    };
}

function updateTourChaptersDropdown(lang) {
    const chapterSelect = document.getElementById('dockChapterSelect');
    if (!chapterSelect || !audioTourState.chapters.length) return;
    if (!lang) lang = window.getCurrentLanguage ? window.getCurrentLanguage() : 'zh-TW';

    chapterSelect.innerHTML = audioTourState.chapters.map((ch, idx) => {
        const loc = getLocalizedChapter(idx, lang);
        return `<option value="${idx}">${idx + 1}. ${loc.title}</option>`;
    }).join('');

    chapterSelect.value = audioTourState.currentChapter;
    const trackTitle = document.getElementById('dockTrackTitle');
    if (trackTitle) {
        trackTitle.textContent = getLocalizedChapter(audioTourState.currentChapter, lang).title;
    }
}

function getChapterAudioUrl(ch) {
    if (!ch || !ch.audio_file) return '';
    if (audioTourState.voice === 'zen-male' || audioTourState.voice === 'zh-TW-YunJheNeural') {
        return ch.audio_file.replace(/\.mp3$/i, '_male.mp3') + '?v=20261202';
    }
    if (audioTourState.voice === 'zen-female') {
        return ch.audio_file.replace(/\.mp3$/i, '_zen_female.mp3') + '?v=20261202';
    }
    return ch.audio_file + '?v=20261202';
}

function clearChimeTimer() {
    if (audioTourState.chimeAdvanceTimer) {
        clearTimeout(audioTourState.chimeAdvanceTimer);
        audioTourState.chimeAdvanceTimer = null;
    }
}

function initAudioTour() {
    const playBtn = document.getElementById('dockPlayBtn');
    const prevBtn = document.getElementById('dockPrevBtn');
    const nextBtn = document.getElementById('dockNextBtn');
    const chapterSelect = document.getElementById('dockChapterSelect');
    const bgmSelect = document.getElementById('dockBgmSelect');
    const voiceSelect = document.getElementById('dockVoiceSelect');
    const speedSelect = document.getElementById('dockSpeedSelect');
    const zenBgmBtn = document.getElementById('dockZenBgmBtn');

    // Read chapters from embedded data
    if (window.SITE_DATA && window.SITE_DATA.tour_chapters) {
        audioTourState.chapters = window.SITE_DATA.tour_chapters;
    }

    if (!audioTourState.chapters.length) return;

    // Sync initial dropdown states
    if (voiceSelect && voiceSelect.value) {
        audioTourState.voice = voiceSelect.value;
    }
    if (speedSelect && speedSelect.value) {
        audioTourState.speed = parseFloat(speedSelect.value) || 1.0;
    }

    // Populate chapters dropdown with localized titles
    if (chapterSelect) {
        const initLang = window.getCurrentLanguage ? window.getCurrentLanguage() : 'zh-TW';
        updateTourChaptersDropdown(initLang);

        chapterSelect.addEventListener('change', (e) => {
            clearChimeTimer();
            stopCardAudio();
            selectChapter(parseInt(e.target.value), true);
        });
    }

    // Studio Acoustic Background Music Toggle & Selector
    if (zenBgmBtn) {
        zenBgmBtn.addEventListener('click', () => {
            const isVoiceSpeaking = audioTourState.isPlaying || audioTourState.isCardPlaying;
            if (StudioBgmEngine.isAmbientPlaying) {
                StudioBgmEngine.bgmEnabled = false;
                StudioBgmEngine.standaloneMode = false;
                StudioBgmEngine.stopAmbient();
                zenBgmBtn.classList.remove('active');
                if (bgmSelect) bgmSelect.value = 'off';
                showToast("🔇 已關閉背景輕音樂（保留純淨人聲導覽）");
            } else {
                if (StudioBgmEngine.currentTrack === 'off') {
                    StudioBgmEngine.currentTrack = 'piano';
                }
                StudioBgmEngine.bgmEnabled = true;
                StudioBgmEngine.standaloneMode = !isVoiceSpeaking;
                zenBgmBtn.classList.add('active');
                if (bgmSelect) bgmSelect.value = StudioBgmEngine.currentTrack;
                StudioBgmEngine.startAmbient(isVoiceSpeaking);
                showToast(`🎵 正在播放：${BGM_TRACKS[StudioBgmEngine.currentTrack].label}`);
            }
        });
    }

    if (bgmSelect) {
        bgmSelect.addEventListener('change', (e) => {
            const val = e.target.value;
            const isVoiceSpeaking = audioTourState.isPlaying || audioTourState.isCardPlaying;
            if (val === 'off') {
                StudioBgmEngine.setTrack('off', isVoiceSpeaking);
                if (zenBgmBtn) zenBgmBtn.classList.remove('active');
                showToast("🔇 已關閉背景配樂");
            } else {
                if (!isVoiceSpeaking) {
                    StudioBgmEngine.standaloneMode = true;
                }
                StudioBgmEngine.setTrack(val, isVoiceSpeaking);
                if (zenBgmBtn) zenBgmBtn.classList.add('active');
                showToast(`🎵 已切換曲目：${BGM_TRACKS[val].label}`);
            }
        });
    }

    // Voice & Speed change
    if (voiceSelect) {
        voiceSelect.addEventListener('change', (e) => {
            clearChimeTimer();
            const wasTourPlaying = audioTourState.isPlaying;
            const wasCardPlaying = audioTourState.isCardPlaying;
            audioTourState.voice = e.target.value;
            showToast(`🎙️ 已切換導覽人聲：${e.target.options[e.target.selectedIndex].text}`);

            if (wasCardPlaying && audioTourState.lastCardText) {
                stopCardAudio();
                window.readAloudText(audioTourState.lastCardText, audioTourState.lastCardBtn);
            } else {
                selectChapter(audioTourState.currentChapter, wasTourPlaying);
            }
        });
    }

    if (speedSelect) {
        speedSelect.addEventListener('change', (e) => {
            audioTourState.speed = parseFloat(e.target.value);
            audioTourState.audio.playbackRate = audioTourState.speed;
            if (audioTourState.cardAudio) {
                audioTourState.cardAudio.playbackRate = audioTourState.speed;
            }
        });
    }

    // Audio Event listeners
    audioTourState.audio.addEventListener('ended', () => {
        if (audioTourState.currentChapter < audioTourState.chapters.length - 1) {
            clearChimeTimer();
            audioTourState.chimeAdvanceTimer = setTimeout(() => {
                selectChapter(audioTourState.currentChapter + 1, true);
            }, 650);
        } else {
            audioTourState.isPlaying = false;
            StudioBgmEngine.playFinaleOutro();
            selectChapter(0, false);
            showToast("✨ 感謝聆聽法寶實業企業導覽 · 歡迎隨時線上諮詢估價！");
        }
    });

    audioTourState.audio.addEventListener('play', () => {
        stopCardAudio();
        if ('speechSynthesis' in window) window.speechSynthesis.cancel();
        audioTourState.isPlaying = true;
        updatePlayButtonUI();
        if (StudioBgmEngine.bgmEnabled && StudioBgmEngine.currentTrack !== 'off') {
            StudioBgmEngine.startAmbient(true);
        }
    });

    audioTourState.audio.addEventListener('pause', () => {
        if (!audioTourState.audio.ended) {
            audioTourState.isPlaying = false;
            updatePlayButtonUI();
            StudioBgmEngine.setDucking(false);
        }
    });

    // If a voice-specific chapter file fails, fall back to the base file, then browser TTS
    audioTourState.audio.addEventListener('error', () => {
        const ch = audioTourState.chapters[audioTourState.currentChapter];
        if (!ch) return;
        const cur = audioTourState.audio.src || '';
        if (ch.audio_file && !cur.endsWith(ch.audio_file)) {
            audioTourState.audio.src = ch.audio_file;
            audioTourState.audio.play().catch(() => { });
        } else if (ch.text || ch.script) {
            audioTourState.isPlaying = false;
            updatePlayButtonUI();
            speakWithBrowserTTS(ch.text || ch.script);
        }
    });

    // Button actions
    if (playBtn) {
        playBtn.addEventListener('click', () => {
            togglePlay();
        });
    }

    if (prevBtn) {
        prevBtn.addEventListener('click', () => {
            if (audioTourState.currentChapter > 0) {
                clearChimeTimer();
                selectChapter(audioTourState.currentChapter - 1, true);
            }
        });
    }

    if (nextBtn) {
        nextBtn.addEventListener('click', () => {
            if (audioTourState.currentChapter < audioTourState.chapters.length - 1) {
                clearChimeTimer();
                selectChapter(audioTourState.currentChapter + 1, true);
            }
        });
    }

    // Floating hero trigger
    const startTourHeroBtn = document.getElementById('startTourHeroBtn');
    if (startTourHeroBtn) {
        startTourHeroBtn.addEventListener('click', (e) => {
            window.openAudioDock();
            e.preventDefault();
            clearChimeTimer();
            if (StudioBgmEngine.bgmEnabled) {
                StudioBgmEngine.startAmbient(true);
            }
            selectChapter(0, true);
        });
    }

    // Init first chapter
    selectChapter(0, false);
    initAudioVisualizer();
}

function setCardBtnPlaying(btnElement, isPlaying) {
    if (!btnElement) return;
    if (isPlaying) {
        if (!btnElement.dataset.origLabel) {
            btnElement.dataset.origLabel = btnElement.innerHTML;
        }
        btnElement.disabled = false;
        btnElement.classList.add('playing');
        btnElement.innerHTML = '⏹️ 停止朗讀';
    } else {
        btnElement.classList.remove('playing');
        btnElement.disabled = false;
        if (btnElement.dataset.origLabel) {
            btnElement.innerHTML = btnElement.dataset.origLabel;
            delete btnElement.dataset.origLabel;
        }
        const eq = btnElement.querySelector('.audio-equalizer-bars');
        if (eq) eq.classList.remove('playing');
    }
}

function stopCardAudio() {
    if (audioTourState.cardAudio) {
        try {
            audioTourState.cardAudio.pause();
            audioTourState.cardAudio.currentTime = 0;
            audioTourState.cardAudio.src = '';
        } catch (_) {}
        audioTourState.cardAudio = null;
    }
    if ('speechSynthesis' in window) {
        try { window.speechSynthesis.cancel(); } catch (_) {}
    }
    audioTourState.isCardPlaying = false;
    StudioBgmEngine.setDucking(false);
    document.querySelectorAll('.btn-read-tts.playing, .ai-bubble-audio-btn.playing').forEach(b => {
        setCardBtnPlaying(b, false);
    });
}

function selectChapter(index, autoPlay = false) {
    if (autoPlay) window.openAudioDock();
    if (index < 0 || index >= audioTourState.chapters.length) return;
    _cardTtsReqSeq++;
    stopCardAudio();
    audioTourState.currentChapter = index;
    const ch = audioTourState.chapters[index];
    const curLang = window.getCurrentLanguage ? window.getCurrentLanguage() : 'zh-TW';
    const localizedCh = getLocalizedChapter(index, curLang);

    // Update UI title
    const trackTitle = document.getElementById('dockTrackTitle');
    if (trackTitle) trackTitle.textContent = localizedCh.title;

    const chapterSelect = document.getElementById('dockChapterSelect');
    if (chapterSelect) chapterSelect.value = index;

    if (curLang === 'zh-TW') {
        if ('speechSynthesis' in window) { try { window.speechSynthesis.cancel(); } catch (_) {} }
        const targetSrc = getChapterAudioUrl(ch);
        audioTourState.audio.pause();
        audioTourState.audio.src = targetSrc;
        audioTourState.audio.playbackRate = audioTourState.speed || 1.0;

        if (autoPlay) {
            audioTourState.audio.play().then(() => {
                audioTourState.isPlaying = true;
                audioTourState.audio.playbackRate = audioTourState.speed || 1.0;
                updatePlayButtonUI();
                highlightAndScrollToSection(ch.section_id);
            }).catch(err => {
                console.warn("Auto-play prevented:", err);
            });
        } else {
            audioTourState.isPlaying = false;
            updatePlayButtonUI();
        }
    } else {
        // Multi-language Voice Guide: directly use native browser Neural TTS in the exact selected language (en-US / ja-JP / ko-KR)
        audioTourState.audio.pause();
        try { audioTourState.audio.removeAttribute('src'); audioTourState.audio.load(); } catch (_) {}
        if ('speechSynthesis' in window) { try { window.speechSynthesis.cancel(); } catch (_) {} }

        if (autoPlay) {
            audioTourState.isPlaying = true;
            updatePlayButtonUI();
            highlightAndScrollToSection(ch.section_id);
            speakWithBrowserTTS(localizedCh.script, () => {
                if (audioTourState.isPlaying) {
                    const nextIdx = (audioTourState.currentChapter + 1) % audioTourState.chapters.length;
                    if (nextIdx > 0) {
                        selectChapter(nextIdx, true);
                    } else {
                        audioTourState.isPlaying = false;
                        updatePlayButtonUI();
                    }
                }
            }, null, curLang);
        } else {
            audioTourState.isPlaying = false;
            updatePlayButtonUI();
        }
    }
}

function togglePlay() {
    clearChimeTimer();
    stopCardAudio();
    const curLang = window.getCurrentLanguage ? window.getCurrentLanguage() : 'zh-TW';
    if (audioTourState.isPlaying) {
        StudioBgmEngine.standaloneMode = false;
        audioTourState.isPlaying = false;
        audioTourState.audio.pause();
        if ('speechSynthesis' in window) { try { window.speechSynthesis.cancel(); } catch (_) {} }
        updatePlayButtonUI();
    } else {
        if (StudioBgmEngine.bgmEnabled && StudioBgmEngine.currentTrack !== 'off') {
            StudioBgmEngine.startAmbient(true);
        }
        if (curLang !== 'zh-TW') {
            selectChapter(audioTourState.currentChapter, true);
        } else {
            const ch = audioTourState.chapters[audioTourState.currentChapter];
            const expectedUrl = getChapterAudioUrl(ch);
            if (!audioTourState.audio.src || !audioTourState.audio.src.endsWith(expectedUrl)) {
                audioTourState.audio.src = expectedUrl;
            }
            audioTourState.audio.playbackRate = audioTourState.speed || 1.0;
            audioTourState.audio.play().then(() => {
                audioTourState.isPlaying = true;
                audioTourState.audio.playbackRate = audioTourState.speed || 1.0;
                updatePlayButtonUI();
                highlightAndScrollToSection(ch.section_id);
            }).catch(err => {
                selectChapter(audioTourState.currentChapter, true);
            });
        }
    }
}

function updatePlayButtonUI() {
    const playBtn = document.getElementById('dockPlayBtn');
    const heroBtn = document.getElementById('startTourHeroBtn');
    if (!playBtn) return;
    if (audioTourState.isPlaying) {
        playBtn.innerHTML = '⏸';
        playBtn.title = '暫停導覽';
        playBtn.style.boxShadow = '0 0 22px rgba(180, 130, 45, 0.55)';
        if (heroBtn) {
            heroBtn.classList.add('playing');
            const eq = heroBtn.querySelector('.audio-equalizer-bars');
            if (eq) eq.classList.add('playing');
        }
    } else {
        playBtn.innerHTML = '▶';
        playBtn.title = '啟動語音導覽';
        playBtn.style.boxShadow = '0 4px 16px rgba(166, 44, 34, 0.3)';
        if (heroBtn) {
            heroBtn.classList.remove('playing');
            const eq = heroBtn.querySelector('.audio-equalizer-bars');
            if (eq) eq.classList.remove('playing');
        }
    }
}

function highlightAndScrollToSection(sectionId) {
    if (!sectionId) return;
    if (window.navigateToPage) {
        window.navigateToPage(sectionId, { fromTour: true });
    }
    const el = document.getElementById(sectionId);
    if (!el) return;

    // Temporary glow highlight
    el.classList.add('active-tour-section');
    setTimeout(() => {
        el.classList.remove('active-tour-section');
    }, 4500);
}

// Waveform visualizer
function initAudioVisualizer() {
    const canvas = document.getElementById('audioWaveCanvas');
    if (!canvas) return;
    const ctx = canvas.getContext('2d');

    let waveOffset = 0;

    function drawWave() {
        ctx.clearRect(0, 0, canvas.width, canvas.height);

        const width = canvas.width;
        const height = canvas.height;
        const mid = height / 2;

        if (StudioBgmEngine.bowlVisualEnergy > 0.01) {
            StudioBgmEngine.bowlVisualEnergy *= 0.965;
        } else {
            StudioBgmEngine.bowlVisualEnergy = 0;
        }

        const isSpeaking = audioTourState.isPlaying || audioTourState.isCardPlaying;
        const isAmbient = StudioBgmEngine.isAmbientPlaying;
        const bowlBoost = StudioBgmEngine.bowlVisualEnergy * 11;

        ctx.beginPath();
        ctx.moveTo(0, mid);

        const amplitude = (isSpeaking ? 9 : (isAmbient ? 4.5 : 1.8)) + bowlBoost;
        const speed = isSpeaking ? 0.11 : (isAmbient ? 0.05 : 0.025);
        waveOffset += speed;

        for (let x = 0; x < width; x++) {
            const y = mid + Math.sin(x * 0.045 + waveOffset) * amplitude * Math.sin((x / width) * Math.PI);
            ctx.lineTo(x, y);
        }

        const strokeColor = isSpeaking ? '#a62c22' : (isAmbient ? '#b07418' : 'rgba(120, 96, 58, 0.35)');
        ctx.strokeStyle = strokeColor;
        ctx.lineWidth = 2;
        ctx.shadowColor = (isSpeaking || isAmbient) ? 'rgba(180, 128, 36, 0.45)' : 'transparent';
        ctx.shadowBlur = (isSpeaking || isAmbient) ? 7 : 0;
        ctx.stroke();

        requestAnimationFrame(drawWave);
    }
    drawWave();
}

// Browser-native speech synthesis supporting zh-TW / en-US / ja-JP / ko-KR
function speakWithBrowserTTS(text, onDone, btnElement, langOverride) {
    if (!('speechSynthesis' in window)) {
        showToast("語音合成服務暫時無法使用，請稍後重試");
        if (btnElement) setCardBtnPlaying(btnElement, false);
        if (onDone) onDone();
        return false;
    }
    try {
        window.speechSynthesis.cancel();
        const curLang = langOverride || (window.getCurrentLanguage ? window.getCurrentLanguage() : 'zh-TW');
        const langMap = { 'zh-TW': 'zh-TW', 'en': 'en-US', 'ja': 'ja-JP', 'ko': 'ko-KR' };
        const bcpLang = langMap[curLang] || 'zh-TW';
        const utter = new SpeechSynthesisUtterance(String(text).slice(0, 1500));
        utter.lang = bcpLang;
        utter.rate = Math.min(1.6, Math.max(0.6, (audioTourState.speed || 1.0) * 0.95));

        const voices = window.speechSynthesis.getVoices() || [];
        const preferFemale = audioTourState.voice !== 'zen-male';
        let pool = [];
        if (curLang === 'en') {
            pool = voices.filter(v => /^en[-_](US|GB|AU)/i.test(v.lang) || /^en$/i.test(v.lang));
        } else if (curLang === 'ja') {
            pool = voices.filter(v => /^ja/i.test(v.lang) || /Japanese|日本/i.test(v.name));
        } else if (curLang === 'ko') {
            pool = voices.filter(v => /^ko/i.test(v.lang) || /Korean|한국/i.test(v.name));
        } else {
            const zhVoices = voices.filter(v => /zh[-_](TW|HK|CN)/i.test(v.lang) || /Chinese|中文|國語/i.test(v.name));
            const tw = zhVoices.filter(v => /TW/i.test(v.lang));
            pool = tw.length ? tw : zhVoices;
        }
        let pick = pool.find(v => preferFemale
            ? /Natural|Google|Jenny|Aria|Nanami|Haruka|SunHi|Hsiao|Yating|Hanhan|female|女/i.test(v.name)
            : /Natural|Guy|Keita|InJoon|Yun|Zhiwei|male|男/i.test(v.name));
        if (!pick && pool.length) pick = pool[0];
        if (pick) utter.voice = pick;

        if (btnElement) setCardBtnPlaying(btnElement, true);
        utter.onstart = () => {
            audioTourState.isCardPlaying = true;
            StudioBgmEngine.setDucking(true);
            if (btnElement) setCardBtnPlaying(btnElement, true);
        };
        const finish = () => {
            audioTourState.isCardPlaying = false;
            StudioBgmEngine.setDucking(false);
            if (btnElement) setCardBtnPlaying(btnElement, false);
            if (onDone) onDone();
        };
        utter.onend = finish;
        utter.onerror = finish;
        window.speechSynthesis.speak(utter);
        showToast("🎙️ 正在朗讀內容（再點一次按鈕即可停止）");
        return true;
    } catch (e) {
        console.error(e);
        if (btnElement) setCardBtnPlaying(btnElement, false);
        if (onDone) onDone();
        return false;
    }
}
if ('speechSynthesis' in window) {
    // Warm up voice list (Chrome loads asynchronously)
    window.speechSynthesis.getVoices();
    window.speechSynthesis.onvoiceschanged = () => window.speechSynthesis.getVoices();
}

window.getLocalizedSpeech = function (text, lang) {
    if (!lang || lang === 'zh-TW') return text;
    // Map common card narrations
    if (text.includes('成立概要') || text.includes('企業沿革')) {
        if (lang === 'en') return "Company Overview: Founded in 1986, FAPO Enterprise has grown into an integrated aluminum supply chain provider with vast on-hand inventory and precision CNC machining capabilities. We are dedicated to supporting high-tech manufacturing with certified mill sheets and swift delivery.";
        if (lang === 'ja') return "設立概要：1986年創立以来、法宝実業は豊富な常備在庫と高精度CNC切断加工力を兼ね備えた総合材料サプライヤーとして成長しました。全ロットに原廠ミルシートを添付し、迅速で確実な供給体制をお約束します。";
        if (lang === 'ko') return "회사 개요: 1986년 설립된 법보실업은 방대한 상시 재고와 정밀 CNC 절단 가공 기술을 갖춘 종합 알루미늄 전문 기업입니다. 전 품목 정품 밀시트 발행과 신속한 전국 배송으로 고객사의 든든한 파트너가 되겠습니다.";
    }
    if (text.includes('經營理念') || text.includes('未來願景') || text.includes('誠信立基')) {
        if (lang === 'en') return "Philosophy & Vision: Integrity First and Mutual Growth. FAPO expands automated warehousing and high-speed CNC centers to supply specialized aerospace and semiconductor alloys while establishing sustainable green recycling supply chains.";
        if (lang === 'ja') return "経営理念とビジョン：誠実と共栄。スマート物流倉庫と高速CNC加工機への設備投資を強化し、半導体真空チャンバーや航空宇宙専用合金のラインナップを拡充。持続可能なリサイクル供給体制を推進します。";
        if (lang === 'ko') return "경영 이념 및 비전: 신뢰 기반과 동반 성장. 스마트 물류 창고와 초고속 CNC 가공 장비 투자를 확대하여 반도체 및 항공우주 전용 합금을 공급하고 지속 가능한 친환경 순환 공급망을 구축합니다.";
    }
    if (text.includes('台北總公司') || text.includes('台北市松山區')) {
        if (lang === 'en') return "Taipei Headquarters: International trade hub, import and export customs clearance, and northern administrative center. Telephone: +886-2-2718-3134.";
        if (lang === 'ja') return "台北本社：国際貿易ハブ、輸出入通関および北部営業管理センター。電話番号：(02) 2718-3134。";
        if (lang === 'ko') return "타이베이 본사: 국제 무역 허브, 수출입 통관 및 북부 영업 관리 센터. 전화: (02) 2718-3134.";
    }
    if (text.includes('台中物流中心') || text.includes('台中廠')) {
        if (lang === 'en') return "Taichung Logistics Center: Located near National Highway 1, maintaining extensive inventory of alloy plates, rods, and pipes with large-scale precision sawing. Telephone: +886-4-2258-4931.";
        if (lang === 'ja') return "台中物流センター：国道1号に隣接し、常備在庫の厚板・棒・パイプと大径精密切断加工を完備。電話番号：(04) 2258-4931。";
        if (lang === 'ko') return "타이중 물류센터: 국도 1호선 인근, 판재/환봉/파이프 상시 보유 및 대형 정밀 절단 설비 완비. 전화: (04) 2258-4931.";
    }
    if (text.includes('佳里') || text.includes('麻豆') || text.includes('台南')) {
        if (lang === 'en') return "Tainan Logistics and Manufacturing Plants (Jiali and Madou): Deeply rooted in southern Taiwan's semiconductor corridor, equipped with automated cutting equipment and spacious storage. Telephone: +886-6-726-3666.";
        if (lang === 'ja') return "台南物流・二大工場（佳里・麻豆）：南部半導体・先端産業クラスターに密着し、最新自動化設備と広大な倉庫を配備。電話番号：(06) 726-3666。";
        if (lang === 'ko') return "타이난 물류 및 제조 거점 (자리/마두 2대 공장): 남부 반도체 및 첨단 기술 산업단지 지원, 최신 자동화 절단 설비와 대규모 물류 창고 보유. 전화: (06) 726-3666.";
    }
    if (text.includes('UACJ') || text.includes('5052') || text.includes('貼膜')) {
        if (lang === 'en') return "Genuine Japanese UACJ 5052 masked aluminum plates: Minimized residual stress through unique rolling process, helping reduce residual stress and machining distortion risk for precision industrial components.";
        if (lang === 'ja') return "日本原装 UACJ 5052 貼合アルミ板：独自の圧延技術により残留応力を極小化し、残留応力を抑え、切削加工時の変形リスクを低減します。";
        if (lang === 'ko') return "일본 정품 UACJ 5052 필름 알루미늄 판재: 독자적인 압연 공정으로 잔류 응력을 제거하여 잔류 응력을 줄여 절삭 가공 시 변형 위험을 낮추는 데 도움을 줍니다.";
    }
    if (text.includes('AI 智慧工程客服') || text.includes('智能工程客服')) {
        if (lang === 'en') return "Hello! I am the FAPO AI Engineering Assistant. You can inquire via voice or text for stock specifications, alloy selection, or use AI for cutting stock optimization!";
        if (lang === 'ja') return "こんにちは！法宝実業 AI 営業技術アシスタントです。在庫規格の検索や合金選定、AI による定寸切断の最適化計算をご案内いたします！";
        if (lang === 'ko') return "안녕하십니까! 법보실업 AI 엔지니어링 챗봇입니다. 재고 규격 검색과 소재 추천, AI 모재 절단 최적화 솔루션을 제공합니다!";
    }
    return text;
};

// Pre-generated local Microsoft Edge-TTS MP3s for instant 0ms playback on /machining
const STATIC_CARD_EDGE_TTS = [
    ['銑床加工。', '/static/audio/cap_milling.mp3?v=20261203'],
    ['車床加工。', '/static/audio/cap_lathe.mp3?v=20261203'],
    ['沖床加工。', '/static/audio/cap_stamping.mp3?v=20261203'],
    ['五軸加工。', '/static/audio/cap_five_axis.mp3?v=20261203'],
    ['龍門銑床。', '/static/audio/cap_gantry.mp3?v=20261203'],
    ['拋光拉絲處理。', '/static/audio/cap_polishing.mp3?v=20261203'],
    ['陽極處理。', '/static/audio/cap_anodizing.mp3?v=20261203']
];

function playCardAudioUrl(audioUrl, text, btnElement, myReqId, allowCloudFallback) {
    if (myReqId !== _cardTtsReqSeq) return;
    stopCardAudio();
    audioTourState.audio.pause();
    audioTourState.isPlaying = false;
    updatePlayButtonUI();

    const speechAudio = new Audio(audioUrl);
    speechAudio.playbackRate = audioTourState.speed || 1.0;
    audioTourState.cardAudio = speechAudio;

    let fallbackTriggered = false;
    let cloudTried = false;

    speechAudio.addEventListener('play', () => {
        if (myReqId !== _cardTtsReqSeq) { try { speechAudio.pause(); } catch (_) {} return; }
        if ('speechSynthesis' in window) try { window.speechSynthesis.cancel(); } catch (_) {}
        audioTourState.isCardPlaying = true;
        StudioBgmEngine.setDucking(true);
        setCardBtnPlaying(btnElement, true);
    });
    const onStop = () => {
        if (audioTourState.cardAudio === speechAudio) {
            audioTourState.isCardPlaying = false;
            StudioBgmEngine.setDucking(false);
        }
        setCardBtnPlaying(btnElement, false);
    };
    speechAudio.addEventListener('ended', onStop);
    speechAudio.addEventListener('pause', onStop);
    speechAudio.addEventListener('error', () => {
        if (myReqId !== _cardTtsReqSeq || fallbackTriggered) return;
        if (allowCloudFallback && !cloudTried && audioUrl && !audioUrl.startsWith('http')) {
            cloudTried = true;
            speechAudio.src = 'https://fapolu-io9w.onrender.com' + audioUrl;
            speechAudio.play().catch(() => {
                if (myReqId !== _cardTtsReqSeq || fallbackTriggered) return;
                fallbackTriggered = true;
                audioTourState.cardAudio = null;
                speakWithBrowserTTS(text, null, btnElement);
            });
            return;
        }
        fallbackTriggered = true;
        audioTourState.cardAudio = null;
        speakWithBrowserTTS(text, null, btnElement);
    });

    const p = speechAudio.play();
    if (p && typeof p.then === 'function') {
        p.then(() => {
            if (myReqId === _cardTtsReqSeq) showToast('🎙️ Edge-TTS 朗讀中（再按一次即可停止）');
        }).catch(() => {
            // Do NOT fire browser TTS if error handler already switched to cloud fallback or another request started
            if (myReqId !== _cardTtsReqSeq || cloudTried || fallbackTriggered) return;
            fallbackTriggered = true;
            audioTourState.cardAudio = null;
            speakWithBrowserTTS(text, null, btnElement);
        });
    }
}

// On-demand dynamic TTS read-aloud for cards
let _cardTtsReqSeq = 0;
window.readAloudText = function (text, btnElement) {
    if (!text) return;

    // Clicking the currently playing button again stops playback cleanly
    if (btnElement && btnElement.classList.contains('playing')) {
        _cardTtsReqSeq++;
        stopCardAudio();
        showToast('⏹️ 已停止語音朗讀');
        return;
    }

    const myReqId = ++_cardTtsReqSeq;
    clearChimeTimer();
    stopCardAudio();
    audioTourState.audio.pause();
    audioTourState.isPlaying = false;
    updatePlayButtonUI();
    audioTourState.lastCardText = text;
    audioTourState.lastCardBtn = btnElement || null;

    const voiceSelect = document.getElementById('dockVoiceSelect');
    if (voiceSelect && voiceSelect.value) {
        audioTourState.voice = voiceSelect.value;
    }

    if (StudioBgmEngine.bgmEnabled && StudioBgmEngine.currentTrack !== 'off') {
        StudioBgmEngine.startAmbient(true);
    }

    const curLang = window.getCurrentLanguage ? window.getCurrentLanguage() : 'zh-TW';

    // 1. Instant local pre-generated Edge-TTS MP3 for zh-TW machining cards (0ms, zero overlap!)
    if (curLang === 'zh-TW') {
        const hit = STATIC_CARD_EDGE_TTS.find(([prefix]) => text.startsWith(prefix));
        if (hit) {
            playCardAudioUrl(hit[1], text, btnElement, myReqId, false);
            return;
        }
    }

    if (btnElement && !btnElement.dataset.origLabel) {
        btnElement.dataset.origLabel = btnElement.innerHTML;
    }
    if (btnElement) {
        btnElement.innerHTML = '⏳ 語音載入中...';
        btnElement.disabled = true;
    }

    const speechText = window.getLocalizedSpeech(text, curLang);
    let voice = audioTourState.voice;
    if (!voice || (curLang === 'en' && !voice.startsWith('en-')) || (curLang === 'ja' && !voice.startsWith('ja-')) || (curLang === 'ko' && !voice.startsWith('ko-')) || (curLang === 'zh-TW' && !voice.startsWith('zh-'))) {
        if (curLang === 'en') voice = 'en-US-JennyNeural';
        else if (curLang === 'ja') voice = 'ja-JP-NanamiNeural';
        else if (curLang === 'ko') voice = 'ko-KR-SunHiNeural';
        else voice = 'zh-TW-HsiaoChenNeural';
        audioTourState.voice = voice;
    }
    const url = `/api/tts?text=${encodeURIComponent(speechText)}&voice=${encodeURIComponent(voice)}`;

    const controller = ('AbortController' in window) ? new AbortController() : null;
    const timeoutId = setTimeout(() => { if (controller) controller.abort(); }, 12000);

    fetch(url, controller ? { signal: controller.signal } : {})
        .then(res => res.json().catch(() => ({})).then(data => ({ ok: res.ok, data })))
        .then(({ ok, data }) => {
            clearTimeout(timeoutId);
            if (myReqId !== _cardTtsReqSeq) {
                setCardBtnPlaying(btnElement, false);
                return;
            }
            if (!ok || !data.url) {
                speakWithBrowserTTS(speechText, null, btnElement);
                return;
            }
            playCardAudioUrl(data.url, speechText, btnElement, myReqId, true);
        })
        .catch(() => {
            clearTimeout(timeoutId);
            if (myReqId !== _cardTtsReqSeq) {
                setCardBtnPlaying(btnElement, false);
                return;
            }
            speakWithBrowserTTS(speechText, null, btnElement);
        });
};

/* ==========================================================================
   3. Stock Specs Explorer (現貨規格即時篩選查詢)
   ========================================================================== */
const SPEC_CATEGORY_I18N = {
    '1050 / 5052 鋁板現貨': {
        'en': '1050 / 5052 Aluminum Plate Stock',
        'ja': '1050 / 5052 アルミ板在庫',
        'ko': '1050 / 5052 알루미늄 판재 재고'
    },
    '5083 鋁合金板現貨': {
        'en': '5083 Aluminum Alloy Plate Stock',
        'ja': '5083 アルミ合金板在庫',
        'ko': '5083 알루미늄 합금판재 재고'
    },
    '6061 鋁合金板現貨': {
        'en': '6061 Aluminum Alloy Plate Stock',
        'ja': '6061 アルミ合金板在庫',
        'ko': '6061 알루미늄 합금판재 재고'
    },
    '6061 鋁圓棒現貨': {
        'en': '6061 Aluminum Round Bar Stock',
        'ja': '6061 アルミ丸棒在庫',
        'ko': '6061 알루미늄 환봉 재고'
    },
    '6061 鋁扁條現貨': {
        'en': '6061 Aluminum Flat Bar Stock',
        'ja': '6061 アルミ平角棒在庫',
        'ko': '6061 알루미늄 평각봉 재고'
    },
    '7075 鋁合金板現貨': {
        'en': '7075 Aerospace Aluminum Plate Stock',
        'ja': '7075 航空宇宙用アルミ板在庫',
        'ko': '7075 항공 알루미늄 판재 재고'
    },
    '7075 鋁圓棒現貨': {
        'en': '7075 Aluminum Round Bar Stock',
        'ja': '7075 アルミ丸棒在庫',
        'ko': '7075 알루미늄 환봉 재고'
    },
    '壓花鋁板現貨': {
        'en': 'Embossed Aluminum Tread Plate Stock',
        'ja': 'アルミ縞板・チェッカープレート在庫',
        'ko': '체크/무늬 알루미늄 판재 재고'
    },
    '日本進口 5052 貼膜鋁板現貨': {
        'en': 'Japan UACJ 5052 Masked Plate Stock',
        'ja': '日本直輸入 5052 貼合アルミ板在庫',
        'ko': '일본 수입 5052 필름 판재 재고'
    },
    '現有模具 · 6061 鋁圓棒': {
        'en': 'Tooling Available · 6061 Round Bar',
        'ja': '保有金型 · 6061 丸棒',
        'ko': '보유 금형 · 6061 환봉'
    },
    '現有模具 · 鋁六角條': {
        'en': 'Tooling Available · Hex Bar',
        'ja': '保有金型 · 六角棒',
        'ko': '보유 금형 · 육각봉'
    },
    '現有模具 · 鋁四方條': {
        'en': 'Tooling Available · Square Bar',
        'ja': '保有金型 · 角棒',
        'ko': '보유 금형 · 사각봉'
    },
    '現有模具 · 鋁圓管': {
        'en': 'Tooling Available · Round Tube',
        'ja': '保有金型 · 丸管',
        'ko': '보유 금型 · 원형관'
    },
    '現有模具 · 鋁扁條': {
        'en': 'Tooling Available · Flat Bar',
        'ja': '保有金型 · 平角棒',
        'ko': '보유 금형 · 평각봉'
    },
    '現有模具 · 鋁正方管': {
        'en': 'Tooling Available · Square Tube',
        'ja': '保有金型 · 正方形管',
        'ko': '보유 금형 · 정사각형관'
    },
    '現有模具 · 鋁長方管': {
        'en': 'Tooling Available · Rectangular Tube',
        'ja': '保有金型 · 長方形管',
        'ko': '보유 금형 · 직사각형관'
    }
};

function formatSpecCategory(cat, lang) {
    if (!cat) return '-';
    if (!lang || lang === 'zh-TW') return cat;
    const trans = SPEC_CATEGORY_I18N[cat];
    return (trans && trans[lang]) || cat;
}

function formatSpecDimension(dim, lang) {
    if (!dim) return '-';
    if (!lang || lang === 'zh-TW') return dim;
    let s = dim;
    if (lang === 'en') {
        s = s.replace(/^厚\s*/, 'Thick ')
            .replace(/^(直徑|外徑)\s*/, 'Dia. ')
            .replace(/^方寬\s*/, 'Sq. ')
            .replace(/^對邊\s*/, 'AF ')
            .replace(/^寬\s*/, 'Width ')
            .replace(/^規格\s*/, 'Spec ');
    } else if (lang === 'ja') {
        s = s.replace(/^厚\s*/, '厚み ')
            .replace(/^(直徑|外徑)\s*/, '外径 ')
            .replace(/^方寬\s*/, '正方形幅 ')
            .replace(/^對邊\s*/, '対辺 ')
            .replace(/^寬\s*/, '幅 ')
            .replace(/^規格\s*/, '規格 ');
    } else if (lang === 'ko') {
        s = s.replace(/^厚\s*/, '두께 ')
            .replace(/^(直徑|外徑)\s*/, '외경 ')
            .replace(/^方寬\s*/, '정사각 폭 ')
            .replace(/^對邊\s*/, '대변 ')
            .replace(/^寬\s*/, '폭 ')
            .replace(/^規格\s*/, '규격 ');
    }
    return s;
}

function formatSpecNote(note, group, lang) {
    if (!lang || lang === 'zh-TW') {
        return note || (group === 'mold' ? '現有模具' : '現貨庫存');
    }
    const isEn = lang === 'en';
    const isJa = lang === 'ja';
    const isKo = lang === 'ko';

    if (!note) {
        return group === 'mold'
            ? (isEn ? 'Tooling Ready' : isJa ? '保有金型' : '보유 금형')
            : (isEn ? 'In Stock' : isJa ? '在庫あり' : '상시 재고');
    }

    if (note.startsWith('單米重')) {
        const wtVal = note.replace(/^單米重\s*/, '').trim();
        return isEn ? `Wt: ${wtVal}/m` : isJa ? `単重: ${wtVal}/m` : `단위중량: ${wtVal}/m`;
    }
    if (note.includes('五爪壓花')) return isEn ? '5-Bar Tread' : isJa ? '5本線縞板' : '5바 무늬판';
    if (note.includes('人字壓花')) return isEn ? 'Herringbone' : isJa ? '杉綾模様' : '헤링본 패턴';
    if (note.includes('六角花')) return isEn ? 'Hex Tread' : isJa ? '六角花縞板' : '육각형 무늬판';
    if (note.includes('鑽石壓花')) return isEn ? 'Diamond Tread' : isJa ? 'ダイヤ目' : '다이아몬드 무늬';
    if (note.includes('免開模') || note.includes('標準斷面')) return isEn ? 'Standard Profile' : isJa ? '標準押出断面' : '표준 압출 단면';
    if (note.includes('A料正T6')) return isEn ? 'Prime T6 Stock' : isJa ? 'A級 T6在庫' : 'A급 정품 T6';
    if (note.includes('B料正T6')) return isEn ? 'Grade B T6' : isJa ? 'B級 T6' : 'B급 T6';
    if (note.includes('貼膜板')) return isEn ? 'Masked Plate' : isJa ? '保護フィルム付' : '필름 부착재';
    if (note.includes('進口料')) return isEn ? 'Imported Stock' : isJa ? '輸入素材' : '수입 소재';
    if (note.includes('精抽')) return isEn ? 'Precision Drawn' : isJa ? '精密引抜' : '정밀 인발';
    if (note.includes('現貨')) return isEn ? 'In Stock' : isJa ? '在庫あり' : '상시 재고';

    return note;
}

function updateSpecsCatSelectOptions(lang) {
    const sel = document.getElementById('specsCatSelect');
    if (!sel) return;
    const isEn = lang === 'en';
    const isJa = lang === 'ja';
    const isKo = lang === 'ko';

    const optgroups = sel.querySelectorAll('optgroup');
    if (optgroups.length >= 3) {
        optgroups[0].label = isEn ? '📦 In-Stock Aluminum Plate Specifications' : isJa ? '📦 アルミ合金板 常備在庫規格表' : isKo ? '📦 알루미늄 판재 상시 재고 규격표' : '📦 鋁合金板常備現貨規格表';
        optgroups[1].label = isEn ? '📦 In-Stock Aluminum Extrusion Specifications' : isJa ? '📦 アルミ押出形材 常備在庫規格表' : isKo ? '📦 알루미늄 압출재 상시 재고 규격표' : '📦 鋁擠型常備現貨規格表';
        optgroups[2].label = isEn ? '📐 Standard Extrusion Profile Catalog' : isJa ? '📐 標準アルミ押出断面スペック表' : isKo ? '📐 표준 알루미늄 압출 단면 규격표' : '📐 鋁擠型標準斷面模具規格表';
    }

    sel.querySelectorAll('option').forEach(opt => {
        const val = opt.value;
        if (val === '全部') {
            opt.textContent = isEn ? 'All 16 Catalogs (3,071 Items)' : isJa ? '全16大規格表 (3,071件)' : isKo ? '전체 16대 규격표 (3,071건)' : '全部 16 大規格表 (3,071 筆)';
        } else {
            const trans = formatSpecCategory(val, lang);
            if (trans && trans !== val) {
                const countMatch = opt.textContent.match(/\((\d+)\)/);
                const countStr = countMatch ? ` (${countMatch[1]})` : '';
                opt.textContent = `${trans}${countStr}`;
            }
        }
    });
}

function initSpecsExplorer() {
    const searchInput = document.getElementById('specsSearchInput');
    const catSelect = document.getElementById('specsCatSelect');
    const groupTabs = document.getElementById('specsGroupTabs');
    const quickChips = document.getElementById('specsQuickChips');
    const tableBody = document.getElementById('specsTableBody');
    const totalCountEl = document.getElementById('specsTotalCount');
    const pageNumEl = document.getElementById('specsPageNum');
    const prevPageBtn = document.getElementById('specsPrevBtn');
    const nextPageBtn = document.getElementById('specsNextBtn');

    if (!tableBody) return;

    let currentPage = 1;
    let totalPages = 1;
    let currentGroup = 'stock'; // Default directly to 常備現貨規格表 (514)
    let currentCategory = '全部';
    let debounceTimer;
    let specsData = [];

    function syncGroupTabUI(grp) {
        currentGroup = grp;
        if (groupTabs) {
            groupTabs.querySelectorAll('[data-spec-group]').forEach(btn => {
                btn.classList.toggle('active', btn.dataset.specGroup === grp);
            });
        }
        if (quickChips) {
            // Show stock category chips when in stock or all mode
            quickChips.style.display = (grp === 'mold') ? 'none' : 'flex';
        }
    }

    // 法寶實業-台製鋁扁條現貨規格表 (118項：NO / 寬度 / 厚度 mm；原舊表資料保留於 inventory_specs.json 但不呈現)
    const TW_FLAT_BAR_MATRIX = [
        [1,'12','3'],[2,'12.7','6.4'],[3,'12.7','9.5'],[4,'16','9.5'],[5,'19','6.4'],
        [6,'19.1','9.5'],[7,'19.1','12.7'],[8,'20','13'],[9,'25.4','6.4'],[10,'25.4','9.5'],
        [11,'25.4','12.7'],[12,'25.4','16'],[13,'25.4','19.05'],[14,'25.4','22.2'],[15,'32','6.4'],
        [16,'32','9.5'],[17,'32','12.7'],[18,'32','16'],[19,'32','19'],[20,'32','22.2'],
        [21,'32','25.4'],[22,'38','6.4'],[23,'38','9.5'],[24,'38','12.7'],[25,'38','16'],
        [26,'38','19'],[27,'38','22.2'],[28,'38','25.4'],[29,'38.1','32'],[30,'44.5','6.4'],
        [31,'44.5','9.5'],[32,'44.5','12.7'],[33,'44.5','16'],[34,'44.5','19'],[35,'44.5','22.2'],
        [36,'44.5','25.4'],[37,'44.5','31.8'],[38,'44.5','38'],[39,'50.8','6.4'],[40,'50.8','9.5'],
        [41,'50.8','12.7'],[42,'50.8','16'],[43,'50.8','19.1'],[44,'50.8','22.2'],[45,'50.8','25.4'],
        [46,'50.8','32'],[47,'50.8','38.1'],[48,'50.8','44.5'],[49,'51','29'],[50,'53','22.2'],
        [51,'54','38'],[52,'57','12.7'],[53,'57.1','16'],[54,'57','38.1'],[55,'63.5','6.4'],
        [56,'63.5','9.5'],[57,'63.5','12.7'],[58,'63.5','16'],[59,'63.5','19'],[60,'63.5','22.2'],
        [61,'63.5','25.4'],[62,'63.5','32'],[63,'63.5','38'],[64,'63.5','50.8'],[65,'76.2','6.4'],
        [66,'76.2','9.5'],[67,'76.2','12.7'],[68,'76.2','16'],[69,'76.2','19'],[70,'76.2','22.2'],
        [71,'76.2','25.4'],[72,'76.2','32'],[73,'76.2','35.1'],[74,'76.2','38.1'],[75,'76.2','44.5'],
        [76,'76.2','50.8'],[77,'89','6.4'],[78,'89','9.5'],[79,'89','12.7'],[80,'89','16'],
        [81,'89','19'],[82,'89','22.2'],[83,'89','25.4'],[84,'89','32'],[85,'89','38.1'],
        [86,'89','50.8'],[87,'101.6','6.4'],[88,'101.6','9.5'],[89,'101.6','12.7'],[90,'101.6','16'],
        [91,'101.6','19'],[92,'101.6','25.4'],[93,'101.6','32'],[94,'101.6','38.1'],[95,'101.6','50.8'],
        [96,'101.6','76.2'],[97,'127','6.4'],[98,'127','9.5'],[99,'127','12.7'],[100,'127','15.9'],
        [101,'127','19.05'],[102,'127','22.2'],[103,'127','25.4'],[104,'127','31.8'],[105,'127','38.1'],
        [106,'127','44.5'],[107,'127','50.8'],[108,'152.4','6.4'],[109,'152.4','9.5'],[110,'152.4','12.7'],
        [111,'152.4','15.9'],[112,'152.4','19.05'],[113,'152.4','25.4'],[114,'152.4','32'],[115,'152.4','38.1'],
        [116,'152.4','50.8'],[117,'200','23'],[118,'203','18']
    ];

    // 法寶實業-台製鋁扁條現貨規格表動態狀態
    let fbViewMode = 'table6';   // 'table6' | 'matrix2d'
    let fbWidthFilter = 'all';   // 'all' | width group key
    let fbSelectedNo = null;     // currently selected NO for cross-section & cut calculator
    let fbCutLen = 1000;
    let fbCutQty = 1;

    const FB_WIDTH_PILLS = [
        { key: 'all', label: '全部 (118)' },
        { key: '12-20', label: '12~20', match: w => w <= 20 },
        { key: '25.4', label: '25.4 (1")', match: w => w === 25.4 },
        { key: '32', label: '32 (1.25")', match: w => w === 32 },
        { key: '38', label: '38 (1.5")', match: w => w === 38 || w === 38.1 },
        { key: '44.5', label: '44.5 (1.75")', match: w => w === 44.5 },
        { key: '50.8', label: '50.8 (2")', match: w => w === 50.8 },
        { key: '51-57.1', label: '51~57.1', match: w => w >= 51 && w <= 57.1 },
        { key: '63.5', label: '63.5 (2.5")', match: w => w === 63.5 },
        { key: '76.2', label: '76.2 (3")', match: w => w === 76.2 },
        { key: '89', label: '89 (3.5")', match: w => w === 89 },
        { key: '101.6', label: '101.6 (4")', match: w => w === 101.6 },
        { key: '127', label: '127 (5")', match: w => w === 127 },
        { key: '152.4', label: '152.4 (6")', match: w => w === 152.4 },
        { key: '200+', label: '200+', match: w => w >= 200 }
    ];

    function parseFlatBarQuery(rawQ) {
        const q = (rawQ || '').trim().toLowerCase();
        if (!q) return { mode: 'none', nums: [] };
        // Inch query like 2" or 2吋 or 1.5"
        const inchM = q.match(/^(\d+(?:\.\d+)?)\s*(?:"|''|吋|inch)$/);
        if (inchM) {
            const mm = parseFloat(inchM[1]) * 25.4;
            return { mode: 'inch', targetW: mm, nums: [mm] };
        }
        // Pair query like 50*12, 50x12, 50×12, 50 12
        const pairM = q.match(/^(\d+(?:\.\d+)?)\s*[x×*\s,\/]\s*(\d+(?:\.\d+)?)$/);
        if (pairM) {
            const a = parseFloat(pairM[1]), b = parseFloat(pairM[2]);
            return { mode: 'pair', targetW: Math.max(a, b), targetT: Math.min(a, b), nums: [a, b] };
        }
        return { mode: 'text', text: q, nums: [] };
    }

    function renderTwFlatBarDrawer(curLang) {
        if (!fbSelectedNo) return '';
        const found = TW_FLAT_BAR_MATRIX.find(x => x[0] === fbSelectedNo);
        if (!found) return '';
        const [no, wStr, tStr] = found;
        const w = parseFloat(wStr), t = parseFloat(tStr);
        const len = Math.max(10, parseFloat(fbCutLen) || 1000);
        const qty = Math.max(1, parseInt(fbCutQty, 10) || 1);
        const kerfMm = 5;
        const practicalDensity = 2.80;
        const pcWt = (w * t * (len + kerfMm) * practicalDensity) / 1000000;
        const totalWt = pcWt * qty;

        // True-to-scale SVG cross-section (max box 140x76)
        const maxBoxW = 140, maxBoxH = 74;
        const scale = Math.min(maxBoxW / w, maxBoxH / t);
        const rectW = Math.max(18, Math.round(w * scale));
        const rectH = Math.max(8, Math.round(t * scale));
        const rx = Math.round((168 - rectW) / 2);
        const ry = Math.round((96 - rectH) / 2);

        const specName = `台製鋁扁條現貨 #${no}（寬 ${wStr} × 厚 ${tStr} × 長 ${len} mm × ${qty} 支，約 ${totalWt.toFixed(2)} kg）`;
        const safeSpec = specName.replace(/'/g, "\\'");
        const lineMsg = encodeURIComponent(`您好，我想詢價法寶台製鋁扁條現貨：\n規格：#${no} 寬 ${wStr} × 厚 ${tStr} mm\n需求長度：${len} mm\n需求數量：${qty} 支（預估總重約 ${totalWt.toFixed(2)} kg）\n請協助報價與確認交期，謝謝！`);

        return `
        <div id="fbQuickDrawer" style="margin:12px 0 14px;padding:16px 18px;border-radius:12px;background:linear-gradient(135deg,#f0f7ff 0%,#ffffff 65%,#fef9f0 100%);border:2px solid #155398;box-shadow:0 8px 24px rgba(21,83,152,0.12);display:flex;flex-wrap:wrap;align-items:center;gap:18px;position:relative;">
            <button type="button" onclick="window._fbCloseDrawer()" title="關閉" style="position:absolute;top:10px;right:12px;border:none;background:#e2e8f0;color:#334155;width:26px;height:26px;border-radius:50%;cursor:pointer;font-weight:800;line-height:1;">✕</button>
            <div style="flex:0 0 184px;text-align:center;background:#fff;border:1px solid #cbd5e1;border-radius:10px;padding:8px;">
                <svg viewBox="0 0 168 114" width="168" height="114" style="display:block;margin:0 auto;">
                    <defs>
                        <linearGradient id="fbAlGrad" x1="0%" y1="0%" x2="100%" y2="100%">
                            <stop offset="0%" stop-color="#e2e8f0"/>
                            <stop offset="50%" stop-color="#cbd5e1"/>
                            <stop offset="100%" stop-color="#94a3b8"/>
                        </linearGradient>
                    </defs>
                    <rect x="${rx}" y="${ry}" width="${rectW}" height="${rectH}" rx="2" fill="url(#fbAlGrad)" stroke="#155398" stroke-width="2"/>
                    <text x="84" y="${ry - 5}" text-anchor="middle" font-size="11" font-weight="700" fill="#155398">寬 ${wStr} mm</text>
                    <text x="84" y="${ry + rectH + 14}" text-anchor="middle" font-size="10.5" font-weight="700" fill="#b8332a">厚 ${tStr} mm（比例斷面）</text>
                </svg>
            </div>
            <div style="flex:1;min-width:250px;">
                <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin-bottom:8px;">
                    <span style="background:#155398;color:#fff;padding:3px 10px;border-radius:6px;font-weight:800;font-size:0.85rem;">NO.${no}</span>
                    <strong style="font-size:1.12rem;color:#0f172a;">台製鋁扁條 · 寬 ${wStr} × 厚 ${tStr} mm</strong>
                </div>
                <div style="display:flex;flex-wrap:wrap;gap:10px;align-items:center;margin-bottom:10px;">
                    <label style="font-size:0.84rem;font-weight:700;color:#334155;display:inline-flex;align-items:center;gap:6px;">
                        需求長度(mm)
                        <input type="number" min="10" max="6000" step="10" value="${len}" oninput="window._fbUpdateCalc(this.value, null)" style="width:86px;padding:5px 8px;border:1px solid #94a3b8;border-radius:6px;font-weight:700;text-align:center;">
                    </label>
                    <div style="display:inline-flex;gap:4px;flex-wrap:wrap;">
                        ${[300, 500, 1000, 2000, 3000].map(preset => `<button type="button" onclick="window._fbUpdateCalc(${preset}, null)" style="padding:3px 8px;border-radius:6px;border:1px solid ${len === preset ? '#155398' : '#cbd5e1'};background:${len === preset ? '#155398' : '#fff'};color:${len === preset ? '#fff' : '#475569'};font-size:0.75rem;font-weight:700;cursor:pointer;">${preset}</button>`).join('')}
                    </div>
                    <label style="font-size:0.84rem;font-weight:700;color:#334155;display:inline-flex;align-items:center;gap:6px;">
                        支數
                        <input type="number" min="1" max="9999" value="${qty}" oninput="window._fbUpdateCalc(null, this.value)" style="width:66px;padding:5px 8px;border:1px solid #94a3b8;border-radius:6px;font-weight:700;text-align:center;">
                    </label>
                </div>
                <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:10px;padding-top:8px;border-top:1px dashed #cbd5e1;">
                    <div style="font-size:0.88rem;color:#334155;">
                        單支預估重：<strong style="color:#155398;">${pcWt.toFixed(2)} kg</strong>
                        <span style="margin:0 8px;color:#cbd5e1;">|</span>
                        總預估重：<strong style="color:#b8332a;font-size:1.05rem;">${totalWt.toFixed(2)} kg</strong>
                        <div style="font-size:0.74rem;color:#64748b;margin-top:3px;">※ 已含裁切鋸路 +${kerfMm}mm（計重長度 ${len + kerfMm}mm）與實務比重 ${practicalDensity.toFixed(2)} 估算，實際重量與價格以正式報價／過磅為準。</div>
                    </div>
                    <div style="display:flex;gap:8px;flex-wrap:wrap;">
                        <button type="button" onclick="addSpecToQuote('${safeSpec}', this)" style="padding:8px 16px;border-radius:8px;border:none;background:#b8332a;color:#fff;font-weight:800;font-size:0.86rem;cursor:pointer;">🛒 加入詢價單</button>
                        <a href="https://line.me/R/oaMessage/@884klius/?${lineMsg}" target="_blank" rel="noopener" style="padding:8px 14px;border-radius:8px;border:none;background:#06c755;color:#fff;font-weight:800;font-size:0.86rem;text-decoration:none;display:inline-flex;align-items:center;gap:4px;">💬 LINE 直接詢價</a>
                    </div>
                </div>
            </div>
        </div>`;
    }

    function renderTwFlatBarMatrix(wrapEl, q, curLang) {
        const isEn = curLang === 'en';
        const isJa = curLang === 'ja';
        const isKo = curLang === 'ko';
        const title = isEn ? 'FAPO Taiwan-Made Aluminum Flat Bar Stock Specification Table'
            : isJa ? '法宝実業・台湾製アルミ平角棒 常備在庫規格表'
            : isKo ? 'FAPO 대만산 알루미늄 평각봉 상시 재고 규격표'
            : '法寶實業-台製鋁扁條現貨規格表';
        const hW = isEn ? 'Width' : isJa ? '幅' : isKo ? '폭' : '寬度';
        const hT = isEn ? 'Thick' : isJa ? '厚さ' : isKo ? '두께' : '厚度';
        const hint = isEn ? 'Unit: mm · Click any spec for proportional cross-section, cut weight & instant RFQ'
            : isJa ? '単位：mm・規格クリックで断面図・定尺重量計算・見積り追加'
            : isKo ? '단위: mm · 규격 클릭 시 단면도·중량 계산 및 즉시 견적'
            : '單位：mm ・ 點擊任一規格即展開「等比例斷面圖 ＋ 定尺重量快算 ＋ 一鍵詢價」';
        const viewImgLbl = isEn ? '🔍 Original Chart' : isJa ? '🔍 原表画像' : isKo ? '🔍 원본 표' : '🔍 檢視原圖表';

        // Bind global helpers for inline interactive controls
        window._fbSetView = (mode) => { fbViewMode = mode; renderTwFlatBarMatrix(wrapEl, searchInput ? searchInput.value.trim().toLowerCase() : '', curLang); };
        window._fbSetWidth = (key) => { fbWidthFilter = key; renderTwFlatBarMatrix(wrapEl, searchInput ? searchInput.value.trim().toLowerCase() : '', curLang); };
        window._fbSelectNo = (no) => {
            fbSelectedNo = (fbSelectedNo === no) ? null : no;
            renderTwFlatBarMatrix(wrapEl, searchInput ? searchInput.value.trim().toLowerCase() : '', curLang);
            const dr = document.getElementById('fbQuickDrawer');
            if (dr) dr.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        };
        window._fbCloseDrawer = () => { fbSelectedNo = null; renderTwFlatBarMatrix(wrapEl, searchInput ? searchInput.value.trim().toLowerCase() : '', curLang); };
        window._fbUpdateCalc = (newLen, newQty) => {
            if (newLen !== null && newLen !== '') fbCutLen = Math.max(10, parseFloat(newLen) || 1000);
            if (newQty !== null && newQty !== '') fbCutQty = Math.max(1, parseInt(newQty, 10) || 1);
            const dr = document.getElementById('fbQuickDrawer');
            if (dr) {
                const tmp = document.createElement('div');
                tmp.innerHTML = renderTwFlatBarDrawer(curLang);
                if (tmp.firstElementChild) dr.replaceWith(tmp.firstElementChild);
            }
        };

        const parsed = parseFlatBarQuery(q);
        const activePill = FB_WIDTH_PILLS.find(p => p.key === fbWidthFilter) || FB_WIDTH_PILLS[0];

        // Compute exact / text matches & nearest suggestions
        const exactMatchNos = new Set();
        const widthMatchNos = new Set();
        let nearestBanner = '';

        TW_FLAT_BAR_MATRIX.forEach(([no, wStr, tStr]) => {
            const w = parseFloat(wStr), t = parseFloat(tStr);
            const passWidth = !activePill.match || activePill.match(w);
            if (passWidth) widthMatchNos.add(no);

            if (parsed.mode === 'none') {
                if (passWidth) exactMatchNos.add(no);
            } else if (parsed.mode === 'inch') {
                if (Math.abs(w - parsed.targetW) <= 1.2) exactMatchNos.add(no);
            } else if (parsed.mode === 'pair') {
                if (Math.abs(w - parsed.targetW) <= 0.6 && Math.abs(t - parsed.targetT) <= 0.6) exactMatchNos.add(no);
            } else {
                if (`#${no} ${no} ${wStr} ${tStr} ${wStr}x${tStr} ${wStr}*${tStr}`.toLowerCase().includes(parsed.text)) exactMatchNos.add(no);
            }
        });

        // Smart Nearest-Stock Recommendations when searching pair/inch or when 0 exact matches
        if (parsed.mode === 'pair' || parsed.mode === 'inch') {
            const scored = TW_FLAT_BAR_MATRIX.map(([no, wStr, tStr]) => {
                const w = parseFloat(wStr), t = parseFloat(tStr);
                const dist = parsed.mode === 'pair'
                    ? Math.abs(w - parsed.targetW) * 1.2 + Math.abs(t - parsed.targetT) * 1.8
                    : Math.abs(w - parsed.targetW);
                return { no, wStr, tStr, dist };
            }).sort((a, b) => a.dist - b.dist).slice(0, 4);

            if (scored.length > 0 && scored[0].dist <= 12) {
                nearestBanner = `
                <div style="margin:10px 0;padding:10px 14px;border-radius:10px;background:#fffbeb;border:1px solid #f59e0b;display:flex;align-items:center;flex-wrap:wrap;gap:8px;">
                    <span style="font-size:0.84rem;font-weight:800;color:#b45309;">✨ 最接近現貨推薦：</span>
                    ${scored.map(s => `<button type="button" onclick="window._fbSelectNo(${s.no})" style="padding:5px 11px;border-radius:8px;border:1px solid #d97706;background:${fbSelectedNo === s.no ? '#155398' : '#fff'};color:${fbSelectedNo === s.no ? '#fff' : '#92400e'};font-size:0.82rem;font-weight:700;cursor:pointer;">#${s.no} 寬 ${s.wStr} × 厚 ${s.tStr} mm</button>`).join('')}
                </div>`;
            }
        }

        // Width quick filter pills HTML
        const pillsHtml = `
            <div style="display:flex;flex-wrap:wrap;gap:6px;margin:10px 0 12px;padding:10px 12px;background:#f8fafc;border-radius:10px;border:1px solid #e2e8f0;align-items:center;">
                <span style="font-size:0.78rem;font-weight:800;color:#475569;margin-right:2px;">📏 寬度快篩(mm/吋)：</span>
                ${FB_WIDTH_PILLS.map(p => {
                    const active = fbWidthFilter === p.key;
                    return `<button type="button" onclick="window._fbSetWidth('${p.key}')" style="padding:4px 10px;border-radius:16px;font-size:0.78rem;font-weight:700;border:1px solid ${active ? '#155398' : '#cbd5e1'};background:${active ? '#155398' : '#fff'};color:${active ? '#fff' : '#334155'};cursor:pointer;transition:all 0.15s;">${p.label}</button>`;
                }).join('')}
            </div>`;

        // If a specific width pill is active, show a super clean large-card strip for 1-thumb mobile picking!
        let quickCardsHtml = '';
        if (fbWidthFilter !== 'all') {
            const matchedItems = TW_FLAT_BAR_MATRIX.filter(([no]) => widthMatchNos.has(no));
            quickCardsHtml = `
            <div style="margin-bottom:12px;padding:12px;border-radius:10px;background:#f0f9ff;border:1px solid #bae6fd;">
                <div style="font-size:0.82rem;font-weight:800;color:#0369a1;margin-bottom:8px;">🎯 寬度 ${activePill.label} 現貨清單（共 ${matchedItems.length} 種厚度，點擊展開斷面與重量試算）：</div>
                <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(138px,1fr));gap:8px;">
                    ${matchedItems.map(([no, wStr, tStr]) => {
                        const sel = fbSelectedNo === no;
                        return `<button type="button" onclick="window._fbSelectNo(${no})" style="padding:9px 8px;border-radius:8px;border:2px solid ${sel ? '#b8332a' : '#155398'};background:${sel ? '#155398' : '#fff'};color:${sel ? '#fff' : '#0f172a'};cursor:pointer;text-align:center;transition:transform 0.12s;">
                            <div style="font-size:0.74rem;font-weight:800;color:${sel ? '#fde047' : '#155398'};">NO.${no}</div>
                            <div style="font-size:0.92rem;font-weight:800;margin-top:2px;">${wStr} × ${tStr}</div>
                        </button>`;
                    }).join('')}
                </div>
            </div>`;
        }

        const cartTextAll = (window.inquiryCart || []).map(ci => ci.name).join(' | ');
        const isFilterActive = (fbWidthFilter !== 'all') || (parsed.mode !== 'none');

        // Build main view HTML (View A: 6-column classic table, View B: 2D Width × Thickness Matrix)
        let mainViewHtml = '';
        if (fbViewMode === 'table6') {
            const cols = 6, rowsPerCol = 20;
            let headCells = '';
            for (let c = 0; c < cols; c++) {
                headCells += `<th style="background:#155398;color:#fff;padding:7px 4px;border:1px solid #1e3a5f;text-align:center;font-size:0.84rem;font-weight:700;white-space:nowrap;">NO</th>` +
                    `<th style="background:#155398;color:#fff;padding:7px 4px;border:1px solid #1e3a5f;text-align:center;font-size:0.84rem;font-weight:700;white-space:nowrap;">${hW}</th>` +
                    `<th style="background:#155398;color:#fff;padding:7px 4px;border:1px solid #1e3a5f;text-align:center;font-size:0.84rem;font-weight:700;white-space:nowrap;">${hT}</th>`;
            }
            let bodyRows = '';
            for (let r = 0; r < rowsPerCol; r++) {
                bodyRows += '<tr>';
                for (let c = 0; c < cols; c++) {
                    const item = TW_FLAT_BAR_MATRIX[c * rowsPerCol + r];
                    if (!item) {
                        bodyRows += '<td style="border:1px solid #94a3b8;background:#f8fafc;"></td><td style="border:1px solid #94a3b8;background:#f8fafc;"></td><td style="border:1px solid #94a3b8;background:#f8fafc;"></td>';
                        continue;
                    }
                    const [no, wStr, tStr] = item;
                    const inCart = cartTextAll.includes(`#${no}（寬 ${wStr} × 厚 ${tStr}`);
                    const isSel = fbSelectedNo === no;
                    const isMatch = exactMatchNos.has(no);
                    const bg = isSel ? '#dbeafe' : (inCart ? '#dcfce7' : (isFilterActive && isMatch ? '#fef08a' : (r % 2 === 1 ? '#f8fafc' : '#ffffff')));
                    const opacity = (isFilterActive && !isMatch) ? '0.26' : '1';
                    const outline = isSel ? 'box-shadow:inset 0 2px 0 #155398, inset 0 -2px 0 #155398;' : '';
                    const cellCommon = `border:1px solid #64748b;padding:5px 4px;text-align:center;font-size:0.85rem;font-variant-numeric:tabular-nums;background:${bg};opacity:${opacity};${outline}cursor:pointer;transition:background 0.15s;white-space:nowrap;`;
                    const clickAttr = `onclick="window._fbSelectNo(${no})" title="點擊查看斷面與試算：#${no} 寬 ${wStr} × 厚 ${tStr} mm"`;
                    bodyRows += `<td style="${cellCommon}color:#155398;font-weight:700;" ${clickAttr}>${no}</td>` +
                        `<td style="${cellCommon}color:#1e293b;font-weight:600;" ${clickAttr}>${wStr}</td>` +
                        `<td style="${cellCommon}color:#1e293b;font-weight:600;" ${clickAttr}>${tStr}</td>`;
                }
                bodyRows += '</tr>';
            }
            mainViewHtml = `
                <div style="overflow-x:auto;-webkit-overflow-scrolling:touch;">
                    <table style="width:100%;min-width:860px;border-collapse:collapse;border:2px solid #1e3a5f;">
                        <thead><tr>${headCells}</tr></thead>
                        <tbody>${bodyRows}</tbody>
                    </table>
                </div>`;
        } else {
            // View B: 2D Width × Thickness Cross-Matrix
            const uniqueW = Array.from(new Set(TW_FLAT_BAR_MATRIX.map(x => x[1]))).sort((a, b) => parseFloat(a) - parseFloat(b));
            const uniqueT = Array.from(new Set(TW_FLAT_BAR_MATRIX.map(x => x[2]))).sort((a, b) => parseFloat(a) - parseFloat(b));
            const lookup = new Map();
            TW_FLAT_BAR_MATRIX.forEach(([no, wStr, tStr]) => lookup.set(`${wStr}|${tStr}`, no));

            const filteredW = fbWidthFilter === 'all' ? uniqueW : uniqueW.filter(wStr => !activePill.match || activePill.match(parseFloat(wStr)));
            const mHead = `<th style="position:sticky;left:0;z-index:2;background:#0f3a6d;color:#fff;padding:7px 8px;border:1px solid #1e3a5f;font-size:0.78rem;white-space:nowrap;">${hW} \\ ${hT}</th>` +
                uniqueT.map(tStr => `<th style="background:#155398;color:#fff;padding:6px 4px;border:1px solid #1e3a5f;text-align:center;font-size:0.76rem;white-space:nowrap;">${tStr}</th>`).join('');

            const mRows = filteredW.map((wStr, ri) => {
                const cells = uniqueT.map(tStr => {
                    const no = lookup.get(`${wStr}|${tStr}`);
                    if (!no) return `<td style="border:1px solid #e2e8f0;background:${ri % 2 === 1 ? '#f8fafc' : '#fff'};text-align:center;color:#e2e8f0;font-size:0.72rem;">·</td>`;
                    const isSel = fbSelectedNo === no;
                    const isMatch = exactMatchNos.has(no);
                    const inCart = cartTextAll.includes(`#${no}（寬 ${wStr} × 厚 ${tStr}`);
                    const bg = isSel ? '#b8332a' : (inCart ? '#15803d' : (parsed.mode !== 'none' && isMatch ? '#d97706' : '#155398'));
                    const opacity = (parsed.mode !== 'none' && !isMatch) ? '0.25' : '1';
                    return `<td style="border:1px solid #cbd5e1;padding:3px 2px;text-align:center;background:#eff6ff;opacity:${opacity};">
                        <button type="button" onclick="window._fbSelectNo(${no})" title="#${no} 寬 ${wStr} × 厚 ${tStr} mm" style="width:100%;min-width:34px;padding:3px 2px;border:none;border-radius:4px;background:${bg};color:#fff;font-size:0.74rem;font-weight:800;cursor:pointer;">#${no}</button>
                    </td>`;
                }).join('');
                return `<tr><td style="position:sticky;left:0;z-index:1;background:#f1f5f9;color:#0f172a;font-weight:800;padding:5px 8px;border:1px solid #94a3b8;text-align:center;font-size:0.8rem;white-space:nowrap;">${wStr}</td>${cells}</tr>`;
            }).join('');

            mainViewHtml = `
                <div style="overflow-x:auto;-webkit-overflow-scrolling:touch;">
                    <table style="width:100%;min-width:960px;border-collapse:collapse;border:2px solid #1e3a5f;">
                        <thead><tr>${mHead}</tr></thead>
                        <tbody>${mRows}</tbody>
                    </table>
                </div>`;
        }

        wrapEl.innerHTML = `
            <div style="background:#fff;border:1px solid #cbd5e1;border-radius:14px;padding:18px 16px 16px;box-shadow:0 4px 16px rgba(15,23,42,0.06);">
                <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;margin-bottom:8px;">
                    <div style="display:flex;gap:6px;flex-wrap:wrap;">
                        <button type="button" onclick="window._fbSetView('table6')" style="padding:7px 13px;border-radius:8px;border:1px solid #155398;background:${fbViewMode === 'table6' ? '#155398' : '#fff'};color:${fbViewMode === 'table6' ? '#fff' : '#155398'};font-size:0.82rem;font-weight:700;cursor:pointer;">📋 經典 6 欄總表</button>
                        <button type="button" onclick="window._fbSetView('matrix2d')" style="padding:7px 13px;border-radius:8px;border:1px solid #155398;background:${fbViewMode === 'matrix2d' ? '#155398' : '#fff'};color:${fbViewMode === 'matrix2d' ? '#fff' : '#155398'};font-size:0.82rem;font-weight:700;cursor:pointer;">🔲 寬度×厚度 矩陣圖</button>
                    </div>
                    <div style="flex:1;min-width:240px;text-align:center;">
                        <h3 style="margin:0;font-size:1.42rem;font-weight:900;color:#0f172a;letter-spacing:0.06em;font-family:'Noto Serif TC','DFKai-SB','Microsoft JhengHei',serif;">${title}</h3>
                        <div style="font-size:0.8rem;color:#64748b;margin-top:3px;">${hint}</div>
                    </div>
                    <button type="button" onclick="openImageLightbox('/static/images/fapo_tw_flat_bar_specs.jpg', '法寶實業-台製鋁扁條現貨規格表')" style="padding:7px 13px;border-radius:8px;border:1px solid #155398;background:#eff6ff;color:#155398;font-size:0.82rem;font-weight:700;cursor:pointer;white-space:nowrap;">${viewImgLbl}</button>
                </div>
                ${pillsHtml}
                ${nearestBanner}
                ${renderTwFlatBarDrawer(curLang)}
                ${quickCardsHtml}
                ${mainViewHtml}
            </div>`;
    }

    // =========================================================================
    // 法寶實業有限公司台中廠 鋁合金板常備現貨總表（8大系列 / 184項厚度動態檢索與裁切試算）
    // =========================================================================
    const PLATE_MASTER_SERIES = [
        {
            key: '5052', name: '5052', shortName: '5052', density: 2.68,
            cols: [['0.6','0.8','1.0','1.2','1.5','1.6','2.0','2.3','2.5','3.0','3.2','4.0','5.0','6.0']]
        },
        {
            key: '5083', name: '5083', shortName: '5083', density: 2.66,
            cols: [
                ['6','6.35','8','10','12','13','15','16','20','23','26','30','32','35','38','41'],
                ['45','51','55','61','66','70','71','76.2','80','85','86','91','96','100','101','110']
            ]
        },
        {
            key: '6061-OT6', name: '6061-O材 / 6061-T6', shortName: '6061-O/T6', density: 2.70,
            subSections: [
                { label: '6061-O材', items: ['1.6','2.0','3.0'] },
                { label: '6061-T6', items: ['1','1.2','1.6','2.0','2.5','3.0','3.2','3.5','4.0','4.5','5.0'] }
            ]
        },
        {
            key: '6061-T651', name: '6061-T651', shortName: '6061-T651', density: 2.70,
            cols: [
                ['6','6.35','8','10','12','13','15','16','18','20','23','26','28','30','32','35','38','40'],
                ['41','45','49','50','51','55','60','61','65','70','71','75','76','81','85','90','95','96'],
                ['101','105','110','111','115','120','125','127','130','131','135','140','152.4','165','180','203','255']
            ]
        },
        {
            key: '7075-OT6', name: '7075-O材 / 7075-T6', shortName: '7075-O/T6', density: 2.81,
            subSections: [
                { label: '7075-O材', items: ['2.0','3.0','3.5','4.0','6.0'] },
                { label: '7075-T6', items: ['2.5','3.0','4.0','4.75','5.05'] }
            ]
        },
        {
            key: '7075-T651', name: '7075-T651', shortName: '7075-T651', density: 2.81,
            cols: [
                ['4','5','6','6.35','8','10','12','13','16','20','23','26','30','32','35','38','41','45','51'],
                ['55','56','61','65','70','71','76','81','85','88.9','92','95','100','110','120','130','140','152']
            ]
        },
        {
            key: 'F61', name: 'F61精平板 6061-T6 韓國貼膜板', shortName: 'F61 韓國貼膜板', density: 2.70,
            cols: [['4','5','6','8','10','12','13','15','16','18','20','25','30']]
        },
        {
            key: 'J52', name: 'J52 5052-H112 UACJ-日本貼膜板', shortName: 'J52 日本貼膜板', density: 2.68,
            cols: [['4','5','6','8','10','12','15','16','18','20','25','30']]
        }
    ];

    const PLATE_RANGE_PILLS = [
        { key: 'all', label: '全部厚度 (184)' },
        { key: 'thin', label: '薄板 ≤ 3.2mm', match: t => t <= 3.2 },
        { key: 'mid', label: '中板 4~15mm', match: t => t >= 4 && t <= 15 },
        { key: 'thick', label: '厚板 16~45mm', match: t => t >= 16 && t <= 45 },
        { key: 'heavy', label: '超厚板 50~100mm', match: t => t >= 50 && t <= 100 },
        { key: 'block', label: '特厚塊材 101~255mm', match: t => t >= 101 }
    ];

    let plViewMode = 'master';    // 'master' | 'cards'
    let plRangeFilter = 'all';
    let plSelected = null;        // { alloyLabel, thickStr, density }
    let plCutW = 500;
    let plCutL = 500;
    let plCutQty = 1;

    function getAllPlateMasterFlatList() {
        const list = [];
        PLATE_MASTER_SERIES.forEach(s => {
            if (s.subSections) {
                s.subSections.forEach(sub => {
                    sub.items.forEach(tStr => list.push({ seriesKey: s.key, alloyLabel: sub.label, thickStr: tStr, thick: parseFloat(tStr), density: s.density }));
                });
            } else {
                s.cols.forEach(col => {
                    col.forEach(tStr => list.push({ seriesKey: s.key, alloyLabel: s.name, thickStr: tStr, thick: parseFloat(tStr), density: s.density }));
                });
            }
        });
        return list;
    }

    function renderPlateQuickDrawer() {
        if (!plSelected) return '';
        const { alloyLabel, thickStr, density } = plSelected;
        const t = parseFloat(thickStr);
        const w = Math.max(10, parseFloat(plCutW) || 500);
        const l = Math.max(10, parseFloat(plCutL) || 500);
        const qty = Math.max(1, parseInt(plCutQty, 10) || 1);
        const kerfMm = 5;
        const billW = w + kerfMm;
        const billL = l + kerfMm;
        const practicalDensity = +(density + 0.10).toFixed(2);
        const pcWt = (billW * billL * t * practicalDensity) / 1000000;
        const totalWt = pcWt * qty;

        // Visual thickness indicator (capped 8..44px)
        const visH = Math.max(8, Math.min(44, Math.round(6 + Math.sqrt(t) * 2.5)));
        const specName = `鋁板現貨 ${alloyLabel}（厚 ${thickStr} × 寬 ${w} × 長 ${l} mm × ${qty} 片，約 ${totalWt.toFixed(2)} kg）`;
        const safeSpec = specName.replace(/'/g, "\\'");
        const lineMsg = encodeURIComponent(`您好，我想詢價法寶鋁合金板常備現貨：\n材質：${alloyLabel}\n厚度：${thickStr} mm\n需求裁切尺寸：寬 ${w} × 長 ${l} mm\n需求數量：${qty} 片（預估總重約 ${totalWt.toFixed(2)} kg）\n請協助報價與確認交期，謝謝！`);

        return `
        <div id="plQuickDrawer" style="margin:12px 0 14px;padding:16px 18px;border-radius:12px;background:linear-gradient(135deg,#eef4fc 0%,#ffffff 65%,#fef9f0 100%);border:2px solid #2b548a;box-shadow:0 8px 24px rgba(43,84,138,0.13);display:flex;flex-wrap:wrap;align-items:center;gap:18px;position:relative;">
            <button type="button" onclick="window._plCloseDrawer()" title="關閉" style="position:absolute;top:10px;right:12px;border:none;background:#e2e8f0;color:#334155;width:26px;height:26px;border-radius:50%;cursor:pointer;font-weight:800;line-height:1;">✕</button>
            <div style="flex:0 0 176px;text-align:center;background:#fff;border:1px solid #cbd5e1;border-radius:10px;padding:10px 8px;">
                <svg viewBox="0 0 160 104" width="160" height="104" style="display:block;margin:0 auto;">
                    <defs>
                        <linearGradient id="plTopGrad" x1="0%" y1="0%" x2="100%" y2="0%">
                            <stop offset="0%" stop-color="#f1f5f9"/>
                            <stop offset="100%" stop-color="#cbd5e1"/>
                        </linearGradient>
                    </defs>
                    <polygon points="28,24 142,24 126,44 12,44" fill="url(#plTopGrad)" stroke="#2b548a" stroke-width="1.6"/>
                    <rect x="12" y="44" width="114" height="${visH}" fill="#94a3b8" stroke="#2b548a" stroke-width="1.6"/>
                    <polygon points="126,44 142,24 142,${24 + visH} 126,${44 + visH}" fill="#64748b" stroke="#2b548a" stroke-width="1.6"/>
                    <text x="80" y="98" text-anchor="middle" font-size="10.5" font-weight="800" fill="#b8332a">板厚 ${thickStr} mm（實務比重 ${practicalDensity.toFixed(2)}）</text>
                </svg>
            </div>
            <div style="flex:1;min-width:260px;">
                <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin-bottom:8px;">
                    <span style="background:#2b548a;color:#fff;padding:3px 10px;border-radius:6px;font-weight:800;font-size:0.84rem;">${alloyLabel}</span>
                    <strong style="font-size:1.1rem;color:#0f172a;">常備現貨厚度：${thickStr} mm（支援 1 片起切）</strong>
                </div>
                <div style="display:flex;flex-wrap:wrap;gap:10px;align-items:center;margin-bottom:8px;">
                    <label style="font-size:0.84rem;font-weight:700;color:#334155;display:inline-flex;align-items:center;gap:5px;">
                        寬(mm)<input type="number" min="10" max="2500" step="10" value="${w}" oninput="window._plUpdateCalc(this.value,null,null)" style="width:78px;padding:5px 6px;border:1px solid #94a3b8;border-radius:6px;font-weight:700;text-align:center;">
                    </label>
                    <label style="font-size:0.84rem;font-weight:700;color:#334155;display:inline-flex;align-items:center;gap:5px;">
                        長(mm)<input type="number" min="10" max="4000" step="10" value="${l}" oninput="window._plUpdateCalc(null,this.value,null)" style="width:78px;padding:5px 6px;border:1px solid #94a3b8;border-radius:6px;font-weight:700;text-align:center;">
                    </label>
                    <label style="font-size:0.84rem;font-weight:700;color:#334155;display:inline-flex;align-items:center;gap:5px;">
                        片數<input type="number" min="1" max="9999" value="${qty}" oninput="window._plUpdateCalc(null,null,this.value)" style="width:62px;padding:5px 6px;border:1px solid #94a3b8;border-radius:6px;font-weight:700;text-align:center;">
                    </label>
                    <div style="display:inline-flex;gap:4px;flex-wrap:wrap;">
                        ${[[300,300,'300×300'],[500,500,'500×500'],[1000,1000,'1000×1000'],[1220,2440,"4'×8'全板"]].map(([pw,pl,lbl]) => `<button type="button" onclick="window._plUpdateCalc(${pw},${pl},null)" style="padding:3px 8px;border-radius:6px;border:1px solid ${w === pw && l === pl ? '#2b548a' : '#cbd5e1'};background:${w === pw && l === pl ? '#2b548a' : '#fff'};color:${w === pw && l === pl ? '#fff' : '#475569'};font-size:0.74rem;font-weight:700;cursor:pointer;">${lbl}</button>`).join('')}
                    </div>
                </div>
                <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:10px;padding-top:8px;border-top:1px dashed #cbd5e1;">
                    <div style="font-size:0.88rem;color:#334155;">
                        單片預估重：<strong style="color:#2b548a;">${pcWt.toFixed(2)} kg</strong>
                        <span style="margin:0 8px;color:#cbd5e1;">|</span>
                        總預估重：<strong style="color:#b8332a;font-size:1.05rem;">${totalWt.toFixed(2)} kg</strong>
                        <div style="font-size:0.74rem;color:#64748b;margin-top:3px;">※ 長寬兩邊各含裁切鋸路 +${kerfMm}mm（計重尺寸 ${billW}×${billL}mm）與實務比重 ${practicalDensity.toFixed(2)} 估算，實際以正式報價／過磅為準。</div>
                    </div>
                    <div style="display:flex;gap:8px;flex-wrap:wrap;">
                        <button type="button" onclick="addSpecToQuote('${safeSpec}', this)" style="padding:8px 16px;border-radius:8px;border:none;background:#b8332a;color:#fff;font-weight:800;font-size:0.86rem;cursor:pointer;">🛒 加入詢價單</button>
                        <a href="https://line.me/R/oaMessage/@884klius/?${lineMsg}" target="_blank" rel="noopener" style="padding:8px 14px;border-radius:8px;border:none;background:#06c755;color:#fff;font-weight:800;font-size:0.86rem;text-decoration:none;display:inline-flex;align-items:center;gap:4px;">💬 LINE 直接詢價</a>
                    </div>
                </div>
            </div>
        </div>`;
    }

    function renderPlateMasterMatrix(wrapEl, q, curLang) {
        window._plSetView = (mode) => { plViewMode = mode; renderPlateMasterMatrix(wrapEl, searchInput ? searchInput.value.trim().toLowerCase() : '', curLang); };
        window._plSetRange = (key) => { plRangeFilter = key; renderPlateMasterMatrix(wrapEl, searchInput ? searchInput.value.trim().toLowerCase() : '', curLang); };
        window._plSelect = (alloyLabel, thickStr, density) => {
            if (plSelected && plSelected.alloyLabel === alloyLabel && plSelected.thickStr === thickStr) {
                plSelected = null;
            } else {
                plSelected = { alloyLabel, thickStr, density };
            }
            renderPlateMasterMatrix(wrapEl, searchInput ? searchInput.value.trim().toLowerCase() : '', curLang);
            const dr = document.getElementById('plQuickDrawer');
            if (dr) dr.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        };
        window._plCloseDrawer = () => { plSelected = null; renderPlateMasterMatrix(wrapEl, searchInput ? searchInput.value.trim().toLowerCase() : '', curLang); };
        window._plUpdateCalc = (nw, nl, nq) => {
            if (nw !== null && nw !== '') plCutW = Math.max(10, parseFloat(nw) || 500);
            if (nl !== null && nl !== '') plCutL = Math.max(10, parseFloat(nl) || 500);
            if (nq !== null && nq !== '') plCutQty = Math.max(1, parseInt(nq, 10) || 1);
            const dr = document.getElementById('plQuickDrawer');
            if (dr) {
                const tmp = document.createElement('div');
                tmp.innerHTML = renderPlateQuickDrawer();
                if (tmp.firstElementChild) dr.replaceWith(tmp.firstElementChild);
            }
        };

        const activeRange = PLATE_RANGE_PILLS.find(p => p.key === plRangeFilter) || PLATE_RANGE_PILLS[0];
        const allItems = getAllPlateMasterFlatList();
        const qNum = q && /^\d+(?:\.\d+)?$/.test(q) ? parseFloat(q) : null;
        const isFilterActive = (plRangeFilter !== 'all') || !!q;

        function itemMatches(alloyLabel, thickStr) {
            const t = parseFloat(thickStr);
            if (activeRange.match && !activeRange.match(t)) return false;
            if (!q) return true;
            if (qNum !== null) return Math.abs(t - qNum) < 0.001 || thickStr.includes(q);
            return `${alloyLabel} ${thickStr}mm ${thickStr}`.toLowerCase().includes(q);
        }

        // Nearest thickness recommendation when user types a numeric thickness
        let nearestBanner = '';
        if (qNum !== null) {
            const exactAny = allItems.some(it => Math.abs(it.thick - qNum) < 0.001);
            if (!exactAny) {
                const nearest = allItems.map(it => ({ ...it, dist: Math.abs(it.thick - qNum) }))
                    .sort((a, b) => a.dist - b.dist).slice(0, 5);
                if (nearest.length && nearest[0].dist <= 15) {
                    nearestBanner = `
                    <div style="margin:10px 0;padding:10px 14px;border-radius:10px;background:#fffbeb;border:1px solid #f59e0b;display:flex;align-items:center;flex-wrap:wrap;gap:8px;">
                        <span style="font-size:0.84rem;font-weight:800;color:#b45309;">✨ 找不到剛好 ${qNum}mm，最接近現貨推薦：</span>
                        ${nearest.map(n => `<button type="button" onclick="window._plSelect('${n.alloyLabel}','${n.thickStr}',${n.density})" style="padding:5px 11px;border-radius:8px;border:1px solid #d97706;background:#fff;color:#92400e;font-size:0.8rem;font-weight:700;cursor:pointer;">${n.alloyLabel} · ${n.thickStr}mm</button>`).join('')}
                    </div>`;
                }
            }
        }

        const pillsHtml = `
            <div style="display:flex;flex-wrap:wrap;gap:6px;margin:10px 0 12px;padding:10px 12px;background:#f8fafc;border-radius:10px;border:1px solid #e2e8f0;align-items:center;">
                <span style="font-size:0.78rem;font-weight:800;color:#475569;margin-right:2px;">📏 板厚快篩(mm)：</span>
                ${PLATE_RANGE_PILLS.map(p => {
                    const active = plRangeFilter === p.key;
                    return `<button type="button" onclick="window._plSetRange('${p.key}')" style="padding:4px 11px;border-radius:16px;font-size:0.78rem;font-weight:700;border:1px solid ${active ? '#2b548a' : '#cbd5e1'};background:${active ? '#2b548a' : '#fff'};color:${active ? '#fff' : '#334155'};cursor:pointer;">${p.label}</button>`;
                }).join('')}
            </div>`;

        let bodyViewHtml = '';
        if (plViewMode === 'master') {
            // Exact 12-column master layout matching the uploaded Taichung Plant chart
            const maxRows = 19;
            // Column slots for each of the 12 physical columns:
            // 0: 5052 | 1,2: 5083 | 3: 6061-O/T6 | 4,5,6: 6061-T651 | 7: 7075-O/T6 | 8,9: 7075-T651 | 10: F61 | 11: J52
            const c5052 = PLATE_MASTER_SERIES[0].cols[0];
            const c5083a = PLATE_MASTER_SERIES[1].cols[0], c5083b = PLATE_MASTER_SERIES[1].cols[1];
            const c6061OT = [
                { alloy: '6061-O材', v: '1.6' }, { alloy: '6061-O材', v: '2.0' }, { alloy: '6061-O材', v: '3.0' },
                { blank: true }, { subHead: '6061-T6' },
                ...['1','1.2','1.6','2.0','2.5','3.0','3.2','3.5','4.0','4.5','5.0'].map(v => ({ alloy: '6061-T6', v }))
            ];
            const c6061a = PLATE_MASTER_SERIES[3].cols[0], c6061b = PLATE_MASTER_SERIES[3].cols[1], c6061c = PLATE_MASTER_SERIES[3].cols[2];
            const c7075OT = [
                ...['2.0','3.0','3.5','4.0','6.0'].map(v => ({ alloy: '7075-O材', v })),
                { blank: true }, { blank: true }, { blank: true }, { blank: true },
                { subHead: '材質:7075-T6', blue: true }, { subHead: '厚度' },
                ...['2.5','3.0','4.0','4.75','5.05'].map(v => ({ alloy: '7075-T6', v }))
            ];
            const c7075a = PLATE_MASTER_SERIES[5].cols[0], c7075b = PLATE_MASTER_SERIES[5].cols[1];
            const cF61 = PLATE_MASTER_SERIES[6].cols[0];
            const cJ52 = PLATE_MASTER_SERIES[7].cols[0];

            function mkCell(alloy, val, density, r) {
                if (val === undefined || val === null) return `<td style="border:1px solid #94a3b8;background:#f8fafc;"></td>`;
                const isSel = plSelected && plSelected.alloyLabel === alloy && plSelected.thickStr === val;
                const matched = itemMatches(alloy, val);
                const bg = isSel ? '#2b548a' : (isFilterActive && matched ? '#fef08a' : (r % 2 === 1 ? '#f8fafc' : '#fff'));
                const col = isSel ? '#fff' : '#0f172a';
                const op = (isFilterActive && !matched) ? '0.24' : '1';
                return `<td onclick="window._plSelect('${alloy}','${val}',${density})" title="點擊試算：${alloy} 厚度 ${val} mm" style="border:1px solid #64748b;padding:5px 4px;text-align:center;font-size:0.85rem;font-weight:700;font-variant-numeric:tabular-nums;background:${bg};color:${col};opacity:${op};cursor:pointer;white-space:nowrap;">${val}</td>`;
            }
            function mkSpecial(obj, density, r) {
                if (!obj || obj.blank) return `<td style="border:1px solid #94a3b8;background:#f8fafc;"></td>`;
                if (obj.subHead) {
                    const bg = obj.blue ? '#5b82b8' : '#e2e8f0';
                    const col = obj.blue ? '#fff' : '#0f172a';
                    return `<td style="border:1px solid #475569;padding:4px 3px;text-align:center;font-size:0.78rem;font-weight:800;background:${bg};color:${col};white-space:nowrap;">${obj.subHead}</td>`;
                }
                return mkCell(obj.alloy, obj.v, density, r);
            }

            let rowsHtml = '';
            for (let r = 0; r < maxRows; r++) {
                rowsHtml += '<tr>';
                rowsHtml += mkCell('5052', c5052[r], 2.68, r);
                rowsHtml += mkCell('5083', c5083a[r], 2.66, r);
                rowsHtml += mkCell('5083', c5083b[r], 2.66, r);
                rowsHtml += mkSpecial(c6061OT[r], 2.70, r);
                rowsHtml += mkCell('6061-T651', c6061a[r], 2.70, r);
                rowsHtml += mkCell('6061-T651', c6061b[r], 2.70, r);
                rowsHtml += mkCell('6061-T651', c6061c[r], 2.70, r);
                rowsHtml += mkSpecial(c7075OT[r], 2.81, r);
                rowsHtml += mkCell('7075-T651', c7075a[r], 2.81, r);
                rowsHtml += mkCell('7075-T651', c7075b[r], 2.81, r);
                rowsHtml += mkCell('F61精平板 6061-T6 韓國貼膜板', cF61[r], 2.70, r);
                rowsHtml += mkCell('J52 5052-H112 UACJ-日本貼膜板', cJ52[r], 2.68, r);
                rowsHtml += '</tr>';
            }

            const thMain = 'background:#5b82b8;color:#fff;padding:8px 5px;border:1px solid #334155;text-align:center;font-size:0.84rem;font-weight:800;line-height:1.3;';
            const thSub = 'background:#e8eef6;color:#1e293b;padding:5px 4px;border:1px solid #475569;text-align:center;font-size:0.78rem;font-weight:700;';
            bodyViewHtml = `
                <div style="overflow-x:auto;-webkit-overflow-scrolling:touch;">
                    <table style="width:100%;min-width:940px;border-collapse:collapse;border:2px solid #334155;">
                        <thead>
                            <tr>
                                <th style="${thMain}">5052</th>
                                <th colspan="2" style="${thMain}">5083</th>
                                <th style="${thMain}">6061-O材</th>
                                <th colspan="3" style="${thMain}">6061-T651</th>
                                <th style="${thMain}">7075-O材</th>
                                <th colspan="2" style="${thMain}">7075-T651</th>
                                <th style="${thMain}">F61精平板<br>6061-T6<br>韓國貼膜板</th>
                                <th style="${thMain}">J52<br>5052-H112<br>UACJ-日本貼膜板</th>
                            </tr>
                            <tr>
                                ${Array(12).fill(`<th style="${thSub}">厚度</th>`).join('')}
                            </tr>
                        </thead>
                        <tbody>${rowsHtml}</tbody>
                    </table>
                </div>`;
        } else {
            // Card-grouped view (super friendly for mobile & range filtering)
            bodyViewHtml = `<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:12px;">` +
                PLATE_MASTER_SERIES.map(s => {
                    const entries = [];
                    if (s.subSections) {
                        s.subSections.forEach(sub => sub.items.forEach(tStr => {
                            if (itemMatches(sub.label, tStr)) entries.push({ alloy: sub.label, tStr });
                        }));
                    } else {
                        s.cols.forEach(col => col.forEach(tStr => {
                            if (itemMatches(s.name, tStr)) entries.push({ alloy: s.name, tStr });
                        }));
                    }
                    if (!entries.length) return '';
                    return `
                    <div style="border:1px solid #cbd5e1;border-radius:10px;overflow:hidden;background:#fff;">
                        <div style="background:#5b82b8;color:#fff;padding:8px 12px;font-weight:800;font-size:0.9rem;display:flex;justify-content:space-between;align-items:center;">
                            <span>${s.name}</span>
                            <span style="font-size:0.75rem;background:rgba(255,255,255,0.22);padding:2px 8px;border-radius:10px;">${entries.length} 種</span>
                        </div>
                        <div style="padding:10px;display:flex;flex-wrap:wrap;gap:6px;">
                            ${entries.map(e => {
                                const sel = plSelected && plSelected.alloyLabel === e.alloy && plSelected.thickStr === e.tStr;
                                const subTag = s.subSections ? `<span style="font-size:0.68rem;opacity:0.8;margin-right:3px;">${e.alloy.replace(/6061-|7075-/,'')}</span>` : '';
                                return `<button type="button" onclick="window._plSelect('${e.alloy}','${e.tStr}',${s.density})" style="padding:5px 10px;border-radius:7px;border:1px solid ${sel ? '#b8332a' : '#94a3b8'};background:${sel ? '#2b548a' : '#f8fafc'};color:${sel ? '#fff' : '#0f172a'};font-size:0.82rem;font-weight:700;cursor:pointer;">${subTag}${e.tStr}mm</button>`;
                            }).join('')}
                        </div>
                    </div>`;
                }).join('') + `</div>`;
        }

        wrapEl.innerHTML = `
            <div style="background:#fff;border:1px solid #cbd5e1;border-radius:14px;padding:18px 16px 16px;box-shadow:0 4px 16px rgba(15,23,42,0.06);">
                <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;margin-bottom:8px;">
                    <div style="display:flex;gap:6px;flex-wrap:wrap;">
                        <button type="button" onclick="window._plSetView('master')" style="padding:7px 13px;border-radius:8px;border:1px solid #2b548a;background:${plViewMode === 'master' ? '#2b548a' : '#fff'};color:${plViewMode === 'master' ? '#fff' : '#2b548a'};font-size:0.82rem;font-weight:700;cursor:pointer;">📋 經典 8 系列總表</button>
                        <button type="button" onclick="window._plSetView('cards')" style="padding:7px 13px;border-radius:8px;border:1px solid #2b548a;background:${plViewMode === 'cards' ? '#2b548a' : '#fff'};color:${plViewMode === 'cards' ? '#fff' : '#2b548a'};font-size:0.82rem;font-weight:700;cursor:pointer;">🗂️ 材質分組卡片</button>
                    </div>
                    <div style="flex:1;min-width:250px;text-align:center;">
                        <h3 style="margin:0;font-size:1.36rem;font-weight:900;color:#0f172a;letter-spacing:0.04em;font-family:'Noto Serif TC','DFKai-SB','Microsoft JhengHei',serif;">法寶實業有限公司台中廠 · 鋁合金板常備現貨總表</h3>
                        <div style="font-size:0.8rem;color:#64748b;margin-top:3px;">電話：04-22584931 ・ 傳真：04-22588743 ・ 點擊任一厚度即可試算裁切重量與一鍵詢價（單位：mm）</div>
                    </div>
                    <button type="button" onclick="openImageLightbox('/static/images/fapo_plate_stock_chart.jpg', '法寶實業有限公司台中廠 鋁合金板常備現貨總表')" style="padding:7px 13px;border-radius:8px;border:1px solid #2b548a;background:#eff6ff;color:#2b548a;font-size:0.82rem;font-weight:700;cursor:pointer;white-space:nowrap;">🔍 檢視原圖表</button>
                </div>
                ${pillsHtml}
                ${nearestBanner}
                ${renderPlateQuickDrawer()}
                ${bodyViewHtml}
            </div>`;
    }

    function renderTable() {
        const q = searchInput ? searchInput.value.trim().toLowerCase() : '';
        const cat = catSelect ? catSelect.value : currentCategory;
        const curLang = window.getCurrentLanguage ? window.getCurrentLanguage() : 'zh-TW';
        const plateMasterWrap = document.getElementById('plateMasterMatrixWrap');
        const flatBarMatrixWrap = document.getElementById('flatBarMatrixWrap');
        const tableContainer = document.querySelector('.specs-table-container');
        const paginationEl = document.querySelector('.specs-pagination');

        // 當選擇「鋁合金板現貨總表」時，呈現 8 大系列 184 項互動總覽
        if (cat === '鋁合金板現貨總表' && plateMasterWrap) {
            if (flatBarMatrixWrap) flatBarMatrixWrap.style.display = 'none';
            if (tableContainer) tableContainer.style.display = 'none';
            if (paginationEl) paginationEl.style.display = 'none';
            plateMasterWrap.style.display = 'block';
            renderPlateMasterMatrix(plateMasterWrap, q, curLang);
            return;
        }
        if (plateMasterWrap) plateMasterWrap.style.display = 'none';

        // 當選擇「台製鋁扁條現貨規格表」(原 6061 鋁扁條現貨) 時，隱藏舊表並呈現新 6 欄總覽規格表
        if (cat === '6061 鋁扁條現貨' && flatBarMatrixWrap) {
            if (tableContainer) tableContainer.style.display = 'none';
            if (paginationEl) paginationEl.style.display = 'none';
            flatBarMatrixWrap.style.display = 'block';
            renderTwFlatBarMatrix(flatBarMatrixWrap, q, curLang);
            return;
        } else {
            if (flatBarMatrixWrap) flatBarMatrixWrap.style.display = 'none';
            if (tableContainer) tableContainer.style.display = '';
            if (paginationEl) paginationEl.style.display = '';
        }

        let filtered = specsData.filter(item => {
            // 原舊版 6061 鋁扁條現貨資料保留於 JSON，但不在舊表呈現
            if (item.category === '6061 鋁扁條現貨') {
                return false;
            }
            if (currentGroup !== 'all' && item.group !== currentGroup) {
                return false;
            }
            if (cat && cat !== '全部' && item.category !== cat) {
                return false;
            }
            if (q) {
                const combined = `${item.category} ${item.material} ${item.dimension} ${item.size} ${item.note}`.toLowerCase();
                if (!combined.includes(q)) return false;
            }
            return true;
        });

        const total = filtered.length;
        const perPage = 25;
        totalPages = Math.max(1, Math.ceil(total / perPage));
        if (currentPage > totalPages) currentPage = totalPages;
        if (currentPage < 1) currentPage = 1;

        if (totalCountEl) totalCountEl.textContent = total.toLocaleString();
        if (pageNumEl) pageNumEl.textContent = `${currentPage} / ${totalPages}`;
        if (prevPageBtn) prevPageBtn.disabled = currentPage <= 1;
        if (nextPageBtn) nextPageBtn.disabled = currentPage >= totalPages;

        if (filtered.length === 0) {
            const noResultText = curLang === 'en'
                ? 'No specifications found matching your criteria. Try switching to "All Specs" or searching for thickness, OD, or alloy.'
                : '找不到符合條件的規格，建議點選上方分類標籤或輸入厚度、外徑、合金型號（如 5052、6061、7075）。';
            tableBody.innerHTML = `<tr><td colspan="6" style="text-align:center; padding: 36px; color: #94a3b8; font-size: 0.95rem;">${noResultText}</td></tr>`;
            return;
        }

        const startIndex = (currentPage - 1) * perPage;
        const pageItems = filtered.slice(startIndex, startIndex + perPage);

        tableBody.innerHTML = pageItems.map((item, idx) => {
            const rowNo = item.no || (startIndex + idx + 1);
            const safeSpec = `${item.category} ${item.material} ${item.dimension} ${item.size}`.replace(/\\/g, '\\\\').replace(/'/g, "\\'");
            const badgeStyle = item.group === 'mold'
                ? 'background:rgba(53,89,122,0.12); color:#2b4c6b; border-color:rgba(53,89,122,0.3);'
                : '';
            const addQuoteText = curLang === 'en' ? 'Add to RFQ' : curLang === 'ja' ? '見積り追加' : curLang === 'ko' ? '견적 추가' : '🛒 加入詢價';
            const categoryDisplay = formatSpecCategory(item.category, curLang);
            const dimensionDisplay = formatSpecDimension(item.dimension, curLang);
            const noteDisplay = formatSpecNote(item.note, item.group, curLang);

            // Check if item already in inquiry cart
            const inCart = (window.inquiryCart || []).some(ci => ci.name === safeSpec);
            const btnLabel = inCart ? '✓ 已在詢價單' : addQuoteText;
            const btnStyle = inCart
                ? 'background: #15803d; color: #fff; border-color: #166534;'
                : 'background: var(--accent-cinnabar, #b8332a); color: #fff; border-color: #9f2a22;';

            return `
            <tr class="spec-row-item">
                <td style="color: var(--accent-cinnabar); font-weight:700;">#${rowNo}</td>
                <td><span style="font-weight:700; color:var(--text-main);">${categoryDisplay}</span></td>
                <td><span class="chip" style="color:var(--accent-amber); font-weight:700;">${item.material}</span></td>
                <td style="font-weight:600; color:var(--text-main);">${dimensionDisplay || '-'}</td>
                <td>${item.size || '-'}</td>
                <td class="spec-action-cell">
                    <span class="badge-stock" style="${badgeStyle}">${noteDisplay}</span>
                    <button class="spec-quote-btn" style="padding:6px 14px; font-size:0.8rem; font-weight:700; margin-left:8px; border-radius:6px; cursor:pointer; transition:all 0.2s ease; ${btnStyle}" onclick="addSpecToQuote('${safeSpec}', this)">${btnLabel}</button>
                </td>
            </tr>`;
        }).join('');
    }

    function loadDataAndRender(targetPage = 1) {
        currentPage = targetPage;
        if (specsData.length > 0) {
            renderTable();
            return;
        }

        const curLang = window.getCurrentLanguage ? window.getCurrentLanguage() : 'zh-TW';
        const loadingText = curLang === 'en' ? '🔍 Loading stock specifications...' : '🔍 正在載入常備現貨規格資料庫...';
        tableBody.innerHTML = `<tr><td colspan="6" style="text-align:center; padding: 30px; color: #94a3b8;">${loadingText}</td></tr>`;

        // Direct static JSON load (super fast & reliable)
        fetch('/static/data/inventory_specs.json')
            .then(res => {
                if (!res.ok) throw new Error('HTTP ' + res.status);
                return res.json();
            })
            .then(data => {
                specsData = data;
                window._ALL_SPECS_DATA = data;
                renderTable();
            })
            .catch(err => {
                console.warn('Fallback to /api/specs due to:', err);
                fetch('/api/specs?group=stock&per_page=100')
                    .then(r => r.json())
                    .then(d => {
                        specsData = d.items || [];
                        renderTable();
                    })
                    .catch(e => {
                        console.error('Specs load error:', e);
                        tableBody.innerHTML = `<tr><td colspan="6" style="text-align:center; padding: 20px; color:#ef4444;">規格資料載入失敗，請點此 <a href="javascript:location.reload()">重新整理</a></td></tr>`;
                    });
            });
    }

    // Connect Quick Category Chips
    if (quickChips) {
        quickChips.querySelectorAll('.spec-cat-chip').forEach(chip => {
            chip.addEventListener('click', () => {
                const cat = chip.dataset.cat;
                quickChips.querySelectorAll('.spec-cat-chip').forEach(c => {
                    c.classList.remove('active');
                    c.style.background = '#fff';
                    c.style.color = '#334155';
                    c.style.borderColor = '#cbd5e1';
                });
                chip.classList.add('active');
                chip.style.background = 'var(--accent-cinnabar)';
                chip.style.color = '#fff';
                chip.style.borderColor = 'var(--accent-cinnabar)';

                if (catSelect) {
                    catSelect.value = cat;
                }
                currentCategory = cat;
                currentPage = 1;
                renderTable();
            });
        });
    }

    if (groupTabs) {
        groupTabs.querySelectorAll('[data-spec-group]').forEach(btn => {
            btn.addEventListener('click', () => {
                syncGroupTabUI(btn.dataset.specGroup);
                if (catSelect) catSelect.value = '全部';
                if (quickChips) {
                    quickChips.querySelectorAll('.spec-cat-chip').forEach((c, idx) => {
                        c.classList.toggle('active', idx === 0);
                        c.style.background = idx === 0 ? 'var(--accent-cinnabar)' : '#fff';
                        c.style.color = idx === 0 ? '#fff' : '#334155';
                        c.style.borderColor = idx === 0 ? 'var(--accent-cinnabar)' : '#cbd5e1';
                    });
                }
                currentCategory = '全部';
                currentPage = 1;
                renderTable();
            });
        });
    }

    if (searchInput) {
        searchInput.addEventListener('input', () => {
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(() => {
                currentPage = 1;
                renderTable();
            }, 180);
        });
    }

    if (catSelect) {
        catSelect.addEventListener('change', () => {
            const val = catSelect.value;
            if (val !== '全部') {
                syncGroupTabUI(val.startsWith('現有模具') ? 'mold' : 'stock');
            }
            if (quickChips) {
                quickChips.querySelectorAll('.spec-cat-chip').forEach(c => {
                    const match = c.dataset.cat === val;
                    c.classList.toggle('active', match);
                    c.style.background = match ? 'var(--accent-cinnabar)' : '#fff';
                    c.style.color = match ? '#fff' : '#334155';
                    c.style.borderColor = match ? 'var(--accent-cinnabar)' : '#cbd5e1';
                });
            }
            currentCategory = val;
            currentPage = 1;
            renderTable();
        });
    }

    if (prevPageBtn) {
        prevPageBtn.addEventListener('click', () => {
            if (currentPage > 1) {
                currentPage--;
                renderTable();
                const container = document.querySelector('.specs-table-container');
                if (container) container.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        });
    }

    if (nextPageBtn) {
        nextPageBtn.addEventListener('click', () => {
            if (currentPage < totalPages) {
                currentPage++;
                renderTable();
                const container = document.querySelector('.specs-table-container');
                if (container) container.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        });
    }

    // Re-render specs table and category select when language switches
    window.addEventListener('fapo-language-changed', (e) => {
        const lang = e.detail ? e.detail.lang : (window.getCurrentLanguage ? window.getCurrentLanguage() : 'zh-TW');
        updateSpecsCatSelectOptions(lang);
        renderTable();
        if (typeof updateWeightShapeInputs === 'function') {
            const s = document.getElementById('wtShapeSelect');
            if (s) updateWeightShapeInputs();
        }
    });

    const initLang = window.getCurrentLanguage ? window.getCurrentLanguage() : 'zh-TW';
    updateSpecsCatSelectOptions(initLang);

    window._setSpecsGroupUI = syncGroupTabUI;
    syncGroupTabUI('stock');
    loadDataAndRender(1);
}

window.addSpecToQuote = function (specText, btnElement) {
    const itemId = 'spec-' + btoa(encodeURIComponent(specText)).replace(/[^a-zA-Z0-9]/g, '').slice(0, 16);
    const templateText = `【現貨規格】${specText}\n   【預計數量】1 件\n   【加工需求】精密切割/依指定尺寸`;

    if (typeof window.addToInquiryCart === 'function') {
        window.addToInquiryCart(itemId, specText, templateText, btnElement);
    } else {
        showToast(`🛒 已加入「${specText}」至詢價清單`);
    }

    if (btnElement) {
        btnElement.textContent = '✓ 已在詢價單';
        btnElement.style.background = '#15803d';
        btnElement.style.color = '#ffffff';
        btnElement.style.borderColor = '#166534';
    }
};

window.copyRfqDraft = function () {
    const mat = document.getElementById('inquiryMaterial')?.value || '';
    const msg = document.getElementById('inquiryMessage')?.value || '';
    const comp = document.getElementById('companyName')?.value || '';
    const contact = document.getElementById('contactPerson')?.value || '';
    const phone = document.getElementById('contactPhone')?.value || '';

    const textToCopy = `【法寶實業 RFQ 詢價需求草稿】\n公司：${comp || '未填'}\n聯絡人：${contact || '未填'} (${phone || '未填'})\n材料規格：${mat || '未填'}\n備註與需求：\n${msg || '無'}`;
    navigator.clipboard.writeText(textToCopy).then(() => {
        showToast('📋 已複製詢價需求草稿至剪貼簿！可直接貼至 LINE 或採購單');
    }).catch(() => {
        showToast('請手動選取並複製內容');
    });
};

/* ==========================================================================
   4. Hardness Converter (國際標準金屬硬度對照計算器)
   ========================================================================== */
window.applyHbPreset = function (val) {
    const hbInput = document.getElementById('calcHbInput');
    if (hbInput) {
        hbInput.value = val;
        hbInput.dispatchEvent(new Event('input'));
    }
};

function initHardnessCalculator() {
    const hbInput = document.getElementById('calcHbInput');
    const hrcVal = document.getElementById('calcHrcVal');
    const hrbVal = document.getElementById('calcHrbVal');
    const hvVal = document.getElementById('calcHvVal');
    const shoreVal = document.getElementById('calcShoreVal');
    const tensileVal = document.getElementById('calcTensileVal');

    if (!hbInput || !window.SITE_DATA || !window.SITE_DATA.hardness_data) return;

    const data = window.SITE_DATA.hardness_data;

    function convertHardness(hb) {
        if (isNaN(hb) || hb <= 0) return;

        // Find closest point or interpolate
        let closest = data[0];
        let minDiff = Math.abs(data[0].HB - hb);

        for (let i = 1; i < data.length; i++) {
            const diff = Math.abs(data[i].HB - hb);
            if (diff < minDiff) {
                minDiff = diff;
                closest = data[i];
            }
        }

        if (hrcVal) hrcVal.textContent = closest.HRC !== '-' ? `${closest.HRC} HRC` : '—';
        if (hrbVal) hrbVal.textContent = closest.HRB !== '-' ? `${closest.HRB} HRB` : '—';
        if (hvVal) hvVal.textContent = `${closest.HV} HV`;
        if (shoreVal) shoreVal.textContent = `${closest.shore} HS`;
        if (tensileVal) tensileVal.textContent = `≈ ${closest.tensile_approx} MPa`;
    }

    hbInput.addEventListener('input', (e) => {
        convertHardness(parseFloat(e.target.value));
    });

    convertHardness(parseFloat(hbInput.value) || 229);
}

/* ==========================================================================
   5. Product Filter Tabs & Image Lightbox
   ========================================================================== */
function initProductFilters() {
    const filterBtns = document.querySelectorAll('#products .filter-btn[data-filter]');
    const productCards = document.querySelectorAll('#products .product-card');
    const embossedPanel = document.getElementById('embossedGalleryPanel');

    filterBtns.forEach(btn => {
        btn.addEventListener('click', () => {
            filterBtns.forEach(b => b.classList.remove('active'));
            btn.classList.add('active');

            const filter = btn.getAttribute('data-filter');
            productCards.forEach(card => {
                const cat = card.getAttribute('data-category');
                if (filter === 'all' || cat === filter) {
                    card.style.display = 'flex';
                } else {
                    card.style.display = 'none';
                }
            });

            if (embossedPanel) {
                embossedPanel.style.display = (filter === 'all' || filter === '鋁合金板材') ? '' : 'none';
            }
        });
    });
}

window.openImageLightbox = function (src, caption) {
    const modal = document.getElementById('imageLightboxModal');
    const img = document.getElementById('lightboxImg');
    const cap = document.getElementById('lightboxCaption');
    if (!modal || !img) return;
    img.src = src;
    if (cap) cap.textContent = caption || '';
    if (typeof modal.showModal === 'function') {
        try { if (!modal.open) modal.showModal(); } catch (e) { modal.classList.add('open'); }
    } else {
        modal.classList.add('open');
    }
};

window.closeImageLightbox = function () {
    const modal = document.getElementById('imageLightboxModal');
    if (modal) {
        if (typeof modal.close === 'function' && modal.open) {
            try { modal.close(); } catch (e) { modal.classList.remove('open'); }
        }
        modal.classList.remove('open');
    }
};

document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
        window.closeImageLightbox();
    }
});

window.quickFilterExtrusion = function (filterCat) {
    if (window.navigateToPage) {
        window.navigateToPage('specs', { scrollTarget: 'specsExplorerCard' });
    }
    setTimeout(() => {
        const groupTabs = document.getElementById('specsGroupTabs');
        if (groupTabs) {
            const moldBtn = groupTabs.querySelector('[data-spec-group="mold"]');
            if (moldBtn) moldBtn.click();
        }
        const catSelect = document.getElementById('specsCatSelect');
        const searchInput = document.getElementById('specsSearchInput');
        if (filterCat && catSelect) {
            if (searchInput) searchInput.value = '';
            catSelect.value = filterCat;
            catSelect.dispatchEvent(new Event('change'));
        }
        const explorerCard = document.getElementById('specsExplorerCard');
        if (explorerCard) {
            explorerCard.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    }, 60);
    showToast(`📐 已切換至「${filterCat}」標準斷面規格表`);
};

window.quickFilterAlloy = function (alloyCode) {
    if (window.navigateToPage) {
        window.navigateToPage('specs', { scrollTarget: 'specsExplorerCard' });
    }
    setTimeout(() => {
        const groupTabs = document.getElementById('specsGroupTabs');
        if (groupTabs) {
            const stockBtn = groupTabs.querySelector('[data-spec-group="stock"]');
            if (stockBtn) stockBtn.click();
        }
        const catSelect = document.getElementById('specsCatSelect');
        const searchInput = document.getElementById('specsSearchInput');
        if (catSelect) {
            catSelect.value = '全部';
        }
        if (searchInput) {
            searchInput.value = alloyCode;
            searchInput.dispatchEvent(new Event('input'));
        }
        const explorerCard = document.getElementById('specsExplorerCard');
        if (explorerCard) {
            explorerCard.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    }, 60);
    showToast(`🔍 已切換至現貨規格表，檢索「${alloyCode}」在庫材料`);
};

/* ==========================================================================
   6. Contact Form & Quotation Workflow (附圖面拖曳上傳與估價單)
   ========================================================================== */
window.onDeliveryCountyChange = function (county) {
    const north = ['台北市', '新北市', '基隆市', '桃園市', '新竹市', '新竹縣', '宜蘭縣'];
    const central = ['台中市', '苗栗縣', '彰化縣', '南投縣', '雲林縣'];
    const south = ['台南市', '嘉義市', '嘉義縣', '高雄市', '屏東縣', '花蓮縣', '台東縣', '澎湖金門連江'];

    if (north.includes(county)) {
        window.selectRegion('北部區域');
    } else if (south.includes(county)) {
        window.selectRegion('南部區域');
    } else if (central.includes(county)) {
        window.selectRegion('中部區域');
    }
};

window.selectRegion = function (regionName) {
    const hidden = document.getElementById('selectedRegion');
    if (hidden) hidden.value = regionName;

    const btnN = document.getElementById('regChipNorth');
    const btnC = document.getElementById('regChipCentral');
    const btnS = document.getElementById('regChipSouth');
    const hint = document.getElementById('regionRoutingText');

    [btnN, btnC, btnS].forEach(btn => {
        if (!btn) return;
        btn.style.border = '1px solid rgba(0,0,0,0.15)';
        btn.style.background = '#fff';
        const spanTitle = btn.querySelector('span:first-child');
        if (spanTitle) spanTitle.style.color = 'inherit';
    });

    if (regionName === '北部區域') {
        if (btnN) {
            btnN.style.border = '2px solid #27ae60';
            btnN.style.background = 'rgba(39, 174, 96, 0.08)';
            const st = btnN.querySelector('span:first-child');
            if (st) st.style.color = '#27ae60';
        }
        if (hint) hint.innerHTML = '已為您自動指派【台北服務部】專屬業務團隊（電話：02-2718-3134 ｜ 專車直配基隆/雙北/桃竹宜）。';
    } else if (regionName === '中部區域') {
        if (btnC) {
            btnC.style.border = '2px solid #2980b9';
            btnC.style.background = 'rgba(41, 128, 185, 0.08)';
            const st = btnC.querySelector('span:first-child');
            if (st) st.style.color = '#2980b9';
        }
        if (hint) hint.innerHTML = '已為您自動指派【台中廠】專屬業務團隊（電話：04-2258-4931 ｜ 專車直配苗栗/台中/彰投雲）。';
    } else {
        if (btnS) {
            btnS.style.border = '2px solid var(--accent-cinnabar)';
            btnS.style.background = 'rgba(184, 51, 42, 0.08)';
            const st = btnS.querySelector('span:first-child');
            if (st) st.style.color = 'var(--accent-cinnabar)';
        }
        if (hint) hint.innerHTML = '已為您自動指派【台南主力雙廠（麻豆／佳里）】專屬業務團隊（電話：06-726-3666 ｜ 主力調度直配嘉南高屏花東及全台）。';
    }
};

window.quickFillAndScroll = function (templateText) {
    // If on subpage, navigate to contact page
    if (window.navigateToPage) {
        window.navigateToPage('contact', { scrollTarget: 'quoteFormCard' });
    }
    setTimeout(() => {
        const inp = document.getElementById('inquiryMaterial');
        if (inp) {
            inp.value = templateText;
            inp.focus();
        }
        const formCard = document.getElementById('quoteFormCard');
        if (formCard) {
            formCard.scrollIntoView({ behavior: 'smooth', block: 'center' });
            formCard.style.boxShadow = '0 0 0 4px var(--accent-cinnabar), 0 12px 36px rgba(166,44,34,0.3)';
            setTimeout(() => { formCard.style.boxShadow = ''; }, 2200);
        }
    }, 150);
};

window.quickSnapInquiry = function () {
    if (window.navigateToPage) {
        window.navigateToPage('contact', { scrollTarget: 'quoteFormCard' });
    }
    setTimeout(() => {
        const fileInput = document.getElementById('drawingFileInput');
        const formCard = document.getElementById('quoteFormCard');
        if (formCard) {
            formCard.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
        if (fileInput) {
            fileInput.click();
        }
    }, 150);
};

window.fillQuickMaterial = function (text) {
    const inp = document.getElementById('inquiryMaterial');
    if (inp) {
        inp.value = text;
        inp.focus();
    }
};

function initContactForm() {
    const form = document.getElementById('quoteForm');
    if (!form) return;

    // Drawing drag & drop setup
    const dropzone = document.getElementById('drawingDropzone');
    const fileInput = document.getElementById('drawingFileInput');
    const badge = document.getElementById('fileSelectedBadge');
    const fileNameEl = document.getElementById('fileSelectedName');
    const fileSizeEl = document.getElementById('fileSelectedSize');
    const removeBtn = document.getElementById('fileRemoveBtn');

    function updateFileDisplay(file) {
        if (!file) {
            if (badge) badge.style.display = 'none';
            if (fileInput) fileInput.value = '';
            return;
        }
        if (badge) badge.style.display = 'flex';
        if (fileNameEl) fileNameEl.textContent = file.name;
        if (fileSizeEl) {
            const kb = (file.size / 1024).toFixed(1);
            fileSizeEl.textContent = file.size > 1048576 ? `(${(file.size / 1048576).toFixed(2)} MB)` : `(${kb} KB)`;
        }
    }

    if (fileInput) {
        fileInput.addEventListener('change', () => {
            if (fileInput.files && fileInput.files[0]) {
                updateFileDisplay(fileInput.files[0]);
            }
        });
    }

    if (removeBtn) {
        removeBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            updateFileDisplay(null);
        });
    }

    if (dropzone) {
        ['dragenter', 'dragover'].forEach(evt => {
            dropzone.addEventListener(evt, (e) => {
                e.preventDefault();
                e.stopPropagation();
                dropzone.classList.add('dragover');
            });
        });
        ['dragleave', 'drop'].forEach(evt => {
            dropzone.addEventListener(evt, (e) => {
                e.preventDefault();
                e.stopPropagation();
                dropzone.classList.remove('dragover');
            });
        });
        dropzone.addEventListener('drop', (e) => {
            if (e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files[0]) {
                fileInput.files = e.dataTransfer.files;
                updateFileDisplay(e.dataTransfer.files[0]);
            }
        });
    }

    form.addEventListener('submit', (e) => {
        e.preventDefault();
        const submitBtn = form.querySelector('button[type="submit"]');
        const originalText = submitBtn.innerHTML;
        submitBtn.innerHTML = '送出中...';
        submitBtn.disabled = true;

        const formData = new FormData(form);

        fetch('/api/contact', {
            method: 'POST',
            body: formData
        })
            .then(res => res.json())
            .then(data => {
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
                if (data.success) {
                    // Save current inquiry snapshot for instant quotation viewing
                    try {
                        const snap = {
                            id: data.ticket_id || ('REQ-' + Date.now()),
                            companyName: (form.companyName ? form.companyName.value : '') || '貴客戶',
                            contactPerson: (form.contactPerson ? form.contactPerson.value : '') || '採購專員',
                            contactPhone: (form.contactPhone ? form.contactPhone.value : '') || '—',
                            contactEmail: (form.contactEmail ? form.contactEmail.value : '') || '—',
                            inquiryMaterial: (form.inquiryMaterial ? form.inquiryMaterial.value : '') || '客製鋁合金規格材料',
                            inquiryMessage: (form.inquiryMessage ? form.inquiryMessage.value : '') || '',
                            branch: (form.region ? form.region.value : '') || (form.deliveryCounty ? form.deliveryCounty.value : '') || '全台配送',
                            timestamp: new Date().toISOString().slice(0, 10)
                        };
                        sessionStorage.setItem('current_inquiry', JSON.stringify(snap));
                        if (data.ticket_id) {
                            sessionStorage.setItem('inquiry_' + data.ticket_id, JSON.stringify(snap));
                        }
                    } catch (e) { }

                    showSuccessModal(data.ticket_id, data.message);
                    form.reset();
                    updateFileDisplay(null);
                    if (typeof window.clearInquiryCart === 'function') {
                        window.clearInquiryCart();
                    }
                } else {
                    showToast("送出失敗：" + (data.error || '未預期錯誤'));
                }
            })
            .catch(err => {
                console.error(err);
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
                showToast("網路錯誤，請稍後再試或致電各廠區");
            });
    });
}

function showSuccessModal(ticketId, message) {
    const modal = document.getElementById('successModal');
    const modalMsg = document.getElementById('modalMessage');
    const modalTicket = document.getElementById('modalTicket');
    const pdfBtn = document.getElementById('modalPrintPdfBtn');
    const floatingCart = document.getElementById('floatingInquiryCart');
    // Hide floating cart so it never overlaps the modal dialog
    if (floatingCart) {
        floatingCart.style.display = 'none';
    }
    if (modal) {
        if (modalMsg) modalMsg.textContent = message;
        if (modalTicket) modalTicket.textContent = `諮詢單號：${ticketId}`;
        if (pdfBtn) {
            const quotationUrl = `/quotation.html?id=${encodeURIComponent(ticketId)}`;
            pdfBtn.href = quotationUrl;
            pdfBtn.setAttribute('target', '_blank');
            pdfBtn.onclick = function (e) {
                // Ensure new tab opens quotation immediately
                window.open(quotationUrl, '_blank');
                return false;
            };
        }
        modal.classList.add('open');
    }
}

window.closeModal = function () {
    const modal = document.getElementById('successModal');
    if (modal) modal.classList.remove('open');
    // Re-evaluate floating cart visibility
    if (typeof window.renderInquiryCartUI === 'function') {
        window.renderInquiryCartUI();
    }
};

/* ==========================================================================
   7. Seamless Multi-Page SPA Router (無縫分頁切換與獨立網址引擎)
   ========================================================================== */
const PORTAL_PAGES = [
    { id: 'hero', path: '/', short: '首頁總覽', label: '首頁總覽' },
    { id: 'about', path: '/about', short: '關於我們', label: '關於我們 · 成立概要與願景' },
    { id: 'network', path: '/network', short: '服務網絡', label: '全台北中南服務網絡' },
    { id: 'products', path: '/products', short: '旗艦材料', label: '精選旗艦材料與壓花板圖鑑' },
    { id: 'hakudo', path: '/hakudo', short: '日系高精密材料', label: '日系高精密材料專區 · YH / High Spec / HA / ECO' },
    { id: 'specs', path: '/specs', short: '現貨規格', label: '現貨規格與現有模具檢索' },
    { id: 'machining', path: '/machining', short: '精密加工', label: '高階精密加工與實品圖鑑' },
    { id: 'cases', path: '/cases', short: '代表實績', label: '半導體與航太代表實績' },
    { id: 'tech', path: '/tech', short: '技術知識庫', label: '鋁材工程知識庫 · 特性選用與合金物性表' },
    { id: 'contact', path: '/contact', short: '聯絡諮詢', label: '即時諮詢與線上圖面估價' }
];

window.CURRENT_PAGE_ID = 'hero';

window.getPageLabel = function (pageId, type = 'label') {
    const lang = window.getCurrentLanguage ? window.getCurrentLanguage() : 'zh-TW';
    const dict = {
        'zh-TW': {
            'hero': { short: '首頁', label: '首頁總覽' },
            'about': { short: '關於我們', label: '關於我們 · 成立概要與願景' },
            'network': { short: '服務網絡', label: '全台北中南服務網絡' },
            'products': { short: '旗艦材料', label: '精選旗艦材料與壓花板圖鑑' },
            'hakudo': { short: '日系高精密材料', label: '日系高精密材料專區 · YH / High Spec / HA / ECO' },
            'specs': { short: '現貨規格', label: '現貨規格與現有模具檢索' },
            'machining': { short: '精密加工', label: '高階精密加工與實品圖鑑' },
            'cases': { short: '代表實績', label: '半導體與航太代表實績' },
            'tech': { short: '技術知識庫', label: '鋁材工程知識庫 · 特性選用與合金物性表' },
            'contact': { short: '聯絡諮詢', label: '即時諮詢與線上圖面估價' }
        },
        'en': {
            'hero': { short: 'Home', label: 'Home Overview' },
            'about': { short: 'About Us', label: 'About FAPO · History & Vision' },
            'network': { short: 'Network', label: 'Nationwide Logistics & Branches' },
            'products': { short: 'Materials', label: 'Flagship Aluminum & Alloys' },
            'hakudo': { short: 'JP Precision', label: 'Japanese High-Precision Materials · YH / High Spec / HA / ECO' },
            'specs': { short: 'Stock Specs', label: 'Inventory & Mold Specs Explorer' },
            'machining': { short: 'Machining', label: 'High-End Precision Machining' },
            'cases': { short: 'Case Studies', label: 'Track Record & Industry Cases' },
            'tech': { short: 'Tech Hub', label: 'Engineering Knowledge Hub · Metallurgy & Specs' },
            'contact': { short: 'Contact Us', label: 'Direct Inquiry & Online RFQ' }
        },
        'ja': {
            'hero': { short: 'ホーム', label: 'ホーム概要' },
            'about': { short: '会社概要', label: '会社概要 · 沿革と将来ビジョン' },
            'network': { short: '拠点網', label: '台湾全域サービス物流拠点' },
            'products': { short: '旗艦材料', label: '厳選旗艦アルミニウム材料' },
            'hakudo': { short: '日系高精密', label: '日系高精密材料特設 · YH / High Spec / HA / ECO' },
            'specs': { short: '在庫規格', label: '常備在庫・金型スペック検索' },
            'machining': { short: '精密加工', label: '高度精密加工・表面エンジニアリング' },
            'cases': { short: '実績紹介', label: '半導体・航空宇宙主要実績' },
            'tech': { short: '技術知識庫', label: 'アルミ工学知識ベース · 特性選定と合金物性表' },
            'contact': { short: 'お問い合わせ', label: 'お問い合わせ・オンライン見積り' }
        },
        'ko': {
            'hero': { short: '홈', label: '홈 개요' },
            'about': { short: '회사소개', label: '회사소개 · 연혁 및 비전' },
            'network': { short: '거점망', label: '대만 전국 물류 및 서비스 거점' },
            'products': { short: '주요소재', label: '엄선된 주요 알루미늄 합금' },
            'hakudo': { short: '일본 정밀소재', label: '일본 고정밀 알루미늄 소재 · YH / High Spec / HA / ECO' },
            'specs': { short: '재고규격', label: '재고 규격 및 보유 금형 검색' },
            'machining': { short: '정밀가공', label: '초정밀 가공 및 표면처리' },
            'cases': { short: '대표실적', label: '반도체 및 항공우주 주요실적' },
            'tech': { short: '기술지식고', label: '알루미늄 공학 지식 베이스 · 특성 및 합금 물성표' },
            'contact': { short: '문의하기', label: '실시간 상담 및 온라인 견적' }
        }
    };
    const langDict = dict[lang] || dict['zh-TW'];
    return (langDict[pageId] && langDict[pageId][type]) || pageId;
};

window.updateSubpageCrumbAndPager = function (pageId) {
    const crumbLabel = document.getElementById('subpageCrumbLabel');
    const prevBtn = document.getElementById('pagerPrevBtn');
    const nextBtn = document.getElementById('pagerNextBtn');
    const curLang = window.getCurrentLanguage ? window.getCurrentLanguage() : 'zh-TW';

    const idx = PORTAL_PAGES.findIndex(p => p.id === pageId);
    const safeIdx = idx >= 0 ? idx : 0;
    const page = PORTAL_PAGES[safeIdx];

    if (crumbLabel) {
        crumbLabel.textContent = window.getPageLabel(pageId, 'label');
    }

    if (prevBtn && nextBtn) {
        const prevPage = PORTAL_PAGES[safeIdx - 1] || PORTAL_PAGES[0];
        const nextPage = PORTAL_PAGES[safeIdx + 1] || PORTAL_PAGES[3];

        const prevShort = window.getPageLabel(prevPage.id, 'short');
        const nextShort = window.getPageLabel(nextPage.id, 'short');

        prevBtn.href = prevPage.path;
        prevBtn.setAttribute('data-nav-page', prevPage.id);
        if (prevPage.id === 'hero') {
            prevBtn.textContent = curLang === 'en' ? '← Back to Home' : curLang === 'ja' ? '← ホーム概要に戻る' : curLang === 'ko' ? '← 홈으로 돌아가기' : '← 返回首頁總覽';
        } else {
            prevBtn.textContent = curLang === 'en' ? `← Previous: ${prevShort}` : curLang === 'ja' ? `← 前へ：${prevShort}` : curLang === 'ko' ? `← 이전：${prevShort}` : `← 上一頁：${prevPage.short}`;
        }

        nextBtn.href = nextPage.path;
        nextBtn.setAttribute('data-nav-page', nextPage.id);
        nextBtn.textContent = curLang === 'en' ? `Next: ${nextShort} →` : curLang === 'ja' ? `次へ：${nextShort} →` : curLang === 'ko' ? `다음：${nextShort} →` : `下一頁：${nextPage.short} →`;
    }
};

function initPageRouter() {
    // Disable browser aggressive scroll restoration on refresh so user always starts cleanly from page top
    if ('scrollRestoration' in history) {
        try { history.scrollRestoration = 'manual'; } catch (e) { }
    }

    function resolveFromUrl() {
        const hashId = (window.location.hash || '').replace(/^#/, '').trim();
        if (hashId && PORTAL_PAGES.some(p => p.id === hashId)) {
            return { pageId: hashId, replaceUrl: true };
        }
        const cleanPath = (window.location.pathname || '/').replace(/\/+$/, '') || '/';
        if (cleanPath === '/hakudo.html') {
            return { pageId: 'hakudo', replaceUrl: true };
        }
        const matched = PORTAL_PAGES.find(p => p.path === cleanPath);
        if (matched) {
            return { pageId: matched.id, replaceUrl: false };
        }
        return { pageId: window.INITIAL_PAGE || 'hero', replaceUrl: false };
    }

    window.navigateToPage = function (targetId, opts = {}) {
        const idx = PORTAL_PAGES.findIndex(p => p.id === targetId);
        const safeIdx = idx >= 0 ? idx : 0;
        const page = PORTAL_PAGES[safeIdx];
        const pageId = page.id;

        // 1. Toggle active page view cleanly
        document.querySelectorAll('.page-view').forEach(sec => {
            const isMatch = sec.getAttribute('data-page-view') === pageId;
            sec.classList.toggle('active-page', isMatch);
        });

        // 2. Sync active state across navbar, mobile drawer, and subpage pill strip
        document.querySelectorAll('.nav-item[data-nav-page], .mobile-nav-link[data-nav-page], .subpage-pill[data-nav-page]').forEach(el => {
            el.classList.toggle('active', el.getAttribute('data-nav-page') === pageId);
        });

        // 3. Center active pill horizontally inside subpage strip without affecting vertical scroll
        const strip = document.getElementById('subpagePillStrip');
        const activePill = strip ? strip.querySelector(`.subpage-pill[data-nav-page="${pageId}"]`) : null;
        if (strip && activePill) {
            const targetLeft = activePill.offsetLeft - (strip.clientWidth / 2) + (activePill.offsetWidth / 2);
            strip.scrollTo({ left: Math.max(0, targetLeft), behavior: 'smooth' });
        }

        // 4. Update subpage breadcrumb & sequential bottom pager
        const isSubpage = pageId !== 'hero';
        const topBar = document.getElementById('subpageTopBar');
        const pagerBar = document.getElementById('subpagePagerBar');

        if (topBar) topBar.classList.toggle('visible', isSubpage);
        if (pagerBar) pagerBar.classList.toggle('visible', isSubpage);

        window.CURRENT_PAGE_ID = pageId;
        window.updateSubpageCrumbAndPager(pageId);

        // 5. Push or replace clean URL in browser history
        if (!opts.skipHistory) {
            const currentClean = (window.location.pathname || '/').replace(/\/+$/, '') || '/';
            if (opts.replace) {
                window.history.replaceState({ pageId }, document.title, page.path);
            } else if (currentClean !== page.path || window.location.hash) {
                window.history.pushState({ pageId }, document.title, page.path);
            }
        }

        // 6. Close mobile drawer if open
        if (window.closeMobileMenu) {
            window.closeMobileMenu();
        }

        // 7. Scroll to top or specific target element
        if (opts.scrollTarget) {
            requestAnimationFrame(() => {
                const targetEl = document.getElementById(opts.scrollTarget);
                if (targetEl) {
                    targetEl.scrollIntoView({ behavior: 'smooth', block: 'start' });
                } else {
                    window.scrollTo({ top: 0, behavior: 'auto' });
                }
            });
        } else if (!opts.preserveScroll) {
            window.scrollTo({ top: 0, behavior: 'auto' });
        }
    };

    // Intercept internal [data-nav-page] clicks for 0ms SPA transition
    document.addEventListener('click', (e) => {
        const link = e.target.closest('[data-nav-page]');
        if (!link) return;
        if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || (typeof e.button === 'number' && e.button !== 0)) {
            return;
        }
        e.preventDefault();
        const targetId = link.getAttribute('data-nav-page');
        window.navigateToPage(targetId);
    });

    // Support browser Back / Forward buttons seamlessly
    window.addEventListener('popstate', (e) => {
        const stateId = e.state && e.state.pageId;
        const resolved = stateId || resolveFromUrl().pageId;
        window.navigateToPage(resolved, { skipHistory: true });
    });

    // Initial hydration (handles direct URLs AND legacy #hash links)
    const initial = resolveFromUrl();
    window.navigateToPage(initial.pageId, {
        replace: initial.replaceUrl,
        skipHistory: !initial.replaceUrl,
        preserveScroll: false
    });
}

/* ==========================================================================
   8. Cloudflare Tunnel Management
   ========================================================================== */
window.openTunnelModal = function () {
    const modal = document.getElementById('tunnelModal');
    if (modal) modal.classList.add('open');
    checkTunnelStatus();
};

window.closeTunnelModal = function () {
    const modal = document.getElementById('tunnelModal');
    if (modal) modal.classList.remove('open');
};

function checkTunnelStatus() {
    const input = document.getElementById('tunnelUrlInput');
    const openLink = document.getElementById('tunnelOpenLink');
    if (!input) return;

    input.value = "連線狀態檢測中...";

    fetch('/api/tunnel-status')
        .then(res => res.json())
        .then(data => {
            if (data.running && data.url) {
                input.value = data.url;
                if (openLink) {
                    openLink.href = data.url;
                    openLink.style.display = 'inline-flex';
                }
            } else {
                input.value = "尚未建立穿透，請點擊下方按鈕建立";
                if (openLink) openLink.style.display = 'none';
            }
        })
        .catch(() => {
            input.value = "無法取得 Tunnel 狀態";
        });
}

window.toggleTunnelAction = function () {
    const input = document.getElementById('tunnelUrlInput');
    const btn = document.getElementById('btnToggleTunnel');
    const openLink = document.getElementById('tunnelOpenLink');

    if (input) input.value = "正在自動調用 cloudflared 穿透中...";
    if (btn) {
        btn.innerHTML = "⏳ 正在與 Cloudflare 連線中...";
        btn.disabled = true;
    }

    fetch('/api/tunnel/start', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ port: 5000 })
    })
        .then(res => res.json())
        .then(data => {
            if (btn) {
                btn.innerHTML = "⚡ 重新取得外網網址";
                btn.disabled = false;
            }
            if (data.success && data.url) {
                if (input) input.value = data.url;
                if (openLink) {
                    openLink.href = data.url;
                    openLink.style.display = 'inline-flex';
                }
                showToast("🌐 Cloudflare Tunnel 已就緒！");
            } else {
                if (input) input.value = "建立失敗：" + (data.error || '請檢查網路連線');
                showToast("穿透建立失敗");
            }
        })
        .catch(err => {
            if (btn) {
                btn.innerHTML = "⚡ 建立 / 重新取得外網網址";
                btn.disabled = false;
            }
            if (input) input.value = "網路請求失敗";
            showToast("伺服器請求超時");
        });
};

window.copyTunnelUrl = function () {
    const input = document.getElementById('tunnelUrlInput');
    if (!input || !input.value.startsWith('http')) {
        showToast("尚無有效的公開網址可供複製");
        return;
    }
    navigator.clipboard.writeText(input.value).then(() => {
        showToast("📋 已複製 Cloudflare 公開網址到剪貼簿！");
    }).catch(() => {
        input.select();
        document.execCommand('copy');
        showToast("📋 已複製！");
    });
};

function showToast(msg) {
    let container = document.querySelector('.toast-container');
    if (!container) {
        container = document.createElement('div');
        container.className = 'toast-container';
        document.body.appendChild(container);
    }
    const toast = document.createElement('div');
    toast.className = 'toast';
    toast.textContent = msg;
    container.appendChild(toast);
    setTimeout(() => {
        toast.remove();
    }, 3500);
}


/* ==========================================================================
   FAPO AI Customer Service & Google OR-Tools CP-SAT Interactive Client
   ========================================================================== */

window.toggleAiChatWidget = function (forceState) {
    const widget = document.getElementById('aiChatWidget');
    const launcher = document.getElementById('aiChatLauncher');
    if (!widget) return;
    if (typeof forceState === 'boolean') {
        if (forceState) widget.classList.add('open');
        else widget.classList.remove('open');
    } else {
        widget.classList.toggle('open');
    }
    const isOpen = widget.classList.contains('open');
    if (launcher) launcher.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
    if (isOpen) {
        const inp = document.getElementById('aiChatInput');
        if (inp) setTimeout(() => inp.focus(), 150);
        const box = document.getElementById('aiChatMessages');
        if (box) setTimeout(() => { box.scrollTop = box.scrollHeight; }, 100);
    }
};

// Global escape key listener to close AI Chat Widget gracefully
document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' || e.keyCode === 27) {
        const widget = document.getElementById('aiChatWidget');
        if (widget && widget.classList.contains('open')) {
            window.toggleAiChatWidget(false);
        }
    }
});

window.switchAiMode = function (mode) {
    const btnChat = document.getElementById('aiTabBtnChat');
    const btnCpsat = document.getElementById('aiTabBtnCpsat');
    const panelChat = document.getElementById('aiPanelChat');
    const panelCpsat = document.getElementById('aiPanelCpsat');
    if (!panelChat || !panelCpsat) return;

    if (mode === 'cpsat') {
        btnChat.classList.remove('active');
        btnCpsat.classList.add('active');
        panelChat.style.display = 'none';
        panelCpsat.style.display = 'flex';
    } else {
        btnCpsat.classList.remove('active');
        btnChat.classList.add('active');
        panelCpsat.style.display = 'none';
        panelChat.style.display = 'flex';
    }
};

function formatAiMarkdown(text) {
    return String(text || '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/^###\s+(.+)$/gm, '<div style="font-weight:800;color:#991b1b;font-size:0.95rem;margin:8px 0 4px 0;">$1</div>')
        .replace(/^[-•]\s+(.+)$/gm, '<div style="padding-left:12px;text-indent:-10px;margin:2px 0;">• $1</div>')
        .replace(/\[(.*?)\]\((https?:\/\/[^\s\)]+|\/[^\s\)]+)\)/g, '<a href="$2" target="_blank" rel="noopener" style="display:inline-flex;align-items:center;gap:4px;color:#b91c1c;background:#fff1f2;padding:3px 9px;border-radius:6px;border:1px solid #fecdd3;font-weight:700;text-decoration:none;margin:3px 0;box-shadow:0 1px 2px rgba(0,0,0,0.05);">📋 $1 ↗</a>')
        .replace(/\*\*(.*?)\*\*/g, '<strong>$1</strong>')
        .replace(/`([^`]+)`/g, '<code style="background:rgba(182,59,46,0.1);color:var(--accent-cinnabar);padding:1px 5px;border-radius:4px;font-weight:700;">$1</code>')
        .replace(/\n/g, '<br>');
}

window.toggleAiChatExpand = function () {
    const w = document.getElementById('aiChatWidget');
    const b = document.getElementById('aiExpandBtn');
    if (!w) return;
    const expanded = w.classList.toggle('ai-expanded');
    if (b) b.textContent = expanded ? '🗗' : '⛶';
};

window.resetAiChatConversation = function () {
    const box = document.getElementById('aiChatMessages');
    window.fapoChatHistory = [];
    try { sessionStorage.removeItem('fapo_chat_history'); } catch (e) {}
    if (box) {
        const firstMsg = box.querySelector('.ai-msg-bot');
        box.innerHTML = '';
        if (firstMsg) box.appendChild(firstMsg);
    }
};

window.sendAiQuickPrompt = function (promptText) {
    if (promptText.includes('LINE') || promptText.includes('開啟 LINE')) {
        window.open('https://line.me/R/ti/p/@884klius', '_blank');
        return;
    }
    if (promptText.includes('留下電話') || promptText.includes('留電話')) {
        window.focusAiPhoneInput();
        return;
    }
    if (promptText.includes('即時諮詢與快速估價') || promptText.includes('線上估價單') || promptText.includes('前往快速估價')) {
        window.open('https://www.fapolu.com.tw/#contact', '_blank');
        return;
    }
    const inp = document.getElementById('aiChatInput');
    if (inp) {
        inp.value = promptText;
        sendAiChatMessage();
    }
};

window.focusAiPhoneInput = function () {
    const inp = document.getElementById('aiChatInput');
    if (inp) {
        inp.value = '我的聯絡電話是：';
        inp.focus();
        inp.setSelectionRange(inp.value.length, inp.value.length);
    }
};

// Initialize multi-turn conversation memory & session ID
if (!window.fapoChatHistory) {
    try {
        window.fapoChatHistory = JSON.parse(sessionStorage.getItem('fapo_chat_history') || '[]');
    } catch (e) {
        window.fapoChatHistory = [];
    }
}
if (!window.fapoChatSessionId) {
    try {
        window.fapoChatSessionId = sessionStorage.getItem('fapo_chat_sid') || ('SES-' + Date.now().toString(36) + '-' + Math.random().toString(36).substr(2, 5));
        sessionStorage.setItem('fapo_chat_sid', window.fapoChatSessionId);
    } catch (e) {
        window.fapoChatSessionId = 'SES-' + Date.now();
    }
}

window.sendAiChatMessage = function (retryText) {
    const inp = document.getElementById('aiChatInput');
    const box = document.getElementById('aiChatMessages');
    if (!box) return;

    const text = (typeof retryText === 'string') ? retryText : (inp ? inp.value.trim() : '');
    if (!text) return;
    if (inp && typeof retryText !== 'string') inp.value = '';

    // Record user turn in multi-turn history
    if (typeof retryText !== 'string') {
        window.fapoChatHistory.push({
            role: 'user',
            content: text,
            timestamp: new Date().toISOString()
        });
        if (window.fapoChatHistory.length > 20) {
            window.fapoChatHistory = window.fapoChatHistory.slice(-20);
        }
        try { sessionStorage.setItem('fapo_chat_history', JSON.stringify(window.fapoChatHistory)); } catch (e) {}

        const userDiv = document.createElement('div');
        userDiv.className = 'ai-msg ai-msg-user';
        userDiv.innerHTML = `<div class="ai-msg-bubble">${formatAiMarkdown(text)}</div>`;
        box.appendChild(userDiv);
        box.scrollTop = box.scrollHeight;
    }

    // Append loading bubble
    const botDiv = document.createElement('div');
    botDiv.className = 'ai-msg ai-msg-bot';
    botDiv.innerHTML = `<div class="ai-msg-bubble" style="display:flex;align-items:center;gap:10px;"><span class="ai-typing-dots"><span></span><span></span><span></span></span><span style="font-size:0.84rem;color:#64748b;font-weight:600;">業務工程師正在分析規格與算料...</span></div>`;
    box.appendChild(botDiv);
    box.scrollTop = box.scrollHeight;

    const currentLang = window.getCurrentLanguage ? window.getCurrentLanguage() : 'zh-TW';

    function doFetch(attemptsLeft) {
        fetch('/api_ai_consult.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                message: text,
                history: window.fapoChatHistory,
                session_id: window.fapoChatSessionId,
                lang: currentLang
            })
        })
            .then(r => {
                if (!r.ok) {
                    return r.json().catch(() => ({ reply: null })).then(errData => {
                        throw new Error(errData.reply || ('HTTP ' + r.status));
                    });
                }
                return r.json();
            })
            .then(data => {
                // Record assistant turn in multi-turn history
                if (data && data.reply) {
                    window.fapoChatHistory.push({
                        role: 'assistant',
                        content: data.reply,
                        timestamp: new Date().toISOString()
                    });
                    if (window.fapoChatHistory.length > 20) {
                        window.fapoChatHistory = window.fapoChatHistory.slice(-20);
                    }
                    try { sessionStorage.setItem('fapo_chat_history', JSON.stringify(window.fapoChatHistory)); } catch (e) {}
                }

                let html = `<div class="ai-msg-bubble">${formatAiMarkdown(data.reply || '')}`;

                // Render Aluminum Weight Calculator Card if present
                if (data.weight_card && data.weight_card.total_kg) {
                    const wc = data.weight_card;
                    const safeCartSpec = `${wc.alloy} ${wc.spec_text} × ${wc.qty}${wc.qty_unit}（理論總重約 ${wc.total_kg} kg）`.replace(/'/g, "\\'");
                    html += `
                    <div class="ai-weight-card">
                        <div style="display:flex;justify-content:space-between;align-items:center;gap:6px;flex-wrap:wrap;">
                            <strong style="color:#92400e;font-size:0.88rem;">⚖️ 鋁材理論重量精算卡</strong>
                            <span style="font-size:0.72rem;background:#fef3c7;color:#b45309;padding:2px 8px;border-radius:999px;font-weight:700;">比重 ${wc.density}</span>
                        </div>
                        <div style="font-size:0.8rem;color:#57534e;margin-top:4px;">${wc.alloy} · ${wc.spec_text}</div>
                        <div class="ai-weight-grid">
                            <div class="ai-weight-cell"><small>單${wc.qty_unit}重</small><strong>${wc.unit_kg} kg</strong></div>
                            <div class="ai-weight-cell"><small>需求數量</small><strong>${wc.qty} ${wc.qty_unit}</strong></div>
                            <div class="ai-weight-cell" style="background:#fef3c7;"><small>預估總重</small><strong style="color:#a62c22;">${wc.total_kg} kg</strong></div>
                        </div>
                        <button type="button" onclick="if(window.addToInquiryCart){addToInquiryCart('ai_weight','${wc.alloy}','${safeCartSpec}',this);}else{window.open('/#contact','_blank');}" style="width:100%;padding:7px 12px;background:#b45309;color:#fff;border:none;border-radius:8px;font-size:0.8rem;font-weight:700;cursor:pointer;">🛒 一鍵帶入詢價單索取含運報價</button>
                    </div>`;
                }

                // Timestamp + AI Engine Pill
                const nowTimeStr = new Date().toLocaleTimeString('zh-TW', { hour: '2-digit', minute: '2-digit', hour12: false });
                const engTag = data.ai_engine === 'groq' ? '<span class="ai-engine-pill">⚡ AI 極速分析</span>' : (data.ai_engine === 'gemini' ? '<span class="ai-engine-pill">✨ AI 智慧分析</span>' : '');
                html += `<div class="ai-msg-time"><span>${nowTimeStr}</span>${engTag}</div>`;

                                // Dynamic interactive recommendation chips
                if (data.chips && data.chips.length > 0) {
                    html += `<div class="ai-interactive-chips" style="display:flex;flex-wrap:wrap;gap:6px;margin-top:10px;">`;
                    data.chips.forEach(c => {
                        const safeC = c.replace(/'/g, "\\'");
                        const isQuotation = c.includes('估價') || c.includes('contact') || c.includes('線上估價');
                        const isLine = c.includes('LINE');
                        let btnStyle;
                        if (isLine) {
                            btnStyle = "background:linear-gradient(135deg, #06c755 0%, #059669 100%);color:#ffffff;border:none;padding:5px 13px;border-radius:12px;font-size:0.75rem;cursor:pointer;font-weight:700;box-shadow:0 2px 6px rgba(6,199,85,0.3);transition:all 0.15s;";
                        } else if (isQuotation) {
                            btnStyle = "background:linear-gradient(135deg, #b91c1c 0%, #991b1b 100%);color:#ffffff;border:none;padding:5px 12px;border-radius:12px;font-size:0.75rem;cursor:pointer;font-weight:700;box-shadow:0 2px 5px rgba(185,28,28,0.25);transition:all 0.15s;";
                        } else {
                            btnStyle = "background:#f8fafc;color:#1e293b;border:1px solid #cbd5e1;padding:4px 10px;border-radius:12px;font-size:0.75rem;cursor:pointer;transition:all 0.15s;";
                        }
                        html += `<button type="button" class="ai-spec-mini-btn" style="${btnStyle}" onmouseover="this.style.opacity='0.9'" onmouseout="this.style.opacity='1.0'" onclick="sendAiQuickPrompt('${safeC}')">${c}</button>`;
                    });
                    html += `</div>`;
                }

                // Render prominent LINE Handover Card if triggered
                if (data.line_transfer) {
                    const lineUrl = data.line_oa_url || 'https://line.me/R/ti/p/@884klius';
                    html += `
                    <div class="ai-line-handover-box" style="margin-top:12px; padding:12px 14px; background:#f0fdf4; border:1.5px solid #22c55e; border-radius:10px; display:flex; flex-direction:column; gap:8px;">
                        <div style="display:flex; align-items:center; gap:8px; font-weight:700; color:#15803d; font-size:0.92rem;">
                            <span style="font-size:1.25rem;">🟢</span> 法寶 LINE 官方帳號 · 業務工程師在線
                        </div>
                        <div style="font-size:0.8rem; color:#166534; line-height:1.4;">
                            值班業務手機端已同步就位！點擊下方按鈕即可開啟 LINE 1 對 1 即時洽詢、傳送圖面或詢價：
                        </div>
                        <div style="display:flex; gap:8px; flex-wrap:wrap; margin-top:4px;">
                            <a href="${lineUrl}" target="_blank" rel="noopener" style="display:inline-flex; align-items:center; justify-content:center; gap:6px; flex:1; min-width:170px; padding:8px 14px; background:#06c755; color:#ffffff; font-weight:700; border-radius:6px; text-decoration:none; box-shadow:0 2px 6px rgba(6,199,85,0.25); font-size:0.85rem;">
                                💬 開啟 LINE 與專員對話
                            </a>
                            <button type="button" onclick="focusAiPhoneInput()" style="display:inline-flex; align-items:center; justify-content:center; gap:6px; padding:8px 12px; background:#ffffff; color:#0f172a; font-weight:700; border:1px solid #cbd5e1; border-radius:6px; cursor:pointer; font-size:0.82rem;">
                                📞 留下電話由專員致電
                            </button>
                        </div>
                    </div>`;
                }

                if (data.specs && data.specs.length > 0) {
                    html += `<div class="ai-spec-cards">`;
                    data.specs.forEach(s => {
                        const safeSpec = `${s.category} ${s.material} ${s.dimension || ''} ${s.size || ''}`.replace(/'/g, "\\'");
                        html += `
                        <div class="ai-spec-mini-card">
                            <div class="ai-spec-mini-info">
                                <strong>${s.material} · ${s.dimension || '-'}</strong>
                                <span>${s.category} (${s.size || '常備規格'})</span>
                            </div>
                            <button type="button" class="ai-spec-mini-btn" onclick="addSpecToQuote('${safeSpec}')">＋詢價</button>
                        </div>
                    `;
                    });
                    html += `</div>`;
                }

                if (data.cutting_plan && data.cutting_plan.success) {
                    const p = data.cutting_plan;
                    const quoteSummary = `[最佳化裁切需求] 母材 ${p.stock_length_mm}mm 共需 ${p.total_bars_used} 支 (利用率 ${p.overall_utilization_pct}%): ` +
                        p.bars_plan.map(b => `第${b.bar_no}支(${b.cuts_summary})`).join('；');
                    const safeQuote = quoteSummary.replace(/'/g, "\\'");
                    html += `
                    <div style="margin-top:10px;">
                        <button type="button" class="ai-spec-mini-btn" style="width:100%;padding:7px;" onclick="addSpecToQuote('${safeQuote}')">
                            📋 將此最佳裁切方案加入詢價單
                        </button>
                    </div>
                `;
                }

                const voiceText = data.voice_script || (data.reply || '').replace(/[*`#|•📍✅📦🧮📋💡☎️🤝]/g, '').replace(/\[.*?\]\(.*?\)/g, '').trim().substring(0, 300);
                const safeVoiceText = voiceText.replace(/'/g, "\\'").replace(/"/g, '&quot;').replace(/\n/g, ' ');
                html += `
                <div style="margin-top:8px;">
                    <button type="button" class="ai-bubble-audio-btn" onclick="readAloudText('${safeVoiceText}', this)" title="播放擬人化語音解說">
                        🔊 聽取 AI 語音解說
                    </button>
                </div>
            `;

                html += `</div>`;
                botDiv.innerHTML = html;
                box.scrollTop = box.scrollHeight;
            })
            .catch(err => {
                if (attemptsLeft > 0) {
                    botDiv.innerHTML = `<div class="ai-msg-bubble">🔄 雲端引擎喚醒中，正在為您自動重試 (倒數 5 秒)...</div>`;
                    box.scrollTop = box.scrollHeight;
                    setTimeout(() => {
                        botDiv.innerHTML = `<div class="ai-msg-bubble">⏳ 正在再次發送請求...</div>`;
                        doFetch(attemptsLeft - 1);
                    }, 5000);
                } else {
                    const escapedText = text.replace(/'/g, "\\'");
                    botDiv.innerHTML = `
                    <div class="ai-msg-bubble" style="border-left: 3px solid #e74c3c;">
                        ⚠️ 雲端運算伺服器可能正在休眠重啟中，請稍候片刻。<br>
                        <button type="button" class="ai-spec-mini-btn" style="margin-top:8px;padding:6px 12px;background:var(--accent-cinnabar);color:#fff;" onclick="this.closest('.ai-msg').remove(); window.sendAiChatMessage('${escapedText}');">
                            🔄 點擊此處立即重試
                        </button>
                    </div>
                `;
                    box.scrollTop = box.scrollHeight;
                }
            });
    }

    doFetch(1);
};

window.addCpsatDemandRow = function () {
    const list = document.getElementById('cpsatDemandList');
    if (!list) return;
    const row = document.createElement('div');
    row.className = 'cpsat-demand-row';
    row.innerHTML = `
        <input type="number" class="cpsat-len-input" value="500" placeholder="長度 mm" min="10">
        <span>×</span>
        <input type="number" class="cpsat-qty-input" value="2" placeholder="支數" min="1">
        <button type="button" class="cpsat-del-btn" onclick="this.parentElement.remove()">✕</button>
    `;
    list.appendChild(row);
};

window.runInteractiveCpsatSolver = function () {
    const stockLen = parseInt(document.getElementById('cpsatStockLen')?.value || '3000', 10);
    const kerf = parseInt(document.getElementById('cpsatKerf')?.value || '3', 10);
    const rows = document.querySelectorAll('#cpsatDemandList .cpsat-demand-row');
    const resBox = document.getElementById('cpsatResultBox');
    const solveBtn = document.getElementById('cpsatSolveBtn');

    if (!resBox) return;

    const demands = [];
    rows.forEach(r => {
        const l = parseInt(r.querySelector('.cpsat-len-input')?.value || '0', 10);
        const q = parseInt(r.querySelector('.cpsat-qty-input')?.value || '0', 10);
        if (l > 0 && q > 0) demands.push({ length: l, qty: q });
    });

    resBox.style.display = 'block';
    resBox.innerHTML = `⏳ 正在執行最佳化下料運算...`;
    if (solveBtn) solveBtn.disabled = true;

    fetch('/api/ai/cutting-stock', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            stock_length_mm: stockLen,
            kerf_mm: kerf,
            demands: demands
        })
    })
        .then(r => r.json())
        .then(plan => {
            if (solveBtn) solveBtn.disabled = false;
            if (!plan.success) {
                resBox.innerHTML = `<div style="color:#b91c1c;font-weight:700;">❌ ${plan.error || '求解失敗'}</div>`;
                return;
            }

            let barsHtml = '';
            const colorPalette = ['#b83b26', '#1d4ed8', '#059669', '#d97706', '#7c3aed', '#0891b2', '#c026d3'];

            plan.bars_plan.forEach(b => {
                const stockL = plan.stock_length_mm;
                let svgElements = '';

                // Background track representing the mother standard bar
                svgElements += `<rect x="0" y="2" width="1000" height="38" rx="4" fill="#f8fafc" stroke="#cbd5e1" stroke-width="1.2" />`;

                if (b.segments && b.segments.length > 0) {
                    b.segments.forEach(seg => {
                        const x = (seg.start_mm / stockL) * 1000;
                        const w = Math.max(1.2, (seg.length_mm / stockL) * 1000);
                        if (seg.type === 'piece') {
                            const col = colorPalette[Math.abs(seg.length_mm * 11 + seg.index) % colorPalette.length];
                            svgElements += `
                            <g class="cpsat-svg-piece">
                                <rect x="${x.toFixed(1)}" y="4" width="${w.toFixed(1)}" height="34" rx="2" fill="${col}">
                                    <title>工件 #${seg.index}：長度 ${seg.length_mm} mm (位置 ${seg.start_mm} ~ ${seg.end_mm} mm)</title>
                                </rect>
                                ${w > 36 ? `<text x="${(x + w / 2).toFixed(1)}" y="25" fill="#ffffff" font-size="11" font-weight="700" text-anchor="middle" pointer-events="none">${seg.length_mm}</text>` : ''}
                            </g>
                        `;
                        } else if (seg.type === 'kerf') {
                            const kw = Math.max(1.8, w);
                            svgElements += `
                            <rect x="${x.toFixed(1)}" y="2" width="${kw.toFixed(1)}" height="38" fill="#ef4444">
                                <title>鋸縫損耗：${seg.length_mm} mm</title>
                            </rect>
                        `;
                        } else if (seg.type === 'remnant') {
                            svgElements += `
                            <g class="cpsat-svg-remnant">
                                <rect x="${x.toFixed(1)}" y="4" width="${w.toFixed(1)}" height="34" rx="2" fill="rgba(148,163,184,0.2)" stroke="#94a3b8" stroke-dasharray="3,2">
                                    <title>可用餘料：${seg.length_mm} mm (${((seg.length_mm / stockL) * 100).toFixed(1)}%)</title>
                                </rect>
                                ${w > 45 ? `<text x="${(x + w / 2).toFixed(1)}" y="25" fill="#475569" font-size="10" font-weight="700" text-anchor="middle" pointer-events="none">餘 ${seg.length_mm}mm</text>` : ''}
                            </g>
                        `;
                        }
                    });
                } else {
                    let segsHtml = '';
                    b.cuts.forEach((c, idx) => {
                        const pct = Math.max(8, Math.round(((c.length * c.count) / plan.stock_length_mm) * 100));
                        const bgColors = ['#a83327', '#b87b28', '#2b5b84', '#3d7a5a'];
                        const bg = bgColors[idx % bgColors.length];
                        segsHtml += `<div class="cpsat-seg" style="width:${pct}%;background:${bg};" title="${c.label}">${c.length}×${c.count}</div>`;
                    });
                    if (b.remnant_mm > 0) {
                        const remPct = Math.max(6, Math.round((b.remnant_mm / plan.stock_length_mm) * 100));
                        segsHtml += `<div class="cpsat-seg-rem" style="width:${remPct}%;" title="餘料 ${b.remnant_mm}mm">餘${b.remnant_mm}</div>`;
                    }
                    svgElements = segsHtml;
                }

                barsHtml += `
                <div style="margin-bottom:12px;">
                    <div style="display:flex;justify-content:space-between;align-items:center;font-weight:700;font-size:0.78rem;margin-bottom:3px;">
                        <span>母材 #${b.bar_no}：${b.cuts_summary}</span>
                        <span style="color:var(--accent-cinnabar);background:rgba(182,59,46,0.08);padding:2px 6px;border-radius:4px;">利用率 ${b.utilization_pct}% (餘 ${b.remnant_mm}mm)</span>
                    </div>
                    <div class="cpsat-svg-wrap">
                        <svg class="cpsat-svg-bar" viewBox="0 0 1000 44" preserveAspectRatio="none">
                            ${svgElements}
                        </svg>
                        <div style="display:flex;justify-content:space-between;font-size:9px;color:#94a3b8;font-family:monospace;margin-top:2px;padding:0 2px;">
                            <span>0 mm</span>
                            <span style="color:#ef4444;">紅線: 鋸縫 ${plan.kerf_mm}mm</span>
                            <span>${stockL} mm (滿料)</span>
                        </div>
                    </div>
                </div>
            `;
            });

            const quoteSummary = `[最佳化裁切需求] 母材 ${plan.stock_length_mm}mm 共需 ${plan.total_bars_used} 支 (利用率 ${plan.overall_utilization_pct}%): ` +
                plan.bars_plan.map(b => `第${b.bar_no}支(${b.cuts_summary})`).join('；');
            const safeQuote = quoteSummary.replace(/'/g, "\'");

            const speechComm = plan.speech_commentary || `母材 ${plan.stock_length_mm}mm 最少需用 ${plan.total_bars_used} 支，材料利用率達 ${plan.overall_utilization_pct}%。`;
            const safeCommentary = speechComm.replace(/'/g, "\\'").replace(/"/g, '&quot;').replace(/\n/g, ' ');

            resBox.innerHTML = `
            <div style="margin-bottom:10px;border-bottom:1px solid rgba(180,160,120,0.35);padding-bottom:8px;">
                <div style="font-weight:800;color:var(--accent-cinnabar);font-size:0.86rem;">
                    ✅ ${plan.solver_status}（耗時 ${plan.solve_time_ms} ms）
                </div>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:6px;margin-top:6px;">
                    <div>最少需用母材：<strong>${plan.total_bars_used} 支</strong></div>
                    <div>總材料利用率：<strong>${plan.overall_utilization_pct}%</strong></div>
                    <div>總裁切段數：<strong>${plan.total_pieces_cut} 支</strong></div>
                    <div>總餘料長度：<strong>${plan.total_remnant_mm} mm</strong></div>
                </div>
            </div>
            <button type="button" class="ai-bubble-audio-btn" style="width:100%;justify-content:center;padding:8px;background:var(--accent-cinnabar);color:#ffffff;border-color:var(--accent-cinnabar);font-size:0.8rem;margin-bottom:10px;" onclick="readAloudText('${safeCommentary}', this)">
                🔊 聽取 AI 工程師解說排版方案
            </button>
            ${barsHtml}
            <div style="display:flex;flex-direction:column;gap:6px;margin-top:8px;">
                <button type="button" class="ai-spec-mini-btn" style="width:100%;padding:8px;" onclick="addSpecToQuote('${safeQuote}')">
                    📋 將此最佳裁切明細帶入詢價單
                </button>
                <button type="button" class="ai-spec-mini-btn" style="width:100%;padding:8px;background:#1e293b;color:#ffffff;" onclick="window.open('/quotation/preview?material=' + encodeURIComponent('母材 ${plan.stock_length_mm}mm 定寸最佳化裁切方案 (${plan.total_bars_used} 支)') + '&message=' + encodeURIComponent('${safeQuote}') + '&qty=${plan.total_bars_used}', '_blank')">
                    📄 匯出此裁切工單 (PDF / 列印)
                </button>
            </div>
        `;
        })
        .catch(() => {
            if (solveBtn) solveBtn.disabled = false;
            resBox.innerHTML = `<div style="color:#b91c1c;">⚠️ 求解器連線異常</div>`;
        });
};

/* ==========================================================================
   AI Voice Speech Recognition (語音輸入與對話模式)
   ========================================================================== */
let aiSpeechRecognition = null;
let isAiListening = false;

window.toggleAiVoiceRecognition = function () {
    const SpeechRec = window.SpeechRecognition || window.webkitSpeechRecognition;
    const btn = document.getElementById('aiVoiceInputBtn');
    const input = document.getElementById('aiChatInput');

    if (!SpeechRec) {
        showToast("您的瀏覽器暫未支援語音辨識，請使用文字鍵盤輸入。");
        return;
    }

    if (isAiListening && aiSpeechRecognition) {
        aiSpeechRecognition.stop();
        return;
    }

    try {
        aiSpeechRecognition = new SpeechRec();
        const curLang = (window.getCurrentLanguage ? window.getCurrentLanguage() : 'zh-TW');
        const langMap = { 'zh-TW': 'zh-TW', 'en': 'en-US', 'ja': 'ja-JP', 'ko': 'ko-KR' };
        aiSpeechRecognition.lang = langMap[curLang] || 'zh-TW';
        aiSpeechRecognition.continuous = false;
        aiSpeechRecognition.interimResults = true;

        aiSpeechRecognition.onstart = function () {
            isAiListening = true;
            if (btn) btn.classList.add('listening');
            if (input) input.placeholder = '🎙️ 正在聆聽，請說出規格或裁切尺寸...';
        };

        aiSpeechRecognition.onresult = function (e) {
            let transcript = '';
            for (let i = e.resultIndex; i < e.results.length; ++i) {
                transcript += e.results[i][0].transcript;
            }
            if (input) input.value = transcript;
        };

        aiSpeechRecognition.onerror = function (e) {
            console.warn('Speech rec error:', e);
            if (btn) btn.classList.remove('listening');
            isAiListening = false;
            if (input) input.placeholder = '輸入或以語音說出規格需求、裁切尺寸...';
        };

        aiSpeechRecognition.onend = function () {
            isAiListening = false;
            if (btn) btn.classList.remove('listening');
            if (input) {
                input.placeholder = '輸入或以語音說出規格需求、裁切尺寸...';
                if (input.value.trim().length > 0) {
                    sendAiChatMessage();
                }
            }
        };

        aiSpeechRecognition.start();
    } catch (err) {
        console.error('Failed to start speech rec:', err);
        if (btn) btn.classList.remove('listening');
        isAiListening = false;
        showToast("啟動麥克風失敗，請確認已授權瀏覽器麥克風權限");
    }
};


/* ==========================================================================
   Industrial Metal Weight & Volume Calculator
   ========================================================================== */

window.applyRoundBarPreset = function (dia, len) {
    const d1Input = document.getElementById('wtDim1');
    const lenInput = document.getElementById('wtLength');
    if (d1Input) d1Input.value = dia;
    if (lenInput && len) lenInput.value = len;
    calculateMetalWeight();
};

window.applyLengthPreset = function (len) {
    const lenInput = document.getElementById('wtLength');
    if (lenInput) lenInput.value = len;
    calculateMetalWeight();
};

window.updateWeightShapeInputs = function () {
    const shape = document.getElementById('wtShapeSelect')?.value || 'plate';
    const d1Wrap = document.getElementById('wtDim1Wrap');
    const d2Wrap = document.getElementById('wtDim2Wrap');
    const d3Wrap = document.getElementById('wtDim3Wrap');
    const d1Label = document.getElementById('wtDim1Label');
    const d2Label = document.getElementById('wtDim2Label');
    const d3Label = document.getElementById('wtDim3Label');
    const d1Input = document.getElementById('wtDim1');
    const d2Input = document.getElementById('wtDim2');
    const d3Input = document.getElementById('wtDim3');
    const lenInput = document.getElementById('wtLength');
    const presetRow = document.getElementById('wtPresetRow');
    const formulaDesc = document.getElementById('wtFormulaDesc');

    if (!d1Wrap || !d2Wrap || !d3Wrap) return;

    if (shape === 'plate') {
        d1Label.innerHTML = '<span data-i18n="calc_lbl_t">厚度 T (mm)：</span>';
        d2Wrap.style.display = '';
        d2Label.innerHTML = '<span data-i18n="calc_lbl_w">寬度 W (mm)：</span>';
        d3Wrap.style.display = 'none';
        if (presetRow) {
            presetRow.style.display = 'flex';
            presetRow.innerHTML = `
                <span style="font-size: 0.78rem; color: var(--text-muted); align-self: center;" data-i18n="calc_lbl_presets">常用板規快選：</span>
                <button type="button" class="cpsat-add-btn" onclick="applyPlatePreset(1220, 2440)">4'×8' (1220×2440)</button>
                <button type="button" class="cpsat-add-btn" onclick="applyPlatePreset(914, 1829)">3'×6' (914×1829)</button>
                <button type="button" class="cpsat-add-btn" onclick="applyPlatePreset(1524, 3048)">5'×10' (1524×3048)</button>
                <button type="button" class="cpsat-add-btn" onclick="applyPlatePreset(1000, 2000)">1m×2m (1000×2000)</button>
            `;
        }
        if (formulaDesc) formulaDesc.innerHTML = '<span data-i18n="calc_formula_plate">計算公式：厚(mm) × 寬(mm) × 長(mm) × 比重 ÷ 1,000,000</span>';
    } else if (shape === 'round_bar') {
        d1Label.innerHTML = '<span data-i18n="calc_lbl_dia">外徑 D (mm)：</span>';
        d1Input.value = '50';
        lenInput.value = '3000';
        d2Wrap.style.display = 'none';
        d3Wrap.style.display = 'none';
        if (presetRow) {
            presetRow.style.display = 'flex';
            presetRow.innerHTML = `
                <span style="font-size: 0.78rem; color: var(--text-muted); align-self: center;" data-i18n="calc_lbl_bar_presets">常用棒徑快選：</span>
                <button type="button" class="cpsat-add-btn" onclick="applyRoundBarPreset(20, 1000)">Ø20</button>
                <button type="button" class="cpsat-add-btn" onclick="applyRoundBarPreset(30, 1000)">Ø30</button>
                <button type="button" class="cpsat-add-btn" onclick="applyRoundBarPreset(50, 1000)">Ø50</button>
                <button type="button" class="cpsat-add-btn" onclick="applyRoundBarPreset(80, 1000)">Ø80</button>
                <button type="button" class="cpsat-add-btn" onclick="applyRoundBarPreset(100, 1000)">Ø100</button>
                <button type="button" class="cpsat-add-btn" onclick="applyRoundBarPreset(150, 1000)">Ø150</button>
            `;
        }
        if (formulaDesc) formulaDesc.innerHTML = '<span data-i18n="calc_formula_round">計算公式：π × (外徑/2)² × 長(mm) × 比重 ÷ 1,000,000</span>';
    } else if (shape === 'round_tube') {
        d1Label.innerHTML = '<span data-i18n="calc_lbl_od">外徑 OD (mm)：</span>';
        d1Input.value = '60';
        d2Wrap.style.display = 'none';
        d3Wrap.style.display = '';
        d3Label.innerHTML = '<span data-i18n="calc_lbl_wall">管壁厚 t (mm)：</span>';
        d3Input.value = '5';
        lenInput.value = '3000';
        if (presetRow) {
            presetRow.style.display = 'flex';
            presetRow.innerHTML = `
                <span style="font-size: 0.78rem; color: var(--text-muted); align-self: center;" data-i18n="calc_lbl_len_presets">定尺長度快選：</span>
                <button type="button" class="cpsat-add-btn" onclick="applyLengthPreset(1000)">1m (1000mm)</button>
                <button type="button" class="cpsat-add-btn" onclick="applyLengthPreset(2000)">2m (2000mm)</button>
                <button type="button" class="cpsat-add-btn" onclick="applyLengthPreset(3000)">3m (3000mm)</button>
                <button type="button" class="cpsat-add-btn" onclick="applyLengthPreset(6000)">6m (6000mm)</button>
            `;
        }
        if (formulaDesc) formulaDesc.innerHTML = '<span data-i18n="calc_formula_rtube">計算公式：π × ((外徑/2)² - (內徑/2)²) × 長(mm) × 比重 ÷ 1,000,000</span>';
    } else if (shape === 'square_bar') {
        d1Label.innerHTML = '<span data-i18n="calc_lbl_sq_w">四方邊寬 W (mm)：</span>';
        d1Input.value = '40';
        lenInput.value = '3000';
        d2Wrap.style.display = 'none';
        d3Wrap.style.display = 'none';
        if (presetRow) {
            presetRow.style.display = 'flex';
            presetRow.innerHTML = `
                <span style="font-size: 0.78rem; color: var(--text-muted); align-self: center;" data-i18n="calc_lbl_len_presets">定尺長度快選：</span>
                <button type="button" class="cpsat-add-btn" onclick="applyLengthPreset(1000)">1m</button>
                <button type="button" class="cpsat-add-btn" onclick="applyLengthPreset(2000)">2m</button>
                <button type="button" class="cpsat-add-btn" onclick="applyLengthPreset(3000)">3m</button>
                <button type="button" class="cpsat-add-btn" onclick="applyLengthPreset(4000)">4m</button>
            `;
        }
        if (formulaDesc) formulaDesc.innerHTML = '<span data-i18n="calc_formula_sqbar">計算公式：邊寬² × 長(mm) × 比重 ÷ 1,000,000</span>';
    } else if (shape === 'hex_bar') {
        d1Label.innerHTML = '<span data-i18n="calc_lbl_hex_d">六角對邊 D (mm)：</span>';
        d1Input.value = '30';
        lenInput.value = '3000';
        d2Wrap.style.display = 'none';
        d3Wrap.style.display = 'none';
        if (presetRow) {
            presetRow.style.display = 'flex';
            presetRow.innerHTML = `
                <span style="font-size: 0.78rem; color: var(--text-muted); align-self: center;" data-i18n="calc_lbl_len_presets">定尺長度快選：</span>
                <button type="button" class="cpsat-add-btn" onclick="applyLengthPreset(1000)">1m</button>
                <button type="button" class="cpsat-add-btn" onclick="applyLengthPreset(2000)">2m</button>
                <button type="button" class="cpsat-add-btn" onclick="applyLengthPreset(3000)">3m</button>
            `;
        }
        if (formulaDesc) formulaDesc.innerHTML = '<span data-i18n="calc_formula_hex">計算公式：0.866025 × 對邊² × 長(mm) × 比重 ÷ 1,000,000</span>';
    } else if (shape === 'rect_tube') {
        d1Label.innerHTML = '<span data-i18n="calc_lbl_rect_w">管寬 W (mm)：</span>';
        d1Input.value = '60';
        d2Wrap.style.display = '';
        d2Label.innerHTML = '<span data-i18n="calc_lbl_rect_h">管高 H (mm)：</span>';
        d2Input.value = '40';
        d3Wrap.style.display = '';
        d3Label.innerHTML = '<span data-i18n="calc_lbl_wall">管壁厚 t (mm)：</span>';
        d3Input.value = '3';
        lenInput.value = '3000';
        if (presetRow) presetRow.style.display = 'none';
        if (formulaDesc) formulaDesc.innerHTML = '<span data-i18n="calc_formula_rect">計算公式：(W×H - (W-2t)×(H-2t)) × 長(mm) × 比重 ÷ 1,000,000</span>';
    }
    const currentLang = window.getCurrentLanguage ? window.getCurrentLanguage() : 'zh-TW';
    if (window.applyTranslations) window.applyTranslations(currentLang);
    calculateMetalWeight();
};

window.applyPlatePreset = function (w, l) {
    const d2 = document.getElementById('wtDim2');
    const len = document.getElementById('wtLength');
    if (d2) d2.value = w;
    if (len) len.value = l;
    calculateMetalWeight();
};

window.calculateMetalWeight = function () {
    const alloyRaw = document.getElementById('wtAlloySelect')?.value || '2.70|6061';
    const density = parseFloat(alloyRaw.split('|')[0]) || 2.70;
    const shape = document.getElementById('wtShapeSelect')?.value || 'plate';
    const d1 = Math.max(0, parseFloat(document.getElementById('wtDim1')?.value || '0'));
    const d2 = Math.max(0, parseFloat(document.getElementById('wtDim2')?.value || '0'));
    const d3 = Math.max(0, parseFloat(document.getElementById('wtDim3')?.value || '0'));
    const length = Math.max(0, parseFloat(document.getElementById('wtLength')?.value || '0'));
    const qty = Math.max(1, parseInt(document.getElementById('wtQty')?.value || '1', 10));

    let areaMm2 = 0;
    if (shape === 'plate') {
        areaMm2 = d1 * d2;
    } else if (shape === 'round_bar') {
        areaMm2 = Math.PI * Math.pow(d1 / 2, 2);
    } else if (shape === 'round_tube') {
        const od = d1;
        const id = Math.max(0, od - 2 * d3);
        areaMm2 = Math.PI * (Math.pow(od / 2, 2) - Math.pow(id / 2, 2));
    } else if (shape === 'square_bar') {
        areaMm2 = d1 * d1;
    } else if (shape === 'hex_bar') {
        areaMm2 = (Math.sqrt(3) / 2) * d1 * d1;
    } else if (shape === 'rect_tube') {
        const innerW = Math.max(0, d1 - 2 * d3);
        const innerH = Math.max(0, d2 - 2 * d3);
        areaMm2 = (d1 * d2) - (innerW * innerH);
    }

    const volumeCm3 = (areaMm2 * length) / 1000.0;
    const singleKg = (areaMm2 * length * density) / 1000000.0;
    const perMeterKg = (areaMm2 * 1000.0 * density) / 1000000.0;
    const totalKg = singleKg * qty;

    const elSingle = document.getElementById('wtSingleKg');
    const elMeter = document.getElementById('wtPerMeterKg');
    const elVol = document.getElementById('wtVolumeCm3');
    const elTotal = document.getElementById('wtTotalKg');

    if (elSingle) elSingle.textContent = `${singleKg.toFixed(2)} kg`;
    if (elMeter) elMeter.textContent = `${perMeterKg.toFixed(2)} kg/m`;
    if (elVol) elVol.textContent = `${Math.round(volumeCm3).toLocaleString()} cm³`;
    if (elTotal) elTotal.textContent = `${totalKg.toFixed(2)} kg`;
};

window.addCalculatedWeightToQuote = function () {
    const alloyRaw = document.getElementById('wtAlloySelect')?.value || '2.70|6061 鋁合金';
    const alloyName = alloyRaw.split('|')[1] || '6061 鋁合金';
    const shape = document.getElementById('wtShapeSelect')?.value || 'plate';
    const d1 = document.getElementById('wtDim1')?.value || '0';
    const d2 = document.getElementById('wtDim2')?.value || '0';
    const d3 = document.getElementById('wtDim3')?.value || '0';
    const length = document.getElementById('wtLength')?.value || '0';
    const qty = document.getElementById('wtQty')?.value || '1';
    const totalTxt = document.getElementById('wtTotalKg')?.textContent || '';

    let dimStr = '';
    if (shape === 'plate') dimStr = `鋁板/扁條 厚${d1} × 寬${d2} × 長${length}mm`;
    else if (shape === 'round_bar') dimStr = `圓棒 φ${d1} × 長${length}mm`;
    else if (shape === 'round_tube') dimStr = `圓管 OD${d1} × 壁厚${d3} × 長${length}mm`;
    else if (shape === 'square_bar') dimStr = `四方條 ${d1}×${d1} × 長${length}mm`;
    else if (shape === 'hex_bar') dimStr = `六角條 對邊${d1} × 長${length}mm`;
    else if (shape === 'rect_tube') dimStr = `方矩管 ${d1}×${d2}×壁厚${d3} × 長${length}mm`;

    const summary = `[算料詢價] ${alloyName} · ${dimStr} × ${qty}件 (預估總重 ${totalTxt})`;
    if (typeof window.addSpecToQuote === 'function') {
        window.addSpecToQuote(summary);
    }
};

window.exportCalculatedWeightToPdf = function () {
    const alloyRaw = document.getElementById('wtAlloySelect')?.value || '2.70|6061 鋁合金';
    const alloyName = alloyRaw.split('|')[1] || '6061 鋁合金';
    const shape = document.getElementById('wtShapeSelect')?.value || 'plate';
    const d1 = document.getElementById('wtDim1')?.value || '0';
    const d2 = document.getElementById('wtDim2')?.value || '0';
    const d3 = document.getElementById('wtDim3')?.value || '0';
    const length = document.getElementById('wtLength')?.value || '0';
    const qty = document.getElementById('wtQty')?.value || '1';
    const singleTxt = document.getElementById('wtSingleKg')?.textContent || '—';
    const totalTxt = document.getElementById('wtTotalKg')?.textContent || '—';

    let dimStr = '';
    if (shape === 'plate') dimStr = `厚 ${d1}mm × 寬 ${d2}mm × 長 ${length}mm`;
    else if (shape === 'round_bar') dimStr = `圓棒 φ${d1}mm × 長 ${length}mm`;
    else if (shape === 'round_tube') dimStr = `圓管 外徑φ${d1}mm × 壁厚${d3}mm × 長 ${length}mm`;
    else if (shape === 'square_bar') dimStr = `四方條 ${d1}×${d1}mm × 長 ${length}mm`;
    else if (shape === 'hex_bar') dimStr = `六角條 對邊${d1}mm × 長 ${length}mm`;
    else if (shape === 'rect_tube') dimStr = `方矩管 ${d1}×${d2}mm × 壁厚${d3}mm × 長 ${length}mm`;

    const mat = `${alloyName} · ${dimStr}`;
    const msg = `需求數量 ${qty} 件，單件重量約 ${singleTxt}，整批預估總重約 ${totalTxt}。`;
    const url = `/quotation/preview?material=${encodeURIComponent(mat)}&message=${encodeURIComponent(msg)}&qty=${encodeURIComponent(qty)}&weight=${encodeURIComponent(totalTxt)}&alloy=${encodeURIComponent(alloyName)}`;
    window.open(url, '_blank');
};

/* ==========================================================================
   精美動態風格與微互動 (Dynamic Styling & Micro-Interactions)
   ========================================================================== */

function initDynamicInteractions() {
    initScrollProgressAndBackToTop();
    initStatCounters();
    initScrollReveal();
    initInteractiveTilt();
    initButtonRipple();
}

/**
 * 1. 頂部閱讀進度條與圓環返回頂端按鈕
 */
function initScrollProgressAndBackToTop() {
    const progressBar = document.getElementById('scrollProgressBar');
    const backBtn = document.getElementById('backToTopBtn');
    const ringCircle = document.getElementById('backToTopCircle');
    const circumference = 2 * Math.PI * 20; // ~125.66

    if (ringCircle) {
        ringCircle.style.strokeDasharray = `${circumference}`;
        ringCircle.style.strokeDashoffset = `${circumference}`;
    }

    function handleScroll() {
        const scrollTop = window.pageYOffset || document.documentElement.scrollTop;
        const scrollHeight = document.documentElement.scrollHeight - document.documentElement.clientHeight;
        const progress = scrollHeight > 0 ? Math.min(Math.max(scrollTop / scrollHeight, 0), 1) : 0;

        if (progressBar) {
            progressBar.style.width = `${(progress * 100).toFixed(2)}%`;
        }

        if (ringCircle) {
            const offset = circumference - (progress * circumference);
            ringCircle.style.strokeDashoffset = offset;
        }

        if (backBtn) {
            if (scrollTop > 260) {
                backBtn.classList.add('visible');
            } else {
                backBtn.classList.remove('visible');
            }
        }
    }

    window.addEventListener('scroll', handleScroll, { passive: true });
    handleScroll();

    if (backBtn) {
        backBtn.addEventListener('click', () => {
            window.scrollTo({
                top: 0,
                behavior: 'smooth'
            });
        });
    }
}

/**
 * 2. 數據指標動態跳動計數器 (Hero Stat Number Counters)
 */
function initStatCounters() {
    const counterElements = document.querySelectorAll('[data-counter-target]');
    if (!counterElements.length) return;

    if (!('IntersectionObserver' in window)) {
        counterElements.forEach(el => animateSingleCounter(el));
        return;
    }

    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting && !entry.target.dataset.counted) {
                entry.target.dataset.counted = "true";
                animateSingleCounter(entry.target);
            }
        });
    }, { threshold: 0.25 });

    counterElements.forEach(el => observer.observe(el));
}

function animateSingleCounter(el) {
    const target = parseFloat(el.getAttribute('data-counter-target')) || 0;
    const currentLang = window.currentLang || localStorage.getItem('fapo_lang') || 'zh-TW';
    let suffix = el.getAttribute('data-counter-suffix') || '';
    if (currentLang === 'en' && el.hasAttribute('data-counter-suffix-en')) {
        suffix = el.getAttribute('data-counter-suffix-en');
    } else if (currentLang === 'ja' && el.hasAttribute('data-counter-suffix-ja')) {
        suffix = el.getAttribute('data-counter-suffix-ja');
    } else if (currentLang === 'ko' && el.hasAttribute('data-counter-suffix-ko')) {
        suffix = el.getAttribute('data-counter-suffix-ko');
    }
    const prefix = el.getAttribute('data-counter-prefix') || '';
    const duration = 1600; // ms
    const startTime = performance.now();

    function update(now) {
        const elapsed = now - startTime;
        const progress = Math.min(elapsed / duration, 1);
        // Smooth ease-out cubic
        const ease = 1 - Math.pow(1 - progress, 3);
        const currentVal = Math.round(target * ease);

        const formatted = currentVal >= 1000 ? currentVal.toLocaleString('en-US') : currentVal;
        const displaySuffix = (suffix && !suffix.startsWith('+') && !suffix.startsWith('%')) ? ` ${suffix}` : suffix;
        el.textContent = `${prefix}${formatted}${displaySuffix}`;

        if (progress < 1) {
            requestAnimationFrame(update);
        } else {
            const finalVal = target >= 1000 ? target.toLocaleString('en-US') : target;
            el.textContent = `${prefix}${finalVal}${displaySuffix}`;
        }
    }

    requestAnimationFrame(update);
}

/**
 * 3. 視窗滾動平滑淡入 (Scroll-Reveal Stagger Animation)
 */
function initScrollReveal() {
    if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        document.querySelectorAll('.reveal-on-scroll').forEach(el => el.classList.add('is-revealed'));
        return;
    }

    // Auto mark cards and headers if not marked
    const revealTargets = document.querySelectorAll(
        '.reveal-on-scroll, .section-header, .glass-card:not(.hero-preview-card):not(.ai-chat-widget):not(.modal-content), .product-card, .network-card, .case-card, .calc-card'
    );

    revealTargets.forEach(el => {
        if (!el.classList.contains('reveal-on-scroll')) {
            el.classList.add('reveal-on-scroll');
        }
    });

    if (!('IntersectionObserver' in window)) {
        revealTargets.forEach(el => el.classList.add('is-revealed'));
        return;
    }

    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('is-revealed');
                observer.unobserve(entry.target);
            }
        });
    }, {
        threshold: 0.08,
        rootMargin: '0px 0px -30px 0px'
    });

    revealTargets.forEach(el => observer.observe(el));
}

/**
 * 4. 3D 擬真鋁合金卡片微傾斜 (Interactive 3D Card Tilt)
 */
function initInteractiveTilt() {
    if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    if (window.innerWidth < 992) return; // Desktop only for smooth performance

    const tiltTargets = document.querySelectorAll('.hero-preview-card, .product-card, .calc-card');
    tiltTargets.forEach(card => {
        let bounds = null;
        let rafId = null;

        card.addEventListener('mouseenter', () => {
            bounds = card.getBoundingClientRect();
            card.style.transition = 'transform 0.12s ease-out, box-shadow 0.25s ease';
        });

        card.addEventListener('mousemove', (e) => {
            if (!bounds) bounds = card.getBoundingClientRect();
            if (rafId) cancelAnimationFrame(rafId);
            rafId = requestAnimationFrame(() => {
                const mouseX = e.clientX - bounds.left;
                const mouseY = e.clientY - bounds.top;
                const pctX = (mouseX / bounds.width) - 0.5;
                const pctY = (mouseY / bounds.height) - 0.5;
                const tiltX = (pctY * -8).toFixed(2);
                const tiltY = (pctX * 8).toFixed(2);
                card.style.transform = `perspective(1000px) rotateX(${tiltX}deg) rotateY(${tiltY}deg) translateY(-4px) scale3d(1.012, 1.012, 1.012)`;
            });
        });

        card.addEventListener('mouseleave', () => {
            if (rafId) cancelAnimationFrame(rafId);
            bounds = null;
            card.style.transition = 'transform 0.45s cubic-bezier(0.16, 1, 0.3, 1), box-shadow 0.3s ease';
            card.style.transform = 'perspective(1000px) rotateX(0deg) rotateY(0deg) translateY(0) scale3d(1, 1, 1)';
        });
    });
}

/**
 * 5. 按鈕點擊材質水波光暈 (Button Click Ripple Wave)
 */
function initButtonRipple() {
    document.addEventListener('click', (e) => {
        const btn = e.target.closest('.btn, .btn-primary, .btn-outline, .btn-read-tts, .chip, .subpage-pill');
        if (!btn) return;

        const rect = btn.getBoundingClientRect();
        const diameter = Math.max(rect.width, rect.height);
        const radius = diameter / 2;

        const ripple = document.createElement('span');
        ripple.className = 'btn-ripple-wave';
        ripple.style.width = ripple.style.height = `${diameter}px`;
        ripple.style.left = `${e.clientX - rect.left - radius}px`;
        ripple.style.top = `${e.clientY - rect.top - radius}px`;

        const prevRipple = btn.querySelector('.btn-ripple-wave');
        if (prevRipple) prevRipple.remove();

        btn.appendChild(ripple);
        setTimeout(() => {
            ripple.remove();
        }, 650);
    });
}

// Multi-Language Dynamic Dock Voice Adaptation & Counter Sync
window.addEventListener('fapo-language-changed', (e) => {
    const lang = (e.detail && e.detail.lang) || 'zh-TW';

    // Re-render stat counters with correct localized suffixes
    document.querySelectorAll('[data-counter-target]').forEach(el => {
        const target = parseFloat(el.getAttribute('data-counter-target')) || 0;
        let suffix = el.getAttribute('data-counter-suffix') || '';
        if (lang === 'en' && el.hasAttribute('data-counter-suffix-en')) {
            suffix = el.getAttribute('data-counter-suffix-en');
        } else if (lang === 'ja' && el.hasAttribute('data-counter-suffix-ja')) {
            suffix = el.getAttribute('data-counter-suffix-ja');
        } else if (lang === 'ko' && el.hasAttribute('data-counter-suffix-ko')) {
            suffix = el.getAttribute('data-counter-suffix-ko');
        }
        const prefix = el.getAttribute('data-counter-prefix') || '';
        const finalVal = target >= 1000 ? target.toLocaleString('en-US') : target;
        const displaySuffix = (suffix && !suffix.startsWith('+') && !suffix.startsWith('%')) ? ` ${suffix}` : suffix;
        el.textContent = `${prefix}${finalVal}${displaySuffix}`;
    });

    // Re-render Inquiry Cart UI and buttons in current language
    if (typeof window.renderInquiryCartUI === 'function') {
        window.renderInquiryCartUI();
    }

    const voiceSelect = document.getElementById('dockVoiceSelect');
    if (!voiceSelect) return;

    if (lang === 'en') {
        voiceSelect.innerHTML = `
            <option value="en-US-JennyNeural" selected>🎙️ Jenny (Clear Female)</option>
            <option value="en-US-GuyNeural">🎙️ Guy (Professional Male)</option>
        `;
        audioTourState.voice = 'en-US-JennyNeural';
    } else if (lang === 'ja') {
        voiceSelect.innerHTML = `
            <option value="ja-JP-NanamiNeural" selected>🎙️ 七海 (落ち着いた女性)</option>
            <option value="ja-JP-KeitaNeural">🎙️ 圭太 (信頼の男性)</option>
        `;
        audioTourState.voice = 'ja-JP-NanamiNeural';
    } else if (lang === 'ko') {
        voiceSelect.innerHTML = `
            <option value="ko-KR-SunHiNeural" selected>🎙️ 선희 (차분한 여성)</option>
            <option value="ko-KR-InJoonNeural">🎙️ 인준 (신뢰의 남성)</option>
        `;
        audioTourState.voice = 'ko-KR-SunHiNeural';
    } else {
        voiceSelect.innerHTML = `
            <option value="zen-male" selected>🎙️ 沉穩專業男聲</option>
            <option value="zen-female">🎙️ 溫潤柔和女聲</option>
            <option value="zh-TW-HsiaoChenNeural">🎙️ 現代俐落女聲</option>
        `;
        audioTourState.voice = 'zen-male';
    }

    if (window.updateSubpageCrumbAndPager) {
        window.updateSubpageCrumbAndPager(window.CURRENT_PAGE_ID || 'hero');
    }

    if (typeof updateTourChaptersDropdown === 'function') {
        updateTourChaptersDropdown(lang);
    }

    if (audioTourState.isPlaying) {
        selectChapter(audioTourState.currentChapter, true);
    } else {
        try {
            audioTourState.audio.pause();
            audioTourState.audio.removeAttribute('src');
            if ('speechSynthesis' in window) window.speechSynthesis.cancel();
        } catch (_) {}
    }
});

/* ==========================================================================
   Google OR-Tools CP-SAT Cutting Stock Optimization Engineering Workbench
   ========================================================================== */
window.applyCpsatPreset = function (type) {
    const stockInput = document.getElementById('wbStockLen');
    const kerfInput = document.getElementById('wbKerf');
    const list = document.getElementById('wbDemandList');
    if (!stockInput || !kerfInput || !list) return;

    let stock = 3000;
    let kerf = 3;
    let rows = [];

    if (type === 'aerospace') {
        stock = 3000;
        kerf = 3;
        rows = [
            { len: 800, qty: 3 },
            { len: 550, qty: 4 },
            { len: 420, qty: 5 }
        ];
    } else if (type === 'long_bar') {
        stock = 6000;
        kerf = 3;
        rows = [
            { len: 1250, qty: 4 },
            { len: 850, qty: 3 },
            { len: 400, qty: 6 }
        ];
    } else if (type === 'custom') {
        stock = 4000;
        kerf = 2.5;
        rows = [
            { len: 950, qty: 3 },
            { len: 620, qty: 4 },
            { len: 310, qty: 5 }
        ];
    }

    stockInput.value = stock;
    kerfInput.value = kerf;
    list.replaceChildren();
    rows.forEach(r => window.addWbDemandRow(r.len, r.qty));

    // Automatically trigger calculation for real-time responsiveness
    window.runWorkbenchCpsatSolver();
};

window.addWbDemandRow = function (len = 600, qty = 2) {
    const list = document.getElementById('wbDemandList');
    if (!list) return;
    const row = document.createElement('div');
    row.className = 'wb-demand-row';
    row.style.cssText = 'display: flex; gap: 10px; align-items: center;';
    row.innerHTML = `
        <input type="number" class="wb-len-input" value="${len}" min="10" placeholder="長度 mm" style="flex: 2; padding: 9px 12px; border-radius: 8px; border: 1px solid var(--border-subtle); font-weight: 600;">
        <input type="number" class="wb-qty-input" value="${qty}" min="1" placeholder="支數" style="flex: 1; padding: 9px 12px; border-radius: 8px; border: 1px solid var(--border-subtle); font-weight: 600;">
        <button type="button" class="btn-outline" onclick="this.parentElement.remove()" style="padding: 8px 12px; border-color: #ef4444; color: #ef4444; border-radius: 8px; cursor: pointer;" title="刪除此列">✕</button>
    `;
    list.appendChild(row);
};

window.runWorkbenchCpsatSolver = function () {
    const stockLen = parseInt(document.getElementById('wbStockLen')?.value || '3000', 10);
    const kerf = parseFloat(document.getElementById('wbKerf')?.value || '3');
    const rows = document.querySelectorAll('#wbDemandList .wb-demand-row');
    const resBox = document.getElementById('wbResultBox');
    const solveBtn = document.getElementById('wbSolveBtn');

    if (!resBox) return;

    const demands = [];
    rows.forEach(r => {
        const l = parseInt(r.querySelector('.wb-len-input')?.value || '0', 10);
        const q = parseInt(r.querySelector('.wb-qty-input')?.value || '0', 10);
        if (l > 0 && q > 0) demands.push({ length: l, qty: q });
    });

    if (demands.length === 0) {
        resBox.style.display = 'block';
        resBox.innerHTML = `<div style="color:#b91c1c;font-weight:700;padding:12px;background:#fef2f2;border-radius:8px;">⚠️ 請至少填寫一組有效的裁切尺寸與數量！</div>`;
        return;
    }

    resBox.style.display = 'block';
    resBox.innerHTML = `
        <div style="text-align: center; padding: 24px; color: var(--text-secondary);">
            <div style="font-size: 2rem; margin-bottom: 8px; animation: spin 1s infinite linear;">⚙️</div>
            <strong style="color: var(--text-primary); font-size: 1rem;">AI 求解器運算中...</strong>
            <p style="font-size: 0.85rem; margin-top: 4px;">正在建立整數線性約束模型，計算全局最少母材數與餘料最小化排版...</p>
        </div>
    `;
    if (solveBtn) solveBtn.disabled = true;

    fetch('/api/ai/cutting-stock', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            stock_length_mm: stockLen,
            kerf_mm: kerf,
            demands: demands
        })
    })
        .then(r => r.json())
        .then(plan => {
            if (solveBtn) solveBtn.disabled = false;
            if (!plan.success) {
                resBox.innerHTML = `<div style="color:#b91c1c;font-weight:700;padding:14px;background:#fef2f2;border-radius:8px;">❌ 求解失敗：${plan.error || '無可行解或參數超出邊界'}</div>`;
                return;
            }

            let barsHtml = '';
            const colorPalette = ['#b83b26', '#1d4ed8', '#059669', '#d97706', '#7c3aed', '#0891b2', '#c026d3', '#2563eb', '#0d9488'];

            plan.bars_plan.forEach(b => {
                const stockL = plan.stock_length_mm;
                let svgElements = '';

                // Background track representing the mother standard bar
                svgElements += `<rect x="0" y="2" width="1000" height="38" rx="4" fill="#f8fafc" stroke="#cbd5e1" stroke-width="1.2" />`;

                if (b.segments && b.segments.length > 0) {
                    b.segments.forEach(seg => {
                        const x = (seg.start_mm / stockL) * 1000;
                        const w = Math.max(1.2, (seg.length_mm / stockL) * 1000);
                        if (seg.type === 'piece') {
                            const col = colorPalette[Math.abs(seg.length_mm * 11 + seg.index) % colorPalette.length];
                            svgElements += `
                            <g class="cpsat-svg-piece">
                                <rect x="${x.toFixed(1)}" y="4" width="${w.toFixed(1)}" height="34" rx="2" fill="${col}">
                                    <title>工件 #${seg.index}：長度 ${seg.length_mm} mm (位置 ${seg.start_mm} ~ ${seg.end_mm} mm)</title>
                                </rect>
                                ${w > 36 ? `<text x="${(x + w / 2).toFixed(1)}" y="25" fill="#ffffff" font-size="11" font-weight="700" text-anchor="middle" pointer-events="none">${seg.length_mm}</text>` : ''}
                            </g>
                        `;
                        } else if (seg.type === 'kerf') {
                            const kw = Math.max(1.8, w);
                            svgElements += `
                            <rect x="${x.toFixed(1)}" y="2" width="${kw.toFixed(1)}" height="38" fill="#ef4444">
                                <title>鋸縫損耗：${seg.length_mm} mm</title>
                            </rect>
                        `;
                        } else if (seg.type === 'remnant') {
                            svgElements += `
                            <g class="cpsat-svg-remnant">
                                <rect x="${x.toFixed(1)}" y="4" width="${w.toFixed(1)}" height="34" rx="2" fill="rgba(148,163,184,0.2)" stroke="#94a3b8" stroke-dasharray="3,2">
                                    <title>可用餘料：${seg.length_mm} mm (${((seg.length_mm / stockL) * 100).toFixed(1)}%)</title>
                                </rect>
                                ${w > 45 ? `<text x="${(x + w / 2).toFixed(1)}" y="25" fill="#475569" font-size="10" font-weight="700" text-anchor="middle" pointer-events="none">餘 ${seg.length_mm}mm</text>` : ''}
                            </g>
                        `;
                        }
                    });
                }

                barsHtml += `
                <div style="margin-bottom: 16px; background: #ffffff; padding: 12px 16px; border-radius: 10px; border: 1px solid var(--border-subtle); box-shadow: 0 1px 3px rgba(0,0,0,0.03);">
                    <div style="display:flex; justify-content:space-between; align-items:center; font-weight:700; font-size:0.86rem; margin-bottom: 6px; flex-wrap: wrap; gap: 8px;">
                        <span style="color: var(--text-primary);">🔩 母材 #${b.bar_no}：${b.cuts_summary}</span>
                        <span style="color:var(--accent-cinnabar); background:rgba(182,59,46,0.08); padding:3px 8px; border-radius:6px; font-size:0.8rem;">利用率 <strong>${b.utilization_pct}%</strong> (可用餘料 ${b.remnant_mm}mm)</span>
                    </div>
                    <div class="cpsat-svg-wrap" style="position: relative; width: 100%;">
                        <svg class="cpsat-svg-bar" viewBox="0 0 1000 44" preserveAspectRatio="none" style="width: 100%; height: 42px; display: block; border-radius: 6px; overflow: hidden;">
                            ${svgElements}
                        </svg>
                        <div style="display:flex; justify-content:space-between; font-size:10px; color:#64748b; font-family:monospace; margin-top:4px; padding:0 2px;">
                            <span>0 mm</span>
                            <span style="color:#ef4444; font-weight: 600;">刀縫損耗: ${plan.kerf_mm}mm</span>
                            <span>${stockL} mm (滿料定寸)</span>
                        </div>
                    </div>
                </div>
            `;
            });

            const quoteSummary = `[AI 最佳化裁切] 母材規格 ${plan.stock_length_mm}mm 共需 ${plan.total_bars_used} 支 (綜合利用率 ${plan.overall_utilization_pct}%): ` +
                plan.bars_plan.map(b => `第${b.bar_no}支(${b.cuts_summary}, 餘${b.remnant_mm}mm)`).join('；');
            const safeQuote = quoteSummary.replace(/'/g, "\\'");

            const speechComm = plan.speech_commentary || `AI 求解完成：母材 ${plan.stock_length_mm}mm 最少僅需 ${plan.total_bars_used} 支，總材料利用率達 ${plan.overall_utilization_pct}%，有效消除裁切浪費。`;
            const safeCommentary = speechComm.replace(/'/g, "\\'").replace(/"/g, '&quot;').replace(/\n/g, ' ');

            resBox.innerHTML = `
            <div style="margin-bottom: 16px; padding-bottom: 14px; border-bottom: 1px solid var(--border-subtle);">
                <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 8px; margin-bottom: 10px;">
                    <span style="font-weight: 800; color: #166534; background: #dcfce7; padding: 4px 10px; border-radius: 6px; font-size: 0.88rem;">
                        ✅ ${plan.solver_status} · 耗時僅 ${plan.solve_time_ms} ms (AI 求解器)
                    </span>
                    <button type="button" class="btn btn-outline btn-sm" onclick="readAloudText('${safeCommentary}', this)" style="font-size: 0.82rem; padding: 4px 10px;">
                        🔊 語音解說此排料方案
                    </button>
                </div>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(140px, 1fr)); gap: 10px; text-align: center;">
                    <div style="padding: 10px; background: #ffffff; border-radius: 8px; border: 1px solid var(--border-subtle);">
                        <div style="font-size: 0.76rem; color: var(--text-secondary);">最少需用母材</div>
                        <div style="font-size: 1.25rem; font-weight: 800; color: var(--accent-cinnabar);">${plan.total_bars_used} <span style="font-size: 0.8rem;">支</span></div>
                    </div>
                    <div style="padding: 10px; background: #ffffff; border-radius: 8px; border: 1px solid var(--border-subtle);">
                        <div style="font-size: 0.76rem; color: var(--text-secondary);">綜合材料利用率</div>
                        <div style="font-size: 1.25rem; font-weight: 800; color: #166534;">${plan.overall_utilization_pct}%</div>
                    </div>
                    <div style="padding: 10px; background: #ffffff; border-radius: 8px; border: 1px solid var(--border-subtle);">
                        <div style="font-size: 0.76rem; color: var(--text-secondary);">總產出工件</div>
                        <div style="font-size: 1.25rem; font-weight: 800; color: var(--text-primary);">${plan.total_pieces_cut} <span style="font-size: 0.8rem;">段</span></div>
                    </div>
                    <div style="padding: 10px; background: #ffffff; border-radius: 8px; border: 1px solid var(--border-subtle);">
                        <div style="font-size: 0.76rem; color: var(--text-secondary);">總剩餘料長度</div>
                        <div style="font-size: 1.25rem; font-weight: 800; color: #475569;">${plan.total_remnant_mm} <span style="font-size: 0.8rem;">mm</span></div>
                    </div>
                </div>
            </div>

            <div style="margin-bottom: 16px;">
                <h4 style="font-size: 0.95rem; font-weight: 700; color: var(--text-primary); margin: 0 0 10px 0;">📊 各母材定寸裁切排版圖 (SVG 視覺化)：</h4>
                ${barsHtml}
            </div>

            <div style="display: flex; gap: 10px; flex-wrap: wrap;">
                <button type="button" class="btn btn-primary" style="flex: 2; justify-content: center; padding: 12px; font-weight: 700;" onclick="addSpecToQuote('${safeQuote}')">
                    📋 將此最佳排料明細一鍵帶入詢價單
                </button>
                <button type="button" class="btn btn-outline" style="flex: 1; justify-content: center; padding: 12px; font-weight: 700; background: #1e293b; color: #ffffff; border-color: #1e293b;" onclick="window.open('/quotation/preview?material=' + encodeURIComponent('母材 ${plan.stock_length_mm}mm 定寸裁切方案 (${plan.total_bars_used} 支)') + '&message=' + encodeURIComponent('${safeQuote}') + '&qty=${plan.total_bars_used}', '_blank')">
                    📄 匯出工單 / 列印 PDF
                </button>
            </div>
        `;
        })
        .catch(err => {
            if (solveBtn) solveBtn.disabled = false;
            resBox.innerHTML = `<div style="color:#b91c1c;font-weight:700;padding:12px;background:#fef2f2;border-radius:8px;">❌ 網路或後端求解器連線異常，請稍後重試。</div>`;
            console.error('CP-SAT solve error:', err);
        });
};

// ==========================================================================
// 多選詢價車系統 (Multi-Item Inquiry Cart System)
// ==========================================================================
window.inquiryCart = [];

window.initInquiryCart = function () {
    try {
        const saved = sessionStorage.getItem('fapo_inquiry_cart');
        if (saved) {
            window.inquiryCart = JSON.parse(saved);
        }
    } catch (e) { }
    renderInquiryCartUI();
};

window.saveInquiryCart = function () {
    try {
        sessionStorage.setItem('fapo_inquiry_cart', JSON.stringify(window.inquiryCart));
    } catch (e) { }
};

window.addToInquiryCart = function (id, name, templateText, btnElement) {
    const existingIndex = window.inquiryCart.findIndex(item => item.id === id);
    if (existingIndex === -1) {
        window.inquiryCart.push({ id, name, template: templateText });
        window.saveInquiryCart();
        renderInquiryCartUI();
        if (typeof showToast === 'function') {
            showToast(`🛒 已加入「${name}」至詢價清單 (共 ${window.inquiryCart.length} 項)`);
        }
    } else {
        if (typeof showToast === 'function') {
            showToast(`ℹ️「${name}」已在詢價清單中 (共 ${window.inquiryCart.length} 項)`);
        }
    }
};

window.removeFromInquiryCart = function (id) {
    window.inquiryCart = window.inquiryCart.filter(item => item.id !== id);
    window.saveInquiryCart();
    renderInquiryCartUI();
    if (typeof showToast === 'function') {
        showToast('🗑️ 已從詢價清單移除該項材料');
    }
};

window.clearInquiryCart = function (event) {
    if (event) event.stopPropagation();
    window.inquiryCart = [];
    window.saveInquiryCart();
    renderInquiryCartUI();
    if (typeof showToast === 'function') {
        showToast('🧹 已清空詢價清單');
    }
};

window.renderInquiryCartUI = function () {
    const count = (window.inquiryCart && Array.isArray(window.inquiryCart)) ? window.inquiryCart.length : 0;

    // 1. Update Floating Cart Dock (Only visible when items are selected)
    const floatingCart = document.getElementById('floatingInquiryCart');
    const badgeCount = document.getElementById('inquiryCartBadgeCount');
    const countText = document.getElementById('inquiryCartCountText');
    const hintText = document.getElementById('ficHintText');
    if (floatingCart) {
        if (count > 0) {
            floatingCart.style.display = 'flex';
            if (badgeCount) badgeCount.textContent = count;
            if (countText) countText.textContent = count;
            if (hintText) hintText.textContent = '前往填尺寸 ➔';
            floatingCart.style.borderColor = 'var(--accent-cinnabar, #b8332a)';
            floatingCart.style.boxShadow = '0 14px 38px rgba(184, 51, 42, 0.28), 0 4px 14px rgba(184, 51, 42, 0.2)';
        } else {
            floatingCart.style.display = 'none'; // Completely hidden when cart is empty!
        }
    }

    // 2. Update Header Navbar Cart Badge
    const navCartBadge = document.getElementById('navCartBadge');
    if (navCartBadge) {
        navCartBadge.textContent = count;
    }

    // 3. Update Visual Catalog Cart Dock (vfCartDock)
    const vfCartCount = document.getElementById('vfCartCount');
    const vfCartDesc = document.getElementById('vfCartDesc');
    const btnVfClear = document.getElementById('btnVfClear');
    if (vfCartCount) vfCartCount.textContent = count;
    if (vfCartDesc) {
        if (count > 0) {
            const names = window.inquiryCart.map(item => item.name).join('、');
            vfCartDesc.innerHTML = `已加入：<b>${names}</b>，點擊右側按鈕帶入詢價單填寫尺寸`;
        } else {
            vfCartDesc.textContent = '點選上方任一卡片「🛒 加入詢價單」即可多選加入，可累積多筆材料一併估價';
        }
    }
    if (btnVfClear) {
        btnVfClear.style.display = count > 0 ? 'inline-block' : 'none';
    }

    // 2. Update Card Buttons state
    const allCartBtns = document.querySelectorAll('.btn-vs-pick');
    const currentLang = window.currentLang || localStorage.getItem('fapo_lang') || 'zh-TW';
    const dict = (typeof TRANSLATIONS !== 'undefined' && TRANSLATIONS[currentLang]) ? TRANSLATIONS[currentLang] : {};
    const textInCart = dict['vf.btn_in_cart'] || '✓ 已在詢價單 (點擊查看)';
    const textAddCart = dict['vf.btn_add_cart'] || '🛒 加入詢價單';

    allCartBtns.forEach(btn => {
        const itemId = btn.getAttribute('data-cart-id');
        if (!itemId) return;
        const inCart = window.inquiryCart.some(item => item.id === itemId);
        if (inCart) {
            btn.classList.add('is-in-cart');
            btn.innerHTML = `<span data-i18n="vf.btn_in_cart">${textInCart}</span>`;
            btn.onclick = function () { window.goToInquiryForm(); };
        } else {
            btn.classList.remove('is-in-cart');
            btn.innerHTML = `<span data-i18n="vf.btn_add_cart">${textAddCart}</span>`;
            const origTemplate = btn.getAttribute('data-cart-template');
            const origName = btn.getAttribute('data-cart-name');
            btn.onclick = function () { window.addToInquiryCart(itemId, origName, origTemplate, this); };
        }
    });

    // 3. Update Textarea & Form Preview Box
    const textarea = document.getElementById('inquiryMaterial');
    const formBox = document.getElementById('inquiryCartFormBox');
    const formChips = document.getElementById('icfbChips');
    const formCount = document.getElementById('icfbCount');

    if (formBox && formChips) {
        if (count > 0) {
            formBox.style.display = 'block';
            if (formCount) formCount.textContent = count;
            formChips.innerHTML = window.inquiryCart.map(item => `
                <div class="icfb-chip">
                    <span>${item.name}</span>
                    <button type="button" class="icfb-chip-remove" onclick="removeFromInquiryCart('${item.id}')" title="移除此項">✕</button>
                </div>
            `).join('');
        } else {
            formBox.style.display = 'none';
        }
    }

    if (textarea && count > 0) {
        const formatted = window.inquiryCart.map((item, idx) => `${idx + 1}. ${item.template}`).join('\n');
        textarea.value = formatted;
    }
};

window.goToInquiryForm = function () {
    // 輕量彈出右下角小提示廣告（絕不影響原本的填單與捲動體驗）
    if (typeof showYangtechMiniToast === 'function') {
        try { showYangtechMiniToast(); } catch (e) {}
    }
    if (window.navigateToPage) {
        window.navigateToPage('contact', { scrollTarget: 'quoteFormCard' });
    }
    setTimeout(() => {
        const formCard = document.getElementById('quoteFormCard');
        if (formCard) {
            formCard.scrollIntoView({ behavior: 'smooth', block: 'center' });
            formCard.style.boxShadow = '0 0 0 4px var(--accent-cinnabar), 0 12px 36px rgba(184,51,42,0.3)';
            setTimeout(() => { formCard.style.boxShadow = ''; }, 2200);
        }
        const textarea = document.getElementById('inquiryMaterial');
        if (textarea) {
            textarea.focus();
        }
    }, 150);
};

// Also support quick pick chips in quote form
window.fillQuickMaterial = function (templateText, shapeName) {
    const id = 'quick_' + templateText.slice(0, 8).replace(/[^a-zA-Z0-9一-龥]/g, '_');
    const name = shapeName || templateText.split(' ')[0] || '常用規格';
    window.addToInquiryCart(id, name, templateText);
};


/* ==========================================================================
   Draggable AI Chat Widget Handler (Desktop Mouse & Touch Support)
   ========================================================================== */
(function initDraggableAiWidget() {
    function setupDrag() {
        const widget = document.getElementById('aiChatWidget');
        if (!widget) return;
        const header = widget.querySelector('.ai-widget-header');
        if (!header) return;

        let isDragging = false;
        let startX = 0, startY = 0;
        let initialLeft = 0, initialTop = 0;

        function onStart(e) {
            // Ignore if clicked on close or reset buttons
            if (e.target.closest('button')) return;

            const clientX = e.type.startsWith('touch') ? e.touches[0].clientX : e.clientX;
            const clientY = e.type.startsWith('touch') ? e.touches[0].clientY : e.clientY;

            const rect = widget.getBoundingClientRect();
            initialLeft = rect.left;
            initialTop = rect.top;
            startX = clientX;
            startY = clientY;

            widget.classList.add('is-dragged');
            widget.style.left = initialLeft + 'px';
            widget.style.top = initialTop + 'px';
            widget.style.right = 'auto';
            widget.style.bottom = 'auto';

            isDragging = true;
            header.style.cursor = 'grabbing';
            document.body.style.userSelect = 'none';

            window.addEventListener('mousemove', onMove, { passive: false });
            window.addEventListener('mouseup', onEnd);
            window.addEventListener('touchmove', onMove, { passive: false });
            window.addEventListener('touchend', onEnd);
        }

        function onMove(e) {
            if (!isDragging) return;
            if (e.cancelable) e.preventDefault();

            const clientX = e.type.startsWith('touch') ? e.touches[0].clientX : e.clientX;
            const clientY = e.type.startsWith('touch') ? e.touches[0].clientY : e.clientY;

            const dx = clientX - startX;
            const dy = clientY - startY;

            let newLeft = initialLeft + dx;
            let newTop = initialTop + dy;

            // Bounds protection (clamp to viewport with margin)
            const margin = 8;
            const maxLeft = window.innerWidth - widget.offsetWidth - margin;
            const maxTop = window.innerHeight - widget.offsetHeight - margin;

            newLeft = Math.max(margin, Math.min(newLeft, maxLeft));
            newTop = Math.max(margin, Math.min(newTop, maxTop));

            widget.style.left = newLeft + 'px';
            widget.style.top = newTop + 'px';
        }

        function onEnd() {
            if (!isDragging) return;
            isDragging = false;
            header.style.cursor = 'grab';
            document.body.style.userSelect = '';

            window.removeEventListener('mousemove', onMove);
            window.removeEventListener('mouseup', onEnd);
            window.removeEventListener('touchmove', onMove);
            window.removeEventListener('touchend', onEnd);
        }

        header.addEventListener('mousedown', onStart);
        header.addEventListener('touchstart', onStart, { passive: true });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', setupDrag);
    } else {
        setupDrag();
    }
})();


// =========================================================================
// First-Party Inquiry Conversion Tracker (LINE / Phone / Quotation / RFQ)
// =========================================================================
(function () {
    function sendFapoTrack(ev, label, target) {
        try {
            const payload = JSON.stringify({
                event: ev,
                page: window.location.pathname || '/',
                label: (label || '').trim().slice(0, 80),
                target: (target || '').slice(0, 140)
            });
            if (navigator.sendBeacon) {
                navigator.sendBeacon('/api_track.php', new Blob([payload], { type: 'application/json' }));
            } else {
                fetch('/api_track.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: payload, keepalive: true }).catch(() => {});
            }
        } catch (e) {}
    }
    window.fapoTrackEvent = sendFapoTrack;

    document.addEventListener('click', function (e) {
        const a = e.target && e.target.closest ? e.target.closest('a, button') : null;
        if (!a) return;
        const href = (a.getAttribute('href') || '').trim();
        const txt = (a.innerText || a.getAttribute('title') || '').replace(/\s+/g, ' ').trim();
        if (href.includes('line.me') || href.includes('@884klius')) {
            sendFapoTrack('line_click', txt, href);
        } else if (href.startsWith('tel:')) {
            sendFapoTrack('phone_click', txt, href);
        } else if (href.includes('/quotation')) {
            sendFapoTrack('quotation_click', txt, href);
        } else if ((a.getAttribute('onclick') || '').includes('addSpecToQuote')) {
            sendFapoTrack('spec_add_cart', txt, '');
        }
    }, true);

    document.addEventListener('submit', function (e) {
        const f = e.target;
        if (f && (f.id === 'contactForm' || f.id === 'rfqForm' || f.classList.contains('contact-form'))) {
            sendFapoTrack('rfq_form_submit', f.id || 'rfq_form', window.location.pathname);
        }
    }, true);
})();
