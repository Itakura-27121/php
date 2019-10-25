<?php
use Cake\Utility\Hash;
use App\Common\Enum\UserType;
use App\Common\Item\AspitSession;

echo $this->Html->script('Portal/BBS/side_menu.js');
$aspitSession = new AspitSession($this->request->session());
$arrowItem = '<span class="float-right icon-gray symbol-next"></span>';
/**
 * 社外掲示板asideﾒﾆｭｰを返すエレメント
 */
?>
<ul class="list">
	<li class="list-item">
		<?php
			echo $this->Form->postLink('社外掲示板トップページ',
											["controller" => "Bbs",
											 "action" => "index"],
											["class" => "Top-header Top-header-only",
											 "target" => "_top"]);
		?>
	</li>
</ul>
<ul class="list">
<?php if(!in_array($aspitSession->logonUserType(), [UserType::ASPIT])): ?>
	<?php if(!empty($bbsMenu['自投稿'])): ?>
	<li class="list-item">
		<a class="Parent-header nolink" data-toggle="collapse" href="#lg1" aria-expanded="true">
			自投稿
			<span class="float-right">
				<img src="<?= $this->request->webroot; ?>img/Portal/common/close_white.png" style="width:16px;">
			</span>
		</a>
		<div id="lg1" class="panel-collapse collapse in">
			<ul class="list-group">
				<li class="list-group Child_ODD Child_LAST">
				<?php
					// バッジ
					$badge = "";
					if($bbsMenu['自投稿']['未読総数'] > 0){

						$badge = $this->Form->postTag($bbsMenu['自投稿']['未読総数'],
													["controller" => "Bbs",
													 "action" => "kensaku"],
													["data" =>
														['apblnChkJitoukou' => 1,
														 'apblnSearchChkUnread' => 1,
														 'hidToukouCdCsv' => $bbsMenu['自投稿']['hidToukouCdCsv']
														],
													 "class" => "float-right badge badge-pill badge-red",
													 "target" => "_top",
													 "escapeTitle" => false],
													 "span");
					}
				?>
				<?php
					// 自投稿リンク
					echo $this->Form->postLink('自投稿'.$arrowItem. $badge,
													["controller" => "Bbs",
													 "action" => "kensaku"],
													["data" =>
														['apblnChkJitoukou' => 1,
														 'hidToukouCdCsv' => $bbsMenu['自投稿']['hidToukouCdCsv']
														],
													 "target" => "_top",
													 "escapeTitle" => false]);
				?>
				</li>
			</ul>
		</div>
	</li>
	<?php endif;?>
<?php endif; ?>

<?php if(in_array($aspitSession->logonUserType(), [UserType::HONBU, UserType::TENPO])): ?>
	<?php if(!empty($bbsMenu['仕入先'])): ?>
	<li class="list-item">
		<a class="Parent-header nolink" data-toggle="collapse" href="#lg6" aria-expanded="true">
			仕入先
			<span  class="float-right pointer" aria-expanded="true">
				<img src="<?= $this->request->webroot; ?>img/Portal/common/close_white.png" style="width:16px;">
			</span>
		</a>
		<div id="lg6" class="panel-collapse collapse in">
			<ul class="list-group">
				<li class="Child_ODD Child_LAST">
				<?php
					// バッジ
					$badge = "";
					if($bbsMenu['仕入先']['未読総数'] > 0){
						$badge = $this->Form->postTag($bbsMenu['仕入先']['未読総数'],
													["controller" => "Bbs",
													 "action" => "kensaku"],
													["data" =>
														['apblnChkShiiresaki' => 1,
														 'apblnSearchChkUnread' => 1,
														 'hidToukouCdCsv' => $bbsMenu['仕入先']['hidToukouCdCsv']],
													 "class" => "float-right badge badge-pill badge-red",
													 "target" => "_top",
													 "escapeTitle" => false],
													 "span");
					}
				?>
				<?php
					// 仕入先リンク
					echo $this->Form->postLink('仕入先様からのメッセージ'.$arrowItem. $badge,
													["controller" => "Bbs",
													 "action" => "kensaku"],
													["data" => ['apblnChkShiiresaki' => 1,
																'hidToukouCdCsv' => $bbsMenu['仕入先']['hidToukouCdCsv']],
													 "target" => "_top",
													 "escapeTitle" => false]);
				?>
				</li>
			</ul>
		</div>
	</li>
	<?php endif; ?>
	<?php if(!empty($bbsMenu['FC企業'])): ?>
	<li class="list-item">
		<a class="Parent-header nolink" data-toggle="collapse" href="#lg5" aria-expanded="true">
			FC企業
			<span class="float-right" aria-expanded="true">
				<img src="<?= $this->request->webroot; ?>img/Portal/common/close_white.png" style="width:16px;">
			</span>
		</a>
		<div id="lg5" class="panel-collapse collapse in">
			<ul class="list-group">
				<li class="Child_ODD Child_LAST">
				<?php
					// バッジ
					$badge = "";
					if($bbsMenu['FC企業']['未読総数'] > 0){
						$badge = $this->Form->postTag($bbsMenu['FC企業']['未読総数'],
													["controller" => "Bbs",
													 "action" => "kensaku"],
													["data" =>
														['apblnChkFc' => 1,
														 'apblnSearchChkUnread' => 1,
														 'hidToukouCdCsv' => $bbsMenu['FC企業']['hidToukouCdCsv']],
													"class" => "float-right badge badge-pill badge-red",
													 "target" => "_top",
													 "escapeTitle" => false],
													 "span");
					}
				?>
				<?php
					// FC企業リンク
					echo $this->Form->postLink('FC企業様からのメッセージ'.$arrowItem. $badge,
													["controller" => "Bbs",
													 "action" => "kensaku"],
													["data" =>
															['apblnChkFc' => 1,
															 'hidToukouCdCsv' => $bbsMenu['FC企業']['hidToukouCdCsv'] ],
													 "target" => "_top",
													 "escapeTitle" => false]);
				?>
				</li>
			</ul>
		</div>
	</li>
	<?php endif; ?>
