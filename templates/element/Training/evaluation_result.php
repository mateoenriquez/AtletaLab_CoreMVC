<?php
$result = $evaluation['result'];
$formats = static fn(float $value): string => number_format($value, 2, ',', '.');
$trends = ['increase' => 'Subir carga', 'fatigue' => 'Aumento en pausa', 'manual' => 'Revisar carga', 'stagnant' => 'Estancamiento',
    'effort' => 'Esfuerzo alto', 'maintain' => 'Mantener', 'insufficient' => 'Historial insuficiente'];
?>
<?php if (isset($result['load'])): ?>
<?= $this->element('Training/weekly_load', ['result' => $result]) ?>
<?php else: ?>
<dl class="evaluation-summary">
    <div><dt>Efectividad (PER)</dt><dd><?= $result['per'] === null ? 'Sin datos' : h($formats($result['per'])) . '%' ?></dd>
        <small><?= (int)$result['covered'] ?> de <?= (int)$result['expected'] ?> ejercicios evaluables</small></div>
    <div><dt>Ratio de fatiga</dt><dd><?= $result['ratio'] === null ? 'Sin plan' : h($formats($result['ratio'])) ?></dd><small><?= h($formats($result['fatigue'])) ?> puntos acumulados</small></div>
    <div><dt>Tonelaje de trabajo</dt><dd><?= h($formats($result['tonnage'])) ?> <small>kg</small></dd></div>
</dl>
<?php if ($result['alert']): ?><p class="workspace-note workspace-note--alert">Fatiga semanal en el umbral o por encima. Los aumentos quedan en pausa.</p><?php endif; ?>
<?php if ($result['deficient']): ?><p class="workspace-note">Efectividad por debajo del umbral. Revisa las plantillas recomendadas.</p><?php endif; ?>
<?php endif; ?>
<?php if ($result['items'] !== []): ?>
    <div class="workspace-table" tabindex="0" aria-label="Resultados por ejercicio">
        <table><thead><tr><th>Ejercicio</th><th>PER</th><th>Fatiga</th><th>Dictamen</th></tr></thead><tbody>
        <?php foreach ($result['items'] as $item): ?>
            <tr><th scope="row"><?= h($item['name']) ?></th><td><?= $item['per'] === null ? '—' : h($formats($item['per'])) . '%' ?></td>
                <td><?= h($formats($item['fatigue'])) ?></td><td><?= h($trends[$item['trend']]) ?>
                    <?php if ($item['trend'] === 'stagnant' && $item['diagnostic'] !== null): ?><small><?= h($formats($item['diagnostic'])) ?>% tras penalización</small><?php endif; ?>
                </td></tr>
        <?php endforeach; ?>
        </tbody></table>
    </div>
<?php endif; ?>
