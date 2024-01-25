<?php
//インポート
use App\Common\Enum\Food\Master\TaxRateKubun;
use App\View\AspitFoodView;

/**
 * 「FC管理マスタ」のFC管理マスタ個別請求_店舗設定レイヤのCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 *  ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var string        $tenpoCode
 * @var string        $tenpoName
 * @var string        $fcSeeKigyoName
 * @var array         $fcKanriList
 * @var array         $fcSeikyuSettingList
 * @version  Rev 24.1.22  V2A9-862 FC請求の適格請求書対応（２次）（s-1264）新規作成 by 阿部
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

<div id="layerContainer_loadLayerFcKanriMasterFcTenpoConfig" class="base-color-border">
    <div class="flexbox-space-between">
        <div class="title-main">ＦＣ管理マスタ設定（店舗設定）</div>
        <div>
            <!-- TODO レイヤの階層-->
            <div id="actionCloseLayer_loadLayerFcKanriMasterFcTenpoConfig" class="layer-closer-3 layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <?php /*▼▼▼ メッセージ表示ブロック ▼▼▼*/ ?>
    <div id="messageContainer_loadLayerFcKanriMasterFcTenpoConfig"
    " class="display-none">
    <div class="flexbox-center">
        <span id="messageText_loadLayerFcKanriMasterFcTenpoConfig" class="notice-message"></span>
    </div>
