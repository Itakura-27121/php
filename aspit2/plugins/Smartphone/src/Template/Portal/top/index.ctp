
<?php
use App\Common\Enum\UserType;
use App\Common\Item\AspitSession;
use Cake\Core\Configure;
use Cake\Utility\Hash;
use App\Common\Utility\Portal\LinkConverter;
use App\Common\Utility\StringUtility;
use App\Common\Enum\Device;
?>
<?php /* 表示用情報集計 */ ?>
<?php $newEndDate = new DateTime(($portalControl['NEW表示期間'] ?? 0) . ' days ago'); ?>
<?php
	$session = new AspitSession($this->request->session());
if(!empty($password)){
	$date = new DateTime(date('Y/m/d'));
	$kousinDate = new DateTime($password['更新日付'] ?? '');
	$passKigen = (new DateTime($password['更新日付'] ?? ''))->setTime(0,0,0)->add(new DateInterval('P'.($password['ﾊﾟｽﾜｰﾄﾞ期限'] ?? 0).'D'));
	$alertKigen = (new DateTime($password['更新日付'] ?? ''))->setTime(0,0,0)->add(new DateInterval('P'.($password['ﾊﾟｽﾜｰﾄﾞ期限'] ?? 0).'D'))
					->sub(new DateInterval('P'.(isset($password['ﾊﾟｽﾜｰﾄﾞ期限警告']) ? $password['ﾊﾟｽﾜｰﾄﾞ期限警告'] + 1 : 0).'D'))
					->setTime(0,0,0);
	$showPasswordAlert = $alertKigen <= $date && $passKigen > $date;
	$showPasswordModal = $passKigen <= $date;

	$passKigen = $date->diff($passKigen);
}
?>

<?php
$bbsWordAndCount = [
		'自投稿' => $kigyoSetting['表示行数_社外掲示板_自投稿']
		,'外食企業様からのメッセージ' => $kigyoSetting['表示行数_社外掲示板_外食企業']
		,'メーカー様からのメッセージ' => $kigyoSetting['表示行数_社外掲示板_ﾒｰｶｰ']
		,'仕入先様からのメッセージ' => $kigyoSetting['表示行数_社外掲示板_仕入先']
		,'ＦＣ企業様からのメッセージ' => $kigyoSetting['表示行数_社外掲示板_FC企業']
		,'取引先様からのメッセージ' => $kigyoSetting['表示行数_社外掲示板_取引先']
];

array_walk($bbsWordAndCount, function (&$item, $key) use($bbs){
	$item = min([$item, count($bbs[$key] ?? [])]);
});

$isClosed = function($str) use($closedAlert){
	return in_array($str, $closedAlert);
}
?>

<?php $this->set('headerParam', ['ptop'=>'1']) ?>

<?php /* 一覧表示 */ ?>
<?php $this->start('portal-top-itiran'.$kigyoSetting['表示順_未処理ﾃﾞｰﾀ']) ?>

<?php $this->end() ?>

