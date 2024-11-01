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
 * @version  Rev 22.5.17  V2A9-291 売上予測発注のスマホ・タブレット対応（s-1132） 新規作成 by 横尾
 * @version  Rev 24.06.17 V2A9-856 iOS17・Android13対応 by メーダーヴィ
 * @version  Rev 24.10.31  V2A9-856 iOS17・Android13対応（s-1248）by メーダーヴィ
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
    <div id="hacchuInformationArea">
        <div id="hacchuTotalKingakuArea" class="base-color-text font-bold">
            棚卸日：<?= h(date_create($meisaiFormData["tanaoroshiDate"])->format('m/d')) ?>
        </div>
        <div id="hacchuTotalKingakuArea" class="base-color-text font-bold">
            発注合計金額：<span id="hacchuTotalKingakuText"><?= $hacchuKingakuData["total"] ?></span>円
        </div>
        <div id="shokuzaiTotalCountArea">
            検索結果<span id="shokuzaiTotalCountText"><?= number_format($pagingData->total) ?></span>件の食材が対象となります。
            <?= $this->AspitFood->hidden("recordTotal", ["value" => $pagingData->total]) ?>
        </div>
        <div class="handling-end-mark-description">★：このマークが付いている食材は、使用想定期間内に取扱いが終了となります。発注数にはご注意ください。</div>
        <span class="AmountModifyMark">＊</span>マークは未更新を表しています。
        <?php if ($existMultipleNouhinDate): ?>
            <div id="messageOfMultipleNouhinDate">
                ※同一発注日で複数納品日の食材が存在します。<br>
                直近納品日以外では必要数の計算が行われませんので、手入力を行ってください。
            </div>
        <?php endif; ?>
        <div id="actionReflectionHacchuAmountOnlyThisPage"
             class="request-action-button text-button reflection-only-this-page-smartphone">
            このページのみ発注数に反映
        </div>
    </div>
    <div class="flexbox-space-between pagination-area-main display-none">
        <?= $this->AspitPaginator->create($pagingData, 'meisaiUnder_'); ?>
    </div>
    <div id="detailArea">
        <?php foreach ($pagingData->data as $key => $row): ?>

            <table id="criteriaTable_<?= $key ?>" class="border-table">
                <tbody>
                <tr>
                    <td class="criteria-cell-label" colspan="4">
                        <div class="flexbox-space-between">
                            <div class="denpyo-number-container flexbox-flex-start">
                                <div>
                                    <div class="arrow-button arrow-right" data-key="<?= $key ?>"></div>
                                </div>
                                <span class="nowrap">食材名【規格】：</span>
                                <span
                                    class="AmountModifyMark handling-end-mark"><?= h(($row["取扱終了有無"] === "1" ? "★" : "")) ?></span>
                                <?= $this->AspitFood->hidden("handlingEndShokuzaiFlg_" . $key, ["class" => "handling-end-shokuzai-flg", "value" => $row["取扱終了有無"]]) ?>
                                </span>
                                <span><?= h($row['企業食材名'] . ($row["規格"] !== "" ? "【" . $row['規格'] . "】" : "")) ?></span>
                                <input type="hidden" class="kigyo-shokuzai-name" value="<?= h($row['企業食材名']) ?>"/>
                                <input type="hidden" class="kikaku-name" value="<?= h($row['規格']) ?>"/>
                            </div>
                        </div>
                    </td>
                </tr>
                <tr class="detail-item-row display-none">
                    <td class="criteria-cell-label">入数</td>
                    <td class="cell-plain table-cell-right" colspan="3">
                        <span class="irisu-label"><?= h(number_format_trim_zero($row["入数"], 3)) ?></span>
                        <?php /* 以下の「irisu」はJavaScriptのasCalculateHacchuAmountTextChange() (発注数テキスト変更時 自動計算処理)用のhidden値 */ ?>
                        <?= $this->AspitFood->hidden("irisu_" . $key, ["class" => "irisu", "value" => $row["入数"]]) ?>
                        <?= $this->AspitFood->hidden("unitOfInputTanaoroshi_" . $key, ["class" => "unit-of-input-tanaoroshi", "value" => $row["棚卸入力単位"]]) ?>
                    </td>
                </tr>
                <tr class="detail-item-row display-none">
                    <td class="criteria-cell-label">使用想定期間</td>
                    <td class="cell-plain" colspan="3"><span><?= h(($row["使用想定期間開始日"] === $row["使用想定期間終了日"]
                                ? date_create($row["使用想定期間開始日"])->format('m/d')
                                : date_create($row["使用想定期間開始日"])->format('m/d') . "～" . date_create($row["使用想定期間終了日"])->format('m/d'))) ?></span>
                    </td>
                </tr>
                <tr class="detail-item-row display-none">
                    <td class="td-nouhin-date-tanka criteria-cell-label">単価</td>
                    <td class="cell-plain table-cell-right" colspan="3"><span
                            class="nouhin-date-tanka"><?= h(number_format_trim_zero($row["納品日の単価"], 2, true)) ?></span>
                        <?php /* 以下の「nouhinDateTanka」はJavaScriptのasCalculateHacchuAmountTextChange() (発注数テキスト変更時 自動計算処理)用のhidden値 */ ?>
                        <?= $this->AspitFood->hidden("nouhinDateTanka_" . $key, ["class" => "nouhinDateTanka", "value" => $row["納品日の単価"]]) ?>
                    </td>
                </tr>
                <tr class="detail-item-row display-none">
                    <td class="criteria-cell-label">金額</td>
                    <td class="td-hacchu-kingaku cell-plain table-cell-right" colspan="3">
                        <span id="hacchuKingakuLabel_<?= $key ?>"
                              class="hacchu-kingaku-text"><?= h(number_format($row["発注金額"])) ?></span>
                        <?php /* 以下の「hacchuKingaku」はJavaScriptのasCalculateHacchuAmountTextChange() (発注数テキスト変更時 自動計算処理)用のhidden値 */ ?>
                        <?= $this->AspitFood->hidden("hacchuKingaku_" . $key, ["class" => "hacchuKingaku", "value" => $row["発注金額"]]) ?>
                    </td>
                </tr>
                <tr class="td-shiiresaki-name detail-item-row display-none">
                    <td class="criteria-cell-label">仕入先名</td>
                    <td class="cell-plain" colspan="3"><span><?= h($row["仕入先配送部門名"]) ?></span></td>
                </tr>
                <tr class="td-daibunrui-name detail-item-row display-none">
                    <td class="criteria-cell-label">大分類名</td>
                    <td class="cell-plain" colspan="3"><span><?= h($row["大分類名"]) ?></span></td>
                </tr>
                <tr class="td-shokuzai-code detail-item-row display-none">
                    <td class="criteria-cell-label">食材コード</td>
                    <td class="cell-plain" colspan="3"><span><?= h($row["企業食材CD"]) ?></span></td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">納品日</td>
                    <td class="cell-plain table-cell-left" colspan="3">
                        <?= h(date_create($row["納品日"])->format('m/d')) ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label nowrap">
                        <label class="description">
                            棚卸数
                            <input type="hidden" class="id" value="description_tanaoroshiAmount">
                        </label>
                    </td>
                    <td class="td-tanaoroshi-amount cell-plain table-cell-left" style="white-space: nowrap;">
                        <?php if ($row["使用予測期間ｸﾞﾙｰﾌﾟ"] === '1'): ?>
                            <span id="tanaoroshiAmountModifyMark_<?= h($key) ?>"
                                  class="tanaoroshiAmountModifyMark AmountModifyMark"><?= h(($row['棚卸更新フラグ'] ? "＊" : "　")) ?></span>
                            <div id="tanaoroshiAmountNo_<?= h($key) ?>"
                                 class="number-text tanaoroshi-amount-no number11"><?= (!is_null($row['棚卸数']) ? (float)$row['棚卸数'] : "") ?></div>
                            <span><br><?= h($row["棚卸単位"]) ?></span>
                        <?php endif; ?>
                        <input type="hidden" id="tanaoroshiAmount_<?= h($key) ?>" class="tanaoroshi-amount"
                               value="<?= (!is_null($row['棚卸数']) ? (float)$row['棚卸数'] : "") ?>"/>
                        <input type="hidden" name="rowIndex_<?= h($key) ?>" class="row-index"
                               value="<?= h($row["行番号"]) ?>"/>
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
                        <input type="hidden" class="workTableKeepValue"
                               value="<?= h((!is_null($row['発注数']) ? (float)$row['発注数'] : "")) ?>">
                        <?= $this->AspitFood->hidden("decimalHacchu_" . $key, ["class" => "decimalHacchu", "value" => $row['小数発注']]) ?>

                    </td>
                    <td class="td-hacchu-label criteria-cell-label">発注数</td>
                    <td class="cell-plain td-hacchu-amount table-cell-left">
                        <div id="hacchuAmountModifyMark_<?= h($key) ?>"
                             class="hacchuAmountModifyMark AmountModifyMark"><?= h(($row['発注更新フラグ'] ? "＊" : "　")) ?></div>
                        <?php if ($meisaiFormData["inputWay"] === "0"): ?>
                            <?php if ($row["使用予測期間ｸﾞﾙｰﾌﾟ"] === '1'): ?>
                                <div id="hacchuAmountNo_<?= h($key) ?>"
                                     class="number-text number9 hacchu-amount-no hacchu-amount-no-group1"><?= (!is_null($row['発注数']) ? (float)$row['発注数'] : "") ?></div>
                            <?php else: ?>
                                <div id="hacchuAmountNo_<?= h($key) ?>"
                                     class="number-text hacchu-amount-no number9"><?= (!is_null($row['発注数']) ? (float)$row['発注数'] : "") ?></div>
                            <?php endif; ?>

                            <?= $this->AspitFood->hidden("hacchuAmount_" . $key,
                            [
                                "id"    => "hacchuAmount_" . $key,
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
                        <span><br><?= h($row["発注単位"]) ?></span>
                    </td>
                    <?= $this->AspitFood->hidden("necessaryAmount_" . $key, ["class" => "necessary-amount", "value" => $formatFunc($row['使用想定期間の必要数'], $row['小数発注'])]) ?>
                </tr>
                </tbody>
            </table>
        <?php endforeach; ?>

        <div class="push"></div>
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

    <div class="footer">
        <div class="pageContainer">
            <?php if ($pagingData->page == 1): ?>
                <div id="meisai_prev" class="next-page text-button visibility-hidden">
                    前のページ
                </div>
            <?php else: ?>
                <div id="meisai_prev" class="next-page text-button">
                    前のページ
                </div>
            <?php endif; ?>

            <div id="pageNumber"><?= $pagingData->page ?> / <?= $pagingData->maxpage ?></div>

            <?php if ($pagingData->page == $pagingData->maxpage): ?>
                <div id="meisai_next" class="next-page text-button visibility-hidden">
                    次のページ
                </div>
            <?php else: ?>
                <div id="meisai_next" class="next-page text-button">
                    次のページ
                </div>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>
<?php if ($resultCode === CODE_SEARCHED_RECORD_LIMIT_OVER) : ?>
    <input type="hidden" id="searchRecordLimitNumber" value="<?= h($limit) ?>"/>
<?php endif; ?>
<input type="hidden" id="resultCode" value="<?= h($resultCode) ?>"/>
                                                                            
