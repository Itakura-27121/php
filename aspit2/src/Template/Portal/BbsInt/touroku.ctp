<?php use Cake\Utility\Hash;
use App\Common\Utility\StringUtility;
?>
<?php

$this->start('aside');
// サイドバー表示部分
echo $this->element('Portal/BbsInt/side_menu');
$this->end();
?>

<div class="clearfix">
	<div id="commandContainer" class="flexbox-space-between">
		<ul id="commandAreaLeft" class="flexbox-flex-start">
			<!--コマンドリスト（左側）-->
			<?=
			$this->Html->tag(
					'li',
					'一覧へ',
					 ['id' => "buttonBackToMenu", 'class' => 'text-button command-button']
					)
			?>
		</ul>
		<ul id="commandAreaRight" class="flexbox-flex-end">
			<!--コマンドリスト（右側）-->
			<li id="commandNaiyouKakunin" class="text-button command-button">内容確認</li>
		</ul>
	</div>
</div>
<div id="requestContainer">
	<div id="titleArea">
		<!--タイトルコンテンツ-->
		<div class="flexbox-space-between">
			<div>
				<div class="title-main">社内掲示板　<?= ($this->request->getData('hidToukouCd', false)) ? '修正' : '投稿'?></div>
			</div>
		</div>
	</div>
	<div id="criteriaArea" style="display: none;">
		<?= $this->Form->create(false, ['url' => ['action' => 'kakunin'],'id' => 'touroku', 'name' => 'touroku']) ?>
			<!--抽出条件コンテンツ-->
			<input name="shoriId" id="shoriId" value="" type="hidden">
			<input id="idSearchAgainFlag" name="searchAgainFlag" value="false" type="hidden">
			<table id="criteriaTable" class="criteria-table">
				<tbody>
					<tr>
						<td class="criteria-cell-label">
							<label for="emailInput">投稿者</label>
						</td>
						<td>
							<?= h( $this->request->getData('hidToukouSha') ) ?>
						</td>
					</tr>
					<tr>
						<td class="criteria-cell-label">
							<label for="emailInput">投稿日</label>
						</td>
						<td>
							<?= StringUtility::formatYMDWjp(h($this->request->getData('hidToukouDay') ?? date('Y/m/d')))?>
						</td>
					</tr>
					<tr>
						<td class="criteria-cell-label">
							<label for="categoryInput">カテゴリ</label>
							<span class="badge badge-pill badge-red float-right">必須</span>
						</td>
						<td>
							<?= $this->Form->select('selCategory', $category ?? [],[
								'id' => 'categorySelect',
							]) ?>
						</td>
					</tr>
					<tr>
						<td class="criteria-cell-label">
							<label for="bbsSelect">掲示板</label>
							<span class="badge badge-pill badge-red float-right">必須</span>
						</td>
						<td id="keiziban">
							<?= $this->Form->select('selBbs', $keiziban ?? [],[
								'id' => 'bbsSelect',
							]) ?>
						</td>
					</tr>
					<tr>
						<td class="criteria-cell-label">
							<label for="titleInput">タイトル</label>
							<span class="badge badge-pill badge-red float-right">必須</span>
						</td>
						<td>
							<?= $this->Form->control('txtTitle', ['class' => 'titleInput', 'id' => 'titleInput', 'label' => false, 'maxlength' => 100, 'size' => '40']) ?>
							<label for="titleInput">(全角50文字)</label>
							<br />
							<?= $this->Form->control('chkMustRes',['type' => 'checkbox', 'id' => 'kaitouCheck', 'label' => '要回答'] ) ?>
							<?= $this->Form->control('chkImportant',['type' => 'checkbox', 'id' =>  'importantCheck',  'label' => '重要'] ) ?>
						</td>
					</tr>
					<tr>
						<td class="criteria-cell-label">
							<label for="contentsInput">内容</label>
							<span class="badge badge-pill badge-red float-right">必須</span>
						</td>
						<td>
							<?= $this->Form->textarea('txtNaiyou',['class' => 'contentsInput', 'id' => 'contentsInput', 'rows' => 10, 'maxlength' => 2048]) ?>
							<label>(全角1024文字)</label>
						</td>
					</tr>
					<tr>
						<td class="criteria-cell-label">
							<label for="file_name">添付ファイル</label>
						</td>
						<td>
							<?php if(empty($wkFiles)): ?>
							<div class="file-group">
								<div id="file_clear_icon"
									class="clear-btn default-button text-button inline-div file_clear_icon" style="display: none;">
									<?= $this->Html->image('Portal/button/fileDeleteBgWhite.png', ['width'=>'16', 'height'=>'16']); ?>
								</div>
								<input type="hidden" class="fileName">
								<div id="file_select_icon"
									class="default-button text-button inline-div file_select_icon">
									参照<span class="glyphicon glyphicon-folder-open"
										aria-hidden="true"></span>
								</div>
								<label id="upFile" class="upFile"></label>
								<div id="file_add_icon" class="add-btn default-button text-button inline-div">追加</div>
							</div>
							<?php endif; ?>
							<?php foreach ($wkFiles ?? [] as $file): ?>
							<div class="file-group">
								<div id="file_clear_icon"
									class="clear-btn default-button text-button inline-div file_clear_icon" style="display: none;">
									<?= $this->Html->image('Portal/button/fileDeleteBgWhite.png', ['width'=>'16', 'height'=>'16']); ?>
								</div>
								<input type="hidden" class="fileName" value="<?= $file['ﾌｧｲﾙ名'] ?? '' ?>">
								<div id="file_select_icon"
									class="default-button text-button inline-div file_select_icon">
									参照<span class="glyphicon glyphicon-folder-open"
										aria-hidden="true"></span>
								</div>
								<label id="upFile" class="upFile"></label>
								<div id="file_add_icon" class="add-btn default-button text-button inline-div">追加</div>
							</div>
							<?php endforeach; ?>
						</td>
					</tr>
					<tr>
						<td class="criteria-cell-label">
							<label for="emailInput">E-mail</label>
						</td>
						<td>
							<?= $this->Form->control('txtEMail', ['type' => 'email', 'label' => false, 'class' => 'emailInput', 'id'  =>'emailInput', 'maxlength' => 50]); ?>
						</td>
					</tr>
					<tr>
						<td class="criteria-cell-label">
							<label for="contentsInput">掲載期間</label>
							<span class="badge badge-pill badge-red float-right">必須</span>
						</td>
						<td>
							 <?= $this->AspitFood->nengappi('selFrom', $minYear, $maxYear, '', ['prependBlank' => false]); ?>
	                    	～
	                    	<?= $this->AspitFood->nengappi('selTo', $minYear, $maxYear, '', ['prependBlank' => false]); ?>
						</td>
					</tr>
					<tr>
						<td class="criteria-cell-label">
							<label for="contentsInput">回答期限</label>
						</td>
						<td>
							 <?= $this->AspitFood->nengappi('selLimit', $minYear, $maxYear, '', ['prependBlank' => true]); ?>
	                	</td>
					</tr>

					<tr>
						<td class="criteria-cell-label">
							<label for="kaitouInput">回答の閲覧</label>
						</td>
						<td>
						<?= $this->Form->radio(
							'rdoAccessOk'
							,[1 => ' 許可する',0 => ' 許可しない']
						) ?>
						</td>
					</tr>
					<tr>
						<td class="criteria-cell-label">
							<label for="toukousakiInput">投稿先指定</label>
							<span class="badge badge-pill badge-red float-right">必須</span>
						</td>
						<td>
							<label for="patternSelect">投稿先パターン</label>
							<?= $this->element('/portal/BbsInt/toukousaki_pattern_selectBox'); ?>
							<?= $this->Form->button('パターン修正', ['id' => 'patternTeisei',
																'type' => 'button',
																'class' => 'default-button auto-width text-button inline-div',
																'style' => 'visibility: hidden;']) ?>
							<br />
							<span id='toukousakiSelectBox'>
							<?= $this->element('/portal/BbsInt/toukousaki_selectBox'); ?>
							</span>
							<?= $this->Form->button('投稿先選択', ['id' => 'postselect',
																'type' =>'button',
																'class' => 'default-button auto-width text-button inline-div']) ?>
						</td>
					</tr>
				</tbody>
			</table>
			<?= $this->Form->hidden('hidSysDate') ?>
			<?= $this->Form->hidden('hidToukouSha') ?>
			<?= $this->Form->hidden('hidToukouCd') ?>
			<?= $this->Form->hidden('hidFileUploadSuccess') ?>
			<?= $this->Form->hidden('hidProcid') ?>
			<?= $this->Form->hidden('hidSessionID') ?>
			<?= $this->Form->hidden('hidDispMode') ?>
			<?= $this->Form->hidden('hidChikuList') ?>
			<?= $this->Form->hidden('hidGyotaiList') ?>
			<?= $this->Form->hidden('chkUseKigyo') ?>
			<?= $this->Form->hidden('selKigyo') ?>
			<?= $this->Form->hidden('chkUseShiire') ?>
			<?= $this->Form->hidden('selShiire') ?>
			<?= $this->Form->hidden('chkUseMaker') ?>
			<?= $this->Form->hidden('selMaker') ?>
			<?= $this->Form->hidden('MotoGamen') ?>
			<?= $this->Form->hidden('hidSelectMode') ?>
			<?= $this->Form->hidden('hidPhase') ?>
			<?= $this->Form->hidden('selToukouList', ['value' => implode(',',  Hash::combine($this->request->getData('selToukouLst'), '{n}.ｺｰﾄﾞ','{n}.名称'))]) ?>
			<?= $this->Form->hidden('hidChangeToukousakiFlag', ['value' => '0']) ?>

			<?php
				foreach (Hash::flatten($hikitugiData + ['hidDispMode' => 2]) as $key => $value){
					echo $this->Form->hidden($key,['value' => $value, 'secure' => 'skip']);
				}
			?>

		<?= $this->Form->end() ?>
	</div>
	<div id="requestAdditionContainer" style="display: none;">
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