<?php $this->start('portal-top-itiran'.$kigyoSetting['表示順_社外掲示板']) ?>
<?php if($showBbs && $bbs && array_filter($bbsWordAndCount)): ?>
<div id="accordionFour" role="tablist" class="panel-wrap">
	<div class="panel">
		<div class="panel-heading accord-head-top font-weight-bold" role="tab"
			id="headingFour" data-parent="#accordionFour" data-toggle="collapse"
			href="#collapseFour" aria-expanded="true"
			aria-controls="collapseFour">
			<div class="panel-title head-left text-white">
				<?= $this->Html->link('社外掲示板', ['controller'=>'bbs'],['onclick' =>'return true']) ?>
				<?php $unreadBbs = array_sum(Hash::extract($bbs, '{*}.{n}.未読投稿数ｽﾃｰﾀｽ有')) + array_sum(Hash::extract($bbs, '{*}.{n}.未読回答数'))  ?>
				<?php if($unreadBbs): ?>
				<?= $this->Form->postTag($unreadBbs,['controller' => 'bbs', 'action' => 'kensaku'], ['class' => 'badge bg-red', 'data' => ['apblnSearchChkUnread' => true]], 'span'); ?>
				<?php endif; ?>
			</div>
		</div>
		<div id="collapseFour" class="panel-collapse collapse in boxshadow top-itiran"
			role="tabpanel" aria-labelledby="headingfour">
			<table class="w-100  panel-table-bbs">
				<?php foreach ($bbs as $header => $content): ?>
				<tr class="panel-table-header acdn-button" data-target=".<?= $header ?>">
							<td colspan="6" class="title" style="padding: 5px; font-weight: bold;"><?= $header ?></th>
				</tr>
				<?php $bbscsv = implode(',', Hash::extract($content, '{n}.投稿番号')); ?>
				<?php if($bbsWordAndCount[$header] == 0) continue; ?>
					<?php foreach (array_slice($content,0,$bbsWordAndCount[$header]) as $row): ?>
					<?php $newFlg = $newEndDate <= new Datetime($row['掲載期間開始日']) || $newEndDate <= new Datetime($row['更新日付']) ?>
					<?php $unreadCount = ($row['未読投稿数ｽﾃｰﾀｽ有'] ?? 0) + ($row['未読回答数'] ?? 0); ?>
					<?php $kaitouCount = ($row['回答数'] && $header == '自投稿') ? '('.$row['回答数'].')' : false ?>
					<?php
					$tdClass = 'text-muted';
					if($header == '自投稿'){
						$tdClass = 'text-green';
					}else if($row['未読投稿数'] != 0){
						$tdClass = 'text-danger font-weight-bold';
					}
					?>
					<tr class="icon-row <?= $header ?>">
						<td class="panel-icon">
							<?= $this->AspitPortal->generateImpImage($row['重要ﾌﾗｸﾞ']) ?></td>
						</td>
						<td class="panel-icon">
							<?= $this->AspitPortal->generateFileImage($row['添付ﾌﾗｸﾞ']) ?></td>
						</td>
						<td class="panel-icon">
							<?= $this->AspitPortal->generateArrowImage(trim($row['ｱｲｺﾝ判定']) && isset($row['ﾒｰﾙｱﾄﾞﾚｽ']), true) ?></td>
						</td>
						<td class="panel-icon">
							<?= $this->AspitPortal->generateArrowImage(trim($row['ｱｲｺﾝ判定']) && !isset($row['ﾒｰﾙｱﾄﾞﾚｽ']), false) ?></td>
						</td>

						<td class="date-ymd <?= h($tdClass)?>"><?= (new DateTime($row['掲載期間開始日']))->format('Y.m.d') ?>
						</td>
						<td class="<?= h($tdClass)?>">&nbsp;<?= !empty($row['ﾒｰﾙｱﾄﾞﾚｽ']) ? $this->Html->link($row['投稿先名称'],'mailto:'.$row['ﾒｰﾙｱﾄﾞﾚｽ']) : h($row['投稿先名称']) ?></td>
					</tr>
					<tr class="content-row <?= $header ?>">
						<td class="td-new-bage" colspan="2">
							<?php if($newFlg): ?>
							<h5 class="font-weight-bold text-red">NEW</h5>
							<?php endif; ?>
						</td>
						
						<td class="td-new-bage" colspan="2">
							<?php if($unreadCount != 0): ?>
							<?= $this->Html->tag('span', $unreadCount, ['class' => 'badge bg-red']); ?>
							<?php endif; ?>
						</td>

						<td  colspan="2" class=" <?= h($tdClass)?>"><?= $this->Form->postLink($row['ﾀｲﾄﾙ'].$kaitouCount,['controller'=> 'bbs', 'action' => 'detail'], ['data'=> ['hidToukouCd' => $row['投稿番号'], 'hidToukouCdCsv' =>$bbscsv] ]); ?>
						</td>
					</tr>
				<?php endforeach; ?>
			<?php endforeach; ?>
			</table>
		</div>
	</div>
</div>
<?php endif; ?>
<?php $this->end() ?>

<?php $this->start('portal-top-itiran'.$kigyoSetting['表示順_社内掲示板']) ?>
<?php if($showBbsIntra && $bbsInt): ?>
<div id="accordionFive" role="tablist" class="panel-wrap">
	<div class="panel">
		<div class="panel-heading accord-head-top font-weight-bold" role="tab"
			id="headingFive" data-parent="#accordionFive" data-toggle="collapse"
			href="#collapseFive" aria-expanded="true"
			aria-controls="collapseFive">
			<div class="panel-title head-left text-white">
				<?= $this->Html->link('社内掲示板', ['controller'=>'bbsInt'],['onclick' =>'return true']) ?>
				<?php $unreadIntra = array_sum(array_column($bbsInt, '未読投稿数ｽﾃｰﾀｽ有')) + array_sum(array_column($bbsInt, '未読回答数'))  ?>
				<?php if($unreadIntra > 0): ?>
				<?= $this->Form->postTag($unreadIntra,['controller' => 'bbsInt', 'action' => 'kensaku'], ['class' => 'badge bg-red', 'data' => ['apblnSearchChkUnread' => true]], 'p'); ?>
				<?php endif; ?>
			</div>
		</div>
		<div id="collapseFive" class="panel-collapse collapse in boxshadow top-itiran"
			role="tabpanel" aria-labelledby="headingFive">
			<table class="w-100 panel-table-bbs-int">
				<?php $bbscsv = implode(',', Hash::extract($bbsInt, '{n}.投稿番号')); ?>
				<?php foreach (array_slice($bbsInt,0,$kigyoSetting['表示行数_社内掲示板']) as $detail): ?>
				<?php $newFlg = $newEndDate <= new Datetime($detail['掲載期間開始日']) || $newEndDate <= new Datetime($detail['更新日付']) ?>
				<?php $unreadCount = $detail['未読投稿数ｽﾃｰﾀｽ有'] + $detail['未読回答数']; ?>
				<?php $kaitouCount = ($detail['回答数'] && $detail['自投稿ﾌﾗｸﾞ'])  ? '('.$detail['回答数'].')' : false ?>
				<?php
					$rowClass = 'text-muted';
					if($detail['自投稿ﾌﾗｸﾞ']){
						$rowClass = 'text-green';
					}else if($detail['未読投稿数'] != 0){
						$rowClass = 'text-danger font-weight-bold';
					}
				?>
				<tr class="icon-row <?= $rowClass ?>">
					<td class="panel-icon">
						<?= $this->AspitPortal->generateImpImage($detail['重要ﾌﾗｸﾞ']) ?>
					</td>
					<td class="panel-icon">
						<?= $this->AspitPortal->generateFileImage($detail['添付ﾌﾗｸﾞ']) ?>
					</td>
					<td class="panel-icon">
						<?= $this->AspitPortal->generateArrowImage(trim($detail['ｱｲｺﾝ判定']) && !$detail['自投稿ﾌﾗｸﾞ'], true) ?>
					</td>
					<td class="panel-icon">
						<?= $this->AspitPortal->generateArrowImage(trim($detail['ｱｲｺﾝ判定']) && $detail['自投稿ﾌﾗｸﾞ'], false) ?>
					</td>
					<td class="date-ymd">
						<?= (new DateTime($detail['掲載期間開始日']))->format('Y.m.d') ?>
					</td>
					<td class=""><?= !empty($detail['ﾒｰﾙｱﾄﾞﾚｽ']) ? $this->Html->link($detail['投稿先名称'],'mailto:'.$detail['ﾒｰﾙｱﾄﾞﾚｽ']) : h($detail['投稿先名称']) ?></td>
				</tr>
				<tr class="content-row <?= $rowClass ?>">
					<td class="td-new-bage" colspan="2">
						<?php if($newFlg): ?>
						<h5 class="font-weight-bold text-red">NEW</h5>
						<?php endif; ?>
					</td>
					<td class="td-new-bage" colspan="2">
						<?php if($unreadCount != 0): ?>
						<?= $this->Html->tag('span', $unreadCount, ['class' => 'badge bg-red']); ?>
						<?php endif; ?>
					</td>
					<td class="" colspan="2">
						<?= $this->Form->postLink($detail['ﾀｲﾄﾙ'].$kaitouCount,['controller'=> 'bbsInt', 'action' => 'detail'], ['data'=> ['hidToukouCd' => $detail['投稿番号'], 'hidToukouCdCsv' =>$bbscsv] ]); ?>
					</td>
				</tr>
			<?php endforeach; ?>
			</table>
		</div>
	</div>
