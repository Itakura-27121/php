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
					<?= $this->Form->postLink('一覧へ', ['action' => 'index'],['class' => 'text-button command-button', 'data' => $hikitugiData]) ?>
				</ul>
			</div>
		</div>

		<div id="messageContainer">
		    <div class="flexbox-center">
		        <h2 id="messageText" class="kanryoMessage">
                	<?php if(!empty($DeleteCount)):?>
                	削除が完了しました。
                	<?php elseif(!empty($UpdateCount)):?>
                	修正が完了しました。
                	<?php else:?>
                	投稿が完了しました。
                	<?php endif;?>
		        </h2>
		    </div>
		</div>
	<div id="idPopupBackgroundWrapper" class="PopupBackgroundWrapper" >&nbsp;</div>
	<?= $this->Html->image('Portal/icon/pageTop.png', ['id' => 'idScrollBlock', 'title' => "画面の上部にスクロール"]) ?>
	<?= $this->Html->image('Portal/icon/LoadingWait.gif', ['id' => 'imageLoadingWait', 'title' => "画面の上部にスクロール"]) ?>