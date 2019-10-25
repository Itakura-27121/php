
					<?= $this->Html->tag('span','', ['class' => 'settei-kensu-span', 'style' => 'display: none;', 'data-kensu' => $data['hidSetteiKensu'] ?? 0 ]) ?>
					<div class="col-md-12">
						<span class="text-red">■投稿対象：「ユーザ選択」</span>
					</div>
					<div class="col-md-12">
						<span>検索対象：</span>
						<label for="serchTarget-input-0">
							<?= $this->Form->control('chkGaishokuHonbu',['type' => 'checkbox', 'id' => 'serchTarget-input-0', 'label' => false, 'templates' => ['inputContainer' => '{{content}}']] ) ?>外食企業本部ユーザ
						</label>
						<label for="serchTarget-input-1">
							<?= $this->Form->control('chkGaishokuTenpo',['type' => 'checkbox', 'id' => 'serchTarget-input-1', 'label' => false, 'templates' => ['inputContainer' => '{{content}}']] ) ?>外食企業店舗ユーザ
						</label>
						<label for="serchTarget-input-2">
							<?= $this->Form->control('chkTorihikisaki',['type' => 'checkbox', 'id' => 'serchTarget-input-2', 'label' => false, 'templates' => ['inputContainer' => '{{content}}']] ) ?>取引先ユーザ
						</label>
						<label for="serchTarget-input-3">
							<?= $this->Form->control('chkTorihikisakiEigyo',['type' => 'checkbox', 'id' => 'serchTarget-input-3', 'label' => false, 'templates' => ['inputContainer' => '{{content}}']] ) ?>取引先営業所ユーザ
						</label>
						<label for="serchTarget-input-4">
							<?= $this->Form->control('chkMaker',['type' => 'checkbox', 'id' => 'serchTarget-input-4', 'label' => false, 'templates' => ['inputContainer' => '{{content}}']] ) ?>メーカーユーザ
						</label>
					</div>
					<div class="col-md-12">
						<span>キーワード</span>
						<?= $this->Form->text('txtKeyword5',
														['id' => 'keywordInput',
														 'class' => '',
														 'value' => $data['txtKeyword5']]);
						?>
						<?= $this->Form->radio("rdoAndOr5",
												["0" => "AND", "1" => "OR"],
												["value" => $data['rdoAndOr5'],
												 "class" => "",
												 "id" => "rdoAndOr5",
												 "hiddenField" => false]);
						?>
						<?= $this->Form->button('検索',
												['class' => 'btn btn-primary margin-5px kensaku',
												 'type' => 'button',
												 'name' => 'kensaku5',
												 'data-url' => $this->Url->build(['controller' => 'inf', 'action' => 'pop'])]);
						?>
					</div>
					<div class="col-md-12">
						<label for="serchTarget-input-5">
							<?= $this->Form->control('chkKeyGaishoku',['type' => 'checkbox', 'id' => 'serchTarget-input-5', 'label' => false, 'templates' => ['inputContainer' => '{{content}}']] ) ?>外食企業/取引先/メーカー名称
						</label>
						<label for="serchTarget-input-6">
							<?= $this->Form->control('chkKeyTenpo',['type' => 'checkbox', 'id' => 'serchTarget-input-6', 'label' => false, 'templates' => ['inputContainer' => '{{content}}']] ) ?>店舗/営業所名称
						</label>
						<label for="serchTarget-input-7">
							<?= $this->Form->control('chkKeyUser',['type' => 'checkbox', 'id' => 'serchTarget-input-7', 'label' => false, 'templates' => ['inputContainer' => '{{content}}']] ) ?>ユーザID/ユーザ名
						</label>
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
																 'name' => 'zensentaku5',
																 'data-url' => $this->Url->build(['controller' => 'inf', 'action' => 'pop'])]);
									}
							?>
						</div>
						<table class="detail-table" id="targetTable4">
							<thead>
								<tr>
									<td class="table-cell-center"></td>
									<td class="align-middle">企業名称</td>
									<td class="align-middle">店舗名称</td>
									<td class="align-middle">会員コード</td>
								</tr>
							</thead>
							<tbody>
								<?php
									if (isset($result['agstrWkDataLeft'])):
										foreach($result['agstrWkDataLeft'] as $rec):
								?>
								<tr>
									<td class="table-cell-center">
										<button
											name="sentaku<?= h($rec['ﾒﾆｭｰ番号']) ?>"
											class="btn btn-success sentaku" type="button"
											data-key1="<?= h($rec['企業CD']) ?>"
											data-key2="<?= h($rec['企業区分']) ?>"
											data-key3="<?= h($rec['店舗CD']) ?>"
											data-key4="<?= h($rec['ﾕｰｻﾞID']) ?>"
											data-url="<?= $this->Url->build(['controller' => 'inf', 'action' => 'pop']) ?>">選択</button>
									</td>
									<td><?= h( $rec['企業名称'] ) ?></td>
									<td><?= h( $rec['店舗名称'] ) ?></td>
									<td class=""><?= h( $rec['ﾕｰｻﾞID'] ) ?></td>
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
															 'name' => 'zensakujo5',
															 'data-url' => $this->Url->build(['controller' => 'inf', 'action' => 'pop'])]);
								endif;
							?>
						</div>
						<table class="detail-table" id="selectTable4">
							<thead>
								<tr>
									<td class="table-cell-center"></td>
									<td class="align-middle">会員コード</td>
									<td class="align-middle">ユーザ名</td>
								</tr>
							</thead>
							<tbody>
								<?php
									if (isset($result['agstrWkDataRight'])):
										foreach($result['agstrWkDataRight'] as $rec):
								?>
										<tr>
											<td class="table-cell-center">
												<button
													name="sakujo<?= h($rec['企業CD']) ?>"
													class="btn btn-danger sakujo" type="button"
													data-key1="<?= h($rec['企業CD']) ?>"
													data-key3="<?= h($rec['店舗CD']) ?>"
													data-key4="<?= h($rec['ﾕｰｻﾞID']) ?>"
													data-url="<?= $this->Url->build(['controller' => 'inf', 'action' => 'pop']) ?>">削除</button>
											</td>
											<td class=""><?= h( $rec['ﾕｰｻﾞID'] ) ?></td>
											<td><?= h( $rec['ﾕｰｻﾞ名'] ) ?></td>
										</tr>
								<?php
										endforeach;
									endif;
								?>
							</tbody>
						</table>
						<?php endif; ?>
					</div>
