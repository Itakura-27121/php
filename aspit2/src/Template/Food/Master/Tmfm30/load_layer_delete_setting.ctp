<?php
//インポート
use App\View\AspitFoodView;

/**
 *   「食材マスタ削除条件設定」の削除条件設定レイヤーのCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var String        $resultMessage
 * @var int           $usingCount
 * @var array         $resultList
 * @var array         $requestData
 * @var array         $deletePlanMonthCountList
 * @var array         $deleteReprieveMonthCountList
 * @version  Rev 22.6.1   V2A9-104 食材マスタ自動削除プログラム構築（s-859） by 横尾
 * @version  Rev 23.2.14   V2A9-104 食材マスタ自動削除プログラム構築（s-859） by 川上
 */
?>

<div id="layerContainer_loadLayerDeleteSettingControl">

    <div class="flexbox-space-between">
        <div class="title-main">削除条件設定</div>
        <div>
            <div id="actionCloseLayer_loadLayerDeleteSettingControl"
                 class="layer-closer-1 layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <br/>
    <?php /*▼▼▼ メッセージ表示ブロック ▼▼▼*/ ?>
    <div id="messageContainer_loadLayerDeleteSettingControl" class="display-none">
        <div class="flexbox-center">
            <span id="messageText_loadLayerDeleteSettingControl" class="notice-message"></span>
        </div>
    </div>
    <?php /*▼▼▼ フォーム要素本体ブロック ▼▼▼*/ ?>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'layerFormDeleteSetting', 'type' => 'post']); ?>

    <div id="detailArea_loadLayerDeleteSettingControl">

        <table id="header_loadLayerDeleteSetting" class="criteria-table">
            <tr>
                <td class="criteria-cell-label table-cell-center" colspan="2">
                    企業仕入先設定
                </td>

            </tr>
            <tr>
                <td class="criteria-cell-label">
                    企業コード
                </td>
                <td colspan="2">
                    <?= h($requestData['kigyoCode']) ?>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    企業名称
                </td>
                <td colspan="2">
                    <?= h($requestData['kigyoName']) ?>
                </td>
            </tr>
            <?php if (h($requestData['shiiresakiCode']) != '0'): ?>
                <tr>
                    <td class="criteria-cell-label">
                        仕入先コード
                    </td>
                    <td colspan="2">
                        <?= h($requestData['shiiresakiCode']) ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">
                        仕入先名称
                    </td>
                    <td colspan="2">
                        <?= h($requestData['shiiresakiName']) ?>
                    </td>
                </tr>
            <?php endif; ?>
        </table>
        <table id="detail_table_loadLayerDeleteSetting" class="criteria-table">

            <tr>
                <td class="criteria-cell-label">
                    削除期間（取扱終了日）
                </td>
                <td colspan="2">
                    <?= $this->AspitFood->select('deletePlanMonthCountUsableDateTo', $deletePlanMonthCountList,
                        ['id' => 'deletePlanMonthCountUsableDateTo', 'class' => 'select_loadLayerDeleteSetting', 'value' => h($requestData['deletePlanMonthCountUsableDateTo']) == '' ? 60 : h($requestData['deletePlanMonthCountUsableDateTo'])]) ?>

                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    削除期間（最終更新日）
                </td>
                <td colspan="2">
                    <?= $this->AspitFood->select('deletePlanMonthCountLastUpdateDate', $deletePlanMonthCountList,
                        ['id' => 'deletePlanMonthCountLastUpdateDate', 'class' => 'select_loadLayerDeleteSetting', 'value' => h($requestData['deletePlanMonthCountLastUpdateDate']) == '' ? 60 : h($requestData['deletePlanMonthCountLastUpdateDate'])]) ?>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    削除猶予期間
                </td>
                <td colspan="2">
                    <?= $this->AspitFood->select('deleteReprieveMonthCount', $deleteReprieveMonthCountList,
                        ['id' => '', 'class' => 'select_loadLayerDeleteSetting', 'value' => h($requestData['deleteReprieveMonthCount']) == '' ? 1 : h($requestData['deleteReprieveMonthCount'])]) ?>

                </td>
            </tr>
        </table>
        <div class="flexbox-flex-end">
            <div class="text-button command-important command-button" id="loadLayer_update">
                更新
            </div>
            <?php if (h($requestData['deletePlanMonthCountUsableDateTo']) != '' || h($requestData['deletePlanMonthCountLastUpdateDate']) != '' || h($requestData['deleteReprieveMonthCount']) != '') { ?>
                <div class="text-button command-button"
                     id="loadLayer_delete">
                    削除
                </div>
            <?php } ?>
        </div>
    </div>
    <?= $this->AspitFood->formEnd(); ?>
    <input type="hidden" id="resultCode_loadLayerDeleteSettingControl" value="<?= h($resultMessage) ?>"/>
    <input type="hidden" id="layerFormDeleteSetting_kigyoCode"
           value="<?= h($requestData['kigyoCode']) ?>"/>
    <input type="hidden" id="layerFormDeleteSetting_shiiresakiCode"
           value="<?= h($requestData['shiiresakiCode']) ?>"/>

