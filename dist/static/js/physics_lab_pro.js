/* ==========================================================================
   法寶實業有限公司 · 鋁合金物理互動實驗室擴充模組 Pro (Experiments 7, 8, 9)
   - Exp 7: Thermal Expansion (CTE) & CNC Precision Tolerance Lab
   - Exp 8: Anodizing Film Growth (50% Penetration / 50% Buildup) & Bore Tolerance Lab
   - Exp 9: ASTM B117 Salt-Spray Corrosion Accelerated Chamber Lab (5083 vs 7075 vs S45C)
   ========================================================================== */

(function () {
    'use strict';

    function bootProExperiments() {
        const core = window.FapoLabCore;
        if (!core) return;
        const { drawBlueprintBg, drawRoundedRect, sendSpecToFapoInquiry } = core;

        // ======================================================================
        // EXPERIMENT 7: Thermal Expansion (CTE) & CNC Tolerance Lab
        // ======================================================================
        const CTE_MATS = {
            '6061':   { name: '6061-T651 鋁板', cte: 23.6, color: '#60a5fa' },
            '7075':   { name: '7075-T651 超硬鋁', cte: 23.4, color: '#3b82f6' },
            '5052':   { name: '5052-H32 貼膜鋁', cte: 23.8, color: '#38bdf8' },
            'SUS304': { name: 'SUS304 不鏽鋼', cte: 17.3, color: '#94a3b8' },
            'S45C':   { name: 'S45C 中碳鋼', cte: 11.5, color: '#64748b' }
        };
        const cteCanvas = document.getElementById('plabCteCanvas');
        if (cteCanvas) {
            const cteState = {
                w: 600, h: 320, dpr: 1,
                alloy: '6061', lenMm: 1000, deltaT: 30,
                displayDeltaT: 30, phase: 0
            };

            function updateCteKpis() {
                const m = CTE_MATS[cteState.alloy] || CTE_MATS['6061'];
                const dAlMm = (cteState.lenMm * m.cte * cteState.deltaT) / 1e6;
                const dSteelMm = (cteState.lenMm * 11.5 * cteState.deltaT) / 1e6;
                const diffUm = Math.abs(dAlMm - dSteelMm) * 1000;
                const elLen = document.getElementById('plabCteLenVal');
                const elTmp = document.getElementById('plabCteTempVal');
                const elAl = document.getElementById('plabCteAlVal');
                const elDiff = document.getElementById('plabCteDiffVal');
                const elWarn = document.getElementById('plabCteWarnVal');
                if (elLen) elLen.textContent = cteState.lenMm + ' mm';
                if (elTmp) elTmp.textContent = '+' + cteState.deltaT + ' °C（環境 ' + (20 + cteState.deltaT) + '°C）';
                if (elAl) elAl.textContent = '+' + dAlMm.toFixed(3) + ' mm';
                if (elDiff) elDiff.textContent = diffUm.toFixed(1) + ' µm';
                if (elWarn) {
                    const over = dAlMm > 0.02;
                    elWarn.textContent = over ? '⚠️ 超出 ±0.02mm' : '✅ 公差內';
                    elWarn.style.color = over ? '#dc2626' : '#15803d';
                }
            }

            function stepCte(dt) {
                cteState.displayDeltaT += (cteState.deltaT - cteState.displayDeltaT) * Math.min(1, dt * 8);
                cteState.phase += dt * 3;
            }

            function renderCte() {
                const ctx = cteCanvas.getContext('2d');
                const w = cteState.w || 600, h = cteState.h || 320;
                ctx.save();
                ctx.scale(cteState.dpr || 1, cteState.dpr || 1);
                drawBlueprintBg(ctx, w, h);

                const m = CTE_MATS[cteState.alloy] || CTE_MATS['6061'];
                const dAlMm = (cteState.lenMm * m.cte * cteState.displayDeltaT) / 1e6;
                const dStMm = (cteState.lenMm * 11.5 * cteState.displayDeltaT) / 1e6;

                // Heat shimmer glow proportional to deltaT
                const heatAlpha = Math.min(0.28, (cteState.displayDeltaT / 120) * 0.28);
                if (heatAlpha > 0.01) {
                    const grd = ctx.createLinearGradient(0, h, 0, h * 0.35);
                    grd.addColorStop(0, `rgba(239, 68, 68, ${heatAlpha})`);
                    grd.addColorStop(1, 'rgba(239, 68, 68, 0)');
                    ctx.fillStyle = grd;
                    ctx.fillRect(0, 0, w, h);
                }

                const baseX = 56;
                const baseW = Math.max(180, w - 210);
                // Exaggerate visual expansion (1mm -> 36px, capped cleanly)
                const pxAl = Math.min(115, dAlMm * 42);
                const pxSt = Math.min(115, dStMm * 42);

                // Fixed Left Wall
                ctx.fillStyle = '#334155';
                ctx.fillRect(baseX - 14, 48, 14, h - 104);

                // Bar 1: Selected Alloy
                const y1 = h * 0.34;
                ctx.fillStyle = '#0f172a';
                ctx.font = 'bold 13px "Noto Sans TC", sans-serif';
                ctx.fillText(`① ${m.name}（α = ${m.cte} µm/m·°C）`, baseX + 6, y1 - 10);
                drawRoundedRect(ctx, baseX, y1, baseW + pxAl, 34, 6);
                ctx.fillStyle = m.color;
                ctx.fill();
                ctx.strokeStyle = '#1e3a8a';
                ctx.lineWidth = 1.5;
                ctx.stroke();

                // Reference original length line
                ctx.save();
                ctx.setLineDash([5, 4]);
                ctx.strokeStyle = '#dc2626';
                ctx.lineWidth = 1.6;
                ctx.beginPath();
                ctx.moveTo(baseX + baseW, 48);
                ctx.lineTo(baseX + baseW, h - 56);
                ctx.stroke();
                ctx.restore();

                // Highlight expansion ΔL segment
                if (pxAl > 1) {
                    ctx.fillStyle = 'rgba(239,68,68,0.85)';
                    ctx.fillRect(baseX + baseW, y1, pxAl, 34);
                }
                ctx.fillStyle = '#b91c1c';
                ctx.font = 'bold 12px monospace';
                ctx.fillText(`+${dAlMm.toFixed(3)} mm`, baseX + baseW + pxAl + 8, y1 + 21);

                // Bar 2: Reference S45C Carbon Steel
                const y2 = h * 0.64;
                ctx.fillStyle = '#0f172a';
                ctx.font = 'bold 13px "Noto Sans TC", sans-serif';
                ctx.fillText('② 對照基準：S45C 碳鋼（α = 11.5 µm/m·°C）', baseX + 6, y2 - 10);
                drawRoundedRect(ctx, baseX, y2, baseW + pxSt, 34, 6);
                ctx.fillStyle = '#64748b';
                ctx.fill();
                if (pxSt > 1) {
                    ctx.fillStyle = 'rgba(245,158,11,0.85)';
                    ctx.fillRect(baseX + baseW, y2, pxSt, 34);
                }
                ctx.fillStyle = '#92400e';
                ctx.font = 'bold 12px monospace';
                ctx.fillText(`+${dStMm.toFixed(3)} mm`, baseX + baseW + pxSt + 8, y2 + 21);

                ctx.fillStyle = '#475569';
                ctx.font = 'bold 11px "Noto Sans TC", sans-serif';
                ctx.fillText('紅虛線＝20°C 原始基準線（鋁膨脹量約為鋼的 2 倍，CNC 精密件須控溫加工）', baseX, h - 22);
                ctx.restore();
            }

            const elAlloy = document.getElementById('plabCteAlloy');
            const elLen = document.getElementById('plabCteLen');
            const elTemp = document.getElementById('plabCteTemp');
            if (elAlloy) elAlloy.addEventListener('change', () => { cteState.alloy = elAlloy.value; updateCteKpis(); });
            if (elLen) elLen.addEventListener('input', () => { cteState.lenMm = +elLen.value; updateCteKpis(); });
            if (elTemp) elTemp.addEventListener('input', () => { cteState.deltaT = +elTemp.value; updateCteKpis(); });
            const btnQ7 = document.getElementById('plabBtnCteQuote');
            if (btnQ7) btnQ7.addEventListener('click', () => {
                const m = CTE_MATS[cteState.alloy] || CTE_MATS['6061'];
                sendSpecToFapoInquiry('plab_cte_' + cteState.alloy, m.name, `${m.name} 精密加工板材（工件長 ${cteState.lenMm}mm、溫升 +${cteState.deltaT}°C 公差評估詢價）`, btnQ7);
            });
            updateCteKpis();
            core.registerExperiment('plab-tab-cte', { canvas: cteCanvas, state: cteState, step: stepCte, render: renderCte, onActivate: updateCteKpis });
        }

        // ======================================================================
        // EXPERIMENT 8: Anodizing Film Growth & Bore Tolerance Lab
        // ======================================================================
        const ANO_TYPES = {
            clear: { name: '本色陽極 (Type II)', color: '#cbd5e1', maxUm: 15, hv: 'HV 250~300' },
            black: { name: '噴砂霧黑陽極 (Type II)', color: '#1e293b', maxUm: 20, hv: 'HV 280~320' },
            hard:  { name: '軍規硬質陽極 (Type III)', color: '#47554d', maxUm: 55, hv: 'HV 450~550' }
        };
        const anoCanvas = document.getElementById('plabAnoCanvas');
        if (anoCanvas) {
            const anoState = {
                w: 600, h: 320, dpr: 1,
                kind: 'hard', targetUm: 40, curUm: 40,
                bubbles: Array.from({ length: 18 }, () => ({ x: Math.random(), y: Math.random(), r: 2 + Math.random() * 3, sp: 0.18 + Math.random() * 0.25 }))
            };

            function updateAnoKpis() {
                const t = ANO_TYPES[anoState.kind] || ANO_TYPES.hard;
                const um = anoState.targetUm;
                const pen = um * 0.5;
                const build = um * 0.5;
                const idShrink = build * 2; // both sides of bore shrink
                const elUm = document.getElementById('plabAnoUmVal');
                const elBuild = document.getElementById('plabAnoBuildVal');
                const elBore = document.getElementById('plabAnoBoreVal');
                const elHv = document.getElementById('plabAnoHvVal');
                if (elUm) elUm.textContent = um + ' µm（滲透 ' + pen.toFixed(1) + ' / 增厚 ' + build.toFixed(1) + ' µm）';
                if (elBuild) elBuild.textContent = '+' + build.toFixed(1) + ' µm / 單面';
                if (elBore) elBore.textContent = '-' + (idShrink / 1000).toFixed(3) + ' mm';
                if (elHv) elHv.textContent = t.hv;
            }

            function stepAno(dt) {
                anoState.curUm += (anoState.targetUm - anoState.curUm) * Math.min(1, dt * 6);
                anoState.bubbles.forEach(b => {
                    b.y -= b.sp * dt;
                    if (b.y < 0.05) { b.y = 0.95; b.x = Math.random(); }
                });
            }

            function renderAno() {
                const ctx = anoCanvas.getContext('2d');
                const w = anoState.w || 600, h = anoState.h || 320;
                ctx.save();
                ctx.scale(anoState.dpr || 1, anoState.dpr || 1);
                drawBlueprintBg(ctx, w, h);

                const t = ANO_TYPES[anoState.kind] || ANO_TYPES.hard;
                const surfY = h * 0.52;
                const pxPerUm = 1.35;
                const halfPx = anoState.curUm * 0.5 * pxPerUm;

                // Electrolyte tank tint
                ctx.fillStyle = 'rgba(14, 165, 233, 0.12)';
                ctx.fillRect(0, 0, w, surfY - halfPx);

                // Rising electrolysis bubbles
                ctx.fillStyle = 'rgba(255, 255, 255, 0.72)';
                anoState.bubbles.forEach(b => {
                    const bx = 24 + b.x * (w - 48);
                    const by = b.y * (surfY - halfPx - 8);
                    if (by > 10) {
                        ctx.beginPath();
                        ctx.arc(bx, by, b.r, 0, Math.PI * 2);
                        ctx.fill();
                    }
                });

                // Aluminum base substrate (below penetration line)
                ctx.fillStyle = '#94a3b8';
                ctx.fillRect(24, surfY + halfPx, w - 48, h - (surfY + halfPx) - 24);

                // Anodized Al2O3 layer (50% down + 50% up)
                ctx.fillStyle = t.color;
                ctx.fillRect(24, surfY - halfPx, w - 48, halfPx * 2);

                // Honeycomb nanopore vertical lines inside oxide layer
                ctx.strokeStyle = 'rgba(255,255,255,0.22)';
                ctx.lineWidth = 1;
                for (let x = 36; x < w - 36; x += 14) {
                    ctx.beginPath();
                    ctx.moveTo(x, surfY - halfPx);
                    ctx.lineTo(x, surfY + halfPx);
                    ctx.stroke();
                }

                // Original metal surface dashed reference line
                ctx.save();
                ctx.setLineDash([6, 4]);
                ctx.strokeStyle = '#f59e0b';
                ctx.lineWidth = 2;
                ctx.beginPath();
                ctx.moveTo(18, surfY);
                ctx.lineTo(w - 18, surfY);
                ctx.stroke();
                ctx.restore();

                // Labels
                ctx.fillStyle = '#0f172a';
                ctx.font = 'bold 13px "Noto Sans TC", sans-serif';
                ctx.fillText(`🧪 ${t.name} · 總膜厚 ${anoState.curUm.toFixed(1)} µm（顯微剖面示意）`, 26, 28);
                ctx.fillStyle = '#b45309';
                ctx.font = 'bold 12px "Noto Sans TC", sans-serif';
                ctx.fillText(`▲ 向上增厚 50% (+${(anoState.curUm * 0.5).toFixed(1)} µm)`, 30, Math.max(48, surfY - halfPx - 8));
                ctx.fillStyle = '#f8fafc';
                ctx.fillText(`▼ 向下滲透吃入基材 50% (-${(anoState.curUm * 0.5).toFixed(1)} µm) ｜ 黃虛線＝原始加工面`, 30, Math.min(h - 32, surfY + halfPx + 20));
                ctx.restore();
            }

            const elKind = document.getElementById('plabAnoKind');
            const elUm = document.getElementById('plabAnoUm');
            if (elKind) elKind.addEventListener('change', () => {
                anoState.kind = elKind.value;
                const t = ANO_TYPES[anoState.kind] || ANO_TYPES.hard;
                if (elUm) { elUm.value = t.maxUm; anoState.targetUm = t.maxUm; }
                updateAnoKpis();
            });
            if (elUm) elUm.addEventListener('input', () => { anoState.targetUm = +elUm.value; updateAnoKpis(); });
            const btnQ8 = document.getElementById('plabBtnAnoQuote');
            if (btnQ8) btnQ8.addEventListener('click', () => {
                const t = ANO_TYPES[anoState.kind] || ANO_TYPES.hard;
                sendSpecToFapoInquiry('plab_ano_' + anoState.kind, '6061 陽極處理專用鋁板', `6061 鋁合金＋${t.name}（預估膜厚 ${anoState.targetUm}µm 加工與公差詢價）`, btnQ8);
            });
            updateAnoKpis();
            core.registerExperiment('plab-tab-anodize', { canvas: anoCanvas, state: anoState, step: stepAno, render: renderAno, onActivate: updateAnoKpis });
        }

        // ======================================================================
        // EXPERIMENT 9: Salt-Spray Corrosion Accelerated Chamber (ASTM B117)
        // ======================================================================
        const saltCanvas = document.getElementById('plabSaltCanvas');
        if (saltCanvas) {
            const saltState = {
                w: 600, h: 320, dpr: 1,
                hours: 480, playing: true,
                drops: Array.from({ length: 36 }, () => ({ x: Math.random(), y: Math.random(), sp: 0.35 + Math.random() * 0.45 }))
            };
            const SAMPLES = [
                { code: '5083 船用鋁', rate: 0.04, rustColor: '#cbd5e1', rating: '★★★★★ 極耐海水' },
                { code: '5052 貼膜鋁', rate: 0.08, rustColor: '#cbd5e1', rating: '★★★★★ 優異耐蝕' },
                { code: '6061 結構鋁', rate: 0.22, rustColor: '#e2e8f0', rating: '★★★★☆ 良好耐蝕' },
                { code: '7075 航太鋁', rate: 0.55, rustColor: '#94a3b8', rating: '★★★☆☆ 需陽極防護' },
                { code: 'S45C 碳鋼',   rate: 1.00, rustColor: '#b45309', rating: '★☆☆☆☆ 極易紅鏽' }
            ];

            function updateSaltKpis() {
                const h = Math.round(saltState.hours);
                const elH = document.getElementById('plabSaltHoursVal');
                const el5083 = document.getElementById('plabSalt5083Val');
                const el7075 = document.getElementById('plabSalt7075Val');
                const elSteel = document.getElementById('plabSaltSteelVal');
                if (elH) elH.textContent = h + ' 小時';
                if (el5083) el5083.textContent = h > 800 ? '99% 完好' : '100% 完好';
                if (el7075) el7075.textContent = h < 200 ? '輕微霧化' : (h < 600 ? '微點蝕（建議陽極）' : '明顯白鏽點蝕');
                if (elSteel) elSteel.textContent = h < 48 ? '開始生鏽' : (h < 240 ? '大面積紅鏽' : '嚴重剝落腐蝕');
            }

            function stepSalt(dt) {
                if (saltState.playing) {
                    saltState.hours += dt * 45;
                    if (saltState.hours > 1000) saltState.hours = 0;
                    const slider = document.getElementById('plabSaltHours');
                    if (slider) slider.value = Math.round(saltState.hours);
                    updateSaltKpis();
                }
                saltState.drops.forEach(d => {
                    d.y += d.sp * dt;
                    d.x += Math.sin(d.y * 8) * 0.04 * dt;
                    if (d.y > 0.95) { d.y = 0.04; d.x = Math.random(); }
                });
            }

            function renderSalt() {
                const ctx = saltCanvas.getContext('2d');
                const w = saltState.w || 600, h = saltState.h || 320;
                ctx.save();
                ctx.scale(saltState.dpr || 1, saltState.dpr || 1);
                drawBlueprintBg(ctx, w, h);

                // Chamber fog
                ctx.fillStyle = 'rgba(203, 213, 225, 0.28)';
                ctx.fillRect(0, 0, w, h);

                ctx.fillStyle = '#0f172a';
                ctx.font = 'bold 13px "Noto Sans TC", sans-serif';
                ctx.fillText(`🌊 ASTM B117 3.5% NaCl 鹽霧耐蝕試驗箱 · 累計 ${Math.round(saltState.hours)} 小時`, 18, 26);

                const pad = 16;
                const gap = 10;
                const cardW = (w - pad * 2 - gap * (SAMPLES.length - 1)) / SAMPLES.length;
                const topY = 52;
                const cardH = h - 102;
                const prog = saltState.hours / 1000;

                SAMPLES.forEach((s, idx) => {
                    const x = pad + idx * (cardW + gap);
                    // Metallic plate coupon
                    drawRoundedRect(ctx, x, topY, cardW, cardH, 8);
                    ctx.fillStyle = idx === 4 ? '#64748b' : '#cbd5e1';
                    ctx.fill();
                    ctx.strokeStyle = '#334155';
                    ctx.lineWidth = 1.2;
                    ctx.stroke();

                    // Deterministic corrosion spots scaled by rate * prog
                    const sev = Math.min(1, s.rate * prog * 1.3);
                    const spotCount = Math.floor(sev * 45);
                    for (let k = 0; k < spotCount; k++) {
                        const sx = x + 6 + (((k * 37 + idx * 19) % 88) / 100) * (cardW - 12);
                        const sy = topY + 12 + (((k * 53 + idx * 11) % 80) / 100) * (cardH - 24);
                        const sr = idx === 4 ? (3 + (k % 5)) : (1.5 + (k % 3));
                        ctx.fillStyle = idx === 4 ? 'rgba(180, 62, 16, 0.78)' : 'rgba(248, 250, 252, 0.82)';
                        ctx.beginPath();
                        ctx.arc(sx, sy, sr, 0, Math.PI * 2);
                        ctx.fill();
                    }

                    ctx.fillStyle = '#0f172a';
                    ctx.font = 'bold 11px "Noto Sans TC", sans-serif';
                    ctx.textAlign = 'center';
                    ctx.fillText(s.code, x + cardW / 2, topY + cardH + 18);
                    ctx.fillStyle = idx <= 1 ? '#15803d' : (idx === 4 ? '#b91c1c' : '#475569');
                    ctx.font = 'bold 10px "Noto Sans TC", sans-serif';
                    ctx.fillText(s.rating.split(' ')[1] || s.rating, x + cardW / 2, topY + cardH + 34);
                });
                ctx.textAlign = 'left';

                // Falling salt mist particles
                ctx.fillStyle = 'rgba(255, 255, 255, 0.75)';
                saltState.drops.forEach(d => {
                    ctx.beginPath();
                    ctx.arc(d.x * w, d.y * h, 1.8, 0, Math.PI * 2);
                    ctx.fill();
                });
                ctx.restore();
            }

            const elSlider = document.getElementById('plabSaltHours');
            const btnToggle = document.getElementById('plabBtnSaltToggle');
            if (elSlider) elSlider.addEventListener('input', () => {
                saltState.playing = false;
                saltState.hours = +elSlider.value;
                if (btnToggle) btnToggle.textContent = '▶️ 繼續加速';
                updateSaltKpis();
            });
            if (btnToggle) btnToggle.addEventListener('click', () => {
                saltState.playing = !saltState.playing;
                btnToggle.textContent = saltState.playing ? '⏸️ 暫停試驗' : '▶️ 繼續加速';
            });
            const btnQ9 = document.getElementById('plabBtnSaltQuote');
            if (btnQ9) btnQ9.addEventListener('click', () => {
                sendSpecToFapoInquiry('plab_salt_5083', '5083 / 5052 耐海水防蝕鋁板', '5083 耐海水鋁板 / 日本 UACJ 5052 貼膜防蝕鋁板詢價', btnQ9);
            });
            updateSaltKpis();
            core.registerExperiment('plab-tab-salt', { canvas: saltCanvas, state: saltState, step: stepSalt, render: renderSalt, onActivate: updateSaltKpis });
        }
    }

    if (window.FapoLabCore) {
        bootProExperiments();
    } else {
        window.addEventListener('fapoLabCoreReady', bootProExperiments, { once: true });
    }
})();
