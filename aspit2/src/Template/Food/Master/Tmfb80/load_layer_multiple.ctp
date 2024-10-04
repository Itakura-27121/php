<?php
//インポート
use App\Controller\Food\Master\Item\Tmfb80Define;
use App\View\AspitFoodView;

/**
 * 「配送部門用配送・締時間設定(臨時)」の一括設定レイヤのCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $haisouPatternList
 * @var array         $holidayList
 * @var array         $leadTimeList
 * @var array         $shimeTimeList
 * @var array         $requestData
 * @version  Rev 24.10.1  V2A9-516 配送締め時間設定の簡素化について（s-1231） 新規作成 by 伊藤
 */
//TODO: 各プログラムでは画面設計に合わせて実装してください。不要な場合はファイルごと削除してください。
//TODO ダミーデータ
$kubun = (string)rand(1, 3); //1:休日、2:配送、3:締時間
$isConfirm = true;
$today = date_create_immutable('today');
$selectionData = [];
for ($i = 0; $i < 6; $i++) {
    $eigyoshoName = ($i === 0) ? '全地区' : "{$i}：地区名＿$i";
    $data = [];
    $data['type'] = 1;
    $data['trClass'] = 'selection-chiku';
    $data['code'] = $i;
    $data['name'] = $eigyoshoName;
    $data['dataList'] = [];
    for ($k = 0; $k < rand(1, 3); $k++) {
        $tenpoCode = $i . $k . "：店舗名＿" . $i . $k;
        $tmp = [];
        $tmp['type'] = 3;
        $tmp['trClass'] = 'selection-tenpo';
        $tmp['code'] = $i . $k;
        $tmp['name'] = "{$eigyoshoName}　$tenpoCode";
        $data['dataList'][] = $tmp;
    }
    $data['dataCount'] = count($data['dataList']);
    $selectionData[] = $data;
}
?>

