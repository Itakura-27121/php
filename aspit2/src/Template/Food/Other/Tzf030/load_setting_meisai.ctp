<?php
//インポート
use App\Common\Item\PagingItem;
use App\View\AspitFoodView;

/**
 * 「内部設定画面」の内部設定明細のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $requestData
 * @var array         $searchConditionData
 * @var array         $searchConditionMeisai
 * @var PagingItem    $pagingData
 * @version  Rev 23.10.2  V2A9-505 内部設定画面の作成（s-1230） 新規作成 by 森口
 */
?>

<?php if ($pagingData->total > 0): ?>
    <?php
    $rowCount = count($searchConditionMeisai);
    // [MNT_内部設定].[検索項目]
    $searchItemList = array_map(function ($item) {
        // 検索項目にテーブル名が設定してある場合を考慮
        if (strstr($item, '.')) {
            return mb_substr($item, mb_strrpos($item, '.') + 1, mb_strlen($item));
        } else {
            return $item;
        }
    }, explode(',', $searchConditionData['検索項目']));
    // [MNT_内部設定].[表示項目]
    $displayItemList = array_map(function ($item) {
        // 表示項目にテーブル名が設定してある場合を考慮
        if (strstr($item, '.')) {
            return mb_substr($item, mb_strrpos($item, '.') + 1, mb_strlen($item));
        } else {
            return $item;
        }
    }, explode(',', $searchConditionData['表示項目']));
    // [MNT_内部設定明細].[登録コード]、[コード内容]
    $codeItemList = array_map(function (array $item) {
        $codeItem = explode(',', $item['登録コード']);
        $codeContents = explode(',', $item['コード内容']);
        return array_combine($codeItem, $codeContents);
    }, $searchConditionMeisai);
    ?>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'loadSettingMeisaiForm', 'type' => 'post']); ?>
    <div id="paginationArea_loadSettingMeisai" class="flexbox-space-between">
        <?= $this->AspitPaginator->create($pagingData, 'loadSettingMeisai_'); ?>
    </div>
    <div id="detailArea_loadSettingMeisai">
        <table id="detailTable_loadSettingMeisai" class="search-layer-detail-table">
            <thead>
            <tr>
                <?php if ($searchConditionData['削除有無'] === "1"): ?>
                    <td class="delete">削除</td>
                <?php endif; ?>
                <?php foreach ($displayItemList as $displayItem): ?>
                    <td class="code">
                        <?= h($displayItem) ?>
                    </td>
                <?php endforeach; ?>
                <td class="item-name">項目名</td>
                <td class="setting-name">設定値</td>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($pagingData->data as $key => $row): ?>
                <?php
                $itemSuffixList = array_map(function ($item) use ($row) {
                    return $row['検索' . $item];
                }, $searchItemList);
                $itemSuffix = implode('_', $itemSuffixList);
                ?>
                <?php for ($i = 0; $i < $rowCount; $i++): ?>
                    <tr>
                        <?php if ($i === 0): ?>
                            <?php if ($searchConditionData['削除有無'] === "1"): ?>
                                <td class="delete table-cell-center" rowspan=<?= $rowCount ?>>
                                    <?= $this->AspitFood->checkbox('deleteFlag_' . $itemSuffix, ['class' => 'delete', 'val' => $row['削除区分']]); ?>
                                </td>
                            <?php endif; ?>
                            <?php foreach ($displayItemList as $displayItem): ?>
                                <td class="code table-cell-right" rowspan= <?= $rowCount ?>>
                                    <?= $row[$displayItem] ?>
                                </td>
                            <?php endforeach; ?>
                        <?php endif; ?>
                        <td class="name table-cell-center">
                            <span class="description-item-name" data-id="itemName_<?= $i ?>">
                                <?= $searchConditionMeisai[$i]['項目名'] ?>
                            </span>
                            <?php if ($i === 0): ?>
                                <?php foreach ($searchItemList as $searchItem): ?>
                                    <?= $this->AspitFood->hidden('searchItem_' . $itemSuffix . '[]', ['val' => $row['検索' . $searchItem]]); ?>
                                <?php endforeach; ?>
                                <?= $this->AspitFood->hidden('rowNumber_' . $itemSuffix, ['val' => $row['行番号']]); ?>
                                <?= $this->AspitFood->hidden('itemSuffix_' . $key, ['val' => $itemSuffix]); ?>
                            <?php endif; ?>
                        </td>
                        <td class="setting-content">
                            <?= $this->AspitFood->hidden('settingItem_' . $itemSuffix . '[]', ['val' => $searchConditionMeisai[$i]['項目名']]); ?>
                            <?php if ($searchConditionMeisai[$i]['入力方法'] === '1'): ?>
                                <?= $this->AspitFood->text('settingContent_' . $itemSuffix . '[]', $searchConditionMeisai[$i]['桁数'], ['id' => 'name_loadSettingMeisai', 'class' => 'width-full', 'val' => $row['更新' . $searchConditionMeisai[$i]['項目名']]]); ?>
                            <?php endif; ?>
                            <?php if ($searchConditionMeisai[$i]['入力方法'] === '2'): ?>
                                <?= $this->AspitFood->select('settingContent_' . $itemSuffix . '[]', $codeItemList[$i], ['id' => 'name_loadSettingMeisai', 'val' => $row['更新' . $searchConditionMeisai[$i]['項目名']]]); ?>
                            <?php endif; ?>
                            <?php if ($searchConditionMeisai[$i]['入力方法'] === '3'): ?>
                                <?= $this->AspitFood->radio('settingContent_' . $itemSuffix . '[]', $codeItemList[$i], ['val' => $row['更新' . $searchConditionMeisai[$i]['項目名']], 'data-suffix' => $itemSuffix]); ?>
                                <?php if ($row['更新' . $searchConditionMeisai[$i]['項目名']] == null): ?>
                                    <?= $this->AspitFood->hidden('settingContent_' . $itemSuffix . '[]', ['id' => 'hidSettingContentRadio_' . $itemSuffix, 'val' => '']); ?>
                                <?php endif; ?>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endfor ?>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php foreach ($searchConditionMeisai as $key => $searchCondition): ?>
            <?= $this->AspitFood->hidden('itemName_' . $key, ['val' => $searchCondition['項目名']]); ?>
        <?php endforeach; ?>
        <div class="flexbox-flex-end">
            <div class="text-button command-important command-button" id="actionInsert_loadLayerSettingMeisai">
                登録
            </div>
        </div>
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
        $prefixList = ['displayItem_', 'settingContent_', 'deleteFlag_', 'searchItem_', 'itemSuffix_'];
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
            <input type="hidden" name="<?= h($name) ?>" value="<?= h($value) ?>"/>
        <?php endif; ?>
    <?php endforeach; ?>
    <?php /*▲▲▲ 検索時のパラメータ ▲▲▲*/ ?>

    <?= $this->AspitFood->hidden('detailCount', ['val' => count($pagingData->data)]); ?>
    <?= $this->AspitFood->hidden('rowCount', ['val' => $rowCount]); ?>
    <?= $this->AspitFood->hidden('updateTable', ['val' => $searchConditionData['更新対象テーブル']]); ?>
    <?= $this->AspitFood->hidden('searchCondition', ['val' => $searchConditionData['検索項目']]); ?>
    <?= $this->AspitFood->formEnd(); ?>
<?php endif; ?>
<input type="hidden" id="resultCode_loadSettingMeisai" value="<?= h($resultCode) ?>"/>
<?= $this->AspitFood->formCreate(NULL, ['id' => 'descriptionForm', 'type' => 'post']); ?>
<?= $this->AspitFood->hidden('recodeNo', ['val' => h($requestData['recodeNo'])]); ?>
<?= $this->AspitFood->hidden('itemName', ['val' => '']); ?>
<?= $this->AspitFood->formEnd(); ?>

