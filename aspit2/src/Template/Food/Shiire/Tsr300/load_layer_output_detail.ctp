<?php
//インポート
use App\Common\Enum\UserType;
use App\View\AspitFoodView;

/**
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var string        $workComType
 * @var int           $resultCode
 * @var String        $resultMessage
 * @var int           $kubunCount
 * @var array         $selectRecordList
 * @var array         $outputListData
 */

?>

<div id="layerContainer_loadLayerOutputDetail">
    <div class="flexbox-space-between">
        <div class="title-main">出力対象</div>
        <div id="actionCloseLayer_loadLayerOutputDetail" class="layer-closer-2 toggle-criteria-button text-button">
            閉じる
        </div>
    </div>
    <?php /*▼▼▼ メッセージ表示ブロック ▼▼▼*/ ?>
    <div id="messageContainer_loadLayerOutputDetail" class="display-none">
        <div class="flexbox-center">
            <span id="messageText_loadLayerOutputDetail" class="notice-message error-message"></span>
        </div>
    </div>
    <?php /*▼▼▼ フォーム要素本体ブロック ▼▼▼*/ ?>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'layerForm_loadLayerOutputDetail', 'type' => 'post']); ?>
    <div id="detailArea_loadLayerOutputDetail">
        <div class="flexbox-flex-start">
            <div class="margin-right-20px">納品日：<?= h($outputListData[0]['選択納品日'])?></div>
            <?php if($workComType !== UserType::SHIIRE):?>
                <div>
                    <?php if($outputListData[0]['選択未締めデータ表示フラグ'] === '1') :?>
                        （発注締め前のデータも含む）
                    <?php else :?>
                        （発注締め前のデータは含まない）
                    <?php endif; ?>
                </div>
            <?php endif ?>
        </div>
        <div class="flexbox-flex-start">
            <?php if($workComType === UserType::SHIIRE):?>
                <div class="margin-right-60px">企業名：<?= h($outputListData[0]['選択企業名'])?></div>
            <?php endif ?>
            <?php if($workComType !== UserType::TENPO):?>
                <div class="margin-right-60px">店舗名：<?= h($outputListData[0]['選択店舗名'])?></div>
            <?php endif ?>
            <div class="margin-right-60px">部門名：<?= h($outputListData[0]['選択部門名'])?></div>
            <?php if($workComType !== UserType::SHIIRE):?>
                <div>仕入先名：<?= h($outputListData[0]['選択仕入先名'])?></div>
            <?php endif ?>
        </div>
        <table id="detailTable_loadLayerOutputDetail" class="detail-table margin-top-5px">
            <thead id="detailTableThead_loadLayerOutputDetail">
                <tr>
                    <?php if($workComType === UserType::SHIIRE):?>
                        <td rowspan="2" class="width-auto"><div>企業名</div></td>
                    <?php endif ?>
                    <?php if($workComType !== UserType::TENPO):?>
                        <td rowspan="2" class="width-auto"><div>店舗名</div></td>
                    <?php endif ?>
                    <?php if($selectRecordList['使用日利用区分'] <> 0):?>
                        <td rowspan="2" class="width-65px"><div id="">使用日</div></td>
                    <?php endif ?>
                    <?php if($selectRecordList['検収記録表_利用区分'] > 0):?>
                        <td rowspan="2" class="width-70px"><div>検収記録表</div></td>
                    <?php endif ?>
                    <?php if($kubunCount > 1):?>
                        <td colspan="<?= $kubunCount ?>"><div>検収記録表兼納品書</div></td>
                        <?php if($workComType === UserType::SHIIRE && $selectRecordList['納品明細書単票_利用区分'] > 0):?>
                            <td rowspan="2" class="width-70px"><div class="word-break-keep-all">納品明細書 （単票）</div></td>
                        <?php endif ?>
                        <?php if($workComType === UserType::SHIIRE && $selectRecordList['納品明細書4伝票_利用区分'] > 0):?>
                            <td rowspan="2" class="width-70px"><div class="word-break-keep-all">納品明細書 （４伝票）</div></td>
                        <?php endif ?>
                    <?php endif ?>
                </tr>
                <tr>
                    <?php if($selectRecordList['検収記録表兼納品書_利用区分'] > 0):?>
                        <td class="width-70px"><div class="center-text word-break-keep-all">検収記録表 兼納品書</div></td>
                    <?php endif ?>
                    <?php if($selectRecordList['検収記録表兼納品書_全部門_利用区分'] > 0):?>
                        <td class="width-70px"><div class="center-text word-break-keep-all">検収記録表 （全部門）</div></td>
                    <?php endif ?>
                    <?php if($selectRecordList['検収記録表兼納品書_納品書_利用区分'] > 0):?>
                        <td class="width-70px"><div class="center-text">納品書</div></td>
                    <?php endif ?>
                    <?php if(!($kubunCount > 1)):?>
                        <?php if($workComType === UserType::SHIIRE && $selectRecordList['納品明細書単票_利用区分'] > 0):?>
                            <td class="width-70px"><div class="word-break-keep-all">納品明細書 （単票）</div></td>
                        <?php endif ?>
                        <?php if($workComType === UserType::SHIIRE && $selectRecordList['納品明細書4伝票_利用区分'] > 0):?>
                            <td class="width-70px"><div class="word-break-keep-all">納品明細書 （４伝票）</div></td>
                        <?php endif ?>
                    <?php endif ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($outputListData as $key): ?>
                    <tr>
                        <?php if($workComType === UserType::SHIIRE):?>
                            <td class="width-auto"><div class="left-text"><?= h($key['企業名'])?></div></td>
                        <?php endif ?>
                        <?php if($workComType !== UserType::TENPO):?>
                            <td class="width-auto"><div class="left-text width-auto"><?= h($key['店舗名'])?></div></td>
                        <?php endif ?>
                        <?php if($selectRecordList['使用日利用区分'] <> 0):?>
                            <td class="width-65px"><div class="center-text"><?= h($key['使用日'])?></div></td>
                        <?php endif ?>
                        <?php if($selectRecordList['検収記録表_利用区分'] > 0):?>
                            <td class="width-auto"><div class="center-text"><?= h($key['検収記録表データ有無'])?></div></td>
                        <?php endif ?>
                        <?php if($selectRecordList['検収記録表兼納品書_利用区分'] > 0):?>
                            <td class="width-auto"><div class="center-text"><?= h($key['検収記録表兼納品書データ有無'])?></div></td>
                        <?php endif ?>
                        <?php if($selectRecordList['検収記録表兼納品書_全部門_利用区分'] > 0):?>
                            <td class="width-auto"><div class="center-text"><?= h($key['検収記録表兼納品書_全部門データ有無'])?></div></td>
                        <?php endif ?>
                        <?php if($selectRecordList['検収記録表兼納品書_納品書_利用区分'] > 0):?>
                            <td class="width-auto"><div class="center-text"><?= h($key['検収記録表兼納品書_納品書データ有無'])?></div></td>
                        <?php endif ?>
                        <?php if($workComType === UserType::SHIIRE && $selectRecordList['納品明細書単票_利用区分'] > 0):?>
                            <td class="width-auto"><div class="center-text"><?= h($key['納品明細書単票データ有無'])?></div></td>
                        <?php endif ?>
                        <?php if($workComType === UserType::SHIIRE && $selectRecordList['納品明細書4伝票_利用区分'] > 0):?>
                            <td class="width-auto"><div class="center-text"><?= h($key['納品明細書4伝票データ有無'])?></div></td>
                        <?php endif ?>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?= $this->AspitFood->formEnd(); ?>
    <input type="hidden" id="resultCode_loadLayerOutputDetail" value="<?= h($resultCode) ?>"/>
    <input type="hidden" id="resultMessage_loadLayerOutputDetail" value="<?= h($resultMessage) ?>"/>
</div>