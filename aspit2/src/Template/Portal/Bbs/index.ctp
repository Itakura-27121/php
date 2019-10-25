<?php use App\Common\Enum\PageLimit; use Cake\Utility\Hash;
use App\Common\Enum\UserType;
use App\Common\Item\AspitSession;

$nowDate = date("Y/m/d");
$aspitSession = new AspitSession($this->request->session());

$this->start('aside');
// サイドバー表示部分
echo $this->element('Portal/Bbs/side_menu');
$this->end();
?>
<div class="fixed">
	<div id="commandContainer" class="flexbox-space-between">
		<ul id="commandAreaLeft" class="flexbox-flex-start">
			<!--コマンドリスト（左側）-->
			<?php if($aspitSession->logonUserType() != UserType::ASPIT): ?>
			<?= $this->AspitPortalForm->postTag(
									'新規投稿',
									['action' => 'touroku'],
									['id' => 'commandKaikakeShogo',
									 'class' => 'text-button command-button'],
									 'li'
				);
			?>
			<?php endif; ?>
			<?= $this->Form->postTag('詳細検索',
									["controller" => "Bbs",
									 "action" => "kensaku"],
									["id" => "commandKaikakeShogo",
									 "class" => "text-button command-button"],
									 'li'
				);
			?>
		</ul>
	</div>
