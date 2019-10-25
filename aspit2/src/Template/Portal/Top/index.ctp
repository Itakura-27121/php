<?php use Cake\Utility\Hash;
use App\Common\Enum\UserType;
use App\Common\Item\AspitSession;
use App\Common\Utility\Portal\LinkConverter;
use App\Common\Utility\StringUtility;
?>


<?php $newEndDate = new DateTime(($portalControl['NEW表示期間'] ?? 0) . ' days ago'); ?>
<?php
if(!empty($password)){
	$date = new DateTime(date('Y/m/d'));
	$kousinDate = new DateTime($password['更新日付'] ?? '');
	$passKigen = (new DateTime($password['更新日付'] ?? ''))->setTime(0,0,0)->add(new DateInterval('P'.($password['ﾊﾟｽﾜｰﾄﾞ期限'] ?? 0).'D'));
	$alertKigen = (new DateTime($password['更新日付'] ?? ''))->setTime(0,0,0)
					->add(new DateInterval('P'.($password['ﾊﾟｽﾜｰﾄﾞ期限'] ?? 0).'D'))
					->sub(new DateInterval('P'.(isset($password['ﾊﾟｽﾜｰﾄﾞ期限警告']) ? $password['ﾊﾟｽﾜｰﾄﾞ期限警告'] + 1 : 0).'D'))
					->setTime(0,0,0);
	$showPasswordAlert = $alertKigen < $date && $passKigen > $date;
	$showPasswordModal = $passKigen <= $date;

	$passKigen = $date->diff($passKigen);

}

