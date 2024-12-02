<?php
//インポート
use App\Common\Enum\Food\LStatusCode;
use App\View\AspitFoodView;

/**
 * 「訂正伝票・削除履歴画面」の履歴レイヤのCTPファイル。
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
 * @var int           $limitCount
 * @var int           $previewKeepDays
 * @version  Rev 24.11.22 V2A9-868 納品明細書の改正電子帳簿保存法対応（s-1257） 新規作成 by 山下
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
    <div id="progressMessage_loadHistoryLayer" class="display-none"></div>
    <?php if ($resultCode === CODE_SUCCESSFUL): ?>

        <div id="detailArea_loadHistoryLayer">
            <div id="criteriaContent_preview">
                <div class="table-caption">直近<?= number_format($previewKeepDays); ?>日分を表示</div>
                <?php
                //TODO:Dao製造後、消す
                $previewLogList = [
                    ["処理ｽﾃｰﾀｽ" => '100', "処理ID" => 1, 'ﾌｧｲﾙ名' => 'ﾌｧｲﾙ名', '作成日時' => '2024/11/28', '実行ﾕｰｻﾞID' => 1]
                ]
                ?>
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
                                        <?php
                                        //TODO:製造後コメントアウト外す　
                                        //foreach ($previewCriteriaList[$previewLog['処理ID']] as $previewCriteria): ?>
                                        <?php foreach ([['検索条件名' => '検索条件名', '検索条件値' => '検索条件値']] as $previewCriteria): ?>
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
                    <div id="countOverCaution">
                        <br>※補足：処理ステータスの内容について
                        <br>　　「出力件数オーバー」：出力件数が規定(10,000件)を超えています。
                        <br>　　「時間切れ」：アクセスが集中しているか、処理に時間がかかっている可能性があります。
                        <br>　いずれの場合も、条件を絞って再度実行してください。
                    </div>
                <?php else: ?>
                    <div>
                        <div class="notice-message">出力履歴はありません。</div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</div>
<input type="hidden" id="resultCode_loadHistoryLayer" value="<?= h($resultCode) ?>"/>
<input type="hidden" id="existsProcessing_loadHistoryLayer" value="<?= h($existsProcessing) ?>"/>
<input type="hidden" id="openTimestamp_loadHistoryLayer" value="<?= h($openTimestamp) ?>"/>
