<?php
//インポート
use App\Common\Utility\AspitPath;
use App\View\AppView;

/**
 * ・Viewクラス
 * @var AppView $this
 */
$pdfPath = '/' . AspitPath::getBasePathOfAsp() . '/portal/pdf/ASPITご利用環境について.pdf';
?>
<!DOCTYPE html>
<html>
<head>
    <?= $this->Html->charset() . PHP_EOL ?>
    <?= $this->Html->meta(['http-equiv' => 'Content-Style-Type', 'content' => 'text/css; charset=utf-8']) . PHP_EOL ?>
    <?= $this->Html->meta(['http-equiv' => 'Pragma', 'content' => 'no-cache']) . PHP_EOL ?>
    <?= $this->Html->meta(['http-equiv' => 'Cache-Control', 'content' => 'no-cache']) . PHP_EOL ?>
    <?= $this->Html->meta(['http-equiv' => 'Expires', 'content' => '0']) . PHP_EOL ?>
    <?= $this->Html->meta(['link' => '/img/icon/Favicon_apple.png', 'rel' => 'apple-touch-icon', 'type' => 'image/png']) . PHP_EOL; ?>
    <?= $this->Html->meta('favicon.ico', '/img/icon/Favicon_default.ico', ['type' => 'icon']) . PHP_EOL; ?>
    <title>ポータルログオン画面</title>
    <?= $this->Html->css('Maintenance.css?Rev=18.4.10') . PHP_EOL ?>
</head>
<body>
    <?= $this->Html->image('Logon/TitleLogo_maintenance.gif'); ?>
    <div id="divMessage1" class="font-bold">
        先日よりご案内させて頂いておりましたが
        <br>
        現在、定期メンテナンスを実施中につき、
    </div>
    <div id="divMessage2" class="font-bold color-red">
        午前３時から８時まで
        <br>
        ＡＳＰＩＴシステムをご利用頂けません。
    </div>
    <div id="divMessage3" class="font-bold">
        ご迷惑をお掛けし誠に申し訳ありませんが、
        <br>
        メンテナンス完了予定の８時以降に再度アクセス頂けます様、
        <br>
        よろしくお願い致します。
    </div>
    <div id="divBackButton">
        <?= $this->Html->image('Logon/Back_default.gif', ['id' => 'imgBack', 'alt' => 'クリックするとASPITホームページに移動します。', 'title' => 'クリックするとASPITホームページに移動します。']); ?>
        <?= $this->Html->image('Logon/Back_default.gif', ['id' => 'imgBack_default', 'class' => 'display-none']); ?>
        <?= $this->Html->image('Logon/Back_hover.gif', ['id' => 'imgBack_hover', 'class' => 'display-none']); ?>
    </div>
<?= $this->Form->create(null, ['name' => 'backForm', 'type' => 'post', 'url' => ['controller' => 'maintenance', 'action' => 'backToAspitHome']]); ?>
<?= $this->Form->end(); ?>

<?php /*▼▼▼ JavaScript ▼▼▼*/ ?>
<?php /*◆ライブラリJS◆*/ ?>
<?= $this->Html->script('lib/jquery-2.1.0.min.js'); ?>
<?php /*◆画面固有JS◆*/ ?>
<script>
    /*global backForm: false */
    $(function () {
        $(document).on("click", "#imgBack", function () {
            backForm.submit();
        });
        var srcOfBack_default = $("#imgBack_default").attr("src");
        var srcOfBack_hover = $("#imgBack_hover").attr("src");
        $("#imgBack").hover(function () {
            $(this).attr("src", srcOfBack_hover);
        }, function () {
            $(this).attr("src", srcOfBack_default);
        });
    });
</script>
</body>
</html>
