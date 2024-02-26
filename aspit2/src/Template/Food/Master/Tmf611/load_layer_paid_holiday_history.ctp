<?php
//インポート
use App\View\AspitFoodView;

/**
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var array         $requestData
 * @var array         $paidHolidayHistoryList
 * @var string        $nendoInfo
 * @version  Rev 19.2.1   No.17_089 勤怠大改修PJ_3次（s-682） 有休対応 by 吉村み
 * @version  Rev 23.8.18  V2A9-276 有休管理新機能の追加（s-1106） 新規作成 by 吉村
 */
?>
<div id="paidHolidayHistoryLayerContainer">
    <div class="flexbox-space-between">
        <div class="title-main">有休履歴一覧</div>
        <div>
            <div id="actionCloseLayer" class="layer-closer-2 layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <?php /*▼▼▼ メッセージ表示ブロック ▼▼▼*/ ?>
    <div id="paidHolidayHistoryMessageContainer" class="display-none">
        <div class="flexbox-center">
            <span id="paidHolidayHistoryMessageText" class="notice-message"></span>
        </div>
    </div>
    <?php /*▼▼▼ フォーム要素本体ブロック ▼▼▼*/ ?>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'paidHolidayHistoryForm', 'type' => 'post']); ?>
    <div id="paidHolidayHistoryArea">
        <?php if ($nendoInfo): ?>
            <div id="paidHolidayHistoryNendo"><?= $nendoInfo; ?></div>
        <?php endif; ?>
        <table class="detail-table paid-holiday-history">
            <thead>
            <tr>
                <td>ステータス</td>
                <td>年月日</td>
                <td>付与</td>
                <td>失効</td>
                <td>消化</td>
                <td>今期残</td>
                <td>前期残</td>
                <td>処理日時</td>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($paidHolidayHistoryList as $key => $row): ?>
                <tr>
                    <td><?= h($row['ステータス']) ?></td>
                    <td><?= h($row['年月日']) ?></td>
                    <td><?= h($row['付与']) ?></td>
                    <td><?= h($row['失効']) ?></td>
                    <td><?= h($row['消化']) ?></td>
                    <td><?= h($row['今期残']) ?></td>
                    <td><?= h($row['前期残']) ?></td>
                    <td><?= h($row['処理日時']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?= $this->AspitFood->formEnd(); ?>
</div>
