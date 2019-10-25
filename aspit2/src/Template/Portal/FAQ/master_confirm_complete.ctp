<?php $this->start('aside') ?>
<?= $this->element('Portal/Faq/side_menu') ?>
<?php $this->end(); ?>

<div>
	<div id="commandContainer" class="flexbox-space-between">
		<ul id="commandAreaLeft" class="flexbox-flex-start">
				<?= $this->Form->postLink(
				'一覧へ'
				, ['action' => 'masterList']
				, [
						'id' => 'commandKaikakeShogo'
						,'class' => 'text-button command-button'
				]) ?>
		</ul>
	</div>
</div>
<main class="col-md-12">
	<div class="row">
		<div class="col-md-12">
			<h3>ヘルプマスタ　<?=h($resultMessage)?>完了</h3>
		</div>
	</div>
	<div class="row text-center">
		<h2 class="kanryoMessage"><?=h($resultMessage)?>が完了しました。</h2>
	</div>
</main>