</div>
<?php endif; ?>
<?php $this->end() ?>

<?php $this->start('portal-top-itiran'.$kigyoSetting['表示順_ASPITからのお知らせ']) ?>
<?php if($nomalInf): ?>
<div id="accordionSix" role="tablist" class="panel-wrap">
	<div class="panel">
		<div class="panel-heading accord-head-top font-weight-bold" role="tab"
			id="headingSix" data-parent="#accordionSix" data-toggle="collapse"
			href="#collapseSix" aria-expanded="true" aria-controls="collapseSix">
			<div class="panel-title head-left text-white">
				<?= $this->Html->link('ASPITからのお知らせ', ['controller' => 'inf'],['onclick' =>'return true']) ?>
			</div>
		</div>
		<div id="collapseSix" class="panel-collapse collapse in boxshadow top-itiran"
			role="tabpanel" aria-labelledby="headingSix"
			data-parent="#accordionSix">
			<table class="w-100 panel-table-inf">
				<?php foreach (array_slice($nomalInf,0,$portalControl['お知らせ表示件数']) as $inf): ?>
				<?php $newFlg = $newEndDate <= new Datetime($inf['掲載開始日']) || $newEndDate <= new Datetime($inf['更新日付']) ?>
				<tr class="text-muted">
					<td class="icon-table">
						<table class="">
							<tr>
								<td class="panel-icon">
									<?= $this->AspitPortal->generateImpImage($inf['重要ﾌﾗｸﾞ']) ?>
								</td>
								<td class="panel-icon">
									<?= $this->AspitPortal->generateFileImage($inf['ファイル名']) ?>
								</td>
								<td class="panel-icon"></td>
								<td class="panel-icon"></td>
							</tr>
							<tr>
								<td class="new-icon" colspan="4" >
									<?php if($newFlg): ?>
									<h5 class="font-weight-bold text-red">NEW</h5>
									<?php endif; ?>
								</td>
							</tr>
						</table>
					</td>
					<td class="date-ymd "><?= (new DateTime($inf['掲載開始日']))->format('Y<\b\r>m.d') ?>
					</td>
					<td class=""><?= $this->Form->postLink($inf['ﾀｲﾄﾙ'],['controller' => 'inf', 'action' => 'meisai'],['data' => ['hidDtlFlg' => '0','hidToukouNo' =>$inf['投稿番号'], 'hidPhase' => 1, 'selHyoujiKensuList' => 10]]) ?></td>
				</tr>
				<?php endforeach; ?>
			</table>
		</div>
	</div>
</div>
<?php endif; ?>
<?php $this->end() ?>

