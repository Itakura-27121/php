<?php
//インポート
use App\View\AspitFoodView;

/**
 * 「日報内訳・明細入力(POS非連動)」の明細画面のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $requestData
 * @var array         $kamokuList
 * @var boolean       $koguchiFixed
 * @var array         $meisaiDataList
 * @var array         $masterDataList
 *
 * @version  Rev 22.10.12 V2A9-306 売上日報入力の機能追加 新規作成 by 村山、吉村
 */
$categoryId = 0
?>
<?= $this->AspitFood->formCreate(NULL, ['id' => 'meisaiForm', 'type' => 'post']); ?>
<?php if ($meisaiDataList): ?>
    <div id="registeredArea">
        <div>登録済カテゴリデータ</div>

        <?php foreach ($meisaiDataList as $categoryId => $categoryData): ?>
            <?php
            $categoryInfo = $categoryData[0];
            $meisaiId = 0
            ?>
            <input type="hidden" name="categoryId[]" value="<?= h($categoryId) ?>"/>
            <input type="hidden" name="categoryCode_<?= $categoryId ?>" value="<?= h($categoryInfo['カテゴリCD']) ?>"/>
            <input type="hidden" name="categoryName_<?= $categoryId ?>" value="<?= h($categoryInfo['カテゴリ名称']) ?>"/>
            <input type="hidden" name="meisaiType_<?= $categoryId ?>" value="<?= h($categoryInfo['明細種区分']) ?>"/>
            <input type="hidden" name="nameEditable_<?= $categoryId ?>" value="<?= h($categoryInfo['名称入力可否']) ?>"/>
            <input type="hidden" name="countEditable_<?= $categoryId ?>" value="<?= h($categoryInfo['件数入力可否']) ?>"/>
            <input type="hidden" name="priceEditable_<?= $categoryId ?>" value="<?= h($categoryInfo['金額入力可否']) ?>"/>
            <input type="hidden" name="insertDate_<?= $categoryId ?>" value="<?= h($categoryInfo['登録日付']) ?>"/>
            <?php switch ($categoryInfo['明細種区分']):
                case 0: /*▼▼▼ 明細種区分＝0:明細行追加 ▼▼▼*/ ?>
                    <table class="detail-table table-category <?= $this->isTablet() ? 'tablet' : '' ?>"
                           data-category-id="<?= $categoryId ?>"
                           data-meisai-kubun="0"
                           data-name-editable="<?= $categoryInfo['名称入力可否'] ?>"
                           data-count-editable="<?= $categoryInfo['件数入力可否'] ?>"
                           data-price-editable="<?= $categoryInfo['金額入力可否'] ?>">
                        <thead>
                        <tr>
                            <td class="main-data"><?= $categoryInfo['カテゴリ名称'] ?></td>
                            <td class="remarks">備考</td>
                            <td class="delete-row">行削除</td>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($categoryData as $meisaiData): ?>
                            <?php
                            $meisaiId = $meisaiData['明細ID'];
                            ?>
                            <?php if ($meisaiId > 0): ?>
                                <tr>
                                    <td class="main-data">
                                        <input type="hidden" name="meisaiId_<?= $categoryId ?>[]" value="<?= h($meisaiId) ?>"/>
                                        <input type="hidden" name="insertDate_<?= $categoryId ?>_<?= $meisaiId ?>"
                                               value="<?= h($meisaiData['登録日付']) ?>"/>
                                        <div class="flexbox-space-between">
                                            <div>
                                                <?php if ($categoryInfo['名称入力可否']): ?>
                                                    <?= $this->AspitFood->text('meisaiName_' . $categoryId . '_' . $meisaiId, 40,
                                                        ['val' => $meisaiData['明細名称'], 'class' => 'meisaiName']); ?>
                                                <?php endif; ?>
                                            </div>
                                            <div>
                                                <span class="meisai-count-container">
                                                    <?php if ($categoryInfo['件数入力可否']): ?>
                                                        <?php
                                                        $meisaiCountLabel = 'meisaiCountText_' . $categoryId . '_' . $meisaiId;
                                                        $meisaiCountField = 'meisaiCount_' . $categoryId . '_' . $meisaiId;
                                                        ?>
                                                        <?php if ($this->isTablet()): ?>
                                                            <div id="<?= $meisaiCountLabel ?>"
                                                                 class="number-text meisai-count-text"><?= number_format($meisaiData['明細件数']) ?></div>
                                                            <input type="hidden" id="<?= $meisaiCountField ?>" name="<?= $meisaiCountField ?>"
                                                                   value="<?= h($meisaiData['明細件数']) ?>" class="meisaiCount meisai-count-hidden"
                                                                   data-hidden="<?= $meisaiCountLabel ?>"/>
                                                        <?php else: ?>
                                                            <?= $this->AspitFood->text($meisaiCountField, 7,
                                                                ['val' => number_format($meisaiData['明細件数']), 'class' => 'meisaiCount numeric-9']); ?>
                                                        <?php endif; ?>
                                                    <?php endif; ?>
                                                </span>
                                                <span class="meisai-price-container">
                                                    <?php if ($categoryInfo['金額入力可否']): ?>
                                                        <?php
                                                        $meisaiPriceLabel = 'meisaiPriceText_' . $categoryId . '_' . $meisaiId;
                                                        $meisaiPriceField = 'meisaiPrice_' . $categoryId . '_' . $meisaiId;
                                                        ?>
                                                        <?php if ($this->isTablet()): ?>
                                                            <div id="<?= $meisaiPriceLabel ?>"
                                                                 class="number-text meisai-price-text"><?= number_format($meisaiData['明細金額']) ?></div>
                                                            <input type="hidden" id="<?= $meisaiPriceField ?>" name="<?= $meisaiPriceField ?>"
                                                                   value="<?= h($meisaiData['明細金額']) ?>" class="meisaiPrice meisai-price-hidden"
                                                                   data-hidden="<?= $meisaiPriceLabel ?>"/>
                                                        <?php else: ?>
                                                            <?= $this->AspitFood->text($meisaiPriceField, 10,
                                                                ['val' => number_format($meisaiData['明細金額']), 'class' => 'meisaiPrice numeric-10']); ?>
                                                        <?php endif; ?>
                                                        円
                                                    <?php endif; ?>
                                                </span>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="remarks">
                                        <?= $this->AspitFood->text('meisaiRemarks_' . $categoryId . '_' . $meisaiId, 100,
                                            ['val' => $meisaiData['備考'], 'class' => 'meisaiRemarks']); ?>
                                    </td>
                                    <td class="delete-row">
                                        <div class="request-action-button text-button action-delete-row">
                                            行削除
                                        </div>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                        <tr>
                            <td colspan="3">
                                <div class="flexbox-space-between total-data">
                                    <div class="request-action-button text-button action-add-row"
                                         data-category-id="<?= $categoryId ?>"
                                         data-index="<?= $meisaiId ?>">
                                        行追加
                                    </div>
                                    <div>
                                        <span class="meisai-count-container">
                                            合計 <span class="total-count">0</span> 件
                                        </span>
                                        <span class="meisai-price-container">
                                            <?php if ($categoryInfo['金額入力可否']): ?>
                                                <span class="total-price">0</span> 円
                                            <?php endif; ?>
                                        </span>
                                    </div>
                                </div>
                            </td>
                        </tr>
                        </tfoot>
                    </table>
                    <?php break; /*▲▲▲ 明細種区分＝0:明細行追加 ▲▲▲*/ ?>
                <?php case 1: /*▼▼▼ 明細種区分＝1:小口明細 ▼▼▼*/ ?>
                    <?php
                    //小口明細の部分は同内容が2回登場するのでincludeで共通化
                    include 'load_meisai_koguchi.ctp';
                    ?>
                    <?php break; /*▲▲▲ 明細種区分＝1:小口明細 ▲▲▲*/ ?>
                <?php case 2: /*▼▼▼ 明細種区分＝2:事前明細項目設定 ▼▼▼*/ ?>
                    <table class="detail-table table-category <?= $this->isTablet() ? 'tablet' : '' ?>"
                           data-category-id="<?= $categoryId ?>"
                           data-meisai-kubun="2"
                           data-count-editable="0"
                           data-price-editable="1">
                        <thead>
                        <tr>
                            <td class="main-data"><?= $categoryInfo['カテゴリ名称'] ?></td>
                            <td class="remarks">備考</td>
                            <td class="delete-row"></td>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($categoryData as $meisaiData): ?>
                            <?php
                            $meisaiId = $meisaiData['明細ID'];
                            ?>
                            <?php if ($meisaiId > 0): ?>
                                <tr>
                                    <td class="main-data">
                                        <input type="hidden" name="meisaiId_<?= $categoryId ?>[]" value="<?= h($meisaiId) ?>"/>
                                        <input type="hidden" name="meisaiCode_<?= $categoryId ?>_<?= $meisaiId ?>"
                                               value="<?= h($meisaiData['明細CD']) ?>"/>
                                        <input type="hidden" name="insertDate_<?= $categoryId ?>_<?= $meisaiId ?>"
                                               value="<?= h($meisaiData['登録日付']) ?>"/>
                                        <div class="flexbox-space-between">
                                            <div>
                                                <?= $this->AspitFood->text('meisaiName_' . $categoryId . '_' . $meisaiId, 40,
                                                    ['val' => $meisaiData['明細名称'], 'class' => 'meisaiName']); ?>
                                            </div>
                                            <div>
                                                <span class="meisai-count-container">
                                                </span>
                                                <span class="meisai-price-container">
                                                    <?php
                                                    $meisaiPriceLabel = 'meisaiPriceText_' . $categoryId . '_' . $meisaiId;
                                                    $meisaiPriceField = 'meisaiPrice_' . $categoryId . '_' . $meisaiId;
                                                    ?>
                                                    <?php if ($this->isTablet()): ?>
                                                        <div id="<?= $meisaiPriceLabel ?>"
                                                             class="number-text meisai-price-text"><?= number_format($meisaiData['明細金額']) ?></div>
                                                        <input type="hidden" id="<?= $meisaiPriceField ?>" name="<?= $meisaiPriceField ?>"
                                                               value="<?= h($meisaiData['明細金額']) ?>" class="meisaiPrice meisai-price-hidden"
                                                               data-hidden="<?= $meisaiPriceLabel ?>"/>
                                                    <?php else: ?>
                                                        <?= $this->AspitFood->text($meisaiPriceField, 10,
                                                            ['val' => number_format($meisaiData['明細金額']), 'class' => 'meisaiPrice numeric-10']); ?>
                                                    <?php endif; ?>
                                                    円
                                                </span>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="remarks">
                                        <?= $this->AspitFood->text('meisaiRemarks_' . $categoryId . '_' . $meisaiId, 100,
                                            ['val' => $meisaiData['備考'], 'class' => 'meisaiRemarks']); ?>
                                    </td>
                                    <td class="delete-row">
                                    </td>
                                </tr>
                            <?php endif; ?>
                        <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                        <tr>
                            <td colspan="3">
                                <div class="flexbox-space-between total-data">
                                    <div></div>
                                    <div>
                                        <span class="meisai-count-container">
                                            合計 <span class="total-count">0</span> 件
                                        </span>
                                        <span class="meisai-price-container">
                                            <span class="total-price">0</span> 円
                                        </span>
                                    </div>
                                </div>
                            </td>
                        </tr>
                        </tfoot>
                    </table>
                    <?php break; /*▲▲▲ 明細種区分＝2:事前明細項目設定 ▲▲▲*/ ?>
                <?php default: ?>
                    <?php break; ?>
                <?php endswitch; ?>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
