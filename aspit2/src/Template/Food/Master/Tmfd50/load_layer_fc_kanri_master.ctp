<?php
//インポート
use App\Common\Enum\Food\ExistsFilter;
use App\Common\Enum\Food\Master\TaxRateKubun;
use App\View\AspitFoodView;

/**
 * 「FC管理マスタ」のFC管理マスタメンテレイヤのCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $settingList
 * @version  Rev 20.5.21  No.72 FC請求の適格請求書対応（s-1017） 新規作成 by 川村
 */
$colspan = 6;
?>

<div id="layerContainer_loadLayerFcKanriMaster" class="base-color-border">
    <div class="flexbox-space-between">
        <div class="title-main">ＦＣ管理マスタ設定</div>
        <div>
            <div id="actionCloseLayer_loadLayerFcKanriMaster" class="layer-closer-1 layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <?php /*▼▼▼ メッセージ表示ブロック ▼▼▼*/ ?>
    <div id="messageContainer_loadLayerFcKanriMaster" class="display-none">
        <div class="flexbox-center">
            <span id="messageText_loadLayerFcKanriMaster" class="notice-message"></span>
        </div>
    </div>
    <?php if ($resultCode === CODE_SUCCESSFUL): ?>
        <?php /*▼▼▼ フォーム要素本体ブロック ▼▼▼*/ ?>
        <?= $this->AspitFood->formCreate(NULL, ['id' => 'layerForm_loadLayerFcKanriMaster', 'type' => 'post']); ?>
        <div id="actionResetCriteria_loadLayerFcKanriMaster" class="reset-criteria-button text-button">
            <?= $this->AspitFood->resetIcon(); ?>入力リセット
        </div>
        <div id="detailArea_loadLayerFcKanriMaster">
            <table id="criteriaTable_loadLayerFcKanriMaster" class="criteria-table">
                <tbody>
                <tr>
                    <td class="criteria-cell-label">FCｼﾞｰ企業</td>
                    <td colspan="<?= $colspan; ?>">
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">請求書名称</td>
                    <td colspan="<?= $colspan; ?>">
                        <?= $this->AspitFood->text('seikyuName', 50, ['id' => 'seikyuName_loadLayerFcKanriMaster', 'class' => 'width-full']); ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">請求先郵便番号</td>
                    <td colspan="<?= $colspan; ?>">
                        <?= $this->AspitFood->text('seikyuSakiPostalCode', 8, ['id' => 'seikyuSakiPostalCode_loadLayerFcKanriMaster', 'class' => 'alphabet']); ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">請求先住所１</td>
                    <td colspan="<?= $colspan; ?>">
                        <?= $this->AspitFood->text('seikyuSakiAddress1', 50, ['id' => 'seikyuSakiAddress1_loadLayerFcKanriMaster', 'class' => 'width-full']); ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">請求先住所２</td>
                    <td colspan="<?= $colspan; ?>">
                        <?= $this->AspitFood->text('seikyuSakiAddress2', 50, ['id' => 'seikyuSakiAddress2_loadLayerFcKanriMaster', 'class' => 'width-full']); ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">請求先担当者</td>
                    <td colspan="<?= $colspan; ?>">
                        <?= $this->AspitFood->text('seikyuSakiStaff', 50, ['id' => 'seikyuSakiStaff_loadLayerFcKanriMaster', 'class' => 'width-full']); ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">請求先電話番号</td>
                    <td colspan="<?= $colspan; ?>">
                        <?= $this->AspitFood->text('seikyuSakiTel', 13, ['id' => 'seikyuSakiTel_loadLayerFcKanriMaster', 'class' => 'alphabet']); ?>
                        （例）999-999-9999
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">請求先ＦＡＸ番号</td>
                    <td colspan="<?= $colspan; ?>">
                        <?= $this->AspitFood->text('seikyuSakiFax', 13, ['id' => 'seikyuSakiFax_loadLayerFcKanriMaster', 'class' => 'alphabet']); ?>
                        （例）999-999-9999
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label description">請求元情報１
                        <input type="hidden" class="id" value="description_seikyuMotoInfo">
                    </td>
                    <td colspan="<?= $colspan; ?>">
                        <?= $this->AspitFood->text('seikyuMotoInfo1', 50, ['id' => 'seikyuMotoInfo1_loadLayerFcKanriMaster', 'class' => 'width-full']); ?>
                        <label>
                            <?= $this->AspitFood->checkbox('seikyuMotoInfoCheckbox1',
                                ['checked' => '0']); ?>
                            請求元情報１を太字にしたい場合はチェックを入れてください。
                        </label>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label description">請求元情報２
                        <input type="hidden" class="id" value="description_seikyuMotoInfo">
                    </td>
                    <td colspan="<?= $colspan; ?>">
                        <?= $this->AspitFood->text('seikyuMotoInfo2', 50, ['id' => 'seikyuMotoInfo2_loadLayerFcKanriMaster', 'class' => 'width-full']); ?>
                        <label>
                            <?= $this->AspitFood->checkbox('seikyuMotoInfoCheckbox2',
                                ['checked' => '0']); ?>
                            請求元情報２を太字にしたい場合はチェックを入れてください。
                        </label>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label description">請求元情報３
                        <input type="hidden" class="id" value="description_seikyuMotoInfo">
                    </td>
                    <td colspan="<?= $colspan; ?>">
                        <?= $this->AspitFood->text('seikyuMotoInfo3', 50, ['id' => 'seikyuMotoInfo3_loadLayerFcKanriMaster', 'class' => 'width-full']); ?>
                        <label>
                            <?= $this->AspitFood->checkbox('seikyuMotoInfoCheckbox3',
                                ['checked' => '0']); ?>
                            請求元情報３を太字にしたい場合はチェックを入れてください。
                        </label>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">締日</td>
                    <td colspan="<?= $colspan; ?>">
                        <?php
                        $shimeDayOptions = [];
                        for ($day = 1; $day <= 27; $day++) {
                            $shimeDayOptions[$day] = $day;
                        }
                        $shimeDayOptions[99] = '月末';
                        ?>
                        <?= $this->AspitFood->select('shimeDay', $shimeDayOptions, ['id' => 'shimeDay_loadLayerFcKanriMaster', 'val' => '99']); ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">請求サイト</td>
                    <td colspan="<?= $colspan; ?>">
                        <?php
                        $seikyuSiteOptions = [];
                        for ($month = 0; $month <= 9; $month++) {
                            switch ($month) {
                                case 0:
                                    $seikyuSiteOptions[$month] = '当月';
                                    break;
                                case 1:
                                    $seikyuSiteOptions[$month] = '翌月';
                                    break;
                                case 2:
                                    $seikyuSiteOptions[$month] = '翌々月';
                                    break;
                                default:
                                    $seikyuSiteOptions[$month] = $month . 'ヵ月後';
                            }
                        }
                        ?>
                        <?= $this->AspitFood->select('seikyuSite', $seikyuSiteOptions, ['id' => 'seikyuSite_loadLayerFcKanriMaster', 'val' => '0']); ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">支払期日</td>
                    <td colspan="<?= $colspan; ?>">
                        <?= $this->AspitFood->select('paymentDaySelect', $shimeDayOptions, ['id' => 'paymentDaySelect_loadLayerFcKanriMaster', 'val' => '99']); ?>
                        <?php
                        $paymentDayOptions = [
                            ExistsFilter::EXISTS     => '土日祝祭日前',
                            '2'                      => '土日祝祭日明け',
                            ExistsFilter::NOT_EXISTS => '土日祝祭日考慮しない',
                        ];
                        ?>
                        <?= $this->AspitFood->radio('paymentDayRadio', $paymentDayOptions, ['val' => ExistsFilter::NOT_EXISTS]); ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">
                        取引先銀行
                        *
                    </td>
                    <td colspan="<?= $colspan; ?>">
                        <div class="flexbox-flex-start">
                            <?= $this->AspitFood->select('tradeSakiBankSelect', [], ['id' => 'tradeSakiBankSelect_loadLayerFcKanriMaster']); ?>
                            <?= $this->AspitFood->text('tradeSakiBankText', 4, ['id' => 'tradeSakiBankText_loadLayerFcKanriMaster', 'class' => 'numeric-4']); ?>
                            <div id="actionSearchBank" class="normal-button text-button">
                                検索
                            </div>
                        </div>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">
                        取引先銀行支店
                        *
                    </td>
                    <td colspan="<?= $colspan; ?>">
                        <div class="flexbox-flex-start">
                            <?= $this->AspitFood->select('tradeSakiBankTenpoSelect', [], ['id' => 'tradeSakiBankTenpoSelect_loadLayerFcKanriMaster']); ?>
                            <?= $this->AspitFood->text('tradeSakiBankTenpoText', 4, ['id' => 'tradeSakiBankTenpoText_loadLayerFcKanriMaster', 'class' => 'numeric-4']); ?>
                            <div id="actionSearchBankTenpo" class="normal-button text-button">
                                検索
                            </div>
                        </div>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">
                        口座情報
                        *
                    </td>
                    <td colspan="<?= $colspan; ?>">
                        <div class="flexbox-flex-start">
                            <div>
                                <?php
                                $depositTypeOptions = [
                                    ExistsFilter::ALL        => '選択なし',
                                    ExistsFilter::NOT_EXISTS => '普通',
                                    ExistsFilter::EXISTS     => '当座',
                                ];
                                ?>
                                預金種別： <?= $this->AspitFood->select('depositType', $depositTypeOptions, ['id' => 'depositType_loadLayerFcKanriMaster', 'val' => ExistsFilter::ALL]); ?>
                            </div>
                            <div>
                                口座番号： <?= $this->AspitFood->text('accountNumber', 7, ['id' => 'accountNumber_loadLayerFcKanriMaster', 'class' => 'numeric-7']); ?>
                            </div>
                        </div>
                        <span>※振込先情報（*）の設定がない場合、企業マスタの銀行情報を請求書に出力します</span>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">
                        課金対象仕入先
                        <div id="actionOpenLayerChoiceShiiresaki" class="normal-button text-button">
                            設定変更
                        </div>
                    </td>
                    <td colspan="<?= $colspan; ?>">
                        <?= $this->AspitFood->select('shiiresaki', [], ['id' => 'shiiresaki_loadLayerFcKanriMaster', 'size' => '4', 'multiple' => 'true']); ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">残高管理</td>
                    <td colspan="<?= $colspan; ?>">
                        <?php
                        $balanceKanriOptions = [
                            ExistsFilter::EXISTS     => '有',
                            ExistsFilter::NOT_EXISTS => '無',
                        ];
                        ?>
                        <?= $this->AspitFood->radio('balanceKanri', $balanceKanriOptions, ['val' => ExistsFilter::EXISTS]); ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">請求書出力方法</td>
                    <td colspan="<?= $colspan; ?>">
                        <?php
                        $outputTypeOptions = [
                            ExistsFilter::EXISTS => '一括出力',
                            '2'                  => '仕入分とその他を分割して出力',
                        ];
                        ?>
                        <?= $this->AspitFood->radio('outputType', $outputTypeOptions, ['val' => ExistsFilter::EXISTS]); ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">請求消費税計算方法</td>
                    <td colspan="<?= $colspan; ?>">
                        <?php
                        $taxCalculateMethodOptions = [
                            ExistsFilter::EXISTS => '税抜金額の積み上げ',
                            '2'                  => '税込金額の積み上げ',
                        ];
                        ?>
                        <?= $this->AspitFood->radio('taxCalculateMethod', $taxCalculateMethodOptions, ['val' => ExistsFilter::EXISTS]); ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">請求消費税端数処理</td>
                    <td colspan="<?= $colspan; ?>">
                        <?php
                        $hasuShoriOptions = [
                            ExistsFilter::NOT_EXISTS => '切捨',
                            ExistsFilter::EXISTS     => '四捨五入',
                            '2'                      => '切上',
                        ];
                        ?>
                        <?= $this->AspitFood->radio('hasuShori', $hasuShoriOptions, ['val' => ExistsFilter::EXISTS]); ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">仕入分消費税計算単位</td>
                    <td colspan="<?= $colspan; ?>">
                        <?php
                        $taxCalculateUnitOptions = [
                            ExistsFilter::EXISTS => '請求単位',
                            '2'                  => '伝票単位',
                        ];
                        ?>
                        <?= $this->AspitFood->radio('taxCalculateUnit', $taxCalculateUnitOptions, ['val' => ExistsFilter::EXISTS]); ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">仕入分合計端数桁</td>
                    <td colspan="<?= $colspan; ?>">
                        <?php
                        $hasuDigitOptions = [
                            ExistsFilter::EXISTS => '1円',
                            '2'                  => '10円',
                            '3'                  => '100円',
                        ];
                        ?>
                        <?= $this->AspitFood->radio('sumHasuDigit', $hasuDigitOptions, ['val' => ExistsFilter::EXISTS]); ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">仕入分合計端数処理</td>
                    <td colspan="<?= $colspan; ?>">
                        <?= $this->AspitFood->radio('sumHasuShori', $hasuShoriOptions, ['val' => ExistsFilter::EXISTS]); ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">ロイヤリティ掛率</td>
                    <td colspan="<?= $colspan; ?>">
                        <div class="flexbox-flex-start">
                            <div>
                                <?= $this->AspitFood->text('royaltyRate', 6, ['id' => 'royaltyRate_loadLayerFcKanriMaster', 'class' => 'numeric-6']); ?>
                                ％
                            </div>
                            <span>※０％が設定されている場合はロイヤリティの計算は行われません</span>
                        </div>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">ロイヤリティ上限金額</td>
                    <td colspan="<?= $colspan; ?>">
                        <?= $this->AspitFood->text('royaltyMaxKingaku', 13, ['id' => 'royaltyMaxKingaku_loadLayerFcKanriMaster', 'class' => 'numeric-13']); ?>
                        円
                        <span id="royaltyMaxKingakuLabel"></span>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">ロイヤリティ下限金額</td>
                    <td colspan="<?= $colspan; ?>">
                        <?= $this->AspitFood->text('royaltyMinKingaku', 13, ['id' => 'royaltyMinKingaku_loadLayerFcKanriMaster', 'class' => 'numeric-13']); ?>
                        円
                        <span id="royaltyMinKingakuLabel"></span>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">ロイヤリティ対象月度</td>
                    <td colspan="<?= $colspan; ?>">
                        <?php
                        $royaltyGetsudoOptions = [
                            ExistsFilter::NOT_EXISTS => '当月',
                            ExistsFilter::EXISTS     => '前月',
                            '2'                      => '前々月',
                        ];
                        ?>
                        <?= $this->AspitFood->select('royaltyGetsudo', $royaltyGetsudoOptions, ['id' => 'royaltyGetsudo_loadLayerFcKanriMaster', 'val' => '0']); ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">ロイヤリティ対象売上</td>
                    <td colspan="<?= $colspan; ?>">
                        <?php
                        $royaltyUriageOptions = [
                            ExistsFilter::NOT_EXISTS => '総売上',
                            ExistsFilter::EXISTS     => '純売上',
                        ];
                        ?>
                        <?= $this->AspitFood->radio('royaltyUriage', $royaltyUriageOptions, ['val' => ExistsFilter::NOT_EXISTS]); ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">ロイヤリティ端数桁</td>
                    <td colspan="<?= $colspan; ?>">
                        <?= $this->AspitFood->radio('royaltyHasuDigit', $hasuDigitOptions, ['val' => ExistsFilter::EXISTS]); ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">ロイヤリティ端数処理</td>
                    <td colspan="<?= $colspan; ?>">
                        <?= $this->AspitFood->radio('royaltyHasuShori', $hasuShoriOptions, ['val' => ExistsFilter::EXISTS]); ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">個別請求</td>
                    <td class="criteria-cell-label">項目名</td>
                    <td class="criteria-cell-label"><span id="kingakuLabel"></span>金額</td>
                    <td class="criteria-cell-label">請求区分</td>
                    <td class="criteria-cell-label">発生単位</td>
                    <td class="criteria-cell-label">明細区分</td>
                    <td class="criteria-cell-label">税率区分</td>
                </tr>
                <?php
                $seikyuKubunOptions = [
                    ExistsFilter::NOT_EXISTS => '固定',
                    ExistsFilter::EXISTS     => '変動',
                ];
                $occurUnitOptions = [
                    ExistsFilter::NOT_EXISTS => '店舗/日',
                    ExistsFilter::EXISTS     => '日',
                    '2'                      => '店舗/月',
                    '3'                      => '月',
                ];
                $meisaiKubunOptions = [
                    ExistsFilter::NOT_EXISTS => '',
                    ExistsFilter::EXISTS     => '値引',
                    '2'                      => '調整',
                ];
                ?>
                <?php for ($idx = 1; $idx <= 10; $idx++): ?>
                    <tr>
                        <td class="criteria-cell-label"><?= h('請求金額' . $idx); ?></td>
                        <td>
                            <?= $this->AspitFood->text('columnName_' . $idx, 50, ['id' => 'columnName_loadLayerFcKanriMaster_' . $idx, 'class' => 'width-full']); ?>
                        </td>
                        <td>
                            <?= $this->AspitFood->text('kingaku_' . $idx, 13, ['id' => 'kingaku_loadLayerFcKanriMaster_' . $idx, 'class' => 'numeric-13']); ?>
                        </td>
                        <td>
                            <?= $this->AspitFood->select('seikyuKubun_' . $idx, $seikyuKubunOptions, ['id' => 'seikyuKubun_loadLayerFcKanriMaster_' . $idx, 'val' => ExistsFilter::NOT_EXISTS]); ?>
                        </td>
                        <td>
                            <?= $this->AspitFood->select('occurUnit_' . $idx, $occurUnitOptions, ['id' => 'occurUnit_loadLayerFcKanriMaster_' . $idx, 'val' => ExistsFilter::NOT_EXISTS]); ?>
                        </td>
                        <td>
                            <?= $this->AspitFood->select('meisaiKubun_' . $idx, $meisaiKubunOptions, ['id' => 'meisaiKubun_loadLayerFcKanriMaster_' . $idx, 'val' => ExistsFilter::NOT_EXISTS]); ?>
                        </td>
                        <td>
                            <?= $this->AspitFood->select('taxRateKubun_' . $idx, TaxRateKubun::getList(), ['id' => 'taxRateKubun_loadLayerFcKanriMaster_' . $idx, 'val' => TaxRateKubun::REDUCED]); ?>
                        </td>
                    </tr>
                <?php endfor; ?>
                </tbody>
            </table>
            <div class="flexbox-flex-end">
                <div class="text-button command-important command-button" id="actionUpdate_loadLayerFcKanriMaster">
                    更新
                </div>
            </div>
        </div>
        <?= $this->AspitFood->formEnd(); ?>
    <?php endif; ?>
</div>
<input type="hidden" id="resultCode_loadLayerFcKanriMaster" value="<?= h($resultCode) ?>"/>
