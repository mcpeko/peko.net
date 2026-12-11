const assert = require('node:assert/strict');
const { execFileSync } = require('node:child_process');
const path = require('node:path');
const test = require('node:test');

test('TOC marks only the current page', () => {
  for (const [request, expected] of [['/', '/'], ['/lofi?filter=one', '/lofi'], ['/updates', '/updates'], ['/missing', null]]) {
    const html = execFileSync('php', ['-r', '$_SERVER["REQUEST_URI"] = $argv[2]; require $argv[1];',
      path.join(__dirname, '..', '..', 'burger.php'), request], { encoding: 'utf8' });
    const selected = [...html.matchAll(/<a href="([^"]+)" aria-current="page"/g)].map(match => match[1]);
    assert.deepEqual(selected, expected === null ? [] : [expected], request);
  }
});

test('release browser filters 26 editions and preserves cover and navigation links', () => {
  const root = path.join(__dirname, '..', '..');
  const render = (query = {}) => {
    const script = '$_SERVER["DOCUMENT_ROOT"] = $argv[1]; $_SERVER["REQUEST_URI"] = "/releases"; $_GET = json_decode($argv[2], true); require $argv[1] . "/releases.php"; echo "<!-- status:" . (http_response_code() ?: 200) . " -->";';
    return execFileSync('php', ['-r', script, root, JSON.stringify(query)], { encoding: 'utf8' });
  };
  const catalog = render();
  assert.match(catalog, /class="release-view" href="\/releases\?view=details" aria-label="View: Grid\. Switch to Details"/);
  assert.match(catalog, /class="release-count">26 releases/);
  assert.equal([...catalog.matchAll(/class="release-card colored"/g)].length, 26);
  assert.doesNotMatch(catalog, /class="release-metadata"/);
  const digital = render({ view: 'details', type: 'digital' });
  assert.match(digital, /class="release-view" href="\/releases\?view=table&amp;type=digital" aria-label="View: Details\. Switch to Table"/);
  assert.match(digital, /class="release-count">6 releases/);
  assert.match(digital, /https:\/\/open\.spotify\.com\/album\/3fReba3yb9OItxa2itfGKU/);
  assert.doesNotMatch(digital, /releases\?a=sundays/);
  assert.match(render({ type: 'physical' }), /class="release-count">20 releases/);
  const table = render({ view: 'table', type: 'digital' });
  assert.match(table, /class="release-view" href="\/releases\?view=grid&amp;type=digital" aria-label="View: Table\. Switch to Grid"/);
  assert.match(table, /class="release-table resizable-columns sortable" id="releases-table"/);
  assert.match(table, /data-sort-value="20230921"/);
  assert.match(table, /data-sort-value="229255"/);
  assert.match(table, /class="release-count">6 releases/);
  assert.doesNotMatch(table, /releases\?a=sundays/);
  assert.match(table, /https:\/\/open\.spotify\.com\/album\/3fReba3yb9OItxa2itfGKU/);
  const sundays = render({ a: 'sundays' });
  assert.match(sundays, /<h1>&quot;Sundays&quot;<\/h1>/);
  assert.match(sundays, /https:\/\/peko\.net\/img\/releases\/sundays\.png/);
  assert.match(sundays, /<li>Twice As Old 2:34<\/li>/);
  assert.match(sundays, /<a href="\/releases\?a=tired-old-girl" aria-label="Previous release"/);
  assert.match(sundays, /<a href="\/releases\?a=please-dont-listen" aria-label="Next release"/);
  assert.match(render({ a: 'i-need-you-to-love-the-world' }), /<a href="\/releases\?a=wipes-the-pipes-transparent" aria-label="Previous release"/);
  assert.doesNotMatch(render({ a: 'backfire-madness-brown' }), /id="tracklist-heading"/);
  assert.match(render({ a: 'missing' }), /<!-- status:404 -->/);
  assert.match(render({ type: ['physical'] }), /<!-- status:400 -->/);
});
