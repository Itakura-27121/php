<?php

use App\View\AspitFoodView;

/**
 * ・Viewクラス
 * @var AspitFoodView $this 本当はAjaxViewだがAspitFoodHelperをloadしているので。
 * ・コントローラーで設定したView変数
 * @var array         $data
 */
$this->loadHelper('AspitFood');
?>
<div id="configurePdfLayer">
    <div class="flexbox-flex-end">
        <div>
            <div class="layer-closer-1 layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <div class="layer-title-container flexbox-flex-start">
        <div class="title-main">帳票設定</div>
    </div>
    <?= $this->Form->create(null, ['id' => 'formConfigurePdf', 'url' => '/food/api/configurePdf/update', 'type' => 'post']); ?>
    <?= $this->AspitFood->hidden('configurePdf_kigyoCode', ['val' => $data['kigyoCode']]); ?>
    <?= $this->AspitFood->hidden('configurePdf_userId', ['val' => $data['userId']]); ?>
    <?= $this->AspitFood->hidden('configurePdf_programId', ['val' => $data['programId']]); ?>
    <table class="search-layer-criteria-table">
        <tr>
            <td class="criteria-cell-label">
                <label>ページ番号</label>
            </td>
            <td>
                <?= $this->AspitFood->radio('configurePdf_formatPage', ['0' => '無し', '1' => 'n', '2' => 'n/m'], ['val' => $data['formatPage']]) ?>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                <label>出力日付</label>
            </td>
            <td>
                <?= $this->AspitFood->radio('configurePdf_formatDate', ['0' => '無し', '1' => 'yyyy/mm/dd', '2' => 'yy/mm/dd', '3' => 'yyyy年mm月dd日', '4' => 'yy年mm月dd日'], ['val' => $data['formatDate']]) ?>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                <label>出力時刻</label>
            </td>
            <td>
                <?= $this->AspitFood->radio('configurePdf_formatTime', ['0' => '無し', '1' => 'hh24:mm', '2' => 'AM/PM hh:mm'], ['val' => $data['formatTime']]) ?>
            </td>
        </tr>
    </table>
    <div class="flexbox-space-between">
        <div id="configurePdf_actionClear" class="clear-layer-criteria-button text-button">
            クリア
        </div>
        <div id="configurePdf_actionUpdate" class="request-layer-action-button text-button">
            設定
        </div>
    </div>
    <?= $this->Form->end(); ?>
</div>
