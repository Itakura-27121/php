<?php
//インポート
use App\Controller\Food\Kintai\Dao\Tbr040Dao;
use App\View\AspitFoodView;

/**
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $searchLog
 * @var array         $searchCondition
 * @var bool          $showMessage
 */
?>

<div id="layerContainer_loadLayerOutputLog">
    <div class="flexbox-space-between">
        <div class="title-main">出力履歴</div>
        <div>
            <div id="actionCloseLayer_loadLayerOutputLog" class="layer-closer-1 layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <?php /*▼▼▼ メッセージ表示ブロック ▼▼▼*/ ?>
    <div id="periodMessage"><br>直近３日分を表示</div>
    <?php if ($showMessage): ?>
        <div id="messageContainer_loadLayerOutputLogProcess">
            <div class="flexbox-left">
                <span id="messageText_loadLayerOutputLogProcess">※出力データが大きい場合は処理に時間がかかる場合がございます。<br>　時間を置いていただき、後程画面右上の「出力履歴」からダウンロードしていただくことも可能です。</span>
            </div>
        </div>
    <?php endif; ?>
    <div id="messageContainer_loadLayerOutputLog" class="display-none">
        <div class="flexbox-center">
            <span id="messageText_loadLayerOutputLog" class="notice-message"></span>
        </div>
    </div>
    <?php /*▼▼▼ フォーム要素本体ブロック ▼▼▼*/ ?>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'layerForm_loadLayerOutputLog', 'type' => 'post']); ?>
    <div id="detailArea_loadLayerOutputLog">
        <table id="detailTable_loadLayerOutputLog" class="detail-table output-log-table">
            <thead>
            <tr>
                <td>ﾌﾟﾚﾋﾞｭｰ/ﾀﾞｳﾝﾛｰﾄﾞ</td>
                <td>実行日時</td>
                <td>実行ユーザＩＤ</td>
                <td>処理ステータス</td>
                <td>詳細情報</td>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($searchLog as $key1 => $row1): ?>
                <tr>
                    <td>
                        <?php if ($row1['処理ｽﾃｰﾀｽ'] === Tbr040Dao::SHORI_STATUS_SUCCESS): ?>
                            <?php if ($row1['実行区分'] === Tbr040Dao::EXECUTE_KUBUN_PREVIEW || $row1['実行区分'] === Tbr040Dao::EXECUTE_KUBUN_DATA_OUTPUT): ?>
                                <?php if ($this->isEdge()): ?>
                                    <div class="preview-download-button text-button command-pdf">
                                        <?= $this->AspitFood->pdfIcon(['id' => 'execKubun_' . $key1, 'class' => 'execKubun']) ?>
                                        帳票ＤＬ
                                        <?= $this->AspitFood->hidden('', ['class' => 'fileName-pdf', 'val' => h($row1['ﾌｧｲﾙ名称'])]); ?>
                                        <?= $this->AspitFood->hidden('isEdge', ['val' => 'true']); ?>
                                    </div>
                                <?php else: ?>
                                    <div class="preview-download-button text-button command-pdf">
                                        <?= $this->AspitFood->pdfIcon(['id' => 'execKubun_' . $key1, 'class' => 'execKubun']) ?>
                                        帳票表示
                                        <?= $this->AspitFood->hidden('', ['class' => 'fileName-pdf', 'val' => h($row1['ﾌｧｲﾙ名称'])]); ?>
                                        <?= $this->AspitFood->hidden('isEdge', ['val' => 'false']); ?>
                                    </div>
                                <?php endif; ?>
                            <?php elseif ($row1['実行区分'] === Tbr040Dao::EXECUTE_KUBUN_DOWNLOAD): ?>
                                <div class="preview-download-button text-button command-csv">
                                    <?= $this->AspitFood->csvIcon(['id' => 'execKubun_' . $key1, 'class' => 'execKubun']) ?>
                                    CSVＤＬ
                                    <?= $this->AspitFood->hidden('', ['class' => 'fileName-csv', 'val' => h($row1['ﾌｧｲﾙ名称'])]); ?>
                                </div>
                            <?php else: ?>
                                <span></span>
                            <?php endif; ?>
                        <?php else: ?>
                            <span></span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <span><?= h($row1['作成日時']) ?></span>
                    </td>
                    <td>
                        <span><?= h($row1['実行ﾕｰｻﾞID']) ?></span>
                    </td>
                    <td class="<?= ($row1['処理ｽﾃｰﾀｽ'] === Tbr040Dao::SHORI_STATUS_ERROR) ? 'error' : '' ?>">
                        <span><?= h($row1['処理ｽﾃｰﾀｽ名称']) ?></span>
                    </td>
                    <td>
                        <span id="<?= $key1 ?>" class="link-text">検索設定参照</span>
                    </td>
                </tr>
                <tr id="searchCondition_<?= $key1 ?>" class="display-none">
                <td colspan="5">
                    <table class="detail-table search-condition-table">
                        <tbody>
                        <?php foreach ($searchCondition as $key2 => $row2): ?>
                            <?php if ($row1['処理ID'] === $row2['処理ID']): ?>
                                <tr>
                                    <td class="<?= ($key2 % 2) ? 'output-log-line-even' : 'output-log-line-odd' ?>">
                                        <span><?= h($row2['検索条件名']) ?></span>
                                    </td>
                                    <td class="<?= ($key2 % 2) ? 'output-log-line-even' : 'output-log-line-odd' ?>">
                                        <span><?= h($row2['検索条件値']) ?></span>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?= $this->AspitFood->formEnd(); ?>
</div>
<?= $this->AspitFood->formCreate(NULL, ['id' => 'downloadFileForm', 'type' => 'post', 'url' => $this->Url->build(['action' => 'downloadFile', '_base' => false])]); ?>
<?= $this->AspitFood->hidden('fileName', ['val' => '']); ?>
<?= $this->AspitFood->hidden('isFileServer', ['val' => '']); ?>
<?= $this->AspitFood->formEnd(); ?>
<?= $this->AspitFood->hidden('resultCode_loadLayerOutputLog', ['val' => h($resultCode)]); ?>
