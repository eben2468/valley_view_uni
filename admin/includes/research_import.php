<?php
/**
 * VVU Scholar — data import and metric sync.
 *
 * Five ways to get real records into the portal, in descending order of how
 * reliably they work from a server:
 *
 *   1. Crossref REST API  — open, no key, no rate-limit problems, and it is the
 *      only source here that returns citation counts (is-referenced-by-count).
 *   2. ORCID public API   — open, no key. Authoritative for "what did this
 *      person write", but carries no citation counts; enrich via Crossref.
 *   3. BibTeX paste/upload — what Google Scholar's own "Export" button gives
 *      you. Always works, because the browser did the fetching.
 *   4. CSV paste/upload    — the other Google Scholar export format.
 *   5. Google Scholar scrape — best-effort. Google serves a CAPTCHA to most
 *      datacentre IPs, so this fails on a lot of hosts. When it does, the
 *      caller is told plainly to use (3) or (4) instead rather than being left
 *      with a silent no-op.
 *   6. ResearchGate — refuses servers altogether, so it is read from the page
 *      the person copies or saves in their own browser, then completed from
 *      Crossref. Scopus, Web of Science, Academia.edu and the rest come in
 *      the same way, as an exported file or a copied page.
 *   7. One search over every open platform (vvur_platform_search).
 *
 * Nothing here writes to the database. Each importer returns a normalised
 * array; admin/manage_research.php decides what to persist.
 */

if (!defined('VVU_RESEARCH_IMPORT')) {
    define('VVU_RESEARCH_IMPORT', 1);

/** How long any single outbound request may take. */
define('VVUR_HTTP_TIMEOUT', 20);

/**
 * One outbound GET. Returns ['ok' => bool, 'body' => string, 'status' => int,
 * 'error' => string].
 *
 * Uses cURL when it is available and falls back to a stream context, because
 * some shared hosts ship one and not the other.
 */
function vvur_http_get($url, array $headers = [])
{
    $out = ['ok' => false, 'body' => '', 'status' => 0, 'error' => ''];

    if (!preg_match('#^https://#i', $url)) {
        $out['error'] = 'Only https:// URLs are fetched.';
        return $out;
    }

    $ua = 'Mozilla/5.0 (compatible; VVUScholarBot/1.0; +https://vvu.edu.gh/research/) '
        . 'PHP/' . PHP_VERSION;

    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS      => 4,
            CURLOPT_TIMEOUT        => VVUR_HTTP_TIMEOUT,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_USERAGENT      => $ua,
            CURLOPT_HTTPHEADER     => array_merge(['Accept-Language: en'], $headers),
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_ENCODING       => '',
        ]);
        $body   = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err    = curl_error($ch);
        curl_close($ch);

        $out['status'] = $status;
        if ($body === false) {
            // A CA-bundle that has never been configured is the usual cause on
            // XAMPP; say so rather than "SSL error".
            $out['error'] = $err ?: 'The request failed.';
            if (stripos($err, 'certificate') !== false) {
                $out['error'] .= ' Set curl.cainfo in php.ini to a cacert.pem bundle.';
            }
            return $out;
        }
        $out['body'] = (string) $body;
        $out['ok']   = $status >= 200 && $status < 300;
        if (!$out['ok']) {
            $out['error'] = 'The source answered HTTP ' . $status . '.';
        }
        return $out;
    }

    if (!ini_get('allow_url_fopen')) {
        $out['error'] = 'This server has neither the cURL extension nor allow_url_fopen, '
            . 'so it cannot fetch remote data. Use the BibTeX or CSV import instead.';
        return $out;
    }

    $context = stream_context_create(['http' => [
        'method'        => 'GET',
        'timeout'       => VVUR_HTTP_TIMEOUT,
        'header'        => implode("\r\n", array_merge(['User-Agent: ' . $ua, 'Accept-Language: en'], $headers)),
        'ignore_errors' => true,
    ]]);
    $body = @file_get_contents($url, false, $context);
    if ($body === false) {
        $out['error'] = 'The request failed.';
        return $out;
    }
    $status = 0;
    foreach (($http_response_header ?? []) as $line) {
        if (preg_match('#^HTTP/\S+\s+(\d{3})#', $line, $m)) { $status = (int) $m[1]; }
    }
    $out['status'] = $status;
    $out['body']   = $body;
    $out['ok']     = $status >= 200 && $status < 300;
    if (!$out['ok']) {
        $out['error'] = 'The source answered HTTP ' . $status . '.';
    }
    return $out;
}

/**
 * OpenAlex query parameters plus the API key, when one is set in
 * Admin → Research Portal → Data Quality & Sync. Without a key OpenAlex
 * shares a small daily budget between everyone on the server's IP address and
 * starts answering 401 once it is spent; a free key has its own budget.
 */
function vvur_oa_q(array $params)
{
    global $pdo;
    static $key = null;
    if ($key === null) {
        $key = '';
        if ($pdo instanceof PDO && function_exists('r_set')) {
            $key = trim((string) r_set($pdo, 'openalex_api_key', ''));
        }
    }
    if ($key !== '') {
        $params['api_key'] = $key;
    }
    return $params;
}

/** A plain-language explanation for an OpenAlex refusal. */
function vvur_oa_error(array $res)
{
    if (in_array((int) ($res['status'] ?? 0), [401, 403, 429], true)) {
        return 'OpenAlex refused the request (HTTP ' . (int) $res['status'] . '): the free daily allowance for this server '
             . 'is used up. Get a free API key at openalex.org/settings/api and paste it into '
             . 'Admin → Research Portal → Data Quality & Sync.';
    }
    return (string) ($res['error'] ?? 'OpenAlex could not be reached.');
}

/** A blank normalised publication, so every importer returns the same shape. */
function vvur_blank_publication()
{
    return [
        'title' => '', 'authors' => '', 'venue' => '', 'publisher' => '',
        'pub_year' => null, 'volume' => '', 'issue' => '', 'pages' => '',
        'doi' => '', 'url' => '', 'abstract' => '', 'keywords' => '',
        'citations' => 0, 'pub_type' => 'journal', 'is_open_access' => 0,
        'source' => 'manual', 'external_id' => '',
    ];
}

/** Crossref and BibTeX type names → our pub_type enum. */
function vvur_map_type($raw)
{
    $raw = strtolower(trim((string) $raw));
    $map = [
        'journal-article' => 'journal', 'article' => 'journal', 'article-journal' => 'journal',
        'proceedings-article' => 'conference', 'inproceedings' => 'conference', 'conference' => 'conference',
        'book' => 'book', 'monograph' => 'book', 'edited-book' => 'book',
        'book-chapter' => 'chapter', 'incollection' => 'chapter', 'chapter' => 'chapter',
        'dissertation' => 'thesis', 'phdthesis' => 'thesis', 'mastersthesis' => 'thesis', 'thesis' => 'thesis',
        'report' => 'report', 'techreport' => 'report', 'posted-content' => 'preprint',
        'preprint' => 'preprint', 'dataset' => 'dataset', 'patent' => 'patent',
        // Scopus, Web of Science and EndNote wording
        'journal article' => 'journal', 'review' => 'journal', 'letter' => 'journal', 'editorial' => 'journal', 'note' => 'journal', 'short survey' => 'journal',
        'conference paper' => 'conference', 'conference review' => 'conference', 'proceedings paper' => 'conference', 'conference proceedings' => 'conference',
        'book chapter' => 'chapter', 'book section' => 'chapter',
    ];
    return $map[$raw] ?? 'other';
}

/* ==========================================================================
   1. Crossref
   ========================================================================== */

/**
 * Search Crossref. $args: author, affiliation, title, doi, rows, from_year.
 *
 * Crossref asks callers to identify themselves; the mailto parameter is what
 * gets this request into their faster "polite" pool.
 */
function vvur_crossref_search(array $args)
{
    $rows = max(1, min(100, (int) ($args['rows'] ?? 40)));

    if (!empty($args['doi'])) {
        $doi = ltrim(trim((string) $args['doi']), '/');
        $doi = preg_replace('#^https?://(dx\.)?doi\.org/#i', '', $doi);
        $res = vvur_http_get('https://api.crossref.org/works/' . rawurlencode($doi)
            . '?mailto=research@vvu.edu.gh', ['Accept: application/json']);
        if (!$res['ok']) {
            return ['ok' => false, 'error' => 'Crossref did not return that DOI. ' . $res['error'], 'items' => []];
        }
        $json = json_decode($res['body'], true);
        $item = $json['message'] ?? null;
        return ['ok' => (bool) $item, 'error' => $item ? '' : 'Crossref returned no record.',
                'items' => $item ? [vvur_crossref_item($item)] : []];
    }

    $params = ['rows' => $rows, 'mailto' => 'research@vvu.edu.gh'];
    if (!empty($args['author']))      { $params['query.author'] = $args['author']; }
    if (!empty($args['affiliation'])) { $params['query.affiliation'] = $args['affiliation']; }
    if (!empty($args['title']))       { $params['query.bibliographic'] = $args['title']; }
    if (!empty($args['from_year']))   { $params['filter'] = 'from-pub-date:' . ((int) $args['from_year']) . '-01-01'; }

    if (!isset($params['query.author'], $params['query.affiliation'], $params['query.bibliographic'])
        && count($params) <= 2) {
        return ['ok' => false, 'error' => 'Give Crossref something to search on — an author, an affiliation, a title or a DOI.', 'items' => []];
    }

    $res = vvur_http_get('https://api.crossref.org/works?' . http_build_query($params),
        ['Accept: application/json']);
    if (!$res['ok']) {
        return ['ok' => false, 'error' => 'Crossref could not be reached. ' . $res['error'], 'items' => []];
    }

    $json  = json_decode($res['body'], true);
    $items = $json['message']['items'] ?? [];
    return ['ok' => true, 'error' => '', 'items' => array_map('vvur_crossref_item', $items)];
}

