<?php
/**
 * Dynamic XML Sitemap Generator for Fapolu Enterprise (法寶實業有限公司)
 * Supports 3,000+ In-Stock & Mold Specifications for Programmatic SEO
 */

header('Content-Type: application/xml; charset=utf-8');

$cache_file = __DIR__ . '/data/sitemap_cache.xml';
$cache_ttl = 86400; // 24 hours

// If valid cache exists and no flush requested, output cache immediately
if (!isset($_GET['flush']) && !isset($_GET['nocache']) && file_exists($cache_file) && (time() - filemtime($cache_file)) < $cache_ttl) {
    header('X-Cache: HIT');
    readfile($cache_file);
    exit;
}

header('X-Cache: MISS');

$base_url = 'https://www.fapolu.com.tw';
$today = date('Y-m-d');

$urls = array();

// 1. Core Corporate & Product Landing Pages
$core_pages = array(
    array('loc' => '/', 'priority' => '1.0', 'changefreq' => 'daily'),
    array('loc' => '/specs', 'priority' => '0.95', 'changefreq' => 'daily'),
    array('loc' => '/calc', 'priority' => '0.95', 'changefreq' => 'weekly'),
    array('loc' => '/hardness', 'priority' => '0.95', 'changefreq' => 'weekly'),
    array('loc' => '/cut-1pc', 'priority' => '0.95', 'changefreq' => 'weekly'),
    array('loc' => '/faq', 'priority' => '0.95', 'changefreq' => 'weekly'),
    array('loc' => '/cad-quote', 'priority' => '0.95', 'changefreq' => 'weekly'),
    array('loc' => '/hakudo', 'priority' => '0.92', 'changefreq' => 'weekly'),
    array('loc' => '/network', 'priority' => '0.85', 'changefreq' => 'weekly'),
    array('loc' => '/products', 'priority' => '0.9', 'changefreq' => 'weekly'),
    array('loc' => '/machining', 'priority' => '0.85', 'changefreq' => 'weekly'),
    array('loc' => '/tech', 'priority' => '0.85', 'changefreq' => 'weekly'),
    array('loc' => '/lab', 'priority' => '0.9', 'changefreq' => 'weekly'),
    array('loc' => '/cases', 'priority' => '0.8', 'changefreq' => 'weekly'),
    array('loc' => '/about', 'priority' => '0.8', 'changefreq' => 'weekly'),
    array('loc' => '/contact', 'priority' => '0.9', 'changefreq' => 'daily'),
    array('loc' => '/yangtech', 'priority' => '0.85', 'changefreq' => 'weekly'),
);

foreach ($core_pages as $cp) {
    $urls[] = array(
        'loc' => $base_url . $cp['loc'],
        'lastmod' => $today,
        'changefreq' => $cp['changefreq'],
        'priority' => $cp['priority']
    );
}

// 1.5 FAPO Metal Industrial Encyclopedia Articles
$wiki_file = __DIR__ . '/data/wiki_articles.json';
if (!file_exists($wiki_file)) {
    $wiki_file = __DIR__ . '/../data/wiki_articles.json';
}
if (file_exists($wiki_file)) {
    $wiki_articles = json_decode(file_get_contents($wiki_file), true);
    if (is_array($wiki_articles)) {
        foreach ($wiki_articles as $wa) {
            $urls[] = array(
                'loc' => $base_url . '/wiki/' . $wa['slug'],
                'lastmod' => $today,
                'changefreq' => 'weekly',
                'priority' => '0.9'
            );
        }
    }
}

// 2. Main High-Demand Alloy Hub Pages
$alloys = array('6061', '7075', '5052', '5083', '1050', '6063', '2024');
foreach ($alloys as $alloy) {
    $urls[] = array(
        'loc' => $base_url . '/specs/alloy/' . $alloy,
        'lastmod' => $today,
        'changefreq' => 'weekly',
        'priority' => '0.85'
    );
}

// 3. Fetch Categories and All 3,071 Items from MariaDB or JSON fallback
$categories = array();
$items = array();

try {
    $pdo = new PDO("mysql:host=localhost;port=3306;dbname=fapolu_db;charset=utf8mb4", 'fapolu_user', 'Fapolu2026', array(
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_TIMEOUT => 3
    ));

    // Categories
    $cat_stmt = $pdo->query("SELECT DISTINCT category FROM specs WHERE category != '' ORDER BY category ASC");
    $categories = $cat_stmt->fetchAll(PDO::FETCH_COLUMN);

    // Items
    $item_stmt = $pdo->query("SELECT id, updated_at FROM specs ORDER BY id ASC");
    $items = $item_stmt->fetchAll();

} catch (Exception $e) {
    // Fallback to JSON
    $specs_file = __DIR__ . '/data/inventory_specs.json';
    if (!file_exists($specs_file)) {
        $specs_file = __DIR__ . '/static/data/inventory_specs.json';
    }
    if (file_exists($specs_file)) {
        $raw_specs = json_decode(file_get_contents($specs_file), true);
        if (is_array($raw_specs)) {
            foreach ($raw_specs as $it) {
                if (!empty($it['category']) && !in_array($it['category'], $categories)) {
                    $categories[] = $it['category'];
                }
                $items[] = array(
                    'id' => $it['id'] ?? $it['no'],
                    'updated_at' => $it['updatedAt'] ?? $today
                );
            }
        }
    }
}

// 4. Add Category Hub Pages
foreach ($categories as $cat) {
    $urls[] = array(
        'loc' => $base_url . '/specs/category/' . rawurlencode($cat),
        'lastmod' => $today,
        'changefreq' => 'weekly',
        'priority' => '0.8'
    );
}

// 5. Add All 3,071 Spec Detail Landing Pages
foreach ($items as $it) {
    $item_id = $it['id'];
    $item_mod = !empty($it['updated_at']) ? substr($it['updated_at'], 0, 10) : $today;
    $urls[] = array(
        'loc' => $base_url . '/specs/item/' . $item_id,
        'lastmod' => $item_mod,
        'changefreq' => 'monthly',
        'priority' => '0.7'
    );
}

// 6. Build XML Output
ob_start();
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

foreach ($urls as $u) {
    echo "  <url>\n";
    echo "    <loc>" . htmlspecialchars($u['loc'], ENT_XML1, 'UTF-8') . "</loc>\n";
    echo "    <lastmod>" . $u['lastmod'] . "</lastmod>\n";
    echo "    <changefreq>" . $u['changefreq'] . "</changefreq>\n";
    echo "    <priority>" . $u['priority'] . "</priority>\n";
    echo "  </url>\n";
}

echo '</urlset>' . "\n";
$xml_content = ob_get_clean();

// Save cache
@file_put_contents($cache_file, $xml_content);

echo $xml_content;
?>
