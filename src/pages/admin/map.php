<?php
// Map of the cities examinees chose to share. One pin per city; exact addresses are never collected.
$title = 'User map';
$list = rows("select * from (
        select id, full_name, province, city, count(*) over (partition by province, city) as n,
            row_number() over (partition by province, city order by created_at desc, id desc) as rn
        from users where role = 'examinee' and city is not null
    ) x where rn <= 20 order by n desc, province, city, rn");
$places = ph_places();
$pins = [];
foreach ($list as $u) {
    $pin = &$pins["{$u['province']}|{$u['city']}"];
    $pin ??= ['province' => $u['province'], 'city' => $u['city'], 'n' => (int)$u['n'], 'at' => $places[$u['province']][$u['city']] ?? null, 'people' => []];
    $pin['people'][] = ['id' => (int)$u['id'], 'name' => $u['full_name']];
    unset($pin);
}
$pins = array_values($pins);
$shared = array_sum(array_column($pins, 'n'));
$hidden = (int)val("select count(*) from users where role = 'examinee' and city is null");
$usersUrl = fn(array $p) => '/admin/users?' . http_build_query(['province' => $p['province'], 'city' => $p['city']]);
?>
<?= heading('map', 'User map', "$shared examinee" . ($shared === 1 ? '' : 's') . ' in ' . count($pins) . ' cit' . (count($pins) === 1 ? 'y' : 'ies') . " · $hidden not shared") ?>
<?= cover('green', 'fox-tip', 'Where examinees are', 'Pins show the city each examinee chose, not an address.', stat_row([['users', 'On the map', $shared], ['map', 'Cities', count($pins)], ['lock', 'Not shared', $hidden]])) ?>
<link rel="stylesheet" href="<?= asset('leaflet/leaflet.css') ?>">
<section class="card">
  <div id="user-map" role="region" aria-label="Map of examinees per city"></div>
  <p style="margin-top:12px"><small>Tap a pin to see who is there. Examinees who did not agree to share are only counted.</small></p>
</section>
<section class="card">
  <h2><?= icon('list') ?>Examinees per city</h2>
  <?php if (!$pins): ?><?= empty_state('map', 'Nobody has shared a city yet. Examinees are asked the next time they open REVIO.') ?>
  <?php else: ?><div class="table-wrap"><table class="responsive-table"><thead><tr><th>City</th><th>Province</th><th>Examinees</th><th></th></tr></thead><tbody>
    <?php foreach ($pins as $p): ?><tr><td data-label="City"><strong><?= e($p['city']) ?></strong></td><td data-label="Province"><?= e($p['province']) ?></td><td data-label="Examinees"><?= $p['n'] ?></td>
      <td data-label=""><a class="button button-secondary button-small" href="<?= e($usersUrl($p)) ?>"><?= icon('users', 18) ?>See users</a></td></tr><?php endforeach; ?>
  </tbody></table></div><?php endif; ?>
</section>
<script type="application/json" id="map-data"><?= json_encode($pins, JSON_HEX_TAG | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) ?></script>
<script src="<?= asset('leaflet/leaflet.js') ?>" defer></script>
<script src="<?= asset('map.js') ?>" defer></script>
