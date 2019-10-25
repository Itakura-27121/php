<?php
//インポート
use App\Common\Enum\Food\FcMode;
use App\View\AspitFoodView;

/**
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var mixed[]       $meisaiFormData
 * @var string        $meisaiHtml
 */
?>

<?= $this->AspitFood->formCreate(NULL, ['id' => 'meisaiForm', 'type' => 'post']); ?>
<?php echo $meisaiHtml ?>

<?php /*▼▼▼ 検索時のパラメータ ▼▼▼*/ ?>
<?php /*▲▲▲ 検索時のパラメータ ▲▲▲*/ ?>

<?= $this->AspitFood->formEnd(); ?>
<input type="hidden" id="resultCode" value="<?= h($resultCode) ?>"/>

<?php if ($meisaiFormData['isPopup']): ?>
    <?php if ($meisaiFormData['fcmode'] === FcMode::FC_SEE): ?>
        <?php $urlAdd = '&popup=1'; ?>
    <?php else: ?>
        <?php $urlAdd = '?popup=1'; ?>
    <?php endif; ?>
<?php else: ?>
    <?php $urlAdd = ''; ?>
<?php endif; ?>

<?= $this->AspitFood->formCreate(NULL, ['id' => 'pageMoveToTbf010Form', 'type' => 'post', 'url' => '/food/kintai/tbf010' . $urlAdd]); ?>
<?= $this->AspitFood->hidden('moveFrom', ['val' => 'pageMoveTBF080']); ?>
<?= $this->AspitFood->hidden('criteriaJson', ['val' => json_encode($meisaiFormData)]); ?>
<?= $this->AspitFood->hidden('targetDateFrom', ['val' => '']); ?>
<?= $this->AspitFood->hidden('targetDateTo', ['val' => '']); ?>
<?= $this->AspitFood->hidden('kigyoCode', ['val' => '']); ?>
<?= $this->AspitFood->formEnd(); ?>

<?= $this->AspitFood->formCreate(NULL, ['id' => 'pageMoveToTbf011Form', 'type' => 'post', 'url' => '/food/kintai/tbf010?fcmode=1' . $urlAdd]); ?>
<?= $this->AspitFood->hidden('moveFrom', ['val' => 'pageMoveTBF080']); ?>
<?= $this->AspitFood->hidden('criteriaJson', ['val' => json_encode($meisaiFormData)]); ?>
<?= $this->AspitFood->hidden('targetDateFrom', ['val' => '']); ?>
<?= $this->AspitFood->hidden('targetDateTo', ['val' => '']); ?>
<?= $this->AspitFood->hidden('kigyoCode', ['val' => '']); ?>
<?= $this->AspitFood->hidden('fcmode', ['val' => '1']); ?>
<?= $this->AspitFood->formEnd(); ?>

<?= $this->AspitFood->formCreate(NULL, ['id' => 'pageMoveToTbf050Form', 'type' => 'post', 'url' => '/food/kintai/tbf050' . $urlAdd]); ?>
<?= $this->AspitFood->hidden('moveFrom', ['val' => 'pageMoveTBF080']); ?>
<?= $this->AspitFood->hidden('criteriaJson', ['val' => json_encode($meisaiFormData)]); ?>
<?= $this->AspitFood->hidden('targetDateFrom', ['val' => '']); ?>
<?= $this->AspitFood->hidden('targetDateTo', ['val' => '']); ?>
<?= $this->AspitFood->hidden('kigyoCode', ['val' => '']); ?>
<?= $this->AspitFood->hidden('unknown', ['val' => '']); ?>
<?= $this->AspitFood->formEnd(); ?>

<?= $this->AspitFood->formCreate(NULL, ['id' => 'pageMoveToTbf051Form', 'type' => 'post', 'url' => '/food/kintai/tbf050?fcmode=1' . $urlAdd]); ?>
<?= $this->AspitFood->hidden('moveFrom', ['val' => 'pageMoveTBF080']); ?>
<?= $this->AspitFood->hidden('criteriaJson', ['val' => json_encode($meisaiFormData)]); ?>
<?= $this->AspitFood->hidden('targetDateFrom', ['val' => '']); ?>
<?= $this->AspitFood->hidden('targetDateTo', ['val' => '']); ?>
<?= $this->AspitFood->hidden('kigyoCode', ['val' => '']); ?>
<?= $this->AspitFood->hidden('unknown', ['val' => '']); ?>
<?= $this->AspitFood->hidden('fcmode', ['val' => '1']); ?>
<?= $this->AspitFood->formEnd(); ?>
