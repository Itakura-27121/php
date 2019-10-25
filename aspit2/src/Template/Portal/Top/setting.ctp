<?php
            use App\Common\Item\AspitSession;
            use App\Common\Enum\PageLimit;
            use Cake\Utility\Hash;
use App\Common\Enum\UserType;
use App\Common\Enum\Device;
?>

<?php
	$aspitSession = new AspitSession($this->request->session());
	/**
	 * ユーザー区分と一致するか返す
	 * @param UserType $type
	 * @return bool
	 */
	$userTypeIn = function(string ... $types) use ($aspitSession) :bool{
		return in_array($aspitSession->logonUserType(), $types);
	};
	$isUserLogon = !empty( $aspitSession->adminUserType());

	$bbsRowCounts = [
		'非表示','1行','2行','3行','4行','5行'
	];
	$bbsRowOptions = [
			'class' => 'numeric-4'
			,'disabled' => $userTypeIn(UserType::TENPO)
	];

	if($userTypeIn(UserType::TENPO)):
		$notes = '※企業本部の設定が反映されます';
	else:
		$notes = '※企業全体に反映されます';
	endif;
?>
<?= $this->Html->css('Portal/common/ss_sortable', ['block'=>true]) ?>


<?php $formOption = ['target' => 'dummy_frame'] ?>

