<?php
use App\Common\Item\AspitSession;
use App\Common\Utility\StringUtility;
use App\Common\Enum\Portal\ToukouTaishou;
use App\Common\Enum\UserType;
$aspitSession = new AspitSession($this->request->session());
?>
<script>
$(window).on('load',function(){
<?php if($resultMessage != '' && $agstrPhase == '2'): ?>
	$('#dataDelete').prop("disabled", true);
	$('#dataModify').prop("disabled", true);
	$('#dataCopy').prop("disabled", true);
	alert('<?= h($resultMessage ) ?>');
<?php endif; ?>
});
</script>
<div id="mainAreaContainer with-container-fluid">
	<div class="clearfix">
		<div id="commandContainer" class="flexbox-space-between">
			<ul id="commandAreaLeft" class="flexbox-flex-start">
				<!--コマンドリスト（左側）-->
				<?php
					echo $this->Form->button('一覧へ',
							["id" => "toIchiranMeisai",
							 "class" => "text-button command-button",]);
					$prev = "";
					$next = "";
					$pnflg = false;
					foreach($meisaiGetToukouNo as $toukouNo):
						if ($pnflg):
							$prev = $toukouNo['投稿番号'];
							break;
						endif;
						if ($toukouNo['投稿番号'] == $data["hidToukouNo"]):
							$pnflg = true;
						else:
							$next = $toukouNo['投稿番号'];
						endif;
					endforeach;
					if ($prev != ""):
						echo $this->Form->button("前へ",
								["class" => "text-button command-button",
								 "id" => "prevData",
								 "value" => $prev
								]);
					endif;
					if ($next != ""):
						echo $this->Form->button("次へ",
								["class" => "text-button command-button",
								 "id" => "nextData",
								 "value" => $next
								]);
					endif;
				?>
			</ul>
			<ul id="commandAreaLeft" class="flexbox-flex-end">
				<!--コマンドリスト（右側）-->
				<?php
					if ($aspitSession->logonUserType() == 1):
						echo $this->Form->button("複写登録",
							["class" => "text-button command-button",
									"id" => "dataCopy"
							]);
						echo $this->Form->button("修正",
								["class" => "text-button command-button",
										"id" => "dataModify"
								]);
						echo $this->Form->button("削除",
							["class" => "text-button command-button",
							 "id" => "dataDelete"
							]);
					endif;
				?>
			</ul>
		</div>
	</div>
	<div id="requestContainer">
		<?= $this->Form->create(null, ["name" => "frmOshirase", "type" => "post", "target" => "_parent",  "url" => "/portal/inf/meisai"]); ?>
		<?php
			echo $this->Form->hidden("hidDtlFlg", ["value" => $data["hidDtlFlg"]]);
			echo $this->Form->hidden("hidToukouNo", ["value" => $data["hidToukouNo"]]);
			echo $this->Form->hidden("hidPhase", ["value" => $data["hidPhase"]]);
			echo $this->Form->hidden("hidKensakuHoukou", ["value" => $data["hidKensakuHoukou"]]);
			echo $this->Form->hidden("hidRcdNumber", ["value" => $data["hidRcdNumber"]]);
			echo $this->Form->hidden("hidKensakuFlg", ["value" => $data["hidKensakuFlg"]]);
			echo $this->Form->hidden("hidListPhase", ["value" => $data["hidListPhase"]]);
			echo $this->Form->hidden("hidHoziKensu", ["value" => $data["selHyoujiKensuList"]]);
			echo $this->Form->hidden("hidHoziCategory", ["value" => $data["selCategory"]]);
			echo $this->Form->hidden("hidHoziToukouTaishou", ["value" => $data["selToukoutaishou"]]);
			echo $this->Form->hidden("hidHoziKeyword", ["value" => $data["txtKeyword"]]);
			echo $this->Form->hidden("hidHoziAndOr", ["value" => $data["rdoAndOr"]]);
			echo $this->Form->hidden("hidHoziDateFromY", ["value" => $data["selKeisaiFrom_Y"]]);
			echo $this->Form->hidden("hidHoziDateFromM", ["value" => $data["selKeisaiFrom_M"]]);
			echo $this->Form->hidden("hidHoziDateFromD", ["value" => $data["selKeisaiFrom_D"]]);
			echo $this->Form->hidden("hidHoziDateToY", ["value" => $data["selKeisaiTo_Y"]]);
			echo $this->Form->hidden("hidHoziDateToM", ["value" => $data["selKeisaiTo_M"]]);
			echo $this->Form->hidden("hidHoziDateToD", ["value" => $data["selKeisaiTo_D"]]);
			echo $this->Form->hidden("hidHoziTemp", ["value" => $data["rdoTemp"]]);
			echo $this->Form->hidden("hidHoziJuyo", ["value" => $data["chkJuyo"]]);
			echo $this->Form->hidden("hidHoziSentaku", ["value" => $data["hidHoziSentaku"]]);
			echo $this->Form->hidden("hidCategory", ["value" => $afGetOshiraseData['ｶﾃｺﾞﾘCD']]);
			echo $this->Form->hidden("hidCategoryNm", ["value" => $afGetOshiraseData['ｶﾃｺﾞﾘ名称']]);
			echo $this->Form->hidden("hidToukoutaishou", ["value" => $afGetOshiraseData['投稿対象区分']]);
			echo $this->Form->hidden("selHyoujiKensuList", ["value" => $data["selHyoujiKensuList"]]);
			echo $this->Form->hidden("selCategory", ["value" => $data['selCategory']]);
			echo $this->Form->hidden("txtTitle", ["value" => $afGetOshiraseData['ﾀｲﾄﾙ']]);
			echo $this->Form->hidden("txtGaiyou", ["value" => $afGetOshiraseData['ｻﾌﾞﾀｲﾄﾙ']]);
			echo $this->Form->hidden("txtNaiyou", ["value" => $afGetOshiraseData['内容']]);
			echo $this->Form->hidden("selToukoutaishou", ["value" => $data['selToukoutaishou']]);
			echo $this->Form->hidden("txtEmail", ["value" => $afGetOshiraseData["ﾒｰﾙｱﾄﾞﾚｽ"]]);
			echo $this->Form->hidden("chkJuyo2", ["value" => $afGetOshiraseData["重要ﾌﾗｸﾞ"]]);
			echo $this->Form->hidden("chkPopupDisp", ["value" => $afGetOshiraseData["ﾎﾟｯﾌﾟｱｯﾌﾟﾌﾗｸﾞ"]]);
			echo $this->Form->hidden("selToukouKikanYFrom[year]", ["value" => explode("/", $afGetOshiraseData['掲載開始日'])[0]]);
			echo $this->Form->hidden("selToukouKikanMFrom[month]", ["value" => explode("/", $afGetOshiraseData['掲載開始日'])[1]]);
			echo $this->Form->hidden("selToukouKikanDFrom[day]", ["value" => explode("/", $afGetOshiraseData['掲載開始日'])[2]]);
			echo $this->Form->hidden("selToukouKikanYTo[year]", ["value" => explode("/", $afGetOshiraseData['掲載終了日'])[0]]);
			echo $this->Form->hidden("selToukouKikanMTo[month]", ["value" => explode("/", $afGetOshiraseData['掲載終了日'])[1]]);
			echo $this->Form->hidden("selToukouKikanDTo[day]", ["value" => explode("/", $afGetOshiraseData['掲載終了日'])[2]]);
			echo $this->Form->hidden("txtKeyword", ["value" => $data["txtKeyword"]]);
			echo $this->Form->hidden("rdoAndOr", ["value" => $data["rdoAndOr"]]);
			echo $this->Form->hidden("chkTitle", ["value" => $data['chkTitle']]);
			echo $this->Form->hidden("chkNaiyou", ["value" => $data['chkNaiyou']]);
			echo $this->Form->hidden("selKeisaiFrom_Y", ["value" => $data["selKeisaiFrom_Y"]]);
			echo $this->Form->hidden("selKeisaiFrom_M", ["value" => $data["selKeisaiFrom_M"]]);
			echo $this->Form->hidden("selKeisaiFrom_D", ["value" => $data["selKeisaiFrom_D"]]);
			echo $this->Form->hidden("selKeisaiTo_Y", ["value" => $data["selKeisaiTo_Y"]]);
			echo $this->Form->hidden("selKeisaiTo_M", ["value" => $data["selKeisaiTo_M"]]);
			echo $this->Form->hidden("selKeisaiTo_D", ["value" => $data["selKeisaiTo_D"]]);
			echo $this->Form->hidden("rdoTemp", ["value" => $data["rdoTemp"]]);
			echo $this->Form->hidden("chkJuyo", ["value" => $data["chkJuyo"]]);
			echo $this->Form->hidden("chkExtraSearch", ["value" => $data["chkExtraSearch"]]);
			echo $this->Form->hidden("hidFileRealOld", ["value" => $data["hidFileRealOld"]]);
			echo $this->Form->hidden("hidSoushin", ["value" => $afGetOshiraseData['ﾒｰﾙ送信ﾌﾗｸﾞ']]);
		?>
		<div id="titleArea">
			<!--タイトルコンテンツ-->
			<div class="flexbox-space-between">
				<div>
					<div class="title-main">ASPITからのお知らせ</div>
				</div>
			</div>
		</div>
		<div id="criteriaArea">
				<!--抽出条件コンテンツ-->
				<input name="shoriId" id="shoriId" value="" type="hidden">
				<input id="idSearchAgainFlag" name="searchAgainFlag" value="false" type="hidden">
				<table id="criteriaTable" class="criteria-table">
					<tbody>
						<tr>
							<td class="criteria-cell-label">
								<label for="updateUser">投稿者</label>
							</td>
							<td>
								<label id="updateUser">
									<?= h($afGetOshiraseData['投稿者名称']) ?>
									<?php if(!empty($afGetOshiraseData['ﾒｰﾙｱﾄﾞﾚｽ'])): ?>
										(<a href="mailto:<?= h($afGetOshiraseData['ﾒｰﾙｱﾄﾞﾚｽ']) ?>"><?= h($afGetOshiraseData['ﾒｰﾙｱﾄﾞﾚｽ']) ?></a>)
									<?php endif; ?>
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
									if(!empty($afGetOshiraseData['更新日付'])):
										$fromDate = StringUtility::formatYMDWHMjp($afGetOshiraseData['更新日付']);
										echo h($fromDate);
									endif;
								?>
								</label>
							</td>
						</tr>
						<tr>
							<td class="criteria-cell-label">
								<label for="searchKeyword">カテゴリ</label>
							</td>
							<td>
								<label id="updateUser">
									<?= h($afGetOshiraseData['ｶﾃｺﾞﾘ名称']); ?>
								</label>
							</td>
						</tr>
						<tr>
							<td class="criteria-cell-label">
								<label for="title">タイトル</label>
							</td>
							<td>
								<?php if($afGetOshiraseData['重要ﾌﾗｸﾞ'] == 1): ?>
									<?= $this->Html->image("Portal/icon/parts_7-1.png", ['class' => 'icon-img', 'title' => '重要', 'alt' => '']); ?>
								<?php endif; ?>
								<label id="title">
									<?= lfToBr(h($afGetOshiraseData['ﾀｲﾄﾙ'])); ?>
								</label>
							</td>
						</tr>
						<?php if($aspitSession->logonUserType() == UserType::ASPIT): ?>
						<tr>
							<td class="criteria-cell-label">
								<label for="popup">ポップアップ表示</label>
							</td>
							<td>
								<label id="popup">
									<?= $afGetOshiraseData['ﾎﾟｯﾌﾟｱｯﾌﾟﾌﾗｸﾞ'] ? 'する' : 'しない' ?>
								</label>
							</td>
						</tr>
						<?php endif; ?>
						<tr>
							<td class="criteria-cell-label">
								<label for="overview">概要</label>
							</td>
							<td>
								<label id="overview">
									<?= nl2br(h($afGetOshiraseData['ｻﾌﾞﾀｲﾄﾙ'])); ?>
								</label>
							</td>
						</tr>
						<tr>
							<td class="criteria-cell-label">
								<label for="detail">内容</label>
							</td>
							<td>
								<label id="detail">
									<?= lfToBr(h($afGetOshiraseData['内容'])); ?>
								</label>
							</td>
						</tr>
						<tr>
							<td class="criteria-cell-label">
								<label for="toukouKikan">
									投稿期間
								</label>
							</td>
							<td>
								<label id="toukouKikan">
									<?php
										$startDate = !empty($afGetOshiraseData['掲載開始日']) ? StringUtility::formatYMDWjp($afGetOshiraseData['掲載開始日']) : "";
										$endDate = !empty($afGetOshiraseData['掲載終了日']) ? StringUtility::formatYMDWjp($afGetOshiraseData['掲載終了日']) : "";
										echo h($startDate). "～". h($endDate);
									?>
								</label>
							</td>
						</tr>
						<tr>
							<td class="criteria-cell-label">
								<label for="attachFile">
									添付ファイル
								</label>
							</td>
							<td>
								<label id="attachFile">
									<?php
									if (!empty(h($meisaiGetOshiraseFileData['ファイル名1K']))) {
										$farr = explode(".", h($meisaiGetOshiraseFileData['ファイル名1K']));
										$postdata['hidImageFlg'] = in_array(strtoupper($farr[1]), array("JPEG", "JPG", "GIF", "TIF", "TIFF", "TIF", "PNG", "BMP")) ? "1" : "";
										$postdata['hidPdfFlg'] = strtoupper($farr[1]) == "PDF" ? "1" : "";
										$postdata['hidFileRealOld'] = h($meisaiGetOshiraseFileData['ファイル名1K']);
										$postdata['hidGamenFlg'] = "0";
										$postdata['hidOldFlg'] = "0";
										$postdata["hidToukouNo"] = $data["hidToukouNo"];
										echo $this->Form->postLink(h($meisaiGetOshiraseFileData['ファイル名1K']),
																	["controller" => "inf",
																	 "action" => "filedownload"],
																	 ["data" => $postdata,
																	  "block" => true,
														  				'method' => 'get',
																	  "target" => "_blank"]);
										}
									?>
								</label>
							</td>
						</tr>
						<?php if ($aspitSession->logonUserType() == 1): ?>
						<tr>
							<td class="criteria-cell-label">
								<label for="toukouTarget">
									投稿対象
								</label>
							</td>
							<td>
								<label for="toukouTarget">
								<?= ToukouTaishou::getList()[$afGetOshiraseData["投稿対象区分"]]; ?>
								<?php if ($afGetOshiraseData['ﾒｰﾙ送信ﾌﾗｸﾞ'] == '1'): ?>
									（投稿先へメール送信済み）
								<?php endif; ?>
								</label>
								<?php if ($afGetOshiraseData["投稿対象区分"] != '1'): ?>
										<br/>
										<?php
											$optionArr = array();
											foreach($meisaiGetDataToukousaki as $toukouSaki):
												if ($afGetOshiraseData["投稿対象区分"] == '2') {
													$xData = "";
													switch($toukouSaki["riyoukubun"]) {
														case '1':
															$xData = $toukouSaki["riyoukubun"] . ":ASPIT管理者";
															break;
														case '2':
															$xData = $toukouSaki["riyoukubun"] . ":取引先";
															break;
														case '3':
															$xData = $toukouSaki["riyoukubun"] . ":外食企業本部";
															break;
														case '4':
															$xData = $toukouSaki["riyoukubun"] . ":外食企業店舗";
															break;
														case '5':
															$xData = $toukouSaki["riyoukubun"] . ":SV";
															break;
														case '6':
															$xData = $toukouSaki["riyoukubun"] . ":メーカー";
															break;
												}
													$optionArr[h($toukouSaki["riyoukubun"])] = $xData;
												} else {
													$optionArr[h($toukouSaki["riyoukubun"])] = h($toukouSaki["riyoukubun"]);
												}
											endforeach;
											if(!empty($optionArr)){
												echo $this->Form->textarea("JohnDoe",
																["class" => "toukouSelect dispToukousaki w-90",
																 "rows" => "8",
																 "readonly" => true,
																 "value" => implode("\n",$optionArr),
																 "label" => false]);
											}
										?>
								<?php endif; ?>
							</td>
						</tr>
						<?php endif; ?>
					</tbody>
				</table>
		</div>
		<div id="requestAdditionContainer" style="display: none;">
			<!--要求部その他-->
			<div id="requestAdditionFlexContainer" class="flexbox-space-between">
				<div id="requestAdditionFlexLeft"></div>
				<div id="requestAdditionFlexCenter"></div>
				<div id="requestAdditionFlexRight"></div>
			</div>
		</div>
	</div>
	<?= $this->Form->end() ?>
	<?= $this->fetch('postLink') ?>
</div>
