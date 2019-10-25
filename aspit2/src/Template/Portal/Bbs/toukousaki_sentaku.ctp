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
						<span class="Layer_Title">社外掲示板　投稿先選択</span>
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
							$search_area_height = 315;
						elseif ($comType == UserType::TENPO):
							$search_area_height = 210;
						elseif ($comType == UserType::SHIIRE):
							$search_area_height = 280;
						elseif ($comType == UserType::MAKER):
							$search_area_height = 175;
						endif; ?>
						<div id="condition" style="height:<?php echo $search_area_height ?>px;">
							<table id="condition_table" class="detail-table1 float-left" style="min-width:320px;max-width:500px;width:calc(100% - 84px); ">
								<tr>
									<td class="align-middle" style="background-color: rgb(167,167,167);width: 30%;">
										<label style="color:white;white-space: nowrap">表示件数</label>
									</td>
									<td class="align-middle" style="width: 300px;">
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
							<?php if ($comType == UserType::HONBU): ?>
								<tr>
									<td class="align-middle" style="background-color: rgb(167,167,167);">
										<label style="color:white;white-space: nowrap">設定方法</label>
									</td>
									<td class="align-middle form-inline" >
										<?= $this->Form->control('apbolShiire',['type' => 'checkbox',
																				'id' => 'shiireCheck',
																				'label' => '仕入先',
																				'checked' => $data['apbolShiire']]) ?>
										<?= $this->Form->control('apbolFCKigyou',['type' => 'checkbox',
																				'id' => 'fcKigyouCheck',
																				'label' => 'FC企業',
																				'checked' => $data['apbolFCKigyou']]) ?>
									</td>
								</tr>
							<?php elseif ($comType == UserType::SHIIRE): ?>
								<tr>
									<td class="align-middle" style="background-color: rgb(167,167,167);">
										<label style="color:white;white-space: nowrap">設定方法</label>
									</td>
									<td class="align-middle form-inline" >
										<?= $this->Form->control('apbolKigyou',['type' => 'checkbox',
																			'id' => 'kigyouCheck',
																			'label' => '企業',
																			'checked' => $data['apbolKigyou']]) ?>
										<?= $this->Form->control('apbolMaker',['type' => 'checkbox',
																			'id' => 'makerCheck',
																			'label' => 'メーカー',
																			'checked' => $data['apbolMaker']]) ?>
									</td>
								</tr>
							<?php endif; ?>
							<?php if ($comType == UserType::HONBU || $comType == UserType::TENPO || $comType == UserType::MAKER): ?>
								<tr>
									<td class="align-middle" style="background-color: rgb(167,167,167);">
										<label id="shiireCode" style="color: white;white-space: nowrap;">仕入先コード</label>
									</td>
									<td class="align-middle" >
										<?= $this->Form->text('apintShiireCodeFrom', [ 'id' => 'shiireCodeFrom',
																					'class' => 'numeric-8',
																					'style' => 'width:120px;',
																					'value' => $data['apintShiireCodeFrom'],
																					'label' => false,
																					'maxlength' => 8]); ?>
										<label style="margin-left:5px;margin-right:5px;">～</label>
										<?= $this->Form->text('apintShiireCodeTo', [ 'id' => 'shiireCodeTo',
																					'class' => 'numeric-8',
																					'style' => 'width:120px;',
																					'value' => $data['apintShiireCodeTo'],
																					'label' => false,
																					'maxlength' => 8]); ?>
									</td>
								</tr>
								<tr>
									<td class="align-middle" style="background-color: rgb(167,167,167);">
										<label id="shiireNm" style="color:white;white-space: nowrap;">仕入先名称</label>
									</td>
									<td class="align-middle">
										<?= $this->Form->text('apstrShiireMeisho', [ 'id' => 'shiireName',
																					'style' => 'width:100%;',
																					'value' => $data['apstrShiireMeisho'],
																					'label' => false,
																					'maxlength' => 20]); ?>
									</td>
								</tr>
								<tr>
									<td class="align-middle" style="background-color: rgb(167,167,167);">
										<label id="eigyoushoCode" style="color: white;white-space: nowrap;">営業所コード</label>
									</td>
									<td class="align-middle" >
										<?= $this->Form->text('apintEigyoushoCodeFrom', [ 'id' => 'eigyoushoCodeFrom',
																					'class' => 'numeric-4',
																					'style' => 'width:120px;',
																					'value' => $data['apintEigyoushoCodeFrom'],
																					'label' => false,
																					'maxlength' => 4]); ?>
										<label style="margin-left:5px;margin-right:5px;">～</label>
										<?= $this->Form->text('apintEigyoushoCodeTo', [ 'id' => 'eigyoushoCodeTo',
																					'class' => 'numeric-4',
																					'style' => 'width:120px;',
																					'value' => $data['apintEigyoushoCodeTo'],
																					'label' => false,
																					'maxlength' => 4]); ?>
									</td>
								</tr>
								<tr>
									<td class="align-middle" style="background-color: rgb(167,167,167);">
										<label id="eigyoushoNm" style="color:white;white-space: nowrap;">営業所名称</label>
									</td>
									<td class="align-middle">
										<?= $this->Form->text('apstrEigyoushoMeisho', [ 'id' => 'eigyoushoName',
																					'style' => 'width:100%;',
																					'value' => $data['apstrEigyoushoMeisho'],
																					'label' => false,
																					'maxlength' => 20]); ?>
									</td>
								</tr>
							<?php endif; ?>
							<?php if ($comType == UserType::HONBU || $comType == UserType::TENPO): ?>
								<tr>
									<td class="align-middle" style="background-color: rgb(167,167,167);">
										<label style="color:white;white-space: nowrap">絞り込み</label>
									</td>
									<td class="align-middle form-inline" >
										<?= $this->Form->control('apbolTorihiki',['type' => 'checkbox',
																				'id' => 'torihikiCheck',
																				'label' => '自社と取引のある営業所のみ',
																				'checked' => $data['apbolTorihiki']] ) ?>
									</td>
								</tr>
							<?php endif; ?>
							<?php if ($comType == UserType::HONBU || $comType == UserType::SHIIRE): ?>
								<tr>
									<td class="align-middle" style="background-color: rgb(167,167,167);">
										<label id="kigyouCode" style="color: white;white-space: nowrap;">企業コード</label>
									</td>
									<td class="align-middle" >
										<?= $this->Form->text('apintKigyouCodeFrom', [ 'id' => 'kigyouCodeFrom',
																				'class' => 'numeric-8',
																				'style' => 'width:120px;',
																				'value' => $data['apintKigyouCodeFrom'],
																				'label' => false,
																				'maxlength' => 8]); ?>
										<label style="margin-left:5px;margin-right:5px;">～</label>
										<?= $this->Form->text('apintKigyouCodeTo', [ 'id' => 'kigyouCodeTo',
																				'class' => 'numeric-8',
																				'style' => 'width:120px;',
																				'value' => $data['apintKigyouCodeTo'],
																				'label' => false,
																				'maxlength' => 8]); ?>
									</td>
								</tr>
								<tr>
									<td class="align-middle" style="background-color: rgb(167,167,167);">
										<label id="kigyouNm" style="color:white;white-space: nowrap;">企業名称</label>
									</td>
									<td class="align-middle">
										<?= $this->Form->text('apstrKigyouMeisho', [ 'id' => 'kigyouName',
																				'style' => 'width:100%;',
																				'value' => $data['apstrKigyouMeisho'],
																				'label' => false,
																				'maxlength' => 20]); ?>
									</td>
								</tr>
							<?php endif; ?>
							<?php if ($comType == UserType::SHIIRE): ?>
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
										<label id="makerCode" style="color:white;white-space: nowrap;">メーカーコード</label>
									</td>
									<td class="align-middle" >
										<?= $this->Form->text('apintMakerCodeFrom', [ 'id' => 'makerCodeFrom',
																					'class' => 'numeric-8',
																					'style' => 'width:120px;',
																					'value' => $data['apintMakerCodeFrom'],
																					'label' => false,
																					'maxlength' => 8]); ?>
										<label style="margin-left:5px;margin-right:5px;">～</label>
										<?= $this->Form->text('apintMakerCodeTo', [ 'id' => 'makerCodeTo',
																					'class' => 'numeric-8',
																					'style' => 'width:120px;',
																					'value' => $data['apintMakerCodeTo'],
																					'label' => false,
																					'maxlength' => 8]); ?>
									</td>
								</tr>
								<tr>
									<td class="align-middle" style="background-color: rgb(167,167,167);">
										<label id="makerNm" style="color:white;white-space: nowrap;">メーカー名称</label>
									</td>
									<td class="align-middle">
										<?= $this->Form->text('apstrMakerMeisho', [ 'id' => 'makerName',
																					'style' => 'width:100%;',
																					'value' => $data['apstrMakerMeisho'],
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
																		'data-url' => $this->Url->build(['controller' => 'bbs', 'action' => 'toukousakiSentaku'])]); ?>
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
										<?php if ($comType == UserType::HONBU): ?>
											<td class="align-middle" style="border: 1px solid #cccccc; text-align: center; background-color: rgb(167,167,167);">
												<label style="color:white;">仕入先 / FC企業</label>
											</td>
											<td class="align-middle" style="border: 1px solid #cccccc; text-align: center; background-color: rgb(167,167,167);">
												<label style="color:white;">営業所 / 店舗</label>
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

								<div id="listBody" class="w-100" style="height:calc(100% - 33px - 35px - 33px - 33px); overflow-y:scroll;">
									<table class="detail-table1 w-100" style="height:calc(34px *
									<?php if (count($toukousakiList) < $data['hidLayerDispNum']):
										 echo count($toukousakiList);
									else:
										echo h($data['hidLayerDispNum']);
									endif; ?> + 1px);">
