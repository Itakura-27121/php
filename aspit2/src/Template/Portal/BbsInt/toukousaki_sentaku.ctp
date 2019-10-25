<?php
use App\Common\Enum\PageLimit;
use App\Common\Enum\UserType;
use Cake\Utility\Hash;
?>

	<!-- ページングに関するもの -->
	<?php
		echo $this->Form->hidden('hidLayerDispNum', ['value' => $data['hidLayerDispNum']]);
		echo $this->Form->hidden('hidLayerDataCount', ['value' => $data['hidLayerDataCount']]);
		echo $this->Form->hidden('hidLayerMovePage', ['value' => $data['hidLayerMovePage']]);
		echo $this->Form->hidden('hidLayerMaxPage', ['value' => $data['hidLayerMaxPage']]);
	?>
	<?php
		echo $this->Form->hidden('hidTemp', ['value' => $data['hidToukouList']]);
	?>

				<div class="modal-header">
					<div class="float-left">
						<span class="Layer_Title">社内掲示板　投稿先選択</span>
					</div>
					<div class="float-right">
						<button type="button" class="btn btn-default align-middle sentakuClose">
							<span>閉じる</span>
						</button>
					</div>
				</div>

				<div class="modal-body">
					<div class="row">
						<div class="col-md-12 sujest">
							<span>■投稿先を選択してください。</span>
						</div>
					</div>
					<div class="row">
						<?php if ($comType == UserType::HONBU): // 検索条件部の高さ
							$search_area_height = 210;
						elseif ($comType == UserType::TENPO):
							$search_area_height = 210;
						elseif ($comType == UserType::SHIIRE):
							$search_area_height = 105;
						endif; ?>
						<div id="condition" style="height:<?php echo $search_area_height ?>px;">
							<table id="condition_table" class="detail-table1 float-left" style="min-width:320px;max-width:500px;width:calc(100% - 84px); ">
								<tr>
									<td class="align-middle" style="background-color: rgb(167,167,167);width: 30%;">
										<label style="color:white;white-space: nowrap">表示件数</label>
									</td>
									<td class="align-middle" style="width: 300px;" >
										<?php
											$optionArr = array();
											$hyoujiKensuList = PageLimit::getList();
											foreach($hyoujiKensuList as $key => $val){
												$optionArr[$key] = $val;
											}
											echo $this->Form->select('apintDispNum',
													$optionArr,
													['class'=>'numeric-4',
														'label' => false,
														'value' => $data['hidLayerDispNum'],
														'id' => 'pageLimit']). '件';
										?>
									</td>
								</tr>
							<?php if ($comType == UserType::HONBU || $comType == UserType::TENPO): ?>
								<tr>
									<td class="align-middle" style="background-color: rgb(167,167,167);">
										<label style="color:white;white-space: nowrap">設定方法</label>
									</td>
									<td class="align-middle" >
										<?= $this->Form->radio('apintSelectMode', [ '0' => '業態', '1' => '地区']
																				, [ 'class' => 'form-check-input',
																					'value' => $data['hidSelectMode'],
																					'hiddenField' => false]); ?>
									</td>
								</tr>
								<tr>
									<td class="align-middle" style="background-color: rgb(167,167,167);">
									<?php if ($data['hidSelectMode'] == 0): ?>
										<label id="upper_code" style="color: white;white-space: nowrap;">業態コード</label>
									<?php else: ?>
										<label id="upper_code" style="color: white;white-space: nowrap;">地区コード</label>
									<?php endif; ?>
									</td>
									<td class="align-middle" >
										<?= $this->Form->text('apintCodeFrom', [ 'id' => 'codeFrom',
																				'class' => 'numeric-4',
																				'style' => 'width:120px;',
																				'value' => $data['apintCodeFrom'],
																				'label' => false,
																				'maxlength' => 4]); ?>
										<label style="margin-left:5px;margin-right:5px;">～</label>
										<?= $this->Form->text('apintCodeTo', [ 'id' => 'codeTo',
																				'class' => 'numeric-4',
																				'style' => 'width:120px;',
																				'value' => $data['apintCodeTo'],
																				'label' => false,
																				'maxlength' => 4]); ?>
									</td>
								</tr>
								<tr>
									<td class="align-middle" style="background-color: rgb(167,167,167);">
									<?php if ($data['hidSelectMode'] == 0):?>
										<label id="upper_name" style="color:white;white-space: nowrap;">業態名称</label>
									<?php else: ?>
										<label id="upper_name" style="color:white;white-space: nowrap;">地区名称</label>
									<?php endif; ?>
									</td>
									<td class="align-middle">
										<?= $this->Form->text('apstrMeisho', [ 'id' => 'name',
																				'style' => 'width:100%;',
																				'value' => $data['apstrMeisho'],
																				'label' => false,
																				'maxlength' => 20]); ?>
									</td>
								</tr>
								<tr>
									<td class="align-middle" style="background-color: rgb(167,167,167);">
										<label id="tenpoCode" style="color:white;white-space: nowrap;">店舗コード</label>
									</td>
									<td class="align-middle" >
										<?= $this->Form->text('apintTenpoCodeFrom', [ 'id' => 'tenpoCodeFrom',
																					'class' => 'numeric-4',
																					'style' => 'width:120px;',
																					'value' => $data['apintTenpoCodeFrom'],
																					'label' => false,
																					'maxlength' => 4]); ?>
										<label style="margin-left:5px;margin-right:5px;">～</label>
										<?= $this->Form->text('apintTenpoCodeTo', [ 'id' => 'tenpoCodeTo',
																					'class' => 'numeric-4',
																					'style' => 'width:120px;',
																					'value' => $data['apintTenpoCodeTo'],
																					'label' => false,
																					'maxlength' => 4]); ?>
									</td>
								</tr>
								<tr>
									<td class="align-middle" style="background-color: rgb(167,167,167);">
										<label id="tenpoNm" style="color:white;white-space: nowrap;">店舗名称</label>
									</td>
									<td class="align-middle">
										<?= $this->Form->text('apstrTenpoMeisho', [ 'id' => 'tenpoName',
																					'style' => 'width:100%;',
																					'value' => $data['apstrTenpoMeisho'],
																					'label' => false,
																				'maxlength' => 20]); ?>
									</td>
								</tr>
							<?php endif; ?>
							<?php if ($comType == UserType::SHIIRE): ?>
								<tr>
									<td class="align-middle" style="background-color: rgb(167,167,167);">
										<label id="sectionCode" style="color: white;white-space: nowrap;">営業所コード</label>
									</td>
									<td class="align-middle" >
										<?= $this->Form->text('apintTenpoCodeFrom', [ 'id' => 'tenpoCodeFrom',
																					'class' => 'numeric-4',
																					'style' => 'width:120px;',
																					'value' => $data['apintTenpoCodeFrom'],
																					'label' => false,
																					'maxlength' => 4]); ?>
										<label style="margin-left:5px;margin-right:5px;">～</label>
										<?= $this->Form->text('apintTenpoCodeTo', [ 'id' => 'tenpoCodeTo',
																					'class' => 'numeric-4',
																					'style' => 'width:120px;',
																					'value' => $data['apintTenpoCodeTo'],
																					'label' => false,
																					'maxlength' => 4]); ?>
									</td>
								</tr>
								<tr>
									<td class="align-middle" style="background-color: rgb(167,167,167);">
										<label id="sectionName" style="color:white;white-space: nowrap;">営業所名称</label>
									</td>
									<td class="align-middle">
										<?= $this->Form->text('apstrTenpoMeisho', [ 'id' => 'tenpoName',
																					'style' => 'width:100%;',
																					'value' => $data['apstrTenpoMeisho'],
																					'label' => false,
																				'maxlength' => 20]); ?>
									</td>
								</tr>
							<?php endif; ?>
							</table>
							<table style="height:<?php echo $search_area_height ?>px; width:84px;">
								<tr>
									<td class="align-bottom" style="padding-left:20px;">
										<?= $this->Form->button('検索', ['name' => 'kensaku',
																		'type' => 'button',
																		'class' => 'btn btn-primary margin-5px kensaku',
																		'style' => 'margin-top:auto; margin-bottom:0px;',
																		'data-url' => $this->Url->build(['controller' => 'bbsInt', 'action' => 'toukousakiSentaku'])]); ?>
									</td>
								</tr>
							</table>
						</div>
					</div>
					<?php
						// 再表示用検索パラメータをhiddenでセット
						foreach ($kensakuData as $key => $value) {
							echo $this->Form->hidden($key, ['val' => $value]);
						}
					?>
					<div class="row" style="margin-bottom:0; margin-right:0; width:calc(100% - 15px); height:calc(100% - 19px - 15px - <?php echo $search_area_height ?>px - 15px);">
						<div id="bType" class="h-100 w-100" style="display:flex; justify-content: space-between; flex-wrap: wrap;">
							<div id="bTypeList" style="width:calc(100% - 140px);min-width:450px; height:100%;">
								<div id="paginationAreaHeader" class="flexbox-space-between w-100" style="height:33px;min-width:450px;">
									<div class="flexbox-flex-start">
									<?php if($data['hidLayerMovePage'] > 1): ?>
										<div id="meisai_first_header" class="pagination-button text-button" data-movepage="1">
											|<span class="pagination-symbol-prev"></span>
										</div>
										<div id="meisai_prev_header" class="pagination-button text-button" data-movepage="<?= h($data['hidLayerMovePage'] - 1) ?>">
											<span class="pagination-symbol-prev"></span>
										</div>
									<?php endif; ?>
										<div class="pagination-page"><!-- ページ切り替え表示部分 -->
											<?php $options = range(1, $data['hidLayerMaxPage']) ?>
											<?= $this->Form->select('apintLayerMovePage', array_combine($options, $options),
												['class' => 'numeric-4 pageChange', 'id' => 'meisai_page_header', 'value' => $data['hidLayerMovePage']]); ?>
											/<label for="meisai_page_header"><?= h($data['hidLayerMaxPage']) ?>ページ</label>
											<label id="meisai_totalCount_header">（<?= $this->Number->format($data['hidLayerDataCount']) ?>件）</label>
										</div>
									<?php if($data['hidLayerMovePage'] < $data['hidLayerMaxPage']): ?>
										<div id="meisai_next_header" class="pagination-button text-button" data-movepage="<?= h($data['hidLayerMovePage'] + 1) ?>">
											<span class="pagination-symbol-next"></span>
										</div>
										<div id="meisai_last_header" class="pagination-button text-button" data-movepage="<?= h($data['hidLayerMaxPage']) ?>">
											<span class="pagination-symbol-next"></span>|
										</div>
									<?php endif; ?>
									</div>
									<div class="flexbox-flex-end">
										<div class="pagination-limit"><!-- 切り替え機能付きの表示件数表示部分 -->
											表示件数
											<?= $this->Form->select('apintDispNum', PageLimit::getList(),[
													'class' => 'numeric-4 displayNumber', 'value' => $data['hidLayerDispNum']
											]); ?> 件
										</div>
									</div>
								</div>
								<div class="flexbox-space-between w-100" style="height:33px;min-width:450px;">
									<div class="flexbox-flex-start">
										<div id="all_select" class="default-button auto-width text-button inline-div">ページ内全選択</div>
										<div id="all_release" class="default-button auto-width text-button inline-div">ページ内全選択解除</div>
									</div>
								</div>
								<div id="listHeader" class="w-100" style="height:35px;">
									<table class="detail-table1" style="height:35px; width:calc(100% - 17px);">
										<colgroup>
											<col style="width:43%; min-width:30px; max-width:300px;">
											<col style="width:57%; min-width:300px; max-width:400px;">
										</colgroup>
										<tr>
											<td class="align-middle" style="border: 1px solid #cccccc; text-align: center; background-color: rgb(167,167,167);">
											<?php if ($comType == UserType::SHIIRE): ?>
												<label style="color:white;">仕入先</label>
											<?php else: ?>
												<?php if ($data['hidSelectMode'] == 0):?>
												<label style="color:white;">業態</label>
												<?php else: ?>
												<label style="color:white;">地区</label>
												<?php endif; ?>
											<?php endif; ?>
											</td>
											<td class="align-middle" style="border: 1px solid #cccccc; text-align: center; background-color: rgb(167,167,167);">
											<?php if ($comType == UserType::SHIIRE): ?>
												<label style="color:white;">営業所</label>
											<?php else: ?>
												<label style="color:white;">店舗</label>
											<?php endif; ?>
											</td>
										</tr>
									</table>
								</div>

								<div id="listBody" class="w-100" style="height:calc(100% - 33px - 35px - 33px - 33px); overflow-y:scroll;">
									<table class="detail-table1 w-100" style="height:calc(34px *
									<?php if (count($toukousakiList) < $data['hidLayerDispNum']):
										 echo count($toukousakiList);
									else:
										echo $data['hidLayerDispNum'];
									endif; ?> + 1px);">
