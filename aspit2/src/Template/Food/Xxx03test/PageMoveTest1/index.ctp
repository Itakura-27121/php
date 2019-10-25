<?php
//インポート
use App\View\AspitFoodView;

/**
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・BaseAspitFoodControllerで設定したView変数
 * @var string        $urlOfBackToMenu
 * ・コントローラーで設定したView変数
 * @var mixed[]       $searchFormData
 */
?>
<?php $this->start('commandListLeft'); /*▼▼▼ コマンドリスト（左側）の開始 ▼▼▼*/ ?>
<?php if ($searchFormData['returnToTest2']): ?>
    <li id="commandReturnToTest2" class="text-button command-button">呼び出し元<br>に戻る</li>
<?php endif; ?>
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
        <div class="title-main">画面遷移のテスト（画面１）</div>
    </div>
    <div class="flexbox-flex-end">
        <div>
            <div id="actionToggleCriteria" class="toggle-criteria-button text-button">
                <span id="actionToggleCriteriaText">検索条件を閉じる</span>
                <span id="actionToggleCriteriaSymbol" class="toggle-symbol">▲</span>
            </div>
        </div>
    </div>
</div>
<?php $this->end(); /*▲▲▲ タイトルコンテンツの終了 ▲▲▲*/ ?>

<?php $this->start('criteriaContents'); /*▼▼▼ 抽出条件コンテンツの開始 ▼▼▼*/ ?>
<!--抽出条件コンテンツ-->
<?= $this->AspitFood->formCreate(NULL, ['id' => 'searchForm', 'type' => 'post']); ?>

<div class="criteria-none-tab-area">
</div>
<div class="criteria-none-tab">
    <div class="criteria-group-header">
        検索条件
    </div>
    <div class="criteria-group-content">
        <table id="criteriaTable" class="criteria-table">
            <tr>
                <td class="criteria-cell-label">
                    数値
                </td>
                <td>
                    <?= $this->AspitFood->numberselect('numberValue', [1, 2, 3, 5, 7, 11, 13], ['val' => $searchFormData['numberValue']]); ?>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    文字列
                </td>
                <td>
                    <?= $this->AspitFood->text('textValue', 8, ['val' => h($searchFormData['textValue']), 'class' => 'text-100per']); ?>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    ブール値
                </td>
                <td>
                    <label><?= $this->AspitFood->checkbox('boolValue', ['checked' => $searchFormData['boolValue']]); ?>
                        チェック</label>
                </td>
            </tr>
        </table>
    </div>
</div>
<?= $this->AspitFood->formEnd(); ?>

<?php $this->end(); /*▲▲▲ 抽出条件コンテンツの終了 ▲▲▲*/ ?>

<?php $this->start('requestAdditionContents'); /*▼▼▼ 要求部追加コンテンツの開始 ▼▼▼*/ ?>
<div id="requestAdditionFlexContainer" class="flexbox-center">
    <div id="actionSearch" class="request-action-button text-button">
        検索条件設定
    </div>
</div>
<?php $this->end(); /*▲▲▲ 要求部追加コンテンツの終了 ▲▲▲*/ ?>

<?php $this->start('descriptions'); /*▼▼▼ 項目説明レイヤの開始 ▼▼▼*/ ?>
<?php $this->end(); /*▲▲▲ 項目説明レイヤの終了 ▲▲▲*/ ?>

<?php /*▼▼▼ 以降はメインコンテンツ部分 ▼▼▼*/ ?>
<div id="messageContainer" class="display-none">
    <div class="flexbox-center">
        <span id="messageText" class="notice-message"></span>
    </div>
</div>
<div id="resultContainer">
</div>

<?php if ($searchFormData['returnToTest2']): ?>
    <?php /* TODO: 画面２への「戻る」遷移の為のフォーム。「isReturnToThis」と「criteriaJson」は必須。 */ ?>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'returnToTest2Form', 'type' => 'post', 'url' => '/food/xxx03test/pageMoveTest2']); ?>
    <?= $this->AspitFood->hidden('isReturnToThis', ['val' => '1']); ?>
    <?= $this->AspitFood->hidden('criteriaJson', ['val' => $searchFormData['criteriaJson']]); ?>
    <?= $this->AspitFood->formEnd(); ?>
<?php endif; ?>
