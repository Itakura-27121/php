<?php
//インポート
use App\Common\Item\PagingItem;
use App\View\AspitFoodView;

/**
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var mixed[]       $requestData
 * @var PagingItem    $pagingData
 * @var int           $resultCode
 * @var bool          $existsRelatedKigyo
 * @var bool          $settingCapital
 *
 * @version  Rev 19.1.21  No.18_041 食材マスタ関連機能改修(s-715,s-756,s-798,s-797,s-802,s-847,s-859,s-873) 新規作成 by 松尾
 */
?>
<div id="kigyoShokuzaiExistsCheck_messageContainer" class="layer-message-container display-none">
    <div class="flexbox-center">
        <span id="kigyoShokuzaiExistsCheck_messageText" class="notice-message"></span>
    </div>
</div>
<?php if ($pagingData->total > 0): ?>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'kigyoShokuzaiExistsCheck_meisaiForm', 'type' => 'post']); ?>
    <div id="kigyoShokuzaiExistsCheck_paginationArea" class="flexbox-space-between">
        <?= $this->AspitPaginator->create($pagingData, 'kigyoShokuzaiExistsCheck_'); ?>
    </div>
    <div id="kigyoShokuzaiExistsCheck_detailArea">
        <table id="kigyoShokuzaiExistsCheck_detailTable" class="detail-table">
            <thead>
            <tr>
                <td>企業食材コード</td>
                <td>企業食材名称【規格】</td>
                <?php if ($existsRelatedKigyo): ?>
                    <td><span>企業コード</span></td>
                    <td><span>企業名称</span></td>
                <?php endif; ?>
                <td>大分類</td>
                <td>中分類</td>
                <?php if ($requestData['enableObject'] === '1'): ?>
                    <?php /* 反映対象のオブジェクトが無効なら反映ボタンは必要なし */ ?>
                    <?php if (($requestData['searchMethod'] === '2') ||
                        (in_array($requestData['searchMethod'], ['0', '3']) && !$settingCapital && $existsRelatedKigyo)): ?>
                        <?php /* 空きコード検索の場合、反映ボタン表示 */ ?>
                        <?php /* 企業食材コード検索、または企業食材名称検索の場合、 */ ?>
                        <?php /* 頭文字を使用しない かつ 関連企業が存在すれば反映ボタン表示 */ ?>
                        <td>反映</td>
                    <?php endif; ?>
                <?php endif; ?>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($pagingData->data as $key => $row): ?>
                <?php
                $cellClass = $row['企業食材名称'] === '（空いている食材コードです）' ? 'cell-shokuzai-not-exists' : '';
                $daibunruiCellClass = $row['大分類背景色'] === '1' ? 'cell-bunrui-not-exists' : '';
                $chubunruiCellClass = ($daibunruiCellClass !== '' || $row['中分類背景色'] === '1') ? 'cell-bunrui-not-exists' : '';
                ?>
                <tr>
                    <td class="<?= h($cellClass) ?>">
                        <span><?= h($row['企業食材CD']) ?></span>
                    </td>
                    <td class="<?= h($cellClass) ?>">
                        <span><?= h($row['企業食材名称'] . ($row['規格'] ? '【' . $row['規格'] . '】' : '')) ?></span>
                    </td>
                    <?php if ($existsRelatedKigyo): ?>
                        <td class="<?= h($cellClass) ?> table-cell-right">
                            <span><?= h($row['企業CD']) ?></span>
                        </td>
                        <td class="<?= h($cellClass) ?>">
                            <span><?= h($row['企業名称']) ?></span>
                        </td>
                    <?php endif; ?>
                    <td class="<?= h($cellClass === '' ? $daibunruiCellClass : $cellClass) ?> table-cell-center">
                        <span><?= h($row['大分類名称']) ?></span>
                    </td>
                    <td class="<?= h($cellClass === '' ? $chubunruiCellClass : $cellClass) ?> table-cell-center">
                        <span><?= h($row['中分類名称']) ?></span>
                    </td>
                    <?php if ($requestData['enableObject'] === '1'): ?>
                        <?php if (($requestData['searchMethod'] === '2') ||
                            (in_array($requestData['searchMethod'], ['0', '3']) && !$settingCapital && $existsRelatedKigyo)): ?>
                            <td class="<?= h($cellClass) ?>">
                                <?php if ($row['企業食材名称'] === '（空いている食材コードです）' ||
                                    $row['企業CD'] !== $this->getAspitSession()->workComCode()): ?>
                                    <div id="kigyoShokuzaiExistsCheck_applyCode_<?= h($key) ?>"
                                         class="apply-code text-button normal-color-button">
                                        反映
                                    </div>
                                    <?php
                                    $tempKigyoShokuzaiName = $cellClass !== '' ? '' : $row['企業食材名称'];
                                    $tempDaibunruiCode = ($cellClass !== '' || $daibunruiCellClass !== '') ? '0' : $row['大分類CD'];
                                    $tempChubunruiCode = ($cellClass !== '' || $chubunruiCellClass !== '') ? '0' : $row['中分類CD'];
                                    ?>
                                    <?= $this->AspitFood->hidden("kigyoShokuzaiExistsCheck_NoUseKigyoShokuzaiCode_$key", ['value' => $row['企業食材CD']]) ?>
                                    <?= $this->AspitFood->hidden("kigyoShokuzaiExistsCheck_NoUseKigyoShokuzaiName_$key", ['value' => $tempKigyoShokuzaiName]) ?>
                                    <?= $this->AspitFood->hidden("kigyoShokuzaiExistsCheck_NoUseDaibunruiCode_$key", ['value' => $tempDaibunruiCode]) ?>
                                    <?= $this->AspitFood->hidden("kigyoShokuzaiExistsCheck_NoUseChubunruiCode_$key", ['value' => $tempChubunruiCode]) ?>
                                <?php endif; ?>
                            </td>
                        <?php endif; ?>
                    <?php endif; ?>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <div id="kigyoShokuzaiExistsCheck_bunruiNotExists"
             class="flexbox-flex-start multiple-lines-text-red display-none">
            ※
            <div class="cell-bunrui-not-exists instance-area"></div>
            の項目は、大分類／中分類マスタがログイン企業のマスタ上に存在していないため、反映されない項目となります。
        </div>
        <div id="kigyoShokuzaiExistsCheck_shokuzaiNotExists"
             class="flexbox-flex-start multiple-lines-text-red display-none">
            ※
            <div class="cell-shokuzai-not-exists instance-area"></div>
            の項目は、企業食材コードの空き番号となります。「反映」ボタン押下で、企業食材コードを元の画面に反映します。
        </div>
    </div>
    <?php foreach ($requestData as $name => $value): ?>
        <?php if ($name !== 'page' && $name !== 'limit'): ?>
            <input type="hidden" id="loadMeisai_<?= h($name) ?>" name="<?= h($name) ?>" value="<?= h($value) ?>">
        <?php endif; ?>
    <?php endforeach; ?>
    <?= $this->AspitFood->hidden('kigyoShokuzaiExistsCheck_existsRelatedKigyo', ['value' => $existsRelatedKigyo ? '1' : '0']) ?>
    <?= $this->AspitFood->formEnd(); ?>
<?php endif; ?>
<input type="hidden" id="kigyoShokuzaiExistsCheck_resultCode" value="<?= h($resultCode) ?>"/>

