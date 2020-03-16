<?php
//インポート
use App\Common\Enum\Food\LStatusCode;
use App\View\AspitFoodView;

/**
 * 「サンプル画面(明細あり)」の履歴レイヤのCTPファイル（スマートフォン用）。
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
 * @var int           $downloadKeepDays
 * @var int           $limitCount
 * @var int           $previewKeepDays
 * @version Rev YY.M.D   No.YY_nnn ＸＸＸＸＸ 新規作成 by ＸＸ
 */
//TODO: 各プログラムでは画面設計に合わせて実装してください。不要な場合はファイルごと削除してください。
//TODO: ※履歴レイヤが複数存在するパターンは想定されていません。
//TODO: ※その場合はidやnameの設定に細心の注意を払って修正してください。

/**
 * 渡された処理ステータスから処理ステータスのCSSのclassを返す
 *
 * @param string|null $shoriStatus 処理ステータス
 * @return string 処理ステータスの色クラス名
 */
$getStatusColorClass = function (?string $shoriStatus) {
    if ($shoriStatus < LStatusCode::SUCCESSFUL) {
        return "status-processing";
    } elseif ($shoriStatus === LStatusCode::SUCCESSFUL) {
        return "";
    } else {
        return "status-processing-error";
    }
};
?>

<div id="layerContainer_loadHistoryLayer" class="base-color-border">
    <div class="flexbox-space-between">
        <div class="title-main">履歴レイヤのサンプル（loadHistoryLayer）</div>
        <div>
            <div id="actionCloseLayer_loadHistoryLayer" class="layer-closer-1 layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <?php /*▼▼▼ メッセージ表示ブロック ▼▼▼*/ ?>
    <div id="messageContainer_loadHistoryLayer" class="display-none">
        <div class="flexbox-center">
            <span id="messageText_loadHistoryLayer" class="notice-message"></span>
        </div>
    </div>
    <?php /*▼▼▼ メッセージ表示ブロック ▼▼▼*/ ?>
    <div id="messageContainer_loadHistoryLayer" class="<?= $resultCode === CODE_SUCCESSFUL ? 'display-none' : ''; ?>">
        <div class="flexbox-center">
            <span id="messageText_loadHistoryLayer" class="notice-message"><?= lfToBr(h($resultMessage)) ?></span>
        </div>
    </div>
    <div id="progressMessage_loadHistoryLayer" class="display-none"></div>
    <?php if ($resultCode === CODE_SUCCESSFUL): ?>
        <div id="tabArea_loadHistoryLayer" class="criteria-tab-area flexbox-flex-start">
            <div id="criteriaTab_download" class="criteria-tab-item criteria-tab-item-on" data-tab-type="download">
                ダウンロード
            </div>
            <div id="criteriaTab_upload" class="criteria-tab-item criteria-tab-item-off" data-tab-type="upload">
                アップロード
            </div>
            <div id="criteriaTab_preview" class="criteria-tab-item criteria-tab-item-off" data-tab-type="preview">
                プレビュー
            </div>
            <div class="criteria-tab-after"></div>
        </div>

        <div id="detailArea_loadHistoryLayer">
            <?php
            //★ダウンロード履歴の領域・ココカラ
            ?>
            <div class="criteria-tab-content" id="criteriaTabContent_download">
                <div class="table-caption">直近<?= number_format($downloadKeepDays); ?>日分を表示</div>
                <?php if ($downloadLogList): ?>
                    <table id="downloadTable_loadHistoryLayer" class="detail-table">
                        <thead>
                        <tr>
                            <td class="table-cell-file-name">DLファイル名</td>
                            <td class="table-cell-create-time">実行日時</td>
                            <td class="table-cell-execute-user-id">実行ユーザID</td>
                            <td class="table-cell-process-status">処理ステータス</td>
                            <td class="table-cell-detail-information">詳細情報</td>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($downloadLogList as $downloadLog): ?>
                            <?php
                            $statusColorClass = $getStatusColorClass($downloadLog["処理ｽﾃｰﾀｽ"]);
                            $statusName = LStatusCode::getDisplayName($downloadLog['処理ｽﾃｰﾀｽ'], 5);
                            ?>
                            <tr>
                                <td class="table-cell-file-name">
                                    <?php if ($downloadLog['処理ｽﾃｰﾀｽ'] === LStatusCode::SUCCESSFUL): ?>
                                        <span class="link-text download-file"><?= h($downloadLog['ﾌｧｲﾙ名']) ?></span>
                                        <input type="hidden" class="sourceType" value="download"/>
                                        <input type="hidden" class="shoriId" value="<?= h($downloadLog["処理ID"]) ?>"/>
                                    <?php endif; ?>
                                </td>
                                <td class="table-cell-create-time">
                                    <?= h(substr($downloadLog['作成日時'], 0, 19)) ?>
                                </td>
                                <td class="table-cell-execute-user-id">
                                    <?= h($downloadLog['実行ﾕｰｻﾞID']) ?>
                                </td>
                                <td class="table-cell-process-status <?= h($statusColorClass) ?>">
                                    <div id="shoriStatusDownload_<?= h($downloadLog['処理ID']) ?>">
                                        <?= h($statusName) ?>
                                    </div>
                                </td>
                                <td class="table-cell-detail-information">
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
            </div>
            <?php
            //★ダウンロード履歴の領域・ココマデ
            ?>

            <?php
            //★アップロード履歴の領域・ココカラ
            ?>
            <div class="criteria-tab-content display-none" id="criteriaTabContent_upload">
                <div class="table-caption">直近<?= number_format($limitCount); ?>件を表示</div>
                <?php if ($uploadLogList): ?>
                    <table id="uploadTable_loadHistoryLayer" class="detail-table">
                        <thead>
                        <tr>
                            <td class="table-cell-file-name">ULファイル名</td>
                            <td class="table-cell-create-time">実行日時</td>
                            <td class="table-cell-execute-user-id">実行ユーザID</td>
                            <td class="table-cell-process-status">処理ステータス</td>
                            <td class="table-cell-target-count">対象件数</td>
                            <td class="table-cell-processed-count">処理件数</td>
                            <td class="table-cell-error-count">エラー件数</td>
                            <td class="table-cell-target-detail">エラー情報</td>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($uploadLogList as $uploadLog): ?>
                            <?php
                            $statusColorClass = $getStatusColorClass($uploadLog["処理ｽﾃｰﾀｽ"]);
                            $statusName = LStatusCode::getDisplayName($uploadLog['処理ｽﾃｰﾀｽ'], 5);
                            ?>
                            <tr>
                                <td class="table-cell-file-name">
                                    <?php if ($uploadLog['処理ｽﾃｰﾀｽ'] >= LStatusCode::SUCCESSFUL): ?>
                                        <?php if ($uploadLog['バックアップファイルパス']): ?>
                                            <span class="link-text download-file"><?= h($uploadLog['ファイル名']) ?></span>
                                            <input type="hidden" class="sourceType" value="upload"/>
                                            <input type="hidden" class="shoriId" value="<?= h($uploadLog["処理ID"]) ?>"/>
                                        <?php else: ?>
                                            <?= h($uploadLog['ファイル名']) ?>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </td>
                                <td class="table-cell-create-time">
                                    <?= h(substr($uploadLog['実行日時'], 0, 19)) ?>
                                </td>
                                <td class="table-cell-execute-user-id">
                                    <?= h($uploadLog['実行ユーザID']) ?>
                                </td>
                                <td class="table-cell-process-status <?= h($statusColorClass) ?>">
                                    <div id="shoriStatusUpload_<?= h($uploadLog['処理ID']) ?>">
                                        <?= h($statusName) ?>
                                    </div>
                                </td>
                                <td class="table-cell-target-count">
                                    <?php if ($uploadLog['処理ｽﾃｰﾀｽ'] >= LStatusCode::SUCCESSFUL): ?>
                                        <?= number_format($uploadLog['対象件数']) ?>
                                    <?php endif; ?>
                                </td>
                                <td class="table-cell-processed-count">
                                    <?php if ($uploadLog['処理ｽﾃｰﾀｽ'] >= LStatusCode::SUCCESSFUL): ?>
                                        <?= number_format($uploadLog['処理件数']) ?>
                                    <?php endif; ?>
                                </td>
                                <td class="table-cell-error-count">
                                    <?php if ($uploadLog['処理ｽﾃｰﾀｽ'] >= LStatusCode::SUCCESSFUL): ?>
                                        <?= number_format($uploadLog['エラー件数']) ?>
                                    <?php endif; ?>
                                </td>
                                <td class="table-cell-error-detail">
                                    <?php if ($uploadLog['処理ｽﾃｰﾀｽ'] > LStatusCode::SUCCESSFUL): ?>
                                        <?php if ($uploadLog['エラーファイルパス']): ?>
                                            <span
                                                class="link-text download-file"><?= $this->AspitFood->fileIcon(); ?></span>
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
            </div>
            <?php
            //★アップロード履歴の領域・ココマデ
            ?>

            <?php
            //★プレビュー履歴の領域・ココカラ
            ?>
            <div class="criteria-tab-content display-none" id="criteriaTabContent_preview">
                <div class="table-caption">直近<?= number_format($previewKeepDays); ?>日分を表示</div>
                <?php // TODO：領域一時確保 start ?>
                <?php /* ?>
                <?php if ($uploadLogList): ?>
                    <table id="previewTable_loadHistoryLayer" class="detail-table">
                        <thead>
                        <tr>
                            <td class="table-cell-file-name">ULファイル名</td>
                            <td class="table-cell-create-time">実行日時</td>
                            <td class="table-cell-execute-user-id">実行ユーザID</td>
                            <td class="table-cell-process-status">処理ステータス</td>
                            <td class="table-cell-target-count">対象件数</td>
                            <td class="table-cell-processed-count">処理件数</td>
                            <td class="table-cell-error-count">エラー件数</td>
                            <td class="table-cell-target-detail">エラー情報</td>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($uploadLogList as $uploadLog): ?>
                            <?php
                            $statusColorClass = $getStatusColorClass($uploadLog["処理ｽﾃｰﾀｽ"]);
                            $statusName = LStatusCode::getDisplayName($uploadLog['処理ｽﾃｰﾀｽ'], 5);
                            ?>
                            <tr>
                                <td class="table-cell-file-name">
                                    <?php if ($uploadLog['処理ｽﾃｰﾀｽ'] >= LStatusCode::SUCCESSFUL): ?>
                                        <?php if ($uploadLog['バックアップファイルパス']): ?>
                                            <span class="link-text download-file"><?= h($uploadLog['ファイル名']) ?></span>
                                            <input type="hidden" class="sourceType" value="upload"/>
                                            <input type="hidden" class="shoriId" value="<?= h($uploadLog["処理ID"]) ?>"/>
                                        <?php else: ?>
                                            <?= h($uploadLog['ファイル名']) ?>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </td>
                                <td class="table-cell-create-time">
                                    <?= h(substr($uploadLog['実行日時'], 0, 19)) ?>
                                </td>
                                <td class="table-cell-execute-user-id">
                                    <?= h($uploadLog['実行ユーザID']) ?>
                                </td>
                                <td class="table-cell-process-status <?= h($statusColorClass) ?>">
                                    <div id="shoriStatusPreview_<?= h($uploadLog['処理ID']) ?>">
                                        <?= h($statusName) ?>
                                    </div>
                                </td>
                                <td class="table-cell-target-count">
                                    <?php if ($uploadLog['処理ｽﾃｰﾀｽ'] >= LStatusCode::SUCCESSFUL): ?>
                                        <?= number_format($uploadLog['対象件数']) ?>
                                    <?php endif; ?>
                                </td>
                                <td class="table-cell-processed-count">
                                    <?php if ($uploadLog['処理ｽﾃｰﾀｽ'] >= LStatusCode::SUCCESSFUL): ?>
                                        <?= number_format($uploadLog['処理件数']) ?>
                                    <?php endif; ?>
                                </td>
                                <td class="table-cell-error-count">
                                    <?php if ($uploadLog['処理ｽﾃｰﾀｽ'] >= LStatusCode::SUCCESSFUL): ?>
                                        <?= number_format($uploadLog['エラー件数']) ?>
                                    <?php endif; ?>
                                </td>
                                <td class="table-cell-error-detail">
                                    <?php if ($uploadLog['処理ｽﾃｰﾀｽ'] > LStatusCode::SUCCESSFUL): ?>
                                        <?php if ($uploadLog['エラーファイルパス']): ?>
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
                        <div class="notice-message">出力履歴はありません。</div>
                    </div>
                <?php endif; ?>
                <?php */ ?>
                <?php // TODO：領域一時確保 end ?>
            </div>
            <?php
            //★プレビュー履歴の領域・ココマデ
            ?>
        </div>
    <?php endif; ?>
</div>
<input type="hidden" id="resultCode_loadHistoryLayer" value="<?= h($resultCode) ?>"/>
<input type="hidden" id="existsProcessing_loadHistoryLayer" value="<?= h($existsProcessing) ?>"/>
<input type="hidden" id="openTimestamp_loadHistoryLayer" value="<?= h($openTimestamp) ?>"/>
