
<?php
use App\Common\Enum\UserType;
use Cake\Utility\Hash;

$this->Form->templates([
	'inputContainer' => '{{content}}',
	'inputContainerError' => '{{content}}{{error}}',
]);
$iniToukouChkHidden = $toukouChkHidden ?? true;
if($comType == UserType::TENPO || $comType == UserType::MAKER){
	$toukouChkHidden = true;
}
?>

<?php if(($comType == UserType::HONBU || $comType == UserType::TENPO || $comType == UserType::MAKER) && (!$iniToukouChkHidden || $selToukouLstShiire)): ?>
<span class="toukou-wrap">
<?= $this->Form->input('isShiile',['type' => 'checkbox', 'label' => '仕入先', 'checked' => true, 'hidden' => $toukouChkHidden ?? true, 'disabled' => $toukouChkHidden ?? true]) ?>
<?php $shiireArray = array_column($selToukouLstShiire, 'text'); ?>
<textarea class="dispToukousaki" id="dispToukousakiShiire" rows="8" readonly><?= implode("\n",$shiireArray)?></textarea>
</span>
<?php endif; ?>
<?php if(($comType == UserType::HONBU || $comType == UserType::SHIIRE) && (!$iniToukouChkHidden || $selToukouLstKigyou)): ?>
<span class="toukou-wrap">
<?= $this->Form->input('isKigyo',['type' => 'checkbox', 'label' => ($comType == UserType::HONBU) ? 'FC企業' : '企業', 'checked' =>true, 'hidden' => $toukouChkHidden ?? true, 'disabled' => $toukouChkHidden ?? true]) ?>
<?php $kigyouArray = array_column($selToukouLstKigyou, 'text'); ?>
<textarea class="dispToukousaki" id="dispToukousakiKigyou" rows="8" readonly><?= implode("\n",$kigyouArray)?></textarea>
</span>
<?php endif; ?>
<?php if(($comType == UserType::SHIIRE) && (!$iniToukouChkHidden || $selToukouLstMaker)): ?>
<span class="toukou-wrap">
<?= $this->Form->input('isMaker',['type' => 'checkbox', 'label' => 'メーカー', 'checked' =>true, 'hidden' => $toukouChkHidden ?? true, 'disabled' => $toukouChkHidden ?? true]) ?>
<?php $makerArray = array_column($selToukouLstMaker, 'text'); ?>
<textarea class="dispToukousaki" id="dispToukousakiMaker" rows="8" readonly><?= implode("\n",$makerArray)?></textarea>
</span>
<?php endif; ?>
