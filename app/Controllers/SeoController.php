<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;
use App\Core\Request;

class SeoController
{
    public function sitemapXml(Request $request): void
    {
        header('Content-Type: application/xml; charset=utf-8');
        $urls = [
            ['loc' => full_url('/'), 'priority' => '1.0'],
            ['loc' => full_url('/shop'), 'priority' => '0.9'],
            ['loc' => full_url('/about'), 'priority' => '0.7'],
            ['loc' => full_url('/wholesale'), 'priority' => '0.7'],
            ['loc' => full_url('/contact'), 'priority' => '0.7'],
        ];

        $cats = Database::fetchAll('SELECT slug, updated_at FROM categories WHERE is_active = 1 AND is_archived = 0');
        foreach ($cats as $c) {
            $urls[] = ['loc' => full_url('/category/' . $c['slug']), 'lastmod' => substr($c['updated_at'], 0, 10), 'priority' => '0.8'];
        }

        $prods = Database::fetchAll('SELECT slug, updated_at FROM products WHERE is_active = 1 AND is_archived = 0');
        foreach ($prods as $p) {
            $urls[] = ['loc' => full_url('/product/' . $p['slug']), 'lastmod' => substr($p['updated_at'], 0, 10), 'priority' => '0.8'];
        }

        $pages = Database::fetchAll('SELECT slug, updated_at FROM content_pages WHERE is_active = 1');
        foreach ($pages as $pg) {
            $urls[] = ['loc' => full_url('/page/' . $pg['slug']), 'lastmod' => substr($pg['updated_at'], 0, 10), 'priority' => '0.5'];
        }

        $articles = Database::fetchAll('SELECT slug, updated_at FROM homepage_articles WHERE is_active = 1');
        foreach ($articles as $art) {
            $urls[] = ['loc' => full_url('/article/' . $art['slug']), 'lastmod' => substr($art['updated_at'], 0, 10), 'priority' => '0.6'];
        }

        echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        foreach ($urls as $u) {
            echo "  <url>\n";
            echo '    <loc>' . htmlspecialchars($u['loc'], ENT_XML1, 'UTF-8') . "</loc>\n";
            if (!empty($u['lastmod'])) {
                echo '    <lastmod>' . htmlspecialchars($u['lastmod'], ENT_XML1, 'UTF-8') . "</lastmod>\n";
            }
            echo '    <priority>' . $u['priority'] . "</priority>\n";
            echo "  </url>\n";
        }
        echo '</urlset>';
    }

    public function robotsTxt(Request $request): void
    {
        header('Content-Type: text/plain; charset=utf-8');
        echo "User-agent: *\n";
        echo "Allow: /\n";
        echo "Disallow: /admin\n";
        echo "Disallow: /cart\n";
        echo "Disallow: /checkout\n";
        echo "Disallow: /account\n";
        echo "Disallow: /order-confirmation\n";
        echo "Sitemap: " . full_url('/sitemap.xml') . "\n";
    }
}

