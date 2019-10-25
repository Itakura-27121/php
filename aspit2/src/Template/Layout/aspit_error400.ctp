<?php /** @var \App\View\AppView $this */ ?>
<!DOCTYPE html>
<html>
<head>
    <?php /*◆文字コード指定◆*/ ?>
    <?= $this->Html->charset() ?>
    <?= $this->Html->meta(['http-equiv' => 'Content-Style-Type', 'content' => 'text/css; charset=utf-8']) ?>

    <?php /*◆キャッシュ無効要求◆*/ ?>
    <?= $this->Html->meta(['http-equiv' => 'Pragma', 'content' => 'no-cache']) ?>
    <?= $this->Html->meta(['http-equiv' => 'Cache-Control', 'content' => 'no-cache']) ?>
    <?= $this->Html->meta(['http-equiv' => 'Expires', 'content' => '0']) ?>

    <title><?= $this->fetch('summary') ?></title>
    <style type="text/css">
        <!--
        body{margin:0;font-size:.7em;font-family:Verdana, Arial, Helvetica, sans-serif;background:#EEEEEE;}
        fieldset{padding:0 15px 10px 15px;}
        h1{font-size:2.4em;margin:0;color:#FFF;}
        h2{font-size:1.7em;margin:0;color:#CC0000;}
        h3{font-size:1.2em;margin:10px 0 0 0;color:#000000;}
        #header{width:96%;margin:0 0 0 0;padding:6px 2% 6px 2%;font-family:"trebuchet MS", Verdana, sans-serif;color:#FFF;
            background-color:#555555;}
        #content{margin:0 0 0 2%;position:relative;}
        .content-container{background:#FFF;width:96%;margin-top:8px;padding:10px;position:relative;}
        -->
    </style>
</head>
<body>
<div id="header"><h1>サーバー エラー</h1></div>
<div id="content">
    <div class="content-container">
        <fieldset>
            <h2><?= $this->fetch('summary') ?></h2>
            <h3><?= $this->fetch('detail') ?></h3>
        </fieldset>
    </div>
</div>
</body>
</html>
