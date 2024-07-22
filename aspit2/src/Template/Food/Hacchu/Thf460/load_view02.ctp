<?php
//インポート
use App\Common\Item\PagingItem;
use App\View\AspitFoodView;

/**
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var PagingItem    $pagingData
 * @var int           $resultCode
 * @var string        $nouhinDateLabel
 * @var mixed[]       $meisaiFormData
 * @var mixed[]       $hacchuKingakuData
 * @var int           $limit
 * @var bool          $existTanaoroshiNotInputOutOfPage
 * @var bool          $existMultipleNouhinDate
 *
 * @version  Rev 23.4.10  V2A9-419 iOS16・Android12対応（s-1161） by メーダーヴィ
 * @version  Rev 24.06.17 V2A9-856 iOS17・Android13対応 by メーダーヴィ
 */

/**
 * 前日在庫数などをフォーマットする。
 *
 * @param mixed $val      フォーマットしたい値
 * @param int   $decimals 小数部桁数
 * @return string フォーマット結果
 */
$formatFunc = function ($val, int $decimals): string {
    return is_null($val) ? '' : h(number_format($val, $decimals, '.', ''));
}
?>

<?php if ($pagingData->total > 0): ?>
    <?= $this->Form->create(NULL, ['id' => 'meisaiForm', 'type' => 'post']); ?>
    <div id="hacchuInformationArea" class="flexbox-flex-start">
        <div id="hacchuTotalKingakuArea" class="base-color-text font-bold">
            発注合計金額：<span id="hacchuTotalKingakuText"><?= $hacchuKingakuData["total"] ?></span>円
        </div>
        <div id="shokuzaiTotalCountArea">
            ※現在表示されている<span id="shokuzaiTotalCountText"><?= number_format($pagingData->total) ?></span>件の食材が対象となります。
            <?= $this->AspitFood->hidden("recordTotal", ["value" => $pagingData->total]) ?>
        </div>
    </div>
    <?php if ($existMultipleNouhinDate): ?>
        <div id="messageOfMultipleNouhinDate">
            ※同一発注日で複数納品日の食材が存在します。<br>
            直近納品日以外では必要数の計算が行われませんので、手入力を行ってください。
        </div>
    <?php endif; ?>
    <div class="flexbox-flex-start pagination-area">
        <div class="flexbox-space-between pagination-area-main">
            <?= $this->AspitPaginator->create($pagingData, 'meisai_'); ?>
        </div>
        <div class="reflection-hacchu-amount-area">
            <div id="actionReflectionHacchuAmountOnlyThisPage"
                 class="request-action-button text-button reflection-only-this-page">
                このページのみ発注数に反映
            </div>
        </div>
        <div class="amount-modify-description-area">
            <span class="AmountModifyMark">＊</span>マークは未更新を表しています。
        </div>
    </div>
    <div id="detailArea">
        <?php /* ヘッダ固定に見せるためのヘッダ部分。<thead>内は続く<table id="detailTable">の<thead>と同内容とすること。 */ ?>
        <div id="detailHeaderContainer">
            <table id="detailHeader" class="detail-table">
                <thead>
                <tr>
                    <td rowspan="2" class="td-handling-end-shokuzai-mark"><?php /* ★マーク */ ?></td>
                    <td rowspan="2" class="td-shokuzai-name-kikaku">食材名【規格】</td>
                    <td rowspan="2" class="td-tanaoroshi-amount">
                        <label class="description">
                            棚卸数
                            <input type="hidden" class="id" value="description_tanaoroshiAmount">
                        </label>
                        <br/>【棚卸日：<?= h(date_create($meisaiFormData["tanaoroshiDate"])->format('m/d')) ?>】
                    </td>
                    <td rowspan="2" class="td-unit-name">
                        <?php /* 棚卸単位の項目名称 */ ?>
                        <?= h($pagingData->data[0]['棚卸入力単位'] === '1' ? '単価単位' : '発注単位') ?>
                    </td>
                    <td colspan="5">使用想定期間の</td>
                    <td rowspan="2" class="td-hacchu-amount">発注数</td>
                    <td rowspan="2" class="td-unit-name">発注単位</td>
                    <td rowspan="2" class="td-irisu">入数</td>
                    <td rowspan="2" class="td-nouhin-date"><?= h($nouhinDateLabel) ?></td>
                    <td rowspan="2" class="td-use-soutei-date">
                        <label class="description">
                            使用想定期間
                            <input type="hidden" class="id" value="description_consumeSouteiRangeDate">
                        </label>
                    </td>
                    <td rowspan="2" class="td-nouhin-date-tanka">単価</td>
                    <td rowspan="2" class="td-hacchu-kingaku">金額</td>
                    <td rowspan="2" class="td-shiiresaki-name">仕入先名</td>
                    <td rowspan="2" class="td-daibunrui-name">大分類名</td>
                    <td rowspan="2" class="td-shokuzai-code">食材コード</td>
                </tr>
                <tr>
                    <td class="td-zaiko-amount-before">
                        <label class="description">
                            前日在庫数
                            <input type="hidden" class="id" value="description_zaikoAmountDateBefore">
                        </label>
                    </td>
                    <td class="td-nyuuka-yotei-amount">
                        <label class="description">
                            入荷予定数
                            <input type="hidden" class="id" value="description_NyuukaYotei">
                        </label>
                    </td>
                    <td class="td-consume-yotei-amount">
                        <label class="description">
                            使用予測数
                            <input type="hidden" class="id" value="description_planToUseAmount">
                        </label>
                    </td>
                    <td colspan="2" class="td-necessary-amount">
                        <label class="description">
                            必要数
                            <input type="hidden" class="id" value="description_requiredAmount">
                        </label>
                    </td>
                </tr>
            </table>
        </div>
        <table id="detailTable" class="detail-table">
            <thead>
            <tr>
                <td rowspan="2" class="td-handling-end-shokuzai-mark"><?php /* ★マーク */ ?></td>
                <td rowspan="2" class="td-shokuzai-name-kikaku">食材名【規格】</td>
                <td rowspan="2" class="td-tanaoroshi-amount">
                    <label class="description">
                        棚卸数
                        <input type="hidden" class="id" value="description_tanaoroshiAmount">
                    </label>
                    <br/>【棚卸日：<?= h(date_create($meisaiFormData["tanaoroshiDate"])->format('m/d')) ?>】
                </td>
                <td rowspan="2" class="td-unit-name">
                    <?php /* 棚卸単位の項目名称 */ ?>
                    <?= h($pagingData->data[0]['棚卸入力単位'] === '1' ? '単価単位' : '発注単位') ?>
                </td>
                <td colspan="5">使用想定期間の</td>
                <td rowspan="2" class="td-hacchu-amount">発注数</td>
                <td rowspan="2" class="td-unit-name">発注単位</td>
                <td rowspan="2" class="td-irisu">入数</td>
                <td rowspan="2" class="td-nouhin-date"><?= h($nouhinDateLabel) ?></td>
                <td rowspan="2" class="td-use-soutei-date">
                    <label class="description">
                        使用想定期間
                        <input type="hidden" class="id" value="description_consumeSouteiRangeDate">
                    </label>
                </td>
                <td rowspan="2" class="td-nouhin-date-tanka">単価</td>
                <td rowspan="2" class="td-hacchu-kingaku">金額</td>
                <td rowspan="2" class="td-shiiresaki-name">仕入先名</td>
                <td rowspan="2" class="td-daibunrui-name">大分類名</td>
                <td rowspan="2" class="td-shokuzai-code">食材コード</td>
            </tr>
            <tr>
                <td class="td-zaiko-amount-before">
                    <label class="description">
                        前日在庫数
                        <input type="hidden" class="id" value="description_zaikoAmountDateBefore">
                    </label>
                </td>
                <td class="td-nyuuka-yotei-amount">
                    <label class="description">
                        入荷予定数
                        <input type="hidden" class="id" value="description_NyuukaYotei">
                    </label>
                </td>
                <td class="td-consume-yotei-amount">
                    <label class="description">
                        使用予測数
                        <input type="hidden" class="id" value="description_planToUseAmount">
                    </label>
                </td>
                <td colspan="2" class="td-necessary-amount">
                    <label class="description">
                        必要数
                        <input type="hidden" class="id" value="description_requiredAmount">
                    </label>
                </td>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($pagingData->data as $key => $row): ?>
                <tr>
                    <td class="td-handling-end-shokuzai-mark table-cell-center">
                        <span class="handling-end-mark"><?= h(($row["取扱終了有無"] === "1" ? "★" : "")) ?></span>
                        <?= $this->AspitFood->hidden("handlingEndShokuzaiFlg_" . $key, ["class" => "handling-end-shokuzai-flg", "value" => $row["取扱終了有無"]]) ?>
                    </td>
                    <td class="td-shokuzai-name-kikaku table-cell-left">
                        <span><?= h($row['企業食材名'] . ($row["規格"] !== "" ? "【" . $row['規格'] . "】" : "")) ?></span>
                        <input type="hidden" class="kigyo-shokuzai-name" value="<?= h($row['企業食材名']) ?>"/>
                        <input type="hidden" class="kikaku-name" value="<?= h($row['規格']) ?>"/>
                    </td>
                    <td class="td-tanaoroshi-amount table-cell-right" style="white-space: nowrap;">
                        <?php if ($row["使用予測期間ｸﾞﾙｰﾌﾟ"] === '1'): ?>
                            <span id="tanaoroshiAmountModifyMark_<?= h($key) ?>"
                                  class="tanaoroshiAmountModifyMark AmountModifyMark"><?= h(($row['棚卸更新フラグ'] ? "＊" : "")) ?></span>
                            <?= $this->AspitFood->text("tanaoroshiAmount_" . $key, 11,
                                ["class" => "numeric-11 tanaoroshi-amount", "value" => (!is_null($row['棚卸数']) ? (float)$row['棚卸数'] : "")]) ?>
                        <?php else: ?>
                            <input type="hidden" name="tanaoroshiAmount_<?= h($key) ?>" class="tanaoroshi-amount"
                                   value="">
                        <?php endif; ?>
                        <input type="hidden" class="focus-control-key" value="<?= h($key) ?>">
                        <input type="hidden" class="workTableKeepValue"
                               value="<?= h((!is_null($row['棚卸数']) ? (float)$row['棚卸数'] : "")) ?>">
                        <input type="hidden" class="tanaoroshi-amount-when-search" value="<?= h($row['検索時棚卸数']) ?>">
                        <input type="hidden" class="tanaoroshi-date-tanka" value="<?= h($row['棚卸日の単価']) ?>">
                        <input type="hidden" class="tanaoroshi-kingaku" value="<?= h($row['棚卸金額']) ?>">
                        <input type="hidden" class="tanaoroshi-unit" value="<?= h($row['棚卸単位']) ?>">
                        <input type="hidden" class="base-uriage-kingaku" value="<?= h($row['基準売上金額']) ?>">
                        <input type="hidden" class="tanka-unit-necessary-amount" value="<?= h($row['単価単位必要数']) ?>">
                        <input type="hidden" class="tanka-unit" value="<?= h($row['単価単位']) ?>">
                        <input type="hidden" class="hacchu-unit-necessary-amount" value="<?= h($row['発注単位必要数']) ?>">
                        <input type="hidden" class="hacchu-unit" value="<?= h($row['発注単位']) ?>">
                        <input type="hidden" class="flg-tanaoroshi-loading-ajax" value="0"/>
                    </td>
                    <td class="td-unit-name table-cell-center">
                        <?php if ($row["使用予測期間ｸﾞﾙｰﾌﾟ"] === '1'): ?>
                            <span><?= h($row["棚卸単位"]) ?></span>
                        <?php endif; ?>
                    </td>
                    <td class="td-zaiko-amount-before table-cell-right">
                        <?php if ($row["使用予測期間ｸﾞﾙｰﾌﾟ"] === '1'): ?>
                            <span class="zaiko-amount-before-text"><?= $formatFunc($row['使用想定期間の前日在庫数'], 3) ?></span>
                        <?php endif; ?>
                    </td>
                    <td class="td-nyuuka-yotei-amount table-cell-right">
                        <span class="nyuuka-yotei-amount-text"><?= $formatFunc($row['使用想定期間の入荷予定数'], 3) ?></span>
                    </td>
                    <td class="td-consume-yotei-amount table-cell-right">
                        <span class="consume-yotei-amount-text"><?= $formatFunc($row['使用想定期間の使用予測数'], 3) ?></span>
                    </td>
                    <td class="td-necessary-amount table-cell-right">
                        <?php if ($row["使用予測期間ｸﾞﾙｰﾌﾟ"] === '1'): ?>
                            <span class="necessary-amount-text"><?= $formatFunc($row['使用想定期間の必要数'], 1) ?></span>
                            <?= $this->AspitFood->hidden("necessaryAmount_" . $key, ["class" => "necessary-amount", "value" => $formatFunc($row['使用想定期間の必要数'], $row['小数発注'])]) ?>
                        <?php endif; ?>
                    </td>
                    <td class="td-necessary-amount-2 table-cell-center">
                        <?php if ($row["使用予測期間ｸﾞﾙｰﾌﾟ"] === '1'): ?>
                            <div class="request-action-button text-button open-layer-hacchu-required-amount">
                                確認
                            </div>
                        <?php endif; ?>
                        <input type="hidden" class="bumonCode" value="<?= h($row["部門CD"]) ?>"/>
                        <input type="hidden" class="nouhinDate" value="<?= h($row["納品日"]) ?>"/>
                        <input type="hidden" class="kigyoShokuzaiCode" value="<?= h($row["企業食材CD"]) ?>"/>
                        <input type="hidden" name="rowIndex_<?= h($key) ?>" class="row-index"
                               value="<?= h($row["行番号"]) ?>"/>
                        <input type="hidden" name="keyIndex_<?= h($key) ?>" class="key-index"
                               value="<?= h($key) ?>"/>
                    </td>
                    <td class="td-hacchu-amount table-cell-right" style="white-space: nowrap;">
                        <div id="hacchuAmountModifyMark_<?= h($key) ?>"
                             class="hacchuAmountModifyMark AmountModifyMark"><?= h(($row['発注更新フラグ'] ? "＊" : "")) ?></div>
                        <?php if ($meisaiFormData["inputWay"] === "0"): ?>
                            <?= $this->AspitFood->text("hacchuAmount_" . $key, 9,
                                [
                                    "class" => (($row["使用予測期間ｸﾞﾙｰﾌﾟ"] === '1') ? 'numeric-9 hacchu-amount hacchu-amount-group1' : 'numeric-9 hacchu-amount'),
                                    "value" => (!is_null($row['発注数']) ? (float)$row['発注数'] : ""),
                                ]) ?>
                            <input type="hidden" class="focus-control-key" value="<?= h($key) ?>">
                        <?php else: ?>
                            <span id="hacchuAmountText_<?= h($key) ?>" class="hacchu-amount-text">
                                <?= h((!is_null($row['発注数']) ? (float)$row['発注数'] : "")) ?>
                            </span>
                            <?= $this->AspitFood->hidden("hacchuAmount_" . $key, ["class" => "hacchu-amount", "value" => (!is_null($row['発注数']) ? (float)$row['発注数'] : "")]) ?>
                        <?php endif; ?>
                        <input type="hidden" class="workTableKeepValue"
                               value="<?= h((!is_null($row['発注数']) ? (float)$row['発注数'] : "")) ?>">
                        <?= $this->AspitFood->hidden("decimalHacchu_" . $key, ["class" => "decimalHacchu", "value" => $row['小数発注']]) ?>
                    </td>
                    <td class="td-unit-name table-cell-center">
                        <span><?= h($row["発注単位"]) ?></span>
                    </td>
                    <td class="td-irisu table-cell-right">
                        <span class="irisu-label"><?= h(number_format_trim_zero($row["入数"], 3)) ?></span>
                        <?php /* 以下の「irisu」はJavaScriptのasCalculateHacchuAmountTextChange() (発注数テキスト変更時 自動計算処理)用のhidden値 */ ?>
                        <?= $this->AspitFood->hidden("irisu_" . $key, ["class" => "irisu", "value" => $row["入数"]]) ?>
                        <?= $this->AspitFood->hidden("unitOfInputTanaoroshi_" . $key, ["class" => "unit-of-input-tanaoroshi", "value" => $row["棚卸入力単位"]]) ?>
                    </td>
                    <td class="td-nouhin-date table-cell-center">
                        <span><?= h(date_create($row["納品日"])->format('m/d')) ?></span>
                    </td>
                    <td class="td-use-soutei-date table-cell-center">
                        <span><?= h(($row["使用想定期間開始日"] === $row["使用想定期間終了日"]
                                ? date_create($row["使用想定期間開始日"])->format('m/d')
                                : date_create($row["使用想定期間開始日"])->format('m/d') . "～" . date_create($row["使用想定期間終了日"])->format('m/d'))) ?></span>
                    </td>
                    <td class="td-nouhin-date-tanka table-cell-right">
                        <span class="nouhin-date-tanka"><?= h(number_format_trim_zero($row["納品日の単価"], 2, true)) ?></span>
                        <?php /* 以下の「nouhinDateTanka」はJavaScriptのasCalculateHacchuAmountTextChange() (発注数テキスト変更時 自動計算処理)用のhidden値 */ ?>
                        <?= $this->AspitFood->hidden("nouhinDateTanka_" . $key, ["class" => "nouhinDateTanka", "value" => $row["納品日の単価"]]) ?>
                    </td>
                    <td class="td-hacchu-kingaku table-cell-right">
                        <span class="hacchu-kingaku-text"><?= h(number_format($row["発注金額"])) ?></span>
                        <?php /* 以下の「hacchuKingaku」はJavaScriptのasCalculateHacchuAmountTextChange() (発注数テキスト変更時 自動計算処理)用のhidden値 */ ?>
                        <?= $this->AspitFood->hidden("hacchuKingaku_" . $key, ["class" => "hacchuKingaku", "value" => $row["発注金額"]]) ?>
                    </td>
                    <td class="td-shiiresaki-name table-cell-left">
                        <span><?= h($row["仕入先配送部門名"]) ?></span>
                    </td>
                    <td class="td-daibunrui-name table-cell-left">
                        <span><?= h($row["大分類名"]) ?></span>
                    </td>
                    <td class="td-shokuzai-code table-cell-left">
                        <span><?= h($row["企業食材CD"]) ?></span>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <span class="handling-end-mark-description">★：このマークが付いている食材は、使用想定期間内に取扱いが終了となります。発注数にはご注意ください。</span>
    </div>

    <?php /*▼▼▼ 検索時のパラメータ ▼▼▼*/ ?>
    <input type="hidden" name="shokuzaiCodeFrom" value="<?= h($meisaiFormData['shokuzaiCodeFrom']) ?>"/>
    <input type="hidden" name="shokuzaiCodeTo" value="<?= h($meisaiFormData['shokuzaiCodeTo']) ?>"/>
    <input type="hidden" name="shokuzaiCodeList" value="<?= h($meisaiFormData['shokuzaiCodeList']) ?>"/>
    <input type="hidden" name="shokuzaiCodeMethod" value="<?= h($meisaiFormData['shokuzaiCodeMethod']) ?>"/>
    <input type="hidden" name="shokuzaiName" value="<?= h($meisaiFormData['shokuzaiName']) ?>"/>
    <input type="hidden" name="hacchuDate" value="<?= h($meisaiFormData['hacchuDate']) ?>"/>
    <input type="hidden" name="pageLimit" value="<?= h($meisaiFormData['pageLimit']) ?>"/>
    <input type="hidden" name="inputWay" value="<?= h($meisaiFormData['inputWay']) ?>"/>
    <input type="hidden" name="tanaoroshiNotInputCheck" value="<?= h($meisaiFormData['tanaoroshiNotInputCheck']) ?>"/>
    <input type="hidden" name="tenpoCode" value="<?= h($meisaiFormData['tenpoCode']) ?>"/>
    <input type="hidden" name="bumonCode" value="<?= h($meisaiFormData['bumonCode']) ?>"/>
    <input type="hidden" name="tanaoroshiDate" value="<?= h($meisaiFormData['tanaoroshiDate']) ?>"/>
    <?php /*▲▲▲ 検索時のパラメータ ▲▲▲*/ ?>
    <input type="hidden" name="createDateTime" value="<?= h($meisaiFormData['createDateTime']) ?>"/>
    <?= $this->AspitFood->hidden('totalHacchuKingakuHidPage', ['val' => $hacchuKingakuData["diff"]]); ?>
    <?= $this->AspitFood->hidden('existTanaoroshiNotInputOutOfPage', ['val' => $existTanaoroshiNotInputOutOfPage]); ?>

    <?= $this->AspitFood->hidden('detailCount', ['val' => count($pagingData->data)]); ?>
    <?= $this->Form->end(); ?>

    <div class="flexbox-flex-start pagination-area">
        <div class="flexbox-space-between pagination-area-main">
            <?= $this->AspitPaginator->create($pagingData, 'meisaiUnder_'); ?>
        </div>
        <div class="reflection-hacchu-amount-area">
            <div id="actionReflectionHacchuAmountOnlyThisPageUnder"
                 class="request-action-button text-button reflection-only-this-page">
                このページのみ発注数に反映
            </div>
        </div>
        <div class="amount-modify-description-area">
            <span class="AmountModifyMark">＊</span>マークは未更新を表しています。
        </div>
    </div>
<?php endif; ?>
<?php if ($resultCode === CODE_SEARCHED_RECORD_LIMIT_OVER) : ?>
    <input type="hidden" id="searchRecordLimitNumber" value="<?= h($limit) ?>"/>
<?php endif; ?>
<input type="hidden" id="resultCode" value="<?= h($resultCode) ?>"/>
