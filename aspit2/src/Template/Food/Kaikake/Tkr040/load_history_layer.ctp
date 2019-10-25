<?php
//インポート
use App\Common\Enum\Food\LStatusCode;
use App\View\AspitFoodView;

/**
 * 「買掛元帳」の出力履歴レイヤーのCTPファイル。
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
 * @var int           $keepDays
 * @var bool          $taxCalcGetsudoChangedShiiresakiExistFlg
 * @version Rev 19.4.16  No.18_015 軽減税率対応(s-57) 新規作成 by 白水
 * @version Rev 19.6.26  No.18_015 軽減税率対応(s-57) by 松尾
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
            <div id="actionCloseLayer_loadHistoryLayer"
                 class="layer-closer-1 layer-close-button toggle-criteria-button text-button">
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
    <?php if ($resultCode === CODE_SUCCESSFUL): ?>
        <div id="detailArea_loadHistoryLayer">
            <div class="table-caption">直近<?= number_format($keepDays); ?>日分を表示</div>
            <?php if ($previewLogList): ?>
                <div id="meisaiMassage" class="display-none">
                    ※出力データが多い場合、処理に時間がかかる場合がございます。<br>
                    　時間を置いていただき、後程画面右上の「出力履歴」からダウンロードしていただくことも可能です。
                </div>
                <table id="downloadTable_loadHistoryLayer" class="detail-table">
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
                                    <div class="preview-download-button text-button command-pdf">
                                        <?php if ($this->isEdge()): ?>
                                            <?= $this->AspitFood->pdfIcon(['class' => 'imgDownload_pdf']) ?>
                                            　帳票ＤＬ
                                            <input type="hidden" id="isEdge" value="true">
                                        <?php else: ?>
                                            <?= $this->AspitFood->pdfIcon(['class' => 'imgDownload_pdf']) ?>
                                            　帳票表示
                                            <input type="hidden" id="isEdge" value="false">
                                        <?php endif; ?>
                                    </div>
                                    <input type="hidden" class="shoriId" value="<?= h($previewLog["処理ID"]) ?>"/>
                                <?php endif; ?>
                            </td>
                            <td class="table-cell-create-time">
                                <?= h(substr($previewLog['作成日時'], 0, 19)) ?>
                            </td>
                            <td class="table-cell-execute-user-id">
                                <?= h($previewLog['実行ﾕｰｻﾞID']) ?>
                            </td>
                            <td class="table-cell-process-status <?= h($statusColorClass) ?>">
                                <div id="shoriStatusDownload_<?= h($previewLog['処理ID']) ?>">
                                    <?= h($statusName) ?>
                                </div>
                            </td>
                            <td class="table-cell-detail-information">
                                <span class="show-detail link-text">検索設定参照</span>
                            </td>
                        </tr>
                        <tr class="detail-row display-none">
                            <td colspan="5">
                                <table id="searchConditionTable" class="detail-table search-condition-table">
                                    <?php
                                    ?>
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
                <?php if ($taxCalcGetsudoChangedShiiresakiExistFlg): ?>
                    <div id="MsgMeisaiKingakuNonDisplay">
                        ※軽減税率開始後かつ消費税計算方法切替前で企業仕入先マスタの消費税計算方法区分と<br/>
                        　異なる消費税区分の商品の場合、明細の金額は非表示となります。
                    </div>
                <?php endif; ?>
            <?php else: ?>
                <div>
                    <div class="notice-message">出力履歴はありません。</div>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>
<input type="hidden" id="resultCode_loadHistoryLayer" value="<?= h($resultCode) ?>"/>
<input type="hidden" id="existsProcessing_loadHistoryLayer" value="<?= h($existsProcessing) ?>"/>
<input type="hidden" id="openTimestamp_loadHistoryLayer" value="<?= h($openTimestamp) ?>"/>
