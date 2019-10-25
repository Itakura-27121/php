<?php use App\Common\Enum\PageLimit; use Cake\Utility\Hash;
use App\Common\Enum\UserType;
use App\Common\Item\AspitSession;

$aspitSession = new AspitSession($this->request->session());


$this->start('aside'); ?>

<?php echo $this->element('Portal/Bbs/side_menu');
// サイドバー表示部分

$this->end();
?>

<?= $this->Html->script('Portal/common/detail_header') ?>

	<div id="mainAreaContainer with-container-fluid">
		<div id="buttonContainer"  class="clearfix">
			<div id="commandContainer" class="flexbox-space-between fixed">
				<ul id="commandAreaLeft" class="flexbox-flex-start">
					<!--コマンドリスト（左側）-->
					<?php if($aspitSession->logonUserType() != UserType::ASPIT): ?>
					<?=
						$this->AspitPortalForm->postTag(
								'新規投稿'
								,['action' => 'touroku']
								,['id' => 'commandKaikakeShogo', 'class' => 'text-button command-button', 'data' => $hikitugiData]
								,'li'
								)
						?>
					<?php endif; ?>
				</ul>
				<ul id="commandAreaRight" class="flexbox-flex-end">
					<!--コマンドリスト（右側）-->
				</ul>
			</div>
		</div>
		<div id="requestContainer">
			<div id="titleArea">
				<!--タイトルコンテンツ-->
				<div class="flexbox-space-between">
					<div>
						<div class="title-main">社外掲示板　詳細検索</div>
						<div class="title-sub"></div>
					</div>
					<div class="flexbox-flex-end">
						<div>
							<div id="actionToggleCriteria" class="toggle-criteria-button text-button">
								<span id="actionToggleCriteriaText">検索条件を開く</span>
								<span id="actionToggleCriteriaSymbol" class="toggle-symbol">▼</span>
							</div>
						</div>
					</div>
				</div>
			</div>
			<?= $this->Form->create(false, ['accept-charset' => "utf-8", 'id' => "searchForm"]) ?>
				<div id="criteriaArea" style="display: none;">
					<!--抽出条件コンテンツ-->
					<input name="shoriId" id="shoriId" value="" type="hidden">
					<input id="idSearchAgainFlag" name="searchAgainFlag" value="false" type="hidden">
					<div id="resetInputButtonArea">
						<div id="actionResetCriteria" class="reset-criteria-button text-button">
							<?= $this->AspitFood->resetIcon(); ?>入力リセット
						</div>
					</div>
					<table id="criteriaTable" class="criteria-table">
						<tbody>
							<tr>
								<!-- 表示件数 -->
								<td class="criteria-cell-label">
									<label for="pageLimit">表示件数</label>
								</td>
								<td>
									<?= $this->AspitFood->numberselect('apintDispNum', PageLimit::getValueList()); ?>
                    				件
								</td>
							</tr>
							<?php if($aspitSession->logonUserType() != UserType::ASPIT): ?>
							<tr>
								<!-- 対象項目 -->
								<td class="criteria-cell-label">
									<label for="targetName">投稿対象</label>
								</td>
								<td>
									<?= $this->Form->control('apblnChkJitoukou',['type' => 'checkbox', 'label' => '自投稿' ,'class' => 'tokoTaisyo'] ) ?>
									<?php if(in_array($aspitSession->logonUserType(),[UserType::ASPIT, UserType::TENPO, UserType::HONBU])): ?>
										<?= $this->Form->control('apblnChkShiiresaki',['type' => 'checkbox', 'label' => '仕入先様' ,'class' => 'tokoTaisyo'] ) ?>
										<?= $this->Form->control('apblnChkFc',['type' => 'checkbox', 'label' => 'FC企業様' ,'class' => 'tokoTaisyo'] ) ?>
									<?php endif; ?>
									<?php if(in_array($aspitSession->logonUserType(),[UserType::ASPIT, UserType::SHIIRE])): ?>
										<?= $this->Form->control('apblnChkGaishoku',['type' => 'checkbox', 'label' => '外食企業様' ,'class' => 'tokoTaisyo'] ) ?>
										<?= $this->Form->control('apblnChkMaker',['type' => 'checkbox', 'label' => 'メーカー様' ,'class' => 'tokoTaisyo'] ) ?>
									<?php endif; ?>
									<?php if(in_array($aspitSession->logonUserType(),[UserType::ASPIT, UserType::MAKER])): ?>
										<?= $this->Form->control('apblnChkTorihikisaki',['type' => 'checkbox', 'label' => '取引先様' ,'class' => 'tokoTaisyo'] ) ?>
									<?php endif; ?>
								</td>
							</tr>
							<?php endif; ?>
							<tr>
								<!-- 検索ワード -->
								<td class="criteria-cell-label">
									<label for="searchKeyword">検索ワード</label>
								</td>
								<td>
									<?= $this->Form->control('apstrKeyword', ['label' => false, 'class' => "searchKeyword", 'id' => "searchKeyword", 'maxlength' => 40]) ?><br>

									<?= $this->Form->radio('apintKeywordRdoAnd', ['AND','OR']) ?>
									<?= $this->Form->control('apblnKeywordChkTitle',['type' => 'checkbox', 'label' => 'タイトル'] ) ?>
									<?= $this->Form->control('apblnKeywordChkNaiyou',['type' => 'checkbox', 'label' => '内容'] ) ?>
									<?= $this->Form->control('apblnKeywordChkToukou',['type' => 'checkbox', 'label' => '投稿者'] ) ?>
								</td>
							</tr>
							<tr>
								<!-- 掲載日 -->
								<td class="criteria-cell-label">
									<label for="shimeY">掲載日</label>
								</td>
								<td>
									 <?= $this->AspitFood->nengappi('apintFrom', $minYear, $maxYear, '', ['prependBlank' => true]); ?>
				                    ～
				                    <?= $this->AspitFood->nengappi('apintTo', $minYear, $maxYear, '', ['prependBlank' => true]); ?>
								</td>
							</tr>
							<tr>
								<!-- 検索対象 -->
								<td class="criteria-cell-label">
									<label for="optionName">検索対象</label>
								</td>
								<td>
									<?= $this->Form->control('apblnSearchChkImportant',['type' => 'checkbox', 'label' => '重要'] ) ?>
									<?= $this->Html->image('Portal/icon/parts_7-1.png', ['class' => 'icon-img', 'title' => '重要' ]) ?>
									<?= $this->Form->control('apblnSearchChkFile',['type' => 'checkbox', 'label' => '添付資料有'] ) ?>
									<?= $this->Html->image('Portal/icon/parts_7-2.png', ['class' => 'icon-img', 'title' => '添付資料有' ]) ?>
									<br>
									<?= $this->Form->control('apblnSearchChkUnread',['type' => 'checkbox', 'label' => '未読'] ) ?>
									<?= $this->Html->image('Portal/icon/parts_7-1.png', ['class' => 'icon-img', 'title' => 'spacer', 'style' => 'visibility: hidden;']) ?>
									<?= $this->Form->control('apblnSearchChkUnanswer',['type' => 'checkbox', 'label' => '未回答'] ) ?>
									<?= $this->Html->image('Portal/icon/parts_7-3.png', ['class' => 'icon-img', 'title' => '未回答' ]) ?>
									<?= $this->Html->image('Portal/icon/parts_7-2.png', ['class' => 'icon-img', 'title' => 'spacer', 'style' => 'visibility: hidden;']) ?>
									<?= $this->Form->control('apblnSearchChkWait',['type' => 'checkbox', 'label' => '回答待ち'] ) ?>
									<?= $this->Html->image('Portal/icon/parts_7-4.png', ['class' => 'icon-img', 'title' => '回答待ち' ]) ?>
								</td>
							</tr>
						</tbody>
					</table>
				</div>
				<div id="requestAdditionContainer" style="display: none;">
					<!--要求部その他-->
					<div id="requestAdditionFlexContainer" class="flexbox-space-between">
						<div id="requestAdditionFlexLeft">
						</div>
						<div id="requestAdditionFlexCenter">
							<div id="actionSearch" class="request-action-button text-button">
								検索
							</div>
							<label for="research">
								<?= $this->Form->checkbox('chkSearchAgain', ['id' => 'research']) ?>
								検索結果から、さらに絞り込み検索
							</label>
						</div>
						<div id="requestAdditionFlexRight">&nbsp;</div>
					</div>
				</div>

				<?= $this->Form->hidden('hidDispMode', ['value' => 2] ) ?>

				<?php
				// 絞り込み検索用パラメーターをhiddenでセット
				foreach (Hash::flatten(['ref' => $refineDataArray]) as $key => $value) {
					echo $this->Form->hidden($key, ['val' => $value, 'secure' => 'skip']);
				}
				?>
			<?= $this->Form->end(); ?>
		</div>
		<div id="messageContainer" class="display-none">
			<div class="flexbox-center">
				<span id="messageText" class="notice-message"></span>
			</div>
		</div>
		<div id="resultContainer">
			<?php if($aspitSession->logonUserType() != UserType::ASPIT): ?>
				<div id="answerArea" class="flexbox-space-between">
					<table class="answer-table">
						<tr>
							<td class="table-cell-left">
								<?= $this->Html->image('Portal/icon/parts_7-3.png', ['class' => 'icon-img', 'title' => '未回答' ]) ?>
								<label>未回答：<?= $this->Number->format($apintAmountUnanswer) ?>件</label>
							</td>
							<td class="table-cell-left">
								<?= $this->Html->image('Portal/icon/parts_7-4.png', ['class' => 'icon-img', 'title' => '回答待ち' ]) ?>
								<label>回答待ち：<?= $this->Number->format($apintAmountWait) ?>件</label>　
								<label>(<?= date('Y/m/d') ?>時点での未回答・回答待ち件数)</label>
							</td>
						</tr>
					</table>
				</div>
			<?php endif; ?>
			<?php if($aparrKtData): ?>
				<div id="paginationArea" class="flexbox-space-between">
					<div class="flexbox-flex-start">
						<?php
						if($hikitugiData['hidMovePage'] > 1){
							echo $this->AspitPortalForm->postTag(
									'|<span class="pagination-symbol-prev"></span>',
									'',
									[
										'data' =>
											[
													'hidMovePage' => 1
													,'hidDispMode' => 2
											]
											+ $hikitugiData,
										'escapeTitle' => false,
										'id' => 'meisai_first',
										'class' => 'pagination-button text-button'
									]
								);
						}
						?>
						<?php
						if($hikitugiData['hidMovePage'] > 1){
							echo $this->AspitPortalForm->postTag(
									'<span class="pagination-symbol-prev"></span>',
									'',
									[
										'data' =>
											[
													'hidMovePage' => $hikitugiData['hidMovePage'] -1
													,'hidDispMode' => 2
											]
											+ $hikitugiData,
										'escapeTitle' => false,
										'id' => 'meisai_prev',
										'class' => 'pagination-button text-button'
									]
								);
						}
						?>
						<div class="pagination-page">
							<?= $this->Form->create(false, ['class' => 'pageChange']); ?>
							<?php
							foreach (Hash::flatten($hikitugiData + ['hidDispMode' => 2]) as $key => $value){
								echo $this->Form->hidden($key,['value' => $value, 'secure' => 'skip']);
							}
							?>
							<?php $options = range(1, (int)(($apintKjCntAll-1) / $hikitugiData['hidDispNum'])+1) ?>
							<?= $this->Form->select('hidMovePage', array_combine($options, $options), ['class' => "numeric-4", 'id' => "meisai_page",  "onchange"=>"submit(this.form)"]); ?>
							/<label for="meisai_page"><?= h((int)(($apintKjCntAll-1) / $hikitugiData['hidDispNum']))+1 ?>ページ</label>
							<label id="meisai_totalCount">（<?= $this->Number->format($apintKjCntAll) ?>件）</label>
							<?= $this->Form->end(); ?>
						</div>
						<?php
						if($hikitugiData['hidMovePage'] < (($apintKjCntAll) / $hikitugiData['hidDispNum'])){
							echo $this->AspitPortalForm->postTag(
									'<span class="pagination-symbol-next"></span>',
									'',
									[
										'data' =>
											[
													'hidMovePage' => $hikitugiData['hidMovePage'] +1
													,'hidDispMode' => 2
											]
											+ $hikitugiData,
										'escapeTitle' => false,
										'id' => 'meisai_next',
										'class' => 'pagination-button text-button'
									]
								);
						}
						?>
						<?php
						if($hikitugiData['hidMovePage'] < (($apintKjCntAll) / $hikitugiData['hidDispNum'])){
							echo $this->AspitPortalForm->postTag(
									'<span class="pagination-symbol-next"></span>|',
									'',
									[
										'data' =>
											[
													'hidMovePage' => ceil(($apintKjCntAll) / $hikitugiData['hidDispNum'])
													,'hidDispMode' => 2
											]
											+ $hikitugiData,
										'escapeTitle' => false,
										'id' => 'meisai_last',
										'class' => 'pagination-button text-button'
									]
								);
						}
						?>
					</div>
					<div class="flexbox-flex-end">
						<div class="pagination-limit">
							<?= $this->Form->create(false, ['class' => 'pageChange']); ?>
							<?php
							foreach (Hash::flatten(['hidMovePage' => 1] + $hikitugiData + ['hidDispMode' => 2]) as $key => $value){
								echo $this->Form->hidden($key,['value' => $value, 'secure' => 'skip']);
							}
							?>
							表示件数
							<?= $this->Form->select('apintDispNum', PageLimit::getList(),[
												'class' => 'numeric-4', 'id' => 'meisai_limit', 'onchange' => 'submit(this.form)'
											]) ?> 件
							<?= $this->Form->end(); ?>						</div>
					</div>
				</div>
				<div id="detailArea">
					<div id="detailHeaderContainer" >
						<table id="detailHeader" class="detail-table">
							<thead>
								<tr>
									<td></td>
									<td></td>
									<td></td>
									<td></td>
									<td>タイトル</td>
									<td>投稿者</td>
									<td>更新日時</td>
								</tr>
							</thead>
						</table>
					</div>
					<table id="detailTable" class="detail-table">
						<thead id="detail_Head">
							<tr>
								<td></td>
								<td></td>
								<td></td>
								<td></td>
								<td>タイトル</td>
								<td>投稿者</td>
								<td>更新日時</td>
							</tr>
						</thead>
						<tbody id="detailTable">
							<?php foreach($aparrKtData as $kaito): ?>
							<tr>
								<td class="table-cell-center">
									<?php if($kaito["重要ﾌﾗｸﾞ"]): ?>
									<?= $this->Html->image('Portal/icon/parts_7-1.png', ['class' => 'icon-img', 'title' => '重要' ]) ?>
									<?php endif; ?>
								</td>
								<td class="table-cell-center">
									<?php if($kaito["添付ﾌﾗｸﾞ"]): ?>
									<?= $this->Html->image('Portal/icon/parts_7-2.png', ['class' => 'icon-img', 'title' => '添付資料有' ]) ?>
									<?php endif; ?>
								</td>
								<td class="table-cell-center">
									<?php if($kaito["未回答ﾌﾗｸﾞ"]): ?>
									<?= $this->Html->image('Portal/icon/parts_7-3.png', ['class' => 'icon-img', 'title' => '未回答' ]) ?>
									<?php elseif($kaito["回答待ちﾌﾗｸﾞ"]):?>
									<?= $this->Html->image('Portal/icon/parts_7-4.png', ['class' => 'icon-img', 'title' => '回答待ち' ]) ?>
									<?php endif; ?>
								</td>
								<td class="table-cell-center">
									<?php if($kaito["NEW表示ﾌﾗｸﾞ"]): ?>
									<?= $this->Html->image('Portal/icon/New64x16.png', ['class' => 'new-icon', 'title' => 'new' ]) ?>
									<?php endif; ?>
								</td>
								<td class="table-cell-left">
									<?php
										$spanClass ="";
										$linkClass = "";
										if($aspitSession->logonUserType() == UserType::ASPIT){
											$linkClass = "link-text";
											$spanClass ="";
										}else if($kaito['自投稿']){
											$linkClass = "link-text-self";
											$spanClass ="text-self";
										}else if(!$kaito['既読ﾌﾗｸﾞ']){
											$linkClass = "link-text-new";
											$spanClass ="text-new";
										}else if($kaito['既読ﾌﾗｸﾞ']){
											$linkClass = "link-text-old";
											$spanClass ="text-old";
										}else{
											$linkClass = "link-text";
											$spanClass ="";
										}
									?>
									<div class="<?= $spanClass ?> text_elli">
										<?php
											$_kaitoCount =  ($kaito['回答数'] || $kaito['要回答数']) ? '('.$kaito['回答数'].( $kaito['要回答数'] ? '/'.$kaito['要回答数'] : '').')': '';
										?>
										<?= $this->Form->postLink($kaito["ﾀｲﾄﾙ"].($_kaitoCount), ['action' =>'detail'], ['data' => ['hidToukouCd' => $kaito['投稿番号'],'hidToukouCdCsv' => $apstgrCsv] + $hikitugiData, 'class' => $linkClass]) ?>
									</div>
								</td>
								<td class="table-cell-left">
									<div class="<?= $spanClass ?>">
										<?php if($kaito['自投稿']): ?>
											&nbsp;
										<?php else: ?>
											<?= h($kaito["名称"])?>
										<?php endif; ?>
									</div>
								</td>
								<td class="table-cell-center"><span class="<?= $kaito['更新日付赤字表示ﾌﾗｸﾞ'] ? 'text-red font-weight-bold' : $spanClass ?>"><?= date('Y/m/d H:i', strtotime($kaito['更新日付'])) ?></span></td>
							</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>
				<div id="paginationArea" class="flexbox-space-between">
					<div class="flexbox-flex-start">
						<?php
						if($hikitugiData['hidMovePage'] > 1){
							echo $this->AspitPortalForm->postTag(
									'|<span class="pagination-symbol-prev"></span>',
									'',
									[
										'data' =>
											[
													'hidMovePage' => 1
													,'hidDispMode' => 2
											]
											+ $hikitugiData,
										'escapeTitle' => false,
										'id' => 'meisai_first',
										'class' => 'pagination-button text-button'
									]
								);
						}
						?>
						<?php
						if($hikitugiData['hidMovePage'] > 1){
							echo $this->AspitPortalForm->postTag(
									'<span class="pagination-symbol-prev"></span>',
									'',
									[
										'data' =>
											[
													'hidMovePage' => $hikitugiData['hidMovePage'] -1
													,'hidDispMode' => 2
											]
											+ $hikitugiData,
										'escapeTitle' => false,
										'id' => 'meisai_prev',
										'class' => 'pagination-button text-button'
									]
								);
						}
						?>
						<div class="pagination-page">
							<?= $this->Form->create(false, ['class' => 'pageChange']); ?>
							<?php
							foreach (Hash::flatten($hikitugiData + ['hidDispMode' => 2]) as $key => $value){
								echo $this->Form->hidden($key,['value' => $value, 'secure' => 'skip']);
							}
							?>
							<?php $options = range(1, (int)(($apintKjCntAll-1) / $hikitugiData['hidDispNum'])+1) ?>
							<?= $this->Form->select('hidMovePage', array_combine($options, $options), ['class' => "numeric-4", 'id' => "meisai_page",  "onchange"=>"submit(this.form)"]); ?>
							/<label for="meisai_page"><?= h((int)(($apintKjCntAll-1) / $hikitugiData['hidDispNum']))+1 ?>ページ</label>
							<label id="meisai_totalCount">（<?= $this->Number->format($apintKjCntAll) ?>件）</label>
							<?= $this->Form->end(); ?>
						</div>
						<?php
						if($hikitugiData['hidMovePage'] < (($apintKjCntAll) / $hikitugiData['hidDispNum'])){
							echo $this->AspitPortalForm->postTag(
									'<span class="pagination-symbol-next"></span>',
									'',
									[
										'data' =>
											[
													'hidMovePage' => $hikitugiData['hidMovePage'] +1
													,'hidDispMode' => 2
											]
											+ $hikitugiData,
										'escapeTitle' => false,
										'id' => 'meisai_next',
										'class' => 'pagination-button text-button'
									]
								);
						}
						?>
						<?php
						if($hikitugiData['hidMovePage'] < (($apintKjCntAll) / $hikitugiData['hidDispNum'])){
							echo $this->AspitPortalForm->postTag(
									'<span class="pagination-symbol-next"></span>|',
									'',
									[
										'data' =>
											[
													'hidMovePage' => ceil(($apintKjCntAll) / $hikitugiData['hidDispNum'])
													,'hidDispMode' => 2
											]
											+ $hikitugiData,
										'escapeTitle' => false,
										'id' => 'meisai_last',
										'class' => 'pagination-button text-button'
									]
								);
						}
						?>
					</div>
					<div class="flexbox-flex-end">
						<div class="pagination-limit">
							<?= $this->Form->create(false, ['class' => 'pageChange']); ?>
							<?php
							foreach (Hash::flatten(['hidMovePage' => 1] + $hikitugiData + ['hidDispMode' => 2]) as $key => $value){
								echo $this->Form->hidden($key,['value' => $value, 'secure' => 'skip']);
							}
							?>
							表示件数
							<?= $this->Form->select('apintDispNum', PageLimit::getList(),[
												'class' => 'numeric-4', 'id' => 'meisai_limit', 'onchange' => 'submit(this.form)'
											]) ?> 件
							<?= $this->Form->end(); ?>
						</div>
					</div>
				</div>
				<div id="referenceArea" class="flexbox-space-between">
					<table>
						<tr>
							<td class="text-left">
								<label>※【リンク色】  </label>
								<label class="text-self">緑</label>
								<label>：自投稿</label>
								<label class="text-new"> &emsp;青</label>
								<label>：未読</label>
								<label class="text-old">&emsp;ｸﾞﾚｰ</label>
								<label>：既読</label>
							</td>
						</tr>
					</table>
				</div>
			<?php else: ?>
				<div class="row text-center">
					<h2 class="kanryoMessage">検索データはありませんでした</h2>
				</div>
			<?php endif; ?>
			</div>
		</div>
<?php $this->start('modal') ?>
	<?= $this->Html->image('Portal/icon/pageTop.png', ['id' => 'idScrollBlock', 'title' => "画面の上部にスクロール"]) ?>
	<?= $this->Html->image('Portal/icon/LoadingWait.gif', ['id' => 'imageLoadingWait'] ) ?>
	<div id="layerLevel3Container" class="layer-container layer-container-3"></div>
	<div id="layerLevel2Container" class="layer-container layer-container-2"></div>
	<div id="layerLevel1Container" class="layer-container layer-container-1"></div>
	<div id="layerCalenderContainer" class="layer-container"><?= $this->element('layerCalender') ?></div>
	<div id="layerLoadingWaitBackground" class="layer-background"></div>
	<div id="layerLevel3Background" class="layer-background"></div>
	<div id="layerLevel2Background" class="layer-background"></div>
	<div id="layerLevel1Background" class="layer-background"></div>
<?php $this->end() ?>
