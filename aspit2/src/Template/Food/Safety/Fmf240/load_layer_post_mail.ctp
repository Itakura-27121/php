<?php
//インポート
use App\View\AspitFoodView;

/**
 * 「商品情報承認一覧」の承認依頼メール送信レイヤのCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var string        $resultMessage
 * @var array         $requestMailList
 * @version  Rev 23.8.7   V2A9-98食の安心情報サービス　リニューアル 新規作成 by 徳永
 */
?>

<div id="layerContainer_loadLayerPostMail" class="base-color-border">
    <div class="flexbox-space-between">
        <div class="title-main">承認依頼メール送信</div>
        <div id="actionCloseLayer_loadLayerPostMail" class="layer-closer-1 layer-close-button text-button">
            閉じる
        </div>
    </div>
    <?php /*▼▼▼ メッセージ表示ブロック ▼▼▼*/ ?>
    <div id="messageContainer_loadLayerPostMail"
         class="<?= $resultMessage === "" ? 'display-none' : ''; ?>">
        <div class="flexbox-center">
            <span id="messageText_loadLayerPostMail" class="notice-message"><?= lfToBr(h($resultMessage)) ?></span>
        </div>
    </div>

    <?= $this->AspitFood->formCreate(NULL, ['id' => 'meisaiForm', 'type' => 'post']); ?>
    <?php if ($resultCode === CODE_SUCCESSFUL): ?>
        <div class="buttonArea">
            <div id="gyosha_toggleOn" class="normal-button text-button">全選択</div>
            <div id="gyosha_toggleOff" class="normal-button text-button">全解除</div>
        </div>
        <div id="detailArea_loadLayerPostMail">
            <table id="detailTable_loadLayerPostMail" class="detail-table">
                <thead>
                <tr>
                    <td class="td-post">送信</td>
                    <td class="td-user">承認担当ユーザ</td>
                    <td class="td-address">メールアドレス</td>
                    <td class="td-unapproved-count">処理件数</td>
                    <td class="td-last-approved-date">前回承認日時</td>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($requestMailList as $key => $row): ?>
                    <tr>
                        <td class="td-post"><?= $this->AspitFood->checkbox('check[]', ['value' => '1', 'checked' => $row['前回送信日時'] === '' ? 'checked' : '']); ?></td>
                        <td class="td-user"><?= h($row['承認依頼先_承認段階']) ? h($row['承認担当ユーザID']) . '(' . h($row['承認担当ユーザ所属名称']) . ')' : h($row['承認担当ユーザID']) ?></td>
                        <td class="td-address"><?= h($row['ﾒｰﾙｱﾄﾞﾚｽ']) ?></td>
                        <td class="td-unapproved-count"><?= h($row['未承認件数']) ?>件</td>
                        <td class="td-last-approved-date"><?= h($row['前回送信日時']) ?></td>
                        <?= $this->AspitFood->hidden('shoninKigyoCd[]', ["value" => h($row['承認担当企業CD'])]); ?>
                        <?= $this->AspitFood->hidden('kigyoNameFrom[]', ["value" => h($row['承認依頼元企業名称'])]); ?>
                        <?= $this->AspitFood->hidden('shoninUserFrom[]', ["value" => h($row['承認依頼元ユーザID'])]); ?>
                        <?= $this->AspitFood->hidden('kigyoNameTo[]', ["value" => h($row['承認担当ユーザ所属名称'])]); ?>
                        <?= $this->AspitFood->hidden('shoninUserTo[]', ["value" => h($row['承認担当ユーザID'])]); ?>
                        <?= $this->AspitFood->hidden('mailAddress[]', ["value" => h($row['ﾒｰﾙｱﾄﾞﾚｽ'])]); ?>
                        <?= $this->AspitFood->hidden('shoninOrder[]', ["value" => h($row['承認依頼先_承認中'])]); ?>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div id="requestAdditionFlexContainer" class="flexbox-space-between">
            <div id="requestAdditionFlexLeft"></div>
            <div id="actionPostMail" class="request-action-button text-button">
                送信
            </div>
            <div id="requestAdditionFlexRight"></div>
        </div>
    <?php endif; ?>
    <?= $this->AspitFood->formEnd(); ?>


</div>

<input type="hidden" id="resultCode_loadLayerPostMail" value="<?= h($resultCode) ?>"/>
