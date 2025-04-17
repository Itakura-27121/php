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
 * @var string        $fcSeeKigyoName
 * @var array         $fcKanriList
 * @var array         $fcSeikyuSettingList
 * @var array         $shiiresakiOptions
 * @var array         $selectedOptions
 * @version  Rev 23.6.16  No.72 FC請求の適格請求書対応（s-1017） 新規作成 by 鷺山
 * @version  Rev 24.1.22  V2A9-862 FC請求の適格請求書対応（２次）（s-1264） by 阿部
 * @version  Rev 25.4.14  V2A9-1105 スマートフォン・タブレット端末のAndroid14対応（s-1366 by メーダーヴィ
 */

//・タブレット起動時、テキスト要素が<td>要素からはみ出さないための対応。
//  <td>要素内の<input>要素に"width-full"指定。<input>タグを<div>タグで囲み、この<div>タグに"width-full"指定。
//※PC起動時は、上記だと無駄に余白が出来るため<input>要素のみ指定。
$divClass = $this->isPc() ? '' : 'width-full';

$colspan = 6;
/**
 * 掛率項目のフォーマット処理（カンマ区切りなし）。
 *
 * @param mixed $string 掛率
 * @return string フォーマット済み文字列
 */
$rateFormat = function ($string): string {
    $string = str_replace(",", "", "" . $string);
    if (is_numeric($string)) {
        return number_format((float)$string, 1, '.', '');
    } else {
        return $string;
    }
};

/**
 * 金額項目のフォーマット処理（カンマ区切り）。
 *
 * @param mixed $string 金額
 * @return string フォーマット済み文字列
 */
