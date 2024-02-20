<?php
//インポート
use App\View\AspitFoodView;

/**
 * 「勤怠承認」の詳細情報レイヤのCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var int           $resultMessage
 * @var array         $requestData
 * @var array         $summary
 * @var array         $actualResultList
 * @var array         $applyDataList
 * @version  Rev 21.10.4  No.243 勤怠シフトアプリの開発 新規作成 by 吉村
 * @version  Rev 24.2.20  V2A9-496 応援データを考慮した勤怠承認機能の改修（s-1227） by 横尾
 */
?>

<div id="layerContainer_loadLayerDetail" class="base-color-border">
    <div class="flexbox-space-between">
        <div class="title-main">詳細情報</div>
        <div>
            <div id="actionCloseLayer_loadLayerDetail" class="layer-closer-1 layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <?php /*▼▼▼ メッセージ表示ブロック ▼▼▼*/ ?>
    <div id="messageContainer_loadLayerDetail" class="display-none">
        <div class="flexbox-center">
            <span id="messageText_loadLayerDetail" class="notice-message"></span>
        </div>
    </div>
    <?php if ($resultCode === CODE_SUCCESSFUL): ?>
        <div id="mainArea_loadLayerDetail">
            <table id="summaryTable_loadLayerDetail" class="detail-table">
                <thead>
                <tr>
                    <td class="date">日付</td>
                    <td class="status">ステータス</td>
                    <td class="name">氏名</td>
                    <td class="kubun">区分</td>
                    <td class="datetime">申請日時</td>
                </tr>
                </thead>
                <tbody>
                <tr>
                    <td class="date">
                        <?= h($summary['年月日']) ?>
                    </td>
                    <td class="status">
                        <?= h($summary['承認ステータス名称']) ?>
                    </td>
                    <td class="name">
                        <?= h($summary['氏名']) ?>
                    </td>
                    <td class="kubun">
                        <?= h($summary['従業員区分名称']) ?>
                    </td>
                    <td class="datetime">
                        <?= h($summary['申請日時']) ?>
                    </td>
                </tr>
                </tbody>
            </table>

            <div id="actualResultArea_loadLayerDetail">
                <div class="layer-subtitle">実績情報</div>
                <table class="border-table work-type-table">
                    <tr>
                        <td class="criteria-cell-label">
                            勤務区分
                        </td>
                        <td class="cell-criteria-field">
                            <?= h($summary['実績_勤務区分名称']) ?>
                        </td>
                    </tr>
                </table>
                <?php if ($actualResultList): ?>
                    <table id="actualResultTable_loadLayerDetail" class="detail-table">
                        <thead>
                        <tr>
                            <td rowspan="2">店舗名</td>
                            <td rowspan="2">部署名</td>
                            <td rowspan="2">出勤</td>
                            <td rowspan="2">退勤</td>
                            <td colspan="2">休憩１</td>
                            <td colspan="2">休憩２</td>
                            <td colspan="2">休憩３</td>
                        </tr>
                        <tr>
                            <td>開始</td>
                            <td>終了</td>
                            <td>開始</td>
                            <td>終了</td>
                            <td>開始</td>
                            <td>終了</td>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($actualResultList as $actualResult): ?>
                            <tr>
                                <td class="name"><?= h($actualResult['店舗名称']) ?></td>
                                <td class="name"><?= h($actualResult['部署名称']) ?></td>
                                <td class="time"><?= h($actualResult['出勤時間']) ?></td>
                                <td class="time"><?= h($actualResult['退勤時間']) ?></td>
                                <td class="time"><?= h($actualResult['休憩1開始時間']) ?></td>
                                <td class="time"><?= h($actualResult['休憩1終了時間']) ?></td>
                                <td class="time"><?= h($actualResult['休憩2開始時間']) ?></td>
                                <td class="time"><?= h($actualResult['休憩2終了時間']) ?></td>
                                <td class="time"><?= h($actualResult['休憩3開始時間']) ?></td>
                                <td class="time"><?= h($actualResult['休憩3終了時間']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>

            <div id="applyDataArea_loadLayerDetail">
                <div class="layer-subtitle">申請情報</div>
                <div class="flexbox-space-between">
                    <table class="border-table work-type-table">
                        <tr>
                            <td class="criteria-cell-label">
                                勤務区分
                            </td>
                            <td class="<?= h($summary['申請_勤務区分class']) ?>">
                                <?= h($summary['申請_勤務区分名称']) ?>
                            </td>
                        </tr>
                    </table>

                    <div id="guideArea_loadLayerDetail">
                        <span class="different">&nbsp;</span>
                        <span>：変更された内容</span>
                        <span class="removed">&nbsp;</span>
                        <span>：取り消された内容</span>
                    </div>
                </div>
                <table id="applyReasonTable_loadLayerDetail" class="detail-table">
                    <thead>
                    <tr>
                        <td>申請理由</td>
                    </tr>
                    </thead>
                    <tbody>
                    <tr>
                        <td>
                            <?= h($summary['申請理由']) ?>
                        </td>
                    </tr>
                    </tbody>
                </table>
                <?php if ($applyDataList): ?>
                    <table id="applyDataTable_loadLayerDetail" class="detail-table">
                        <thead>
                        <tr>
                            <td rowspan="2">店舗名</td>
                            <td rowspan="2">部署名</td>
                            <td rowspan="2">出勤</td>
                            <td rowspan="2">退勤</td>
                            <td colspan="2">休憩１</td>
                            <td colspan="2">休憩２</td>
                            <td colspan="2">休憩３</td>
                        </tr>
                        <tr>
                            <td>開始</td>
                            <td>終了</td>
                            <td>開始</td>
                            <td>終了</td>
                            <td>開始</td>
                            <td>終了</td>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($applyDataList as $applyData): ?>
                            <tr>
                                <td class="<?= h($applyData['cellClass'][0]) ?>"><?= h($applyData['店舗名称']) ?></td>
                                <td class="<?= h($applyData['cellClass'][1]) ?>"><?= h($applyData['部署名称']) ?></td>
                                <td class="<?= h($applyData['cellClass'][2]) ?>"><?= h($applyData['出勤時間']) ?></td>
                                <td class="<?= h($applyData['cellClass'][3]) ?>"><?= h($applyData['退勤時間']) ?></td>
                                <td class="<?= h($applyData['cellClass'][4]) ?>"><?= h($applyData['休憩1開始時間']) ?></td>
                                <td class="<?= h($applyData['cellClass'][5]) ?>"><?= h($applyData['休憩1終了時間']) ?></td>
                                <td class="<?= h($applyData['cellClass'][6]) ?>"><?= h($applyData['休憩2開始時間']) ?></td>
                                <td class="<?= h($applyData['cellClass'][7]) ?>"><?= h($applyData['休憩2終了時間']) ?></td>
                                <td class="<?= h($applyData['cellClass'][8]) ?>"><?= h($applyData['休憩3開始時間']) ?></td>
                                <td class="<?= h($applyData['cellClass'][9]) ?>"><?= h($applyData['休憩3終了時間']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>

            <?php if ($summary['editable']): ?>
                <?php /*▼▼▼ フォーム要素本体ブロック ▼▼▼*/ ?>
                <?= $this->AspitFood->formCreate(NULL, ['id' => 'layerForm_loadLayerDetail', 'type' => 'post']); ?>
                <div id="reasonArea_loadLayerDetail">
                    <table id="criteriaTable_loadLayerDetail" class="detail-table">
                        <thead>
                        <tr>
                            <td>却下理由</td>
                        </tr>
                        </thead>
                        <tbody>
                        <tr>
                            <td>
                                <?= $this->AspitFood->text('reason', 50, ['id' => 'reason_loadLayerDetail', 'class' => 'width-full']); ?>
                            </td>
                        </tr>
                        </tbody>
                    </table>
                </div>
                <div id="buttonArea_loadLayerDetail" class="flexbox-center">
                    <div class="text-button command-important command-button" id="actionApprove_loadLayerDetail">
                        承認
                    </div>
                    <div class="text-button command-button" id="actionReject_loadLayerDetail">
                        却下
                    </div>
                </div>
                <input type="hidden" name="createDateTime" value="<?= h($requestData['createDateTime']) ?>"/>
                <input type="hidden" name="rowNumber" value="<?= h($requestData['rowNumber']) ?>"/>
                <?= $this->AspitFood->formEnd(); ?>
            <?php elseif ($summary['承認ステータス名称'] === '却下'): ?>
                <div id="reasonArea_loadLayerDetail">
                    <table id="criteriaTable_loadLayerDetail" class="detail-table">
                        <thead>
                        <tr>
                            <td>却下理由</td>
                        </tr>
                        </thead>
                        <tbody>
                        <tr>
                            <td><?= h($summary['却下理由']) ?></td>
                        </tr>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?></div>
    <?php endif; ?>
</div>
<input type="hidden" id="resultCode_loadLayerDetail" value="<?= h($resultCode) ?>"/>
<input type="hidden" id="resultMessage_loadLayerDetail" value="<?= h($resultMessage) ?>"/>
