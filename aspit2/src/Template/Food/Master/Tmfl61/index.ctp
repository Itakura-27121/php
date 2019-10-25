<?php
//インポート
use App\Common\Enum\Food\ExistsFilter;
use App\View\AspitFoodView;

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
 * @var array         $formData
 * ・コントローラーで設定したView変数
 * @var mixed[]       $searchFormData
 * @version Rev 18.10.18 No.18_041  食材マスタ関連機能改修 新規作成 by 松尾み
 */
?>

<?php $this->start('commandListRight'); /*▼▼▼ コマンドリスト（右側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（右側）-->
<?php if ($formData['initialShoninRouteCode'] && !$formData['hiddenFoodSettingNumber']): ?>
    <li id="commandDelete" class="text-button command-button command-important">削除</li>
<?php endif; ?>
<li id="commandUpdate" class="text-button command-button command-important">更新</li>
<li id="commandWindowClose" class="text-button command-button">閉じる</li>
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

<?php $this->start('criteriaContents'); /*▼▼▼ 抽出条件コンテンツの開始 ▼▼▼*/ ?>
<!--抽出条件コンテンツ-->
<?= $this->AspitFood->formCreate(NULL, ['id' => 'searchForm', 'type' => 'post', 'url' => ['action' => 'index']]); ?>

<div class="criteria-none-tab">
    <table id="criteriaTable" class="criteria-table">
        <tr>
            <td class="criteria-cell-label flexbox-space-between item-name">
                <label>食材承認ルートコード</label>
                <?php if (!$formData['initialShoninRouteCode']): ?>
                    <span class="required-icon"><?= $this->AspitFood->requiredIcon(['white' => true]); ?></span>
                <?php endif; ?>
            </td>
            <td>
                <?php if ($formData['initialShoninRouteCode']): ?>
                    <label><?= h($formData['initialShoninRouteCode']) ?></label>
                    <?= $this->AspitFood->hidden('inputShoninRouteCode', ['val' => h($formData['initialShoninRouteCode'])]); ?>
                <?php else: ?>
                    <?= $this->AspitFood->text('inputShoninRouteCode', 4, ['class' => 'numeric-8']); ?>
                    <span>&nbsp;&nbsp;(半角数字4文字以内)</span>
                <?php endif; ?>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label flexbox-space-between item-name">
                <label>食材承認ルート名</label>
                <span class="required-icon"><?= $this->AspitFood->requiredIcon(['white' => true]); ?></span>
            </td>
            <td class="cell-criteria-field">
                <?php if ($formData['initialShoninRouteCode']): ?>
                    <?= $this->AspitFood->text('shoninRouteName', 40, ['val' => $formData['hiddenShoninRouteName']]); ?>
                <?php else: ?>
                    <?= $this->AspitFood->text('shoninRouteName', 40); ?>
                <?php endif; ?>
                <span>&nbsp;&nbsp;(全角20文字または半角40文字以内)</span>
            </td>
        </tr>
    </table>
</div>

<div id="search_shonintanto" class="criteria-none-tab">
    <div id="search_shonintanto_header" class="criteria-group-header flexbox-space-between">
        <label>関連付け食材承認担当情報検索</label>
        <span id="toggleIcons" class="image-button"><?= $this->AspitFood->toggleIcons('shonintanto_search'); ?></span>
    </div>
    <div class="search-group-content">
        <table id="criteriaTable" class="criteria-table search-shonintanto-table">
            <tr>
                <td class="criteria-cell-label">
                    <label>食材承認担当コード</label>
                </td>
                <td class="cell-criteria-field">
                    <?= $this->AspitFood->text('shonintantoCodeFrom', 4, ['class' => 'numeric-8', 'value' => $formData['shonintantoCodeFrom']]); ?>
                    ～
                    <?= $this->AspitFood->text('shonintantoCodeTo', 4, ['class' => 'numeric-8', 'value' => $formData['shonintantoCodeTo']]); ?>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    <label>食材承認担当名</label>
                </td>
                <td class="cell-criteria-field">
                    ＊
                    <?= $this->AspitFood->text('shonintantoName', 40, ['value' => $formData['shonintantoName']]); ?>
                    ＊
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    <label>関連付け状況</label>
                </td>
                <td>
                    <div class="flexbox-flex-start">
                        <?= $this->AspitFood->radio('shoninRouteRelationMethod', ExistsFilter::getList109(), ['val' => $formData['shoninRouteRelationMethod']]); ?>
                    </div>
                </td>
            </tr>
        </table>
        <div id="requestAdditionFlexContainer" class="flexbox-space-between">
            <div id="actionClear" class="clear-layer-criteria-button text-button">
                クリア
            </div>
            <div id="actionSearch" class="request-layer-action-button text-button">
                検索
            </div>
        </div>
    </div>
</div>

<?= $this->AspitFood->hidden('initialShoninRouteCode', ['val' => $formData['initialShoninRouteCode']]); ?>
<?= $this->AspitFood->hidden('FoodSettingNumber', ['val' => $formData['hiddenFoodSettingNumber']]); ?>
<?= $this->AspitFood->formEnd(); ?>
<div id="resultContainer"></div>
<?php $this->end(); /*▲▲▲ 抽出条件コンテンツの終了 ▲▲▲*/ ?>

<?php /*▼▼▼ 以降はメインコンテンツ部分 ▼▼▼*/ ?>
<div id="messageContainer" class="display-none">
    <div class="flexbox-center">
        <span id="messageText" class="notice-message"></span>
    </div>
</div>

