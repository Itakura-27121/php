<?php
//インポート
use App\Common\Item\PagingItem;
use App\View\AspitFoodView;

/**
 * 「商品情報条件設定」のULパターン内容設定のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $requestData
 * @var PagingItem    $pagingData
 * @version  Rev 23.9.26  V2A9-98食の安心情報サービス　リニューアル 新規作成 by 徳永
 */
?>
<div class="buttonArea flexbox-space-between">
    <div class="normal-button text-button">戻る</div>
</div>
<?= $this->AspitFood->formCreate(NULL, ['id' => 'setForm', 'type' => 'post']); ?>
<table id="patternTable" class="criteria-table">
    <tr>
        <td class="criteria-cell-label">パターン名</td>
        <td><?= $this->AspitFood->text('name', 30, ['class' => 'width-full', 'val' => ""]); ?></td>
    </tr>
</table>
<?= $this->AspitFood->formEnd(); ?>
<input type="hidden" id="resultCode_loadSetUlPattern" value="<?= h($resultCode) ?>"/>

