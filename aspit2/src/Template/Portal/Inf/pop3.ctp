
					<?= $this->Html->tag('span','', ['class' => 'settei-kensu-span', 'style' => 'display: none;', 'data-kensu' => $data['hidSetteiKensu'] ?? 0 ]) ?>
					<div class="col-md-12">
						<span class="text-red">■投稿対象：「企業選択」</span>
					</div>
					<div class="col-md-12">
						<span>検索対象：</span>
						<label for="serchTarget-input-0">
							<?= $this->Form->control('chkGaishoku',['type' => 'checkbox', 'id' => 'serchTarget-input-0', 'label' => '外食企業', 'templates' => ['inputContainer' => '{{content}}']] ) ?>
						</label>
						<label for="serchTarget-input-1">
							<?= $this->Form->control('chkTorihikisaki',['type' => 'checkbox', 'id' => 'serchTarget-input-1', 'label' => '取引先', 'templates' => ['inputContainer' => '{{content}}']] ) ?>
						</label>
						<label for="serchTarget-input-2">
							<?= $this->Form->control('chkMaker',['type' => 'checkbox', 'id' => 'serchTarget-input-2', 'label' => 'メーカー', 'templates' => ['inputContainer' => '{{content}}']] ) ?>
						</label>
					</div>
					<div class="col-md-12">
						<span>キーワード(外食企業/取引先/メーカー名称)</span>
						<?= $this->Form->text('txtKeyword3',
												['id' => 'keywordInput',
												 'class' => '',
												 'value' => $data['txtKeyword3']]);
						?>
						<?= $this->Form->radio("rdoAndOr3",
												["0" => "AND", "1" => "OR"],
												["value" => $data['rdoAndOr3'],
												 "class" => "",
												 "id" => "rdoAndOr3",
												 "hiddenField" => false]);
						?>
						<?= $this->Form->button('検索',
												['class' => 'kensaku btn btn-primary margin-5px',
												 'type' => 'button',
												 'name' => 'kensaku3',
												 'data-url' => $this->Url->build(['controller' => 'inf', 'action' => 'pop'])]);
						?>
					</div>
					<div class="col-md-5">
						<?php
							if (isset($result['agstrWkDataLeft'])):
								echo '<div class="toukousaki-head">';
								echo "＜＜検索対象一覧＞＞";
								if (isset($result['agstrWkDataLeft']) && count($result['agstrWkDataLeft']) > 0){
									echo $this->Form->button('全選択',
															['class' => 'btn btn-success margin-5px zensentaku',
															 'type' => 'button',
															 'name' => 'zensentaku3',
															 'data-url' => $this->Url->build(['controller' => 'inf', 'action' => 'pop'])]);
								}
						?>
						</div>
						<table class="detail-table" id="targetTable2">
							<thead>
								<tr>
									<td class="table-cell-center"></td>
									<td class="align-middle">企業ＣＤ</td>
									<td class="align-middle">企業名称</td>
								</tr>
							</thead>
							<tbody>
							<?php
								if (isset($result['agstrWkDataLeft'])):
									$xFlg=0;
									foreach($result['agstrWkDataLeft'] as $rec):

										if ($xFlg != $rec['FLG']):
							?>
									<tr>
										<td colspan="4" style="background-color:#e5e5e5;" class="align-middle text-center subTitle" >
											<?php
												switch($rec['FLG']) {
													case 1:
														echo "外食企業";
														break;
													case 2:
														echo "取引先企業";
														break;
													case 3:
														echo "メーカー";
														break;
												}
												$xFlg=$rec['FLG'];
											?>
										</td>
									</tr>
									<?php endif; ?>
									<tr>
										<td class="table-cell-center">
											<button
												name="sentaku<?= h($rec['企業CD']) ?>"
												class="btn btn-success sentaku" type="button"
												data-key1="<?= h($rec['企業CD']) ?>"
												data-key2="<?= h($rec['企業区分']) ?>"
												data-url="<?= $this->Url->build(['controller' => 'inf', 'action' => 'pop']) ?>">選択</button>
										</td>
										<td class="table-cell-right"><?= h( $rec['企業CD'] ) ?></td>
										<td><?= h( $rec['名称'] ) ?></td>
									</tr>
							<?php
									endforeach;
								endif;
							?>
							</tbody>
						</table>
						<?php endif; ?>
					</div><!-- .col-md-5 end -->
					<div class="col-md-2 text-center">
						<div class="table-cell-center text-arrow">
							<table style="margin-left:auto; margin-right:auto;">
								<tr>
									<td>
										<?php if (!empty($result['agstrWkDataLeft'])): ?>
											<?= $this->Html->image('Portal/icon/ic_arrow_forward_black_24dp_2x.png'); ?>
										<?php endif;?>
									</td>
								</tr>
								<tr>
									<td>
										<?php if (!empty($result['agstrWkDataLeft'])): ?>
											<?= $this->Html->image('Portal/icon/ic_arrow_back_black_24dp_2x.png'); ?>
										<?php endif;?>
									</td>
								</tr>
							</table>
						</div>
					</div>
					<div class="col-md-5">
						<?php
							if (isset($result['agstrWkDataRight']) && count($result['agstrWkDataRight']) > 0 || isset($result['agstrWkDataLeft'])):
							?>
						<div class="toukousaki-head">
							＜＜投稿先＞＞
							<?php
								if (isset($result['agstrWkDataRight']) && count($result['agstrWkDataRight']) > 0):
									echo $this->Form->button('全削除',
															['class' => 'btn btn-danger margin-5px zensakujo',
															 'type' => 'button',
															 'name' => 'zensakujo3',
															 'data-url' => $this->Url->build(['controller' => 'inf', 'action' => 'pop'])]);
								endif;
							?>
						</div>
						<table class="detail-table" id="selectTable2">
							<thead>
								<tr>
									<td class="table-cell-center"></td>
									<td class="align-middle">企業ＣＤ</td>
									<td class="align-middle">企業名称</td>
								</tr>
							</thead>
							<tbody>
								<?php
									if (isset($result['agstrWkDataRight'])):
										$xFlg=0;
										foreach($result['agstrWkDataRight'] as $rec):
											if ($xFlg != $rec['FLG']):
								?>
								<tr>
									<td colspan="4" style="background-color:#e5e5e5;" class="align-middle text-center subTitle">
										<?php
											switch($rec['FLG']) {
												case 1:
													echo "外食企業";
													break;
												case 2:
													echo "取引先企業";
													break;
												case 3:
													echo "メーカー";
													break;
											}
											$xFlg=$rec['FLG'];
										?>
									</td>
								</tr>
										<?php endif; ?>
								<tr>
									<td class="table-cell-center">
										<button
											name="sakujo<?= h($rec['CD']) ?>"
											class="btn btn-danger sakujo" type="button"
											data-key1="<?= h($rec['CD']) ?>"
											data-key2="<?= h($rec['企業区分']) ?>"
											data-url="<?= $this->Url->build(['controller' => 'inf', 'action' => 'pop']) ?>">削除</button>
									</td>
									<td class="table-cell-right"><?= h( $rec['CD'] ) ?></td>
									<td><?= h( $rec['名称'] ) ?></td>
								</tr>
							<?php
									endforeach;
								endif;
							?>
							</tbody>
						</table>
						<?php endif; ?>
					</div>
