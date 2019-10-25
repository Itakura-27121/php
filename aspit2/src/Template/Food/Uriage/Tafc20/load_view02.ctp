<?php
//インポート
use App\View\AspitFoodView;
use App\Common\Utility\DateTimeUtility;
use \App\Controller\Food\Uriage\Tafc20Controller;

/**
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var array         $historyLogDetail
 * @var string        $resultMessage
 * @var int           $displayCountRecently
 */

/**
 * 各数値項目のフォーマットを行う。
 *
 * @param mixed $val フォーマットしたい値
 * @return string フォーマット結果
 */
$formatFunc = function ($val): string {
    return is_null($val) || $val === '' ? '' : h(number_format($val, 0));
};
/**
 * 渡された処理ステータスから処理ステータス名を返す
 *
 * @param string $shoriStatus 処理ステータス
 * @return string 処理ステータス名
 */
$shoriStatusNameFunc = function ($shoriStatus): string {
    switch (true) {
        case $shoriStatus === "0":
            return "処理開始";
        case $shoriStatus < "100":
            return "処理中";
        case $shoriStatus === "100":
            return "正常終了";
        case $shoriStatus === "101":
            return "エラーデータ有";
        case $shoriStatus === "102":
            return "ファイルフォーマットエラー";
        default:
            return "異常終了";
    }
};
/**
 * 渡された処理ステータスから処理ステータスの色クラス名を返す
 *
 * @param string $shoriStatus     処理ステータス
 * @param string $executeDateTime 処理ステータス
 * @return string 処理ステータスの色クラス名
 */
$shoriStatusColorClassFunc = function ($shoriStatus, $executeDateTime): string {
    switch (true) {
        case $shoriStatus < "100":
            if ($executeDateTime > date_create_immutable("now -" . Tafc20Controller::CON_PROCESSING_DATA_FILTER_MINUTES . " minutes")->format(DateTimeUtility::DATE_TIME)) {
                return "status-processing";
            } else {
                return "status-processing-error";
            }
        case $shoriStatus === "100":
            return "";
        default:
            return "status-error";
    }
};
?>
<div id="view02LayerContainer">
    <div class="flexbox-space-between">
        <div class="title-main">アップロード履歴</div>
        <div>
            <div id="actionCloseLayer" class="layer-closer-1 toggle-criteria-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <?php /*▼▼▼ メッセージ表示ブロック ▼▼▼*/ ?>
    <div id="view02MessageContainer" class="display-none">
        <div class="flexbox-center">
            <span id="view02MessageText" class="notice-message"></span>
        </div>
    </div>
    <?php if ($historyLogDetail): ?>
        <?php /*▼▼▼ フォーム要素本体ブロック ▼▼▼*/ ?>
        <?= $this->Form->create(NULL, ['id' => 'uploadHistoryForm', 'type' => 'post']); ?>
        <div id="view02Meisai">
            <div id="displayCountInformation">
                直近<?= $displayCountRecently ?>回分を表示
            </div>
            <div id="processingExistInformation" class="display-none">
                この画面を閉じてもアップロード処理は継続されます。<br/>
                条件によってはアップロードに時間がかかりますので、「閉じる」を押してしばらくしてから「アップロード履歴」画面から状況をご確認ください。
            </div>
            <table id="uploadHistoryTable" class="detail-table">
                <thead>
                <tr>
                    <td rowspan="2">実行日時</td>
                    <td rowspan="2">実行ユーザ</td>
                    <td rowspan="2">データ種別</td>
                    <td rowspan="2">ULファイル</td>
                    <td rowspan="2">処理ステータス</td>
                    <td rowspan="2">UL行数</td>
                    <td rowspan="2">正常取込行数</td>
                    <td rowspan="2">エラー行数</td>
                    <td colspan="2">更新された内訳</td>
                    <td rowspan="2">エラーデータ</td>
                </tr>
                <tr>
                    <td>店舗数</td>
                    <td>対象日数</td>
                </tr>
                </thead>
                <tbody>
                <?php $trClasses = 'tr-even-color'; ?>
                <?php foreach ($historyLogDetail as $itemDetail): ?>
                    <?php /* ﾛｸﾞ単位で行の色を変える */ ?>
                    <?php $trClasses = ($itemDetail["処理ID単位先頭ﾌﾗｸﾞ"] === "1" ? ($trClasses ? '' : 'tr-even-color') : $trClasses) ?>
                    <tr class="<?= $trClasses ?>">
                        <?php if ($itemDetail["処理ID単位先頭ﾌﾗｸﾞ"] === "1"): ?>
                            <td rowspan="<?= h($itemDetail["詳細件数"]) ?>"
                                class="td-execute-date"><?= h($itemDetail["実行日時"]) ?></td>
                            <td rowspan="<?= h($itemDetail["詳細件数"]) ?>"
                                class="td-execute-user-id"><?= h($itemDetail["実行ﾕｰｻﾞID"]) ?></td>
                        <?php endif; ?>
                        <td class="td-data-kind-name"><?= h($itemDetail["ﾃﾞｰﾀ種別名"]) ?></td>
                        <td class="td-file-name">
                            <?php if ($itemDetail["ﾊﾞｯｸｱｯﾌﾟﾌｧｲﾙ名"] !== ""): ?>
                                <span class="link-text download-file"><?= h($itemDetail["ULﾌｧｲﾙ名"]) ?></span>
                                <input type="hidden" class="targetFileName"
                                       value="<?= h($itemDetail["ULﾌｧｲﾙ名"]) ?>"/>
                                <input type="hidden" class="backupFileName"
                                       value="<?= h($itemDetail["ﾊﾞｯｸｱｯﾌﾟﾌｧｲﾙ名"]) ?>"/>
                            <?php else: ?>
                                <span><?= h($itemDetail["ULﾌｧｲﾙ名"]) ?></span>
                            <?php endif; ?>
                        </td>
                        <td class="td-status <?= h($shoriStatusColorClassFunc($itemDetail["処理ｽﾃｰﾀｽ"], $itemDetail["実行日時"])) ?>"><?= h($shoriStatusNameFunc($itemDetail["処理ｽﾃｰﾀｽ"])) ?></td>
                        <td class="td-upload-row-count"><?= h($formatFunc($itemDetail["UL行数"])) ?></td>
                        <td class="td-success-count"><?= h($formatFunc($itemDetail["正常取込行数"])) ?></td>
                        <td class="td-error-count"><?= h($formatFunc($itemDetail["ｴﾗｰ行数"])) ?></td>
                        <td class="td-update-tenpo-count"><?= h($formatFunc($itemDetail["更新店舗数"])) ?></td>
                        <td class="td-update-date-count"><?= h($formatFunc($itemDetail["更新対象日数"])) ?></td>
                        <td class="td-error-file">
                            <?php /* 処理ステータスが"エラーデータ有り"の場合はエラーデータファイル画像表示 */ ?>
                            <?php if ($itemDetail["更新結果ﾌｧｲﾙ名"] !== ""): ?>
                                <span class="link-text download-file">
                                    <?php /* エラーデータファイル画像 */ ?>
                                    <?= $this->AspitFood->csvIcon() ?>
                                </span>
                                <input type="hidden" class="resultFileName" value="<?= h($itemDetail["更新結果ﾌｧｲﾙ名"]) ?>"/>
                                <input type="hidden" class="targetFileName" value="<?= h($itemDetail["ULﾌｧｲﾙ名"]) ?>"/>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?= $this->Form->end(); ?>
    <?php endif; ?>
</div>
<input type="hidden" id="resultMessage_View02" value="<?= h($resultMessage) ?>"/>