<?php
//インポート
use App\Common\Enum\Food\LStatusCode;
use App\View\AspitFoodView;

/**
 * 「食材別/店舗別出荷入力」の実行履歴レイヤのCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var string        $resultMessage
 * @var array         $executeLogList
 * @var bool          $existsProcessing
 * @var array         $openTimestamp
 * @var int           $limitCount
 * @version Rev 19.4.12  No.18_044  食材別出荷入力の機能追加(s-858) 新規作成 by 吉村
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

<div id="layerContainer_loadHistoryLayer" class="base-color-border">
    <div class="flexbox-space-between">
        <div class="title-main">実行履歴</div>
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
    <div id="progressMessage_loadHistoryLayer" class="display-none"></div>
    <?php if ($resultCode === CODE_SUCCESSFUL): ?>
        <div id="detailArea_loadHistoryLayer">
            <div class="criteria-none-tab" id="criteriaTabContent_execute">
                <div class="table-caption">直近<?= number_format($limitCount); ?>件を表示</div>
                <?php if ($executeLogList): ?>
                    <table id="executeTable_loadHistoryLayer" class="detail-table">
                        <thead>
                        <tr>
                            <td class="table-cell-create-time">実行日時</td>
                            <td class="table-cell-execute-user-id">実行ユーザID</td>
                            <td class="table-cell-process-status">処理ステータス</td>
                            <td class="table-cell-target-count">処理明細数</td>
                            <td class="table-cell-processed-count">正常処理明細数</td>
                            <td class="table-cell-error-count">エラー明細数</td>
                            <td class="table-cell-target-detail">更新結果ファイル</td>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($executeLogList as $executeLog): ?>
                            <?php
                            $statusColorClass = $getStatusColorClass($executeLog['処理ｽﾃｰﾀｽ']);
                            $statusName = LStatusCode::getDisplayName($executeLog['処理ｽﾃｰﾀｽ'], 5);
                            ?>
                            <tr>
                                <td class="table-cell-create-time">
                                    <?= h(substr($executeLog['実行日時'], 0, 19)) ?>
                                </td>
                                <td class="table-cell-execute-user-id">
                                    <?= h($executeLog['実行ユーザID']) ?>
                                </td>
                                <td class="table-cell-process-status <?= h($statusColorClass) ?>">
                                    <div id="shoriStatusExecute_<?= h($executeLog['処理ID']) ?>">
                                        <?= h($statusName) ?>
                                    </div>
                                </td>
                                <td class="table-cell-target-count">
                                    <?php if ($executeLog['処理ｽﾃｰﾀｽ'] >= LStatusCode::SUCCESSFUL): ?>
                                        <?= number_format($executeLog['処理件数']) ?>
                                    <?php endif; ?>
                                </td>
                                <td class="table-cell-processed-count">
                                    <?php if ($executeLog['処理ｽﾃｰﾀｽ'] >= LStatusCode::SUCCESSFUL): ?>
                                        <?= number_format($executeLog['正常処理件数']) ?>
                                    <?php endif; ?>
                                </td>
                                <td class="table-cell-error-count">
                                    <?php if ($executeLog['処理ｽﾃｰﾀｽ'] >= LStatusCode::SUCCESSFUL): ?>
                                        <?= number_format($executeLog['エラー件数']) ?>
                                    <?php endif; ?>
                                </td>
                                <td class="table-cell-target-detail">
                                    <?php if ($executeLog['エラーファイルパス']): ?>
                                        <span class="link-text download-file"><?= $this->AspitFood->fileIcon(); ?></span>
                                        <input type="hidden" class="sourceType" value="execute"/>
                                        <input type="hidden" class="shoriId" value="<?= h($executeLog["処理ID"]) ?>"/>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div>
                        <div class="notice-message">実行履歴はありません。</div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</div>
<input type="hidden" id="resultCode_loadHistoryLayer" value="<?= h($resultCode) ?>"/>
<input type="hidden" id="existsProcessing_loadHistoryLayer" value="<?= h($existsProcessing) ?>"/>
<input type="hidden" id="openTimestamp_loadHistoryLayer" value="<?= h($openTimestamp) ?>"/>
