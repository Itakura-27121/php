<?php
//インポート
use App\View\AspitFoodView;

/**
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var mixed[]       $meisaiFormData
 */
?>

<?php /* TODO: 通常は明細表示するところだが、テスト用画面なので引き継ぐ情報を可視化しておく */ ?>
<table id="criteriaTable" class="criteria-table">
    <tr>
        <td class="criteria-cell-label">
            数値
        </td>
        <td>
            <span><?= h($meisaiFormData['numberValue']) ?></span>
        </td>
    </tr>
    <tr>
        <td class="criteria-cell-label">
            文字列
        </td>
        <td>
            <span><?= h($meisaiFormData['textValue']) ?></span>
        </td>
    </tr>
    <tr>
        <td class="criteria-cell-label">
            ブール値
        </td>
        <td>
            <span><?= h($meisaiFormData['boolValue']) ?></span>
        </td>
    </tr>
</table>


<div class="flexbox-center">
    <div id="actionPageMove" class="request-action-button text-button">
        画面遷移
    </div>
</div>

<?php /* TODO: 画面２への遷移の為のフォーム。「moveFrom」と「criteriaJson」は必須。フォームは遷移先毎に用意したほうが良い */ ?>
<?= $this->AspitFood->formCreate(NULL, ['id' => 'pageMoveToTest2Form', 'type' => 'post', 'url' => '/food/xxx03test/pageMoveTest2']); ?>
<?= $this->AspitFood->hidden('moveFrom', ['val' => 'pageMoveTest1']); ?>
<?= $this->AspitFood->hidden('criteriaJson', ['val' => json_encode($meisaiFormData)]); ?>
<?= $this->AspitFood->hidden('numberValue', ['val' => $meisaiFormData['numberValue']]); ?>
<?= $this->AspitFood->hidden('textValue', ['val' => $meisaiFormData['textValue']]); ?>
<?= $this->AspitFood->hidden('boolValue', ['val' => $meisaiFormData['boolValue']]); ?>
<?= $this->AspitFood->formEnd(); ?>
