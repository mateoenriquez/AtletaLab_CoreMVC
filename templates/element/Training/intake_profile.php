<div class="workspace-section">
    <h2>Evaluación inicial</h2>
    <p><?= (int)$intake['experienceMonths'] ?> meses de experiencia · <?= (int)$intake['weeklySessions'] ?> sesiones recientes por semana.</p>
    <p>Arquetipo sugerido <?= h($intake['suggestedArchetype']) ?> · Objetivo <?= h($intake['objective']) ?>.</p>
    <?php if ($intake['reviewedAt']): ?>
        <p>Revisada el <?= h(\App\Service\TrainingCalendar::fromUtc($intake['reviewedAt'])->format('d/m/Y')) ?>
            <?php if ($intake['reviewerFirst']): ?> por <?= h($intake['reviewerFirst'] . ' ' . $intake['reviewerLast']) ?><?php endif; ?>.</p>
    <?php else: ?>
        <p>Pendiente de revisión por el entrenador responsable.</p>
    <?php endif; ?>
</div>
