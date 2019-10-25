<?php
//インポート
use App\View\AspitFoodView;

/**
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $resultLogList
 * @var array         $resultSearchList
 * @var int           $shoriId
 * @var string        $createDateTime
 * @var int           $openTimestamp
 *
 * @version Rev 18.8.22  No.17_088 勤怠大改修PJ_2次（s-682） 新規作成 by 吉村み
 *          Rev 18.11.1  No.17_088 勤怠大改修PJ_2次（s-682） by 川村
 */

?>
<div id="outputLogLayerContainer">
    <div class="flexbox-space-between">
        <div class="title-main">出力履歴</div>
        <div>
            <div id="actionCloseLayer" class="layer-closer-1 layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <?php /*▼▼▼ メッセージ表示ブロック ▼▼▼*/ ?>
    <div id="outputLogMessageContainer" class="display-none">
        <div class="flexbox-center">
            <span id="outputLogMessageText" class="notice-message"></span>
        </div>
    </div>
    <?php if ($resultCode === CODE_SUCCESSFUL): ?>
        <div id="keepDaysDescription" class="flexbox-flex-end">直近３日分を表示</div>
        <div id="processing_message" class="display-none">
            ※出力データが大きい場合は処理に時間がかかる場合がございます。<br>
            時間を置いていただき、後程画面右上の「出力履歴」からダウンロードしていただくことも可能です。
        </div>
        <?php /*▼▼▼ フォーム要素本体ブロック ▼▼▼*/ ?>
        <?= $this->AspitFood->formCreate(NULL, ['id' => 'insertForm', 'type' => 'post']); ?>
        <div id="outputLogMeisai">
            <table id="outputLogMeisai_loadLayerOutputLog" class="detail-table">
                <thead>
                <tr>
                    <td class="td-preview-pdf">プレビュー</td>
                    <td class="td-create-time">実行日時</td>
                    <td class="td-execute-user-id">実行ﾕｰｻﾞID</td>
                    <td class="td-process-status">処理ｽﾃｰﾀｽ</td>
                    <td class="td-detail-information">詳細情報</td>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($resultLogList as $key => $resultLog): ?>
                    <tr>
                        <td class="td-preview-pdf">
                            <?php if ($resultLog['処理ｽﾃｰﾀｽ'] === '100'): ?>
                                <div class="text-button center-text preview-download-button">
                                    <?= $this->AspitFood->pdfIcon(['id' => 'execKubun_' . $key, 'class' => 'execKubun']) ?>
                                    　帳票表示
                                </div>
                                <?= $this->AspitFood->hidden('fileName_' . h($resultLog['ﾌｧｲﾙ名称']), ['val' => h($resultLog['ﾌｧｲﾙ名称'])]); ?>
                            <?php endif ?>
                        </td>
                        <td class="td-create-time">
                            <?= h(substr($resultLog['作成日時'], 0, 19)) ?>
                        </td>
                        <td class="td-execute-user-id">
                            <?= h($resultLog['実行ﾕｰｻﾞID']) ?>
                        </td>
                        <td class="td-process-status ">
                            <span class="<?= h($resultLog['処理ｽﾃｰﾀｽ名称色クラス']) ?>"><?= h($resultLog['処理ｽﾃｰﾀｽ名称']) ?></span>
                            <?= $this->AspitFood->hidden('shoriStatus_' . h($resultLog['処理ID']), ['val' => h($resultLog['処理ｽﾃｰﾀｽ'])]); ?>
                        </td>
                        <td class="td-detail-information">
                            <div class="moreInformation link-text">
                                検索設定参照
                            </div>
                        </td>
                    </tr>
                    <tr class="display-none">
                        <td colspan="5">
                            <?php
                            $downloadCriteriaList = $resultSearchList[$resultLog['処理ID']]
                            ?>
                            <table id="searchTable_loadLayerDownloadHistory" class="detail-table">
                                <?php foreach ($downloadCriteriaList as $downloadCriteria): ?>
                                    <tr>
                                        <td class="td-search-criteria-name"><?= h($downloadCriteria['検索条件名']) ?></td>
                                        <td class="td-search-criteria-value"><?= h($downloadCriteria['検索条件値']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </table>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?= $this->AspitFood->formEnd(); ?>
    <?php endif; ?>
</div>
<?= $this->AspitFood->hidden('resultCode_loadLayerDownloadLog', ['val' => h($resultCode)]); ?>
<?= $this->AspitFood->hidden('createDateTime_loadLayerDownloadLog', ['val' => h($createDateTime)]); ?>
<?= $this->AspitFood->hidden('shoriId_loadLayerDownloadLog', ['val' => h($shoriId)]); ?>
<?= $this->AspitFood->hidden('openTimestamp_loadLayerOutputLog', ['val' => h($openTimestamp)]); ?>
