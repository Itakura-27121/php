<?php
//インポート
use App\Common\Enum\Food\LStatusCode;
use App\View\AspitFoodView;

/**
 * 「ソース更新用画面」の履歴レイヤのCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var string        $resultMessage
 * @var array         $historyList
 * @var bool          $existsProcessing
 * @var array         $openTimestamp
 * @var int           $limitCount
 * @version Rev 19.10.16 No.YY_nnn Git導入 新規作成 by 吉村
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
            <div class="table-caption">直近<?= number_format($limitCount); ?>件を表示</div>
            <?php if ($historyList): ?>
                <table id="uploadTable_loadHistoryLayer" class="detail-table">
                    <thead>
                    <tr>
                        <td class="table-cell-create-time">実行日時</td>
                        <td class="table-cell-process-status">処理進捗</td>
                        <td class="table-cell-command">コマンド</td>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($historyList as $history): ?>
                        <?php
                        $statusColorClass = $getStatusColorClass($history["バッチ処理進捗率"]);
                        $statusName = LStatusCode::getDisplayName($history['バッチ処理進捗率'], 2);
                        ?>
                        <tr>
                            <td class="table-cell-create-time">
                                <?= h(substr($history['実行日時'], 0, 19)) ?>
                            </td>
                            <td class="table-cell-process-status <?= h($statusColorClass) ?>">
                                <div id="shoriStatusUpload_<?= h($history['処理ID']) ?>">
                                    <?= h($statusName) ?>
                                </div>
                            </td>
                            <td class="table-cell-command">
                                <?= h($history['コマンド']) ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                <div class="multiple-lines-text font-bold">
                    正常終了とあっても最新化処理エラーの可能性はあります。
                </div>
            <?php else: ?>
                <div>
                    <div class="notice-message">実行履歴はありません。</div>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>
<input type="hidden" id="resultCode_loadHistoryLayer" value="<?= h($resultCode) ?>"/>
<input type="hidden" id="existsProcessing_loadHistoryLayer" value="<?= h($existsProcessing) ?>"/>
<input type="hidden" id="openTimestamp_loadHistoryLayer" value="<?= h($openTimestamp) ?>"/>
