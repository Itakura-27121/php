<?php
use App\Common\Enum\PageLimit;
use App\Common\Enum\UserType;
use Cake\Utility\Hash;
?>

	<!-- ページングに関するもの -->
	<?php
		echo $this->Form->hidden('hidLayer3DispNum', ['value' => $data['hidLayer3DispNum']]);
		echo $this->Form->hidden('hidLayer3DataCount', ['value' => $data['hidLayer3DataCount']]);
		echo $this->Form->hidden('hidLayer3MovePage', ['value' => $data['hidLayer3MovePage']]);
		echo $this->Form->hidden('hidLayer3MaxPage', ['value' => $data['hidLayer3MaxPage']]);
	?>

	<?php echo $this->Form->hidden('hidLayerPhase'); ?>
	<?php echo $this->Form->hidden('hidTeiseiList', ['value' => $data['hidTeiseiList']]); ?>

				<div class="modal-header">
					<div class="float-left">
						<span class="Layer_Title">社外掲示板　投稿先パターン修正</span>
					</div>
					<div class="float-right">
						<button type="button" class="btn btn-default align-middle pattenTeiseiClose">
							<span>閉じる</span>
						</button>
					</div>
				</div>

				<div class="modal-body">
					<div class="row">
						<div class="col-md-12 sujest">
							<span>■投稿先パターンを修正します。</span>
						</div>
					</div>
					<div class="row form-group">
						<div class="col-md-7 col-sm-7 col-xs-7" style="padding:0;">
							<div class="input-group">
								<span class="input-group-addon">投稿先パターン名</span>
								<?= $this->Form->control('apstrPatternName', ['id' => 'apstrPatternName',
																		'class' => 'w-100',
																		'style' => 'height:27px;padding-left:5px;',
																		'value' => $data['apstrPatternName'],
																		'label' => false,
																		'maxlength' => 20]) ?>
								<?= $this->Form->control('', ['hidden'=> true, 'templates' => ['inputContainer' => '<div style="display: none;">{{content}}</div>']]) ?>
							</div>
						</div>
						<div class="col-md-5 col-sm-5 col-xs-5" style="padding:0;padding-left:5px;margin-top:5px;">
							<label>(全角10文字)</label>
						</div>
					</div>
					<div class="row" style="margin-bottom:0;">
						&lt;&lt;投稿先一覧&gt;&gt;
					</div>

					<div class="row" style="margin-bottom:0; margin-right:0; width:calc(100% - 15px); height:calc(100% - 19px - 15px - 60px - 15px);">
						<div id="bType" class="h-100 w-100" style="display:flex; justify-content: space-between; flex-wrap: wrap;">
							<div id="bTypeList" style="width:calc(100% - 140px);min-width:450px; height:100%;">
								<div id="paginationAreaHeader" class="flexbox-space-between w-100" style="height:33px;min-width:450px;">
									<div class="flexbox-flex-start">
									<?php if($data['hidLayer3MovePage'] > 1): ?>
										<div id="meisai_first_header" class="pagination-button text-button" data-movepage="1">
											|<span class="pagination-symbol-prev"></span>
										</div>
										<div id="meisai_prev_header" class="pagination-button text-button" data-movepage="<?= h($data['hidLayer3MovePage'] - 1) ?>">
											<span class="pagination-symbol-prev"></span>
										</div>
									<?php endif; ?>
										<div class="pagination-page"><!-- ページ切り替え表示部分 -->
											<?php $options = range(1, $data['hidLayer3MaxPage']) ?>
											<?= $this->Form->select('apintLayerMovePage', array_combine($options, $options),
												['class' => 'numeric-4 pageChange', 'id' => 'meisai_page_header', 'value' => $data['hidLayer3MovePage']]); ?>
											/<label for="meisai_page_header"><?= h($data['hidLayer3MaxPage']) ?>ページ</label>
											<label id="meisai_totalCount_header">（<?= $this->Number->format($data['hidLayer3DataCount']) ?>件）</label>
										</div>
									<?php if($data['hidLayer3MovePage'] < $data['hidLayer3MaxPage']): ?>
										<div id="meisai_next_header" class="pagination-button text-button" data-movepage="<?= h($data['hidLayer3MovePage'] + 1) ?>">
											<span class="pagination-symbol-next"></span>
										</div>
										<div id="meisai_last_header" class="pagination-button text-button" data-movepage="<?= h($data['hidLayer3MaxPage']) ?>">
											<span class="pagination-symbol-next"></span>|
										</div>
									<?php endif; ?>
									</div>
									<div class="flexbox-flex-end">
										<div class="pagination-limit"><!-- 切り替え機能付きの表示件数表示部分 -->
											表示件数
											<?= $this->Form->select('apintDispNum', PageLimit::getList(),[
													'class' => 'numeric-4 displayNumber', 'value' => $data['hidLayer3DispNum']
											]); ?> 件
										</div>
									</div>
								</div>
								<div id="listHeader" class="w-100" style="height:35px;">
									<table class="detail-table1" style="height:35px; width:calc(100% - 17px);">
										<colgroup>
											<col style="width:43%; min-width:30px; max-width:300px;">
											<col style="width:57%; min-width:300px; max-width:400px;">
										</colgroup>
										<tr>
										<?php if ($comType == UserType::HONBU): ?>
											<td class="align-middle" style="border: 1px solid #cccccc; text-align: center; background-color: rgb(167,167,167);">
												<label style="color:white;">仕入先 / FC企業</label>
											</td>
											<td class="align-middle" style="border: 1px solid #cccccc; text-align: center; background-color: rgb(167,167,167);">
												<label style="color:white;">店舗 / 営業所</label>
											</td>
										<?php elseif ($comType == UserType::TENPO): ?>
											<td class="align-middle" style="border: 1px solid #cccccc; text-align: center; background-color: rgb(167,167,167);">
												<label style="color:white;">仕入先</label>
											</td>
											<td class="align-middle" style="border: 1px solid #cccccc; text-align: center; background-color: rgb(167,167,167);">
												<label style="color:white;">営業所</label>
											</td>
										<?php elseif ($comType == UserType::SHIIRE): ?>
											<td class="align-middle" style="border: 1px solid #cccccc; text-align: center; background-color: rgb(167,167,167);">
												<label style="color:white;">企業 / メーカー</label>
											</td>
											<td class="align-middle" style="border: 1px solid #cccccc; text-align: center; background-color: rgb(167,167,167);">
												<label style="color:white;">店舗</label>
											</td>
										<?php elseif ($comType == UserType::MAKER): ?>
											<td class="align-middle" style="border: 1px solid #cccccc; text-align: center; background-color: rgb(167,167,167);">
												<label style="color:white;">仕入先</label>
											</td>
											<td class="align-middle" style="border: 1px solid #cccccc; text-align: center; background-color: rgb(167,167,167);">
												<label style="color:white;">営業所</label>
											</td>
										<?php endif; ?>
										</tr>
									</table>
								</div>
								<div id="listBody" class="w-100" style="height:calc(100% - 33px - 35px - 33px); overflow-y:scroll;">
									<table class="detail-table1 w-100" style="height:calc(34px *
									<?php if (count($toukousakiList) < $data['hidLayer3DispNum']):
										echo count($toukousakiList);
									else:
										echo h($data['hidLayer3DispNum']);
									endif; ?> + 1px);">