/** One Crossref record → our normalised shape. */
function vvur_crossref_item(array $item)
{
    $p = vvur_blank_publication();

    $p['title']   = trim((string) ($item['title'][0] ?? ''));
    $p['venue']   = trim((string) ($item['container-title'][0] ?? ''));
    $p['publisher'] = trim((string) ($item['publisher'] ?? ''));
    $p['volume']  = (string) ($item['volume'] ?? '');
    $p['issue']   = (string) ($item['issue'] ?? '');
    $p['pages']   = (string) ($item['page'] ?? '');
    $p['doi']     = (string) ($item['DOI'] ?? '');
    $p['url']     = (string) ($item['URL'] ?? '');
    $p['citations'] = (int) ($item['is-referenced-by-count'] ?? 0);
    $p['pub_type'] = vvur_map_type($item['type'] ?? '');
    $p['source']   = 'crossref';
    $p['external_id'] = $p['doi'];

    // Crossref gives the date as nested parts, newest issued date first.
    $parts = $item['issued']['date-parts'][0]
        ?? $item['published-print']['date-parts'][0]
        ?? $item['published-online']['date-parts'][0]
        ?? [];
    if (!empty($parts[0])) {
        $p['pub_year'] = (int) $parts[0];
    }

    $names = [];
    foreach (($item['author'] ?? []) as $a) {
        $name = trim(($a['given'] ?? '') . ' ' . ($a['family'] ?? ''));
        if ($name === '' && !empty($a['name'])) { $name = $a['name']; }
        if ($name !== '') { $names[] = $name; }
    }
    $p['authors'] = implode(', ', $names);

    // The abstract arrives as JATS XML; strip the tags but keep the prose.
    if (!empty($item['abstract'])) {
        $p['abstract'] = trim(html_entity_decode(strip_tags((string) $item['abstract']), ENT_QUOTES, 'UTF-8'));
    }

    // A Creative Commons licence on the full text is a reliable open-access
    // signal; a publisher's own "tdm" licence is not, so only CC counts.
    foreach (($item['license'] ?? []) as $lic) {
        if (stripos((string) ($lic['URL'] ?? ''), 'creativecommons.org') !== false) {
            $p['is_open_access'] = 1;
            break;
        }
    }
    if (!empty($item['subject'])) {
        $p['keywords'] = implode(', ', array_slice((array) $item['subject'], 0, 8));
    }

    return $p;
}

/* ==========================================================================
   1b. OpenAlex — the whole institutional corpus in one call
   ========================================================================== */

/** Valley View University in OpenAlex. */
define('VVUR_OPENALEX_INSTITUTION', 'I3133169337');

/**
 * Every work carrying a Valley View University affiliation, straight from
 * OpenAlex. This is the source the portal's catalogue was first built from:
 * open, no key, and unlike Crossref it resolves the institution itself, so one
 * request returns the University's whole output rather than whatever an
 * affiliation string happens to match.
 *
 * $args: institution (OpenAlex id), author (OpenAlex author id), from_year,
 *        pages (how many pages of 100 to walk), cursor.
 */
function vvur_openalex_works(array $args = [])
{
    $institution = trim((string) ($args['institution'] ?? VVUR_OPENALEX_INSTITUTION));
    $maxPages    = max(1, min(20, (int) ($args['pages'] ?? 3)));

    $filters = [];
    if ($institution !== '') {
        $filters[] = 'institutions.id:' . $institution;
    }
    if (!empty($args['author'])) {
        $filters[] = 'author.id:' . trim((string) $args['author']);
    }
    if (!empty($args['from_year'])) {
        $filters[] = 'from_publication_date:' . ((int) $args['from_year']) . '-01-01';
    }
    if (!$filters) {
        return ['ok' => false, 'error' => 'Give OpenAlex an institution or an author to search on.', 'items' => []];
    }

    $select = 'id,doi,title,publication_year,type,cited_by_count,authorships,primary_location,biblio,open_access,primary_topic';
    $cursor = (string) ($args['cursor'] ?? '*');
    $items  = [];

    for ($page = 0; $page < $maxPages && $cursor !== ''; $page++) {
        $url = 'https://api.openalex.org/works?' . http_build_query(vvur_oa_q([
            'filter'   => implode(',', $filters),
            'per-page' => 100,
            'select'   => $select,
            'cursor'   => $cursor,
            'mailto'   => 'research@vvu.edu.gh',
        ]));

        $res = vvur_http_get($url, ['Accept: application/json']);
        if (!$res['ok']) {
            // Anything already collected is still worth offering.
            if ($items) {
                break;
            }
            return ['ok' => false, 'error' => 'OpenAlex could not be reached. ' . $res['error'], 'items' => []];
        }

        $json = json_decode($res['body'], true);
        $rows = $json['results'] ?? [];
        if (!$rows) {
            break;
        }
        foreach ($rows as $work) {
            $item = vvur_openalex_item($work);
            if ($item['title'] !== '') {
                $items[] = $item;
            }
        }
        $cursor = (string) ($json['meta']['next_cursor'] ?? '');
    }

    return $items
        ? ['ok' => true, 'error' => '', 'items' => $items]
        : ['ok' => false, 'error' => 'OpenAlex returned no works for that filter.', 'items' => []];
}

/** One OpenAlex work → our normalised shape. */
function vvur_openalex_item(array $work)
{
    $p = vvur_blank_publication();

    $p['title']     = trim((string) ($work['title'] ?? ''));
    $p['pub_year']  = $work['publication_year'] ?: null;
    $p['citations'] = (int) ($work['cited_by_count'] ?? 0);
    $p['doi']       = preg_replace('#^https?://(dx\.)?doi\.org/#i', '', (string) ($work['doi'] ?? ''));
    $p['url']       = (string) ($work['primary_location']['landing_page_url'] ?? '');
    $p['is_open_access'] = !empty($work['open_access']['is_oa']) ? 1 : 0;
    $p['source']    = 'openalex';
    $p['external_id'] = ($work['id'] ?? '') ? substr(strrchr($work['id'], '/'), 1) : '';

    $source = $work['primary_location']['source'] ?? [];
    $p['venue']     = (string) ($source['display_name'] ?? '');
    $p['publisher'] = (string) ($source['host_organization_name'] ?? '');

    $biblio = $work['biblio'] ?? [];
    $p['volume'] = (string) ($biblio['volume'] ?? '');
    $p['issue']  = (string) ($biblio['issue'] ?? '');
    if (!empty($biblio['first_page'])) {
        $p['pages'] = (string) $biblio['first_page'];
        if (!empty($biblio['last_page']) && $biblio['last_page'] !== $biblio['first_page']) {
            $p['pages'] .= '-' . $biblio['last_page'];
        }
    }

    $names = [];
    foreach (($work['authorships'] ?? []) as $authorship) {
        $name = trim((string) ($authorship['author']['display_name'] ?? ''));
        if ($name !== '') { $names[] = $name; }
    }
    $p['authors'] = implode(', ', $names);

    // OpenAlex types use their own vocabulary; map onto ours.
    $typeMap = [
        'article' => 'journal', 'review' => 'journal', 'editorial' => 'journal',
        'letter' => 'journal', 'erratum' => 'journal', 'retraction' => 'journal',
        'book-review' => 'journal', 'conference-paper' => 'conference',
        'conference-abstract' => 'conference', 'book' => 'book', 'book-chapter' => 'chapter',
        'dissertation' => 'thesis', 'report' => 'report', 'preprint' => 'preprint',
        'dataset' => 'dataset', 'paratext' => 'other', 'peer-review' => 'other',
    ];
    $p['pub_type'] = $typeMap[strtolower((string) ($work['type'] ?? ''))] ?? vvur_map_type($work['type'] ?? '');

    $topic = $work['primary_topic']['display_name'] ?? '';
    $field = $work['primary_topic']['field']['display_name'] ?? '';
    $p['keywords'] = trim(implode(', ', array_filter([$topic, $field])));

    return $p;
}

/* ==========================================================================
   2. ORCID
   ========================================================================== */

/** An ORCID "works" answer → publications. */
function vvur_orcid_items(array $json, $max)
{
    $items = [];
    foreach (($json['group'] ?? []) as $group) {
        if (count($items) >= $max) { break; }

        $summary = $group['work-summary'][0] ?? null;
        if (!$summary) { continue; }

        $p = vvur_blank_publication();
        $p['title']    = trim((string) ($summary['title']['title']['value'] ?? ''));
        $p['venue']    = trim((string) ($summary['journal-title']['value'] ?? ''));
        $p['pub_type'] = vvur_map_type($summary['type'] ?? '');
        $p['source']   = 'orcid';
        $p['url']      = (string) ($summary['url']['value'] ?? '');

        $year = $summary['publication-date']['year']['value'] ?? null;
        if ($year) { $p['pub_year'] = (int) $year; }

        foreach (($group['external-ids']['external-id'] ?? $summary['external-ids']['external-id'] ?? []) as $ext) {
            if (strtolower((string) ($ext['external-id-type'] ?? '')) === 'doi') {
                $p['doi'] = (string) ($ext['external-id-value'] ?? '');
                break;
            }
        }
        $p['external_id'] = $p['doi'] ?: ((string) ($summary['put-code'] ?? ''));

        if ($p['title'] !== '') { $items[] = $p; }
    }
    return $items;
}

