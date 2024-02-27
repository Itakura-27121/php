<?php
//インポート
use App\Common\Enum\Food\ExistsFilter;
use App\Common\Item\PagingItem;
use App\Controller\Food\Master\Item\Tmf490ColumnDefine;
use App\View\AspitFoodView;

/**
 * 「業者食材一覧」の明細画面のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $showTable
 * @var PagingItem    $pagingData
 * @var array         $meisaiFormData
 * @var int           $fixedCols
 * @var bool          $isDisplayDeleteRelease
 * @var bool          $isDisplayConfirm
 * @var bool          $existDeleteCheck
 * @var bool          $existConfirm
 * @var bool          $isChoai
 * @version Rev 18.9.6   No.18_041  食材マスタ関連機能改修 新規作成 by 村井
 * @version Rev 18.9.6   No.18_041  食材マスタ関連機能改修 修正 by 吉村
 */
// 値の表示形式用
$columnAlignInfo = Tmf490ColumnDefine::getColumnAlignInfo();

$deleteExpectedFood = $meisaiFormData['deleteExpectedFood'];
$toggleCheckboxTitlePrefix = ($deleteExpectedFood === ExistsFilter::EXISTS || $isDisplayConfirm) ? 'ページ内' : '';

$fixedHead = 'rows: 1; cols: ' . $fixedCols . '; body-header-id:commandContainer; box-shadow:0 0 0 0;';
?>

