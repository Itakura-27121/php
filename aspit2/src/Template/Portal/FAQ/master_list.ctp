<?php $this->start('aside') ?>
<?= $this->element('Portal/Faq/side_menu') ?>
<?php $this->end(); ?>

<div id="commandContainer" class="flexbox-space-between">
	<ul id="commandAreaLeft" class="flexbox-flex-start">
		<?= $this->Form->postLink('新規登録', ['action' => 'masterInput'], ['data' => ['hidPhase' => 0], 'class' => 'text-button command-button', 'id' => 'commandKaikakeShogo']) ?>
	</ul>
	<ul id="commandAreaRight" class="flexbox-flex-start">
	</ul>
</div>

<?= $this->Form->create(null, [ "name" => "frmMasterList",
								"type" => "post",
								"target" => "_parent",
								"id" => "frmMasterList",
								"url" => "/portal/faq/masterInput"]); ?>
<main class="col-md-12">
	<div class="row">
		<div class="col-md-12">
			<h3>ヘルプマスタ</h3>
		</div>
	</div>
	<div class="row">
		<div class="col-md-12">
			<div class="panel panel-default">
				<table class="detail-table">
					<thead>
						<tr>
							<th scope="col" class="w-10 text-center">表示順</th>
							<th scope="col" class="w-85 text-center">マスタ名称</th>
						</tr>
					</thead>
					<tbody>
					<?php foreach ($FaqMasterList as $faqMaster): ?>
						<tr>
							<th scope="row" class="text-right"><a class="linkButton" href="#" data-value="<?=h($faqMaster['FAQマスタ番号'])?>"><?=h($faqMaster['表示順'])?></a></th>
							<td><a class="linkButton" href="#" data-value="<?=h($faqMaster['FAQマスタ番号'])?>"><?=h($faqMaster['FAQマスタ名'])?></a></td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</div>
	</div>
</main>

<input type="hidden" name="faqMasterNo" value=''>
<input type="hidden" name="hidPhase" value='1'>
<?= $this->Form->end() ?>
