# -*- coding: utf-8 -*-
"""
法寶實業有限公司 - Facebook 工業百科自動發文引擎 (Wiki to Social Loop)
將官網 10 大金屬技術百科專題自動轉換為高轉換社群貼文，建立行業權威並引流回官網。
"""

import os
import sys
import json
import argparse
import urllib.request
import urllib.parse

BASE_DIR = os.path.dirname(os.path.abspath(__file__))
WIKI_FILE = os.path.join(BASE_DIR, 'data', 'wiki_articles.json')
CONFIG_FILE = os.path.join(BASE_DIR, 'fb_config.json')
POSTED_HISTORY = os.path.join(BASE_DIR, 'data', 'wiki_posted_history.json')


def load_config():
    if os.path.exists(CONFIG_FILE):
        try:
            with open(CONFIG_FILE, 'r', encoding='utf-8') as f:
                return json.load(f)
        except Exception as e:
            print(f"[警告] 設定檔讀取失敗: {e}")
    return {}


def load_wiki_articles():
    if os.path.exists(WIKI_FILE):
        try:
            with open(WIKI_FILE, 'r', encoding='utf-8') as f:
                return json.load(f)
        except Exception as e:
            print(f"[警告] 百科檔案讀取失敗: {e}")
    return []


def format_fb_post(article):
    title = article['title']
    subtitle = article['subtitle']
    slug = article['slug']
    summary = article['summary']
    alloy = article.get('related_alloy', '6061')

    post_text = f"""【🔧 工程師實戰小抄 ‧ 法寶金屬百科全書】
🔥 {title}
—— {subtitle}

很多機構工程師與採購在發包時常問這個痛點問題：
{summary}

💡 核心重點速查：
1. 精準對標工藝：若零件要求抗拉與螺牙鎖固剛性，務必選擇結構級材料；若注重高階外觀著色與薄壁空心散熱，則選擇精細擠型合金。
2. 消除加工變形：精密 CNC 加工時，指名消除殘餘內應力的專用調質狀態（如 T651），工件開粗後不翹曲。
3. 一站式供應鏈：法寶實業千噸在庫現貨 + 2,500+ 組免開模成熟模具 + 旗下「漾榤實業」專業陽極氧化，全流程品管保證。

📖 查閱完整 3,000 字專題解析與物理參數對照表：
https://www.fapolu.com.tw/wiki/{slug}

📦 查詢 {alloy} 全部現貨在庫規格（支援定寸無毛邊裁切）：
https://www.fapolu.com.tw/specs/alloy/{alloy}

💬 LINE 專人快速詢價（秒速發圖估價）：
https://line.me/R/ti/p/@fapolu

#法寶實業 #鋁合金 #金屬百科 #機構工程師 #CNC加工 #材料選用 #陽極氧化 #7075 #6061 #5052 #鈑金折彎
"""
    return post_text.strip()


def post_to_facebook(message, dry_run=False):
    config = load_config()
    page_id = config.get('page_id') or '1392853940586091'
    access_token = config.get('page_access_token')

    if dry_run or not access_token:
        print("\n" + "="*60)
        print("【DRY RUN 模擬發文預覽】")
        print("目標專頁 ID:", page_id)
        print("發布內容：\n")
        print(message)
        print("="*60 + "\n")
        return {"success": True, "dry_run": True}

    url = f"https://graph.facebook.com/v21.0/{page_id}/feed"
    payload = urllib.parse.urlencode({
        'message': message,
        'access_token': access_token
    }).encode('utf-8')

    req = urllib.request.Request(url, data=payload, method='POST')
    try:
        with urllib.request.urlopen(req, timeout=15) as res:
            res_data = json.loads(res.read().decode('utf-8'))
            print(f"[成功] 貼文發布成功！ Post ID: {res_data.get('id')}")
            return {"success": True, "post_id": res_data.get('id')}
    except Exception as e:
        print(f"[失敗] 發布至 Facebook 失敗: {e}")
        return {"success": False, "error": str(e)}


def main():
    parser = argparse.ArgumentParser(description="法寶金屬百科 FB 自動發布引擎")
    parser.add_argument('--slug', type=str, help='指定要發布的百科文章 slug')
    parser.add_argument('--all', action='store_true', help='列出所有可發布的百科專題')
    parser.add_argument('--dry-run', action='store_true', default=True, help='模擬預覽不真實發布')
    parser.add_argument('--live', action='store_true', help='真實發布到 Facebook')

    args = parser.parse_args()
    articles = load_wiki_articles()

    if not articles:
        print("未找到任何百科專題！")
        return

    if args.all:
        print(f"共有 {len(articles)} 篇百科專題可用：")
        for i, a in enumerate(articles, 1):
            print(f"{i}. [{a['slug']}] {a['title']}")
        return

    # Pick article
    target = None
    if args.slug:
        for a in articles:
            if a['slug'] == args.slug:
                target = a
                break
    else:
        target = articles[0]

    if not target:
        print(f"找不到指定的文章 slug: {args.slug}")
        return

    msg = format_fb_post(target)
    is_dry = not args.live
    post_to_facebook(msg, dry_run=is_dry)


if __name__ == '__main__':
    main()
