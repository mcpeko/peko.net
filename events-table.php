<?php
$columns = [
  'poster' => ['Poster', null],
  'date' => ['Date', 'number'],
  'title' => ['Artist', 'text'],
  'event' => ['Event', 'text'],
  'venue' => ['Venue / Location', 'text'],
  'city' => ['City', 'text'],
];
?>
<div class="table-scroll release-table-scroll" role="region" aria-label="Events table" tabindex="0">
  <table class="release-table event-table resizable-columns sortable" id="events-table">
    <thead><tr>
      <?php foreach ($columns as $key => [$label, $sort]): ?>
        <th scope="col" data-column-key="<?php echo $key; ?>"<?php if ($key === 'poster'): ?> data-table-photo-column<?php endif; ?><?php if ($sort === null): ?> class="sorttable_nosort"<?php else: ?> data-sort-type="<?php echo $sort; ?>"<?php endif; ?>>
          <?php if ($sort === null): echo $label; else: ?><button type="button"><?php echo $label; ?></button><?php endif; ?>
        </th>
      <?php endforeach; ?>
    </tr></thead>
    <tbody>
      <?php foreach ($visible as $entry): ?>
        <?php
        $href = eventEscape(eventUrl(['a' => $entry['id']] + $overviewQuery));
        $metadata = $entry['metadata'] ?? [];
        $date = $metadata['event_date'] ?? '';
        $displayDate = $date === '' ? '' : formatEntryMetadata('event_date', $date);
        $eventName = $metadata['event_name'] ?? (['concert' => 'Concert', 'DJ' => 'DJ set'][$entry['description'] ?? ''] ?? $entry['description'] ?? '');
        $venueField = isset($metadata['venue']) ? 'venue' : 'location';
        ?>
        <tr>
          <td class="release-table-cover" data-table-photo><a href="<?php echo $href; ?>" aria-label="<?php echo eventEscape($entry['title']); ?>">
            <?php if (isset($entry['image'])): ?>
              <img src="<?php echo eventEscape($entry['image']); ?>" alt="" loading="lazy" width="16" height="16">
            <?php else: ?>
              <svg class="entry-metadata-icon" aria-hidden="true"><use href="/icons.svg#calendar"></use></svg>
            <?php endif; ?>
          </a></td>
          <td data-sort-value="<?php echo $date === '' ? '' : str_pad(str_replace('-', '', $date), 8, '0'); ?>" title="<?php echo eventEscape($displayDate); ?>"><?php echo eventEscape($displayDate); ?></td>
          <td title="<?php echo eventEscape($entry['title']); ?>"><a href="<?php echo $href; ?>"><?php echo eventEscape($entry['title']); ?></a></td>
          <td title="<?php echo eventEscape($eventName); ?>"><?php echo eventEscape($eventName); ?></td>
          <?php foreach ([$venueField, 'city'] as $field): ?>
            <?php $value = $metadata[$field] ?? ''; $url = $entry['metadata_links'][$field] ?? null; ?>
            <td title="<?php echo eventEscape($value); ?>"><?php echo $url !== null ? renderEntryLink($value, $url) : renderEntryLinkedText($value, $entry['links'] ?? []); ?></td>
          <?php endforeach; ?>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
