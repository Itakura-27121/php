<?php
use App\Common\Utility\StringUtility;
?>
				<?= $this->Form->create(null, [ "name" => "frmHenshinDel",
												"type" => "post",
												"id" => "frmHenshinDel",
												"url" => "/portal/BbsInt/henshinDel"]); ?>
				<?php
				echo $this->Form->hidden("hidFlgDel", ["value" => '0']);
				echo $this->Form->hidden("hidToukouCd", ["value" => $afGetKaitouData[0]['投稿番号']]);
				echo $this->Form->hidden("hidSeqNo", ["value" => $afGetKaitouData[0]['連番']]);
				?>
				<?= $this->Form->end() ?>
				<table class="table table-bordered no-bottom-space table_title">
					<tr class="list-header">
						<td colspan="2" class="font-weight-bold">
							<?php if($afGetKaitouData[0]['重要ﾌﾗｸﾞ'] == 1): ?>
								<?= $this->Html->image("Portal/icon/parts_7-1.png", ['class' => 'icon-img kaitou-imp', 'title' => '重要', 'alt' => '']); ?>
							<?php endif; ?>
							<h4 class="inline-block"><?= h($afGetKaitouData[0]['ﾀｲﾄﾙ']) ?></h4>
						</td>
					</tr>
				</table>
				<table id="criteriaTable1" class="criteria-table">
					<tr>
						<td class="criteria-cell-label w-15">
							<label for="updateUserLabel">回答者</label>
						</td>
						<td class=""><label id="updateUser"><?= h($afGetKaitouData[0]['回答者名称']) ?></label>
							<?= trim($afGetKaitouData[0]['ﾒｰﾙｱﾄﾞﾚｽ'] ?? '') ? '（'.$this->Text->autoLinkEmails($afGetKaitouData[0]['ﾒｰﾙｱﾄﾞﾚｽ'], ['class' => 'mail-address-font']).'）' : ''?>
						</td>
						<td class="criteria-cell-label w-15">
							<label for="updateDate">最終更新日時</label>
							<?php
								$dateColorString = '';
								if ($afGetKaitouData[0]['日付赤字ﾌﾗｸﾞ'] == '1') {
									$dateColorString = 'text-red ';
								}
							?>
						</td>
						<td class="<?=$dateColorString?>w-20">
							<label id="updateDate">
								<?= StringUtility::formatYMDWHMSjp($afGetKaitouData[0]['更新日付'])?>
							</label>
						</td>
					</tr>
					<tr>
						<td class="criteria-cell-label">
							<label for="kaitoubi">回答日</label>
						</td>
						<td colspan="3">
							<label id="kaitoubi">
								<?= StringUtility::formatYMDWjp($afGetKaitouData[0]['回答日'])?>
							</label>
						</td>
					</tr>
					<tr>
						<td class="criteria-cell-label">
							<label for="kaitoYoukyu">回答要求</label>
						</td>
						<td colspan="3">
							<label id="kaitoYoukyu">
								<?php
								if ($afGetKaitouData[0]['要回答ﾌﾗｸﾞ'] == '1') {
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
							<label>内容</label>
						</td>
						<td class="word-wrap-break-word" colspan="3"><?=nl2br(h($afGetKaitouData[0]['内容']))?></td>
					</tr>
					<tr>
						<td class="criteria-cell-label">
							<label>添付ファイル</label>
						</td>
						<td colspan="3">
							<?php
								foreach($afGetKaitouData[0]['ﾌｧｲﾙ'] as $file){
									$postdata['toukouCd'] = $data['hidToukouCd'];
									$postdata['seqNo'] = $afGetKaitouData[0]['連番'];
									$postdata['fileName'] = rtrim($file['ﾌｧｲﾙ名']);
									echo $this->AspitPortalForm->postLink(rtrim(h($file['ﾌｧｲﾙ名'])),
																["controller" => "BbsInt",
																 "action" => "filedownload"],
																 ["data" => $postdata,
																  'method' => 'get',
																  "target" => "_blank"]).'<br>';
								}
							?>
						</td>
					</tr>
				</table>
