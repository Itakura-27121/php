<?php
use Cake\Core\Configure;
use App\Common\Item\AspitSession;
use App\Common\Enum\Portal\ToukouTaishou;
use App\Common\Utility\StringUtility;
$aspitSession = new AspitSession($this->request->session());
?>
<?php $this->assign('title', 'ASPITからのお知らせ'); ?>
<script type="text/javascript">
$(function(){
	$('select[name="selCategory"]').on('change', function(){
		if (($('select[name="selCategory"]').val() > 0) && confirm('入力されている値を選択カテゴリの初期値で上書きします。よろしいですか？')) {
		<?php foreach ($agstrCategory as $category){ ?>
				if ($('select[name="selCategory"]').val() == <?= h( $category['ｶﾃｺﾞﾘCD'] ) ?>){
					$("#txtTitle").val('<?= h( $category['初期値_ﾀｲﾄﾙ'] ) ?>');
					$("#chkJuyo2").prop('checked', <?= $category['初期値_重要ﾒｯｾｰｼﾞﾌﾗｸﾞ'] ? 'true' : 'false' ?>);
					$("#chkPopupDisp").prop('checked', <?= $category['初期値_ﾎﾟｯﾌﾟｱｯﾌﾟﾌﾗｸﾞ'] ? 'true' : 'false' ?>);
					$("#txtGaiyou").val(<?= json_encode($category['初期値_概要']); ?>);
					$("#txtNaiyou").val(<?= json_encode($category['初期値_内容']); ?>);
				}
		<?php } ?>
		}
		frmOshirase.hidCategoryNm.value = $('select[name="selCategory"] option:selected').text();
	});
});
</script>

