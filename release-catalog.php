<?php
require_once __DIR__ . '/entry-data.php';

if (!isset($catalogSection)) {
  http_response_code(404);
  exit('Page not found.');
}
[$catalogPath, $catalogTitle, $catalogIcon] = match ($catalogSection) {
  'lofi-hip-hop' => ['/lofi', 'Lofi Hip Hop', 'cassette'],
  'remixes' => ['/remixes', 'Remixes', 'customize'],
  'releases' => ['/releases', 'Releases', 'lp'],
};
$digitalOnly = $catalogSection !== 'releases';

function releaseEscape(string $value): string {
  return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function releaseUrl(array $entry, string $catalogPath): string {
  return $catalogPath . '?a=' . rawurlencode($entry['id']);
}

function releaseArtist(array $entry, array $websites): string {
  $explicit = $entry['metadata_links']['artists'] ?? null;
  $fallback = null;
  foreach ($entry['links'] ?? [] as $link) {
    if ($link['label'] === 'Artist website') {
      $fallback ??= $link['url'];
      break;
    }
  }
  return implode(', ', array_map(static function ($name) use ($websites, $fallback, $explicit) {
    $url = $explicit ?? $websites[$name] ?? $fallback;
    return $url === null ? releaseEscape($name) : renderEntryLink($name, $url);
  }, $entry['metadata']['artists'] ?? []));
}

function releaseLinks(array $entry, bool $full = false): void {
  $links = array_values(array_filter($entry['links'] ?? [], static fn ($link) => $link['label'] !== 'Artist website'));
  $seen = array_column($links, 'url');
  if (isset($entry['url']) && !in_array($entry['url'], $seen, true)) {
    $host = strtolower(parse_url($entry['url'], PHP_URL_HOST) ?? '');
    $service = ['open.spotify.com' => 'Spotify', 'tigernet.no' => 'Tiger'][$host] ?? 'Release link';
    array_unshift($links, ['label' => $service, 'url' => $entry['url']]);
  }
  $icons = ['Spotify' => 'spotify', 'SoundCloud' => 'soundcloud', 'YouTube' => 'youtube'];
  foreach ($links as $link) {
    $icon = $icons[$link['label']] ?? 'world';
    if ($full) {
      ?>
      <div><dt><svg class="entry-metadata-icon" aria-hidden="true"><use href="/icons.svg#<?php echo $icon; ?>"></use></svg><?php echo releaseEscape($link['label']); ?></dt><dd><?php echo renderEntryLink($link['url'], $link['url']); ?></dd></div>
      <?php
    } else {
      ?>
      <p><a href="<?php echo releaseEscape($link['url']); ?>"><svg class="entry-metadata-icon" aria-hidden="true"><use href="/icons.svg#<?php echo $icon; ?>"></use></svg><?php echo releaseEscape($link['label']); ?> <svg class="entry-external-icon" aria-hidden="true"><use href="/icons.svg#external"></use></svg></a></p>
      <?php
    }
  }
}

function releaseMetadata(array $entry, array $websites, bool $full = false, bool $digitalOnly = false): void {
  $fields = entryMetadataFields();
  $publicFields = $full ? array_keys($fields) : ['catalogue_number', 'format', 'edition', 'track_count', 'release_date', 'duration_ms', 'label'];
  if (!$full && $digitalOnly) {
    $publicFields = array_merge($publicFields, ['bpm', 'key', 'album', 'remixed_by']);
  }
  ?>
  <dl class="release-metadata">
    <?php foreach ($publicFields as $field): ?>
      <?php if ($field === 'artists' || !isset($entry['metadata'][$field])) continue; ?>
      <?php [$label, $type, $icon] = $fields[$field]; ?>
      <div><dt><svg class="entry-metadata-icon" aria-hidden="true"><use href="/icons.svg#<?php echo releaseEscape($icon); ?>"></use></svg><?php echo releaseEscape($label); ?></dt><dd><?php
        $values = $type === 'list' ? $entry['metadata'][$field] : [formatEntryMetadata($field, $entry['metadata'][$field])];
        echo implode(', ', array_map(static function ($value) use ($entry, $field, $type, $websites) {
          $url = $entry['metadata_links'][$field] ?? (in_array($type, ['text', 'list'], true) ? ($websites[$value] ?? null) : null);
          $display = $field === 'album' ? '"' . $value . '"' : $value;
          return $url === null ? releaseEscape($display) : renderEntryLink($display, $url);
        }, $values));
      ?></dd></div>
    <?php endforeach; ?>
    <?php if ($full) releaseLinks($entry, true); ?>
  </dl>
  <?php
}

try {
  $entries = loadSectionEntries($catalogSection);
  $websites = loadMetadataWebsites();
  if ($digitalOnly) {
    foreach ($entries as &$entry) $entry['metadata']['edition'] = 'digital';
    unset($entry);
  }
  $tracklists = $digitalOnly ? [] : loadDataJson(__DIR__ . '/data/release-tracklists.json');
  if (!is_array($tracklists)) throw new RuntimeException('Invalid tracklist records.');
  $entriesById = array_column($entries, null, 'id');
  foreach ($tracklists as $id => $list) {
    if (!isset($entriesById[$id]) || !is_array($list) || !isset($list['tracks']) ||
      !is_array($list['tracks']) || !array_is_list($list['tracks']) || !$list['tracks'] ||
      count($list['tracks']) !== ($entriesById[$id]['metadata']['track_count'] ?? null)) {
      throw new RuntimeException('Tracklist does not match release ' . $id . '.');
    }
    foreach ($list['tracks'] as $track) {
      if (!is_array($track) || !entryTextValid($track['title'] ?? null) ||
        (isset($track['duration']) && (!is_string($track['duration']) || !preg_match('/^\d+:[0-5]\d$/D', $track['duration'])))) {
        throw new RuntimeException('Invalid track in release ' . $id . '.');
      }
    }
  }
} catch (RuntimeException $error) {
  http_response_code(500);
  error_log('Unable to load release entries: ' . $error->getMessage());
  exit('Unable to load releases.');
}

$view = $_GET['view'] ?? 'grid';
$types = ['physical' => 'Physical', 'digital' => 'Digital', 'all' => 'All'];
$type = $digitalOnly ? 'all' : ($_GET['type'] ?? 'all');
if (!is_string($view) || !in_array($view, ['grid', 'list', 'table'], true)) {
  http_response_code(400);
  $view = 'grid';
}
if (!is_string($type) || !isset($types[$type])) {
  http_response_code(400);
  $type = 'all';
}
$requestedId = $_GET['a'] ?? null;
$filterQuery = $type === 'all' ? '' : '&type=' . $type;
$visibleEntries = array_values(array_filter($entries, static function ($entry) use ($type) {
  $format = strtolower($entry['metadata']['edition'] ?? '') === 'digital' ? 'digital' : 'physical';
  return $type === 'all' || $format === $type;
}));
$releaseCount = count($visibleEntries);
$release = null;
$canonicalUrl = 'https://peko.net' . $catalogPath;
if ($requestedId !== null) {
  if (!is_string($requestedId)) {
    http_response_code(400);
  } elseif (!isset($entriesById[$requestedId])) {
    http_response_code(404);
  } else {
    $release = $entriesById[$requestedId];
    $index = array_search($requestedId, array_column($entries, 'id'), true);
    $total = count($entries);
    $previous = $entries[($index - 1 + $total) % $total];
    $next = $entries[($index + 1) % $total];
    $canonicalUrl = 'https://peko.net' . releaseUrl($release, $catalogPath);
    $pageOgImage = $release['image'] ?? null;
  }
} else {
  $query = [];
  if ($view !== 'grid') $query['view'] = $view;
  if ($type !== 'all') $query['type'] = $type;
  if ($query) $canonicalUrl .= '?' . http_build_query($query);
}
$views = [
  'grid' => ['Grid', 'view_grid', 'list'],
  'list' => ['List', 'view_list', 'table'],
  'table' => ['Table', 'view_table', 'grid'],
];
[$viewLabel, $viewIcon, $nextView] = $views[$view];
$viewTarget = $requestedId === null ? $nextView : 'grid';
$viewAction = $requestedId === null ? "View: $viewLabel. Switch to " . $views[$viewTarget][0] : 'Back to ' . $catalogTitle;
$title = $release === null ? ($requestedId === null ? $catalogTitle : 'Release not found') : '"' . $release['title'] . '"';
$pageTitle = 'MC Peko - ' . $title;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <?php require __DIR__ . '/head.php'; ?>
  <?php if ($requestedId === null && $view === 'table'): ?>
    <script src="/sort_table.js?v=<?php echo filemtime(__DIR__ . '/sort_table.js'); ?>" defer></script>
  <?php endif; ?>
</head>
<body>
  <?php require __DIR__ . '/toc.php'; ?>
  <div class="top-line release-heading">
    <svg class="icons" aria-hidden="true"><use href="/icons.svg#<?php echo $catalogIcon; ?>"></use></svg>
    <h1><?php echo releaseEscape($title); ?></h1>
    <a data-view-control class="release-view" href="<?php echo releaseEscape($catalogPath . '?view=' . $viewTarget . $filterQuery); ?>" aria-label="<?php echo releaseEscape($viewAction); ?>" title="View">
      <svg class="icons" aria-hidden="true"><use href="/icons.svg#<?php echo $viewIcon; ?>"></use></svg>
    </a>
  </div>
  <main>
  <?php if ($requestedId === null): ?>
    <?php if (!$digitalOnly): ?>
    <form class="release-filter padded colored" action="/releases" method="get" aria-label="Release type">
      <input type="hidden" name="view" value="<?php echo releaseEscape($view); ?>">
      <?php foreach ($types as $value => $label): ?>
        <label><input type="radio" name="type" value="<?php echo $value; ?>"<?php if ($type === $value) echo ' checked'; ?>> <?php echo $label; ?></label>
      <?php endforeach; ?>
      <noscript><button type="submit">Show releases</button></noscript>
    </form>
    <?php endif; ?>
    <p class="release-count content-frame"><?php echo $releaseCount . ($releaseCount === 1 ? ' release' : ' releases'); ?></p>
    <?php if ($view === 'table' && $visibleEntries): ?>
      <?php require __DIR__ . '/releases-table.php'; ?>
    <?php elseif ($view !== 'table'): ?>
    <div class="release-grid<?php if ($view === 'list') echo ' release-list'; ?>">
      <?php foreach ($visibleEntries as $entry): ?>
        <article class="release-card colored">
          <?php if (isset($entry['image'])): ?>
            <a class="release-cover" href="<?php echo releaseUrl($entry, $catalogPath); ?>"><img src="<?php echo releaseEscape($entry['image']); ?>" alt="<?php echo releaseEscape($entry['title']); ?>" loading="lazy"></a>
          <?php endif; ?>
          <div class="release-copy">
            <h2><a href="<?php echo releaseUrl($entry, $catalogPath); ?>"><?php echo releaseEscape('"' . $entry['title'] . '"'); ?></a></h2>
            <p><?php echo releaseArtist($entry, $websites); ?></p>
            <?php releaseLinks($entry); ?>
            <?php if ($view === 'list'): ?>
              <?php releaseMetadata($entry, $websites, false, $digitalOnly); ?>
            <?php elseif ($digitalOnly): ?>
              <?php
              $musicDetails = [];
              if (isset($entry['metadata']['bpm'])) $musicDetails[] = $entry['metadata']['bpm'] . ' BPM';
              if (isset($entry['metadata']['key'])) $musicDetails[] = 'Key ' . $entry['metadata']['key'];
              ?>
              <?php if ($musicDetails): ?><p class="release-music-details"><?php echo releaseEscape(implode(' · ', $musicDetails)); ?></p><?php endif; ?>
            <?php endif; ?>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
    <?php if ($releaseCount === 0): ?><p class="release-count content-frame">No releases found.</p><?php endif; ?>
  <?php elseif ($release !== null): ?>
    <nav class="release-navigation" aria-label="Release navigation">
      <a href="<?php echo releaseUrl($previous, $catalogPath); ?>" aria-label="Previous release" title="Show previous release"><svg class="icons" aria-hidden="true"><use href="/icons.svg#chevron_left"></use></svg></a>
      <a href="<?php echo releaseUrl($next, $catalogPath); ?>" aria-label="Next release" title="Show next release"><svg class="icons" aria-hidden="true"><use href="/icons.svg#chevron_right"></use></svg></a>
    </nav>
    <article class="release-page colored">
      <div class="release-copy">
        <h2><?php echo releaseArtist($release, $websites); ?></h2>
        <p><?php echo releaseEscape($title); ?></p>
      </div>
      <?php if (isset($release['image'])): ?><img class="release-full-cover" src="<?php echo releaseEscape($release['image']); ?>" alt="<?php echo releaseEscape($release['title']); ?>"><?php endif; ?>
      <?php if (isset($release['description'])): ?><p class="release-description"><?php echo releaseEscape($release['description']); ?></p><?php endif; ?>
      <?php releaseMetadata($release, $websites, true); ?>
      <?php if (isset($tracklists[$release['id']])): ?>
        <?php $list = $tracklists[$release['id']]; ?>
        <section class="release-tracklist" aria-labelledby="tracklist-heading">
          <h2 id="tracklist-heading"><?php echo releaseEscape($list['heading'] ?? 'Tracklist'); ?></h2>
          <ol>
            <?php foreach ($list['tracks'] as $track): ?>
              <li><?php echo releaseEscape($track['title']); ?><?php if (isset($track['duration'])) echo ' ' . releaseEscape($track['duration']); ?></li>
            <?php endforeach; ?>
          </ol>
        </section>
      <?php endif; ?>
    </article>
  <?php else: ?>
    <section class="standard colored content-frame"><p>Release not found.</p><p><a href="<?php echo releaseEscape($catalogPath); ?>"><?php echo $digitalOnly ? 'Back to ' . releaseEscape($catalogTitle) : 'Show releases'; ?></a></p></section>
  <?php endif; ?>
  </main>
  <?php require __DIR__ . '/footer.php'; ?>
</body>
</html>