<?php /* 未処理件数取得のため先にタブコンテンツを作成 */ ?>
<?php
$tabMenuDetail = ['quickViewMenu' => ['class' => '', 'unprog' => 0]] + ['shortcut' => ['class' => '', 'unprog' => 0]] + array_fill_keys(Hash::extract($tabMenu,'{n}.ﾒﾆｭｰ番号'), ['class' => '', 'unprog' => 0]);
if(!$shortcutEnable){
	unset($tabMenuDetail['shortcut']);
}
if(!$quickViewMenu){
	unset($tabMenuDetail['quickViewMenu']);
}
if( $topMenuId && array_key_exists((int)$topMenuId, $tabMenuDetail)){
	$tabMenuDetail[(int)$topMenuId]['class'] = 'active';
}else{
	$tabMenuDetail[key($tabMenuDetail)]['class'] ='active';
}
?>
<?php $this->start('portal-top-tab-content') ?>
<div id="tab-content" class="tab-content clearfix">
	<?php if($quickViewMenu): ?>
	<div class="tab-pane <?= $tabMenuDetail['quickViewMenu']['class']  ?>" id="MenuId=quickViewMenu">
		<ul class="list-group nopadding-margin">
		<?php foreach ($quickViewMenu as $item): ?>
			<li class="list-group-item">
				<?php
					echo $this->Html->link(
						$item['ﾀｲﾄﾙ']
						,Configure::read('AspitPortal.rootUrl').LinkConverter::convertParamUrl( $item ['LinkURL'], 'popup=1')
						,[
							'class' => 'firstview-link'
							,'data-is-sp' => $this->isSmartphone()
							,'data-is-android' => $this->eqDeviceType(Device::ANDROID)
						]
					);
				?>
			</li>
		<?php endforeach; ?>
		</ul>
	</div>
	<?php endif; ?>

	<?php
	if($shortcutEnable):
	?>
	<div class="tab-pane <?= $tabMenuDetail['shortcut']['class']  ?>" id="MenuId=shortcut">
		<ul class="list-group nopadding-margin">
			<li class="list-group-item edit-shortcut">
				<?= $this->Html->image('Portal/top/ショートカット.png') ?>
				<?= $this->Html->link('ショートカット設定', ['action' => 'shortcut']) ?>
			</li>
		<?php foreach ($shortcutMenu as $item): ?>
			<li class="list-group-item">
				<?php
				if($item['isPopUp'] ?? false){
					echo $this->Form->linkWithForm(
						$item['ﾀｲﾄﾙ']
						,[]
						,[	
							'data' =>
								[
										'strPath' => LinkConverter::convertAspUrl ( $item ['LinkURL'] )
										,'MenuId' => $item ['ﾒﾆｭｰID']
										, 'TopMenuId' => 'shortcut'
										, 'isPost' => $item['isPost']
								],
							'class' => 'popup-form-link',
							'target' =>  $item['isTimeRecorder'] ? 'TimeRecorder' : 'subWindow' ,
							'data-is-timerecorder' => $item['isTimeRecorder'],
							'data-is-sp' => $this->isSmartphone(),
							'data-is-android' => $this->eqDeviceType(Device::ANDROID)
						]
					);
				}else{
					echo $this->Form->postLink(
						$item['ﾀｲﾄﾙ']
						,[]
						,['data' =>
								[
										'strPath' => LinkConverter::convertAspUrl ( $item ['LinkURL'] )
										,'MenuId' => $item ['ﾒﾆｭｰID']
										, 'TopMenuId' => 'shortcut'
								]
						]
					);
				}?>
			</li>
		<?php endforeach; ?>
		</ul>
	</div>
	<?php endif;?>

	<?php foreach ($tabMenu as $key => $tabs): ?>
	<div class="tab-pane <?= $tabMenuDetail[$key]['class'] ?>" id="MenuId=<?= h($key) ?>">
		<ul class="list-group nopadding-margin">
		<?php if(isset($tabs['portal'])): ?>
			<li class="list-group-item">
				<?= $this->Form->postLink(
					$tabs['portal']['text']
					,[]
					,['data' =>
							[
									'strPath' => LinkConverter::convertAspAppUrl($tabs['portal']['link'])
									, 'MenuId' => $key
									, 'TopMenuId' => $key
							]
					]
					) ?>
			</li>
		<?php endif; ?>
		<?php foreach ($tabs['submenu'] as $subMenu): ?>
			<li class="list-group-item list-heading">
				<?= $this->Html->image('Portal/s_icon/'.$subMenu['ｱｲｺﾝ画像']) ?><?= h($subMenu['名称']) ?>
			</li>
			<?php foreach ($subMenu['items'] as $item): ?>
			<li class="list-group-item">
				<?php
				if($item['isPopUp'] ?? false){
					echo $this->Form->linkWithForm(
						$item['ﾀｲﾄﾙ']
						,[]
						,[
							'data' =>
								[
										'strPath' => LinkConverter::convertAspUrl ( $item ['LinkURL'] )
										, 'MenuId' => $key
										, 'TopMenuId' => $key
										, 'isPost' => $item['isPost']
								],
							'class' => 'popup-form-link',
							'target' => $item['isTimeRecorder'] ? 'TimeRecorder': 'subWindow' ,
							'data-is-timerecorder' => $item['isTimeRecorder'],
							'data-is-sp' => $this->isSmartphone(),
							'data-is-android' => $this->eqDeviceType(Device::ANDROID)
						]
					);
				}else{
					echo $this->Form->postLink(
						$item['ﾀｲﾄﾙ']
						,[]
						,['data' =>
								[
										'strPath' => LinkConverter::convertAspUrl ( $item ['LinkURL'] )
										, 'MenuId' => $key
										, 'TopMenuId' => $key
								]
						]
					);
				}?>
				<?php
					$unprogCount = array_sum(Hash::extract($unProgData ?? [], '{n}[linkUrl=/'.preg_quote($item['LinkURL'],'/').'/].data.count'));
					$tabMenuDetail[$key]['unprog'] += $unprogCount;
				?>
				<?php if($unprogCount): ?><span class="badge bg-red"><?= h($unprogCount) ?></span><?php endif; ?>
			</li>
			<?php endforeach; ?>
		<?php endforeach; ?>
		</ul>
	</div>
	<?php $isFirst = false; ?>
	<?php endforeach; ?>
