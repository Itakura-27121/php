<?php
//インポート
use App\Common\Utility\AspitPath;
use App\View\AspitLogonView;
use Cake\Core\Configure;
use App\Common\Enum\Device;

/**
 * ・Viewクラス
 * @var AspitLogonView $this
 * ・LogonControllerで設定したView変数
 * @var array          $maintenance
 * @var string         $errorMessage
 * @var array          $logonForm
 * @var array          $browserInfo
 * ・AspitLogonViewで設定したView変数
 * @var string         $program_css
 * @var string         $program_js
 */
$pdfPath = '/img/logon/kensyo/ASPITご利用環境について.pdf';
?>

<!DOCTYPE html>
<html>
<?php
/*
 * <head>には以下の通り設定
 * ・文字コード指定：UTF-8
 * ・キャッシュ無効
 * ・ファビコン指定
 * ・viewport指定
 * ・ブラウザタイトル設定
 * ・CSS設定
 *   ・全画面共通CSS
 *   ・画面固有CSS
 */
Configure::load('aspit-environment-portal');
?>
<head>
    <?= $this->Html->charset() . PHP_EOL ?>
    <?= $this->Html->meta(['http-equiv' => 'Content-Style-Type', 'content' => 'text/css; charset=utf-8']) . PHP_EOL ?>
    <?= $this->Html->meta(['http-equiv' => 'Pragma', 'content' => 'no-cache']) . PHP_EOL ?>
    <?= $this->Html->meta(['http-equiv' => 'Cache-Control', 'content' => 'no-cache']) . PHP_EOL ?>
    <?= $this->Html->meta(['http-equiv' => 'Expires', 'content' => '0']) . PHP_EOL ?>
    <?= $this->Html->meta(['link' => '/img/icon/Favicon_apple.png', 'rel' => 'apple-touch-icon', 'type' => 'image/png']) . PHP_EOL; ?>
    <?= $this->Html->meta('favicon.ico', '/img/icon/Favicon_default.ico', ['type' => 'icon']) . PHP_EOL; ?>

	<title>ASPIT ログオン</title>
    <?= $this->Html->css('Portal/common/bootstrap'); ?>
    <?= $this->Html->css('Portal/common/ss_common.css'); ?>
    <?= $this->Html->css('Food/aspit_food'); ?>
    <?= $this->Html->css('Logon/Logon') . PHP_EOL ?>
	<?= $this->Html->css('Logon/kensyo.css') ?>
	<?= $this->Html->css('Portal/AspitInf') ?>
</head>

