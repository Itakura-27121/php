<?php
//インポート
use App\Common\Enum\Food\LStatusCode;
use App\View\AspitFoodView;

/**
 * 「警告者一覧」の履歴レイヤのCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var mixed[]       $outputLog
 * @var mixed[]       $outputLogCondition
 * @version Rev 19.12.4  No.19_017 警告機能追加(s-939、s-1006) 新規作成 by 廣瀬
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

<div id="layerContainer_loadHistoryLayer">
    <div class="flexbox-space-between">
        <div class="title-main">出力履歴</div>
        <div>
            <div id="actionCloseLayer_loadHistoryLayer" class="layer-closer-1 layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <?php /*▼▼▼ メッセージ表示ブロック ▼▼▼*/ ?>
    <div id="periodMessage" class="display-none">直近３日分を表示</div>
    <div id="downloadMessage" class="display-none">※出力データが大きい場合は処理に時間がかかる場合がございます。<br>　時間を置いていただき、後程画面右上の「出力履歴」からダウンロードしていただくことも可能です。
    </div>
    <div id="messageContainer_loadHistoryLayer" class="display-none">
        <div class="flexbox-center">
            <span id="messageText_loadHistoryLayer" class="notice-message"></span>
        </div>
    </div>
    <?php /*▼▼▼ フォーム要素本体ブロック ▼▼▼*/ ?>
    <?php if ($outputLog): ?>
        <?= $this->AspitFood->formCreate(NULL, ['id' => 'layerForm_loadHistoryLayer', 'type' => 'post']); ?>
        <div id="detailArea_loadHistoryLayer">
            <table id="detailTable_loadHistoryLayer" class="detail-table">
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
                <?php foreach ($outputLog as $row1): ?>
                    <?php
                    $statusColorClass = $getStatusColorClass($row1["処理ステータス"]);
                    $statusName = LStatusCode::getDisplayName($row1['処理ステータス'], 5);
                    ?>
                    <tr class="history-row">
                        <td>
                            <?php if ($row1['処理ステータス'] === '100'): ?>
                                <?php if ($this->isEdge()): ?>
                                    <div class="preview-download-button text-button command-pdf" data-file-name="<?= $row1['ファイル名称'] ?>">
                                        <?= $this->AspitFood->pdfIcon(['id' => 'execKubun_' . $row1['処理ID'], 'class' => 'execKubun']) ?>
                                        　帳票ＤＬ
                                        <?= $this->AspitFood->hidden('isEdge', ['val' => 'true']); ?>
                                    </div>
                                <?php else: ?>
                                    <div class="preview-download-button text-button command-pdf" data-file-name="<?= $row1['ファイル名称'] ?>">
                                        <?= $this->AspitFood->pdfIcon(['id' => 'execKubun_' . $row1['処理ID'], 'class' => 'execKubun']) ?>
                                        　帳票表示
                                        <?= $this->AspitFood->hidden('isEdge', ['val' => 'false']); ?>
                                    </div>
                                <?php endif; ?>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span><?= h($row1['作成日時']) ?></span>
                        </td>
                        <td>
                            <span><?= h($row1['実行ユーザID']) ?></span>
                        </td>
                        <td class="<?= $statusColorClass ?>">
                            <span id="shoriStatus_<?= $row1['処理ID'] ?>"><?= h($row1['処理ステータス名称']) ?></span>
                        </td>
                        <td>
                            <span id="<?= $row1['処理ID'] ?>" class="link-text">検索設定参照</span>
                        </td>
                    </tr>
                    <tr id="searchCondition_<?= $row1['処理ID'] ?>" class="display-none">
                        <td colspan="5">
                            <table class="detail-table search-condition-table">
                                <?php foreach ($outputLogCondition[$row1['処理ID']] as $criteria): ?>
                                    <tr>
                                        <td>
                                            <span><?= h($criteria['検索条件名']) ?></span>
                                        </td>
                                        <td>
                                            <span><?= lfToBr(h($criteria['検索条件値'])) ?></span>
                                        </td>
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
    <input type="hidden" id="resultCode_loadHistoryLayer" value="<?= h($resultCode) ?>"/>
</div>
