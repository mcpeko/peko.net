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

  <section class="pekosoft-launch padded colored content-frame" aria-labelledby="pekosoft-launch-title">
    <h2 id="pekosoft-launch-title">Pekosoft is live!</h2>
    <div class="pekosoft-launch-grid">
      <a href="https://pekosoft.net/" title="Pekosoft 2.0 (13-12-2026). Free online audio tools."><img src="/img/pekosoft-launch/01-pekosoft-13-dec.png" width="2160" height="2160" loading="lazy" decoding="async" alt="Pekosoft 2.0 (13-12-2026). Free online audio tools."></a>
      <a href="https://pekosoft.net/metronome" title="Metronome 1.0 (13-12-2026). For keeping time."><img src="/img/pekosoft-launch/02-metronome-13-dec.png" width="2160" height="2160" loading="lazy" decoding="async" alt="Metronome 1.0 (13-12-2026). For keeping time."></a>
      <a href="https://pekosoft.net/bpm_calculator" title="BPM Calculator 3.0 (13-12-2026). For tempo calculations."><img src="/img/pekosoft-launch/03-bpm-calculator-13-dec.png" width="2160" height="2160" loading="lazy" decoding="async" alt="BPM Calculator 3.0 (13-12-2026). For tempo calculations."></a>
      <a href="https://pekosoft.net/tap_pad" title="Tap Pad 1.0 (13-12-2026). For tapping tempo."><img src="/img/pekosoft-launch/04-tap-pad-13-dec.png" width="2160" height="2160" loading="lazy" decoding="async" alt="Tap Pad 1.0 (13-12-2026). For tapping tempo."></a>
      <a href="https://pekosoft.net/turntable" title="Turntable 1.0 (13-12-2026). For visualizing RPM."><img src="/img/pekosoft-launch/05-turntable-13-dec.png" width="2160" height="2160" loading="lazy" decoding="async" alt="Turntable 1.0 (13-12-2026). For visualizing RPM."></a>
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