<header>
	<div class="MainHeader">
		<div id="mainAreaContainer with-container-fluid">
			<div>
				<div id="commandContainer" class="flexbox-space-between">
					<ul id="commandAreaLeft" class="flexbox-flex-start">
						<!--コマンドリスト（左側）-->
					</ul>
					<ul id="commandAreaRight" class="flexbox-flex-end">
						<!--コマンドリスト（右側）-->
						<li id="commandKaikakeShogo"
							class="text-button command-button">更新</li>
					</ul>
				</div>
			</div>
			<div class="col-md-12">
				<h4 class="title-main">ポータル設定</h4>
				<div class="title-sub">
					<span>ポータルの各種設定を行うことができます。
					</span>
				</div>
				<div class="tab-content">
					<ul class="nav nav-tabs pstab">
						<?php if($isUserLogon): ?>
						<li>
							<a class="font-weight-bold2"
								href="#logo" data-toggle="tab">企業ロゴアップロード</a>
						</li>
						<?php endif; ?>
						<li>
							<a class="font-weight-bold2" href="#sc"
								data-toggle="tab">ショートカット</a>
						</li>
						<?php if($userTypeIn(UserType::HONBU, UserType::SHIIRE, UserType::TENPO, UserType::MAKER)): ?>
						<li>
							<a class="font-weight-bold2" href="#col"
								data-toggle="tab">掲示板表示行数</a>
						</li>
						<?php endif; ?>
						<?php if($userTypeIn(UserType::HONBU, UserType::SHIIRE)): ?>
						<li>
							<a class="font-weight-bold2" href="#undate"
								data-toggle="tab">未処理データ</a>
						</li>
						<?php endif; ?>
						<?php if($userTypeIn(UserType::HONBU, UserType::SHIIRE, UserType::TENPO, UserType::MAKER)): ?>
						<li>
							<a class="font-weight-bold2" href="#order"
								data-toggle="tab">一覧表示順</a>
						</li>
						<?php endif; ?>
						<?php if($isUserLogon && $userTypeIn(UserType::HONBU, UserType::SHIIRE, UserType::TENPO)): ?>
						<li>
							<a class="font-weight-bold2" href="#memory"
								data-toggle="tab">容量設定</a>
						</li>
						<?php endif ?>
					</ul>
					<?php if($isUserLogon): ?>
					<div class="tab-pane" id="logo">
						<div class="panel panel-default">
							<div class="description panel-heading Co_LogoUpload">
								企業ロゴアップロード(管理者機能)
								<?= $this->Form->hidden('', ['class'=>'id','value'=>'ds_logo']) ?>
							</div>
							<div class="panel-body">
								<?= $this->Form->create(false, $formOption + ['type' => 'file'] ); ?>
								<div class="input-group">
									<div id="file_select_icon"
										class="default-button text-button inline-div">
										参照<span class="glyphicon glyphicon-folder-open"
											aria-hidden="true"></span>
									</div>
									<div id="file_clear_icon"
										class="clear-btn default-button text-button inline-div" style="display: none;">
										<?= $this->Html->image('Portal/button/fileDeleteBgWhite.png', ['width'=>'16', 'height'=>'16']); ?>
									</div>
									<?= $this->Form->file('logo.file', ['style' => 'display:none', 'class' => 'logo-input', 'accept' => 'image/*']) ?>
									<?= $this->Form->hidden('logo.fileName', ['class' => 'fileName','id' => 'fileName']) ?>
									<label id="upFile"></label>
								</div>
								<br />
								<div class="input-group">
									<span class="input-group-addon">リンク用URL入力欄</span>
									<?= $this->Form->control('logo.linkUrl', ['class' => 'w-60', 'label' => false]) ?>
								</div>
								<?= $this->Form->end() ?>
							</div>
						</div>
					</div>
					<?php endif; ?>

					<div class="tab-pane" id="sc">
						<div class="panel panel-default">
							<div class="description panel-heading Shortcut">
								ショートカット
								<?= $this->Form->hidden('', ['class'=>'id','value'=>'ds_shortcut']) ?>
							</div>
							<div class="panel-body">
								<?= $this->Form->create(false, $formOption); ?>
								<?= $this->Form->control(
										'user.useShortcut'
										,[
												'type' => 'radio'
												, 'options' => ['使用しない', '使用する']
												, 'templates' => ['radioWrapper' => '<div class="radio-inline">{{label}}</div>']
												, 'label' => false
										]) ?>
								<?= $this->Form->end() ?>
							</div>
						</div>
					</div>
					<?php if($userTypeIn(UserType::HONBU, UserType::SHIIRE, UserType::TENPO, UserType::MAKER)): ?>
					<div class="tab-pane" id="col">
						<div class="panel panel-default">
							<div class="description panel-heading BoradLine">
								掲示板表示行数
								<?= $this->Form->hidden('', ['class'=>'id','value'=>'ds_row']) ?>
								<label>&nbsp;&nbsp;<?= h($notes) ?></label>
							</div>
							<div class="panel-body panel-body-nopadding">

								<?= $this->Form->create(false, $formOption); ?>
								<table class="table-striped2 w-100">
									<?php if($userTypeIn(UserType::HONBU, UserType::SHIIRE, UserType::TENPO)): ?>
									<tr>
										<td class="item bg-goldenrod">社内掲示板</td>
										<td class="item w-30 bg-goldenrod">
											<?= $this->Form->select('row.intra',$bbsRowCounts,$bbsRowOptions); ?>
										</td>
									</tr>
									<?php endif; ?>
									<tr>
										<td colspan="2" class="item bg-green">社外掲示板</td>
									</tr>
									<tr>
										<td class="item keiziban-child">自投稿</td>
										<td class="item">
											<?= $this->Form->select('row.jitoukou',$bbsRowCounts,$bbsRowOptions); ?>
										</td>
									</tr>
									<?php if($userTypeIn(UserType::HONBU, UserType::TENPO)): ?>
									<tr>
										<td class="item keiziban-child">仕入先様から</td>
										<td class="item">
											<?= $this->Form->select('row.shiire',$bbsRowCounts,$bbsRowOptions); ?>
										</td>
									</tr>
									<?php endif; ?>
									<?php if($userTypeIn(UserType::HONBU,UserType::TENPO)): ?>
									<tr>
										<td class="item keiziban-child">FC企業様から</td>
										<td class="item">
											<?= $this->Form->select('row.fc',$bbsRowCounts,$bbsRowOptions); ?>
										</td>
									</tr>
									<?php endif; ?>
									<?php if($userTypeIn(UserType::SHIIRE)): ?>
									<tr>
										<td class="item keiziban-child">外食企業様から</td>
										<td class="item">
											<?= $this->Form->select('row.gaisyoku',$bbsRowCounts,$bbsRowOptions); ?>
										</td>
									</tr>
									<?php endif; ?>
									<?php if($userTypeIn(UserType::SHIIRE)): ?>
									<tr>
										<td class="item keiziban-child">メーカー様から</td>
										<td class="item">
											<?= $this->Form->select('row.maker',$bbsRowCounts,$bbsRowOptions); ?>
										</td>
									</tr>
									<?php endif; ?>
									<?php if($userTypeIn(UserType::MAKER)): ?>
									<tr>
										<td class="item last_left  keiziban-child">取引先様から</td>
										<td class="item">
											<?= $this->Form->select('row.torihiki',$bbsRowCounts,$bbsRowOptions); ?>
										</td>
									</tr>
									<?php endif; ?>
								</table>
								<?= $this->Form->end() ?>
							</div>
						</div>
					</div>
					<?php endif; ?>
					<?php if($userTypeIn(UserType::SHIIRE, UserType::HONBU)): ?>
					<div class="tab-pane" id="undate">
						<div class="panel panel-default">
							<div class="description panel-heading Untreated">
								未処理データ
								<?= $this->Form->hidden('', ['class'=>'id','value'=>'ds_misyori']) ?>
								<label>&nbsp;&nbsp;<?= h($notes) ?></label>
							</div>
							<div class="panel-body panel-body-nopadding">
								<?= $this->Form->create(false, $formOption); ?>
								<table class="table-striped2 w-100">
								<?php foreach ($availableUnprocess as $key => $Mishori): ?>
								<?php if($userTypeIn(UserType::SHIIRE) && $Mishori['仕入先対象ﾌﾗｸﾞ'] == 1 ||
										$userTypeIn(UserType::HONBU) == 3 && ($Mishori['企業本部対象ﾌﾗｸﾞ'] == 1 || $Mishori['企業店舗対象ﾌﾗｸﾞ'] == 1)):
								?>
									<tr>
										<td class="item">
											<?= h($Mishori['項目名称']) ?>
										</td>
										<td class="item w-30">
											<?php
											echo $this->Form->radio("misyori.{$Mishori['ID']}.hyouji]",
													[0 => "表示しない", 1 => "表示する"],
													[
															"class" => "form-check-input",
															"id" => $Mishori['ID'],
															"value" => $Mishori['表示ﾌﾗｸﾞ'] ?? $Mishori['表示ﾌﾗｸﾞ_def'] ?? 1 ,
															"hiddenField" => false
													]);
											?>
										</td>
										<td class="item w-30">
										<?php if ($Mishori['表示設定区分'] == 2):?>
											<?= $this->Form->select("misyori.{$Mishori['ID']}.day",
												['当日', '1日後', '2日後', '3日後', '4日後', '5日後', '6日後', '7日後'],
												[
														'class' => 'numeric-4',
														'value' => $Mishori['表示設定日数'] ?? $Mishori['表示設定日数_def'] ?? 0
											]); ?>
										<?php elseif ($Mishori['表示設定区分'] == 3):?>
											<?php
												echo $this->Form->control("misyori.{$Mishori['ID']}.day",
												[
														"class" => "numeric-3 hyoujiday",
														"label" => false,
														"id" => $Mishori['ID'],
														"maxlength" => "2",
														'value' => $Mishori['表示設定日数'] ?? $Mishori['表示設定日数_def'] ?? 0
												]);
											?>&nbsp;日
										<?php elseif ($Mishori['表示設定区分'] == 4):?>
											<?= $this->Form->select("misyori.{$Mishori['ID']}.day",
												['当日', '1日後', '2日後', '3日後', '4日後', '5日後', '6日後', '7日後'],
												[
														'class' => 'numeric-4',
														'empty' => true,
														'value' => ($Mishori['表示ﾌﾗｸﾞ'] === null) ? $Mishori['表示設定日数_def'] : $Mishori['表示設定日数']
											]); ?>
										<?php endif;?>
										</td>
									</tr>
								<?php endif;?>
								<?php endforeach;?>
								</table>
								<?= $this->Form->end() ?>
							</div>
						</div>
					</div>
					<?php endif; ?>

					<?php if($userTypeIn(UserType::SHIIRE,UserType::HONBU, UserType::TENPO, UserType::MAKER)): ?>
						<?php $replaceClass = $userTypeIn(UserType::TENPO) ? '' : 'select-replace' ?>
						<?php $replaceSpan = $userTypeIn(UserType::TENPO) ? '' : $this->Html->tag(
								'span'
								,''
								,[
										'class' => 'glyphicon glyphicon-resize-vertical icon-sort'
										,'aria-hidden' => 'true'
								]
						); ?>
						<?php if(!$userTypeIn(UserType::MAKER)): ?>
							<?php $order = $this->request->getData('order.misyori') ?>
							<?php $this->start('order0'.$order); ?>
							<li class="box-radius bg-blue <?= $replaceClass?> setting" data-list="list<?= $order ?>" name="list<?= $order ?>">
								未処理データ
								<?= $replaceSpan ?>
								<?= $this->Form->hidden('order.misyori') ?>
							</li>
							<li class="box-dashed icon-replace" data-list="list<?= $order ?>" name="space-list<?= $order ?>">
								ここに差し込むことができます
								<span class="glyphicon glyphicon-arrow-left" aria-hidden="true"></span>
							</li>
							<?php $this->end(); ?>
						<?php endif; ?>

						<?php $order = $this->request->getData('order.bbs') ?>
						<?php $this->start('order0'.$order); ?>
							<li class="box-radius bg-green <?= $replaceClass?> setting" data-list="list<?= $order ?>" name="list<?= $order ?>">
								社外掲示板
								<?= $replaceSpan ?>
								<?= $this->Form->hidden('order.bbs') ?>
							</li>
							<li class="box-dashed icon-replace" data-list="list<?= $order ?>" name="space-list<?= $order ?>">
								ここに差し込むことができます
								<span class="glyphicon glyphicon-arrow-left" aria-hidden="true"></span>
							</li>
						<?php $this->end(); ?>


						<?php $order = $this->request->getData('order.intra') ?>
						<?php if(!$userTypeIn(UserType::MAKER)): ?>
							<?php $this->start('order0'.$order); ?>
							<li class="box-radius bg-goldenrod <?= $replaceClass?>  setting" data-list="list<?= $order ?>" name="list<?= $order ?>">
								社内掲示板
								<?= $replaceSpan ?>
								<?= $this->Form->hidden('order.intra') ?>
							</li>
							<li class="box-dashed icon-replace" data-list="list<?= $order ?>" name="space-list<?= $order ?>">
								ここに差し込むことができます
								<span class="glyphicon glyphicon-arrow-left" aria-hidden="true"></span>
							</li>
							<?php $this->end(); ?>
						<?php endif; ?>

						<?php $order = $this->request->getData('order.inf') ?>
						<?php $this->start('order0'.$order); ?>
							<li class="box-radius bg-red <?= $replaceClass?> setting" data-list="list<?= $order ?>" name="list<?= $order ?>">
								ASPITからのお知らせ
								<?= $replaceSpan ?>
								<?= $this->Form->hidden('order.inf') ?>
							</li>
							<li class="box-dashed icon-replace" data-list="list<?= $order ?>" name="space-list<?= $order ?>">
								ここに差し込むことができます
								<span class="glyphicon glyphicon-arrow-left" aria-hidden="true"></span>
							</li>
						<?php $this->end(); ?>

						<div class="tab-pane" id="order">
							<div class="panel panel-default">
								<div class="description panel-heading BoradLine">
									一覧表示順
									<?= $this->Form->hidden('', ['class'=>'id','value'=>'ds_order']) ?>
									<label>&nbsp;&nbsp;<?= h($notes) ?></label>
								</div>
								<div class="panel-body">
								<?= $this->Form->create(false, $formOption); ?>
									<div class="row">
										<section class="sortable col-md-11 col-sm-12">
											<ul id="sortable1" class="sortable list">
												<li class="box-dashed icon-replace" data-list="0" name="space-0">ここに差し込むことができます
													<span class="glyphicon glyphicon-arrow-left" aria-hidden="true"></span>
												</li>
												<?= $this->fetch('order01'); ?>
												<?= $this->fetch('order02'); ?>
												<?= $this->fetch('order03'); ?>
												<?= $this->fetch('order04'); ?>
											</ul>
										</section>
									</div>
									<?php if($userTypeIn(UserType::MAKER)): ?>
										<?= $this->Form->hidden('order.misyori'); ?>
										<?= $this->Form->hidden('order.intra'); ?>
									<?php endif; ?>
								<?= $this->Form->end() ?>
								</div>
							</div>
						</div>
					<?php endif; ?>
					<?php if($isUserLogon && $userTypeIn(UserType::SHIIRE, UserType::HONBU, UserType::TENPO)): ?>
					<div class="tab-pane" id="memory">
						<div class="panel panel-default">
							<div class="description panel-heading BoradLine">
								容量設定(管理者機能)
								<?= $this->Form->hidden('', ['class'=>'id','value'=>'ds_limit']) ?>
								</div>
							<div class="panel-body">
								<?= $this->Form->create(false, $formOption); ?>
								<div class="row">
									<div class="col-md-10">
										<div class="input-group">
											<span class="input-group-addon font-weight-bold">社内掲示板（添付ファイル）（１企業）</span>
											<label
												class="form-control font-weight-bold  file-size-label">
													残り&nbsp;&nbsp;<?= h($comPortalSetting['limit']['fileLimit']) - ($BbsIntTotalFileSize)?>MB&nbsp;&nbsp;
													（使用中&nbsp;<?= h($BbsIntTotalFileSize) ?>MB／設定容量&nbsp;<?= h($comPortalSetting['limit']['fileLimit']) ?>MB）
											</label>
										</div>
									</div>
									<div class="col-md-2">
										<div class="input-group">
											<?= $this->Form->control(
													'limit.fileLimit'
													,[
															'class' => 'form-control font-weight-bold file-limit'
															, 'style' => 'height: 27px;'
															, 'label' => false
															, 'maxLength' => 5
															, 'data-used' => $BbsIntTotalFileSize
													]) ?>
											<span class="input-group-addon font-weight-bold">MB</span>
										</div>
									</div>
								</div>
								<br />
								<div class="row">
									<div class="col-md-12">
										<div class="input-group">
											<span class="input-group-addon font-weight-bold">社内掲示板（添付ファイル）（全企業）</span>
											<label
												class="form-control font-weight-bold file-size-label">
												<?= h($BbsIntAllComTotalFileSize) ?>MB／全設定容量&nbsp;<?= h($BbsIntAllComTotalFileSizeSetting) ?>MB
											</label>
										</div>
									</div>
								</div>
								<?= $this->Form->end() ?>
							</div>
						</div>
					</div>
					<?php endif; ?>
				</div>
			</div>
		</div>
		<div id="idPopupBackgroundWrapper" class="PopupBackgroundWrapper">&nbsp;</div>

	</div>
	<iframe class="iframe" name='dummy_frame' style="display:none"></iframe>
	<form action="<?= $this->Url->build(['action' => 'index']) ?>" method="GET" id="formPortalTop"></form>
