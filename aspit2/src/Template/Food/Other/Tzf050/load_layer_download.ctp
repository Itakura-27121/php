<?php
//インポート
use App\Common\Enum\Food\LStatusCode;
use App\View\AspitFoodView;

/**
 * 「ASPIT使用状況測定データダウンロード」のダウンロードレイヤのCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $settingList
 * @var array         $downloadLog
 * @version  Rev 24.10.8  V2A9-1052 ASPIT使用状況測定データのダウンロード機能 (s-1331) 新規作成 by 横尾
 * @version  Rev 25.4.8 V2A9-1052 ASPIT使用状況測定データのダウンロード機能 (s-1331) リリース後修正 by 高柳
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

<div id="layerContainer_loadLayerDownload" class="base-color-border">
    <div class="flexbox-space-between">
        <div class="title-main">ダウンロード</div>
        <div>
            <div id="actionCloseLayer_loadLayerDownload" class="layer-closer-1 layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <?php /*▼▼▼ メッセージ表示ブロック ▼▼▼*/ ?>
    <div id="messageContainer_loadLayerDownload" class="display-none">
        <div class="flexbox-center">
            <span id="messageText_loadLayerDownload" class="notice-message"></span>
        </div>
    </div>
    <?php if ($resultCode === CODE_SUCCESSFUL): ?>
        <?php /*▼▼▼ フォーム要素本体ブロック ▼▼▼*/ ?>
        <?= $this->AspitFood->formCreate(NULL, ['id' => 'layerForm_loadLayerDownload', 'type' => 'post']); ?>
        <div id="detailArea_loadLayerDownload">
            <table id="detailTable_loadLayerDownload" class="detail-table">
                <thead>
                <tr>
                    <td class="table-cell-file-name">DLファイル名</td>
                    <td class="table-cell-process-status">処理ステータス</td>
                </tr>
                </thead>
                <tbody>
                <?php
                $statusColorClass = $getStatusColorClass($downloadLog['処理ｽﾃｰﾀｽ']);
                $statusName = LStatusCode::getDisplayName($downloadLog['処理ｽﾃｰﾀｽ']);
                ?>
                <tr>
                    <td class="table-cell-file-name">
                        <?php if ($downloadLog['処理ｽﾃｰﾀｽ'] === LStatusCode::SUCCESSFUL): ?>
                            <span class="link-text download-file" data-source-type="download"
                                  data-shori-id="<?= h($downloadLog["処理ID"]) ?>"><?= h($downloadLog['ﾌｧｲﾙ名']) ?></span>
                        <?php endif; ?>
                    </td>
                    <td class="table-cell-process-status <?= h($statusColorClass) ?>">
                        <?= h($statusName) ?>
                    </td>
                </tr>
                </tbody>
            </table>
        </div>
        <?= $this->AspitFood->formEnd(); ?>
    <?php endif; ?>
</div>
<input type="hidden" id="resultCode_loadLayerDownload" value="<?= h($resultCode) ?>"/>
