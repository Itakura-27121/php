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
}elseif($session->logonUserType() == UserType::SHIIRE){
	if($session->logonBrcCode()){
		$userSelect['#'] = $session->logonUserId().' '.$session->logonBrcName();
	}else{
		$userSelect['#'] = $session->logonUserId().' '.$session->logonComName();
	}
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
			
	if(!$switchingUserState){
		$userSelect[] = [
				'value' => $this->url->build(['prefix' => 'api', 'controller' => 'auth', 'action' => 'userLogoff']),
				'text' => 'ユーザーログオフ',
				'class' => 'text-primary',
				'data-message' => 'ユーザーログオフ',
		];
	}
}


$userSelect[] = 
		[
				'value' => '#',
				'text' => '',
				'class' => 'font-weight-bold',
				'disabled' => true
		];


foreach($switchingUserList as $value){

	if($value['ユーザ名']){

		$userSelect[] = [
				'value'  => $this->Url->build(['controller' => 'top']),
				'text' => $value['切替先ﾕｰｻﾞID'].' '.($value['ユーザ名'] ?? ''),
				'class' => 'text-primary',
				'data-user-name' => $value['ユーザ名'], 
				'data-kigyo-cd' => $value['切替先企業CD'], 
				'data-user-id' => $value['切替先ﾕｰｻﾞID'], 
				'data-kubun' => $value['切替先利用者区分'], 
				'data-is-swhitch' => 'isSwhitch',
				'data-url' => $this->Url->build(['action' => 'ajaxSwitchingChk'])
		];

	}elseif($value['切替先利用者区分'] == 4){
		$userSelect[] = [
				'value'  => $this->Url->build(['controller' => 'top']),
				'text' => $value['切替先ﾕｰｻﾞID'].' '.($value['店舗名称'] ?? ''),
				'class' => 'text-primary',
				'data-user-name' => $value['ユーザ名'], 
				'data-kigyo-cd' => $value['切替先企業CD'], 
				'data-user-id' => $value['切替先ﾕｰｻﾞID'], 
				'data-kubun' => $value['切替先利用者区分'], 
				'data-is-swhitch' => 'isSwhitch',
				'data-url' => $this->Url->build(['action' => 'ajaxSwitchingChk'])
		];
	}elseif($value['切替先利用者区分'] == 2 && $value['店舗名称'] <> ''){
		$userSelect[] = [
				'value'  => $this->Url->build(['controller' => 'top']),
				'text' => $value['切替先ﾕｰｻﾞID'].' '.($value['店舗名称'] ?? ''),
				'class' => 'text-primary',
				'data-user-name' => $value['ユーザ名'], 
				'data-kigyo-cd' => $value['切替先企業CD'], 
				'data-user-id' => $value['切替先ﾕｰｻﾞID'], 
				'data-kubun' => $value['切替先利用者区分'], 
				'data-is-swhitch' => 'isSwhitch',
				'data-url' => $this->Url->build(['action' => 'ajaxSwitchingChk'])
		];
	}elseif($value['切替先利用者区分'] == 2 && $value['店舗名称'] == ''){
		$userSelect[] = [
				'value' => $this->Url->build(['controller' => 'top']),
				'text' => $value['切替先ﾕｰｻﾞID'].' '.($value['仕入先名'] ?? ''),
				'class' => 'text-primary',
				'data-user-name' => $value['ユーザ名'], 
				'data-kigyo-cd' => $value['切替先企業CD'], 
				'data-user-id' => $value['切替先ﾕｰｻﾞID'], 
				'data-kubun' => $value['切替先利用者区分'], 
				'data-is-swhitch' => 'isSwhitch',
				'data-url' => $this->Url->build(['action' => 'ajaxSwitchingChk'])
				
		];
	}else{
		$userSelect[] = [
				'value' => $this->Url->build(['controller' => 'top']),
				'text' => $value['切替先ﾕｰｻﾞID'],
				'class' => 'text-primary',
				'data-user-name' => $value['ユーザ名'], 
				'data-kigyo-cd' => $value['切替先企業CD'], 
				'data-user-id' => $value['切替先ﾕｰｻﾞID'], 
				'data-kubun' => $value['切替先利用者区分'], 
				'data-is-swhitch' => 'isSwhitch',
				'data-url' => $this->Url->build(['action' => 'ajaxSwitchingChk'])
		];

	}


}


if($switchingUserState){
	$userSelect[] = [
			'value' => $this->Url->build(['controller' => 'top']),
			'text' => 'ユーザースイッチング終了',
			'class' => 'text-primary',
			'data-is-swhitch-end' => 'isSwhitchEnd',
			'data-message' => 'ユーザースイッチング終了',
			'data-url' => $this->Url->build(['action' => 'ajaxSwitchingEnd'])
	];
}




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
<?= $this->Form->hidden('kigyoCd', ['id' => 'kigyoCd', 'value' =>'' ]); ?>
<?= $this->Form->hidden('userId', ['id' => 'userId', 'value' =>'' ]); ?>
<?= $this->Form->hidden('kubun', ['id' => 'kubun', 'value' =>'' ]); ?>
<?= $this->Form->end(); ?>