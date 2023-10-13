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
 * @var array         $selectShoninRoute
 * @var PagingItem    $pagingData
 * @var int           $otherPageStatus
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
                <td class="check">承認</td>
                <td class="shoninRoute">承認ルート</td>
                <td class="image">画像</td>
                <td class="status">ステータス</td>
                <td class="shoninStatus">承認ステータス</td>
                <td class="date">処理日時</td>
                <td class="comName">承認依頼元</td>
                <td class="comName">メーカー名</td>
                <td class="shohinName">商品名</td>
                <td class="makerPrivateCode">メーカープライベートコード</td>
                <td class="commonShohinCode">共通商品コード</td>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($pagingData->data as $key => $row): ?>
                <tr>
                    <td class="check">
                        <?php if ($row['承認ルートCD'] || $selectShoninRoute[$row['承認依頼元ユーザID']]): ?>
                            <?= $this->AspitFood->checkbox('check_' . $key, ['class' => 'shonin', 'checked' => $row['処理対象ﾌﾗｸﾞ']]); ?>
                        <?php else: ?>
                            <?= $this->AspitFood->hidden('check_' . $key, ['class' => 'shonin', 'value' => '0']); ?>
                        <?php endif; ?>
                        <?= $this->AspitFood->hidden('rowNumber_' . $key, ['class' => 'rowNumber', 'value' => $row['行番号']]); ?>
                    </td>
                    <td class="shoninRoute">
                        <span>
                            <?php if ($row['承認ルートCD']): ?>
                                <?= h($row['承認ルート名']) ?>
                                <?= $this->AspitFood->hidden('selectShoninRoute_' . $key, ['value' => $row['承認ルートCD']]); ?>
                            <?php else: ?>
                                <?php if ($selectShoninRoute[$row['承認依頼元ユーザID']]): ?>
                                    <?= $this->AspitFood->select('selectShoninRoute_' . $key, $selectShoninRoute[$row['承認依頼元ユーザID']],
                                        ['class' => 'width-full selectShoninRoute', 'multiple' => false, 'value' => $row['選択承認ルート']]) ?>
                                <?php else: ?>
                                    承認ルートがありません
                                <?php endif; ?>
                            <?php endif; ?>
                        </span>
                    </td>
                    <td class="image">
                        <?= $this->AspitFood->fdbImage('5', '4901001', '185003F000', '4901001019700', 'G01') ?>
                        <?= $this->AspitFood->fdbImageKigyo('55', '201011101', '11111', '0000000000000', 'G01') ?>
                        <?= $this->AspitFood->fdbImageUnapproved('1', '52526', '4901001', '185003F000', '4901001019700', 'G01') ?>                    </td>
                    <td class="status">
                        <span><?= h($row['ステータス_表示']) ?></span>
                    </td>
                    <td class="shoninStatus">
                        <span><?= h($row['承認ステータス_表示']) ?></span>
                    </td>
                    <td class="date">
                        <span><?= h($row['処理日時']) ?></span>
                    </td>
                    <td class="requesterName">
                        <span><?= h($row['承認依頼元名']) ?></span>
                    </td>
                    <td class="makerName">
                        <span><?= h($row['メーカー名']) ?></span>
                    </td>
                    <td class="shohinName">
                        <span class="link-text"><?= h($row['商品名']); ?></span>
                    </td>
                    <td class="makerPrivateCode">
                        <span class="link-text"><?= h($row['メーカープライベートコード']) ?></span>
                        <?= $this->AspitFood->hidden('makerPrivateCode_' . $key, ['val' => $row['メーカープライベートコード']]); ?>
                    </td>
                    <td class="commonShohinCode">
                        <span class="link-text"><?= h($row['共通商品コード']) ?></span>
                        <?= $this->AspitFood->hidden('commonShohinCode_' . $key, ['val' => $row['共通商品コード']]); ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?= $this->AspitFood->hidden('createDateTime', ['val' => h($requestData['createDateTime'])]); ?>
    <?= $this->AspitFood->hidden('detailCount', ['val' => count($pagingData->data)]); ?>
    <?= $this->AspitFood->hidden('otherPageStatus', ['val' => $otherPageStatus]); ?>
    <?= $this->AspitFood->formEnd(); ?>
    <div id="paginationArea_loadMeisaiShonin_bottom" class="flexbox-space-between">
        <?= $this->AspitPaginator->create($pagingData, 'loadMeisaiShonin_bottom_', 'ページ内'); ?>
    </div>

<?php endif; ?>
<input type="hidden" id="resultCode_loadMeisaiShonin" value="<?= h($resultCode) ?>"/>