</div>
<main class="col-md-12 MainPane">
	<!-- 説明文の追加 -->
	<div class="row">
		<ul class="col-md-4">
			<!--コマンドリスト（左側）-->
			<h2>社外掲示板</h2>
		</ul>
		<ul class="flexbox-flex-end  float-right">
			<!--コマンドリスト（右側）-->
			<div id="referenceArea" class="flexbox-space-between ref_height">
				<table>
					<tbody>
						<tr>
							<td class="text-left">
								<span class="inline-block">
									<label>※【見出し色】  </label>
									<label class="text-self">緑</label>
									<label>：自投稿</label>
								</span>
								<span class="inline-block">
									<label class="text-new">&emsp;青</label>
									<label>：未読</label>
								</span>
								<span class="inline-block">
									<label class="text-old">&emsp;ｸﾞﾚｰ</label>
									<label>：既読</label>
								</span>
							</td>
						</tr>
					</tbody>
				</table>
			</div>
		</ul>
	</div>
	<?php if(!empty(Hash::filter($bbs)	)): ?>
	<?php 
			$i = 0;
			$toukouparam = [
				'自投稿' => ['apblnChkJitoukou' => 1],
				'仕入先' => ['apblnChkShiiresaki' => 1],
				'FC企業' => ['apblnChkFc' => 1],
				'外食企業' => ['apblnChkGaishoku' => 1],
				'メーカー' => ['apblnChkMaker' => 1],
				'取引先' => ['apblnChkTorihikisaki' => 1]
			];
	?>
	<?php foreach($bbs as $key => $res): ?>
	<?php $i++;?>
	<div class="row">
		<div id="accordion<?= $i; ?>" role="tablist" class="col-md-12 toukouList">
			<div class="panel2">
				<div class="panel-heading font-weight-bold accord-head-top" role="tab" id="heading<?= $i; ?>" data-parent="#accordion<?= $i; ?>" data-toggle="collapse" href="#collapse<?= $i; ?>" aria-expanded="true" aria-controls="collapse<?= $i; ?>">
					<div class="panel-title">
						<?php
							if($key == '自投稿'){
								$shubetsu = $key;
							} else {
								$shubetsu = $key. "様からのメッセージ";
							}
						?>
						<?= $this->Form->postLink( $shubetsu,
													["controller" => "Bbs",
													 "action" => "kensaku"],
													["data" => $toukouparam[$key],
													 "class" => "align-middle",
													 "target" => "_top",
													 "escapeTitle" => false]);
						?>
						<?php if($res['未読総数'] > 0): ?>
							<?= $this->Form->postTag($res['未読総数'],
													 ["controller" => "Bbs",
													 "action" => "kensaku"],
													 ["data" =>
														 [ 'apblnSearchChkUnread' => 1,
														   'hidToukouCdCsv' => $res['hidToukouCdCsv']
														 ] + $toukouparam[$key],
													  "class" => "badge badge-pill badge-head-red",
													  "target" => "_top",
													  "escapeTitle" => false],
													  'p');
							?>
						<?php endif; ?>
						<span class="float-right">
							<?= $this->Html->image("Portal/common/close_white.png", ['style' => 'width:16px;']); ?>
						</span>
					</div>
				</div>
				<div id="collapse<?= $i; ?>" class="panel-collapse collapse in" role="tabpanel" aria-labelledby="headingaccordion<?= $i; ?>">
					<table class="table-striped toukou-table">
						<?php $rowCount = 0; ?>
						<?php foreach($res as $k => $row): ?>
							<?php
								++$rowCount;
								if(($rowCount) > intval($kigyoSetting['表示行数_社外掲示板_'. mb_convert_kana($key, 'k')] ?: 3)){ break; } // 表示件数の設定
								if(is_int($k)):
									$unreadCount = $row['未読投稿数ｽﾃｰﾀｽ有'] ?? 0 + $row['未読回答数'] ?? 0; // バッジのカウント
									if($key == '自投稿'){
										$colorType = " text-self"; // 緑：自投稿
									} else {
										if($row['未読投稿数'] > "0"){
											$colorType = " text-new"; // 青：未読
										} else {
											$colorType = " text-old"; // グレー：既読
										}
									}
									$newDate = date("Y/m/d", strtotime($row['掲載期間開始日']. " + ". $kigyoSetting['NEW表示期間']. " day")); // NEW設定
							?>
							<tr class="<?= $colorType; ?>">
								<td class="td-icon text-center">
									<?php if($row['重要ﾌﾗｸﾞ'] == 1): ?>
										<?php echo $this->Html->image("Portal/icon/parts_7-1.png", ['class' => 'icon-img', 'title' => '重要', 'alt' => '']); ?>
									<?php endif; ?>
								</td>
								<td class="td-icon text-center">
									<?php if($row['添付ﾌﾗｸﾞ'] == 1 ): ?>
										<?php echo $this->Html->image("Portal/icon/parts_7-2.png", ['class' => 'icon-img', 'title' => '添付資料有', 'alt' => '']); ?>
									<?php endif; ?>
								<td class="td-icon text-center">
									<?php if(trim($row['ｱｲｺﾝ判定']) != "0" && $key != '自投稿'): ?>
										<?php echo $this->Html->image("Portal/icon/parts_7-3.png", ['class' => 'icon-img', 'title' => '未回答', 'alt' => '']); ?>
									<?php endif; ?>
								</td>
								<td class="td-icon text-center">
									<?php if(trim($row['ｱｲｺﾝ判定']) != "0" && $key == '自投稿'): ?>
										<?php echo $this->Html->image("Portal/icon/parts_7-4.png", ['class' => 'icon-img', 'title' => '回答待ち', 'alt' => '']); ?>
									<?php endif; ?>
								</td>
								<td class="td-new text-center">
									<?php if($newDate > $nowDate): ?>
										<?php echo $this->Html->image("Portal/icon/New64x16.png", ['class' => 'new-icon', 'title' => 'new', 'alt' => '']); ?>
									<?php endif; ?>
								</td>
								<td class="w-10 text-center font-weight-bold <?= $colorType; ?>">
									<?= h((new DateTime($row['掲載期間開始日']))->format('Y.m.d')) ?>
								</td>
								<td class="td-unread">
									<?php if($unreadCount > 0): ?>
										<span class="badge badge-pill badge-head-red"><?= h($unreadCount); ?></span>
									<?php endif; ?>
								</td>
								<td class="<?= $colorType; ?>">
									<?= $this->Form->postLink($row["ﾀｲﾄﾙ"].(($row['回答数'] && $key == '自投稿') ? '('.$row['回答数'].')' :''),
																['action' =>'detail'],
																['class' => $colorType,
																 'data' =>
																		['hidToukouCd' => $row['投稿番号'],
																		 'hidToukouCdCsv' => $res['hidToukouCdCsv']] ]) ?>
								</td>
								<td class="w-20 <?= $colorType; ?>">
									<?= !empty($row['ﾒｰﾙｱﾄﾞﾚｽ']) ? $this->Html->link($row['投稿先名称'],'mailto:'.$row['ﾒｰﾙｱﾄﾞﾚｽ'],['class' => 'nopadding-margin']) : h($row['投稿先名称']) ?>
								</td>
							</tr>
							<?php endif; ?>
						<?php endforeach; ?>
					</table>
				</div>
			</div>
		</div>
	</div><!-- .row end  -->
	<?php endforeach; ?>
	<?php else: ?>
	<?= "投稿データが存在しません"; ?>
	<?php endif; ?>
</main>