<?php if ($pagingData->total > 0): ?>
    <div class="color-sample-container">
        <label class="shokuzai-cell-normal"></label><span>：&nbsp;&nbsp; 通常（承認済み）</span>
        <?php if (!$isChoai): ?>
            <label class="shokuzai-cell-unapproved"></label><span>：&nbsp;&nbsp; 未承認</span>
            <label class="shokuzai-cell-rejected"></label><span>：&nbsp;&nbsp; 承認却下</span>
        <?php endif; ?>
        <label class="shokuzai-cell-unmatched"></label><span>：&nbsp;&nbsp; 企業との単価アンマッチ</span>
        <label class="shokuzai-cell-discontinued"></label><span>：&nbsp;&nbsp; 取扱終了</span>
        <?php if ($isDisplayDeleteRelease): ?>
            <label class="shokuzai-cell-delete"></label><span>：&nbsp;&nbsp; 削除予定</span>
        <?php endif; ?>
    </div>

    <?= $this->AspitFood->formCreate(NULL, ['id' => 'meisaiForm', 'type' => 'post']); ?>
    <div id="paginationArea_loadMeisai" class="flexbox-space-between">
        <?= $this->AspitPaginator->create($pagingData, 'loadMeisai_', $toggleCheckboxTitlePrefix); ?>
    </div>

    <div id="detailArea_loadMeisai">
        <!--suppress HtmlUnknownAttribute : ヘッダ固定の為 -->
        <table id="detailTable_loadMeisai" class="detail-table" _fixedhead="<?= $fixedHead; ?>">
            <thead id="loadMeisai_table_header">
            <tr>
                <?php if ($isDisplayDeleteRelease): ?>
                    <td class="check table-cell-center" data-row="削除予定">削除<br>予定</td>
                <?php endif; ?>
                <?php foreach ($showTable as $show): ?>
                    <?php if ($show['TBL項目名'] === '確認ﾌﾗｸﾞ'): ?>
                        <td class="check" data-row="確認">確認</td>
                    <?php else: ?>
                        <td data-row="<?= h($show['TBL項目名']); ?>"><?= h($show['表示項目名']); ?></td>
                    <?php endif; ?>
                <?php endforeach; ?>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($pagingData->data as $key => $row): ?>
                <tr class="<?= $row['shokuzai-cell-class']; ?>">
                    <?php if ($isDisplayDeleteRelease): ?>
                        <td class="check table-cell-center">
                            <?php
                            //検索条件部の削除予定食材項目で
                            //「削除予定食材のみを対象とする」を選択時、削除予定列をチェックボックス表示
                            //それ以外の場合は、ラベル表示
                            ?>
                            <?php if ($deleteExpectedFood === ExistsFilter::EXISTS): ?>
                                <input type="hidden" name="key" value="<?= h($key) ?>"/>
                                <?php if ($row['削除予定日付'] < '9999/99/99'): ?>
                                    <?= $this->AspitFood->hidden('shokuzaiId_' . $key, ['value' => $row['食材ID']]); ?>
                                    <?= $this->AspitFood->checkbox('deleteFlag_' . $key, ['class' => 'check deleteFlag', 'checked' => ($row['削除チェック'])]); ?>
                                <?php endif; ?>
                            <?php else: ?>
                                <?php if ($row['削除予定日付'] !== '9999/99/99'): ?>
                                    対象
                                <?php endif; ?>
                            <?php endif; ?>
                        </td>
                    <?php endif; ?>
                    <?php foreach ($showTable as $show): ?>
                        <?php if ($show['TBL項目名'] === '確認ﾌﾗｸﾞ'): ?>
                            <td class="check table-cell-center">
                                <input type="hidden" name="key" value="<?= h($key) ?>"/>
                                <?php
                                //企業更新ﾌﾗｸﾞ＝1かつ、仕入先食材名称＞''かつ、仕入先食材ｶﾅ名称＞''の場合のみチェックボックスを表示
                                ?>
                                <?php if ($row['企業更新ﾌﾗｸﾞ'] > 0 && $row['仕入先食材名称'] > '' && $row['仕入先食材ｶﾅ名称'] > ''): ?>
                                    <?= $this->AspitFood->hidden('shokuzaiId_' . $key, ['value' => $row['食材ID']]); ?>
                                    <?= $this->AspitFood->checkbox('confirmFlag_' . $key, ['class' => 'check confirmFlag', 'checked' => ($row['確認ﾌﾗｸﾞ'])]); ?>
                                <?php endif; ?>
                            </td>
                        <?php else: ?>
                            <?php
                            $columnName = $show['TBL項目名'];
                            $align = $columnAlignInfo[$columnName];
                            ?>
                            <td class="table-cell-<?= $align; ?>"><?= Tmf490ColumnDefine::formatValue($columnName, $row, $key); ?></td>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <div class="display-none">
            <?php /*▼▼▼ 仕入先食材マスタ起動用の隠しパラメータ ▼▼▼*/ ?>
            <?php foreach ($pagingData->data as $key => $row): ?>
                <div id="link-parameter-<?= $key; ?>">
                    <?= $this->AspitFood->hidden('', ['class' => 'shokuzaiId', 'value' => $row['食材ID']]); ?>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php /*▼▼▼ 検索時のパラメータ ▼▼▼*/ ?>
    <input type="hidden" name="createDateTime" value="<?= h($meisaiFormData['createDateTime']) ?>"/>
    <?php
    $exclude = ['aspitDummy', 'page', 'limit', 'pageLimit', 'key', 'createDateTime', 'deleteExpectedFood', 'sortKey', 'sortSequence', 'detailCount'];
    ?>
    <?php foreach ($meisaiFormData as $key => $value): ?>
        <?php if (!in_array($key, $exclude) && strpos($key, 'shokuzaiId_') !== 0 && strpos($key, 'confirmFlag_') !== 0 && strpos($key, 'deleteFlag_') !== 0): ?>
            <input type="hidden" name="<?= h($key) ?>" value="<?= h($value) ?>"/>
        <?php endif; ?>
    <?php endforeach; ?>
    <?= $this->AspitFood->hidden('deleteExpectedFood', ['val' => h($meisaiFormData['deleteExpectedFood'])]); ?>
    <?= $this->AspitFood->hidden('sortKey', ['val' => h($meisaiFormData['sortKey'])]); ?>
    <?= $this->AspitFood->hidden('sortSequence', ['val' => h($meisaiFormData['sortSequence'])]); ?>
    <?= $this->AspitFood->hidden('detailCount', ['val' => count($pagingData->data)]); ?>
    <?= $this->AspitFood->formEnd(); ?>

    <div id="paginationArea_loadMeisai_footer" class="flexbox-space-between">
        <?= $this->AspitPaginator->create($pagingData, 'loadMeisaiUnder_', $toggleCheckboxTitlePrefix); ?>
    </div>

    <div class="color-sample-container">
        <label class="shokuzai-cell-normal"></label><span>：&nbsp;&nbsp; 通常（承認済み）</span>
        <?php if (!$isChoai): ?>
            <label class="shokuzai-cell-unapproved"></label><span>：&nbsp;&nbsp; 未承認</span>
            <label class="shokuzai-cell-rejected"></label><span>：&nbsp;&nbsp; 承認却下</span>
        <?php endif; ?>
        <label class="shokuzai-cell-unmatched"></label><span>：&nbsp;&nbsp; 企業との単価アンマッチ</span>
        <label class="shokuzai-cell-discontinued"></label><span>：&nbsp;&nbsp; 取扱終了</span>
        <?php if ($isDisplayDeleteRelease): ?>
            <label class="shokuzai-cell-delete"></label><span>：&nbsp;&nbsp; 削除予定</span>
        <?php endif; ?>
    </div>

    <?= $this->AspitFood->hidden('isDisplayConfirm', ['val' => $isDisplayConfirm ? 1 : 0]); ?>
    <?= $this->AspitFood->hidden('isDisplayDeleteRelease', ['val' => $isDisplayDeleteRelease ? 1 : 0]); ?>
    <?= $this->AspitFood->hidden('existDeleteCheck', ['val' => h($existDeleteCheck)]); ?>
    <?= $this->AspitFood->hidden('existConfirm', ['val' => h($existConfirm)]); ?>
<?php endif; ?>
<input type="hidden" id="resultCode_loadMeisai" value="<?= h($resultCode) ?>"/>