<?= $this->Form->create(null, ["name" => "frmOshirase", "type" => "file", "target" => "_self", "url" => "/portal/inf/kakunin"]); ?>
	<?php
		echo $this->Form->hidden("hidDtlFlg", ["value" => $data["hidDtlFlg"]]);
		echo $this->Form->hidden("hidToukouNo", ["value" => $data["hidToukouNo"]]);
		echo $this->Form->hidden("hidPhase", ["value" => $data["hidPhase"]]);
		echo $this->Form->hidden("hidToukoutaishou", ["value" => ""]);
		echo $this->Form->hidden("hidTaishouKigyouKbn", ["value" => ""]);
		echo $this->Form->hidden("hidTaishouKigyouCd", ["value" => ""]);
		echo $this->Form->hidden("hidTaishouMenuId", ["value" => ""]);
		echo $this->Form->hidden("hidTaishouTenpoCd", ["value" => ""]);
		echo $this->Form->hidden("hidTaishouUserId", ["value" => ""]);
		echo $this->Form->hidden("hidCreateDate", ["value" => $data["hidCreateDate"]]);
		echo $this->Form->hidden("hidKensakuHoukou", ["value" => $data["hidKensakuHoukou"]]);
		echo $this->Form->hidden("hidRcdNumber", ["value" => "0"]);
		echo $this->Form->hidden("hidKensakuFlg", ["value" => $data["hidKensakuFlg"]]);
		echo $this->Form->hidden("hidListPhase", ["value" => $data["hidListPhase"]]);
		echo $this->Form->hidden("hidHoziKensu", ["value" => $data["hidHoziKensu"]]);
		echo $this->Form->hidden("hidHoziCategory", ["value" => $data["hidHoziCategory"]]);
		echo $this->Form->hidden("hidHoziToukouTaishou", ["value" => $data["hidHoziToukouTaishou"]]);
		echo $this->Form->hidden("hidHoziKeyword", ["value" => $data["hidHoziKeyword"]]);
		echo $this->Form->hidden("hidHoziAndOr", ["value" => $data["hidHoziAndOr"]]);
		echo $this->Form->hidden("hidHoziTemp", ["value" => $data["hidHoziTemp"]]);
		echo $this->Form->hidden("hidHoziSentaku", ["value" => $data["hidHoziSentaku"]]);
		echo $this->Form->hidden("hidSetteiFlg", ["value" => $data["hidSetteiFlg"]]);
		echo $this->Form->hidden("hidChangeFlg", ["value" => $data["hidChangeFlg"]]);
		echo $this->Form->hidden("hidCategoryNm", ["value" => $data["hidCategoryNm"]]);
		echo $this->Form->hidden("hidHoziDateFromY", ["value" => $data["hidHoziDateFromY"]]);
		echo $this->Form->hidden("hidHoziDateFromM", ["value" => $data["hidHoziDateFromM"]]);
		echo $this->Form->hidden("hidHoziDateFromD", ["value" => $data["hidHoziDateFromD"]]);
		echo $this->Form->hidden("hidHoziDateToY", ["value" => $data["hidHoziDateToY"]]);
		echo $this->Form->hidden("hidHoziDateToM", ["value" => $data["hidHoziDateToM"]]);
		echo $this->Form->hidden("hidHoziDateToD", ["value" => $data["hidHoziDateToD"]]);
		echo $this->Form->hidden("hidHoziJuyo", ["value" => $data["hidHoziJuyo"]]);
		echo $this->Form->hidden("hidFileRealOld", ["value" => $data["hidFileRealOld"]]);
		//↓前画面項目↓
		echo $this->Form->hidden("selHyoujiKensuList", ["value" => $data['selHyoujiKensuList']]);
		echo $this->Form->hidden("txtKeyword", ["value" => $data['txtKeyword']]);
		echo $this->Form->hidden("rdoAndOr", ["value" => $data['rdoAndOr']]);
		echo $this->Form->hidden("chkTitle", ["value" => $data['chkTitle']]);
		echo $this->Form->hidden("chkNaiyou", ["value" => $data['chkNaiyou']]);
		echo $this->Form->hidden("rdoTemp", ["value" => $data['rdoTemp']]);
		echo $this->Form->hidden("chkExtraSearch", ["value" => $data['chkExtraSearch']]);
		echo $this->Form->hidden("chkJuyo", ["value" => $data['chkJuyo']]);
		echo $this->Form->hidden("selToukouKikanFrom_Y", ["value" => $data['selToukouKikanFrom_Y']]);
		echo $this->Form->hidden("selToukouKikanFrom_M", ["value" => $data['selToukouKikanFrom_M']]);
		echo $this->Form->hidden("selToukouKikanFrom_D", ["value" => $data['selToukouKikanFrom_D']]);
		echo $this->Form->hidden("selToukouKikanTo_Y", ["value" => $data['selToukouKikanTo_Y']]);
		echo $this->Form->hidden("selToukouKikanTo_M", ["value" => $data['selToukouKikanTo_M']]);
		echo $this->Form->hidden("selToukouKikanTo_D", ["value" => $data['selToukouKikanTo_D']]);
		echo $this->Form->hidden("selKeisaiFrom_Y", ["value" => $data['selKeisaiFrom_Y']]);
		echo $this->Form->hidden("selKeisaiFrom_M", ["value" => $data['selKeisaiFrom_M']]);
		echo $this->Form->hidden("selKeisaiFrom_D", ["value" => $data['selKeisaiFrom_D']]);
		echo $this->Form->hidden("selKeisaiTo_Y", ["value" => $data['selKeisaiTo_Y']]);
		echo $this->Form->hidden("selKeisaiTo_M", ["value" => $data['selKeisaiTo_M']]);
		echo $this->Form->hidden("selKeisaiTo_D", ["value" => $data['selKeisaiTo_D']]);
		//↑前画面項目↑
		echo $this->Form->hidden("toukousakiKensu", ["value" => $toukousakiKensu]);
	?>

