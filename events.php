<?php
require_once __DIR__ . '/entry-data.php';

function eventEscape(string $text): string {
  return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function eventUrl(array $query = []): string {
  return '/events' . ($query ? '?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986) : '');
}

try {
  $entries = loadSectionEntries('events');
  $metadataWebsites = loadMetadataWebsites();
  $metadataFields = entryMetadataFields();
} catch (RuntimeException $error) {
  http_response_code(500);
  error_log('Unable to load events: ' . $error->getMessage());
  exit('Unable to load events.');
}

$views = [
  'grid' => ['Grid', 'view_grid', 'details'],
  'details' => ['Details', 'view_details', 'table'],
  'table' => ['Table', 'view_table', 'grid'],
];
$periods = ['all' => 'All', 'upcoming' => 'Upcoming', 'previous' => 'Previous'];
$view = $_GET['view'] ?? 'grid';
$period = $_GET['period'] ?? 'all';
$id = $_GET['a'] ?? null;
$years = [];
foreach ($entries as $candidate) {
  if (isset($candidate['metadata']['event_date'])) $years[substr($candidate['metadata']['event_date'], 0, 4)] = true;
}
krsort($years, SORT_NUMERIC);
$year = $_GET['year'] ?? 'all';
if (!is_string($year) || ($year !== 'all' && !isset($years[$year]))) {
  http_response_code(400);
  $year = 'all';
}
if (!is_string($view) || !isset($views[$view])) {
  http_response_code(400);
  $view = 'grid';
}
if (!is_string($period) || !isset($periods[$period])) {
  http_response_code(400);
  $period = 'all';
}
$today = (new DateTimeImmutable('today', new DateTimeZone('Europe/Oslo')))->format('Y-m-d');
$groups = ['upcoming' => [], 'previous' => []];
foreach ($entries as $entry) {
  if ($year !== 'all' && substr($entry['metadata']['event_date'] ?? '', 0, 4) !== $year) continue;
  $groups[($entry['metadata']['event_date'] ?? '') >= $today ? 'upcoming' : 'previous'][] = $entry;
}
$visible = $period === 'all' ? array_merge(...array_values($groups)) : $groups[$period];
$overviewQuery = array_filter(['view' => $view, 'period' => $period, 'year' => $year], static fn ($value, $key) => $value !== ($key === 'view' ? 'grid' : 'all'), ARRAY_FILTER_USE_BOTH);
$event = null;
$adjacent = [];
if ($id !== null) {
  $byId = array_column($entries, null, 'id');
  if (!is_string($id)) {
    http_response_code(400);
  } elseif (!isset($byId[$id])) {
    http_response_code(404);
  } else {
    $event = $byId[$id];
    $sequence = in_array($id, array_column($visible, 'id'), true) ? $visible : $entries;
    $count = count($sequence);
    if ($count > 1) {
      $position = array_search($id, array_column($sequence, 'id'), true);
      $adjacent = [
        [$sequence[($position - 1 + $count) % $count]['id'], 'Previous event', 'chevron_left'],
        [$sequence[($position + 1) % $count]['id'], 'Next event', 'chevron_right'],
      ];
    }
    $pageOgImage = $event['image'] ?? null;
  }
}
$title = $event['title'] ?? ($id === null ? 'Events' : 'Event not found');
$pageTitle = 'MC Peko - ' . $title;
$canonicalUrl = 'https://peko.net' . eventUrl($event === null ? $overviewQuery : ['a' => $event['id']]);
[$viewLabel, $viewIcon, $nextView] = $views[$view];
$viewHref = eventUrl($id === null ? ['view' => $nextView] + $overviewQuery : $overviewQuery);
$viewAction = $id === null ? "View: $viewLabel. Switch to " . $views[$nextView][0] : 'Back to Events';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <?php require __DIR__ . '/head.php'; ?>
  <?php if ($id === null && $view === 'table'): ?>
    <script src="/sort_table.js?v=<?php echo filemtime(__DIR__ . '/sort_table.js'); ?>" defer></script>
  <?php endif; ?>
</head>
<body>
  <?php require __DIR__ . '/toc.php'; ?>
  <div class="top-line release-heading">
    <svg class="icons" aria-hidden="true"><use href="/icons.svg#calendar"></use></svg>
    <h1><?php echo eventEscape($title); ?></h1>
    <a class="release-view" href="<?php echo eventEscape($viewHref); ?>" aria-label="<?php echo eventEscape($viewAction); ?>" title="<?php echo $id === null ? 'View' : 'Back to Events'; ?>">
      <svg class="icons" aria-hidden="true"><use href="/icons.svg#<?php echo $viewIcon; ?>"></use></svg>
    </a>
  </div>
  <main>
  <?php if ($id === null): ?>
    <form class="release-filter padded colored" action="/events" method="get" aria-label="Event period">
      <input type="hidden" name="view" value="<?php echo $view; ?>">
      <?php foreach ($periods as $value => $label): ?>
        <label><input type="radio" name="period" value="<?php echo $value; ?>"<?php if ($period === $value) echo ' checked'; ?>> <?php echo $label; ?></label>
      <?php endforeach; ?>
      <label>Year:
        <select name="year">
          <option value="all">All years</option>
          <?php foreach (array_keys($years) as $eventYear): ?>
            <option value="<?php echo $eventYear; ?>"<?php if ((string) $eventYear === $year) echo ' selected'; ?>><?php echo $eventYear; ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <noscript><button type="submit">Show events</button></noscript>
    </form>
    <p class="release-count"><?php echo count($visible) . (count($visible) === 1 ? ' event' : ' events'); ?></p>
    <?php if ($view === 'table' && $visible): ?>
      <?php require __DIR__ . '/events-table.php'; ?>
    <?php elseif ($view !== 'table'): ?>
      <?php foreach ($groups as $group => $groupEntries): ?>
        <?php if ($period !== 'all' && $period !== $group) continue; ?>
        <div class="event-group-heading padded"><h2><?php echo $periods[$group]; ?></h2></div>
        <?php if (!$groupEntries): ?>
          <p class="release-count">No <?php echo $group; ?> events.</p>
        <?php else: ?>
          <div class="release-grid event-grid<?php if ($view === 'details') echo ' release-list'; ?>">
          <?php foreach ($groupEntries as $entry): ?>
            <?php $eventEntryHref = eventUrl(['a' => $entry['id']] + $overviewQuery); ?>
            <?php if ($view === 'details'): ?>
              <?php require __DIR__ . '/event-entry.php'; ?>
            <?php else: ?>
              <article class="release-card colored">
                <a class="release-cover event-grid-cover" href="<?php echo eventEscape($eventEntryHref); ?>" aria-label="<?php echo eventEscape($entry['title']); ?>">
                <?php if (isset($entry['image'])): ?>
                  <img src="<?php echo eventEscape($entry['image']); ?>" alt="" loading="lazy">
                <?php else: ?>
                  <svg class="icons" aria-hidden="true"><use href="/icons.svg#calendar"></use></svg>
                <?php endif; ?>
                </a>
                <div class="release-copy">
                  <h2><a href="<?php echo eventEscape($eventEntryHref); ?>"><?php echo eventEscape($entry['title']); ?></a></h2>
                  <?php foreach (['event_date', 'event_name'] as $field): ?>
                    <?php if (isset($entry['metadata'][$field])): ?><p><?php echo eventEscape(formatEntryMetadata($field, $entry['metadata'][$field])); ?></p><?php endif; ?>
                  <?php endforeach; ?>
                </div>
              </article>
            <?php endif; ?>
          <?php endforeach; ?>
          </div>
        <?php endif; ?>
      <?php endforeach; ?>
    <?php else: ?>
      <p class="release-count">No events found.</p>
    <?php endif; ?>
  <?php elseif ($event !== null): ?>
    <?php if ($adjacent): ?>
      <nav class="release-navigation" aria-label="Event navigation">
      <?php foreach ($adjacent as [$targetId, $label, $icon]): ?>
        <a href="<?php echo eventEscape(eventUrl(['a' => $targetId] + $overviewQuery)); ?>" aria-label="<?php echo $label; ?>" title="<?php echo $label; ?>"><svg class="icons" aria-hidden="true"><use href="/icons.svg#<?php echo $icon; ?>"></use></svg></a>
      <?php endforeach; ?>
      </nav>
    <?php endif; ?>
    <?php $entry = $event; $isEventPage = true; require __DIR__ . '/event-entry.php'; ?>
  <?php else: ?>
    <p class="release-count">Event not found. <a href="/events">Show events</a></p>
  <?php endif; ?>
  </main>
  <?php require __DIR__ . '/footer.php'; ?>
</body>
</html>