</div>
<?php $this->end() ?>
<?php
	$portalZone = [
			'ASPITからの<br>お知らせ' => [
					'link' => [
							'controller' => 'inf'
					] ,
					'class' => 'btn btn-primary',
					'title' => 'ASPITからのお知らせ一覧画面を表示します'
			]
	];
	if (in_array($session->logonUserType(), [UserType::SHIIRE, UserType::HONBU, UserType::TENPO])) {
		$portalZone ['社内掲示板'] = [
				'link' => [
						'controller' => 'bbsInt'
				],
				'unread' => $unreadIntra ?? 0,
				'class' => 'btn btn-warning',
				'title' => '社内情報一覧画面を表示します'
		];
	}

	if ($portalMenu['showBbs']) {
		$portalZone ['社外掲示板'] = [
				'link' => [
						'controller' => 'bbs'
				] ,
				'unread' => $unreadBbs ?? 0,
				'class' => 'btn btn-block btn-success',
				'title' => '社外情報一覧画面を表示します'
		];
	}
?>




<?php /* 画面描画 */ ?>
<?php foreach ($popUpImp as $inf): ?>
<?php if($isClosed(trim($inf['投稿番号']))) { continue; }?>
<div 
	id="<?= h(trim($inf['投稿番号'])) ?>"
	class="alert alert-danger fade in nomargin aspitimp"
	role="alert"
	data-url="<?= $this->Url->build(['action' => 'ajaxCloseAlert',trim($inf['投稿番号'])]) ?>" >
	<table>
		<tr>
			<td class="title">重要なお知らせ！</td>
			<td>
				<button type="button" class="close text-black" style="opacity: 1.0;" data-dismiss="alert" aria-label="Close">
					<?= $this->Html->image('Portal/icon/sozai_cman_jp_20180424102842.png', ['style' => 'width: 18px;' ]) ?>
				</button>
			</td>
		</tr>
		<tr>
			<td class="content">
				<?= h(StringUtility::formatYMDWjp($inf['掲載開始日'])) ?><br>
				<?= h($inf['ﾀｲﾄﾙ']) ?>
			</td>
			<td>
			</td>
		</tr>
		<tr>
			<td class="content" colspan="2"><?= h($inf['内容']) ?></td>
		</tr>
		<?php if($inf['ファイル名']): ?>
		<tr>
			<?php
				$farr = explode(".", h($inf['ファイル名']));
				$data['hidImageFlg'] = in_array(strtoupper($farr[1]), ["JPEG", "JPG", "GIF", "TIF", "TIFF", "TIF", "PNG", "BMP"]) ? "1" : "";
				$data['hidPdfFlg'] = strtoupper($farr[1]) == "PDF" ? "1" : "";
				$data['hidFileRealOld'] = h($inf['ファイル名']);
				$data['hidGamenFlg'] = "0";
				$data['hidOldFlg'] = "0";
				$data['hidToukouNo'] = $inf['投稿番号'];
			?>
			<?= $this->Form->create(
					false
					,[
							'url' => [
									"controller" => "imp"
									,"action" => "filedownload"
							], "method" => 'get'
							,"target" => $this->eqDeviceType(Device::IOS) ? '_blank' : (($data['hidImageFlg'] || $data['hidPdfFlg']) ? "subWinDownLoad" : "_self")
							,"data-popup-download" => ($data['hidImageFlg'] || $data['hidPdfFlg'])
					 ]
				); ?>
				<?php foreach($data as $key => $val): ?>
					<?= $this->Form->hidden($key, ['val' => $val]) ?>
				<?php endforeach; ?>
				<td class="content" colspan="2">
					<?= $this->Form->submit($inf['ファイル名'].' ', ['class' => 'btn btn-link pointer']) ?>
				</td>
			<?= $this->Form->end(); ?>
		</tr>
		<?php endif; ?>
		<?php if($session->adminUserType() != UserType::ASPIT): ?>
			<tr>
				<td colspan="2">
					<?= $this->Form->create(null,['url'=> false, 'class' => 'read-submit-conf', 'data-url' => $this->Url->build(['action' => 'ajaxShowInfImp'])]) ?>
					<a class="read-submit-check pull-right">確認済みチェック</a>
						<?= $this->Form->hidden('hidToukouCd', ['value' => $inf['投稿番号']]); ?>
					<?= $this->Form->end() ?>
				</td>
			</tr>
		<?php endif; ?>
	</table>
</div>
<?php endforeach; ?>
<?php if(($showPasswordAlert ?? false) && !$isClosed('password')): ?>
<div class="alert alert-danger fade in nomargin" role="alert"
	data-url="<?= $this->Url->build(['action' => 'ajaxCloseAlert', 'password']) ?>">
	<table>
		<tr>
			<td class="content">
				<?= $passKigen->format('%r%d') ?>日後にパスワードの有効期限が切れます。会員様個人情報からパスワードを変更してください。
			</td>
			<td>
				<button type="button" class="close text-dark" data-dismiss="alert"
					aria-label="Close" style="opacity: 1.0;">
					<?= $this->Html->image('Portal/icon/sozai_cman_jp_20180424102842.png', ['style' => 'width: 18px;' ]) ?>
				</button>
			</td>
		</tr>
	</table>
