<?php
//インポート
use App\View\AspitFoodView;

/**
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var String        $resultMessage
 * @var int           $usingCount
 * @var array         $resultList
 * @var mixed[]       $deletePeriodList
 * @var mixed[]       $deleteYuyoList
 * @version  Rev 18.8.3   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
?>

<div id="layerContainer_loadLayerTimeRecorderInputControl">

    <div class="flexbox-space-between">
        <div class="title-main">削除条件設定</div>
        <div>
            <div id="actionCloseLayer_loadLayerTimeRecorderInputControl"
                 class="layer-closer-1 layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>

    <?php /*▼▼▼ メッセージ表示ブロック ▼▼▼*/ ?>
    <div id="messageContainer_loadLayerTimeRecorderInputControl" class="display-none">
        <div class="flexbox-center">
            <span id="messageText_loadLayerTimeRecorderInputControl" class="notice-message"></span>
        </div>
    </div>
    <?php /*▼▼▼ フォーム要素本体ブロック ▼▼▼*/ ?>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'layerFormDeleteSetting', 'type' => 'post']); ?>

    <div id="detailArea_loadLayerTimeRecorderInputControl">

        <br/>
        <br/>

        <table id="header_loadLayerDeleteSetting" class="criteria-table">
            <tr>
                <td class="criteria-cell-label" colspan="2">
                    企業仕入先設定
                </td>

            </tr>
            <tr>
                <td class="criteria-cell-label">
                    企業コード
                </td>
                <td colspan="2">
                    <?= h($requestData['kigyoCode']) ?>
                    <input type="hidden" id="layerFormDeleteSetting_kigyoCode"
                           value="<?= h($requestData['kigyoCode']) ?>"/>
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

            <tr>
                <td class="criteria-cell-label">
                    仕入先コード
                </td>
                <td colspan="2">
                    <?= h($requestData['shiiresakiCode']) ?>
                    <input type="hidden" id="layerFormDeleteSetting_shiiresakiCode"
                           value="<?= h($requestData['shiiresakiCode']) ?>"/>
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
        </table>
        <br/>
        <table id="detail_table_loadLayerDeleteSetting" class="criteria-table">

            <tr>
                <td class="criteria-cell-label">
                    削除期間（取扱終了日）
                </td>
                <td colspan="2">
                    <?= $this->AspitFood->select('toriatsukaiEndDay', $deletePeriodList,
                        ['id' => '', 'class' => 'width-full', 'value' => h($requestData['toriatsukaiEndDay']) == '' ? 60 : h($requestData['toriatsukaiEndDay'])]) ?>

                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    削除期間（最終更新日）
                </td>
                <td colspan="2">
                    <?= $this->AspitFood->select('lastUpdateDay', $deletePeriodList,
                        ['id' => '', 'class' => 'width-full', 'value' => h($requestData['lastUpdateDay']) == '' ? 60 : h($requestData['lastUpdateDay'])]) ?>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    削除猶予期間
                </td>
                <td colspan="2">
                    <?= $this->AspitFood->select('yuuyoKikan', $deleteYuyoList,
                        ['id' => '', 'class' => 'width-full', 'value' => h($requestData['yuuyoKikan']) == '' ? 1 : h($requestData['yuuyoKikan'])]) ?>

                </td>
            </tr>
        </table>
        <div class="flexbox-flex-end">
            <?php if (h($requestData['toriatsukaiEndDay']) != '' || h($requestData['lastUpdateDay']) != '' || h($requestData['yuuyoKikan']) != '') { ?>
                <div class="text-button command-important command-button"
                     id="loadLayer_delete">
                    削除
                </div>
            <?php } ?>
            <div class="text-button command-important command-button" id="loadLayer_update">
                更新
            </div>
        </div>
    </div>
    <?= $this->AspitFood->formEnd(); ?>
    <input type="hidden" id="resultCode_loadLayerTimeRecorderInputControl" value="<?= h($resultMessage) ?>"/>

