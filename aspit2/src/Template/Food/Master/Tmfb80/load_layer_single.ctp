<?php
//インポート
use App\Controller\Food\Master\Item\Tmfb80Define;
use App\View\AspitFoodView;

/**
 * 「配送部門用配送・締時間設定(臨時)」の個別設定レイヤのCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $singleData
 * @var array         $holidayList
 * @var array         $leadTimeList
 * @var array         $shimeTimeList
 * @version  Rev 24.10.1  V2A9-516 配送締め時間設定の簡素化について（s-1231） 新規作成 by 伊藤
 */
?>

<div id="layerContainer_loadLayerSingle">
    <div class="flexbox-space-between">
        <div class="title-main">休日・追加配送・締時間設定</div>
        <div>
            <div class="layer-closer-1 layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <?php /*▼▼▼ メッセージ表示ブロック ▼▼▼*/ ?>
    <div id="messageContainer_loadLayer" class="display-none">
        <div class="flexbox-center">
            <span id="messageText_loadLayer" class="notice-message"></span>
        </div>
    </div>
    <?php if ($resultCode === CODE_SUCCESSFUL): ?>
        <?php /*▼▼▼ フォーム要素本体ブロック ▼▼▼*/ ?>
        <?= $this->AspitFood->formCreate(NULL, ['id' => 'layerForm_loadLayer', 'type' => 'post']); ?>
        <div id="detailArea_loadLayer">
            <div class="message-operation"><span></span>の臨時設定を行います。</div>
            <table class="layer-operation-table criteria-table">
                <tbody>
                <tr>
                    <td class="criteria-cell-label">設定操作</td>
                    <td>
                        <?php if ($singleData['設定操作'] === Tmfb80Define::OPERATION_SHIME_TIME): ?>
                            <?= h(Tmfb80Define::getOperationList123()[$singleData['設定操作']]) ?>
                            <input type="hidden" name="operation_loadLayer" value="<?= h($singleData['設定操作']) ?>"/>
                        <?php else: ?>
                            <?= $this->AspitFood->radio('operation_loadLayer', Tmfb80Define::getOperationList12(), ['val' => $singleData['設定操作']]); ?>
                        <?php endif; ?>
                    </td>
                </tr>
                </tbody>
            </table>

            <table class="layer-operation-table criteria-table">
                <tbody>
                <tr>
                    <td class="criteria-cell-label">処理対象</td>
                    <td>
                        <?= h($singleData['処理対象']) ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">対象日付</td>
                    <td>
                        <?= h($singleData['対象日付']) ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">配送部門名</td>
                    <td>
                        <?= h($singleData['配送部門名']) ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">配送パターン名</td>
                    <td>
                        <?= h($singleData['配送パターン名']) ?>
                    </td>
                </tr>
                </tbody>
            </table>

            <table class="layer-operation-table criteria-table">
                <tbody>
                <tr class="operation-holiday display-none">
                    <td class="criteria-cell-label">休日期間</td>
                    <td>
                        選択日から
                        <?= $this->AspitFood->select('holiday_loadLayer', $holidayList, ['val' => $singleData['休日期間']]); ?>
                    </td>
                </tr>
                <tr class="operation-lead-time display-none">
                    <td class="criteria-cell-label">
                        <span class="description">
                            リードタイム
                            <input type="hidden" class="id" value="description_leadTime">
                        </span>
                    </td>
                    <td>
                        <?= $this->AspitFood->select('leadTime_loadLayer', $leadTimeList, ['val' => $singleData['リードタイム']]); ?>
                    </td>
                </tr>
                <tr class="operation-shime-time display-none">
                    <td class="criteria-cell-label">
                        <span class="description">
                            締時間
                            <input type="hidden" class="id" value="description_shimeTime">
                        </span>
                    </td>
                    <td>
                        <?= $this->AspitFood->select('shimeTime_loadLayer', $shimeTimeList, ['val' => $singleData['締時間']]); ?>
                    </td>
                </tr>
                </tbody>
            </table>
            <div class="message-operation-haisou">
                <p>※基本の締時間を使用する場合は、空白で設定してください。</p>
                <p>※締の対象納品日の最大日数は、4週間(28日)となっております。</p>
            </div>
            <div class="layer-bottom-container flexbox-center">
                <div id="actionUpdate_loadLayerSingle" class="text-button command-important command-button">
                    更新
                </div>
                <div id="actionDelete_loadLayerSingle" class="text-button command-important command-button">
                    設定削除
                </div>
            </div>
        </div>
        <?= $this->AspitFood->hidden('rowKey', ['val' => $singleData['rowKey']]) ?>
        <?= $this->AspitFood->formEnd(); ?>
        <?php /*▼▼▼ Jsで参照する隠し項目 ▼▼▼*/ ?>
        <input type="hidden" id="targetDate_loadLayerSingle" value="<?= h($singleData['対象日付']) ?>">
    <?php endif; ?>
</div>
<input type="hidden" id="resultCode_loadLayerSingle" value="<?= h($resultCode) ?>"/>
