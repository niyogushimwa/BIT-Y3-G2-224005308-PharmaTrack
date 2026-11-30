<?php
$username  = \App\Core\Auth::user()['username'] ?? 'Pharmacist';
$hour      = (int) date('G');
$greeting  = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');
$stats     = $stats ?? [];
$alertCounts = $alertCounts ?? [];
$trend     = $trend ?? [];
$expiryTrend = $expiryTrend ?? [];
$topStock  = $topStock ?? [];
$categories = $categories ?? [];

$chartMax = max(1, ...array_map(static fn(array $item): int => (int) $item['count'], $trend));
$chartPoints = [];
foreach ($trend as $index => $item) {
    $x = count($trend) > 1 ? 14 + $index * (272 / (count($trend) - 1)) : 150;
    $y = 80 - ((int) $item['count'] / $chartMax) * 62;
    $chartPoints[] = [$x, $y];
}
$linePath = $chartPoints
    ? implode(' ', array_map(static fn(array $point): string => sprintf('%s %.1f %.1f', $chartPoints[0] === $point ? 'M' : 'L', $point[0], $point[1]), $chartPoints))
    : 'M 14 80 L 286 80';
$firstX = $chartPoints[0][0] ?? 14;
$lastX  = $chartPoints[count($chartPoints) - 1][0] ?? 286;
$areaPath = $linePath . sprintf(' L %.1f 86 L %.1f 86 Z', $lastX, $firstX);

$expiryMax = max(1, ...array_map(static fn(array $item): int => (int) $item['count'], $expiryTrend));
$activeIndex = 0;
foreach ($expiryTrend as $index => $item) {
    if ((int) $item['count'] > 0) {
        $activeIndex = $index;
        break;
    }
}
$activeDay = $expiryTrend[$activeIndex]['day'] ?? (int) date('j');

$top = $topStock[0] ?? ['name' => 'No medicines yet', 'category' => 'Add stock to see a top item', 'stock' => 0];
$units = (int) ($stats['units'] ?? 0);
$topPercent = $units > 0 ? min(100, max(0, (int) round(((int) $top['stock'] / $units) * 100))) : 0;
$ringLength = 2 * pi() * 42;
$ringOffset = $ringLength * (100 - $topPercent) / 100;

