<?php
$field = static fn(string $name): string => is_scalar($series[$name] ?? null) ? (string)$series[$name] : '';
$name = 'entries[' . $assignmentId . '][sets][' . $index . ']';
?>
<div class="session-form__set" data-set-row>
    <span class="session-form__set-number" aria-hidden="true" data-set-number><?= is_int($index) ? $index + 1 : '' ?></span>
    <label><span class="session-form__field-label">Peso (kg)</span><input name="<?= h($name) ?>[weight]" type="number" step="0.01" min="0" max="9999.99" inputmode="decimal" value="<?= h($field('weight')) ?>" placeholder="<?= h($plannedWeight) ?>"></label>
    <label><span class="session-form__field-label">Reps</span><input name="<?= h($name) ?>[reps]" type="number" min="0" max="200" inputmode="numeric" value="<?= h($field('reps')) ?>"></label>
    <label class="session-form__warmup"><input name="<?= h($name) ?>[warmup]" type="checkbox" value="1"<?= $field('warmup') === '1' ? ' checked' : '' ?>><span class="session-form__field-label">Calentamiento</span></label>
</div>
