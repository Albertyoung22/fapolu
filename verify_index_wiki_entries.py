# -*- coding: utf-8 -*-
import urllib.request
import ssl

ctx = ssl.create_default_context()
ctx.check_hostname = False
ctx.verify_mode = ssl.CERT_NONE

req = urllib.request.Request('https://www.fapolu.com.tw/?v=wiki_check', headers={'User-Agent': 'Mozilla/5.0'})
with urllib.request.urlopen(req, context=ctx, timeout=15) as res:
    html = res.read().decode('utf-8', errors='ignore')
    print("HTTP Status:", res.status)
    print("1. Has Navbar '📚 金屬百科' link:", '📚 金屬百科' in html)
    print("2. Has Tech section portal banner:", 'wiki-portal-banner' in html)
    print("3. Has Homepage 4th card for Wiki:", '法寶金屬技術百科全書' in html)
    print("4. Has Footer Wiki link:", '📚 鋁合金技術百科全書 ➔' in html)
    print("5. Has Mobile Drawer Wiki link:", '法寶金屬技術百科 (10大專題)' in html)
