					<?php
						if (isset($result['agstrWkDataRight'])) {
							$checked1 = False;
							$checked2 = False;
							$checked3 = False;
							$checked4 = False;
							$checked5 = False;
							$checked6 = False;
							foreach($result['agstrWkDataRight'] as $rec) {
								switch ($rec['利用区分']) {
									case 1:
										$checked1 = True;
										break;
									case 2:
										$checked2 = True;
										break;
									case 3:
										$checked3 = True;
										break;
									case 4:
										$checked4 = True;
										break;
									case 5:
										$checked5 = True;
										break;
									case 6:
										$checked6 = True;
										break;
								}
							}
						}
					?>
					<?= $this->Html->tag('span','', ['class' => 'settei-kensu-span', 'style' => 'display: none;', 'data-kensu' => $data['hidSetteiKensu'] ?? 0 ]) ?>
					
					<div class="col-md-12">
						<span class="text-red">■投稿対象：「利用区分選択」</span>
					</div>
					<div class="col-md-6">
						<table class="detail-table" id="targetTable1">
								<thead id="target_Head">
									<tr>
										<td class="text-center"></td>
										<td class="text-center" style="width:70%;">利用者</td>
									</tr>
								</thead>
								<tbody id="target_Body">
									<tr>
										<td class="text-center w-5">
											<?= $this->Form->control('select2check1',
													['type' => 'checkbox',
													 'id' => 'select2check1',
													 'class' => 'form-check-input',
													 'checked' => $checked1,
													 'label' => false,
													 'templates' => ['inputContainer' => '{{content}}']
													]); ?>
										</td>
										<td>
											<label for="select2check1">ASPIT管理者</label>
										</td>
									</tr>
									<tr>
										<td class="text-center">
											<?= $this->Form->control('select2check5',
													['type' => 'checkbox',
													 'id' => 'select2check5',
													 'class' => 'form-check-input',
													 'checked' => $checked5,
													 'label' => false,
													 'templates' => ['inputContainer' => '{{content}}']
													]); ?>
										</td>
										<td>
											<label for="select2check5">SV</label>
										</td>
									</tr>
									<tr>
										<td class="text-center">
											<?= $this->Form->control('select2check2',
													['type' => 'checkbox',
													 'id' => 'select2check2',
													 'checked' => $checked2,
													 'class' => 'form-check-input',
													 'label' => false,
													 'templates' => ['inputContainer' => '{{content}}']
													]); ?>
										</td>
										<td>
											<label for="select2check2">取引先</label>
										</td>
									</tr>
									<tr>
										<td class="text-center">
											<?= $this->Form->control('select2check3',
													['type' => 'checkbox',
													'id' => 'select2check3',
													'checked' => $checked3,
													'class' => 'form-check-input',
													'label' => false,
													'templates' => ['inputContainer' => '{{content}}']
													]); ?>
										</td>
										<td>
											<label for="select2check3">外食企業本部</label>
										</td>
									</tr>
									<tr>
										<td class="text-center">
											<?= $this->Form->control('select2check4',
													['type' => 'checkbox',
													 'id' => 'select2check4',
													 'checked' => $checked4,
													 'class' => 'form-check-input',
													 'label' => false,
													 'templates' => ['inputContainer' => '{{content}}']
													]); ?>
										</td>
										<td>
											<label for="select2check4">外食企業店舗</label>
										</td>
									</tr>
									<tr>
										<td class="text-center">
											<?= $this->Form->control('select2check6',
													['type' => 'checkbox',
													'id' => 'select2check6',
													'checked' => $checked6,
													'class' => 'form-check-input',
													'label' => false,
													'templates' => ['inputContainer' => '{{content}}']
													]); ?>
										</td>
										<td>
											<label for="select2check6">メーカー</label>
										</td>
									</tr>
								</tbody>
							</table>
					</div>