<?php if ($masterDataList): ?>
    <div id="masterArea">
        <?php foreach ($masterDataList as $categoryCode => $categoryData): ?>
            <?php
            $categoryInfo = $categoryData[0];
            $categoryId++;
            ?>
            <input type="hidden" name="categoryId[]" value="<?= h($categoryId) ?>"/>
            <input type="hidden" name="categoryCode_<?= $categoryId ?>" value="<?= h($categoryInfo['カテゴリCD']) ?>"/>
            <input type="hidden" name="categoryName_<?= $categoryId ?>" value="<?= h($categoryInfo['カテゴリ名称']) ?>"/>
            <input type="hidden" name="meisaiType_<?= $categoryId ?>" value="<?= h($categoryInfo['明細種区分']) ?>"/>
            <input type="hidden" name="nameEditable_<?= $categoryId ?>" value="<?= h($categoryInfo['名称入力可否']) ?>"/>
            <input type="hidden" name="countEditable_<?= $categoryId ?>" value="<?= h($categoryInfo['件数入力可否']) ?>"/>
            <input type="hidden" name="priceEditable_<?= $categoryId ?>" value="<?= h($categoryInfo['金額入力可否']) ?>"/>
            <input type="hidden" name="insertDate_<?= $categoryId ?>" value="<?= h($categoryInfo['登録日付']) ?>"/>
            <?php switch ($categoryInfo['明細種区分']):
                case 0: /*▼▼▼ 明細種区分＝0:明細行追加 ▼▼▼*/ ?>
                    <table class="detail-table table-category <?= $this->isTablet() ? 'tablet' : '' ?>"
                           data-category-id="<?= $categoryId ?>"
                           data-meisai-kubun="0"
                           data-name-editable="<?= $categoryInfo['名称入力可否'] ?>"
                           data-count-editable="<?= $categoryInfo['件数入力可否'] ?>"
                           data-price-editable="<?= $categoryInfo['金額入力可否'] ?>">
                        <thead>
                        <tr>
                            <td class="main-data"><?= $categoryInfo['カテゴリ名称'] ?></td>
                            <td class="remarks">備考</td>
                            <td class="delete-row">行削除</td>
                        </tr>
                        </thead>
                        <tbody>
                        </tbody>
                        <tfoot>
                        <tr>
                            <td colspan="3">
                                <div class="flexbox-space-between total-data">
                                    <div class="request-action-button text-button action-add-row"
                                         data-category-id="<?= $categoryId ?>"
                                         data-index="0">
                                        行追加
                                    </div>
                                    <div>
                                        <span class="meisai-count-container">
                                            合計 <span class="total-count">0</span> 件
                                        </span>
                                        <span class="meisai-price-container">
                                            <?php if ($categoryInfo['金額入力可否']): ?>
                                                <span class="total-price">0</span> 円
                                            <?php endif; ?>
                                        </span>
                                    </div>
                                </div>
                            </td>
                        </tr>
                        </tfoot>
                    </table>
                    <?php break; /*▲▲▲ 明細種区分＝0:明細行追加 ▲▲▲*/ ?>
                <?php case 1: /*▼▼▼ 明細種区分＝1:小口明細 ▼▼▼（※小口明細はregisteredArea側と同じ内容）*/ ?>
                    <?php
                    //小口明細の部分は同内容が2回登場するのでincludeで共通化
                    include 'load_meisai_koguchi.ctp';
                    ?>
                    <?php break; /*▲▲▲ 明細種区分＝1:小口明細 ▲▲▲*/ ?>
                <?php case 2: /*▼▼▼ 明細種区分＝2:事前明細項目設定 ▼▼▼*/ ?>
                    <?php
                    $meisaiId = 0;
                    ?>
                    <table class="detail-table table-category <?= $this->isTablet() ? 'tablet' : '' ?>"
                           data-category-id="<?= $categoryId ?>"
                           data-meisai-kubun="2"
                           data-count-editable="0"
                           data-price-editable="1">
                        <thead>
                        <tr>
                            <td class="main-data"><?= $categoryInfo['カテゴリ名称'] ?></td>
                            <td class="remarks">備考</td>
                            <td class="delete-row"></td>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($categoryData as $meisaiData): ?>
                            <?php
                            $meisaiId++;
                            ?>
                            <?php if ($meisaiId > 0): ?>
                                <tr>
                                    <td class="main-data">
                                        <input type="hidden" name="meisaiId_<?= $categoryId ?>[]" value="<?= h($meisaiId) ?>"/>
                                        <input type="hidden" name="meisaiCode_<?= $categoryId ?>_<?= $meisaiId ?>"
                                               value="<?= h($meisaiData['明細CD']) ?>"/>
                                        <div class="flexbox-space-between">
                                            <div>
                                                <?= $this->AspitFood->text('meisaiName_' . $categoryId . '_' . $meisaiId, 40,
                                                    ['val' => $meisaiData['明細名称'], 'class' => 'meisaiName']); ?>
                                            </div>
                                            <div>
                                                <span class="meisai-count-container">
                                                </span>
                                                <span class="meisai-price-container">
                                                    <?php
                                                    $meisaiPriceLabel = 'meisaiPriceText_' . $categoryId . '_' . $meisaiId;
                                                    $meisaiPriceField = 'meisaiPrice_' . $categoryId . '_' . $meisaiId;
                                                    ?>
                                                    <?php if ($this->isTablet()): ?>
                                                        <div id="<?= $meisaiPriceLabel ?>"
                                                             class="number-text meisai-price-text">0</div>
                                                        <input type="hidden" id="<?= $meisaiPriceField ?>" name="<?= $meisaiPriceField ?>"
                                                               value="0" class="meisaiPrice meisai-price-hidden"
                                                               data-hidden="<?= $meisaiPriceLabel ?>"/>
                                                    <?php else: ?>
                                                        <?= $this->AspitFood->text($meisaiPriceField, 10,
                                                            ['val' => 0, 'class' => 'meisaiPrice numeric-10']); ?>
                                                    <?php endif; ?>
                                                    円
                                                </span>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="remarks">
                                        <?= $this->AspitFood->text('meisaiRemarks_' . $categoryId . '_' . $meisaiId, 100,
                                            ['val' => '', 'class' => 'meisaiRemarks']); ?>
                                    </td>
                                    <td class="delete-row">
                                    </td>
                                </tr>
                            <?php endif; ?>
                        <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                        <tr>
                            <td colspan="3">
                                <div class="flexbox-space-between total-data">
                                    <div></div>
                                    <div>
                                        <span class="meisai-count-container">
                                            合計 <span class="total-count">0</span> 件
                                        </span>
                                        <span class="meisai-price-container">
                                            <span class="total-price">0</span> 円
                                        </span>
                                    </div>
                                </div>
                            </td>
                        </tr>
                        </tfoot>
                    </table>
                    <?php break; /*▲▲▲ 明細種区分＝2:事前明細項目設定 ▲▲▲*/ ?>
                <?php default: ?>
                    <?php break; ?>
                <?php endswitch; ?>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php /*▼▼▼ 検索時のパラメータ ▼▼▼*/ ?>
