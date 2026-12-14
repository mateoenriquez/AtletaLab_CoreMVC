<?php
$result = $evaluation['result'];
$searched = $result['deficient'] || $this->getRequest()->getQuery('templates') === '1';
?>
<section class="workspace-section">
    <h2>Plantillas de referencia</h2>
    <?php if (!$result['planId']): ?>
        <p class="workspace-note">Hace falta un plan publicado para consultar coincidencias.</p>
    <?php elseif ($recommendations !== []): ?>
        <?= $this->element('Training/template_list', ['templates' => $recommendations, 'allowTemplateUse' => $allowTemplateUse]) ?>
        <?php if (!$allowTemplateUse && isset($templateUseNote)): ?><p class="workspace-note"><?= h($templateUseNote) ?></p><?php endif; ?>
    <?php elseif ($searched): ?>
        <p class="workspace-note">No hay plantillas del mismo arquetipo y objetivo con datos disponibles.</p>
    <?php else: ?>
        <?= $this->Html->link('Buscar plantillas', ['action' => 'evaluation', $evaluation['id'], '?' => ['templates' => '1']], ['class' => 'workspace-button']) ?>
    <?php endif; ?>
</section>
