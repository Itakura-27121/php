<head>
<meta charset="utf-8">
<meta http-equiv="X-UA-Compatible" content="IE=edge">
<meta name="viewport" content="width=992" />


 <?= $this->Html->meta(['link' => '/img/icon/Favicon_apple.png', 'rel' => 'apple-touch-icon', 'type' => 'image/png']) . PHP_EOL; ?>
 <?= $this->Html->meta('favicon.ico', '/img/icon/Favicon_default.ico', ['type' => 'icon']) . PHP_EOL; ?>

</head>

<body>
<form name="frmToFood" method="post" target="TimeRecorder" action="<?= $this->request->getData('strPath') ?>">
    <input type="hidden" name="hidStartMode" value="2">
    <?= $this->Form->hidden('_csrfToken', [
            'value' => $this->request->getParam('_csrfToken')
        ]) ?>
</form>

<script>
	frmToFood.submit();
</script>

</body>