<?php
//インポート
use App\Controller\Food\Master\Dao\Tmfj60Dao;
use App\View\AspitFoodView;

/**
 * 「パターン設定」の計算式設定レイヤのCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $meisaiFormData
 * @var array         $leftBracket
 * @var array         $rightBracket
 * @var array         $viewItemListForSelect
 * @var array         $operator
 * @var array         $calculationItemList
 * @version  Rev 25.2.5   V2A9-1011 売上報告メールの機能追加（s-1302） 新規作成 by 川上
 */
//TODO: 各プログラムでは画面設計に合わせて実装してください。不要な場合はファイルごと削除してください。
?>

<div id="layerContainer_loadLayerFormulaSetting">
    <div class="flexbox-space-between">
        <div class="title-main">計算項目追加</div>
        <div>
            <div id="actionCloseLayer_loadLayerFormulaSetting" class="layer-closer-1 layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <?php /*▼▼▼ メッセージ表示ブロック ▼▼▼*/ ?>
    <div id="messageContainer_loadLayerFormulaSetting" class="display-none">
        <div class="flexbox-center">
            <span id="messageText_loadLayerFormulaSetting" class="notice-message"></span>
        </div>
    </div>
    <?php /*TODO:▼▼▼ ここから勤怠データダウンロードコピペ ▼▼▼*/ ?>
    <?php if ($calculationItemList): ?>
        <?= $this->AspitFood->formCreate(NULL, ['id' => 'addCalculationItemForm', 'type' => 'post']); ?>
        <div id="detailArea_openAddCalculationItem">
            <table id="detailTable_formulaSetting_header" class="criteria-table">
                <tr>
                    <td class="criteria-cell-label">出力項目名</td>
                    <td>
                        <span id="addCalculationItem_headerItemName">
                            <?= h($meisaiFormData['headerItemName']); ?>
                        </span>
                    </td>
                </tr>
            </table>
            <table id="detailTable_formulaSetting_item" class="criteria-table">
                <?php for ($i = 1; $i <= Tmfj60Dao::MAX_COL_INDEX; $i++): ?>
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
                            <?php if ($i === Tmfj60Dao::MAX_COL_INDEX): ?>
                                <?= $this->AspitFood->hidden('leftBracket_' . $i, ['val' => '0']); ?>
                            <?php else: ?>
                                <?= $this->AspitFood->select('leftBracket_' . $i, $leftBracket[Tmfj60Dao::MAX_COL_INDEX - $i], ['class' => 'bracket operatorOrBracket leftBracket', 'val' => h($calculationItemList[$i]['左括弧'])]); ?>
                            <?php endif; ?>
                            <?= $this->AspitFood->select('calculationItemName_' . $i, $viewItemListForSelect, ['class' => ($i === Tmfj60Dao::MAX_COL_INDEX) ? 'calculationItemName head-space' : 'calculationItemName', 'val' => h($calculationItemList[$i]['計算View項目名'])]); ?>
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
                    <?php if ($i !== Tmfj60Dao::MAX_COL_INDEX): ?>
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
        <?= $this->AspitFood->formEnd(); ?>
    <?php endif; ?>
    <?php /*TODO:▲▲▲ ここまで勤怠データダウンロードコピペ ▲▲▲*/ ?>

</div>
<input type="hidden" id="resultCode_loadLayerFormulaSetting" value="<?= h($resultCode) ?>"/>
