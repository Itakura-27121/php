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
            $agstrCreateDate = date('Y-m-d');
            $nowDate = date('Y/m/d', strtotime($agstrCreateDate));?>


<?php
$this->start('aside'); ?>
<?php
// サイドバー表示部分
echo $this->element('Portal/BbsInt/side_menu');
$this->end();
?>

<?= $this->Html->script('Portal/common/detail_header') ?>
		<div id="buttonContainer"  class="clearfix">
			<?php if($logonUserType == 3):?>
			<div id="commandContainer" class="flexbox-space-between">
				<ul id="commandAreaLeft" class="flexbox-flex-start">
					<!--コマンドリスト（左側）-->
						<?= $this->Form->posttag('新規投稿', ['action' => 'touroku'], ['class' => 'text-button command-button','data' => $hikitugiData]) ?>
				</ul>
			</div>
			<?php endif;?>
		</div>

		<div id="requestContainer">
			<div id="titleArea">
				<!--タイトルコンテンツ-->
				<div class="flexbox-space-between">
					<div>
						<div class="title-main">トップメッセージ</div>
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

<?= $this->Form->create(null, ["id" => "kensaku", "name" => "frmKensaku", "type" => "post", "target" => "_parent",  "url" => "/portal/TopMessage"]); ?>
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
									    'id' => 'pageLimit']); ?>
									<input name="pageLimit" id="search_PageLimit" type="hidden">
									件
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
								<!-- 検索ワード -->
								<td class="criteria-cell-label">
									<label for="searchKeyword">内容</label>
								</td>
								<td>
	    							<?php
        							echo $this->Form->text("apstrKensakuNaiyou",
        													["class" => "searchKeyword",
        													 "label" => false,
        													 "id" => "searchKeyword",
        													 "maxlength"  => 100,
        													]);
        							?>
								</td>
							</tr>
							<tr>
								<!-- カテゴリー -->
								<td class="criteria-cell-label">
									<label for="categoryInput">検索対象</label>
								</td>
								<td>
        							<?php
        							echo $this->Form->radio("apintKensakuTaisyo",
            												["0" => "すべて", "1" => "掲載中のみ", "2" => "掲載終了のみ"],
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
    						 "id" => "TMkensaku",
    						 "class" => "request-action-button text-button",
    						 "type" => "submit"
    						]);
    					?>
					</div>
					<div id="requestAdditionFlexRight">&nbsp;</div>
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
			<?php if($afGetTopMessageSearchData): ?>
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
				<div id="detailHeaderContainer">
					<table id="detailHeader" class="detail-table">
						<thead>
							<td>掲載</td>
							<td>内容</td>
							<td>掲載期間</td>
							<td></td>
						</thead>
					</table>
				</div>
				<table id="detailTable" class="detail-table">
					<thead id="detail_Head">
						<tr>
							<td>掲載</td>
							<td>内容</td>
							<td>掲載期間</td>
							<td></td>
						</tr>
					</thead>
					<tbody id="detail_Body">
<?php foreach ($afGetTopMessageSearchData as $SearchKekka): ?>
						<tr>
							<td class="table-cell-center">
    							<?php if($SearchKekka['投稿開始日']<= $nowDate && $nowDate <= $SearchKekka['投稿終了日'] ):?>
    								掲載中
    							<?php elseif($SearchKekka['投稿終了日'] <= $nowDate):?>
    								掲載終了
    							<?php endif;?>
							</td>
							<td class="table-cell-left"><?= h($SearchKekka['内容1'].$SearchKekka['内容2']) ?></td>
							<td class="table-cell-center"><?= h($SearchKekka['投稿開始日']) ?>～<?= h($SearchKekka['投稿終了日']) ?></td>
							<td class="table-cell-center">
            					<?php if ( $SearchKekka['店舗CD'] == $logonBrcCode &&
            					           $SearchKekka['ユーザID'] == $logonUserId &&
            					           $afGetKensakuCD['企業CD'] == $logonComCode):?>
                                		<?= $this->Form->posttag('修正',
                                                ['action' => 'touroku'],
                                                ['class' => 'btn btn-secondary',
                                                 'data' => ['toukouNo' => $SearchKekka['投稿番号']]
                                                    + $hikitugiData
                                                ])
                                		?>
                                		<?= $this->Form->posttag("削除",
                                		    ['action' => 'kakunin'],
                                			[
                                			 "class" => "btn btn-secondary",
                            			     'data' => [
                            			         'toukouNo' => $SearchKekka['投稿番号'],
                            			         'hidDelete' => 1
                            			    ]
                            			         + $hikitugiData
                                			]);
                                		?>
                            	<?php endif;?>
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
<?= $this->Form->create(null, ["id" => "hidform", "name" => "hidform", "type" => "post", "target" => "_parent",  "url" => "/portal/TopMessage"]); ?>
    <!-- 検索条件画面用引継ぎデータ -->
    <?php
        foreach (($hikitugiData) as $key => $value){
    	echo $this->Form->hidden($key,['value' => $value, 'secure' => 'skip']);
    } ?>
<?= $this->Form->end(); ?>
		</div>

<?php $this->start('modal') ?>
	<?= $this->Html->image('Portal/icon/pageTop.png', ['id' => 'idScrollBlock', 'title' => "画面の上部にスクロール"]) ?>
	<?= $this->Html->image('Portal/icon/LoadingWait.gif', ['id' => 'imageLoadingWait', 'title' => "画面の上部にスクロール"]) ?>
	<div id="layerLevel3Container" class="layer-container layer-container-3"></div>
	<div id="layerLevel2Container" class="layer-container layer-container-2"></div>
	<div id="layerLevel1Container" class="layer-container layer-container-1"></div>
	<div id="layerCalenderContainer" class="layer-container"><?= $this->element('layerCalender') ?></div>
	<div id="layerLoadingWaitBackground" class="layer-background"></div>
	<div id="layerLevel3Background" class="layer-background"></div>
	<div id="layerLevel2Background" class="layer-background"></div>
	<div id="layerLevel1Background" class="layer-background"></div>
<?php $this->end() ?>

