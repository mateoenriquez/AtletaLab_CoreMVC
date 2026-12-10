<?php
$this->assign('title', 'Evaluación semanal');
$result = $evaluation['result'];
$modes = ['increase' => 'Aumento de carga', 'deload' => 'Descarga de siete días', 'return' => 'Retorno tras la descarga'];
?>
<div class="workspace-breadcrumb"><?= $this->Html->link($routine['title'], ['action' => 'routine', $routine['id']]) ?></div>
<header class="workspace-heading"><div><h1>Evaluación semanal</h1><p><?= h($athlete['firstName'] . ' ' . $athlete['lastName']) ?> · Lunes <?= h($evaluation['weekStart']) ?> · versión <?= (int)$evaluation['versionNo'] ?></p></div></header>
<?= $this->element('Training/evaluation_result') ?>
<?php if ($result['adjustments'] !== []): ?>
<section class="workspace-section"><h2><?= h($modes[$result['mode']]) ?></h2>
    <?php if ($approval): ?>
        <p class="workspace-note">Ajuste aplicado en la versión de plan <?= (int)$approval['planVersionId'] ?>. <?= h($approval['note']) ?></p>
    <?php elseif (!$canApprove): ?><p class="workspace-note">La propuesta ya no está vigente. Revisa el plan y la evaluación más reciente.</p><?php endif; ?>
    <?php if ($canApprove): ?><?= $this->Form->create(null, ['url' => ['action' => 'approve', $evaluation['id'], '_method' => 'POST'], 'class' => 'approval-form']) ?><?php endif; ?>
    <div class="workspace-table" tabindex="0" aria-label="Ajustes de carga"><table>
        <thead><tr><th>Ejercicio</th><th>Base</th><th>Propuesta</th><?php if ($canApprove): ?><th>Peso aprobado (kg)</th><?php endif; ?></tr></thead><tbody>
        <?php foreach ($result['adjustments'] as $id => $item): ?>
            <tr><th scope="row"><?= h($item['name']) ?></th><td><?= h(number_format($item['base'] / 100, 2, ',', '.')) ?> kg</td><td><?= h(number_format($item['proposed'] / 100, 2, ',', '.')) ?> kg</td>
                <?php if ($canApprove): ?><td><input name="weights[<?= (int)$id ?>]" aria-label="Peso aprobado para <?= h($item['name']) ?> en kg" type="number" step="0.01" min="0" max="9999.99" required value="<?= h(\App\Service\PlanService::decimal($item['proposed'])) ?>"></td><?php endif; ?></tr>
        <?php endforeach; ?>
        </tbody></table></div>
    <?php if ($canApprove): ?>
        <?= $this->Form->control('note', ['label' => 'Motivo de aprobación', 'required' => true, 'maxlength' => 300]) ?>
        <?php if ($result['mode'] === 'deload'): ?>
            <?= $this->Form->control('autoReturn', ['type' => 'checkbox', 'label' => 'Autorizar retorno a los pesos previos al vencer la descarga']) ?>
        <?php endif; ?>
        <?= $this->Form->button('Aprobar y publicar pesos', ['class' => 'workspace-button workspace-button--primary']) ?>
        <?= $this->Form->end() ?>
    <?php endif; ?>
</section>
<?php if ($reviewed || \App\Service\TrainingEngine::signals($result)): ?>
<section class="workspace-section">
    <h2>Seguimiento del entrenador</h2>
    <?php if ($reviewed): ?><p><?= h($reviewed['note']) ?></p>
    <?php else: ?>
        <?= $this->Form->create(null, ['url' => ['action' => 'resolveReview', $evaluation['id'], '_method' => 'POST'], 'class' => 'workspace-inline']) ?>
        <?= $this->Form->control('reviewNote', ['label' => 'Decisión u observación', 'required' => true, 'maxlength' => 300]) ?>
        <?= $this->Form->button('Marcar como revisada', ['class' => 'workspace-button']) ?>
        <?= $this->Form->end() ?>
    <?php endif; ?>
</section>
<?php endif; ?>
<?php endif; ?>
<section class="workspace-section"><h2>Plantillas de referencia</h2>
<?php if ($result['planId']): ?>
    <?php if ($recommendations === []): ?>
        <p class="workspace-note"><?= $result['deficient'] || $this->getRequest()->getQuery('templates') === '1' ? 'No hay plantillas del mismo arquetipo y objetivo con datos disponibles.' : 'Consulta plantillas del mismo arquetipo y objetivo.' ?></p>
        <?php if (!$result['deficient'] && $this->getRequest()->getQuery('templates') !== '1'): ?>
            <?= $this->Html->link('Buscar plantillas', ['action' => 'evaluation', $evaluation['id'], '?' => ['templates' => '1']], ['class' => 'workspace-button']) ?>
        <?php endif; ?>
    <?php else: ?>
        <?= $this->element('Training/template_list', ['templates' => $recommendations]) ?>
    <?php endif; ?>
<?php else: ?><p class="workspace-note">Hace falta un plan publicado para consultar coincidencias.</p><?php endif; ?>
</section>
