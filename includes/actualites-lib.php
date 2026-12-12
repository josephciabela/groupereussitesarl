<?php
/**
 * Actualités — Groupe Reussite SARL (refonte 12/2026)
 * ---------------------------------------------------------------
 * Rassemble deux sources dans un seul fil :
 *   1. les PUBLICATIONS (articles avec photos) : data/actualites.json,
 *      modifiables depuis l'admin (admin/actualites.php) ;
 *   2. les VIDÉOS de la chaîne YouTube, lues automatiquement
 *      (flux RSS public de la chaîne, sans clé API), mises en cache
 *      3 heures pour ne pas ralentir le site.
 * Aucune base de données n'est nécessaire.
 */

if (defined('GR_ACTU_LIB')) return;
define('GR_ACTU_LIB', 1);

// Chaîne YouTube @groupereussitesarl
const GR_YT_CHANNEL_ID = 'UCOY0oJxdNglFh5N80QCmBvg';
const GR_YT_CHANNEL_URL = 'https://www.youtube.com/@groupereussitesarl';
const GR_YT_CACHE_TTL = 10800; // 3 h

// Vidéos connues, affichées si YouTube ne répond pas (aucune page vide)
function gr_actu_videos_secours(): array
{
    return [
        ['id' => 'iFm8XHPtwsY', 'title' => 'Coulage Beton 2 niveaux', 'date' => '2026-01-20', 'description' => ''],
        ['id' => 'KtO56RJx_E0', 'title' => 'Chantier 16e rue limété', 'date' => '2026-01-16', 'description' => 'Avancée du chantier de la 16e rue Limété'],
    ];
}

function gr_actu_root(): string
{
    return dirname(__DIR__);
}

/** Lit une URL distante (file_get_contents puis cURL), délai court. */
function gr_actu_http_get(string $url): ?string
{
    $ctx = stream_context_create([
        'http' => ['timeout' => 4, 'header' => "User-Agent: GroupeReussiteSite/1.0\r\n"],
        'https' => ['timeout' => 4],
    ]);
    $body = @file_get_contents($url, false, $ctx);
    if ($body !== false && $body !== '') return $body;

    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_TIMEOUT => 5,
            CURLOPT_USERAGENT => 'GroupeReussiteSite/1.0',
        ]);
        $body = curl_exec($ch);
        curl_close($ch);
        if (is_string($body) && $body !== '') return $body;
    }
    return null;
}

function gr_actu_cache_file(): string
{
    $dir = gr_actu_root() . '/data/cache';
    if (!is_dir($dir)) @mkdir($dir, 0755, true);
    if (is_dir($dir) && is_writable($dir)) return $dir . '/youtube.json';
    return rtrim(sys_get_temp_dir(), '/\\') . '/gr_youtube_cache.json';
}

