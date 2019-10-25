<?php use App\Common\Enum\Device;
use App\Common\Item\AspitSession;

	$aspitSession = new AspitSession($this->request->session());
?>

<div id="mainAreaContainer with-container-fluid">
	<div>
		<div id="commandContainer" class="flexbox-space-between">
			<ul id="commandAreaLeft" class="flexbox-flex-start">
			</ul>
			<ul id="commandAreaRight" class="flexbox-flex-end">
				<!--コマンドリスト（右側）-->
				<li class="text-button command-button update-button" data-action="<?= $this->Url->build(['controller' => 'top', 'action' => 'shortcut']) ?>">更新</li>
			</ul>
		</div>
	</div>
	<div class="col-md-12">
		<h4 class="title-main">ショートカット設定</h4>
		<div class="title-sub">
			<span>ショートカットに表示する機能と並び順を設定することができます。</span>
		</div>

		<div class="row select-container">
			<section id="SelectedMenu" class="sortable col-md-12 col-sm-12">
				<div class="box box-head  text-center">
					<h5 class="">ショートカット設定済み機能</h5>
				</div>
			<?=$this->Form->create(null,
								["name" => "frmShortcut",
								 "id" => "frmShortcut",
								 "type" => "post",
								 "target" => "dummy_frame"]);?>
				<?=$this->Form->hidden("delFlag", ["value" => $data['delFlag']]);?>
				<?=$this->Form->hidden("resultMessage", ["value" => $resultMessage]);?>
				<ul id="sortable1" class="sortable">
					<li class="box-dashed replace-button icon-replace" name="space-top" data-list="top">
						ここに差し込むことができます<span class="glyphicon glyphicon-arrow-left" aria-hidden="true"></span>
					</li>
				<?php
				$counter3=1;
				foreach ($shortcutList as $shortcut):
				?>
					<li class="box-radius bg-white add-button select-button" name="list<?=$counter3?>"><?= h($shortcut['ﾀｲﾄﾙ']) ?>
						<?php
						if ($shortcut['PC専用'] == '1') {
						?>
						<?= $this->Html->image('portal/common/no40.png',['class' => 'pconly', 'alt' => 'PC専用']) ?>
						<?php
						}
						?>
						<span class="glyphicon glyphicon-plus-sign icon-plus add" aria-hidden="true"></span>
						<span class="glyphicon glyphicon-resize-vertical icon-sort select" aria-hidden="true"></span>
						<span class="glyphicon glyphicon-minus-sign icon-minus remove-button" aria-hidden="true"></span>
						<?=$this->Form->hidden("arr_menuId[]", ["value" => $shortcut["ﾒﾆｭｰID"]]);?>
						<?=$this->Form->hidden("arr_submenuId[]", ["value" => $shortcut["ｻﾌﾞﾒﾆｭｰID"]]);?>
						<?=$this->Form->hidden("arr_linkUrl[]", ["value" => $shortcut["LinkURL"]]);?>
						<?=$this->Form->hidden("arr_dispNum[]", ["value" => $shortcut["表示順位"]]);?>
					</li>
					<li class="box-dashed replace-button icon-replace" name="space-list<?=$counter3?>" data-list="list<?=$counter3?>">
						ここに差し込むことができます<span class="glyphicon glyphicon-arrow-left" aria-hidden="true"></span>
					</li>
				<?php
					$arr[] = ["GPID" => $shortcut['GPID'],
							  "ﾒﾆｭｰID" => $shortcut['ﾒﾆｭｰID'],
							  "ｻﾌﾞﾒﾆｭｰID" => $shortcut['ｻﾌﾞﾒﾆｭｰID'],
							  "表示順位" => $shortcut['表示順位'],
							  "LinkURL" => $shortcut['LinkURL'],
							  "counter" => $counter3];
					$counter3++;
				endforeach;
				?>
				</ul>
			<?=$this->Form->end();?>

			</section>
			<section id="AllMenu" class="sortable col-md-12 col-sm-12">
				<div class="box box-head text-center">
					<h5>メニュー一覧</h5>
				</div>
		<?php
		$old_menuid = '';
		$counter=1;
		$counter2=$counter3;
		foreach ($menuList as $menu):
			if (isset($arr)) {
				$matcher = $this->arrayLookup($arr, $menu, "GPID,ﾒﾆｭｰID,ｻﾌﾞﾒﾆｭｰID,表示順位");
				if ($matcher == "") {
					$disabled = "";
					$counter4 = $counter2;
				} else {
					$disabled = " disabled";
					$counter4 = $matcher['counter'];
				}
			} else {
				$disabled = "";
				$counter4=$counter2;
			}
			if ($old_menuid != $menu['ﾒﾆｭｰID']) {
				if ($old_menuid != '') {
		?>
					</ul>
				</div>
		<?php
				}
		?>
				<div class="box-radius box-category bg-categoryHeader" data-toggle="collapse"  href="#collapse<?=$counter?>">
					<?= $this->Html->image('Portal/s_icon/'.$menu['ｱｲｺﾝ画像']) ?>&nbsp<?= h($menu['ﾒﾆｭｰ名']) ?>
				</div>
				<div id="collapse<?=$counter?>" class="panel-collapse collapse in">
					<ul id="sortable2" class="sortable-menu-list">
		<?php
				$old_menuid = $menu['ﾒﾆｭｰID'];
				$counter++;
			}
		?>
						<li class="box-radius bg-white<?=$disabled?> add-button select-button" name="list<?=$counter4?>"><?= h($menu['ﾀｲﾄﾙ']) ?>
							<?php
							if ($menu['PC専用'] == '1') {
							?>
							<?= $this->Html->image('portal/common/no40.png',['class' => 'pconly', 'alt' => 'PC専用']) ?>
							<?php
							}
							?>
							<span class="glyphicon glyphicon-plus-sign icon-plus add" aria-hidden="true"></span>
							<span class="glyphicon glyphicon-resize-vertical icon-sort select" aria-hidden="true"></span>
							<span class="glyphicon glyphicon-minus-sign icon-minus remove-button" aria-hidden="true"></span>
							<?=$this->Form->hidden("arr_menuId[]", ["value" => $menu["ﾒﾆｭｰID"]]);?>
							<?=$this->Form->hidden("arr_submenuId[]", ["value" => $menu["ｻﾌﾞﾒﾆｭｰID"]]);?>
							<?=$this->Form->hidden("arr_linkUrl[]", ["value" => $menu["LinkURL"]]);?>
							<?=$this->Form->hidden("arr_dispNum[]", ["value" => $menu["表示順位"]]);?>
						</li>
		<?php
			$counter2++;
		endforeach;
		?>
					</ul>
				</div>
			</section>
		</div>
	</div>
</div>

<iframe class="iframe" name='dummy_frame' style="display:none"></iframe>
<form action="<?= $this->Url->build(['action' => 'index']) ?>" method="GET" id="formPortalTop"></form>
<?= $this->Html->image('Portal/icon/pageTop.png', ['id' => 'idScrollBlock', 'title' => '画面の上部にスクロール']) ?>
