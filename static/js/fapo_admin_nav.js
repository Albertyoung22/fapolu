/**
 * 法寶實業 (FAPO Enterprise) — 全後台統一左側導覽欄元件 v1.0
 * 統一所有內部系統（/admin.html、/erp、/iso-guide、/iso-training、/staff-hub、/fb-post.html）
 * 之側邊欄結構、分組順序、配色與收合互動，避免各頁面導覽列不一致。
 */
(function () {
    if (window.__FAPO_UNIFIED_NAV_INIT__) return;
    window.__FAPO_UNIFIED_NAV_INIT__ = true;

    const MENU_GROUPS = [
        {
            label: '業務與拓客',
            items: [
                { id: 'inquiries', icon: '📋', text: '客戶詢價管理 (RFQ CRM)', href: '/admin.html?tab=inquiries', pill: 'pill-blue' },
                { id: 'leads', icon: '🎯', text: 'B2B 獵線與拓客留證', href: '/admin.html?tab=leads', pill: 'pill-blue' },
                { id: 'socialhunter', icon: '🛰️', text: '社群雷達自動找客 (FB/IG/X)', href: '/social-hunter', match: ['/social-hunter', '/social_hunter.html'], badge: '拓客', pill: 'pill-teal' },
                { id: 'fbpost', icon: '📢', text: '法寶粉絲頁自動發文', href: '/fb-post.html', match: ['/fb-post.html', '/fb-post'], pill: 'pill-blue' }
            ]
        },
        {
            label: 'LINE 營運中心',
            items: [
                { id: 'linechat', icon: '💬', text: '@884klius 客服直聊／靜音 AI', href: '/admin.html?tab=linechat', badge: '24H', pill: 'pill-amber' },
                { id: 'linecampaigns', icon: '📣', text: 'LINE 行銷群發', href: '/admin.html?tab=linecampaigns', pill: 'pill-teal' },
                { id: 'aiswarm', icon: '🤖', text: 'AI 戰隊與熟客記憶中心', href: '/ai-swarm', match: ['/ai-swarm', '/ai_swarm.html'], badge: '4代理', pill: 'pill-teal' }
            ]
        },
        {
            label: '產銷與庫存',
            items: [
                { id: 'specs', icon: '📦', text: '現貨與模具規格庫', href: '/admin.html?tab=specs', badge: '3,071', pill: 'pill-green' },
                { id: 'erp', icon: '🏭', text: '金屬進銷存 ERP（餘料・報價・派工）', href: '/erp', match: ['/erp', '/erp.html'], badge: '全五期', pill: 'pill-green' },
                { id: 'erpmobile', icon: '📱', text: '廠區手機行動版', href: '/erp-mobile', target: '_blank', pill: 'pill-blue' }
            ]
        },
        {
            label: '官網與內部專區',
            items: [
                { id: 'news', icon: '📢', text: '最新消息公布欄', href: '/admin.html?tab=news', pill: 'pill-blue' },
                { id: 'isoguide', icon: '🏅', text: 'ISO 內部指引', href: '/iso-guide', match: ['/iso-guide', '/iso_guide.html'], badge: '7 大作法', pill: 'pill-blue' },
                { id: 'isotraining', icon: '🎓', text: 'ISO 教育訓練課', href: '/iso-training', match: ['/iso-training', '/iso_training.html'], pill: 'pill-blue' },
                { id: 'staffhub', icon: '🎓', text: '內部同仁專區', href: '/staff-hub', match: ['/staff-hub', '/staff_hub.html'], badge: '5 大封存', pill: 'pill-amber' }
            ]
        },
        {
            label: '系統與資料庫',
            items: [
                { id: 'settings', icon: '💾', text: '本機 SQL / 雲端與通知設定', href: '/system-settings', match: ['/system-settings', '/system_settings.html'], pill: 'pill-slate' }
            ]
        }
    ];

    function injectStyles() {
        const css = `
        .fapo-unified-shell {
            display: grid;
            grid-template-columns: 256px minmax(0, 1fr);
            align-items: start;
            min-height: calc(100vh - 64px);
            width: 100%;
        }
        body.fapo-nav-collapsed .fapo-unified-shell {
            grid-template-columns: 0px minmax(0, 1fr);
        }
        body.fapo-nav-collapsed .fapo-unified-sidebar {
            width: 0;
            padding: 0;
            border-right: none;
            overflow: hidden;
        }
        .fapo-unified-sidebar {
            position: sticky;
            top: 64px;
            z-index: 40;
            height: calc(100vh - 64px);
            overflow-y: auto;
            padding: 14px 10px 24px;
            background: #fffdf8;
            border-right: 1px solid #dfd5c2;
            font-family: 'Microsoft JhengHei', 'PingFang TC', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif !important;
            transition: width 0.18s ease, padding 0.18s ease;
        }
        .fapo-nav-group {
            padding: 13px 10px 5px;
            color: #82796b;
            font-size: 0.72rem;
            font-weight: 800;
            letter-spacing: 0.08em;
        }
        .fapo-nav-group:first-child { padding-top: 4px; }
        .fapo-nav-link {
            display: flex;
            align-items: center;
            gap: 6px;
            width: 100%;
            min-height: 40px;
            padding: 8px 11px;
            margin-bottom: 6px;
            border: 1.5px solid #cbd5e1;
            border-radius: 10px;
            background: #f8fafc;
            color: #1e3a5f;
            font-family: 'Microsoft JhengHei', 'PingFang TC', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif !important;
            font-size: 13.5px !important;
            font-weight: 500 !important;
            line-height: 1.35;
            text-decoration: none;
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
            transition: transform 0.12s ease, box-shadow 0.15s ease, filter 0.15s ease;
        }
        .fapo-nav-link:hover {
            transform: translateY(-1px);
            box-shadow: 0 3px 8px rgba(15, 23, 42, 0.08);
            filter: brightness(0.98);
        }
        .fapo-nav-link.pill-blue { color: #1d4ed8; border-color: rgba(37,99,235,0.34); background: rgba(37,99,235,0.06); }
        .fapo-nav-link.pill-teal { color: #0f766e; border-color: rgba(15,118,110,0.36); background: rgba(15,118,110,0.06); }
        .fapo-nav-link.pill-green { color: #2d6a4f; border-color: rgba(45,106,79,0.36); background: rgba(45,106,79,0.06); }
        .fapo-nav-link.pill-amber { color: #b45309; border-color: rgba(217,119,6,0.40); background: rgba(217,119,6,0.07); }
        .fapo-nav-link.pill-slate { color: #475569; border-color: rgba(71,85,105,0.30); background: rgba(71,85,105,0.06); }
        .fapo-nav-link.active {
            background: #dbeafe !important;
            border-color: #2563eb !important;
            color: #1e3a8a !important;
            font-weight: 700 !important;
            box-shadow: 0 2px 8px rgba(37, 99, 235, 0.18);
        }
        .fapo-nav-badge {
            margin-left: auto;
            background: #eef1f4;
            color: #4b5563;
            border: 1px solid #d9dee5;
            font-size: 0.68rem;
            font-weight: 800;
            padding: 2px 7px;
            border-radius: 999px;
            white-space: nowrap;
            flex-shrink: 0;
        }
        .fapo-nav-link.active .fapo-nav-badge {
            background: #bfdbfe;
            border-color: #93c5fd;
            color: #1e3a8a;
        }
        .fapo-unified-shell > main {
            min-width: 0;
            width: 100%;
            max-width: none !important;
            margin: 0 !important;
        }
        .fapo-sidebar-toggle {
            appearance: none;
            border: 1.5px solid #dfd5c2;
            background: #fffdf8;
            color: #1f1b16;
            border-radius: 8px;
            width: 36px;
            height: 36px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.05rem;
            font-weight: 800;
            cursor: pointer;
            flex-shrink: 0;
        }
        .fapo-sidebar-toggle:hover {
            border-color: #a62c22;
            color: #a62c22;
        }
        @media (max-width: 960px) {
            .fapo-unified-shell {
                display: block;
            }
            .fapo-unified-sidebar {
                position: fixed;
                top: 60px;
                left: 0;
                bottom: 0;
                width: min(84vw, 280px);
                height: auto;
                transform: translateX(-105%);
                transition: transform 0.2s ease;
                box-shadow: 10px 0 28px rgba(15, 23, 42, 0.16);
            }
            body.fapo-nav-mobile-open .fapo-unified-sidebar {
                transform: translateX(0);
            }
        }
        @media print {
            .fapo-unified-sidebar, .fapo-sidebar-toggle { display: none !important; }
            .fapo-unified-shell { display: block !important; }
        }
        `;
        const st = document.createElement('style');
        st.textContent = css;
        document.head.appendChild(st);
    }

    function mountUnifiedNav() {
        const mainEl = document.querySelector('main');
        const headerEl = document.querySelector('header');
        if (!mainEl || !headerEl) return;
        // Skip if page already uses admin.html's native sidebar
        if (document.getElementById('adminSidebar')) return;

        injectStyles();

        const curPath = (window.location.pathname || '/').replace(/\/+$/, '') || '/';
        const aside = document.createElement('aside');
        aside.className = 'fapo-unified-sidebar no-print';
        aside.setAttribute('aria-label', '法寶全系統統一導覽');

        let html = '';
        MENU_GROUPS.forEach(g => {
            html += `<div class="fapo-nav-group">${g.label}</div>`;
            g.items.forEach(it => {
                const isActive = Array.isArray(it.match) && it.match.includes(curPath);
                const tgt = it.target ? ` target="${it.target}" rel="noopener"` : '';
                const bdg = it.badge ? `<span class="fapo-nav-badge">${it.badge}</span>` : '';
                const pillCls = it.pill ? ` ${it.pill}` : '';
                html += `<a class="fapo-nav-link${pillCls}${isActive ? ' active' : ''}" href="${it.href}"${tgt}><span>${it.icon}</span><span>${it.text}</span>${bdg}</a>`;
            });
        });
        aside.innerHTML = html;

        const shell = document.createElement('div');
        shell.className = 'fapo-unified-shell';
        mainEl.parentNode.insertBefore(shell, mainEl);
        shell.appendChild(aside);
        shell.appendChild(mainEl);

        // Inject ☰ toggle button into header left side
        const toggleBtn = document.createElement('button');
        toggleBtn.type = 'button';
        toggleBtn.className = 'fapo-sidebar-toggle no-print';
        toggleBtn.title = '展開／收合左側導覽欄';
        toggleBtn.textContent = '☰';
        toggleBtn.addEventListener('click', () => {
            if (window.matchMedia('(max-width: 960px)').matches) {
                document.body.classList.toggle('fapo-nav-mobile-open');
            } else {
                document.body.classList.toggle('fapo-nav-collapsed');
            }
        });
        const brandBox = headerEl.firstElementChild;
        if (brandBox && (brandBox.classList.contains('brand') || brandBox.classList.contains('erp-brand'))) {
            brandBox.insertBefore(toggleBtn, brandBox.firstChild);
        } else {
            headerEl.insertBefore(toggleBtn, headerEl.firstChild);
        }

        document.addEventListener('click', (e) => {
            if (window.matchMedia('(max-width: 960px)').matches &&
                document.body.classList.contains('fapo-nav-mobile-open') &&
                !aside.contains(e.target) && !toggleBtn.contains(e.target)) {
                document.body.classList.remove('fapo-nav-mobile-open');
            }
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', mountUnifiedNav);
    } else {
        mountUnifiedNav();
    }
})();
