<?php

use App\Common\Utility\StringUtility;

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
			$this->Form->postTag(
					'戻る',
					['action' => 'touroku']
					, ['id' => "commandBackToMenu",'class' => 'text-button command-button', 'data' => $submitParam + $hikitugiData]
					, 'li'
					)
			?>
		</ul>
		<ul id="commandAreaRight" class="flexbox-flex-end">
			<!--コマンドリスト（右側）-->
			<?=
			$this->Form->postTag(
					'投稿',
					''
					, ['class' => 'text-button command-button', 'data' => $submitParam + $hikitugiData]
					, 'li'
					)
			?>
		</ul>
	</div>
</div>
<div id="requestContainer">
	<div id="titleArea">
		<!--タイトルコンテンツ-->
		<div class="flexbox-space-between">
			<div>
				<div class="title-main">社内掲示板　<?= ($this->request->getData('hidToukouCd', false)) ? '修正' : '投稿'?>確認</div>
				<div class="title-sub">以下の内容で<?= ($this->request->getData('hidToukouCd', false)) ? '修正' : '投稿'?>します。よろしいですか？</div>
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
						<label id="updateUser"><?= h($data['hidToukouSha']) ?></label>
					</td>
				</tr>
				<tr>
					<td class="criteria-cell-label">
						<label for="updateDate">投稿日</label>
					</td>
					<td>
						<label for="updateDate"><?= StringUtility::formatYMDWjp(h($data['hidToukouDay'] ?? date('Y/m/d')))?></label>
					</td>
				</tr>
				<tr>
					<td class="criteria-cell-label">
						<label for="categoryInput">カテゴリ</label>
					</td>
					<td>
						<label for="categoryInput"><?= h($data['categoryName']) ?></label>
					</td>
				</tr>
				<tr>
					<td class="criteria-cell-label">
						<label for="bbsInput">掲示板</label>
					</td>
					<td>
						<label for="bbsInput"><?= h($data['bbsName']) ?></label>
					</td>
				</tr>
				<tr>
					<td class="criteria-cell-label">
						<label for="titleInput">タイトル</label>
					</td>
					<td>
						<label for="titleInput"><?= h($data['txtTitle']) ?></label>
					</td>
				</tr>
				<tr>
					<td class="criteria-cell-label">
						<label for="kaitouInput">回答要求</label>
					</td>
					<td>
						<label for="kaitouInput"><?= $data['chkMustRes'] ? "有り" : "なし" ?></label>
					</td>
				</tr>
				<tr>
					<td class="criteria-cell-label">
						<label for="importantInput">種別</label>
					</td>
					<td>
						<label for="importantInput"><?= $data['chkImportant'] ? "重要" : "通常" ?></label>
					</td>
				</tr>
				<tr>
					<td class="criteria-cell-label">
						<label for="detailInput">内容</label>
					</td>
					<td>
						<label id="detailInput">
						<?= nl2br(h($data['txtNaiyou'])) ?>
						</label>
					</td>
				</tr>
				<tr>
					<td class="criteria-cell-label">
						<label for="attachFile">添付ファイル</label>
					</td>
					<td>
						<?php foreach ($fileList as $file){
						 echo '<label for="attachFile">'.$this->Form->postLink(
						 		$file
						 		,['action' => 'wkFileDownload']
						 		,['data' => [
						 				'fileName' => $file['ﾌｧｲﾙ名'],
						 				'toukouCd' => $data['hidToukouCd'],
						 				'sysDate' => $data['hidSysDate'],
						 			],
									'method' => 'get',
						 			'target' => '_blank'
						 		]).'</label><br>';
						}?>
					</td>
				</tr>
				<tr>
					<td class="criteria-cell-label">
						<label for="email">E-mail</label>
					</td>
					<td><?= $this->Html->link($data['txtEMail'],'mailto:'.$data['txtEMail']); ?></td>
				</tr>
				<?php
				$fromDate = $data ['selFrom_Y'].'/'.$data['selFrom_M'].'/'.$data['selFrom_D'];
				$data ['fromDate'] = StringUtility::formatYMDWjp($fromDate);
				$toDate = $data ['selTo_Y'].'/'.$data['selTo_M'].'/'.$data['selTo_D'];
				$data ['toDate'] = StringUtility::formatYMDWjp($toDate);
				if(!empty($data ['selLimit_Y'])){
					$limitDate = $data ['selLimit_Y'].'/'.$data['selLimit_M'].'/'.$data['selLimit_D'];
					$data ['limitDate'] = StringUtility::formatYMDWjp($limitDate);
				}
				?>
				<tr>
					<td class="criteria-cell-label">
						<label for="keisaiDate">掲載期間</label>
					</td>
					<td>
						<label for="keisaiDate"><?= $data['fromDate'] ?> ～ <?= $data['toDate'] ?></label>
					</td>
				</tr>
				<?php if(!empty($data ['selLimit_Y'])): ?>
				<tr>
					<td class="criteria-cell-label">
						<label for="kaitouDate">回答期限</label>
					</td>
					<td>
						<label for="kaitouDate"><?= $data['limitDate'] ?></label>
					</td>
				</tr>
				<?php endif; ?>
				<tr>
					<td class="criteria-cell-label">
						<label for="allow">回答の閲覧</label>
					</td>
					<td>
						<label for="allow"><?= $data['rdoAccessOk'] ? "許可する" : "許可しない" ?></label>
					</td>
				</tr>
				<tr>
					<td class="criteria-cell-label">
						<label for="patternInput">投稿対象</label>
					</td>
				<td>
					<label class="align-top" id="patternInput"><?= h($data['sbt']) ?></label>
					<br/>
					<span id='toukousakiSelectBox'>
						<?= $this->element('/portal/BbsInt/toukousaki_textArea'); ?>
					</span>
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
<?= $this->Html->image('Portal/icon/pageTop.png', ['id' => 'idScrollBlock', 'title' => '画面の上部にスクロール']) ?>
<?= $this->Html->image('Portal/icon/LoadingWait.gif', ['id' => 'imageLoadingWait']) ?>
