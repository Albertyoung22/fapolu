# -*- coding: utf-8 -*-
with open('dist/index.html', 'r', encoding='utf-8') as f:
    text = f.read()

m = text.find('footer.col_tech')
print(text[m-50:m+500])
