<?= $this->Form->create(null, ['type' => 'get', 'class' => 'workspace-inline']) ?>
<?= $this->Form->control('from', ['type' => 'date', 'label' => 'Desde', 'value' => $from]) ?>
<?= $this->Form->control('through', ['type' => 'date', 'label' => 'Hasta', 'value' => $through]) ?>
<?= $this->Form->button('Filtrar sesiones', ['class' => 'workspace-button']) ?>
<?= $this->Form->end() ?>
<?php if ($totals['sessions'] > 0): ?>
    <p class="workspace-note"><?= (int)$totals['sessions'] ?> <?= (int)$totals['sessions'] === 1 ? 'sesión vigente' : 'sesiones vigentes' ?> · Índice de fatiga <?= h(number_format($totals['fatigue'], 2, ',', '.')) ?> · Tonelaje <?= h(number_format($totals['tonnage'], 2, ',', '.')) ?> kg</p>
<?php endif; ?>
