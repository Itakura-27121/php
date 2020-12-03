<?php
use App\Common\Enum\UserType;
use App\Common\Item\AspitSession;
use App\Common\Utility\Portal\LinkConverter;
use Cake\Controller\Controller;
use Cake\Core\Configure;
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
					'value' => $this->Url->build(['controller' => 'userlogon']),
					'text' => 'ユーザーログオン',
					'class' => 'text-primary',
					'data-message' => 'ユーザーログオンページへ移動',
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
		'value' => $this->url->build(['prefix' => 'api', 'controller' => 'auth', 'action' => 'logoff']),
		'text' => 'ログオフ',
		'class' => 'text-primary',
		'data-message' => 'ログオフ',
];

if($useMyMenu ?? false){
	$myMenu = [
			'ﾒﾆｭｰ名' => 'マイメニュー'
			,'ﾒﾆｭｰ情報1' => '/'.Configure::read('Aspit.path.base.asp').'/food/menu/default.asp?MenuID=MyMenu'
			,'ｱｲｺﾝ画像' => $myMenuImage
	];
	array_unshift($menus, $myMenu);
}


$makeIBSpan = function($text){
	return $this->Html->tag('span', $text, ['style' => 'display: inline-block; margin-right:2px']);
}
?>
<!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="utf-8">
<meta http-equiv="X-UA-Compatible" content="IE=edge">
<meta name="viewport" content="width=device-width,initial-scale=1">

 <?= $this->Html->meta(['link' => '/img/icon/Favicon_apple.png', 'rel' => 'apple-touch-icon', 'type' => 'image/png']) . PHP_EOL; ?>
 <?= $this->Html->meta('favicon.ico', '/img/icon/Favicon_default.ico', ['type' => 'icon']) . PHP_EOL; ?>

<title><?= h( $browserTitle ) ?></title>
<!-- システム共通CSS -->
<?= $this->Html->css('Portal/common/bootstrap'); ?>
<?= $this->Html->css('Portal/common/ss_common'); ?>
<?= $this->Html->css('Portal/common/ss_header'); ?>

<?= $this->Html->css('Portal/top'); ?>

<?= $this->Html->css('Portal/portal_header') ?>


<?= $this->Html->script('lib/jquery-2.1.0.min.js'); ?>

<?= $this->Html->script('Portal/common/js_common.js'); ?>

<?= $this->Html->script('Portal/common/bootstrap.min.js'); ?>
<?= $this->Html->script($program_js) ?>

</head>

