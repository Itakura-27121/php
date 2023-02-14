<?php
use App\Common\Item\AspitSession;
use App\Common\Utility\AspitPath;
use Cake\Utility\Hash;

$weekColor = function($week, $syuku) {
	if($week== "土"){
		return "cellSaturdayColor";
	}
	if($week == "日" || $syuku){
		return "cellHolidayColor";
	}
	return "cellColor";
};

$yojitsuKoumokuLabel = function($value, $options = []){
	$options += [
			'threshold' => null
			, 'comp' => null
			, 'percent' => false
	];
	$out = '';
	$tdcls = 'cellColor';
	
	switch($options['comp']) {
		case "GT":
			if($value > $options['threshold']) {
				$tdcls = "cellColorMinus";
			}
			break;
		case "GE":
			if($value >= $options['threshold']) {
				$tdcls = "cellColorMinus";
			}
			break;
		case "LT":
			if($value < $options['threshold']) {
				$tdcls = "cellColorMinus";
			}
			break;
		case "LE":
			if($value <= $options['threshold']) {
				$tdcls = "cellColorMinus";
			}
			break;
	}
	if($options['percent']){
		$out = $this->Number->toPercentage($value);
	}else{
		$out = $this->Number->format($value);
	}
	return $this->Html->tag('label', $out, ['class' => $tdcls]);
	
};

$timelineColWidth = 50+60 + (($kakoKoumoku['時系列前年項目ｸﾞﾙｰﾌﾟ区分'] ?? []) ? (50+60+132*2) : 0);
$allTableWidth = $timelineColWidth + 132 * count($koumoku ?? []);
$tableWidthExcludeDetail = $timelineColWidth + 132 * count(Hash::extract($koumoku ?? [], '{n}[詳細項目区分=0]'));
$dtlColCnt = count(Hash::extract($koumoku ?? [], '{n}[詳細項目区分=1]'));

$aspitSession = new AspitSession($this->request->session());
 if ($this->request->getQuery('popup', false)) {
 	$strPath = '';
 } else {
 	$strPath = AspitPath::getMenuUrl($aspitSession->workUserType());
 }
 $urlOfBackToMenu = $strPath;
?>


<?php $this->start('commandListLeft'); /*▼▼▼ コマンドリスト（左側）の開始 ▼▼▼*/ ?>
<?= $this->Form->postTag('戻る',['controller' => 'yojitsu'] + ['?' => $this->request->getQuery()], ['id' => 'commandBackTo', 'class' => 'text-button command-button', 'data' => $this->request->getData('indexFormData',[])]) ?>
<?php $this->end(); /*▲▲▲ コマンドリスト（左側）の終了 ▲▲▲*/ ?>

<?php $this->start('commandListRight'); /*▼▼▼ コマンドリスト（右側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（右側）-->
<?php if($this->request->getQuery('popup', false)): ?>
<li id="commandClose" class="text-button command-button">閉じる</li>
<?php else: ?>
<li id="commandBackToMenu" class="text-button command-button">メニュー<br>に戻る</li>
<?php endif; ?>
<?php $this->end(); /*▲▲▲ コマンドリスト（右側）の終了 ▲▲▲*/ ?>
 
 
 <style>
