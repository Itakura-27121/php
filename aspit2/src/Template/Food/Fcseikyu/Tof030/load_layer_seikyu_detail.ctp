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
 * @var array         $settingList
 * @version  Rev 23.6.26  V2A9-72 FC請求の適格請求書対応（s-1017） 新規作成 by 吉村
 */

$rowNumber = 0;
$targetDateList = [
    '2023/06/01' => '2023/06/01(木)',
    '2023/06/02' => '2023/06/02(金)',
    '2023/06/03' => '2023/06/03(土)',
    '2023/06/99' => '2023年06月',
];

$taxCalcMethodName = '税抜';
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
            <table id="criteriaTable_loadLayerSeikyuDetail" class="criteria-table">
                <tbody>
                <?php if ($rowNumber === 0): ?>
                    <tr>
                        <td class="criteria-cell-label" rowspan="2">請求項目</td>
                        <td>
                            <select id="seikyu_loadLayerSeikyuDetail" class="width-full">
                                <option value="0" data-item="" data-kingaku="" data-meisai-kubun="" data-tax-rate="">その他請求項目</option>
                                <option value="1" data-item="請求項目Ａ" data-kingaku="123,456" data-meisai-kubun="0" data-tax-rate="0">
                                    請求項目Ａ
                                </option>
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
                            <?= h('ＮＮＮＮＮＮＮＮ') ?>
                        </td>
                    </tr>
                <?php endif; ?>
                <tr>
                    <td class="criteria-cell-label">日付</td>
                    <td>
                        <?= $this->AspitFood->select('targetDate', $targetDateList, ['id' => 'targetDate_loadLayerSeikyuDetail', 'val' => '2023/06/99']); ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">店舗名</td>
                    <td>
                        <?= $this->AspitFood->select('tenpoCode', [''], ['id' => 'tenpoCode_loadLayerSeikyuDetail', 'class' => 'width-full', 'val' => '']); ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">請求<?= h($taxCalcMethodName) ?>金額</td>
                    <td>
                        <?= $this->AspitFood->text('seikyuKingaku', 10, ['id' => 'seikyuKingaku_loadLayerSeikyuDetail', 'class' => 'numeric-10', 'val' => '0']); ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">区分</td>
                    <td>
                        <?= $this->AspitFood->radio('meisaiKubun', SeikyuMeisaiKubun::getList(), ['class' => 'meisai-kubun', 'val' => SeikyuMeisaiKubun::NORMAL]); ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">税率区分</td>
                    <td>
                        <?= $this->AspitFood->radio('taxRateKubun', TaxRateKubun::getList(), ['class' => 'tax-rate-kubun', 'val' => TaxRateKubun::STANDARD]); ?>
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
        <?= $this->AspitFood->formEnd(); ?>
    <?php endif; ?>
</div>
<input type="hidden" id="resultCode_loadLayerSeikyuDetail" value="<?= h($resultCode) ?>"/>
