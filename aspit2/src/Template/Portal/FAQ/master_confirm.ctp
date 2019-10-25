<?php $this->start('aside') ?>
<?= $this->element('Portal/Faq/side_menu') ?>
<?php $this->end(); ?>

<div class="clearfix">
	<div id="commandContainer" class="flexbox-space-between">
		<ul id="commandAreaLeft" class="flexbox-flex-start">
			<?php $data = $this->request->getData(); ?>
			<?= $this->Form->postLink(
				'戻る'
				, ['action' => 'masterInput']
				, [
						'class' => 'text-button command-button'
						,'id' => 'commandKaikakeShogo'
						, 'data' => $data
				]) ?>
		</ul>
		<ul id="commandAreaRight" class="flexbox-flex-start">
			<?php
			$buttonLabel = '登録';
			$titleAdd = 'で';
			if($this->request->getData('hidDelFlg', false)){
				$buttonLabel = '削除';
				$titleAdd = 'を';
			}
			elseif($this->request->getData('faqMasterNo',false)){
				$buttonLabel = '修正';
			}
			?>
			<?= $this->Form->postTag(
					$buttonLabel
					,[]
					,[
						'class' => 'text-button command-button'
						,'id' => 'commandKaikakeShogo'
						,'data' => $data + ['hidSubmit' => 1]
					], 'li') ?>
		</ul>
	</div>
</div>

<div id="requestContainer">
	<div id="titleArea">
		<!--タイトルコンテンツ-->
		<div class="flexbox-space-between">
			<div>
				<div class="title-main">ヘルプマスタ　<?=$buttonLabel?>確認</div>
				<div class="title-sub">以下の内容<?=$titleAdd.$buttonLabel?>します。よろしいですか？</div>
			</div>
		</div>
	</div>
	<div id="criteriaArea">
		<table id="criteriaTable" class="criteria-table">
			<tr>
				<td class="w-25 criteria-cell-label v-align-mid"><h5 class="">表示順</h5></td>
				<td class="w-75">
					<div class="td-nowrap">
						<h6><?= h((int)$data['dispNo']) ?></h6>
					</div>
				</td>
			</tr>
			<tr>
				<td class="w-25 criteria-cell-label v-align-mid"><h5 class="">ヘルプマスタ</h5></td>
				<td class="w-75">
					<div class="td-nowrap">
						<h6><?= h($data['faqMasterName']) ?></h6>
					</div>
				</td>
			</tr>
			<tr>
				<td class="w-25 criteria-cell-label v-align-mid"><h5 class="">パッケージ分類</h5></td>
				<td class="w-75 package-bunrui">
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
										'disabled' => true,
										'hiddenField' => false
								]
						)
					?>
				</td>
			</tr>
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
