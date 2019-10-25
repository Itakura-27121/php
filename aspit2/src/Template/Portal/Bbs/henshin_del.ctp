<?php
use App\Common\Utility\StringUtility;
?>
				<?= $this->Form->create(null, [ "name" => "frmHenshinDel",
												"type" => "post",
												"id" => "frmHenshinDel",
												"url" => "/portal/bbs/henshinDel"]); ?>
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
							<h4 class="inline-block"><?=h($afGetKaitouData[0]['ﾀｲﾄﾙ'])?></h4>
						</td>
					</tr>
				</table>
				<table id="criteriaTable1" class="criteria-table table-layout-fixed">
					<tr>
						<td class="criteria-cell-label w-15">
							<label for="updateUserLabel">回答者</label>
						</td>
						<td>
							<label id="updateUser">
								<?= h($afGetKaitouData[0]['回答者名称']) ?>
							</label>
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
								<?=StringUtility::formatYMDWjp($afGetKaitouData[0]['回答日'])?>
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
							<label class="text-primary">
							<?php
							if (!empty(h($afGetKaitouData[0]['ﾌｧｲﾙ名']))) {
								$postdata['toukouCd'] = $afGetKaitouData[0]['投稿番号'];
								$postdata['seqNo'] = $afGetKaitouData[0]['連番'];
								$postdata['fileName'] = rtrim($afGetKaitouData[0]['ﾌｧｲﾙ名']);
								echo $this->AspitPortalForm->postLink(rtrim(h($afGetKaitouData[0]['ﾌｧｲﾙ名'])),
														["controller" => "Bbs",
														 "action" => "filedownload"],
														 ["data" => $postdata,
														  "block" => false,
														  'method' => 'get',
														  "target" => "_blank"]). '</label> ';
							}
							?>
						</td>
					</tr>
				</table>
