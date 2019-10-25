<?php
use App\Common\Enum\UserType;
?>

<div class="clearfix">
	<div id="commandContainer" class="flexbox-space-between">
<?php if($this->getAspitSession()->logonUserType() == UserType::ASPIT): ?>
		<ul id="commandAreaLeft" class="flexbox-flex-start">
		</ul>
		<ul id="commandAreaRight" class="flexbox-flex-start">
			<?= $this->Form->postTag('複写登録', ['action' => 'toukou'], ['data' => ['hidPhase' => 1,'hidToukouNo' => $this->request->getData('hidToukouNo')], 'class' => 'text-button command-button', 'id' => 'commandKaikakeShogo'], 'li') ?>
			<?= $this->Form->postTag('修正', ['action' => 'toukou'], ['data' => ['hidPhase' => 2,'hidToukouNo' => $this->request->getData('hidToukouNo')], 'class' => 'text-button command-button', 'id' => 'commandKaikakeShogo'], 'li') ?>
			<?= $this->Form->postTag('削除', ['action' => 'kakunin'], ['data' => ['hidPhase' => 3,'hidToukouNo' => $this->request->getData('hidToukouNo')], 'class' => 'text-button command-button', 'id' => 'commandKaikakeShogo'], 'li') ?>
		</ul>
<?php endif; ?>
	</div>
</div>

<div id="requestContainer">
	<div id="titleArea">
		<!--タイトルコンテンツ-->
		<div class="flexbox-space-between">
			<div>
				<div class="title-main">ヘルプ</div>
			</div>
		</div>
	</div>
	<div id="criteriaArea">
		<table id="criteriaTable" class="criteria-table">
			<tbody>
				<?php if($this->getAspitSession()->logonUserType() == UserType::ASPIT): ?>
				<tr>
					<td class="ww-25 criteria-cell-label"><h5 class="">最終更新日</h5></td>
					<td class="ww-75">
						<div class="td-nowrap">
							<h5><?= h($faqData['更新日付']) ?></h5>
						</div>
					</td>
				</tr>
				<tr>
					<td class="ww-25 criteria-cell-label"><h5 class="">ヘルプコード</h5></td>
					<td class="ww-75">
						<div class="td-nowrap">
							<h5><?= h($faqData['FAQコード']) ?></h5>
						</div>
					</td>
				</tr>
				<tr>
					<td class="ww-25 criteria-cell-label"><h5 class="">表示順</h5></td>
					<td class="ww-75">
						<div class="td-nowrap">
							<h5><?= h($faqData['表示順']) ?></h5>
						</div>
					</td>
				</tr>
				<tr>
					<td class="ww-25 criteria-cell-label"><h5 class="">ヘルプマスタ</h5></td>
					<td class="ww-75">
						<div class="td-nowrap">
							<h5><?= $faqData['FAQマスタ名'] ? h(implode($faqData['FAQマスタ名'], ' ')): '' ?></h5>
						</div>
					</td>
				</tr>
				<?php endif; ?>
				<tr>
					<td class="ww-25 criteria-cell-label"><h5 class="">タイトル</h5></td>
					<td class="ww-75">
						<div class="td-nowrap">
							<h5 class="font-weight-bold"><?= h($faqData['タイトル']) ?></h5>
						</div>
					</td>
				</tr>
				<?php if($this->getAspitSession()->logonUserType() == UserType::ASPIT): ?>
				<tr>
					<td class="ww-25 criteria-cell-label"><h5 class="">検索キーワード</h5></td>
					<td class="ww-75">
						<div class="td-nowrap">
							<h5><?= h($faqData['検索キーワード']) ?></h5>
						</div>
					</td>
				</tr>
			<?php endif; ?>
			</tbody>
		</table>
		<div id="faqDetailArea">
			<?= $faqData['内容'] ?>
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
</div>
<?php if($this->getAspitSession()->logonUserType() != UserType::ASPIT): ?>
<div class="text-right ww-100">
	<h4><?= $message ?></h4>
	<?php if($data['hidPhase'] == 0): ?>
	<div class="text-right btn-group" role="group" data-toggle="buttons">
		<div id="commandContainer2" class="flexbox-space-between">
			<ul id="commandAreaLeft" class="flexbox-flex-start">
			</ul>
			<ul id="commandAreaRight" class="flexbox-flex-start">
				<?= $this->Form->postTag('役に立った', [],
													   ['data' => ['hidPhase' => 1,
																   'hidToukouNo' => $this->request->getData('hidToukouNo'),
																   'hidSysDate' => $this->request->getData('hidSysDate')],
														'class' => 'text-button command-button2', 'id' => 'Helpful'], 'li') ?>
				<?= $this->Form->postTag('役に立たなかった', [],
															 ['data' => ['hidPhase' => 2,
																		 'hidToukouNo' => $this->request->getData('hidToukouNo'),
																		 'hidSysDate' => $this->request->getData('hidSysDate')],
															  'class' => 'text-button command-button2', 'id' => 'Useless'], 'li') ?>
			</ul>
		</div>
	</div>
	<?php elseif($data['hidPhase'] != 3): ?>
	<?= $this->Form->create(false, ['id' => 'faqAna']); ?>
	<div id="comment" class="">
		<div class="panel-body text-right" style="margin-float-right: -15px; margin-bottom: -15px;">
			<?= $this->Form->textarea('txtComment',['class' => 'form-control float-right comment-box', 'rows' => 7]); ?>
		</div>
		<div class="card-footer">
			<div class="text-right">
				<div id="commandContainer2" class="flexbox-space-between">
					<ul id="commandAreaLeft" class="flexbox-flex-start">
					</ul>
					<ul id="commandAreaRight" class="flexbox-flex-start">
						<?= $this->Form->submit('投稿',['class' => 'text-button command-button',
														'id'    => 'Toukou']); ?>
						<?= $this->Form->hidden('hidToukouNo'); ?>
						<?= $this->Form->hidden('hidPhase', ['val' => 3]); ?>
						<?= $this->Form->hidden('hidSysDate'); ?>

					</ul>
				</div>
			</div>
		</div>
	</div>
	<?= $this->Form->end() ?>
	<?php endif; ?>
</div>
<?php endif; ?>