<div id="mainAreaContainer with-container-fluid" scrolling="no">
	<div class="clearfix">
		<div id="commandContainer" class="flexbox-space-between">
			<ul id="commandAreaLeft" class="flexbox-flex-start">
				<!--コマンドリスト（左側）-->
				<?= $this->Form->button('一覧へ',
						["id" => "toIchiran",
						 'type' => 'button',
						 "class" => "text-button command-button",]);
				?>
			</ul>
			<ul id="commandAreaRight" class="flexbox-flex-end">
				<!--コマンドリスト（右側）-->
				<?= $this->Form->button('内容確認',
						["id" => "kakunin",
						 'type' => 'button',
						 "class" => "text-button command-button",]);
				?>
			</ul>
		</div>
	</div>
	<div id="requestContainer" class="scaleable">
		<div id="titleArea">
			<!--タイトルコンテンツ-->
			<div class="flexbox-space-between">
				<div>
					<div class="title-main">ASPITからのお知らせ　投稿</div>
				</div>
			</div>
		</div>
		<div id="criteriaArea">
			<!--抽出条件コンテンツ-->
				<input name="shoriId" id="shoriId" value="" type="hidden">
				<input id="idSearchAgainFlag" name="searchAgainFlag" value="false" type="hidden">
				<div id="resetInputButtonArea"></div>
				<table id="criteriaTable" class="criteria-table">
					<tr>
						<td class="criteria-cell-label">
							<label for="updateUser">投稿者</label>
						</td>
						<td>
							<label id="updateUser">
								<?= h($aspitSession->logonComName())." ".h($aspitSession->logonBrcName()); ?>
							</label>
						</td>
					</tr>
					<tr>
						<td class="criteria-cell-label">
							<label for="updateDate">投稿日</label>
						</td>
						<td>
							<label id="updateDate">
								<?php
									$nowDate = StringUtility::formatYMDWjp(date('Y/m/d'));
									echo h($nowDate);
								?>
							</label>
						</td>
					</tr>
					<tr>
						<td class="criteria-cell-label">
							<label for="categoryInput">カテゴリ</label>
							<span class="float-right badge badge-pill badge-red">必須</span>
						</td>
						<td>
							<?php
								$optionArr = array();
								foreach ($agstrCategory as $category) {
									if ($category === reset($agstrCategory)) { // 最初に 0 : ""を設定,追加
										$optionArr[0] = "";
									}
									$optionArr[h($category["ｶﾃｺﾞﾘCD"])] = h($category["ｶﾃｺﾞﾘ名称"]);
								}
								echo $this->Form->select("selCategory",
										$optionArr,
										[ "id" => "categoryInput",
										  "class"=>"categorySelect",
										  "label" => false]);
							?>
						</td>
					</tr>
					<tr>
						<td class="criteria-cell-label">
							<label for="titleInput">タイトル</label>
							<span class="float-right badge badge-pill badge-red">必須</span>
						</td>
						<td>
							<?= $this->Form->text('txtTitle',
									['class' => 'txtTitle',
									 'id' => 'txtTitle',
									 'value' => $data['txtTitle'],
									 'maxlength' =>100 ])
							?>
							<label>(全角50文字)</label>
							<br />
							<label for="important-input-0">
								<?= $this->Form->control('chkJuyo2',['type' => 'checkbox', 'id' => 'chkJuyo2', 'class' => 'form-check-input',  'label' => '重要'] ) ?>
							</label>
							<label for="popupDisplay-input-0">
								<?= $this->Form->control('chkPopupDisp',['type' => 'checkbox', 'id' => 'chkPopupDisp', 'class' => 'form-check-input',  'label' => 'ポップアップ表示'] ) ?>
							</label>
						</td>
					</tr>
					<tr>
						<td class="criteria-cell-label">
							<label for="overviewInput">概要</label>
							<span class="float-right badge badge-pill badge-red">必須</span>
						</td>
						<td>
							<?= $this->Form->textarea('txtGaiyou',
									['class' => 'txtGaiyou',
									 'id' => 'txtGaiyou',
									 'rows' => '10',
									 'value' => $data['txtGaiyou'],
									 'maxlength' =>1024 ]) ?>
							<label>(全角512文字)</label>
						</td>
					</tr>
					<tr>
						<td class="criteria-cell-label">
							<label for="contentsInput">内容</label>
							<span class="float-right badge badge-pill badge-red">必須</span>
						</td>
						<td>
							<?= $this->Form->textarea('txtNaiyou',
									['class' => 'txtNaiyou',
									 'rows' => '10',
									 'id' => 'txtNaiyou',
									 'value' => $data['txtNaiyou'],
									 'maxlength' =>2048 ]) ?>
							<label>(全角1024文字)</label>
						</td>
					</tr>
					<tr>
						<td class="criteria-cell-label">
							<label for="updateDateInput">投稿期間</label>
							<span class="float-right badge badge-pill badge-red">必須</span>
						</td>
						<td>
							<?php
								$fromDate = $data['selToukouKikanFrom_Y']."/". $data['selToukouKikanFrom_M']. "/". $data['selToukouKikanFrom_D'];
								$toDate = $data['selToukouKikanTo_Y']. "/". $data['selToukouKikanTo_M']. "/". $data['selToukouKikanTo_D'];
							?>
							<?= $this->AspitFood->nengappi('selToukouKikanFrom', $minYear, $maxYear, $fromDate, ['prependBlank' => false]); ?>
							 ～
							<?= $this->AspitFood->nengappi('selToukouKikanTo', $minYear, $maxYear, $toDate, ['prependBlank' => false]); ?>
						</td>
					</tr>
					<tr>
						<td class="criteria-cell-label">
							<label for="file_name">添付ファイル</label>
						</td>
						<td>
							<div class="input-group">
								<div id="file_clear_icon"
									class="clear-btn default-button text-button inline-div" style="display: none;">
									<?= $this->Html->image('Portal/button/fileDeleteBgWhite.png', ['width'=>'16', 'height'=>'16']); ?>
								</div>
								<div id="file_select_icon"
									class="default-button text-button inline-div">
									参照<span class="glyphicon glyphicon-folder-open"
										aria-hidden="true"></span>
								</div>
								<!--<?= $this->Form->file('file', ['id' => 'tmp', 'style' => 'display:none', 'class' => 'logo-input']) ?>-->
								<?= $this->Form->hidden('fileName', ['class' => 'fileName', 'label' => false, 'id' => 'fileName', "value" => $afGetWKUploadFileData['file']]) ?>
								<label id="upFile"></label>
							</div>
						</td>
					</tr>
					<tr>
						<td class="criteria-cell-label">
							<label for="emailInput">E-mail</label>
						</td>
						<td>
							<?= $this->Form->text('txtEmail', ['type' => 'email', 'id' => 'emailInput' , 'maxlength' => 50, 'value' => $data['txtEmail']]); ?>
						</td>
					</tr>
					<tr>
						<td class="criteria-cell-label">
							<label for="postTarget">投稿対象</label>
							<span class="float-right badge badge-pill badge-red">必須</span>
						</td>
						<td>
							<?php
								$xDisabled = "";
								$selected = 0;
								for($i = 0; $i <= 5; $i++){
									if($data['selToukoutaishou'] == $i){
										$selected = $i;
										if($i == 1 || $i == 2){
										} else {
											$xDisabled = "disabled";
										}
									}
								}
								$optionArr = array();
								$toukouTaishouList = ToukouTaishou::getList();
								foreach($toukouTaishouList as $key => $val){
									if ($val === reset($toukouTaishouList)) { // 最初に 0 : ""を設定,追加
										$optionArr[0] = "";
									}
									$optionArr[$key] = $val;
								}
								echo $this->Form->select('selToukoutaishou',
										$optionArr,
										['class'=>'displayCount',
										 'id' => 'displayCount',
										 'label' => false]);
								echo $this->Form->button('選択', ['type'=>'button',
																  'id' => 'postselect',
																  'class' => 'default-button text-button inline-div',
																  'data-url' => $this->Url->build(['controller' => 'inf', 'action' => 'pop']),
																  'data-toggle' => 'modal',
																 ]);
							?>
							<br />
							<?= $this->Form->control('chkSoushin',['name' => 'chkSoushin', 'type' => 'checkbox', 'id' => 'chkSoushin', 'class' => 'form-check-input', 'checked' => $data['chkSoushin'], 'label' => '投稿先の緊急連絡先へメールを送信する'] ); ?>
						</td>
					</tr>
				</table>
				<div id="idPopupBackgroundWrapper" class="PopupBackgroundWrapper" >&nbsp;</div>
				<?= $this->Html->image('Portal/icon/pageTop.png', ['id' => 'idScrollBlock', 'title' => "画面の上部にスクロール"]) ?>
		</div>
		<div id="requestAdditionContainer" style="display: none;  overflow:hidden;">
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
<!-- 利用区分選択投稿 -->
<div id="modal-postselect2" class="modal fade" tabindex="-1">
	<div class="modal-dialog modal-lg">
		<div class="modal-content">
			<div class="modal-header">
				<div class="float-left">
					<span class="Layer_Title">利用区分選択投稿</span>
				</div>
				<div class="float-right">
					<?= $this->Form->button('閉じる',
											['name' => 'close2',
											 'id' => 'close2',
											 'class' => 'btn btn-default align-middle',
											 'type' => 'button',
											 'data-dismiss' => "modal"]);
					?>
				</div>
			</div>

			<div class="modal-body">
				<div class="row" id="responseContainer2">
					<!-- show pop2.ctp area -->
				</div>
			</div>
			<div class="modal-footer">
				<?= $this->Form->button('設定',
										['name' => 'settei2',
										 'id' => 'settei2',
										 'class' => 'btn btn-primary',
										 'data-url' => $this->Url->build(['controller' => 'inf', 'action' => 'pop']),
										 'type' => 'button']);
				?>
			</div>
		</div>
	</div>