$categoryMax = max(1, ...array_map(static fn(array $item): int => (int) $item['units'], $categories));
?>
<section class="dashboard-page">
    <header class="dash-banner">
        <div class="dash-banner-copy">
            <span class="dash-banner-kicker">YOUR PHARMACY, AT A GLANCE</span>
            <h1><?= e($greeting) ?>, <?= e($username) ?>.</h1>
            <p>Here is what is happening across your inventory today.</p>
        </div>
        <div class="dash-banner-side">
            <span class="dash-banner-user"><span class="dash-banner-avatar" aria-hidden="true"><?= e(strtoupper(substr($username, 0, 1))) ?></span><span><strong><?= e($username) ?></strong><small><?= e(ucfirst(\App\Core\Auth::user()['role'] ?? 'pharmacist')) ?></small></span></span>
            <a class="dash-add-button" href="<?= e(url('medicine-form')) ?>">＋ Add medicine</a>
        </div>
    </header>

    <section class="kpi-grid" aria-label="Inventory summary" data-stats-url="<?= e(api_url('stats.php')) ?>">
        <article class="kpi-card">
            <span class="kpi-label">Total medicines</span>
            <strong data-stat="total"><?= e($stats['total'] ?? 0) ?></strong>
            <span class="kpi-note"><span class="kpi-dot"></span><span data-stat="units"><?= e(number_format($units)) ?></span> units on hand</span>
        </article>
        <article class="kpi-card">
            <span class="kpi-label">Low stock</span>
            <strong data-stat="low"><?= e($stats['low'] ?? 0) ?></strong>
            <span class="kpi-note"><span class="kpi-dot kpi-dot-warn"></span><?= e($stats['expiring'] ?? 0) ?> expiring soon</span>
        </article>
        <article class="kpi-card kpi-card-accent">
            <span class="kpi-label">Active alerts</span>
            <strong data-stat="active"><?= e($alertCounts['active'] ?? 0) ?></strong>
            <span class="kpi-note"><span class="kpi-dot kpi-dot-light"></span><span data-stat="expired"><?= e($stats['expired'] ?? 0) ?></span> expired medicines</span>
        </article>
        <p class="sr-only" data-stats-status aria-live="polite"></p>
    </section>

    <section class="dash-main-grid">
        <div class="dash-main-column">
            <article class="dash-card">
                <div class="dash-card-heading">
                    <div><span class="dash-card-kicker">WEEKLY ACTIVITY</span><h2>Stock alerts</h2></div>
                    <a class="dash-link" href="<?= e(url('alerts')) ?>">All alerts →</a>
                </div>
                <div class="area-chart" role="img" aria-label="Stock alerts triggered over the last seven days">
                    <svg viewBox="0 0 300 92" preserveAspectRatio="none" aria-hidden="true">
                        <defs>
                            <linearGradient id="dashAreaFill" x1="0" y1="0" x2="0" y2="1">
                                <stop offset="0%" stop-color="#3652ff" stop-opacity=".42" />
                                <stop offset="100%" stop-color="#3652ff" stop-opacity="0" />
                            </linearGradient>
                        </defs>
                        <path class="area-grid" d="M 14 26 H 286 M 14 53 H 286 M 14 80 H 286" />
                        <path class="area-fill" d="<?= e($areaPath) ?>" />
                        <path class="area-line" d="<?= e($linePath) ?>" />
                        <?php foreach ($chartPoints as $point): ?>
                            <circle class="area-point" cx="<?= e($point[0]) ?>" cy="<?= e($point[1]) ?>" r="2.5" />
                        <?php endforeach; ?>
                    </svg>
                    <div class="chart-days"><?php foreach ($trend as $item): ?><span><?= e($item['label']) ?></span><?php endforeach; ?></div>
                </div>
            </article>

            <article class="dash-card">
                <div class="dash-card-heading">
                    <div><span class="dash-card-kicker">COMING UP</span><h2>Expiry timeline</h2></div>
                    <span class="dash-chip">Next 7 days</span>
                </div>
                <div class="timeline" role="img" aria-label="Medicines expiring over the next seven days; <?= e($activeDay) ?> highlighted">
                    <?php foreach ($expiryTrend as $index => $item): ?>
                        <div class="timeline-day<?= $index === $activeIndex ? ' is-active' : '' ?>">
                            <span class="timeline-count"><?= e($item['count']) ?></span>
                            <span class="timeline-bar" style="height: <?= e((int) round(((int) $item['count'] / $expiryMax) * 44)) ?>px"></span>
                            <span class="timeline-label"><?= e($item['label']) ?></span>
                            <span class="timeline-number"><?= e($item['day']) ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
                <p class="dash-card-foot"><a class="dash-link" href="<?= e(url('medicines', ['status' => 'expiring'])) ?>">View expiry watch →</a></p>
            </article>
        </div>

        <aside class="dash-side-column">
            <article class="dash-card dash-spotlight">
                <div class="dash-card-heading"><div><span class="dash-card-kicker">HIGHEST STOCK</span><h2>Top stock item</h2></div></div>
                <div class="spotlight-visual">
                    <svg viewBox="0 0 100 100" aria-hidden="true">
                        <circle class="spotlight-ring-bg" cx="50" cy="50" r="42" />
                        <circle class="spotlight-ring" cx="50" cy="50" r="42" stroke-dasharray="<?= e(sprintf('%.2f %.2f', $ringLength - $ringOffset, $ringLength)) ?>" />
                    </svg>
                    <span class="spotlight-percent"><?= e($topPercent) ?><small>%</small></span>
                </div>
                <strong class="spotlight-value"><?= e(number_format((int) $top['stock'])) ?></strong>
                <span class="spotlight-unit">units in stock</span>
                <div class="spotlight-meta"><strong><?= e($top['name']) ?></strong><small><?= e($top['category']) ?></small></div>
                <a class="dash-link" href="<?= e(url('medicines')) ?>">Browse catalog →</a>
            </article>

            <article class="dash-card">
                <div class="dash-card-heading"><div><span class="dash-card-kicker">CATALOG BREAKDOWN</span><h2>Stock by category</h2></div></div>
                <?php if (!$categories): ?>
                    <p class="dash-empty">No categories yet.</p>
                <?php else: ?>
                    <div class="source-list">
                        <?php foreach (array_slice($categories, 0, 5) as $category): ?>
                            <div class="source-row">
                                <span class="source-name" title="<?= e($category['category']) ?>"><?= e($category['category']) ?></span>
                                <span class="source-track"><span style="width: <?= e((int) round(((int) $category['units'] / $categoryMax) * 100)) ?>%"></span></span>
                                <span class="source-value"><?= e(number_format((int) $category['units'])) ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </article>
        </aside>
    </section>

    <section class="dash-detail-grid">
        <article class="dash-card">
            <div class="dash-card-heading"><div><span class="dash-card-kicker">NEEDS ATTENTION</span><h2>Low stock medicines</h2></div><a class="dash-link" href="<?= e(url('medicines', ['status' => 'low'])) ?>">View all →</a></div>
            <?php if (!$lowStock): ?><p class="dash-empty">Everything is above its reorder level.</p><?php else: ?>
                <div class="dash-list"><?php foreach ($lowStock as $medicine): ?><a class="dash-list-row" href="<?= e(url('medicine-form', ['id' => $medicine['medicine_id']])) ?>"><span class="dash-list-icon" aria-hidden="true">Rx</span><span class="dash-list-main"><strong><?= e($medicine['name']) ?></strong><small><?= e($medicine['category']) ?></small></span><span class="dash-list-value"><?= e($medicine['stock']) ?> <small>/ <?= e($medicine['reorder_level']) ?></small></span></a><?php endforeach; ?></div>
            <?php endif; ?>
        </article>
        <article class="dash-card">
            <div class="dash-card-heading"><div><span class="dash-card-kicker">COMING UP</span><h2>Expiry watch</h2></div><a class="dash-link" href="<?= e(url('medicines', ['status' => 'expiring'])) ?>">View all →</a></div>
            <?php if (!$expiring): ?><p class="dash-empty">No medicines expire in the next 30 days.</p><?php else: ?>
                <div class="dash-list"><?php foreach ($expiring as $medicine): ?><div class="dash-list-row"><span class="dash-list-icon dash-list-icon-amber" aria-hidden="true">◷</span><span class="dash-list-main"><strong><?= e($medicine['name']) ?></strong><small><?= e($medicine['category']) ?></small></span><span class="dash-list-date"><?= e(date('M j, Y', strtotime($medicine['expiry_date']))) ?></span></div><?php endforeach; ?></div>
            <?php endif; ?>
        </article>
        <article class="dash-card dash-card-wide">
            <div class="dash-card-heading"><div><span class="dash-card-kicker">LATEST ACTIVITY</span><h2>Recent stock alerts</h2></div><a class="dash-link" href="<?= e(url('alerts')) ?>">All alerts →</a></div>
            <?php if (!$recent): ?><p class="dash-empty">No alerts yet. Your inventory is looking good.</p><?php else: ?>
                <div class="table-wrap"><table><thead><tr><th>Medicine</th><th>Alert</th><th>Triggered</th><th>Status</th></tr></thead><tbody><?php foreach ($recent as $alert): ?><tr><td class="table-strong"><?= e($alert['medicine_name']) ?></td><td><span class="badge <?= $alert['alert_type'] === 'expired' ? 'badge-danger' : 'badge-warn' ?>"><?= $alert['alert_type'] === 'expired' ? 'Expired' : 'Low stock' ?></span></td><td><?= e(date('M j, Y · H:i', strtotime($alert['triggered_at']))) ?></td><td><?= $alert['resolved'] ? '<span class="badge badge-neutral">Resolved</span>' : '<span class="badge badge-success">Active</span>' ?></td></tr><?php endforeach; ?></tbody></table></div>
            <?php endif; ?>
        </article>
    </section>
</section>