$isClosed = function($str) use($closedAlert){
	return in_array($str, $closedAlert);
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

$aspitSession = new AspitSession($this->request->session());
?>
<?php $this->set('headerParam', ['ptop'=>'1']) ?>

<?php $this->start('AspitCss'); ?>
<?php $this->end() ?>
<?php $this->start('header'); ?>
<div class="row bg-blue nomargin"><!-- second-header -->
	<div id="carousel" class="carousel-fade col-md-12 topmessage carousel slide" data-ride="carousel">
		<div class="carousel-inner">
		<?php foreach ($topMessages ?? [] as $key => $message): ?>
		<div class="item <?= !($key) ? 'active' : '' ?>" data-slide="next" href="#carousel">
			<?= h( $message['内容1'].$message['内容2'] ) ?>
		</div>
		<?php endforeach; ?>
		<?php if(!($topMessages ?? false)): ?>
		<div class="item active" data-slide="next" href="#carousel"></div>
		<?php endif; ?>
		</div>
	</div>
</div>
<div class="row bg-blue nomargin">
	<ul class="nav nav-tabs nav-tabs-head header-tab col-md-12">
		<li class="nav-item nav-item-head header-tab-item active" >
			<a class="nav-link" href="#">ホーム</a>
		</li>
	</ul>
</div>

<?php $this->end() ?>

<?php $this->start('aside'); ?>

<ul class="list">

<?= $this->element('Portal/Top/side_menu') ?>
</ul>

<?php $this->end(); ?>

<?php /* 一覧表示 */ ?>
<?php $this->start('portal-top-itiran'.$kigyoSetting['表示順_未処理ﾃﾞｰﾀ']) ?>
<?php if($showUnProgData && !empty($unProgData)): ?>
<div id="accordionThree" role="tablist" class="col-md-12">
	<div class="panel2">
		<div class="panel-heading accord-head-mishori font-weight-bold" role="tab"  id="headingThree" data-parent="#accordionThree"  data-toggle="collapse"  href="#collapseThree" aria-expanded="true" aria-controls="collapseThree">
			<div class="panel-title head-left">
				<a class="collapse-button"> 未処理データ一覧 </a>
				<span class="float-right"><?= $this->Html->image('Portal/common/閉じる(ホワイト).png', ['style' => 'width:16px;']) ?></span>
			</div>
		</div>
		<div id="collapseThree" class="panel-collapse collapse in boxshadow top-itiran" role="tabpanel" aria-labelledby="headingThree">
			<table class="w-100 table-striped">
				<colgroup>
					<col style="width:20%;">
					<col style="width:25%;">
					<col style="width:14%;">
					<col style="width:14%;">
					<col style="width:27%;">
				</colgroup>
				<tbody>
				<?php foreach($unProgData as $unItem): ?>
					<tr class="text-primary font-weight-bold">
						<td style="padding:10px;">
							<label><?= $this->Form->postLink(
									$unItem['menu']['項目名称']
									,[]
									,['data' => ['strPath' => LinkConverter::convertParamUrl($unItem['url'], $unItem['param']), 'MenuId' => $unItem['id']]]
									) ?></label>
						</td>
						<td>
							<label><?= h($unItem['data']['件数取得日時']) ?></label>
						</td>
						<?php if(is_array($unItem['data']['未処理件数'])): ?>
						<td>
							<label><?= h($unItem['data']['未処理件数'][0]) ?></label>
						</td>
						<td>
							<label><?= h($unItem['data']['未処理件数'][1]) ?></label>
						</td>
						<?php else: ?>
						<td colspan="2">
							<label><?= h($unItem['data']['未処理件数'] ?? '') ?></label>
						</td>
						<?php endif; ?>
						<td>
						<?= h($unItem['data']['コメント'] ?? '') ?>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	</div>
</div>
<?php endif; ?>
<?php $this->end() ?>

<?php $this->start('portal-top-itiran'.$kigyoSetting['表示順_社外掲示板']) ?>
<?php if($showBbs && $bbs && array_filter($bbsWordAndCount)): ?>
<div id="accordionFour" role="tablist" class="col-md-12" >
	<div class="panel2">
		<div class="panel-heading accord-head-shagaiBBS font-weight-bold" role="tab" id="headingFour" data-parent="#accordionFour" data-toggle="collapse"  href="#collapseFour" aria-expanded="true" aria-controls="collapseFour">
			<div class="panel-title head-left">
				<?= $this->Html->link('社外掲示板', ['controller'=>'bbs']) ?>
				<?php $unreadBbs = array_sum(Hash::extract($bbs, '{*}.{n}.未読投稿数ｽﾃｰﾀｽ有')) + array_sum(Hash::extract($bbs, '{*}.{n}.未読回答数'))  ?>
				<?php if($unreadBbs): ?>
				<?= $this->Form->postTag($unreadBbs,['controller' => 'bbs', 'action' => 'kensaku'], ['class' => 'badge badge-pill badge-red', 'data' => ['apblnSearchChkUnread' => true]], 'p'); ?>
				<?php endif; ?>
				<span class="float-right"><?= $this->Html->image('Portal/common/閉じる(ホワイト).png', ['style' => 'width:16px;']) ?></span>
			</div>
		</div>
		<div id="collapseFour" class="panel-collapse collapse in boxshadow top-itiran" role="tabpanel" aria-labelledby="headingfour">
			<table class="w-100 table-striped">
				<?php foreach ($bbs as $header => $content): ?>
				<?php if($bbsWordAndCount[$header] == 0) continue; ?>
				<tbody>
					<tr>
						<th colspan="9" class="kubun acdn-button" data-target=".<?= h($header) ?>">
							<?= h($header) ?>
							<span class="float-right margin-right-10px">
								<?= $this->Html->image('Portal/common/閉じる(ホワイト).png', ['style' => 'width:10px;', 'class' =>$header.'-img']) ?>
							</span>
						</th>
					</tr>
					<?php $bbscsv = implode(',', Hash::extract($content, '{n}.投稿番号')); ?>
					<?php foreach (array_slice($content,0,$bbsWordAndCount[$header]) as $row): ?>
					<?php $newFlg = $newEndDate <= new Datetime($row['掲載期間開始日']) || $newEndDate <= new Datetime($row['更新日付']) ?>
					<?php $unreadCount = ($row['未読投稿数ｽﾃｰﾀｽ有'] ?? 0) + ($row['未読回答数'] ?? 0); ?>
					<?php $kaitouCount = ($row['回答数'] && !isset($row['ﾒｰﾙｱﾄﾞﾚｽ'])) ? '('.$row['回答数'].')' : false ?>
					<?php
					$rowClass = 'text-muted';
					if(!isset($row['ﾒｰﾙｱﾄﾞﾚｽ'])){
						$rowClass = 'text-green';
					}else if(($row['未読投稿数'] ?? 0) != 0){
						$rowClass = 'text-primary';
					}
					?>
					<tr class="<?= h($header) ?>">
						<td class="w-3 <?= $rowClass ?>">
						<?= $this->AspitPortal->generateImpImage($row['重要ﾌﾗｸﾞ']) ?></td>
						<td class="w-3 <?= $rowClass ?>">
						<?= $this->AspitPortal->generateFileImage($row['添付ﾌﾗｸﾞ']) ?></td>
						<td class="w-3 <?= $rowClass ?>">
						<?= $this->AspitPortal->generateArrowImage(trim($row['ｱｲｺﾝ判定']) && isset($row['ﾒｰﾙｱﾄﾞﾚｽ']), true) ?></td>
						<td class="w-3 <?= $rowClass ?>">
						<?= $this->AspitPortal->generateArrowImage(trim($row['ｱｲｺﾝ判定']) && !isset($row['ﾒｰﾙｱﾄﾞﾚｽ']), false) ?></td>
						<td class="w-3 <?= $rowClass ?>">
						<?= $this->AspitPortal->generateNewImage($newFlg) ?></td>
						<td class="w-10 date-ymd text-center <?= $rowClass ?>"><?= h((new DateTime($row['掲載期間開始日']))->format('Y.m.d')) ?></td>
						<td class="w-3 <?= $rowClass ?>"><?php if($unreadCount): ?><span class="badge badge-pill bg-red"><?= $unreadCount; ?></span><?php endif; ?></td>
						<td class="w-50 <?= $rowClass ?>"><?= $this->Form->postLink(h($row['ﾀｲﾄﾙ']).$kaitouCount,['controller'=> 'bbs', 'action'=>'detail'], ['data' => ['hidToukouCd' => $row['投稿番号'], 'hidToukouCdCsv' =>$bbscsv]] ); ?></td>
						<td class="<?= $rowClass ?>"><?= !empty($row['ﾒｰﾙｱﾄﾞﾚｽ']) ? $this->Html->link($row['投稿先名称'],'mailto:'.$row['ﾒｰﾙｱﾄﾞﾚｽ'],['class' => 'nopadding-margin']) : h($row['投稿先名称']) ?></td>
					</tr>
					<?php endforeach; ?>
				<?php endforeach; ?>
			</tbody></table>
		</div>
	</div>
</div>
<?php endif; ?>
<?php $this->end() ?>

<?php $this->start('portal-top-itiran'.$kigyoSetting['表示順_社内掲示板']) ?>
<?php if($showBbsIntra && $bbsInt && $kigyoSetting['表示行数_社内掲示板']): ?>
<div id="accordionFive" role="tablist" class="col-md-12">
	<div class="panel">
		<div class="panel-heading accord-head-shanaiBBS font-weight-bold"
			role="tab" id="headingFive" data-parent="#accordionFive"
			data-toggle="collapse" href="#collapseFive" aria-expanded="true"
			aria-controls="collapseFive">
			<div class="panel-title head-left">
				<?= $this->Html->link('社内掲示板', ['controller'=>'bbsInt']) ?>
				<?php $unreadIntra = array_sum(array_column($bbsInt, '未読投稿数ｽﾃｰﾀｽ有')) + array_sum(array_column($bbsInt, '未読回答数'))  ?>
				<?php if($unreadIntra > 0): ?>
				<?= $this->Form->postTag($unreadIntra,['controller' => 'bbsInt', 'action' => 'kensaku'], ['class' => 'badge badge-pill badge-red', 'data' => ['apblnSearchChkUnread' => true]], 'p'); ?>
				<?php endif; ?>
				<span class="float-right"><?= $this->Html->image('Portal/common/閉じる(ホワイト).png', ['style' => 'width:16px;']) ?></span>
			</div>
		</div>
		<div id="collapseFive" class="panel-collapse collapse in boxshadow top-itiran"
			role="tabpanel" aria-labelledby="headingFive"
			data-parent="#accordionFive">
			<table class="w-100 table-striped">
				<?php $bbscsv = implode(',', Hash::extract($bbsInt, '{n}.投稿番号')); ?>
				<?php foreach (array_slice($bbsInt,0,$kigyoSetting['表示行数_社内掲示板']) as $detail): ?>
				<?php $newFlg = $newEndDate <= new Datetime($detail['掲載期間開始日']) || $newEndDate <= new Datetime($detail['更新日付']) ?>
				<?php $unreadCount = $detail['未読投稿数ｽﾃｰﾀｽ有'] + $detail['未読回答数']; ?>
				<?php $kaitouCount =($detail['回答数'] && $detail['自投稿ﾌﾗｸﾞ']) ? '('.$detail['回答数'].')' : false ?>
				<?php
					$rowClass = 'text-muted';
					if($detail['自投稿ﾌﾗｸﾞ']){
						$rowClass = 'text-green';
					}else if($detail['未読投稿数'] != 0){
						$rowClass = 'text-primary';
					}
				?>
				<tr class="<?= $rowClass ?>">
					<td class="w-3 <?= $rowClass ?>">
						<?= $this->AspitPortal->generateImpImage($detail['重要ﾌﾗｸﾞ']) ?>
					</td>
					<td class="w-3 <?= $rowClass ?>">
						<?= $this->AspitPortal->generateFileImage($detail['添付ﾌﾗｸﾞ']) ?>
					</td>
					<td class="w-3 <?= $rowClass ?>">
						<?= $this->AspitPortal->generateArrowImage(trim($detail['ｱｲｺﾝ判定']) && !$detail['自投稿ﾌﾗｸﾞ'], true) ?>
					</td>
					<td class="w-3 <?= $rowClass ?>">
						<?= $this->AspitPortal->generateArrowImage(trim($detail['ｱｲｺﾝ判定']) && $detail['自投稿ﾌﾗｸﾞ'], false) ?>
					</td>
					<td class="w-3 <?= $rowClass ?>">
						<?= $this->AspitPortal->generateNewImage($newFlg) ?>
					</td>
					<td class="w-10 date-ymd text-center <?= $rowClass ?>"><?= h((new DateTime($detail['掲載期間開始日']))->format('Y.m.d')) ?></td>
					<td class="w-3 <?= $rowClass ?>"><?php if($unreadCount): ?><span class="badge badge-pill bg-red"><?= $unreadCount; ?></span><?php endif; ?></td>
					<td class="w-50 <?= $rowClass ?>"><?= $this->Form->postLink(h($detail['ﾀｲﾄﾙ']).$kaitouCount,['controller'=> 'bbsint', 'action'=>'detail'], ['data' => ['hidToukouCd' => $detail['投稿番号'], 'hidToukouCdCsv' =>$bbscsv]] ); ?></td>
					<td class="<?= $rowClass ?>"><?= !empty($detail['ﾒｰﾙｱﾄﾞﾚｽ']) ? $this->Html->link($detail['投稿先名称'],'mailto:'.$detail['ﾒｰﾙｱﾄﾞﾚｽ'],['class' => 'nopadding-margin']) : h($detail['投稿先名称']) ?></td>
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
<div id="accordionSix" role="tablist" class="col-md-12">
	<div class="panel">
		<div class="panel-heading accord-head-oshirase font-weight-bold"
			role="tab" id="headingSix" data-parent="#accordionSix"
			data-toggle="collapse" href="#collapseSix" aria-expanded="true"
			aria-controls="collapseSix">
			<div class="panel-title head-left">
				<?= $this->Html->link('ASPITからのお知らせ', ['controller' => 'inf']) ?>
				<span class="float-right"><?= $this->Html->image('Portal/common/閉じる(ホワイト).png', ['style' => 'width:16px;']) ?></span>
			</div>
		</div>
		<div id="collapseSix" class="panel-collapse collapse in boxshadow top-itiran"
			role="tabpanel" aria-labelledby="headingSix"
			data-parent="#accordionSix">
			<table class="w-100 table-striped">
				<?php foreach (array_slice($nomalInf,0,$portalControl['お知らせ表示件数']) as $inf): ?>
				<?php $newFlg = $newEndDate <= new Datetime($inf['掲載開始日']) || $newEndDate <= new Datetime($inf['更新日付']) ?>
				<tr class="text-primary">
					<td class="w-3">
						<?= $this->AspitPortal->generateImpImage($inf['重要ﾌﾗｸﾞ']) ?>
					</td>
					<td class="w-3">
						<?= $this->AspitPortal->generateFileImage($inf['ファイル名']) ?>
					</td>
					<td class="w-3"></td>
					<td class="w-3"></td>
					<td class="w-3">
						<?= $this->AspitPortal->generateNewImage($newFlg) ?>
					</td>
					<td class="w-10 date-ymd text-center"><?= h((new DateTime($inf['掲載開始日']))->format('Y.m.d')) ?></td>
					<td class="w-5"></td>
					<td class="w-50"><?= $this->Form->postLink(h($inf['ﾀｲﾄﾙ']),['controller' => 'inf', 'action' => 'meisai'],['data' => ['hidDtlFlg' => '0','hidToukouNo' =>$inf['投稿番号'], 'hidPhase' => 1, 'selHyoujiKensuList' => 10]]) ?></td>
					<td></td>
				</tr>
				<?php endforeach; ?>
			</table>
		</div>
	</div>
</div>
<?php endif; ?>
<?php $this->end() ?>

<div class="box">
<div class="row">
<main class="col-md-12 MainPane">
	<?php foreach ($popUpImp ?? [] as $inf): ?>
	<?php if($isClosed(trim($inf['投稿番号']))) { continue; }?>
	<div id="<?=h(trim($inf['投稿番号']))?>" role="alert" class="alert col-md-12 aspitimp" 
		data-url="<?= $this->Url->build(['action' => 'ajaxCloseAlert',trim($inf['投稿番号'])]) ?>">
		<div class="panel2">
			<div class="panel-heading aspitimphead font-weight-bold">
				<div class="head-left text-dark font-weight-bold lead">
					<img style="display:none">
					<a class="text-black nolink">
						<?= $this->Html->image('Portal/common/parts_6.png', ['style' => 'width:36px;']) ?>&nbsp;ASPITからの重要なお知らせ
					</a>
				</div>
				<div class="head-right">
					<button type="button" class="close text-black" style="opacity: 1.0;" data-dismiss="alert" aria-label="Close">
						<?= $this->Html->image('Portal/icon/sozai_cman_jp_20180424102842.png', ['style' => 'width: 12px;' ]) ?>
					</button>
				</div>
			</div>
			<div class="panel-body boxshadow font-weight-bold aspitimpnote">
				<p class="panel-text"><?= h(StringUtility::formatYMDWjp($inf['掲載開始日'])) ?></p>
				<h4 class="panel-title font-weight-bold"><?= h($inf['ﾀｲﾄﾙ']) ?></h4>
				<p class="panel-text"><?= nl2br(h($inf['内容'])) ?></p>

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
									,"target" => ($data['hidImageFlg'] || $data['hidPdfFlg']) ? "subWinDownLoad" : "_self"
									, 'method' => 'get'
									,"data-popup-download" => ($data['hidImageFlg'] || $data['hidPdfFlg'])
							 ]
						); ?>
						<?php foreach($data as $key => $val): ?>
							<?= $this->Form->hidden($key, ['val' => $val]) ?>
						<?php endforeach; ?>
						<?= $this->Form->submit($inf['ファイル名'].' ', ['class' => 'btn btn-link pointer']) ?>
					<?= $this->Form->end(); ?>
				<?php endif; ?>

				<?= $this->Form->create(
						null
						,[
								'url'=> false
								, 'class' => 'read-submit-conf'
								, 'data-url' => $this->Url->build(['action' => 'ajaxShowInfImp'])
						]) ?>
				<?php if($aspitSession->adminUserType() != UserType::ASPIT): ?>
				<div class="right"><a class="read-submit-check">確認済みチェック</a></div>
				<?php endif; ?>
				<?= $this->Form->hidden('hidToukouCd', ['value' => $inf['投稿番号']]); ?>
				<?= $this->Form->end() ?>
			</div>
		</div>
	</div>
	<?php endforeach; ?>
	<?php if(($showPasswordAlert ?? false) && !$isClosed('password')): ?>
	<div class="col-md-12">
		<div role="alert" class="alert alert-danger"
			data-url="<?= $this->Url->build(['action' => 'ajaxCloseAlert', 'password']) ?>">
			<button type="button" class="close text-dark" data-dismiss="alert"
				aria-label="Close" style="opacity: 1.0;">
				<?= $this->Html->image('Portal/icon/sozai_cman_jp_20180424102842.png', ['style' => 'width: 12px;' ]) ?>
			</button>
			<h4 class="font-weight-bold">
				<?=  $this->Html->image('Portal/common/parts_7-1.png', ['style' =>'width:24px;']) ?>
				&nbsp;<?= $passKigen->format('%r%d') ?>日後にパスワードの有効期限が切れます。会員様個人情報からパスワードを変更してください。
			</h4>
		</div>
	</div>
	<?php endif; ?>
	<?php if($kinkyuExist && !$isClosed('personal')): ?>
	<div class="col-md-12">
		<div role="alert" class="alert alert-danger col-md-12"
			data-url="<?= $this->Url->build(['action' => 'ajaxCloseAlert', 'personal']) ?>">
			<button type="button" class="close text-dark" data-dismiss="alert"
				aria-label="Close" style="opacity: 1.0;">
				<?= $this->Html->image('Portal/icon/sozai_cman_jp_20180424102842.png', ['style' => 'width: 12px;' ]) ?>
			</button>
			<h4 class="font-weight-bold"  style="vertical-align: base; display: table-cell;">
				<?=  $this->Html->image('Portal/common/parts_7-1.png', ['style' =>'width:24px;']) ?>
				&nbsp;会員様個人情報から緊急連絡先を登録してください。
			</h4>
		</div>
	</div>
	<?php endif;?>

	<?= $this->fetch('portal-top-itiran1') ?>
	<?= $this->fetch('portal-top-itiran2') ?>
	<?= $this->fetch('portal-top-itiran3') ?>
	<?= $this->fetch('portal-top-itiran4') ?>

	</main>
