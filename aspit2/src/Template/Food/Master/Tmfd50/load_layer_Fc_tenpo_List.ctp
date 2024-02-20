<?php
//インポート
use App\Common\Item\PagingItem;
use App\View\AspitFoodView;

/**
 * 「FC管理マスタ」の店舗一覧レイヤのCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var PagingItem    $pagingData
 *
 * @version  Rev 24.1.22  V2A9-862 FC請求の適格請求書対応（２次）（s-1264） 新規作成 by 阿部
 */
?>

<div id="layerContainer_loadLayerFcTenpoList">
    <div class="flexbox-space-between">
        <div class="title-main">店舗一覧</div>
        <div class="layer-closer-2 layer-close-button text-button">
            閉じる
        </div>
    </div>
    <?php /*▼▼▼ メッセージ表示ブロック ▼▼▼*/ ?>
    <div id="messageContainer_loadLayerFcTenpoList" class="display-none">
        <div class="flexbox-center">
            <span id="messageText_loadLayerFcTenpoList" class="notice-message"></span>
        </div>
    </div>

    <?php if ($resultCode === CODE_SUCCESSFUL): ?>
        <?php /*▼▼▼ フォーム要素本体ブロック ▼▼▼*/ ?>
        <?= $this->AspitFood->formCreate(NULL, ['id' => 'layerForm_loadLayerFcTenpoList', 'type' => 'post']); ?>

        <div id="paginationArea_loadLayerFcTenpoList" class="flexbox-space-between">
            <?= $this->AspitPaginator->create($pagingData, 'loadLayerFcTenpoList_'); ?>
        </div>
        <div id="detailArea_loadLayerFcTenpoList">
            <table id="criteriaTable_loadLayerFcTenpoList" class="criteria-table">
                <thead>
                <tr>
                    <td class="criteria-cell-label table-cell-center">店舗コード</td>
                    <td class="criteria-cell-label table-cell-center">店舗名称</td>
                    <td class="criteria-cell-label table-cell-center">設定</td>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($pagingData->data as $key => $row): ?>
                    <tr>
                        <td class="td-code">
                        <span class="link-text"
                              data-tenpo-code="<?= $row['店舗CD'] ?>"
                              data-tenpo-name="<?= $row['店舗名称'] ?>">
                            <?= h($row['店舗CD']); ?>
                        </span>
                        </td>
                        <td class="td-name">
                        <span class="link-text"
                              data-tenpo-code="<?= $row['店舗CD'] ?>"
                              data-tenpo-name="<?= $row['店舗名称'] ?>">
                            <?= h($row['店舗名称']); ?>
                        </span>
                        </td>
                        <td class="td-setting"><?= h($row['設定']); ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?= $this->AspitFood->formEnd(); ?>
    <?php endif; ?>
</div>
<input type="hidden" id="resultCode_loadLayerFcTenpoList" value="<?= h($resultCode) ?>"/>
