<?php

use App\Common\Utility\StringUtility;

$week = array( "日", "月", "火", "水", "木", "金", "土" );
?>
				<?= $this->Form->create(null, [ "name" => "frmKaitou",
												"type" => "post",
												"id" => "frmKaitou",
												"url" => "/portal/bbs/kaitou"]); ?>
				<?= $this->Form->hidden("hidToukouCd"); ?>
				<?= $this->Form->hidden("hidSeqNo"); ?>
				<?= $this->Form->hidden("hidParentSeqNo"); ?>
				<?= $this->Form->hidden("hidKaisou"); ?>
				<?= $this->Form->hidden("hidUpdFlg"); ?>
				<?= $this->Form->hidden("hidProcid"); ?>
				<?= $this->Form->hidden("hidSessionID"); ?>
				<?= $this->Form->hidden("hidPhase", ["value" => "0"]); ?>
				<?= $this->Form->hidden("hidSysDate"); ?>
				<?= $this->Form->hidden("hidMode"); ?>

				<div class="modal-header">
					<div class="float-left">
						<span class="Layer_Title">社外掲示板　<?=$modeData['title'].($hidUpdFlg ? '修正' : '') ?></span>
					</div>
					<div class="float-right">
						<button type="button" class="btn btn-default align-middle kaitouClose"
							data-mode="<?=$hidUpdFlg ? '修正' : $modeData['title']?>" data-action="<?= $this->Url->build(['controller' => 'bbs', 'action' => 'wkFileDelete']) ?>">
							<span>閉じる</span>
						</button>
					</div>
				</div>

				<table class="table table-bordered table_title">
					<tr class="list-header">
						<td colspan="2" class="font-weight-bold">
							<?php if($dispData['juyo'] == 1): ?>
								<?= $this->Html->image("Portal/icon/parts_7-1.png", ['class' => 'icon-img kaitou-imp', 'title' => '重要', 'alt' => '']); ?>
							<?php endif; ?>
							<h4 class="inline-block"><?= h($dispData['title']) ?></h4>
						</td>
					</tr>
				</table>

				<table class="criteria-table">
					<tr>
						<td class="criteria-cell-label w-15">
							<label><?= h($dispData['userHeader']) ?></label>
						</td>
                        <td colspan="3">
							<?= h($dispData['user']) ?>
							<?php if ($dispData['email'] != ''): ?>
							（<a class="mail-address-font" href="mailto:<?=h($dispData['email'])?>"><?=h($dispData['email'])?></a>）
							<?php endif; ?>
						</td>
					</tr>
					<tr>
						<td class="criteria-cell-label">
							<label><?= h($dispData['dateHeader']) ?></label>
						</td>
						<td colspan="3"><?= h($dispData['date']) ?></td>
					</tr>
					<tr>
						<td class="criteria-cell-label">
							<label for="kaitoYoukyu">回答要求</label>
						</td>
						<td style="width:60px;">
							<label id="kaitoYoukyu"><?=$dispData['youkaito']?></label>
						</td>
						<td class="criteria-cell-label">
							<label for="kaitoLimit">回答期限</label>
						</td>
						<td>
							<label id="kaitoLimit"><?= ($dispData['kigen'] ?? '') ?></label>
						</td>
					</tr>
					<tr>
						<td class="criteria-cell-label">
							<label>内容</label>
						</td>
						<td class="word-wrap-break-word" colspan="3">
							<label><?=nl2br(h($dispData['contents']))?></label>
						</td>
					</tr>
					<?php if(!empty(trim($dispData['keisaifrom']))): ?>
					<tr>
						<td class="criteria-cell-label">
							<label for="keisaiDate">掲載期間</label>
						</td>
						<td colspan="3">
							<label id="keisaiDate">
								<?=StringUtility::formatYMDWjp($dispData['keisaifrom']) ?>
								～
								<?=StringUtility::formatYMDWjp($dispData['keisaito']) ?>
							</label>
						</td>
					</tr>
					<?php endif; ?>
					<tr>
						<td class="criteria-cell-label">
							<label for="file_name">添付ファイル</label>
						</td>
						<td colspan="3">
							<?php
							if(!empty($dispData['file'])) {
							$file = $dispData['file'];
							$farr = explode(".", rtrim($file['ﾌｧｲﾙ名']));
							$postData['toukouCd'] = $this->request->getData('hidToukouCd');
							$postData['seqNo'] = $dispData['seqNo'] ?? 0;
							$postData['fileName'] = rtrim($file['ﾌｧｲﾙ名']);
							echo $this->AspitPortalForm->postLink(rtrim($file['ﾌｧｲﾙ名']),
														["controller" => "Bbs",
														 "action" => "filedownload"],
														 ["data" => $postData,
														  "block" => true,
														  'method' => 'get',
														  "target" => "_blank"]). ' '.round($file['ファイルサイズ'],3).'MB';;
							}
							?>
						</td>
					</tr>
				</table>
				<hr>
				<table class="criteria-table">
					<tr>
						<td class="criteria-cell-label w-15">
							<label>タイトル</label>
							<span class="float-right badge badge-pill badge-red">必須</span>
						</td>
						<td>
							<div class="td-nowrap" style="margin-bottom: 10px;">
								<?= $this->Form->text("txtTitle", [
									"id" => "txtTitle",
									"class" => "form-control ime-on w-80" , 'maxlength' => 100] );
								?>
								<label>(全角50文字)</label>
							</div>
							<div class="checkbox-inline">
								<?= $this->Form->checkbox("chkMustRes", [
									"id" => "chkMustRes"]); ?>
								<label for="chkMustRes">要回答</label>
							</div>
							<div class="checkbox-inline">
								<?= $this->Form->checkbox("chkImportant", [
									"id" => "chkImportant"]); ?>
								<label for="chkImportant">重要</label>
							</div>
						</td>
					</tr>
					<tr>
						<td class="criteria-cell-label">
							<label>内容</label>
							<span class="float-right badge badge-pill badge-red">必須</span>
						</td>
						<td>
							<div class="td-nowrap">
								<?= $this->Form->textarea("txtNaiyou", [
									"id" => "txtNaiyou",
									"rows" => 10,
									"class" => "form-control me-on w-80"] );
								?>
								<label class="padding_naiyo">(全角1024文字)</label>
							</div>
						</td>
					</tr>
					<?= $this->Form->end() ?>
					<tr>
						<td class="criteria-cell-label">
							<label>添付ファイル</label>
						</td>
                        <td>
						<?php if(empty($wkFiles)): ?>
							<div class="file-group">
								<div id="file_clear_icon" class="clear-btn default-button text-button inline-div file_clear_icon" style="display: none;"><?= $this->Html->image('Portal/button/fileDeleteBgWhite.png',['height' => 16, 'height' => 16]) ?></div>
								<div id="file_select_icon" class="btn-md default-button text-button inline-div file_select_icon">参照<span class="glyphicon glyphicon-folder-open" aria-hidden="true"></span></div>
								<label id="upFile" class="upFile">選択されていません</label>
								<input type="hidden" id="fileName" class="fileName" placeholder="" readonly>
							</div>
						<?php endif; ?>
						<?php foreach($wkFiles ?? [] as $file): ?>
							<div class="file-group">
								<div id="file_clear_icon" class="clear-btn default-button text-button inline-div file_clear_icon"><?= $this->Html->image('Portal/button/fileDeleteBgWhite.png',['height' => 16, 'height' => 16]) ?></div>
								<input type="hidden" id="fileName" class="fileName" placeholder="" readonly value="<?= $file['ﾌｧｲﾙ名'] ?>">
								<div id="file_select_icon" class="btn-md default-button text-button inline-div file_select_icon" style="display: none;">参照<span class="glyphicon glyphicon-folder-open" aria-hidden="true"></span></div>
								<label id="upFile" class="upFile"><?= h( $file['ﾌｧｲﾙ名'] ) ?></label>
							</div>
						<?php endforeach; ?>
                        </td>
					</tr>
				</table>

				<div class="modal-footer">
					<div class="text-right">
						<button type="button" class="btn btn-primary kaitouKakunin"
						data-action="<?= $this->Url->build(['controller' => 'bbs', 'action' => 'kaitouKakunin']) ?>">内容確認</button>
					</div>
				</div>

<?= $this->Form->create('', ['target' => 'dummy_frame', 'class' => 'fileupload-form', 'type' => 'file', 'url' => ['action' => 'fileupload'], 'hidden' => true]); ?>
<?= $this->Form->hidden('hidDelFlg'); ?>
<?= $this->Form->controll('fileInput', ['type' => 'file']); ?>
<?= $this->Form->controll('hidFileName'); ?>
<?= $this->Form->hidden('hidSysDate'); ?>
<?= $this->Form->end(); ?>

<?= $this->fetch('postLink') ?>
<iframe class="iframe" name='dummy_frame' style="display:none"></iframe>
