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
  assert.match(catalog, /class="release-view" href="\/releases\?view=list" aria-label="View: Grid\. Switch to List"/);
  assert.match(catalog, /class="release-count content-frame">26 releases/);
  assert.equal([...catalog.matchAll(/class="release-card colored"/g)].length, 26);
  assert.doesNotMatch(catalog, /class="release-metadata"/);
  assert.match(render({ view: 'details' }), /<!-- status:400 -->/);
  const digital = render({ view: 'list', type: 'digital' });
  assert.match(digital, /class="release-view" href="\/releases\?view=table&amp;type=digital" aria-label="View: List\. Switch to Table"/);
  assert.match(digital, /class="release-count content-frame">6 releases/);
  assert.match(digital, /https:\/\/open\.spotify\.com\/album\/3fReba3yb9OItxa2itfGKU/);
  assert.doesNotMatch(digital, /releases\?a=sundays/);
  assert.match(render({ type: 'physical' }), /class="release-count content-frame">20 releases/);
  const table = render({ view: 'table', type: 'digital' });
  assert.match(table, /class="release-view" href="\/releases\?view=grid&amp;type=digital" aria-label="View: Table\. Switch to Grid"/);
  assert.match(table, /class="release-table resizable-columns sortable" id="releases-table"/);
  assert.match(table, /data-sort-value="20230921"/);
  assert.match(table, /data-sort-value="229255"/);
  assert.match(table, /class="release-count content-frame">6 releases/);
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


test('events cycle three views, retain filters, and open individual events', () => {
  const root = path.join(__dirname, '..', '..');
  const render = (query = {}) => {
    const script = '$_SERVER["DOCUMENT_ROOT"] = $argv[1]; $_SERVER["REQUEST_URI"] = "/events"; $_GET = json_decode($argv[2], true); require $argv[1] . "/events.php"; echo "<!-- status:" . (http_response_code() ?: 200) . " -->";';
    return execFileSync('php', ['-r', script, root, JSON.stringify(query)], { encoding: 'utf8' });
  };
  const grid = render();
  assert.match(grid, /href="\/events\?view=list" aria-label="View: Grid\. Switch to List"/);
  assert.match(grid, /class="release-grid event-grid"/);
  assert.match(grid, /class="release-count content-frame">38 events/);
  assert.match(render({ view: 'details' }), /<!-- status:400 -->/);
  const list = render({ view: 'list', period: 'previous' });
  assert.match(list, /href="\/events\?view=table&amp;period=previous" aria-label="View: List\. Switch to Table"/);
  assert.match(list, /<dl class="entry-metadata">/);
  assert.match(list, /\/events\?a=archive-2018-07-27&amp;view=list&amp;period=previous/);
  const table = render({ view: 'table', period: 'previous' });
  assert.match(table, /href="\/events\?view=grid&amp;period=previous" aria-label="View: Table\. Switch to Grid"/);
  assert.match(table, /class="release-table event-table resizable-columns sortable" id="events-table"/);
  assert.match(table, /data-sort-value="20180727"/);
  assert.match(table, /a=archive-2017/);
  assert.doesNotMatch(grid, /name="year"/);
  assert.match(grid, /name="period" value="all" checked/);
  assert.doesNotMatch(render({ period: 'upcoming' }), /a=archive-2017/);
  const event = render({ a: 'archive-2018-07-27', view: 'table', period: 'previous' });
  assert.match(event, /href="\/events\?view=table&amp;period=previous" aria-label="Back to Events"/);
  assert.match(event, /href="\/events\?a=archive-2018-07-07&amp;view=table&amp;period=previous" aria-label="Next event"/);
  assert.match(event, /aria-label="Previous event"/);
  assert.match(event, /facebook\.com\/events\/483920598735115/);
  assert.match(render({ a: 'missing' }), /<!-- status:404 -->/);
  assert.match(render({ period: ['previous'] }), /<!-- status:400 -->/);
});

test('digital catalogs share the release browser and preserve musical metadata', () => {
  const root = path.join(__dirname, '..', '..');
  const catalogues = [
    ['lofi', 7, 'why-hip-hop-doesnt-suck-in-22', 'dreams', 'moonlight-shadow'],
    ['remixes', 3, 'the-day-we-spent-in-spain', 'the-funeral', 'lonesome-town'],
  ];
  for (const [page, count, first, last, second] of catalogues) {
    const render = (query = {}) => {
      const script = '$_SERVER["DOCUMENT_ROOT"] = $argv[1]; $_SERVER["REQUEST_URI"] = "/" . $argv[2]; $_GET = json_decode($argv[3], true); require $argv[1] . "/" . $argv[2] . ".php"; echo "<!-- status:" . (http_response_code() ?: 200) . " -->";';
      return execFileSync('php', ['-r', script, root, page, JSON.stringify(query)], { encoding: 'utf8' });
    };
    const grid = render({ type: 'physical' });
    assert.ok(grid.includes(`/${page}?view=list" aria-label="View: Grid. Switch to List"`));
    assert.ok(grid.includes(`class="release-count content-frame">${count} releases`));
    assert.equal([...grid.matchAll(/class="release-card colored"/g)].length, count);
    assert.doesNotMatch(grid, /name="type"|class="release-filter"/);
    assert.ok(grid.includes(`/${page}?a=${first}`));
    const list = render({ view: 'list' });
    assert.ok(list.includes(`/${page}?view=table" aria-label="View: List. Switch to Table"`));
    assert.match(list, /class="release-grid release-list"/);
    assert.match(list, /<\/svg>Edition<\/dt><dd>digital<\/dd>/);
    const table = render({ view: 'table' });
    assert.ok(table.includes(`id="${page}-table"`));
    assert.ok(table.includes(`/${page}?view=grid" aria-label="View: Table. Switch to Grid"`));
    assert.match(table, /data-column-key="bpm" data-sort-type="number"/);
    assert.match(table, /data-column-key="key" data-sort-type="text"/);
    assert.match(table, /width="16" height="16"/);
    const detail = render({ a: first });
    assert.ok(detail.includes(`/${page}?a=${last}" aria-label="Previous release"`));
    assert.ok(detail.includes(`/${page}?a=${second}" aria-label="Next release"`));
    assert.ok(detail.includes(`https://peko.net/${page}?a=${first}`));
    assert.match(detail, /<\/svg>Spotify<\/dt><dd>/);
    assert.match(render({ a: 'missing' }), /<!-- status:404 -->/);
    if (page === 'lofi') {
      assert.match(grid, /80 BPM · Key G/);
      for (const html of [list, detail]) {
        assert.match(html, /<\/svg>BPM<\/dt><dd>80<\/dd>/);
        assert.match(html, /<\/svg>Key<\/dt><dd>G<\/dd>/);
      }
      assert.match(table, /data-sort-value="80" title="80">80<\/td>/);
      assert.match(table, /data-sort-value="C#" title="C#">C#<\/td>/);
      assert.doesNotMatch(render({ a: 'cannabis' }), /<\/svg>(BPM|Key)<\/dt>/);
    } else {
      assert.match(detail, /<\/svg>Remixed by<\/dt>/);
      assert.match(table, /data-column-key="remixed_by"/);
      assert.doesNotMatch(detail, /<\/svg>(BPM|Key)<\/dt>/);
    }
  }
});
