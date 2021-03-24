<?php
//インポート
use App\Common\Enum\Food\LStatusCode;
use App\View\AspitFoodView;

/**
 * 「棚卸データアップロード」の履歴レイヤのCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var string        $resultMessage
 * @var array         $uploadLogList
 * @var bool          $existsProcessing
 * @var array         $openTimestamp
 * @var int           $limitCount
 * @version  Rev 21.3/8   No.172 バーコードによる棚卸入力（s-977） 新規作成 by 松尾
 */

/**
 * UL行数以降の項目の出力要否判断
 *
 * @param string|null $shoriStatus 処理ステータス
 * @return boolean 出力が必要な場合True
 */
$displayDetailCol = function (?string $shoriStatus) {
    switch ($shoriStatus) {
        case LStatusCode::SUCCESSFUL:
        case 101:   //エラーデータ有り
            return true;
        default:
            return false;
    }
};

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

/**
 * 渡された処理ステータスから処理ステータスのCSSのclassを返す
 *
 * @param string|null $shoriStatus 処理ステータス
 * @return string 処理ステータスの名称
 */
$getStatusName = function (?string $shoriStatus) {
    switch ($shoriStatus) {
        case LStatusCode::BEGIN:
            return '処理開始';
            break;
        case LStatusCode::SUCCESSFUL:
            return '正常終了';
            break;
        case 101:
            return 'エラーデータ有';
            break;
        case 102:
            return 'ファイルフォーマットエラー';
            break;
        case LStatusCode::NG:
            return '異常終了';
            break;
        default:
            return '処理中';
    }
};
?>

