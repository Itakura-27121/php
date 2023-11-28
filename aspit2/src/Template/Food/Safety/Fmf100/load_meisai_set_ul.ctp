<?php
//インポート
use App\View\AspitFoodView;

/**
 * 「商品情報条件設定」のULパターン内容設定のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $requestData
 * @var array[]       $setFormData
 * @var array         $patternData
 *
 * @version  Rev 23.9.26  V2A9-98食の安心情報サービス　リニューアル 新規作成 by 徳永
 */
?>
<?= $this->AspitFood->formCreate(NULL, ['id' => 'setForm', 'type' => 'post']); ?>
<?= $this->AspitFood->hidden('patternId', ["value" => $requestData['patternId']]); ?>
<?= $this->AspitFood->hidden('createDateTime', ["value" => $requestData['createDataTime']]); ?>
<?= $this->AspitFood->hidden('shohin', ["value" => $patternData['商品情報ﾌｧｲﾙ名']]); ?>
<?= $this->AspitFood->hidden('itf', ["value" => $patternData['ITF情報ﾌｧｲﾙ名']]); ?>
<?= $this->AspitFood->hidden('breakdown', ["value" => $patternData['内訳情報ﾌｧｲﾙ名']]); ?>
<?= $this->AspitFood->hidden('attached', ["value" => $patternData['画像添付ﾌｧｲﾙ情報ﾌｧｲﾙ名']]); ?>
<?= $this->AspitFood->hidden('shokuzai', ["value" => $patternData['食材情報ﾌｧｲﾙ名']]); ?>
<div class="buttonArea">
    <div id="backToSelectPattern" class="normal-button text-button">戻る</div>
</div>
<table id="criteriaTable" class="criteria-table">
    <tr>
        <td class="criteria-cell-label">パターン名</td>
        <td><?= $this->AspitFood->text('patternName', 50, ['value' => h($patternData['ﾊﾟﾀｰﾝ名'])]); ?></td>
    </tr>
</table>
<div class="buttonArea">
    <div id="backToSelectPattern_bottom" class="normal-button text-button">戻る</div>
</div>
<?= $this->AspitFood->formEnd(); ?>

<input type="hidden" id="resultCode_loadMeisaiSetUl" value="<?= h($resultCode) ?>"/>