</header>

<?php $this->start('modal') ?>
	<?= $this->Html->image('Portal/icon/pageTop.png', ['id' => 'idScrollBlock']) ?>
	<?= $this->element(
			'Portal/description_portal'
			, [
					'id' => 'ds_logo'
					, 'title' => '企業ロゴアップロード（管理者機能）'
					, 'text' => <<< TXT
管理者よりお客様のロゴをアップロードする事ができます。
TXT
			]) ?>
	<?= $this->element(
			'Portal/description_portal'
			, [
					'id' => 'ds_shortcut'
					, 'title' => 'ショートカット'
					, 'text' => <<< TXT
「使用する」を選択すると、ポータルトップページ左部分に「ショートカット機能」が表示され、ご利用が可能となります。
よく使用する機能を「ショートカット設定」することで、ポータルトップ画面から直接機能に遷移することができるようになります。
ショートカットする機能の設定を行う場合は、「使用する」を選択・更新した後に、ポータルトップページに表示される「ショートカット」の文字を押してください。
TXT
			]) ?>
	<?= $this->element(
			'Portal/description_portal'
			, [
					'id' => 'ds_row'
					, 'title' => '掲示板表示行数'
					, 'text' => <<< TXT
ポータルトップページに表示される各種掲示板の表示行数を指定する事ができます。
TXT
			]) ?>
	<?= $this->element(
			'Portal/description_portal'
			, [
					'id' => 'ds_misyori'
					, 'title' => '未処理データ'
					, 'text' => <<< TXT
各種サービスにおける処理すべきデータの表示設定と、処理を促すタイミングを設定する事ができます。
TXT
			]) ?>
	<?= $this->element(
			'Portal/description_portal'
			, [
					'id' => 'ds_order'
					, 'title' => '一覧表示順'
					, 'text' => <<< TXT
ポータルトップページの右部分に表示される各種項目の並び順を変更する事ができます。
並び順を変更する場合は、表示位置を変更する項目左側の矢印ボタンを押してください。
TXT
			]) ?>
	<?= $this->element(
			'Portal/description_portal'
			, [
					'id' => 'ds_limit'
					, 'title' => '容量設定（管理者機能）'
					, 'text' => <<< TXT
掲示板容量を最大100MBまで指定する事ができます。
TXT
			]) ?>
	<div id="layerLevel3Container" class="layer-container layer-container-3"></div>
	<div id="layerLevel2Container" class="layer-container layer-container-2"></div>
	<div id="layerLevel1Container" class="layer-container layer-container-1"></div>
	<div id="layerLevel3Background" class="layer-background"></div>
	<div id="layerLevel2Background" class="layer-background"></div>
	<div id="layerLevel1Background" class="layer-background"></div>
<?php $this->end() ?>
