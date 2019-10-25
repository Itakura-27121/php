
	<header class="row">
		<!-- ダミー用・ヘッダ -->
	</header>
	<div class="row box">
		<main class="col-md-12">
			<div id="commandContainer" class="flexbox-space-between">
				<ul id="commandAreaLeft" class="flexbox-flex-start">
				<?php if($data['hidPhase'] != 3): ?>
					<?= $this->Form->postTag(
							$data['procType'].'したヘルプを編集'
							,[
									'controller' => 'faq',
									'action' => 'toukou'
							]
							,[
									'data' => ['hidToukouNo' => $data['hidToukouNo'], 'hidPhase' => 2]
									,'class' =>'text-button command-button2'
									, 'id' => 'commandKaikakeShogo' 									
							]
							,'li'); ?>
				<?php endif; ?>
				</ul>
				<ul id="commandAreaRight" class="flexbox-flex-start">
					<li id="Close" class="text-button command-button" onclick="if(window.opener.document.getElementById('searchFaq') != null){ window.opener.document.getElementById('searchFaq').submit();}top.window.open('about:blank','_self').close();">閉じる</li>
				</ul>
			</div>
			<div class="row">
				<div class="col-md-12">
					<h3>ヘルプ　<?=$data['procType']?>完了</h3>
				</div>
			</div>
			<br />
			<div class="row text-center">
				<h2 class="kanryoMessage"><?=$data['procType']?>が完了しました。</h2>
			</div>
		</main>
	</div>
