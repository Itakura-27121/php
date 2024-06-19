<?php
//インポート
use App\View\AspitFoodView;

/**
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var mixed[]       $searchLog
 * @var mixed[]       $searchCondition
 * @version  18.11.1  No.17_088 勤怠大改修PJ_2次 新規作成 by 吉村み
 * @version  Rev 24.4.24  V2A9-1023 有休管理新機能の追加（2次）（s-1106） by 鷺山
 */
?>

<div id="layerContainer_loadLayerDownloadHistory">
    <div class="flexbox-space-between">
        <div class="title-main">ダウンロード実行履歴</div>
        <div>
            <div id="actionCloseLayer_loadLayerDownloadHistory" class="layer-closer-1 layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <?php /*▼▼▼ メッセージ表示ブロック ▼▼▼*/ ?>
    <div id="messageContainer_loadLayerDownloadHistory" class="display-none">
        <div class="flexbox-center">
            <span id="messageText_loadLayerDownloadHistory" class="notice-message"></span>
        </div>
    </div>
    <div id="periodMessage" class="display-none">
        直近３日分を表示
    </div>
    <div id="downloadMessage" class="display-none">
        この画面を閉じてもダウンロード処理は継続されます。<br/>条件によってはダウンロードに時間がかかりますので、「閉じる」を押してしばらくしてから「ダウンロード実行履歴」画面から状況をご確認ください。
    </div>
    <div id="detailArea_loadLayerDownloadHistory">
        <table id="detailTable_loadLayerDownloadHistory" class="detail-table download-log-table">
            <thead>
            <tr>
                <td>DLﾌｧｲﾙ名</td>
                <td>実行日時</td>
                <td>実行ﾕｰｻﾞID</td>
                <td>処理ｽﾃｰﾀｽ</td>
                <td>詳細情報</td>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($searchLog as $key1 => $row1): ?>
                <tr>
                    <td>
                        <?php if ($row1['処理ｽﾃｰﾀｽ'] === '100'): ?>
                            <span class="link-text downloadFileName"><?= h($row1['ﾌｧｲﾙ名']) ?>
                                <?= $this->AspitFood->hidden('', ['class' => 'shoriIdForDownload', 'val' => $row1['処理ID']]); ?>
                            </span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <span><?= h(substr($row1['作成日時'], 0, 19)) ?></span>
                    </td>
                    <td>
                        <span><?= h($row1['実行ﾕｰｻﾞID']) ?></span>
                    </td>
                    <td>
                        <?php if ($row1['処理ｽﾃｰﾀｽ'] < '100'): ?>
                            <span class="shori-status-processing">
                                処理中
                            </span>
                        <?php elseif ($row1['処理ｽﾃｰﾀｽ'] === '100'): ?>
                            <span>
                                正常終了
                            </span>
                        <?php elseif ($row1['処理ｽﾃｰﾀｽ'] === '996'): ?>
                            <span class="shori-status-error">
                                時間切れ
                            </span>
                        <?php elseif ($row1['処理ｽﾃｰﾀｽ'] === '997'): ?>
                            <span class="shori-status-error">
                                件数超過
                            </span>
                        <?php elseif ($row1['処理ｽﾃｰﾀｽ'] === '998'): ?>
                            <span class="shori-status-error">
                                対象データなし
                            </span>
                        <?php else: ?>
                            <span class="shori-status-error">
                                異常終了
                            </span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <span id="<?= $key1 ?>" class="link-text searchConditionReference">検索設定参照</span>
                    </td>
                </tr>
                <tr id="searchCondition_<?= $key1 ?>" class="display-none">
                    <td colspan="5">
                        <table id="outputLogTable_searchCondition_TBF200" class="detail-table search-condition-table">
                            <tbody>
                            <?php foreach ($searchCondition[$row1['処理ID']] as $key2 => $row2): ?>
                                <tr>
                                    <td class="<?= ($key2 % 2) ? 'output-log-line-even' : 'output-log-line-odd' ?>">
                                        <span><?= h($row2['検索条件名']) ?></span>
                                    </td>
                                    <td class="<?= ($key2 % 2) ? 'output-log-line-even' : 'output-log-line-odd' ?>">
                                        <span><?= h($row2['検索条件値']) ?></span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?= $this->AspitFood->hidden('resultCode_loadLayerDownloadHistory', ['val' => h($resultCode)]); ?>
</div>
