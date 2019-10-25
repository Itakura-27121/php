<?php
use Cake\Utility\Hash;
use App\Common\Enum\UserType;
use App\Common\Enum\PageLimit;
use App\Common\Enum\Portal\ToukouTaishou;
use App\Common\Enum\Portal\HyoujiKensuList2;
use App\Common\Item\AspitSession;

$aspitSession = new AspitSession($this->request->session());
?>
<?php $this->assign("title", "ASPITからのお知らせ"); ?>
<div id="mainAreaContainer with-container-fluid">
	<div id="buttonContainer" class="">
		<div id="commandContainer" class="flexbox-space-between">
			<ul id="commandAreaLeft" class="flexbox-flex-start">
				<?php
					if ($aspitSession->logonUserType() == 1):
							echo $this->Form->button('新規投稿',
								["id" => "toukou",
								 "class" => "text-button command-button",]);
					endif;
				?>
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
					<div class="title-main">ASPITからのお知らせ</div>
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
		<div id="criteriaArea">
		<?= $this->Form->create(null, ["name" => "frmOshirase", "id" => "searchForm", "type" => "post", "target" => "_parent",  "url" => "/portal/inf/"]); ?>
		<?php
			echo $this->Form->hidden("hidPhase", ["value" => $data["hidPhase"]]);
			echo $this->Form->hidden("hidKensakuHoukou", ["value" => $data["hidKensakuHoukou"]]);
			echo $this->Form->hidden("hidRcdNumber", ["value" => $data["hidRcdNumber"]]);
			echo $this->Form->hidden("hidKensakuFlg", ["value" => $data["hidKensakuFlg"]]);
			echo $this->Form->hidden("hidListPhase", ["value" => $data["hidListPhase"]]);
			echo $this->Form->hidden("hidHoziKensu", ["value" => $data["selHyoujiKensuList"]]);
			echo $this->Form->hidden("hidHoziCategory", ["value" => $data["selCategory"]]);
			echo $this->Form->hidden("hidHoziToukouTaishou", ["value" => $data["selToukoutaishou"]]);
			echo $this->Form->hidden("hidHoziKeyword", ["value" => $data["txtKeyword"]]);
			echo $this->Form->hidden("hidHoziAndOr", ["value" => $data["rdoAndOr"]]);
			echo $this->Form->hidden("hidHoziTitle", ["value" => $data["chkTitle"]]);
			echo $this->Form->hidden("hidHoziNaiyou", ["value" => $data["chkNaiyou"]]);
			echo $this->Form->hidden("hidHoziDateFromY", ["value" => $data["selKeisaiFrom_Y"]]);
			echo $this->Form->hidden("hidHoziDateFromM", ["value" => $data["selKeisaiFrom_M"]]);
			echo $this->Form->hidden("hidHoziDateFromD", ["value" => $data["selKeisaiFrom_D"]]);
			echo $this->Form->hidden("hidHoziDateToY", ["value" => $data["selKeisaiTo_Y"]]);
			echo $this->Form->hidden("hidHoziDateToM", ["value" => $data["selKeisaiTo_M"]]);
			echo $this->Form->hidden("hidHoziDateToD", ["value" => $data["selKeisaiTo_D"]]);
			echo $this->Form->hidden("hidHoziTemp", ["value" => $data["rdoTemp"]]);
			echo $this->Form->hidden("hidHoziJuyo", ["value" => $data["chkJuyo"]]);
			echo $this->Form->hidden("hidHoziSentaku", ["value" => $data["hidHoziSentaku"]]);
		?>
			<input name="shoriId" id="shoriId" value="" type="hidden">
			<input id="idSearchAgainFlag" name="searchAgainFlag" value="false" type="hidden">
				<div id="resetInputButtonArea">
					<div id="actionResetCriteria" class="reset-criteria-button text-button">
						<?= $this->AspitFood->resetIcon(); ?>入力リセット
					</div>
				</div>
				<table id="criteriaTable" class="criteria-table">
					<tr>
						<td class="criteria-cell-label">
							<label for="pageLimit">表示件数</label>
						</td>
						<td class="cell-criteria-field" colspan="4">
							<?php
								$optionArr = array();
								$hyoujiKensuList = HyoujiKensuList2::getList();
								foreach($hyoujiKensuList as $key => $val){
									$optionArr[$key] = $val;
								}
								echo $this->Form->input("selHyoujiKensuList",
										[ "type" => "select",
										  "name" => "selHyoujiKensuList",
										  "class" => "selHyoujiKensuList numeric-3",
										  "label" => false,
										  "options" => $optionArr,
										  "value" => $data['selHyoujiKensuList'],
										 ] );
							?>件
						</td>
					</tr>
					<tr>
						<td class="criteria-cell-label">
							<label for="categoryInput">カテゴリ</label>
						</td>
						<td>
							<?php
								$optionArr = array();
								foreach ($aparrCategoryData as $category) {
									if ($category === reset($aparrCategoryData)) { // 最初に 0 : ""を設定,追加
										$optionArr[0] = "";
									}
									$optionArr[h($category["ｶﾃｺﾞﾘCD"])] = h($category["ｶﾃｺﾞﾘ名称"]);
								}
								echo $this->Form->select("selCategory",
										$optionArr,
										["class"=>"category_input",
										 "id" => "categoryInput",
										 "label" => false]);
							?>
						</td>
					</tr>
				<?php if ($aspitSession->logonUserType() == 1): ?>
					<tr>
						<td class="criteria-cell-label">
							<label for="targetInput">投稿対象</label>
						</td>
						<td>
							<?php
								$optionArr = array();
								$toukouTaishouList = ToukouTaishou::getList();
								foreach($toukouTaishouList as $key => $val){
									if ($val === reset($toukouTaishouList)) { // 最初に 0 : ""を設定,追加
										$optionArr[0] = "";
									}
									$optionArr[$key] = $val;
								}
								echo $this->Form->select("selToukoutaishou",
										$optionArr,
										["id" => "targetInput",
										 "class"=>"target_input",
										 "label" => false]);
							?>
						</td>
					</tr>
				<?php endif; ?>
					<tr>
						<td class="criteria-cell-label">
							<label for="searchKeyword">検索ワード</label>
						</td>
						<td>
							<?= $this->Form->text("txtKeyword",
													["class" => "searchKeyword",
													 "label" => false,
													 "id" => "searchKeyword",
													 "maxlength" => 40
													]);
							?>
							<br>
							<?= $this->Form->radio("rdoAndOr",
													["0" => "AND", "1" => "OR"],
													["value" => $data['rdoAndOr'],
													 "class" => "form-check-input",
													 "id" => "radio1",
													 "hiddenField" => false]);
							?>
							<?= $this->Form->control('chkTitle',['type' => 'checkbox', 'id' => 'chkTitle', 'class' => 'form-check-input',  'label' => 'ﾀｲﾄﾙ'] ) ?>
							<?= $this->Form->control('chkNaiyou',['type' => 'checkbox', 'id' => 'chkNaiyou', 'class' => 'form-check-input',  'label' => '内容'] ) ?>
						</td>
					</tr>
					<tr>
						<td class="criteria-cell-label">
							<label for="shimeY">掲載日</label>
						</td>
						<td>
							<?= $this->AspitFood->nengappi('selKeisaiFrom', $minYear, $maxYear, '', ['prependBlank' => true]); ?>
							 ～
							<?= $this->AspitFood->nengappi('selKeisaiTo', $minYear, $maxYear, '', ['prependBlank' => true]); ?>
						</td>
					</tr>
					<tr>
						<td class="criteria-cell-label">
							<label for="attachFile">添付資料</label>
						</td>
						<td>
							<?= $this->Form->radio("rdoTemp",
														["1" => "有り", "0" => "無し", "2" => "全て"],
														["value" => $data['rdoTemp'],
														 "class" => "form-check-input",
														 "id" => "rdoTemp",
														 "hiddenField" => false]);
							?><div style="width: 70px; display: inline-block;"></div>
							<?= $this->Form->control('chkJuyo',['type' => 'checkbox', 'id' => 'chkJuyo', 'class' => 'form-check-input',  'label' => '重要メッセージのみ表示'] ) ?>
						</td>
					</tr>
				</table>
		</div>
		<div id="requestAdditionContainer" style="display: none;">
			<!--要求部その他-->
			<div id="requestAdditionFlexContainer" class="flexbox-space-between">
				<div id="requestAdditionFlexLeft"></div>
				<div id="requestAdditionFlexCenter">
					<div id="actionSearch" class="kensaku request-action-button text-button">
						検索
					</div>
					<label for="research">
						<?= $this->Form->control('chkExtraSearch',['type' => 'checkbox', 'id' => 'research', 'class' => 'form-check-input',  'label' => '検索結果から、さらに絞り込み検索'] ) ?>
					</label>
				</div>
				<div id="requestAdditionFlexRight"></div>
			</div>
		</div>
		<?php
			// 絞り込み検索用パラメーターをhiddenでセット
			foreach (Hash::flatten(['ref' => $refDataArray]) as $key => $value) {
				echo $this->Form->hidden($key, ['val' => $value]);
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
	<?php if(!empty($aparrOmData)): ?>
		<div id="paginationAreaH" class="flexbox-space-between">
				<div class="flexbox-flex-start">
					<!-- 最初のページ -->
					<?php if ($apintNowPage > 1): ?>
							<div id="" class="firstPage pagination-button text-button">|<span class="pagination-symbol-prev"></span></div>
					<?php endif; ?>
					<!-- 前のページ -->
					<?php if ($apintNowPage > 1): ?>
							<div class="prevPage pagination-button text-button"><span class="pagination-symbol-prev"></span></div>
					<?php endif; ?>

					<!-- ページ選択：セレクトボックス -->
					<div class="pagination-page">
						<select name="page" id="" class="pageSelect numeric-4">
							<?php for ($i = 1; $i <= $apintMaxPage; $i++) {
								if ($i == $apintNowPage) { ?>
									<option value="<?= $i ?>" selected><?= $i ?></option>
							<?php } else { ?>
									<option value="<?= $i ?>"><?= $i ?></option>
							<?php }
							} ?>
						</select>
						/
						<label for="meisai_page"><?= $apintMaxPage ?>ページ</label>
						<label id="meisai_totalCount">（<?= $this->Number->format($apintOmCount); ?>件)</label>
					</div>

					<!-- 次のページ -->
					<?php if($apintNowPage < $apintMaxPage): ?>
							<div id="" class="nextPage pagination-button text-button"><span class="pagination-symbol-next"></span></div>
					<?php endif; ?>
					<!-- 最後のページ -->
					<?php if($apintNowPage < $apintMaxPage): ?>
							<div id="" class="lastPage pagination-button text-button"><span class="pagination-symbol-next"></span>|</div>
							<?= $this->Form->hidden("lastPage", ["class" => "lastPageNo", "value" => $apintMaxPage]) ?>
					<?php endif; ?>
				</div>
				<div class="flexbox-flex-end">
					<div class="pagination-limit">
						表示件数
					<?php
						$optionArr = array();
						$hyoujiKensuList = HyoujiKensuList2::getList();
						foreach($hyoujiKensuList as $key => $val){
							$optionArr[$key] = $val;
						}
						echo $this->Form->input("changeHyoujiKensuList",
									[ "type" => "select",
										"name" => "changeHyoujiKensuList",
										"class" => "countSelect numeric-4",
										"label" => false,
										"options" => $optionArr,
										"value" => $data['selHyoujiKensuList'],
									] );
					?> 件
					</div>
				</div>
			</div>
			<div id="detailArea">
				<div id="detailHeaderContainer" >
					<table id="detailHeader" class="detail-table">
						<thead>
							<tr>
								<td>重要</td>
								<td>添付</td>
								<td>タイトル</td>
								<td>概要</td>
								<td>投稿日</td>
							</tr>
						</thead>
					</table>
				</div>
				<table id="detailTable" class="detail-table">
					<thead id="detail_Head">
						<tr>
							<td>重要</td>
							<td>添付</td>
							<td>タイトル</td>
							<td>概要</td>
							<td>投稿日</td>
						</tr>
					</thead>
					<tbody id="detailTable">
						<?php foreach ($aparrOmData as $meisai): ?>
						<tr>
							<td class="table-cell-center">
								<?php if($meisai['重要ﾌﾗｸﾞ']):?>
									<?= $this->Html->image("Portal/icon/parts_7-1.png", ['class' => 'icon-img', 'title' => '重要', 'alt' => '']); ?>
								<?php endif;?>
							</td>
							<td class="table-cell-center">
								<?php if($meisai['ﾌｧｲﾙ名1K']):?>
									<?= $this->Html->image("Portal/icon/parts_7-2.png", ['class' => 'icon-img', 'title' => '添付資料有', 'alt' => '']); ?>
								<?php endif;?>
							</td>
							<td class="table-cell-left">
								<div class="text_elli">
									<?php
										$data['hidToukouNo'] = h($meisai['投稿番号']);
										$data['hidPhase'] = "1";
										echo $this->Form->postLink(h($meisai['ﾀｲﾄﾙ']),
														["controller" => "inf",
														 "action" => "meisai"],
														 ["data" => ['hidRcdNumber' => $iniRcd] + $data]);
									?>
								</div>
							</td>
							<td class="table-cell-left">
								<div class="text_elli">
									<?= !empty($meisai['ｻﾌﾞﾀｲﾄﾙ']) ? h($meisai['ｻﾌﾞﾀｲﾄﾙ']) : ""; ?>
								</div>
							</td>
							<td class="table-cell-center">
								<?= h($meisai['掲載開始日']) ?>
							</td>
						</tr>
						<?php endforeach;?>
					</tbody>
				</table>
			</div>
			<div id="paginationAreaF" class="flexbox-space-between">
				<div class="flexbox-flex-start">
					<!-- 最初のページ -->
					<?php if ($apintNowPage > 1): ?>
							<div id="" class="firstPage pagination-button text-button">|<span class="pagination-symbol-prev"></span></div>
					<?php endif; ?>
					<!-- 前のページ -->
					<?php if ($apintNowPage > 1): ?>
							<div class="prevPage pagination-button text-button"><span class="pagination-symbol-prev"></span></div>
					<?php endif; ?>
					<!-- ページ選択：セレクトボックス -->
					<div class="pagination-page">
						<select name="page" id="" class="pageSelect numeric-4">
							<?php for ($i = 1; $i <= $apintMaxPage; $i++) {
								if ($i == $apintNowPage) { ?>
									<option value="<?= $i ?>" selected><?= $i ?></option>
							<?php } else { ?>
									<option value="<?= $i ?>"><?= $i ?></option>
							<?php }
							} ?>
						</select>
						/
						<label for="meisai_page"><?= $apintMaxPage ?>ページ</label>
						<label id="meisai_totalCount">（<?= $this->Number->format($apintOmCount); ?>件)</label>
					</div>
					<!-- 次のページ -->
					<?php if($apintNowPage < $apintMaxPage): ?>
							<div id="" class="nextPage pagination-button text-button"><span class="pagination-symbol-next"></span></div>
					<?php endif; ?>
					<!-- 最後のページ -->
					<?php if($apintNowPage < $apintMaxPage): ?>
							<div id="" class="lastPage pagination-button text-button"><span class="pagination-symbol-next"></span>|</div>
							<?= $this->Form->hidden("lastPage", ["class" => "lastPageNo", "value" => $apintMaxPage]) ?>
					<?php endif; ?>
				</div>
				<div class="flexbox-flex-end">
					<div class="pagination-limit">
						表示件数
					<?php
						$optionArr = array();
						$hyoujiKensuList = HyoujiKensuList2::getList();
						foreach($hyoujiKensuList as $key => $val){
							$optionArr[$key] = $val;
						}
						echo $this->Form->input("changeHyoujiKensuList",
									[ "type" => "select",
										"name" => "changeHyoujiKensuList",
										"class" => "countSelect numeric-4",
										"label" => false,
										"options" => $optionArr,
										"value" => $data['selHyoujiKensuList'],
									] );
					?> 件
					</div>
				</div>
			</div>
		<?php else: ?>
			<div class="row text-center">
				<h2 class="kanryoMessage">検索データはありませんでした</h2>
			</div>
		<?php endif; ?>
	</div><!-- #resultContainer end  -->
</div>
<?php $this->start('modal') ?>
	<?= $this->Html->image('Portal/icon/pageTop.png', ['id' => 'idScrollBlock', 'title' => "画面の上部にスクロール"]) ?>
	<?= $this->Html->image('Portal/icon/LoadingWait.gif', ['id' => 'imageLoadingWait']) ?>
	<div id="layerLevel3Container" class="layer-container layer-container-3"></div>
	<div id="layerLevel2Container" class="layer-container layer-container-2"></div>
	<div id="layerLevel1Container" class="layer-container layer-container-1"></div>
	<div id="layerCalenderContainer" class="layer-container"><?= $this->element('layerCalender') ?></div>
	<div id="layerLoadingWaitBackground" class="layer-background"></div>
	<div id="layerLevel3Background" class="layer-background"></div>
	<div id="layerLevel2Background" class="layer-background"></div>
	<div id="layerLevel1Background" class="layer-background"></div>
<?php $this->end(); ?>