$kingakuFormat = function ($string): string {
    $string = str_replace(",", "", "" . $string);
    if (is_numeric($string)) {
        return number_format((float)$string);
    } else {
        return $string;
    }
};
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
        <div id="detailArea_loadLayerFcKanriMaster">
            <?= $this->AspitFood->hidden('fcKanri2023RegisterFlg', ['val' => $fcKanriList['FC管理2023登録済フラグ']]); ?>
            <div id="actionResetCriteria_loadLayerFcKanriMaster" class="reset-criteria-button text-button">
                <?= $this->AspitFood->resetIcon(); ?>入力リセット
            </div>
            <table id="criteriaTable_loadLayerFcKanriMaster" class="criteria-table">
                <tbody>
                <tr>
                    <td class="criteria-cell-label">FCｼﾞｰ企業</td>
                    <td colspan="<?= $colspan; ?>">
                        <?= h($fcSeeKigyoName); ?>
                    </td>
                </tr>

                <tr>
                    <td class="criteria-cell-label">請求書出力単位</td>
                    <td colspan="<?= $colspan; ?>">
                        <div class="flexbox-flex-start">
                            <?php
                            $seikyuOutputUnitOptions = [
                                '0' => '企業単位',
                                '1' => '店舗単位',
                            ];
                            ?>
                            <?= $this->AspitFood->radio('seikyuOutputUnit', $seikyuOutputUnitOptions, ['val' => $fcKanriList['請求書出力単位']]); ?>
                            <div id="actionOpenLayerFcTenpoList" class="normal-button text-button">
                                店舗設定
                            </div>
                        </div>
                    </td>
                </tr>

                <tr>
                    <td class="criteria-cell-label">請求書名称</td>
                    <td colspan="<?= $colspan; ?>">
                        <div class="<?= h($divClass); ?>">
                            <?= $this->AspitFood->text('seikyuName', 50, ['id' => 'seikyuName_loadLayerFcKanriMaster', 'class' => 'width-full', 'val' => $fcKanriList['請求書名称']]); ?>
                        </div>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">請求先郵便番号</td>
                    <td colspan="<?= $colspan; ?>">
                        <?= $this->AspitFood->text('seikyuSakiPostalCode', 8, ['id' => 'seikyuSakiPostalCode_loadLayerFcKanriMaster', 'class' => 'alphabet', 'val' => $fcKanriList['請求先郵便番号']]); ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">請求先住所１</td>
                    <td colspan="<?= $colspan; ?>">
                        <div class="<?= h($divClass); ?>">
                            <?= $this->AspitFood->text('seikyuSakiAddress1', 50, ['id' => 'seikyuSakiAddress1_loadLayerFcKanriMaster', 'class' => 'width-full', 'val' => $fcKanriList['請求先住所１']]); ?>
                        </div>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">請求先住所２</td>
                    <td colspan="<?= $colspan; ?>">
                        <div class="<?= h($divClass); ?>">
                            <?= $this->AspitFood->text('seikyuSakiAddress2', 50, ['id' => 'seikyuSakiAddress2_loadLayerFcKanriMaster', 'class' => 'width-full', 'val' => $fcKanriList['請求先住所２']]); ?>
                        </div>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">請求先担当者</td>
                    <td colspan="<?= $colspan; ?>">
                        <div class="<?= h($divClass); ?>">
                            <?= $this->AspitFood->text('seikyuSakiStaff', 50, ['id' => 'seikyuSakiStaff_loadLayerFcKanriMaster', 'class' => 'width-full', 'val' => $fcKanriList['請求先担当者']]); ?>
                        </div>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">請求先電話番号</td>
                    <td colspan="<?= $colspan; ?>">
                        <?= $this->AspitFood->text('seikyuSakiTel', 13, ['id' => 'seikyuSakiTel_loadLayerFcKanriMaster', 'class' => 'alphabet', 'val' => $fcKanriList['請求先電話番号']]); ?>
                        （例）999-999-9999
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">請求先FAX番号</td>
                    <td colspan="<?= $colspan; ?>">
                        <?= $this->AspitFood->text('seikyuSakiFax', 13, ['id' => 'seikyuSakiFax_loadLayerFcKanriMaster', 'class' => 'alphabet', 'val' => $fcKanriList['請求先FAX番号']]); ?>
                        （例）999-999-9999
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label description">請求元情報１
                        <input type="hidden" class="id" value="description_seikyuMotoInfo">
                    </td>
                    <td colspan="<?= $colspan; ?>">
                        <div class="<?= h($divClass); ?>">
                            <?= $this->AspitFood->text('seikyuMotoInfo1', 50, ['id' => 'seikyuMotoInfo1_loadLayerFcKanriMaster', 'class' => 'width-full', 'val' => $fcKanriList['請求元情報１']]); ?>

                            <label>
                                <?= $this->AspitFood->checkbox('seikyuMotoInfoCheckbox1', ['checked' => $fcKanriList['項目太字ﾌﾗｸﾞ1']]); ?>
                                請求元情報１を太字にしたい場合はチェックを入れてください。
                            </label>
                        </div>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label description">請求元情報２
                        <input type="hidden" class="id" value="description_seikyuMotoInfo">
                    </td>
                    <td colspan="<?= $colspan; ?>">
                        <div class="<?= h($divClass); ?>">
                            <?= $this->AspitFood->text('seikyuMotoInfo2', 50, ['id' => 'seikyuMotoInfo2_loadLayerFcKanriMaster', 'class' => 'width-full', 'val' => $fcKanriList['請求元情報２']]); ?>
                        </div>
                        <label>
                            <?= $this->AspitFood->checkbox('seikyuMotoInfoCheckbox2', ['checked' => $fcKanriList['項目太字ﾌﾗｸﾞ2']]); ?>
                            請求元情報２を太字にしたい場合はチェックを入れてください。
                        </label>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label description">請求元情報３
                        <input type="hidden" class="id" value="description_seikyuMotoInfo">
                    </td>
                    <td colspan="<?= $colspan; ?>">
                        <div class="<?= h($divClass); ?>">
                            <?= $this->AspitFood->text('seikyuMotoInfo3', 50, ['id' => 'seikyuMotoInfo3_loadLayerFcKanriMaster', 'class' => 'width-full', 'val' => $fcKanriList['請求元情報３']]); ?>
                        </div>
                        <label>
                            <?= $this->AspitFood->checkbox('seikyuMotoInfoCheckbox3', ['checked' => $fcKanriList['項目太字ﾌﾗｸﾞ3']]); ?>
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
                        <?= $this->AspitFood->select('shimeDay', $shimeDayOptions, ['id' => 'shimeDay_loadLayerFcKanriMaster', 'val' => $fcKanriList['締日']]); ?>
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
                        <?= $this->AspitFood->select('seikyuSite', $seikyuSiteOptions, ['id' => 'seikyuSite_loadLayerFcKanriMaster', 'val' => $fcKanriList['請求ｻｲﾄ']]); ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">支払期日</td>
                    <td colspan="<?= $colspan; ?>">
                        <?= $this->AspitFood->select('paymentDaySelect', $shimeDayOptions, ['id' => 'paymentDaySelect_loadLayerFcKanriMaster', 'val' => $fcKanriList['入金予定日']]); ?>
                        <?php
                        $paymentDayOptions = [
                            '1' => '土日祝祭日前',
                            '2' => '土日祝祭日明け',
                            '0' => '土日祝祭日考慮しない',
                        ];
                        ?>
                        <?= $this->AspitFood->radio('paymentDayRadio', $paymentDayOptions, ['val' => $fcKanriList['支払区分']]); ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">
                        取引先銀行
                        *
                    </td>
                    <td colspan="<?= $colspan; ?>">
                        <div class="flexbox-flex-start">
                            <?= $this->AspitFood->select('bank', [], [
                                'class'              => 'width-full',
                                'multiple'           => false,
                                'data-default-value' => $fcKanriList['振込先銀行CD'],
                            ]); ?>
                            <?php if ($this->isPc()): ?>
                                <?= $this->AspitFood->text('tradeSakiBankText', 4, ['id' => 'tradeSakiBankText_loadLayerFcKanriMaster', 'class' => 'numeric-4']); ?>
                            <?php else: ?>
                                <?php /* ソフトウェアキーボード */ ?>
                                <div class="software-keyboard-area">
                                    <div id="tradeSakiBankText_loadLayerFcKanriMaster_div"
                                         class="number-text"></div>
                                    <?= $this->AspitFood->hidden('tradeSakiBankText', ['id' => 'tradeSakiBankText_loadLayerFcKanriMaster']); ?>
                                </div>
                            <?php endif; ?>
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
                            <?= $this->AspitFood->select('bankBranch', [], [
                                'class'              => 'width-full',
                                'multiple'           => false,
                                'data-default-value' => $fcKanriList['振込先銀行支店CD'],
                            ]); ?>
                            <?php if ($this->isPc()): ?>
                                <?= $this->AspitFood->text('tradeSakiBankBranchText', 4, ['id' => 'tradeSakiBankBranchText_loadLayerFcKanriMaster', 'class' => 'numeric-4']); ?>
                            <?php else: ?>
                                <?php /* ソフトウェアキーボード */ ?>
                                <div class="software-keyboard-area">
                                    <div id="tradeSakiBankBranchText_loadLayerFcKanriMaster_div"
                                         class="number-text"></div>
                                    <?= $this->AspitFood->hidden('tradeSakiBankBranchText', ['id' => 'tradeSakiBankBranchText_loadLayerFcKanriMaster']); ?>
                                </div>
                            <?php endif; ?>
                            <div id="actionSearchBankBranch" class="normal-button text-button">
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
                            <div id="depositTypeArea">
                                <?php
                                $depositTypeOptions = [
                                    ExistsFilter::NOT_EXISTS => '普通',
                                    ExistsFilter::EXISTS     => '当座',
                                    ExistsFilter::ALL        => '選択なし',
                                ];
                                ?>
                                預金種別： <?= $this->AspitFood->select('depositType', $depositTypeOptions, ['id' => 'depositType_loadLayerFcKanriMaster', 'val' => $fcKanriList['預金種別']]); ?>
                            </div>
                            <div>
                                <?php if ($this->isPc()): ?>
                                    口座番号：<?= $this->AspitFood->text('accountNumber', 7, ['id' => 'accountNumber_loadLayerFcKanriMaster', 'class' => 'alphabet numeric-7', 'val' => $fcKanriList['口座番号']]); ?>
                                <?php else: ?>
                                    <?php /* ソフトウェアキーボード */ ?>
                                    <div class="software-keyboard-area flexbox-flex-start">
                                        口座番号：
                                        <div id="accountNumber_loadLayerFcKanriMaster_div"
                                             class="number-text"><?= h($fcKanriList['口座番号']); ?></div>
                                        <?= $this->AspitFood->hidden('accountNumber', ['id' => 'accountNumber_loadLayerFcKanriMaster', 'val' => $fcKanriList['口座番号']]); ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        <span class="attention-label">※振込先情報（*）の設定がない場合、企業マスタの銀行情報を請求書に出力します</span>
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
                        <?= $this->AspitFood->select('shiiresaki', $shiiresakiOptions, [
                            'id'       => 'shiiresaki_loadLayerFcKanriMaster',
                            'class'    => 'width-full',
                            'tabIndex' => '-1',
                            'size'     => '4',
                            'multiple' => 'true',
                            'value'    => $selectedOptions]); ?>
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
                        <?= $this->AspitFood->radio('balanceKanri', $balanceKanriOptions, ['val' => $fcKanriList['残高管理区分']]); ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">請求書出力方法</td>
                    <td colspan="<?= $colspan; ?>">
                        <?php
                        $outputTypeOptions = [
                            '1' => '一括出力',
                            '2' => '仕入分とその他を分割して出力',
                        ];
                        ?>
                        <?= $this->AspitFood->radio('outputType', $outputTypeOptions, ['val' => $fcKanriList['請求書出力方法']]); ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">請求消費税計算方法</td>
                    <td colspan="<?= $colspan; ?>">
                        <?php
                        $taxCalculateMethodOptions = [
                            '1' => '税抜金額の積み上げ',
                            '2' => '税込金額の積み上げ',
                        ];
                        ?>
                        <?= $this->AspitFood->radio('taxCalculateMethod', $taxCalculateMethodOptions, ['val' => $fcKanriList['請求消費税計算方法']]); ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">請求消費税端数処理</td>
                    <td colspan="<?= $colspan; ?>">
                        <?php
                        $hasuShoriOptions = [
                            '1' => '四捨五入',
                            '0' => '切捨',
                            '2' => '切上',
                        ];
                        ?>
                        <?= $this->AspitFood->radio('hasuShori', $hasuShoriOptions, ['val' => $fcKanriList['請求消費税端数処理']]); ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">仕入分消費税計算単位</td>
                    <td colspan="<?= $colspan; ?>">
                        <?php
                        $taxCalculateUnitOptions = [
                            '1' => '請求単位',
                            '2' => '伝票単位',
                        ];
                        ?>
                        <?= $this->AspitFood->radio('taxCalculateUnit', $taxCalculateUnitOptions, ['val' => $fcKanriList['仕入分消費税計算単位']]); ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">合計端数桁</td>
                    <td colspan="<?= $colspan; ?>">
                        <?php
                        $hasuDigitOptions = [
                            '1' => '1円',
                            '2' => '10円',
                            '3' => '100円',
                        ];
                        ?>
                        <?= $this->AspitFood->radio('sumHasuDigit', $hasuDigitOptions, ['val' => $fcKanriList['合計端数桁']]); ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">合計端数処理</td>
                    <td colspan="<?= $colspan; ?>">
                        <?= $this->AspitFood->radio('sumHasuShori', $hasuShoriOptions, ['val' => $fcKanriList['合計端数処理']]); ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">伝票単位</td>
                    <td colspan="<?= $colspan; ?>">
                        <?php
                        $slipUnitOptions = [
                            '0' => '明細',
                            '1' => '伝票',
                            '2' => '合計のみ',
                        ];
                        ?>
                        <?= $this->AspitFood->radio('slipUnit', $slipUnitOptions, ['val' => $fcKanriList['伝票単位']]); ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">合計出力単位</td>
                    <td colspan="<?= $colspan ?>">
                        <div>
                            <label>
                                <?= $this->AspitFood->checkbox('sumOutputUnit_date', ['checked' => $fcKanriList['合計出力単位_日付']]) ?>
                                日付
                            </label>
                            <label>
                                <?= $this->AspitFood->checkbox('sumOutputUnit_shiiresaki', ['checked' => $fcKanriList['合計出力単位_仕入先']]) ?>
                                仕入先
                            </label>
                            <label>
                                <?= $this->AspitFood->checkbox('sumOutputUnit_tenpo', ['checked' => $fcKanriList['合計出力単位_店舗']]) ?>
                                店舗
                            </label>
                        </div>
                </tr>
                <tr>
                    <td class="criteria-cell-label">改頁条件</td>
                    <td colspan="<?= $colspan ?>">
                        <div>
                            <label>
                                <?= $this->AspitFood->checkbox('pageBreak_tenpo', ['checked' => $fcKanriList['改頁条件_店舗']]) ?>
                                店舗
                            </label>
                            <label>
                                <?= $this->AspitFood->checkbox('pageBreak_shiiresaki', ['checked' => $fcKanriList['改頁条件_仕入先']]) ?>
                                仕入先
                            </label>
                            <label>
                                <?= $this->AspitFood->checkbox('pageBreak_total', ['checked' => $fcKanriList['改頁条件_最終計']]) ?>
                                最終計
                            </label>
                        </div>
                </tr>
                <tr>
                    <td class="criteria-cell-label">2頁目以降のヘッダ表示</td>
                    <td colspan="<?= $colspan; ?>">
                        <?php
                        $headerDisplayOptions = [
                            ExistsFilter::EXISTS     => '有',
                            ExistsFilter::NOT_EXISTS => '無',
                        ];
                        ?>
                        <?= $this->AspitFood->radio('headerDisplay', $headerDisplayOptions, ['val' => $fcKanriList['2行目以降のヘッダ表示']]); ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">ロイヤリティ掛率</td>
                    <td colspan="<?= $colspan; ?>">
                        <div class="flexbox-flex-start">
                            <div id="royaltyRateArea">
                                <?php if ($this->isPc()): ?>
                                    <?= $this->AspitFood->text('royaltyRate', 6, ['id' => 'royaltyRate_loadLayerFcKanriMaster', 'class' => 'numeric-6 text-rate', 'val' => $rateFormat($fcKanriList['ﾛｲﾔﾘﾃｨ掛率'])]); ?>
                                    ％
                                    <span class="attention-label">※０％が設定されている場合はロイヤリティの計算は行われません</span>
                                <?php else: ?>
                                    <?php /* ソフトウェアキーボード */ ?>
                                    <div class="software-keyboard-area">
                                        <div id="royaltyRate_loadLayerFcKanriMaster_div"
                                             class="number-text"><?= h($rateFormat($fcKanriList['ﾛｲﾔﾘﾃｨ掛率'])); ?></div>
                                        <?= $this->AspitFood->hidden('royaltyRate', ['id' => 'royaltyRate_loadLayerFcKanriMaster', 'class' => 'text-rate', 'val' => $rateFormat($fcKanriList['ﾛｲﾔﾘﾃｨ掛率'])]); ?>
                                        ％
                                        <span class="attention-label">※０％が設定されている場合はロイヤリティの計算は行われません</span>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">ロイヤリティ上限金額</td>
                    <?php if ($fcKanriList['ﾛｲﾔﾘﾃｨ上限金額'] == 0): ?>
                        <?php $fcKanriList['ﾛｲﾔﾘﾃｨ上限金額'] = ''; ?>
                    <?php endif; ?>
                    <td colspan="<?= $colspan; ?>">
                        <?php if ($this->isPc()): ?>
                            <?= $this->AspitFood->text('royaltyMaxKingaku', 13, ['id' => 'royaltyMaxKingaku_loadLayerFcKanriMaster', 'class' => 'numeric-13 text-kingaku', 'val' => $kingakuFormat($fcKanriList['ﾛｲﾔﾘﾃｨ上限金額'])]); ?>
                            円
                            <span id="royaltyMaxKingakuLabel"></span>
                        <?php else: ?>
                            <?php /* ソフトウェアキーボード */ ?>
                            <div class="software-keyboard-area">
                                <div id="royaltyMaxKingaku_loadLayerFcKanriMaster_div"
                                     class="number-text"><?= $kingakuFormat($fcKanriList['ﾛｲﾔﾘﾃｨ上限金額']); ?></div>
                                <?= $this->AspitFood->hidden('royaltyMaxKingaku', ['id' => 'royaltyMaxKingaku_loadLayerFcKanriMaster', 'class' => 'text-kingaku', 'val' => $kingakuFormat($fcKanriList['ﾛｲﾔﾘﾃｨ上限金額'])]); ?>
                                円
                                <span id="royaltyMaxKingakuLabel"></span>
                            </div>
                        <?php endif; ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">ロイヤリティ下限金額</td>
                    <?php if ($fcKanriList['ﾛｲﾔﾘﾃｨ下限金額'] == 0): ?>
                        <?php $fcKanriList['ﾛｲﾔﾘﾃｨ下限金額'] = ''; ?>
                    <?php endif; ?>
                    <td colspan="<?= $colspan; ?>">
                        <?php if ($this->isPc()): ?>
                            <?= $this->AspitFood->text('royaltyMinKingaku', 13, ['id' => 'royaltyMinKingaku_loadLayerFcKanriMaster', 'class' => 'numeric-13 text-kingaku', 'val' => $kingakuFormat($fcKanriList['ﾛｲﾔﾘﾃｨ下限金額'])]); ?>
                            円
                            <span id="royaltyMinKingakuLabel"></span>
                        <?php else: ?>
                            <?php /* ソフトウェアキーボード */ ?>
                            <div class="software-keyboard-area">
                                <div id="royaltyMinKingaku_loadLayerFcKanriMaster_div"
                                     class="number-text"><?= h($kingakuFormat($fcKanriList['ﾛｲﾔﾘﾃｨ下限金額'])); ?></div>
                                <?= $this->AspitFood->hidden('royaltyMinKingaku', ['id' => 'royaltyMinKingaku_loadLayerFcKanriMaster', 'class' => 'text-kingaku', 'val' => $kingakuFormat($fcKanriList['ﾛｲﾔﾘﾃｨ下限金額'])]); ?>
                                円
                                <span id="royaltyMinKingakuLabel"></span>
                            </div>
                        <?php endif; ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">ロイヤリティ対象月度</td>
                    <td colspan="<?= $colspan; ?>">
                        <?php
                        $royaltyGetsudoOptions = [
                            '0' => '当月',
                            '1' => '前月',
                            '2' => '前々月',
                        ];
                        ?>
                        <?= $this->AspitFood->select('royaltyGetsudo', $royaltyGetsudoOptions, ['id' => 'royaltyGetsudo_loadLayerFcKanriMaster', 'val' => $fcKanriList['ﾛｲﾔﾘﾃｨ対象月度']]); ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">ロイヤリティ対象売上</td>
                    <td colspan="<?= $colspan; ?>">
                        <?php
                        $royaltyUriageOptions = [
                            '0' => '総売上',
                            '1' => '純売上',
                        ];
                        ?>
                        <?= $this->AspitFood->radio('royaltyUriage', $royaltyUriageOptions, ['val' => $fcKanriList['ﾛｲﾔﾘﾃｨ対象売上']]); ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">ロイヤリティ端数桁</td>
                    <td colspan="<?= $colspan; ?>">
                        <?= $this->AspitFood->radio('royaltyHasuDigit', $hasuDigitOptions, ['val' => $fcKanriList['ﾛｲﾔﾘﾃｨ端数桁数']]); ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">ロイヤリティ端数処理</td>
                    <td colspan="<?= $colspan; ?>">
                        <?= $this->AspitFood->radio('royaltyHasuShori', $hasuShoriOptions, ['val' => $fcKanriList['ﾛｲﾔﾘﾃｨ端数処理区分']]); ?>
                    </td>
                </tr>
                <tr id="theadEachSeikyuSetting" class="each-seikyu-setting">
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
                    '0' => '固定',
                    '1' => '変動',
                ];
                $occurUnitOptions = [
                    '0' => '店舗/日',
                    '1' => '日',
                    '2' => '店舗/月',
                    '3' => '月',
                ];
                $occurUnitTenpoOptions = [
                    '0' => '店舗/日',
                    '2' => '店舗/月',
                ];
                $meisaiKubunOptions = [
                    '0' => '',
                    '1' => '値引',
                    '2' => '調整',
                    '3' => '控除',
                ];
                $taxRateKubunOptions = [
                    '0' => '',
                    '1' => TaxRateKubun::getList()[TaxRateKubun::STANDARD],
                    '2' => TaxRateKubun::getList()[TaxRateKubun::REDUCED],
                    '3' => '非課税',
                    '4' => '不課税',
                ];
                ?>
                <!-- 発生単位セレクトテンプレート-->
                <?= $this->AspitFood->select('occurUnitTemplate', $occurUnitOptions, ['class' => 'display-none']); ?>
                <?= $this->AspitFood->select('occurUnitTenpoTemplate', $occurUnitTenpoOptions, ['class' => 'display-none']); ?>

                <?php for ($idx = 1; $idx <= 10; $idx++): ?>
                    <?php $row = $fcSeikyuSettingList[$idx]; ?>
                    <tr class="each-seikyu-setting">
                        <td class="criteria-cell-label"><?= h('請求金額' . $idx); ?></td>
                        <td>
                            <div class="<?= h($divClass); ?>">
                                <?= $this->AspitFood->text('columnName_' . $idx, 50, ['id' => 'columnName_loadLayerFcKanriMaster_' . $idx, 'class' => 'width-full', 'val' => $row['請求内容']]); ?>
                            </div>
                        </td>
                        <td>
                            <?php if ($this->isPc()): ?>
                                <?= $this->AspitFood->text('kingaku_' . $idx, 13, ['id' => 'kingaku_loadLayerFcKanriMaster_' . $idx, 'class' => 'numeric-13 text-kingaku', 'val' => $kingakuFormat($row['請求金額'])]); ?>
                            <?php else: ?>
                                <?php /* ソフトウェアキーボード */ ?>
                                <div class="software-keyboard-area">
                                    <div id="kingaku_loadLayerFcKanriMaster_<?= h($idx); ?>_div"
                                         class="number-text width-full"><?= h($kingakuFormat($row['請求金額'])); ?></div>
                                    <?= $this->AspitFood->hidden('kingaku_' . $idx, ['id' => 'kingaku_loadLayerFcKanriMaster_' . $idx, 'class' => 'text-kingaku', 'val' => $kingakuFormat($row['請求金額'])]); ?>
                                </div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?= $this->AspitFood->select('seikyuKubun_' . $idx, $seikyuKubunOptions, ['id' => 'seikyuKubun_loadLayerFcKanriMaster_' . $idx, 'val' => $row['請求区分']]); ?>
                        </td>
                        <td>
                            <?= $this->AspitFood->select('occurUnit_' . $idx, $occurUnitOptions, ['id' => 'occurUnit_loadLayerFcKanriMaster_' . $idx, 'class' => "occur-unit", 'val' => $row['発生区分']]); ?>
                        </td>
                        <td>
                            <?= $this->AspitFood->select('meisaiKubun_' . $idx, $meisaiKubunOptions, ['id' => 'meisaiKubun_loadLayerFcKanriMaster_' . $idx, 'val' => $row['明細区分']]); ?>
                        </td>
                        <td>
                            <?= $this->AspitFood->select('taxRateKubun_' . $idx, $taxRateKubunOptions, ['id' => 'taxRateKubun_loadLayerFcKanriMaster_' . $idx, 'val' => $row['税率区分']]); ?>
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
