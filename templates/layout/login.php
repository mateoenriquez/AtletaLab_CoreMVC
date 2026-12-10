<!doctype html>
<html lang="es">
<head>
    <?= $this->Html->charset() ?>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h($this->fetch('title') ?: 'Iniciar sesión') ?> · AtletaLab</title>
    <?= $this->Html->meta('icon', 'img/mark.svg', ['type' => 'image/svg+xml']) ?>
    <?= $this->Html->css('atletalab') ?>
</head>
<body class="auth-page">
<main class="auth-page__layout">
    <section class="auth-page__access">
        <div class="auth-page__brand">
            <?= $this->Html->image('mark.svg', ['alt' => '', 'width' => 42, 'height' => 42]) ?>
            <strong>Atleta<span>Lab</span></strong>
        </div>
        <div class="auth-page__content">
            <?= $this->Flash->render() ?>
            <?= $this->fetch('content') ?>
        </div>
    </section>
    <div class="auth-page__visual" aria-hidden="true">
        <?= $this->Html->image('login-strength.jpg', ['alt' => '', 'width' => 1400]) ?>
    </div>
</main>
</body>
</html>
