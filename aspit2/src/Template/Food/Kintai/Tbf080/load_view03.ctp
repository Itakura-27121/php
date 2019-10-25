<?php
//インポート
use App\View\AspitFoodView;

/**
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var string        $fcmode
 * @var string        $minYear
 * @var string        $maxYear
 * @var string        $defaultYm
 * @var string        $isProcessing
 */
?>
<div id="view03LayerContainer">
    <div class="flexbox-space-between">
        <div class="title-main">勤怠データ再計算</div>
        <div>
            <div id="actionCloseLayer" class="layer-closer-1 layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <?php /*▼▼▼ メッセージ表示ブロック ▼▼▼*/ ?>
    <div id="view03MessageContainer" class="display-none">
        <div class="flexbox-center">
            <span id="view03MessageText" class="notice-message"></span>
        </div>
    </div>
    <?php /*▼▼▼ フォーム要素本体ブロック ▼▼▼*/ ?>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'reCalculationForm', 'type' => 'post']); ?>
    <div>
        <input type="hidden" name="fcmode" id="fcmode" value="<?= h($fcmode) ?>"/>
    </div>
    <div id="view03Meisai">
        <div class="criteria-none-tab">
            <table id="criteriaTable1" class="criteria-table">
                <tr>
                    <td id="CalculationYmTitle" class="criteria-cell-label">
                        <label>対象年月</label>
                    </td>
                    <td>
                        <?= $this->AspitFood->nengetsu('CalculationYm', $minYear, $maxYear, $defaultYm, ['getsudo' => true]); ?>
                    </td>
                </tr>
            </table>
            <div class="line-space"></div>
            <table id="criteriaTable2">
                <tr>
                    <td id="shoriStatusTitle" class="criteria-cell-label" colspan="5">
                        <label>処理状況</label>
                    </td>
                </tr>
                <tr>
                    <td id="tr_shoriStatus">
                        <table id="shoriStatus">
                            <tr>
                                <td id="shoriStatus1"></td>
                                <td id="shoriStatus2"></td>
                                <td id="shoriStatus3">
                                    <span id="shoriStatusName"></span>
                                </td>
                                <td id="shoriStatus4"></td>
                                <td id="shoriStatus5"></td>
                            </tr>
                        </table>
                    </td>
                </tr>
            </table>
        </div>
    </div>
    <div class="line-space"></div>
    <div class="flexbox-space-between">
        <div class="flexbox-flex-start"></div>
        <div class="flexbox-center">
            <?php if ($isProcessing): ?>
            <div id="actionExecute" class="request-action-button text-button display-none">
                <?php else: ?>
                <div id="actionExecute" class="request-action-button text-button">
                    <?php endif; ?>
                    実行
                </div>
            </div>
            <div class="flexbox-flex-end"></div>
        </div>
        <?= $this->AspitFood->formEnd(); ?>
    </div>

