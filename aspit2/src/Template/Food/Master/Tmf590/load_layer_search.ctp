<?php
//インポート
use App\View\AspitFoodView;

/**
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var mixed[]       $requestData
 * @var string        $mode
 * @var string        $limit
 * @var string        $displayOrder
 * @version  Rev 18.8.3   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 *           Rev 22.6.27  V2A9-400 勤怠基本マスタにて内部エラーが発生する不具合 by 大隈
 */
$this->loadHelper('AspitFood');

$formUrl = $this->Url->build(['controller' => 'searchlayer', 'action' => 'loadLayerMeisai', 'prefix' => 'food/api', '_base' => false]);
?>
<div class="layer-search">
    <div class="flexbox-flex-end">
        <div>
            <div id="actionCloseLayer_loadLayerSearchTenpoKintaiMaster"
                 class="layer-closer-1 layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <div class="layer-title-container flexbox-flex-start">
        <div class="title-main">
            <?php switch ($mode) {
                case '1': ?>
                    日付切替設定
                    <?php break;
                case '2': ?>
                    勤怠データ修正
                    <?php break;
                case '3': ?>
                    単価時間帯名称
                    <?php break;
                case '4': ?>
                    カウント設定
                    <?php break;
                case '5': ?>
                    人件費表示
                    <?php break;
                case '6': ?>
                    交通費上限
                    <?php break;
                case '7': ?>
                    休憩打刻支援設定
                    <?php break;
                case '8': ?>
                    シフト時間
                    <?php break;
                case '9': ?>
                    シフト申請設定
                    <?php break;
            }
            ?>
        </div>
    </div>
    <div id="searchTenpoKintaiMaster_messageContainer" class="display-none">
        <div class="flexbox-center">
            <span id="searchTenpoKintaiMaster_messageText" class="notice-message"></span>
        </div>
    </div>
    <?= $this->Form->create(NULL, ['id' => 'searchTenpoKintaiMaster_criteriaForm', 'type' => 'post', 'url' => $formUrl]); ?>
    <table id="searchTenpoKintaiMaster_criteriaTable" class="search-layer-criteria-table">
        <tr>
            <td class="criteria-cell-label">
                <label>表示件数</label>
            </td>
            <td>
                <?= $this->AspitFood->numberselect('pageLimit', [5, 10, 15, 20, 25], ['val' => $limit]); ?>
                件
            </td>
            <td class="criteria-cell-label">
                <label>表示順</label>
            </td>
            <td>
                <?= $this->AspitFood->radio('displayOrder', ['1' => '業態コード', '2' => '地区コード', '3' => '店舗コード'], ['val' => $displayOrder]); ?>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                <label>店舗コード</label>
            </td>
            <td colspan="3">
                <input type="text" name="codeFrom" title="コード(開始)" maxlength="4" class="numeric-4"
                       value=""/>
                ～
                <input type="text" name="codeTo" title="コード(終了)" maxlength="4" class="numeric-4" disabled
                       value=""/>
                <?= $this->AspitFood->radio('tenpoCodeMethod', ['1' => '値指定', '2' => '範囲指定'], ['val' => '1']); ?>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                <label>店舗名</label>
            </td>
            <td colspan="3">
                <?= $this->AspitFood->text('tenpoName', 30, ['class' => 'search-layer-criteria-name']); ?>
                <?= $this->AspitFood->radio('tenpoNameMethod', ['1' => '部分一致', '2' => '完全一致', '3' => '前方一致', '4' => '後方一致'], ['val' => '1']); ?>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                <label>設定</label>
            </td>
            <td colspan="3">
                <?= $this->AspitFood->radio('settingMethod', ['1' => '設定済', '2' => '未設定', '3' => '全て'], ['val' => '3']); ?>
            </td>
        </tr>
    </table>
    <div class="flexbox-space-between">
        <div id="searchTenpoKintaiMaster_actionClearCriteria" class="clear-layer-criteria-button text-button">
            クリア
        </div>
        <div id="searchTenpoKintaiMaster_actionSearch" class="request-layer-action-button text-button">
            検索
        </div>
    </div>
    <input type="hidden" id="hidTenpoSettingMode" value="<?= h($mode) ?>"/>
    <?= $this->Form->end(); ?>

    <?php /*▼▼▼ 明細ブロック ▼▼▼*/ ?>
    <div id="searchTenpoKintaiMaster_meisaiContainer">
    </div>
    <div id="resultCodeContainer" class="display-none">
        <div class="flexbox-center">
            <span id="result" class="notice-message"></span>
        </div>
    </div>
</div>