</div>
<?php endif; ?>
<?php if($kinkyuExist && !$isClosed('personal')): ?>
<div class="alert alert-danger fade in nomargin" role="alert"
	data-url="<?= $this->Url->build(['action' => 'ajaxCloseAlert', 'personal']) ?>">
	<table>
		<tr>
			<td class="content">
				会員様個人情報から緊急連絡先を登録してください。</td>
			<td>
				<button type="button" class="close text-dark" data-dismiss="alert"
					aria-label="Close" style="opacity: 1.0;">
					<?= $this->Html->image('Portal/icon/sozai_cman_jp_20180424102842.png', ['style' => 'width: 18px;' ]) ?>
				</button>
			</td>
		</tr>
	</table>
</div>
<?php endif;?>

<?php if(!empty($topMessages)): ?>
<div id="AspitTopMessage" class="carousel slide slide-background" data-ride="carousel">
	<div class="carousel-inner" role="listbox">
		<?php foreach ($topMessages as $num => $message): ?>
			<div class="slide text-white text-center item <?= !$num ? 'active' : '' ?>">
				<?= h( $message['内容1'] ) ?><br />
				<?= h( $message['内容2'] ) ?><br />
			</div>
		<?php endforeach; ?>
	</div>
	<ol class="carousel-indicators">
		<?php foreach ($topMessages as $num => $message): ?>
			<li class="<?= !$num ? 'active' : '' ?>" data-target="#AspitTopMessage" data-slide-to="<?= $num ?>"></li>
		<?php endforeach; ?>
	</ol>
</div>
<?php endif;?>
<div class="row-eq-height button-row">
	<?php foreach ($portalZone as $title => $item): ?>
	<div class="col-xs-<?= 12 / count($portalZone) ?> nopadding-margin partition">
		<?php
					$badge = ($item['unread'] ?? false) ? $this->Form->postTag(
							$item['unread']
							, $item['link'] + ['action' => 'kensaku']
							, ['class' => 'badge bg-red pull-right right-bottom' , 'data' => ['apblnSearchChkUnread' => true]]
							, 'span')
					: '' ?>
		<?=
		$badge.$this->Html->link(
				$this->Html->tag('h6', $title),
				$item['link'],
				['escapeTitle' => false, 'class' => 'btn btn-asp', ]
		)
		?>
	</div>
	<?php endforeach; ?>
</div>

<div id="tabAffixWrap">
	<ul id="scroller" class="nav nav-pills">
	<?php
	if($quickViewMenu):
	?>
	<li id="tab01" class="<?= $tabMenuDetail['quickViewMenu']['class']  ?>">
		<a href="#MenuId\=quickViewMenu" data-toggle="tab" aria-expanded="false">
			<table style="width:100%; height:100%;">
				<tbody><tr>
					<td>
						<?= $this->Html->image('Portal/s_icon/クイックビュースマホアイコン.gif') ?>
					</td>
					<td></td>
				</tr>
				<tr>
					<td colspan="2">
						クイックビュー
					</td>
				</tr>
			</tbody></table>
		</a>
	</li>
	<?php endif;?>
	<?php
	if($shortcutEnable):
	?>
	<li id="tab01" class="<?= $tabMenuDetail['shortcut']['class']  ?>">
		<a href="#MenuId\=shortcut" data-toggle="tab" aria-expanded="false">
			<table style="width:100%; height:100%;">
				<tbody><tr>
					<td>
						<?= $this->Html->image('Portal/s_icon/お気に入り.png') ?>
					</td>
					<td></td>
				</tr>
				<tr>
					<td colspan="2">
						ショートカット
					</td>
				</tr>
			</tbody></table>
		</a>
	</li>
	<?php endif;?>
	<?php foreach ($tabMenu as $key => $item): ?>
		<li id="tab<?= h($key) ?>" class="<?= $tabMenuDetail[$key]['class']  ?>">
			<a href="#MenuId\=<?= h($key) ?>" data-toggle="tab">
				<table style="width:100%; height:100%;">
					<tr>
						<td>
							<?= $this->Html->image('Portal/s_icon/'.$item['ｱｲｺﾝ画像']) ?>
						</td>
						<td>
							<?php if($tabMenuDetail[$key]['unprog'] ?? false): ?>
							<span class="badge bg-red"><?= h( $tabMenuDetail[$key]['unprog'] ) ?></span>
							<?php endif; ?>
						</td>
					</tr>
					<tr>
						<td colspan="2">
							<?= h($item['ﾒﾆｭｰ名']) ?>
						</td>
					</tr>
				</table>
			</a>
		</li>
	<?php $isFirst = false; ?>
	<?php endforeach; ?>
	</ul>
</div>
<?= $this->fetch('portal-top-tab-content') ?>

<?php if($session->logonUserType() == UserType::SHIIRE): ?>
<div class="panel-wrap">
	<input type="button" value="発注締状況" class="btn btnHacchuSime" onclick="ajPopShime();" data-url="<?= $this->Url->build(['controller' => 'tjf370', 'prefix' => 'food/juchu']) ?>">
</div>
<?php endif;?>

