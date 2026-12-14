<?php $this->assign('title', 'Auditoría de la evaluación'); ?>
<div class="workspace-breadcrumb"><?= $this->Html->link('Seguimiento del atleta', ['action' => 'athlete', $routine['athleteId']]) ?></div>
<header class="workspace-heading"><div><h1><?= h($routine['title']) ?></h1><p>Evaluación del lunes <?= h($evaluation['weekStart']) ?> · versión <?= (int)$evaluation['versionNo'] ?></p></div></header>
<?= $this->element('Training/evaluation_result') ?>
<?php if ($approval): ?><section class="workspace-section"><h2>Aprobación registrada</h2><p><?= h($approval['note']) ?> · versión de plan <?= (int)$approval['planVersionId'] ?> · autor <?= (int)$approval['authorId'] ?></p></section><?php endif; ?>
<?php if ($reviewed): ?><section class="workspace-section"><h2>Seguimiento del entrenador</h2><p><?= h($reviewed['note']) ?></p></section><?php endif; ?>
<?= $this->element('Training/evaluation_templates', ['allowTemplateUse' => false]) ?>