/** Dernières vidéos de la chaîne (titre, date, description, miniature). */
function gr_actu_videos(int $max = 8): array
{
    $cache = gr_actu_cache_file();
    if (is_file($cache) && (time() - filemtime($cache)) < GR_YT_CACHE_TTL) {
        $data = json_decode((string) @file_get_contents($cache), true);
        if (is_array($data) && $data) return array_slice($data, 0, $max);
    }

    $videos = [];
    $xml = gr_actu_http_get('https://www.youtube.com/feeds/videos.xml?channel_id=' . GR_YT_CHANNEL_ID);
    if ($xml && function_exists('simplexml_load_string')) {
        $prev = libxml_use_internal_errors(true);
        $feed = simplexml_load_string($xml);
        libxml_use_internal_errors($prev);
        if ($feed) {
            foreach ($feed->entry as $entry) {
                $yt = $entry->children('http://www.youtube.com/xml/schemas/2015');
                $media = $entry->children('http://search.yahoo.com/mrss/');
                $id = (string) $yt->videoId;
                if ($id === '') continue;
                $desc = '';
                if (isset($media->group->description)) $desc = (string) $media->group->description;
                $videos[] = [
                    'id' => $id,
                    'title' => (string) $entry->title,
                    'date' => substr((string) $entry->published, 0, 10),
                    'description' => trim($desc),
                ];
            }
        }
    }

    if ($videos) {
        @file_put_contents($cache, json_encode($videos, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        return array_slice($videos, 0, $max);
    }

    // YouTube injoignable : ancien cache s'il existe, sinon liste de secours
    if (is_file($cache)) {
        $data = json_decode((string) @file_get_contents($cache), true);
        if (is_array($data) && $data) return array_slice($data, 0, $max);
    }
    return array_slice(gr_actu_videos_secours(), 0, $max);
}

function gr_actu_json_file(): string
{
    return gr_actu_root() . '/data/actualites.json';
}

/** Publications (articles) saisies dans data/actualites.json. */
function gr_actu_publications(): array
{
    $file = gr_actu_json_file();
    if (!is_file($file)) return [];
    $data = json_decode((string) file_get_contents($file), true);
    if (!is_array($data)) return [];
    $items = isset($data['publications']) && is_array($data['publications']) ? $data['publications'] : $data;
    $out = [];
    foreach ($items as $p) {
        if (!is_array($p) || empty($p['title'])) continue;
        if (isset($p['published']) && !$p['published']) continue; // brouillon
        $out[] = $p;
    }
    return $out;
}

/** Retire les hashtags d'une description YouTube pour l'extrait. */
function gr_actu_clean_text(string $s): string
{
    $s = preg_replace('/(^|\s)#[\p{L}\p{N}_]+/u', ' ', $s);
    return trim(preg_replace('/\s+/u', ' ', (string) $s));
}

function gr_actu_slug(string $s): string
{
    $s = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $s) ?: $s;
    $s = strtolower(preg_replace('/[^a-zA-Z0-9]+/', '-', $s));
    return trim($s, '-') ?: 'article';
}

/**
 * Fil unique, du plus récent au plus ancien.
 * Une publication marquée "featured" passe en tête (« À la une »).
 */
function gr_actu_all(?int $limit = null): array
{
    $items = [];

    foreach (gr_actu_publications() as $p) {
        $images = array_values(array_filter((array) ($p['images'] ?? []), 'is_string'));
        $paras = $p['content'] ?? [];
        if (is_string($paras)) $paras = preg_split('/\R{2,}/', trim($paras));
        $items[] = [
            'type' => 'article',
            'slug' => !empty($p['slug']) ? $p['slug'] : gr_actu_slug($p['title']),
            'tag' => $p['category'] ?? 'Actualité',
            'title' => $p['title'],
            'excerpt' => $p['excerpt'] ?? '',
            'content' => array_values(array_filter(array_map('trim', (array) $paras))),
            'date' => $p['date'] ?? '',
            'images' => $images,
            'captions' => (array) ($p['captions'] ?? []),
            'cover' => $images[0] ?? '',
            'cta' => (!empty($p['cta_label']) && !empty($p['cta_url'])) ? ['label' => $p['cta_label'], 'url' => $p['cta_url']] : null,
            'featured' => !empty($p['featured']),
        ];
    }

    foreach (gr_actu_videos() as $v) {
        $desc = gr_actu_clean_text($v['description'] ?? '');
        $items[] = [
            'type' => 'video',
            'slug' => 'video-' . $v['id'],
            'tag' => 'Vidéo',
            'title' => $v['title'],
            'excerpt' => $desc,
            'content' => $desc !== '' ? [$desc] : [],
            'date' => $v['date'],
            'video' => $v['id'],
            'images' => [],
            'cover' => 'https://i.ytimg.com/vi/' . rawurlencode($v['id']) . '/hqdefault.jpg',
            'featured' => false,
        ];
    }

    usort($items, function ($a, $b) {
        if ($a['featured'] !== $b['featured']) return $a['featured'] ? -1 : 1;
        return strcmp((string) $b['date'], (string) $a['date']);
    });

    return $limit ? array_slice($items, 0, $limit) : $items;
}

function gr_actu_date_fr(string $date): string
{
    $ts = strtotime($date);
    if (!$ts) return '';
    $mois = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
    $j = (int) date('j', $ts);
    return ($j === 1 ? '1er' : $j) . ' ' . $mois[(int) date('n', $ts) - 1] . ' ' . date('Y', $ts);
}

function gr_e($s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
}
