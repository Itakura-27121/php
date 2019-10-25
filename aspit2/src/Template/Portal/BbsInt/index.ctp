<?php use App\Common\Enum\PageLimit; use Cake\Utility\Hash;
use App\Common\Enum\UserType;
use App\Common\Item\AspitSession;

$nowDate = date("Y/m/d");
$aspitSession = new AspitSession($this->request->session());

$this->start('aside');
// サイドバー表示部分
echo $this->element('Portal/BbsInt/side_menu');
$this->end();
?>
			<div id="main0" style="overflow:auto; border: none;">
				<div id="commandContainer" class="row">
					<ul id="commandAreaLeft" class="flexbox-flex-start col-md-4">
						<!--コマンドリスト（左側）-->
						<?php
							echo $this->Form->postLink('新規投稿',
									["controller" => "BbsInt",
									 "action" => "touroku"],
									["id" => "commandKaikakeShogo",
									 "data" => ['apintCategory' => $data['apintCategoryCd'] ?? null],
									 "class" => "text-button command-button",]);

							echo $this->Form->postLink('詳細検索',
									["controller" => "BbsInt",
									 "action" => "kensaku"],
									["id" => "commandKaikakeShogo",
									 'data' => $data ,
									 "class" => "text-button command-button",]);
						?>
					</ul>
					<ul id="commandAreaRight" class="flexbox-flex-start col-md-8">
						<li style="width: 100%">
							<p class="no-bottom-space text-right title-sub">
								空き容量&nbsp;&nbsp;<?= $portalConfigData['社内掲示板設定容量'] /1024 / 1024 - $dirCapacity; ?>MB&nbsp;&nbsp;
								（使用中&nbsp;<?= $dirCapacity; ?>MB／全容量&nbsp;<?= $portalConfigData['社内掲示板設定容量'] /1024 / 1024; ?>MB）
							</p>
						</li>
					</ul>
				</div>
			</div>

			<main class="col-md-12 MainPane">
				<!-- 説明文の追加 -->
				<div class="row">
					<h2 class="col-md-6">
						<?php echo !empty($data['apintCategoryCd']) ? h($data['掲示板カテゴリ名称']) : "社内掲示板"; ?>
					</h2>
					<div id="referenceArea" class="flexbox-space-between ref_height col-md-6 float-right">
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
				</div>
				<?php $toukouData = array_filter($toukouData, function($a){ return $a['投稿番号'];}); ?>
				<?php if(!empty($toukouData) && !empty($masterList)): ?>
				<div class="row" id="posts">
					<?php
						$i = 0;
						foreach($masterList as $key => $masterLoop): ?>
					<?php
							foreach($masterLoop as $k => $master):
								if(!Hash::extract($toukouData,'{n}[掲示板カテゴリCD='.$master['apintCategoryCd'].'][掲示板CD='.$master['apintBbsCd'].']')) continue;
								$i++;
					?>
					<!-- 掲示板マスタ表示部分 -->
					<div id="accordion<?= $i; ?>" role="tablist" class="col-md-12 toukouList">
						<div class="panel2">
							<div class="panel-heading font-weight-bold accord-head-bbs" role="tab" id="heading<?= $i; ?>" data-parent="#accordion<?= $i; ?>" data-toggle="collapse" href="#collapse<?= $i; ?>" aria-expanded="true" aria-controls="collapse<?= $i; ?>">
								<div class="panel-title">

								<?php
									echo $this->Form->postLink($master['掲示板名称'],
														["controller" => "BbsInt",
														 "action" => "kensaku"],
														['data' => $master,
														 "class" => "align-middle",
														 "target" => "_top",
														 "escapeTitle" => false
														]);
								?>
								<?php if($master['全未読総数'] > 0): ?>
								<?php
									$master['apblnSearchChkUnread'] = 1;
									echo $this->Form->postTag($master['全未読総数'],
												["controller" => "BbsInt",
													"action" => "kensaku"],
													['data' => $master,
													'class' => 'badge badge-pill badge-head-red',
													"target" => "_top",
													"escapeTitle" => false],
													'p' );
								?>
								<?php endif; ?>
									<span class="float-right">
										<?= $this->Html->image("Portal/common/close_white.png", ['style' => 'width:16px;']); ?>
									</span>
								</div>
							</div>
							<!-- 掲示板ﾏｽﾀに紐づく投稿一覧表示部分 -->
							<div id="collapse<?= $i; ?>" class="panel-collapse collapse in" role="tabpanel" aria-labelledby="heading<?= $i; ?>">
								<table class="table-striped toukou-table">
								<?php $j = 0; ?>
								<?php $bbsCsv = implode(',', Hash::extract($toukouData,'{n}[掲示板カテゴリCD='.$master['apintCategoryCd'].'][掲示板CD='.$master['apintBbsCd'].'].投稿番号')) ?>
								<?php foreach($toukouData as $k => $row): ?>
									<?php if($row['掲示板CD'] == $master['apintBbsCd'] &&  $row['掲示板カテゴリCD'] == $master['apintCategoryCd']): ?>
									<?php $j++; ?>
									<?php
										if($row['自投稿ﾌﾗｸﾞ'] == 1){
											$colorType = " text-self"; // 緑：自投稿
										} else {
											if($row['未読投稿数'] > 0){
												$colorType = " text-new"; // 青：未読
											} else {
												$colorType = " text-old"; // グレー：既読
											}
										}
									?>
									<tr>
										<td class="td-icon text-center">
											<?php
												if($row['重要ﾌﾗｸﾞ'] == 1){
													echo $this->Html->image("Portal/icon/parts_7-1.png", ['class' => 'icon-img', 'title' => '重要', 'alt' => '']);
												}
											?>
										</td>
										<td class="td-icon text-center">
											<?php
												if($row['添付ﾌﾗｸﾞ'] == 1){
													echo $this->Html->image("Portal/icon/parts_7-2.png", ['class' => 'icon-img', 'title' => '添付資料有', 'alt' => '']);
												}
											?>
										<td class="td-icon text-center">
											<?php
												if(trim($row['ｱｲｺﾝ判定']) != "0" && $row['自投稿ﾌﾗｸﾞ'] != 1){
													$textPrimary = " text-primary";
													echo $this->Html->image("Portal/icon/parts_7-3.png", ['class' => 'icon-img', 'title' => '未回答', 'alt' => '']);
												}
											?>
										<td class="td-icon text-center">
											<?php
												if(trim($row['ｱｲｺﾝ判定']) != "0" && $row['自投稿ﾌﾗｸﾞ'] == 1){
													echo $this->Html->image("Portal/icon/parts_7-4.png", ['class' => 'icon-img', 'title' => '回答待ち', 'alt' => '']);
												}
											?>
										</td>
										<td class="td-new">
											<?php
												$newDate = date("Y/m/d", strtotime($row['掲載期間開始日']. " + ". $portalConfigData['NEW表示期間']. " day"));
												if($newDate > $nowDate ){
													echo $this->Html->image("Portal/icon/New64x16.png", ['class' => 'icon-img new', 'title' => 'new', 'alt' => '']);
												}
											?>
										</td>
										<td class="w-10 text-center font-weight-bold <?= $colorType; ?>">
											<?= h((new DateTime($row['掲載期間開始日']))->format('Y.m.d')); ?>
										</td>
										<td class="td-unread">
											<?php if(($row['未読回答数'] > 0) || ($row['未読投稿数ｽﾃｰﾀｽ有'] > 0)): ?>
												<?php $total = $row['未読回答数'] + $row['未読投稿数ｽﾃｰﾀｽ有']; ?>
												<span class="badge badge-pill badge-head-red"><?= h($total); ?></span>
											<?php endif; ?>
										</td>
										<td class="font-weight-bold <?= $colorType; ?>">
											<?php
												$totalKaitou = ($row['回答数'] > 0 && $row['自投稿ﾌﾗｸﾞ']) ? "(". $row['回答数']. ")" : "";
												$title = $row['ﾀｲﾄﾙ']. $totalKaitou;
												$postData['hidToukouCd'] = $row['投稿番号'];
												echo $this->Form->postLink(h($title),
														["controller" => "BbsInt",
												 		 "action" => "detail"],
														['data' => ['hidToukouCd' => $row['投稿番号'],
																	'hidToukouCdCsv' => $bbsCsv],
														 "target" => "_top",
														 "class" => $colorType,
														 "escapeTitle" => false
														]);
											?>
										</td>
										<td class="w-20  font-weight-bold <?= $colorType; ?>">
											<?= !empty($row['投稿先名称']) ? h($row['投稿先名称']) : ""; ?>
										</td>
									</tr>
										<?php if($portalConfigData['表示行数_社内掲示板'] == $j){ break; } ?>
									<?php endif; ?>
								<?php endforeach; ?>
								</table>
							</div><!-- #collapse〇〇 end -->
						</div><!-- .panel2 end -->
					</div><!-- .accordion〇〇 end -->
					<?php endforeach; ?>
					<?php endforeach; ?>
				</div><!-- .row end  -->
				<?php else: ?>
				<?= "投稿データが存在しません"; ?>
				<?php endif; ?>
			</main>