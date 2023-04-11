<?php
//インポート
use App\Controller\Food\Kintai\Dao\Tbf201Dao;
use App\View\AspitFoodView;

/**
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var mixed[]       $meisaiFormData
 * @var mixed[]       $leftBracket
 * @var mixed[]       $rightBracket
 * @var mixed[]       $viewItemListForSelect
 * @var mixed[]       $operator
 * @var mixed[]       $calculationItemList
 * @var mixed[]       $calculationOption
 * @version  Rev 18.11.1  No.17_088 勤怠大改修PJ_2次 新規作成 by 吉村み
 * @version  Rev 18.4.10  V2A9-510 60時間残業対応データ算出のための計算式追加（s-1232） by 横尾
 */
?>
<div id="addCalculationItemLayerContainer">
    <div class="flexbox-space-between">
        <div class="title-main">計算項目追加</div>
        <div>
            <div id="actionCloseLayer" class="layer-closer-1 layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <?php /*▼▼▼ メッセージ表示ブロック ▼▼▼*/ ?>
    <div id="addCalculationItemMessageContainer" class="display-none">
        <div class="flexbox-center">
            <span id="addCalculationItemMessageText" class="notice-message"></span>
        </div>
    </div>
    <?php if ($calculationItemList): ?>
        <?= $this->AspitFood->formCreate(NULL, ['id' => 'addCalculationItemForm', 'type' => 'post']); ?>
        <div id="detailArea_openAddCalculationItem">
            <table id="detailTable_formulaSetting_header" class="criteria-table">
                <tr>
                    <td class="criteria-cell-label">ヘッダ項目名</td>
                    <td>
                        <span id="addCalculationItem_headerItemName">
                            <?= h($meisaiFormData['headerItemName']); ?>
                        </span>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">計算実施区分</td>
                    <td>
                        <span>
                            <?= $this->AspitFood->radio('calcOptionDiv', ['1' => '集計前に計算', '2' => '集計後に計算'], ['val' => h($calculationOption['計算実施区分'])]) ?>
                        </span>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">計算オプション</td>
                    <td>
                        <label for="calcOptionIfMinus">
                            <?= $this->AspitFood->checkbox('calcOptionIfMinus', ['id' => 'calcOptionIfMinus', 'checked' => h($calculationOption['計算オプション_IfMinus']) === '1' ? 'checked' : '']) ?>
                            計算結果＜0ならば、計算結果を0に置き換える
                        </label>
                    </td>
                </tr>
            </table>
            <table id="detailTable_formulaSetting_item" class="criteria-table">
                <?php for ($i = 1; $i <= Tbf201Dao::MAX_COL_INDEX; $i++): ?>
                    <?php
                    /*
                     * 計算項目1～15を作成
                     * ・計算項目 左かっこ：計算項目1～14  表示
                     *                    ：計算項目15     非表示
                     * ・計算項目 右かっこ：計算項目1      非表示
                     *                    ：計算項目2～15  表示
                     * ・計算項目 計算記号：計算項目1～14  表示
                     *                    ：計算項目15     非表示
                     */
                    ?>
                    <tr>
                        <td class="criteria-cell-label">計算項目<?= h($i); ?></td>
                        <td>
                            <?php if ($i === Tbf201Dao::MAX_COL_INDEX): ?>
                                <?= $this->AspitFood->hidden('leftBracket_' . $i, ['val' => '0']); ?>
                            <?php else: ?>
                                <?= $this->AspitFood->select('leftBracket_' . $i, $leftBracket[Tbf201Dao::MAX_COL_INDEX - $i], ['class' => 'bracket operatorOrBracket leftBracket', 'val' => h($calculationItemList[$i]['左括弧'])]); ?>
                            <?php endif; ?>
                            <?= $this->AspitFood->select('calculationItemName_' . $i, $viewItemListForSelect, ['class' => ($i === Tbf201Dao::MAX_COL_INDEX) ? 'calculationItemName head-space' : 'calculationItemName', 'val' => h($calculationItemList[$i]['計算View項目名'])]); ?>
                            <?php if ($i === 1): ?>
                                <?= $this->AspitFood->hidden('rightBracket_' . $i, ['val' => '0']); ?>
                            <?php else: ?>
                                <?= $this->AspitFood->select('rightBracket_' . $i, $rightBracket[$i - 1], ['class' => 'bracket operatorOrBracket rightBracket', 'val' => h($calculationItemList[$i]['右括弧'])]); ?>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?= $this->AspitFood->text('calculationInput_' . $i, 10, ['class' => 'numeric-10 calculationInput', 'disabled' => $calculationItemList[$i]['計算入力値活性フラグ'], 'val' => h($calculationItemList[$i]['計算入力値'])]); ?>
                        </td>
                    </tr>
                    <?php if ($i !== Tbf201Dao::MAX_COL_INDEX): ?>
                        <tr>
                            <td class="criteria-cell-label">計算項目<?= h($i); ?>～<?= h($i + 1); ?>の計算記号</td>
                            <td colspan="2">
                                <?= $this->AspitFood->select('operator_' . $i, $operator, ['class' => 'operatorOrBracket head-space', 'val' => h($calculationItemList[$i]['計算演算子'])]); ?>
                            </td>
                        </tr>
                    <?php endif; ?>
                <?php endfor; ?>
            </table>
            <table id="detailTable_formulaSetting_formula" class="criteria-table">
                <tr>
                    <td class="calculation-contents">
                        <span id="addCalculationItem_calculationContents"></span>
                        <br/>
                        <span id="addCalculationOptionContents"></span>
                    </td>
                </tr>
            </table>
            <div>
                <div id="saveCalculationConfig" class="request-action-button text-button">
                    設定
                </div>
            </div>
        </div>
        <?= $this->AspitFood->hidden('hidCreateDateTime', ['val' => h($meisaiFormData['hidCreateDateTime'])]); ?>
        <?= $this->AspitFood->hidden('hidPatternCode', ['val' => h($meisaiFormData['hidPatternCode'])]); ?>
        <?= $this->AspitFood->hidden('hidItemCode', ['val' => h($meisaiFormData['hidItemCode'])]); ?>
        <?= $this->AspitFood->hidden('hidHeaderItemName', ['val' => h($meisaiFormData['headerItemName'])]); ?>
        <?= $this->AspitFood->hidden('hidCalcOptionIfMinus', ['val' => h($calculationOption['計算オプション_IfMinus'])]); ?>

        <?= $this->AspitFood->formEnd(); ?>
    <?php endif; ?>
    <?= $this->AspitFood->hidden('resultCode_loadFormulaSetting', ['val' => h($resultCode)]); ?>
</div>
