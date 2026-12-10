<?php
$groups = [];
$weekdays = [];
$scheduled = \App\Service\TrainingSchedule::scheduled($items);
foreach ($items as $item) {
    if (isset($item['day'])) {
        $weekdays[(int)$item['day']][] = $item;
    }
    $groups[$item['primary']] = ($groups[$item['primary']] ?? 0) + (int)$item['sets'];
}
$firstTrainingDay = $weekdays ? min(array_keys($weekdays)) : null;
arsort($groups);
$total = array_sum($groups);
?>
<?php if (!$items): ?><p class="workspace-note">Esta rutina todavía no tiene ejercicios publicados.</p><?php else: ?>
<div class="routine-detail">
    <section class="routine-detail__plan">
        <h2><?= $scheduled ? 'Plan por día' : 'Ejercicios del plan' ?></h2>
        <?php if ($scheduled): ?>
            <?php foreach (\App\Service\TrainingSchedule::DAYS as $day => $weekday): ?>
                <?php $block = $weekdays[$day] ?? []; ?>
                <?php if (!$block): ?><div class="routine-schedule__rest"><strong><?= h($weekday) ?></strong><span>Descanso</span></div>
                <?php else: ?>
                    <details class="routine-schedule__day"<?= $day === $firstTrainingDay ? ' open' : '' ?>>
                        <summary><strong><?= h($weekday) ?><?= isset($plan['snapshot']['days'][$day]) ? ' · ' . h($plan['snapshot']['days'][$day]) : '' ?></strong>
                            <small><?= count($block) ?> ejercicios · <?= array_sum(array_column($block, 'sets')) ?> series</small></summary>
                        <?= $this->element('Training/routine_moves', ['items' => $block]) ?>
                    </details>
                <?php endif; ?>
            <?php endforeach; ?>
        <?php else: ?>
            <?= $this->element('Training/routine_moves') ?>
        <?php endif; ?>
    </section>
    <section class="routine-detail__summary">
        <h2>Resumen de rutina</h2>
        <dl class="routine-detail__metrics">
            <div><dt>Ejercicios</dt><dd><?= count($items) ?></dd></div>
            <div><dt>Series planificadas</dt><dd><?= $total ?></dd></div>
        </dl>
        <h3>Músculos principales</h3>
        <ul class="routine-detail__muscles">
            <?php foreach ($groups as $name => $sets): ?>
                <li><span><?= h($name) ?></span><meter min="0" max="<?= $total ?>" value="<?= $sets ?>" aria-label="<?= h($name) ?>"></meter><b><?= $sets ?></b></li>
            <?php endforeach; ?>
        </ul>
    </section>
</div>
<?php endif; ?>