/**
 * Every work on a public ORCID record. ORCID carries no citation counts, so
 * each DOI it hands back is looked up in Crossref when $enrich is on.
 */
function vvur_orcid_works($orcid, $enrich = true, $max = 60)
{
    $orcid = trim((string) $orcid);
    $orcid = preg_replace('#^https?://orcid\.org/#i', '', $orcid);
    if (!preg_match('/^\d{4}-\d{4}-\d{4}-\d{3}[\dX]$/i', $orcid)) {
        return ['ok' => false, 'error' => 'That is not a valid ORCID iD. It looks like 0000-0002-1825-0097.', 'items' => []];
    }

    $res = vvur_http_get('https://pub.orcid.org/v3.0/' . $orcid . '/works',
        ['Accept: application/json']);
    if (!$res['ok']) {
        return ['ok' => false, 'error' => 'ORCID could not be reached. ' . $res['error'], 'items' => []];
    }

    $items = vvur_orcid_items(json_decode($res['body'], true) ?: [], $max);

    // Crossref fills in the byline, the pagination and — the point of the
    // exercise — the citation count. Capped so one import cannot make 60
    // outbound requests and time the page out.
    if ($enrich) {
        $budget = 25;
        foreach ($items as $i => $p) {
            if ($budget <= 0 || $p['doi'] === '') { continue; }
            $budget--;
            $cr = vvur_crossref_search(['doi' => $p['doi']]);
            if ($cr['ok'] && $cr['items']) {
                $rich = $cr['items'][0];
                // ORCID's own title and venue are the author's; keep them.
                $rich['title'] = $p['title'] !== '' ? $p['title'] : $rich['title'];
                $rich['venue'] = $p['venue'] !== '' ? $p['venue'] : $rich['venue'];
                $rich['source'] = 'orcid';
                $items[$i] = $rich;
            }
        }
    }

    return ['ok' => true, 'error' => '', 'items' => $items];
}

/* ==========================================================================
   3. BibTeX  (what Google Scholar's Export button produces)
   ========================================================================== */

/**
 * BibTeX writes a byline as "Mensah, Kwame and Serwaa, Ama" — surname first,
 * entries joined by the word "and". Splitting on the comma alone would turn
 * three authors into six, so split on " and " first, then put each name back
 * into reading order.
 */
function vvur_bibtex_names($raw)
{
    $names = preg_split('/\s+and\s+/i', (string) $raw);
    $out = [];
    foreach ($names as $name) {
        $name = trim($name);
        if ($name === '') { continue; }
        if (substr_count($name, ',') === 1) {
            [$last, $first] = array_map('trim', explode(',', $name));
            $name = trim($first . ' ' . $last);
        }
        $out[] = $name;
    }
    return implode(', ', $out);
}
/** Parse a BibTeX file or paste into normalised publications. */
function vvur_parse_bibtex($text)
{
    $text  = (string) $text;
    $items = [];

    // A regex cannot reliably find where an entry ends: the body is full of
    // braces of its own. Walk the string instead and match them by depth.
    $matches = [];
    $length  = strlen($text);
    $cursor  = 0;
    while (($at = strpos($text, '@', $cursor)) !== false) {
        if (!preg_match('/^@(\w+)\s*\{/', substr($text, $at, 64), $head)) {
            $cursor = $at + 1;
            continue;
        }
        $open  = $at + strlen($head[0]) - 1;   // the entry's opening brace
        $depth = 0;
        $close = -1;
        for ($i = $open; $i < $length; $i++) {
            if ($text[$i] === '{') {
                $depth++;
            } elseif ($text[$i] === '}') {
                if (--$depth === 0) { $close = $i; break; }
            }
        }
        if ($close === -1) { break; }          // unterminated entry — stop here

        $body  = substr($text, $open + 1, $close - $open - 1);
        $comma = strpos($body, ',');
        $matches[] = [
            $head[1],
            $comma === false ? '' : substr($body, 0, $comma),   // cite key
            $comma === false ? $body : substr($body, $comma + 1), // fields
        ];
        $cursor = $close + 1;
    }

    if (!$matches) {
        return ['ok' => false, 'error' => 'No BibTeX entries found. An entry starts with @article{ and ends with a closing brace.', 'items' => []];
    }

    foreach ($matches as $m) {
        $p = vvur_blank_publication();
        $p['pub_type']    = vvur_map_type($m[0]);
        $p['source']      = 'bibtex';
        $p['external_id'] = trim($m[1]);

        // field = {value} | field = "value" | field = value
        preg_match_all('/(\w+)\s*=\s*(\{((?:[^{}]|\{[^{}]*\})*)\}|"([^"]*)"|([^,\n}]+))/s', $m[2], $fields, PREG_SET_ORDER);

        foreach ($fields as $f) {
            $key = strtolower($f[1]);
            $val = trim($f[3] !== '' ? $f[3] : ($f[4] !== '' ? $f[4] : ($f[5] ?? '')));
            $val = trim(preg_replace('/\s+/', ' ', str_replace(['{', '}', '\\'], '', $val)), " ,\t\n");

            switch ($key) {
                case 'title':     $p['title'] = $val; break;
                case 'author':    $p['authors'] = vvur_bibtex_names($val); break;
                case 'journal':
                case 'booktitle':
                case 'series':    if ($p['venue'] === '') { $p['venue'] = $val; } break;
                case 'publisher':
                case 'school':
                case 'institution': $p['publisher'] = $val; break;
                case 'year':      $p['pub_year'] = (int) $val ?: null; break;
                case 'volume':    $p['volume'] = $val; break;
                case 'number':
                case 'issue':     $p['issue'] = $val; break;
                case 'pages':     $p['pages'] = str_replace('--', '–', $val); break;
                case 'doi':       $p['doi'] = preg_replace('#^https?://(dx\.)?doi\.org/#i', '', $val); break;
                case 'url':       $p['url'] = $val; break;
                case 'abstract':  $p['abstract'] = $val; break;
                case 'keywords':  $p['keywords'] = $val; break;
            }
        }

        if ($p['title'] !== '') { $items[] = $p; }
    }

    return $items
        ? ['ok' => true, 'error' => '', 'items' => $items]
        : ['ok' => false, 'error' => 'The entries were found but none of them had a title.', 'items' => []];
}

/* ==========================================================================
   4. CSV  (Google Scholar's other export format)
   ========================================================================== */

/**
 * Parse a CSV export. Column names are matched loosely, so Scholar's own
 * header (Title, Authors, Publication, Volume, Number, Pages, Year, Publisher)
 * and a hand-made spreadsheet both work.
 */
function vvur_parse_csv($text)
{
    $text = trim((string) $text);
    if ($text === '') {
        return ['ok' => false, 'error' => 'Nothing to import.', 'items' => []];
    }

    $handle = fopen('php://temp', 'r+');
    fwrite($handle, $text);
    rewind($handle);

    $header = fgetcsv($handle);
    if (!$header) {
        fclose($handle);
        return ['ok' => false, 'error' => 'The first line could not be read as a CSV header row.', 'items' => []];
    }

    // Normalise the header once, then look every field up by intent.
    $cols = [];
    foreach ($header as $i => $name) {
        $cols[preg_replace('/[^a-z]/', '', strtolower((string) $name))] = $i;
    }
    $pick = static function (array $row, array $names) use ($cols) {
        foreach ($names as $n) {
            if (isset($cols[$n]) && isset($row[$cols[$n]])) {
                $v = trim((string) $row[$cols[$n]]);
                if ($v !== '') { return $v; }
            }
        }
        return '';
    };

    $items = [];
    while (($row = fgetcsv($handle)) !== false) {
        if (count(array_filter($row, static function ($v) { return trim((string) $v) !== ''; })) === 0) {
            continue;
        }

        $p = vvur_blank_publication();
        $p['source']    = 'csv';
        $p['title']     = $pick($row, ['title', 'articletitle', 'documenttitle']);
        $p['authors']   = $pick($row, ['authors', 'author', 'authorfullnames']);
        if (strpos($p['authors'], ';') !== false) {     // "Ocansey, E.; Darkwa, J."
            $p['authors'] = implode(', ', array_filter(array_map('vvur_flip_name', explode(';', $p['authors']))));
        }
        $p['venue']     = $pick($row, ['publication', 'journal', 'venue', 'booktitle', 'sourcetitle', 'publicationtitle', 'source']);
        $p['publisher'] = $pick($row, ['publisher']);
        $p['volume']    = $pick($row, ['volume']);
        $p['issue']     = $pick($row, ['number', 'issue']);
        $p['pages']     = $pick($row, ['pages']) ?: implode('–', array_filter([$pick($row, ['pagestart', 'startpage']), $pick($row, ['pageend', 'endpage'])]));
        $p['doi']       = preg_replace('#^https?://(dx\.)?doi\.org/#i', '', $pick($row, ['doi']));
        $p['url']       = $pick($row, ['url', 'link']);
        $p['abstract']  = $pick($row, ['abstract']);
        $p['keywords']  = $pick($row, ['keywords', 'authorkeywords', 'tags']);
        $p['citations'] = (int) preg_replace('/\D/', '', $pick($row, ['citations', 'citedby', 'cites', 'timescitedwoscore', 'timescitedalldatabases']));

        $year = preg_replace('/\D/', '', $pick($row, ['year', 'publicationyear', 'date']));
        if ($year !== '') { $p['pub_year'] = (int) substr($year, 0, 4); }

        $type = $pick($row, ['type', 'documenttype', 'publicationtype']);
        if ($type !== '') { $p['pub_type'] = vvur_map_type($type); }

        if ($p['title'] !== '') { $items[] = $p; }
    }
    fclose($handle);

    return $items
        ? ['ok' => true, 'error' => '', 'items' => $items]
        : ['ok' => false, 'error' => 'No rows with a title were found. Check that the file has a header row.', 'items' => []];
}

