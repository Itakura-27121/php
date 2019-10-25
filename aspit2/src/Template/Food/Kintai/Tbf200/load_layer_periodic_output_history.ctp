<?php
//インポート
use App\Controller\Food\Kintai\Tbf200Controller AS TBF200;
use App\View\AspitFoodView;

/**
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var mixed[]       $searchLog
 * @var mixed[]       $downloadPatternList
 * @version  18.11.1  No.17_088 勤怠大改修PJ_2次 新規作成 by 吉村み
 */
?>
<div id="layerContainer_loadLayerPeriodicOutputHistory">
    <div class="flexbox-space-between">
        <div class="title-main">定期出力実行履歴</div>
        <div>
            <div id="actionCloseLayer_loadLayerPeriodicOutputHistory" class="layer-closer-1 layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <?php /*▼▼▼ メッセージ表示ブロック ▼▼▼*/ ?>
    <div id="messageContainer_loadLayerPeriodicOutputHistory" class="display-none">
        <div class="flexbox-center">
            <span id="messageText_loadLayerPeriodicOutputHistory" class="notice-message"></span>
        </div>
    </div>
    <?php if ($searchLog): ?>
        <div id="periodMessage">パターン毎に直近10件まで表示</div>
        <div id="detailArea_loadLayerPeriodicOutputHistory">
            <label>表示対象ダウンロードパターン：</label>
            <?= $this->AspitFood->select('downloadPatternList', $downloadPatternList, ['val' => '0']); ?>
            <table id="detailTable_loadLayerPeriodicOutputHistory" class="detail-table">
                <thead>
                <tr>
                    <td>ダウンロードパターン</td>
                    <td>処理開始日時</td>
                    <td>処理終了日時</td>
                    <td>店舗名</td>
                    <td>実行結果</td>
                    <td>ダウンロード</td>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($searchLog as $key => $row): ?>
                    <tr class="fixed-term-output-log <?= h($row['パターンCD']) ?>">
                        <td>
                            <span><?= h($row['パターン名称']) ?></span>
                        </td>
                        <td>
                            <span><?= h($row['処理開始日時']) ?></span>
                        </td>
                        <td>
                            <span><?= h($row['処理終了日時']) ?></span>
                        </td>
                        <td>
                            <span><?= h($row['店舗名']) ?></span>
                        </td>
                        <td>
                            <?php if ($row['処理結果区分'] === TBF200::SHORI_RESULT_KUBUN_ERROR): ?>
                                <span class="shori-status-error"><?= h($row['処理結果区分名']) ?></span>
                            <?php else: ?>
                                <span><?= h($row['処理結果区分名']) ?></span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($row['処理結果区分'] === TBF200::SHORI_RESULT_KUBUN_SUCCESS): ?>
                            <div class="csv-download-button text-button">
                                <?= $this->AspitFood->csvIcon() ?>
                                <?= $this->AspitFood->hidden('', ['class' => 'shori-id', 'val' => h($row['処理ID'])]); ?>
                            </div>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
    <?= $this->AspitFood->hidden('resultCode_loadLayerPeriodicOutputHistory', ['val' => h($resultCode)]); ?>
</div>

<?= $this->AspitFood->formCreate(NULL, ['id' => 'downloadFileForm', 'type' => 'post', 'url' => $this->Url->build(['action' => 'downloadFile', '_base' => false, 'controller' => 'tbf200'])]); ?>
<?= $this->AspitFood->hidden('shoriId', ['val' => '']); ?>
<?= $this->AspitFood->hidden('layerName', ['val' => 'PeriodicOutputHistory']); ?>
<?= $this->AspitFood->formEnd(); ?>