<?= $this->Form->create('', ['target' => 'dummy_frame', 'class' => 'fileupload-form', 'type' => 'file', 'url' => ['action' => 'fileupload'], 'hidden' => true]); ?>
<?= $this->Form->hidden('hidDelFlg'); ?>
<?= $this->Form->controll('fileInput', ['type' => 'file']); ?>
<?= $this->Form->controll('hidFileName'); ?>
<?= $this->Form->hidden('hidSysDate'); ?>
<?= $this->Form->end(); ?>

<?= $this->Form->create('', ['target' => 'dummy_frame', 'class' => 'fileupload-form', 'type' => 'file', 'url' => ['action' => 'fileupload'], 'hidden' => true]); ?>
<?= $this->Form->hidden('hidDelFlg'); ?>
<?= $this->Form->controll('fileInput', ['type' => 'file']); ?>
<?= $this->Form->controll('hidFileName'); ?>
<?= $this->Form->hidden('hidSysDate'); ?>
<?= $this->Form->end(); ?>

<?= $this->Form->create('', ['target' => 'dummy_frame', 'class' => 'fileupload-form', 'type' => 'file', 'url' => ['action' => 'fileupload'], 'hidden' => true]); ?>
<?= $this->Form->hidden('hidDelFlg'); ?>
<?= $this->Form->controll('fileInput', ['type' => 'file']); ?>
<?= $this->Form->controll('hidFileName'); ?>
<?= $this->Form->hidden('hidSysDate'); ?>
<?= $this->Form->end(); ?>

