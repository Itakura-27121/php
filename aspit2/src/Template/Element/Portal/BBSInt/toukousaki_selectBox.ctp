<?php
use App\Common\Enum\UserType;
?>
<?php if($comType == UserType::HONBU || $comType == UserType::TENPO): ?>
<?= $this->Form->select('selTargetKigyo', $selToukouLstKigyou, ['id' => 'dispToukousakiKigyou',
                                                                'size' => 8,
                                                                'multiple' => true,
                                                                'class' => 'dispToukousaki',
                                                                'hiddenField' => false]) ?>
<?php endif; ?>
<?php if($comType == UserType::SHIIRE): ?>
<?= $this->Form->select('selTargetShiire', $selToukouLstShiire, ['id' => 'dispToukousakiShiire',
                                                                'size' => 8,
                                                                'multiple' => true,
                                                                'class' => 'dispToukousaki',
                                                                'hiddenField' => false]) ?>
<?php endif; ?>
