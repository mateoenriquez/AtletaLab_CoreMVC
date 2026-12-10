<?php
$this->assign('title', 'Demostración del core');
$result = $scenario['result'];
$weight = static fn(int $cents): string => number_format($cents / 100, 2, ',', '.') . ' kg';
?>
<header class="workspace-heading"><div><h1>Demostración del core</h1><p>Los casos usan datos ficticios y guardan tus decisiones de prueba en esta sesión.</p></div></header>
<div class="demo-workspace">
    <nav class="demo-workspace__scenarios" aria-label="Casos de entrenamiento">
        <?php foreach ($cases as $id => $title): ?>
            <?= $this->Html->link($title, ['action' => 'demo', '?' => ['case' => $id]], ['class' => 'workspace-button', 'aria-current' => $id === $case ? 'page' : null]) ?>
        <?php endforeach; ?>
    </nav>
    <article class="demo-workspace__case">
        <h2><?= h($cases[$case]) ?></h2>
        <?php if ($case === 'return'): ?><p class="workspace-note">La descarga venció y el atleta descansó toda la semana. Los pesos previos están disponibles para el retorno.</p><?php endif; ?>
        <?php if ($case === 'increase'): ?><p>El entrenador ya autorizó aumentos de hasta el 3 % por ejercicio en esta rutina.</p><?php endif; ?>
        <?php if ($case === 'maintain'): ?><p>El atleta cumplió el objetivo de la semana. Aún no reúne dos ejecuciones completas para subir la carga.</p><?php endif; ?>
        <?php if ($case === 'correction'): ?><p><?= $applied ? 'Corrección aceptada. Se recalculó el cumplimiento con los dos ejercicios.' : 'El atleta solicitó incorporar las series de remo en polea. Al aceptar, se actualiza la evaluación.' ?></p><?php endif; ?>
        <?= $this->element('Training/evaluation_result', ['evaluation' => ['result' => $result]]) ?>
        <?php if ($scenario['weights'] && $scenario['action']): ?>
            <h3><?= $applied ? 'Ajuste aplicado' : 'Pesos de la propuesta' ?></h3>
            <ul><?php foreach ($scenario['weights'] as $item): ?>
                <li><?= h($item['name']) ?> · <?= h($weight($item['base'])) ?> → <?= h($weight($item['proposed'])) ?></li>
            <?php endforeach; ?></ul>
        <?php endif; ?>
        <?php if ($scenario['action']): ?>
            <?= $this->Form->create(null, ['url' => ['action' => 'demo', '?' => ['case' => $case]], 'class' => 'workspace-inline']) ?>
            <?= $this->Form->button($applied ? 'Reiniciar caso' : $scenario['action'], [
                'name' => 'decision', 'value' => $applied ? 'reset' : 'apply', 'class' => 'workspace-button workspace-button--primary',
            ]) ?>
            <?= $this->Form->end() ?>
        <?php endif; ?>
        <?php if (count($scenario['history']) > 1): ?>
            <details class="workspace-disclosure"<?= $applied ? ' open' : '' ?>><summary>Versiones del plan</summary>
                <ul><?php foreach ($scenario['history'] as $version): ?>
                    <li><strong>Versión <?= (int)$version['version'] ?></strong>
                        <?php foreach ($version['items'] as $name => $cents): ?> · <?= h($name) ?> <?= h($weight($cents)) ?><?php endforeach; ?>
                    </li>
                <?php endforeach; ?></ul>
            </details>
        <?php endif; ?>
        <?php if ($scenario['ranking']): ?>
            <h3>Plantillas compatibles</h3><p>Los planes de los atletas se vinculan a una misma versión. El índice combina cumplimiento y abandono por fatiga.</p>
            <ul class="workspace-list"><?php foreach ($scenario['ranking'] as $row): ?>
                <li class="workspace-list__row"><strong><?= h($row['title']) ?></strong>
                    <span><?= $row['ieh'] === null ? 'Historial insuficiente' : 'IEH ' . h(number_format($row['ieh'], 2, ',', '.')) ?>
                    · <?= (int)$row['perAthletes'] ?> atletas evaluados</span></li>
            <?php endforeach; ?></ul>
        <?php endif; ?>
    </article>
</div>
