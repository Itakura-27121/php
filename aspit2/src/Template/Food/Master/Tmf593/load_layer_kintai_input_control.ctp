<?php
//インポート
use App\View\AspitFoodView;

/**
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $resultList
 * @var array         $dayList
 * @version  Rev 18.8.3   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
?>

<div id="layerContainer_loadLayerKintaiInputControl">

    <div class="flexbox-space-between">
        <div class="title-main">勤怠入力制御設定</div>
        <div>
            <div id="actionCloseLayer_loadLayerKintaiInputControl"
                 class="layer-closer-1 layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>

    <?php /*▼▼▼ メッセージ表示ブロック ▼▼▼*/ ?>
    <div id="messageContainer_loadLayerKintaiInputControl" class="display-none">
        <div class="flexbox-center">
            <span id="messageText_loadLayerKintaiInputControl" class="notice-message"></span>
        </div>
    </div>
    <?php if ($resultCode === CODE_SUCCESSFUL): ?>
        <?php /*▼▼▼ フォーム要素本体ブロック ▼▼▼*/ ?>
        <?= $this->AspitFood->formCreate(NULL, ['id' => 'layerForm_loadLayerKintaiInputControl', 'type' => 'post']); ?>
        <div id="settingTarget_loadLayerKintaiInputControl" class="width-200px">
            <table class="border-table" id="settingTargetName">
                <tr>
                    <td class="base-color">
                        <span><?= h($resultList['設定対象']) ?></span>
                    </td>
                </tr>
            </table>
        </div>

        <div id="detailArea_loadLayerKintaiInputControl">

            <div id="loadLayerKintaiInputControl_actionClearCriteria" class="clear-layer-criteria-button text-button">
                <?= $this->AspitFood->resetIcon(); ?>入力リセット
            </div>

            <table id="detailTable_loadLayerKintaiInputControl" class="border-table">
                <thead>
                <tr>
                    <td class="base-color">区分</td>
                    <td class="width-300px base-color center-text">社員</td>
                    <td class="width-300px base-color center-text">PA</td>
                </tr>
                </thead>
                <tbody>
                <tr>
                    <td id="headerControlMethod" class="base-color">
                        制御方法
                    </td>
                    <td>
                        <?= $this->AspitFood->radio('controlMethodShain', ['0' => '勤怠締日', '1' => '日数指定', '2' => '日付指定'], ['val' => $resultList['区分_社員'], 'class' => 'controlMethodShain']); ?>
                    </td>
                    <td>
                        <?= $this->AspitFood->radio('controlMethodPA', ['0' => '勤怠締日', '1' => '日数指定', '2' => '日付指定'], ['val' => $resultList['区分_PA'], 'class' => 'controlMethodPA']); ?>
                    </td>
                </tr>
                <?php if($resultList['店舗CD'] !== '0'){ ?>
                    <tr>
                        <td id="headerShimeDay" class="base-color">
                            締日
                        </td>
                        <td class="center-text">
                            <?= h($resultList['締日_社員']) ?>
                        </td>
                        <td class="center-text">
                            <?= h($resultList['締日_PA']) ?>
                        </td>
                    </tr>
                <?php } ?>
                <tr>
                    <td id="headerDetailSetting" class="height-50px base-color">
                        詳細設定
                    </td>
                    <td>
                        <div id="divShimeShain">
                            勤怠締日以前は修正不可
                        </div>
                        <div id="divDayCountShain">
                            <?= $this->AspitFood->select('dayCountMethodShain', $dayList, ['val' => $resultList['日数_社員']]); ?>
                            日以前は修正不可
                        </div>
                        <div id="divDateShain">
                            <?= $this->AspitFood->nengappi('dateMethodShain', $minYear, $maxYear, $resultList['日付_社員'], ['class' => 'fixed-time-select']); ?>
                            <br>以前は修正不可
                        </div>
                    </td>
                    <td>
                        <div id="divShimePA">
                            勤怠締日以前は修正不可
                        </div>
                        <div id="divDayCountPA">
                            <?= $this->AspitFood->select('dayCountMethodPA', $dayList, ['val' => $resultList['日数_PA']]); ?>
                            日以前は修正不可
                        </div>
                        <div id="divDatePA">
                            <?= $this->AspitFood->nengappi('dateMethodPA', $minYear, $maxYear, $resultList['日付_PA'], ['class' => 'fixed-time-select']); ?>
                            <br>以前は修正不可
                        </div>

                    </td>
                </tr
                </tbody>
            </table>
            <br>
            <div class="flexbox-flex-end">
                <?php if($resultList['新規登録フラグ'] !== '1'){ ?>
                <div class="text-button command-important command-button" id="loadLayerKintaiInputControl_delete">
                    削除
                </div>
                <?php } ?>
                <div class="text-button command-important command-button" id="loadLayerKintaiInputControl_update">
                    更新
                </div>
            </div>
        </div>
        <input type="hidden" id="loadLayerKintaiInputControl_tenpoCode" value="<?= h($resultList['店舗CD']) ?>"/>
        <?= $this->AspitFood->formEnd(); ?>
    <?php endif; ?>
    <input type="hidden" id="resultCode_loadLayerKintaiInputControl" value="<?= h($resultCode) ?>"/>
