# -*- coding: utf-8 -*-
with open('dist/index.html', 'r', encoding='utf-8') as f:
    text = f.read()

m = text.find('data-page-view="tech"')
print('Found at', m)
print(text[m:m+1200])
