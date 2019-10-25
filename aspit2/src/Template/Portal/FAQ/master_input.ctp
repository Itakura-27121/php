																																																																																																																																																																																																																																																					<?php $this->start('aside') ?>
<?= $this->element('Portal/Faq/side_menu') ?>
<?php $this->end(); ?>

<?= $this->Form->create(false, ['url' => ['action' => 'masterConfirm'], 'id' => 'faqMasterForm']) ?>

<div class="clearfix">
	<div id="commandContainer" class="flexbox-space-between">
		<ul id="commandAreaLeft" class="flexbox-flex-start">
			<?= $this->Form->postLink('一覧へ', ['action' => 'masterList'], ['id' => 'commandKaikakeShogo', 'class' => 'text-button command-button', 'block'=> 'form']) ?>
		</ul>
		<ul id="commandAreaRight" class="flexbox-flex-start">
			<?php if(empty($this->request->getData('faqMasterNo'))): ?>
				<?= $this->Form->button('内容確認',['id' => 'commandKaikakeShogo', 'class' => 'text-button command-button']) ?>
			<?php else: ?>
			<?php $deleteData = ['faqMasterNo' => $this->request->getData('faqMasterNo'), 'hidDelFlg'=> true]; ?>
				<?= $this->Form->hidden('faqMasterNo'); ?>
				<?= $this->Form->button('内容確認',['id' => 'commandKaikakeShogo', 'class' => 'text-button command-button']) ?>
				<?= $this->Form->postLink('削除', ['action' => 'masterConfirm'],['data' => $deleteData ,'id' => 'commandKaikakeShogo', 'class' => 'text-button command-button', 'block'=> 'form']) ?>
			<?php endif; ?>
		</ul>
	</div>
</div>
<div id="requestContainer">
	<div id="titleArea">
		<!--タイトルコンテンツ-->
		<div class="flexbox-space-between">
			<div>
				<div class="title-main">ヘルプマスタ　<?=empty($this->request->getData('faqMasterNo')) ? '登録' : '修正' ?></div>
			</div>
		</div>
	</div>
	<div id="criteriaArea">
		<table id="criteriaTable" class="criteria-table">
			<tbody>
				<tr>
					<td class="criteria-cell-label">
						<label for="categoryCode">表示順</label>
						<span class="badge badge-pill badge-red float-right">必須</span>
					</td>
					<td>
						<?= $this->Form->control(
								'dispNo'
								, [
										'class' => 'categoryCode numeric-4'
										, 'id' => 'categoryCode'
										, 'label' => false
										, 'maxlength' => 3
										, 'value' => $this->request->getData('dispNo', false) !== false ? (int)$this->request->getData('dispNo') : ''
								]
							) ?>　(半角数字3文字)
					</td>
				</tr>
				<tr>
					<td class="criteria-cell-label">
						<label for="masterName">ヘルプマスタ</label>
						<span class="badge badge-pill badge-red float-right">必須</span>
					</td>
					<td>
						<?= $this->Form->control('faqMasterName', ['class' => 'masterName', 'id' => 'masterName', 'label' => false, 'maxlength' => 30]) ?>　(全角15文字)
					</td>
				</tr>
				<tr>
					<td class="criteria-cell-label">
						<label for="displayOrder">パッケージ分類</label>
					</td>
					<td>
						<?=
							$this->Form->control(
									'packageGroup',
									[
											'label' => false,
											'type' => 'select',
											'multiple' => 'checkbox',
											'templates' => [
													'nestingLabel' => '{{hidden}}<div class="checkbox"><label{{attrs}}>{{input}}{{text}}</label></div>'
											],
											'options' => $packages,
									]
							)
						?>
					</td>
				</tr>
			</tbody>
		</table>
	</div>
	<div id="requestAdditionContainer">
		<!--要求部その他-->
		<div id="requestAdditionFlexContainer" class="flexbox-space-between">
			<div id="requestAdditionFlexLeft">
			</div>
			<div id="requestAdditionFlexCenter">
			</div>
			<div id="requestAdditionFlexRight">
			</div>
		</div>
	</div>
</div>
<?= $this->Form->end(); ?>