<p id="page-top"><a href="#wrap"><?= $this->Html->image('portal/top/トップ.png')?></a></p>
<p id="page-bbs"><a href="#wrap"><?= $this->Html->image('portal/top/掲示板.png')?></a></p>

<?= $this->fetch('portal-top-itiran1') ?>
<?= $this->fetch('portal-top-itiran2') ?>
<?= $this->fetch('portal-top-itiran3') ?>
<?= $this->fetch('portal-top-itiran4') ?>

<div class="col-md-12" style="height: 100px"></div>

<?php if($showModals): ?>
<!-- ASPITからのお知らせ  -->
<?php foreach($popUpImp ?? [] as $key => $inf): ?>
<!-- 重要なお知らせモーダルウィンドウの中身 -->
<div class="modal pop-up-modal" id="modal_inf_<?= $key ?>" data-backdrop="static">
	<div id="accordionOne fade show alert-dismissible" role="alert" class="alert col-md-12 aspitimp">
		<div class="panel">
			<div class="panel-heading aspitimphead font-weight-bold">
				<div class="head-left text-dark font-weight-bold" style="font-size: 20px;">
					<?= $this->Html->image('Portal/common/parts_6.png', ['style' => 'width:36px;' ]) ?>&nbsp;重要なお知らせ
					<button type="button" class="close modal-close" data-dismiss="modal" style="opacity:1">
						<?= $this->Html->image('Portal/icon/sozai_cman_jp_20180424102842.png', ['style' => 'width: 18px; margin-top: 8px;' ]) ?>
					</button>
				</div>
				<div class="head-right">
				</div>
			</div>
			<div class="panel-body boxshadow font-weight-bold aspitimpnote">
				<p class="panel-text text-danger">
					<?= h(StringUtility::formatYMDWjp($inf['掲載開始日'])) ?><br>
					<?= h($inf['ﾀｲﾄﾙ']) ?><br><br>
					<?= nl2br(h($inf['内容'])) ?>
				</p>
				<?php if($inf['ファイル名']): ?>
					<?php
						$farr = explode(".", h($inf['ファイル名']));
						$data['hidImageFlg'] = in_array(strtoupper($farr[1]), ["JPEG", "JPG", "GIF", "TIF", "TIFF", "TIF", "PNG", "BMP"]) ? "1" : "";
						$data['hidPdfFlg'] = strtoupper($farr[1]) == "PDF" ? "1" : "";
						$data['hidFileRealOld'] = h($inf['ファイル名']);
						$data['hidGamenFlg'] = "0";
						$data['hidOldFlg'] = "0";
						$data['hidToukouNo'] = $inf['投稿番号'];
					?>
					<?= $this->Form->create(
							false
							,[
									'url' => [
											"controller" => "imp"
											,"action" => "filedownload"
									]
									, "method" => 'get'
									,"target" =>  $this->eqDeviceType(Device::IOS) ? '_blank' : (($data['hidImageFlg'] || $data['hidPdfFlg']) ? "subWinDownLoad" : "_self")
									,"data-popup-download" => ($data['hidImageFlg'] || $data['hidPdfFlg'])
							 ]
						); ?>
					<?php foreach($data as $key => $val): ?>
						<?= $this->Form->hidden($key, ['val' => $val]) ?>
					<?php endforeach; ?>

					<?= $this->Form->submit($inf['ファイル名'].' ', ['class' => 'btn btn-link pointer pull-left']) ?>
					<?= $this->Form->end(); ?>
				<?php endif; ?>
				<?php if($session->adminUserType() != UserType::ASPIT): ?>
					<?= $this->Form->create(
							false
							, [
									'url' => false
									, 'class' => 'modal-read-submit'
									, 'data-url' => $this->Url->build(['action' => 'ajaxShowInfImp'])
									,'data-close' => trim('#'.$inf['投稿番号'])]); ?>
					<?= $this->Form->hidden('hidToukouCd', ['value' => $inf['投稿番号']]); ?>
					<?= $this->Form->submit('確認済みチェック',['class' => 'btn btn-link right pull-right']) ?>
					<?= $this->Form->end(); ?>
				<?php endif; ?>
			</div>
		</div>
	</div>
</div>
<?php endforeach; ?>

