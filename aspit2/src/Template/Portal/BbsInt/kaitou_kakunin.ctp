				<?= $this->Form->create(null, [ "name" => "frmKaitouKakunin",
												"type" => "post",
												"id" => "frmKaitouKakunin",
												"url" => "/portal/bbs-int/kaitouKakunin"]); ?>

				<?= $this->Form->hidden("hidToukouCd"); ?>
				<?= $this->Form->hidden("hidSeqNo"); ?>
				<?= $this->Form->hidden("hidKaisou"); ?>
				<?= $this->Form->hidden("hidUpdFlg"); ?>
				<?= $this->Form->hidden("hidSessionID"); ?>
				<?= $this->Form->hidden("hidPhase", ["value" => "0"]); ?>
				<?= $this->Form->hidden("hidSysDate"); ?>
				<?= $this->Form->hidden("hidMode"); ?>
				<?= $this->Form->hidden("txtTitle"); ?>
				<?= $this->Form->hidden("chkMustRes"); ?>
				<?= $this->Form->hidden("chkImportant"); ?>
				<?= $this->Form->hidden("txtNaiyou"); ?>

				<div class="modal-header">
					<div class="float-left">
						<span class="Layer_Title">社内掲示板　<?= $modeData['title'].($data['hidUpdFlg'] == 1 ? '修正' : '')?>確認</span>
					</div>
					<div class="float-right">
						<button type="button" class="btn btn-default align-middle kaitouKakuninClose"
							data-mode="<?=$data['hidUpdFlg'] == 1 ? '修正' : $modeData['title']?>" data-action="<?= $this->Url->build(['controller' => 'bbsInt', 'action' => 'wkFileDelete']) ?>">
							<span>戻る</span>
						</button>
					</div>
				</div>

				<div class="modal-body">
					<h5 class="font-weight-bold text-center">
						<?php if($data['hidUpdFlg'] == 1): ?>
							以下の内容で修正します。よろしいですか？
						<?php else: ?>
							以下の<?=$modeData['title']?>を投稿します。よろしいですか？
						<?php endif; ?>
					</h5>
				</div>

				<table class="table table-bordered no-bottom-space table_title">
					<tr class="list-header">
						<td colspan="2" class="font-weight-bold"><h4><?= h($data['txtTitle']) ?></h4></td>
					</tr>
				</table>

				<table class="criteria-table">
					<tr>
						<td class="criteria-cell-label w-15">
							<label><?= h($modeData['userHeader']) ?></label>
						</td>
                        <td>
							<?= h($data['user']) ?>
							<?php if($data['email'] != ''): ?>
							（<a class="mail-address-font" href="mailto:<?= h($data['email']) ?>"><?= h($data['email']) ?></a>）
							<?php endif; ?>
						</td>
					</tr>
					<tr>
						<td class="criteria-cell-label">
							<label>回答要求</label>
						</td>
						<td>
							<?php if($data['chkMustRes'] == '1') { ?>
							あり
							<?php } else { ?>
							なし
							<?php } ?>
						</td>
					</tr>
					<tr>
						<td class="criteria-cell-label">
							<label>種別</label>
						</td>
						<td>
							<?php if($data['chkImportant'] == '1') { ?>
							重要
							<?php } else { ?>
							通常
							<?php } ?>
						</td>
					</tr>
					<tr>
						<td class="criteria-cell-label">
							<label>内容</label>
						</td>
						<td class="word-wrap-break-word">
							<label><?=nl2br(h($data['txtNaiyou']))?></label>
						</td>
					</tr>
					<?= $this->Form->end() ?>
					<tr>
						<td class="criteria-cell-label">
							<label>添付ファイル</label>
						</td>
                        <td>
						<?php foreach ($wkFiles as $file){
						 echo '<label for="attachFile">'.$this->AspitPortalForm->postLink(
						 		$file['ﾌｧｲﾙ名']
						 		,['action' => 'wkFileDownload']
						 		,['data' => [
						 				'fileName' => $file['ﾌｧｲﾙ名'],
						 				'toukouCd' => $data['hidToukouCd'],
						 				'sysDate' => $data['hidSysDate'],
						 				'seqNo' => $data['hidSeqNo']
						 			],
									'method' => 'get',
						 			'target' => 'brank'
						 		]).'</label>';
						echo "<br>";
						}?>
                        </td>
					</tr>
				</table>

				<div class="modal-footer">
					<div class="text-right">
						<button type="button" class="btn btn-primary kaitouToukou"
						data-action="<?= $this->Url->build(['controller' => 'bbsInt', 'action' => 'kaitouKakunin']) ?>">投稿</button>
					</div>
				</div>