<?php endif; ?>
<?php if(in_array($aspitSession->logonUserType(), [UserType::SHIIRE])): ?>
	<?php if(!empty($bbsMenu['外食企業'])): ?>
	<li class="list-item">
		<a class="Parent-header nolink" data-toggle="collapse" href="#lg3" aria-expanded="true">
			外食企業
			<span class="float-right pointer" aria-expanded="true">
				<img src="<?= $this->request->webroot; ?>img/Portal/common/close_white.png" style="width:16px;">
			</span>
		</a>
		<div id="lg3" class="panel-collapse collapse in">
			<ul class="list-group">
				<li class="Child_ODD Child_LAST">
				<?php
					// バッジ
					$badge = "";
					if($bbsMenu['外食企業']['未読総数'] > 0){
						$badge = $this->Form->postTag($bbsMenu['外食企業']['未読総数'],
													["controller" => "Bbs",
													 "action" => "kensaku"],
													["data" =>
														['apblnChkGaishoku' => 1,
														 'apblnSearchChkUnread' => 1,
														 'hidToukouCdCsv' => $bbsMenu['外食企業']['hidToukouCdCsv'] ],
													 "class" => "float-right badge badge-pill badge-red",
													 "target" => "_top",
													 "escapeTitle" => false],
													 "span");
					}
				?>
				<?php
					// 外食企業リンク
					echo $this->Form->postLink('外食企業様からのメッセージ'.$arrowItem. $badge,
													["controller" => "Bbs",
													 "action" => "kensaku"],
													["data" => ['apblnChkGaishoku' => 1,
																'hidToukouCdCsv' => $bbsMenu['外食企業']['hidToukouCdCsv'] ],
													 "target" => "_top",
													 "escapeTitle" => false]);
				?>
				</li>
			</ul>
		</div>
	</li>
	<?php endif; ?>
	<?php if(!empty($bbsMenu['メーカー'])): ?>
	<li class="list-item">
		<a class="Parent-header nolink" data-toggle="collapse" href="#lg4" aria-expanded="true">
			メーカー
			<span class="float-right pointer" aria-expanded="true">
				<img src="<?= $this->request->webroot; ?>img/Portal/common/close_white.png" style="width:16px;">
			</span>
		</a>
		<div id="lg4" class="panel-collapse collapse in">
			<ul class="list-group">
				<li class="Child_ODD Child_LAST">
				<?php
					// バッジ
					$badge = "";
					if($bbsMenu['メーカー']['未読総数'] > 0){
						$badge = $this->Form->postTag($bbsMenu['メーカー']['未読総数'],
													["controller" => "Bbs",
													 "action" => "kensaku"],
													["data" =>
														['apblnChkMaker' => 1,
														 'apblnSearchChkUnread' => 1,
														 'hidToukouCdCsv' => $bbsMenu['メーカー']['hidToukouCdCsv'] ],
													 "class" => "float-right badge badge-pill badge-red",
													 "target" => "_top",
													 "escapeTitle" => false],
													 "span");
					}
				?>
				<?php
					// メーカーリンク
					echo $this->Form->postLink('メーカー様からのメッセージ'.$arrowItem. $badge,
													["controller" => "Bbs",
													 "action" => "kensaku"],
													["data" => ['apblnChkMaker' => 1,
																'hidToukouCdCsv' => $bbsMenu['メーカー']['hidToukouCdCsv'] ],
													 "target" => "_top",
													 "escapeTitle" => false]);
				?>
				</li>
			</ul>
		</div>
	</li>
	<?php endif; ?>
<?php endif; ?>
<?php if(in_array($aspitSession->logonUserType(), [UserType::MAKER])): ?>
	<?php if(!empty($bbsMenu['取引先'])): ?>
	<li class="list-item">
		<a class="Parent-header nolink"  data-toggle="collapse" href="#lg2" aria-expanded="true">
			取引先
			<span class="float-right pointer">
				<img src="<?= $this->request->webroot; ?>img/Portal/common/close_white.png" style="width:16px;">
			</span>
		</a>
		<div id="lg2" class="panel-collapse collapse in">
			<ul class="list-group">
				<li class="Child_ODD Child_LAST">
				<?php
					// バッジ
					$badge = "";
					if($bbsMenu['取引先']['未読総数'] > 0){
						$badge = $this->Form->postTag($bbsMenu['取引先']['未読総数'],
													["controller" => "Bbs",
													 "action" => "kensaku"],
													["data" =>
														['apblnChkTorihikisaki' => 1,
														 'apblnSearchChkUnread' => 1,
														 'hidToukouCdCsv' => $bbsMenu['取引先']['hidToukouCdCsv']],
													 "class" => "float-right badge badge-pill badge-red",
													 "target" => "_top",
													 "escapeTitle" => false],
													 "span");
					}
				?>
				<?php
					// 取引先リンク
					echo $this->Form->postLink('取引先様からのメッセージ'.$arrowItem. $badge,
													["controller" => "Bbs",
													 "action" => "kensaku"],
													["data" => ['apblnChkTorihikisaki' => 1,
																'hidToukouCdCsv' => $bbsMenu['取引先']['hidToukouCdCsv'] ],
													 "target" => "_top",
													 "escapeTitle" => false]);
				?>
				</li>
			</ul>
		</div>
	</li>
	<?php endif; ?>
<?php endif; ?>
</ul>