<?php
//インポート
use App\View\AspitFoodView;

/**
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・BaseAspitFoodControllerで設定したView変数
 * @var string        $urlOfBackToMenu
 * ・コントローラーで設定したView変数
 * @var string        $kigyoCode
 * @var string        $shiiresakiCode
 */
?>
<?php $this->start('commandListLeft'); /*▼▼▼ コマンドリスト（左側）の開始 ▼▼▼*/ ?>
<?php $this->end(); /*▲▲▲ コマンドリスト（左側）の終了 ▲▲▲*/ ?>

<?php $this->start('commandListRight'); /*▼▼▼ コマンドリスト（右側）の開始 ▼▼▼*/ ?>
<?php if ($urlOfBackToMenu): ?>
    <li id="commandBackToMenu" class="text-button command-button">メニュー<br>に戻る</li>
<?php else: ?>
    <li id="commandBackToTop" class="text-button command-button">ＴＯＰ<br>に戻る</li>
<?php endif; ?>
<?php $this->end(); /*▲▲▲ コマンドリスト（右側）の終了 ▲▲▲*/ ?>

<?php $this->start('titleContents'); /*▼▼▼ タイトルコンテンツの開始 ▼▼▼*/ ?>
<!--タイトルコンテンツ-->
<div class="flexbox-space-between">
    <div>
        <div class="title-main">食材ファイルアップロード部品のテスト</div>
    </div>
    <div class="flexbox-flex-end">
        <div>
        </div>
    </div>
</div>
<?php $this->end(); /*▲▲▲ タイトルコンテンツの終了 ▲▲▲*/ ?>

<?php $this->start('criteriaContents'); /*▼▼▼ 抽出条件コンテンツの開始 ▼▼▼*/ ?>
<?= $this->AspitFood->formCreate(NULL, ['id' => 'searchForm', 'type' => 'post']); ?>

<div class="criteria-none-tab-area">
</div>
<div class="criteria-none-tab">
    <div class="criteria-group-header">
        パラメータ
    </div>
    <div class="criteria-group-content">
        <table id="criteriaTable" class="criteria-table">
            <tr>
                <td class="criteria-cell-label">
                    isReadOnly
                </td>
                <td>
                    <?= $this->AspitFood->radio('isReadOnly', ['通常（更新可能）', '表示のみ'], ['value' => 0]); ?>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    file1_IdSelector
                </td>
                <td>
                    file1_Id
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    file2_IdSelector
                </td>
                <td>
                    file2_Id
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    file3_IdSelector
                </td>
                <td>
                    file3_Id
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    file1_NameSelector
                </td>
                <td>
                    file1_Name
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    file2_NameSelector
                </td>
                <td>
                    file2_Name
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    file3_NameSelector
                </td>
                <td>
                    file3_Name
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    kigyoCode
                </td>
                <td>
                    <?= $this->AspitFood->text('kigyoCode', 8, ['class' => 'numeric-8', 'value' => $kigyoCode]); ?>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    shiiresakiCode
                </td>
                <td>
                    <?= $this->AspitFood->text('shiiresakiCode', 8, ['class' => 'numeric-8', 'value' => $shiiresakiCode]); ?>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    shiiresakiShokuzaiCode
                </td>
                <td>
                    <?= $this->AspitFood->text('shiiresakiShokuzaiCode', 13, ['class' => 'alphabet numeric-13']); ?>
                </td>
            </tr>
        </table>
        <table class="criteria-table">
            <tr>
                <td class="criteria-cell-label">
                    file1_Id
                </td>
                <td>
                    <?= $this->AspitFood->text('file1_Id', 32, ['class' => 'alphabet']); ?>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    file2_Id
                </td>
                <td>
                    <?= $this->AspitFood->text('file2_Id', 32, ['class' => 'alphabet']); ?>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    file3_Id
                </td>
                <td>
                    <?= $this->AspitFood->text('file3_Id', 32, ['class' => 'alphabet']); ?>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    file1_Name
                </td>
                <td>
                    <span id="file1_Name"></span>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    file2_Name
                </td>
                <td>
                    <span id="file2_Name"></span>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    file3_Name
                </td>
                <td>
                    <span id="file3_Name"></span>
                </td>
            </tr>
        </table>
    </div>
</div>


<?= $this->AspitFood->formEnd(); ?>
<?php $this->end(); /*▲▲▲ 抽出条件コンテンツの終了 ▲▲▲*/ ?>

<?php $this->start('requestAdditionContents'); /*▼▼▼ 要求部追加コンテンツの開始 ▼▼▼*/ ?>
<div id="requestAdditionFlexContainer" class="flexbox-space-between">
    <div id="requestAdditionFlexLeft"></div>
    <div id="actionShowShokuzaiFileUploadLayer" class="request-action-button text-button">
        レイヤ表示
    </div>
    <div id="requestAdditionFlexRight"></div>
</div>
<?php $this->end(); /*▲▲▲ 要求部追加コンテンツの終了 ▲▲▲*/ ?>

<?php $this->start('descriptions'); /*▼▼▼ 項目説明レイヤの開始 ▼▼▼*/ ?>
<?php $this->end(); /*▲▲▲ 項目説明レイヤの終了 ▲▲▲*/ ?>

<?php /*▼▼▼ 以降はメインコンテンツ部分 ▼▼▼*/ ?>

<div id="resultContainer">
</div>

<?php //TODO 以下の２行が食材ファイルアップロードレイヤを使用する画面のindex.ctpに必要 ?>
<?php $this->addModuleJsList('Master', 'ShokuzaiFileUpload'); ?>
<?php $this->addModuleJsUrl('URL_SHOKUZAI_FILE_UPLOAD_LOAD_LAYER', 'Master', 'ShokuzaiFileUpload', 'loadLayer'); ?>
<?php //TODO 必要行ココマデ ?>