/* ==========================================================================
   5. Google Scholar  (best effort)
   ========================================================================== */

/**
 * Read a public Google Scholar profile: the three headline metrics and, when
 * the page comes back intact, the publication list.
 *
 * Google serves an interstitial to most server IPs. That is detected here and
 * reported as such, because the failure mode otherwise looks identical to "the
 * profile has no publications".
 */
function vvur_google_scholar_profile($userId, $pageSize = 100)
{
    $userId = trim((string) $userId);
    // Accept a full profile URL as well as the bare id.
    if (preg_match('/[?&]user=([A-Za-z0-9_-]{8,})/', $userId, $m)) {
        $userId = $m[1];
    }
    if (!preg_match('/^[A-Za-z0-9_-]{8,}$/', $userId)) {
        return ['ok' => false, 'error' => 'That does not look like a Google Scholar profile id. Copy the value after "user=" in the profile URL.', 'metrics' => [], 'items' => []];
    }

    $url = 'https://scholar.google.com/citations?hl=en&user=' . rawurlencode($userId)
        . '&view_op=list_works&sortby=pubdate&cstart=0&pagesize=' . max(20, min(100, (int) $pageSize));

    $res = vvur_http_get($url);
    if (!$res['ok']) {
        return ['ok' => false, 'error' => 'Google Scholar could not be read (' . $res['error']
            . ') Use the Export → BibTeX or CSV import instead; it always works.',
            'metrics' => [], 'items' => []];
    }

    $html = $res['body'];

    if (stripos($html, 'gs_captcha') !== false
        || stripos($html, 'unusual traffic') !== false
        || stripos($html, 'id="captcha"') !== false) {
        return ['ok' => false,
            'error' => 'Google Scholar served a CAPTCHA to this server instead of the profile. '
                     . 'That is normal for hosted servers. Open the profile in your own browser, '
                     . 'use Export → BibTeX (or CSV), and paste it into the BibTeX/CSV tab.',
            'metrics' => [], 'items' => []];
    }

    // The metric table: three rows, "All" then "Since 20xx".
    $metrics = [];
    if (preg_match_all('#<td class="gsc_rsb_std">(\d[\d,]*)</td>#', $html, $m)) {
        $nums = array_map(static function ($n) { return (int) str_replace(',', '', $n); }, $m[1]);
        // Order on the page: citations all, citations 5y, h all, h 5y, i10 all, i10 5y.
        $metrics = [
            'citations'    => $nums[0] ?? 0,
            'citations_5y' => $nums[1] ?? 0,
            'h_index'      => $nums[2] ?? 0,
            'h_index_5y'   => $nums[3] ?? 0,
            'i10_index'    => $nums[4] ?? 0,
        ];
    }

    if (preg_match('#<div id="gsc_prf_in"[^>]*>(.*?)</div>#s', $html, $m)) {
        $metrics['name'] = trim(html_entity_decode(strip_tags($m[1]), ENT_QUOTES, 'UTF-8'));
    }
    if (preg_match('#<div class="gsc_prf_il"[^>]*>(.*?)</div>#s', $html, $m)) {
        $metrics['affiliation'] = trim(html_entity_decode(strip_tags($m[1]), ENT_QUOTES, 'UTF-8'));
    }
    if (preg_match_all('#<a class="gsc_prf_inta[^"]*"[^>]*>(.*?)</a>#s', $html, $m)) {
        $metrics['interests'] = implode(', ', array_map(static function ($t) {
            return trim(html_entity_decode(strip_tags($t), ENT_QUOTES, 'UTF-8'));
        }, $m[1]));
    }

    // Publication rows.
    $items = [];
    if (preg_match_all('#<tr class="gsc_a_tr">(.*?)</tr>#s', $html, $rows)) {
        foreach ($rows[1] as $row) {
            $p = vvur_blank_publication();
            $p['source'] = 'google_scholar';

            if (preg_match('#<a[^>]*class="gsc_a_at"[^>]*>(.*?)</a>#s', $row, $m)) {
                $p['title'] = trim(html_entity_decode(strip_tags($m[1]), ENT_QUOTES, 'UTF-8'));
            }
            // Two grey lines under the title: authors, then venue.
            if (preg_match_all('#<div class="gs_gray">(.*?)</div>#s', $row, $m)) {
                $grey = array_map(static function ($t) {
                    return trim(html_entity_decode(strip_tags($t), ENT_QUOTES, 'UTF-8'));
                }, $m[1]);
                $p['authors'] = $grey[0] ?? '';
                // The second line ends in the year and a citation-count span.
                $p['venue'] = preg_replace('/\s*\d{4}\s*$/', '', $grey[1] ?? '');
            }
            if (preg_match('#<span class="gsc_a_h[^"]*">(\d{4})</span>#s', $row, $m)) {
                $p['pub_year'] = (int) $m[1];
            }
            if (preg_match('#<a[^>]*class="gsc_a_ac[^"]*"[^>]*>(\d[\d,]*)</a>#s', $row, $m)) {
                $p['citations'] = (int) str_replace(',', '', $m[1]);
            }
            if (preg_match('#citation_for_view=([^"&]+)#', $row, $m)) {
                $p['external_id'] = $m[1];
            }

            if ($p['title'] !== '') { $items[] = $p; }
        }
    }

    if (!$metrics && !$items) {
        return ['ok' => false,
            'error' => 'The page was fetched but nothing recognisable was in it — Google has probably '
                     . 'changed its markup or returned a consent page. Use the BibTeX or CSV import.',
            'metrics' => [], 'items' => []];
    }

    return ['ok' => true, 'error' => '', 'metrics' => $metrics, 'items' => $items];
}

/* ==========================================================================
   6. ResearchGate  (what the person copied or saved from their own browser)
   ========================================================================== */

/**
 * ResearchGate turns automated readers away and its terms do not permit them,
 * so nothing here contacts ResearchGate. The person opens the profile in their
 * own browser and copies the page, saves it, or downloads the citations; this
 * reads that. Full details then come from Crossref (vvur_crossref_complete).
 *
 * Academia.edu pages are read the same way, and so are the files other
 * platforms export: RIS, BibTeX, CSV, PubMed, Web of Science and EndNote.
 * Copied plain text and a list of titles, one on each line, work too. `titles_only` is true for
 * that last one: keep only what Crossref recognises.
 */
function vvur_import_items($raw)
{
    $raw = preg_replace('/^\xEF\xBB\xBF/', '', (string) $raw);
    if (strncmp($raw, "\xFF\xFE", 2) === 0) {
        $raw = mb_convert_encoding(substr($raw, 2), 'UTF-8', 'UTF-16LE');
    }
    // "Web archive" saves (.mhtml) are e-mail encoded.
    if (preg_match('/\A.{0,4000}Content-Transfer-Encoding:\s*quoted-printable/is', $raw)) {
        $raw = quoted_printable_decode($raw);
    }
    if (!mb_check_encoding($raw, 'UTF-8')) {
        $raw = mb_convert_encoding($raw, 'UTF-8', 'Windows-1252');
    }
    require_once __DIR__ . '/research_quality.php';

    $done = static function (array $items, $titlesOnly = false) {
        $out = [];
        foreach ($items as $p) {
            if (strncmp($p['external_id'], 'rg:', 3) === 0) { $p['source'] = 'researchgate'; }
            // Citation downloads all carry the same key ("article"): not an id.
            elseif (strncmp($p['external_id'], 'ac:', 3) !== 0) { $p['external_id'] = ''; }
            $key = vvur_title_key($p['title']);
            if ($key !== '' && !isset($out[$key])) { $out[$key] = $p; }
        }
        return $out
            ? ['ok' => true, 'error' => '', 'items' => array_values($out), 'titles_only' => $titlesOnly]
            : ['ok' => false, 'items' => [], 'titles_only' => false,
               'error' => 'No publications were found in that. Copy the whole page (Ctrl+A, then Ctrl+C) with the list of publications showing, or choose the exported file, and try again.'];
    };

    if (preg_match('/^\s*@\w+\s*\{/m', $raw)) {
        return $done(vvur_parse_bibtex($raw)['items']);
    }
    foreach (['ris' => '/^\s*TY\s+-/m', 'nbib' => '/^PMID\s*-\s/m', 'wos' => '/^PT [A-Z]\s*$/m', 'enw' => '/^%0 /m'] as $format => $sign) {
        if (preg_match($sign, $raw)) { return $done(vvur_parse_tagged($raw, $format)); }
    }
    $head = strtolower(strtok(ltrim($raw), "\r\n") ?: '');
    if (substr_count($head, ',') >= 2 && strpos($head, 'title') !== false && preg_match('/author|year|doi/', $head)) {
        return $done(vvur_parse_csv($raw)['items']);
    }
    $lines = null;
    if (preg_match('/<a\s/i', $raw) && class_exists('DOMDocument')) {
        $lines = vvur_researchgate_lines($raw);
        if (strpos(implode("\n", $lines), "\x01") !== false) {
            return $done(vvur_researchgate_parse($lines, true));
        }
        $lines = preg_replace('/^[\x03\x04]/', '', $lines);
    }
    $lines = $lines ?? preg_split('/\R/u', strip_tags($raw));
    $items = vvur_researchgate_parse($lines, false);
    if ($items) {
        return $done($items);
    }
    // A plain list of titles.
    foreach ($lines as $line) {
        $line = trim(preg_replace('/^\s*(\d{1,3}[.)]|[-•*])\s+/u', '', $line));
        if (preg_match_all('/\p{L}{2,}/u', $line) >= 4 && mb_strlen($line) <= 400 && count($items) < 100) {
            $items[] = ['title' => $line] + vvur_blank_publication();
        }
    }
    return $done($items, true);
}

