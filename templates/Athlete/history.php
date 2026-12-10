<?php $this->assign('title', 'Historial'); ?>
<header class="workspace-heading workspace-heading--athlete"><div><h1>Historial</h1><p>Sesiones y solicitudes de corrección.</p></div></header>
<?= $this->element('Training/session_range') ?>
<?= $this->element('Training/history') ?>
<?php if ($evaluations): ?>
<section class="workspace-section"><h2>Resultados semanales</h2><ul class="workspace-list">
<?php foreach ($evaluations as $row): ?>
    <?php $score = \App\Service\TrainingStore::decode($row['result']); ?>
    <li class="workspace-list__row"><div><strong><?= h($row['title']) ?></strong>
        <span class="workspace-list__description">Lunes <?= h($row['weekStart']) ?> · versión <?= (int)$row['versionNo'] ?></span></div>
        <span><?= $score['per'] === null ? 'Sin datos' : h(number_format($score['per'], 2, ',', '.')) . '%' ?><?= $score['covered'] < $score['expected'] && $score['per'] !== null ? ' (parcial)' : '' ?></span></li>
<?php endforeach; ?>
</ul></section>
<?php endif; ?>