<body>
	<div id="divCookieDisabled" class="display-none">
	    <div id="divCookieDisabledText">
	        当ページは、Cookieを有効に設定しないと正常に動作しません。<br><br>Cookieを有効に設定して、ログインし直して下さい。
	    </div>
	    <div>
	        <a href="<?= h(Configure::read('Aspit.url.home')) ?>">Aspitホームへ移動する</a>
	        <br>
	    </div>
	</div>
	<div id="nomalForm" class="display-none">
		<header class="maintable">
			<span class="clearfix"></span>
			<div class="margin-top-15">
				<div class="col-md-3 col-sm-4 col-xs-6">
					<?= $this->Html->image(Configure::read('AspitPortal.logonImage'), ['class' => 'Logo1']) ?>
				</div>
				<div class="text-right col-md-3 col-md-offset-6 col-sm-4 col-sm-offset-4 col-xs-6 col-xs-offset-0">
					<?= $this->Html->image('Portal/common/アスピット.png', ['class' => 'Logo2']) ?>
				</div>
			</div>
			<div class="header-row">
				<iframe src="<?= $this->Url->assetUrl('/html/Logon/AspitMessage.html') ?>" class="col-md-12 col-xs-12 h-iframe" frameborder="0" scrolling="auto"></iframe>
			</div>
		</header>
		<main id="divLogon" class="maintable center-block" style="width: 60%">
			<?= $this->Form->create(null, ['name' => 'logonForm', 'type' => 'post', 'url' => '/api/auth/logon']); ?>
			<article>
				<div class="row align-middle">
					<div class="col-md-12 col-sm-12 col-xs-12 col-lg-12  text-center">
						<h4 class="logon-red font-weight-bold">
							<?php  if($errorMessage): ?>
								<?= nl2br(h($errorMessage)) ?>
							<?php else: ?>
								企業コード、会員様コード、パスワードを入力してログオンしてください。
							<?php endif; ?>
						</h4>
					</div>
				</div>
				<div class="row align-middle text-center">
					<h4 class="midasi">企業コード</h4>
					<input type="tel" id="KigyoCD" name="KigyoCD" maxlength="8" pattern="[0-9]*" class="form-control LogonInf inline-block" value="<?= h($logonForm['KigyoCD']) ?>">
					<h5 class="tyusyaku">半角数字</h5>
				</div>
				<div class="row align-middle text-center">
					<h4 class="midasi">会員様コード</h4>
					<input id="UserID" name="UserID" maxlength="8" class="form-control LogonInf inline-block" value="<?= h($logonForm['UserID']) ?>">
					<h5 class="tyusyaku">半角英数字</h5>
				</div>
				<div class="row align-middle text-center">
					<h4 class="midasi">パスワード</h4>
					<input type="password" id="Password" name="Password" maxlength="8" class="form-control LogonInf inline-block" >
					<h5 class="tyusyaku">半角英数字</h5>
				</div>
			</article>
			<article>
				<div class="row align-bottom">
					<div class="text-center">
						<button id="imgLogon" type="button" class="btn btn-logon w-25">ログオン</button>
					</div>
				</div>
			</article>
			<article>
				<div class="row align-middle">
					<div class="col-md-3 col-xs-3 text-right"><h5>ご利用のブラウザは</h5></div>
					<div class="col-md-6 col-xs-6">
						<div class="box-slim-radius">
							<h5><?= h($browserInfo['text'])?></h5>
						</div>
					</div>
					<div class="col-md-3 col-xs-3 text-left"><h5>です。</h5></div>
				</div><!-- /row -->
				<div class="row">
					<div class="col-md-4 col-md-offset-4 col-sm-6 col-sm-offset-3 col-xs-8 col-xs-offset-2 text-center align-middle">
						<button type="button" class="btn btn-default align-middle" id="dousa-kakunin">
							<?= $this->Html->image('Portal/common/parts_8.png') ?>
							<span>動作環境をチェックする</span>
						</button>
					</div>
				</div>
			    <input type="hidden" name="kuValue" value="<?= h($this->request->getData('kuValue')) ?>"/>
			    <input type="hidden" name="strPath" value="<?= h($this->request->getData('strPath')) ?>"/>
			    <?php if ($this->request->getData('client_check')): ?>
			        <input type="hidden" name="client_check" value="<?= h($this->request->getData('client_check')) ?>"/>
			    <?php endif; ?>
			    <input type="hidden" name="logonPageType" value="0"/>
			</article><!-- /row -->
			<?= $this->Form->end() ?>
		</main>
	
	<!-- レイヤ  -->
		<div class="modal fade" id="modal-example" tabindex="-1">
			<div class="modal-dialog modal-lg">
				<div class="modal-content">
					<div class="modal-header">
						<div class="float-left">
							<span class="Layer_Title">動作確認チェック</span>
						</div>
						<div class="float-right">
							<button type="button" class="btn btn-default align-middle" data-dismiss="modal">
								<span>閉じる</span>
							</button>
						</div>
					</div>
					<div class="margin-left-15px">
						<div class="title-sub">
							<span>ご利用の端末がASPITの動作環境に適しているかをチェックすることができます。</span>
						</div>
					</div>
					<form id="form2">
						<div class="modal-body">
							<div class="row">
								<div class="col-md-5 col-md-offset-1 col-sm-6 col-sm-offset-0 col-xs-6 col-xs-offset-0 text-left">
									<button type="button" id="check"
										class="btn btn-default align-middle"
										data-loading-text='<?= $this->Html->image('Portal/icon/LoadingWait.gif', ["class"=>"glyph-icon"]) ?> チェック中'>
										<?= $this->Html->image('Portal/common/parts_8.png') ?>
										<span>動作環境をチェックする</span>
									</button>
								</div>
								<div class="col-md-5 col-sm-6 col-xs-6 text-right">
									<?= $this->Html->link(
											$this->Html->image('Portal/common/ご質問.png',['height' => 31, 'width' => 31]).'&nbsp;<span>ご利用環境について（pdf）</span>',
											$pdfPath,
											['escapeTitle' => false, 'class' => 'btn btn-default align-middle font-weight-bold', 'target' => '_blank']
										)
									?>
								</div>
							</div>
							<div class="row">
								<div class="col-md-12">
									<div class="scroll-table">
										<table id="kensyo-content" class="w-80 table-bordered modal-blank">
											<?php if($deviceInfo['name'] ?? false): ?>
											<tr class='result-tr' data-enabled="true">
												<th class="w-25 bg-gray text-center"><h4 class="font-weight-bold keep-all">端末</h4></th>
												<td class="w-50">
													<div class="td-nowrap">
														<h6 class="kensyo-success">
															<span class="Layer_CheckContent">お客様の利用環境</span>
															<span id="ContentResultDevice" class="Layer_CheckContentResult"><?= h($deviceInfo['name']) ?></span>
														</h6>
													</div>
												</td>
												<td class="text-center kekka-cell">
													<?= $this->Html->image('Portal/common/ok.png',['class' => 'kekka-ok', 'height' => 30, 'width' => 30]) ?>
													<?= $this->Html->image('Portal/common/ng.png',['class' => 'kekka-ng', 'height' => 30, 'width' => 30]) ?>
												</td>
											</tr>
											<?php endif;?>
											<?php if($osInfo ?? false):?>
											<tr class='result-tr' data-enabled="<?= var_export($isOsSupport, true) ?>">
												<th class="w-25 bg-gray text-center"><h4 class="font-weight-bold keep-all">OS</h4></th>
												<td class="w-50">
													<div class="">
														<h6 class="kensyo-success">
															<span class="Layer_CheckContent">お客様の利用環境</span>
															<span id="ContentResultOS" class="Layer_CheckContentResult"><?= h($osInfo) ?></span>
														</h6>
														<h5 class="font-weight-bold text-red kensyo-error">
															<span id="ContentResultUserAgent">
																正常に動作しない可能性があります。
															</span>
														</h5>
													</div>
												</td>
												<td class="text-center kekka-cell">
													<?= $this->Html->image('Portal/common/ok.png',['class' => 'kekka-ok', 'height' => 30, 'width' => 30]) ?>
													<?= $this->Html->image('Portal/common/ng.png',['class' => 'kekka-ng', 'height' => 30, 'width' => 30]) ?>
												</td>
											</tr>
											<?php endif;?>
											<tr class='result-tr' data-enabled="<?= var_export($isBrowserSupport, true) ?>">
												<th class="w-25 bg-gray text-center"><h4 class="font-weight-bold keep-all">ブラウザ</h4></th>
												<td class="w-50">
													<div class="">
														<h6 class="kensyo-success">
															<span class="Layer_CheckContent">推奨環境</span>
															<span class="Layer_CheckContentSecond"><?= implode(array_column($supportBr,'表示文字列'),',') ?></span>
															<br>
															<span class="Layer_CheckContent">お客様の利用環境</span>
															<span id="ContentResultBrowser" class="Layer_CheckContentResult"><?= h($browser) ?></span>
														</h6>
														<h5 class="font-weight-bold text-red kensyo-error">
															<span id="ContentResultUserAgent">
																正常に動作しない可能性があります。
															</span>
														</h5>
													</div>
												</td>
												<td class="text-center kekka-cell">
													<?= $this->Html->image('Portal/common/ok.png',['class' => 'kekka-ok', 'height' => 30, 'width' => 30]) ?>
													<?= $this->Html->image('Portal/common/ng.png',['class' => 'kekka-ng', 'height' => 30, 'width' => 30]) ?>
												</td>
											</tr>
											<?php if(!$this->isSmartphone()): ?>
											<tr id="pdf-enable" class='result-tr' data-enabled="true">
												<th class="w-25 bg-gray text-center"><h4 class="font-weight-bold keep-all">PDF&#8203;リーダー</h4></th>
												<td class="w-50">
													<div class="td-nowrap">
														<h5 class="font-weight-bold text-red kensyo-error">
															<?= $this->Html->link('チェック結果が×の場合はこちらをご参照ください。', ['action' => 'help_pdf'], ['target' => '_blank']) ?>
														</h5>
														<h6 class="kensyo-success-hideble">
															<span class="Layer_CheckContent">推奨環境</span>
															<span class="Layer_CheckContentSecond">PDFリーダー&nbsp;有効</span>
															<br>
															<span class="Layer_CheckContent">お客様の利用環境</span>
															<span id="ContentResultCookie" class="Layer_CheckContentResult text-green">有効</span>
														</h6>
													</div>
												</td>
												<td class="w-10 text-center kekka-cell">
													<?= $this->Html->image('Portal/common/ok.png',['class' => 'kekka-ok', 'height' => 30, 'width' => 30]) ?>
													<?= $this->Html->image('Portal/common/ng.png',['class' => 'kekka-ng', 'height' => 30, 'width' => 30]) ?>
												</td>
											</tr>
											<?php endif; ?>
											<tr id="cookie-enable" class='result-tr' data-enabled="true">
												<th class="w-25 bg-gray text-center"><h4 class="font-weight-bold keep-all">Cookie&#8203;設定</h4></th>
												<td class="w-50">
													<div class="td-nowrap">
														<h5 class="font-weight-bold text-red kensyo-error">
															<?= $this->Html->link('チェック結果が×の場合はこちらをご参照ください。', ['action' => 'help_cookie'], ['target' => '_blank']) ?>
														</h5>
														<h6 class="kensyo-success-hideble">
															<span class="Layer_CheckContent">推奨環境</span>
															<span class="Layer_CheckContentSecond">Cookie設定&nbsp;有効</span>
															<br>
															<span class="Layer_CheckContent">お客様の利用環境</span>
															<span id="ContentResultCookie" class="Layer_CheckContentResult text-green">有効</span>
														</h6>
													</div>
												</td>
												<td class="text-center kekka-cell">
													<?= $this->Html->image('Portal/common/ok.png',['class' => 'kekka-ok', 'height' => 30, 'width' => 30]) ?>
													<?= $this->Html->image('Portal/common/ng.png',['class' => 'kekka-ng', 'height' => 30, 'width' => 30]) ?>
												</td>
											</tr>
											<tr id="popup-enable" class='result-tr' data-enabled="true">
												<th class="w-25 bg-gray text-center"><h4 class="font-weight-bold keep-all">ポップアップ&#8203;設定</h4></th>
												<td class="w-50">
													<div class="td-nowrap">
														<h5 class="font-weight-bold text-red kensyo-error">
															<?= $this->Html->link('チェック結果が×の場合はこちらをご参照ください。', ['action' => 'help_popup'], ['target' => '_blank']) ?>
														</h5>
														<h6 class="kensyo-success-hideble">
															<span class="Layer_CheckContent">推奨環境</span>
															<span class="Layer_CheckContentSecond">ポップアップ設定&nbsp;有効</span>
															<br>
															<span class="Layer_CheckContent">お客様の利用環境</span>
															<span id="ContentResultPopup" class="Layer_CheckContentResult text-green">有効</span>
														</h6>
													</div>
												</td>
												<td class="text-center kekka-cell">
													<?= $this->Html->image('Portal/common/ok.png',['class' => 'kekka-ok', 'height' => 30, 'width' => 30]) ?>
													<?= $this->Html->image('Portal/common/ng.png',['class' => 'kekka-ng', 'height' => 30, 'width' => 30]) ?>
												</td>
											</tr>
											<tr id="advice">
												<td colspan="3">
													<div class="td-nowrap">
														<h5 class="font-weight-bold text-red kensyo-error">
															結果が×の場合は、『ご利用環境について』の内容を参照してください。
														</h5>
													</div>
												</td>
											</tr>
										</table>
									</div>
									<div id='loading'>
										<?= $this->Html->image('Portal/icon/LoadingWait.gif')?>
									</div>
								</div>
							</div>
						</div>
					</form>
				</div>
			</div>
		</div>
		<div id="gray_area">
			<div id="gray_point"></div>
		</div>
		<object width="86" height="69" data="<?= $this->Url->build('img/Logon/Kensyo/KekkaMaru.pdf') ?>#scrollbar=0&view=Fit&toolbar=0&statusbar=0&messages=0&navpanes=0" id="maru-pdf"><span></span></object>
	</div>
<?= $this->Form->create(null, ['name' => 'backForm', 'type' => 'post', 'url' => ['controller' => 'logon', 'action' => 'backToAspitHome']]); ?>
<?= $this->Form->end(); ?>
	<?php /*▼▼▼ JavaScript ▼▼▼*/ ?>
<?php /*◆ライブラリJS◆*/ ?>
<?= $this->Html->script('lib/jquery-2.1.0.min.js'); ?>
<?= $this->Html->script('Portal/common/bootstrap.min.js'); ?>
<input type="hidden" id="supported" value="<?= ($browserInfo['supported'] ? 1 : 0); ?>"/>

<?= $this->AspitFood->makeScript(
		[
				'number' =>	[['const' => 'CLIENT_DEVICE_NUMBER', 'value' =>  $this->getAspitSession()->deviceNumber()]],
				'string' => [['const' => 'CLIENT_PHP_BASE', 'value' => AspitPath::getBasePathOfPhp() ]]
		]); ?>
<?php /*◆画面固有JS◆*/ ?>
<?= $this->Html->script('Logon/Logon.js'); ?>
<?= $this->Html->script('Logon/Kensyo.js') ?>
</body>
</html>