<?= $this->Form->create(null, [ 'id' => 'tempoform',
								'name' => 'tempoform',
								'type' => 'post',
								'target' => '_parent',
								'url' => '/portal/bbs-int/toukousakiSentaku']); ?>
										<colgroup>
											<col style="width:43%; min-width:30px; max-width:300px;">
											<col style="width:57%; min-width:300px; max-width:400px;">
										</colgroup>
										<?php foreach($gyoutaiList as $key => $val): /* 業態/地区/仕入先ループ */ ?>
										<tr>
											<td id="CD_1_bType">
											<?php
												echo $this->Form->checkbox('cd[]',
															['id' => 'cd'.h($key),
																'class'       => 'cd',
																'label'       => false,
																'hiddenField' => false,
																'checked'	  => false,
																'data-cd'     => h($key),
																'data-nm'     => h($val['NM']),
																'value'       => h($key)]);
												echo $this->Form->label('cd'.$key, $val['NM']);
											?>
											</td>
											<td style="padding:0px;" id="GYO_Tenpo" class="GYO_Tenpo">
												<table class="w-100">
												<?php $topFlag = true; ?>
												<?php foreach($toukousakiList as $k => $row): /* 投稿先ループ */ ?>
													<?php if($key == $row['CD']): ?>
													<tr>
														<?php if($topFlag): ?>
														<td class="tenpo-row-top">
														<?php $topFlag = false; ?>
														<?php else: ?>
														<td class="tenpo-row">
														<?php endif; ?>
														<?php
															$display_flag = '';
															if ($row['店舗CD'] == '99999'):
																$display_flag = 'display:none;';
															endif;
															echo $this->Form->checkbox('tempo[]',
																		['id' => 'tempo'.h($row['CD'].'-'.$row['店舗CD']),
																			'class'		  => 'tempo'.h($key),
																			'label'		  => false,
																			'hiddenField' => false,
																			'checked'	  => false,
																			'style'		  => $display_flag,
																			'data-ucd'	  => h($row['CD']),
																			'data-unm'	  => h($row['名称']),
																			'data-kcd'	  => h($row['企業CD']),
																			'data-tcd'	  => h($row['店舗CD']),
																			'value'		  => h($row['店舗名称'])]);
															echo $this->Form->label('tempo'.h($row['CD'].'-'.$row['店舗CD']), h($row['店舗名称']));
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
									<?php if($data['hidLayerMovePage'] > 1): ?>
										<div id="meisai_first_footer" class="pagination-button text-button" data-movepage="1">
											|<span class="pagination-symbol-prev"></span>
										</div>
										<div id="meisai_prev_footer" class="pagination-button text-button" data-movepage="<?= h($data['hidLayerMovePage'] - 1) ?>">
											<span class="pagination-symbol-prev"></span>
										</div>
									<?php endif; ?>
										<div class="pagination-page"><!-- ページ切り替え表示部分 -->
											<?php $options = range(1, $data['hidLayerMaxPage']) ?>
											<?= $this->Form->select('hidLayerMovePage2', array_combine($options, $options),
												['class' => 'numeric-4 pageChange', 'id' => 'meisai_page_footer', 'value' => $data['hidLayerMovePage']]); ?>
											/<label for="meisai_page_footer"><?= h($data['hidLayerMaxPage']) ?>ページ</label>
											<label id="meisai_totalCount_footer">（<?= $this->Number->format($data['hidLayerDataCount']) ?>件）</label>
										</div>
									<?php if($data['hidLayerMovePage'] < $data['hidLayerMaxPage']): ?>
										<div id="meisai_next_footer" class="pagination-button text-button" data-movepage="<?= h($data['hidLayerMovePage'] + 1) ?>">
											<span class="pagination-symbol-next"></span>
										</div>
										<div id="meisai_last_footer" class="pagination-button text-button" data-movepage="<?= h($data['hidLayerMaxPage']) ?>">
											<span class="pagination-symbol-next"></span>|
										</div>
									<?php endif; ?>
									</div>
									<div class="flexbox-flex-end">
										<div class="pagination-limit"><!-- 切り替え機能付きの表示件数表示部分 -->
											表示件数
											<?= $this->Form->select('apintDispNum', PageLimit::getList(),[
													'class' => 'numeric-4 displayNumber', 'value' => $data['hidLayerDispNum']
											]); ?> 件
										</div>
									</div>
								</div>
							</div>
							<div class="align-self-end" style="width:140px; height:70px; padding-left:10px;">
								<table style="width:130px;">
									<tr>
										<td style="padding-left:15px;">
											<?= $this->Form->button('設定', [ 'name' => 'settei',
																			'type' => 'button',
																			'class' => 'btn btn-primary auto-width inline-div settei',
																			'style' => 'padding-left:25px; padding-right:25px;',
																			'data-url' => $this->Url->build(['controller' => 'bbsInt', 'action' => 'toukousakiSentaku'])]); ?>
										</td>
									</tr>
									<?php if($data['hidMotoGamen'] == '0'): ?>
									<tr>
										<td>
											<?= $this->Form->control('chkRegist',['type' => 'checkbox',
																				'id' => 'regist',
																				'label' => array(
																					'text' => 'パターン登録する',
																					'style' => 'margin-left: 0;'),
																				'checked' => $data['chkRegist']]) ?>
										</td>
									</tr>
									<?php endif; ?>
								</table>
							</div>
						</div>
					</div><!-- .row end  -->
				</div>

