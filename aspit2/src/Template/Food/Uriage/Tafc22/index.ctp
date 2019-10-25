<?php
//インポート
use App\Common\Utility\AspitPath;
use App\View\AspitFoodView;
use Cake\Routing\Router;

/**
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・BaseAspitFoodControllerで設定したView変数
 * @var string        $urlOfBackToMenu
 * @var string        $mainTitle
 * @var string        $subTitle
 * ・コントローラーで設定したView変数
 * @var mixed[]       $uriageDataULHenkanKubunHyo
 * @var string        $urlCommandBack
 * @var string        $hidPopup
 */
?>

<?php $this->start('commandListLeft'); /*▼▼▼ コマンドリスト（左側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（左側）-->
<li id="commandUpload" class="text-button command-button display-none">ｱｯﾌﾟﾛｰﾄﾞ</li>
<li id="commandFormatSetting" class="text-button command-button display-none">ﾌｫｰﾏｯﾄ<br>設定</li>
<li id="commandConvertTableSetting" class="text-button command-button display-none">変換表設定</li>
<?php $this->end(); /*▲▲▲ コマンドリスト（左側）の終了 ▲▲▲*/ ?>

<?php $this->start('commandListRight'); /*▼▼▼ コマンドリスト（右側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（右側）-->
<li id="commandUpdate" class="text-button command-button command-important display-none">更新</li>
<li id="commandDelete" class="text-button command-button command-important display-none">削除</li>
<li id="commandUploadHistory" class="text-button command-button display-none">ｱｯﾌﾟﾛｰﾄﾞ<br>履歴</li>
<?php if ($urlCommandBack !== ""): ?>
    <li id="commandBack" class="text-button command-button display-none">戻る</li>
<?php endif; ?>
<?php if ($hidPopup): ?>
    <li id="commandWindowClose" class="text-button command-button">閉じる</li>
<?php elseif ($urlOfBackToMenu): ?>
    <li id="commandBackToMenu" class="text-button command-button">メニュー<br>に戻る</li>
<?php else: ?>
    <li id="commandBackToTop" class="text-button command-button">ＴＯＰ<br>に戻る</li>
<?php endif; ?>
<?php $this->end(); /*▲▲▲ コマンドリスト（右側）の終了 ▲▲▲*/ ?>

<?php $this->start('titleContents'); /*▼▼▼ タイトルコンテンツの開始 ▼▼▼*/ ?>
<!--タイトルコンテンツ-->
<div class="flexbox-space-between">
    <div>
        <div class="title-main"><?= h($mainTitle); ?></div>
        <div class="title-sub"><?= lfToBr(h($subTitle)); ?></div>
    </div>
</div>
<?php $this->end(); /*▲▲▲ タイトルコンテンツの終了 ▲▲▲*/ ?>


<!--変換表コンテンツ-->
<?= $this->Form->create(NULL, ['id' => 'meisaiHenkanHyoForm', 'type' => 'post']); ?>
<div id="criteria-group-content">
    <div id="detailHeaderContainer">
        <table id="detailHeader" class="detail-table">
            <thead>
            <tr>
                <td class="col-henkan-kubun">変換区分</td>
                <td class="col-henkan-kubun-name">変換区分名</td>
                <td class="col-meisai-setting">明細設定</td>
                <td class="col-delete-checkbox">削除</td>
            </tr>
        </table>
    </div>
    <table id="henkanHyoMainTable" class="detail-table">
        <thead>
        <tr>
            <td class="col-henkan-kubun">変換区分</td>
            <td class="col-henkan-kubun-name">変換区分名</td>
            <td class="col-meisai-setting">明細設定</td>
            <td class="col-delete-checkbox">削除</td>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($uriageDataULHenkanKubunHyo as $key => $row): ?>
            <tr>
                <td>
                    <span><?= h($row['変換区分'] === '99999' ? '' : $row['変換区分']) ?></span>
                    <?= $this->AspitFood->hidden('henkanKubun_' . $key, ['val' => $row['変換区分'], 'id' => 'henkanKubun_' . $key]); ?>
                </td>
                <td>
                    <?php if ($row['変換区分'] === '99999'): ?>
                        <label><?= $row['変換区分名']; ?></label>
                        <?= $this->AspitFood->hidden('henkanKubunName_' . $key, ['val' => $row['変換区分名'], 'id' => 'henkanKubunName_' . $key]); ?>
                    <?php else: ?>
                        <?= $this->AspitFood->text('henkanKubunName_' . $key, 30, ['id' => 'henkanKubunName_' . $key, 'class' => 'text-width-KubunName', 'val' => $row['変換区分名']]); ?>
                    <?php endif; ?>
                </td>
                <td>
                    <span id="linkMeisaiSetting_<?= h($key) ?>" class="link-text link-meisai-setting">
                        <?= h($row['明細設定用文字列']) ?>
                    </span>
                    <?= $this->AspitFood->hidden('meisaiSetting', ['value' => $key, 'class' => 'row-number-set']); ?>
                </td>
                <td class="delete-checkbox">
                    <?php if ($row['変換区分'] !== '99999'): ?>
                        <?= $this->Form->checkbox('deleteCheckbox_' . $key, ["checked" => false]); ?>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        <?= $this->AspitFood->hidden('selectCount', ['val' => count($uriageDataULHenkanKubunHyo)]); ?>
        </tbody>
    </table>