</div>
<?php if ($resultCode === CODE_SUCCESSFUL): ?>
    <?php /*▼▼▼ フォーム要素本体ブロック ▼▼▼*/ ?>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'layerForm_loadLayerFcKanriMasterFcTenpoConfig', 'type' => 'post']); ?>
    <div id="detailArea_loadLayerFcKanriMasterFcTenpoConfig">
        <div id="actionResetCriteria_loadLayerFcKanriMasterFcTenpoConfig" class="reset-criteria-button text-button">
            <?= $this->AspitFood->resetIcon(); ?>入力リセット
        </div>
        <table id="criteriaTable_loadLayerFcKanriMasterFcTenpoConfig" class="criteria-table">
            <tbody>
            <tr>
                <td class="criteria-cell-label">店舗コード</td>
                <td colspan="<?= $colspan; ?>">
                    <?= h($tenpoCode); ?>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">店舗名称</td>
                <td colspan="<?= $colspan; ?>">
                    <?= h($tenpoName); ?>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">FCｼﾞｰ企業</td>
                <td colspan="<?= $colspan; ?>">
                    <?= h($fcSeeKigyoName); ?>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label center-text" colspan="7">
                    請求書情報設定
                </td>
            </tr>
            <tr>
                <!-- TODO 表示制御-->
                <td class="criteria-cell-label">請求書情報設定使用区分</td>
                <td colspan="<?= $colspan; ?>">
                    <div class="flexbox-flex-start">
                        <?php
                        $configUseOptions = [
                            '0' => '企業設定を使用する',
                            '1' => '店舗設定を使用する',
                        ];
                        ?>
                        <?= $this->AspitFood->radio('seikyuInfoUseOptions', $configUseOptions, ['val' => $fcKanriList['請求書情報設定使用区分']]); ?>
                    </div>
                </td>
            </tr>

            <tr>
                <td class="criteria-cell-label">請求書名称</td>
                <td colspan="<?= $colspan; ?>">
                    <div class="<?= h($divClass); ?>">
                        <?= $this->AspitFood->text('seikyuName', 50, ['id' => 'seikyuName_loadLayerFcKanriMasterFcTenpoConfig', 'class' => 'width-full', 'val' => $fcKanriList['請求書名称']]); ?>
                    </div>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">請求先郵便番号</td>
                <td colspan="<?= $colspan; ?>">
                    <?= $this->AspitFood->text('seikyuSakiPostalCode', 8, ['id' => 'seikyuSakiPostalCode_loadLayerFcKanriMasterFcTenpoConfig', 'class' => 'alphabet', 'val' => $fcKanriList['請求先郵便番号']]); ?>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">請求先住所１</td>
                <td colspan="<?= $colspan; ?>">
                    <div class="<?= h($divClass); ?>">
                        <?= $this->AspitFood->text('seikyuSakiAddress1', 50, ['id' => 'seikyuSakiAddress1_loadLayerFcKanriMasterFcTenpoConfig', 'class' => 'width-full', 'val' => $fcKanriList['請求先住所１']]); ?>
                    </div>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">請求先住所２</td>
                <td colspan="<?= $colspan; ?>">
                    <div class="<?= h($divClass); ?>">
                        <?= $this->AspitFood->text('seikyuSakiAddress2', 50, ['id' => 'seikyuSakiAddress2_loadLayerFcKanriMasterFcTenpoConfig', 'class' => 'width-full', 'val' => $fcKanriList['請求先住所２']]); ?>
                    </div>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">請求先担当者</td>
                <td colspan="<?= $colspan; ?>">
                    <div class="<?= h($divClass); ?>">
                        <?= $this->AspitFood->text('seikyuSakiStaff', 50, ['id' => 'seikyuSakiStaff_loadLayerFcKanriMasterFcTenpoConfig', 'class' => 'width-full', 'val' => $fcKanriList['請求先担当者']]); ?>
                    </div>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">請求先電話番号</td>
                <td colspan="<?= $colspan; ?>">
                    <?= $this->AspitFood->text('seikyuSakiTel', 13, ['id' => 'seikyuSakiTel_loadLayerFcKanriMasterFcTenpoConfig', 'class' => 'alphabet', 'val' => $fcKanriList['請求先電話番号']]); ?>
                    （例）999-999-9999
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">請求先FAX番号</td>
                <td colspan="<?= $colspan; ?>">
                    <?= $this->AspitFood->text('seikyuSakiFax', 13, ['id' => 'seikyuSakiFax_loadLayerFcKanriMasterFcTenpoConfig', 'class' => 'alphabet', 'val' => $fcKanriList['請求先FAX番号']]); ?>
                    （例）999-999-9999
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label center-text" colspan="7">
                    ロイヤリティ設定
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">ロイヤリティ設定使用区分</td>
                <td colspan="<?= $colspan; ?>">
                    <div class="flexbox-flex-start">
                        <?= $this->AspitFood->radio('royaltyUseOptions', $configUseOptions, ['val' => $fcKanriList['ﾛｲﾔﾘﾃｨ設定使用区分']]); ?>
                    </div>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">ロイヤリティ掛率</td>
                <td colspan="<?= $colspan; ?>">
                    <div class="flexbox-flex-start">
                        <div id="royaltyRateAreaFcTenpoConfig">
                            <?php if ($this->isPc()): ?>
                                <?= $this->AspitFood->text('royaltyRate', 6, ['id' => 'royaltyRate_loadLayerFcKanriMasterFcTenpoConfig', 'class' => 'numeric-6 text-rate', 'val' => $rateFormat($fcKanriList['ﾛｲﾔﾘﾃｨ掛率'])]); ?>
                                ％
                                <span class="attention-label">※０％が設定されている場合はロイヤリティの計算は行われません</span>
                            <?php else: ?>
                                <?php /* ソフトウェアキーボード */ ?>
                                <div class="software-keyboard-area">
                                    <div id="royaltyRate_loadLayerFcKanriMasterFcTenpoConfig_div"
                                         class="number-text"><?= h($rateFormat($fcKanriList['ﾛｲﾔﾘﾃｨ掛率'])); ?></div>
                                    <?= $this->AspitFood->hidden('royaltyRate', ['id' => 'royaltyRate_loadLayerFcKanriMasterFcTenpoConfig', 'class' => 'text-rate', 'val' => $rateFormat($fcKanriList['ﾛｲﾔﾘﾃｨ掛率'])]); ?>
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
                        <?= $this->AspitFood->text('royaltyMaxKingaku', 13, ['id' => 'royaltyMaxKingaku_loadLayerFcKanriMasterFcTenpoConfig', 'class' => 'numeric-13 text-kingaku', 'val' => $kingakuFormat($fcKanriList['ﾛｲﾔﾘﾃｨ上限金額'])]); ?>
                        円
                        <span id="royaltyMaxKingakuLabelFcTenpoConfig"></span>
                    <?php else: ?>
                        <?php /* ソフトウェアキーボード */ ?>
                        <div class="software-keyboard-area">
                            <div id="royaltyMaxKingaku_loadLayerFcKanriMasterFcTenpoConfig_div"
                                 class="number-text"><?= $kingakuFormat($fcKanriList['ﾛｲﾔﾘﾃｨ上限金額']); ?></div>
                            <?= $this->AspitFood->hidden('royaltyMaxKingaku', ['id' => 'royaltyMaxKingaku_loadLayerFcKanriMasterFcTenpoConfig', 'class' => 'text-kingaku', 'val' => $kingakuFormat($fcKanriList['ﾛｲﾔﾘﾃｨ上限金額'])]); ?>
                            円
                            <span id="royaltyMaxKingakuLabelFcTenpoConfig"></span>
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
                        <?= $this->AspitFood->text('royaltyMinKingaku', 13, ['id' => 'royaltyMinKingaku_loadLayerFcKanriMasterFcTenpoConfig', 'class' => 'numeric-13 text-kingaku', 'val' => $kingakuFormat($fcKanriList['ﾛｲﾔﾘﾃｨ下限金額'])]); ?>
                        円
                        <span id="royaltyMinKingakuLabelFcTenpoConfig"></span>
                    <?php else: ?>
                        <?php /* ソフトウェアキーボード */ ?>
                        <div class="software-keyboard-area">
                            <div id="royaltyMinKingaku_loadLayerFcKanriMasterFcTenpoConfig_div"
                                 class="number-text"><?= h($kingakuFormat($fcKanriList['ﾛｲﾔﾘﾃｨ下限金額'])); ?></div>
                            <?= $this->AspitFood->hidden('royaltyMinKingaku', ['id' => 'royaltyMinKingaku_loadLayerFcKanriMasterFcTenpoConfig', 'class' => 'text-kingaku', 'val' => $kingakuFormat($fcKanriList['ﾛｲﾔﾘﾃｨ下限金額'])]); ?>
                            円
                            <span id="royaltyMinKingakuLabelFcTenpoConfig"></span>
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
                    <?= $this->AspitFood->select('royaltyGetsudo', $royaltyGetsudoOptions, ['id' => 'royaltyGetsudo_loadLayerFcKanriMasterFcTenpoConfig', 'val' => $fcKanriList['ﾛｲﾔﾘﾃｨ対象月度']]); ?>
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
                    <?php
                    $hasuDigitOptions = [
                        '1' => '1円',
                        '2' => '10円',
                        '3' => '100円',
                    ];
                    ?>
                    <?= $this->AspitFood->radio('royaltyHasuDigit', $hasuDigitOptions, ['val' => $fcKanriList['ﾛｲﾔﾘﾃｨ端数桁数']]); ?>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">ロイヤリティ端数処理</td>
                <td colspan="<?= $colspan; ?>">
                    <?php
                    $hasuShoriOptions = [
                        '1' => '四捨五入',
                        '0' => '切捨',
                        '2' => '切上',
                    ];
                    ?>
                    <?= $this->AspitFood->radio('royaltyHasuShori', $hasuShoriOptions, ['val' => $fcKanriList['ﾛｲﾔﾘﾃｨ端数処理区分']]); ?>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label center-text" colspan="7">
                    個別請求設定
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">個別請求設定使用区分</td>
                <td colspan="<?= $colspan; ?>">
                    <div class="flexbox-flex-start">
                        <?= $this->AspitFood->radio('eachSeikyuSettingUseOptions', $configUseOptions, ['val' => $fcSeikyuSettingList[1]['個別請求設定使用区分']]); ?>
                    </div>
                </td>
            </tr>
            <tr id="theadEachSeikyuSettingFcTenpoConfig" class="each-seikyu-setting">
                <td class="criteria-cell-label">個別請求</td>
                <td class="criteria-cell-label">項目名</td>
                <td class="criteria-cell-label"><span id="kingakuLabelFcTenpoConfig"></span>金額</td>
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
                '0' => '日',
                '1' => '月',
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
            <?php for ($idx = 1; $idx <= 10; $idx++): ?>
                <?php $row = $fcSeikyuSettingList[$idx]; ?>
                <tr class="each-seikyu-setting">
                    <td class="criteria-cell-label"><?= h('請求金額' . $idx); ?></td>
                    <td>
                        <div class="<?= h($divClass); ?>">
                            <?= $this->AspitFood->text('columnName_' . $idx, 50, ['id' => 'columnName_loadLayerFcKanriMasterFcTenpoConfig_' . $idx, 'class' => 'width-full', 'val' => $row['請求内容']]); ?>
                        </div>
                    </td>
                    <td>
                        <?php if ($this->isPc()): ?>
                            <?= $this->AspitFood->text('kingaku_' . $idx, 13, ['id' => 'kingaku_loadLayerFcKanriMasterFcTenpoConfig_' . $idx, 'class' => 'numeric-13 text-kingaku', 'val' => $kingakuFormat($row['請求金額'])]); ?>
                        <?php else: ?>
                            <?php /* ソフトウェアキーボード */ ?>
                            <div class="software-keyboard-area">
                                <div id="kingaku_loadLayerFcKanriMasterFcTenpoConfig_<?= h($idx); ?>_div"
                                     class="number-text width-full"><?= h($kingakuFormat($row['請求金額'])); ?></div>
                                <?= $this->AspitFood->hidden('kingaku_' . $idx, ['id' => 'kingaku_loadLayerFcKanriMasterFcTenpoConfig_' . $idx, 'class' => 'text-kingaku', 'val' => $kingakuFormat($row['請求金額'])]); ?>
                            </div>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?= $this->AspitFood->select('seikyuKubun_' . $idx, $seikyuKubunOptions, ['id' => 'seikyuKubun_loadLayerFcKanriMasterFcTenpoConfig_' . $idx, 'val' => $row['請求区分']]); ?>
                    </td>
                    <td>
                        <?= $this->AspitFood->select('occurUnit_' . $idx, $occurUnitOptions, ['id' => 'occurUnit_loadLayerFcKanriMasterFcTenpoConfig_' . $idx, 'val' => $row['発生区分']]); ?>
                    </td>
                    <td>
                        <?= $this->AspitFood->select('meisaiKubun_' . $idx, $meisaiKubunOptions, ['id' => 'meisaiKubun_loadLayerFcKanriMasterFcTenpoConfig_' . $idx, 'val' => $row['明細区分']]); ?>
                    </td>
                    <td>
                        <?= $this->AspitFood->select('taxRateKubun_' . $idx, $taxRateKubunOptions, ['id' => 'taxRateKubun_loadLayerFcKanriMasterFcTenpoConfig_' . $idx, 'val' => $row['税率区分']]); ?>
                    </td>
                </tr>
            <?php endfor; ?>
            </tbody>
        </table>
        <div class="flexbox-flex-end">
            <div class="text-button command-important command-button" id="actionUpdate_loadLayerFcKanriMasterFcTenpoConfig">
                更新
            </div>
        </div>
    </div>
    <?= $this->AspitFood->formEnd(); ?>
<?php endif; ?>
<input type="hidden" id="resultCode_loadLayerFcKanriMasterFcTenpoConfig" value="<?= h($resultCode) ?>"/>
