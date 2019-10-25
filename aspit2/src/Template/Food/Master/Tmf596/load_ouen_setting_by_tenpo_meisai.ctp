<?php
//インポート
use App\View\AspitFoodView;

/**
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $meisaiFormData
 * @var string        $ownTenpoCode
 * @var string        $allTenpoOuenFlag
 * @version  Rev 18.8.3   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
?>

<?= $this->AspitFood->formCreate(NULL, ['id' => 'meisaiForm_loadOuenSettingByTenpoMeisai', 'type' => 'post']); ?>

<div id="messageContainer_load_ouen_setting_by_tenpo_meisai" class="display-none">
    <div class="flexbox-center">
        <span id="messageText_load_ouen_setting_by_tenpo_meisai" class="notice-message"></span>
    </div>
</div>

<?php if($resultCode === CODE_SUCCESSFUL){ ?>
    <div id="paginationArea_loadOuenSettingByTenpoMeisai" class="flexbox-space-between">
    </div>
    <div id="detailArea_loadOuenSettingByTenpoMeisai" class="width-600px">

        <div class="flexbox-space-between right">
            <div class="clear-layer-criteria-button text-button loadOuenSettingByTenpoMeisai_actionAllNotSelect">
                全選択解除
            </div>
        </div>

        <span id="note_loadOuenSettingByTenpoMeisai" class="font_red">
        ※全店舗応援のチェックを外すと、<br>　　検索結果に表示されていない店舗を含む全店舗が応援不可になりますのでご注意ください。
        </span>
        <table id="detailTable_loadOuenSettingByTenpoMeisai" class="ouenSettingMeisaiTable detail-table">
            <thead>
            <tr>
                <td class="name width-200px base-color table-cell-center">店舗名</td>
                <td class="check width-50px base-color table-cell-center">店舗可否</td>
                <td class="width-100px base-color table-cell-center">単価UP設定</td>
            </tr>
            </thead>
            <tbody>
            <tr>
                <td class="name" id="all-ouen-select-background-color_tenpo">
                    全店舗応援
                </td>
                <td class="cell_center check center" id="all-ouen-select-background-color_tenpo_check">
                    <?= $this->AspitFood->checkbox('ouenFlag_All', ['id' => 'ouenFlag_All', 'checked' => $allTenpoOuenFlag]) ?>
                    <input type="hidden" class="line-number" value="0">
                </td>
                <td id="all-ouen-select-background-color_tanka"></td>
            </tr>
            <?php foreach ($meisaiFormData as $key => $row): ?>
                <tr>
                    <td class="name">
                        　　<?= h($row['応援先店舗名称']) ?>
                    </td>
                    <td class="check center">
                        <?= $this->AspitFood->checkbox('ouenFlagCheck_' . (string)($key + 1), ['id' => 'ouenFlagCheck_' . (string)($key + 1), 'class' => 'check ouenFlag', 'checked' => $row['応援可否設定フラグ']]); ?>
                        <input type="hidden" class="line-number" value="<?= h((string)($key + 1)) ?>">
                    </td>
                    <td class="center">
                        <?= $this->AspitFood->text('tankaUpSetting_' . (string)($key + 1), 6, ['class' => 'numeric-8 tankaUpSetting', 'value' => h($row['単価UP設定区分'] === '0' ? $row['単価UP加算係数'] : $row['単価UP乗算係数'])]); ?>
                        <?= $this->AspitFood->select('tankaUpSettingKubun_' . (string)($key + 1), ['0' => '円UP', '1' => '％UP'], ['val' => $row['単価UP設定区分'], 'class' => 'tankaUpSettingKubun']); ?>
                        <input type="hidden" id="tenpoCode_<?= h((string)($key + 1)) ?>"
                               value="<?= h($row['応援先店舗CD']) ?>"/>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>

        <div class="flexbox-space-between right">
            <div class="clear-layer-criteria-button text-button loadOuenSettingByTenpoMeisai_actionAllNotSelect">
                全選択解除
            </div>
        </div>
    </div>

<?php } ?>

<?php /*▼▼▼ 検索時のパラメータ ▼▼▼*/ ?>
<input type="hidden" id="record-count" value="<?= h(count($meisaiFormData)) ?>"/>
<input type="hidden" id="tenpoCode_loadOuenSettingByTenpoMeisai" value="<?= h($ownTenpoCode) ?>"/>
<input type="hidden" id="resultCode_loadOuenSettingByTenpoMeisai" value="<?= h($resultCode) ?>"/>
<?php /*▲▲▲ 検索時のパラメータ ▲▲▲*/ ?>

<?= $this->AspitFood->formEnd(); ?>