<?= $this->Form->create('', ['hidden' => true, 'url' => ['action' => 'wkFileDelete'], 'id' => 'fileDestroy']) ?>
<?= $this->Form->hidden('hidSysDate'); ?>
<?= $this->Form->end(); ?>


<?= $this->Form->create('', ['hidden' => true, 'url' => ['action' => 'kensaku'], 'id' => 'backForm']) ?>
<?php
	foreach (Hash::flatten($hikitugiData) as $key => $value){
		echo $this->Form->hidden($key,['value' => $value, 'secure' => 'skip']);
	}
?>
<?= $this->Form->end(); ?>

<iframe class="iframe" name='dummy_frame' style="display:none"></iframe>

<?php $this->start('modal') ?>
	<?= $this->Html->image('Portal/icon/pageTop.png', ['id' => 'idScrollBlock', 'title' => "画面の上部にスクロール"]) ?>
	<?= $this->Html->image('Portal/icon/LoadingWait.gif', ['id' => 'imageLoadingWait']) ?>
	<div id="layerLevel3Container" class="layer-container layer-container-3"></div>
	<div id="layerLevel2Container" class="layer-container layer-container-2"></div>
	<div id="layerLevel1Container" class="layer-container layer-container-1"></div>
	<div id="layerCalenderContainer" class="layer-container"><?= $this->element('layerCalender') ?></div>
	<div id="layerLoadingWaitBackground" class="layer-background"></div>
	<div id="layerLevel3Background" class="layer-background"></div>
	<div id="layerLevel2Background" class="layer-background"></div>
	<div id="layerLevel1Background" class="layer-background"></div>