<?php foreach($popUpInf ?? [] as $key => $inf): ?>
<!-- 重要なお知らせモーダルウィンドウの中身 -->
<div class="modal pop-up-modal" id="modal_inf_<?= $key ?>" data-backdrop="static">
	<div id="accordionOne fade show alert-dismissible" role="alert" class="alert col-md-12 aspitimp">
		<div class="panel">
			<div class="panel-heading aspitinfhead font-weight-bold">
				<div class="head-left text-white font-weight-bold" style="font-size: 20px;">
					&nbsp;お知らせ

					<button type="button" class="close modal-close" data-dismiss="modal" style="opacity:1">
						<?= $this->Html->image('Portal/icon/sozai_cman_jp_20180424102842.png', ['style' => 'width: 18px; margin-top: 4px;' ]) ?>
					</button>
				</div>
				<div class="head-right">
				</div>
			</div>
			<div class="panel-body boxshadow font-weight-bold aspitimpnote">
				<p class="panel-text text-danger">
					<?= h(StringUtility::formatYMDWjp($inf['掲載開始日'])) ?><br>
					<?= h($inf['ﾀｲﾄﾙ']) ?><br><br>
					<?= nl2br(h($inf['内容'])) ?>
				</p>
				<?php if($inf['ファイル名']): ?>
					<?php
						$farr = explode(".", h($inf['ファイル名']));
						$data['hidImageFlg'] = in_array(strtoupper($farr[1]), ["JPEG", "JPG", "GIF", "TIF", "TIFF", "TIF", "PNG", "BMP"]) ? "1" : "";
						$data['hidPdfFlg'] = strtoupper($farr[1]) == "PDF" ? "1" : "";
						$data['hidFileRealOld'] = h($inf['ファイル名']);
						$data['hidGamenFlg'] = "0";
						$data['hidOldFlg'] = "0";
						$data['hidToukouNo'] = $inf['投稿番号'];
					?>
					<?= $this->Form->create(
							false
							,[
									'url' => [
											"controller" => "inf"
											,"action" => "filedownload"
									]
									, "method" => 'get'
									,"target" =>  $this->eqDeviceType(Device::IOS) ? '_blank' : (($data['hidImageFlg'] || $data['hidPdfFlg']) ? "subWinDownLoad" : "_self")
									,"data-popup-download" => ($data['hidImageFlg'] || $data['hidPdfFlg'])
							 ]
						); ?>
					<?php foreach($data as $key => $val): ?>
						<?= $this->Form->hidden($key, ['val' => $val]) ?>
					<?php endforeach; ?>

					<?= $this->Form->submit($inf['ファイル名'].' ', ['class' => 'btn btn-link pointer pull-left']) ?>
					<?= $this->Form->end(); ?>
				<?php endif; ?>
				<?php if($session->adminUserType() != UserType::ASPIT): ?>
					<?= $this->Form->create(
							false
							, [
									'url' => false
									, 'class' => 'modal-read-submit'
									, 'data-url' => $this->Url->build(['action' => 'ajaxShowInf'])
									,'data-close' => trim('#'.$inf['投稿番号'])]); ?>
					<?= $this->Form->hidden('hidToukouCd', ['value' => $inf['投稿番号']]); ?>
					<?= $this->Form->submit('確認済みチェック',['class' => 'btn btn-link right pull-right']) ?>
					<?= $this->Form->end(); ?>
				<?php endif; ?>
			</div>
		</div>
	</div>
</div>
<?php endforeach; ?>


<!-- パスワード変更 -->
<?php if($showPasswordModal ?? false): ?>
<div class="modal password pop-up-modal" id="myModal3">
	<div id="accordionOne fade show alert-dismissible" role="alert" class="alert col-md-12 aspitimp">
		<div class="panel">
			<div class="panel-heading aspitinfhead font-weight-bold">
				<div class="head-left text-white font-weight-bold" style="font-size: 20px;">
					&nbsp;パスワード変更

					<button type="button" class="close" data-dismiss="modal" style="opacity:1">
						<?= $this->Html->image('Portal/icon/sozai_cman_jp_20180424102842.png', ['style' => 'width: 18px; margin-top: 4px;' ]) ?>
					</button>
				</div>
				<div class="head-right">
				</div>
			</div>
			<div class="panel-body boxshadow font-weight-bold aspitimpnote">
				<div class="pop-password-div">
					<?= $this->Form->create(null, ['url' => false, 'id' => 'PasswordForm', 'data-url' => $this->Url->build(['action' => 'ajaxChangePassword'])]); ?>
					<table>
						<tbody>
							<tr>
							<td class="maintable">
								<table>
									<tbody>
										<tr>
											<td class="message" colspan="2">パスワードの有効期限が過ぎています。<br>パスワードを変更してください。</td>
										</tr>
									</tbody>
								</table>
								<table class="w-100 table-bordered">
									<tr>
										<th class="table-cell-label"><h5 class="font-weight-bold">会員様コード</h5></th>
										<td>
											<h5><?= $session->logonUserId() ?> </h5>
										</td>
									</tr>
									<tr>
										<th class="table-cell-label"><h5 class="font-weight-bold">旧パスワード</h5></th>
										<td>
											<?= $this->Form->control('ord_password', ['label' => false, 'type' => 'password', 'class' => 'form-control' ,'aria-describedby'=>'basic-addon1' ,'maxlength' => 8]); ?>
										</td>
									</tr>
									<tr>
										<th class="table-cell-label"><h5 class="font-weight-bold">新パスワード</h5></th>
										<td>
											<?= $this->Form->control('password', ['label' => false, 'type' => 'password', 'class' => 'form-control','aria-describedby'=>'basic-addon2' ,'maxlength' => 8]); ?>
										</td>
									</tr>
									<tr>
										<th class="table-cell-label"><h5 class="font-weight-bold">新パスワード(再入力)</h5></th>
										<td>
											<?= $this->Form->control('confirm_password', ['label' => false, 'type' => 'password', 'class' => 'form-control','aria-describedby'=>'basic-addon3' ,'maxlength' => 8]); ?>
										</td>
									</tr>
								</table>
							</td>
						</tr>
						<tr class="center">
							<td class="btnborder">
								<?= $this->Form->button('パスワード設定',['class' => 'btn btn-passwordset', 'type' => 'button']) ?>
							</td>
						</tr>
					</tbody>
				</table>
				<?= $this->Form->end(); ?>
			</div>
		</div>
	</div>
</div>
<?php endif; ?>
<?php endif; ?>
