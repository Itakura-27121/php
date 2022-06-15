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
 * @var array         $settingList
 * @version  Rev 22.6.14  No.196 (株)トリプルアイズ顔認証システム連携機能追加（s-1083） 新規作成 by 吉村
 */
?>

<div id="layerContainer_loadLayerFaceImage" class="base-color-border">
    <div class="flexbox-space-between">
        <div class="title-main">マスタ顔画像（または、認証時顔画像）</div>
        <div>
            <div id="actionCloseLayer_loadLayerFaceImage" class="layer-closer-1 layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <?php /*▼▼▼ メッセージ表示ブロック ▼▼▼*/ ?>
    <div id="messageContainer_loadLayerFaceImage" class="display-none">
        <div class="flexbox-center">
            <span id="messageText_loadLayerFaceImage" class="notice-message"></span>
        </div>
    </div>
    <?php if ($resultCode === CODE_SUCCESSFUL): ?>
        <table id="detailTable_loadLayerFaceImage" class="detail-table">
            <thead>
            <tr>
                <?php if ('認証時顔画像'): ?>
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
                <?php if ('認証時顔画像'): ?>
                    <td class="datetime">
                        <span><?= h('2022/06/15 00:00:00') ?></span>
                    </td>
                <?php endif; ?>
                <td class="code">
                    <span><?= h('4141') ?></span>
                </td>
                <td class="name">
                    <span><?= h('社員Ａ') ?></span>
                </td>
                <td class="kubun">
                    <span><?= h('社員') ?></span>
                </td>
                <td class="name">
                    <span><?= h('店舗Ａ') ?></span>
                </td>
            </tr>
            </tbody>
        </table>
        <?php if ('認証時顔画像'): ?>
            <div id="dakokuMessage">この認証後、2099/12/31 23:59:59に打刻を行っています。</div>
        <?php endif; ?>
        <div id="detailArea_loadLayerFaceImage">
            <div class="flexbox-space-between">
                <div class="face-image-container">
                    <img
                        src="http://cos1151/AspFileBackup_Kaihatsu/TBF380/44600000/person/bf2aa053-7fe3-4a5a-9b3a-c4573e4ea4d5.jpeg"
                        alt="">
                    <?php if ('マスタ顔画像'): ?>
                        <div class="text-button command-important command-button delete-master-face-image"
                             data-shain-code="99" data-person-id="abc">
                            削除
                        </div>
                    <?php endif; ?>
                </div>
                <div class="face-image-container">
                    <img
                        src="http://cos1151/AspFileBackup_Kaihatsu/TBF380/44600000/person/bf2aa053-7fe3-4a5a-9b3a-c4573e4ea4d5.jpeg"
                        alt="">
                    <?php if ('マスタ顔画像'): ?>
                        <div class="text-button command-important command-button delete-master-face-image"
                             data-shain-code="99" data-person-id="abc">
                            削除
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>
<input type="hidden" id="resultCode_loadLayerFaceImage" value="<?= h($resultCode) ?>"/>
