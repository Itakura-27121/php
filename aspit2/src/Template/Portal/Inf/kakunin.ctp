<?php
use App\Common\Item\AspitSession;
use App\Common\Enum\Portal\ToukouTaishou;
use App\Common\Enum\Portal\Riyousya;
use App\Common\Utility\StringUtility;
$aspitSession = new AspitSession($this->request->session());
?>
<?php $this->assign('title', 'ASPITからのお知らせ'); ?>
<script>
$(window).on('load',function(){
<?php if ($resultMessage != ''): ?>
	$('#Return').prop("disabled", true);
	$('#Write').prop("disabled", true);
	alert('<?= h($resultMessage ) ?>');
	frmOshirase.hidPhase.value='';
	frmOshirase.selCategory.value = frmOshirase.hidHoziCategory.value;
	frmOshirase.selToukoutaishou.value = frmOshirase.hidHoziToukouTaishou.value;
	frmOshirase.chkJuyo.value = frmOshirase.hidHoziJuyo.value;
	frmOshirase.action='<?= $this->Url->build(['controller' => 'inf', 'action' => 'index']) ?>';
	frmOshirase.submit();
<?php endif; ?>
});
</script>
<?= $this->Form->create(null, ['name' => 'frmOshirase', 'type' => 'post', 'id' => 'frmOshirase', 'target' => '_parent', 'url' => '/portal/inf/kakunin']); ?>
<?php
	echo $this->Form->hidden("hidKensakuHoukou", ["value" => $data['hidKensakuHoukou']]);
	echo $this->Form->hidden("hidRcdNumber", ["value" => $data['hidRcdNumber']]);
	echo $this->Form->hidden("hidCreateDate", ["value" => $agStrCreateDate]);
	echo $this->Form->hidden("hidPhase", ["value" => $data['hidPhase']]);
	echo $this->Form->hidden("hidCategoryCd", ["value" => $data['selCategory']]);
	echo $this->Form->hidden("hidTitle", ["value" => $data['txtTitle']]);
	echo $this->Form->hidden("hidJuyo", ["value" => $data['chkJuyo2']]);
	echo $this->Form->hidden("hidPopupDisp", ["value" => $data['chkPopupDisp']]);
	echo $this->Form->hidden("hidGaiyou", ["value" => $data['txtGaiyou']]);
	echo $this->Form->hidden("hidNaiyou", ["value" => $data['txtNaiyou']]);
	echo $this->Form->hidden("hidToukouKikanYFrom", ["value" => $data['selToukouKikanFrom_Y']]);
	echo $this->Form->hidden("hidToukouKikanMFrom", ["value" => $data['selToukouKikanFrom_M']]);
	echo $this->Form->hidden("hidToukouKikanDFrom", ["value" => $data['selToukouKikanFrom_D']]);
	echo $this->Form->hidden("hidToukouKikanYTo", ["value" => $data['selToukouKikanTo_Y']]);
	echo $this->Form->hidden("hidToukouKikanMTo", ["value" => $data['selToukouKikanTo_M']]);
	echo $this->Form->hidden("hidToukouKikanDTo", ["value" => $data['selToukouKikanTo_D']]);
	echo $this->Form->hidden("hidEMail", ["value" => $data['txtEmail']]);
	echo $this->Form->hidden("hidSoushin", ["value" => $data['chkSoushin']]);
	echo $this->Form->hidden("hidToukouNo", ["value" => $data['hidToukouNo']]);
	echo $this->Form->hidden("hidCategoryNm", ["value" => $data['hidCategoryNm']]);
	echo $this->Form->hidden("hidFileRealOld", ["value" => $data['hidFileRealOld']]);
	echo $this->Form->hidden("hidListPhase", ["value" => $data['hidListPhase']]);
	echo $this->Form->hidden("hidSetteiFlg", ["value" => $data['hidSetteiFlg']]);
	//遷移からの戻り時、検索条件項目にセットする値↓
	echo $this->Form->hidden("hidHoziKensu", ["value" => $data['hidHoziKensu']]);
	echo $this->Form->hidden("hidHoziCategory", ["value" => $data['hidHoziCategory']]);
	echo $this->Form->hidden("hidHoziToukouTaishou", ["value" => $data['hidHoziToukouTaishou']]);
	echo $this->Form->hidden("hidHoziKeyword", ["value" => $data['hidHoziKeyword']]);
	echo $this->Form->hidden("hidHoziAndOr", ["value" => $data['hidHoziAndOr']]);
	echo $this->Form->hidden("hidHoziDateFromY", ["value" => $data['hidHoziDateFromY']]);
	echo $this->Form->hidden("hidHoziDateFromM", ["value" => $data['hidHoziDateFromM']]);
	echo $this->Form->hidden("hidHoziDateFromD", ["value" => $data['hidHoziDateFromD']]);
	echo $this->Form->hidden("hidHoziDateToY", ["value" => $data['hidHoziDateToY']]);
	echo $this->Form->hidden("hidHoziDateToM", ["value" => $data['hidHoziDateToM']]);
	echo $this->Form->hidden("hidHoziDateToD", ["value" => $data['hidHoziDateToD']]);
	echo $this->Form->hidden("hidHoziTemp", ["value" => $data['hidHoziTemp']]);
	echo $this->Form->hidden("hidHoziJuyo", ["value" => $data['hidHoziJuyo']]);
	echo $this->Form->hidden("hidHoziSentaku", ["value" => $data['hidHoziSentaku']]);
	echo $this->Form->hidden("hidKensakuFlg", ["value" => $data["hidKensakuFlg"]]);
	echo $this->Form->hidden("selCategory", ["value" => $data["selCategory"]]);
	echo $this->Form->hidden("selToukoutaishou", ["value" => $data["selToukoutaishou"]]);
	echo $this->Form->hidden("selHyoujiKensuList", ["value" => $data["selHyoujiKensuList"]]);
	echo $this->Form->hidden("txtTitle", ["value" => $data["txtTitle"]]);
	echo $this->Form->hidden("txtGaiyou", ["value" => $data["txtGaiyou"]]);
	echo $this->Form->hidden("txtNaiyou", ["value" => $data["txtNaiyou"]]);
	echo $this->Form->hidden("txtEmail", ["value" => $data["txtEmail"]]);
	echo $this->Form->hidden("txtKeyword", ["value" => $data["txtKeyword"]]);
	echo $this->Form->hidden("rdoAndOr", ["value" => $data["rdoAndOr"]]);
	echo $this->Form->hidden("rdoTemp", ["value" => $data["rdoTemp"]]);
	echo $this->Form->hidden("hidFileNmOld", ["value" => $data['fileName']]);
	echo $this->Form->hidden("fileName", ["value" => $data['fileName']]);
	echo $this->Form->hidden("chkTitle", ["value" => $data['chkTitle']]);
	echo $this->Form->hidden("chkNaiyou", ["value" => $data['chkNaiyou']]);
	echo $this->Form->hidden("chkJuyo", ["value" => $data['chkJuyo']]);
	echo $this->Form->hidden("selKeisaiFrom_Y", ["value" => $data['selKeisaiFrom_Y']]);
	echo $this->Form->hidden("selKeisaiFrom_M", ["value" => $data['selKeisaiFrom_M']]);
	echo $this->Form->hidden("selKeisaiFrom_D", ["value" => $data['selKeisaiFrom_D']]);
	echo $this->Form->hidden("selKeisaiTo_Y", ["value" => $data['selKeisaiTo_Y']]);
	echo $this->Form->hidden("selKeisaiTo_M", ["value" => $data['selKeisaiTo_M']]);
	echo $this->Form->hidden("selKeisaiTo_D", ["value" => $data['selKeisaiTo_D']]);
	echo $this->Form->hidden("chkExtraSearch", ["value" => $data["chkExtraSearch"]]);
	echo $this->Form->hidden("selToukouKikanFrom_Y", ["value" => $data['selToukouKikanFrom_Y']]);
	echo $this->Form->hidden("selToukouKikanFrom_M", ["value" => $data['selToukouKikanFrom_M']]);
	echo $this->Form->hidden("selToukouKikanFrom_D", ["value" => $data['selToukouKikanFrom_D']]);
	echo $this->Form->hidden("selToukouKikanTo_Y", ["value" => $data['selToukouKikanTo_Y']]);
	echo $this->Form->hidden("selToukouKikanTo_M", ["value" => $data['selToukouKikanTo_M']]);
	echo $this->Form->hidden("selToukouKikanTo_D", ["value" => $data['selToukouKikanTo_D']]);
	echo $this->Form->hidden("chkExtraSearch", ["value" => $data["chkExtraSearch"]]);
	echo $this->Form->hidden("chkJuyo2", ["value" => $data["chkJuyo2"]]);
	echo $this->Form->hidden("chkPopupDisp", ["value" => $data["chkPopupDisp"]]);
	echo $this->Form->end();
