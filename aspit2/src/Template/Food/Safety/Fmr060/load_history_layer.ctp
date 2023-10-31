<?php
//インポート
use App\Common\Enum\Food\LStatusCode;
use App\View\AspitFoodView;

/**
 * 「メニュー別商品情報」の履歴レイヤのCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var string        $resultMessage
 * @var array         $downloadLogList
 * @var array         $downloadCriteriaList
 * @var array         $uploadLogList
 * @var array         $previewLogList
 * @var array         $previewCriteriaList
 * @var bool          $existsProcessing
 * @var array         $openTimestamp
 * @var int           $downloadKeepDays
 * @var int           $limitCount
 * @var int           $previewKeepDays
 * @version  Rev 23.9.25  V2A9-98 食の安心情報サービス リニューアル 新規作成 by 村山
 */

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

<div id="layerContainer_loadHistoryLayer">
    <div class="flexbox-space-between">
        <div class="title-main">出力履歴</div>
        <div>
            <div id="actionCloseLayer_loadHistoryLayer" class="layer-closer-1 layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <?php /*▼▼▼ メッセージ表示ブロック ▼▼▼*/ ?>
    <div id="messageContainer_loadHistoryLayer" class="<?= $resultCode === CODE_SUCCESSFUL ? 'display-none' : ''; ?>">
        <div class="flexbox-center">
            <span id="messageText_loadHistoryLayer" class="notice-message"><?= lfToBr(h($resultMessage)) ?></span>
        </div>
    </div>
    <div id="progressMessage_loadHistoryLayer"></div>
    <?php if ($resultCode === CODE_SUCCESSFUL): ?>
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
        </div>
    <?php endif; ?>
</div>
<input type="hidden" id="resultCode_loadHistoryLayer" value="<?= h($resultCode) ?>"/>
<input type="hidden" id="existsProcessing_loadHistoryLayer" value="<?= h($existsProcessing) ?>"/>
<input type="hidden" id="openTimestamp_loadHistoryLayer" value="<?= h($openTimestamp) ?>"/>
