<?php
use App\Common\Enum\Portal\HyoujiKensuList3;
use App\Common\Item\AspitSession;
use App\Common\Utility\StringUtility;
use App\Common\Enum\UserType;
use Cake\Utility\Hash;


$aspitSession = new AspitSession($this->request->session());

$this->start('aside');
// サイドバー表示部分
echo $this->element('Portal/BbsInt/side_menu');
$this->end();

if($detailGetKaitouList){
	$renbans = Hash::combine($detailGetRenbanKaitou, '{n}.連番', '{n}.要回答ﾌﾗｸﾞ');
}
?>

		<?= $this->Form->create(null, [ "name" => "frmBbsInt",
										"type" => "post",
										"target" => "_parent",
										"id" => "frmBbsInt",
										"url" => "/portal/BbsInt/detail"]); ?>
		<?php
			//hidden宣言
			echo $this->Form->hidden("hidSrcKeyWord", ["value" => $data['hidSrcKeyWord']]);
			echo $this->Form->hidden("hidMovePage", ["value" => $data['hidMovePage']]);
			echo $this->Form->hidden("hidDispNum", ["value" => $data['hidDispNum']]);
			echo $this->Form->hidden("hidSrcKeyWordRdoAnd", ["value" => $data['hidSrcKeyWordRdoAnd']]);
			echo $this->Form->hidden("hidSrcKeyWordChkTitle", ["value" => $data['hidSrcKeyWordChkTitle']]);
			echo $this->Form->hidden("hidSrcKeyWordChkNaiyou", ["value" => $data['hidSrcKeyWordChkNaiyou']]);
			echo $this->Form->hidden("hidSrcKeyWordChkToukou", ["value" => $data['hidSrcKeyWordChkToukou']]);
			echo $this->Form->hidden("hidSrcSelCategory", ["value" => $data['hidSrcSelCategory']]);
			echo $this->Form->hidden("hidSrcSelBbs", ["value" => $data['hidSrcSelBbs']]);
			echo $this->Form->hidden("hidSrcFromYear", ["value" => $data['hidSrcFromYear']]);
			echo $this->Form->hidden("hidSrcFromMonth", ["value" => $data['hidSrcFromMonth']]);
			echo $this->Form->hidden("hidSrcFromDay", ["value" => $data['hidSrcFromDay']]);
			echo $this->Form->hidden("hidSrcToYear", ["value" => $data['hidSrcToYear']]);
			echo $this->Form->hidden("hidSrcToMonth", ["value" => $data['hidSrcToMonth']]);
			echo $this->Form->hidden("hidSrcToDay", ["value" => $data['hidSrcToDay']]);
			echo $this->Form->hidden("hidSrcChkImportant", ["value" => $data['hidSrcChkImportant']]);
			echo $this->Form->hidden("hidSrcChkFile", ["value" => $data['hidSrcChkFile']]);
			echo $this->Form->hidden("hidSrcChkUnread", ["value" => $data['hidSrcChkUnread']]);
			echo $this->Form->hidden("hidSrcChkUnanswer", ["value" => $data['hidSrcChkUnanswer']]);
			echo $this->Form->hidden("hidSrcChkWait", ["value" => $data['hidSrcChkWait']]);
			echo $this->Form->hidden("hidSrcPrevSqlWhere", ["value" => $data['hidSrcPrevSqlWhere']]);
			echo $this->Form->hidden("hidToukouCd", ["value" => $data['hidToukouCd']]);
			echo $this->Form->hidden("hidToukouCdCsv", ["value" => $data['hidToukouCdCsv']]);
			echo $this->Form->hidden("hidFlgDel", ["value" => (($data['hidFlgDel'] == 1) ? true : $data['hidFlgDel'])]);
			echo $this->Form->hidden("hidSeqNo", ["value" => (($data['hidSeqNo'] == "") ? 0 : $data['hidSeqNo'])]);
			echo $this->Form->hidden("hidSysDate", ["value" => $data['hidSysDate']]);
			echo $this->Form->hidden("hidSessionID", ["value" => $data['hidSessionID']]);
			echo $this->Form->hidden("hidAnswerFlg", ["value" => $detailGetBbsIntData[0]['被回答ﾌﾗｸﾞ']]);
			echo $this->Form->hidden("hidDispMode", ["value" => $data['hidDispMode']]);
			echo $this->Form->hidden("hidProcid", ["value" => $data['hidProcid']]);
			echo $this->Form->hidden("hidKaisou", ["value" => 0]);
			echo $this->Form->hidden("hidUpdFlg", ["value" => $data['hidUpdFlg']]);
			echo $this->Form->hidden("hidParentSeqNo", ["value" => $data['hidParentSeqNo']]);
			echo $this->Form->hidden("hidMaxCount", ["value" => $data['hidMaxCount']]);
			echo $this->Form->hidden("hidPageNo", ["value" => $data['hidPageNo']]);
		?>

	<div id="mainAreaContainer">
		<div class="clearfix">
			<div id="commandContainer" class="flexbox-space-between">
				<ul id="commandAreaLeft" class="flexbox-flex-start">
					<!--コマンドリスト（左側）-->
					<li id="commandKaikakeShogo" class="text-button command-button submit" data-action="<?= $this->Url->build(['controller' => 'bbsInt', 'action' => 'kensaku']) ?>">一覧へ</li>
					<?php
						$prev = "";
						$next = "";
						$pnflg = false;
						foreach($detailGetToukouNo as $toukouNo) {
							if ($pnflg) {
								$prev = $toukouNo;
								break;
							}
							if ($toukouNo == $data["hidToukouCd"]) {
								$pnflg = true;
							} else {
								$next = $toukouNo;
							}
						}
						if ($prev != "") {
						?>
							<li id="commandKaikakeShogo" class="text-button command-button moverecord" data-key='<?=$prev?>'>前へ</li>
						<?php
						}
						if ($next != "") {
						?>
							<li id="commandKaikakeShogo" class="text-button command-button moverecord" data-key='<?=$next?>'>次へ</li>
						<?php
						}
					?>
				</ul>
			</div>
		</div>
		<div id="requestContainer">
			<div id="titleArea">
				<!--タイトルコンテンツ-->
				<div class="flexbox-space-between">
					<div>
						<div class="title-main">社内掲示板</div>
					</div>
				</div>
			</div>
			<div id="criteriaArea" style="display: none;">
				<!--抽出条件コンテンツ-->
				<input name="shoriId" id="shoriId" value="" type="hidden">
				<input id="idSearchAgainFlag" name="searchAgainFlag" value="false" type="hidden">
				<div class="margin-lr15">
					<div class="flexbox-space-between">
						<?php $sinkiClass =
								$detailGetBbsIntData[0]['自投稿ﾌﾗｸﾞ'] ? 'text-green' : (
								!$detailGetBbsIntData[0]['既読ﾌﾗｸﾞ'] ? 'text-blue' :
								'text-gray')
						?>
						<ul class="<?= $sinkiClass ?> flexbox-flex-start ">
							<!--コマンドリスト（左側）-->

							<?php if($detailGetBbsIntData[0]['重要ﾌﾗｸﾞ'] == 1): ?>
								<?= $this->Html->image("Portal/icon/parts_7-1.png", ['class' => 'icon-img kaitou-imp', 'title' => '重要', 'alt' => '']); ?>
							<?php endif; ?>
							<h3><?= h($detailGetBbsIntData[0]['ﾀｲﾄﾙ']) ?></h3>
						</ul>
						<ul class="flexbox-flex-end">
							<!--コマンドリスト（右側）-->
							<?php if($detailGetBbsIntData[0]['回答可能ﾌﾗｸﾞ']): ?>
							<li name="kaitou"
								class="text-button command-button kaitou"
								data-mode="<?=$detailGetBbsIntData[0]['要回答ﾌﾗｸﾞ']?>"
								data-action="<?= $this->Url->build(['controller' => 'bbsInt', 'action' => 'kaitou']) ?>"><?=$detailGetBbsIntData[0]['要回答ﾌﾗｸﾞ'] ? '回答' : '返信' ?></li>
							<?php
							endif;
							if($detailGetBbsIntData[0]['修正可能ﾌﾗｸﾞ']):
							?>

							<li id="toCopy" class="text-button command-button" data-action="<?= $this->Url->build(['controller' => 'bbsInt', 'action' => 'touroku']) ?>">複写登録</li>

							<li id="toModify" class="text-button command-button" data-action="<?= $this->Url->build(['controller' => 'bbsInt', 'action' => 'touroku']) ?>">修正</li>
							<?php
							endif;
							if($detailGetBbsIntData[0]['修正可能ﾌﾗｸﾞ'] || $aspitSession->logonUserType() == UserType::HONBU):
							?>
							<li id="toDelete"
								class="text-button command-button"
								data-is-honbu="<?= var_export($aspitSession->logonUserType() == UserType::HONBU) ?>"
								data-is-tatoukou="<?= var_export(!$detailGetBbsIntData[0]['修正可能ﾌﾗｸﾞ']) ?>"
								data-action="<?= $this->Url->build(['controller' => 'bbsInt', 'action' => 'delete']) ?>">削除</li>
							<?php endif ?>
						</ul>
					</div>
				</div>
				<table id="criteriaTable" class="criteria-table">
					<tbody>
						<tr>
							<td class="criteria-cell-label">
								<label for="updateUser">投稿者</label>
							</td>
							<td colspan="3">
								<label id="updateUser"><?= h($detailGetBbsIntData[0]['名称']) ?>
								<?= trim($detailGetBbsIntData[0]['ﾒｰﾙｱﾄﾞﾚｽ'] ?? '') ? '（'.$this->Text->autoLinkEmails($detailGetBbsIntData[0]['ﾒｰﾙｱﾄﾞﾚｽ'], ['class' => 'mail-address-font']).'）' : ''?></label>
							</td>
						</tr>
						<tr>
							<td class="criteria-cell-label">
								<label for="updateDate">投稿日</label>
							</td>
							<td colspan="3">
								<label id="updateDate"><?= StringUtility::formatYMDWHMSjp($detailGetBbsIntData[0]['投稿日'])?></label>
							</td>
						</tr>
						<tr>
							<td class="criteria-cell-label">
								<label for="kaitoYoukyu">回答要求</label>
							</td>
							<td style="width:120px;">
								<label id="kaitoYoukyu">
								<?php
								if ($detailGetBbsIntData[0]['要回答ﾌﾗｸﾞ'] == '1') {
									echo '有り';
								} else {
									echo '無し';
								}
								?>
								</label>
							</td>
							<td class="criteria-cell-label">
								<label for="kaitoLimit">回答期限</label>
							</td>
							<td>
								<div class="flexbox-space-between">
									<ul class="flexbox-flex-start">
										<label id="kaitoLimit">
											<?= $detailGetBbsIntData[0]['回答期限日'] ? StringUtility::formatYMDWjp($detailGetBbsIntData[0]['回答期限日']) : '';?>
										</label>
									</ul>
									<ul class="flexbox-flex-end">
										<?php if($detailGetBbsIntData[0]['自投稿ﾌﾗｸﾞ']): ?>
										<?= $this->Form->button('投稿先一覧',
											['name'        => 'toukouIchiran',
											 'class'       => 'default-button auto-width text-button inline-div toukouIchiranSearch',
											 'data-action' => $this->Url->build(['controller' => 'bbsInt', 'action' => 'sendList']),
											 'type'        => 'button'
										 ]); ?>
										 <?php endif; ?>
									</ul>
								</div>
							</td>
						</tr>
						<tr>
							<td class="criteria-cell-label">
								<label for="detailInput">内容</label>
							</td>
							<td colspan="3">
								<label id="detailInput">
									<?= nl2br(h($detailGetBbsIntData[0]['内容'])) ?>
								</label>
							</td>
						</tr>
						<tr>
							<td class="criteria-cell-label">
								<label for="keisaiDate">掲載期間</label>
							</td>
							<td colspan="3">
								<label id="keisaiDate">
									<?=StringUtility::formatYMDWjp($detailGetBbsIntData[0]['掲載期間開始日'])?>
									～
									<?=StringUtility::formatYMDWjp($detailGetBbsIntData[0]['掲載期間終了日'])?>
								</label>
							</td>
						</tr>
						<tr>
							<td class="criteria-cell-label">
								<label for="file_name">添付ファイル</label>
							</td>
							<td colspan="3">
								<?php
									$fArrays = [];
									foreach($files as $file){
										$postdata['toukouCd'] = $data['hidToukouCd'];
										$postdata['seqNo'] = 0;
										$postdata['fileName'] = rtrim($file['ﾌｧｲﾙ名']);
										$fArrays[] = $this->Form->postLink(rtrim(h($file['ﾌｧｲﾙ名'])),
																	["controller" => "BbsInt",
																	 "action" => "filedownload"],
																	 ["data" => $postdata,
																	  "block" => true,
														  			  'method' => 'get',
																	  "target" => "_blank"]). ' '.round($file['ファイルサイズ'],3).'MB';
									}
									echo implode($fArrays, '<br>');
								?>
							</td>
						</tr>
					</tbody>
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

		<div id="messageContainer" class="display-none">
				<div class="flexbox-center">
					<span id="messageText" class="notice-message"></span>
				</div>
		</div>
		<div id="resultContainer">
			<div class="row">
				<div class="col-md-4">
					<!--コマンドリスト（左側）-->
					<?php if($detailGetKaitouList): ?>
					<h3>回答一覧</h3>
					<?php endif; ?>
				</div>
				<div class="col-md-8">
					<!--コマンドリスト（右側）-->
					<div id="referenceArea" class="flexbox-space-between ref_height">
						<table>
							<tr>
								<td>
									<label class="label-middle">※【見出し背景色】  </label>
									<label class="text-green label-middle">緑</label>
									<label class="label-middle">：自投稿（回答）&emsp;</label>
									<label class="text-blue label-middle"> 青</label>
									<label class="label-middle">：未読&emsp;</label>
									<label class="text-gray label-middle">&emsp;ｸﾞﾚｰ</label>
									<label class="label-middle">：既読</label>
								</td>
							</tr>
						</table>
					</div>
				</div>
			</div>
			<?php if(!$detailGetKaitouList): ?>
			<div style="display:none">
			<?php endif; ?>
			<div id="paginationAreaH" class="flexbox-space-between">
				<div class="flexbox-flex-start">
					<?php
					if ($data['selPageNo'] > 1) {
					?>
						<div id="topPage" class="pagination-button text-button">|<span class="pagination-symbol-prev"></span></div>
						<div id="prevPage" class="pagination-button text-button"><span class="pagination-symbol-prev"></span></div>
					<?php
					}
					?>
					<div class="pagination-page">
						<select name="selPageNo" id="selPageNo" class="numeric-4">
						<?php for ($i = 1; $i <= $data['hidMaxPage']; $i++) {
							if ($i == $data['selPageNo']) { ?>
								<option value="<?= $i ?>" selected><?= $i ?></option>
						<?php } else { ?>
								<option value="<?= $i ?>"><?= $i ?></option>
						<?php }
						} ?>
						</select>
						/<label for="meisai_page"><?=$data['hidMaxPage']?>ページ</label>
						<label id="meisai_totalCount">（<?=$this->Number->format($data['hidMaxCount'])?>件）</label>
					</div>
					<?php
					if ($data['selPageNo'] < $data['hidMaxPage']) {
					?>
						<div id="nextPage" class="pagination-button text-button"><span class="pagination-symbol-next"></span></div>
						<div id="lastPage" class="pagination-button text-button" data-maxpage="<?=$data['hidMaxPage']?>"><span class="pagination-symbol-next"></span>|</div>
					<?php
					}
					?>
				</div>
				<div class="flexbox-flex-end">
					<div class="pagination-limit">
						表示件数
						<?php
							$optionArr = array();
							$hyoujiKensuList = HyoujiKensuList3::getList();
							foreach($hyoujiKensuList as $key => $val){
								$optionArr[$key] = $val;
							}
							echo $this->Form->select("selHyoujiKensuList",
									$optionArr,
									["class" => "numeric-4",
									 "label" => false,
									 "value" => $data['selHyoujiKensuList'],
									 "id"    => "displayCount"]);
						?>
					</div>
				</div>
			</div>
		<?= $this->Form->end() ?>
		<?= $this->fetch('postLink') ?>
			<br />
			<div id="detailArea">
