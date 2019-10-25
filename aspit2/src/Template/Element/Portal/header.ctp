<?= $this->Html->css('Portal/portal_header') ?>
<?= $this->Html->script('Portal/header')  ?>

<div id="Portal_header" class="row bg-whitesmoke first-header"><
	<?php
	$imgPath = $Header_portalSetting['企業ロゴフルパス'] ?: 'Portal/Top/imgaspitlogo.gif';
	$logo = $this->Html->image($imgPath, ['class' => 'image-full'] );
	$topLink = $Header_portalSetting['リンク用URL'] ?: ['controller' => 'top'];
	?>
	<div class="text-right col-md-2 header-middle">
	<?= 
		$this->Html->link(
				$logo
				, $topLink
				,['escapeTitle' => false]
		);
	?>
	</div>
	<div class="col-md-1 msgcenter pointer partition col-slim">
		<a href="<?= $this->Url->build(['controller' => 'top']) ?>">
			<?= $this->Html->image('Portal/Header/parts_1.png') ?>
		</a>
	</div>
	<div class="btn-toolbar col-md-5 toolbar-right" role="toolbar" aria-label="Toolbar with button groups">
		<?php if($Header_menus): ?>
		<div class="col-md-1 nopadding">
			<a href="#foodMenu" class="btn Arrow" data-slide="prev">
				<?= $this->Html->image('Portal/Header/parts_2.png') ?>
			</a>
		</div>
		<div id="foodMenu" class="btn-group carousel slide col-md-10" data-type="multi" data-ride="carousel" aria-label="First group" data-interval="false">
			<div class="carousel-inner menu-car">
				<?php foreach ($Header_menus as $key => $menu): ?>
				<div class="item <?= !($key) ? 'active' : '' ?>">
					<div class="carousel-col">
					<?= 
						$this->Html->link(
								$this->Html->image($menu['ﾒﾆｭｰ画像フルパス'] ?? 'Portal/Header/menu'.($key % 7 +1).'.png')
								, $menu['ﾒﾆｭｰ情報1'] ?: ['controller'=> 'top']
								,['class' => '', 'escapeTitle' => false, ]
						)
					?>
					</div>
				</div>
				<?php endforeach; ?>
			</div>
		</div>
		<div class="col-md-1 nopadding">
			<a href="#foodMenu"  class="btn Arrow" data-slide="next">
				<?= $this->Html->image('Portal/Header/parts_3.png') ?>
			</a>
		</div>
		<?php endif; ?>
	</div>
	<div class="col-md-1 msgcenter pointer partition col-slim">
		<a href="<?= $this->Url->build(['controller' => 'faq']) ?>">
			<?= $this->Html->image('Portal/header/parts_4.png') ?>
		</a>
	</div>
	<div class="col-md-2 header-middle form-group col-slim">
		<?= $this->Form->select('user-select', $Header_userSelect,['class' => 'form-control LogonInf', 'id' => 'HeadUserSelect']) ?>
		<font class="Msg">&nbsp;&nbsp;企業コード：<?= $Header_comCd ?></font>
	</div>
	<div class="col-md-1 header-middle">
		<a class="btn btn-secondary btn-sm pointer" aria-label="Left Align" href="ポータル設定画面(タブ試作2)">
			<span class="glyphicon glyphicon-cog icon-md" aria-hidden="true"></span>設定
		</a>
	</div>
</div>
<div class="row bg-blue"><!-- second-header -->
	<?php if($Header_topMessages ?? false): ?>
	<div id="carousel" class="col-md-12 topmessage carousel slide" data-ride="carousel">
		<div class="carousel-inner">
		<?php foreach ($Header_topMessages as $key => $message): ?>
		<div class="item <?= !($key) ? 'active' : '' ?>" data-slide="next">
			<?= $message['内容1'].$message['内容2'] ?>
		</div>
		<?php endforeach; ?>
		</div>
	</div>
	<?php endif; ?>
</div>
<div class="row bg-deepskyblue">
	<ul class="nav nav-tabs nav-tabs-head header-tab col-md-12">
		<li class="nav-item nav-item-head header-tab-item active" >
			<a class="nav-link" href="#">ホーム</a>
		</li>
	</ul>
</div>
<?= $this->Form->create(false, ['url' => false, 'id' => 'HeadUserSelectForm']); ?>
<?= $this->Form->hidden('strPath', ['value' => $Header_logOffRedirect]); ?>
<?= $this->Form->end(); ?>