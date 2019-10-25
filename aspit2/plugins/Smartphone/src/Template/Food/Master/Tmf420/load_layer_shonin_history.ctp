<?php
//インポート
use App\Common\Enum\Food\LStatusCode;
use App\Common\Enum\UserType;
use App\Controller\Food\Master\Item\Tmf420StatusDefine;
use App\Controller\Food\Master\Tmf420Controller;
use App\View\AspitFoodView;

/**
 * 「食材承認一覧」の承認/チェック実行履歴レイヤーのCTPファイル（スマートフォン用）。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var string        $resultMessage
 * @var array         $shoninLogList
 * @var array         $shoninCriteriaList
 * @var array         $shoninUnapprovedList
 * @var bool          $existsProcessing
 * @var array         $openTimestamp
 * @var string        $isCheckMode
 * @version Rev 18.11.26 No.18_041  食材マスタ関連機能改修 新規作成 by 村井
 * @version Rev 18.11.26 No.18_041  食材マスタ関連機能改修 修正 by 吉村
 */

?>

<div id="layerContainer_loadLayerShoninHistory" class="base-color-border">
    <div class="flexbox-space-between">
        <?php if ($isCheckMode): ?>
            <div class="title-main">チェック実行履歴</div>
        <?php else: ?>
            <div class="title-main">承認実行履歴</div>
        <?php endif; ?>
        <div id="actionCloseLayer_loadLayerShoninHistory" class="layer-closer-1 layer-close-button text-button">
            閉じる
        </div>
    </div>
    <?php /*▼▼▼ メッセージ表示ブロック ▼▼▼*/ ?>
    <div id="messageContainer_loadLayerShoninHistory"
         class="<?= $resultCode === CODE_SUCCESSFUL ? 'display-none' : ''; ?>">
        <div class="flexbox-center">
            <span id="messageText_loadLayerShoninHistory" class="notice-message"><?= lfToBr(h($resultMessage)) ?></span>
        </div>
    </div>
    <?php if ($resultCode === CODE_SUCCESSFUL): ?>
        <div class="title-sub">
            <?php if ($this->getAspitSession()->logonUserType() === UserType::ASPIT): ?>
                <?php if ($isCheckMode): ?>
                    ※管理者が行ったチェックは、管理者のみ参照可能です。<br>
                <?php else: ?>
                    ※管理者が行った承認は、管理者のみ参照可能です。<br>
                <?php endif; ?>
            <?php endif; ?>
            <?php if ($isCheckMode): ?>
                ※一覧画面で実行したチェック履歴のみ表示されます。
            <?php else: ?>
                ※一覧画面で実行した承認履歴のみ表示されます。
            <?php endif; ?>
        </div>
        <div id="detailArea_loadLayerShoninHistory">
            <div class="title-sub">直近<?= number_format(Tmf420Controller::DOWNLOAD_HISTORY_LIMIT); ?>日分を表示</div>
            <table id="detailTable_loadLayerShoninHistory" class="detail-table">
                <thead>
                <tr>
                    <td class="td-create-time">実行日時</td>
                    <td class="td-process-status">処理ステータス</td>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($shoninLogList as $shoninLog): ?>
                    <?php
                    $error = ($shoninLog["処理ｽﾃｰﾀｽ"] > LStatusCode::SUCCESSFUL);
                    $statusColorClass = Tmf420StatusDefine::getLogStatusColorClass($shoninLog["処理ｽﾃｰﾀｽ"]);
                    $statusName = Tmf420StatusDefine::getShoninLogStatusName($shoninLog['処理ｽﾃｰﾀｽ']);
                    $criteriaList = [];
                    $unapprovedList = [];
                    if (array_key_exists($shoninLog['処理ID'], $shoninCriteriaList)) {
                        $criteriaList = $shoninCriteriaList[$shoninLog['処理ID']];
                    }
                    if (array_key_exists($shoninLog['処理ID'], $shoninUnapprovedList)) {
                        $unapprovedList = $shoninUnapprovedList[$shoninLog['処理ID']];
                    }
                    ?>
                    <tr class="<?= $error ? 'error' : ''; ?>">
                        <td class="td-create-time table-cell-center">
                            <?php if ($criteriaList || $unapprovedList): ?>
                                <span class="show-detail open">▼</span>
                                <span class="show-detail close display-none">▲</span>
                            <?php endif; ?>
                            <?= h(substr($shoninLog['実行日時'], 5, 14)) ?>
                        </td>
                        <td class="td-process-status table-cell-center <?= h($statusColorClass) ?>">
                            <?php if ($error): ?>
                                <?= $this->AspitFood->cautionIcon(); ?>
                            <?php endif; ?>
                            <div id="shoriStatusShoninHistory_<?= h($shoninLog['処理ID']) ?>">
                                <?php if ($shoninLog['処理ｽﾃｰﾀｽ'] === LStatusCode::SUCCESSFUL
                                    || $shoninLog['処理ｽﾃｰﾀｽ'] === LStatusCode::TIMEOUT_ERROR
                                    || $shoninLog['処理ｽﾃｰﾀｽ'] === LStatusCode::LIMIT_OVER): ?>
                                    <?= h($shoninLog['処理件数']) ?>/<?= h($shoninLog['対象件数']) ?>
                                <?php else: ?>
                                    <?= h($statusName) ?>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php if ($criteriaList || $unapprovedList): ?>
                        <tr class="detail-row display-none">
                            <td colspan="2">
                                <?php if ($criteriaList): ?>
                                    <div class="table-caption">検索条件</div>
                                    <table class="detail-table search-condition-table">
                                        <?php foreach ($criteriaList as $shoninCriteria): ?>
                                            <tr>
                                                <td>
                                                    <span><?= h($shoninCriteria['検索条件名']) ?></span>
                                                </td>
                                                <td>
                                                    <span><?= lfToBr(h($shoninCriteria['検索条件値'])) ?></span>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </table>
                                <?php endif; ?>
                                <?php if ($unapprovedList): ?>
                                    <div class="table-caption"><?= $isCheckMode ? '未チェック件数' : '未承認件数'; ?></div>
                                    <table class="detail-table unapproved-table">
                                        <?php foreach ($unapprovedList as $unapproved): ?>
                                            <tr>
                                                <td>
                                                    <span><?= h($unapproved['仕入先略称']) ?></span>
                                                </td>
                                                <td>
                                                    <span><?= h($unapproved['未承認件数']) ?></span>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </table>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endif; ?>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
<input type="hidden" id="resultCode_loadLayerShoninHistory" value="<?= h($resultCode) ?>"/>
<input type="hidden" id="existsProcessing_loadLayerShoninHistory" value="<?= h($existsProcessing) ?>"/>
<input type="hidden" id="openTimestamp_loadLayerShoninHistory" value="<?= h($openTimestamp) ?>"/>
