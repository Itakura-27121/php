<?php
            use App\Common\Item\AspitSession;
            use App\Common\Enum\PageLimit;
            use Cake\Utility\Hash;
?>
<?= $this->Html->css('Portal/Common/ss_calender'); ?>
<?= $this->Html->css('Portal/Common/calendar'); ?>
<?= $this->Html->script('Portal/Common/js_calender', ['charset' => 'MS932']); ?>
<?= $this->Html->script('Portal/Common/calendar_button.js'); ?>

<?php 	    $aspitSession = new AspitSession($this->request->session()); ?>
<?php       $logonComCode = $aspitSession->logonComCode();?>
<?php       $logonBrcCode = $aspitSession->logonBrcCode();?>
<?php       $logonUserId = $aspitSession->logonUserId();?>
<?php       $data = $this->request->getData();?>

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
					<?= $this->Form->posttag('一覧へ', ['action' => 'index'], ['class' => 'text-button command-button', 'confirm' => '投稿処理を終了します。よろしいですか？', 'data' => $hikitugiData]) ?>
				</ul>
				<ul id="commandAreaRight" class="flexbox-flex-end">
					<!--コマンドリスト（右側）-->
        			<?php if (!empty($data['toukouNo'])):?>
        				<?= $this->Form->button('内容確認', ['id' => 'submit', 'class' => 'text-button command-button'])?>
        			<?php else: ?>
        				<?= $this->Form->button('内容確認', ['id' => 'submit', 'class' => 'text-button command-button'])?>
        			<?php endif;?>
				</ul>
			</div>
		</div>
		<div id="requestContainer" class="scaleable">
			<div id="titleArea">
				<!--タイトルコンテンツ-->
				<div class="flexbox-space-between">
					<div>
						<div class="title-main">
                    		<?php if(!empty($data['toukouNo'])):?>
                    			トップメッセージ　修正
                    		<?php else:?>
                    			トップメッセージ　投稿
                    		<?php endif;?>
						</div>
					</div>
				</div>
			</div>

<?= $this->Form->create(false, ["name" => "frmsubmit",'url' => ['action' => 'kakunin'], 'id' => 'touroku']) ?>
			<div id="criteriaArea">
				<table id="criteriaTable" class="criteria-table">
					<tr>
						<td class="criteria-cell-label">
							<table class="no-border no-padding">
								<tr>
									<td rowspan=3 class="criteria-cell-label"><label for="titleInput">内容</label></td>
									<td><span class="float-right badge badge-pill badge-red">必須</span></td>
								</tr>
								<tr>
									<td></td>
								</tr>
								<tr>
									<td></td>
								</tr>
							</table>
						</td>
						<td>
							<table class="no-border no-padding">
								<tr>
									<td>
            					        <?php
            							echo $this->Form->text("apstrTourokuNaiyou1",
            													["class" => "titleInput",
            													 "label" => false,
            													 "id" => "txtNaiyou1",
            													 "maxlength" => "40",
            													 "placeholder" => "メッセージを入力してください"
            													]);
            							?>
									</td>
								</tr>
								<tr>
									<td>
            					        <?php
            							echo $this->Form->text("apstrTourokuNaiyou2",
            													["class" => "titleInput",
            													 "label" => false,
            													 "id" => "txtNaiyou2",
            													 "maxlength" => "40",
            													 "placeholder" => "メッセージを入力してください"
            													]);
            							?>
									</td>
								</tr>
								<tr>
									<td>(全角20文字/1行)</td>
								</tr>
							</table>
						</td>
					</tr>
					<tr>
						<td class="criteria-cell-label">
							<label for="updateDateInput">掲載期間</label>
							<span class="float-right badge badge-pill badge-red">必須</span>
						</td>
						<td>
							 <?= $this->AspitFood->nengappi('selFrom', $minYear, $maxYear, '', ['prependBlank' => false]); ?>
	                    	～
	                    	<?= $this->AspitFood->nengappi('selTo', $minYear, $maxYear, '', ['prependBlank' => false]); ?>
						</td>
					</tr>
				<?php if($chokueichk):?>
					<tr>
						<td class="criteria-cell-label">
							<label for="postTarget">投稿対象</label>
						</td>
						<td>
							<?php
							echo $this->Form->radio("apintToukouTaisyo",
    												["0" => "全店舗", "1" => "直営店舗のみ"],
    												["class" => "form-check-input",
    												 "id" => "radio1",
    												 "default" => "0",
    												 "hiddenField" => false]);
							?>
						</td>
					</tr>
				<?php else: ?>
					<?= $this->Form->hidden('apintToukouTaisyo', ['val' => 0]) ?>
				<?php endif;?>
				</table>
			</div>

			<div id="requestAdditionContainer" style="">
				<!--要求部その他-->
			</div>

		<!-- 検索条件画面用引継ぎデータ -->
 		<?= $this->Form->hidden('hidDispNum') ?>
		<?= $this->Form->hidden('hidMovePage') ?>
		<?= $this->Form->hidden('hidSrcKensakuNaiyou') ?>
		<?= $this->Form->hidden('hidSrcFromYear') ?>
		<?= $this->Form->hidden('hidSrcFromMonth') ?>
		<?= $this->Form->hidden('hidSrcFromDay') ?>
		<?= $this->Form->hidden('hidSrcToYear') ?>
		<?= $this->Form->hidden('hidSrcToMonth') ?>
		<?= $this->Form->hidden('hidSrcToDay') ?>
		<?= $this->Form->hidden('hidSrcKensakuTaisyo') ?>
		<?= $this->Form->hidden('research') ?>

		<!-- 編集の場合持たせる投稿番号 -->
		<?= $this->Form->hidden('toukouNo') ?>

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
