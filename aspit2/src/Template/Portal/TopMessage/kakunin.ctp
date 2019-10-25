<?php
            use App\Common\Item\AspitSession;
            use App\Common\Enum\PageLimit;
            use Cake\Utility\Hash;
use App\Common\Utility\StringUtility;
?>
<?= $this->Html->css('Portal/Common/ss_calender'); ?>
<?= $this->Html->css('Portal/Common/calendar'); ?>
<?= $this->Html->script('Portal/Common/js_calender', ['charset' => 'MS932']); ?>
<?= $this->Html->script('Portal/Common/calendar_button.js'); ?>

<?php 	    $aspitSession = new AspitSession($this->request->session()); ?>
<?php       $logonComCode = $aspitSession->logonComCode();?>
<?php       $logonBrcCode = $aspitSession->logonBrcCode();?>
<?php       $logonUserId = $aspitSession->logonUserId();?>
<?php       $data = $this->request->getData()?>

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
            		<?php if(!empty($data['hidDelete'])):?>
            		<?= $this->Form->posttag('一覧へ', ['action' => 'index'], ['class' => 'text-button command-button', 'data' => $hikitugiData]) ?>
            		<?php elseif(!empty($data['toukouNo'])):?>
            		<?= $this->Form->posttag('戻る', ['action' => 'touroku'], ['class' => 'text-button command-button', 'data' => $hikitugiData]) ?>
            		<?php else:?>
            		<?= $this->Form->posttag('戻る', ['action' => 'touroku'], ['class' => 'text-button command-button', 'data' => $hikitugiData]) ?>
            		<?php endif;?>
				</ul>
				<ul id="commandAreaRight" class="flexbox-flex-end">
					<!--コマンドリスト（右側）-->
            		<?php if(!empty($data['hidDelete'])):?>
            		<?= $this->Form->posttag('削除', ['action' => 'kanryou'], ['class' => 'text-button command-button', 'data' => $hikitugiData]) ?>
            		<?php elseif(!empty($data['toukouNo'])):?>
            		<?= $this->Form->posttag('修正', ['action' => 'kanryou'], ['id' => 'submit', 'class' => 'text-button command-button', 'data' => $hikitugiData]) ?>
            		<?php else:?>
            		<?= $this->Form->posttag('投稿', ['action' => 'kanryou'], ['id' => 'submit', 'class' => 'text-button command-button', 'data' => $hikitugiData]) ?>
            		<?php endif;?>
				</ul>
			</div>
		</div>
		<div id="requestContainer" class="scaleable">
			<div id="titleArea">
				<!--タイトルコンテンツ-->
				<div class="flexbox-space-between">
					<div>
						<div class="title-main">トップメッセージ　<?= empty($data['hidDelete']) ? '投稿' : '削除'; ?>確認</div>
						<div class="title-sub">
            				以下の内容<?php
            				if(!empty($data['hidDelete'])){ echo 'を削除';
            				}elseif(!empty($data['toukouNo'])){ echo 'で修正';
            				}else{ echo 'で投稿';}?>します。よろしいですか？
                       </div>
					</div>
				</div>
			</div>
			<div id="criteriaArea">
				<table id="criteriaTable" class="criteria-table">
					<tr>
						<td class="criteria-cell-label">内容(パソコン表示)</td>
						<td class="wspnone">
							<?= h( ($data['apstrTourokuNaiyou1'].$data['apstrTourokuNaiyou2']) ) ?>
						</td>
					</tr>
					<tr>
						<td class="criteria-cell-label">内容(タブレット/スマホ表示)</td>
						<td class="wspnone text-center">
							<?= h( ($data['apstrTourokuNaiyou1']) ) ?><br>
							<?= h( ($data['apstrTourokuNaiyou2']) ) ?>
						</td>
					</tr>
					<tr>
						<td class="criteria-cell-label">掲載日</td>
						<td>
                    		<?php
                    		$fromDate = $data ['selFrom_Y'].'/'.$data['selFrom_M'].'/'.$data['selFrom_D'];
                    		$data ['fromDate'] = StringUtility::formatYMDWjp($fromDate);
                    		$toDate = $data ['selTo_Y'].'/'.$data['selTo_M'].'/'.$data['selTo_D'];
                    		$data ['toDate'] = StringUtility::formatYMDWjp($toDate)
                    		?>
							<?= h( $data['fromDate'] ) ?> ～ <?= h( $data['toDate'] ) ?>
						</td>
					</tr>
					<tr>
						<td class="criteria-cell-label">投稿対象</td>
						<td>
						    <?php if($data['apintToukouTaisyo'] == 0):?>
							全店舗
							<?php elseif($data['apintToukouTaisyo'] == 1):?>
							直営店舗のみ
							<?php endif;?><br/>
							<?php
								$toukousakiArray = array();
								foreach($Toukousaki as $value):
									$toukousakiArray[] = h($value['店舗名称']);
								endforeach;
								echo $this->Form->textarea("dispToukousaki",
												["id" => "dispToukousaki",
												"class" => "w-50",
												"rows" => "8",
												"readonly" => true,
												"value" => implode("\n",$toukousakiArray),
												"label" => false]);
							?>
						</td>
					</tr>
				</table>
			</div>
			<div id="requestAdditionContainer" style="">
				<!--要求部その他-->
			</div>
<?= $this->Form->create(null, [ "type" => "post", "target" => "_parent",  "url" => "/portal/TopMessage"]); ?>
		<!-- 検索条件画面用引継ぎデータ群-->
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

		<!-- 登録用送信データ群 -->
 		<?= $this->Form->hidden('hidstrTourokuNaiyou1') ?>
		<?= $this->Form->hidden('hidstrTourokuNaiyou2') ?>
		<?= $this->Form->hidden('hidintTKFromYear') ?>
		<?= $this->Form->hidden('hidintTKFromMonth') ?>
		<?= $this->Form->hidden('hidintTKFromDay') ?>
		<?= $this->Form->hidden('hidintTKToYear') ?>
		<?= $this->Form->hidden('hidintTKToMonth') ?>
		<?= $this->Form->hidden('hidintTKToDay') ?>
		<?= $this->Form->hidden('hidintToukouTaisyo') ?>
		<?= $this->Form->hidden('toukouNo') ?>
 <?= $this->Form->end(); ?>
		</div>
	<div id="idPopupBackgroundWrapper" class="PopupBackgroundWrapper" >&nbsp;</div>
	<?= $this->Html->image('Portal/icon/pageTop.png', ['id' => 'idScrollBlock', 'title' => "画面の上部にスクロール"]) ?>
	<?= $this->Html->image('Portal/icon/LoadingWait.gif', ['id' => 'imageLoadingWait', 'title' => "画面の上部にスクロール"]) ?>