<?= $this->Form->create(null, [ 'id' => 'tempoform',
								'name' => 'tempoform',
								'type' => 'post',
								'target' => '_parent',
								'url' => '/portal/bbs-int/patternTeisei']); ?>
										<colgroup>
											<col style="width:43%; min-width:30px; max-width:300px;">
											<col style="width:57%; min-width:300px; max-width:400px;">
										</colgroup>
										<?php $kigyou_header_Shiire = true; ?>
										<?php $kigyou_header_kigyou = true; ?>
										<?php $kigyou_header_Maker = true; ?>
										<?php foreach($gyoutaiList as $key => $val): /* 業態/地区/仕入先ループ */ ?>
											<?php if ($comType == UserType::HONBU && $val['KUBUN'] == '2' && $kigyou_header_Shiire == true): ?>
										<tr>
											<td id="GYO_0" colspan="2" style="background-color: rgb(218,238,243);">
												<label for="GYO_0">仕入先</label>
											</td>
										</tr>
												<?php $kigyou_header_Shiire = false; ?>
											<?php endif; ?>
											<?php if ($comType == UserType::HONBU && $val['KUBUN'] == '3' && $kigyou_header_kigyou == true): ?>
										<tr>
											<td id="GYO_0" colspan="2" style="background-color: rgb(218,238,243);">
												<label for="GYO_0">FC企業</label>
											</td>
										</tr>
												<?php $kigyou_header_kigyou = false; ?>
											<?php endif; ?>
											<?php if ($comType == UserType::SHIIRE && $val['KUBUN'] == '3' && $kigyou_header_kigyou == true): ?>
										<tr>
											<td id="GYO_0" colspan="2" style="background-color: rgb(218,238,243);">
												<label for="GYO_0">企業</label>
											</td>
										</tr>
												<?php $kigyou_header_kigyou = false; ?>
											<?php endif; ?>
											<?php if ($comType == UserType::SHIIRE && $val['KUBUN'] == '6' && $kigyou_header_Maker == true): ?>
										<tr>
											<td id="GYO_0" colspan="2" style="background-color: rgb(218,238,243);">
												<label for="GYO_0">メーカー</label>
											</td>
										</tr>
												<?php $kigyou_header_Maker = false; ?>
											<?php endif; ?>
										<tr>
											<?php if ($comType == UserType::SHIIRE && $val['KUBUN'] == '6'): ?>
											<td id="CD_1_bType" style="border-right-style: none;">
											<?php else: ?>
											<td id="CD_1_bType" >
											<?php endif; ?>
											<?php
												$checked_flag = false;
												foreach($cdList as $l => $cd):
													if ($key == $cd['cd']):
														$checked_flag = true;
														break;
													endif;
												endforeach;
												echo $this->Form->checkbox('touroku_cd[]',
															['id' => 'touroku_cd'.h($key),
																'class'       => 'cd',
																'label'       => false,
																'hiddenField' => false,
																'disabled'    => 'disabled',
																'checked'     => $checked_flag,
																'data-cd'     => h($key),
																'data-nm'     => h($val['NM']),
																'value'       => h($key)]);
												echo $this->Form->label('touroku_cd'.$key, $val['NM']);
											?>
											</td>
											<?php if ($comType == UserType::SHIIRE && $val['KUBUN'] == '6'): ?>
											<td style="padding:0px;border-left-style: none;" id="GYO_Tenpo" class="GYO_Tenpo">
											<?php else: ?>
											<td style="padding:0px;" id="GYO_Tenpo" class="GYO_Tenpo">
											<?php endif; ?>
												<table class="w-100">
												<?php $topFlag = true; ?>
												<?php foreach($toukousakiList as $k => $row): /* 投稿先ループ */ ?>
													<?php if($key == $row['kbn'].'-'.$row['cd']): ?>
													<tr>
														<?php if($topFlag): ?>
														<td class="tenpo-row-top">
														<?php $topFlag = false; ?>
														<?php else: ?>
														<td class="tenpo-row">
														<?php endif; ?>
														<?php
															echo $this->Form->hidden('touroku_tempo[]',
																	['id' => 'touroku_tempo'.h($row['tcd']),
																		'data-ucd'    => h($row['cd']),
																		'data-unm'    => h($row['nm']),
																		'data-kbn'    => h($row['kbn']),
																		'data-tcd'    => h($row['tcd']),
																		'value'       => h($row['tnm'])]);
															echo $this->Form->label('touroku_tempo'.h($row['tcd']), h($row['tnm']));
														?>
														</td>
													</tr>
													<?php endif; ?>
												<?php endforeach; ?>
												</table>
											</td>
										</tr>
										<?php endforeach; ?>