<?php foreach ($detailGetKaitouList as $kaitou): ?>
				<div>
				<?php
				if($kaitou['自投稿ﾌﾗｸﾞ']){
					$kaitouClass = 'text-green';
				}elseif($kaitou['無関係ﾌﾗｸﾞ']){
					$kaitouClass = '';
				}elseif(!$kaitou['既読ﾌﾗｸﾞ']){
					$kaitouClass = 'text-blue';
				}else{
					$kaitouClass = 'text-gray';
				}
				?>
				<div class="margin-lr15">
					<div class="flexbox-space-between">
						<ul class="flexbox-flex-start <?= h($kaitouClass) ?>">
							<!--コマンドリスト（左側）-->
							<?php if($kaitou['重要ﾌﾗｸﾞ'] == 1): ?>
								<?= $this->Html->image("Portal/icon/parts_7-1.png", ['class' => 'icon-img kaitou-imp', 'title' => '重要', 'alt' => '']); ?>
							<?php endif; ?>
							<h3 class="w-100 word-wrap-break-word">
								<?= h($kaitou['ﾀｲﾄﾙ'])?>
							</h3>
						</ul>
						<ul class="flexbox-flex-end">
							<!--コマンドリスト（右側）-->
							<?php
							if ($kaitou['回答可能ﾌﾗｸﾞ'] == '1') {
							?>
							<li class="text-button command-button meisaiKaitou"
								data-seq="<?=trim($kaitou['連番'])?>" data-kaisou="<?=$kaitou['階層CD']?>"
								data-mode="<?=$kaitou['要回答ﾌﾗｸﾞ']?>"
								data-action="<?= $this->Url->build(['controller' => 'bbsInt', 'action' => 'kaitou']) ?>"><?=$kaitou['要回答ﾌﾗｸﾞ'] ? '回答' : '返信' ?></li>
							<?php
							}
							if ($kaitou['修正可能ﾌﾗｸﾞ'] == '1') {
							?>
							<li class="text-button command-button kaitouEdit" data-must-res="<?=$renbans[$kaitou['回答対象連番']] ?? $detailGetBbsIntData[0]['要回答ﾌﾗｸﾞ'] ?>"
								data-seq="<?=trim($kaitou['連番'])?>" data-parentseqno="<?=trim($kaitou['回答対象連番'])?>"
								data-kaisou="<?=$kaitou['階層CD']?>" data-hid-answer-flg="<?=$kaitou['被回答ﾌﾗｸﾞ']?>"  data-action="<?= $this->Url->build(['controller' => 'bbsInt', 'action' => 'kaitou']) ?>">修正</li>
							<li id="henshinDel" class="text-button command-button henshinDel" data-must-res="<?=$renbans[$kaitou['回答対象連番']] ?? $detailGetBbsIntData[0]['要回答ﾌﾗｸﾞ'] ?>" data-seq="<?=trim($kaitou['連番'])?>" data-hid-answer-flg="<?=$kaitou['被回答ﾌﾗｸﾞ']?>" data-action="<?= $this->Url->build(['controller' => 'bbsInt', 'action' => 'henshinDel']) ?>">削除</li>
							<?php
							}
							?>
						</ul>
					</div>
				</div>
				<table class="criteria-table">
					<tr>
						<td class="criteria-cell-label">
							<label for="kaitousha1">
								回答者
							</label>
						</td>
						<td>
							<label id="kaitousha1">
								<?=$kaitou['名称']?>
								<?= trim($kaitou['ﾒｰﾙｱﾄﾞﾚｽ'] ?? '') ? '（'.$this->Text->autoLinkEmails($kaitou['ﾒｰﾙｱﾄﾞﾚｽ'], ['class' => 'mail-address-font']).'）' : ''?>
							</label>
						</td>
						<td class="criteria-cell-label">
							<label for="updateDate">
								最終更新日時
							</label>
							<?php
							$dateColorString = '';
							if ($kaitou['日付赤字ﾌﾗｸﾞ'] == '1') {
								$dateColorString = 'text-red ';
							}
							?>
						</td>
						<td class="<?=$dateColorString?>w-20">
							<label id="updateDate">
								<?= StringUtility::formatYMDWHMSjp($kaitou['更新日付'])?>
							</label>
						</td>
					</tr>
					<tr>
						<td class="criteria-cell-label w-15">
							<label for="kaitoubi">
								回答日
							</label>
						</td>
						<td colspan="3">
							<label id="kaitoubi">
								<?= StringUtility::formatYMDWjp($kaitou['回答日'])?>
							</label>
						</td>
					</tr>
					<tr>
						<td class="criteria-cell-label">
							<label for="kaitoYoukyu">
								回答要求
							</label>
						</td>
						<td colspan="3">
							<label id="kaitoYoukyu">
								<?php
								if ($kaitou['要回答ﾌﾗｸﾞ'] == '1') {
									echo '有り';
								} else {
									echo '無し';
								}
								?>
							</label>
						</td>
					</tr>
					<tr>
						<td class="criteria-cell-label">
							<label for="naiyou">
								内容
							</label>
						</td>
						<td colspan="3" class="word-wrap-break-word">
							<label id="naiyou">
								<?= nl2br(h($kaitou['内容'])) ?>
							</label>
						</td>
					</tr>
					<tr>
						<td class="criteria-cell-label">
							<label for="attachFile">
								添付ファイル
							</label>
						</td>
						<td colspan="3">
							<?php
								foreach($kaitou['ﾌｧｲﾙ'] ?? [] as $file){
									$postdata['toukouCd'] = $data['hidToukouCd'];
									$postdata['seqNo'] = $kaitou['連番'];
									$postdata['fileName'] = rtrim($file['ﾌｧｲﾙ名']);
									echo $this->Form->postLink(rtrim(h($file['ﾌｧｲﾙ名'])),
																["controller" => "BbsInt",
																 "action" => "filedownload"],
																 ["data" => $postdata,
																  'method' => 'get',
																  "target" => "_blank"]). ' '.round($file['ファイルサイズ'],3).'MB<br>';
								}
							?>
						</td>
					</tr>
				</table>
				<br />
				</div>
