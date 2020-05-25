<?php
/**
 * Aspit
 *
 * @noinspection SpellCheckingInspection 発注入力ではASP互換の名前を使っているためスペルチェックしない
 */
declare(strict_types=1);

//インポート
use App\Common\Enum\Food\Hacchu\DailyShowItemID;
use App\Common\Item\PagingItem;
use App\View\AspitFoodView;

/**
 * 「発注入力」の明細表示のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var pagingItem    $pagingData
 * @var int           $resultCode
 * @var mixed[]       $meisaiFormData
 * @var mixed[]       $zenBumonHacchuAmountDataList
 * @var string        $createDateTime
 * @var int           $safeOfFoodDisplayFlag
 * @var mixed[]       $colLabelDataList
 * @var mixed[]       $zenBumonDataList
 * @var string        $parameterShortnessFlag
 * @var string        $resultMessage
 * @var int           $searchResultCount
 * @var mixed[]       $targetDataList
 * @var int           $addRowInputUseKubun
 * @var bool          $existsInputData
 * @version Rev 18.5.15  No.18_027 【ウオクニ】小分け可否設定、発注入力画面のPHP対応(s-845、s-857) 新規作成 by 松尾
 */

//変数のセット
$classFooterPcOrTablet = $this->isPc() ? '-pc' : '-tablet';
$classHacchuAmountCellWidth = ($addRowInputUseKubun !== '0' ? 'middle-width' : 'short-width') . ($this->isPc() ? '-pc' : '-tablet');
$classAddButton = 'add-button command-button text-button';
$classDeleteButton = 'delete-button command-button text-button';
$classUpdateMark = 'id-include-kowake attention-font-color font-bold';
$classHacchuAmountText = $this->isTablet() ? 'display-none text-box' : 'numeric-9 text-box';
$addButtonText = $this->isTablet() ? '追<br>加' : '追加';
$deleteButtonText = $this->isTablet() ? '削<br>除' : '削除';
?>
<?php /*▼▼▼ 操作用非表示領域の開始 ▼▼▼*/ ?>
<div class="display-none initial-exist-work-area">
    <?php /* 新たに読み込まれた要素 */ ?>
    <div class="initial-exist-load">
        <?php foreach ($pagingData->data as $row): ?>
            <?= $this->AspitFood->hidden('initialExist_' . $row['行番号'] . '-1', ['value' => 'initialExist_' . $row['行番号'] . '-1']) ?>
            <?php foreach ($row['追加行リスト'] as $addRow): ?>
                <?= $this->AspitFood->hidden('initialExist_' . $row['行番号'] . '-' . $addRow['小分け行番号'], ['value' => 'initialExist']) ?>
            <?php endforeach; ?>
        <?php endforeach; ?>
    </div>
    <?php /* 追加された小分け追加行 */ ?>
    <div class="initial-exist-insert">
        <?php foreach ($targetDataList['INSERT対象データリスト'] as $row): ?>
            <?= $this->AspitFood->hidden('initialExist_' . $row['行番号'] . '-' . $row['小分け行番号'], ['value' => 'initialExist']) ?>
        <?php endforeach; ?>
    </div>
    <?php /* 削除された小分け追加行 */ ?>
    <div class="initial-exist-delete">
        <?php foreach ($targetDataList['DELETE対象データリスト'] as $row): ?>
            <?= $this->AspitFood->hidden('initialExistDelete_' . $row['行番号'] . '-' . $row['小分け行番号'], ['value' => 'initialExist_' . $row['行番号'] . '-' . $row['小分け行番号']]) ?>
        <?php endforeach; ?>
    </div>
</div>
<?php /*▲▲▲ 操作用非表示領域の終了 ▲▲▲*/ ?>

<?php if ($meisaiFormData['meisaiOnlyFlag'] !== '1'): ?>
    <?= $this->AspitFood->hidden('existsInputData', ['value' => $existsInputData]) ?>
    <?= $this->AspitFood->hidden('parameterShortnessFlag', ['value' => $parameterShortnessFlag]) ?>
    <?= $this->AspitFood->hidden('view02ResultMessage', ['value' => $resultMessage]) ?>
    <?php
    if ($this->isTablet()):
        //タブレット時に限り、div#idView02DivTablet開始
        echo '<div id="idView02DivTablet">';
    endif;
    ?>
<?php endif; ?>

