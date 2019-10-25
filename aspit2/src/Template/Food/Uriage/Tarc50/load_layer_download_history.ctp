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
 * @var bool          $existsProcessing
 * @var int           $openTimestamp
 */

?>

<div id="layerContainer_loadLayerDownloadHistory" class="base-color-border">
    <div class="flexbox-space-between">
        <div class="title-main">ダウンロード履歴</div>
        <div>
            <div id="actionCloseLayer_loadLayerDownloadHistory"
                 class="layer-closer-1 toggle-criteria-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <div id="keepDaysDescription" class="flexbox-flex-end">直近３日分を表示</div>
    <div id="processing_message" class="display-none">
        この画面を閉じてもダウンロード処理は継続されます。<br>
        条件よってはダウンロードに時間がかかりますので、「閉じる」を押してしばらくしてから「ダウンロード履歴」画面から状況をご確認ください。
    </div>
    <?php /*▼▼▼ メッセージ表示ブロック ▼▼▼*/ ?>
    <div id="messageContainer_loadLayerDownloadHistory" class="display-none">
        <div class="flexbox-center">
            <span id="messageText_loadLayerDownloadHistory" class="notice-message"></span>
        </div>
    </div>
    <?php if ($resultCode === CODE_SUCCESSFUL): ?>
        <?php /*▼▼▼ フォーム要素本体ブロック ▼▼▼*/ ?>
        <?= $this->AspitFood->formCreate(NULL, ['id' => 'layerForm_loadLayerDownloadHistory', 'type' => 'post']); ?>
        <div id="detailArea_loadLayerDownloadHistory">
            <table id="detailTable_loadLayerDownloadHistory" class="detail-table">
                <thead>
                <tr>
                    <td class="td-file-Name">DLﾌｧｲﾙ名</td>
                    <td class="td-create-time">実行日時</td>
                    <td class="td-execute-user-id">実行ﾕｰｻﾞID</td>
                    <td class="td-process-status">処理ｽﾃｰﾀｽ</td>
                    <td class="td-detail-information">詳細情報</td>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($resultLogList as $key => $resultLog): ?>
                    <tr>
                        <td class="td-file-Name">
                            <?php if ($resultLog['処理ｽﾃｰﾀｽ'] === '100'): ?>
                                <div class="downloadFileName link-text">
                                    <?= h($resultLog['ﾌｧｲﾙ名']) ?>
                                </div>
                                <input type="hidden" value="<?= h($resultLog['処理ID']) ?>"/>
                            <?php endif ?>
                        </td>
                        <td class="td-create-time">
                            <?= h(substr($resultLog['作成日時'], 0, 19)) ?>
                        </td>
                        <td class="td-execute-user-id">
                            <?= h($resultLog['実行ﾕｰｻﾞID']) ?>
                        </td>
                        <td class="td-process-status">
                            <?php if ($resultLog['処理ｽﾃｰﾀｽ'] < 5): ?>
                                <div id="shoriStatus_<?= h($resultLog['処理ID']) ?>" class="processing-text">
                                    処理中（<?= h($resultLog['処理ｽﾃｰﾀｽ']) ?>/5）
                                </div>
                            <?php elseif ($resultLog['処理ｽﾃｰﾀｽ'] === '100'): ?>
                                正常終了
                            <?php elseif ($resultLog['処理ｽﾃｰﾀｽ'] === '996'): ?>
                                <div class="fault-end-text">
                                    時間切れ
                                </div>
                            <?php elseif ($resultLog['処理ｽﾃｰﾀｽ'] === '998'): ?>
                                <div class="fault-end-text">
                                    抽出データ無し
                                </div>
                            <?php elseif ($resultLog['処理ｽﾃｰﾀｽ'] === '999'): ?>
                                <div class="fault-end-text">
                                    異常終了
                                </div>
                            <?php endif ?>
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
                            <table id="searchTable_loadLayerDownloadHistory" class="searchConditionTable">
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
            <div id="detailArea_supplement">
                ※補足：処理ステータスについて
                <div id="detailArea_supplement_timeOut">
                「時間切れ」：アクセスが集中しているか、処理に時間がかかっている可能性があります。<br>
                条件を絞って再度実行してください。
                </div>
                「異常終了」：アスピットまでご連絡ください。
            </div>
        </div>
        <?= $this->AspitFood->formEnd(); ?>
    <?php endif; ?>
</div>
<input type="hidden" id="resultCode_loadLayerDownloadHistory" value="<?= h($resultCode) ?>"/>
<input type="hidden" id="existsProcessing_loadLayerDownloadHistory" value="<?= h($existsProcessing) ?>"/>
<input type="hidden" id="openTimestamp_loadLayerDownloadHistory" value="<?= h($openTimestamp) ?>"/>