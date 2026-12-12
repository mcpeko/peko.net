<?php
$columns = [
  'cover' => ['Cover', null],
  'title' => ['Release', 'text'],
  'artist' => ['Artist', 'text'],
  'release_date' => ['Date', 'number'],
  'format' => ['Format', 'text'],
  'edition' => ['Edition', 'text'],
  'catalogue_number' => ['Catalogue', 'text'],
  'track_count' => ['Tracks', 'number'],
  'duration_ms' => ['Duration', 'number'],
  'label' => ['Label', 'text'],
  'links' => ['Links', null],
];
if ($digitalOnly) {
  $columns = array_slice($columns, 0, 4, true)
    + ['bpm' => ['BPM', 'number'], 'key' => ['Key', 'text']]
    + array_intersect_key($columns, array_flip(['duration_ms', 'label']))
    + ($catalogSection === 'remixes' ? ['remixed_by' => ['Remixed by', 'text']] : [])
    + ['links' => $columns['links']];
}
?>
<div class="table-scroll release-table-scroll" role="region" aria-label="<?php echo releaseEscape($catalogTitle . ' table'); ?>" tabindex="0">
  <table class="release-table resizable-columns sortable<?php if ($digitalOnly) echo ' digital-release-table'; ?>" id="<?php echo releaseEscape(ltrim($catalogPath, '/') . '-table'); ?>">
    <thead>
      <tr>
        <?php foreach ($columns as $key => [$label, $sort]): ?>
          <th scope="col" data-column-key="<?php echo $key; ?>"<?php if ($key === 'cover'): ?> data-table-photo-column<?php endif; ?><?php if ($sort === null): ?> class="sorttable_nosort"<?php else: ?> data-sort-type="<?php echo $sort; ?>"<?php endif; ?>>
            <?php if ($sort === null): echo $label; else: ?><button type="button"><?php echo $label; ?></button><?php endif; ?>
          </th>
        <?php endforeach; ?>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($visibleEntries as $entry): ?>
        <tr>
          <td class="release-table-cover" data-table-photo>
            <?php if (isset($entry['image'])): ?><a href="<?php echo releaseUrl($entry, $catalogPath); ?>"><img src="<?php echo releaseEscape($entry['image']); ?>" alt="<?php echo releaseEscape($entry['title'] . ' cover'); ?>" loading="lazy" width="16" height="16"></a><?php endif; ?>
          </td>
          <td title="<?php echo releaseEscape($entry['title']); ?>"><a href="<?php echo releaseUrl($entry, $catalogPath); ?>"><?php echo releaseEscape('"' . $entry['title'] . '"'); ?></a></td>
          <td title="<?php echo releaseEscape(implode(', ', $entry['metadata']['artists'] ?? [])); ?>"><?php echo releaseArtist($entry, $websites); ?></td>
          <?php foreach (array_slice(array_keys($columns), 3, -1) as $key): ?>
            <?php
            $value = $entry['metadata'][$key] ?? null;
            $display = is_array($value) ? implode(', ', $value) : ($value === null ? '' : formatEntryMetadata($key, $value));
            $sortValue = match ($key) {
              'release_date' => $value === null ? '' : str_pad(str_replace('-', '', $value), 8, '0'),
              'track_count', 'duration_ms', 'bpm' => (string) ($value ?? ''),
              default => $display,
            };
            ?>
            <td data-sort-value="<?php echo releaseEscape($sortValue); ?>" title="<?php echo releaseEscape($display); ?>"><?php echo releaseEscape($display); ?></td>
          <?php endforeach; ?>
          <td class="release-table-links"><?php releaseLinks($entry); ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
