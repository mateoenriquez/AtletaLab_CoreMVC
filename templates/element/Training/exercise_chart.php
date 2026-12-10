<?php
$max = max(array_column($points, $metric));
$last = end($points)[$metric];
?>
<section class="exercise-chart">
    <h3><?= h($title) ?></h3>
    <p class="exercise-chart__latest"><strong><?= h(number_format($last, 2, ',', '.')) ?> <?= h($unit) ?></strong><span>Última sesión del periodo</span></p>
    <ol class="exercise-chart__series">
        <?php foreach (array_slice($points, -12) as $point): ?>
            <li><time datetime="<?= h($point['date']->format(DATE_ATOM)) ?>"><?= h($point['date']->format('d/m')) ?></time>
                <meter min="0" max="<?= max(1, $max) ?>" value="<?= $point[$metric] ?>" aria-label="<?= h($title . ' del ' . $point['date']->format('d/m/Y H:i')) ?>"></meter>
                <span><?= h(number_format($point[$metric], 2, ',', '.')) ?></span>
            </li>
        <?php endforeach; ?>
    </ol>
    <?php if (count($points) > 12): ?><small>Últimas 12 sesiones del periodo. Abre una sesión para consultar registros anteriores.</small><?php endif; ?>
</section>
