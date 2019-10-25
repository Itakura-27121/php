<?php use Cake\Utility\Hash;
use App\Common\Enum\UserType;
?>
<?= $this->Html->script('Portal/common/suggest') ?>

<?php $this->start('aside') ?>
<?= $this->element('Portal/Faq/side_menu') ?>
<?php $this->end(); ?>


<?= $this->Form->create(false,['id' => 'searchFaq']) ?>

<div class="row">
	<div class="col-md-11">
		<div class="td-nowrap">

			<?= $this->Form->select('selCategory',$aside_FaqMasterList,['empty' => 'すべて', 'class' => 'form-control LogonInf w-30']) ?>

			<?= $this->Form->control('txtKeyword',['id' => 'txtKeyword', 'label' => false, 'autocomplete' => 'off', 'class' => 'form-control form-control-lg w-60', 'placeholder' =>'検索したい単語を入力してください', 'maxlength' => 255 ]) ?>

			<span class="">
				<?= $this->Form->button('<span class="glyphicon glyphicon-search" aria-hidden="true"></span>', ['class' => 'btn btn-info', 'escape' => false]) ?>
			</span>
			<div id="suggest" style="display:none;"></div>
		</div>
	</div>
</div>
<div class="row">
	<div class="col-md-12">
		<div class="col-md-9 col-md-offset-3">
			<?= $this->Form->control('chkSearchAgain',['type' => 'checkbox', 'label' => ['text' => '検索結果からさらに絞り込み', 'class' =>'form-check-label']]) ?>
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
<?php
	$data = Hash::combine($data, '{n}.FAQ番号', '{n}.タイトル');

	$midasi = [];
	$categorys = implode(array_intersect_key($aside_FaqMasterList , array_flip(array_filter(Hash::extract($refineDataArray, '{n}.selCategory')))),' ');
	if($categorys){
		$midasi[] = h($categorys);
	}
	$words = implode(array_filter(Hash::extract($refineDataArray, '{n}.txtKeyword')),' ');
	if($words){
		$midasi[] = '「'. h($words) .'」' . (count($data) ? 'の検索結果' : '') ;
	}
	$dataCount = count($data) ?  '&nbsp;'.$this->Number->format(count($data)).'件' : 'の検索結果がありません。';
?>
<?php if(empty($data)): ?>
<div class="row">
	<div class="col-md-12 text-center">
		<?= '<h3>'.implode($midasi,'</h3><h3>').$dataCount.'</h3>' ?>
	</div>
</div>
<?php else: ?>
<br />
<div class="row">
	<?= '<h4>'.implode($midasi,'</h4><h4>').$dataCount.'</h4>' ?>
</div>

<br />
<?= $this->Form->create(null, ['name' => 'frmFaqMeisai', 'type' => 'post', 'id' => 'frmFaqMeisai', 'target' => 'faqSubWin', 'url' => '/portal/faq/meisai']); ?>
<?= $this->Form->hidden('hidToukouNo', ['val' => '']); ?>
<div class="row">
	<ul id="q_select">
		<?php
		foreach ($data as $k => $d) {
		?>
			<li class="meisiaButton" data-value="<?=$k?>"><label class='btn qa_sel_btn'><?= $this->Html->image('Portal/common/question.png') ?><?=h($d)?></label></li>
		<?php
		}
		?>
	</ul>
</div>
<?= $this->Form->end() ?>
<?php endif; ?>
<script type="text/javascript">
<!--
list = JSON.parse('<?= $suggest // json_encodeでエスケープ済み ?>');
$(function(){
	new Suggest.Local("txtKeyword", "suggest", list);
});
-->
</script>
