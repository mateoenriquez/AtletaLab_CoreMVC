<?php if ($return !== null): ?>
<section class="workspace-section deload-return">
    <h2><?= $return['due'] ? 'Descarga terminada · retorno pendiente' : 'Descarga en curso' ?></h2>
    <p>Vencimiento <?= h($return['until']->format('d/m/Y H:i')) ?> · <?= $return['authorized'] ? 'Retorno automático autorizado' : 'Retorno a confirmar por el entrenador' ?></p>
    <?php if ($return['due'] && $return['weights']): ?>
        <ul><?php foreach ($return['weights'] as $item): ?>
            <li><?= h($item['name']) ?> · <?= h(\App\Service\PlanService::decimal($item['base'])) ?> → <?= h(\App\Service\PlanService::decimal($item['proposed'])) ?> kg</li>
        <?php endforeach; ?></ul>
        <?= $this->Form->create(null, ['url' => ['action' => 'confirmReturn', $routine['id'], '_method' => 'POST'], 'class' => 'workspace-inline']) ?>
        <?= $this->Form->hidden('planVersion', ['value' => $return['versionId']]) ?>
        <?= $this->Form->control('note', ['label' => 'Motivo del retorno', 'required' => true, 'maxlength' => 300, 'default' => 'Fin del periodo de descarga']) ?>
        <?= $this->Form->button('Restaurar pesos previos', ['class' => 'workspace-button workspace-button--primary']) ?>
        <?= $this->Form->end() ?>
    <?php endif; ?>
    <?php if ($return['authorized']): ?>
        <?= $this->Form->create(null, ['url' => ['action' => 'cancelAutoReturn', $routine['id'], '_method' => 'POST']]) ?>
        <?= $this->Form->hidden('planVersion', ['value' => $return['versionId']]) ?>
        <?= $this->Form->button('Desactivar retorno automático', ['class' => 'workspace-button']) ?>
        <?= $this->Form->end() ?>
    <?php endif; ?>
</section>
<?php endif; ?>