<body>
	<div>
		<table style="table-layout: fixed; width: 1220px; height: 70px; margin-top: 0px; padding-top: 0px;">
			<tbody>
				<tr>
					<td style="width: 200px; text-align: center;">
					<?php if($this->request->getQuery("isViewLogon", false)) : ?>
						<?php
						$topText = $makeIBSpan($session->workComName()) . $makeIBSpan($session->workBrcName()) . $makeIBSpan('でログオン中');
						$topLink = $portalSetting['企業ﾛｺﾞﾘﾝｸ用URL'] ?: ['controller' => 'top'];
						?>
						<?=
							$this->Html->link(
								$topText
									, $topLink
									,[
											'escapeTitle' => false
											,'target' => $portalSetting['企業ﾛｺﾞﾘﾝｸ用URL'] ? '_blank' : '_parent'
											, 'data-confirm' => !$this->request->getQuery('ptop', false) && empty($portalSetting['企業ﾛｺﾞﾘﾝｸ用URL'])
											, 'data-confirm-name' => 'トップ'
									]
							);
						?>
					<?php else: ?>
						<?php
						$imgPath = $portalSetting['企業ﾛｺﾞﾌｧｲﾙ名ﾌﾙﾊﾟｽ'] ? ['controller' => 'top', 'action' => 'logo'] : 'Portal/common/透過ASPITロゴ.gif';
						$logo = $this->Html->image($imgPath, ['class' => 'logo'] );
						$topLink = $portalSetting['企業ﾛｺﾞﾘﾝｸ用URL'] ?: ['controller' => 'top'];
						?>
						<?=
							$this->Html->link(
									$logo
									, $topLink
									,[
											'escapeTitle' => false
											,'target' => $portalSetting['企業ﾛｺﾞﾘﾝｸ用URL'] ? '_blank' : '_parent'
											, 'data-confirm' => !$this->request->getQuery('ptop', false) && empty($portalSetting['企業ﾛｺﾞﾘﾝｸ用URL'])
											, 'data-confirm-name' => 'トップ'
									]
							);
						?>
					<?php endif; ?>
					</td>
					<td style="width: 100px; border-left: 1px solid rgb(211,211,211); border-right: 1px solid rgb(211,211,211); text-align: center;">
						<?=
							$this->Html->link(
									$this->Html->image('Portal/Header/parts_1.png',['class' => 'top_icon'])
									, ['controller' => 'top']
									, [
											'escapeTitle' => false
											,'target' => '_parent'
											,'data-confirm' => !$this->request->getQuery('ptop', false)
											,'data-confirm-name' => 'トップ'
							] );
						?>
					</td>
					<td style="width: 450px; text-align: center;">
						<!-- 業務ボタンカルーセル -->
						<table style="width: 100%; height: 100%;" id="gyomuCarousel">
							<tbody>
								<tr>
									<td style="width: 45px;">
										<!-- 左移動 -->
										<button type="button" class="btn Arrow carousel-prev float-right" <?= count($menus ?? []) < 7 ? 'disabled="disabled"' : '' ?>>
											<?= $this->Html->image('Portal/Header/parts_2.png') ?>
										</button>
									</td>
									<?php foreach ($menus + array_fill(0, 6, 0) as $key => $menu): ?>
									<td class="item">
										<?php if($menu): ?>
										<?=
											$this->Form->button(
													$this->Html->image('Portal/s_icon/'.$menu['ｱｲｺﾝ画像'],['class' => 'img-service-icon']).'<p class="gyomuTitle">'.$menu['ﾒﾆｭｰ名'].'</p>'
													,[
															'class' => 'btn Mark text-black'
															, 'escapeTitle' => false
															, 'data-target' => ($menu['ﾒﾆｭｰ番号'] ?? 0) < 9000 ? '_parent' : '_blank'
															, 'data-url' => LinkConverter::convertAspAppUrl($menu['ﾒﾆｭｰ情報1'])
															, 'data-confirm' => !$this->request->getQuery('ptop', false)
															, 'data-confirm-name' => $menu['ﾒﾆｭｰ名']
													]
											)
										?>
										<?php endif; ?>
									</td>
									<?php endforeach; ?>
									<td style="width: 45px;">
										<button type="button" class="btn Arrow carousel-next" <?= count($menus ?? []) < 7 ? 'disabled="disabled"' : '' ?>>
											<?= $this->Html->image('Portal/Header/parts_3.png') ?>
										</button>
									</td>
								</tr>
							</tbody>
						</table>
					</td>
					<td style="width: 100px; border-left: 1px solid rgb(211,211,211); border-right: 1px solid rgb(211,211,211); text-align: center;">
						<?=  $this->Html->image(
								'Portal/header/parts_4.png',
								[
										'id' => 'PopUpFaq',
										'class' => 'top_icon',
										'data-url' => $this->Url->build(['controller' => 'Faq'])
								])
						?>
					</td>
					<td style="width: 270px; padding-left: 10px;">
						<?= $this->Form->select('user-select', $userSelect,['class' => 'form-control LogonInf', 'id' => 'HeadUserSelect']) ?>
						<font class="Msg">&nbsp;&nbsp;企業コード：<?= h( $session->logonComCode()  ) ?><br> &nbsp;&nbsp;企業名称&nbsp;&nbsp;&nbsp;：<?= h( $session->logonComName() ) ?></font>
					</td>
					<td style="width: 80px; text-align: center;">
						<?php
						$option = [
								'escapeTitle' => false
								,'target' => '_parent'
								,'data-confirm' => !$this->request->getQuery('ptop', false)
								,'data-confirm-name' => 'ポータル設定'
								,'class' => 'top_icon'
						];
						?>
						<?=
						$this->Html->link(
								$this->Html->image('Portal/common/parts_5.png', [])
								,['controller' => 'top','action' => 'setting']
								,$option
								)
						?>
					</td>
				</tr>
			</tbody>
		</table>
	</div>
<?= $this->Form->create(false, ['url' => false, 'id' => 'HeadUserSelectForm', 'target' => '_parent' ]); ?>
<?= $this->Form->hidden('strPath', ['value' => $logOffRedirect]); ?>
<?= $this->Form->hidden('kigyoCd', ['id' => 'kigyoCd', 'value' =>'' ]); ?>
<?= $this->Form->hidden('userId', ['id' => 'userId', 'value' =>'' ]); ?>
<?= $this->Form->hidden('kubun', ['id' => 'kubun', 'value' =>'' ]); ?>
<?= $this->Form->end(); ?>


</body></html>