<div id="layerContainer_loadLayerMultiple">
    <div class="flexbox-space-between">
        <div class="title-main">休日・追加配送・締時間設定</div>
        <div>
            <div id="actionCloseLayer_loadLayerMultiple" class="layer-closer-1 layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <?php /*▼▼▼ メッセージ表示ブロック ▼▼▼*/ ?>
    <div id="messageContainer_loadLayerMultiple" class="display-none">
        <div class="flexbox-center">
            <span id="messageText_loadLayerMultiple" class="notice-message"></span>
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
                        <?= $this->AspitFood->radio('operation_loadLayer', Tmfb80Define::getOperationList123(), ['val' => Tmfb80Define::OPERATION_HOLIDAY]); ?>
                        <?php /* 更新確認押下のラベル表示用 */ ?>
                        <span class="display-none"></span>
                    </td>
                </tr>
                </tbody>
            </table>
            <table class="layer-operation-table criteria-table">
                <tbody>
                <tr>
                    <td class="criteria-cell-label">配送パターン名</td>
                    <td>
                        <?php /* TODO ダミーデータをべた書き */ ?>
                        <?= $this->AspitFood->select('haisouPattern_loadLayer', ['0' => '基本配送'], ['id' => '', 'class' => 'width-full']) ?>
                        <?php /* 更新確認押下のラベル表示用 */ ?>
                        <span class="display-none"></span>
                    </td>
                </tr>
                <tr class="operation-holiday display-none">
                    <td class="criteria-cell-label">休日期間</td>
                    <td>
                        <?php /* TODO ダミーデータをべた書き */ ?>
                        選択日から
                        <?= $this->AspitFood->select('holiday_loadLayer', ['1' => '1日間']); ?>
                        <?php /* 更新確認押下のラベル表示用 */ ?>
                        <span class="display-none"></span>
                    </td>
                </tr>
                <tr class="operation-lead-time display-none">
                    <td class="criteria-cell-label">リードタイム</td>
                    <td>
                        <?php /* TODO ダミーデータをべた書き */ ?>
                        <?= $this->AspitFood->select('leadTime_loadLayer', ['14' => '14日前']); ?>
                        <?php /* 更新確認押下のラベル表示用 */ ?>
                        <span class="display-none"></span>
                    </td>
                </tr>
                <tr class="operation-shime-time display-none">
                    <td class="criteria-cell-label">締時間</td>
                    <td>
                        <?php /* TODO ダミーデータをべた書き */ ?>
                        <?= $this->AspitFood->select('shimeTime_loadLayer', ['00:00' => '24:00(00:00)']); ?>
                        <?php /* 更新確認押下のラベル表示用 */ ?>
                        <span class="display-none"></span>
                    </td>
                </tr>
                </tbody>
            </table>
            <div class="message-operation-haisou">
                <p>※基本の締時間を使用する場合は、空白で設定してください。</p>
                <p>※締の対象納品日の最大日数は、4週間(28日)となっております。</p>
            </div>

            <div class="flexbox-space-between">
                <?php /* ▼▼▼ 設定対象選択領域 ▼▼▼ */ ?>
                <div id="selectionArea_loadLayerMultiple">
                    <?php /* 凡例 */ ?>
                    <div class="sample-selection-grid-layout">
                        <div class="sample-color sample-selection-chiku"></div>
                        <div>：地区</div>
                        <div class="sample-color sample-selection-tenpo"></div>
                        <div>：店舗</div>
                    </div>
                    <div id="selectionCheckingArea_loadLayerMultiple" class="flexbox-flex-start">
                        <div id="actionCheckSelection_loadLayerMultiple" class="toggle-checkbox-button text-button">全選択</div>
                        <div id="actionUncheckSelection_loadLayerMultiple" class="toggle-checkbox-button text-button">全選択解除</div>
                    </div>
                    <table id="selectionFilterTable_loadLayerMultiple" class="layer-selection-table criteria-table">
                        <tbody>
                        <tr>
                            <td class="criteria-cell-label">表示区分</td>
                            <td>
                                <?php /* TODO ダミーデータをべた書き */ ?>
                                <?= $this->AspitFood->radio('selectionFilter', Tmfb80Define::getSelectionFilterList(), ['val' => Tmfb80Define::SELECTION_FILTER_ALL]); ?>
                            </td>
                        </tr>
                        </tbody>
                    </table>

                    <?php /* ★ load_selection.ctp ロード ★ */ ?>
                    <div id="selectionContainer_loadLayerMultiple"></div>

                    <table id="selectedCountTable_loadLayerMultiple" class="layer-selection-table criteria-table display-none">
                        <tbody>
                        <tr>
                            <td class="criteria-cell-label">更新件数</td>
                            <td><span></span>件</td>
                        </tr>
                        </tbody>
                    </table>
                    <table id="selectedListTable_loadLayerMultiple" class="criteria-table display-none">
                        <tbody>
                        <?php /* 更新確認押下時、チェックした設定対象をココに追加する */ ?>
                        </tbody>
                    </table>
                </div>
                <?php /* ▲▲▲ 設定対象選択領域 ▲▲▲ */ ?>

                <?php /* ▼▼▼ カレンダー領域 ▼▼▼ */ ?>
                <div id="calenderArea_loadLayerMultiple">
                    <span>【カレンダー内の情報説明】</span>
                    <div class="sample-calender-grid-layout">
                        <div class="sample-color sample-calender-check"></div>
                        <div>：日付を選択時に背景色が変更されます。</div>
                        <div class="sample-color sample-calender-haisou"></div>
                        <div>：<span>臨時に配送可能に設定</span>している場合に表示されます。</div>
                        <div class="sample-color sample-calender-shime-time"></div>
                        <div>：<span>締時間のみ設定</span>している場合に表示されます。</div>
                        <div class="sample-color sample-calender-holiday"></div>
                        <div>：<span>臨時に休日設定</span>している場合に表示されます。</div>
                        <div></div><?php //行間空け用要素 ?>
                        <div></div><?php //行間空け用要素 ?>
                        <div class="sample-color sample-calender-public-holiday"></div>
                        <div>：<span>祝日</span>は背景色が日曜と同等になります。</div>
                    </div>
                    <div id="calenderPagingArea_loadLayerMultiple" class="flexbox-space-between">
                        <div class="flexbox-flex-start">
                            <div id="actionPagingPrev6_loadLayerMultiple" class="calender-paging-button text-button">≪ 6週前へ</div>
                            <div id="actionPagingPrev1_loadLayerMultiple" class="calender-paging-button text-button">< 1週前へ</div>
                        </div>
                        <div class="flexbox-center">
                            <div id="actionCheckCalender_loadLayerMultiple" class="toggle-checkbox-button text-button">全選択</div>
                            <div id="actionUncheckCalender_loadLayerMultiple" class="toggle-checkbox-button text-button">全選択解除</div>
                        </div>
                        <div class="flexbox-flex-end">
                            <div id="actionPagingNext1_loadLayerMultiple" class="calender-paging-button text-button">1週後へ ></div>
                            <div id="actionPagingNext6_loadLayerMultiple" class="calender-paging-button text-button">6週後へ ≫</div>
                        </div>
                    </div>

                    <?php /* ★ load_calender.ctp ロード ★ */ ?>
                    <div id="calenderContainer_loadLayerMultiple"></div>

                </div>
                <?php /* ▲▲▲ カレンダー領域 ▲▲▲ */ ?>
            </div>

            <div class="layer-bottom-container flexbox-center">
                <div id="actionConfirm_loadLayerMultiple" class="text-button command-important command-button">
                    更新確認
                </div>
                <div id="actionBack_loadLayerMultiple" class="text-button command-button display-none">
                    戻る
                </div>
                <div id="actionUpdate_loadLayerMultiple" class="text-button command-important command-button display-none">
                    更新
                </div>
            </div>
        </div>
        <?php foreach ($requestData['chiku'] as $code): ?>
            <?= $this->AspitFood->hidden('chiku[]', ['val' => $code]) ?>
        <?php endforeach; ?>
        <?= $this->AspitFood->hidden('kigyo', ['val' => $requestData['kigyo']]) ?>
        <?php foreach ($requestData['tenpo'] as $code): ?>
            <?= $this->AspitFood->hidden('tenpo[]', ['val' => $code]) ?>
        <?php endforeach; ?>
        <?= $this->AspitFood->hidden('modifiedTargetDate', ['id' => 'modifiedTargetDate_loadLayerMultiple', 'val' => $requestData['modifiedTargetDate']]) ?>
        <?= $this->AspitFood->formEnd(); ?>
    <?php endif; ?>
</div>
<input type="hidden" id="resultCode_loadLayerMultiple" value="<?= h($resultCode) ?>"/>