/**
 * A ResearchGate page as lines of text. Links that matter are marked by their
 * first character: \x01 publication ("\x01id\x02title"), \x03 person, \x04 journal.
 */
function vvur_researchgate_lines($html)
{
    $doc = new DOMDocument();
    $was = libxml_use_internal_errors(true);
    $doc->loadHTML('<?xml encoding="UTF-8">' . $html, LIBXML_NONET | LIBXML_COMPACT);
    libxml_clear_errors();
    libxml_use_internal_errors($was);

    $text = '';
    $walk = static function (DOMNode $node) use (&$walk, &$text) {
        foreach ($node->childNodes as $child) {
            if ($child instanceof DOMText) {
                $text .= preg_replace('/\s+/u', ' ', $child->nodeValue);
                continue;
            }
            if (!$child instanceof DOMElement || in_array($child->nodeName, ['script', 'style', 'svg', 'noscript', 'head'], true)) {
                continue;
            }
            if ($child->nodeName === 'a') {
                $href  = $child->getAttribute('href');
                $label = trim(preg_replace('/\s+/u', ' ', $child->textContent));
                if (preg_match('#(?:^|researchgate\.net)/?publication/(\d+)(?:_([^/?\#]*))?#i', $href, $m)
                    || preg_match('#academia\.edu/(\d+)/([^/?\#]+)#i', $href, $m)) {
                    // The same address also sits behind "View" and "Download":
                    // only words that match the address are the title.
                    $slug = vvur_title_key(urldecode($m[2] ?? ''));
                    $key  = vvur_title_key($label);
                    $n    = min(40, strlen($slug), strlen($key));
                    if ($slug === '' ? str_word_count($label) >= 4
                        : $n >= min(12, strlen($slug)) && levenshtein(substr($slug, 0, $n), substr($key, 0, $n)) <= $n * .35) {
                        $text .= "\n\x01" . (stripos($m[0], 'academia') === 0 ? 'ac:' : 'rg:') . $m[1] . "\x02" . $label . "\n";
                    }
                    continue;
                }
                if ($label !== '' && (preg_match('#/(profile|scientific-contributions)/#i', $href) || preg_match('#^https?://(?!www\.)[\w-]+\.academia\.edu/[\w-]+/?$#i', $href))) {
                    $text .= "\n\x03" . $label . "\n";
                    continue;
                }
                if ($label !== '' && preg_match('#/journal/#i', $href)) {
                    $text .= "\n\x04" . $label . "\n";
                    continue;
                }
            }
            $block = !in_array($child->nodeName, ['b', 'i', 'em', 'strong', 'sub', 'sup', 'mark', 'font'], true);
            if ($block) { $text .= "\n"; }
            $walk($child);
            if ($block) { $text .= "\n"; }
        }
    };
    $walk($doc);
    return explode("\n", $text);
}

/** Lines of a ResearchGate profile → publications. $marked: titles carry a \x01 mark. */
function vvur_researchgate_parse(array $lines, $marked)
{
    $kinds = ['article' => 'journal', 'conference paper' => 'conference', 'conference proceedings' => 'conference', 'presentation' => 'conference',
        'poster' => 'conference', 'chapter' => 'chapter', 'book' => 'book', 'preprint' => 'preprint', 'thesis' => 'thesis',
        'technical report' => 'report', 'working paper' => 'report', 'data' => 'dataset', 'dataset' => 'dataset', 'patent' => 'patent',
        'research' => 'other', 'research proposal' => 'other', 'method' => 'other', 'experiment findings' => 'other', 'literature review' => 'journal'];
    $tail  = '(?:\s*(?:full-text available|pdf available|file available|available))*';
    $kind  = '/^(' . implode('|', array_keys($kinds)) . ')' . $tail . '$/i';
    $date  = '/^(?:\d{1,2}\s+)?(?:jan|feb|mar|apr|may|jun|jul|aug|sep|oct|nov|dec)[a-z]*\.?\s+((?:19|20)\d{2})$/i';
    $noise = '/^(full-text available|pdf available|file available|view|download|share|follow|recommend|source|reads?|citations?|request .*|\[?(…|\.\.\.)\]?|[\d,.]+k?\s+(reads?|recommendations?))$/iu';

    // One fact per line.
    $rows = [];
    foreach ($lines as $line) {
        foreach (preg_split('/\s*·\s*/u', $line) as $part) {
            $part = preg_replace('/[\x{00A0}\x{200B}]+/u', ' ', $part);
            $part = trim($part, " \t\r\n");
            if ($part !== '') { $rows[] = $part; }
        }
    }

    // Plain text has no marks: a title is the line before "Article",
    // "Conference Paper"… when a date follows closely.
    if (!$marked) {
        foreach ($rows as $i => $row) {
            if ($i === 0 || !preg_match($kind, $row)) { continue; }
            $title = $rows[$i - 1];
            if ($title[0] === "\x01" || mb_strlen($title) < 15 || str_word_count($title) < 3) { continue; }
            foreach (array_slice($rows, $i + 1, 5) as $next) {
                if (preg_match($date, $next)) { $rows[$i - 1] = "\x01\x02" . $title; break; }
            }
        }
    }

    $items = [];
    $p = null;
    $names = [];
    $close = static function () use (&$items, &$p, &$names) {
        if ($p) {
            $p['authors'] = implode(', ', array_unique($names));
            $items[] = $p;
        }
        $names = [];
    };
    $seen = [];
    foreach ($rows as $row) {
        if ($row[0] === "\x01") {
            [$id, $title] = explode("\x02", substr($row, 1), 2);
            if ($id !== '' && isset($seen[$id])) { continue; }
            $seen[$id] = true;
            $close();
            $p = vvur_blank_publication();
            $p['title'] = $title;
            if ($id !== '') {
                $p['external_id'] = $id;
                $p['url'] = ($id[0] === 'a' ? 'https://www.academia.edu/' : 'https://www.researchgate.net/publication/') . substr($id, 3);
            }
            continue;
        }
        if (!$p) { continue; }
        if ($row[0] === "\x03") {
            if ($p['abstract'] === '') { $names[] = substr($row, 1); }
        } elseif ($row[0] === "\x04") {
            $p['venue'] = $p['venue'] ?: substr($row, 1);
        } elseif (preg_match($kind, $row, $m)) {
            $p['pub_type'] = $kinds[strtolower($m[1])];
        } elseif (preg_match($date, $row, $m)) {
            $p['pub_year'] = $p['pub_year'] ?: (int) $m[1];
        } elseif (preg_match('/^([\d,]+)\s+citations?$/i', $row, $m)) {
            $p['citations'] = (int) str_replace(',', '', $m[1]);
        } elseif (preg_match('/^(?:publication date\s*:.*?)?((?:19|20)\d{2})$/i', $row, $m)) {
            $p['pub_year'] = $p['pub_year'] ?: (int) $m[1];
        } elseif (preg_match('/^(?:publication|journal) name\s*:\s*(.+)$/i', $row, $m)) {
            $p['venue'] = $p['venue'] ?: $m[1];
        } elseif (preg_match($noise, $row)) {
            continue;
        } elseif (mb_strlen($row) > 160) {
            // Shortened abstracts end in "…"; Crossref may have the whole one.
            if ($p['abstract'] === '' && !preg_match('/(…|\.\.\.)$/u', $row)) { $p['abstract'] = $row; }
        } elseif (!$marked && $p['pub_year'] && $p['abstract'] === '' && count($names) < 40
            && mb_strlen($row) < 60 && preg_match('/^\p{Lu}[\p{L}.\'’-]*(\s+[\p{L}.\'’-]+){1,5}$/u', $row)) {
            $names[] = $row;
        }
    }
    $close();
    return $items;
}

/** "Ocansey, Evans" → "Evans Ocansey". */
function vvur_flip_name($name)
{
    return trim(implode(' ', array_reverse(array_map('trim', explode(',', (string) $name, 2)))));
}

/**
 * Citation files made of tagged lines: 'ris' (Scopus, Web of Science, Mendeley,
 * Zotero, ScienceDirect…), 'nbib' (PubMed), 'wos' (Web of Science plain text)
 * and 'enw' (EndNote).
 */
