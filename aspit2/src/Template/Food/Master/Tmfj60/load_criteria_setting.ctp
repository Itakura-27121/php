<?php
//インポート
use App\View\AspitFoodView;

/**
 * 「パターン設定」のパターン設定画面（ステップ４）のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $meisaiFormData
 * @var string        $criteriaTenpo
 * @version  Rev 25.2.5   V2A9-1011 売上報告メールの機能追加（s-1302） 新規作成 by 川上
 */
?>

<div id="detailArea_loadCriteriaSetting">
    <div class="flexbox-space-between">
        <div>
            <div id="backToStep3" class="reset-criteria-button text-button action-text-button backToStep3">
                戻る
            </div>
        </div>
        <div>
        </div>
    </div>
    <div id="actionResetCriteria" class="reset-criteria-button text-button">
        <?= $this->AspitFood->resetIcon(); ?>入力リセット
    </div>
    <div class="criteria-group-header">
        売上報告メール抽出条件
    </div>
    <div class="criteria-group-content">
        <table id="criteriaTable" class="criteria-table criteria-setting-table">
            <tr class="hide-for-kubun-4">
                <td class="criteria-cell-label-search" id="idTenpoSearch">
                    店舗名<?= $this->AspitFood->loupeIcon(); ?>
                </td>
                <td>
                    <?= $this->AspitFood->select('tenpo', [], ['class' => 'width-full', 'size' => '4', 'multiple' => 'true']); ?>
                    <?= $this->AspitFood->hidden('hidTenpo', ['val' => $criteriaTenpo]); ?>
                </td>
            </tr>
        </table>
    </div>
</div>
<input type="hidden" id="resultCode_loadCriteriaSetting" value="<?= h($resultCode) ?>"/>
<?= $this->AspitFood->hidden('hidCreateDateTime', ['val' => h($meisaiFormData['hidCreateDateTime'])]); ?>
<?= $this->AspitFood->hidden('hidPatternCode', ['val' => h($meisaiFormData['hidPatternCode'])]); ?>
<?= $this->AspitFood->hidden('outputType', ['val' => h($meisaiFormData['outputType'])]); ?>
<?= $this->AspitFood->hidden('hidOutputUnitKubun', ['val' => h($meisaiFormData['outputUnitKubun'])]); ?>
<?= $this->AspitFood->hidden('moveMotoStep', ['val' => '4']); ?>
