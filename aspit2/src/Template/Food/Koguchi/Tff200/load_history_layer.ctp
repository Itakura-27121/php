<?php
//インポート
use App\Common\Enum\Food\LStatusCode;
use App\View\AspitFoodView;

/**
 * 「経費実績データアップロード」の履歴レイヤのCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var string        $resultMessage
 * @var array         $uploadLogList
 * @var bool          $existsProcessing
 * @var array         $openTimestamp
 * @var int           $limitCount
 * @version Rev 19.10.21 No.19_016 経費実績データアップロード 新規作成 by 廣瀬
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
        <div class="title-main">アップロード履歴</div>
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
            <?php if ($uploadLogList): ?>
                <table id="uploadTable_loadHistoryLayer" class="detail-table">
                    <thead>
                    <tr>
                        <td rowspan="2" class="table-cell-create-time">実行日時</td>
                        <td rowspan="2" class="table-cell-execute-user-id">実行ユーザID</td>
                        <td rowspan="2" class="table-cell-file-name">ULファイル</td>
                        <td rowspan="2" class="table-cell-process-status">処理ステータス</td>
                        <td rowspan="2" class="table-cell-target-count">UL行数</td>
                        <td rowspan="2" class="table-cell-processed-count">正常取込行数</td>
                        <td rowspan="1" colspan="2">内訳</td>
                        <td rowspan="2" class="table-cell-error-count">エラー行数</td>
                        <td rowspan="2" class="table-cell-target-detail">エラーデータ</td>
                    </tr>
                    <tr>
                        <td rowspan="1" class="table-cell-insert-count">新規登録</td>
                        <td rowspan="1" class="table-cell-update-count">更新</td>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($uploadLogList as $uploadLog): ?>
                        <?php
                        $statusColorClass = $getStatusColorClass($uploadLog["処理ｽﾃｰﾀｽ"]);
                        $statusName = LStatusCode::getDisplayName($uploadLog['処理ｽﾃｰﾀｽ'], 5);
                        ?>
                        <tr>
                            <td class="table-cell-create-time">
                                <?= h(substr($uploadLog['実行日時'], 0, 19)) ?>
                            </td>
                            <td class="table-cell-execute-user-id">
                                <?= h($uploadLog['実行ユーザID']) ?>
                            </td>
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
                            <td class="table-cell-process-status <?= h($statusColorClass) ?>">
                                <div id="shoriStatusUpload_<?= h($uploadLog['処理ID']) ?>">
                                    <?= h($statusName) ?>
                                </div>
                            </td>
                            <td class="table-cell-target-count">
                                <?php if ($uploadLog['処理ｽﾃｰﾀｽ'] >= LStatusCode::SUCCESSFUL): ?>
                                    <?php if ($uploadLog['処理ｽﾃｰﾀｽ'] != LStatusCode::FORMAT_ERROR): ?>
                                        <?= number_format($uploadLog['対象件数']) ?>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </td>
                            <td class="table-cell-processed-count">
                                <?php if ($uploadLog['処理ｽﾃｰﾀｽ'] >= LStatusCode::SUCCESSFUL): ?>
                                    <?php if ($uploadLog['処理ｽﾃｰﾀｽ'] != LStatusCode::FORMAT_ERROR): ?>
                                        <?= number_format($uploadLog['処理件数']) ?>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </td>
                            <td class="table-cell-insert-count">
                                <?php if ($uploadLog['処理ｽﾃｰﾀｽ'] >= LStatusCode::SUCCESSFUL): ?>
                                    <?php if ($uploadLog['処理ｽﾃｰﾀｽ'] != LStatusCode::FORMAT_ERROR): ?>
                                        <?= number_format($uploadLog['追加件数']) ?>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </td>
                            <td class="table-cell-update-count">
                                <?php if ($uploadLog['処理ｽﾃｰﾀｽ'] >= LStatusCode::SUCCESSFUL): ?>
                                    <?php if ($uploadLog['処理ｽﾃｰﾀｽ'] != LStatusCode::FORMAT_ERROR): ?>
                                        <?= number_format($uploadLog['更新件数']) ?>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </td>
                            <td class="table-cell-error-count">
                                <?php if ($uploadLog['処理ｽﾃｰﾀｽ'] >= LStatusCode::SUCCESSFUL): ?>
                                    <?php if ($uploadLog['処理ｽﾃｰﾀｽ'] != LStatusCode::FORMAT_ERROR): ?>
                                        <?= number_format($uploadLog['エラー件数']) ?>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </td>
                            <td class="table-cell-error-detail">
                                <?php if ($uploadLog['処理ｽﾃｰﾀｽ'] > LStatusCode::SUCCESSFUL): ?>
                                    <?php if ($uploadLog['処理ｽﾃｰﾀｽ'] != LStatusCode::FORMAT_ERROR): ?>
                                        <?php if ($uploadLog['エラーファイルパス']): ?>
                                            <span class="link-text download-file"><?= $this->AspitFood->fileIcon(); ?></span>
                                            <input type="hidden" class="sourceType" value="uploadError"/>
                                            <input type="hidden" class="shoriId" value="<?= h($uploadLog["処理ID"]) ?>"/>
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
        </div>
    <?php endif; ?>
</div>
<input type="hidden" id="resultCode_loadHistoryLayer" value="<?= h($resultCode) ?>"/>
<input type="hidden" id="existsProcessing_loadHistoryLayer" value="<?= h($existsProcessing) ?>"/>
<input type="hidden" id="openTimestamp_loadHistoryLayer" value="<?= h($openTimestamp) ?>"/>