function vvur_parse_tagged($text, $format)
{
    $line = ['ris' => '/^\s{0,2}([A-Z][A-Z0-9])\s{1,2}-\s?(.*)$/', 'nbib' => '/^([A-Z]{2,4})\s*-\s(.*)$/',
             'wos' => '/^([A-Z][A-Z0-9])(?:\s(.*))?$/', 'enw' => '/^%(\S)\s(.*)$/'][$format];
    $start = ['ris' => 'TY', 'nbib' => 'PMID', 'wos' => 'PT', 'enw' => '0'][$format];
    $tags = [
        'ris'  => ['title' => ['TI', 'T1', 'CT'], 'names' => ['AU', 'A1'], 'type' => ['TY'], 'venue' => ['JO', 'JF', 'T2', 'BT', 'JA'], 'publisher' => ['PB'], 'year' => ['PY', 'Y1', 'DA'],
                   'volume' => ['VL'], 'issue' => ['IS'], 'from' => ['SP'], 'to' => ['EP'], 'doi' => ['DO', 'M3'], 'abstract' => ['AB', 'N2'], 'words' => ['KW']],
        'nbib' => ['title' => ['TI', 'BTI'], 'names' => ['FAU', 'AU'], 'type' => [], 'venue' => ['JT', 'TA'], 'publisher' => ['PB'], 'year' => ['DP'],
                   'volume' => ['VI'], 'issue' => ['IP'], 'from' => ['PG'], 'to' => [], 'doi' => ['LID', 'AID'], 'abstract' => ['AB'], 'words' => ['OT']],
        'wos'  => ['title' => ['TI'], 'names' => ['AF', 'AU'], 'type' => ['PT'], 'venue' => ['SO'], 'publisher' => ['PU'], 'year' => ['PY'],
                   'volume' => ['VL'], 'issue' => ['IS'], 'from' => ['BP'], 'to' => ['EP'], 'doi' => ['DI'], 'abstract' => ['AB'], 'words' => ['DE'], 'cites' => ['TC']],
        'enw'  => ['title' => ['T'], 'names' => ['A'], 'type' => ['0'], 'venue' => ['J', 'B'], 'publisher' => ['I'], 'year' => ['D'],
                   'volume' => ['V'], 'issue' => ['N'], 'from' => ['P'], 'to' => [], 'doi' => ['R'], 'abstract' => ['X'], 'words' => ['K']],
    ][$format];
    $types = ['JOUR' => 'journal', 'CONF' => 'conference', 'CPAPER' => 'conference', 'BOOK' => 'book', 'CHAP' => 'chapter', 'THES' => 'thesis',
              'RPRT' => 'report', 'DATA' => 'dataset', 'PAT' => 'patent', 'UNPB' => 'preprint', 'J' => 'journal', 'C' => 'conference', 'B' => 'book', 'S' => 'book', 'P' => 'patent'];

    $records = [];
    $at = -1;
    $tag = '';
    foreach (preg_split('/\R/u', (string) $text) as $row) {
        $row = rtrim($row);
        if (preg_match($line, $row, $m)) {
            $tag = $m[1];
            if ($tag === $start) { $at++; }
            if ($at >= 0 && trim($m[2] ?? '') !== '') { $records[$at][$tag][] = trim($m[2]); }
        } elseif ($at >= 0 && trim($row) !== '' && !empty($records[$at][$tag])) {
            // A wrapped line; Web of Science puts each further author on one.
            if ($format === 'wos' && in_array($tag, ['AU', 'AF'], true)) {
                $records[$at][$tag][] = trim($row);
            } else {
                $records[$at][$tag][count($records[$at][$tag]) - 1] .= ' ' . trim($row);
            }
        }
    }

    $items = [];
    foreach ($records as $f) {
        $all = static function ($what) use ($f, $tags) {
            foreach ($tags[$what] ?? [] as $t) { if (!empty($f[$t])) { return $f[$t]; } }
            return [];
        };
        $get = static function ($what) use ($all) { return $all($what)[0] ?? ''; };
        $p = vvur_blank_publication();
        $p['source'] = 'bibtex';
        $p['title']  = rtrim($get('title'), '. ');
        if ($p['title'] === '') { continue; }
        $p['authors']   = implode(', ', array_map('vvur_flip_name', $all('names')));
        $p['pub_type']  = $types[$get('type')] ?? ($format === 'nbib' ? 'journal' : vvur_map_type($get('type')));
        $p['venue']     = $get('venue');
        $p['publisher'] = $get('publisher');
        $p['pub_year']  = preg_match('/(?:19|20)\d{2}/', $get('year'), $m) ? (int) $m[0] : null;
        $p['volume']    = $get('volume');
        $p['issue']     = $get('issue');
        $p['pages']     = implode('–', array_filter([$get('from'), $get('to')]));
        $p['abstract']  = $get('abstract');
        $p['keywords']  = implode(', ', $all('words'));
        $p['citations'] = (int) $get('cites');
        foreach ($tags['doi'] as $t) {
            foreach ($f[$t] ?? [] as $v) {
                if ($p['doi'] === '' && preg_match('#\b(10\.\d{4,9}/\S+)#', $v, $m)) { $p['doi'] = $m[1]; }
            }
        }
        $items[] = $p;
    }
    return $items;
}

/** Several https GETs, by default three at a time (Crossref's limit). Bodies by key; '' when one failed. */
function vvur_http_get_many(array $urls, $seconds, $together = 3, $timeout = 12, array $headers = [], $retry = true)
{
    $out  = array_fill_keys(array_keys($urls), '');
    $stop = microtime(true) + $seconds;
    $again = [];
    if (!function_exists('curl_multi_init')) {
        foreach ($urls as $k => $url) {
            if (microtime(true) > $stop) { break; }
            $res = vvur_http_get($url, $headers);
            $out[$k] = $res['ok'] ? $res['body'] : '';
        }
        return $out;
    }
    foreach (array_chunk($urls, $together, true) as $chunk) {
        if (microtime(true) > $stop) { break; }
        $multi = curl_multi_init();
        $handles = [];
        foreach ($chunk as $k => $url) {
            $ch = curl_init($url);
            curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => max(3, min($timeout, (int) ($stop - microtime(true)))), CURLOPT_CONNECTTIMEOUT => 15, CURLOPT_HTTPHEADER => $headers,
                CURLOPT_ENCODING => '', CURLOPT_USERAGENT => 'VVUScholar/1.0 (+https://vvu.edu.gh/research/)']);
            curl_multi_add_handle($multi, $ch);
            $handles[$k] = $ch;
        }
        do {
            $state = curl_multi_exec($multi, $running);
            if ($running) { curl_multi_select($multi, 1); }
        } while ($running && $state === CURLM_OK);
        foreach ($handles as $k => $ch) {
            $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            if ($code === 200) { $out[$k] = (string) curl_multi_getcontent($ch); }
            elseif ($code === 0 || $code === 429) { $again[$k] = $urls[$k]; }
            curl_multi_remove_handle($multi, $ch);
            curl_close($ch);
        }
        curl_multi_close($multi);
    }
    // A dropped connection or "too busy" often works the second time.
    $left = $stop - microtime(true);
    if ($retry && $again && $left > 3) {
        sleep(1);
        $out = array_replace($out, vvur_http_get_many($again, $left - 1, $together, $timeout, $headers, false));
    }
    return $out;
}

/** Family names in an author list, for telling whether two lists overlap. */
function vvur_family_names($authors)
{
    $out = [];
    foreach (preg_split('/\s*[,;]\s*/u', (string) $authors) as $name) {
        $words = preg_split('/[\s.]+/u', trim($name), -1, PREG_SPLIT_NO_EMPTY);
        if ($words) { $out[] = vvur_title_key(end($words)); }
    }
    return array_filter($out);
}

/**
 * Is $fullName among the authors? True when there is nothing to check.
 * Used to leave other people's papers unticked in an import preview.
 */
function vvur_author_listed($fullName, $authors)
{
    require_once __DIR__ . '/research_quality.php';
    $family = vvur_family_names(explode(',', (string) $fullName)[0]);
    if (!$family || trim((string) $authors) === '') { return true; }
    $words = array_map('vvur_title_key', preg_split('/[\s.,;]+/u', (string) $authors));
    return in_array(end($family), $words, true);
}

/**
 * Looks each publication up in Crossref by title and fills in its DOI,
 * journal, authors and so on. Those already in the portal, or with a DOI, are
 * left alone. $matchedOnly drops what neither the portal nor Crossref knows.
 */
function vvur_crossref_complete(PDO $pdo, array $items, $matchedOnly = false, $seconds = 45)
{
    require_once __DIR__ . '/research_quality.php';
    $urls = [];
    foreach ($items as $i => $p) {
        if ($p['doi'] === '' && !vvur_generic_title(vvur_title_key($p['title'])) && !vvur_find_duplicate($pdo, $p)) {
            $urls[$i] = 'https://api.crossref.org/works?' . http_build_query(
                ['query.bibliographic' => mb_substr($p['title'], 0, 300), 'rows' => 4, 'mailto' => 'research@vvu.edu.gh']);
        }
    }
    foreach (vvur_http_get_many($urls, $seconds) as $i => $body) {
        $p = $items[$i];
        $hit = null;
        foreach (json_decode($body, true)['message']['items'] ?? [] as $found) {
            $c = vvur_crossref_item($found);
            if ($c['title'] === '' || !vvur_same_work($p, $c)) { continue; }
            if ($p['pub_year'] && $c['pub_year'] && abs($p['pub_year'] - $c['pub_year']) > 2) { continue; }
            if ($p['authors'] !== '' && $c['authors'] !== ''
                && !array_intersect(vvur_family_names($p['authors']), vvur_family_names($c['authors']))) { continue; }
            $hit = $c;
            break;
        }
        if (!$hit) {
            if ($matchedOnly && $body !== '') { unset($items[$i]); }
            elseif ($matchedOnly) { $items[$i]['_unsure'] = true; }
            continue;
        }
        foreach ($hit as $k => $v) {
            if (!in_array($k, ['source', 'external_id', 'citations'], true) && $v !== '' && $v !== null && $v !== 0) { $p[$k] = $v; }
        }
        $p['citations'] = max((int) $p['citations'], (int) $hit['citations']);
        $items[$i] = $p;
    }
    return array_values($items);
}

