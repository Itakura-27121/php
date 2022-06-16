<?php
//インポート
use App\View\AspitFoodView;

/**
 * 「マスタ／認証時画像照会」の顔画像照会レイヤのCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $requestData
 * @var array         $row
 * @var array         $faceImageList
 * @version  Rev 22.6.14  No.196 (株)トリプルアイズ顔認証システム連携機能追加（s-1083） 新規作成 by 吉村
 */
if ($row['打刻日時']) {
    $dakokuMessage = sprintf('この認証後%sに打刻を行っています。', $requestData['打刻日時']);
} else {
    if ($row['認証成否フラグ']) {
        $dakokuMessage = 'この認証後、打刻は行われていません。';
    } else {
        $dakokuMessage = 'この認証は失敗しています。';
    }
}
?>

<div id="layerContainer_loadLayerFaceImage" class="base-color-border">
    <div class="flexbox-space-between">
        <?php if ($requestData['imageType'] === 'identify'): ?>
            <div class="title-main">認証時顔画像</div>
        <?php else: ?>
            <div class="title-main">マスタ顔画像</div>
        <?php endif; ?>
        <div>
            <div id="actionCloseLayer_loadLayerFaceImage" class="layer-closer-1 layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <?php /*▼▼▼ メッセージ表示ブロック ▼▼▼*/ ?>
    <div id="messageContainer_loadLayerFaceImage" class="<?= $faceImageList ? 'display-none' : '' ?>">
        <div class="flexbox-center">
            <span id="messageText_loadLayerFaceImage" class="notice-message"><?= $faceImageList ? '' : 'マスタ顔画像が登録されていません' ?></span>
        </div>
    </div>
    <?php if ($resultCode === CODE_SUCCESSFUL): ?>
        <table id="detailTable_loadLayerFaceImage" class="detail-table">
            <thead>
            <tr>
                <?php if ($requestData['imageType'] === 'identify'): ?>
                    <td class="datetime">認証日時</td>
                <?php endif; ?>
                <td class="code">コード</td>
                <td class="name">氏名</td>
                <td class="kubun">区分</td>
                <td class="name">店舗名</td>
            </tr>
            </thead>
            <tbody>
            <tr>
                <?php if ($requestData['imageType'] === 'identify'): ?>
                    <td class="datetime">
                        <span><?= h(substr($row['認証日時'], 0, 19)) ?></span>
                    </td>
                <?php endif; ?>
                <td class="code">
                    <span><?= h($row['表示用社員CD']) ?></span>
                </td>
                <td class="name">
                    <span><?= h($row['氏名']) ?></span>
                </td>
                <td class="kubun">
                    <span><?= h($row['社員区分名']) ?></span>
                </td>
                <td class="name">
                    <span><?= h($row['店舗名称']) ?></span>
                </td>
            </tr>
            </tbody>
        </table>
        <?php if ($requestData['imageType'] === 'identify'): ?>
            <div id="dakokuMessage"><?= h($dakokuMessage) ?></div>
        <?php endif; ?>
        <div id="detailArea_loadLayerFaceImage">
            <div class="flexbox-space-between">
                <?php foreach ($faceImageList as $faceImage): ?>
                    <div class="face-image-container" id="faceImageContainer_<?= h($faceImage['patternId']) ?>">
                        <img src="<?= h($faceImage['fileUrl']) ?>" alt="<?= h($row['氏名']) ?>">
                        <?php if ($requestData['imageType'] === 'person'): ?>
                            <div class="text-button command-important command-button delete-master-face-image"
                                 data-kigyo-code="<?= h($row['企業CD']) ?>" data-shain-code="<?= h($row['社員CD']) ?>"
                                 data-pattern-id="<?= h($faceImage['patternId']) ?>">
                                削除
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>
</div>
<input type="hidden" id="resultCode_loadLayerFaceImage" value="<?= h($resultCode) ?>"/>
