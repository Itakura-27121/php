<?php
	$keizibanImage = $this->Html->image('/img/Portal/BBSInt/PostingBtn.png', ['class' => 'glyph-icon-xl Btn']);
	$topImage = $this->Html->image('/img/Portal/BBSInt/MessageSearchBtn.png', ['class' => 'glyph-icon-xl Btn']);
?>
<li class="nav-item nav-item-side text-center">
	<?= $this->Form->postLink($keizibanImage, ['controller' => 'BBSInt', 'action' => 'touroku'], ['class' => 'Btn btn btn-default nopadding', 'escapeTitle' => false]) ?>
	
	<?= $this->Form->postLink($topImage, ['controller' => 'TopMessage', 'action' => 'touroku'], ['class' => 'Btn btn btn-default nopadding', 'escapeTitle' => false]) ?>
</li>