</div>
<?= $this->AspitFood->hidden('addRowCount', ['val' => '0']); ?>
<?= $this->Form->end(); ?>

<?php /*行追加処理でclone()元になる空テーブル*/ ?>
<table id="henkanHyoSubTable" class="display-none">
    <tbody>
    <tr>
        <td>
            <?= $this->AspitFood->text('', 4, ['class' => 'alphabet henkan-sub-kubun']); ?>
        </td>
        <td>
            <?= $this->AspitFood->text('', 30, ['class' => 'henkan-sub-kubun-name']); ?>
        </td>
        <td>&nbsp;</td>
        <td>&nbsp;</td>
    </tr>
    </tbody>
</table>

<?php $this->end(); /*▲▲▲ 変換表コンテンツの終了 ▲▲▲*/ ?>


<div id="requestAdditionFlexContainer" class="flexbox-space-between">
    <div id="requestAdditionFlexLeft"></div>
    <div id="commandAddRow" class="request-action-button text-button">
        行追加
    </div>
    <div id="requestAdditionFlexRight"></div>
</div>


<?php $this->start('descriptions'); /*▼▼▼ 項目説明レイヤの開始 ▼▼▼*/ ?>
<?php $this->end(); /*▲▲▲ 項目説明レイヤの終了 ▲▲▲*/ ?>

<?php /*▼▼▼ 以降はメインコンテンツ部分 ▼▼▼*/ ?>
<div id="messageContainer" class="display-none">
    <div class="flexbox-center">
        <span id="messageText" class="notice-message"></span>
    </div>
</div>
<?php /*▲▲▲ メインコンテンツの終了 ▲▲▲*/ ?>

<?php /* ▼▼▼ ダウンロード用フォーム ▼▼▼ */ ?>
<?= $this->Form->create(NULL, ['id' => 'downloadFileForm', 'type' => 'post', 'url' => Router::url(['action' => 'downloadFile', '_base' => false])]); ?>
<?= $this->AspitFood->hidden("serverFileName", ["value" => ""]) ?>
<?= $this->AspitFood->hidden("downloadFileName", ["value" => ""]) ?>
<?= $this->Form->end(); ?>
<?php /* ▲▲▲ ダウンロード用フォーム ▲▲▲ */ ?>

<?php /* ▼▼▼ Taf260およびTafc2* 移動用フォーム ▼▼▼ */ ?>
<form id="goToTAF260Form" typeof="post" action="<?= h('/' . AspitPath::getBasePathOfAsp() . $urlCommandBack) ?>"></form>
<?= $this->Form->create(NULL, ['id' => 'goToTafc2XForm', 'type' => 'post']); ?>
<?= $this->AspitFood->hidden("hidCommandBackURL", ["value" => $urlCommandBack]) ?>
<?= $this->AspitFood->hidden("hidPopup", ["value" => $hidPopup]) ?>
<?= $this->Form->end(); ?>
<?php /* ▲▲▲ Taf260およびTafc2* 移動用フォーム ▲▲▲ */ ?>

<?php /* ▼▼▼ 画面内共通JS・CSSロード ▼▼▼ */ ?>
<?= $this->Html->script($this->createJsPath('Food/Uriage/Tafc29.js', $this->get('revision'))) . PHP_EOL; ?>
<?= $this->Html->css($this->createCssPath('Food/Uriage/Tafc29.css', $this->get('revision'))) . PHP_EOL ?>
<?php /* ▲▲▲ 画面内共通JS・CSSロード ▲▲▲ */ ?>
