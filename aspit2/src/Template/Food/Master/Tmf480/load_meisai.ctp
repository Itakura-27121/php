<?php
//インポート
use App\Common\Item\PagingItem;
use App\Controller\Food\Master\Item\Tmf480ColumnDefine;
use App\View\AspitFoodView;

/**
 * 「企業食材一覧」の明細画面のCTPファイル。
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
 * @var bool          $existDeleteCheck
 * @var bool          $isSVR
 * @version Rev 18.9.6   No.18_041  食材マスタ関連機能改修 新規作成 by 村井
 * @version Rev 18.9.6   No.18_041  食材マスタ関連機能改修 修正 by 吉村
 * @version Rev 25.8.21  V2A9-1040 SVRの食材マスタ編集権限付与対応（s-1324） by 藤原
 */

// 値の表示形式用
$columnAlignInfo = Tmf480ColumnDefine::getColumnAlignInfo();

$fixedHead = 'rows: 1; cols: ' . $fixedCols . '; body-header-id:commandContainer; box-shadow:0 0 0 0;';
?>
<?php if ($pagingData->total > 0): ?>
    <div class="color-sample-container">
        <label class="shokuzai-cell-normal"></label><span>：&nbsp;&nbsp; 通常（承認済み）</span>
        <label class="shokuzai-cell-unapproved"></label><span>：&nbsp;&nbsp; 未承認</span>
        <label class="shokuzai-cell-rejected"></label><span>：&nbsp;&nbsp; 承認却下</span>
        <label class="shokuzai-cell-prohibited"></label><span>：&nbsp;&nbsp; 使用不可</span>
        <label class="shokuzai-cell-unused"></label><span>：&nbsp;&nbsp; 全店未使用</span>
        <label class="shokuzai-cell-unmatched"></label><span>：&nbsp;&nbsp; 仕入先との単価アンマッチ</span>
        <?php if ($isDisplayDeleteRelease): ?>
            <label class="shokuzai-cell-delete"></label><span>：&nbsp;&nbsp; 削除予定</span>
        <?php endif; ?>
    </div>

    <?= $this->AspitFood->formCreate(NULL, ['id' => 'meisaiForm', 'type' => 'post']); ?>
    <div id="paginationArea_loadMeisai" class="flexbox-space-between">
        <?= $this->AspitPaginator->create($pagingData, 'loadMeisai_', $isDisplayDeleteRelease ? 'ページ内' : ''); ?>
    </div>

    <div id="detailArea_loadMeisai">
        <!--suppress HtmlUnknownAttribute : ヘッダ固定の為 -->
        <table id="detailTable_loadMeisai" class="detail-table" _fixedhead="<?= $fixedHead; ?>">
            <thead id="loadMeisai_table_header">
            <tr>
                <?php if ($isDisplayDeleteRelease): ?>
                    <td class="check table-cell-center" data-row="選択">選択</td>
                <?php endif; ?>
                <?php if ($isSVR): ?>
                    <td>企業ｺｰﾄﾞ</td>
                    <td>企業名称</td>
                <?php endif; ?>
                <?php foreach ($showTable as $show): ?>
                    <td data-row="<?= h($show['TBL項目名']); ?>"><?= h($show['表示項目名']); ?></td>
                <?php endforeach; ?>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($pagingData->data as $key => $row): ?>
                <tr class="<?= $row['shokuzai-cell-class']; ?>">
                    <?php if ($isDisplayDeleteRelease): ?>
                        <td class="check table-cell-center">
                            <input type="hidden" name="key" value="<?= h($key) ?>"/>
                            <?= $this->AspitFood->hidden('kigyoCode_' . $key, ['value' => $row['企業CD']]); ?>
                            <?= $this->AspitFood->hidden('kigyoShokuzaiCode_' . $key, ['value' => $row['企業食材CD']]); ?>
                            <?= $this->AspitFood->hidden('shokuzaiId_' . $key, ['value' => $row['食材ID']]); ?>
                            <?php if ($row['削除予定日付'] < '9999/99/99'): ?>
                                <?= $this->AspitFood->checkbox('deleteFlag_' . $key, ['class' => 'check deleteFlag', 'checked' => ($row['削除チェック'])]); ?>
                            <?php endif; ?>
                        </td>
                    <?php endif; ?>
                    <?php foreach ($showTable as $show): ?>
                        <?php
                        $columnName = $show['TBL項目名'];
                        $align = $columnAlignInfo[$columnName];
                        ?>
                        <td class="table-cell-<?= $align; ?>"><?= Tmf480ColumnDefine::formatValue($columnName, $row, $key); ?></td>
                    <?php endforeach; ?>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <div class="display-none">
            <?php /*▼▼▼ 企業食材マスタ起動用の隠しパラメータ ▼▼▼*/ ?>
            <?php foreach ($pagingData->data as $key => $row): ?>
                <div id="link-parameter-<?= $key; ?>">
                    <?= $this->AspitFood->hidden('', ['class' => 'kigyoShokuzaiCode', 'value' => $row['企業食材CD']]); ?>
                    <?= $this->AspitFood->hidden('', ['class' => 'shiiresakiCode', 'value' => $row['業者CD']]); ?>
                    <?= $this->AspitFood->hidden('', ['class' => 'gyoshaShokuzaiCode', 'value' => $row['業者食材CD']]); ?>
                    <?= $this->AspitFood->hidden('', ['class' => 'shokuzaiId', 'value' => $row['食材ID']]); ?>
                    <?= $this->AspitFood->hidden('', ['class' => 'hanseihinKubun', 'value' => $row['半製品区分']]); ?>
                    <?= $this->AspitFood->hidden('', ['class' => 'shokuzaiStatus', 'value' => ($row['shokuzai-cell-class'] === 'shokuzai-cell-normal') ? 5 : 4]); ?>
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
        <?php if (!in_array($key, $exclude) && strpos($key, 'kigyoCode_') !== 0 && strpos($key, 'kigyoShokuzaiCode_') !== 0 && strpos($key, 'shokuzaiId_') !== 0 && strpos($key, 'deleteFlag_') !== 0): ?>
            <input type="hidden" name="<?= h($key) ?>" value="<?= h($value) ?>"/>
        <?php endif; ?>
    <?php endforeach; ?>
    <?= $this->AspitFood->hidden('deleteExpectedFood', ['val' => h($meisaiFormData['deleteExpectedFood'])]); ?>
    <?= $this->AspitFood->hidden('sortKey', ['val' => h($meisaiFormData['sortKey'])]); ?>
    <?= $this->AspitFood->hidden('sortSequence', ['val' => h($meisaiFormData['sortSequence'])]); ?>
    <?= $this->AspitFood->hidden('detailCount', ['val' => count($pagingData->data)]); ?>
    <?= $this->AspitFood->formEnd(); ?>

    <div id="paginationArea_loadMeisai_footer" class="flexbox-space-between">
        <?= $this->AspitPaginator->create($pagingData, 'loadMeisaiUnder_', $isDisplayDeleteRelease ? 'ページ内' : ''); ?>
    </div>

    <div class="color-sample-container">
        <label class="shokuzai-cell-normal"></label><span>：&nbsp;&nbsp; 通常（承認済み）</span>
        <label class="shokuzai-cell-unapproved"></label><span>：&nbsp;&nbsp; 未承認</span>
        <label class="shokuzai-cell-rejected"></label><span>：&nbsp;&nbsp; 承認却下</span>
        <label class="shokuzai-cell-prohibited"></label><span>：&nbsp;&nbsp; 使用不可</span>
        <label class="shokuzai-cell-unused"></label><span>：&nbsp;&nbsp; 全店未使用</span>
        <label class="shokuzai-cell-unmatched"></label><span>：&nbsp;&nbsp; 仕入先との単価アンマッチ</span>
        <?php if ($isDisplayDeleteRelease): ?>
            <label class="shokuzai-cell-delete"></label><span>：&nbsp;&nbsp; 削除予定</span>
        <?php endif; ?>
    </div>

    <?= $this->AspitFood->hidden('isDisplayDeleteRelease', ['val' => $isDisplayDeleteRelease ? 1 : 0]); ?>
    <?= $this->AspitFood->hidden('existDeleteCheck', ['val' => h($existDeleteCheck)]); ?>
<?php endif; ?>
<input type="hidden" id="resultCode_loadMeisai" value="<?= h($resultCode) ?>"/>