?>
	<!--遷移からの戻り時、検索条件項目にセットする値↑-->
<div id="mainAreaContainer with-container-fluid">
	<div class="clearfix">
		<div id="commandContainer" class="flexbox-space-between">
			<ul id="commandAreaLeft" class="flexbox-flex-start">
				<!--コマンドリスト（左側）-->
				<?= $this->Form->button('戻る',
					['id' => 'Return',
					 'class' => 'text-button command-button' ]);
				?>
			</ul>
			<ul id="commandAreaRight" class="flexbox-flex-end">
				<!--コマンドリスト（右側）-->
				<?= $this->Form->button('投稿',
					['id' => 'Write',
					 'class' => 'text-button command-button' ]);
				?>
			</ul>
		</div>
	</div>
	<div id="requestContainer">
		<div id="titleArea">
			<!--タイトルコンテンツ-->
			<div class="flexbox-space-between">
				<div>
					<div class="title-main">ASPITからのお知らせ　<?= (!empty($data['hidToukouNo'])) ? '修正' : '投稿'  ?>確認</div>
					<div class="title-sub">以下の内容で<?= (!empty($data['hidToukouNo'])) ? '修正' : '投稿'  ?>します。よろしいですか？</div>
				</div>
			</div>
		</div>
		<div id="criteriaArea">
			<!--抽出条件コンテンツ-->
				<input name="shoriId" id="shoriId" value="" type="hidden">
				<input id="idSearchAgainFlag" name="searchAgainFlag" value="false" type="hidden">
				<table id="criteriaTable" class="criteria-table">
					<tr>
						<td class="criteria-cell-label">
							<label for="updateUser">投稿者</label>
						</td>
						<td>
							<label id="updateUser">
								<?= h($aspitSession->read('Aspit.ComName'))." ".h($aspitSession->read('Aspit.BrcName')); ?>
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
						</td>
						<td>
							<label id="categoryInput">
								<?= h($data['hidCategoryNm']); ?>
							</label>
						</td>
					</tr>
					<tr>
						<td class="criteria-cell-label">
							<label for="titleInput">タイトル</label>
						</td>
						<td>
							<label id="titleInput">
								<?= h($data['txtTitle']); ?>
							</label>
						</td>
					</tr>
					<tr>
						<td class="criteria-cell-label">
							<label for="kindInput">種別</label>
						</td>
						<td>
							<label id="kindInput">
								<?= $data['chkJuyo2'] ? '重要' : '通常' ?>
							</label>
						</td>
					</tr>
					<tr>
						<td class="criteria-cell-label">
							<label for="popupInput">
								ポップアップ表示
							</label>
						</td>
						<td>
							<label id="popupInput">
								<?= $data['chkPopupDisp'] ? 'する' : 'しない' ?>
							</label>
						</td>
					</tr>
					<tr>
						<td class="criteria-cell-label">
							<label for="overviewInput">概要</label>
						</td>
						<td>
							<label id="overviewInput">
								<?= lfToBr(h($data['txtGaiyou'])); ?>
							</label>
						</td>
					</tr>
					<tr>
						<td class="criteria-cell-label">
							<label for="detailInput">内容</label>
						</td>
						<td>
							<label id="detailInput">
								<?= lfToBr(h($data['txtNaiyou'])); ?>
							</label>
						</td>
					</tr>
					<tr>
						<td class="criteria-cell-label">
							<label for="keisaiDayFrom">掲載開始日</label>
						</td>
						<td>
							<label id="keisaiDayFrom">
								<?php
									$fromDate = $data['selToukouKikanFrom_Y'].'/'.$data['selToukouKikanFrom_M'].'/'.$data['selToukouKikanFrom_D'];
									$data['fromDate'] = StringUtility::formatYMDWjp($fromDate);
									echo h($data['fromDate']);
								?>
							</label>
						</td>
					</tr>
					<tr>
						<td class="criteria-cell-label">
							<label for="keisaiDayTo">掲載終了日</label>
						</td>
						<td>
							<label id="keisaiDayTo">
								<?php
									$toDate = $data['selToukouKikanTo_Y'].'/'.$data['selToukouKikanTo_M'].'/'.$data['selToukouKikanTo_D'];
									$data['toDate'] = StringUtility::formatYMDWjp($toDate);
									echo h($data['toDate']);
								?>
							</label>
						</td>
					</tr>
					<tr>
						<td class="criteria-cell-label">
							<label for="attachFile">添付ファイル</label>
						</td>
						<td>
							<label for="attachFile">
								<?php
									if (!empty($afWKDataFileUpload['file'])):
										$postdata['hidImageFlg'] = $afWKDataFileUpload['agstrImageFlg'];
										$postdata['hidPdfFlg'] = $afWKDataFileUpload['agstrPdfFlg'];
										$postdata['hidFileRealOld'] = $afWKDataFileUpload['file'];
										$postdata['hidGamenFlg'] = "1";
										$postdata['hidOldFlg'] = "0";
										$postdata['hidCreateDate'] = $data['hidCreateDate'];
										echo $this->Form->postLink(h($afWKDataFileUpload['file']),
																	["controller" => "inf",
																	 "action" => "filedownload"],
																	 ["data" => $postdata,
														  				'method' => 'get',
																	  "target" => "_blank"]);
									endif;
								?>
							</label>
						</td>
					</tr>
					<tr>
						<td class="criteria-cell-label">
							<label for="email">E-mail</label>
						</td>
						<td>
							<?php if(!empty($data['txtEmail'])): ?>
								<a href="mailto:<?= h($data['txtEmail']); ?>"><?= h($data['txtEmail']); ?></a>
							<?php endif; ?>
						</td>
					</tr>
					<tr>
						<td class="criteria-cell-label">
							<label for="postTarget">投稿対象</label>
						</td>
						<td>
							<?= h(ToukouTaishou::getList()[$data['selToukoutaishou']]); ?><br />
							<?php if(!empty($afWKDataToukousaki)): ?>
		 						<?php
		 							if ($data['selToukoutaishou'] != '1'):
		 								$toukousakiArray = [];
			 							foreach ($afWKDataToukousaki as $toukousaki):
				 							$outValue = h(current($toukousaki));

				 							if($data['selToukoutaishou'] == 2):
				 								$outValue .= ":". Riyousya::getList()[current($toukousaki)];
				 							endif;
				 							$toukousakiArray[] = $outValue;
			 							endforeach;
		 						?>
		 						<textarea class="w-90" rows="3" readonly><?= implode("\n",$toukousakiArray)?></textarea>
		 						<?php
			 					 	endif;
		 						?>
							<?php endif; ?>
		 					<?php
			 					if(in_array($data['selToukoutaishou'], [1, 2])):
									echo $this->Form->checkbox('chkSoushin',
											['disabled' => true,
											 'class' => 'form-check-input',
											 'checked' => $data['chkSoushin'] == 1 ? true : false,
											 'hiddenField' => false,]);
									echo $this->Form->label('chkSoushin', '投稿先の緊急連絡先へメールを送信する');
		 						endif;
							?>
						</td>
					</tr>
				</table>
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
</div>
