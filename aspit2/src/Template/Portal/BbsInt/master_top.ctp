<?php
            use App\Common\Item\AspitSession;
            use App\Common\Enum\PageLimit;
            use Cake\Utility\Hash;
?>

<?php 	    $aspitSession = new AspitSession($this->request->session()); ?>
<?php       $logonComCode = $aspitSession->logonComCode();?>
<?php       $logonBrcCode = $aspitSession->logonBrcCode();?>
<?php       $logonUserId = $aspitSession->logonUserId();?>
<?php       $logonUserType = $aspitSession->logonUserType();?>
<?php       //システム日付取得
            $date = date_create();
            $agstrCreateDate = date('Y/m/d');
            $nowDate = date('Y/m/d', strtotime($agstrCreateDate));?>

<?php

$this->start('aside'); ?>

<div class=" dummy hidden-md hidden-lg" style="height:91px;"></div>
<?php echo $this->element('Portal/BbsInt/side_menu');
$this->end();
?>

<?= $this->Html->script('Portal/common/detail_header') ?>
<div id="buttonContainer" class="clearfix">
			<div id="commandContainer" class="flexbox-space-between">
				<ul id="commandAreaLeft" class="flexbox-flex-start">
					<!--コマンドリスト（左側）-->
					<?= $this->Form->posttag('新規登録', ["id" => "commandKaikakeShogo" ,'action' => 'master_touroku'], ['class' => 'text-button command-button','data' => $hikitugiData]) ?>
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
						<div class="title-main">掲示板マスタ</div>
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

<?= $this->Form->create(null, ["id" => "kensaku", "name" => "frmKensaku", "type" => "post", "target" => "_parent",  "url" => "/portal/BBSInt/master_top"]); ?>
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
							<?= $this->Form->select("apintDispNum", PageLimit::getList(),
									['class' => 'numeric-3',
								    'id' => 'pagelimit']); ?>
								<input name="pageLimit" id="search_PageLimit" value="10" type="hidden">
								件
							</td>
						</tr>
						<tr>
							<!-- コード -->
							<td class="criteria-cell-label">
								<label for="codeFrom">コード</label>
							</td>
							<td>
								<?php
    							echo $this->Form->text("apintcodeFrom",
    													["class" => "codeFrom numeric-4",
    													 "label" => false,
    													 "maxlength" =>"4",
    													 "id" => "CodeFrom"
    							]);
    							?>
								～
            					<?php
    							echo $this->Form->text("apintcodeTo",
    													["class" => "codeTo numeric-4",
    													 "label" => false,
    													 "maxlength" =>"4",
    													 "id" => "CodeTo"
    							]);
    							?>
							</td>
						</tr>
						<tr>
							<!-- 掲示板名称 -->
							<td class="criteria-cell-label">
								<label for="bbsyName">掲示板名称</label>
							</td>
							<td>
    							<?php
    							echo $this->Form->text("apstrKeyword",
    													["class" => "bbsName",
    													 "label" => false,
    													 "maxlength" =>"20",
    													 "id" => "bbsName"]);
    							?>
							</td>
						</tr>
						<tr>
							<!-- 掲示板カテゴリ名称 -->
							<td class="criteria-cell-label">
								<label for="categorySelect">掲示板カテゴリ名称</label>
							</td>
							<td>
								<?= $this->Form->select('apintSCateCd', $category,[
											'class' => '',
											'empty' => '全て'
										]) ?>
							</td>
						</tr>
						<tr>
							<!-- 表示順序 -->
							<td class="criteria-cell-label">
								<label for="displayOrder">表示順</label>
							</td>
							<td>
        						<?php
    							echo $this->Form->radio("apintHyoujijunjo",
        												["1" => "表示順", "0" => "コード順"],
        												["class" => "form-check-input",
        												 "id" => "radio1",
        												 "default" => "0",
        												 "hiddenField" => false]);
    							?>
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
		                <?= $this->Form->button("検索",
    						["name" => "kensakubtn",
    						 "id" => "masterkensaku",
    						 "class" => "request-action-button text-button",
    						 "type" => "submit"
    						]);
    					?>
					</div>
					<div id="requestAdditionFlexRight">
					</div>
				</div>
			</div>
