<?php use App\Common\Enum\UserType; ?>

<?= $this->Html->css('Portal/portal_header') ?>
<?= $this->Html->script('Portal/header')  ?>
<?php
$imgPath = $Header_portalSetting['企業ロゴフルパス'] ?: 'Portal/Top/imgaspitlogo.gif';
$logo = $this->Html->image($imgPath, ['class' => 'image-full img-responsive'] );
$topLink = $Header_portalSetting['リンク用URL'] ?: ['controller' => 'top'];
?>
<nav class="navbar navbar-fixed-top">
	<div class="navbar-header width100">
		<div class="row">
			<div class="navbar-brand width80" href="#">
				<div class="col-xs-3">
					<?= 
						$this->Html->link(
								$logo
								, $topLink
								,['class' => 'header-logo', 'escapeTitle' => false]
						);
					?>
				</div>
				<div class="col-xs-2">
					<?= 
						$this->Html->link(
								''
								, ['controller' => 'top']
								,['class' => 'glyphicon glyphicon-home icon-lg text-gray', 'escapeTitle' => false]
						);
					?>
				</div>
				<div class="col-xs-2">
					<?= $this->Html->tag('span', '', ['class' => 'glyphicon glyphicon-question-sign icon-lg text-gray']) ?>
				</div>
				<div class="col-xs-5 nopadding-margin" style="bottom: 10px">
					<?= $this->Form->select('user-select', $Header_userSelect,['class' => 'form-control  font-weight-bold input-sm LogonInf LogonInf', 'id' => 'HeadUserSelect']) ?>
					<p class="text-center" style="font-size: 12px">企業コード:<?= $Header_comCd ?></p>
				</div>
			</div>

			<button type="button" class="navbar-toggle btn-xs offcanvas-toggle pull-right bg-lightgrey" data-toggle="offcanvas" data-target="#js-bootstrap-offcanvas">
				<span>
					<span class="icon-bar"></span>
					<span class="icon-bar"></span>
					<span class="icon-bar"></span>
				</span>
			</button>
		</div>

		<div class="navbar-offcanvas navbar-offcanvas-touch navbar-offcanvas-right" id="js-bootstrap-offcanvas">
			<div class="row bg-primary">
				<h4 class="text-center text-white"><strong>ポータルトップメニュー</strong></h4>
			</div>
			<ul class="nav navbar-nav">
				<?php $Header_kozin = 
					$this->isUserType(UserType::ASPIT) ? ['../MNT/default.asp', '会員情報一覧画面を表示します'] : ['../MNT/passkoushin.asp', 'パスワード変更画面を表示します'] ?>
				<li><?= $this->Html->link('会員様個人情報', $Header_kozin[0], ['title' => $Header_kozin[1]]) ?></li>
				<?php if($Header_useLogonHistry): ?>
				<li><?= $this->Html->link('ログオン履歴', '../loginH/default.asp', ['title' => 'ログオン履歴一覧画面を表示します'])?></li>
				<?php endif; ?>
				<?php if(!$this->isUserType(UserType::ASPIT)): ?>
				<li><?= $this->Html->link('簡単ログオン設定', '../food/tm/tmfk70/default.asp', ['title' => '簡単ログオン設定']) ?></li>
				<?php endif; ?>
				<?php if($this->isUserType(UserType::MAKER,UserType::SHIIRE)): ?>
				<li><a href="http://www.kao.co.jp/pro/aspit/index.html" title="衛生管理情報サービス">実践&emsp;衛生管理の基礎知識</a></li>
				<?php endif; ?>
				
				<li><?= $this->Html->link('ポータル設定','',['title' => '']) ?></li>
			</ul>
		</div>
	</div>
</nav>
<?= $this->Form->create(false, ['url' => false, 'id' => 'HeadUserSelectForm']); ?>
<?= $this->Form->hidden('strPath', ['value' => $Header_logOffRedirect]); ?>
<?= $this->Form->end(); ?>