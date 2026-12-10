<details class="workspace-note local-mail"<?= $mailSent ? ' open' : '' ?>>
    <summary>¿Dónde está mi código de prueba?</summary>
    <p>En esta instalación el mensaje se guarda en la carpeta privada <code>tmp/mailbox</code>. Después de solicitarlo, abre una terminal en la raíz de AtletaLab y ejecuta:</p>
    <code>php bin/cake.php account_inbox '<?= h(str_replace("'", "''", $mailAddress ?: 'CORREO')) ?>' <?= h($purpose) ?></code>
</details>
