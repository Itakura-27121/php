<?php
//インポート
use App\View\AspitFoodView;
use App\Common\Utility\datetimeUtility;

/**
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var mixed[]       $Layer03Header
 * @var mixed[]       $Layer03Meisai
 * @var int           $resultCode
 */

/**
 * 想定在庫数などをフォーマットする。
 *
 * @param mixed $val      フォーマットしたい値
 * @param int   $decimals 小数部桁数
 * @return string フォーマット結果
 */
$formatFunc = function ($val, int $decimals): string {
    return is_null($val) ? '' : h(number_format($val, $decimals, '.', ''));
};

// 売上予測金額が入力されていない日があることを示すメッセージを表示するフラグ
$MessageFlg_NotInputEstimatedKingaku = false;
?>
<div id="view03LayerContainer" class="base-color-border">
    <div class="flexbox-space-between">
        <div class="title-main">発注必要数</div>
        <div>
            <div id="actionCloseLayer" class="layer-closer-1 layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <?php /*▼▼▼ メッセージ表示ブロック ▼▼▼*/ ?>
    <div id="view03MessageContainer" class="display-none">
        <div class="flexbox-center">
            <span id="view03MessageText" class="notice-message"></span>
        </div>
    </div>
    <?php /*▼▼▼ フォーム要素本体ブロック ▼▼▼*/ ?>
    <?= $this->Form->create(NULL, ['id' => 'hacchuNecessaryForm', 'type' => 'post']); ?>
    <div id="view03Meisai">
        <table id="hacchuNecessaryHeaderArea01" class="hacchu-necessary-table-area">
            <tr>
                <td>
                    <?= h($Layer03Header["企業食材名"] . ($Layer03Header["規格"] !== "" ? "【" . $Layer03Header["規格"] . "】" : "")) ?>
                    （入数：<?= h(number_format_trim_zero($Layer03Header["入数"], 3)) ?>）
                </td>
                <td>
                    発注日：<?= h($Layer03Header["指定発注日"]) ?>
                    (<?= h(DateTimeUtility::getWeekdayAbbr(date_create($Layer03Header["指定発注日"]))) ?>)
                </td>
            </tr>
        </table>
        <table id="hacchuNecessaryHeaderArea02" class="hacchu-necessary-table-area">
            <tr>
                <td>
                    <?= h($Layer03Header["棚卸日"]) ?> 営業終了時点の実在庫数
                </td>
                <td>
                    <?= $this->AspitFood->text("tanaoroshiAmountView03", 11, ["class" => "numeric-11 tanaoroshi-amount-view03", "value" => $Layer03Header["棚卸数"]]) ?>
                    <input type="hidden" class="workTableKeepValue" value="<?= h($Layer03Header['棚卸数']) ?>">
                    <?= $this->AspitFood->hidden("tanaoroshiAmountWhenSearchView03", ["value" => $Layer03Header['tanaoroshiAmountWhenSearch']]) ?>
                    <input type="hidden" class="irisu" id="irisuView03" value="<?= h($Layer03Header['irisu']) ?>"/>
                    <input type="hidden" class="unit-of-input-tanaoroshi" id="unitOfInputTanaoroshiView03" value="<?= h($Layer03Header['unitOfInputTanaoroshi']) ?>"/>
                    <input type="hidden" class="tanaoroshi-date-tanka"
                           value="<?= h($Layer03Header['tanaoroshiDateTanka']) ?>"/>
                    <input type="hidden" class="tanaoroshi-kingaku"
                           value="<?= h($Layer03Header['tanaoroshiKingaku']) ?>"/>
                </td>
                <td>
                    <?= $Layer03Header["棚卸単位"] ?>
                </td>
            </tr>
            <tr>
                <td>
                    基準売上(<?= number_format($Layer03Header["基準売上金額"]) ?>円)に対する必要数
                </td>
                <td class="table-cell-right">
                    <?= $formatFunc($Layer03Header["単価単位必要数"], 3) ?>
                    <?php /* 売上予測金額未入力ありメッセージ表示の判断に必要になる、単価単位必要数が０かどうかのフラグをここで設定 */ ?>
                    <?php $zeroFlg_TankaUnitNecessaryAmount = ($formatFunc($Layer03Header["単価単位必要数"], 3) === "0.000") ?>
                </td>
                <td>
                    <?= $Layer03Header["単価単位"] . " ( " . $formatFunc($Layer03Header["発注単位必要数"], 3) . $Layer03Header["発注単位"] . " )" ?>
                </td>
            </tr>
        </table>
        <?= $this->AspitFood->hidden('view03DecimalHacchu', ["value" => $Layer03Header["小数発注"]]); ?>

        <table id="hacchuNecessaryDetailTable" class="hacchu-necessary-table-area">
            <thead>
            <tr>
                <td class="table-cell-center">日付</td>
                <td class="table-cell-right">売上予測金額</td>
                <td class="table-cell-right">使用予測数</td>
                <td class="table-cell-right">入荷予定数</td>
                <td class="table-cell-right">想定在庫数</td>
                <td class="table-cell-right">不足数</td>
            </tr>
            <tbody>
            <?php
            foreach ($Layer03Meisai as $key => $row):
                /* 明細下部で表示するメッセージの表示フラグを設定する */
                if ($row["使用想定期間開始日"] >= $row["日付"] && is_null($row["売上予測金額"])) {
                    $MessageFlg_NotInputEstimatedKingaku = true;
                } ?>
                <tr>
                    <td class="table-cell-center">
                        <?= h($row["日付"]) ?>(<?= h(DateTimeUtility::getWeekdayAbbr(date_create($row["日付"]))) ?>)
                        <input type="hidden" id="view03MeisaiRow_Date_<?= h($key) ?>" value="<?= h($row["日付"]) ?>"/>
                    </td>
                    <td class="table-cell-right"><?= h(is_null($row["売上予測金額"]) ? '' : number_format($row["売上予測金額"]) . "円") ?></td>
                    <td class="table-cell-right">
                        <?= h(is_null($row["売上予測金額"]) || $zeroFlg_TankaUnitNecessaryAmount ? '' : number_format($row["使用予測数"], 3)) ?>
                        <input type="hidden" id="view03MeisaiRowEstimatedUseAmount_<?= h($key) ?>"
                               value="<?= h($row["使用予測数"]) ?>"/>
                    </td>
                    <td class="table-cell-right">
                        <?= h($row["入荷予定数"] !== "0" ? number_format($row["入荷予定数"], 3) : "") ?>
                        <input type="hidden" id="view03MeisaiRowNyuukaYoteiAmount_<?= h($key) ?>"
                               value="<?= h($row["入荷予定数"]) ?>"/>
                    </td>
                    <td class="table-cell-right">
                        <span id="view03MeisaiRowEstimatedZaikoAmountText_<?= h($key) ?>"></span>
                        <input type="hidden" id="view03MeisaiRowEstimatedZaikoAmount_<?= h($key) ?>"
                               value="<?= h($row["当日想定在庫数"]) ?>"/>
                    </td>
                    <td class="table-cell-right">
                        <span id="view03MeisaiRowNecessaryAmountText_<?= h($key) ?>"></span>
                        <input type="hidden" id="view03MeisaiRowNecessaryAmount_<?= h($key) ?>"
                               value="<?= h($row["不足数"]) ?>"/>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
            <tfoot>
            <tr>
                <td colspan="4">
                    <?php if ($MessageFlg_NotInputEstimatedKingaku): ?>
                        <span id="messageNotInputEstimatedKingaku_View03">売上予測金額が入力されていない日があります。</span>
                    <?php endif; ?>
                </td>
                <td class="td-total-necessary-amount-view03">合計必要数</td>
                <td class="table-cell-right">
                    <span id="view03MeisaiNecessaryAmountSumText"></span>
                    <input type="hidden" id="view03MeisaiNecessaryAmountSum" value="">
                    <input type="hidden" id="view03MeisaiNecessaryAmountSum_InitValue" value="">
                </td>
            </tr>
            </tfoot>
        </table>
        <table id="hacchuNecessaryFooter" class="hacchu-necessary-table-area flexbox-flex-end">
            <tr>
                <td>
                    納品日：<?= $Layer03Header["納品日"] ?>
                    <input type="hidden" id="view03NouhinDate" value="<?= h($Layer03Header["納品日"]) ?>"/>
                </td>
                <td>
                    発注数 <?= $this->AspitFood->text("view03HacchuAmount", 10, ["class" => "hacchu-amount-view03 numeric-10", "value" => $Layer03Header['発注数']]) ?> <?= $Layer03Header["発注単位"] ?>
                    <input type="hidden" class="workTableKeepValue" value="<?= h($Layer03Header['発注数']) ?>">
                    <?php /* 以下の「irisu」「nouhinDateTanka」「hacchuKingaku」はJavaScriptのasCalculateHacchuAmountTextChange() (発注数テキスト変更時 自動計算処理)用のhidden値 */ ?>
                    <input type="hidden" class="irisu" value="<?= h($Layer03Header['irisu']) ?>"/>
                    <input type="hidden" class="nouhinDateTanka" value="<?= h($Layer03Header['nouhinDateTanka']) ?>"/>
                    <input type="hidden" class="hacchuKingaku" value=""/>
                </td>
            </tr>
        </table>
        <?= $this->AspitFood->hidden('view03MeisaiCount', ["value" => count($Layer03Meisai)]); ?>
        <div class="flexbox-flex-end">
            <div id="actionHacchuNecessaryUpdate" class="text-button command-important command-button">
                反 映
            </div>
            <?= $this->AspitFood->hidden("meisaiKeyIndex_View03", ["value" => $Layer03Header["keyIndex"]]) ?>
        </div>
    </div>
    <?= $this->Form->end(); ?>
</div>
<input type="hidden" id="resultCode_view03" value="<?= h($resultCode) ?>"/>