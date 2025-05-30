<?php
//インポート
use App\View\AspitFoodView;

/**
 * 「APIユーザマスタ」の詳細レイヤのCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $dataList
 * @version  Rev 25.5.27  V2A9-1036 「ASPIT」売上管理システム　データ出力用API公開の件（s-1325） 新規作成 by 高柳
 */
?>

<div id="layerContainer_loadLayerDetail">
    <div class="flexbox-space-between">
        <div class="title-main">APIユーザ詳細</div>
        <div>
            <div id="actionCloseLayer_loadLayerDetail" class="layer-closer-1 layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <?php /*▼▼▼ メッセージ表示ブロック ▼▼▼*/ ?>
    <div id="messageContainer_loadLayerDetail" class="display-none">
        <div class="flexbox-center">
            <span id="messageText_loadLayerDetail" class="notice-message"></span>
        </div>
    </div>
    <?php if ($resultCode === CODE_SUCCESSFUL): ?>
        <?php /*▼▼▼ フォーム要素本体ブロック ▼▼▼*/ ?>
        <?= $this->AspitFood->formCreate(NULL, ['id' => 'layerForm_loadLayerDetail', 'type' => 'post']); ?>
        <div id="detailArea_loadLayerDetail">
            <table id="criteriaTable_loadLayerDetail" class="criteria-table">
                <tbody>
                <tr>
                    <td class="criteria-cell-label">クライアント</td>
                    <td>
                        <span><?= h($dataList['クライアント名称']) ?></span>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">クライアントID</td>
                    <td>
                        <div class="copyTextContainer">
                            <span><?= h($dataList['クライアントID']) ?></span>
                            <span id="copyTextClientId" class="copyText text-button command-button"
                                  data-client-id="<?= $dataList['クライアントID'] ?>">コピー</span>
                        </div>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">クライアントシークレット</td>
                    <td>
                        <div class="copyTextContainer">
                            <span><?= h($dataList['クライアントシークレット']) ?></span>
                            <span id="copyTextClientSecret" class="copyText text-button command-button"
                                  data-client-secret="<?= $dataList['クライアントシークレット'] ?>">コピー</span>
                        </div>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">企業名</td>
                    <td>
                        <span><?= h($dataList['企業略称']) ?></span>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">企業種別</td>
                    <td>
                        通常
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">ユーザID</td>
                    <td>
                        <div class="copyTextContainer">
                            <span><?= h($dataList['APIユーザID']) ?></span>
                            <span id="copyTextUserId" class="copyText text-button command-button"
                                  data-user-id="<?= $dataList['APIユーザID'] ?>">コピー</span>
                        </div>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">パスワード</td>
                    <td>
                        <div class="copyTextContainer">
                            <span><?= h($dataList['APIユーザパスワード']) ?></span>
                            <span id="copyTextPassword" class="copyText text-button command-button"
                                  data-password="<?= $dataList['APIユーザパスワード'] ?>">コピー</span>
                        </div>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">利用状況</td>
                    <td>
                        <span><?= h($dataList['利用停止フラグ'] == 0 ? "利用中" : "利用停止中") ?></span>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">APIコール最終日時</td>
                    <td>
                        <span><?= h($dataList['APIコール最終日時']) ?></span>
                    </td>
                </tr>
                </tbody>
            </table>
            <div class="flexbox-space-between">
                <ul class="flexbox-flex-start">
                    <li class="text-button command-important command-button" id="actionUpdatePassword_loadLayerDetail"
                        data-user-id="<?= $dataList['APIユーザID'] ?>">
                        パスワード再生成
                    </li>
                </ul>
                <ul class="flexbox-flex-end">
                    <?php if ($dataList['利用停止フラグ'] == 0): ?>
                        <li class="text-button command-important command-button" id="actionUpdateStatus_suspend_loadLayerDetail"
                            data-user-id="<?= $dataList['APIユーザID'] ?>">
                            利用停止
                        </li>
                    <?php endif; ?>
                    <?php if ($dataList['利用停止フラグ'] == 1): ?>
                        <li class="text-button command-important command-button" id="actionUpdateStatus_resume_loadLayerDetail"
                            data-user-id="<?= $dataList['APIユーザID'] ?>">
                            利用再開
                        </li>
                        <li class="text-button command-important command-button" id="actionDelete_loadLayerDetail"
                            data-user-id="<?= $dataList['APIユーザID'] ?>">
                            削除
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
        <?= $this->AspitFood->formEnd(); ?>
    <?php endif; ?>
</div>
<input type="hidden" id="resultCode_loadLayerDetail" value="<?= h($resultCode) ?>"/>
