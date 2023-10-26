<?php
//インポート
use App\Common\Enum\Food\CodeMethod;
use App\Common\Enum\PageLimit;
use App\View\AspitFoodView;

/**
 * 「内部設定画面」の内部設定明細検索条件入力のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $searchConditionList
 * @var int           $pageLimit
 * @var int           $recodeNo
 * @version  Rev 23.10.2  V2A9-505 内部設定画面の作成（s-1230） 新規作成 by 森口
 */
?>

<div id="layerContainer_loadLayerSettingMeisai">
    <?php /*▼▼▼ タイトルコンテンツの開始 ▼▼▼*/ ?>
    <div class="flexbox-flex-end">
        <div id="actionCloseLayer_loadLayerSettingMeisai" class="layer-closer-1 layer-close-button text-button">
            閉じる
        </div>
    </div>
    <div class="flexbox-space-between">
        <div>
            <div class="title-main">データ検索</div>
            <div class="title-sub">内部設定を行う対象のデータを表示する</div>
        </div>
        <div>
            <div>
                <div id="loadLayerSettingMeisai_actionToggleCriteria" class="toggle-criteria-button text-button">
                    <span id="actionToggleSettingMeisaiCriteriaText">検索条件を閉じる</span>
                    <span id="actionToggleSettingMeisaiCriteriaSymbol" class="toggle-symbol">▲</span>
                </div>
            </div>
        </div>
    </div>
    <?php /*▲▲▲ タイトルコンテンツの終了 ▲▲▲*/ ?>

    <?php /*▼▼▼ 抽出条件コンテンツの開始 ▼▼▼*/ ?>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'searchMeisaiForm', 'type' => 'post']); ?>

    <div class="criteria-none-tab-area">
        <div id="actionResetSettingMeisaiCriteria" class="reset-criteria-button text-button">
            <?= $this->AspitFood->resetIcon(); ?>入力リセット
        </div>
    </div>
    <div class="criteria-none-tab">
        <table id="criteriaTable" class="criteria-table">
            <tr>
                <td class="criteria-cell-label">
                    表示件数
                </td>
                <td class="cell-criteria-field">
                    <?= $this->AspitFood->numberselect('pageLimit', PageLimit::getValueList(), ['val' => h($pageLimit)]); ?>
                    件
                </td>
            </tr>
            <?php foreach ($searchConditionList as $i => $searchCondition): ?>
                <tr>
                    <td class="criteria-cell-label">
                        <?= h($searchCondition) ?>
                    </td>
                    <td class="cell-criteria-field">
                        <div class="flexbox-flex-start">
                            <div id="codeRangeArea_<?= $i ?>">
                                <?= $this->AspitFood->text('codeFrom_' . str_pad((string)$i, 3, '0', STR_PAD_LEFT), 8, ['class' => 'numeric-8', 'data-index' => str_pad((string)$i, 3, '0', STR_PAD_LEFT)]); ?>
                                ～
                                <?= $this->AspitFood->text('codeTo_' . str_pad((string)$i, 3, '0', STR_PAD_LEFT), 8, ['class' => 'numeric-8', 'data-index' => str_pad((string)$i, 3, '0', STR_PAD_LEFT)]); ?>
                            </div>
                            <div id="codeMethodArea_<?= $i ?>">
                                <?= $this->AspitFood->radio('codeMethod_' . str_pad((string)$i, 3, '0', STR_PAD_LEFT), CodeMethod::getLimitedList(), ['val' => CodeMethod::VALUE, 'data-index' => str_pad((string)$i, 3, '0', STR_PAD_LEFT)]); ?>
                            </div>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>
    </div>
    <input type="hidden" name="recodeNo" value="<?= h($recodeNo) ?>"/>

    <div id="requestAdditionFlexContainer" class="flexbox-space-between">
        <div id="requestAdditionFlexLeft"></div>
        <div id="loadLayerSettingMeisai_actionSearch" class="request-action-button text-button">
            検索
        </div>
        <div id="requestAdditionFlexRight"></div>
    </div>

    <?= $this->AspitFood->formEnd(); ?>
    <?php /*▲▲▲ 抽出条件コンテンツの終了 ▲▲▲*/ ?>

    <?php /*▼▼▼ メッセージ表示ブロック ▼▼▼*/ ?>
    <div id="messageContainer_loadLayerSettingMeisai" class="display-none">
        <div class="flexbox-center">
            <span id="messageText_loadLayerSettingMeisai" class="notice-message"></span>
        </div>
    </div>

    <?php /*▼▼▼ 明細ブロック ▼▼▼*/ ?>
    <div id="meisaiContainer_loadLayerSettingMeisai">
    </div>
</div>
<input type="hidden" id="resultCode_loadLayerSettingMeisai" value="<?= h($resultCode) ?>"/>
