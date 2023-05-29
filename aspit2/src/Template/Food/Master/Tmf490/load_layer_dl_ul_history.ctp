<?php
//インポート
use App\Common\Enum\Food\LStatusCode;
use App\Controller\Food\Master\Item\Tmf490ColumnDefine;
use App\Controller\Food\Master\Tmf490Controller;
use App\View\AspitFoodView;

/**
 * 「業者食材一覧」のDL/UL履歴レイヤのCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var string        $resultMessage
 * @var array         $downloadLogList
 * @var array         $downloadCriteriaList
 * @var array         $uploadLogList
 * @var bool          $existsProcessing
 * @var array         $openTimestamp
 * @var bool          $isDisplayPerTenpoDownloadButton
 * @version  Rev 18.9.6   No.18_041  食材マスタ関連機能改修 新規作成 by 村井
 * @version  Rev 18.9.6   No.18_041  食材マスタ関連機能改修 修正 by 吉村
 * @version  Rev 23.5.25  V2A9-488トーホー様買掛システム（1次フェーズ）（s-1190） by 中間
 */

?>

<div id="layerContainer_loadLayerDlUlHistory" class="base-color-border">
    <div class="flexbox-space-between">
        <div class="title-main">ダウンロード／アップロード履歴</div>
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
            <?php
            //★ダウンロード履歴の領域・ココカラ
            ?>
            <div class="criteria-tab-content" id="criteriaTabContent_download">
                <div class="table-caption">直近<?= number_format(Tmf490Controller::DOWNLOAD_HISTORY_LIMIT); ?>日分を表示</div>
                <?php if ($downloadLogList): ?>
                    <table id="detailTable_loadLayerDlHistory" class="detail-table">
                        <thead>
                        <tr>
                            <?php if ($isDisplayPerTenpoDownloadButton): ?>
                                <td class="td-file-kbn">ファイル区分</td>
                            <?php endif; ?>
                            <td class="td-file-name">DLファイル名</td>
                            <td class="td-create-time">実行日時</td>
                            <td class="td-execute-user-id">実行ユーザID</td>
                            <td class="td-process-status">処理ステータス</td>
                            <td class="td-detail-information">詳細情報</td>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($downloadLogList as $uploadLog): ?>
                            <?php
                            $statusColorClass = Tmf490ColumnDefine::getStatusColorClass($uploadLog["処理ｽﾃｰﾀｽ"]);
                            $statusName = Tmf490ColumnDefine::getDownloadStatusName($uploadLog['処理ｽﾃｰﾀｽ']);
                            ?>
                            <tr>
                                <?php if ($isDisplayPerTenpoDownloadButton): ?>
                                    <td class="td-execute-user-id table-cell-center">
                                        <?php if ($uploadLog['ProgramId'] === "tmf490_1"): ?>
                                            食材
                                        <?php else: ?>
                                            店舗毎単価
                                        <?php endif; ?>
                                    </td>
                                <?php endif; ?>
                                <td class="td-file-name table-cell-left">
                                    <?php if ($uploadLog['処理ｽﾃｰﾀｽ'] === LStatusCode::SUCCESSFUL): ?>
                                        <span class="link-text download-file"><?= h($uploadLog['ﾌｧｲﾙ名']) ?></span>
                                        <input type="hidden" class="sourceType" value="download"/>
                                        <input type="hidden" class="shoriId" value="<?= h($uploadLog["処理ID"]) ?>"/>
                                    <?php endif; ?>
                                </td>
                                <td class="td-create-time table-cell-center">
                                    <?= h(substr($uploadLog['作成日時'], 0, 19)) ?>
                                </td>
                                <td class="td-execute-user-id table-cell-center">
                                    <?= h($uploadLog['実行ﾕｰｻﾞID']) ?>
                                </td>
                                <td class="td-process-status table-cell-center <?= h($statusColorClass) ?>">
                                    <div id="shoriStatusDownload_<?= h($uploadLog['処理ID']) ?>">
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
                                        <?php foreach ($downloadCriteriaList[$uploadLog['処理ID']] as $downloadCriteria): ?>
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
                <div class="table-caption">直近<?= number_format(Tmf490Controller::UPLOAD_HISTORY_LIMIT); ?>件を表示</div>
                <?php if ($uploadLogList): ?>
                    <table id="detailTable_loadLayerUlHistory" class="detail-table">
                        <thead>
                        <tr>
                            <?php if ($isDisplayPerTenpoDownloadButton): ?>
                                <td class="td-file-kbn">ファイル区分</td>
                            <?php endif; ?>
                            <td class="td-file-name">ULファイル名</td>
                            <td class="td-create-time">実行日時</td>
                            <td class="td-execute-user-id">実行ユーザID</td>
                            <td class="td-process-status">処理ステータス</td>
                            <td class="td-target-count">対象件数</td>
                            <td class="td-processed-count">処理件数</td>
                            <td class="td-error-count">エラー件数</td>
                            <td class="td-target-detail">エラー情報</td>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($uploadLogList as $uploadLog): ?>
                            <?php
                            $statusColorClass = Tmf490ColumnDefine::getStatusColorClass($uploadLog["処理ｽﾃｰﾀｽ"]);
                            $statusName = Tmf490ColumnDefine::getUploadStatusName($uploadLog['処理ｽﾃｰﾀｽ']);
                            ?>
                            <tr>
                                <?php if ($isDisplayPerTenpoDownloadButton): ?>
                                    <td class="td-execute-user-id table-cell-center">
                                        <?php if ($uploadLog['ファイル区分'] === "1"): ?>
                                            食材
                                        <?php else: ?>
                                            店舗毎単価
                                        <?php endif; ?>
                                    </td>
                                <?php endif; ?>
                                <td class="td-file-name table-cell-left">
                                    <?php if ($uploadLog['処理ｽﾃｰﾀｽ'] >= LStatusCode::SUCCESSFUL): ?>
                                        <?php if ($uploadLog['ﾊﾞｯｸｱｯﾌﾟﾌｧｲﾙ名']): ?>
                                            <span class="link-text download-file"><?= h($uploadLog['処理対象ﾌｧｲﾙ名']) ?></span>
                                            <input type="hidden" class="sourceType" value="upload"/>
                                            <input type="hidden" class="shoriId" value="<?= h($uploadLog["処理ID"]) ?>"/>
                                        <?php else: ?>
                                            <?= h($uploadLog['処理対象ﾌｧｲﾙ名']) ?>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </td>
                                <td class="td-create-time table-cell-center">
                                    <?= h(substr($uploadLog['実行日時'], 0, 19)) ?>
                                </td>
                                <td class="td-execute-user-id table-cell-center">
                                    <?= h($uploadLog['実行ﾕｰｻﾞID']) ?>
                                </td>
                                <td class="td-process-status table-cell-center <?= h($statusColorClass) ?>">
                                    <div id="shoriStatusUpload_<?= h($uploadLog['処理ID']) ?>">
                                        <?= h($statusName) ?>
                                    </div>
                                </td>
                                <td class="td-target-count table-cell-right">
                                    <?php if ($uploadLog['処理ｽﾃｰﾀｽ'] >= LStatusCode::SUCCESSFUL): ?>
                                        <?= number_format($uploadLog['対象件数']) ?>
                                    <?php endif; ?>
                                </td>
                                <td class="td-processed-count table-cell-right">
                                    <?php if ($uploadLog['処理ｽﾃｰﾀｽ'] >= LStatusCode::SUCCESSFUL): ?>
                                        <?= number_format($uploadLog['処理件数']) ?>
                                    <?php endif; ?>
                                </td>
                                <td class="td-error-count table-cell-right">
                                    <?php if ($uploadLog['処理ｽﾃｰﾀｽ'] >= LStatusCode::SUCCESSFUL): ?>
                                        <?= number_format($uploadLog['ｴﾗｰ件数']) ?>
                                    <?php endif; ?>
                                </td>
                                <td class="td-error-detail table-cell-center">
                                    <?php if ($uploadLog['処理ｽﾃｰﾀｽ'] > LStatusCode::SUCCESSFUL): ?>
                                        <?php if ($uploadLog['ｴﾗｰﾌｧｲﾙ名']): ?>
                                            <span class="link-text download-file"><?= $this->AspitFood->fileIcon(); ?></span>
                                            <input type="hidden" class="sourceType" value="uploadError"/>
                                            <input type="hidden" class="shoriId" value="<?= h($uploadLog["処理ID"]) ?>"/>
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
