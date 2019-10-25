<?php use App\Common\Enum\UserType; 
use App\Common\Item\AspitSession;?>

	<?= $this->Html->css('Portal/common/bootstrap.css'); ?>
	<?= $this->Html->css('Portal/common/bootstrap-theme.min') ?>
	<?= $this->Html->css('Portal/common/bootstrap.offcanvas.min') ?>
	<?= $this->Html->css($program_css) ?>
	
	<?= $this->Html->script('Portal/common/jquery-3.2.1.min') ?>
	<?= $this->Html->script('Portal/common/jquery.easing.1.3') ?>
	<?= $this->Html->script('Portal/common/bootstrap.min.js'); ?>
	<?= $this->Html->script('Portal/common/bootstrap.offcanvas.min') ?>
	<?= $this->Html->script($program_js) ?>
	
	
<?php
$imgPath = $portalSetting['企業ﾛｺﾞﾌｧｲﾙ名ﾌﾙﾊﾟｽ'] ? ['controller' => 'top', 'action' => 'logo'] : 'Portal/common/透過ASPITロゴ.gif';
$topLink = $portalSetting['企業ﾛｺﾞﾘﾝｸ用URL'] ?: $this->Url->build(['controller' => 'top']);	
$logo = $this->Html->image(
		$imgPath, 
		[
				'id' => 'TopLogo'
				, 'class' => 'img-logo'
				, 'data-url' => $topLink
				, 'data-target' => $portalSetting['企業ﾛｺﾞﾘﾝｸ用URL'] ? '_blank': '_parent'
				, 'data-confirm' => !$this->request->getQuery('ptop', false) && empty($portalSetting['企業ﾛｺﾞﾘﾝｸ用URL'])
				, 'data-confirm-name' => 'トップ'
		]
);
?>

<?php
$userSelect = [];
$session = new AspitSession($this->request->session());

if($session->logonUserName()){
	$userSelect['#'] = $session->logonUserId(). ' ' . $session->logonUserName();
}elseif($session->logonUserType() == UserType::ASPIT){
	$userSelect['#'] = $session->logonUserId(). ' ' . 'ASPIT管理者';
}elseif($session->logonUserType() == UserType::TENPO){
	$userSelect['#'] = $session->logonUserId().' '.$session->logonBrcName();
}else{
	$userSelect['#'] = $session->logonUserId();
}

if($session->logonUserType() == UserType::ASPIT){
	$userSelect[] = 
			[
					'value' => '#',
					'text' => '',
					'class' => 'font-weight-bold',
					'disabled' => true
			];
	$userSelect[] = 
			[
					'value' => $this->Url->build(['controller' => 'userLogon']),
					'text' => 'ユーザーログオン',
					'class' => 'text-primary',
					'data-message' => 'ユーザーログオン',
			];
}

if($session->adminUserType() == UserType::ASPIT){
	$userSelect[] = 
			[
					'value' => '#',
					'text' => '',
					'class' => 'font-weight-bold',
					'disabled' => true
			];
	$userSelect[] = [
			'value' => $this->url->build(['prefix' => 'api', 'controller' => 'auth', 'action' => 'userLogoff']),
			'text' => 'ユーザーログオフ',
			'class' => 'text-primary',
			'data-message' => 'ユーザーログオフ',
	];
}


$userSelect[] = 
		[
				'value' => '#',
				'text' => '',
				'class' => 'font-weight-bold',
				'disabled' => true
		];

$userSelect[] = [
		'value' => $this->Url->build(['prefix' => 'api', 'controller' => 'auth', 'action' => 'logoff']),
		'text' => 'ログオフ',
		'class' => 'text-primary',
		'data-message' => 'ログオフ',
];
?>
<table style="width: 100%;">
	<tr>
		<td rowspan="2">
			<?= $logo ?>
		</td>	
		<td rowspan="2" class="text-center">
			<?= $this->Html->image(
					'Portal/common/ホーム.png'
					, [
							'id' => 'MoveHome'
							, 'data-confirm-name' => 'トップ'
							, 'data-confirm' => (int)!$this->request->getQuery('ptop',false)
							, 'data-url' => $this->Url->build(['controller' => 'top'])
					]) ?>
		</td>
		<td rowspan="2">
			<?= $this->Html->image(
					'Portal/common/ご質問.png'
					, [
							'id' => 'PopUpFaq'
							, 'data-url' => $this->Url->build(['controller' => 'faq'])
					]) ?>
		</td>
		<td>
		<?= $this->Form->select(
				'user-select'
				, $userSelect
				,[
						'class' => 'view-only'
						, 'id' => 'HeadUserSelect'
						, 'style' => !$this->request->getQuery( 'ptop',false) ? ' width: 40%' : ''
				]
		) ?>
		</td>
		<?php if($this->request->getQuery( 'ptop',false)): ?>
		<td rowspan="2" style="background: #d33b36; :"></td>
		<?php endif; ?>
	</tr>
	<tr>
		<td class="com-cd">
			<p class="" style="font-size: 8px; margin: 0; padding-left: 4px;">
			企業コード:<?= (new AspitSession($this->request->session()))->logonComCode() ?><br>
			企業名称&nbsp;&nbsp;:<?= h( (new AspitSession($this->request->session()))->logonComName() ) ?>
			</p>
		</td>
	</tr>
</table>


<?= $this->Form->create(false, ['url' => false, 'id' => 'HeadUserSelectForm', 'target' => '_parent']); ?>
<?= $this->Form->hidden('strPath', ['value' => $logOffRedirect]); ?>
<?= $this->Form->end(); ?>