<div id="layerContainer_loadHistoryLayer" class="base-color-border">
    <div class="flexbox-space-between">
        <div class="title-main">アップロード履歴</div>
        <div>
            <div id="actionCloseLayer_loadHistoryLayer" class="layer-closer-1 layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <?php /*▼▼▼ メッセージ表示ブロック ▼▼▼*/ ?>
    <div id="messageContainer_loadHistoryLayer" class="<?= $resultCode === CODE_SUCCESSFUL ? 'display-none' : ''; ?>">
        <div class="flexbox-center">
            <span id="messageText_loadHistoryLayer" class="notice-message"><?= lfToBr(h($resultMessage)) ?></span>
        </div>
    </div>
    <div id="progressMessage_loadHistoryLayer" class="display-none"></div>
    <?php if ($resultCode === CODE_SUCCESSFUL): ?>
        <div id="detailArea_loadHistoryLayer">
            <div id="criteriaTabContent_upload">
                <div class="table-caption">直近<?= number_format($limitCount); ?>回分かつ2年以内のデータを表示</div>
                <?php if ($uploadLogList): ?>
                    <table id="uploadTable_loadHistoryLayer" class="detail-table">
                        <thead>
                        <tr>
                            <td class="table-cell-create-time">実行日時</td>
                            <td class="table-cell-execute-user-id">実行ユーザ</td>
                            <td class="table-cell-register-method">登録方法</td>
                            <td class="table-cell-file-name">ULファイル</td>
                            <td class="table-cell-process-status">処理ステータス</td>
                            <td class="table-cell-target-count">UL行数</td>
                            <td class="table-cell-processed-count"><?= lfToBr("正常\n取込行数") ?></td>
                            <td class="table-cell-error-count">エラー行数</td>
                            <td class="table-cell-tenpo-count">店舗数</td>
                            <td class="table-cell-target-detail">エラーデータ</td>
                        </tr>
                        </thead>
                        <tbody>
                        <?php
                        $tempShoriId = '';
                        $trClasses = 'tr-even-color';
                        ?>
                        <?php foreach ($uploadLogList as $uploadLog): ?>
                            <?php
                            $statusColorClass = $getStatusColorClass($uploadLog["処理ｽﾃｰﾀｽ"]);
                            $statusName = $getStatusName($uploadLog['処理ｽﾃｰﾀｽ']);
                            if ($uploadLog['処理ID'] !== $tempShoriId) {
                                $trClasses = $trClasses === '' ? 'tr-even-color' : '';
                            }
                            ?>
                            <tr class="<?= h($trClasses) ?>">
                                <?php if ($uploadLog['処理ID'] !== $tempShoriId): ?>
                                    <td class="table-cell-create-time" rowspan="<?= h($uploadLog['件数']); ?>">
                                        <?= h(substr($uploadLog['実行日時'], 0, 19)) ?>
                                    </td>
                                    <td class="table-cell-execute-user-id" rowspan="<?= h($uploadLog['件数']); ?>">
                                        <?= h($uploadLog['実行ﾕｰｻﾞID']) ?>
                                    </td>
                                    <td class="table-cell-register-method" rowspan="<?= h($uploadLog['件数']); ?>">
                                        <?= h([1 => '上書き', 2 => '合算'][$uploadLog['登録方法区分']]) ?>
                                    </td>
                                    <?php $tempShoriId = $uploadLog['処理ID']; ?>
                                <?php endif; ?>
                                <td class="table-cell-file-name">
                                    <?php if ($uploadLog['ﾊﾞｯｸｱｯﾌﾟﾌｧｲﾙ名']): ?>
                                        <span class="link-text download-file" data-source-type="upload"
                                              data-download-file-name="<?= h($uploadLog["ULﾌｧｲﾙ名"]) ?>"
                                              data-server-file-name="<?= h($uploadLog["ﾊﾞｯｸｱｯﾌﾟﾌｧｲﾙ名"]) ?>"><?= h($uploadLog['ULﾌｧｲﾙ名']) ?></span>
                                    <?php else: ?>
                                        <?= h($uploadLog['ULﾌｧｲﾙ名']) ?>
                                    <?php endif; ?>
                                </td>
                                <td class="table-cell-process-status <?= h($statusColorClass) ?>">
                                    <div id="shoriStatusUpload_<?= h($uploadLog['処理ID']) ?>">
                                        <?= h($statusName) ?>
                                    </div>
                                </td>
                                <td class="table-cell-target-count">
                                    <?php if ($displayDetailCol($uploadLog['処理ｽﾃｰﾀｽ'])): ?>
                                        <?= number_format($uploadLog['UL行数']) ?>
                                    <?php endif; ?>
                                </td>
                                <td class="table-cell-processed-count">
                                    <?php if ($displayDetailCol($uploadLog['処理ｽﾃｰﾀｽ'])): ?>
                                        <?= number_format($uploadLog['正常取込行数']) ?>
                                    <?php endif; ?>
                                </td>
                                <td class="table-cell-error-count">
                                    <?php if ($displayDetailCol($uploadLog['処理ｽﾃｰﾀｽ'])): ?>
                                        <?= number_format($uploadLog['ｴﾗｰ行数']) ?>
                                    <?php endif; ?>
                                </td>
                                <td class="table-cell-tenpo-count">
                                    <?php if ($displayDetailCol($uploadLog['処理ｽﾃｰﾀｽ'])): ?>
                                        <?= number_format($uploadLog['更新店舗数']) ?>
                                    <?php endif; ?>
                                </td>
                                <td class="table-cell-error-detail">
                                    <?php if ($uploadLog['更新結果ﾌｧｲﾙ名']): ?>
                                        <span class="link-text download-file" data-source-type="uploadError"
                                              data-download-file-name="Err_<?= h($uploadLog["ULﾌｧｲﾙ名"]) ?>"
                                              data-server-file-name="<?= h($uploadLog['更新結果ﾌｧｲﾙ名']) ?>"><?= $this->AspitFood->fileIcon(); ?></span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div>
                        <div class="notice-message">対象データがありませんでした。</div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</div>
<input type="hidden" id="resultCode_loadHistoryLayer" value="<?= h($resultCode) ?>"/>
<input type="hidden" id="existsProcessing_loadHistoryLayer" value="<?= h($existsProcessing) ?>"/>
<input type="hidden" id="openTimestamp_loadHistoryLayer" value="<?= h($openTimestamp) ?>"/>
