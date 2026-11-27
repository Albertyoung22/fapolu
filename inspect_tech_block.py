# -*- coding: utf-8 -*-
with open('dist/index.html', 'r', encoding='utf-8') as f:
    text = f.read()

m = text.find('id="tech"')
print(text[m:m+800])
