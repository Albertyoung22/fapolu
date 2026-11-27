# -*- coding: utf-8 -*-
with open('dist/index.html', 'r', encoding='utf-8') as f:
    text = f.read()

import re
matches = [m.start() for m in re.finditer(r'href=["\']/tech["\']', text)]
print('Matches linking to /tech count:', len(matches))
for i, m in enumerate(matches):
    print(f"Match {i}:")
    print(text[max(0, m-80):min(len(text), m+220)])
    print('='*50)