<?= $this->Form->end(); ?>

		</div>
		<div id="messageContainer" class="display-none">
			<div class="flexbox-center">
				<span id="messageText" class="notice-message"></span>
			</div>
		</div>
		<div id="resultContainer">
			<?php if($afGetMasterData): ?>
				<div id="paginationArea" class="flexbox-space-between">
					<div class="flexbox-flex-start">
		 				<?php
        				if($hikitugiData['hidMovePage'] > 1){
        				    echo $this->AspitPortalForm->postTag(
        				            '|<span class="pagination-symbol-prev"></span>',
        							'',
        							[
        							    'class' => 'pagination-button text-button',
        							    'data' =>
        								[
        									'hidMovePage' => 1
        								]
        								+ $hikitugiData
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
        							    'class' => 'pagination-button text-button',
        							    'data' =>
        								[
        									'hidMovePage' => $hikitugiData['hidMovePage'] -1
        								]
        								+ $hikitugiData
        							]
        						);
        				}
        				?>

						<div class="pagination-page">
				            <select id="senipage" name="page" class="numeric-4 senipage">
                				<?php for ($i = 1; $i <= h((int)(($SearchDataCount-1) / $hikitugiData['hidDispNum']))+1; $i++) {
                				    if ($i == h($hikitugiData['hidMovePage'])) { ?>
                						<option value="<?= $i ?>" selected><?= $i ?></option>
                				<?php } else { ?>
                						<option value="<?= $i ?>"><?= $i ?></option>
                				<?php }
                				} ?>
            				</select>
                    		<label>/<?= h((int)(($SearchDataCount-1) / $hikitugiData['hidDispNum']))+1 ?>ページ</label>
							<label id="meisai_totalCount">（<?= $this->Number->format($SearchDataCount) ?>件）</label>
						</div>

			 				<?php
            				if($hikitugiData['hidMovePage'] < (($SearchDataCount) / $hikitugiData['hidDispNum'])){
            				    echo $this->AspitPortalForm->postTag(
            					        '<span class="pagination-symbol-next"></span>',
            							'',
            							[
            							 'class' => 'pagination-button text-button',
            							 'data' =>
            								[
            									'hidMovePage' => $hikitugiData['hidMovePage'] +1
            								]
                                            +$hikitugiData
            							]
            						);
            				}
            				?>
            				<?php
            				if($hikitugiData['hidMovePage'] < (($SearchDataCount) / $hikitugiData['hidDispNum'])){
            				    echo $this->AspitPortalForm->postTag(
            				            '<span class="pagination-symbol-next"></span>|',
            							'',
            							[
            							 'class' => 'pagination-button text-button',
            							 'data' =>
            								[
            								    'hidMovePage' => ((int)(($SearchDataCount-1) / $hikitugiData['hidDispNum']))+1
            								]
                                            +$hikitugiData
            							]
            						);
            				}
            				?>
					</div>
					<div class="flexbox-flex-end">
						<div class="pagination-limit">
							表示件数
                			<?= $this->Form->select("apintDispNum", PageLimit::getList(),
    						['class' => 'numeric-4 kensu',
    					    'id' => 'taisyo']);
    						?>
							 件
						</div>
					</div>
				</div>
				<div id="detailArea">
					<div id="detailHeaderContainer" >
						<table id="detailHeader" class="detail-table">
							<thead id="detail_Head">
								<tr>
									<td>表示順</td>
									<td>コード</td>
									<td>カテゴリ</td>
									<td>掲示板名称</td>
								</tr>
							</thead>
						</table>
					</div>
					<table id="detailTable" class="detail-table">
						<thead id="detail_Head">
							<tr>
								<td>表示順</td>
								<td>コード</td>
								<td>カテゴリ</td>
								<td>掲示板名称</td>
							</tr>
						</thead>
						<tbody id="detail_Body">
<?php foreach ($afGetMasterData as $MasterData): ?>
							<tr>
								<td class="table-cell-right">
    								<?= $this->Form->postLink
                					       ($MasterData["表示順"]
                					    , ['action' =>'master_touroku']
                					    , ['data' => ['hidMasterCd' => $MasterData['掲示板CD'],
                					                  'hidCateCd' => $MasterData['掲示板ｶﾃｺﾞﾘCD']]
                					    + $hikitugiData
                					    ]) ?>
								</td>
								<td class="table-cell-right">
    								<?= $this->Form->postLink
                					       ($MasterData["掲示板CD"]
                					    , ['action' =>'master_touroku']
                					    , ['data' => ['hidMasterCd' => $MasterData['掲示板CD'],
                					                   'hidCateCd' => $MasterData['掲示板ｶﾃｺﾞﾘCD']]
                					    + $hikitugiData
                					    ]) ?>
								</td>
								<td class="table-cell-left">
								<?= $this->Form->postLink
            					       ($MasterData["掲示板ｶﾃｺﾞﾘ名称"]
            					    , ['action' =>'master_touroku']
            					    , ['data' => ['hidMasterCd' => $MasterData['掲示板CD'],
            					                   'hidCateCd' => $MasterData['掲示板ｶﾃｺﾞﾘCD']]
            					    + $hikitugiData
            					    ]) ?>
								</td>
								<td class="table-cell-left">
								<?= $this->Form->postLink
            					       ($MasterData["掲示板名称"]
            					    , ['action' =>'master_touroku']
            					    , ['data' => ['hidMasterCd' => $MasterData['掲示板CD'],
            					                   'hidCateCd' => $MasterData['掲示板ｶﾃｺﾞﾘCD']]
            					    + $hikitugiData
            					    ]) ?>
								</td>
							</tr>
