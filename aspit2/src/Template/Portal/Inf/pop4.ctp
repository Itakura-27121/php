					
					<?= $this->Html->tag('span','', ['class' => 'settei-kensu-span', 'style' => 'display: none;', 'data-kensu' => $data['hidSetteiKensu'] ?? 0 ]) ?>
					<div class="col-md-12">
						<span class="text-red">■投稿対象：「メニュー選択」</span>
					</div>
					<div class="col-md-12">
						<span>検索対象：</span>
						<label for="serchTarget-input-0">
							<?= $this->Form->control('chkGaishokuHonbu',['type' => 'checkbox', 'id' => 'serchTarget-input-0', 'label' => '外食企業本部メニュー', 'templates' => ['inputContainer' => '{{content}}']] ) ?>
						</label>
						<label for="serchTarget-input-1">
							<?= $this->Form->control('chkGaishokuTenpo',['type' => 'checkbox', 'id' => 'serchTarget-input-1',  'label' => '外食企業店舗メニュー', 'templates' => ['inputContainer' => '{{content}}']] ) ?>
						</label>
						<label for="serchTarget-input-2">
							<?= $this->Form->control('chkTorihikisaki',['type' => 'checkbox', 'id' => 'serchTarget-input-2',  'label' => '取引先メニュー', 'templates' => ['inputContainer' => '{{content}}']] ) ?>
						</label>
						<label for="serchTarget-input-3">
							<?= $this->Form->control('chkMaker',['type' => 'checkbox', 'id' => 'serchTarget-input-3',  'label' => 'メーカーメニュー', 'templates' => ['inputContainer' => '{{content}}']] ) ?>
						</label>
					</div>
					<div class="col-md-12">
						<span>キーワード</span>
						<?= $this->Form->text('txtKeyword4',
												['id' => 'keywordInput',
												 'class' => '',]);
						?>
						<?= $this->Form->radio("rdoAndOr4",
												["0" => "AND", "1" => "OR"],
												["value" => $data['rdoAndOr4'],
												 "class" => "",
												 "id" => "rdoAndOr4",
												 "hiddenField" => false]);
						?>
						<?= $this->Form->button('検索',
												['class' => 'btn btn-primary margin-5px kensaku',
												 'type' => 'button',
												 'name' => 'kensaku4',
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
																 'name' => 'zensentaku4',
																 'data-url' => $this->Url->build(['controller' => 'inf', 'action' => 'pop'])]);
									}
							?>
						</div>
						<table class="detail-table" id="targetTable4">
							<thead>
								<tr>
									<td class="table-cell-center"></td>
									<td class="align-middle">メニュー番号</td>
									<td class="align-middle">メニュー名称</td>
								</tr>
							</thead>
							<tbody>
								<?php
									if (isset($result['agstrWkDataLeft'])):
										foreach($result['agstrWkDataLeft'] as $rec):
								?>
										<tr>
											<td class="table-cell-center">
											<?= $this->Form->button('選択',
																		['name' => 'sentaku' . $rec['ﾒﾆｭｰ番号'],
																		 'class' => 'btn btn-success sentaku',
																		 'type' => 'button',
																		 'data-key1' => $rec['ﾒﾆｭｰ番号'],
																		 'data-key2' => $rec['企業区分'],
																		 'data-url' => $this->Url->build(['controller' => 'inf', 'action' => 'pop'])]);
											?>
											</td>
											<td class="table-cell-right"><?= h( $rec['ﾒﾆｭｰ番号'] ) ?></td>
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
																 'name' => 'zensakujo4',
																 'data-url' => $this->Url->build(['controller' => 'inf', 'action' => 'pop'])]);
								endif;
							?>
						</div>
						<table class="detail-table" id="selectTable3">
							<thead>
								<tr>
									<td class="table-cell-center"></td>
									<td class="align-middle">メニュー番号</td>
									<td class="align-middle">メニュー名称</td>
								</tr>
							</thead>
							<tbody>
								<?php
									if (isset($result['agstrWkDataRight'])):
										foreach($result['agstrWkDataRight'] as $rec):
								?>
								<tr>
									<td class="table-cell-center">
										<?= $this->Form->button('削除',
																['name' => 'sakujo' . $rec['CD'],
																 'class' => 'btn btn-danger sakujo',
																 'type' => 'button',
																 'data-key1' => $rec['CD'],
																 'data-key2' => $rec['企業区分'],
																 'data-url' => $this->Url->build(['controller' => 'inf', 'action' => 'pop'])]);
										?>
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