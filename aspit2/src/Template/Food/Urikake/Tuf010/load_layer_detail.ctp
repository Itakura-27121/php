<?php
//インポート
use App\View\AspitFoodView;

/**
 * 「売掛照合」の詳細レイヤのCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $requestData
 * @var array         $headerData
 * @var array         $settingList
 * @var boolean       $shukkaCorrect
 * @var boolean       $isanClearing
 * @version  Rev 24.10.10 V2A9-1056 売掛照合と買掛照合のPHP化対応（s-1333） 新規作成 by 森口・高柳
 */
?>

<div id="layerContainer_loadLayerDetail">
    <div class="flexbox-space-between">
        <div class="title-main">売掛明細照合</div>
        <div class="flexbox-flex-end">
            <div id="commandGotoTjf060_loadLayerDetail"
                 class="command-button text-button <?= $shukkaCorrect ? '' : 'display-none' ?>">
                出荷訂正
            </div>
            <div id="commandIsanClearing_loadLayerDetail"
                 class="command-button text-button command-important <?= $isanClearing ? '' : 'display-none' ?>">
                違算消込
            </div>
            <div id="commandCloseLayer_loadLayerDetail" class="layer-closer-1 command-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <?php /*▼▼▼ メッセージ表示ブロック ▼▼▼*/ ?>
    <div id="messageContainer_loadLayerDetail" class="display-none">
        <div class="flexbox-center">
            <span id="messageText_loadLayerDetail" class="notice-message"></span>
        </div>
    </div>
    <?php if ($resultCode === CODE_SUCCESSFUL): ?>
        <?php /*▼▼▼ フォーム要素本体ブロック ▼▼▼*/ ?>
        <?= $this->AspitFood->formCreate(NULL, ['id' => 'layerForm_loadLayerDetail', 'type' => 'post']); ?>
        <div id="detailArea_loadLayerDetail">
            <table id="denpyoHeader_loadLayerDetail" class="criteria-table">
                <tbody>
                <tr>
                    <td class="criteria-cell-label">企業名</td>
                    <td class="cell-criteria-field">
                        <?= h($headerData['企業略称']); ?>
                    </td>
                    <td class="criteria-cell-label">出荷日</td>
                    <td class="cell-criteria-field">
                        <?= h($headerData['出荷日']); ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">店舗名</td>
                    <td class="cell-criteria-field">
                        <?= h($headerData['店舗名称']); ?>
                    </td>
                    <td class="criteria-cell-label">精算仕入日</td>
                    <td class="cell-criteria-field">
                        <?= h($headerData['精算仕入日']); ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">伝票番号</td>
                    <td class="cell-criteria-field table-cell-right">
                        <?= h($headerData['企業伝票番号']); ?>
                    </td>
                    <td class="criteria-cell-label">売上日</td>
                    <td class="cell-criteria-field">
                        <?= h($headerData['売上日']); ?>
                    </td>
                </tr>
                </tbody>
            </table>

            <?php if ($requestData['isChoai']): /* 帳合仕入先の場合、受注仕入先名と受注営業所名を表示する */ ?>
                <table id="choaiTable_loadLayerDetail" class="criteria-table">
                    <tbody>
                    <tr>
                        <td class="criteria-cell-label">受注仕入先名</td>
                        <td class="cell-criteria-field">
                            <?= h($headerData['受注仕入先名']); ?>
                        </td>
                        <td class="criteria-cell-label">受注営業所名</td>
                        <td class="cell-criteria-field">
                            <?= h($headerData['受注営業所名']); ?>
                        </td>
                    </tr>
                    </tbody>
                </table>
            <?php endif; ?>

            <table id="differenceKingakuTable_loadLayerDetail" class="criteria-table">
                <tbody>
                <tr>
                    <td class="criteria-cell-label">差異税抜金額(円)</td>
                    <td class="cell-criteria-field table-cell-right" id="differenceTaxExcluded">
                        <?php if ($headerData['店舗仕入単価設定区分'] !== '1' or $requestData['kingakuDisplayKubun'] !== '1'): ?>
                            <?= number_format($headerData['差異税抜金額']); ?>
                        <?php endif; ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">差異消費税(円)</td>
                    <td class="cell-criteria-field table-cell-right" id="differenceTax">
                        <?php if ($headerData['店舗仕入単価設定区分'] !== '1' or $requestData['kingakuDisplayKubun'] !== '1'): ?>
                            <?= number_format($headerData['差異消費税']); ?>
                        <?php endif; ?>
                    </td>
                </tr>
                </tbody>
            </table>

            <div id="descriptionArea">
                <div class="flexbox-flex-start">
                    <div class="denpyo-sample difference-item"></div>
                    <span class="separator">：</span>
                    <span class="detail">差異あり</span>
                </div>
            </div>

            <table id="detailTable_loadLayerDetail" class="detail-table">
                <thead>
                <tr>
                    <td class="shukka-kingaku">出荷金額</td>
                    <td class="difference-kingaku" rowspan="2">差異金額</td>
                    <td class="shokuzai-code" rowspan="2">食材コード</td>
                    <td class="shokuzai-name" rowspan="2">食材名</td>
                    <td class="kikaku" rowspan="2">規格</td>
                    <td class="shukka-amount">出荷量</td>
                    <td class="unit-name" rowspan="2">単位</td>
                    <td class="irisu" rowspan="2">入数</td>
                    <td class="shukka-tanka">出荷単価</td>
                    <td class="shukka-tax">出荷税区分</td>
                    <td class="shukka-tax-rate">出荷税率区分</td>
                </tr>
                <tr>
                    <td class="kaikake-kingaku">買掛金額</td>
                    <td class="kaikake-amount">買掛量</td>
                    <td class="kaikake-tanka">買掛単価</td>
                    <td class="kaikake-tax">買掛税区分</td>
                    <td class="kaikake-tax-rate">買掛税率区分</td>
                </tr>
                </thead>
                <tbody id="denpyoMeisaiBody">
                <?php foreach ($settingList as $key => $meisaiData): ?>
                    <tr>
                        <td class="shukka-kingaku table-cell-right" id="shukkaKingaku_<?= h($key); ?>">
                            <?php if ($headerData['店舗仕入単価設定区分'] !== '1' or $requestData['kingakuDisplayKubun'] !== '1'): ?>
                                <?= number_format($meisaiData['出荷金額']); ?>
                            <?php endif; ?>
                        </td>
                        <td class="difference-kingaku table-cell-right" rowspan="2" id="differenceKingaku_<?= h($key); ?>">
                            <?php if ($headerData['店舗仕入単価設定区分'] !== '1' or $requestData['kingakuDisplayKubun'] !== '1'): ?>
                                <?= number_format($meisaiData['差異金額']); ?>
                            <?php endif; ?>
                        </td>
                        <td class="shokuzai-code" rowspan="2">
                            <?= h($meisaiData['企業食材CD']); ?>
                        </td>
                        <td class="shokuzai-name" rowspan="2">
                            <?= h($meisaiData['企業食材名称']); ?>
                        </td>
                        <td class="kikaku" rowspan="2">
                            <?= h($meisaiData['規格']); ?>
                        </td>
                        <td class="shukka-amount table-cell-right" id="shukkaAmount_<?= h($key); ?>">
                            <?= number_format($meisaiData['売上数量'], 3); ?>
                        </td>
                        <td class="unit-name table-cell-center" rowspan="2">
                            <?= h($meisaiData['単位名称']); ?>
                        </td>
                        <td class="irisu table-cell-center table-cell-right" rowspan="2" id="irisu_<?= h($key); ?>">
                            <?= number_format($meisaiData['発注入数'], 3); ?>
                        </td>
                        <td class="shukka-tanka table-cell-right" id="shukkaTanka_<?= h($key); ?>">
                            <?php if ($headerData['店舗仕入単価設定区分'] !== '1' or $requestData['kingakuDisplayKubun'] !== '1'): ?>
                                <?= number_format($meisaiData['出荷単価'], 2); ?>
                            <?php endif; ?>
                        </td>
                        <td class="shukka-tax table-cell-center" id="shukkaTax_<?= h($key); ?>">
                            <?= h($meisaiData['出荷税区分']); ?>
                        </td>
                        <td class="shukka-tax-rate table-cell-center" id="shukkaTaxRate_<?= h($key); ?>">
                            <?= h($meisaiData['出荷税率区分']); ?>
                        </td>
                    </tr>
                    <tr>
                        <td class="kaikake-kingaku table-cell-right" id="kaikakeKingaku_<?= h($key); ?>">
                            <?php if ($headerData['店舗仕入単価設定区分'] !== '1' or $requestData['kingakuDisplayKubun'] !== '1'): ?>
                                <?= number_format($meisaiData['買掛金額']); ?>
                            <?php endif; ?>
                        </td>
                        <td class="kaikake-amount table-cell-right" id="kaikakeAmount_<?= h($key); ?>">
                            <?= number_format($meisaiData['仕入数量'], 3); ?>
                        </td>
                        <td class="kaikake-tanka table-cell-right" id="kaikakeTanka_<?= h($key); ?>">
                            <?php if ($headerData['店舗仕入単価設定区分'] !== '1' or $requestData['kingakuDisplayKubun'] !== '1'): ?>
                                <?= number_format($meisaiData['買掛単価'], 2); ?>
                            <?php endif; ?>
                        </td>
                        <td class="kaikake-tax table-cell-center" id="kaikakeTax_<?= h($key); ?>">
                            <?= h($meisaiData['買掛税区分']); ?>
                        </td>
                        <td class="kaikake-tax-rate table-cell-center" id="kaikakeTaxRate_<?= h($key); ?>">
                            <?= h($meisaiData['買掛税率区分']); ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?= $this->AspitFood->hidden('kigyoCode', ['val' => $headerData['企業CD']]); ?>
        <?= $this->AspitFood->hidden('denpyoNumber', ['val' => $headerData['企業伝票番号']]); ?>
        <?= $this->AspitFood->hidden('createDateTime', ['val' => $requestData['createDateTime']]); ?>
        <?= $this->AspitFood->formEnd(); ?>
    <?php endif; ?>
</div>
<input type="hidden" id="resultCode_loadLayerDetail" value="<?= h($resultCode) ?>"/>

<?php /*▼▼▼ Tjf060遷移画面用フォーム ▼▼▼*/ ?>
<?= $this->AspitFood->formCreate(null, ['id' => 'tjf060Form', 'type' => 'post', 'target' => 'windowTjf060', 'url' => '/food/juchu/tjf060']); ?>
<input type="hidden" name="motoProgramId" value="tuf010">
<input type="hidden" name="isModify" value="1">
<input type="hidden" name="kigyoCode" value="<?= $headerData['企業CD']; ?>">
<input type="hidden" name="denpyoNumber" value="<?= $headerData['企業伝票番号']; ?>">
<input type="hidden" name="isChoai" value="<?= $requestData['isChoai']; ?>">
<input type="hidden" name="juchuShiiresakiCode" value="<?= $headerData['受注仕入先CD']; ?>">
<input type="hidden" name="juchuEigyoshoCode" value="<?= $headerData['受注営業所CD']; ?>">
<input type="hidden" name="popup" value="1">
<?= $this->AspitFood->formEnd(); ?>
<?php /*▲▲▲ Tjf060遷移画面用フォーム ▲▲▲*/ ?>
