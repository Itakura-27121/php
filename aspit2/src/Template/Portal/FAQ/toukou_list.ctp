<?php use Cake\Utility\Hash;
use App\Common\Enum\UserType;
?>
<?= $this->Html->script('Portal/common/suggest') ?>

<?php $this->start('aside') ?>
<?= $this->element('Portal/Faq/side_menu') ?>
<?php $this->end(); ?>

<?= $this->Form->create() ?>

<div class="row">
	<div class="col-md-11 input-group">
		<div class="td-nowrap">

			<?= $this->Form->select('selCategory',$aside_FaqMasterList,['empty' => 'すべて', 'class' => 'form-control LogonInf w-30']) ?>

			<?= $this->Form->control('txtKeyword',['id' => 'txtKeyword', 'label' => false, 'autocomplete' => 'off', 'class' => 'form-control form-control-lg w-80', 'placeholder' =>'検索したい単語を入力してください']) ?>

			<span class="input-group-btn">
				<?= $this->Form->button('<span class="glyphicon glyphicon-search" aria-hidden="true"></span>', ['class' => 'btn btn-info', 'escape' => false]) ?>
			</span>
			<div id="suggest" style="display:none;"></div>
		</div>
	</div>
</div>
<div class="row">
	<div class="col-md-12">
		<div class="col-md-9 col-md-offset-3">
			<?= $this->Form->radio('rdoAndOr', ['AND', 'OR'],['label' =>['class' =>'form-check-label'], 'default' => 0]) ?>
			<?php if($this->getAspitSession()->logonUserType() == UserType::ASPIT): ?>
			<?= $this->Form->control('dispFlg',['type' => 'checkbox', 'label' => ['text' => '未公開', 'class' =>'form-check-label']]) ?>
			<?php endif; ?>
			<?= $this->Form->control('chkSerchAgain',['type' => 'checkbox', 'label' => ['text' => '検索結果からさらに絞り込み', 'class' =>'form-check-label']]) ?>
			<?php
				// 絞り込み検索用パラメーターをhiddenでセット
				foreach (Hash::flatten(['ref' => $refineDataArray]) as $key => $value) {
					echo $this->Form->hidden($key, ['val' => $value]);
				}
			?>
		</div>
	</div>
</div>
<?= $this->Form->end() ?>
<br />
<?php if(empty($data)): ?>
<div class="row">
	<div class="col-md-12 text-center">
		<h3>｢<?= h($this->request->getData('txtKeyword','')) ?>｣の結果がありません。</h3>
	</div>
</div>
<?php else: ?>
<br />
<div class="row">
	<h4><?= h($FaqMasterList[$this->request->getData('selCategory', 0)] ?? '') ?></h4>
</div>

<br />
<div class="row">
	<ol>
		<?php
		$data = Hash::combine($data, '{n}.FAQ番号', '{n}.タイトル');
		foreach ($data as $k => $d) {
			echo '<li><h5>・'.$this->Form->postLink($d,['action' => 'meisai'],['data' => ['hidToukouNo' => $k] + $hikitugiData, 'target' => '_self']).'</h5></li>';
		}
		?>
	</ol>
</div>
<?php endif; ?>
<script type="text/javascript">
<!--
list = JSON.parse('<?= $suggest ?>');
$(function(){
	new Suggest.Local("txtKeyword", "suggest", list);
});
-->
</script>