/** The text a person pasted or the file they chose on a ResearchGate import form. */
function vvur_import_input()
{
    $file = $_FILES['page_file'] ?? null;
    if ($file && ($file['error'] ?? 4) === UPLOAD_ERR_OK && is_uploaded_file($file['tmp_name'])) {
        return (string) file_get_contents($file['tmp_name'], false, null, 0, 12 * 1024 * 1024);
    }
    $html = (string) ($_POST['page_html'] ?? '');   // the copied page with its links (js/import-paste.js)
    return $html !== '' ? $html : (string) ($_POST['page_text'] ?? '');
}

/** A ResearchGate profile address, tidied; '' when it is not one. */
function vvur_researchgate_url($url)
{
    $url = trim((string) $url);
    return preg_match('#^(?:https?://)?(?:www\.)?researchgate\.net/(profile|scientific-contributions)/([\w%.-]+)#i', $url, $m)
        ? 'https://www.researchgate.net/' . strtolower($m[1]) . '/' . $m[2] : '';
}

/* ==========================================================================
   7. All open platforms at once
   ========================================================================== */

/** Platforms that answer servers without a key, in the order their details are trusted. */
function vvur_platforms()
{
    return [
        'openalex'  => 'OpenAlex',
        'crossref'  => 'Crossref',
        'orcid'     => 'ORCID',
        'pubmed'    => 'PubMed / Europe PMC',
        'semantic'  => 'Semantic Scholar',
        'datacite'  => 'DataCite (Zenodo, Figshare)',
        'arxiv'     => 'arXiv',
    ];
}

/** "Prof. Daniel Ganu, PhD" → ['daniel', 'ganu'], surname last. */
function vvur_person_words($fullName)
{
    require_once __DIR__ . '/research_quality.php';
    $name  = preg_replace('/\b(dr|prof|professor|mr|mrs|ms|miss|rev|pastor|engr|ing|phd|esq)\b\.?/i', ' ', explode(',', (string) $fullName)[0]);
    $words = array_map('vvur_title_key', preg_split('/[\s.]+/u', $name, -1, PREG_SPLIT_NO_EMPTY));
    return array_values(array_filter($words, 'strlen'));
}

/** Could one of the authors be this person? "E. Ocansey" and "Ocansey E" fit "Evans Ocansey"; "Edward Ocansey" does not. */
function vvur_name_fits(array $person, $authors)
{
    if (count($person) < 2) { return false; }
    $family = end($person);
    $given  = array_slice($person, 0, -1);
    foreach (preg_split('/\s*[,;]\s*/u', (string) $authors) as $author) {
        $raw   = preg_split('/[\s.]+/u', $author, -1, PREG_SPLIT_NO_EMPTY);
        $words = array_map('vvur_title_key', $raw);
        $at    = array_search($family, $words, true);
        if ($at === false) { continue; }
        unset($words[$at], $raw[$at]);
        if (!$words) { continue; }
        $first    = reset($words);
        $initials = strlen($first) <= 1 || (strlen($first) <= 3 && reset($raw) === mb_strtoupper(reset($raw)));
        if ($initials ? $first[0] === $given[0][0] : (in_array($first, $given, true) || (strlen($given[0]) === 1 && $given[0] === $first[0]))) {
            return true;
        }
    }
    return false;
}

/** One platform's answer → publications. `_sure` marks those tied to the ORCID iD rather than to a name. */
function vvur_platform_read($platform, $body, $orcid, array $person)
{
    $out = [];
    if ($platform === 'arxiv') {
        $was = libxml_use_internal_errors(true);
        $xml = simplexml_load_string($body, 'SimpleXMLElement', LIBXML_NONET);
        libxml_use_internal_errors($was);
        foreach ($xml ? $xml->entry : [] as $e) {
            $p = vvur_blank_publication();
            $p['title']    = trim(preg_replace('/\s+/', ' ', (string) $e->title));
            $p['abstract'] = trim(preg_replace('/\s+/', ' ', (string) $e->summary));
            $p['pub_year'] = (int) substr((string) $e->published, 0, 4) ?: null;
            $p['url']      = str_replace('http://', 'https://', (string) $e->id);
            $p['doi']      = (string) $e->children('http://arxiv.org/schemas/atom')->doi;
            $p['venue']    = 'arXiv';
            $p['pub_type'] = 'preprint';
            $p['is_open_access'] = 1;
            $names = [];
            foreach ($e->author as $a) { $names[] = trim((string) $a->name); }
            $p['authors'] = implode(', ', $names);
            $p['external_id'] = 'arxiv:' . preg_replace('#^.*/abs/|v\d+$#', '', (string) $e->id);
            $out[] = $p;
        }
        return $out;
    }

    $json = json_decode($body, true) ?: [];
    if ($platform === 'openalex') {
        foreach ($json['results'] ?? [] as $w) { $out[] = vvur_openalex_item($w) + ['_sure' => $orcid !== '']; }
    } elseif ($platform === 'crossref') {
        foreach ($json['message']['items'] ?? [] as $w) { $out[] = vvur_crossref_item($w) + ['_sure' => $orcid !== '']; }
    } elseif ($platform === 'orcid') {
        foreach (vvur_orcid_items($json, 200) as $p) { $out[] = $p + ['_sure' => true]; }
    } elseif ($platform === 'pubmed') {
        foreach ($json['resultList']['result'] ?? [] as $w) {
            $p = vvur_blank_publication();
            $p['title']     = rtrim(html_entity_decode(strip_tags((string) ($w['title'] ?? '')), ENT_QUOTES, 'UTF-8'), '. ');
            $p['authors']   = rtrim((string) ($w['authorString'] ?? ''), '. ');
            $p['venue']     = (string) ($w['journalInfo']['journal']['title'] ?? $w['journalTitle'] ?? '');
            $p['volume']    = (string) ($w['journalInfo']['volume'] ?? '');
            $p['issue']     = (string) ($w['journalInfo']['issue'] ?? '');
            $p['pages']     = (string) ($w['pageInfo'] ?? '');
            $p['pub_year']  = (int) ($w['pubYear'] ?? 0) ?: null;
            $p['doi']       = (string) ($w['doi'] ?? '');
            $p['url']       = 'https://europepmc.org/article/' . rawurlencode((string) ($w['source'] ?? 'MED')) . '/' . rawurlencode((string) ($w['id'] ?? ''));
            $p['abstract']  = trim(html_entity_decode(strip_tags((string) ($w['abstractText'] ?? '')), ENT_QUOTES, 'UTF-8'));
            $p['citations'] = (int) ($w['citedByCount'] ?? 0);
            $p['is_open_access'] = ($w['isOpenAccess'] ?? '') === 'Y' ? 1 : 0;
            $p['pub_type']  = ($w['source'] ?? '') === 'PPR' ? 'preprint' : 'journal';
            $p['external_id'] = 'pmc:' . ($w['id'] ?? '');
            $p['_sure'] = $orcid !== '' && strpos((string) json_encode([$w['authorIdList'] ?? [], $w['authorList'] ?? []]), $orcid) !== false;
            $out[] = $p;
        }
    } elseif ($platform === 'semantic') {
        foreach ($json['data'] ?? [] as $author) {
            if (!vvur_name_fits($person, $author['name'] ?? '')) { continue; }
            foreach ($author['papers'] ?? [] as $w) {
                $p = vvur_blank_publication();
                $p['title']     = trim((string) ($w['title'] ?? ''));
                $p['authors']   = implode(', ', array_column($w['authors'] ?? [], 'name'));
                $p['venue']     = (string) ($w['venue'] ?? '');
                $p['pub_year']  = (int) ($w['year'] ?? 0) ?: null;
                $p['doi']       = (string) ($w['externalIds']['DOI'] ?? '');
                $p['url']       = 'https://www.semanticscholar.org/paper/' . ($w['paperId'] ?? '');
                $p['citations'] = (int) ($w['citationCount'] ?? 0);
                $kinds = $w['publicationTypes'] ?? [];
                $p['pub_type']  = in_array('Conference', (array) $kinds, true) ? 'conference' : 'journal';
                $p['external_id'] = 's2:' . ($w['paperId'] ?? '');
                $out[] = $p;
            }
        }
    } elseif ($platform === 'datacite') {
        $types = ['dataset' => 'dataset', 'journalarticle' => 'journal', 'conferencepaper' => 'conference', 'preprint' => 'preprint',
                  'book' => 'book', 'bookchapter' => 'chapter', 'dissertation' => 'thesis', 'report' => 'report'];
        foreach ($json['data'] ?? [] as $row) {
            $w = $row['attributes'] ?? [];
            $p = vvur_blank_publication();
            $p['title']     = trim((string) ($w['titles'][0]['title'] ?? ''));
            $p['authors']   = implode(', ', array_map('vvur_flip_name', array_column($w['creators'] ?? [], 'name')));
            $p['publisher'] = is_array($w['publisher'] ?? '') ? (string) ($w['publisher']['name'] ?? '') : (string) ($w['publisher'] ?? '');
            $p['venue']     = (string) ($w['container']['title'] ?? '') ?: $p['publisher'];
            $p['pub_year']  = (int) ($w['publicationYear'] ?? 0) ?: null;
            $p['doi']       = (string) ($w['doi'] ?? '');
            $p['url']       = (string) ($w['url'] ?? '');
            $p['pub_type']  = $types[strtolower((string) ($w['types']['resourceTypeGeneral'] ?? ''))] ?? 'other';
            $p['external_id'] = 'dc:' . $p['doi'];
            $p['_sure'] = $orcid !== '';
            $out[] = $p;
        }
    }
    return $out;
}

