<?php
//インポート
use App\Common\Enum\Food\CodeMethod;
use App\Common\Enum\Food\NameMethod;
use App\Common\Enum\UserType;
use App\View\AspitFoodView;

/**
 * 「タイムレコーダーメッセージマスタ」のタイムレコーダーメッセージ設定レイヤのCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $requestData
 * @version Rev 19.3.11  No.17_089 勤怠大改修PJ_3次（s-682） 新規作成 by 吉村み
 */
?>

<div id="layerContainer_loadLayerMessageSetting">
    <div class="flexbox-space-between">
        <div class="title-main">タイムレコーダーメッセージ設定</div>
        <div>
            <div id="actionCloseLayer_loadLayerMessageSetting" class="layer-closer-1 layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <?php if ($resultCode === CODE_SUCCESSFUL): ?>
        <?php /*▼▼▼ フォーム要素本体ブロック ▼▼▼*/ ?>
        <?= $this->AspitFood->formCreate(NULL, ['id' => 'layerForm_loadLayerMessageSetting', 'type' => 'post']); ?>
        <div id="detailArea_loadLayerMessageSetting">
            <table id="loadLayerMessageSettingTable" class="criteria-table">
                <tr>
                    <td class="criteria-cell-label table-cell-center">
                        掲載期間
                    </td>
                    <td class="cell-criteria-field">
                        <?= $this->AspitFood->nengappi('viewingPeriodFrom_messageSetting', $requestData['minYear'], $requestData['maxYear'], $requestData['viewingPeriodFrom'], ['unlimitedYear' => ($this->getAspitSession()->logonUserType() === UserType::ASPIT)]); ?>
                        ～
                        <?= $this->AspitFood->nengappi('viewingPeriodTo_messageSetting', $requestData['minYear'], $requestData['maxYear'], $requestData['viewingPeriodTo'], ['prependBlank' => true, 'unlimitedYear' => ($this->getAspitSession()->logonUserType() === UserType::ASPIT)]); ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label table-cell-center">
                        メッセージ
                    </td>
                    <td class="cell-criteria-field">
                        <?= $this->AspitFood->text('timeRecorderMessage_messageSetting', 100, ['val' => $requestData['timeRecorderMessage']]); ?>
                        (全角50文字まで)
                    </td>
                </tr>
            </table>
            <?= $this->AspitFood->hidden('kigyoCode', ['val' => h($requestData['kigyoCode'])]); ?>
            <?= $this->AspitFood->hidden('tenpoCode', ['val' => h($requestData['tenpoCode'])]); ?>
            <?= $this->AspitFood->hidden('messageCode', ['val' => h($requestData['messageCode'])]); ?>
        </div>
        <?= $this->AspitFood->formEnd(); ?>
        <?php if ($this->getAspitSession()->workUserType() !== UserType::TENPO): ?>
        <div id="tenpoListArea">
            <div class="flexbox-space-between">
                <div>
                </div>
                <div class="flexbox-flex-end">
                    <div>
                        <div id="actionToggleCriteria_messageSetting" class="toggle-criteria-button text-button">
                            <span id="actionToggleCriteriaText_messageSetting">検索条件を閉じる</span>
                            <span id="actionToggleCriteriaSymbol_messageSetting" class="toggle-symbol">▲</span>
                        </div>
                    </div>
                </div>
            </div>
            <table id="loadLayerMessageSettingSearchTable" class="criteria-table">
                <tr>
                    <td class="criteria-cell-label table-cell-center" colspan="4">
                        <label>投稿先店舗 絞込条件</label>
                    </td>
                </tr>
            </table>
            <div id="searchArea">
                <?= $this->AspitFood->formCreate(NULL, ['id' => 'layerForm_loadLayerMessageSettingSearch', 'type' => 'post']); ?>
                <table id="loadLayerMessageSettingSearchTable" class="criteria-table">
                    <tr>
                        <td class="criteria-cell-label table-cell-center">
                            <label>地区</label>
                        </td>
                        <td class="cell-criteria-field">
                            <?= $this->AspitFood->select('chiku', [], ['class' => 'width-full', 'multiple' => true]) ?>
                        </td>
                        <td class="criteria-cell-label table-cell-center">
                            <label>業態</label>
                        </td>
                        <td class="cell-criteria-field">
                            <?= $this->AspitFood->select('gyotai', [], ['class' => 'width-full', 'multiple' => true]) ?>
                        </td>
                    </tr>
                    <tr>
                        <td class="criteria-cell-label table-cell-center">
                            <label>店舗コード</label>
                        </td>
                        <td colspan="3">
                            <div class="flexbox-flex-start">
                                <div>
                                    <?= $this->AspitFood->text('tenpoCodeFrom', 4, ['class' => 'numeric-4']); ?>
                                    ～
                                    <?= $this->AspitFood->text('tenpoCodeTo', 4, ['class' => 'numeric-4']); ?>
                                </div>
                                <div>
                                    <?= $this->AspitFood->radio('tenpoCodeMethod', CodeMethod::getLimitedList(), ['val' => CodeMethod::VALUE]); ?>
                                </div>
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <td class="criteria-cell-label table-cell-center">
                            <label>店舗名</label>
                        </td>
                        <td colspan="3">
                            <?= $this->AspitFood->text('tenpoName', 50, ['val' => '']) ?>
                            <?= $this->AspitFood->radio('tenpoNameMethod', NameMethod::getList(), ['val' => NameMethod::FUZZY_SEARCH]); ?>
                        </td>
                    </tr>
                </table>
                <?= $this->AspitFood->hidden('messageCode', ['val' => h($requestData['messageCode'])]); ?>
                <?= $this->AspitFood->formEnd(); ?>
                <div class="flexbox-space-between">
                    <div>
                    </div>
                    <div class="flexbox-flex-end">
                        <div>
                            <div id="actionResetCriteria_messageSetting" class="reset-criteria-button text-button">
                                <?= $this->AspitFood->resetIcon(); ?>クリア
                            </div>
                        </div>
                    </div>
                </div>
                <div id="requestAdditionFlexContainer" class="flexbox-space-between">
                    <div id="requestAdditionFlexLeft"></div>
                    <div id="actionSearch_messageSetting" class="request-action-button text-button">
                        検索
                    </div>
                    <div id="requestAdditionFlexRight"></div>
                </div>
            </div>
            <div id="resultContainer_messageSetting">
            </div>
        </div>
        <?php endif; ?>
        <?php /*▼▼▼ メッセージ表示ブロック ▼▼▼*/ ?>
        <div id="messageContainer_loadLayerMessageSetting" class="display-none">
            <div class="flexbox-center">
                <span id="messageText_loadLayerMessageSetting" class="notice-message"></span>
            </div>
        </div>
        <div id="actionArea" class="flexbox-flex-end display-none">
            <?php if ($requestData['isInsert']): ?>
                <div id="actionInsert" class="command-button command-important text-button">
                    登録
                </div>
            <?php else: ?>
                <div id="actionUpdate" class="command-button command-important text-button">
                    更新
                </div>
                <div id="actionDelete" class="command-button command-important text-button">
                    削除
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>
    <?= $this->AspitFood->hidden('resultCode_loadLayerMessageSetting', ['val' => h($resultCode)]); ?>