<?php if ($pagingData->total > 0): ?>
    <?php if ($meisaiFormData['meisaiOnlyFlag'] !== '1'): //・スワイプによる読み込みは明細部分のみ返却→notVisibleDetailAreaに読み込む  ?>

        <?php /* 数値妥当性判定用のダミーテキストボックス（チェックしたい値をセットして使う） */ ?>
        <?= $this->AspitFood->text('validateValueTextBox', 13, ['class' => 'display-none']) ?>

        <?= $this->Form->create(NULL, ['id' => 'meisaiForm', 'type' => 'post']); ?>
        <?= $this->AspitFood->hidden('createDateTime', ['value' => $createDateTime, 'id' => 'idView02CreateDateTime']) ?>
        <?= $this->AspitFood->hidden('tenpoCode', ['value' => $meisaiFormData['tenpoCode'], 'id' => 'idView02TenpoCode']) ?>
        <?= $this->AspitFood->hidden('bumonCode', ['value' => $meisaiFormData['bumonCode'], 'id' => 'idView02BumonCode']) ?>
        <?= $this->AspitFood->hidden('hidSenimoto', ['value' => $meisaiFormData['hidSenimoto'], 'id' => 'idView02Senimoto']) ?>
        <?= $this->AspitFood->hidden('hidNohimbi', ['value' => $meisaiFormData['hidNohimbi'], 'id' => 'idView02Nohimbi']) ?>
        <?= $this->AspitFood->hidden('nouhinDateSettingFlag', ['value' => $meisaiFormData['hidNohimbi'] === '' ? 'false' : 'true', 'id' => 'idView02NouhinDateSettingFlag']) ?>
        <?= $this->AspitFood->hidden('hidZenBumonFlag', ['value' => $meisaiFormData['hidZenBumonFlag'], 'id' => 'idView02ZenBumonFlag']) ?>
        <?= $this->AspitFood->hidden('hacchuSouteiDate', ['value' => $meisaiFormData['hacchuSouteiDate'], 'id' => 'idView02HacchuSouteiDate']) ?>
        <?= $this->AspitFood->hidden('baseDate', ['value' => $meisaiFormData['baseDate'], 'id' => 'idView02BaseDate']) ?>
        <?= $this->AspitFood->hidden('useHacchuSupportFlag', ['value' => $meisaiFormData['useHacchuSupportFlag'], 'id' => 'idView02UseHacchuSupportFlag']) ?>
        <?= $this->AspitFood->hidden('tanaoroshiDate', ['value' => $meisaiFormData['tanaoroshiDate'], 'id' => 'idView02TanaoroshiDate']) ?>
        <?= $this->AspitFood->hidden('hidShiteiKamokuCD', ['value' => $meisaiFormData['hidShiteiKamokuCD'], 'id' => 'idView02ShiteiKamokuCD']) ?>
        <?= $this->AspitFood->hidden('hidZenshuJissekiHyojiKubun', ['value' => $meisaiFormData['hidZenshuJissekiHyojiKubun'], 'id' => 'idView02ZenshuJissekiHyojiKubun']); ?>
        <?= $this->AspitFood->hidden('hyojijunMeisho', ['value' => $meisaiFormData['hyojijunMeisho'], 'id' => 'idView02hyojijunMeisho']); ?>
        <?= $this->AspitFood->hidden('hyojijunSQL', ['value' => $meisaiFormData['hyojijunSQL'], 'id' => 'idView02HyojijunSQL']); ?>
        <?= $this->AspitFood->hidden('hacchuAmountSettingKubun', ['value' => $meisaiFormData['hacchuAmountSettingKubun'], 'id' => 'idView02HacchuAmountSettingKubun']); ?>
        <?= $this->AspitFood->hidden('pagingType', ['value' => $meisaiFormData['pagingType']]) ?>
        <?= $this->AspitFood->hidden('meisaiOnlyFlag', ['value' => $meisaiFormData['pagingType'] === '2' ? '1' : '0']) ?>
        <?= $this->AspitFood->hidden('bumonDataListCount', ['value' => count($zenBumonDataList)]) ?>
        <?= $this->AspitFood->hidden('hacchuBunruiCode', ['value' => $meisaiFormData['hacchuBunruiCode']]) ?>
        <?= $this->AspitFood->hidden('tenGyoKubunOfHacchuBunrui', ['value' => $meisaiFormData['tenGyoKubunOfHacchuBunrui']]) ?>
        <?= $this->AspitFood->hidden('currentPage', ['value' => $pagingData->page]) ?>
        <?= $this->AspitFood->hidden('initializeFlag', ['value' => 'true']) ?>
        <?= $this->AspitFood->hidden('useDateUseKubun', ['value' => $meisaiFormData['useDateUseKubun'], 'id' => 'idView02UseDateUseKubun']) ?>
        <?= $this->AspitFood->hidden('searchResultCount', ['value' => $searchResultCount, 'id' => 'idView02SearchResultCount']) ?>
        <?= $this->AspitFood->hidden('hacchuAmountPattern', ['value' => $meisaiFormData['hacchuAmountPattern']]) ?>
        <?= $this->AspitFood->hidden('hacchuAmountPatternName', ['value' => $meisaiFormData['hacchuAmountPattern'] === '0' ? '' : $meisaiFormData['hacchuAmountPatternName']]) ?>
        <?= $this->AspitFood->hidden('isUseDateAdd', ['value' => '0']) ?>
        <?= $this->AspitFood->hidden('isRegistered', ['value' => $meisaiFormData['isRegistered']]) ?>
        <?php $tempData = $pagingData->data; ?>
        <?= $this->AspitFood->hidden('maxRowNumber', ['value' => end($tempData)['行番号']]) ?>
        <?= $this->AspitFood->hidden('minRowNumber', ['value' => reset($tempData)['行番号']]) ?>

        <div id="idInitialExistArea" class="display-none">
            <?php /* ワークに存在している(行番号-小分け行番号)のリストを保持しておく（更新時の存在チェック用） */ ?>
            <?php /* スワイプ読込のとき、初回に作成するこの要素の中身を更新するため、 */ ?>
            <?php /* この要素の中身はjs処理でidInitialExistWorkAreaから、ページ読み込みのたびに動的に取ってくる */ ?>
        </div>
        <?php if ($meisaiFormData['hidZenshuJissekiHyojiKubun'] === '1' && $meisaiFormData['hacchuAmountPattern'] === '0'): ?>
            <div class="attention-font-color font-bold information-hacchu-amount">
                ◆発注入力量・発注締済量ともに０であった食材には、前週発注実績を表示しています。
            </div>
        <?php elseif ($meisaiFormData['hacchuAmountPattern'] !== '0'): ?>
            <div class="attention-font-color font-bold information-hacchu-amount">
                ◆発注点数量パターン「<?= h($meisaiFormData['hacchuAmountPatternName']) ?>」で自動計算した発注量を表示しています。
            </div>
        <?php endif; ?>
        <div id="hacchuInformationArea" class="flexbox-flex-start">
            <div id="hacchuTotalKingakuArea" class="base-color-text font-bold">
                    <span
                        class="total-amount <?= h($meisaiFormData['displayContentHacchuShimeIncompleteDisplayFlag'] ? '' : 'display-none') ?>">
                            発注未締合計金額：<span
                            id="hacchuTotalShimeIncomplete"><?= h(number_format((float)$meisaiFormData['displayContentHacchuShimeIncomplete'])) ?></span>円
                        </span>
                <span
                    class="total-amount <?= h($meisaiFormData['displayContentHacchuShimeCompleteDisplayFlag'] ? '' : 'display-none') ?>">
                            発注締済合計金額：<span
                        id="hacchuTotalShimeComplete"><?= h(number_format((float)$meisaiFormData['displayContentHacchuShimeComplete'])) ?></span>円
                        </span>
                <span
                    class="total-amount <?= $meisaiFormData['displayContentTotalKingakuDisplayFlag'] ? '' : 'display-none' ?>">
                            発注未締/締済合計金額：<span
                        id="hacchuTotalKingaku"><?= h(number_format((float)$meisaiFormData['displayContentTotalKingaku'])) ?></span>円
                        </span>
                <?= $this->AspitFood->hidden('displayContentTotalKingaku', ['value' => $meisaiFormData['displayContentTotalKingaku']]) ?>
                <?= $this->AspitFood->hidden('displayContentHacchuShimeComplete', ['value' => $meisaiFormData['displayContentHacchuShimeComplete']]) ?>
                <?= $this->AspitFood->hidden('displayContentHacchuShimeIncomplete', ['value' => $meisaiFormData['displayContentHacchuShimeIncomplete']]) ?>
            </div>
            <?php if ($this->isPc()): ?>
                <div id="shokuzaiTotalCountArea_PC">
                    ※現在表示されている<span id="shokuzaiTotalCountText"><?= number_format($pagingData->total) ?></span>件の食材が対象となります。
                    <?= $this->AspitFood->hidden("recordTotal", ["value" => count($pagingData->data)]) ?>
                </div>
            <?php endif; ?>
        </div>
        <?php if ($this->isTablet()): ?>
            <div id="shokuzaiTotalCountArea_Tablet">
                ※現在表示されている<span id="shokuzaiTotalCountText"><?= number_format($pagingData->total) ?></span>件の食材が対象となります。
                <?= $this->AspitFood->hidden("recordTotal", ["value" => count($pagingData->data)]) ?>
            </div>
        <?php endif; ?>
        <div class="flexbox-space-start flexbox-space-between pagination-area">
            <?php if ($meisaiFormData['pagingType'] !== '2'): ?>
                <?= $this->AspitPaginator->create($pagingData, 'meisai_'); ?>
            <?php else: ?>
                <?= $this->AspitFood->hidden('page', ['value' => $pagingData->page]) ?>
                <?= $this->AspitFood->hidden('nextPage', ['value' => (int)$pagingData->page + 1]) ?>
                <?= $this->AspitFood->hidden('maxpage', ['value' => $pagingData->maxpage]) ?>
                <?= $this->AspitFood->hidden('limit', ['value' => $pagingData->limit]) ?>
            <?php endif; ?>
            <?= $this->AspitFood->hidden('preLimit', ['value' => $pagingData->limit]) ?>
            <?php if ($this->isPc()): ?>
                <div class="flexbox-flex-end amount-modify-description-area">
                    <span class="AmountModifyMark">＊</span>マークは未更新を表しています。
                    <?php if ($meisaiFormData['hacchuAmountPattern'] !== '0'): ?>
                        <span id="tanaoroshiDateInformation"
                              class="notice-message">棚卸日：<?= h($meisaiFormData['tanaoroshiDate']) ?></span>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
        <?php if ($this->isTablet()): ?>
            <div class="amount-modify-description-area">
                <span class="AmountModifyMark">＊</span>マークは未更新を表しています。
                <?php if ($meisaiFormData['hacchuAmountPattern'] !== '0'): ?>
                    <span id="tanaoroshiDateInformation"
                          class="notice-message">棚卸日：<?= h($meisaiFormData['tanaoroshiDate']) ?></span>
                <?php endif; ?>
            </div>
        <?php endif; ?>
        <?php if ($meisaiFormData['orderBookSettingDisplayFlag'] === '1' && $meisaiFormData['orderBookSettingKubun'] === '0'): ?>
            <div class="font-bold attention-font-color">
                業態発注分類のオーダーブックからは削除できません。
            </div>
        <?php endif; ?>
        <div id="detailArea" class="<?= h($meisaiFormData['pagingType'] === '2' ? 'detail-area-tablet-scroll' : '') ?>">
        <div id="detailHeaderContainer">
            <table id="detailHeader" class="detail-table <?= h('detail-table' . $classFooterPcOrTablet) ?>">
                <thead>
                <tr>
                    <?php foreach ($colLabelDataList['メイン項目'] as $key => $item): ?>
                        <?php /* ↓全部門のとき、無視する項目IDをここに書く（固定表示で設定に関係なく出力されるため） */ ?>
                        <?php if (!($meisaiFormData['hidZenBumonFlag'] === '1' && in_array($item['項目ID'], [DailyShowItemID::HACCHU_AMOUNT, DailyShowItemID::TOTAL_HACCHU_AMOUNT]))): ?>
                            <?php if ($item['項目ID'] === DailyShowItemID::OB_CONFIG): //【Rev 18.5.15 : OB設定は対応しない（常に非表示）】 ?>
                            <?php elseif ($item['項目ID'] === DailyShowItemID::SHOKUZAI_NAME): ?>
                                <td class="<?= h($item['className']) ?>">
                                    <label class="description">
                                        <?= h($item['表示項目名']) ?>
                                        <input type="hidden" class="id" value="description_shokuzaiName">
                                    </label>
                                </td>
                                <?php if ($meisaiFormData['hidZenBumonFlag'] === '1'): //全部門のとき、食材名称の右に全部門用の項目を出力する ?>
                                    <td class="cell-criteria-field <?= $classHacchuAmountCellWidth ?>">
                                        合計未締発注量
                                    </td>
                                    <?php foreach ($zenBumonDataList as $bumonData): ?>
                                        <td class="cell-criteria-field <?= 'short-width' . $classFooterPcOrTablet ?>">
                                            <?= h($bumonData['部門名称']) ?>
                                        </td>
                                    <?php endforeach; ?>
                                    <?php if ($this->ispc()): /* ↓タブレット時はサブ項目に表示↓ */ ?>
                                        <td class="cell-criteria-field <?= 'short-width' . $classFooterPcOrTablet ?>">
                                            合計発注締済量
                                        </td>
                                    <?php endif; ?>
                                    <td class="cell-criteria-field <?= 'very-short-width' . $classFooterPcOrTablet ?>">
                                        <?= $this->isTablet() ? lfToBr("合計\n発注量") : '合計発注量' ?>
                                    </td>
                                <?php endif; ?>
                            <?php elseif ($item['項目ID'] === DailyShowItemID::NOUHIN_DATE): // 納品日の右隣に使用日を出力する ?>
                                <td class="<?= h($item['className']) ?>">
                                    <label class="description">
                                        <?= h($item['表示項目名']) ?>
                                        <input type="hidden" class="id" value="description_nouhinDate">
                                    </label>
                                </td>
                                <?php if ($meisaiFormData['useDateUseKubun'] !== '0'): ?>
                                    <td class="cell-criteria-field <?= 'middle-short-width' . $classFooterPcOrTablet ?>">
                                        <label class="description">
                                            使用日
                                            <input type="hidden" class="id" value="description_useDate">
                                        </label>
                                    </td>
                                <?php endif; ?>
                            <?php elseif ($item['項目ID'] === DailyShowItemID::HACCHU_SHIME_FINISHED_AMOUNT): ?>
                                <td class="<?= h($item['className']) ?>">
                                    <label class="description">
                                        <?= $this->isTablet() ? lfToBr("発注\n締済量") : '発注締済量' ?>
                                        <input type="hidden" class="id" value="description_hacchuShimeFinishedAmount">
                                    </label>
                                </td>
                            <?php elseif ($item['項目ID'] === DailyShowItemID::HAISOU_PATTERN): ?>
                                <td class="<?= h($item['className']) ?>">
                                    <label class="description">
                                        <?= $this->isTablet() ? lfToBr("配送\nパターン") : '配送パターン' ?>
                                        <input type="hidden" class="id" value="description_haisouPattern">
                                    </label>
                                </td>
                            <?php else: ?>
                                <td class="<?= h($item['className']) ?>">
                                    <?php
                                    $descriptionValue = '';
                                    switch ($item['項目ID']) {
                                        case DailyShowItemID::SUMMARY              :
                                            $descriptionValue = 'description_summary';
                                            break;
                                        case DailyShowItemID::SHOKUZAI_CODE        :
                                            $descriptionValue = 'description_shokuzaiCode';
                                            break;
                                        case DailyShowItemID::HACCHU_AMOUNT        :
                                            $descriptionValue = 'description_hacchuAmount';
                                            break;
                                        case DailyShowItemID::TOTAL_HACCHU_AMOUNT  :
                                            $descriptionValue = 'description_totalHacchuAmount';
                                            break;
                                        case DailyShowItemID::HACCHU_UNIT          :
                                            $descriptionValue = 'description_hacchuUnit';
                                            break;
                                        case DailyShowItemID::IRISU                :
                                            $descriptionValue = 'description_irisu';
                                            break;
                                        case DailyShowItemID::TANKA                :
                                            $descriptionValue = 'description_tanka';
                                            break;
                                        case DailyShowItemID::HACCHU_TANKA         :
                                            $descriptionValue = 'description_hacchuTanka';
                                            break;
                                        case DailyShowItemID::KINGAKU              :
                                            $descriptionValue = 'description_kingaku';
                                            break;
                                        case DailyShowItemID::PREVIOUS_WEEK_AMOUNT :
                                            $descriptionValue = 'description_previousWeekAmount';
                                            break;
                                        case DailyShowItemID::PREVIOUS_HACCHU_DATE :
                                            $descriptionValue = 'description_previousHacchuDate';
                                            break;
                                        case DailyShowItemID::PREVIOUS_AMOUNT      :
                                            $descriptionValue = 'description_previousAmount';
                                            break;
                                        case DailyShowItemID::SHIIRESAKI_NAME      :
                                            $descriptionValue = 'description_shiiresakiName';
                                            break;
                                        case DailyShowItemID::DAIBUNRUI_NAME       :
                                            $descriptionValue = 'description_daibunruiName';
                                            break;
                                        case DailyShowItemID::CHUBUNRUI_NAME       :
                                            $descriptionValue = 'description_chubunruiName';
                                            break;
                                        case DailyShowItemID::UNIT                 :
                                            $descriptionValue = 'description_unit';
                                            break;
                                        case DailyShowItemID::AUTO_CALCULATE_AMOUNT:
                                            $descriptionValue = 'description_autoCalculateAmount';
                                            break;
                                        case DailyShowItemID::TANAOROSHI_NUMBER    :
                                            $descriptionValue = 'description_tanaoroshiNumber';
                                            break;
                                        case DailyShowItemID::HACCHU_METHOD        :
                                            $descriptionValue = 'description_hacchuMethod';
                                            break;
                                        case DailyShowItemID::HACCHU_POINT         :
                                            $descriptionValue = 'description_hacchuPoint';
                                            break;
                                        case DailyShowItemID::ZAIKO                :
                                            $descriptionValue = 'description_zaiko';
                                            break;
                                        case DailyShowItemID::CONST_AMOUNT         :
                                            $descriptionValue = 'description_constAmount';
                                            break;
                                    }
                                    ?>
                                    <?php if ($descriptionValue !== ''): ?>
                                        <label class="description">
                                            <?= h($item['表示項目名']) ?>
                                            <input type="hidden" class="id" value="<?= h($descriptionValue) ?>">
                                        </label>
                                    <?php else: ?>
                                        <?= h($item['表示項目名']) ?>
                                    <?php endif; ?>
                                </td>
                            <?php endif; ?>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </tr>
                </thead>
            </table>
        </div>
        <div id="idDetailTableArea">
    <?php endif; ?>
    <table id="detailTable" class="detail-table <?= h('detail-table' . $classFooterPcOrTablet) ?>">
        <tbody <?= h($meisaiFormData['meisaiOnlyFlag'] !== '1' ? 'id=idDetailTbody' : '') ?> class="detail-tbody">
        <?php foreach ($pagingData->data as $row): ?>
            <?php
            //配送部門への発注では、小分け行追加ボタンは常に非表示
            $classVisibleAddButton = !$row['追加行リスト'] && $row['小分け入力ﾌﾗｸﾞ'] === '1' && $row[DailyShowItemID::SHIIRESAKI_CODE] !== '0' ? '' : 'visibility-hidden';
            $classUseDateValidateDisplayNone = $row['使用日'] === '' || strtotime($row['使用日']) >= strtotime($row[DailyShowItemID::NOUHIN_DATE]) ? '' : 'display-none';
            $classTotalHacchuAmountWidthNotButton = $addRowInputUseKubun === '0' ? 'not-button' : '';
            $classTabletRowHeight = $this->isTablet() ? 'tablet-row-height' : '';
            $classDigitFlag = $row['小数発注ﾌﾗｸﾞ_ﾃｷｽﾄﾎﾞｯｸｽ'] . $row['小数発注ﾌﾗｸﾞ_部門集計'];
            $alreadyKingakuOutput = false;  //各行ごとに合計金額項目を出力したとき true になる
            ?>
            <tr id="meisaiRow_<?= h($row['行番号']) ?>" class="detail-table-row">
                <?= $this->AspitFood->hidden('meisaiRowNumber_' . $row['行番号'], ['value' => $row['行番号']]) ?>
                <?= $this->AspitFood->hidden('summaryKubun', ['value' => $row['摘要区分'], 'id' => 'idView02SummaryKubun_' . $row['行番号']]) ?>
                <?= $this->AspitFood->hidden('shokuzaiName', ['value' => $row['4'], 'id' => 'idView02ShokuzaiName_' . $row['行番号']]) ?>
                <?= $this->AspitFood->hidden('nouhinDate_' . $row['行番号'], ['value' => $row[DailyShowItemID::NOUHIN_DATE], 'id' => 'idView02NouhinDate_' . $row['行番号']]) ?>
                <?= $this->AspitFood->hidden('shokuzaiCode_' . $row['行番号'], ['value' => $row[DailyShowItemID::SHOKUZAI_CODE], 'id' => 'idView02ShokuzaiCode_' . $row['行番号']]) ?>
                <?= $this->AspitFood->hidden('shiiresakiCode_' . $row['行番号'], ['value' => $row[DailyShowItemID::SHIIRESAKI_CODE], 'id' => 'idView02ShiiresakiCode_' . $row['行番号']]) ?>
                <?= $this->AspitFood->hidden('haisouBumonCode_' . $row['行番号'], ['value' => $row['配送部門CD'], 'id' => 'idView02HaisouBumonCode_' . $row['行番号']]) ?>
                <?= $this->AspitFood->hidden('haisouPatternCode_' . $row['行番号'], ['value' => $row[DailyShowItemID::HAISOU_PATTERN_CODE], 'id' => 'idView02HaisouPatternCode_' . $row['行番号']]) ?>
                <?= $this->AspitFood->hidden('useDate_' . $row['行番号'], ['value' => $row['使用日'], 'id' => 'idView02UseDate_' . $row['行番号']]) ?>
                <?= $this->AspitFood->hidden('preUseDate_' . $row['行番号'], ['value' => $row['検索時使用日'], 'id' => 'idView02PreUseDate_' . $row['行番号']]) ?>
                <?= $this->AspitFood->hidden('kamokuCode_' . $row['行番号'], ['value' => $row['科目CD'], 'id' => 'idView02KamokuCode_' . $row['行番号']]) ?>
                <?= $this->AspitFood->hidden('rowCount_' . $row['行番号'], ['value' => count($row['追加行リスト']) + 1, 'class' => 'row-count']) ?>
                <?= $this->AspitFood->hidden('checkDigitType_AddRow_' . $row['行番号'], ['value' => $row['小数発注ﾌﾗｸﾞ_ﾃｷｽﾄﾎﾞｯｸｽ']]) ?>
                <?= $this->AspitFood->hidden('checkDigitType_Bumon_' . $row['行番号'], ['value' => $row['小数発注ﾌﾗｸﾞ_部門集計']]) ?>
                <?= $this->AspitFood->hidden('hacchuAmountLimit_' . $row['行番号'], ['value' => $row['発注量制限数']]) ?>
                <?= $this->AspitFood->hidden('validateFlag_' . $row['行番号'], ['value' => '0']) ?>
                <?= $this->AspitFood->hidden('hacchuTanka_' . $row['行番号'], ['value' => $row[DailyShowItemID::HACCHU_TANKA], 'id' => 'idView02HacchuTanka_' . $row['行番号']]) ?>

                <?php foreach ($colLabelDataList['メイン項目'] as $labelKey => $cell): ?>
                    <?php /* ↓全部門のとき、無視する項目IDをここに書く（固定表示で設定に関係なく出力されるため） */ ?>
                    <?php if (!($meisaiFormData['hidZenBumonFlag'] === '1' && in_array($cell['項目ID'], [DailyShowItemID::HACCHU_AMOUNT, DailyShowItemID::TOTAL_HACCHU_AMOUNT]))): ?>
                        <?php if ($cell['項目ID'] === DailyShowItemID::OB_CONFIG): //【Rev 18.5.15 : OB設定は対応しない（常に非表示）】 ?>
                        <?php elseif ($cell['項目ID'] === DailyShowItemID::SHOKUZAI_NAME): ?>
                            <!--suppress HtmlDeprecatedAttribute --><?php /* bgcolorは削除しても大丈夫と確認出来たら消す */ ?>
                            <td class="<?= h($cell['className']) ?> shokuzai-cell"
                                <?php if ($row['食材表示指定色']): ?>
                                    style="background:linear-gradient(to bottom,<?= h($row['食材表示指定色']) ?>,<?= h($row['食材表示指定色']) ?>);" bgcolor="<?= h($row['食材表示指定色']) ?>"
                                <?php endif; ?>
                            >
                                <?php /* ■タブレット時はサブ項目の生成■ */ ?>
                                <?php if ($this->isTablet()): ?>
                                    <div class="flexbox-flex-start">
                                        <div id="meisaiToggleButton_<?= h($row['行番号']) ?>"
                                             class="text-button meisai-toggle-button transform_90">
                                            <div class="content_triangle"></div>
                                        </div>
                                        <div>
                                            <?= h($row[$cell['項目ID']]) ?>
                                        </div>
                                    </div>
                                    <div id="subContentsTableArea_<?= h($row['行番号']) ?>" class="display-none">
                                        <hr/>
                                        <table class="sub-contents-table">
                                            <?php if ($meisaiFormData['hidZenBumonFlag'] === '1'): ?>
                                                <tr>
                                                    <?php /* 全部門の場合は固定表示 */ ?>
                                                    <td>合計発注締済量</td>
                                                </tr>
                                                <tr>
                                                    <td id="idHacchuShimezumiAmount_<?= $row['行番号'] ?>"
                                                        class="hacchu-complete-amount cell-criteria-field <?= 'short-width' . $classFooterPcOrTablet ?>">
                                                        <?= h($row[DailyShowItemID::HACCHU_SHIME_FINISHED_AMOUNT]) ?>
                                                    </td>
                                                </tr>
                                            <?php endif; ?>
                                            <?php foreach ($colLabelDataList['サブ項目'] as $subCell): ?>
                                                <tr>
                                                    <td><?= h($subCell['表示項目名']) ?></td>
                                                </tr>
                                                <tr>
                                                    <td>
                                                        <?php if ($subCell['項目ID'] === DailyShowItemID::KINGAKU): ?>
                                                            <div id="totalHacchuKingaku_<?= h($row['行番号']) ?>"
                                                                 class="<?= h($subCell['className']) ?>">
                                                                <?= h($row[$subCell['項目ID']]) ?>
                                                            </div>
                                                        <?php elseif ($subCell['項目ID'] === DailyShowItemID::TOTAL_HACCHU_AMOUNT): ?>
                                                            <div id="totalHacchuAmount_<?= h($row['行番号']) ?>_01"
                                                                 class="<?= h($subCell['className']) ?>">
                                                                <?= h($row[$subCell['項目ID']]) ?>
                                                            </div>
                                                        <?php else: ?>
                                                            <div class="<?= h($subCell['className']) ?>">
                                                                <?= h($row[$subCell['項目ID']]) ?>
                                                            </div>
                                                        <?php endif; ?>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                            <?php if ($meisaiFormData['summaryDisplayFlag'] === '1' && $row['摘要区分'] !== '0' && ($row['使用日'] === '' || strtotime($row['使用日']) >= strtotime($row[DailyShowItemID::NOUHIN_DATE]))): ?>
                                                <tr>
                                                    <td>
                                                        <div id="shokuzaiNameText_<?= h($row['行番号']) ?>"
                                                             class="link-text shokuzai-name-text">摘要入力
                                                        </div>
                                                    </td>
                                                </tr>
                                            <?php endif; ?>
                                        </table>
                                    </div>
                                <?php else: ?>
                                    <?php if ($meisaiFormData['summaryDisplayFlag'] === '1' && $row['摘要区分'] !== '0'): ?>
                                        <div id="shokuzaiNameText_<?= h($row['行番号']) ?>"
                                             class="<?= h($row['使用日'] === '' || strtotime($row['使用日']) >= strtotime($row[DailyShowItemID::NOUHIN_DATE]) ? 'link-text shokuzai-name-text' : '') ?>"><?= h($row[$cell['項目ID']]) ?></div>
                                    <?php else: ?>
                                        <div><?= h($row[$cell['項目ID']]) ?></div>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </td>
                            <?php if ($meisaiFormData['hidZenBumonFlag'] === '1'): ?>
                                <?php
                                $totalHacchuAmountZenBumon = ''; /* 全部門合計発注量の集計用 */
                                //合計発注量が空文字の場合、実績無しなので $totalHacchuAmountZenBumon も空文字ならそのままにする
                                if ($zenBumonHacchuAmountDataList[$row['行番号'] . '_01']['合計発注量'] !== '') {
                                    $totalHacchuAmountZenBumon = ($totalHacchuAmountZenBumon === '' ? 0 : $totalHacchuAmountZenBumon) + (float)$zenBumonHacchuAmountDataList[$row['行番号'] . '_01']['合計発注量'];
                                }
                                ?>
                                <?php /* ■全部門のとき、食材名称の右に全部門用の項目を出力する■ */ ?>
                                <td id="idTdHacchuAmount_<?= h($row['行番号']) ?>"
                                    class="hacchu-amount-data cell-criteria-field <?= $classHacchuAmountCellWidth ?>">
                                    <div id="kowakeRowArea_<?= h($row['行番号']) ?>_01"
                                         class="hacchu-amount-cell id-include-kowake <?= h($classUseDateValidateDisplayNone) ?>">
                                        <div class="flexbox-space-between <?= h($classTabletRowHeight) ?>">
                                            <?php if ($addRowInputUseKubun !== '0'): ?>
                                                <div
                                                    class="add-button command-button text-button <?= h($classVisibleAddButton) ?>">
                                                    <?= $addButtonText ?>
                                                </div>
                                            <?php else: ?>
                                                <div><? /* flexbox-space-betweenによる配置レイアウト調整のため必要 */ ?></div>
                                            <?php endif; ?>
                                            <div id="totalHacchuAmount_<?= h($row['行番号']) ?>_01"
                                                 class="flexbox-flex-end total-hacchu-amount <?= h($classTotalHacchuAmountWidthNotButton) ?>"><?= $zenBumonHacchuAmountDataList[$row['行番号'] . '_01']['合計発注量'] ?></div>
                                            <?php if ($addRowInputUseKubun !== '0'): ?>
                                                <div class="<?= h($classDeleteButton) ?> visibility-hidden">
                                                    <?= $deleteButtonText ?>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <?php foreach ($row['追加行リスト'] as $addDataKey => $addRow): ?>
                                        <?php
                                        //追加ボタン・・・最終行のみ表示（小分け番号=10は非表示）
                                        //削除ボタン・・・検索実行後追加行のみ表示
                                        $classVisibleAddButton = count($row['追加行リスト']) === $addDataKey + 1 && $addRow['小分け行番号'] !== '10' && $row['小分け入力ﾌﾗｸﾞ'] === '1' ? '' : 'visibility-hidden';
                                        $classVisibleDeleteButton = $addRow['検索後追加行ﾌﾗｸﾞ'] === '1' && $row['小分け入力ﾌﾗｸﾞ'] === '1' ? '' : 'visibility-hidden';
                                        $rowID = $row['行番号'] . '_' . str_pad($addRow['小分け行番号'], 2, '0', STR_PAD_LEFT);
                                        //合計発注量が空文字の場合、実績無しなので $totalHacchuAmountZenBumon も空文字ならそのままにする
                                        if ($zenBumonHacchuAmountDataList[$rowID]['合計発注量'] !== '') {
                                            $totalHacchuAmountZenBumon = ($totalHacchuAmountZenBumon === '' ? 0 : $totalHacchuAmountZenBumon) + (float)$zenBumonHacchuAmountDataList[$rowID]['合計発注量'];
                                        }
                                        ?>
                                        <div id="kowakeRowArea_<?= h($rowID) ?>"
                                             class="hacchu-amount-cell id-include-kowake <?= h($classUseDateValidateDisplayNone) ?>">
                                            <hr>
                                            <div class="flexbox-space-between <?= h($classTabletRowHeight) ?>">
                                                <?php if ($addRowInputUseKubun !== '0'): ?>
                                                    <div
                                                        class="<?= h($classAddButton) ?> <?= h($classVisibleAddButton) ?>">
                                                        <?= $addButtonText ?>
                                                    </div>
                                                <?php endif; ?>
                                                <div id="totalHacchuAmount_<?= h($rowID) ?>"
                                                     class="flexbox-flex-end total-hacchu-amount <?= h($classTotalHacchuAmountWidthNotButton) ?>"><?= $zenBumonHacchuAmountDataList[$rowID]['合計発注量'] ?></div>
                                                <?php if ($addRowInputUseKubun !== '0'): ?>
                                                    <div
                                                        class="<?= h($classDeleteButton) ?> <?= h($classVisibleDeleteButton) ?>">
                                                        <?= $deleteButtonText ?>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </td>
                                <?php foreach ($zenBumonDataList as $bumonKey => $bumonData): ?>
                                    <?php
                                    $rowID = $row['行番号'] . '_' . ($bumonKey + 1) . '_01';
                                    $addRowID = $row['行番号'] . '_01';
                                    ?>
                                    <td class="hacchu-amount-data-bumon-<?= h($bumonKey + 1) ?> cell-criteria-field <?= 'short-width' . $classFooterPcOrTablet ?>">
                                        <!--suppress HtmlUnknownAttribute --><?php /* divタグにname属性は無いのでＮＧだが、改修は保留。改修可能ならば「data-name」のようにする */ ?>
                                        <div
                                            class="hacchu-amount-cell-bumon id-include-kowake name-include-kowake  <?= h($classTabletRowHeight) ?> <?= h($classUseDateValidateDisplayNone) ?>"
                                            id="bumonCellArea_<?= h($rowID) ?>"
                                            name="bumon_<?= h($addRowID) ?>">
                                            <?php foreach ($zenBumonHacchuAmountDataList[$addRowID] as $bumonCode => $bumonAmountData): ?>
                                                <?php if ($bumonCode == $bumonData['部門CD']): ?>
                                                    <div class="flexbox-center">
                                                    <span id="updateMark_<?= h($rowID) ?>"
                                                          class="update-mark <?= h($classUpdateMark) ?>"><?= h($bumonAmountData['＊マーク']) ?></span>
                                                        <?php if ($this->isTablet()): ?>
                                                            <div class="number-label number-text id-include-kowake"
                                                                 id="hacchuAmount_<?= h($rowID) ?>_Div"><?= h(is_null($bumonAmountData['発注量']) ? '' : $bumonAmountData['発注量']) ?></div>
                                                        <?php endif; ?>
                                                        <?= $this->AspitFood->text('hacchuAmount_' . $rowID, 9, ['value' => is_null($bumonAmountData['発注量']) ? '' : $bumonAmountData['発注量'], 'class' => $classHacchuAmountText . ' id-include-kowake name-include-kowake ' . $classDigitFlag]) ?>
                                                        <?= $this->AspitFood->hidden('hacchuAmountHidden_' . $rowID, ['value' => is_null($bumonAmountData['検索時発注量']) ? '' : $bumonAmountData['検索時発注量'], 'class' => 'id-include-kowake name-include-kowake']) ?>
                                                        <?= $this->AspitFood->hidden('bumonCode_' . $rowID, ['value' => $bumonData['部門CD'], 'class' => 'hidden-bumon-code id-include-kowake name-include-kowake']) ?>
                                                        <?= $this->AspitFood->hidden('updateFlag_' . $rowID, ['value' => '0', 'class' => 'update-flag id-include-kowake name-include-kowake']) ?>
                                                    </div>
                                                <?php endif; ?>
                                            <?php endforeach; ?>
                                        </div>
                                        <?php foreach ($row['追加行リスト'] as $addDataKey => $addRow): ?>
                                            <?php
                                            $rowID = $row['行番号'] . '_' . ($bumonKey + 1) . '_' . str_pad($addRow['小分け行番号'], 2, '0', STR_PAD_LEFT);
                                            $addRowID = $row['行番号'] . '_' . str_pad($addRow['小分け行番号'], 2, '0', STR_PAD_LEFT);
                                            ?>
                                            <!--suppress HtmlUnknownAttribute --><?php /* divタグにname属性は無いのでＮＧだが、改修は保留。改修可能ならば「data-name」のようにする */ ?>
                                            <div
                                                class="hacchu-amount-cell-bumon id-include-kowake name-include-kowake <?= h($classTabletRowHeight) ?> <?= h($classUseDateValidateDisplayNone) ?>"
                                                id="bumonCellArea_<?= h($rowID) ?>"
                                                name="bumon_<?= h($addRowID) ?>">
                                                <hr>
                                                <?php foreach ($zenBumonHacchuAmountDataList[$addRowID] as $bumonCode => $bumonAmountData): ?>
                                                    <?php if ($bumonCode == $bumonData['部門CD']): ?>
                                                        <div class="flexbox-center">
                                                        <span id="updateMark_<?= h($rowID) ?>"
                                                              class="update-mark <?= h($classUpdateMark) ?>"><?= h($bumonAmountData['＊マーク']) ?></span>
                                                            <?php if ($this->isTablet()): ?>
                                                                <div class="number-label number-text id-include-kowake"
                                                                     id="hacchuAmount_<?= h($rowID) ?>_Div">
                                                                    <?= h(is_null($bumonAmountData['発注量']) ? '' : $bumonAmountData['発注量']) ?>
                                                                </div>
                                                            <?php endif; ?>
                                                            <?= $this->AspitFood->text('hacchuAmount_' . $rowID, 9, ['value' => is_null($bumonAmountData['発注量']) ? '' : $bumonAmountData['発注量'], 'class' => $classHacchuAmountText . ' id-include-kowake name-include-kowake ' . $classDigitFlag]) ?>
                                                            <?= $this->AspitFood->hidden('hacchuAmountHidden_' . $rowID, ['value' => $bumonAmountData['検索時発注量'], 'class' => 'id-include-kowake name-include-kowake']) ?>
                                                            <?= $this->AspitFood->hidden('bumonCode_' . $rowID, ['value' => $bumonData['部門CD'], 'class' => 'hidden-bumon-code id-include-kowake name-include-kowake']) ?>
                                                            <?= $this->AspitFood->hidden('updateFlag_' . $rowID, ['value' => '0', 'class' => 'update-flag id-include-kowake name-include-kowake']) ?>
                                                        </div>
                                                    <?php endif; ?>
                                                <?php endforeach; ?>
                                            </div>
                                        <?php endforeach; ?>
                                    </td>
                                <?php endforeach; ?>
                                <?php if ($this->ispc()): /* ↓タブレット時はサブ項目に表示↓ */ ?>
                                    <td id="idHacchuShimezumiAmount_<?= $row['行番号'] ?>"
                                        class="hacchu-complete-amount table-cell-right cell-criteria-field <?= 'short-width' . $classFooterPcOrTablet ?>">
                                        <?= h($row[DailyShowItemID::HACCHU_SHIME_FINISHED_AMOUNT]) ?>
                                    </td>
                                <?php endif; ?>
                                <td id="idTotalHacchuAmountZenBumon_<?= $row['行番号'] ?>"
                                    class="table-cell-right cell-criteria-field <?= 'very-short-width' . $classFooterPcOrTablet ?>">
                                    <?= /* 合計発注未締量 または 合計発注締済量 のどちらかに値がセットされていれば値を表示する */
                                    h((!(is_null($row[DailyShowItemID::HACCHU_SHIME_FINISHED_AMOUNT]) || $row[DailyShowItemID::HACCHU_SHIME_FINISHED_AMOUNT] === '') || !(is_null($totalHacchuAmountZenBumon) || $totalHacchuAmountZenBumon === ''))
                                        ? (($totalHacchuAmountZenBumon ? $totalHacchuAmountZenBumon : 0) + (float)$row[DailyShowItemID::HACCHU_SHIME_FINISHED_AMOUNT]) : '') ?>
                                </td>
                            <?php endif; ?>

                        <?php elseif ($cell['項目ID'] === DailyShowItemID::NOUHIN_DATE): ?>
                            <?php /* ■納品日の右隣に使用日を出力する■ */ ?>
                            <td class="cell-criteria-field <?= h($cell['className']) ?>">
                                <?= h(date_create_immutable($row[$cell['項目ID']])->format('m/d')) ?>
                            </td>
                            <?php if ($meisaiFormData['useDateUseKubun'] !== '0'): ?>
                                <td class="cell-criteria-field <?= 'middle-short-width' . $classFooterPcOrTablet ?>">
                                    <?php if ($row[DailyShowItemID::SHIIRESAKI_CODE] !== '0'): ?>
                                        <div class="flexbox-space-between">
                                            <div class="flexbox-flex-start">
                                            <span id="updateMarkUseDate_<?= h($row['行番号']) ?>"
                                                  class="update-mark-use-date attention-font-color font-bold"><?= h($row['使用日'] === $row['検索時使用日'] ? '' : '＊') ?></span>
                                                <div id="useDateText_<?= h($row['行番号']) ?>"
                                                     class="flexbox-center use-date-change-text link-text
                                                 <?= h($row['使用日'] !== '' && strtotime($row['使用日']) < strtotime($row[$cell['項目ID']]) ? 'attention-font-color' : '') ?>">
                                                    <?php if ($row['使用日'] !== ''): ?>
                                                        <?= h(date_create_immutable($row['使用日'])->format('m/d')) ?>
                                                    <?php else: ?>
                                                        指定無し
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                            <div class="flexbox-flex-end">
                                                <div id="useDateButton_<?= h($row['行番号']) ?>"
                                                     class="command-button text-button use-date-add-button">
                                                    <?= $addButtonText ?>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                </td>
                            <?php endif; ?>

                        <?php elseif ($cell['項目ID'] === DailyShowItemID::HACCHU_AMOUNT): ?>
                            <?php /* ■発注量 には追加/削除ボタン、テキストボックス表示■ */ ?>
                            <td id="idTdHacchuAmount_<?= ($row['行番号']) ?>"
                                class="hacchu-amount-data cell-criteria-field <?= h($cell['className']) ?>">
                                <div id="kowakeRowArea_<?= h($row['行番号']) ?>_01"
                                     class="hacchu-amount-cell id-include-kowake <?= h($classUseDateValidateDisplayNone) ?>">
                                    <div class="flexbox-space-between ">
                                        <?php if ($addRowInputUseKubun !== '0'): ?>
                                            <div class="<?= h($classAddButton) ?> <?= h($classVisibleAddButton) ?>">
                                                <?= $addButtonText ?>
                                            </div>
                                        <?php endif; ?>
                                        <div class="flexbox-center">
                                            <?php
                                            $rowID = $row['行番号'] . '_1_01';
                                            ?>
                                            <span id="updateMark_<?= h($rowID) ?>"
                                                  class="update-mark <?= h($classUpdateMark) ?>"><?= h($row['＊マーク']) ?></span>
                                            <?php if ($this->isTablet()): ?>
                                                <div class="number-label number-text id-include-kowake"
                                                     id="hacchuAmount_<?= h($rowID) ?>_Div"><?= h($row[$cell['項目ID']]) ?></div>
                                            <?php endif; ?>
                                            <?= $this->AspitFood->text('hacchuAmount_' . $rowID, 9, ['value' => is_null($row[$cell['項目ID']]) ? '' : $row[$cell['項目ID']], 'class' => $classHacchuAmountText . ' id-include-kowake name-include-kowake ' . $classDigitFlag]) ?>
                                            <?= $this->AspitFood->hidden('hacchuAmountHidden_' . $rowID, ['value' => $row['検索時発注量'], 'class' => 'id-include-kowake name-include-kowake']) ?>
                                            <?= $this->AspitFood->hidden('bumonCode_' . $rowID, ['value' => $meisaiFormData['bumonCode'], 'class' => 'hidden-bumon-code id-include-kowake name-include-kowake']) ?>
                                            <?= $this->AspitFood->hidden('updateFlag_' . $rowID, ['value' => '0', 'class' => 'update-flag id-include-kowake name-include-kowake']) ?>
                                        </div>
                                        <?php if ($addRowInputUseKubun !== '0'): ?>
                                            <div class="<?= h($classDeleteButton) ?> visibility-hidden">
                                                <?= $deleteButtonText ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <?php foreach ($row['追加行リスト'] as $addDataKey => $addRow): ?>
                                    <?php
                                    //各明細行ごとに最後の小分け追加行 かつ 9番目の小分け追加行でない（=> 10行目でない） かつ 配送部門でない ならば表示
                                    $classVisibleAddButtonAddRow = count($row['追加行リスト']) === $addDataKey + 1 && $addDataKey < 8 && $row['小分け入力ﾌﾗｸﾞ'] === '1' && $row[DailyShowItemID::SHIIRESAKI_CODE] !== '0' ? '' : 'visibility-hidden';
                                    $classVisibleDeleteButton = $addRow['検索後追加行ﾌﾗｸﾞ'] === '1' && $row['小分け入力ﾌﾗｸﾞ'] === '1' ? '' : 'visibility-hidden';
                                    ?>
                                    <div
                                        id="kowakeRowArea_<?= h($row['行番号'] . '_' . str_pad($addRow['小分け行番号'], 2, '0', STR_PAD_LEFT)) ?>"
                                        class="hacchu-amount-cell id-include-kowake <?= h($classUseDateValidateDisplayNone) ?>">
                                        <hr>
                                        <div class="flexbox-space-between">
                                            <?php if ($addRowInputUseKubun !== '0'): ?>
                                                <div
                                                    class="<?= h($classAddButton) ?> <?= h($classVisibleAddButtonAddRow) ?>">
                                                    <?= $addButtonText ?>
                                                </div>
                                            <?php endif; ?>
                                            <div class="flexbox-center">
                                                <?php
                                                $rowID = $row['行番号'] . '_1_' . str_pad($addRow['小分け行番号'], 2, '0', STR_PAD_LEFT);
                                                ?>
                                                <span id="updateMark_<?= h($rowID) ?>"
                                                      class="update-mark <?= h($classUpdateMark) ?>"><?= h($addRow['＊マーク']) ?></span>
                                                <?php if ($this->isTablet()): ?>
                                                    <div class="number-label number-text id-include-kowake"
                                                         id="hacchuAmount_<?= h($rowID) ?>_Div"><?= h($addRow['発注量']) ?>
                                                    </div>
                                                <?php endif; ?>
                                                <?= $this->AspitFood->text('hacchuAmount_' . $rowID, 9, ['value' => is_null($addRow['発注量']) ? '' : $addRow['発注量'], 'class' => $classHacchuAmountText . ' id-include-kowake name-include-kowake ' . $classDigitFlag]) ?>
                                                <?= $this->AspitFood->hidden('hacchuAmountHidden_' . $rowID, ['value' => $addRow['検索時発注量'], 'class' => 'id-include-kowake name-include-kowake']) ?>
                                                <?= $this->AspitFood->hidden('bumonCode_' . $rowID, ['value' => $meisaiFormData['bumonCode'], 'class' => 'hidden-bumon-code id-include-kowake name-include-kowake']) ?>
                                                <?= $this->AspitFood->hidden('updateFlag_' . $rowID, ['value' => '0', 'class' => 'update-flag id-include-kowake name-include-kowake']) ?>
                                            </div>
                                            <?php if ($addRowInputUseKubun !== '0'): ?>
                                                <div
                                                    class="<?= h($classDeleteButton) ?> <?= h($classVisibleDeleteButton) ?>">
                                                    <?= $deleteButtonText ?>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </td>
                        <?php else: ?>
                            <?php /* ■その他の項目■ */ ?>
                            <?php switch ($cell['項目ID']) {
                                case DailyShowItemID::KINGAKU:
                                    $cellID = 'totalHacchuKingaku_' . $row['行番号'];
                                    break;
                                case DailyShowItemID::TOTAL_HACCHU_AMOUNT:
                                    $cellID = 'totalHacchuAmount_' . $row['行番号'] . '_01';
                                    break;
                                case DailyShowItemID::HACCHU_SHIME_FINISHED_AMOUNT:
                                    $cellID = 'idHacchuShimezumiAmount_' . $row['行番号'];
                                    break;
                                case DailyShowItemID::HACCHU_TANKA:
                                    $row[DailyShowItemID::HACCHU_TANKA] = number_format_trim_zero((float)$row[DailyShowItemID::HACCHU_TANKA], 2);
                                    break;
                                default:
                                    $cellID = '';
                            } ?>
                            <td <?= h($cellID !== '' ? 'id=' . $cellID : '') ?>
                                class="cell-criteria-field <?= h($cell['className']) ?>">
                                <?= h($row[$cell['項目ID']]) ?>
                            </td>
                        <?php endif; ?>
                    <?php endif; ?>
                <?php endforeach; ?>
                <?php if (!$alreadyKingakuOutput): ?>
                    <?php /* 合計金額が表示項目に含まれていなければ、隠し項目として保持 */ ?>
                    <td id="totalHacchuKingaku_<?= h($row['行番号']) ?>"
                        class="display-none"><?= h($row[DailyShowItemID::KINGAKU]) ?></td>
                <?php endif; ?>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php if ($meisaiFormData['meisaiOnlyFlag'] !== '1'): ?>
        <?php
        $classHiddenTemplate = 'hidden-template display-none'
        ?>
        </div>
        <div id="additionalRowTemplate" class="<?= h($classHiddenTemplate) ?>">
            <?php if ($meisaiFormData['hidZenBumonFlag'] === '1'): /* 全部門のとき */ ?>
                <div id="kowakeRowArea_---hacchuAmountCell_id---" class="hacchu-amount-cell id-include-kowake">
                    <hr/>
                    <div class="flexbox-space-between">
                        <?php if ($addRowInputUseKubun !== '0'): ?>
                            <div class="<?= h($classAddButton) ?>">
                                <?= $addButtonText ?>
                            </div>
                        <?php else: ?>
                            <div><? /* flexbox-space-betweenによる配置レイアウト調整のため必要 */ ?></div>
                        <?php endif; ?>
                        <div id="totalHacchuAmount_---hacchuAmountCell_id---"
                             class="flexbox-flex-end total-hacchu-amount id-include-kowake <?= h($addRowInputUseKubun === '0' ? 'not-button' : '') ?>">
                        </div>
                        <?php if ($addRowInputUseKubun !== '0'): ?>
                            <div class="<?= h($classDeleteButton) ?>">
                                <?= $deleteButtonText ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php else: /* 全部門でないとき */ ?>
                <div id="kowakeRowArea_---hacchuAmountCell_id---" class="hacchu-amount-cell id-include-kowake">
                    <hr/>
                    <div class="flexbox-space-between">
                        <?php if ($addRowInputUseKubun !== '0'): ?>
                            <div class="<?= h($classAddButton) ?>">
                                <?= $addButtonText ?>
                            </div>
                        <?php endif; ?>
                        <div class="flexbox-center">
                            <span id="updateMark_---replaceID---" class="update-mark <?= h($classUpdateMark) ?>"></span>
                            <?php if ($this->isTablet()): ?>
                                <div class="number-label number-text id-include-kowake"
                                     id="hacchuAmount_---replaceID---_Div"></div>
                            <?php endif; ?>
                            <?php $classHacchuAmount = ($this->isTablet() ? 'display-none text-box ' : 'numeric-9 text-box ') . $classDigitFlag; ?>
                            <?= $this->AspitFood->text('hacchuAmount_---replaceID---', 9, ['class' => 'id-include-kowake name-include-kowake ' . $classHacchuAmount]) ?>
                            <?= $this->AspitFood->hidden('hacchuAmountHidden_---replaceID---', ['class' => 'hacchu-amount-hidden']) ?>
                            <?= $this->AspitFood->hidden('bumonCode_---replaceID---', ['value' => $meisaiFormData['bumonCode'], 'class' => 'hidden-bumon-code id-include-kowake name-include-kowake']) ?>
                            <?= $this->AspitFood->hidden('updateFlag_---replaceID---', ['value' => '0', 'class' => 'update-flag id-include-kowake name-include-kowake']) ?>
                        </div>
                        <?php if ($addRowInputUseKubun !== '0'): ?>
                            <div class="<?= h($classDeleteButton) ?>">
                                <?= $deleteButtonText ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
        <div id="additionalRowTemplate_Bumon" class="<?= h($classHiddenTemplate) ?>">
            <?php if ($meisaiFormData['hidZenBumonFlag'] === '1'): /* 全部門の場合のみ */ ?>
                <!--suppress HtmlUnknownAttribute --><?php /* divタグにname属性は無いのでＮＧだが、改修は保留。改修可能ならば「data-name」のようにする */ ?>
                <div id="bumonCellArea_---replaceID---" name="---hacchuAmountCellBumonName---"
                     class="hacchu-amount-cell-bumon id-include-kowake name-include-kowake">
                    <hr/>
                    <div class="flexbox-center">
                        <span id="updateMark_---replaceID---" class="update-mark <?= h($classUpdateMark) ?>"></span>
                        <?php if ($this->isTablet()): ?>
                            <div class="number-label number-text id-include-kowake"
                                 id="hacchuAmount_---replaceID---_Div"></div>
                        <?php endif; ?>
                        <?php $classHacchuAmount = ($this->isTablet() ? 'display-none text-box ' : 'numeric-9 text-box ') . $classDigitFlag; ?>
                        <?= $this->AspitFood->text('hacchuAmount_---replaceID---', 9, ['class' => 'id-include-kowake name-include-kowake ' . $classHacchuAmount]) ?>
                        <?= $this->AspitFood->hidden('hacchuAmountHidden_---replaceID---', ['class' => 'id-include-kowake name-include-kowake']) ?>
                        <?= $this->AspitFood->hidden('previousAmountTextBox') ?>
                        <?= $this->AspitFood->hidden('bumonCode_---replaceID---', ['value' => '---bumonCode---', 'class' => 'hidden-bumon-code id-include-kowake name-include-kowake']) ?>
                        <?= $this->AspitFood->hidden('updateFlag_---replaceID---', ['value' => '0', 'class' => 'update-flag id-include-kowake name-include-kowake']) ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
        <div class="display-none" id="idNotVisibleDetailTableArea"></div>
        </div>

        <?= $this->Form->end(); ?>

        <?php if ($meisaiFormData['pagingType'] !== '2'): ?>
            <div class="flexbox-space-start flexbox-space-between pagination-area">
                <?= $this->AspitPaginator->create($pagingData, 'meisaiUnder_'); ?>
                <?php if ($this->isPc()): ?>
                    <div class="flexbox-flex-end amount-modify-description-area">
                        <span class="AmountModifyMark">＊</span>マークは未更新を表しています。
                    </div>
                <?php endif; ?>
            </div>
            <?php if ($this->isTablet()): ?>
                <div class="amount-modify-description-area">
                    <span class="AmountModifyMark">＊</span>マークは未更新を表しています。
                </div>
            <?php endif; ?>
        <?php endif; ?>
    <?php endif; ?>
<?php else: ?>
    <?php if ($meisaiFormData['meisaiOnlyFlag'] === '1'): ?>
        loading
    <?php endif; ?>
<?php endif; ?>
<?php if ($meisaiFormData['meisaiOnlyFlag'] !== '1'): ?>
    <?php if ($resultCode === CODE_SEARCHED_RECORD_LIMIT_OVER) : ?>
        <input type="hidden" id="searchRecordLimitNumber" value="<?= h($meisaiFormData['searchRecordLimit']) ?>"/>
    <?php endif; ?>
    <input type="hidden" id="resultCode" value="<?= h($resultCode) ?>"/>
<?php endif; ?>
<?php if ($meisaiFormData['meisaiOnlyFlag'] !== '1'): ?>
    <?php
    if ($this->isTablet()):
        echo '</div>';
        //タブレット時に限り、div#idView02DivTablet終了
    endif;
    ?>
<?php endif; ?>
