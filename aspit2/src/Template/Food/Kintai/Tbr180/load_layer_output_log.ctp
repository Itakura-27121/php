<?php
//インポート
use App\Controller\Food\Kintai\Dao\Tbr020Dao;
use App\View\AspitFoodView;

/**
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var mixed[]       $outputLog
 * @var mixed[]       $outputLogCondition
 * @version  18.8.16  No.17_088 勤怠大改修PJ_2次 新規作成 by 岩武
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
    <div id="periodMessage" class="display-none">直近３日分を表示</div>
    <div id="downloadMessage" class="display-none">※出力データが大きい場合は処理に時間がかかる場合がございます。<br>　時間を置いていただき、後程画面右上の「出力履歴」からダウンロードしていただくことも可能です。
    </div>
    <div id="messageContainer_loadLayerOutputLog" class="display-none">
        <div class="flexbox-center">
            <span id="messageText_loadLayerOutputLog" class="notice-message"></span>
        </div>
    </div>
    <?php /*▼▼▼ フォーム要素本体ブロック ▼▼▼*/ ?>
    <?php if ($outputLog): ?>
        <?= $this->AspitFood->formCreate(NULL, ['id' => 'layerForm_loadLayerOutputLog', 'type' => 'post']); ?>
        <div id="detailArea_loadLayerOutputLog">
            <table id="detailTable_loadLayerOutputLog" class="detail-table">
                <thead>
                <tr>
                    <td>プレビュー</td>
                    <td>実行日時</td>
                    <td>実行ユーザＩＤ</td>
                    <td>処理ステータス</td>
                    <td>詳細情報</td>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($outputLog as $key1 => $row1): ?>
                    <tr>
                        <td>
                            <?php if ($row1['処理ｽﾃｰﾀｽ'] === Tbr020Dao::SHORI_SUCCESS): ?>
                                <?php if ($this->isEdge()): ?>
                                    <div class="preview-download-button text-button command-pdf">
                                        <?= $this->AspitFood->pdfIcon(['id' => 'execKubun_' . $key1, 'class' => 'execKubun']) ?>
                                        　帳票ＤＬ
                                        <?= $this->AspitFood->hidden('hidFileName', ['class' => 'fileName-pdf', 'val' => $row1['ﾌｧｲﾙ名称']]); ?>
                                        <?= $this->AspitFood->hidden('isEdge', ['val' => 'true']); ?>
                                    </div>
                                <?php else: ?>
                                    <div class="preview-download-button text-button command-pdf">
                                        <?= $this->AspitFood->pdfIcon(['id' => 'execKubun_' . $key1, 'class' => 'execKubun']) ?>
                                        　帳票表示
                                        <?= $this->AspitFood->hidden('hidFileName', ['class' => 'fileName-pdf', 'val' => $row1['ﾌｧｲﾙ名称']]); ?>
                                        <?= $this->AspitFood->hidden('isEdge', ['val' => 'false']); ?>
                                    </div>
                                <?php endif; ?>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span><?= h($row1['作成日時']) ?></span>
                        </td>
                        <td>
                            <span><?= h($row1['実行ﾕｰｻﾞID']) ?></span>
                        </td>
                        <td>
                            <span><?= h($row1['処理ｽﾃｰﾀｽ名称']) ?></span>
                        </td>
                        <td>
                            <span id="<?= $key1 ?>" class="link-text">検索設定参照</span>
                        </td>
                    </tr>
                    <tr id="searchCondition_<?= $key1 ?>" class="display-none">
                        <td colspan="5">
                            <table id="detailTable_loadLayerOutputLog_searchCondition" class="detail-table">
                                <?php foreach ($outputLogCondition as $key2 => $row2): ?>
                                    <?php if ($row1['処理ID'] === $row2['処理ID']): ?>
                                        <tr>
                                            <?php if ($key2 % 2): ?>
                                                <td class="output-log-line-even">
                                                    <span><?= h($row2['検索条件名']) ?></span>
                                                </td>
                                                <td class="output-log-line-even">
                                                    <span><?= h($row2['検索条件値']) ?></span>
                                                </td>
                                            <?php else: ?>
                                                <td class="output-log-line-odd">
                                                    <span><?= h($row2['検索条件名']) ?></span>
                                                </td>
                                                <td class="output-log-line-odd">
                                                    <span><?= h($row2['検索条件値']) ?></span>
                                                </td>
                                            <?php endif; ?>
                                        </tr>
                                    <?php endif; ?>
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
    <?= $this->Form->create(NULL, ['id' => 'downloadFileForm', 'type' => 'post', 'url' => $this->Url->build(['action' => 'downloadFile', '_base' => false])]); ?>
    <input type="hidden" name="fileName" id="fileName">
    <input type="hidden" name="isFileServer" id="isFileServer">
    <?= $this->Form->end(); ?>
    <input type="hidden" id="resultCode_loadLayerOutputLog" value="<?= h($resultCode) ?>"/>
</div>
