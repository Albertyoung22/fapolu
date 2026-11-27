# -*- coding: utf-8 -*-
with open('dist/index.html', 'r', encoding='utf-8') as f:
    html = f.read()

# 1. Top Navbar
nav_target = """                    <li><a href="/tech" data-nav-page="tech"
                            class="nav-item "
                            data-i18n="nav.tech">技術知識庫</a></li>"""
nav_replacement = """                    <li><a href="/tech" data-nav-page="tech"
                            class="nav-item "
                            data-i18n="nav.tech">技術知識庫</a></li>
                    <li><a href="/wiki"
                            class="nav-item"
                            style="color: var(--accent-cinnabar); font-weight: 800;">📚 金屬百科</a></li>"""

if nav_target in html and 'href="/wiki"' not in html[:5000]:
    html = html.replace(nav_target, nav_replacement)
    print("1. Added Wiki link to Top Navbar")

# 2. Mobile Drawer
mob_target = """                <a href="/tech" data-nav-page="tech"
                    class="mobile-nav-link " data-i18n="nav.tech">📚
                    鋁材工程知識庫</a>"""
mob_replacement = """                <a href="/tech" data-nav-page="tech"
                    class="mobile-nav-link " data-i18n="nav.tech">📚
                    鋁材工程知識庫</a>
                <a href="/wiki"
                    class="mobile-nav-link "
                    style="color: var(--accent-cinnabar); font-weight: 800;">📖
                    法寶金屬技術百科</a>"""

if mob_target in html and 'href="/wiki"' not in html[5000:15000]:
    html = html.replace(mob_target, mob_replacement)
    print("2. Added Wiki link to Mobile Drawer")

# 3. Homepage 4th Card in portal-dir-grid
portal_card = """                        <a href="/wiki" class="portal-dir-card glass-card portal-card-highlight">
                            <span class="portal-dir-icon">📖</span>
                            <div class="portal-dir-body">
                                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:4px;">
                                    <h4 style="margin:0;">法寶金屬技術百科全書</h4>
                                    <span class="badge-stock" style="font-size:0.75rem; padding:2px 8px; background:rgba(166,44,34,0.1); color:var(--accent-cinnabar);">10 大深度專題</span>
                                </div>
                                <p>深入解析 6061/6063 對比、7075-T651 CNC 防變形、5052 鈑金折彎、免模具費管材與漾榤陽極氧化控制。</p>
                            </div>
                            <span class="portal-dir-arrow" style="color:var(--accent-cinnabar); font-weight:700;">查閱技術百科全書 ➔</span>
                        </a>"""

portal_target = """<span class="portal-dir-arrow" data-i18n="portal.quote">立即傳圖線上估價 ➔</span>
                        </a>
                    </div>"""
portal_replacement = f"""<span class="portal-dir-arrow" data-i18n="portal.quote">立即傳圖線上估價 ➔</span>
                        </a>
{portal_card}
                    </div>"""

if portal_target in html:
    html = html.replace(portal_target, portal_replacement)
    print("3. Added Wiki 4th card to Homepage Portal Grid")

# 4. Tech Section Top Portal Banner
tech_banner = """                <!-- FAPO Metal Encyclopedia Portal Banner (10 大深度工程專題) -->
                <div class="wiki-portal-banner" style="background: linear-gradient(135deg, rgba(255, 253, 248, 0.95) 0%, rgba(246, 241, 230, 0.88) 100%); border: 1.5px solid rgba(166, 44, 34, 0.28); border-radius: 16px; padding: 22px 28px; margin-bottom: 28px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 16px; box-shadow: 0 6px 24px rgba(92, 72, 38, 0.08);">
                    <div style="display: flex; align-items: center; gap: 16px;">
                        <span style="font-size: 2.4rem; flex-shrink: 0;">📖</span>
                        <div>
                            <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 4px;">
                                <span style="background: var(--accent-cinnabar); color: #fff; font-size: 0.72rem; font-weight: 800; padding: 2px 8px; border-radius: 12px; letter-spacing: 0.5px;">全新專題專區</span>
                                <h3 style="margin: 0; font-family: var(--font-serif); font-size: 1.22rem; font-weight: 900; color: var(--text-main);">
                                    法寶金屬技術百科全書（10 大深度工程專題庫）
                                </h3>
                            </div>
                            <p style="margin: 0; font-size: 0.92rem; color: var(--text-dim); line-height: 1.6;">
                                完整收錄 6061 vs 6063 對比、7075-T651 CNC 銑削防變形、5052 折彎零破裂、免模具費管材挑選與漾榤陽極微米膜厚控制。
                            </p>
                        </div>
                    </div>
                    <a href="/wiki" class="btn btn-primary" style="padding: 12px 24px; font-weight: 800; font-size: 0.95rem; white-space: nowrap; display: inline-flex; align-items: center; gap: 8px; box-shadow: 0 4px 16px rgba(166,44,34,0.28); text-decoration: none;">
                        <span>📚 瀏覽 10 大技術專題</span> <span>➔</span>
                    </a>
                </div>"""

tech_header_end = """                    <p class="section-desc" data-i18n="tech.desc">
                        涵蓋鋁合金 15 大材料特性、1000~7000 系列選料原則、常用合金化學成分與機械性能對照表，並整合國際標準硬度試算器與調質辭典。
                    </p>
                </div>"""

if tech_header_end in html:
    html = html.replace(tech_header_end, tech_header_end + "\n\n" + tech_banner)
    print("4. Added Wiki Portal Banner inside Tech Section")

# 5. Footer Tech Column
footer_tech_target = """                    <h5 data-i18n="footer.col_tech">技術與加工</h5>
                    <ul>
                        <li><a href="/machining" data-nav-page="machining" data-i18n="nav.machining">精密加工能量</a></li>"""
footer_tech_replacement = """                    <h5 data-i18n="footer.col_tech">技術與加工</h5>
                    <ul>
                        <li><a href="/wiki" style="color: var(--accent-cinnabar); font-weight: 800;">📚 鋁合金技術百科全書 ➔</a></li>
                        <li><a href="/machining" data-nav-page="machining" data-i18n="nav.machining">精密加工能量</a></li>"""

if footer_tech_target in html:
    html = html.replace(footer_tech_target, footer_tech_replacement)
    print("5. Added Wiki link to Footer Tech Column")

with open('dist/index.html', 'w', encoding='utf-8') as f:
    f.write(html)

print("Updated dist/index.html successfully!")
