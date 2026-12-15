<?php $this->assign('title', 'Entrenar'); ?>
<header class="workspace-heading workspace-heading--athlete"><div><h1>Entrenar</h1><p>Hola, <?= h($currentUser->firstName) ?>. Registra las series que completes.</p></div></header>
<?php if ($routines === []): ?>
    <p class="workspace-note">Todavía no tienes una rutina activa.</p>
    <?php if ($intake): ?>
        <p>Objetivo inicial <?= h($intake['objective']) ?>. <?php if ($responsibleId === null): ?>Administración te asignará un entrenador.
            <?php elseif ((int)$intake['reviewedBy'] !== (int)$responsibleId): ?>Tu entrenador revisará tu evaluación inicial.
            <?php else: ?>Tu entrenador está preparando tu primer plan.<?php endif; ?></p>
    <?php elseif ($currentUser->archetypeId !== null): ?>
        <?= $this->Html->link('Crear rutina personal', ['action' => 'addRoutine'], ['class' => 'workspace-button workspace-button--primary']) ?>
    <?php else: ?>
        <p class="workspace-note">Administración debe asignarte un arquetipo para que puedas publicar una rutina.</p>
    <?php endif; ?>
    <?= $this->Html->link('Consultar mi historial', ['action' => 'history'], ['class' => 'workspace-link']) ?>
<?php else: ?>
    <div class="workout-home" aria-label="Rutinas activas">
        <?php foreach ($routines as $routine): ?>
        <section class="workout-home__entry">
            <h2><?= h($routine['title']) ?></h2>
            <p><?= h($routine['objective']) ?> · <?= (int)$routine['exercises'] ?> <?= $routine['exercises'] === 1 ? 'ejercicio' : 'ejercicios' ?></p>
            <?php if ($routine['exercises']): ?><p><?= h(implode(' · ', array_slice(array_column($routine['exerciseList'], 'name'), 0, 4))) ?></p><?php endif; ?>
            <div class="workout-home__actions">
                <?php if ($routine['today'] > 0): ?><?= $this->Html->link('Registrar sesión', ['action' => 'capture', $routine['id']], ['class' => 'workspace-button workspace-button--primary']) ?>
                <?php elseif ($routine['exercises'] > 0): ?><span>Hoy toca descanso.</span>
                <?php else: ?><span>Tu entrenador aún debe publicar el plan.</span><?php endif; ?>
                <?= $this->Html->link('Ver rutina', ['action' => 'routine', $routine['id']], ['class' => 'workspace-link']) ?>
            </div>
        </section>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