</div>
<!-- 利用区分選択投稿 -->

<!-- 企業選択投稿 -->
<div id="modal-postselect3" class="modal fade" tabindex="-1">
	<div class="modal-dialog modal-lg">
		<div class="modal-content">
			<div class="modal-header">
				<div class="float-left">
					<span class="Layer_Title">企業選択投稿</span>
				</div>
				<div class="float-right">
					<?= $this->Form->button('閉じる',
											['name' => 'close3',
											 'id' => 'close3',
											 'class' => 'btn btn-default align-middle',
											 'type' => 'button',
											 'data-dismiss' => "modal"]);
					?>
				</div>
			</div>

			<div class="modal-body">
				<div class="row" id="responseContainer3">
					<!-- show pop3.ctp area -->
				</div>
			</div>
			<div class="modal-footer">
				<?= $this->Form->button('設定',
										['name' => 'settei3',
										 'id' => 'settei3',
										 'class' => 'btn btn-primary',
										 'data-url' => $this->Url->build(['controller' => 'inf', 'action' => 'pop']),
										 'type' => 'button']);
				?>
			</div>
		</div>
	</div>
</div>
<!-- 企業選択投稿 -->


<!-- メニュー選択投稿 -->
<div id="modal-postselect4" class="modal fade" tabindex="-1">
	<div class="modal-dialog modal-lg">
		<div class="modal-content">
			<div class="modal-header">
				<div class="float-left">
					<span class="Layer_Title">メニュー選択投稿</span>
				</div>
				<div class="float-right">
					<?= $this->Form->button('閉じる',
												['name' => 'close4',
												 'id' => 'close4',
												 'class' => 'btn btn-default align-middle',
												 'type' => 'button',
												 'data-dismiss' => "modal"])
					?>
				</div>
			</div>

			<div class="modal-body">
				<div class="row" id="responseContainer4">
					<!-- show pop4.ctp area -->
				</div>
			</div>
			<div class="modal-footer">
				<?= $this->Form->button('設定',
										['name' => 'settei4',
										 'id' => 'settei4',
										 'class' => 'btn btn-primary',
										 'data-url' => $this->Url->build(['controller' => 'inf', 'action' => 'pop']),
										 'type' => 'button']);
				?>
			</div>
		</div>
	</div>
