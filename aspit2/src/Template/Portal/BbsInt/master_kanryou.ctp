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
					<?= $this->Form->postLink('一覧へ', ['action' => 'master_top'],['class' => 'text-button command-button', 'data' => $hikitugiData]) ?>
				</ul>
			</div>
		</div>
		
		<div id="messageContainer">
		    <div class="flexbox-center">
		        <h2 id="messageText" class="kanryoMessage">

	<?php if(!empty($data['hidDelete2'])):?>
		<!-- 削除カウントが０だった場合 -->


		  <!-- エラー処理 -->
		<?= h( $Message) ?>
	<?php elseif(!empty($data['hidUpdate'])):?>
		<!-- 更新カウントが０だった場合 -->


		  <!-- エラー処理 -->
		<?= h( $Message) ?>
	<?php else:?>
	   <!-- 登録カウントが０だった場合 -->


		  <!-- エラー処理 -->
		<?= h( $Message) ?>
	<?php endif;?>
  				</h2>
		    </div>
		</div>
	<div id="idPopupBackgroundWrapper" class="PopupBackgroundWrapper" >&nbsp;</div>
	<?= $this->Html->image('Portal/icon/pageTop.png', ['id' => 'idScrollBlock', 'title' => "画面の上部にスクロール"]) ?>
	<?= $this->Html->image('Portal/icon/LoadingWait.gif', ['id' => 'imageLoadingWait', 'title' => "画面の上部にスクロール"]) ?>
