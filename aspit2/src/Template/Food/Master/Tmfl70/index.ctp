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
 * ・コントローラーで設定したView変数
 * @var mixed[]       $searchFormData
 * @var string        $shiiresakiName 企業仕入先略称
 * @version Rev 18.12.14 No.18_041  食材マスタ関連機能改修 新規作成 by 松尾み
 */
?>

<?php $this->start('commandListRight'); /*▼▼▼ コマンドリスト（右側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（右側）-->
<li id="commandUpdate" class="text-button command-button command-important display-none">更新</li>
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
<?= $this->AspitFood->formCreate(NULL, ['id' => 'searchForm', 'type' => 'post']); ?>

<div class="criteria-none-tab">
    <table id="criteriaTable" class="criteria-table">
        <tr>
            <td class="criteria-cell-label">
                <label>設定対象仕入先</label>
            </td>
            <td class="cell-criteria-field">
                <label>[<?= h($searchFormData['hidShiiresakiCode']) ?>]&nbsp;：&nbsp;<?= h($shiiresakiName) ?></label>
                <?= $this->AspitFood->hidden('hidShiiresakiCode', ['val' => $searchFormData['hidShiiresakiCode']]); ?>
            </td>
        </tr>
    </table>
</div>
<div id="search_shoninRoute" class="criteria-none-tab">
    <div id="search_shoninRoute_header" class="criteria-group-header flexbox-space-between">
        <label>食材承認ルート検索</label>
        <span id="toggleIcons" class="image-button"><?= $this->AspitFood->toggleIcons('shoninRoute_search'); ?></span>
    </div>
    <div class="search-group-content">
        <table id="criteriaTable" class="criteria-table search-shoninRoute-table">
            <tr>
                <td class="criteria-cell-label">
                    <label>食材承認ルートコード</label>
                </td>
                <td class="cell-criteria-field">
                    <?= $this->AspitFood->text('shoninRouteCodeFrom', 4, ['class' => 'numeric-8', 'value' => ""]); ?>
                    ～
                    <?= $this->AspitFood->text('shoninRouteCodeTo', 4, ['class' => 'numeric-8', 'value' => ""]); ?>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    <label>食材承認ルート名</label>
                </td>
                <td class="cell-criteria-field">
                    ＊
                    <?= $this->AspitFood->text('shoninRouteName', 40, ['value' => ""]); ?>
                    ＊
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    <label>関連付け状況</label>
                </td>
                <td>
                    <div class="flexbox-flex-start">
                        <?= $this->AspitFood->radio('shoninRouteRelationMethod', ExistsFilter::getList109(), ['val' => ExistsFilter::ALL]); ?>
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
<?= $this->AspitFood->formEnd(); ?>
<div id="resultContainer">
</div>
<?php $this->end(); /*▲▲▲ 抽出条件コンテンツの終了 ▲▲▲*/ ?>

<?php /*▼▼▼ 以降はメインコンテンツ部分 ▼▼▼*/ ?>
<div id="messageContainer" class="display-none">
    <div class="flexbox-center">
        <span id="messageText" class="notice-message"></span>
    </div>
</div>

