<?php
//インポート
use App\Common\Item\PagingItem;
use App\View\AspitFoodView;

/**
 * 「商品情報条件設定」の非公開商品制御のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $requestData
 * @var PagingItem    $pagingData
 * @var array[]       $setFormData
 *
 * @version  Rev 23.9.26  V2A9-98食の安心情報サービス　リニューアル 新規作成 by 徳永
 */
?>
<?php if ($pagingData->total > 0): ?>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'selectForm', 'type' => 'post']); ?>
    <div class="criteria-group-header">商品選択</div>
    <div class="border-box">
        <div class="right-block">
            <div id="addAll_top" class="text-button input-button normal-color-button">全て追加</div>
        </div>
        <div id="paginationArea_loadMeisaiPrivateShohin" class="flexbox-space-between">
            <?= $this->AspitPaginator->createMini($pagingData, 'loadMeisaiPrivateShohin_'); ?>
        </div>
        <table id="selectTable" class="criteria-table">
            <thead>
            <tr>
                <td class="criteria-cell-label center">商品名称</td>
                <td class="criteria-cell-label center select">選択</td>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($pagingData->data as $key => $row): ?>
                <tr class="addRow">
                    <td><?= h($row['商品名']) ?></td>
                    <td class="center">
                        <div class="text-button select-button normal-color-button"
                             data-add="<?= h($row['業者CD']) . '_' . h($row['メーカーコード']) . '_' . h($row['メーカープライベートコード']) . '_' . h($row['共通商品コード']) ?>">
                            追加
                        </div>
                        <span style="display:none;">済</span>
                        <?= $this->AspitFood->hidden('shohinInfoGyoshaCode[]', ["value" => $row['商品情報業者CD']]); ?>
                        <?= $this->AspitFood->hidden('makerCode[]', ["value" => $row['メーカーコード']]); ?>
                        <?= $this->AspitFood->hidden('makerPrivateCode[]', ["value" => $row['メーカープライベートコード']]); ?>
                        <?= $this->AspitFood->hidden('commonShohinCode[]', ["value" => $row['共通商品コード']]); ?>
                        <?= $this->AspitFood->hidden('kigyoEntryFlag[]', ["value" => $row['企業登録ﾌﾗｸﾞ']]); ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <div class="right-block">
            <div id="addAll_bottom" class="text-button input-button normal-color-button">全て追加</div>
        </div>
        <?= $this->AspitFood->hidden('detailCount', ['val' => count($pagingData->data)]); ?>
        <?= $this->AspitFood->hidden('createDateTime', ['val' => h($requestData['createDateTime'])]); ?>
        <?= $this->AspitFood->formEnd(); ?>
    </div>
<?php endif; ?>
<input type="hidden" id="resultCode_loadMeisaiPrivateShohin" value="<?= h($resultCode) ?>"/>

