<?php
use App\Common\Item\AspitSession;
use App\Common\Enum\Portal\ToukouTaishou;
use App\Common\Enum\Portal\Riyousya;
use App\Common\Utility\StringUtility;
$aspitSession = new AspitSession($this->request->session());
?>
<?php $this->assign('title', 'ASPITからの重要なお知らせ'); ?>

<?= $this->Form->create(null, ['name' => '', 'type' => 'post', 'id' => '', 'target' => '_parent', 'url' => '/portal/imp/index']); ?>
	<header class="row">
		<!-- ダミー用・ヘッダ -->
	</header>
	<div class="">
		<main class="col-md-12">
			<div id="commandContainer" class="flexbox-space-between">
				<ul id="commandAreaLeft" class="flexbox-flex-start">
					<?= $this->Form->button('一覧へ',
							["id" => "toIchiran",
							 "class" => "text-button command-button",]);
					?>
				</ul>
				<ul id="commandAreaRight" class="flexbox-flex-start">
				</ul>
			</div>
			<br />
			<div class="row text-center">
				<h2 class="kanryoMessage"><?= $procType;?>が完了しました。</h2>
			</div>
		</main>
	</div>
<?= $this->Form->end(); ?>