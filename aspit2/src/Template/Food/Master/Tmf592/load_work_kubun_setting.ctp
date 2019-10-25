<?php
//インポート
use App\Common\Item\PagingItem;
use App\View\AspitFoodView;

/**
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var PagingItem    $workKubun
 * @var array         $resultList
 * @var array         $kintaiMaster
 * @version  Rev 18.8.3   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
?>

<?= $this->AspitFood->formCreate(NULL, ['id' => 'meisaiForm', 'type' => 'post']); ?>
<div id="detailArea_loadWorkKubunSetting">
    <table id="detailTable_loadWorkKubunSetting" class="detail-table">
        <thead>
        <tr>
            <td class="code">区分</td>
            <td>分類</td>
            <td class="name">勤務区分名<br>(全角10文字まで)</td>
            <td class="name">略称<br>(全角3文字まで)</td>
            <td class="name"><label class="description">UP率
                    <input type="hidden" class="id" value="description_holidayShift"></label>
            </td>
            <td class="name">表示順</td>
        </tr>
        </thead>
        <tbody>
        <?php $maxLineNumber = 0; ?>
        <?php foreach ($resultList as $key => $row): ?>
            <tr>
                <td class="text-right">
                    <?= h($key) ?>
                </td>
                <td>
                    <?php if ($key === 0 || $key === 2) { ?>
                        <?= h($row['分類名称']) ?>
                    <?php } else { ?>
                        <?= $this->AspitFood->select('bunrui_' . $key, $workKubun[$key], ['class' => 'width-full bunrui', 'val' => $row['分類']]); ?>
                    <?php } ?>
                    <input type="hidden" class="line-number" value="<?= h((string)($key)) ?>">
                </td>
                <td>
                    <?= $this->AspitFood->text('workKubunName_' . $key, 20, ['value' => $row['名称']]); ?>
                </td>
                <td>
                    <?= $this->AspitFood->text('workKubunShortName_' . $key, 6, ['value' => $row['略称']]); ?>
                </td>
                <td>
                    <?= $this->AspitFood->text('holidayShiftTankaUp_' . $key, 3, ['class' => 'numeric-3 holidayShiftTankaUp', 'value' => $row['掛率']]); ?>
                    ％
                </td>
                <td>
                    <?= $this->AspitFood->text('displayOrder_' . $key, 2, ['class' => 'numeric-3', 'value' => $row['表示順'] !== '99' ? $row['表示順'] : '']); ?>
                </td>
            </tr>
            <?php $maxLineNumber = $key ?>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php /*▼▼▼ 検索時のパラメータ ▼▼▼*/ ?>
<?= $this->AspitFood->hidden('holidayShiftFlag_loadWorkKubunSetting', ['val' => $kintaiMaster['休日出勤ﾌﾗｸﾞ']]); ?>
<?= $this->AspitFood->hidden('maxLineNumber_loadWorkKubunSetting', ['val' => $maxLineNumber]); ?>
<?php /*▲▲▲ 検索時のパラメータ ▲▲▲*/ ?>

<?= $this->AspitFood->formEnd(); ?>
<?= $this->AspitFood->hidden('resultCode_loadWorkKubunSetting', ['val' => $resultCode]); ?>
