# -*- coding: utf-8 -*-
with open('dist/index.html', 'r', encoding='utf-8') as f:
    text = f.read()

m = text.find('class="portal-dir-grid"')
if m != -1:
    print(text[m:m+2500])
else:
    print('Not found')
