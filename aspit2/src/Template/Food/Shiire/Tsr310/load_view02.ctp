<?php
//インポート
use App\Common\Enum\Food\LStatusCode;
use App\View\AspitFoodView;

/**
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var mixed[][]     $historyOfPreviewDataList
 * @var mixed[][]     $searchConditionDataList
 * @var mixed[][]     $searchFormData
 * @var boolean       $processFlag
 * @var int           $resultCode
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
<div id="view02LayerContainer">
    <div class="flexbox-space-between">
        <div class="title-main">出力履歴</div>
        <div>
            <div id="actionCloseLayer" class="layer-closer-1 toggle-criteria-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <div id="view02SubText">直近３日分を表示</div>
    <?php /*▼▼▼ メッセージ表示ブロック ▼▼▼*/ ?>
    <div id="view02MessageContainer" class="display-none">
        <div class="flexbox-center">
            <span id="view02MessageText" class="notice-message"></span>
        </div>
    </div>
    <?php /*▼▼▼ フォーム要素本体ブロック ▼▼▼*/ ?>
    <div id="view02Meisai">
        <table id="detailTable" class="detail-table">
            <thead>
            <tr>
                <td>プレビュー</td>
                <td>実行日時</td>
                <td>実行ユーザID</td>
                <td>処理ｽﾃｰﾀｽ</td>
                <td>詳細情報</td>
            </tr>
            </thead>
            <tbody>
            <?php if ($processFlag): ?>
                <input type="hidden" id="idShoriStatusFirstRow" value="Process">
            <?php else: ?>
                <input type="hidden" id="idShoriStatusFirstRow" value="Complete">
            <?php endif; ?>
            <?php foreach ($historyOfPreviewDataList as $key => $row): ?>
                <tr>
                    <td>
                        <?php if ($row['処理ｽﾃｰﾀｽ'] === '100'): ?>
                            <div id="idPreviewDownloadButton_<?= h($key) ?>" class="previewDownloadButton">
                                <?php if ($this->isEdge()): ?>
                                    <div class="preview-download-button text-button command-pdf">
                                        <?= $this->AspitFood->pdfIcon(['class' => 'imgDownload_pdf']) ?>
                                        　帳票ＤＬ
                                    </div>
                                    <input type="hidden" id="isEdge" value="true">
                                <?php else: ?>
                                    <div class="preview-download-button text-button command-pdf">
                                        <?= $this->AspitFood->pdfIcon(['class' => 'imgDownload_pdf']) ?>
                                        　帳票表示
                                    </div>
                                    <input type="hidden" id="isEdge" value="false">
                                <?php endif; ?>
                                <input type="hidden" id="idDownloadFileName_<?= h($key) ?>"
                                       value="<?= $row['ﾌｧｲﾙ名'] ?>">
                            </div>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?= h($row['作成日時']) ?>
                    </td>
                    <td>
                        <?= h($row['実行ﾕｰｻﾞID']) ?>
                    </td>
                    <td class="<?= $getStatusColorClass($row["処理ｽﾃｰﾀｽ"]) ?>">
                        <?= h(LStatusCode::getDisplayName($row['処理ｽﾃｰﾀｽ'], 2)) ?>
                    </td>
                    <td>
                        <div class="moreInformation underline" id="idMoreInformation_<?= h($key) ?>">
                            検索設定参照
                        </div>
                    </td>
                </tr>
                <tr>
                    <td colspan="5" id="searchConditionInformation_<?= h($key) ?>" class="display-none">
                        <table class="searchConditionTable">
                            <tr>
                                <td><?= h($searchConditionDataList[$key]['企業/仕入先名項目名称']) ?></td>
                                <td><?= h($searchConditionDataList[$key]['企業/仕入先名']) ?></td>
                            </tr>
                            <tr>
                                <td>対象期間</td>
                                <td><?= h($searchConditionDataList[$key]['対象期間']) ?></td>
                            </tr>
                            <tr>
                                <td>出力単位</td>
                                <td><?= h($searchConditionDataList[$key]['出力単位']) ?></td>
                            </tr>
                            <tr>
                                <td rowspan="<?= h($searchFormData['existBumonFlag'] === '1' ? 4 : 3) ?>">出力項目</td>
                                <td><?= h($searchConditionDataList[$key]['店舗選択']) ?></td>
                            </tr>
                            <?php if ($searchFormData['existBumonFlag'] === '1'): ?>
                                <tr>
                                    <td><?= h($searchConditionDataList[$key]['部門選択']) ?></td>
                                </tr>
                            <?php endif; ?>
                            <tr>
                                <td><?= h($searchConditionDataList[$key]['大分類選択']) ?></td>
                            </tr>
                            <tr>
                                <td><?= h($searchConditionDataList[$key]['食材選択']) ?></td>
                            </tr>
                            <tr>
                                <td>消費税</td>
                                <td><?= h($searchConditionDataList[$key]['消費税']) ?></td>
                            </tr>
                        </table>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <input type="hidden" id="resultCode" name="resultCode" value="<?= h($resultCode) ?>">
</div>

