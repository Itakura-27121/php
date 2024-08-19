<?php
//インポート
use App\Controller\Food\Master\Item\Tmf870Define;
use App\View\AspitFoodView;

/**
 * 「配送・締時間設定(基本)」の配送設定レイヤのCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $requestData
 * @var array         $targetInfo
 * @var array         $parentData
 * @var array         $singleData
 * @var array         $leadTimeList
 * @var array         $pickingList
 * @var array         $shimeTimeList
 * @version  Rev 24.7.4   V2A9-516 配送締め時間設定の簡素化について（s-1231） 新規作成 by 川村
 */
//TODO: 各プログラムでは画面設計に合わせて実装してください。不要な場合はファイルごと削除してください。

//表示情報：通常受注の場合True
$isNormalJuchu = $requestData['juchuType'] === Tmf870Define::JUCHU_TYPE_NORMAL;

?>

<div id="layerContainer_loadLayerHaisou">
    <div class="flexbox-space-between">
        <div class="title-main"><?= h($isNormalJuchu ? '配送設定' : '即受け追加受注設定') ?></div>
        <div>
            <div id="actionCloseLayer_loadLayerHaisou" class="layer-closer-1 layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <?php /*▼▼▼ メッセージ表示ブロック ▼▼▼*/ ?>
    <div id="messageContainer_loadLayerHaisou" class="display-none">
        <div class="flexbox-center">
            <span id="messageText_loadLayerHaisou" class="notice-message"></span>
        </div>
    </div>
    <?php if ($resultCode === CODE_SUCCESSFUL): ?>
        <?php /*▼▼▼ フォーム要素本体ブロック ▼▼▼*/ ?>
        <?= $this->AspitFood->formCreate(NULL, ['id' => 'layerForm_loadLayerHaisou', 'type' => 'post']); ?>
        <div id="detailArea_loadLayerHaisou">
            <div class="flexbox-space-between">
                <table class="target-info-table criteria-table">
                    <tbody>
                    <tr>
                        <td class="criteria-cell-label">企業名</td>
                        <td><?= h($targetInfo['企業名']) ?></td>
                    </tr>
                    <tr>
                        <td class="criteria-cell-label">営業所名</td>
                        <td><?= h($targetInfo['営業所名']) ?></td>
                    </tr>
                    <tr>
                        <td class="criteria-cell-label">店舗名</td>
                        <td><?= h($targetInfo['店舗名']) ?></td>
                    </tr>
                    <tr>
                        <td class="criteria-cell-label">配送パターン名</td>
                        <td><?= h($targetInfo['配送パターン名']) ?></td>
                    </tr>
                    </tbody>
                </table>
                <?= $this->Html->image('Food/tmf870/System.jpg', ['id' => 'img_haisouShimeTimeSystem']) . PHP_EOL; ?>
            </div>
            <table id="parentDetailTable_loadLayerHaisou" class="haisou-shime-time-table detail-table">
                <thead>
                <tr>
                    <td class="header" colspan="8"><?= h("■{$parentData['上位名称']}　設定") ?></td>
                </tr>
                <tr>
                    <td class="header">納品曜日</td>
                    <td class="weekday sunday">日</td>
                    <td class="weekday">月</td>
                    <td class="weekday">火</td>
                    <td class="weekday">水</td>
                    <td class="weekday">木</td>
                    <td class="weekday">金</td>
                    <td class="weekday saturday">土</td>
                </tr>
                </thead>
                <tbody>
                <tr>
                    <td class="label">リードタイム</td>
                    <?php for ($i = 1; $i <= 7; $i++): ?>
                        <?php //リードタイムの曜日部分を締時間に移動させる
                        $leadTime = $leadTimeList[$i][$parentData["納品日$i"]];
                        $pos = mb_strrpos($leadTime, '（');
                        if ($pos !== false) {
                            $str = mb_substr($leadTime, 0, $pos);
                        } else {
                            $str = $leadTime;
                        }
                        $leadTimeText = mb_convert_kana($str, 'n');
                        ?>
                        <td class="weekday"><?= h($leadTimeText) ?></td>
                    <?php endfor; ?>
                </tr>
                <tr>
                    <td class="label">受注曜日・締時間</td>
                    <?php for ($i = 1; $i <= 7; $i++): ?>
                        <?php
                        //リードタイムが指す曜日の締時間を取得
                        $leadTimeWeekday = $parentData["納品日$i"] > -1 ? (($i - 1 - $parentData["納品日$i"] % 7 + 7) % 7) + 1 : $i;
                        //リードタイムの曜日部分を締時間に移動させる
                        $leadTime = $leadTimeList[$i][$parentData["納品日$i"]];
                        $pos = mb_strpos($leadTime, '（');
                        if ($pos !== false) {
                            $str = mb_substr($leadTime, $pos + 1, 1);
                        } else {
                            $str = $leadTime;
                        }
                        $shimeTimeText = empty($leadTime) ? '' : "{$str}　{$shimeTimeList[$parentData["締時間$leadTimeWeekday"]]}";
                        ?>
                        <td class="weekday"><?= h($shimeTimeText) ?></td>
                    <?php endfor; ?>
                </tr>
                <tr>
                    <td class="label">ピッキング日（曜日）</td>
                    <?php for ($i = 1; $i <= 7; $i++): ?>
                        <?php //リードタイムが設定されてない場合、非表示
                        $leadTime = $leadTimeList[$i][$parentData["納品日$i"]];
                        $pickingText = empty($leadTime) ? '' : mb_convert_kana($pickingList[$i][$parentData["ピッキング日$i"]], 'n');
                        ?>
                        <td class="weekday"><?= h($pickingText) ?></td>
                    <?php endfor; ?>
                </tr>
                <?php if ($isNormalJuchu): ?>
                    <tr>
                        <td class="label">特殊休日設定</td>
                        <td colspan="7"><?= h($parentData['配送休日'] ? "{$parentData['配送休日表示']}　が休日設定となります。" : '') ?></td>
                    </tr>
                    <tr>
                        <td class="label">祝祭日休業設定</td>
                        <td><?= h(Tmf870Define::getPublicHolidayList()[$parentData['祝祭日休業設定']]) ?></td>
                        <td class="dummy" colspan="6"></td>
                    </tr>
                <?php endif; ?>
                </tbody>
            </table>
            <div id="parentCopyContainer_loadLayerHaisou" class="flexbox-space-between">
                <?php if ($requestData['isModifyButton']): ?>
                    <div class="parent-copy-notice">
                        ※個別設定を登録します。設定の入力を行い『更新』ボタンにて登録を行って下さい。<br>
                        上位の<?= h($parentData['上位名称']) ?>の設定に準拠する場合は、『個別設定削除』ボタンを押下して下さい。<br>
                        以下の設定情報を元に設定の複写を行う場合は、『複写』ボタンを押下して下さい。
                    </div>
                <?php else: ?>
                    <div id="actionCopyParent_loadLayerHaisou" class="parent-copy-button text-button">
                        <span><?= h($parentData['上位名称']) ?></span>
                        <span>の設定情報を下の個別設定に反映させます</span>
                    </div>
                    <div class="parent-copy-notice">
                        ※個別の設定を行う場合は、以下表の設定項目を入力し、更新ボタンをクリックして下さい。<br>
                        上表の設定を参考に入力を行う場合は、左のボタンをクリックし、設定を反映した後に変更入力を行ってください。
                    </div>
                    <?php /* ▼ 上位設定反映ボタン押下時に使う情報 ▼ */ ?>
                    <?php for ($i = 1; $i <= 7; $i++): ?>
                        <input type="hidden" id="parentLeadTime_<?= h($i) ?>" value="<?= h($parentData["納品日$i"]) ?>"/>
                        <input type="hidden" id="parentPicking_<?= h($i) ?>" value="<?= h($parentData["ピッキング日$i"]) ?>"/>
                    <?php endfor; ?>
                    <?php if ($isNormalJuchu): ?>
                        <input type="hidden" id="parentSpecialHoliday" value="<?= h($parentData["配送休日"]) ?>"/>
                        <input type="hidden" id="parentPublicHoliday" value="<?= h($parentData["祝祭日休業設定"]) ?>"/>
                    <?php endif; ?>
                    <?php /* ▲ 上位設定反映ボタン押下時に使う情報 ▲ */ ?>
                <?php endif; ?>
            </div>
            <div class="flexbox-space-between">
                <table id="sourceDetailTable_loadLayerHaisou" class="detail-table">
                    <thead>
                    <tr>
                        <td>リードタイム</td>
                        <td>ピッキング日</td>
                    </tr>
                    </thead>
                    <tbody>
                    <tr>
                        <td>
                            <?= $this->AspitFood->select('leadTimeSource', $leadTimeList[0], ['class' => 'width-full']); ?>
                        </td>
                        <td>
                            <?= $this->AspitFood->select('pickingSource', $pickingList[0], ['class' => 'width-full']); ?>
                        </td>
                    </tr>
                    </tbody>
                </table>
                <div id="actionCopyAll_loadLayerHaisou" class="all-copy-button text-button">
                    一括反映
                </div>
                <div id="actionReset_loadLayerHaisou" class="reset-criteria-button text-button">
                    <?= $this->AspitFood->resetIcon(); ?>入力リセット
                </div>
            </div>
            <table id="detailTable_loadLayerHaisou" class="haisou-shime-time-table detail-table">
                <thead>
                <tr>
                    <td class="header" colspan="2">納品曜日</td>
                    <td class="weekday sunday">日</td>
                    <td class="weekday">月</td>
                    <td class="weekday">火</td>
                    <td class="weekday">水</td>
                    <td class="weekday">木</td>
                    <td class="weekday">金</td>
                    <td class="weekday saturday">土</td>
                </tr>
                </thead>
                <tbody>
                <tr>
                    <td class="label" colspan="2">リードタイム受注曜日</td>
                    <?php for ($i = 1; $i <= 7; $i++): ?>
                        <td class="weekday">
                            <?= $this->AspitFood->select("leadTime_$i", $leadTimeList[$i],
                                ['val' => $singleData["納品日$i"], 'data-weekday' => $i, 'class' => 'width-full']); ?>
                        </td>
                    <?php endfor; ?>
                </tr>
                <tr>
                    <td class="label" colspan="2">締時間</td>
                    <?php for ($i = 1; $i <= 7; $i++): ?>
                        <td class="weekday"><span id="shimeTimeText_<?= h($i) ?>"></span></td>
                    <?php endfor; ?>
                </tr>
                <tr>
                    <td class="label" colspan="2">ピッキング日（曜日）</td>
                    <?php for ($i = 1; $i <= 7; $i++): ?>
                        <td class="weekday">
                            <?= $this->AspitFood->select("picking_$i", $pickingList[$i], ['val' => $singleData["ピッキング日$i"], 'class' => 'width-full']); ?>
                        </td>
                    <?php endfor; ?>
                </tr>
                <?php if ($isNormalJuchu): ?>
                    <?php foreach ($singleData['配送休日リスト'] as $key => $row): ?>
                        <tr>
                            <?php if ($row['第Ｎ曜日'] === '1'): ?>
                                <td class="label" rowspan="<?= h(count($singleData['配送休日リスト'])) ?>">特殊休日設定</td>
                            <?php endif; ?>
                            <td class="weekday-label"><?= h($row['第Ｎ曜日名']) ?></td>
                            <?php for ($i = 1; $i <= 7; $i++): ?>
                                <td class="weekday">
                                    <?= $this->AspitFood->checkbox("specialHoliday_{$row['第Ｎ曜日']}_$i", ['checked' => $row["配送休日$i"]]); ?>
                                </td>
                            <?php endfor; ?>
                        </tr>
                    <?php endforeach; ?>
                    <tr>
                        <td class="label description" colspan="2">
                            祝祭日休業設定
                            <input type="hidden" class="id" value="description_publicHoliday">
                        </td>
                        <td>
                            <?= $this->AspitFood->radio('publicHoliday', Tmf870Define::getPublicHolidayList(),
                                ['val' => $singleData['祝祭日休業設定']]); ?>
                        </td>
                        <td class="dummy" colspan="6"></td>
                    </tr>
                <?php endif; ?>
                </tbody>
            </table>
            <?php /* ▼ 個別設定の隠し情報 ▼ */ ?>
            <?php for ($i = 1; $i <= 7; $i++): ?>
                <input type="hidden" id="shimeTime_<?= h($i) ?>" value="<?= h($shimeTimeList[$singleData["締時間$i"]]) ?>"/>
            <?php endfor; ?>
            <?php /* ▲ 個別設定の隠し情報 ▲ */ ?>
            <div class="layer-bottom-container flexbox-flex-end">
                <?php if ($requestData['isModifyButton']): ?>
                    <div id="actionCopy_loadLayerHaisou" class="text-button command-button">
                        複写
                    </div>
                    <div id="actionDelete_loadLayerHaisou" class="text-button command-important command-button">
                        個別設定削除
                    </div>
                <?php endif; ?>
                <div id="actionUpdate_loadLayerHaisou" class="text-button command-important command-button">
                    更新
                </div>
            </div>
        </div>
        <?php /* ▼ 明細画面からの引継ぎ情報（ load_layer_shime_time.ctp と同じであること） ▼ */ ?>
        <input type="hidden" name="createDateTime" value="<?= h($requestData['createDateTime']) ?>"/>
        <input type="hidden" name="rowNumber" value="<?= h($requestData['rowNumber']) ?>"/>
        <input type="hidden" name="isModifyButton" value="<?= h($requestData['isModifyButton'] ? 1 : 0) ?>"/>
        <input type="hidden" name="juchuType" value="<?= h($requestData['juchuType']) ?>"/>
        <?php /* ▲ 明細画面からの引継ぎ情報 ▲ */ ?>
        <?= $this->AspitFood->formEnd(); ?>
    <?php endif; ?>
</div>
<input type="hidden" id="resultCode_loadLayerHaisou" value="<?= h($resultCode) ?>"/>
