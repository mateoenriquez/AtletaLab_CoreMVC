<?php $this->assign('title', $session['title']); ?>
<?php if (isset($sessionBack)): ?><div class="workspace-breadcrumb"><?= $this->Html->link($sessionBackLabel ?? 'Volver al historial', $sessionBack) ?></div><?php endif; ?>
<header class="workspace-heading"><div><h1><?= h($session['title']) ?></h1><p><?= h($recordedTime) ?> · Sesión <?= (int)$session['id'] ?></p></div>
<?php if (($area ?? '') === 'ATHLETE' && !$session['isVoid']): ?>
    <?= $this->Html->link('Corregir registro', ['action' => 'correct', $session['id']], ['class' => 'workspace-button']) ?>
<?php endif; ?></header>
<?php foreach ($revisions as $revision): ?>
    <section class="workspace-section">
        <h2>Versión <?= (int)$revision['versionNo'] ?><?= (int)$revision['id'] === (int)$session['revisionId'] ? ' · Vigente' : '' ?></h2>
        <p><?= h($revision['reason']) ?><?= $revision['isVoid'] ? ' · Registro anulado' : '' ?></p>
        <?= $this->element('Training/session_table', ['entries' => \App\Service\TrainingStore::decode($revision['entries']), 'items' => $session['snapshot']['items']]) ?>
    </section>
<?php endforeach; ?>
