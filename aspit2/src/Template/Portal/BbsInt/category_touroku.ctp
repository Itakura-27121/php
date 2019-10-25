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
$this->start('aside');
// サイドバー表示部分
echo $this->element('Portal/BbsInt/side_menu');
$this->end();
?>
		<div class="clearfix">
			<div id="commandContainer" class="flexbox-space-between">
				<ul id="commandAreaLeft" class="flexbox-flex-start">
					<!--コマンドリスト（左側）-->
                	<?= $this->Form->posttag('一覧へ', ['action' => 'category_top'], ['class' => 'text-button command-button','confirm' => (empty($data['hidcateCd']) ? '登録' : '更新') . '処理を終了します。よろしいですか？',  'data' => $hikitugiData]) ?>
				</ul>
				<ul id="commandAreaRight" class="flexbox-flex-end">
					<!--コマンドリスト（右側）-->
        			<?php if (!empty($data['hidcateCd'])):?>
        				<?= $this->Form->button('内容確認', ['type' => 'button', 'id' => 'Mupdate', 'class' => 'text-button command-button'])?>
        				<?= $this->Form->button('削除', ['type' => 'button', 'id' => 'Mdelete', 'class' => 'text-button command-button cate', 'data-url' => $this->Url->build(['action' => 'ajaxMasterChk'])]);?>
        			<?php else: ?>
        				<?= $this->Form->button('内容確認', ['type' => 'button', 'id' => 'Msubmit', 'class' => 'text-button command-button', 'data-url' => $this->Url->build(['action' => 'ajaxCodeChk'])])?>
        			<?php endif;?>
				</ul>
			</div>
		</div>
		<div id="requestContainer">
			<div id="titleArea">
				<!--タイトルコンテンツ-->
				<div class="flexbox-space-between">
					<div>
						<div class="title-main">掲示板カテゴリマスタ　<?= empty($data['hidcateCd']) ? '登録' : '修正' ?></div>
						<div class="title-sub"><!--社内掲示板カテゴリマスタの登録を行います。--></div>
					</div>
				</div>
			</div>
			<div id="criteriaArea" style="display: none;">
				<!--抽出条件コンテンツ-->
				<input name="shoriId" id="shoriId" value="" type="hidden">
				<input id="idSearchAgainFlag" name="searchAgainFlag" value="false" type="hidden">
				<table id="criteriaTable" class="criteria-table">
					<tbody>
<?= $this->Form->create(false, ["name" => "frmsubmit",'url' => ['action' => 'category_kakunin'],'class' => 'cate', 'id' => 'frmtouroku' ]) ?>
						<tr>
							<!-- コード -->
							<td class="criteria-cell-label">
								<label for="categoryCode">コード</label>
  								<?php if(empty($data['hidcateCd'])):?>
								<span class="float-right badge badge-pill badge-red">必須</span>
                               	<?php endif;?>
							</td>
							<td>
  								<?php if(!empty($data['hidcateCd'])):?>
   									<?= h($data['hidcateCd']) ?>
           						<?php else:?>
           							<?php
           							echo $this->Form->text("apintcode",
           													["class" => "categoryCode numeric-5",
          													 "label" => false,
          													 "id" => "apintcode",
           													 "maxlength" => "4",
           													 "required" => "required"
       													]);
           						?>
           						<label>(半角数字4文字)</label>
                               	<?php endif;?>
							</td>
						</tr>
						<tr>
							<!-- 掲示板カテゴリ名称 -->
							<td class="criteria-cell-label">
								<label for="categoryName">掲示板カテゴリ名称</label>
								<span class="float-right badge badge-pill badge-red">必須</span>
							</td>
							<td>
        					        <?php
        							echo $this->Form->text("apstrMeishou",
        													["class" => "categoryName ime-on",
        													 "label" => false,
        													 "id" => "categoryName",
        													 "maxlength" => 20,
        													 "required" => "required"
        													]);
        							?>
        							<label>(全角10文字)</label>
							</td>
						</tr>
						<tr>
							<!-- 表示順序 -->
							<td class="criteria-cell-label">
								<label for="displayOrder">表示順</label>
								<span class="float-right badge badge-pill badge-red">必須</span>
							</td>
							<td>
           				        <?php
           						echo $this->Form->text("apintHyoujijun",
           												["class" => "displayOrder numeric-5",
           												 "label" => false,
           												 "id" => "apintHyoujijun",
           												 "maxlength" => "3"
           												]);
           						?>
           						<label>(半角数字3文字)</label>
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
					</div>
					<div id="requestAdditionFlexRight">
					</div>
				</div>
			</div>
    	   <!-- 検索条件画面用引継ぎデータ -->
     		<?= $this->Form->hidden('hidDispNum') ?>
    		<?= $this->Form->hidden('hidMovePage') ?>
    		<?= $this->Form->hidden('hidintcodeFrom') ?>
    		<?= $this->Form->hidden('hidintcodeTo') ?>
    		<?= $this->Form->hidden('hidstrKeyword') ?>
    		<?= $this->Form->hidden('hidintHyoujijunjo') ?>

        	<!-- 編集削除の場合に持たせる投稿番号 -->
        	<?= $this->Form->hidden('hidcateCd') ?>

<?= $this->Form->end(); ?>
		</div>
	<div id="idPopupBackgroundWrapper" class="PopupBackgroundWrapper" >&nbsp;</div>
	<?= $this->Html->image('Portal/icon/pageTop.png', ['id' => 'idScrollBlock', 'title' => "画面の上部にスクロール"]) ?>
	<?= $this->Html->image('Portal/icon/LoadingWait.gif', ['id' => 'imageLoadingWait', 'title' => "画面の上部にスクロール"]) ?>