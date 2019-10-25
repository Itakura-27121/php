<?php
//インポート
use App\Common\Enum\Food\LStatusCode;
use App\Common\Enum\UserType;
use App\Controller\Food\Master\Item\Tmf420StatusDefine;
use App\Controller\Food\Master\Tmf420Controller;
use App\View\AspitFoodView;

/**
 * 「食材承認一覧」のダウンロード履歴レイヤーのCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var string        $resultMessage
 * @var array         $downloadLogList
 * @var array         $downloadCriteriaList
 * @var bool          $existsProcessing
 * @var array         $openTimestamp
 * @version Rev 18.11.26 No.18_041  食材マスタ関連機能改修 新規作成 by 村井
 * @version Rev 18.11.26 No.18_041  食材マスタ関連機能改修 修正 by 吉村
 */
?>
<div id="layerContainer_loadLayerDownloadHistory" class="base-color-border">
    <div class="flexbox-space-between">
        <div class="title-main">ダウンロード履歴</div>
        <div id="actionCloseLayer_loadLayerDownloadHistory" class="layer-closer-1 layer-close-button text-button">
            閉じる
        </div>
    </div>
    <?php if ($resultCode === CODE_SUCCESSFUL && $this->getAspitSession()->logonUserType() === UserType::ASPIT): ?>
        <div class="title-sub">※管理者が行ったダウンロードは、管理者のみ参照可能です。</div>
    <?php endif; ?>
    <?php /*▼▼▼ メッセージ表示ブロック ▼▼▼*/ ?>
    <div id="messageContainer_loadLayerDownloadHistory"
         class="<?= $resultCode === CODE_SUCCESSFUL ? 'display-none' : ''; ?>">
        <div class="flexbox-center">
            <span id="messageText_loadLayerDownloadHistory"
                  class="notice-message"><?= lfToBr(h($resultMessage)) ?></span>
        </div>
    </div>
    <div id="progressMessage_loadLayerDlUlHistory" class="display-none"></div>
    <?php if ($resultCode === CODE_SUCCESSFUL): ?>
        <div id="detailArea_loadLayerDownloadHistory">
            <div class="table-caption">直近<?= number_format(Tmf420Controller::DOWNLOAD_HISTORY_LIMIT); ?>日分を表示</div>
            <table id="detailTable_loadLayerDlHistory" class="detail-table">
                <thead>
                <tr>
                    <td class="td-file-name">DLファイル名</td>
                    <td class="td-create-time">実行日時</td>
                    <td class="td-execute-user-id">実行ユーザID</td>
                    <td class="td-process-status">処理ステータス</td>
                    <td class="td-detail-information">詳細情報</td>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($downloadLogList as $downloadLog): ?>
                    <?php
                    $statusColorClass = Tmf420StatusDefine::getLogStatusColorClass($downloadLog["処理ｽﾃｰﾀｽ"]);
                    $statusName = Tmf420StatusDefine::getDownloadLogStatusName($downloadLog['処理ｽﾃｰﾀｽ']);
                    ?>
                    <tr>
                        <td class="td-file-name table-cell-left">
                            <?php if ($downloadLog['処理ｽﾃｰﾀｽ'] === LStatusCode::SUCCESSFUL): ?>
                                <?php if ($this->isPc()): ?>
                                    <span class="link-text download-file"><?= h($downloadLog['ﾌｧｲﾙ名']) ?></span>
                                    <input type="hidden" class="sourceType" value="download"/>
                                    <input type="hidden" class="shoriId" value="<?= h($downloadLog["処理ID"]) ?>"/>
                                <?php else: ?>
                                    <?= h($downloadLog['ﾌｧｲﾙ名']) ?>
                                <?php endif; ?>
                            <?php endif; ?>
                        </td>
                        <td class="td-create-time table-cell-center">
                            <?= h(substr($downloadLog['作成日時'], 0, 19)) ?>
                        </td>
                        <td class="td-execute-user-id table-cell-center">
                            <?= h($downloadLog['実行ﾕｰｻﾞID']) ?>
                        </td>
                        <td class="td-process-status table-cell-center <?= h($statusColorClass) ?>">
                            <div id="shoriStatusDownload_<?= h($downloadLog['処理ID']) ?>">
                                <?= h($statusName) ?>
                            </div>
                        </td>
                        <td class="td-detail-information table-cell-center">
                            <span class="show-detail link-text">検索設定参照</span>
                        </td>
                    </tr>
                    <tr class="detail-row display-none">
                        <td colspan="5">
                            <table class="detail-table search-condition-table">
                                <?php foreach ($downloadCriteriaList[$downloadLog['処理ID']] as $downloadCriteria): ?>
                                    <tr>
                                        <td>
                                            <span><?= h($downloadCriteria['検索条件名']) ?></span>
                                        </td>
                                        <td>
                                            <span><?= lfToBr(h($downloadCriteria['検索条件値'])) ?></span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </table>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<input type="hidden" id="resultCode_loadLayerDownloadHistory" value="<?= h($resultCode) ?>"/>
<input type="hidden" id="existsProcessing_loadLayerDownloadHistory" value="<?= h($existsProcessing) ?>"/>
<input type="hidden" id="openTimestamp_loadLayerDownloadHistory" value="<?= h($openTimestamp) ?>"/>

