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
                	<?= $this->Form->posttag('戻る', ['action' => 'master_touroku'], ['class' => 'text-button command-button', 'data' => $hikitugiData]) ?>
				</ul>
				<ul id="commandAreaRight" class="flexbox-flex-end">
					<!--コマンドリスト（右側）-->
					<?php if (!empty($data['hidDelete'])):?>
        				<?= $this->Form->submit('削除', ['id' => 'Mdelete2', 'class' => 'text-button command-button'])?>
    		        <?php elseif (!empty($data['hidCateCd'])):?>
    					<?= $this->Form->submit('更新', ['id' => 'Mupdate2', 'class' => 'text-button command-button'])?>
        			<?php else: ?>
        				<?= $this->Form->submit('登録', ['id' => 'Msubmit2', 'class' => 'text-button command-button'])?>
        			<?php endif;?>
				</ul>
			</div>
		</div>
<?= $this->Form->create(false, ["name" => "frmsubmit",'url' => ['action' => 'master_kakunin'], 'id' => 'Mkakunin']) ?>
		<div id="requestContainer">
			<div id="titleArea">
				<!--タイトルコンテンツ-->
				<div class="flexbox-space-between">
					<div>
						<div class="title-main">掲示板マスタ
						<?php if(!empty($data['hidDelete'])):?>
                			削除確認
                		<?php elseif(!empty($data['hidMasterCd'])):?>
                			修正確認
                		<?php else:?>
                			登録確認
                		<?php endif;?>
						</div>
						<div class="title-sub">
						<?php if(!empty($data['hidDelete'])):?>
							以下の内容を削除します。よろしいですか？
                		<?php elseif(!empty($data['hidMasterCd'])):?>
							以下の内容で修正します。よろしいですか？
                		<?php else:?>
							以下の内容で登録します。よろしいですか？
                		<?php endif;?>
						</div>
					</div>
				</div>
			</div>
			<div id="criteriaArea">
					<!--抽出条件コンテンツ-->
					<input name="shoriId" id="shoriId" value="" type="hidden">
					<input id="idSearchAgainFlag" name="searchAgainFlag" value="false" type="hidden">
					<table id="criteriaTable" class="criteria-table">
						<tbody>
							<tr>
								<!-- 掲示板カテゴリ名称 -->
								<td class="criteria-cell-label">
									<label for="categoryName">掲示板カテゴリ名称</label>
								</td>
								<td>
									<label id="categoryName"><?= h( ($data['categoryName']) ) ?></label>
								</td>
							</tr>
							<tr>
								<!-- コード -->
								<td class="criteria-cell-label">
									<label for="bbsCode">コード</label>
								</td>
								<td>
									<label id="bbsCode">
    									<?php if(!empty($data['hidMasterCd'])):?>
    										<?= h( (int)($data['hidMasterCd']) ) ?>
    									<?php else:?>
    										<?= h( (int)($data['apintcode']) ) ?>
    									<?php endif;?>
									</label>
								</td>
							</tr>
							<tr>
								<!-- 掲示板名称 -->
								<td class="criteria-cell-label">
									<label for="bbsName">掲示板名称</label>
								</td>
								<td>
									<label id="bbsName"><?= h( ($data['apstrMeishou']) ) ?></label>
								</td>
							</tr>
							<tr>
								<!-- 表示順序 -->
								<td class="criteria-cell-label">
									<label for="displayOrder">表示順序</label>
								</td>
								<td>
									<label id="displayOrder"><?= h( (int)($data['apintHyoujijun']) ) ?></label>
								</td>
							</tr>
						</tbody>
					</table>
			</div>
			<br/><br/>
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
    		<?= $this->Form->hidden('hidSCateCd') ?>
    		<?= $this->Form->hidden('hidstrKeyword') ?>
    		<?= $this->Form->hidden('hidintHyoujijunjo') ?>

    		<!-- 登録用データ -->
    		<?= $this->Form->hidden('apintcode') ?>
    		<?= $this->Form->hidden('apstrMeishou') ?>
    		<?= $this->Form->hidden('apintCateCd') ?>
    		<?= $this->Form->hidden('apintHyoujijun') ?>

    		<?= $this->Form->hidden('hidCateCd') ?>
            <?= $this->Form->hidden('hidMasterCd') ?>

<?= $this->Form->end(); ?>
		</div>
	<div id="idPopupBackgroundWrapper" class="PopupBackgroundWrapper" >&nbsp;</div>
	<?= $this->Html->image('Portal/icon/pageTop.png', ['id' => 'idScrollBlock', 'title' => "画面の上部にスクロール"]) ?>
	<?= $this->Html->image('Portal/icon/LoadingWait.gif', ['id' => 'imageLoadingWait']) ?>