<?= $this->Form->create(null, [ 'id' => 'tempoform',
								'name' => 'tempoform',
								'type' => 'post',
								'target' => '_parent',
								'url' => '/portal/bbs/toukousakiSentaku']); ?>
										<colgroup>
											<col style="width:43%; min-width:30px; max-width:300px;">
											<col style="width:57%; min-width:300px; max-width:400px;">
										</colgroup>
										<?php $kigyou_header_Shiire = true; ?>
										<?php $kigyou_header_kigyou = true; ?>
										<?php $kigyou_header_Maker = true; ?>
										<?php foreach($gyoutaiList as $key => $val): /* ループ */ ?>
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
											<?php if ($comType == UserType::SHIIRE && $val['KUBUN'] == '6'): ?>
											<td style="padding:0px;border-left-style: none;" id="GYO_Tenpo" class="GYO_Tenpo">
											<?php else: ?>
											<td style="padding:0px;" id="GYO_Tenpo" class="GYO_Tenpo">
											<?php endif; ?>
												<table class="w-100">
												<?php $topFlag = true; ?>
												<?php foreach($toukousakiList as $k => $row): /* 投稿先ループ */ ?>
													<?php if($key == $row['企業区分'].'-'.$row['CD']): ?>
													<tr>
														<?php if($topFlag): ?>
														<td class="tenpo-row-top">
														<?php $topFlag = false; ?>
														<?php else: ?>
														<td class="tenpo-row">
														<?php endif; ?>
														<?php
															$display_flag = '';
															if ($comType == UserType::SHIIRE && $val['KUBUN'] == '6'):
																$display_flag = 'display:none;';
															endif;
															echo $this->Form->checkbox('tempo[]',
																		['id' => 'tempo'.h($key.'-'.$row['店舗CD']),
																			'class'		  => 'tempo'.h($key),
																			'label'		  => false,
																			'hiddenField' => false,
																			'checked'	  => false,
																			'style'		  => $display_flag,
																			'data-ucd'	  => h($row['CD']),
																			'data-unm'	  => h($row['名称']),
																			'data-kbn'	  => h($row['企業区分']),
																			'data-tcd'	  => h($row['店舗CD']),
																			'value'		  => h($row['店舗名称'])]);
															echo $this->Form->label('tempo'.h($key.'-'.$row['店舗CD']), h($row['店舗名称']));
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
																			'data-url' => $this->Url->build(['controller' => 'bbs', 'action' => 'toukousakiSentaku'])]); ?>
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

