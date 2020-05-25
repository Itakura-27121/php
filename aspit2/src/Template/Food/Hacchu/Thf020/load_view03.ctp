<?php
//インポート
use App\View\AspitFoodView;

/**
 * 「発注入力」の食材レイヤ - 摘要表示のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var mixed[]       $meisaiFormData
 * @var mixed[]       $summaryNameList
 * @var mixed[]       $summaryData
 * @var mixed[]       $workSummaryData
 * @var int           $resultCode
 * @var string        $resultMessage
 * @version Rev 18.5.15  No.18_027 【ウオクニ】小分け可否設定、発注入力画面のPHP対応(s-845、s-857) 新規作成 by 松尾
 */
?>
<div id="view03LayerContainer">
    <div class="flexbox-space-between">
        <div class="flexbox-flex-start"></div>
        <div class="flexbox-flex-end">
            <div id="actionCloseLayer" class="layer-closer-1 layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <?php /*▼▼▼ メッセージ表示ブロック ▼▼▼*/ ?>
    <div id="view03MessageContainer" class="display-none">
        <div class="flexbox-center">
            <span id="view03MessageText" class="notice-message"></span>
        </div>
    </div>
    <?php /*▼▼▼ フォーム要素本体ブロック ▼▼▼*/ ?>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'shokuzaiForm', 'type' => 'post']); ?>

    <table id="shokuzaiTopTable" class="criteria-table">
        <tr>
            <td class="criteria-cell-label">
                食材
            </td>
            <td>
                <?= h($meisaiFormData['shokuzaiName']) ?>
                <?= $this->AspitFood->hidden('shokuzaiName', ['value' => $meisaiFormData['shokuzaiName']]) ?>
            </td>
        </tr>
    </table>
    <div id="summaryInputLabel">
        【摘要入力】
    </div>
    <?= $this->AspitFood->hidden('resultCode', ['value' => $resultCode, 'id' => 'resultCodeShokuzaiLayer']) ?>
    <?= $this->AspitFood->hidden('resultMessage', ['value' => $resultMessage, 'id' => 'resultMessageShokuzaiLayer']) ?>
    <?php if ($workSummaryData): ?>
        <?= $this->AspitFood->hidden('rowNumber', ['value' => count($workSummaryData)]) ?>
        <?= $this->AspitFood->hidden('meisaiRowNumber', ['value' => $meisaiFormData['meisaiRowNumber']]) ?>
        <?= $this->AspitFood->hidden('createDateTime', ['value' => $meisaiFormData['createDateTime']]) ?>
        <?= $this->AspitFood->hidden('tenpoCode', ['value' => $meisaiFormData['tenpoCode']]) ?>
        <?= $this->AspitFood->hidden('bumonCode', ['value' => $meisaiFormData['bumonCode']]) ?>
        <?= $this->AspitFood->hidden('shokuzaiCode', ['value' => $meisaiFormData['shokuzaiCode']]) ?>
        <?= $this->AspitFood->hidden('shiiresakiCode', ['value' => $meisaiFormData['shiiresakiCode']]) ?>
        <?= $this->AspitFood->hidden('haisouBumonCode', ['value' => $meisaiFormData['haisouBumonCode']]) ?>
        <?= $this->AspitFood->hidden('haisouPatternCode', ['value' => $meisaiFormData['haisouPatternCode']]) ?>
        <?= $this->AspitFood->hidden('useDateUseKubun', ['value' => $meisaiFormData['useDateUseKubun']]) ?>
        <div id="criteriaAreaShokuzaiLayer">
            <div class="flexbox-space-between">
                <div class="flexbox-flex-start">
                    <div id="actionResetCriteriaShokuzaiLayer" class="reset-criteria-button text-button">
                        <?= $this->AspitFood->resetIcon(); ?>入力リセット
                    </div>
                </div>
            </div>
            <table id="shokuzaiBottomTable" class="criteria-table">
                <tr>
                    <td class="criteria-cell-label table-cell-center short-width">
                        納品日
                    </td>
                    <?php if ($meisaiFormData['useDateUseKubun'] !== '0'): ?>
                        <td class="criteria-cell-label table-cell-center short-width">
                            使用日
                        </td>
                    <?php endif; ?>
                    <?php if ($meisaiFormData['hidZenBumonFlag'] === '1'): ?>
                        <td class="criteria-cell-label table-cell-center middle-short-width">
                            部門名称
                        </td>
                    <?php endif; ?>
                    <?php if ($meisaiFormData['summaryKubun'] === '1' || $meisaiFormData['summaryKubun'] === '3'): ?>
                        <td class="criteria-cell-label table-cell-center middle-width">
                            摘要名称
                        </td>
                    <?php endif; ?>
                    <?php if ($meisaiFormData['summaryKubun'] === '2' || $meisaiFormData['summaryKubun'] === '3'): ?>
                        <td class="criteria-cell-label table-cell-center long-width">
                            摘要文言（全角３０文字）
                        </td>
                    <?php endif; ?>
                </tr>
                <?php foreach ($workSummaryData as $key => $data): ?>
                    <tr>
                        <td class="table-cell-center">
                            <?= date_create(h($data['納品日']))->format('m/d') ?>
                            <?= $this->AspitFood->hidden('nouhinDate_' . $key, ['value' => $data['納品日'], 'id' => 'nouhinDate_' . $key]) ?>
                        </td>
                        <?php if ($meisaiFormData['useDateUseKubun'] !== '0'): ?>
                            <td class="table-cell-center">
                                <?= h($data['使用日'] === '' ? '指定無し' : date_create($data['使用日'])->format('m/d')) ?>
                                <?= $this->AspitFood->hidden('useDate_' . $key, ['value' => $data['使用日'], 'id' => 'useDate_' . $key]) ?>
                            </td>
                        <?php endif; ?>
                        <?php if ($meisaiFormData['hidZenBumonFlag'] === '1'): ?>
                            <td>
                                <?= h($data['部門名称']) ?>
                            </td>
                        <?php endif; ?>
                        <?= $this->AspitFood->hidden('bumonCode_' . $key, ['value' => $data['部門CD'], 'id' => 'bumonCode_' . $key]) ?>
                        <?php if ($meisaiFormData['summaryKubun'] === '1' || $meisaiFormData['summaryKubun'] === '3'): ?>
                            <td>
                                <?= $this->AspitFood->select('summaryCode_' . $key, $summaryNameList, ['id' => 'summaryCode_' . $key, 'value' => $data['摘要CD'], 'class' => 'summaryNameInputSelect']) ?>
                                <?= $this->AspitFood->hidden('hidSummaryCode_' . $key, ['id' => 'hidSummaryCode_' . $key, 'value' => $data['摘要CD'], 'class' => 'hidSummaryNameInputSelect']) ?>
                            </td>
                        <?php else: ?>
                            <?= $this->AspitFood->hidden('summaryCode_' . $key, ['value' => '0']) ?>
                        <?php endif; ?>
                        <?php if ($meisaiFormData['summaryKubun'] === '2' || $meisaiFormData['summaryKubun'] === '3'): ?>
                            <td>
                                <?= $this->AspitFood->text('summaryMessage_' . $key, 60, ['id' => 'summaryMessage_' . $key, 'value' => $data['摘要文言'], 'class' => 'summaryMessageInputText']) ?>
                                <?= $this->AspitFood->hidden('hidSummaryMessage_' . $key, ['id' => 'hidSummaryMessage_' . $key, 'value' => $data['摘要文言'], 'class' => 'hidSummaryMessageInputText']) ?>
                                <?php foreach ($summaryData as $summaryValue): ?>
                                    <?= $this->AspitFood->hidden('hidSummaryData_' . $summaryValue['摘要CD'], ['value' => $summaryValue['摘要文言']]) ?>
                                <?php endforeach; ?>
                            </td>
                        <?php else: ?>
                            <?= $this->AspitFood->hidden('summaryMessage_' . $key) ?>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
            </table>
            <div class="flexbox-space-between">
                <div class="flexbox-flex-start"></div>
                <div class="flexbox-flex-end">
                    <div id="actionUpdateShokuzaiLayer" class="request-layer-action-button text-button">
                        登録
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
    <?= $this->AspitFood->formEnd(); ?>
    <div id="messageContainerShokuzaiLayer" class="display-none">
        <div class="flexbox-center">
            <span id="messageTextShokuzaiLayer" class="notice-message"></span>
        </div>
    </div>
</div>

