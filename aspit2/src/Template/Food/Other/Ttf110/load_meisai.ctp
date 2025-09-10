<?php
//インポート
use App\Common\Item\PagingItem;
use App\View\AspitFoodView;

/**
 * 「得意先特別条件承認・確認画面」の明細画面のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $requestData
 * @var PagingItem    $pagingData
 * @var bool          $isShiiresaki
 * @var array         $answerType
 * @var bool          $isShowAnswerTypeSelect
 * @version  Rev 25.5.19  V2A9-415 得意先特別条件設定を利用したリベート管理機能開発（s-1179） 新規作成 by 山下、森口
 */

/**
 * 企業(上段)と仕入先(下段)で内容が異なる場合、背景色変更classを返すための関数
 *
 * @param     $data1 `企業`(上段)の値
 * @param     $data2 `仕入先`(下段)の値
 * @return string 背景色変更classまたは空文字
 */

//TODO:仕様確定後見直し
function getDifferenceClass($data1, $data2): string
{
    return ((string)$data1 == (string)$data2) ? '' : 'difference-item';
}


//TODO: 各プログラムでは画面設計に合わせて実装してください。不要な場合はファイルごと削除してください。
?>

<?php if ($pagingData->total > 0): ?>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'meisaiForm', 'type' => 'post']); ?>
    <div class="cell-background-color">
        <div>
            <span class="background-color-blue"></span>：&nbsp;&nbsp; 上段に企業が設定した内容、下段に仕入先が設定した内容が表示されます
        </div>
        <div>
            <span class="background-color-red"></span>：&nbsp;&nbsp; 企業と仕入先で内容が異なる場合、背景色が変わります
        </div>
        <div>
            ※状態 = 「未確認」は、当画面の一覧に表示されたタイミングで、状態が「確認中」へ遷移します。
        </div>
    </div>
    <div id="checkButtonArea_loadMeisai" class="flexbox-flex-start">
        <?= $this->AspitPaginator->toggle_checkbox_on('ページ内', 'loadMeisai_'); ?>
        <?= $this->AspitPaginator->toggle_checkbox_off('ページ内', 'loadMeisai_'); ?>
        <div id="bulkSetAnswer" class="flexbox-flex-start">
            回答区分一括設定
            <?= $this->AspitFood->select('bulkSetAnswerType', $answerType) ?>
            <div id="loadMeisai_bulkSetAnswerTypeBtn" class="pagination-button text-button">ページ内一括設定</div>
        </div>
    </div>
    <div id="paginationArea_loadMeisai" class="flexbox-space-between width-full">
        <?= $this->AspitPaginator->create($pagingData, 'loadMeisai_'); ?>
    </div>
    <div id="detailArea_loadMeisai">
        <table id="detailTable_loadMeisai" class="detail-table">
            <thead>
                <tr>
                    <?php
                    //TODO: 画面内容が確定したら作成(支払区分が追加されそうなのでCSSは完成ではない)
                    ?>
                    <?php if ($isShowAnswerTypeSelect): ?>
                        <td class="answer-type-select" rowspan="3">回答区分<br>一括設定</td>
                    <?php endif; ?>
                    <td class="application-no" colspan="2">申請No</td>
                    <td class="regular-client-name" colspan="5">得意先名</td>
                    <td class="product-name" colspan="5">商品名</td>
                    <td class="kigyo-name">
                        <?php if ($isShiiresaki): ?>
                            企業名
                        <?php else: ?>
                            仕入先名
                        <?php endif; ?>
                    </td>
                </tr>
                <tr>
                    <td class="status">状態</td>
                    <td class="requested-date">依頼日</td>
                    <td class="irisu">入数</td>
                    <td class="wholesale-price" rowspan="2">仕切単価</td>
                    <td class="normal-net" rowspan="2">通常NET</td>
                    <td class="condition-amount" rowspan="2">条件額</td>
                    <td class="final-net" rowspan="2">最終NET</td>
                    <td class="continuation-distinction" rowspan="2">継続区分</td>
                    <td class="kikan" rowspan="2">期間（月）</td>
                    <td class="begin-date" rowspan="2">開始日</td>
                    <td class="end-date" rowspan="2">終了日</td>
                    <td class="comment" rowspan="2">コメント</td>
                    <td class="tenpo-name">
                        <?php if ($isShiiresaki): ?>店舗名<?php endif; ?>
                    </td>
                </tr>
                <tr>
                    <td class="answer-type">回答区分</td>
                    <td class="response-date">回答希望日</td>
                    <td class="payment-method">支払区分</td>
                    <td class="representative">
                        <?php if ($isShiiresaki): ?>
                            企業担当者名
                        <?php else: ?>
                            仕入先担当者名
                        <?php endif; ?>
                    </td>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($pagingData->data as $key => $row): ?>
                    <?php
                    // 編集可能フラグ
                    // ステータスCDが「1:未割当」「2:未確認」「3:確認中」の場合、編集可能とする
                    if ($row['ステータスCD'] == '1' || $row['ステータスCD'] == '2' || $row['ステータスCD'] == '3') :
                        $editable = true;
                    else :
                        $editable = false;
                    endif;
                    ?>
                    <tr>
                        <?php if ($isShowAnswerTypeSelect): ?>
                            <td class="answer-type-select" rowspan="3">
                                <?= $this->AspitFood->checkbox('answerTypeSelect_' . $key, ['checked' => $row['選択フラグ'], 'class' => 'answer-type-select']); ?>
                            </td>
                        <?php endif; ?>
                        <td class="application-no" colspan="2">
                            <span class="show-layer-detail link-text" data-application-no="<?= h($row['申請No']); ?>"
                                data-sub-no="<?= h($row['枝番']); ?>">
                                <?= h($row['申請No'] . ($row['枝番'] === '0' ? '' : '-' . $row['枝番'])) ?>
                            </span>
                        </td>
                        <td class="regular-client-name" colspan="5">
                            <?= h('(' . $row['得意先コード'] . ')' . $row['得意先名']) ?>
                        </td>
                        <td class="product-name" colspan="5">
                            <?= h('(' . $row['商品コード'] . ')' . $row['商品名']) ?>
                        </td>
                        <td class="kigyo-name">
                            <?php if ($isShiiresaki): ?>
                                <?= h($row['企業名称']) ?>
                            <?php else: ?>
                                <?= h($row['仕入先名称']) ?>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <tr>
                        <td class="status">
                            <?php
                            switch ($row['ステータスCD']) {
                                case '1':
                                    $statusName = '未割当';
                                    break;
                                case '2':
                                    $statusName = '未確認';
                                    break;
                                case '3':
                                    $statusName = '確認中';
                                    break;
                                case '4':
                                    $statusName = '承認待ち';
                                    break;
                                case '5':
                                    $statusName = '完了';
                                    break;
                                case '9':
                                    $statusName = '取下';
                                    break;
                                default:
                                    $statusName = '';
                                    break;
                            }
                            ?>
                            <?= $statusName ?>
                        </td>
                        <td class="requested-date">
                            <?= h(date_create($row['依頼日'])->format('Y年m月d日')) ?>
                        </td>
                        <td class="irisu">
                            <?= number_format($row['入数'], 3) ?>
                        </td>
                        <td class="wholesale-price">
                            <?php /* 企業からの仕切単価は表示しない */ ?>
                        </td>
                        <td class="normal-net">
                            <?= !empty($row['通常NET']) ? number_format($row['通常NET'], 3) : '' ?>
                        </td>
                        <td class="condition-amount">
                            <?= !empty($row['条件額']) ? number_format($row['条件額'], 3) : '' ?>
                        </td>
                        <td class="final-net">
                            <?= !empty($row['最終NET']) ? number_format($row['最終NET'], 3) : '' ?>
                        </td>
                        <td class="continuation-distinction">
                            <?php
                            switch ($row['継続区分']) {
                                case '0':
                                    $continuationDistinction = '定期';
                                    break;
                                case '1':
                                    $continuationDistinction = 'スポット';
                                    break;
                                case '2':
                                    $continuationDistinction = '自動継続';
                                    break;
                                default:
                                    $continuationDistinction = '';
                                    break;
                            }
                            ?>
                            <?= $continuationDistinction ?>
                        </td>
                        <td class="kikan">
                            <?= h($row['期間']) ?>
                        </td>
                        <td class="begin-date">
                            <?= !empty($row['開始日']) ? date_create($row['開始日'])->format('Y年m月d日') : '' ?>
                        </td>
                        <td class="end-date">
                            <?= !empty($row['終了日']) ? date_create($row['終了日'])->format('Y年m月d日') : '' ?>
                        </td>
                        <td class="shiiresaki-comment" rowspan="2">
                            <?= $this->AspitFood->text('shiiresakiComment_' . $key, 30, ['class' => 'width-full', 'val' => $row['仕入先コメント']]); ?>
                        </td>
                        <td class="tenpo-name">
                            <?php if ($isShiiresaki): ?><?= h($row['店舗名称']) ?><?php endif; ?>
                        </td>
                    </tr>
                    <tr>
                        <td class="answer-type">
                            <?= $this->AspitFood->select('answerType_' . $key, $answerType, ['class' => 'answerTypeLoadMeisai', 'value' => h($row['回答区分'])]); ?>
                        </td>
                        <td class="response-date">
                            <?= h(date_create($row['回答希望日'])->format('Y年m月d日')) ?>
                        </td>
                        <td class="payment-method">
                            <?= h($row['支払区分']) ?>
                        </td>
                        <td class="shiiresaki-wholesale-price">
                            <?php if ($editable): ?>
                                <?= $this->AspitFood->text('shiiresakiWholesalePrice_' . $key, 30, ['class' => 'width-full', 'val' => $row['仕入先提示_仕切単価']]); ?>
                            <?php else: ?>
                                <?= !empty($row['仕入先提示_仕切単価']) ? number_format($row['仕入先提示_仕切単価'], 3) : '' ?>
                            <?php endif; ?>
                        </td>
                        <td class="shiiresaki-normal-net">
                            <?php if ($row['通常NET入力可否フラグ'] && $editable): ?>
                                <?= $this->AspitFood->text('shiiresakiNormalNet_' . $key, 30, ['class' => 'width-full', 'val' => $row['仕入先提示_通常NET']]); ?>
                            <?php else: ?>
                                <?= !empty($row['仕入先提示_通常NET']) ? number_format($row['仕入先提示_通常NET'], 3) : '' ?>
                            <?php endif; ?>
                        </td>
                        <td class="shiiresaki-condition-amount">
                            <?php if ($row['条件額入力可否フラグ'] && $editable): ?>
                                <?= $this->AspitFood->text('shiiresakiConditionAmount_' . $key, 30, ['class' => 'width-full', 'val' => $row['仕入先提示_条件額']]); ?>
                            <?php else: ?>
                                <?= !empty($row['仕入先提示_条件額']) ? number_format($row['仕入先提示_条件額'], 3) : '' ?>
                            <?php endif; ?>
                        </td>
                        <td class="shiiresaki-final-net">
                            <?php if ($row['最終NET入力可否フラグ'] && $editable): ?>
                                <?= $this->AspitFood->text('shiiresakiFinalNet_' . $key, 30, ['class' => 'width-full', 'val' => $row['仕入先提示_最終NET']]); ?>
                            <?php else: ?>
                                <?= !empty($row['仕入先提示_最終NET']) ? number_format($row['仕入先提示_最終NET'], 3) : '' ?>
                            <?php endif; ?>
                        </td>
                        <td class="shiiresaki-continuation-distinction">
                            <?php
                            $continuationDistinctionList = [];
                            if ($row['定期変更可フラグ']) {
                                $continuationDistinctionList += [
                                    '0' => '定期'
                                ];
                            }
                            if ($row['スポット変更可フラグ']) {
                                $continuationDistinctionList += [
                                    '1' => 'スポット'
                                ];
                            }
                            if ($row['自動継続変更可フラグ']) {
                                $continuationDistinctionList += [
                                    '2' => '自動継続'
                                ];
                            }
                            ?>
                            <?php if ($editable && !empty($continuationDistinctionList)): ?>
                                <?= $this->AspitFood->select('shiiresakiContinuationDistinction_' . $key, $continuationDistinctionList, ['class' => 'continuationDistinctionLoadMeisai', 'value' => h($row['継続区分'])]); ?>
                            <?php else: ?>
                                <?php
                                switch ($row['仕入先提示_継続区分']) {
                                    case '0':
                                        $continuationDistinction = '定期';
                                        break;
                                    case '1':
                                        $continuationDistinction = 'スポット';
                                        break;
                                    case '2':
                                        $continuationDistinction = '自動継続';
                                        break;
                                    default:
                                        $continuationDistinction = '';
                                        break;
                                }
                                ?>
                                <?= $continuationDistinction ?>
                            <?php endif; ?>
                        </td>
                        <td class="period-months">
                            <?php if ($editable): ?>
                                <?= $this->AspitFood->text('periodMonths_' . $key, 30, ['class' => 'width-full', 'val' => $row['仕入先提示_コメント']]); ?>
                            <?php else: ?>
                                <?= !empty($row['仕入先提示_期間']) ? number_format($row['仕入先提示_期間']) : '' ?>
                            <?php endif; ?>
                        </td>
                        <td class="shiiresaki-begin-date">
                            <?php //TODO:minyear・maxyearを確認する
                            ?>
                            <?php if ($editable): ?>
                                <?= $this->AspitFood->nengappi('shiiresakiBeginDate_' . $key, 2020, 2100, $row['仕入先提示_開始日'], ['unlimitedYear' => true, 'withoutWeek' => true]); ?>
                            <?php else: ?>
                                <?= !empty($row['仕入先提示_開始日']) ? date_create($row['仕入先提示_開始日'])->format('Y年m月d日') : '' ?>
                            <?php endif; ?>
                        </td>
                        <td class="shiiresaki-end-date">
                            <?= !empty($row['仕入先提示_終了日']) ? date_create($row['仕入先提示_終了日'])->format('Y年m月d日') : '' ?>
                        </td>
                        <td class="representative">
                            <?php if ($isShiiresaki): ?>
                                <?= h($row['企業担当者']) ?>
                            <?php else: ?>
                                <?= h($row['仕入先担当者']) ?>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?= $this->AspitFood->hidden('key', ['val' => $key]); ?>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?php /*▼▼▼ 検索時のパラメータ ▼▼▼*/ ?>
    <?php
    /**
     * meisaiFormに含まれる名称かどうか判定
     *
     * @param string $name 名称
     * @return bool meisaiFormに含まれる名称の場合true
     */
    $includeFormName = function (string $name) {
        $nameList = ['page', 'limit', 'aspitDummy', 'key', 'detailCount'];
        if (in_array($name, $nameList)) {
            return true;
        }
        $prefixList = [
            'answerTypeSelect_',
            'answerType_',
            'applicationNo_',
            'subNo_',
            'shiiresakiNormalNet_',
            'shiiresakiConditionAmount_',
            'shiiresakiFinalNet_',
            'shiiresakiBeginDate_',
            'shiiresakiComment_'
        ];
        foreach ($prefixList as $prefix) {
            if (strpos($name, $prefix) === 0) {
                return true;
            }
        }
        return false;
    };
    ?>
    <?php foreach ($requestData as $name => $value): ?>
        <?php if (!$includeFormName($name)): ?>
            <input type="hidden" name="<?= h($name) ?>" value="<?= h($value) ?>" />
        <?php endif; ?>
    <?php endforeach; ?>
    <?php /*▲▲▲ 検索時のパラメータ ▲▲▲*/ ?>

    <?= $this->AspitFood->hidden('detailCount', ['val' => count($pagingData->data)]); ?>
    <?= $this->AspitFood->formEnd(); ?>
    <div id="paginationArea_loadMeisai_bottom" class="flexbox-space-between width-full">
        <?= $this->AspitPaginator->create($pagingData, 'loadMeisai_bottom_'); ?>
    </div>
<?php endif; ?>
<input type="hidden" id="resultCode_loadMeisai" value="<?= h($resultCode) ?>" />