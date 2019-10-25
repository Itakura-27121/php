
<?= $this->Form->create(null, ['name' => 'frmFaqToukou', 'type' => 'post', 'id' => 'frmFaqToukou', 'target' => '_parent', 'url' => '/portal/faq/kakunin']); ?>

	<?php
	foreach ($data['selCategory'] as $category) {
		echo $this->Form->hidden('hidCategory[]', ["value" => $category]);
	}
	?>

	<?= $this->Form->hidden('hidComment', ["value" => $data['comment']]); ?>
	<?= $this->Form->hidden('hidPhase', ["value" => $data['hidPhase']]); ?>
	<?= $this->Form->hidden('hidToukouNo', ["value" => $data['hidToukouNo']]); ?>
	<?= $this->Form->hidden('hiddispFlg', ["value" => $data['hiddispFlg']]); ?>
	<?= $this->Form->hidden('hiddispNo', ["value" => (int)$data['dispNo']]); ?>
	<?= $this->Form->hidden('hidfaqCode', ["value" => $data['faqCode']]); ?>
	<?= $this->Form->hidden('hidtxtKeyword', ["value" => $data['txtKeyword']]); ?>
	<?= $this->Form->hidden('hidtxtTitle', ["value" => $data['txtTitle']]); ?>
	<?= $this->Form->hidden('hidSubmit', ["value" => $data['hidSubmit']]); ?>
	<?= $this->Form->hidden('hidSysDate', ["value" => $data['hidSysDate']]); ?>
	<?= $this->Form->hidden('hidUuid'); ?>
	<div class="clearfix">
		<div id="commandContainer" class="flexbox-space-between">
			<ul id="commandAreaLeft" class="flexbox-flex-start">
				<?php
				if ($data['hidPhase'] != '3') {
				?>
					<li id="Return" class="text-button command-button" data-action="<?= $this->Url->build(['controller' => 'faq', 'action' => 'toukou']) ?>">戻る</li>
				<?php
				} else {
				?>
					<li id="Return" class="text-button command-button" data-action="<?= $this->Url->build(['controller' => 'faq', 'action' => 'meisai']) ?>">戻る</li>
					<?= $this->Form->hidden('hidPhase', ['id' => 'meisai-modoru' ,"value" => 0]); ?>
				<?php
				}
				?>
			</ul>
			<ul id="commandAreaRight" class="flexbox-flex-start">
				<li id="Touroku" class="text-button command-button"><?=$data['procType']?></li>
			</ul>
		</div>
	</div>
	<div id="requestContainer">
		<div id="titleArea">
			<!--タイトルコンテンツ-->
			<div class="flexbox-space-between">
				<div>
					<div class="title-main">ヘルプ　<?=$data['procType']?>確認</div>
					<div class="title-sub">以下の内容<?= ($data['hidPhase'] != '3' ? 'で' : 'を'). $data['procType']?>します。よろしいですか？</div>
				</div>
			</div>
		</div>
		<div id="criteriaArea">
			<table id="criteriaTable" class="criteria-table">
				<tr>
					<td class="w-20 criteria-cell-label"><h5 class="">ヘルプコード</h5></td>
					<td class="w-80">
						<div class="td-nowrap">
							<h5><?=h($data['faqCode'])?></h5>
						</div>
					</td>
				</tr>
				<tr>
					<td class="w-20 criteria-cell-label"><h5 class="">表示順</h5></td>
					<td class="w-80">
						<div class="td-nowrap">
							<h5><?=h((int)$data['dispNo'])?></h5>
						</div>
					</td>
				</tr>
				<tr>
					<td class="w-20 criteria-cell-label"><h5 class="">ヘルプマスタ<h5></td>
					<td class="w-80">
						<?php
						if ($data['hiddispFlg'] == 1) {
						?>
						<div class="td-nowrap">
							<h5>
								未公開
							</h5>
						</div>
						<?php
						}
						?>
						<div class="td-nowrap">
							<h5>
							<?php
							foreach($faqMaster as $master) {
								if (in_array($master['FAQマスタ番号'], $faqTourokuFaqMaster)) {
									echo h($master['FAQマスタ名']) . "<br/>";
								}
							}
							?>
							</h5>
						</div>
					</td>
				</tr>
				<tr>
					<td class="w-20 criteria-cell-label"><h5 class="">タイトル</h5></td>
					<td class="w-80">
						<div class="td-nowrap">
							<h5><?=h($data['txtTitle'])?></h5>
						</div>
					</td>
				</tr>
				<tr>
					<td class="w-20 criteria-cell-label"><h5 class="">検索キーワード</h5></td>
					<td class="w-80">
						<div class="td-nowrap">
							<h5><?=h($data['txtKeyword'])?></h5>
						</div>
					</td>
				</tr>
				<tr>
					<td class="w-20 criteria-cell-label"><h5 class="">内容</h5></td>
					<td class="w-80">
						<div id="faqDetailArea">
							<?=$data['comment']?>
						</div>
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

<?= $this->Form->end(); ?>
