<?php
use App\Common\Item\AspitSession;
use Cake\Core\Configure;
use App\Common\Enum\UserType;
use App\Common\Utility\AspitPath;
use App\Common\Enum\Device;
use App\Common\Utility\Portal\LinkConverter;

$arrowItem = '<span class="float-right icon-gray symbol-next"></span>';
$listClassODD = 'list-group Child_ODD';
$listClassEVEN = 'list-group Child_EVEN';
$listOption = [
		'odd' => $listClassODD,
		'even' => $listClassEVEN
];
$ulOption = ['class' => 'list-group'];
$aspitSession = new AspitSession($this->request->session());
?>
<?= $this->html->script('Portal/top/side_menu') ?>
<?php if($portalMenu['quickView']): ?>

<ul class="list">
	<li class="list-item">
		<a class="Parent-header nolink" data-toggle="collapse" href="#qu0" aria-expanded="true" >
			クイックビュー		
			<span class="float-right pointer" aria-expanded="true">
				<?= $this->Html->image('Portal/common/close_white.png', ['style' => 'width:16px;']) ?>
			</span>
		</a>
		<div id="qu0" class="panel-collapse collapse in">
			<?php
				foreach($portalMenu['quickView'] ?? [] as $item){
						$quickView[] = $this->Html->link(
							$item['ﾀｲﾄﾙ'].$arrowItem
							, Configure::read('AspitPortal.rootUrl').LinkConverter::convertParamUrl($item['LinkURL'], 'popup=1')
							, [
									'escapeTitle' => false
									, 'class' => 'firstview-link'
							]);
				}
			?>
			<?= $this->Html->nestedList($quickView??[],$ulOption,$listOption) ?>
		</div>
	</li>
</ul>	
<?php endif; ?>



<?php if($portalMenu['shortcutEnable']): ?>
<ul class="list">
	<li class="list-item">
		<a class="Parent-header" data-toggle="collapse" href="#lg0" aria-expanded="true" >
			<object>
				<?= $this->Html->link(
					'ショートカット'
					,['action' => 'shortcut']
					,['aria-expanded' => 'true','id' => 'shortCut', 'escapeTitle' => false]
				) ?>
			</object>
			<span class="float-right pointer" aria-expanded="true">
				<?= $this->Html->image('Portal/common/close_white.png', ['style' => 'width:16px;']) ?>
			</span>
		</a>
		<div id="lg0" class="panel-collapse collapse in">
			<?php
				foreach($portalMenu['shortcutMenu'] ?? [] as $item){
					if($item['isPopUp'] ?? false){
						$isTimeRecorder = strpos($item ['link'], 'tbf230') !== false;
						$side_shortcutList[] = $this->Form->linkWithForm(
								$item['title'].$arrowItem
								, ['controller'=> 'top', 'action' => 'index']
							,[	
								'escapeTitle' => false
								,'data' => [
										'strPath' => LinkConverter::convertAspUrl($item['link'])
										,'MenuId' => $item['id']
										,'isPost' => $item['isPost']
										],
								'class' => 'popup-form-link',
								'target' => (strpos($item ['link'], 'tbf230') === false) ? 'subWindow' : 'TimeRecorder',
								'data-is-timerecorder' => $isTimeRecorder,
							]
						);
					}else{
						$side_shortcutList[] = $this->Form->postLink(
								$item['title'].$arrowItem
								, ['controller'=> 'top', 'action' => 'index']
								, [
										'escapeTitle' => false
										,'data' => [
												'strPath' => LinkConverter::convertAspUrl($item['link'])
												,'MenuId' => $item['id']
												]
								]);
					}
				}
			?>
			<?= !empty($side_shortcutList) ? $this->Html->nestedList($side_shortcutList,$ulOption,$listOption) : '' ?>
		</div>
	</li>
</ul>

<?php endif; ?>

<?php
$isEven = true;
$oddEvenClass = [
		$listClassODD,
		$listClassEVEN
]
?>