<?php $this->end() ?>

<?php
//**************************************************************************
//***************ここからレイヤーパート*************************************
//**************************************************************************
?>
<?= $this->Form->hidden('hidLayerCloseFlag'); ?>

<!-- 投稿先選択画面用のform -->
<?= $this->Form->create(null, [ "id" => "frmToukousakiSentaku",
								"name" => "frmToukousakiSentaku",
								"type" => "post",
								"url" => "/portal/bbs-int/toukousakiSentaku"]); ?>

	<!-- 引継ぎに関係するhidden -->
	<?= $this->Form->hidden('hidMotoGamen') ?>
	<?= $this->Form->hidden('hidSelectMode') ?>
	<?= $this->Form->hidden('hidToukouList') ?>

	<!-- レイヤー(投稿先選択) -->
	<div id="modal-postselect" class="modal fade" tabindex="-1" data-backdrop="true" >
		<div class="modal-dialog modal-lg" >
			<div class="modal-content" >
				<div id="responseContainer_toukousaki_sentaku"></div>
			</div>
		</div>
	</div>
	<!-- レイヤー(投稿先選択) -->
<?= $this->Form->end(); ?>

<!-- パターン登録画面用のform -->
<?= $this->Form->create(null, [ "id" => "frmPatternTouroku",
								"name" => "frmPatternTouroku",
								"type" => "post",
								"url" => "/portal/bbs-int/patternTouroku"]); ?>
	<!-- 引継ぎに関係するhidden -->
	<?= $this->Form->hidden('hidMotoGamen') ?>
	<?= $this->Form->hidden('hidSelectMode') ?>
	<?= $this->Form->hidden('hidToukouList') ?>
	<?= $this->Form->hidden('hidPatternName') ?>
	<?= $this->Form->hidden('hidPatternCd') ?>

	<!-- レイヤー(パターン登録) -->
	<div id="modal-pattern-regist" class="modal fade" tabindex="-1" data-backdrop="true" >
		<div class="modal-dialog modal-lg" >
			<div class="modal-content" >
				<div id="responseContainer_pattern_touroku"></div>
			</div>
		</div>
	</div>
	<!-- レイヤー(パターン登録) -->
<?= $this->Form->end(); ?>

<!-- パターン修正画面用のform -->
<?= $this->Form->create(null, [ "id" => "frmPatternTeisei",
								"name" => "frmPatternTeisei",
								"type" => "post",
								"url" => "/portal/bbs-int/patternTeisei"]); ?>
	<!-- 引継ぎに関係するhidden -->
	<?= $this->Form->hidden('hidMotoGamen') ?>
	<?= $this->Form->hidden('hidSelectMode') ?>
	<?= $this->Form->hidden('hidToukouList') ?>
	<?= $this->Form->hidden('hidPatternName') ?>
	<?= $this->Form->hidden('hidPatternCd') ?>

	<!-- レイヤー(パターン修正) -->
	<div id="modal-pattern-edit" class="modal fade" tabindex="-1" data-backdrop="true" >
		<div class="modal-dialog modal-lg" >
			<div class="modal-content" >
				<div id="responseContainer_pattern_teisei"></div>
			</div>
		</div>
	</div>
	<!-- レイヤー(パターン修正) -->
<?= $this->Form->end(); ?>
