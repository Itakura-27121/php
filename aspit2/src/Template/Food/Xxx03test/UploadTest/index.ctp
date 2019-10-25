<?php
use Cake\View\Helper;
?>
<?=$this->Form->create( 'Upload', array( 'type'=>'file')); ?>
<?=$this->Form->input( 'sampleFile_1', array( 'type' => 'file', 'multiple')); ?>
<?=$this->Form->input( 'sampleFile_2', array( 'type' => 'file', 'multiple')); ?>
<?=$this->Form->input( 'sampleFile_3', array( 'type' => 'file', 'multiple')); ?>
<?=$this->Form->input( 'sampleFile_4', array( 'type' => 'file', 'multiple')); ?>
<?=$this->Form->hidden( 'uploadFlg', ['value' => "1"]); ?>
<?=$this->Form->submit( 'upload'); ?>
<?=$this->Form->end(); ?>