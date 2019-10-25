<?php
//インポート
use App\Common\Item\PagingItem;
use App\View\AspitFoodView;

/**
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $meisaiData
 * @var array         $meisaiFormData
 * @version  Rev 19.3.13   No.17_089 勤怠大改修PJ_3次（s-682） 新規作成 by 力久
 */
?>

<?= $this->AspitFood->formCreate(NULL, ['id' => 'meisaiForm', 'type' => 'post']); ?>
<div id="detailArea_loadPaidHolidayAddPatternMeisai">
    <table id="detailTable_loadPaidHolidayAddPatternMeisai" class="detail-table">
        <thead>
        <tr>
            <td id="labelPatternCode_loadPaidHolidayAddPatternMeisai">パターンコード</td>
            <td id="labelPatternName_loadPaidHolidayAddPatternMeisai">パターン名</td>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($meisaiData as $key => $row): ?>
            <?php if ($row['有給ﾊﾟﾀｰﾝCD'] === '-2'): ?>
                <tr>
                    <td class="left-text" colspan="2">
                        <span class="link-text patternName"><?= h($row['企業設定区分対象'] . $row['有給ﾊﾟﾀｰﾝ名称']) ?></span>
                        <?= $this->AspitFood->hidden('patternCode_' . $key, ['class' => 'patternCode', 'val' => $row['有給ﾊﾟﾀｰﾝCD']]); ?>
                        <?= $this->AspitFood->hidden('kigyoSettingKubun_' . $key, ['class' => 'kigyoSettingKubun', 'val' => $row['企業設定区分']]); ?>
                    </td>
                </tr>
            <?php else: ?>
                <tr>
                    <td class="table-cell-right">
                        <span><?= h($row['有給ﾊﾟﾀｰﾝCD']) ?></span>
                    </td>
                    <td class="left-text">
                        <span class="link-text patternName"><?= h($row['有給ﾊﾟﾀｰﾝ名称']) ?></span>
                        <?= $this->AspitFood->hidden('patternCode_' . $key, ['class' => 'patternCode', 'val' => $row['有給ﾊﾟﾀｰﾝCD']]); ?>
                        <?= $this->AspitFood->hidden('kigyoSettingKubun_' . $key, ['class' => 'kigyoSettingKubun', 'val' => $row['企業設定区分']]); ?>
                    </td>
                </tr>
            <?php endif ?>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php /*▼▼▼ 検索時のパラメータ ▼▼▼*/ ?>
<?php /*▲▲▲ 検索時のパラメータ ▲▲▲*/ ?>
<input type="hidden" name="createDateTime" value="<?= h($meisaiFormData['createDateTime']) ?>"/>

<?= $this->AspitFood->hidden('detailCount', ['val' => count($meisaiData)]); ?>
<?= $this->AspitFood->formEnd(); ?>
<input type="hidden" id="resultCode_loadPaidHolidayAddPatternMeisai" value="<?= h($resultCode) ?>"/>

