<?php
//インポート
use App\Common\Enum\Food\LStatusCode;
use App\View\AspitFoodView;

/**
 * 「有休情報アップロードテンプレート/アップロード」の履歴レイヤのCTPファイル。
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
 * @var string        $uploadFileName
 * @version  Rev 24.6.10  V2A9-955 人事労務管理システムとの従業員マスタ連携（s-1254） by 伊藤
 */
//TODO: 各プログラムでは画面設計に合わせて実装してください。不要な場合はファイルごと削除してください。
//TODO: 一般的な画面では、ダウンロード・アップロード・帳票の履歴が全て必要になることはありません。必要なもの以外は削除してください。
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

/**
 * 渡された処理ステータスから処理ステータスの名称を返す
 *
 * @param string|null $shoriStatus 処理ステータス
 * @return string 処理ステータスの名称
 */
$getStatusName = function (?string $shoriStatus) {
    switch ($shoriStatus) {
        case LStatusCode::BEGIN:
            return '処理開始';
        case LStatusCode::SUCCESSFUL:
            return '正常終了';
        case 101:
            return 'エラーデータ有';
        case 102:
            return 'ファイルフォーマットエラー';
        case LStatusCode::NG:
            return '異常終了';
        default:
            return '処理中';
    }
};
?>

<div id="layerContainer_loadHistoryLayer">
    <div class="flexbox-space-between">
        <div class="title-main">有休情報アップロードテンプレート/アップロード履歴</div>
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
        <div id="tabArea_loadHistoryLayer" class="criteria-tab-area flexbox-flex-start">
            <div id="criteriaTab_template" class="criteria-tab-item criteria-tab-item-on" data-tab-type="template">
                テンプレート
            </div>
            <div id="criteriaTab_upload" class="criteria-tab-item criteria-tab-item-off" data-tab-type="upload">
                アップロード
            </div>
            <div class="criteria-tab-after"></div>
        </div>

        <div id="detailArea_loadHistoryLayer">
            <?php
            //★テンプレートの領域・ココカラ
            ?>
            <div class="criteria-tab-content" id="criteriaTabContent_template">
                <table id="templateTable_loadHistoryLayer" class="detail-table">
                    <thead>
                    <tr>
                        <td class="table-cell-template-file-name">DLファイル名</td>
                    </tr>
                    </thead>

                    <tbody>
                    <tr>
                        <td class="table-cell-template-file-name">
                            <span class="link-text download-file"> yukyu.csv </span>
                            <input type="hidden" class="sourceType" value="template"/>
                        </td>
                    </tr>
                    </tbody>
                </table>
            </div>
            <?php
            //★テンプレートの領域・ココマデ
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
                            $statusColorClass = $getStatusColorClass($uploadLog["処理ステータス"]);
                            $statusName = $getStatusName($uploadLog["処理ステータス"]);
                            ?>
                            <tr>
                                <td class="table-cell-file-name">
                                    <?php if ($uploadLog['処理ステータス'] >= LStatusCode::SUCCESSFUL): ?>
                                        <?php if ($uploadLog['バックアップファイルパス']): ?>
                                            <span class="link-text download-file"><?= h($uploadFileName) ?></span>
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
                                    <?php if ($uploadLog['処理ステータス'] >= LStatusCode::SUCCESSFUL): ?>
                                        <?= number_format($uploadLog['対象件数']) ?>
                                    <?php endif; ?>
                                </td>
                                <td class="table-cell-processed-count">
                                    <?php if ($uploadLog['処理ステータス'] >= LStatusCode::SUCCESSFUL): ?>
                                        <?= number_format($uploadLog['処理件数']) ?>
                                    <?php endif; ?>
                                </td>
                                <td class="table-cell-error-count">
                                    <?php if ($uploadLog['処理ステータス'] >= LStatusCode::SUCCESSFUL): ?>
                                        <?= number_format($uploadLog['エラー件数']) ?>
                                    <?php endif; ?>
                                </td>
                                <td class="table-cell-error-detail">
                                    <?php if ($uploadLog['処理ステータス'] > LStatusCode::SUCCESSFUL): ?>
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
                        <div class="notice-message">
                            アップロード履歴はありません。
                        </div>
                    </div>
                <?php endif; ?>
            </div>
            <?php
            //★アップロード履歴の領域・ココマデ
            ?>

        </div>
    <?php endif; ?>
</div>
<input type="hidden" id="resultCode_loadHistoryLayer" value="<?= h($resultCode) ?>"/>
<input type="hidden" id="existsProcessing_loadHistoryLayer" value="<?= h($existsProcessing) ?>"/>
<input type="hidden" id="openTimestamp_loadHistoryLayer" value="<?= h($openTimestamp) ?>"/>
