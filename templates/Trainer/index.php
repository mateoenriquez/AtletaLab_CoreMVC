<?php $this->assign('title', 'Bandeja del entrenador'); ?>
<header class="workspace-heading"><div><h1>Bandeja del entrenador</h1><p>Semana del <?= h($week->format('d/m/Y')) ?></p></div>
    <?= $this->Html->link('Demostración del core', ['action' => 'demo'], ['class' => 'workspace-button']) ?>
</header>
<section class="trainer-inbox" aria-label="Resumen del entrenador">
    <a class="trainer-inbox__item" href="<?= $this->Url->build(['action' => 'corrections']) ?>"><strong><?= (int)$pending ?></strong> Correcciones pendientes</a>
    <a class="trainer-inbox__item" href="<?= $this->Url->build(['action' => 'evaluations']) ?>"><strong><?= (int)$counts['evaluated'] ?></strong> Rutinas evaluadas<small><?= (int)$counts['applied'] ?> ajustes publicados</small></a>
    <div class="trainer-inbox__item"><strong><?= count($attention) ?></strong> Rutinas por revisar</div>
</section>
<?php if ($counts['withoutEvaluation']): ?><p class="workspace-note"><?= (int)$counts['withoutEvaluation'] ?> rutinas con evaluación pendiente de generar. Puedes consultarlas desde Evaluaciones.</p><?php endif; ?>
<section class="workspace-section">
    <h2>Decisiones pendientes</h2>
    <?php if ($attention): ?><ul class="workspace-list">
        <?php foreach ($attention as $row): ?><li class="workspace-list__row">
            <div><strong><?= h($row['firstName'] . ' ' . $row['lastName']) ?></strong>
                <span class="workspace-list__description"><?= h($row['title']) ?> · <?= h(implode(' · ', $row['signals'])) ?></span>
            </div>
            <?= $this->Html->link('Revisar', $row['return'] ? ['action' => 'routine', $row['id']] : ['action' => 'evaluation', $row['evaluationId']], ['class' => 'workspace-link']) ?>
        </li><?php endforeach; ?>
    </ul><?php else: ?><p>Sin decisiones pendientes para la semana.</p><?php endif; ?>
</section>
<?php if ($drafts): ?><details class="workspace-disclosure"><summary>Borradores (<?= count($drafts) ?>)</summary><ul class="workspace-list">
    <?php foreach ($drafts as $row): ?><li class="workspace-list__row"><?= $this->Html->link('Continuar · ' . $row['firstName'] . ' ' . $row['lastName'], ['action' => 'addRoutine', $row['athleteId'], '?' => ['draft' => '1']]) ?></li><?php endforeach; ?>
</ul></details><?php endif; ?>
<section class="workspace-section"><h2>Mis atletas</h2>
<?php if ($athletes === []): ?>
    <p class="workspace-note">Aún no tienes atletas asignados. Administración asigna responsables desde su panel.</p>
<?php else: ?>
    <ul class="roster">
    <?php foreach ($athletes as $row): ?>
        <li class="roster__row"><div><strong><?= h($row['firstName'] . ' ' . $row['lastName']) ?></strong>
            <span><?= h($row['archetype'] ?? 'Sin arquetipo') ?><?= $row['isDemo'] ? ' · Demostración' : '' ?></span></div>
            <?= $this->Html->link('Ver ficha', ['action' => 'athlete', $row['id']], ['class' => 'workspace-link']) ?>
        </li>
    <?php endforeach; ?>
    </ul>
<?php endif; ?>
</section>