</div>
</div>
<p id="page-top">
	<a href="#wrap">&and;</a>
</p>

<?php $this->start('modal');?>
<?php if($showModals): ?>
<!-- ASPITからのお知らせ  -->
<?php foreach($popUpImp ?? [] as $key => $inf): ?>
<div id="modal_AspitImportant_<?= $key ?>" class="modal fade pop-up-modal" tabindex="-1" data-backdrop="static">
	<div class="modal-dialog modal-md">
		<div class="modal-content">
			<div class="modal-header2">
				<div class="float-left">
					<?= $this->Html->image('Portal/common/parts_6.png', ['style' => 'width:36px;' ]) ?>
					<span class="text-black font-weight-bold">ASPITからの重要なお知らせ</span>
				</div>
				<div class="float-right">
					<button type="button" class="btn btn-default modal-close right" data-dismiss="modal">
						<span>閉じる</span>
					</button>
				</div>
			</div>
			<div class="modal-body">
				<div class="panel-body boxshadow font-weight-bold">
					<p class="panel-text text-danger">
						<?= h(StringUtility::formatYMDWjp($inf['掲載開始日'])) ?>
						<br>
						<?= h($inf['ﾀｲﾄﾙ']) ?>
						<br><br>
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
										'method' => 'get',
										'url' => [
												"controller" => "imp"
												,"action" => "filedownload"
										]
										,"target" => ($data['hidImageFlg'] || $data['hidPdfFlg']) ? "subWinDownLoad" : "_self"
										,"data-popup-download" => ($data['hidImageFlg'] || $data['hidPdfFlg'])
								 ]
							); ?>
						<?php foreach($data as $key => $val): ?>
							<?= $this->Form->hidden($key, ['val' => $val]) ?>
						<?php endforeach; ?>

						<?= $this->Form->submit($inf['ファイル名'].' ', ['class' => 'btn btn-link pointer']) ?>
						<?= $this->Form->end(); ?>
					<?php endif; ?>
					<?php if($aspitSession->adminUserType() != UserType::ASPIT): ?>
					<?= $this->Form->create(false, ['url' => false, 'class' => 'read-submit', 'data-close' => '#'.$inf['投稿番号'], 'data-url' => $this->Url->build(['action' => 'ajaxShowInfImp'])]); ?>
					<?= $this->Form->hidden('hidToukouCd', ['value' => $inf['投稿番号']]); ?>
					<a class="read-submit-check pull-right pointer">確認済みチェック</a>
					<?= $this->Form->end(); ?>
					<?php endif; ?>
				</div>
	 		</div>
		</div>
	</div>