<?php endforeach;?>
			</div>
			<div id="paginationAreaH" class="flexbox-space-between">
				<div class="flexbox-flex-start">
					<?php
					if ($data['selPageNo'] > 1) {
					?>
						<div id="topPage" class="pagination-button text-button">|<span class="pagination-symbol-prev"></span></div>
						<div id="prevPage" class="pagination-button text-button"><span class="pagination-symbol-prev"></span></div>
					<?php
					}
					?>
					<div class="pagination-page">
						<select name="selPageNo" id="selPageNo" class="numeric-4">
						<?php for ($i = 1; $i <= $data['hidMaxPage']; $i++) {
							if ($i == $data['selPageNo']) { ?>
								<option value="<?= $i ?>" selected><?= $i ?></option>
						<?php } else { ?>
								<option value="<?= $i ?>"><?= $i ?></option>
						<?php }
						} ?>
						</select>
						/<label for="meisai_page"><?=$data['hidMaxPage']?>ページ</label>
						<label id="meisai_totalCount">（<?= $this->Number->format($data['hidMaxCount'])?>件）</label>
					</div>
					<?php
					if ($data['selPageNo'] < $data['hidMaxPage']) {
					?>
						<div id="nextPage" class="pagination-button text-button"><span class="pagination-symbol-next"></span></div>
						<div id="lastPage" class="pagination-button text-button" data-maxpage="<?=$data['hidMaxPage']?>"><span class="pagination-symbol-next"></span>|</div>
					<?php
					}
					?>
				</div>
				<div class="flexbox-flex-end">
					<div class="pagination-limit">
						表示件数
						<?php
							$optionArr = array();
							$hyoujiKensuList = HyoujiKensuList3::getList();
							foreach($hyoujiKensuList as $key => $val){
								$optionArr[$key] = $val;
							}
							echo $this->Form->select("selHyoujiKensuList",
									$optionArr,
									["class" => "numeric-4",
									 "label" => false,
									 "value" => $data['selHyoujiKensuList'],
									 "id"    => "displayCount"]);
						?>
					</div>
				</div>
			</div>
			<?php if(!$detailGetKaitouList): ?>
			</div>
			<?php endif; ?>
		</div>
	</div>

