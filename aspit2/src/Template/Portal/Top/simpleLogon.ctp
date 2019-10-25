<?php
use App\Common\Enum\Device;
use App\Common\Item\AspitSession;
use App\Common\Utility\AspitPath;
use App\Controller\Component\AspitAuthComponent;
$aspitSession = new AspitSession($this->request->session());
$AspBase = '/' . AspitPath::getBasePathOfAsp();

/* 各遷移先PATH */
if($data['device'] === '0'):
    $helpPath = $AspBase . '/food/common_t/help/bookmark/設定方法sp.pdf';
    $cssPath = '/..'.$AspBase.'/food/common_t/ss_common_smartphone.css';
else:
    $helpPath = $AspBase . '/food/common_t/help/bookmark/設定方法pc.pdf';
    $cssPath = '/..'.$AspBase.'/food/common_t/ss_common.css';
endif;
$portalPath = AspitPath::getPortalUrl($_COOKIE[AspitAuthComponent::COOKIE_LOGON_PAGE_TYPE]);
$tmfk70Path = $AspBase . '/food/tm/tmfk70/default.asp';
$imgTop = $AspBase. '/food/common_t/images/command/BackToTop.gif';
$imgClose = $AspBase. '/food/common_t/images/command/CloseWindow.gif';
$imgBack = $AspBase. '/food/common_t/images/command/BackToPreURL.gif';
?>
<!DOCTYPE html>
<html>
<?php
/*
 * <head>には以下の通り設定
 * ・文字コード指定：UTF-8
 * ・キャッシュ無効
 * ・電話番号検出無効
 * ・ブラウザタイトル設定
 */
?>
<head>
<?= $this->Html->charset() . PHP_EOL ?>
<?= $this->Html->meta(['http-equiv' => 'Content-Style-Type', 'content' => 'text/css; charset=utf-8']) . PHP_EOL ?>
<?= $this->Html->meta(['http-equiv' => 'Pragma', 'content' => 'no-cache']) . PHP_EOL ?>
<?= $this->Html->meta(['http-equiv' => 'Cache-Control', 'content' => 'no-cache']) . PHP_EOL ?>
<?= $this->Html->meta(['http-equiv' => 'Expires', 'content' => '0']) . PHP_EOL ?>
<?= $this->Html->meta('format-detection', 'telephone=no') . PHP_EOL ?>

<?= $this->Html->css($cssPath) . PHP_EOL ?>
<title>ASPIT<?= h($browserTitle) ?> - ショートカット</title>
<?= $this->Html->script('lib/jquery-2.1.0.min.js') . PHP_EOL; ?>
<?= $this->Html->script('Portal/top/simpleLogon.js'); ?>
</head>
<style type="text/css">
<!--
body,td {
    font-family: "ＭＳ Ｐゴシック";
}

<?php if($data['device'] === '0'): ?>
/************* スマホの場合 Start *****************/
#imgBackToMenu {
    width:  148px;
    height: 152px;
}
#imgClose {
    width:  158px;
    height: 152px;
}
#imgBackToPreUrl {
    width:  158px;
    height: 152px;
}
div.divCommand {
    height: 155px;
}
div.divTitle {
    height: auto;
}
#divMain {
    position: relative;
    width: 800px;
    height: 300px;
}
#divOverview {
    margin: 20px 30px;
    width: 750px;
    height: 100px;
    padding: 5px;
    font-size: 19pt;
}
#divBookmarkProcess {
    margin: 50px 100px;
    width: 550px;
    height: 380px;
    border: 5px solid red;
    vertical-align: middle;
    padding: 10px;
    font-size: 25pt;
    font-weight: bold;
}
div.divTitleBox3 {
    font-size: 25pt;
}
span.spanSubTitle {
    font-size: 20pt;
}
/********* スマホの場合 End *************/
<?php else: ?>
/********* スマホ以外の場合 Start *************/
#divMain {
    position: relative;
    width: 800px;
    height: 300px;
}
#divOverview {
    margin: 20px 30px;
    width: 750px;
    height: auto;
    padding: 5px;
    font-size: 13pt;
}
#divBookmarkProcess {
    margin: 40px 100px;
    width: 550px;
    height: auto;
    border: 5px solid red;
    vertical-align: middle;
    padding: 10px;
    font-size: 15pt;
    font-weight: bold;
}
/********* スマホ以外の場合 End *************/
<?php endif; ?>

