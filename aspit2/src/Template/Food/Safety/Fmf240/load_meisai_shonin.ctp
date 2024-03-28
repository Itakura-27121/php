<?php
//インポート
use App\Common\Item\PagingItem;
use App\Controller\Food\Safety\Item\Fmf020Define;
use App\View\AspitFoodView;

/**
 * 「承認情報承認一覧」の商品情報承認一覧 明細画面のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $requestData
 * @var array         $shoninRouteList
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
                <?php
                $selectShoninRoute = $shoninRouteList[$row['承認依頼ID']];
                ?>
                <tr data-approved_request_id="<?= h($row['承認依頼ID']) ?>"
                    data-gyosha_code="<?= h($row['業者CD']) ?>"
                    data-maker_code="<?= h($row['メーカーコード']) ?>"
                    data-maker_private_code="<?= h($row['メーカープライベートコード']) ?>"
                    data-common_shohin_code="<?= h($row['共通商品コード']) ?>">
                    <td class="check">
                        <?php if (($row['承認ルートCD'] || $selectShoninRoute) && ($row['承認ユーザID'] === $this->getAspitSession()->logonUserId())): ?>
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
                                <?= $this->AspitFood->hidden('selectShoninRoute_' . $key, ['value' => $row['選択承認ルート']]); ?>
                            <?php elseif ($selectShoninRoute): ?>
                                <?php if (count($selectShoninRoute) === 1): ?>
                                    <?= h(array_values($selectShoninRoute)[0]) ?>
                                    <?= $this->AspitFood->hidden('selectShoninRoute_' . $key, ['value' => array_keys($selectShoninRoute)[0]]); ?>
                                <?php else: ?>
                                    <?= $this->AspitFood->select('selectShoninRoute_' . $key, $selectShoninRoute,
                                        ['class' => 'width-full selectShoninRoute', 'multiple' => false, 'value' => $row['選択承認ルート']]) ?>
                                <?php endif; ?>
                            <?php else: ?>
                                承認ルートがありません
                            <?php endif; ?>
                        </span>
                    </td>
                    <td class="image">
                        <?php if (h($row['画像情報取得フラグ']) !== "" && h($row['拡張子']) !== ""): ?>
                            <?= $this->AspitFood->fdbImageUnapproved(h($row['承認依頼ID']), h($row['業者CD']), h($row['メーカーコード']), h($row['メーカープライベートコード']), h($row['共通商品コード']), 'G01') ?>
                        <?php endif; ?>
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
                    <td class="requesterName">
                        <span><?= h($row['承認依頼元名']) ?></span>
                    </td>
                    <td class="makerName">
                        <span><?= h($row['メーカー名']) ?></span>
                    </td>
                    <td class="shohinName">
                        <span class="link-text shohinLink"><?= h($row['商品名']); ?></span>
                    </td>
                    <td class="makerPrivateCode">
                        <span class="link-text shohinLink"><?= h($row['メーカープライベートコード']) ?></span>
                        <?= $this->AspitFood->hidden('makerPrivateCode_' . $key, ['val' => $row['メーカープライベートコード']]); ?>
                    </td>
                    <td class="commonShohinCode">
                        <span class="link-text shohinLink"><?= h($row['共通商品コード']) ?></span>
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

<?php /* FMF020用フォーム */ ?>
<?= $this->AspitFood->formCreate(NULL, ['id' => 'openWindowFmf020Form', 'type' => 'post', 'target' => 'windowFmf020', 'url' => $this->Url->build(['controller' => 'fmf020', 'prefix' => 'food/safety', '_base' => false])]); ?>
<input type="hidden" name="popup" value="1">
<input type="hidden" name="mode" value="<?= Fmf020Define::MODE_SHONIN ?>">
<input type="hidden" name="approvedRequestId">
<input type="hidden" name="gyoshaCode">
<input type="hidden" name="makerCode">
<input type="hidden" name="makerPrivateCode">
<input type="hidden" name="commonShohinCode">
<?= $this->AspitFood->formEnd(); ?>