/* 下記Styleは表示内容で値が変化するため、HTMLにおいておくこと */
td.detailDisp {
	display:none;
}
div.detailKadoHeaderContainer {
	margin: 0px;
	border-right-width: 0px;
	padding-right: 0px;
	border-bottom-width: 0px;
	padding-bottom: 0px;
	min-width: 1px;
	min-height: 1px;
	position: <?= ($this->isTablet() || $this->isSmartphone()) ? 'absolute' : 'fixed' ?>;
	top: 91px;
	left: 0px;
	background-color: #fff;
	width: calc( <?= $timelineColWidth ?>px + 1px );
	height: 69px;
}
table.tblCorner {
	height:69px;
	width:calc( <?= $timelineColWidth ?>px );
}
div.detailHeaderContainer {
	margin-bottom: 0px;
	border-bottom-width: 0px;
	padding-bottom: 0px;
	min-width: 1px;
	min-height: 1px;
	position: <?= ($this->isTablet() || $this->isSmartphone()) ? 'absolute' : 'fixed' ?>;
	margin-top: 0px;
	margin-left: 0px;
	top: 91px;
	left: 10px;
	background-color: #fff;
	width: calc(<?= $tableWidthExcludeDetail ?>px + 1px );
}
table.tblHeader {
	height:69px;
	width:calc(<?= $tableWidthExcludeDetail ?>px ); 
}
div.detailColHeaderContainer {
	margin-right: 0px;
	border-right-width: 0px;
	padding-right: 0px;
	min-width: 1px;
	min-height: 1px;
	position: <?= ($this->isTablet() || $this->isSmartphone()) ? 'absolute' : 'fixed' ?>;
	margin-top: 0px;
	margin-left: 0px;
	top: 265px;
	left: 0px;
	background-color: #fff;
	width: calc( <?= $timelineColWidth ?>px + 1px );
	height: calc(69px + 34px * <?= count($koumokuDatas) ?> );
}
table.tblColHeader {
	width: calc(<?= $timelineColWidth ?>px);
	height: calc(69px + 34px * <?= count($koumokuDatas) ?> );  /* セルサイズ*行数 */
}
/*table.tblColHdrTenpoHeight,tr.tblColHdrTenpoHeight {
	height: 69px;
}*/
div.detailMainContainer {
	width: calc(<?= $tableWidthExcludeDetail ?>px + 1px );
	height: calc( 69px + 34px * <?= count($koumokuDatas) ?> );
	padding:0px;
	background-color: #fff;
}
table.tblDetailMain {
	width: calc(<?= $tableWidthExcludeDetail ?>px); 
	height: calc( 69px + 34px * <?= count($koumokuDatas) ?> );
}
</style>
<?php $this->start('script'); /*▼▼▼ scriptの開始 ▼▼▼*/ ?>
<SCRIPT language="JavaScript" type="text/javascript">
allWidth = <?= $allTableWidth ?>;
detailExWidth = <?= $tableWidthExcludeDetail ?>;
</SCRIPT>
<?php $this->end(); /*▲▲▲ scriptの終了 ▲▲▲*/ ?>
<div id="requestContainer">
    <div id="titleArea">
        <!--タイトルコンテンツ-->
		<div class="flexbox-space-between">
    		<div>
		        <div class="title-main"><?= $mainTitle ?></div>
		        <div class="title-sub"><?= $subTitle ?></div>
		    </div>
		</div>
    </div>
</div>
<?php if(!empty($exMessage)): ?>
	<div id="exeStatusMessageContainer" style="margin-top:50px;">
	    <div class="flexbox-center">
	        <span id="exeStatusMessageText" class="notice-message"><?=h($exMessage)?></span>
	    </div>
	</div>
<?php elseif(empty($koumokuDatas)): ?>
	<div id="messageContainer">
	    <div class="flexbox-center">
	        <span id="messageText" style="text-align: center; font-weight: bold;">検索データはありませんでした。</span>
	    </div>
	</div>
<?php endif; ?>


