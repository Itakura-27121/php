<?php
//インポート
use App\Common\Item\PagingItem;
use App\View\AspitFoodView;

/**
 * 「承認情報承認一覧」の商品情報承認一覧 明細画面のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $requestData
 * @var PagingItem    $pagingData
 * @version  Rev 23.8.7   V2A9-98食の安心情報サービス　リニューアル 新規作成 by 徳永
 */
?>

<?php if ($pagingData->total > 0): ?>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'meisaiForm', 'type' => 'post']); ?>
    <div id="paginationArea_loadMeisaiShonin" class="flexbox-space-between">
        <?= $this->AspitPaginator->create($pagingData, 'loadMeisaiShonin_', 'ページ内'); ?>
    </div>
    <div id="detailArea_loadMeisaiShonin">
        <table id="detailTable_loadMeisaiShonin" class="detail-table">
            <thead>
            <tr>
                <td class="shonin">承認</td>
                <td class="image">画像</td>
                <td class="status">ステータス</td>
                <td class="shoninStatus">承認ステータス</td>
                <td class="date">処理日時</td>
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
                    <td class="shonin">
                        <?= $this->AspitFood->checkbox('shonin_' . $key, ['class' => 'shonin', 'checked' => '']); ?>
                    </td>
                    <td class="image">
                        <img src="https://placehold.jp/40x40.png">
                    </td>
                    <td class="status">
                        <span><?= h($row['ステータス_表示']) ?></span>
                    </td>
                    <td class="shoninStatus">
                        <span><?= h($row['承認ステータス_表示']) ?></span>
                    </td>
                    <td class="date">
                        <span><?= h($row['処理日時']) ?></span>
                    </td>
                    <td class="shoninRoute">
                        <span><?= h($row['承認ルート名']) ?></span>
                    </td>
                    <td class="makerName">
                        <span><?= h($row['メーカー名']) ?></span>
                    </td>
                    <td class="shohinName">
                        <span class="link-text"><?= h($row['商品名']); ?></span>
                        <?= $this->AspitFood->hidden('shokuzaiCode_' . $key, ['val' => $row['企業食材CD']]); ?>
                    </td>
                    <td class="makerPrivateCode">
                        <span class="link-text"><?= h($row['メーカープライベートコード']) ?></span>
                        <?= $this->AspitFood->hidden('shokuzaiCode_' . $key, ['val' => $row['企業食材CD']]); ?>
                    </td>
                    <td class="commonShohinCode">
                        <span class="link-text"><?= h($row['共通商品コード']) ?></span>
                        <?= $this->AspitFood->hidden('shokuzaiCode_' . $key, ['val' => $row['共通商品コード']]); ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?= $this->AspitFood->hidden('detailCount', ['val' => count($pagingData->data)]); ?>
    <?= $this->AspitFood->formEnd(); ?>
    <div id="paginationArea_loadMeisaiShonin_bottom" class="flexbox-space-between">
        <?= $this->AspitPaginator->create($pagingData, 'loadMeisaiShonin_bottom_', 'ページ内'); ?>
    </div>

<?php endif; ?>
<input type="hidden" id="resultCode_loadMeisaiShonin" value="<?= h($resultCode) ?>"/>

