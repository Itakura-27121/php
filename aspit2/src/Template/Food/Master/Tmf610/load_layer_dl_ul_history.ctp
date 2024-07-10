<?php
//インポート
use App\Common\Enum\Food\LStatusCode;
use App\Controller\Food\Master\Item\Tmf610ColumnDefine;
use App\Controller\Food\Master\Tmf610Controller;
use App\View\AspitFoodView;

/**
 * 「従業員マスタ」のDL/UL履歴レイヤーのCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・BaseAspitFoodControllerで設定したView変数
 * @var bool          $isPopup
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var string        $resultMessage
 * @var array         $downloadLogList
 * @var array         $downloadCriteriaList
 * @var array         $uploadLogList
 * @var bool          $existsProcessing
 * @var array         $openTimestamp
 * @version Rev 24.6.10   V2A9-955 人事労務管理システムとの従業員マスタ連携（s-1254） by 伊藤
 */

?>

<div id="layerContainer_loadLayerDlUlHistory" class="base-color-border">
    <div class="flexbox-space-between">
        <div class="title-main">従業員ダウンロード／アップロード履歴</div>
        <div>
            <div id="actionCloseLayer_loadLayerDlUlHistory" class="layer-closer-1 layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <?php /*▼▼▼ メッセージ表示ブロック ▼▼▼*/ ?>
    <div id="messageContainer_loadLayerDlUlHistory"
         class="<?= $resultCode === CODE_SUCCESSFUL ? 'display-none' : ''; ?>">
        <div class="flexbox-center">
            <span id="messageText_loadLayerDlUlHistory" class="notice-message"><?= lfToBr(h($resultMessage)) ?></span>
        </div>
    </div>
    <div id="progressMessage_loadLayerDlUlHistory" class="display-none"></div>
    <?php if ($resultCode === CODE_SUCCESSFUL): ?>
        <div id="tabArea_loadLayerDlUlHistory" class="criteria-tab-area flexbox-flex-start">
            <div id="criteriaTab_download" class="criteria-tab-item criteria-tab-item-on">ダウンロード</div>
            <div id="criteriaTab_upload" class="criteria-tab-item criteria-tab-item-off">アップロード</div>
            <div class="criteria-tab-after"></div>
        </div>

        <div id="detailArea_loadLayerDlUlHistory">
            <div id="uploadCompMessage_loadLayerDlUlHistory" class="display-none">
                <div class="flexbox-center" id="jugyoinUploadResult">
                    <div class="notice-message">
                        <div>
                            正常に送信されました。
                        </div>
                        <div>
                            所属区分、または人件費項目(交通費区分含む)、単価項目を変更された場合は<br>
                            変更前に人件費に関わるメニューにて更新処理を行っている場合など、<br>
                            計算結果が異なってくる場合がありますので、<br>
                            必要に応じて「違算人件費チェック/再計算」で再計算処理を行ってください。
                        </div>
                    </div>
                </div>
                <div class="flexbox-center">
                    <div id="actionMoveToTbf320" class="clear-layer-criteria-button text-button">
                        違算人件費チェック/再計算へ
                    </div>
                </div>
            </div>
            <?php
            //★ダウンロード履歴の領域・ココカラ
            ?>
            <div class="criteria-tab-content" id="criteriaTabContent_download">
                <div class="table-caption">直近<?= number_format(Tmf610Controller::DOWNLOAD_HISTORY_LIMIT); ?>日分を表示</div>
                <?php if ($downloadLogList): ?>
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
                            $statusColorClass = Tmf610ColumnDefine::getStatusColorClass($downloadLog["処理ステータス"]);
                            $statusName = Tmf610ColumnDefine::getDownloadStatusName($downloadLog['処理ステータス']);
                            ?>
                            <tr>
                                <td class="td-file-name table-cell-left">
                                    <?php if ($downloadLog['処理ステータス'] === LStatusCode::SUCCESSFUL): ?>
                                        <span class="link-text download-file" data-source-type="download"
                                              data-shori-id="<?= h($downloadLog["処理ID"]) ?>"><?= h($downloadLog['ファイル名称']) ?></span>
                                    <?php endif; ?>
                                </td>
                                <td class="td-create-time table-cell-center">
                                    <?= h(substr($downloadLog['実行日時'], 0, 19)) ?>
                                </td>
                                <td class="td-execute-user-id table-cell-center">
                                    <?= h($downloadLog['実行ユーザID']) ?>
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
                <?php else: ?>
                    <div>
                        <div class="notice-message">ダウンロード履歴はありません。</div>
                    </div>
                <?php endif; ?>

                <div class="flexbox-flex-end">
                </div>
            </div>
            <?php
            //★ダウンロード履歴の領域・ココマデ
            ?>

            <?php
            //★アップロード履歴の領域・ココカラ
            ?>
            <div class="criteria-tab-content display-none" id="criteriaTabContent_upload">
                <div class="table-caption">直近<?= number_format(Tmf610Controller::UPLOAD_HISTORY_LIMIT); ?>日分を表示</div>
                <?php if ($uploadLogList): ?>
                    <table id="detailTable_loadLayerUlHistory" class="detail-table">
                        <thead>
                        <tr>
                            <td class="td-create-time">実行日時</td>
                            <td class="td-execute-user-id">実行ユーザID</td>
                            <td class="td-file-name">ULファイル名</td>
                            <td class="td-process-status">処理ステータス</td>
                            <td class="td-target-count">UL行数</td>
                            <td class="td-processed-count">正常取込行数</td>
                            <td class="td-error-count">エラー行数</td>
                            <td class="td-target-detail">エラーデータ</td>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($uploadLogList as $uploadLog): ?>
                            <?php
                            $statusColorClass = Tmf610ColumnDefine::getStatusColorClass($uploadLog["処理ステータス"]);
                            $statusName = Tmf610ColumnDefine::getUploadStatusName($uploadLog['処理ステータス']);
                            ?>
                            <tr>
                                <td class="td-create-time table-cell-center">
                                    <?= h(substr($uploadLog['実行日時'], 0, 19)) ?>
                                </td>
                                <td class="td-execute-user-id table-cell-center">
                                    <?= h($uploadLog['実行ユーザID']) ?>
                                </td>
                                <td class="td-file-name table-cell-left">
                                    <?php if ($uploadLog['処理ステータス'] >= LStatusCode::SUCCESSFUL): ?>
                                        <?php if ($uploadLog['ﾊﾞｯｸｱｯﾌﾟﾌｧｲﾙﾊﾟｽ']): ?>
                                            <?php if ($uploadLog['テーブル区分'] == Tmf610Controller::UPLOAD_HISTORY_SFTP): ?>
                                                <span class="link-text download-file" data-source-type="uploadSftp"
                                                      data-shori-id="<?= h($uploadLog["処理ID"]) ?>"><?= h($uploadLog['ﾊﾞｯｸｱｯﾌﾟﾌｧｲﾙ名']) ?></span>
                                            <?php else: ?>
                                                <span class="link-text download-file" data-source-type="upload"
                                                      data-shori-id="<?= h($uploadLog["処理ID"]) ?>"><?= h($uploadLog['ﾊﾞｯｸｱｯﾌﾟﾌｧｲﾙ名']) ?></span>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <?= h($uploadLog['ﾊﾞｯｸｱｯﾌﾟﾌｧｲﾙ名']) ?>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </td>
                                <td class="td-process-status table-cell-center <?= h($statusColorClass) ?>">
                                    <div id="shoriStatusUpload_<?= h($uploadLog['処理ID']) ?>">
                                        <?= h($statusName) ?>
                                    </div>
                                </td>
                                <td class="td-target-count table-cell-right">
                                    <?php if ($uploadLog['処理ステータス'] >= LStatusCode::SUCCESSFUL): ?>
                                        <?= number_format($uploadLog['対象件数']) ?>
                                    <?php endif; ?>
                                </td>
                                <td class="td-processed-count table-cell-right">
                                    <?php if ($uploadLog['処理ステータス'] >= LStatusCode::SUCCESSFUL): ?>
                                        <?= number_format($uploadLog['処理件数']) ?>
                                    <?php endif; ?>
                                </td>
                                <td class="td-error-count table-cell-right">
                                    <?php if ($uploadLog['処理ステータス'] >= LStatusCode::SUCCESSFUL): ?>
                                        <?= number_format($uploadLog['ｴﾗｰ件数']) ?>
                                    <?php endif; ?>
                                </td>
                                <td class="td-error-detail table-cell-center">
                                    <?php if ($uploadLog['処理ステータス'] > LStatusCode::SUCCESSFUL): ?>
                                        <?php if ($uploadLog['ｴﾗｰﾌｧｲﾙﾊﾟｽ']): ?>
                                            <?php if ($uploadLog['テーブル区分'] == Tmf610Controller::UPLOAD_HISTORY_SFTP): ?>
                                                <span class="link-text download-file" data-source-type="uploadErrorSftp"
                                                      data-shori-id="<?= h($uploadLog["処理ID"]) ?>"><?= $this->AspitFood->fileIcon(); ?></span>
                                            <?php else: ?>
                                                <span class="link-text download-file" data-source-type="uploadError"
                                                      data-shori-id="<?= h($uploadLog["処理ID"]) ?>"><?= $this->AspitFood->fileIcon(); ?></span>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div>
                        <div class="notice-message">アップロード履歴はありません。</div>
                    </div>
                <?php endif; ?>

                <div class="flexbox-flex-end">
                </div>
            </div>
            <?php
            //★アップロード履歴の領域・ココマデ
            ?>
        </div>
    <?php endif; ?>
</div>
<input type="hidden" id="resultCode_loadLayerDlUlHistory" value="<?= h($resultCode) ?>"/>
<input type="hidden" id="existsProcessing_loadLayerDlUlHistory" value="<?= h($existsProcessing) ?>"/>
<input type="hidden" id="openTimestamp_loadLayerDlUlHistory" value="<?= h($openTimestamp) ?>"/>
