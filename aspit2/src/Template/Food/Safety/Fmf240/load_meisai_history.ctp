<?php
//インポート
use App\Common\Item\PagingItem;
use App\View\AspitFoodView;

/**
 * 「承認情報承認一覧」の商品情報承認履歴 明細画面のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $requestData
 * @var PagingItem    $pagingData
 * @version  Rev 23.8.7   V2A9-98食の安心情報サービス　リニューアル 新規作成 by 徳永
 * @version  Rev 25.11.6  V2A9-1265 食の安心PBメーカーの機能強化（s-1442） by 中間
 */
?>

<?php if ($pagingData->total > 0): ?>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'meisaiForm', 'type' => 'post']); ?>
    <div id="paginationArea_loadMeisaiHistory" class="flexbox-space-between">
        <?= $this->AspitPaginator->create($pagingData, 'loadMeisaiHistory_'); ?>
    </div>
    <div id="detailArea_loadMeisaiHistory">
        <table id="detailTable_loadMeisaiHistory" class="detail-table">
            <thead>
            <tr>
                <td class="image">画像</td>
                <td class="date">処理日時</td>
                <td class="userId">処理ユーザID</td>
                <td class="shoninStatus">承認ステータス</td>
                <td class="rejectedReason">却下理由</td>
                <td class="shoninRoute">承認ルート</td>
                <td class="comName">メーカー名</td>
                <td class="shohinName">商品名</td>
                <td class="makerPrivateCode">メーカープライベートコード</td>
                <td class="commonShohinCode">共通商品コード</td>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($pagingData->data as $key => $row): ?>
                <tr>
                    <td class="image">
                        <?php if (h($row['商品情報取得フラグ']) !== "" && h($row['拡張子']) !== ""): ?>
                            <?php if (h($row['商品情報取得フラグ']) === "0"): ?>
                                <?= $this->AspitFood->fdbImageUnapproved(h($row['承認依頼ID']), h($row['業者CD']), h($row['メーカーコード']), h($row['メーカープライベートコード']), h($row['共通商品コード']), 'G01') ?>
                            <?php elseif (h($row['商品情報取得フラグ']) === "1"): ?>
                                <?= $this->AspitFood->fdbImageKigyo(h($row['業者CD']), h($row['メーカーコード']), h($row['メーカープライベートコード']), h($row['共通商品コード']), 'G01') ?>
                            <?php elseif (h($row['商品情報取得フラグ']) === "2"): ?>
                                <?= $this->AspitFood->fdbImage(h($row['業者CD']), h($row['メーカーコード']), h($row['メーカープライベートコード']), h($row['共通商品コード']), 'G01') ?>
                            <?php endif; ?>
                        <?php endif; ?>
                    </td>
                    <td class="date">
                        <span><?= h($row['処理日時']) ?></span>
                    </td>
                    <td class="userId">
                        <span><?= h($row['処理ユーザID']) ?></span>
                    </td>
                    <td class="shoninStatus">
                        <span><?= h($row['承認ステータス_表示']) ?></span>
                    </td>
                    <td class="rejectedReason">
                        <span><?= h($row['承認ステータス']) === '9' ? lfToBr(h($row['却下理由'])) : '' ?></span>
                    </td>
                    <td class="shoninRoute">
                        <span><?= h($row['承認ルート名']) ?></span>
                    </td>
                    <td class="makerName">
                        <span><?= h($row['メーカー名']) ?></span>
                    </td>
                    <td class="shohinName">
                        <span><?= h($row['商品名']); ?></span>
                    </td>
                    <td class="makerPrivateCode">
                        <span><?= h($row['メーカープライベートコード']) ?></span>
                    </td>
                    <td class="commonShohinCode">
                        <span><?= h($row['共通商品コード']) ?></span>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?= $this->AspitFood->hidden('createDateTime', ['val' => h($requestData['createDateTime'])]); ?>
    <?= $this->AspitFood->hidden('detailCount', ['val' => count($pagingData->data)]); ?>
    <?= $this->AspitFood->formEnd(); ?>
    <div id="paginationArea_loadMeisaiHistory_bottom" class="flexbox-space-between">
        <?= $this->AspitPaginator->create($pagingData, 'loadMeisaiHistory_bottom_'); ?>
    </div>
<?php endif; ?>
<input type="hidden" id="resultCode_loadMeisaiHistory" value="<?= h($resultCode) ?>"/>