<input type="hidden" name="targetDate" value="<?= h($requestData['targetDate']) ?>"/>
<input type="hidden" name="tenpoCode" value="<?= h($requestData['tenpoCode']) ?>"/>
<?php /*▲▲▲ 検索時のパラメータ ▲▲▲*/ ?>

<?= $this->AspitFood->formEnd(); ?>

<?php if ($meisaiDataList || $masterDataList): ?>
    <?php /*行追加（明細種区分＝0:明細行追加）のテーブル*/ ?>
    <table class="display-none">
        <tbody id="tbodyAddRowBase">
        <tr>
            <td class="main-data">
                <input type="hidden" class="meisaiId"/>
                <div class="flexbox-space-between">
                    <div class="meisai-name-container">
                        <?= $this->AspitFood->text('', 40, ['class' => 'meisaiName']); ?>
                    </div>
                    <div>
                        <span class="meisai-count-container">
                            <?php if ($this->isTablet()): ?>
                                <div class="number-text meisai-count-text">1</div>
                                <input type="hidden" value="1" class="meisaiCount meisai-count-hidden"/>
                            <?php else: ?>
                                <?= $this->AspitFood->text('', 7, ['val' => 1, 'class' => 'meisaiCount numeric-9']); ?>
                            <?php endif; ?>
                        </span>
                        <span class="meisai-price-container">
                            <?php if ($this->isTablet()): ?>
                                <div class="number-text meisai-price-text">0</div>
                                <input type="hidden" value="0" class="meisaiPrice meisai-price-hidden"/>
                            <?php else: ?>
                                <?= $this->AspitFood->text('', 10, ['val' => 0, 'class' => 'meisaiPrice numeric-10']); ?>
                            <?php endif; ?>
                            円
                        </span>
                    </div>
                </div>
            </td>
            <td>
                <?= $this->AspitFood->text('', 100, ['class' => 'meisaiRemarks']); ?>
            </td>
            <td>
                <div class="request-action-button text-button action-delete-row">
                    行削除
                </div>
            </td>
        </tr>
        </tbody>
    </table>
    <?php /*伝票追加（明細種区分＝1:小口明細）のテーブル*/ ?>
    <table class="display-none">
        <tbody id="tbodyAddDenpyoBase">
        <tr class="koguchi-denpyo-row" data-is-add="1">
            <td colspan="3" class="table-cell-left">
                <input type="hidden" name="denpyoAdd[]" class="denpyoAdd"/>
                <?= $this->AspitFood->text('', 100, ['class' => 'koguchiBuyFrom']); ?>
                <span class="label-denpyo-no">（新規伝票）</span>
                <div class="request-action-button text-button action-add-koguchi-meisai" data-is-add="true">
                    明細追加
                </div>
            </td>
        </tr>
        </tbody>
    </table>
    <?php /*明細追加（明細種区分＝1:小口明細）のテーブル*/ ?>
    <table class="display-none">
        <tbody id="tbodyAddMeisaiBase">
        <tr>
            <td class="main-data">
                <input type="hidden" class="koguchiIndex"/>
                <div class="flexbox-space-between">
                    <?= $this->AspitFood->select('', $kamokuList, ['class' => 'koguchiKamoku']); ?>
                    <div>
                        <span class="meisai-count-container">
                            <?php if ($this->isTablet()): ?>
                                <div class="number-text koguchi-amount-text">1</div>
                                <input type="hidden" value="1" class="koguchiAmount koguchi-amount-hidden"/>
                            <?php else: ?>
                                <?= $this->AspitFood->text('', 6, ['val' => 1, 'class' => 'koguchiAmount numeric-9']); ?>
                            <?php endif; ?>
                        </span>
                        <span class="meisai-price-container">
                            <?php if ($this->isTablet()): ?>
                                <div class="number-text koguchi-price-text">0</div>
                                <input type="hidden" value="0" class="koguchiPrice koguchi-price-hidden"/>
                            <?php else: ?>
                                <?= $this->AspitFood->text('', 8, ['val' => 0, 'class' => 'koguchiPrice numeric-10']); ?>
                            <?php endif; ?>
                            円
                        </span>
                    </div>
                </div>
            </td>
            <td>
                <?= $this->AspitFood->text('', 100, ['class' => 'koguchiItem width-full']); ?>
            </td>
            <td class="table-cell-center">
                <div class="request-action-button text-button action-delete-row">
                    行削除
                </div>
            </td>
        </tr>
        </tbody>
    </table>
<?php endif; ?>
<input type="hidden" id="resultCode_loadMeisai" value="<?= h($resultCode) ?>"/>