/**
 * Searches one platform ('openalex', …) or 'all' of them for a person, by
 * ORCID iD where the platform knows it and by name otherwise, and merges the
 * same paper found in several places. Items found only by name carry
 * `_by_name`; `_from` lists where each one was found.
 */
function vvur_platform_search($platform, $orcid, $fullName)
{
    require_once __DIR__ . '/research_quality.php';
    $all    = vvur_platforms();
    $chosen = isset($all[$platform]) ? [$platform] : array_keys($all);
    $orcid  = preg_match('/(\d{4}-\d{4}-\d{4}-\d{3}[\dX])/i', (string) $orcid, $m) ? strtoupper($m[1]) : '';
    $person = vvur_person_words($fullName);
    if ($orcid === '' && count($person) < 2) {
        return ['ok' => false, 'error' => 'Enter an ORCID iD, or a first name and surname.', 'items' => [], 'missed' => []];
    }
    $name = implode(' ', $person);
    $family = (string) end($person);
    $short  = $person ? $family . ' ' . $person[0][0] : '';

    $q = 'http_build_query';
    $urls = [
        'openalex' => 'https://api.openalex.org/works?' . $q(vvur_oa_q(['per-page' => 200,
            'filter' => $orcid !== '' ? 'author.orcid:' . $orcid : 'raw_author_name.search:' . $name])),
        'crossref' => 'https://api.crossref.org/works?' . $q(($orcid !== '' ? ['filter' => 'orcid:' . $orcid, 'rows' => 200] : ['query.author' => $name, 'rows' => 60])
            + ['mailto' => 'research@vvu.edu.gh']),
        'orcid'    => $orcid !== '' ? 'https://pub.orcid.org/v3.0/' . $orcid . '/works' : '',
        'pubmed'   => 'https://www.ebi.ac.uk/europepmc/webservices/rest/search?' . $q(['format' => 'json', 'resultType' => 'core', 'pageSize' => 100,
            'query' => implode(' OR ', array_filter([$orcid !== '' ? 'AUTHORID:"' . $orcid . '"' : '', $short !== '' ? 'AUTH:"' . $short . '"' : '']))]),
        'semantic' => $name === '' ? '' : 'https://api.semanticscholar.org/graph/v1/author/search?' . $q(['query' => $name, 'limit' => 10,
            'fields' => 'name,papers.title,papers.year,papers.venue,papers.externalIds,papers.citationCount,papers.authors,papers.publicationTypes']),
        'datacite' => 'https://api.datacite.org/dois?' . $q(['page[size]' => 100, 'query' => $orcid !== ''
            ? 'creators.nameIdentifiers.nameIdentifier:"https://orcid.org/' . $orcid . '"'
            : 'creators.name:"' . $family . ', ' . implode(' ', array_slice($person, 0, -1)) . '"']),
        'arxiv'    => $name === '' ? '' : 'https://export.arxiv.org/api/query?' . $q(['search_query' => 'au:"' . $name . '"', 'max_results' => 100]),
    ];
    $urls = array_filter(array_intersect_key($urls, array_flip($chosen)));
    if (!$urls) {
        return ['ok' => false, 'items' => [], 'missed' => [],
            'error' => $platform === 'orcid' ? 'Enter the ORCID iD to search ORCID.' : $all[$platform] . ' is searched by name. Enter a first name and surname.'];
    }

    // Each platform is a different server, so they can all be asked together.
    $bodies = vvur_http_get_many($urls, 40, 8, 35, ['Accept: application/json, application/atom+xml;q=0.9']);

    $items = $byDoi = $byTitle = $missed = [];
    foreach (array_keys($urls) as $key) {
        if ($bodies[$key] === '') { $missed[] = $all[$key]; continue; }
        foreach (vvur_platform_read($key, $bodies[$key], $orcid, $person) as $p) {
            if ($p['title'] === '') { continue; }
            $sure = !empty($p['_sure']);
            unset($p['_sure']);
            if (!$sure && !vvur_name_fits($person, $p['authors'])) { continue; }

            $dk = vvur_doi_key($p['doi']);
            $tk = vvur_title_key($p['title']);
            if (vvur_generic_title($tk)) { $tk .= '|' . $p['pub_year'] . '|' . $dk; }
            $at = ($dk !== '' ? $byDoi[$dk] ?? null : null) ?? $byTitle[$tk] ?? null;
            if ($at === null) {
                $at = count($items);
                $items[] = $p + ['_by_name' => !$sure, '_from' => [$all[$key]]];
            } else {
                foreach ($p as $k => $v) {
                    if (in_array($items[$at][$k], ['', null, 0], true) && $k !== 'external_id') { $items[$at][$k] = $v; }
                }
                $items[$at]['citations'] = max((int) $items[$at]['citations'], (int) $p['citations']);
                if ($sure) { $items[$at]['_by_name'] = false; }
                if (!in_array($all[$key], $items[$at]['_from'], true)) { $items[$at]['_from'][] = $all[$key]; }
            }
            if ($dk !== '') { $byDoi[$dk] = $at; }
            $byTitle[$tk] = $at;
        }
    }
    // The certain ones first, newest at the top.
    usort($items, static function ($a, $b) {
        return [$a['_by_name'], -(int) $a['pub_year']] <=> [$b['_by_name'], -(int) $b['pub_year']];
    });
    $error = '';
    if (!$items) {
        $error = count($missed) === count($urls)
            ? 'The platforms did not answer. Please try again in a few minutes.'
            : 'No publications were found. Check the ORCID iD and the spelling of the name.';
    }
    return ['ok' => (bool) $items, 'error' => $error, 'items' => $items, 'missed' => $missed];
}

/** Why an item in an import preview starts unticked, or '' when it looks right. */
function vvur_import_note(array $item, $fullName, $yours = false)
{
    if (!empty($item['_by_name'])) {
        return $yours ? 'Found by name only. Tick it if it is yours.' : 'Found by name only. Check that it is the same person.';
    }
    if (!empty($item['_unsure'])) {
        return 'Not confirmed. Check it before you import it.';
    }
    if (!vvur_author_listed($fullName, $item['authors'])) {
        return $yours ? 'Your name is not among the authors. Tick it only if it is yours.' : 'Researcher not among the authors.';
    }
    return '';
}

/* ==========================================================================
   De-duplication
   ========================================================================== */

/**
 * Does this publication already exist? Matched on DOI first (exact, and the
 * only truly reliable key), then on a normalised title + year, which catches
 * the same paper arriving from Scholar and from Crossref with different
 * punctuation.
 *
 * Returns the existing row id, or 0.
 */
function vvur_find_duplicate(PDO $pdo, array $p)
{
    // Keys shared with the clean-up (admin/includes/research_quality.php), so
    // an import and the clean-up always agree about what "the same paper" is.
    require_once __DIR__ . '/research_quality.php';

    try {
        // The source's own id is the strongest key there is — an OpenAlex work
        // id or a BibTeX cite key identifies the record even when the DOI is
        // missing and the title has been re-punctuated.
        if (!empty($p['external_id']) && !empty($p['source'])) {
            $stmt = $pdo->prepare(
                "SELECT id FROM research_publications WHERE external_id = ? AND source = ?
                  ORDER BY is_active DESC LIMIT 1"
            );
            $stmt->execute([$p['external_id'], $p['source']]);
            $id = (int) $stmt->fetchColumn();
            if ($id) { return $id; }
        }

        // One index of the whole catalogue per request: DOI family and title.
        // Live records are indexed first, so a withdrawn copy never shadows
        // the record that was kept.
        static $index = null;
        if ($index === null) {
            $index = ['doi' => [], 'title' => []];
            $rows = $pdo->query(
                "SELECT id, doi, title FROM research_publications ORDER BY is_active DESC, id ASC"
            )->fetchAll(PDO::FETCH_ASSOC);
            foreach ($rows as $row) {
                $dk = vvur_doi_key($row['doi']);
                if ($dk !== '' && !isset($index['doi'][$dk])) {
                    $index['doi'][$dk] = (int) $row['id'];
                }
                $tk = vvur_title_key($row['title']);
                if (!vvur_generic_title($tk) && !isset($index['title'][$tk])) {
                    $index['title'][$tk] = (int) $row['id'];
                }
            }
        }

        $dk = vvur_doi_key($p['doi'] ?? '');
        if ($dk !== '' && isset($index['doi'][$dk])) {
            return $index['doi'][$dk];
        }
        $tk = vvur_title_key($p['title'] ?? '');
        if (!vvur_generic_title($tk) && isset($index['title'][$tk])) {
            return $index['title'][$tk];
        }
    } catch (Exception $e) {
        error_log('VVU Scholar: duplicate check failed — ' . $e->getMessage());
    }
    return 0;
}

} // VVU_RESEARCH_IMPORT
