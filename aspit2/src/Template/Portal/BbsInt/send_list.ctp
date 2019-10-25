<?php foreach ($afGetToukousakiList as $toukousaki): ?>
										<tr>
											<th class="text-center <?= $toukousaki['閲覧済みﾌﾗｸﾞ'] != 1 ? 'text-red' : ''?>">
											<?php
											if ($toukousaki['閲覧済みﾌﾗｸﾞ'] == 1) {
												echo "既読";
											} else {
												echo "未読";
											}
											?>
											</th>
											<th class="text-center <?= $toukousaki['回答済みﾌﾗｸﾞ'] != 1 ? 'text-red' : ''?>">
											<?php
											if ($toukousaki['回答済みﾌﾗｸﾞ'] == 1) {
												echo "回答済";
											} else {
												echo "未回答";
											}
											?>
											</th>
											<td class="text-right"><?= h( $toukousaki['企業CD'] ) ?></td>
											<td><?= h($toukousaki['企業名称']) ?></td>
											<td class="text-right"><?= $toukousaki['店舗CD'] ? h($toukousaki['店舗CD']) : '' ?></td>
											<td><?= h($toukousaki['店舗名称']) ?></td>
										</tr>
<?php endforeach;?>
