<?php
//インポート
use App\Common\Enum\Food\LStatusCode;
use App\View\AspitFoodView;

/**
 * 「入荷予定／発注実績一覧」の履歴レイヤのCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var string        $resultMessage
 * @var array         $previewLogList
 * @var array         $previewCriteriaList
 * @var bool          $existsProcessing
 * @var array         $openTimestamp
 * @var int           $previewKeepDays
 * @version  Rev 20.6.15  No.129 入荷予定／発注実績一覧画面の数量金額一覧表示（s-1059） 新規作成 by 吉村
 */
//TODO: 各プログラムでは画面設計に合わせて実装してください。不要な場合はファイルごと削除してください。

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
                帳票
            </div>
            <div class="criteria-tab-after"></div>
        </div>

        <div id="detailArea_loadHistoryLayer">

            <?php
            //★帳票履歴の領域・ココカラ
            ?>
            <div class="criteria-tab-content display-none" id="criteriaTabContent_preview">
                <div class="table-caption">直近<?= number_format($previewKeepDays); ?>日分を表示</div>
                <?php if ($previewLogList): ?>
                    <table id="previewTable_loadHistoryLayer" class="detail-table">
                        <thead>
                        <tr>
                            <td class="table-cell-file-name">プレビュー</td>
                            <td class="table-cell-create-time">実行日時</td>
                            <td class="table-cell-execute-user-id">実行ユーザID</td>
                            <td class="table-cell-process-status">処理ステータス</td>
                            <td class="table-cell-detail-information">詳細情報</td>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($previewLogList as $previewLog): ?>
                            <?php
                            $statusColorClass = $getStatusColorClass($previewLog["処理ｽﾃｰﾀｽ"]);
                            $statusName = LStatusCode::getDisplayName($previewLog['処理ｽﾃｰﾀｽ'], 5);
                            ?>
                            <tr>
                                <td class="table-cell-file-name">
                                    <?php if ($previewLog['処理ｽﾃｰﾀｽ'] === LStatusCode::SUCCESSFUL): ?>
                                        <div class="preview-download-button text-button preview-file"
                                             data-shori-id="<?= h($previewLog["処理ID"]) ?>">
                                            <?= $this->AspitFood->pdfIcon() ?>
                                            <?= h($this->isEdge() ? '帳票ＤＬ' : '帳票表示') ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td class="table-cell-create-time">
                                    <?= h(substr($previewLog['作成日時'], 0, 19)) ?>
                                </td>
                                <td class="table-cell-execute-user-id">
                                    <?= h($previewLog['実行ﾕｰｻﾞID']) ?>
                                </td>
                                <td class="table-cell-process-status <?= h($statusColorClass) ?>">
                                    <div id="shoriStatusPreview_<?= h($previewLog['処理ID']) ?>">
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
                                        <?php foreach ($previewCriteriaList[$previewLog['処理ID']] as $previewCriteria): ?>
                                            <tr>
                                                <td>
                                                    <span><?= h($previewCriteria['検索条件名']) ?></span>
                                                </td>
                                                <td>
                                                    <span><?= lfToBr(h($previewCriteria['検索条件値'])) ?></span>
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
                        <div class="notice-message">出力履歴はありません。</div>
                    </div>
                <?php endif; ?>
            </div>
            <?php
            //★帳票履歴の領域・ココマデ
            ?>
        </div>
    <?php endif; ?>
</div>
<input type="hidden" id="resultCode_loadHistoryLayer" value="<?= h($resultCode) ?>"/>
<input type="hidden" id="existsProcessing_loadHistoryLayer" value="<?= h($existsProcessing) ?>"/>
<input type="hidden" id="openTimestamp_loadHistoryLayer" value="<?= h($openTimestamp) ?>"/>