<?php if(!empty($koumokuDatas)): ?>
<div id="resultContainer" style="height: calc(100% - 105px); margin-bottom:0px; margin-top:30px;">
	<div class="flexbox-flex-start" id="shimeYMArea">
        <div style="padding-top:10px;">【検索月度】</div>
        <div style="padding-top:10px;"><?= h(date('Y年n月',strtotime($shimeYM.'/01'))) ?></div>
    </div>
	<div class="flexbox-flex-start" id="shimeInfoArea">
        <div style="padding-top:10px;">【集計日時】</div>
        <div style="padding-top:10px;"><?= current($createDate)['集計日時'] ?></div>
        <div>
			<?php if($dtlColCnt>0): ?>
				<button 
					class="default-button auto-width text-button inline-div"
					style="padding: 5px 20px 5px 20px; margin-bottom:10px; font-size:10pt; height:30px"
					id="deatil"
					type="button"
					onclick="" data-display-detail="false">詳細項目を開く</button>
			<?php endif; ?>
		</div>
    </div>
	<div class="flexbox-flex-start">
        <div style="font-weight: bold;"><?= $shukeiNm['head'] ?></div>
        <div style="font-weight: bold;"><?= $shukeiNm['name'] ?></div>
        <div style="padding-left:10px;">※前年実績は同<?= $isYoubi ? '曜' :'' ?>日で表示</div>
	</div>
	<div id="detailArea">
		<!--１．メインTable -->
		<div id="detailMainContainer" class="detailMainContainer" >
			<table id="tblDetailMain" class="tblDetailMain" >
				<colgroup>
				<?php if($kakoKoumoku['時系列前年項目ｸﾞﾙｰﾌﾟ区分']): ?>
					<col class="dateWidth">
					<col class="youbiWidth">
					<col class="cellWidth">
					<col class="cellWidth">
				<?php endif; ?>
					<col class="dateWidth">
					<col class="youbiWidth">
				</colgroup>
				<?php foreach($koumokuGroup as $group): ?>
				<colgroup<?= $group['詳細項目区分'] ?  " class='detailDisp'" : '' ?>>
					<?php foreach(Hash::extract($koumoku, '{n}[grpnm='.$group['grpnm'].']') as $koumokuItem): ?>
					<col class="cellWidth">
					<?php endforeach; ?>
				</colgroup>
				<?php endforeach; ?>
				<thead>
					<tr>
					<?php if($kakoKoumoku['時系列前年項目ｸﾞﾙｰﾌﾟ区分']): ?>
						<td colspan="4" class="titleAlign cellBorder criteria-cell-label">
							<label><?= $kakoKoumoku['時系列前年項目ｸﾞﾙｰﾌﾟ名称'] ?></label>
						</td>
					<?php endif; ?>
						<td colspan="2" class="titleAlign cellBorder criteria-cell-label">
							<label></label>
						</td>
					<?php foreach($koumokuGroup as $group): ?>
						<td colspan="<?= $group['cnt'] ?>" class="titleAlign cellBorder criteria-cell-label<?= $group['詳細項目区分'] ?  " detailDisp" : '' ?>">
							<label><?= $group['項目ｸﾞﾙｰﾌﾟ名称'] ?></label>
						</td>
					<?php endforeach; ?>
					</tr>
					<tr>
					<?php if($kakoKoumoku['時系列前年項目ｸﾞﾙｰﾌﾟ区分']): ?>
						<td class="dateWidth cellBorder titleAlign criteria-cell-label">
							<label>日付</label>
						</td>
						<td class="youbiWidth cellBorder titleAlign criteria-cell-label">
							<label>曜日</label>
						</td>
						<td class="cellWidth cellBorder titleAlign criteria-cell-label">
							<label>日計</label>
						</td>
						<td class="cellWidth cellBorder titleAlign criteria-cell-label">
							<label>月計</label>
						</td>
					<?php endif; ?>
						<td class="dateWidth cellBorder titleAlign criteria-cell-label">
							<label>日付</label>
						</td>
						<td class="youbiWidth cellBorder titleAlign criteria-cell-label">
							<label>曜日</label>
						</td>
					<?php foreach($koumokuGroup as $group): ?>
						<?php foreach(Hash::extract($koumoku, '{n}[grpnm='.$group['grpnm'].']') as $koumokuItem): ?>
						<td class="cellWidth cellBorder titleAlign criteria-cell-label<?= $group['詳細項目区分'] ?  " detailDisp" : '' ?>">
							<label><?= $koumokuItem['項目名称'] ?></label>
						</td>
						<?php endforeach; ?>
					<?php endforeach; ?>
					</tr>
				</thead>
				<tbody>
				<?php foreach($koumokuDatas as $koumokuData): ?>
					<tr class="cellHeight">
					<?php if($kakoKoumoku['時系列前年項目ｸﾞﾙｰﾌﾟ区分']): ?>
						<td class="dateWidth cellBorder cellAlign"><label class="cellColor"><?= date('n/j',strtotime($koumokuData['前年年月日'])) ?></label></td>
						<td class="youbiWidth cellBorder youbiAlign"><label class="<?= $weekColor($koumokuData['前年曜日'], $koumokuData['前年祝日フラグ'])  ?>"><?= $koumokuData['前年曜日'] ?></label></td>
						<td class="cellWidth cellBorder cellAlign"><label class="cellColor"><?= $this->Number->format($koumokuData[$kakoKoumoku['前年項目日計']]) ?></label></td>
						<td class="cellWidth cellBorder cellAlign"><label class="cellColor"><?= $this->Number->format($koumokuData[$kakoKoumoku['前年項目月計']]) ?></label></td>
					<?php endif; ?>
						<td class="dateWidth cellBorder cellAlign"><label class="cellColor"><?= date('n/j', strtotime($koumokuData['集計対象年月日'])) ?></label></td>
						<td class="youbiWidth cellBorder youbiAlign"><label class="<?= $weekColor($koumokuData['曜日'], $koumokuData['祝日フラグ'])  ?>"><?= $koumokuData['曜日'] ?></label></td>
					
					<?php foreach($koumokuGroup as $group): ?>
						<?php foreach(Hash::extract($koumoku, '{n}[grpnm='.$group['grpnm'].']') as $koumokuItem): ?>
						<td class="cellWidth cellBorder cellAlign<?= $group['詳細項目区分'] ?  " detailDisp" : '' ?>">
							<?= $yojitsuKoumokuLabel(
									$koumokuData[$koumokuItem['表示項目']]
									, [
											'threshold' => $koumokuItem['閾値']
											, 'comp' => $koumokuItem['閾値比較区分']
											, 'percent' => $koumokuItem['isPercent']
									]) ?>
						</td>
						<?php endforeach; ?>
					<?php endforeach; ?>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<!--２．列ヘッダ -->
		<div id="detailColHeaderContainer" class="detailColHeaderContainer" style="display:none">
			<table id="tblColHeader" class="tblColHeader">
				<colgroup>
				<?php if($kakoKoumoku['時系列前年項目ｸﾞﾙｰﾌﾟ区分']): ?>
					<col class="dateWidth">
					<col class="youbiWidth">
					<col class="cellWidth">
					<col class="cellWidth">
				<?php endif; ?>
					<col class="dateWidth">
					<col class="youbiWidth">
				</colgroup>
				<tr>
					<?php if($kakoKoumoku['時系列前年項目ｸﾞﾙｰﾌﾟ区分']): ?>
						<td colspan="4" class="titleAlign cellBorder criteria-cell-label">
							<label><?= $kakoKoumoku['時系列前年項目ｸﾞﾙｰﾌﾟ名称'] ?></label>
						</td>
					<?php endif; ?>
						<td colspan="2" class="titleAlign cellBorder criteria-cell-label">
							<label></label>
						</td>
				</tr>
				<tr>
				<?php if($kakoKoumoku['時系列前年項目ｸﾞﾙｰﾌﾟ区分']): ?>
					<td class="dateWidth cellBorder titleAlign criteria-cell-label">
						<label>日付</label>
					</td>
					<td class="youbiWidth cellBorder titleAlign criteria-cell-label">
						<label>曜日</label>
					</td>
					<td class="cellWidth cellBorder titleAlign criteria-cell-label">
						<label>日計</label>
					</td>
					<td class="cellWidth cellBorder titleAlign criteria-cell-label">
						<label>月計</label>
					</td>
				<?php endif; ?>
					<td class="dateWidth cellBorder titleAlign criteria-cell-label">
						<label>日付</label>
					</td>
					<td class="youbiWidth cellBorder titleAlign criteria-cell-label">
						<label>曜日</label>
					</td>
				</tr>
				<?php foreach($koumokuDatas as $koumokuData): ?>
					<tr class="cellHeight">
					<?php if($kakoKoumoku['時系列前年項目ｸﾞﾙｰﾌﾟ区分']): ?>
						<td class="dateWidth cellBorder cellAlign"><label class="cellColor"><?= date('n/j',strtotime($koumokuData['前年年月日'])) ?></label></td>
						<td class="youbiWidth cellBorder youbiAlign"><label class="<?= $weekColor($koumokuData['前年曜日'], $koumokuData['前年祝日フラグ'])  ?>"><?= $koumokuData['前年曜日'] ?></label></td>
						<td class="cellWidth cellBorder cellAlign"><label class="cellColor"><?= $this->Number->format($koumokuData[$kakoKoumoku['前年項目日計']]) ?></label></td>
						<td class="cellWidth cellBorder cellAlign"><label class="cellColor"><?= $this->Number->format($koumokuData[$kakoKoumoku['前年項目月計']]) ?></label></td>
					<?php endif; ?>
						<td class="dateWidth cellBorder cellAlign"><label class="cellColor"><?= date('n/j', strtotime($koumokuData['集計対象年月日'])) ?></label></td>
						<td class="youbiWidth cellBorder youbiAlign"><label class="<?= $weekColor($koumokuData['曜日'], $koumokuData['祝日フラグ'])  ?>"><?= $koumokuData['曜日'] ?></label></td>
				<?php endforeach; ?>
			</table>
		</div>
		<!--３．行ヘッダ -->
		<div id="detailHeaderContainer" class="detailHeaderContainer" style="display:none">
			<table id="tblHeader" class="tblHeader">
				<colgroup>
				<?php if($kakoKoumoku['時系列前年項目ｸﾞﾙｰﾌﾟ区分']): ?>
					<col class="dateWidth">
					<col class="youbiWidth">
					<col class="cellWidth">
					<col class="cellWidth">
				<?php endif; ?>
					<col class="dateWidth">
					<col class="youbiWidth">
				</colgroup>
				<?php foreach($koumokuGroup as $group): ?>
				<colgroup<?= $group['詳細項目区分'] ?  " class='detailDisp'" : '' ?>>
					<?php foreach(Hash::extract($koumoku, '{n}[grpnm='.$group['grpnm'].']') as $koumokuItem): ?>
					<col class="cellWidth">
					<?php endforeach; ?>
				</colgroup>
				<?php endforeach; ?>
				<tr>
					<?php if($kakoKoumoku['時系列前年項目ｸﾞﾙｰﾌﾟ区分']): ?>
						<td colspan="4" class="titleAlign cellBorder criteria-cell-label">
							<label><?= $kakoKoumoku['時系列前年項目ｸﾞﾙｰﾌﾟ名称'] ?></label>
						</td>
					<?php endif; ?>
						<td colspan="2" class="titleAlign cellBorder criteria-cell-label">
							<label></label>
						</td>
					<?php foreach($koumokuGroup as $group): ?>
						<td colspan="<?= $group['cnt'] ?>" class="titleAlign cellBorder criteria-cell-label<?= $group['詳細項目区分'] ?  " detailDisp" : '' ?>">
							<label><?= $group['項目ｸﾞﾙｰﾌﾟ名称'] ?></label>
						</td>
					<?php endforeach; ?>
				</tr>
				<tr>
				<?php if($kakoKoumoku['時系列前年項目ｸﾞﾙｰﾌﾟ区分']): ?>
					<td class="dateWidth cellBorder titleAlign criteria-cell-label">
						<label>日付</label>
					</td>
					<td class="youbiWidth cellBorder titleAlign criteria-cell-label">
						<label>曜日</label>
					</td>
					<td class="cellWidth cellBorder titleAlign criteria-cell-label">
						<label>日計</label>
					</td>
					<td class="cellWidth cellBorder titleAlign criteria-cell-label">
						<label>月計</label>
					</td>
				<?php endif; ?>
					<td class="dateWidth cellBorder titleAlign criteria-cell-label">
						<label>日付</label>
					</td>
					<td class="youbiWidth cellBorder titleAlign criteria-cell-label">
						<label>曜日</label>
					</td>
					<?php foreach($koumokuGroup as $group): ?>
						<?php foreach(Hash::extract($koumoku, '{n}[grpnm='.$group['grpnm'].']') as $koumokuItem): ?>
						<td class="cellWidth cellBorder titleAlign criteria-cell-label<?= $group['詳細項目区分'] ?  " detailDisp" : '' ?>">
							<label><?= $koumokuItem['項目名称'] ?></label>
						</td>
						<?php endforeach; ?>
					<?php endforeach; ?>
				</tr>
			</table>
		</div>
		
		<!--４．左隅 -->
		<div id="detailKadoHeaderContainer" class="detailKadoHeaderContainer" style="display:none">
			<table class="tblCorner">
				<colgroup>
				<?php if($kakoKoumoku['時系列前年項目ｸﾞﾙｰﾌﾟ区分']): ?>
					<col class="dateWidth">
					<col class="youbiWidth">
					<col class="cellWidth">
					<col class="cellWidth">
				<?php endif; ?>
					<col class="dateWidth">
					<col class="youbiWidth">
				</colgroup>
				<tr>
					<?php if($kakoKoumoku['時系列前年項目ｸﾞﾙｰﾌﾟ区分']): ?>
						<td colspan="4" class="titleAlign cellBorder criteria-cell-label">
							<label><?= $kakoKoumoku['時系列前年項目ｸﾞﾙｰﾌﾟ名称'] ?></label>
						</td>
					<?php endif; ?>
						<td colspan="2" class="titleAlign cellBorder criteria-cell-label">
							<label></label>
						</td>
				</tr>
				<tr>
				<?php if($kakoKoumoku['時系列前年項目ｸﾞﾙｰﾌﾟ区分']): ?>
					<td class="dateWidth cellBorder titleAlign criteria-cell-label">
						<label>日付</label>
					</td>
					<td class="youbiWidth cellBorder titleAlign criteria-cell-label">
						<label>曜日</label>
					</td>
					<td class="cellWidth cellBorder titleAlign criteria-cell-label">
						<label>日計</label>
					</td>
					<td class="cellWidth cellBorder titleAlign criteria-cell-label">
						<label>月計</label>
					</td>
				<?php endif; ?>
					<td class="dateWidth cellBorder titleAlign criteria-cell-label">
						<label>日付</label>
					</td>
					<td class="youbiWidth cellBorder titleAlign criteria-cell-label">
						<label>曜日</label>
					</td>
				</tr>
			</table>
		</div>
	</div>
</div>
<?php endif; ?>
<div id="exeStatusMessageContainer" class="display-none">
</div>
<form id="formBackToMenu" action="<?= h($urlOfBackToMenu) ?>" method="POST" target="_parent" accept-charset="utf-8">
</form>