</div>

<?php endforeach; ?>
<!-- ASPITからのお知らせ  -->
<?php foreach($popUpInf ?? [] as $key => $inf): ?>

<div id="modal_AspitInfo_<?= $key ?>" class="modal fade pop-up-modal" tabindex="-1" data-backdrop="static">
	<div class="modal-dialog modal-md">
		<div class="modal-content">
			<div class="modal-header3">
				<div class="float-left">
					<span class="text-white font-weight-bold">ASPITからのお知らせ</span>
				</div>
				<div class="float-right">
					<button type="button" class="btn btn-default modal-close right" data-dismiss="modal">
						<span>閉じる</span>
					</button>
					<!--
					<button type="button" class="btn btn-danger modal-close2 right">閉じる</button>
					-->
				</div>
			</div>
			<div class="modal-body">
				<div class="panel-body boxshadow font-weight-bold">
					<p class="panel-text text-danger">
						<?= h(StringUtility::formatYMDWjp($inf['掲載開始日'])) ?>
						<br>
						<?= h($inf['ﾀｲﾄﾙ']) ?>
						<br><br>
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
										'method' => 'get',
										'url' => [
												"controller" => "inf"
												,"action" => "filedownload"
										]
										,"target" => ($data['hidImageFlg'] || $data['hidPdfFlg']) ? "subWinDownLoad" : "_self"
										,"data-popup-download" => ($data['hidImageFlg'] || $data['hidPdfFlg'])
								 ]
							); ?>
						<?php foreach($data as $key => $val): ?>
							<?= $this->Form->hidden($key, ['val' => $val]) ?>
						<?php endforeach; ?>

						<?= $this->Form->submit($inf['ファイル名'].' ', ['class' => 'btn btn-link pointer']) ?>
						<?= $this->Form->end(); ?>
					<?php endif; ?>
					<?php if($aspitSession->adminUserType() != UserType::ASPIT): ?>
					<?= $this->Form->create(false, ['url' => false, 'class' => 'read-submit', 'data-url' => $this->Url->build(['action' => 'ajaxShowInf'])]); ?>
					<?= $this->Form->hidden('hidToukouCd', ['value' => $inf['投稿番号']]); ?>
					<a class="read-submit-check pull-right pointer">確認済みチェック</a>
					<?= $this->Form->end(); ?>
					<?php endif; ?>
				</div>
	 		</div>
		</div>
	</div>
