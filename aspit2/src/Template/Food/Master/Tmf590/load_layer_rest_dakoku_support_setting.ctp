<?php
//インポート
use App\View\AspitFoodView;

/**
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $resultList
 * @var array         $requestData
 * @version  Rev 18.8.3   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
?>

<div id="layerContainer_loadLayerRestDakokuSupportSetting">
    <div class="flexbox-space-between">
        <div class="title-main">休憩打刻支援設定</div>
        <div>
            <div id="actionCloseLayer_loadLayerRestDakokuSupportSetting"
                 class="layer-closer-1 layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>

    <div id="settingTarget_loadLayerRestDakokuSupportSetting">
        <table class="border-table settingTargetName">
            <tr>
                <td class="base-color">
                    <span><?= h($resultList['設定対象名称']) ?></span>
                </td>
            </tr>
        </table>
    </div>

    <br><br>

    <?php /*▼▼▼ メッセージ表示ブロック ▼▼▼*/ ?>
    <div id="messageContainer_loadLayerRestDakokuSupportSetting" class="display-none">
        <div class="flexbox-center">
            <span id="messageText_loadLayerRestDakokuSupportSetting" class="notice-message"></span>
        </div>
    </div>
    <?php if ($resultCode === CODE_SUCCESSFUL): ?>
        <?php /*▼▼▼ フォーム要素本体ブロック ▼▼▼*/ ?>
        <?= $this->AspitFood->formCreate(NULL, ['id' => 'layerForm_loadLayerRestDakokuSupportSetting', 'type' => 'post']); ?>
        <div id="detailArea_loadLayerRestDakokuSupportSetting">
            <table id="detailTable_loadLayerRestDakokuSupportSetting" class="criteria-table">
                <tr>
                    <td class="criteria-cell-label">休憩打刻支援</td>
                    <td>
                        <?= $this->AspitFood->radio('restDakokuSupportExists_loadLayerRestDakokuSupportSetting', ['1' => 'あり', '0' => 'なし'], ['val' => $resultList['休憩打刻区分']]); ?>
                        設定１：
                        <?= $this->AspitFood->select('restDakokuSupportSetting1_loadLayerRestDakokuSupportSetting', $requestData['dakokuSupportList'], ['val' => $resultList['休憩設定時間1']]); ?>
                        分　　
                        設定２：
                        <?= $this->AspitFood->select('restDakokuSupportSetting2_loadLayerRestDakokuSupportSetting', $requestData['dakokuSupportList'], ['val' => $resultList['休憩設定時間2']]); ?>
                        分
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">休憩表示制御</td>
                    <td>
                        <?= $this->AspitFood->radio('restButtonDisplayKubun_loadLayerRestDakokuSupportSetting', ['1' => '休憩開始・終了のみ', '2' => '休憩支援のみ', '3' => '休憩開始終了・支援を併用'], ['val' => $resultList['休憩ﾎﾞﾀﾝ表示区分']]); ?>
                    </td>
                </tr>
            </table>
            休憩時間の端数処理設定：
            <span id="spanRestRoundTime_loadLayerRestDakokuSupportSetting"></span>
            分　
            (現在の選択値)
            <br><span class="font-color-red">※休憩打刻支援を使用して打刻した休憩時間は、<br>基本情報タブの端数処理-休憩時間の設定に基づいて端数処理されます。</span>
            <br>
            <br>
            <div class="flexbox-flex-end">
                <?php if($resultList['休憩打刻支援設定ﾌﾗｸﾞ'] === '1'){?>
                    <div class="text-button command-important command-button" id="delete_loadLayerRestDakokuSupportSetting">
                        削除
                    </div>
                <?php }?>
                <div class="text-button command-important command-button" id="action_loadLayerRestDakokuSupportSetting">
                    保存
                </div>
            </div>
        </div>
        <input type="hidden" id="tenpoCode_loadLayerRestDakokuSupportSetting" value="<?= h($resultList['店舗CD']) ?>"/>
        <input type="hidden" id="gyotaiCode_loadLayerRestDakokuSupportSetting" value="<?= h($resultList['業態CD']) ?>"/>
        <?= $this->AspitFood->formEnd(); ?>
    <?php endif; ?>
    <input type="hidden" id="resultCode_loadLayerRestDakokuSupportSetting" value="<?= h($resultCode) ?>"/>
