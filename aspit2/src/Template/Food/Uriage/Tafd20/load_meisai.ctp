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
            <?php switch ($categoryInfo['明細種区分']):
                case 0: /*▼▼▼ 明細種区分＝0:明細行追加 ▼▼▼*/ ?>
                    <table class="detail-table table-category"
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
                                                        <?= $this->AspitFood->text('meisaiCount_' . $categoryId . '_' . $meisaiId, 7,
                                                            ['val' => $meisaiData['明細件数'], 'class' => 'meisaiCount numeric-7']); ?>
                                                    <?php endif; ?>
                                                </span>
                                                <span class="meisai-price-container">
                                                    <?php if ($categoryInfo['金額入力可否']): ?>
                                                        <?= $this->AspitFood->text('meisaiPrice_' . $categoryId . '_' . $meisaiId, 10,
                                                            ['val' => $meisaiData['明細金額'], 'class' => 'meisaiPrice numeric-10']); ?>
                                                        円
                                                    <?php endif; ?>
                                                </span>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="remarks">
                                        <?= $this->AspitFood->text('meisaiRemarks_' . $categoryId . '_' . $meisaiId, 100,
                                            ['val' => $meisaiData['備考'], 'class' => 'meisaiRemarks width-full']); ?>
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
                    <table class="detail-table table-category"
                           data-category-id="<?= $categoryId ?>"
                           data-meisai-kubun="1">
                        <thead>
                        <tr>
                            <td class="main-data"><?= $categoryData[0]['カテゴリ名称'] ?></td>
                            <td class="remarks">品目</td>
                            <td class="delete-row">行削除</td>
                        </tr>
                        </thead>
                        <tbody>
                        <?php
                        $koguchiDenpyoList = $categoryData[0]['小口伝票'];
                        ?>
                        <?php foreach ($koguchiDenpyoList as $denpyoNo => $koguchiDenpyo): ?>
                            <tr class="koguchi-denpyo-row koguchi-denpyo-<?= h($denpyoNo) ?>"
                                data-selector="koguchi-denpyo-<?= h($denpyoNo) ?>">
                                <td colspan="3" class="table-cell-left">
                                    <input type="hidden" name="denpyoNo[]" value="<?= h($denpyoNo) ?>"/>
                                    <?= $this->AspitFood->text('koguchiBuyFrom_' . $denpyoNo, 100,
                                        ['val' => h($koguchiDenpyo[0]['購入先名']), 'class' => 'koguchiBuyFrom']); ?>
                                    <span class="label-denpyo-no">（伝票番号：<?= h($denpyoNo) ?>）</span>
                                    <div class="request-action-button text-button action-add-koguchi-meisai"
                                         data-denpyo-index="<?= h($denpyoNo) ?>" data-is-add="false">
                                        明細追加
                                    </div>
                                </td>
                            </tr>
                            <?php foreach ($koguchiDenpyo as $denpyoMeisai): ?>
                                <?php
                                $rowNumber = $denpyoMeisai['行番号'];
                                ?>
                                <tr class="koguchi-denpyo-<?= h($denpyoNo) ?>">
                                    <td class="main-data">
                                        <input type="hidden" name="koguchiIndex_<?= $denpyoNo ?>[]" value="<?= h($rowNumber) ?>"/>
                                        <div class="flexbox-space-between">
                                            <?= $this->AspitFood->select('koguchiKamoku_' . $denpyoNo . '_' . $rowNumber, $kamokuList,
                                                ['val' => $denpyoMeisai['科目CD'], 'class' => 'koguchiKamoku']); ?>
                                            <div>
                                                <span class="meisai-count-container">
                                                    <?= $this->AspitFood->text('koguchiAmount_' . $denpyoNo . '_' . $rowNumber, 7,
                                                        ['val' => $denpyoMeisai['数量'], 'class' => 'koguchiAmount numeric-7']); ?>
                                                </span>
                                                <span class="meisai-price-container">
                                                    <?= $this->AspitFood->text('koguchiPrice_' . $denpyoNo . '_' . $rowNumber, 10,
                                                        ['val' => $denpyoMeisai['金額'], 'class' => 'koguchiPrice numeric-10']); ?>
                                                    円
                                                </span>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="remarks">
                                        <?= $this->AspitFood->text('koguchiItem_' . $denpyoNo . '_' . $rowNumber, 100,
                                            ['val' => $denpyoMeisai['品目'], 'class' => 'koguchiItem width-full']); ?>
                                    </td>
                                    <td class="delete-row">
                                        <div class="request-action-button text-button action-delete-row">
                                            行削除
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                        <tr>
                            <td colspan="3">
                                <div class="flexbox-space-between total-data">
                                    <div class="request-action-button text-button action-add-koguchi-denpyo"
                                         data-index="0">
                                        伝票追加
                                    </div>
                                    <div>
                                        <span class="meisai-count-container">
                                            合計 <span class="total-amount">0</span> 件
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
                    <?php break; /*▲▲▲ 明細種区分＝1:小口明細 ▲▲▲*/ ?>
                <?php case 2: /*▼▼▼ 明細種区分＝2:事前明細項目設定 ▼▼▼*/ ?>
                    <table class="detail-table table-category"
                           data-category-id="<?= $categoryId ?>"
                           data-meisai-kubun="2"
                           data-count-editable="0">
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
                            <tr>
                                <td class="main-data">
                                    <div class="flexbox-space-between">
                                        <div>
                                            <?= $this->AspitFood->text('meisaiName_' . $categoryId . '_' . $meisaiId, 40,
                                                ['val' => $meisaiData['明細名称'], 'class' => 'meisaiName']); ?>
                                        </div>
                                        <div>
                                            <span class="meisai-count-container">
                                            </span>
                                            <span class="meisai-price-container">
                                                <?= $this->AspitFood->text('meisaiPrice_' . $categoryId . '_' . $meisaiId, 10,
                                                    ['val' => $meisaiData['明細金額'], 'class' => 'meisaiPrice numeric-10']); ?>
                                                円
                                            </span>
                                        </div>
                                    </div>
                                </td>
                                <td class="remarks">
                                    <?= $this->AspitFood->text('meisaiRemarks_' . $categoryId . '_' . $meisaiId, 100,
                                        ['val' => $meisaiData['備考'], 'class' => 'meisaiRemarks width-full']); ?>
                                </td>
                                <td class="delete-row">
                                </td>
                            </tr>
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
            <?php switch ($categoryInfo['明細種区分']):
                case 0: /*▼▼▼ 明細種区分＝0:明細行追加 ▼▼▼*/ ?>
                    <table class="detail-table table-category"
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
                    <table class="detail-table table-category"
                           data-category-id="<?= $categoryId ?>"
                           data-meisai-kubun="1">
                        <thead>
                        <tr>
                            <td class="main-data"><?= $categoryData[0]['カテゴリ名称'] ?></td>
                            <td class="remarks">品目</td>
                            <td class="delete-row">行削除</td>
                        </tr>
                        </thead>
                        <tbody>
                        <?php
                        $koguchiDenpyoList = $categoryData[0]['小口伝票'];
                        ?>
                        <?php foreach ($koguchiDenpyoList as $denpyoNo => $koguchiDenpyo): ?>
                            <tr class="koguchi-denpyo-row koguchi-denpyo-<?= h($denpyoNo) ?>"
                                data-selector="koguchi-denpyo-<?= h($denpyoNo) ?>">
                                <td colspan="3" class="table-cell-left">
                                    <input type="hidden" name="denpyoNo[]" value="<?= h($denpyoNo) ?>"/>
                                    <?= $this->AspitFood->text('koguchiBuyFrom_' . $denpyoNo, 100,
                                        ['val' => h($koguchiDenpyo[0]['購入先名']), 'class' => 'koguchiBuyFrom']); ?>
                                    <span class="label-denpyo-no">（伝票番号：<?= h($denpyoNo) ?>）</span>
                                    <div class="request-action-button text-button action-add-koguchi-meisai"
                                         data-denpyo-index="<?= h($denpyoNo) ?>" data-is-add="false">
                                        明細追加
                                    </div>
                                </td>
                            </tr>
                            <?php foreach ($koguchiDenpyo as $denpyoMeisai): ?>
                                <?php
                                $rowNumber = $denpyoMeisai['行番号'];
                                ?>
                                <tr class="koguchi-denpyo-<?= h($denpyoNo) ?>">
                                    <td class="main-data">
                                        <input type="hidden" name="koguchiIndex_<?= $denpyoNo ?>[]" value="<?= h($rowNumber) ?>"/>
                                        <div class="flexbox-space-between">
                                            <?= $this->AspitFood->select('koguchiKamoku_' . $denpyoNo . '_' . $rowNumber, $kamokuList,
                                                ['val' => $denpyoMeisai['科目CD'], 'class' => 'koguchiKamoku']); ?>
                                            <div>
                                                <span class="meisai-count-container">
                                                    <?= $this->AspitFood->text('koguchiAmount_' . $denpyoNo . '_' . $rowNumber, 7,
                                                        ['val' => $denpyoMeisai['数量'], 'class' => 'koguchiAmount numeric-7']); ?>
                                                </span>
                                                <span class="meisai-price-container">
                                                    <?= $this->AspitFood->text('koguchiPrice_' . $denpyoNo . '_' . $rowNumber, 10,
                                                        ['val' => $denpyoMeisai['金額'], 'class' => 'koguchiPrice numeric-10']); ?>
                                                    円
                                                </span>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="remarks">
                                        <?= $this->AspitFood->text('koguchiItem_' . $denpyoNo . '_' . $rowNumber, 100,
                                            ['val' => $denpyoMeisai['品目'], 'class' => 'koguchiItem width-full']); ?>
                                    </td>
                                    <td class="delete-row">
                                        <div class="request-action-button text-button action-delete-row">
                                            行削除
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                        <tr>
                            <td colspan="3">
                                <div class="flexbox-space-between total-data">
                                    <div class="request-action-button text-button action-add-koguchi-denpyo"
                                         data-index="0">
                                        伝票追加
                                    </div>
                                    <div>
                                        <span class="meisai-count-container">
                                            合計 <span class="total-amount">0</span> 件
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
                    <?php break; /*▲▲▲ 明細種区分＝1:小口明細 ▲▲▲*/ ?>
                <?php case 2: /*▼▼▼ 明細種区分＝2:事前明細項目設定 ▼▼▼*/ ?>
                    <?php
                    $meisaiId = 0;
                    ?>
                    <table class="detail-table table-category"
                           data-category-id="<?= $categoryId ?>"
                           data-meisai-kubun="2"
                           data-count-editable="0">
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
                            <tr>
                                <td class="main-data">
                                    <div class="flexbox-space-between">
                                        <div>
                                            <?= $this->AspitFood->text('meisaiName_' . $categoryId . '_' . $meisaiId, 40,
                                                ['val' => $meisaiData['明細名称'], 'class' => 'meisaiName']); ?>
                                        </div>
                                        <div>
                                            <span class="meisai-count-container">
                                            </span>
                                            <span class="meisai-price-container">
                                                <?= $this->AspitFood->text('meisaiPrice_' . $categoryId . '_' . $meisaiId, 10,
                                                    ['val' => 0, 'class' => 'meisaiPrice numeric-10']); ?>
                                                円
                                            </span>
                                        </div>
                                    </div>
                                </td>
                                <td class="remarks">
                                    <?= $this->AspitFood->text('meisaiRemarks_' . $categoryId . '_' . $meisaiId, 100,
                                        ['val' => '', 'class' => 'meisaiRemarks width-full']); ?>
                                </td>
                                <td class="delete-row">
                                </td>
                            </tr>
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
                            <?= $this->AspitFood->text('', 7, ['class' => 'meisaiCount numeric-7']); ?>
                        </span>
                        <span class="meisai-price-container">
                            <?= $this->AspitFood->text('', 10, ['class' => 'meisaiPrice numeric-10']); ?>
                            円
                        </span>
                    </div>
                </div>
            </td>
            <td>
                <?= $this->AspitFood->text('', 100, ['class' => 'meisaiRemarks width-full']); ?>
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
        <tr class="koguchi-denpyo-row">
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
                            <?= $this->AspitFood->text('', 7, ['class' => 'koguchiAmount numeric-7']); ?>
                        </span>
                        <span class="meisai-price-container">
                            <?= $this->AspitFood->text('', 10, ['class' => 'koguchiPrice numeric-10']); ?>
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
