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
 * @var string        $module
 * @var string        $fcmode
 * @var string        $tenpoKubun
 * @var string        $baseDate
 * @var bool          $isAspit
 * @var bool          $isTenpo
 * ・コントローラーで設定したView変数
 * @var array         $mnt_UriageUL_dataKind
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
    <li id="commandInsert" class="text-button command-button command-important display-none">登録</li>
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
    <div id="resultContainerHeader">
        <?php /* フォーマット登録完了などの赤文字メッセージエリア */ ?>
        <div id="messageContainer" class="display-none">
            <div class="flexbox-center">
                <span id="messageText" class="notice-message"></span>
            </div>
        </div>
        <div id="dataKindSelectArea">
            <?php /* ﾃﾞｰﾀ種別セレクトボックス */ ?>
            <table id="dataKindSelectAreaTable" class="criteria-table">
                <tr>
                    <td class="criteria-cell-label">
                        データ種別
                    </td>
                    <td class="cell-criteria-field">
                        <?= $this->AspitFood->select('dataKindSelect', array_column($mnt_UriageUL_dataKind,"ﾃﾞｰﾀ種別名","ﾃﾞｰﾀ種別")) ?>
                        <?php /* セレクトボックス値リストに対応する「省略時説明表示区分」をhiddenにて保持 */ ?>
                        <?php foreach ($mnt_UriageUL_dataKind as $item) :?>
                            <?= $this->AspitFood->hidden('descriptionDisplayFlg_'.$item["ﾃﾞｰﾀ種別"], ['value' => $item["省略時説明表示区分"]]) ?>
                        <?php endforeach;?>
                        <?php /* 並び替えボタン押下時のID保持hidden */ ?>
                        <?= $this->AspitFood->hidden('sortButtonId', ['value' => '']) ?>
                    </td>
                </tr>
            </table>
        </div>
    </div>
<?php /* ▼▼▼ load_view02ロードエリア(Ajax) ▼▼▼ */ ?>
    <div id="resultContainer">
    </div>
<?php /* ▲▲▲ load_view02ロードエリア(Ajax) ▲▲▲ */ ?>

<?php /* ▼▼▼ ダウンロード用フォーム ▼▼▼ */ ?>
<?= $this->Form->create(NULL, ['id' => 'downloadFileForm', 'type' => 'post', 'url' => Router::url(['controller' => 'Tafc20', 'action' => 'downloadFile', '_base' => false])]); ?>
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