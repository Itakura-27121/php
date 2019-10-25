<?php
use App\Common\Utility\StringUtility;
use App\Common\Enum\UserType;
use App\Common\Item\AspitSession;

$this->assign("title", "社内掲示板");

$this->start('aside');
// サイドバー表示部分
echo $this->element('Portal/BbsInt/side_menu');
$this->end();

$session = new AspitSession($this->request->session());
?>

<?= $this->Form->create(null, [ "name" => "frmBbsInt",
								"type" => "post",
								"target" => "_parent",
								"id" => "frmBbsInt",
								"url" => ['controller' => 'bbsInt', 'action' => empty($afGetBbsIntData) ? 'kensaku' : 'delete']]); ?>
	<?php
		//hidden宣言
		echo $this->Form->hidden("hidSrcKeyWord", ["value" => $data['hidSrcKeyWord']]);
		echo $this->Form->hidden("hidSrcKeyWordRdoAnd", ["value" => $data['hidSrcKeyWordRdoAnd']]);
		echo $this->Form->hidden("hidSrcKeyWordChkTitle", ["value" => $data['hidSrcKeyWordChkTitle']]);
		echo $this->Form->hidden("hidSrcKeyWordChkNaiyou", ["value" => $data['hidSrcKeyWordChkNaiyou']]);
		echo $this->Form->hidden("hidSrcKeyWordChkToukou", ["value" => $data['hidSrcKeyWordChkToukou']]);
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
		echo $this->Form->hidden("hidFlgDel", ["value" => 0]);
		echo $this->Form->hidden("hidSeqNo", ["value" => $data['hidSeqNo']]);
		echo $this->Form->hidden("hidSysDate", ["value" => $data['hidSysDate']]);
		echo $this->Form->hidden("hidSessionID", ["value" => $data['hidSessionID']]);
		echo $this->Form->hidden("hidAnswerFlg", ["value" => ($afGetBbsIntData[0]['被回答ﾌﾗｸﾞ'] ?? 0) && ($session->logonUserType() != UserType::HONBU) ? 1 : 0]);
	?>

	<div id="mainAreaContainer with-container-fluid">
		<?php if(empty($afGetBbsIntData)): ?>
		<div class="clearfix">
			<div id="commandContainer" class="flexbox-space-between">
				<ul id="commandAreaLeft" class="flexbox-flex-start">
					<!--コマンドリスト（左側）-->
					<li id="Itiran" class="text-button command-button">一覧へ</li>
				</ul>
			</div>
		</div>

		<div id="messageContainer">
		    <div class="flexbox-center">
		        <h2 class="kanryoMessage"><?= h($resultMessage) ?></h2><br>
		    </div>
		</div>
		<?php else: ?>
		<div class="clearfix">
			<div id="commandContainer" class="flexbox-space-between">
				<ul id="commandAreaLeft" class="flexbox-flex-start">
					<!--コマンドリスト（左側）-->
					<li id="Return" class="text-button command-button">戻る</li>
				</ul>
				<ul id="commandAreaRight" class="flexbox-flex-end">
					<!--コマンドリスト（右側）-->
					<li id="Delete" class="text-button command-button">削除</li>
				</ul>
			</div>
		</div>
		<div id="requestContainer" class="scaleable">
			<div id="titleArea">
				<!--タイトルコンテンツ-->
				<div class="flexbox-space-between">
					<div>
						<div class="title-main">社内掲示板　削除確認</div>
						<div class="title-sub">以下の内容を削除します。よろしいですか？</div>
					</div>
				</div>
			</div>
			<div id="criteriaArea">
				<table id="criteriaTable" class="criteria-table table-layout-fixed">
					<tr>
						<td class="criteria-cell-label">
							<label>投稿者</label>
						</td>
						<td>
							<?= h($afGetBbsIntData[0]['名称']) ?>
						</td>
					</tr>
					<tr>
						<td class="criteria-cell-label">
							<label for="updateDate">投稿日</label>
						</td>
						<td>
							<label id="updateDate"><?=StringUtility::formatYMDWjp($afGetBbsIntData[0]['投稿日'])?></label>
						</td>
					</tr>
					<tr>
						<td class="criteria-cell-label">
							<label for="categoryInput">カテゴリ</label>
						</td>
						<td>
							<label for="categoryInput"><?= h($afGetBbsIntData[0]['掲示板カテゴリ名称']) ?></label>
						</td>
					</tr>
					<tr>
						<td class="criteria-cell-label">
							<label for="bbsInput">掲示板</label>
						</td>
						<td>
							<label for="bbsInput"><?= h($afGetBbsIntData[0]['掲示板名称']) ?></label>
						</td>
					</tr>
					<tr>
						<td class="criteria-cell-label">
							<label>タイトル</label>
						</td>
						<td class="word-wrap-break-word">
							<?= h($afGetBbsIntData[0]['ﾀｲﾄﾙ']) ?>
						</td>
					</tr>
					<tr>
						<td class="criteria-cell-label">
							<label>回答要求</label>
						</td>
						<td>
							<?php
							if ($afGetBbsIntData[0]['要回答ﾌﾗｸﾞ'] == '1') {
								echo '有り';
							} else {
								echo '無し';
							}
							?>
						</td>
					</tr>
					<tr>
						<td class="criteria-cell-label">
							<label>種別</label>
						</td>
						<td>
							<?php
							if ($afGetBbsIntData[0]['重要ﾌﾗｸﾞ'] == '1') {
								echo '重要';
							} else {
								echo '通常';
							}
							?>
						</td>
					</tr>
					<tr>
						<td class="criteria-cell-label">
							<label>内容</label>
						</td>
						<td class="word-wrap-break-word">
							<?= nl2br(h($afGetBbsIntData[0]['内容']))?>
						</td>
					</tr>
					<tr>
						<td class="criteria-cell-label">
							<label for="attachFile">添付ファイル</label>
						</td>
						<td>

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
																  "target" => "_blank"]);
								}
								echo implode($fArrays, '<br>');
							?>
						</td>
					</tr>
					<tr>
						<td class="criteria-cell-label">
							<label for="email">E-mail</label>
						</td>
						<td>
							<a id="email" href="mailto:<?=h($afGetBbsIntData[0]['ﾒｰﾙｱﾄﾞﾚｽ'])?>"><?=h($afGetBbsIntData[0]['ﾒｰﾙｱﾄﾞﾚｽ'])?></a>
						</td>
					</tr>
					<tr>
						<td class="criteria-cell-label">
							<label>掲載期間</label>
						</td>
						<td>
							<?php
							echo StringUtility::formatYMDWjp($afGetBbsIntData[0]['掲載期間開始日'])
							. '～' . StringUtility::formatYMDWjp($afGetBbsIntData[0]['掲載期間終了日']);
							?>
						</td>
					</tr>
					<tr>
						<td class="criteria-cell-label">
							<label>回答期限</label>
						</td>
						<td>
							<?php if(trim($afGetBbsIntData[0]['回答期限日'])): ?>
							<?= StringUtility::formatYMDWjp($afGetBbsIntData[0]['回答期限日'])?>
							<?php endif; ?>
						</td>
					</tr>
					<tr>
						<td class="criteria-cell-label">
							<label>回答の閲覧</label>
						</td>
						<td>
							<?php
							if ($afGetBbsIntData[0]['閲覧ﾌﾗｸﾞ'] == '1') {
								echo '許可する';
							} else {
								echo '許可しない';
							}
							?>
						</td>
					</tr>
					<tr>
						<td class="criteria-cell-label">
							<label for="patternInput">投稿対象</label>
						</td>
						<td>
							<label class="align-top" id="patternInput"><?= h($afGetBbsIntData[0]['投稿先パターン名']) ?></label><br/>
							<span id='toukousakiSelectBox'>
								<?= $this->element('/portal/BbsInt/toukousaki_textArea'); ?>
							</span>
						</td>
					</tr>
				</table>
			</div>
			<div id="requestAdditionContainer" style="">
				<!--要求部その他-->
			</div>
		</div>
		<?php endif; ?>
		<p id="page-top"><a href="#wrap">&and;</a></p>
	</div>
<?= $this->Form->end() ?>
<?= $this->fetch('postLink') ?>

<?php $this->start('modal') ?>
	<?= $this->Html->image('Portal/icon/pageTop.png', ['id' => 'idScrollBlock', 'title' => "画面の上部にスクロール"]) ?>
	<?= $this->Html->image('Portal/icon/LoadingWait.gif', ['id' => 'imageLoadingWait'] ) ?>
<?php $this->end() ?>