<?php
//**************************************************************************
//***************ここからレイヤーパート*************************************
//**************************************************************************
?>
	<!-- レイヤー(回答/返信) -->
	<div id="modal-reply" class="modal fade" tabindex="-1" data-backdrop="static">
		<div class="modal-dialog modal-lg">
			<div class="modal-content">
				<div id="responseContainer_kaitou"></div>

			</div>
		</div>
	</div>
	<!-- レイヤー(回答/返信) -->

	<!-- レイヤー(返信確認) -->
	<div id="modal-reply-check" class="modal fade" tabindex="-1" data-backdrop="static">
		<div class="modal-dialog modal-lg">
			<div class="modal-content">
				<div id="responseContainer_kaitou_kakunin"></div>

			</div>
		</div>
	</div>
	<!-- レイヤー(返信確認) -->

	<!-- レイヤー(削除) -->
	<div id="modal-delete" class="modal fade" tabindex="-1" data-backdrop="true">
		<div class="modal-dialog modal-lg">
			<div class="modal-content">
				<div class="modal-header">
					<div class="float-left">
						<span class="Layer_Title">社内掲示板　回答削除</span>
					</div>
					<div class="float-right">
						<button type="button" class="btn btn-default align-middle delete-close">
							<span>閉じる</span>
						</button>
					</div>
				</div>

				<div class="modal-body">
					<h5 class="font-weight-bold text-center">以下の回答を削除します。よろしいですか？</h5>
				</div>

				<div id="responseContainer_henshinDel">
				</div>

				<div class="card-footer" style="margin: 10px 20px 15px 0px;">
					<div class="text-right">
						<div id="commandContainer2" class="flexbox-space-between">
							<ul id="commandAreaLeft" class="flexbox-flex-start">
							</ul>
							<ul id="commandAreaRight" class="flexbox-flex-start">
								<li>
								<?= $this->Form->button('削除',
									['name' => 'henshinDelExecute',
									 'class' => 'btn btn-primary henshinDelExecute',
									 'data-url' => $this->Url->build(['controller' => 'bbsInt', 'action' => 'henshinDel']),
									 'type' => 'button'
								 ]); ?>
								</li>
							</ul>
						</div>
					</div>
				</div>
			</div>
		</div>
	</div>
	<!-- レイヤー(削除) -->

	<!--投稿先一覧 -->
	<div id="modal-postlist" class="modal fade" tabindex="-1" data-backdrop="true">
		<div class="modal-dialog modal-lg">
			<div class="modal-content">
				<div class="modal-header">
					<div class="float-left">
						<span class="Layer_Title">社内掲示板　投稿先一覧</span>
					</div>
					<div class="float-right">
						<button type="button" class="btn btn-default align-middle" data-dismiss="modal">
							<span>閉じる</span>
						</button>
					</div>
				</div>
				<div class="col-md-12">
					<span></span>
				</div>

				<div class="modal-body">
					<?= $this->Form->create(null, [ "name" => "frmSendList",
													"type" => "post",
													"id" => "frmSendList"]); ?>
					<div class="row">
						<div class="col-md-12">
							<span>■検索条件：</span>
							<div class="checkbox-inline">
								<?= $this->Form->control('chkUnReaded',
									['value' => '1',
									 'type' => 'checkbox',
									 'checked' => ($data['chkUnReaded']) == 1 ? true : false,
									 'hiddenField' => false,
									 'label' => '未読'
								]
								); ?>
							</div>
							<div class="checkbox-inline">
								<?= $this->Form->control('apblnUnAnswered',
									['value' => '1',
								 	 'type' => 'checkbox',
									 'checked' => ($data['apblnUnAnswered']) == 1 ? true : false,
									 'hiddenField' => false,
									 'label' => '未回答'
									]
								); ?>
							</div>
							<?= $this->Form->button('検索',
								['name'        => 'toukouIchiranSearch',
								 'class'       => 'btn btn-primary margin-5px toukouIchiranSearch',
								 'data-action' => $this->Url->build(['controller' => 'bbsInt', 'action' => 'sendList']),
								 'type'        => 'button'
							 ]); ?>

						</div>
					</div>
					<?= $this->Form->end() ?>
					<br />
					<div class="row">
						<div class="col-md-12">
							<div class="panel panel-default">
								<table class="table table-bordered table-striped">
									<thead>
										<tr>
											<th class="bg-gray w-10 text-center">閲覧</th>
											<th class="bg-gray w-10 text-center">回答</th>
											<th class="bg-gray w-10 text-center"><?= $aspitSession->logonUserType() == UserType::SHIIRE ? '仕入先' : '企業'?>コード</th>
											<th class="bg-gray text-center"><?= $aspitSession->logonUserType() == UserType::SHIIRE ? '仕入先名称' : '企業名称'?></th>
											<th class="bg-gray w-10 text-center"><?= $aspitSession->logonUserType() == UserType::SHIIRE ? '営業所' : '店舗'?>コード</th>
											<th class="bg-gray text-center"><?= $aspitSession->logonUserType() == UserType::SHIIRE ? '営業所' : '店舗'?>名称</th>
										</tr>
									</thead>
									<tbody id="responseContainer_toukouIchiran">
									</tbody>
								</table>
							</div>
						</div>
					</div>
				</div>
			</div>
		</div>
	</div>
	<!-- 投稿先一覧 -->

	<div id="idPopupBackgroundWrapper" class="PopupBackgroundWrapper" >&nbsp;</div>
	<?= $this->Html->image('Portal/icon/pageTop.png', ['id' => 'idScrollBlock', 'title' => '画面の上部にスクロール']) ?>
<?php $this->start('modal') ?>
	<?= $this->Html->image('Portal/icon/LoadingWait.gif', ['id' => 'imageLoadingWait']) ?>
	<div id="layerLoadingWaitBackground" class="layer-background"></div>
<?php $this->end() ?>
