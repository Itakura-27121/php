<?php
use Cake\Utility\Hash;
use App\Common\Enum\UserType;
use App\Common\Item\AspitSession;

echo $this->Html->script('Portal/BBS/side_menu.js');
$aspitSession = new AspitSession($this->request->session());
$arrowItem = '<span class="float-right icon-gray symbol-next"></span>';
/**
 * 社内掲示板asideﾒﾆｭｰを返すエレメント
 */
?>
<ul class="list">
	<li class="list-item">
		<?php
			$data['hidPhase'] = 0;
			$data['apintCategoryCd'] = 0;
			echo $this->Form->postLink('社内掲示板トップページ',
											["controller" => "BbsInt",
											 "action" => "index"],
											["data" => $data,
											 "class" => "Top-header Top-header-only",
											 "target" => "_top"]);
		?>
	</li>
</ul>
<?php if(in_array($aspitSession->logonUserType(), [UserType::SHIIRE, UserType::HONBU ])): ?>
<ul class="list">
	<li class="list-item">
		<a class="Parent-header nolink" data-toggle="collapse" href="#lg0" aria-expanded="true" >
			マスタメンテ
			<span class="float-right pointer">
				<img src="<?= $this->request->webroot; ?>img/Portal/common/close_white.png" style="width:16px;">
			</span>
		</a>
		<div id="lg0" class="panel-collapse collapse in">
			<ul class="list-group">
				<li class="list-group Child_ODD">
				<?= $this->Html->link('掲示板カテゴリマスタ<span class="float-right icon-gray symbol-next"></span>',
													["controller" => "BbsInt",
													 "action" => "categoryTop"],
													[
													 "target" => "_top",
													 "escapeTitle" => false
													]); ?>
				</li>
				<li class="list-group Child_EVEN Child_LAST">
				<?= $this->Html->link('掲示板マスタ<span class="float-right icon-gray symbol-next"></span>',
													["controller" => "BbsInt",
													 "action" => "masterTop"],
													[
													 "target" => "_top",
													 "escapeTitle" => false
													]); ?>
				</li>
			</ul>
		</div>
	</li>
</ul>
<?php endif; ?>

<?php if(in_array($aspitSession->logonUserType(), [UserType::HONBU, UserType::TENPO ])): ?>
<ul class="list">
	<li class="list-item">
		<?php
			echo $this->Html->link('トップメッセージ<span class="float-right text-white symbol-next"></span>',
											["controller" => "TopMessage",
											 "action" => "index"],
											[
											 "class" => "TopMessage-header Top-header-only",
											 "target" => "_top",
											 "escapeTitle" => false
											]);
		?>
	</li>
</ul>
<?php endif; ?>
<?php if(!empty($categoryAsideList)): ?>
<ul class="list">
	<?php $i = 0;?>
	<?php foreach($categoryAsideList as $key => $category ): ?>
		<?php $i++; ?>
	<li class="list-item">
		<a class="Parent-header" data-toggle="collapse" href="#lg<?= $i;?>" aria-expanded="true" >
			<object>
				<?php
					// 掲示板ｶﾃｺﾞﾘで絞り込み
					echo $this->Form->postLink($category['掲示板カテゴリ名称'],
													 ["controller" => "BbsInt",
													 "action" => "index"],
													 ["data" => $category,
													 "target" => "_top",
													 "aria-expanded" => "true",
													 "escapeTitle" => false
													]);
				?>
			</object>
			<span class="float-right pointer" aria-expanded="true">
				<?= $this->Html->image('Portal/common/閉じる(ホワイト).png', ['style' => 'width:16px;']) ?>
			</span>
		</a>
		<div id="lg<?= $i;?>" class="panel-collapse collapse in">
			<ul class="list-group">
				<?php foreach($masterAsideList as $k => $masterLoop ): ?>
					<?php $number = 0; ?>
					<?php foreach($masterLoop as $num => $master): ?>
						<?php if($master['apintBbsCd'] && $category['apintCategoryCd'] == $master['apintCategoryCd']): ?>
							<?php
								$number++;
								$child = ($number % 2 == 0) ? " Child_EVEN" : " Child_ODD";
								$childLast = ($master == end($masterLoop)) ? " Child_LAST" : "";
							?>
							<li class="<?= $child. $childLast; ?>">
							<?php
								$badge = "";
								if($master['全未読総数'] > 0){
									//$master['apblnSearchChkUnread'] = 1;
									$badge = $this->Form->postTag($master['全未読総数'],
													["controller" => "BbsInt",
													"action" => "kensaku"],
													["data" =>
														['apblnSearchChkUnread' => 1] + $master,
													'class' => 'float-right badge badge-pill badge-red',
													"target" => "_top",
													"escapeTitle" => false],
													'span' );
								}
								echo $this->Form->postLink($master['掲示板名称'].$arrowItem.$badge,
										["controller" => "BbsInt",
												"action" => "kensaku"],
										['data' => $master,
												"target" => "_top",
												"escapeTitle" => false
										]);
							?>
							</li>
						<?php endif; ?>
					<?php endforeach; ?>
				<?php endforeach; ?>
			</ul>
		</div>
	</li>
	<?php endforeach; ?>
</ul>
<?php endif; ?>