</div>
<!-- メニュー選択投稿 -->

<!-- ユーザ選択投稿 -->
<div id="modal-postselect5" class="modal fade" tabindex="-1">
	<div class="modal-dialog modal-lg">
		<div class="modal-content">
			<div class="modal-header">
				<div class="float-left">
					<span class="Layer_Title">ユーザ選択投稿</span>
				</div>
				<div class="float-right">
					<?= $this->Form->button('閉じる',
										['name' => 'close5',
										 'id' => 'close5',
										 'class' => 'btn btn-default align-middle',
										 'type' => 'button',
										 'data-dismiss' => "modal"])
					?>
				</div>
			</div>

			<div class="modal-body">
				<div class="row" id="responseContainer5">
					<!-- show pop5.ctp area -->
				</div>
			</div>
			<div class="modal-footer">
				<?= $this->Form->button('設定',
										['name' => 'settei5',
										 'id' => 'settei5',
										 'class' => 'btn btn-primary',
										 'data-url' => $this->Url->build(['controller' => 'inf', 'action' => 'pop']),
										 'type' => 'button']);
				?>
			</div>
		</div>
	</div>
</div>
<?= $this->Form->end(); ?>
<!-- ユーザ選択投稿 -->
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
<?php $this->end(); ?>

<?= $this->Form->create('', ['target' => 'dummy_frame', 'class' => 'fileupload-form', 'type' => 'file', 'url' => ['action' => 'fileupload'], 'hidden' => true]); ?>
<?= $this->Form->controll('fileInput', ['class' => 'fileInput', 'type' => 'file']); ?>
<?= $this->Form->hidden('hidDelFlg'); ?>
<?= $this->Form->hidden('hidFileName'); ?>
<?= $this->Form->hidden("hidCreateDate", ["value" => $data["hidCreateDate"]]); ?>
<?= $this->Form->end(); ?>
<iframe class="iframe" name='dummy_frame' style="display:none"></iframe>