div.divImageBox {
    border-bottom-color: blue;
}
div.divTitleBox1 {
    border-left-color: blue;
}
div.divTitleBox2 {
    border-left-color: #9999FF;
}
-->
</style>
<body>
<div class="divHeader">
    <table width="800px">
    <tr height="80px">
        <td>
            <div class="divCommand" style="z-index:11;">
                <div class="divImageBox">
                    <?php if($data['hidStartMode'] == '0'): ?>
                    <img src="<?= h($imgTop) ?>" id="imgBackToMenu" alt="TOP" title="TOP" class="img_right img_button" />
                    <?php endif; ?>
                    <?php if($data['hidStartMode'] == '2'): ?>
                    <img src="<?= h($imgClose) ?>" id="imgClose" alt="閉じる" title="閉じる" class="img_right img_button"
                            onclick="if(confirm('ポータルを終了します。よろしいですか？')) {window.close();}" />
                    <?php endif; ?>
                    <img src="<?= h($imgBack) ?>" id="imgBackToPreUrl" alt="戻る" title="戻る" class="img_right img_button" />
                </div>
            </div>
        </td>
    </tr>
    <tr>
        <td>
            <div class="divTitle">
                <div class="divTitleBox1">
                    <div class="divTitleBox2">
                        <div class="divTitleBox3">ASPIT<?= h($browserTitle) ?> - ショートカット<br /><span class="spanSubTitle">ASPITログオン後に表示される<?= h($browserTitle) ?>画面へのショートカットを作成できます</span></div>
                    </div>
                </div>
            </div>
        </td>
    </tr>
    </table>
</div>
<div id="divMain">
    <div id="divOverview">
        この画面から<?= h($browserTitle) ?>画面へのショートカットを作成すると<br>
        企業コード・会員様コードの入力が不要になり、パスワード入力のみでログオンできるようになります。
    </div>
    <div id="divBookmarkProcess">
        <?= h($browserTitle) ?>画面への簡単ログオン設定を行う場合は、<br>
        この画面のショートカットを作成してください。<br>
        <br>
        ショートカットの作成方法はこちら→<a href="<?= h($helpPath) ?>" target="help">＜設定方法＞</a>
    </div>
</div>
<form id="formPortalTop" action="<?= h($portalPath) ?>"
    method="GET" target="_parent" accept-charset="utf-8">
</form>
<form id="formBackToMenu" action="<?= h($tmfk70Path) ?>"
    method="GET" target="_parent" accept-charset="utf-8">
</form>
<?=$this->Form->hidden("hidSessionCheck_SystemDate" , ["value" => $data['cfSetDatetime']]);?>
<?=$this->Form->hidden("hidSessionCheck_ComType"    , ["value" => $aspitSession->logonUserType()]);?>
<?=$this->Form->hidden("hidSessionCheck_ComCD"      , ["value" => $aspitSession->logonComCode()]);?>
<?=$this->Form->hidden("hidSessionCheck_ComName"    , ["value" => $aspitSession->logonComName()]);?>
<?=$this->Form->hidden("hidSessionCheck_BrcCD"      , ["value" => $aspitSession->logonBrcCode()]);?>
<?=$this->Form->hidden("hidSessionCheck_BrcName"    , ["value" => $aspitSession->logonBrcName()]);?>
<?=$this->Form->hidden("hidSessionCheck_LogonID"    , ["value" => $aspitSession->logonUserId()]);?>
<?=$this->Form->hidden("hidSessionCheck_wkComType"  , ["value" => $aspitSession->workUserType()]);?>
<?=$this->Form->hidden("hidSessionCheck_wkComCD"    , ["value" => $aspitSession->workComCode()]);?>
<?=$this->Form->hidden("hidSessionCheck_wkComName"  , ["value" => $aspitSession->workComName()]);?>
<?=$this->Form->hidden("hidSessionCheck_wkBrcCD"    , ["value" => $aspitSession->workBrcCode()]);?>
<?=$this->Form->hidden("hidSessionCheck_wkBrcName"  , ["value" => $aspitSession->workBrcName()]);?>
<?=$this->Form->hidden("hidStartMode"               , ["value" => $data['hidStartMode']]);?>
</body>
</html>
