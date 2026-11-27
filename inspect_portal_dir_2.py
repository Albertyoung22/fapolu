# -*- coding: utf-8 -*-
with open('dist/index.html', 'r', encoding='utf-8') as f:
    text = f.read()

m = text.find('class="portal-dir-grid"')
print(text[m+1500:m+4000])
