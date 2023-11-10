<?php
//インポート
use App\Common\Item\PagingItem;
use App\View\AspitFoodView;
use App\Common\Enum\UserType;

/**
 * 「商品情報登録依頼」の食材一覧明細画面のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var string        $resultMessage
 * @var array         $requestData
 * @var PagingItem    $pagingData
 * @version  Rev 23.8.10  V2A9-98 食の安心情報サービス リニューアル 新規作成 by 村山
 */
?>

<?= $this->AspitFood->formCreate(NULL, ['id' => 'meisaiForm_shokuzai', 'type' => 'post']); ?>
<div id="detailArea_tableContent" class="flexbox-space-between">
    <div id="divLoadMeisai_shokuzai" class="<?= ($pagingData->total === 0) ? 'margin-top' : '' ?>">
        <div id="paginationArea_loadMeisai" class="flexbox-space-between">
            <?= $this->AspitPaginator->create($pagingData, 'loadMeisai_'); ?>
        </div>
        <div id="addMailList_Area" class="flexbox-space-between">
            <label class="cell_field">食材一覧</label>
            <?php if ($pagingData->total > 0): ?>
                <div id="addMailList_all" class="text-button input-button normal-color-button">全て追加</div>
            <?php endif; ?>
        </div>
        <?php if ($pagingData->total > 0): ?>
        <table id="shokuzaiTable" class="detail-table">
            <thead>
                <tr>
                    <td class="shiiresakiShokuzaiCode">
                        仕入先食材コード
                    </td>
                    <td class="shiiresakiShokuzaiName">
                        仕入先食材名称
                    </td>
                    <td class="emailSentStatus">メール送信</td>
                    <td class="operation_shokuzai">操作</td>
                </tr>
            </thead>
            <tbody>

            <?php $beforeShiiresakiName = ''; ?>
            <?php $rowNumber = ""; ?>
            <?php foreach ($pagingData->data as $key => $row): ?>
            <?php if (($key === 0 || $row['依頼先名称'] !== $beforeShiiresakiName) &&
                    $this->getAspitSession()->workUserType() === UserType::HONBU):?>
                <tr>
                    <td colspan="2" class="shiiresakiNameTitle">
                        <?= h($row['依頼先名称']) ?>
                    </td>
                    <td colspan="2" class="shiiresakiNameTitle">
                        <?php if ($row['取引先連絡先存在ﾌﾗｸﾞ'] === "0"):?>
                        ※連絡先が登録されていません。
                        <?php endif;?>
                    </td>
                </tr>
            <?php endif;?>
                <tr>
                    <td class="shiiresakiCode_shokuzaiTable">
                        <label class="shokuzaiCodeLabel"><?= h($row['仕入先食材CD']) ?></label>
                    </td>
                    <td class="shiiresakiShokuzaiName">
                        <label class="shokuzaiNameLabel"><?= h($row['仕入先食材名称']) ?></label>
                    </td>
                    <td class="emailSentStatus">
                        <?= h($row['ﾒｰﾙ送信済ﾌﾗｸﾞ'] === "1" ? "済" : "") ?>
                    </td>
                    <td class="operation_shokuzai">
                        <?php if ($row['追加ﾎﾞﾀﾝ表示ﾌﾗｸﾞ'] === '1' && $row['取引先連絡先存在ﾌﾗｸﾞ'] === '1'):?>
                            <div class="text-button input-button normal-color-button addMailList">追加</div>
                        <?php endif; ?>
                    </td>
                    <?php $beforeShiiresakiName = $row['依頼先名称']; ?>
                    <input type="hidden" class="targetCode" value="<?= h($row['依頼先CD']) ?>"/>
                    <input type="hidden" class="targetName" value="<?= h($row['依頼先名称']) ?>"/>
                    <input type="hidden" class="JANCode" value="<?= h($row['JANCD']) ?>"/>

                    <?php if ($rowNumber === ""):?>
                        <input type="hidden" id="hidFirstRowNumber" value="<?= h($row['行番号']) ?>"/>
                    <?php endif;?>
                    <?php $rowNumber = $row['行番号'];?>
                </tr>
            <?php endforeach; ?>
            <input type="hidden" id="hidLastRowNumber" value="<?= h($rowNumber) ?>">
            </tbody>
        </table>
        <?php else: ?>
            <div id="divNonShokuzai" class="notice-message">
                検索結果は0件となっています。<br>検索条件を見直して再度検索を行ってください。
            </div>
        <?php endif; ?>
    </div>
</div>
    <?php foreach ($requestData as $name => $value): ?>
        <input type="hidden" name="<?= h($name) ?>" value="<?= h($value) ?>"/>
    <?php endforeach; ?>
    <?php /*▲▲▲ 検索時のパラメータ ▲▲▲*/ ?>
<?= $this->AspitFood->formEnd(); ?>

    <div id="paginationArea_loadMeisai_footer" class="flexbox-space-between">
        <?= $this->AspitPaginator->create($pagingData, 'loadMeisaiUnder_'); ?>
    </div>

<input type="hidden" id="resultCode_loadMeisai" value="<?= h($resultCode) ?>"/>