<?= $this->Form->end(); ?>
									</table>
								</div>
								<div id="paginationAreaFooter" class="flexbox-space-between w-100" style="height:33px;min-width:450px;">
									<div class="flexbox-flex-start">
									<?php if($data['hidLayer3MovePage'] > 1): ?>
										<div id="meisai_first_footer" class="pagination-button text-button" data-movepage="1">
											|<span class="pagination-symbol-prev"></span>
										</div>
										<div id="meisai_prev_footer" class="pagination-button text-button" data-movepage="<?= h($data['hidLayer3MovePage'] - 1) ?>">
											<span class="pagination-symbol-prev"></span>
										</div>
									<?php endif; ?>
										<div class="pagination-page"><!-- ページ切り替え表示部分 -->
											<?php $options = range(1, $data['hidLayer3MaxPage']) ?>
											<?= $this->Form->select('hidLayer3MovePage2', array_combine($options, $options),
												['class' => 'numeric-4 pageChange', 'id' => 'meisai_page_footer', 'value' => $data['hidLayer3MovePage']]); ?>
											/<label for="meisai_page_footer"><?= h($data['hidLayer3MaxPage']) ?>ページ</label>
											<label id="meisai_totalCount_footer">（<?= $this->Number->format($data['hidLayer3DataCount']) ?>件）</label>
										</div>
									<?php if($data['hidLayer3MovePage'] < $data['hidLayer3MaxPage']): ?>
										<div id="meisai_next_footer" class="pagination-button text-button" data-movepage="<?= h($data['hidLayer3MovePage'] + 1) ?>">
											<span class="pagination-symbol-next"></span>
										</div>
										<div id="meisai_last_footer" class="pagination-button text-button" data-movepage="<?= h($data['hidLayer3MaxPage']) ?>">
											<span class="pagination-symbol-next"></span>|
										</div>
									<?php endif; ?>
									</div>
									<div class="flexbox-flex-end">
										<div class="pagination-limit"><!-- 切り替え機能付きの表示件数表示部分 -->
											表示件数
											<?= $this->Form->select('apintDispNum', PageLimit::getList(),[
													'class' => 'numeric-4 displayNumber', 'value' => $data['hidLayer3DispNum']
											]); ?> 件
										</div>
									</div>
								</div>
							</div>
							<div style="width:130px;">
								<table style="height:calc(100% - 85px);">
									<tr>
										<td class="align-top" style="padding-left:10px;">
											<?= $this->Form->button('投稿先選択', [ 'name' => 'toukousakiSentaku',
																				'type' => 'button',
																				'class' => 'btn btn-primary toukousakiSentaku']); ?>
										</td>
									</tr>
								</table>
								<table class="align-self-end" style="height:85px;">
									<tr>
										<td style="padding-left:15px;">
											<?= $this->Form->button('パターン削除', [ 'name' => 'patternSakujo',
																			'type' => 'button',
																			'class' => 'btn btn-primary patternSakujo']); ?>
										</td>
									</tr>
									<tr>
										<td class="align-bottom" style="padding-left:15px;">
										<?= $this->Form->button('パターン登録', [ 'name' => 'patternTeisei',
																			'type' => 'button',
																			'class' => 'btn btn-primary patternTeisei']); ?>
										</td>
									</tr>
								</table>
							</div>
						</div>
					</div><!-- .row end  -->
				</div>