<?php endforeach;?>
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
        							    'class' => 'pagination-button text-button',
        							    'data' =>
        								[
        									'hidMovePage' => 1
        								]
        								+ $hikitugiData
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
        							    'class' => 'pagination-button text-button',
        							    'data' =>
        								[
        									'hidMovePage' => $hikitugiData['hidMovePage'] -1
        								]
        								+ $hikitugiData
        							]
        						);
        				}
        				?>
						<div class="pagination-page">
				            <select id="senipage2" name="page" class="numeric-4 senipage">
                				<?php for ($i = 1; $i <= h((int)(($SearchDataCount-1) / $hikitugiData['hidDispNum']))+1; $i++) {
                				    if ($i == h($hikitugiData['hidMovePage'])) { ?>
                						<option value="<?= $i ?>" selected><?= $i ?></option>
                				<?php } else { ?>
                						<option value="<?= $i ?>"><?= $i ?></option>
                				<?php }
                				} ?>
            				</select>
                    		<label>/<?= h((int)(($SearchDataCount-1) / $hikitugiData['hidDispNum']))+1 ?>ページ</label>
							<label id="meisai_totalCount">（<?= $this->Number->format($SearchDataCount) ?>件）</label>

						</div>
			 				<?php
            				if($hikitugiData['hidMovePage'] < (($SearchDataCount) / $hikitugiData['hidDispNum'])){
            				    echo $this->AspitPortalForm->postTag(
            					        '<span class="pagination-symbol-next"></span>',
            							'',
            							[
            							 'class' => 'pagination-button text-button',
            							 'data' =>
            								[
            									'hidMovePage' => $hikitugiData['hidMovePage'] +1
            								]
                                            +$hikitugiData
            							]
            						);
            				}
            				?>
            				<?php
            				if($hikitugiData['hidMovePage'] < (($SearchDataCount) / $hikitugiData['hidDispNum'])){
            				    echo $this->AspitPortalForm->postTag(
            				            '<span class="pagination-symbol-next"></span>|',
            							'',
            							[
            							 'class' => 'pagination-button text-button',
            							 'data' =>
            								[
            								    'hidMovePage' => ((int)(($SearchDataCount-1) / $hikitugiData['hidDispNum']))+1
            								]
                                            +$hikitugiData
            							]
            						);
            				}
            				?>
					</div>
					<div class="flexbox-flex-end">
						<div class="pagination-limit">
							表示件数
                			<?= $this->Form->select("apintDispNum", PageLimit::getList(),
    						['class' => 'numeric-4 kensu',
    					    'id' => 'taisyo']);
    						?>
							 件
						</div>
					</div>
				</div>
		<?php else: ?>
			<div class="row text-center">
				<h2 class="kanryoMessage">検索データはありませんでした</h2>
			</div>
		<?php endif; ?>
<!-- 検索条件画面用引継ぎデータ -->
<?= $this->Form->create(null, ["id" => "hidform", "name" => "hidform", "type" => "post", "target" => "_parent"]); ?>
    <!-- 検索条件画面用引継ぎデータ -->
    <?php
        foreach (($hikitugiData) as $key => $value){
    	echo $this->Form->hidden($key,['value' => $value, 'secure' => 'skip']);
    } ?>
<?= $this->Form->end(); ?>

		</div>
	<div id="idPopupBackgroundWrapper" class="PopupBackgroundWrapper" >&nbsp;</div>
	<?= $this->Html->image('Portal/icon/pageTop.png', ['id' => 'idScrollBlock', 'title' => "画面の上部にスクロール"]) ?>
	<?= $this->Html->image('Portal/icon/LoadingWait.gif', ['id' => 'imageLoadingWait', 'title' => "画面の上部にスクロール"]) ?>
