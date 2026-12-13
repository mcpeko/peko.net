<?php
require_once __DIR__ . '/entry-data.php';
try {
  $today = (new DateTimeImmutable('today', new DateTimeZone('Europe/Oslo')))->format('Y-m-d');
  $upcomingEvents = array_values(array_filter(
    loadSectionEntries('events'),
    fn(array $entry): bool => ($entry['metadata']['event_date'] ?? '') >= $today
  ));
  $metadataWebsites = loadMetadataWebsites();
  $metadataFields = entryMetadataFields();
  usort($upcomingEvents, fn(array $left, array $right): int => strcmp($left['metadata']['event_date'], $right['metadata']['event_date']));
  $nextEvent = $upcomingEvents[0] ?? null;
} catch (RuntimeException $error) {
  error_log('Unable to load homepage events: ' . $error->getMessage());
  http_response_code(500);
  exit('Unable to load homepage events.');
}
?>
<!DOCTYPE html>
<html>

<head>
  <?php require($_SERVER['DOCUMENT_ROOT'] . "/head.php"); ?>
</head>

<body>

  <?php require($_SERVER['DOCUMENT_ROOT'] . "/toc.php"); ?>

  <div class="page-introduction padded colored content-frame site-intro-frame">
    <div class="site-intro">
      Hi. I'm MC Peko or DJ Peko or Ole Peko Sørensen. Most of the time I make <a href="/lofi">lofi beats</a> on my phone. Sometimes I'm a <a href="/movie_extra">background extra</a> in movies and series.
    </div>
  </div>

  <section class="launch-section colored content-frame" aria-labelledby="launch-title">
    <h2 id="launch-title">Pekosoft is live!</h2>
    <div class="release-grid">
      <?php foreach ([
        ['index', '', 'Pekosoft 2.0', 'Free online audio tools.'],
        ['metronome', 'metronome', 'Metronome 1.0', 'For keeping time.'],
        ['bpm_calculator', 'bpm_calculator', 'BPM Calculator 3.0', 'For tempo calculations.'],
        ['tap_pad', 'tap_pad', 'Tap Pad 1.0', 'For tapping tempo.'],
        ['turntable', 'turntable', 'Turntable 1.0', 'For visualizing RPM.'],
      ] as [$icon, $slug, $version, $description]): ?>
        <article class="release-card colored">
          <a class="release-cover" href="https://pekosoft.net/<?= $slug ?>" title="<?= $version ?> (13-12-2026). <?= $description ?>" aria-label="<?= $version ?>">
            <svg width="180" height="180" viewBox="0 0 512 512" aria-hidden="true" focusable="false">
              <use href="/icons.svg#<?= $icon ?>"></use>
            </svg>
          </a>
          <div class="release-copy">
            <h3><a href="https://pekosoft.net/<?= $slug ?>"><?= $version ?> <span class="release-date">(13-12-2026)</span></a></h3>
            <p><?= $description ?></p>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </section>

    <?php if ($nextEvent !== null): ?>
      <?php
      $sectionSlug = 'events';
      $entry = $nextEvent;
      require __DIR__ . '/event-entry.php';
      ?>
    <?php endif; ?>

  <section class="label-feature padded colored content-frame">
    <a href="https://fuzzpop.no" title="Fuzz Pop">
      <img class="label-logo" src="/img/fuzz_pop.svg" alt="Fuzz Pop">
    </a>
    <p>MC Peko is an artist on the Fuzz Pop label.</p>
  </section>

  <?php require($_SERVER['DOCUMENT_ROOT'] . "/footer.php"); ?>

</body>

</html>