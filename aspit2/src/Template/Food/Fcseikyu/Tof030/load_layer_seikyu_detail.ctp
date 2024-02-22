<?php
//インポート
use App\Common\Enum\Food\Fcseikyu\SeikyuMeisaiKubun;
use App\Common\Enum\Food\Fcseikyu\TaxRateKubun;
use App\View\AspitFoodView;

/**
 * 「FC請求処理」の請求項目詳細レイヤのCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var string        $createDateTime
 * @var string        $headerRowNumber
 * @var string        $rowNumber
 * @var string        $taxCalcMethodName
 * @var array         $detailData
 * @var array         $seikyuItemList
 * @var array         $targetDateList
 * @var array         $tenpoList
 * @var string        $seikyuUnit
 * @var string        $tenpoName
 * @version  Rev 23.6.26  V2A9-72 FC請求の適格請求書対応（s-1017） 新規作成 by 吉村
 * @version  Rev 24.1.26  V2A9-862 FC請求の適格請求書対応（２次）（s-1264）by 横尾
 */
?>

<div id="layerContainer_loadLayerSeikyuDetail">
    <div class="flexbox-space-between">
        <div class="title-main">請求項目詳細設定</div>
        <div>
            <div id="actionCloseLayer_loadLayerSeikyuDetail" class="layer-closer-2 layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <?php /*▼▼▼ メッセージ表示ブロック ▼▼▼*/ ?>
    <div id="messageContainer_loadLayerSeikyuDetail" class="display-none">
        <div class="flexbox-center">
            <span id="messageText_loadLayerSeikyuDetail" class="notice-message"></span>
        </div>
    </div>
    <?php if ($resultCode === CODE_SUCCESSFUL): ?>
        <?php /*▼▼▼ フォーム要素本体ブロック ▼▼▼*/ ?>
        <?= $this->AspitFood->formCreate(NULL, ['id' => 'layerForm_loadLayerSeikyuDetail', 'type' => 'post']); ?>
        <div id="detailArea_loadLayerSeikyuDetail">
            <div id="actionReset_loadLayerSeikyuDetail" class="reset-criteria-button text-button">
                <?= $this->AspitFood->resetIcon(); ?>入力リセット
            </div>
            <table id="criteriaTable_loadLayerSeikyuDetail" class="criteria-table">
                <tbody>
                <?php if ($rowNumber === '0'): ?>
                    <tr>
                        <td class="criteria-cell-label" rowspan="2">請求項目</td>
                        <td>
                            <select id="seikyu_loadLayerSeikyuDetail" class="width-full">
                                <option value="0" data-item="" data-kingaku="" data-meisai-kubun="" data-tax-rate="">その他請求項目</option>
                                <?php foreach ($seikyuItemList as $item): ?>
                                    <option value="<?= $item['行番号'] ?>"
                                            data-item="<?= h($item['請求内容']) ?>"
                                            data-kingaku="<?= $item['請求金額'] ?>"
                                            data-meisai-kubun="<?= $item['明細区分'] ?>"
                                            data-tax-rate="<?= $item['税率区分'] ?>">
                                        <?= h($item['請求内容']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                    </tr>
                    <tr>
                        <td>
                            <?= $this->AspitFood->text('seikyuItem', 50, ['id' => 'seikyuItem_loadLayerSeikyuDetail', 'class' => 'width-full']); ?>
                        </td>
                    </tr>
                <?php else: ?>
                    <tr>
                        <td class="criteria-cell-label">請求項目</td>
                        <td>
                            <?= h($detailData['請求項目']) ?>
                        </td>
                    </tr>
                <?php endif; ?>
                <tr>
                    <td class="criteria-cell-label">日付</td>
                    <td>
                        <?= $this->AspitFood->select('targetDate', $targetDateList, ['id' => 'targetDate_loadLayerSeikyuDetail', 'val' => $detailData['日付']]); ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">店舗名</td>
                    <td>
                        <?php if ($seikyuUnit === '0'): ?>
                            <?= $this->AspitFood->select('tenpo', $tenpoList, ['id' => 'tenpo_loadLayerSeikyuDetail', 'class' => 'width-full', 'val' => $detailData['企業店舗']]); ?>
                        <?php else: ?>
                            <?= h($tenpoName) ?>
                        <?php endif; ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">請求<?= h($taxCalcMethodName) ?>金額</td>
                    <td>
                        <?php
                        $seikyuKingakuDefault = ($rowNumber === '0') ? '' : number_format((int)$detailData['請求金額']);
                        ?>
                        <?= $this->AspitFood->text('seikyuKingaku', 10, ['id' => 'seikyuKingaku_loadLayerSeikyuDetail', 'class' => 'numeric-10', 'val' => $seikyuKingakuDefault, 'data-name' => "請求{$taxCalcMethodName}金額"]); ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">区分</td>
                    <td>
                        <?php if ($rowNumber === '0'): ?>
                            <?= $this->AspitFood->radio('meisaiKubun', SeikyuMeisaiKubun::getList(), ['class' => 'meisai-kubun', 'val' => $detailData['明細区分']]); ?>
                        <?php else: ?>
                            <?= h($detailData['明細区分名称']) ?>
                        <?php endif; ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">税率区分</td>
                    <td>
                        <?php if ($rowNumber === '0'): ?>
                            <?= $this->AspitFood->radio('taxRateKubun', TaxRateKubun::getList(), ['class' => 'tax-rate-kubun', 'val' => $detailData['税率区分']]); ?>
                        <?php else: ?>
                            <?= h($detailData['税率区分名称']) ?>
                        <?php endif; ?>
                    </td>
                </tr>
                </tbody>
            </table>
            <div class="flexbox-flex-end">
                <div class="text-button command-important command-button" id="actionInsert_loadLayerSeikyuDetail">
                    設定
                </div>
            </div>
        </div>
        <input type="hidden" name="createDateTime" value="<?= h($createDateTime) ?>"/>
        <input type="hidden" name="headerRowNumber" value="<?= h($headerRowNumber) ?>"/>
        <input type="hidden" name="rowNumber" value="<?= h($rowNumber) ?>"/>
        <?= $this->AspitFood->formEnd(); ?>
    <?php endif; ?>
</div>
<input type="hidden" id="resultCode_loadLayerSeikyuDetail" value="<?= h($resultCode) ?>"/>
