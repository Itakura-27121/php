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
<?= $this->Form->select('selTargetShiire', $selToukouLstShiire, ['id' => 'dispToukousakiShiire',
                                                                'size' => 8,
                                                                'multiple' => true,
                                                                'class' => 'dispToukousaki',
                                                                'hiddenField' => false]) ?>
</span>
<?php endif; ?>
<?php if(($comType == UserType::HONBU || $comType == UserType::SHIIRE) && (!$iniToukouChkHidden || $selToukouLstKigyou)): ?>
<span class="toukou-wrap">
<?= $this->Form->input('isKigyo',['type' => 'checkbox', 'label' => ($comType == UserType::HONBU) ? 'FC企業' : '企業', 'checked' =>true, 'hidden' => $toukouChkHidden ?? true, 'disabled' => $toukouChkHidden ?? true]) ?>
<?= $this->Form->select('selTargetKigyo', $selToukouLstKigyou, ['id' => 'dispToukousakiKigyou',
                                                                'size' => 8,
                                                                'multiple' => true,
                                                                'class' => 'dispToukousaki',
                                                                'hiddenField' => false]); ?>
</span>
<?php endif; ?>
<?php if(($comType == UserType::SHIIRE) && (!$iniToukouChkHidden || $selToukouLstMaker)): ?>
<span class="toukou-wrap">
<?= $this->Form->input('isMaker',['type' => 'checkbox', 'label' => 'メーカー', 'checked' =>true, 'hidden' => $toukouChkHidden ?? true, 'disabled' => $toukouChkHidden ?? true]) ?>
<?= $this->Form->select('selTargetMaker', $selToukouLstMaker, ['id' => 'dispToukousakiMaker',
                                                                'size' => 8,
                                                                'multiple' => true,
                                                                'class' => 'dispToukousaki',
                                                                'hiddenField' => false]) ?>
</span>
<?php endif; ?>
