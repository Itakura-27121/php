<?php
use App\Common\Utility\AspitPath;
use Cake\Utility\Text;
use Cake\Utility\Hash;

?>

<?= $this->Html->script('Portal/Faq/nicEdit.js'); ?>
<script>
<!--
	bkLib.onDomLoaded(function() {
		new nicEditor({iconsPath : '/<?= AspitPath::getBasePathOfPhp() ?>/img/Portal/Faq/nicEditorIcons.gif', convertToText : false}).panelInstance('comment');
	});
//-->
</script>
<?= $this->Form->create(null, ['name' => 'frmFaqToukou', 'type' => 'post', 'id' => 'frmFaqToukou', 'target' => '_parent', 'url' => '/portal/faq/kakunin']); ?>
	<?= $this->Form->hidden('hidPhase', ["value" => $data['hidPhase']]); ?>
	<?= $this->Form->hidden('hidToukouNo', ["value" => $data['hidToukouNo']]); ?>
	<?= $this->Form->hidden('hidfaqCode'); ?>
	<?= $this->Form->hidden('hiddispNo'); ?>
	<?php
	if (is_array($data['hidCategory'])) {
		foreach ($data['hidCategory'] as $category) {
			echo $this->Form->hidden('hidCategory[]', ["value" => $category]);
		}
	}
	?>
	<?= $this->Form->hidden('hidtxtTitle'); ?>
	<?= $this->Form->hidden('hidtxtKeyword'); ?>
	<?= $this->Form->hidden('hidComment'); ?>
	<?= $this->Form->hidden('hidUuid', ['default' => Text::uuid()]); ?>
	<header class="row">
		<!-- ダミー用・ヘッダ -->
	</header>
	<div class="clearfix">
		<div id="commandContainer" class="flexbox-space-between">
			<ul id="commandAreaLeft" class="flexbox-flex-start">
			<?php
			if ($data['hidPhase'] != '0') {
			?>
				<li id="modoru" class="text-button command-button" data-action="<?= $this->Url->build(['controller' => 'faq', 'action' => 'meisai']) ?>">戻る</li>
			<?php
			}
			?>
			</ul>
			<ul id="commandAreaRight" class="flexbox-flex-start">
				<li id="touroku" class="text-button command-button">内容確認</li>
			</ul>
		</div>
	</div>
	<div id="requestContainer">
		<div id="titleArea">
			<!--タイトルコンテンツ-->
			<div class="flexbox-space-between">
				<div>
					<div class="title-main">ヘルプ　<?=$data['hidPhase'] == 2 ? '修正' : '登録' ?></div>
				</div>
			</div>
		</div>
		<div id="criteriaArea">
			<table id="criteriaTable" class="criteria-table">
				<tbody>
					<tr>
						<td class="w-20 criteria-cell-label">
							<h5 class=" text-white">ヘルプコード<span class="badge badge-pill badge-red float-right">必須</span></h5>
						</td>
						<td class="w-80">
							<div class="td-nowrap">
								<?php
									echo $this->Form->text("faqCode",
											["class" => "form-control w-45 ime-off",
											 "label" => false,
											 "id"    => "faqCode",
											 "value" => $data['faqCode'],
											 "maxlength" => 40]);
								?>（半角英数字40文字）
							</div>
						</td>
					</tr>
					<tr>
						<td class="w-20  criteria-cell-label"><h5 class="">表示順<span class="badge badge-pill badge-red float-right">必須</span></h5></td>
						<td class="w-80">
							<div class="td-nowrap">
								<?php
									echo $this->Form->text("dispNo",
											["class" => "numeric-3",
											 "label" => false,
											 "id"    => "dispNo",
											 "value" => $data['dispNo'] !== '' ? (int)$data['dispNo'] : '',
											 "maxlength" => 3
											]);
								?>（半角数字3文字）
							</div>
						</td>
					</tr>
					<tr>
						<td class="w-20 criteria-cell-label"><h5 class="">ヘルプマスタ<span class="badge badge-pill badge-red float-right">必須</span></h5></td>
						<td class="w-80">
							<div class="td-nowrap">
								<div class="checkbox">
										<?php
										if ($data['dispFlg'] == 1) {
											$checked = true;
										} else {
											$checked = false;
										}?>
									<?= $this->Form->control("dispFlg", ['type' => "checkbox", 'label' => '未公開', "checked" => $checked]) ?>
								</div>
							</div>
							<div class="">
								<?php
									$faqs = Hash::combine($faqMaster, '{n}.FAQマスタ番号', '{n}.FAQマスタ名');
								?>
								<?=
									$this->Form->control(
											'selCategory',
											[
													'label' => false,
													'type' => 'select',
													'multiple' => 'checkbox',
													'templates' => [
															'nestingLabel' => '{{hidden}}<div class="checkbox"><label{{attrs}}>{{input}}{{text}}</label></div>'
													],
													'options' => $faqs,
													'value' => $faqTourokuFaqMaster
											]
									)
								?>
							</div>
						</td>
					</tr>
					<tr>
						<td class="w-20 criteria-cell-label"><h5 class="">タイトル<span class="badge badge-pill badge-red float-right">必須</span></h5></td>
						<td class="w-80">
							<div class="td-nowrap">
								<?php
									echo $this->Form->text("txtTitle",
											["class" => "form-control w-85",
											 "label" => false,
											 "id"    => "txtTitle",
											 "value" => $data['txtTitle'],
											 "maxlength" => 100]);
								?>（全角50文字）
							</div>
						</td>
					</tr>
					<tr>
						<td class="w-20 criteria-cell-label"><h5 class="">検索キーワード</h5></td>
						<td class="w-80">
							<div class="td-nowrap">
								<?php
									echo $this->Form->text("txtKeyword",
											["class" => "form-control w-85",
											 "label" => false,
											 "id"    => "txtKeyword",
											 "value" => $data['txtKeyword'],
											 "maxlength" => 100]);
								?>（全角50文字）
							</div>
						</td>
					</tr>
					<tr>
						<td class="w-20 criteria-cell-label"><h5 class="">内容<span class="badge badge-pill badge-red float-right">必須</span></h5></td>
						<td class="w-80">
							<div>
								<?php
									echo $this->Form->textarea('comment',
										['class' => 'form-control w-90',
										 'id'    => 'comment',
										 'rows'  => 7,
										 'value' => $data['comment']])
								?>
							</div>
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