</div>



<?php endforeach; ?>

<!-- パスワード変更 -->
<?php if($showPasswordModal ?? false): ?>
<div id="modal_PasswordChange" class="modal fade pop-up-modal"  tabindex="-1" data-backdrop="static">
	<div class="modal-dialog modal-md">
		<div class="modal-content">
			<div class="modal-header3">
				<div class="float-left">
					<span class="text-white font-weight-bold">パスワード変更</span>
				</div>
				<div class="float-right">
					<button type="button" class="btn btn-default modal-close2 right" data-dismiss="modal">
						<span>閉じる</span>
					</button>
					<!--
					<button type="button" class="btn btn-danger modal-close3 right">閉じる</button>
					-->
				</div>
			</div>
			<div class="modal-body">
				<?= $this->Form->create(null, ['url' => false, 'id' => 'PasswordForm', 'data-url' => $this->Url->build(['action' => 'ajaxChangePassword'])]); ?>
				<table>
					<tr height="20px">
					</tr>
					<tr>
						<td class="maintable">
							<table>
								<tr>
									<td class="message" colspan="2">パスワードの有効期限が過ぎています。<br>パスワードを変更してください。</td>
								</tr>
							</table>
							<table class="w-100 table-bordered">
								<tr>
									<th class=" bg-gray text-center"><h5 class="font-weight-bold">会員様コード</h5></th>
									<td><?= h($this->request->session()->read('Aspit.UserId'))?></td>
								</tr>
								<tr>
									<th class=" bg-gray text-center"><h5 class="font-weight-bold">旧パスワード</h5></th>
									<td>
										<?= $this->Form->control('ord_password', ['label' => false, 'type' => 'password', 'aria-describedby'=> 'basic-addon1', 'class' => 'form-control', 'maxlength' => 8]); ?>
									</td>
								</tr>
								<tr>
									<th class=" bg-gray text-center"><h5 class="font-weight-bold">新パスワード</h5></th>
									<td>
										<?= $this->Form->control('password', ['label' => false, 'type' => 'password', 'aria-describedby'=> 'basic-addon2', 'class' => 'form-control', 'maxlength' => 8]); ?>
									</td>
								</tr>
								<tr>
									<th class=" bg-gray text-center"><h5 class="font-weight-bold">新パスワード(再入力)</h5></th>
									<td>
										<?= $this->Form->control('confirm_password', ['label' => false, 'type' => 'password', 'aria-describedby'=> 'basic-addon3', 'class' => 'form-control', 'maxlength' => 8]); ?>
									</td>
								</tr>
							</table>
						</td>
					</tr>
					<tr height="20px">
					</tr>
					<tr class="center">
						<td class="btnborder">
							<table class="passbtn">
								<tr>
									<td>
										<button type="button" class="btn btn-passwordset">パスワード設定</button>
									</td>
								</tr>
							</table>
						</td>
					</tr>
				</table>


				<?= $this->Form->end() ?>
			</div>
		</div>
	</div>
</div>
<?php endif; ?>
<?php endif; ?>
<!-- レイヤ -->
<?= $this->Html->image('Portal/icon/pageTop.png', ['id' => 'idScrollBlock', 'title' => '画面の上部にスクロール']) ?>
<?php $this->end() ?>
