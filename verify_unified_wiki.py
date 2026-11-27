# -*- coding: utf-8 -*-
import urllib.request
import ssl

ctx = ssl.create_default_context()
ctx.check_hostname = False
ctx.verify_mode = ssl.CERT_NONE

urls = [
    ('Wiki Hub', 'https://www.fapolu.com.tw/wiki'),
    ('Wiki Detail', 'https://www.fapolu.com.tw/wiki/6061-vs-6063'),
]

for name, url in urls:
    req = urllib.request.Request(url, headers={'User-Agent': 'Mozilla/5.0'})
    with urllib.request.urlopen(req, context=ctx, timeout=15) as res:
        content = res.read().decode('utf-8', errors='ignore')
        print(f"[{name}] HTTP {res.status}, Length: {len(content)}")
        print("  Has master style.css:", 'style.css?v=38.0' in content)
        print("  Has official navbar:", 'class="navbar"' in content)
        print("  Has official footer:", 'class="footer"' in content)
        print("  Has Noto Serif TC font:", 'Noto+Serif+TC' in content)
        print("  Has Breadcrumb bar:", 'subpage-topbar' in content)
