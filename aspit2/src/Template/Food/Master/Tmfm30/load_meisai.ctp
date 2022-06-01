<?php
//インポート
use App\View\AspitFoodView;
use App\Common\Item\PagingItem;

/**
 * 「食材マスタ削除条件設定」の明細画面のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var mixed[]       $requestData
 * @var PagingItem    $pagingData
 * @var string[]      $currentSelected
 * @var int           $resultCode
 * @var mixed[]       $targetShiiresakiList
 * @version  Rev 22.6.1　V2A9-104 食材マスタ自動削除プログラム構築（s-859） by 横尾
 */
?>
<?php if ($pagingData->total > 0): ?>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'meisaiForm', 'type' => 'post']); ?>
    <div id="paginationArea" class="flexbox-space-between">
        <?= $this->AspitPaginator->create($pagingData, 'meisai_'); ?>
    </div>
    <div id="detailArea_loadMeisai">
        <table id="detailTable_loadMeisai" class="detail-table">
            <thead>
            <tr>
                <td>仕入先コード</td>
                <td>仕入先名称</td>
                <td>削除期間（取扱終了日）</td>
                <td>削除期間（最終更新日）</td>
                <td>削除猶予期間</td>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($pagingData->data as $key => $row): ?>
                <tr id="detailTr_<?= $key ?>">
                    <?php if ($row['仕入先CD'] == 0): ?>
                        <td colspan="2">
                            <span class="link-text link-text-setting-layer" id="link-text-setting-layer_<?= $key ?>">企業基本設定（<?= h($row['企業CD']) ?>：<?= h($row['企業略称']) ?>）</span>
                            <input type="hidden" class="record-value" id="record-value_<?= $key ?>"
                                   value="<?= implode(",", $row) ?>">
                            <input type="hidden" id="shiiresakiCode_<?= $key ?>" value="<?= h($row['仕入先CD']) ?>">
                        </td>
                    <?php else : ?>
                        <td class="table-cell-right">
                            <span><?= h($row['仕入先CD']) ?></span>
                            <input type="hidden" class="record-value" id="record-value_<?= $key ?>"
                                   value="<?= implode(",", $row) ?>">
                            <input type="hidden" id="shiiresakiCode_<?= $key ?>" value="<?= h($row['仕入先CD']) ?>">

                        </td>
                        <td>
                            <span class="link-text link-text-setting-layer"><?= h($row['仕入先略称']) ?></span>
                            <input type="hidden" class="record-value" value="<?= implode(",", $row) ?>">
                        </td>
                    <?php endif; ?>

                    <td class="table-cell-center">
                        <?php if (h($row['削除予定猶予月数_取扱終了日']) == 0 && (h($row['削除予定猶予月数_取扱終了日']) != null)) : ?>
                            使用しない
                        <?php else : ?>
                            <?= h($row['削除予定猶予月数_取扱終了日']) ?><?= is_numeric(h($row['削除予定猶予月数_取扱終了日'])) == true ? "ヶ月" : "" ?>
                        <?php endif; ?>
                    </td>
                    <td class="table-cell-center">
                        <?php if (h($row['削除予定猶予月数_最終更新日']) == 0 && (h($row['削除予定猶予月数_最終更新日']) != null)) : ?>
                            使用しない
                        <?php else : ?>
                            <?= h($row['削除予定猶予月数_最終更新日']) ?><?= is_numeric(h($row['削除予定猶予月数_最終更新日'])) == true ? "ヶ月" : "" ?>
                        <?php endif; ?>
                    </td>
                    <td class="table-cell-center">
                        <?php if (h($row['削除実行猶予月数']) == 0 && (h($row['削除実行猶予月数']) != null)) : ?>
                            無し
                        <?php else : ?>
                            <?= h($row['削除実行猶予月数']) ?><?= is_numeric(h($row['削除実行猶予月数'])) == true ? "ヶ月" : "" ?>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php /*▼▼▼ 検索時のパラメータ ▼▼▼*/ ?>
    <input type="hidden" name="pageLimit" value="<?= h($requestData['pageLimit']) ?>"/>
    <input type="hidden" name="kigyoSelectBox" value="<?= h($requestData['kigyoSelectBox']) ?>"/>
    <?= $this->AspitFood->hidden('shiiresakiSelectBox', ['val' => is_array($requestData['shiiresakiSelectBox']) ? implode(',', $requestData['shiiresakiSelectBox']) : $requestData['shiiresakiSelectBox']]); ?>
    <input type="hidden" name="setting" value="<?= h($requestData['setting']) ?>"/>

    <?= $this->AspitFood->formEnd(); ?>
<?php endif; ?>

<input type="hidden" id="resultCode_loadMeisai" value="<?= h($resultCode) ?>"/>