<ul class="list">
	<li class="list-item">
		<a class="Parent-header nolink" aria-expanded="true" id="portalMenu" data-toggle="collapse" href="#lg1">
			ポータルメニュー
			<!--
			<span data-toggle="collapse" href="#lg1" aria-expanded="true" class="float-right glyphicon glyphicon-minus pointer"></span>
			-->
			<span data-toggle="collapse" href="#lg1" class="float-right pointer"><?= $this->Html->image('Portal/common/close_white.png', ['style' => 'width:16px;']) ?></span>
		</a>
		<div id="lg1" class="panel-collapse collapse in">
			<ul class="list-group">
				<li class="list-group <?= $oddEvenClass[$isEven = !$isEven] ?>">
					<a class="Child-header nolink" data-toggle="collapse" href="#list1" aria-expanded="false">
						ASPITからのご案内
						<!--
						<span class="float-right icon-gray glyphicon glyphicon-minus pointer"></span>
						-->
						<span class="float-right pointer"><?= $this->Html->image('Portal/common/開く(グレー).png', ['style' => 'width:16px;']) ?></span>
					</a>
					<div id="list1" class="panel-collapse collapse">
						<ul class="list-group">
							<li class="Child2">
								<?= $this->Html->link(
										'ASPITからの重要なお知らせ<span class="float-right icon-gray symbol-next"></span>'
										,['controller' => 'imp']
										,['escapeTitle' => false]
									) ?>
							</li>
							<li class="Child2">
								<?= $this->Html->link(
										'ASPITからのお知らせ<span class="float-right icon-gray symbol-next"></span>'
										,['controller' => 'inf']
										,['escapeTitle' => false]
									) ?>
							</li>
						</ul>
					</div>
				</li>
				<li class="list-group <?= $oddEvenClass[$isEven = !$isEven] ?>">
					<a href="<?= '/'.AspitPath::getBasePathOfAsp().($aspitSession->logonUserType() == UserType::ASPIT ? '/MNT/default.asp' : '/MNT/passkoushin.asp') ?>">
						会員様個人情報
						<span class="float-right icon-gray symbol-next"></span>
					</a>
				</li>
				<?php if($portalMenu['showBbsInt']): ?>
				<li class="list-group <?= $oddEvenClass[$isEven = !$isEven] ?>">
					<?php
					$badge = ($portalMenu['bbsIntUnRead'] ?? '') ? $this->Form->postTag(
							$portalMenu['bbsIntUnRead']
							, ['controller' => 'bbsInt', 'action' => 'kensaku']
							, ['class' => 'float-right badge badge-pill badge-red' , 'data' => ['apblnSearchChkUnread' => true]]
							, 'span')
					: '' ?>
					<?= $this->Html->link(
							'社内掲示板'.$arrowItem.$badge
							, ['controller' => 'bbsInt']
							, ['escapeTitle' => false]
					); ?>
				</li>
				<?php
				endif;
				if($portalMenu['showBbs']):
				?>
				<li class="list-group <?= $oddEvenClass[$isEven = !$isEven] ?>">
					<?php
					$badge = ($portalMenu['bbsUnRead'] ?? '') ? $this->Form->postTag(
							$portalMenu['bbsUnRead']
							, ['controller' => 'bbs', 'action' => 'kensaku']
							, ['class' => 'float-right badge badge-pill badge-red' , 'data' => ['apblnSearchChkUnread' => true]]
							, 'span')
					: '' ?>
					<?= $this->Html->link(
							'社外掲示板'.$arrowItem.$badge
							, ['controller' => 'bbs']
							, ['escapeTitle' => false]
					); ?>
				</li>
				<?php endif; ?>
				<?php if($portalMenu['useMyMenu']): ?>
				<li class="list-group <?= $oddEvenClass[$isEven = !$isEven] ?>">
					<a href="<?= '/'.AspitPath::getBasePathOfAsp().'/MyMenu/default.asp' ?>">
						マイメニュー
						<span class="float-right icon-gray symbol-next"></span>
					</a>
				</li>
				<?php endif; ?>
				<?php foreach($portalMenu['menuInf'] as $menu): ?>
				<li class="list-group <?= $oddEvenClass[$isEven = !$isEven] ?>">
					<?= $this->Form->postLink(
							$menu['ﾀｲﾄﾙ'].$arrowItem
							, ['controller'=> 'top', 'action' => 'index']
							, [
									'escapeTitle' => false
									,'data' => [
											'strPath' => LinkConverter::convertAspUrl($menu['LinkURL'])
											,'MenuId' => $menu['ﾒﾆｭｰID']
											]
							]); ?>
				</li>
				<?php endforeach; ?>
				<?php if($aspitSession->deviceNumber() == Device::PC): ?>
				<li class="list-group <?= $oddEvenClass[$isEven = !$isEven] ?>">
					<a href="/<?= AspitPath::getBasePathOfAsp()?>/PDL/default.asp">
						ダウンロード
						<span class="float-right icon-gray symbol-next"></span>
					</a>
				</li>
				<?php endif; ?>
				<?php if($portalMenu['useLogonHis']): ?>
				<li class="list-group <?= $oddEvenClass[$isEven = !$isEven] ?>">
					<a href="/<?= AspitPath::getBasePathOfAsp()?>/loginH/default.asp">
						ログオン履歴
						<span class="float-right icon-gray symbol-next"></span>
					</a>
				</li>
				<?php endif; ?>
				<?php if($aspitSession->adminUserType() != UserType::ASPIT): ?>
				<li class="list-group <?= $oddEvenClass[$isEven = !$isEven] ?>">
					<a href="/<?= AspitPath::getBasePathOfAsp()?>/food/tm/tmfk70/default.asp">
						簡単ログオン設定
						<span class="float-right icon-gray symbol-next"></span>
					</a>
				</li>
				<?php endif; ?>
				<?php if(!in_array($aspitSession->logonUserType(), [UserType::SHIIRE, UserType::MAKER])): ?>
				<li class="list-group <?= $oddEvenClass[$isEven = !$isEven] ?>">
					<a href="http://www.kao.co.jp/pro/aspit/index.html" id="EiseiKanri">
						実践　衛生管理の基礎知識
						<span class="float-right icon-gray symbol-next"></span>
					</a>
				</li>
				<?php endif; ?>
				
				<?php if(in_array($aspitSession->logonUserType(), [UserType::ASPIT])): ?>
					<?php if(!$portalMenu['switchingChk']): ?>
					<li class="list-group <?= $oddEvenClass[$isEven = !$isEven] ?>">
						<?= $this->Html->link(
								'企業・ユーザー紐付け設定<span class="float-right icon-gray symbol-next"></span>'
								, ['controller' => 'switching']
								, ['escapeTitle' => false]
						); ?>
					</li>
					<?php endif; ?>
				<?php endif; ?>
			
			</ul>
		</div>
	</li>
</ul>
