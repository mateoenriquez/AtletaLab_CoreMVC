<?php if ($exercise['image']): ?>
    <?= $this->Html->image($exercise['image'], [
        'alt' => ($decorative ?? false) ? '' : 'Movimiento de referencia para ' . $exercise['name'],
        'class' => $imageClass ?? 'exercise-preview', 'loading' => $lazy ?? 'lazy',
    ]) ?>
<?php endif; ?>
