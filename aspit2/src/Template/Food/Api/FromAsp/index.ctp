<?php
//インポート
use App\View\AppView;

/**
 * ・Viewクラス
 * @var AppView $this
 * ・コントローラーで設定したView変数
 * @var array   $data
 */
?>
<html>
<head>
    <?= $this->Html->charset() . PHP_EOL ?>
    <?= $this->Html->meta(['http-equiv' => 'Pragma', 'content' => 'no-cache']) . PHP_EOL ?>
    <?= $this->Html->meta(['http-equiv' => 'Cache-Control', 'content' => 'no-cache']) . PHP_EOL ?>
    <?= $this->Html->meta(['http-equiv' => 'Expires', 'content' => '0']) . PHP_EOL ?>
    <title> </title>
    <style>
        #imageLoadingWait {
            z-index: 901;
            position: absolute;
            top: 50%;
            left: 50%;
            margin-top: -5px;
            margin-left: -5px;
        }
        #layerLoadingWaitBackground {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: black;
            opacity: 0.4;
            z-index: 900;
            display: block;
        }
    </style>
</head>
<body>
<?= $this->Form->create(NULL, ['id' => 'formTo', 'type' => 'post', 'url' => $this->Url->build(['controller' => $data['ActionTarget'], 'prefix' => $data['ActionPrefix'], '_base' => false])]); ?>
    <?php foreach ($data as $key => $val): ?>
        <input type="hidden" name="<?= $key; ?>" value="<?= $val; ?>">
    <?php endforeach; ?>
<?= $this->Form->end(); ?>
<?= $this->Html->image('icon/LoadingWait.gif', ['id' => 'imageLoadingWait']) . PHP_EOL; ?>
<div id="layerLoadingWaitBackground"></div>
<script>
    history.forward();
    window.onload = function() {
        document.getElementById("formTo").submit();
    }
</script>
</body>
</html>
