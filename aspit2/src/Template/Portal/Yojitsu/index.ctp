<?php
//インポート
use App\Common\Enum\PageLimit; 
use Cake\Utility\Hash;
use App\Common\Enum\UserType;
use App\Common\Item\AspitSession;
use App\Common\Utility\AspitPath;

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

$tenpoColWidth = 230;
$allTableWidth = $tenpoColWidth + 132 * count($cellInfos ?? []);
$tableWidthExcludeDetail = $tenpoColWidth + 132 * ($dispColCnt ?? 0);

$aspitSession = new AspitSession($this->request->session());
 if ($this->request->getQuery('popup', false)) {
 	$strPath = '';
 } else {
 	$strPath = AspitPath::getMenuUrl($aspitSession->workUserType());
 }
 $urlOfBackToMenu = $strPath;
?>

<?php $this->start('commandListRight'); /*▼▼▼ コマンドリスト（右側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（右側）-->
<li id="commandUpdate" class="text-button command-button command-important" data-url="<?=$this->Url->build(['action' => 'createdata'])?>">最新データ<br>作成</li>
<?php if(isset($data['popup']) && $data['popup']==1): ?>
<li id="commandClose" class="text-button command-button">閉じる</li>
<?php else: ?>
<li id="commandBackTo" class="text-button command-button">メニュー<br>に戻る</li>
<?php endif; ?>
<?php $this->end(); /*▲▲▲ コマンドリスト（右側）の終了 ▲▲▲*/ ?>

<?php if(!$isNoMaster && ($data['isPost']==true || (isset($data['popup']) && $data['popup']==1))): ?>
<?php $this->start('css'); /*▼▼▼ cssの開始 ▼▼▼*/ ?>
<!--動的に幅と高さが変化する-->
<style>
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
	width: calc( <?=$tenpoColWidth ?>px + 1px );
	height: 69px;
}
table.tblCorner {
	height:69px;
	width:<?=$tenpoColWidth ?>px;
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
	width: calc( <?= $tableWidthExcludeDetail ?>px + 1px);
}
table.tblHeader {
	height:69px;
	width:<?= $tableWidthExcludeDetail ?>px; 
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
	width: calc(<?=$tenpoColWidth ?>px +1px);
	height: calc(69px + 34.5px * <?= $dispRowCnt ?> );
}
table.tblColHeader {
	width:<?=$tenpoColWidth ?>px;
	height:calc(69px + 34.5px * <?= $dispRowCnt ?> );
}
table.colHdrRowHeight,tr.colHdrRowHeight {
	height: 68px;
}
div.detailMainContainer {
	width:calc( <?= $tableWidthExcludeDetail ?>px + 1px);
	height:calc( 69px + 34.5px * <?= $dispRowCnt ?> );
	padding:0px;
	background-color: #fff;
}
table.tblDetailMain {
	width:<?= $tableWidthExcludeDetail ?>px;
	height:calc( 69px + 34.5px * <?= $dispRowCnt ?> );
}
</style>
<?php $this->end(); /*▲▲▲ cssの終了 ▲▲▲*/ ?>
<?php endif; ?>

<?php if(!$isNoMaster && ($dispRowCnt ?? -1) > 0 && ($data['isPost']==true || (isset($data['popup']) && $data['popup']==1))): ?>
<?php $this->start('script'); /*▼▼▼ scriptの開始 ▼▼▼*/ ?>
<SCRIPT language="JavaScript" type="text/javascript">
// ソート用のクラス配列
var options = {
valueNames: [<?= $jsVal ?>],
};
var allWidth = <?= $allTableWidth ?>;
var detailExWidth = <?= $tableWidthExcludeDetail ?>;
</SCRIPT>
<?php $this->end(); /*▲▲▲ scriptの終了 ▲▲▲*/ ?>

<?php $this->start('scriptfooter'); /*▼▼▼ scriptfooterの開始 ▼▼▼*/ ?>
<SCRIPT language="JavaScript" type="text/javascript">
$(function () {
	<?php if($data['isPost']  && ($dispRowCnt ?? -1) > 0 && !empty($data['sortCol']) && !empty($data['sortAscDesc']) ): ?>
	// ソート状態の復元
	$("#sortRd_<?=$data['sortCol']?>_<?=$data['sortAscDesc']?>").prop('checked', true).trigger('click');
	<?php endif; ?>
	<?php if($data['isPost'] && !empty($data['isDetailShow']) && $data['isDetailShow']=='true'): ?>
	// 詳細項目の表示/非表示状態の復元
	$('#detailchkbx').prop('checked', <?=$data['isDetailShow']?>).trigger('change');
	<?php endif; ?>
});
</SCRIPT>
<?php $this->end(); /*▲▲▲ scriptfooterの終了 ▲▲▲*/ ?>
<?php endif; ?>

<?php /*▼▼▼ 以降はメインコンテンツ部分 ▼▼▼*/ ?>
    <div id="requestContainer">
		<?= $this->Form->create(false, ['accept-charset' => "utf-8", 'id' => "searchForm"]) ?>
			<!--<input type="checkbox" name="searchConditionPannel" id="searchConditionPannel" >-->
			<?= $this->Form->checkbox("searchConditionPannel", ["id" => "searchConditionPannel"
					,'hidden' => true
					,"checked"=> !$data['isPost'] && !isset($data['popup']) && !$isNoMaster
					]); ?>
			<div id="titleArea">
				<!--タイトルコンテンツ-->
				<div class="flexbox-space-between">
					<div>
						<div class="title-main"><?=$data['mainTitle']?></div>
						<div class="title-sub"><?=$data['subTitle']?></div>
					</div>
					<div class="flexbox-flex-end">
						<div>
							<label for="searchConditionPannel">
								<div id="actionToggleCriteria" class="toggle-criteria-button text-button <?=$isNoMaster ? 'display-none' : '' ?>">
									<span id="actionToggleCriteriaText">検索条件を閉じる</span>
									<span id="actionToggleCriteriaSymbol" class="toggle-symbol">▲</span>
									<span id="actionToggleCriteriaText1">検索条件を開く</span>
									<span id="actionToggleCriteriaSymbol1" class="toggle-symbol">▼</span>
								</div>
							</label>
						</div>
					</div>
				</div>
			</div>
		    <div id="criteriaArea">
		    	<!--抽出条件コンテンツ-->
				<div id="resetInputButtonArea">
				    <div id="actionResetCriteria" class="reset-criteria-button text-button">
						<?= $this->Html->image('Portal/icon/parts_return.png', ['class' => 'image-icon']) ?>
							入力リセット
					</div>
				</div>
				<table id="criteriaTable" class="criteria-table">
					<tr>
				        <td class="criteria-cell-label">
				            <label for="shimeY">年月</label>
				        </td>
				        <td>
							<?=$this->AspitFood->nengetsu('shimeYM', $minYear, $maxYear , $data['shimeYM'], ['getsudo' => true]); ?>
				        </td>
				    </tr>
					<?php if($data['userType']<>UserType::TENPO ): ?>
					<tr>
				        <td class="criteria-cell-label" id="idShiiresakiSearch">
				            <label>表示一覧形式</label>
				        </td>
				        <td>
							<?= $this->Form->radio('rdoDisp', [0 => '店舗一覧', 1 => '業態一覧', 2 => '地区一覧'],['default' => 0]) ?>
				        </td>
					</tr>
				    <tr>
				        <td class="criteria-cell-label" id="idShiiresakiSearch">
				            <label>業態</label>
				        </td>
				        <td>
							<?= $this->Form->select('selGyotai', Hash::combine($gyotaiList, '{n}.業態CD', '{n}.業態名称'),['empty' => '全ての業態','style'=>'width:170px;']) ?>
				        </td>
				    </tr>
				    <tr>
				        <td class="criteria-cell-label" id="idShiiresakiSearch">
				            <label>地区</label>
				        </td>
				        <td>
							<?= $this->Form->select('selChiku', Hash::combine($chikuList, '{n}.地区CD', '{n}.地区名称'),['empty' => '全ての地区','style'=>'width:170px;']) ?>
				        </td>
				    </tr>
				    <tr>
				        <td class="criteria-cell-label" id="idShiiresakiSearch">
				            <label>店舗区分</label>
				        </td>
				        <td>
							<?= $this->Form->radio('rdoTenpoKbn', [-1 => '全て', 0 => '既存店舗',1 => '新規店舗'],['default' => -1]) ?>
				        </td>
				    </tr>
				    <tr>
				        <td class="criteria-cell-label" id="idShiiresakiSearch">
				            <label>FC区分</label>
				        </td>
				        <td>
							<?= $this->Form->radio('rdoFcKbn', [-1 => '全て', 0 => '直営店', 1 => 'FC店'],['default' => -1]) ?>
				        </td>
				    </tr>
					<?php endif; ?>
				</table>
			</div>
		    <div id="requestAdditionContainer">
		    	<!--要求部その他-->
				<div id="requestAdditionFlexContainer" class="flexbox-space-between">
				    <div id="requestAdditionFlexLeft">&nbsp;</div>
				    <div id="actionSearch" class="request-action-button text-button">
				        検索
				    </div>
				    <div id="requestAdditionFlexRight">&nbsp;</div>
				</div>
		    </div>
		<?= $this->Form->end() ?>
	</div>
	<div id="messageContainer" style="margin-bottom:50px;<?=!$isNoMaster && ($data['isPost']==true || (isset($data['popup']) && $data['popup']==1)) && ($dispRowCnt ?? -1) <=0 ? 'display: block;' : 'display: none;' ?>">
	    <div class="flexbox-center">
	        <span id="messageText" style="text-align: center; font-weight: bold;">検索データはありませんでした。</span>
	    </div>
	</div>
	<div id="exeStatusMessageContainer" style="margin-top:50px;<?=empty($exeStsMsg) ? 'display: none;' : 'display: block;'?> ">
	    <div class="flexbox-center">
	        <span id="exeStatusMessageText" class="notice-message"><?=h($exeStsMsg)?></span>
	    </div>
	</div>
<?php if(!$isNoMaster && ($data['isPost']==true || (isset($data['popup']) && $data['popup']==1)) && ($dispRowCnt ?? -1) > 0  ): ?>
	<div id="resultContainer" style="height: calc(100% - 91px); margin-bottom:0px; margin-top:30px;">
		<div class="flexbox-flex-start" id="shimeYMArea">
	        <div style="padding-top:10px;">【検索月度】</div>
	        <div style="padding-top:10px;"><?= h(date('Y年n月',strtotime($data['shimeYM'].'/01'))) ?></div>
	    </div>
		<div class="flexbox-flex-start" id="shimeInfoArea">
	        <div style="padding-top:10px;">【集計日時】</div>
	        <div style="padding-top:10px;"><?= h($shukeiYmdhm) ?></div>
	        <?php if($dispDtlCnt > 0 ): ?>
			<div>
		        <input type="checkbox" name="detailchkbx" id="detailchkbx" style="display:none;">
		        <label for="detailchkbx" id="dtlDspLabel" class="default-button auto-width text-button inline-div" style="padding: 5px 20px 5px 20px; margin-bottom:10px; font-size:10pt; font-weight:bold; height:30px;">詳細項目を開く</label>
	        </div>
			<?php endif; ?>
	    </div>
		<div id="detailArea">
			<!--１．メインTable -->
			<div id="detailMainContainer" class="detailMainContainer" >
				<table id="tblDetailMain" class="tblDetailMain" >
					<colgroup>
					<col class="tenpoNmWidth">
					</colgroup>
					
					<?php 
					foreach($colgrps as $colgrp) {
						echo $colgrp['詳細項目区分']==1 ? "<colgroup class='detailDisp'>" : "<colgroup>";
						echo str_repeat("<col class='cellWidth'>",$colgrp['cnt']);
						echo "</colgroup>";
					}
					?>
				
					<thead>
						<tr class="cellHeight">
							<td rowspan="2" class="tenpoNmWidth cellBorder titleAlign criteria-cell-label" >
								<label>店舗名</label>
							</td>
							<?php foreach ($colgrps as $colgrp): ?>
							<?php if($colgrp['詳細項目区分']==1 ): ?>
							<td colspan="<?=$colgrp['cnt']?>" class="titleAlign cellBorder criteria-cell-label detailDisp">
							<?php else: ?>
							<td colspan="<?=$colgrp['cnt']?>" class="titleAlign cellBorder criteria-cell-label">
							<?php endif; ?>
								<label><?=h($colgrp['項目ｸﾞﾙｰﾌﾟ名称'])?></label>
							</td>
							<?php endforeach; ?>
						</tr>
						<tr class="cellHeight">
							<?php foreach ($cellInfos as $cellInfo): ?>
							<?php if($cellInfo['詳細項目区分']==1 ): ?>
							<td class="cellWidth cellBorder titleAlign criteria-cell-label detailDisp">
							<?php else: ?>
							<td class="cellWidth cellBorder titleAlign criteria-cell-label ">
							<?php endif; ?>
								<input type="radio" name="sortRd" class="sortRd" id="sortRd_<?=h($cellInfo['colkey'])?>_asc"/>
								<label for="sortRd_<?=h($cellInfo['colkey'])?>_asc" class="sortAsc">▲</label>
								<label><?=h($cellInfo['項目名称'])?></label>
								<input type="radio" name="sortRd" class="sortRd" id="sortRd_<?=h($cellInfo['colkey'])?>_desc"/>
								<label for="sortRd_<?=h($cellInfo['colkey'])?>_desc" class="sortDesc">▼</label>
							</td>
							<?php endforeach; ?>
						</tr>
					</thead>
					<tbody class="list">
						<?php foreach ($resultList as $result): ?>
						<tr class="cellHeight">
							<?php if($result['sortKeiKbn']==1 ): ?>
							<td class="colHdr1 tenpoNmWidth cellBorder totalColor totalNmAlign">
							<?php else: ?>
							<td class="colHdr1 tenpoNmWidth cellBorder tenpoNmAlign">
							<?php endif; ?>
							<label>
								<?=$this->Html->link(
										$result['店舗名']
										,'javascript:void(0);'
										,[
											'class' => 'yojitsu-post-link'
											,'data-comcd' => $data['rdoDisp']==0 && $result['sortKeiKbn']==1 ? $result['企業CD'] : ''
											,'data-gyotaicd' => $data['rdoDisp']==1 && $result['sortKeiKbn']==1 ? $result['sortGrpKey'] : ''
											,'data-chikucd' => $data['rdoDisp']==2 && $result['sortKeiKbn']==1 ? $result['sortGrpKey'] : ''
											,'data-brccd' => $result['sortKeiKbn']==2 ? $result['店舗CD'] : ''
											,'onclick' => 'postlinkClick(this);'
											,'style'=> $result['sortKeiKbn']==1 ? 'font-weight: bold;' : ''
										])?>
							</label>
							</td>
							<td class="sortKeiKbn" style="display:none;"><?=h($result['sortKeiKbn'])?></td>
							<td class="sortGrpKey" style="display:none;"><?=h($result['sortGrpKey'])?></td>
							<?php foreach ($cellInfos as $cellInfo): ?>
							<?php
								$colnm = $cellInfo['dbcolnm'];
								$tdcls = $cellInfo['colkey'] . " cellWidth cellBorder";
								if($cellInfo['詳細項目区分']==1 ) {
									$tdcls .= " detailDisp";
								}
								if($result['sortKeiKbn']==1) {
									$tdcls .= " totalColor";
								}
								switch($cellInfo['表示位置区分']) {
									case 0:
										$tdcls .= " cellAlignRight";
										break;
									case 1:
										$tdcls .= " cellAlignLeft";
										break;
									case 2:
										$tdcls .= " cellAlignCenter";
										break;
								}
							?>
							<td class="<?=$tdcls ?>">
							<?= $yojitsuKoumokuLabel(
									$result[$colnm]
									, [
											'threshold' => $cellInfo['閾値']
											, 'comp' => $cellInfo['閾値比較区分']
											, 'percent' => $cellInfo['isPercent']
									]) ?>
							</td>
							<?php endforeach; ?>
						</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
			<!--２．列ヘッダ -->
			<div id="detailColHeaderContainer" class="detailColHeaderContainer" style="display:none">
				<table id="tblColHeader" class="tblColHeader">
					<thead>
						<tr id="colHdrRow" class="colHdrRowHeight">
							<td class="tenpoNmWidth cellBorder titleAlign criteria-cell-label">
								<label>店舗名</label>
							</td>
						</tr>
					</thead>
					<tbody>
						<?php foreach ($resultList as $result): ?>
						<tr class="cellHeight">
							<?php if($result['sortKeiKbn']==1 ): ?>
							<td class="tenpoNmWidth cellBorder totalColor totalNmAlign">
							<?php else: ?>
							<td class="tenpoNmWidth cellBorder tenpoNmAlign">
							<?php endif; ?>
								<label>
								<?=$this->Html->link(
										$result['店舗名']
										,'javascript:void(0);'
										,[
											'class' => 'yojitsu-post-link'
											,'data-comcd' => $data['rdoDisp']==0 && $result['sortKeiKbn']==1 ? $result['企業CD'] : ''
											,'data-gyotaicd' => $data['rdoDisp']==1 && $result['sortKeiKbn']==1 ? $result['sortGrpKey'] : ''
											,'data-chikucd' => $data['rdoDisp']==2 && $result['sortKeiKbn']==1 ? $result['sortGrpKey'] : ''
											,'data-brccd' => $result['sortKeiKbn']==2 ? $result['店舗CD'] : ''
											,'onclick' => 'postlinkClick(this);'
										])?>
								</label>
							</td>
						</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
			<!--３．行ヘッダ -->
			<div id="detailHeaderContainer" class="detailHeaderContainer" style="display:none">
				<table id="tblHeader" class="tblHeader">
					<colgroup>
					<col class="tenpoNmWidth">
					</colgroup>
					<?php 
					foreach($colgrps as $colgrp) {
						echo $colgrp['詳細項目区分']==1 ? "<colgroup class='detailDisp'>" : "<colgroup>";
						echo str_repeat("<col class='cellWidth'>",$colgrp['cnt']);
						echo "</colgroup>";
					}
					?>

					<thead>
						<tr class="cellHeight">
							<td rowspan="2" class="tenpoNmWidth cellBorder titleAlign criteria-cell-label" >
								<label>店舗名</label>
							</td>
							<?php foreach ($colgrps as $colgrp): ?>
							<?php if($colgrp['詳細項目区分']==1 ): ?>
							<td colspan="<?=$colgrp['cnt']?>" class="titleAlign cellBorder criteria-cell-label detailDisp">
							<?php else: ?>
							<td colspan="<?=$colgrp['cnt']?>" class="titleAlign cellBorder criteria-cell-label">
							<?php endif; ?>
								<label><?=h($colgrp['項目ｸﾞﾙｰﾌﾟ名称'])?></label>
							</td>
							<?php endforeach; ?>
						</tr>
						<tr class="cellHeight">
							<?php foreach ($cellInfos as $cellInfo): ?>
							<?php if($cellInfo['詳細項目区分']==1 ): ?>
							<td class="cellWidth cellBorder titleAlign criteria-cell-label detailDisp">
							<?php else: ?>
							<td class="cellWidth cellBorder titleAlign criteria-cell-label">
							<?php endif; ?>
								<input type="radio" name="hsortRd" class="sortRd" id="hsortRd_<?=h($cellInfo['colkey'])?>_asc"/>
								<label for="hsortRd_<?=h($cellInfo['colkey'])?>_asc" class="sortAsc">▲</label>
								<label><?=h($cellInfo['項目名称'])?></label>
								<input type="radio" name="hsortRd" class="sortRd" id="hsortRd_<?=h($cellInfo['colkey'])?>_desc"/>
								<label for="hsortRd_<?=h($cellInfo['colkey'])?>_desc" class="sortDesc">▼</label>
							</td>
							<?php endforeach; ?>
						</tr>
					</thead>
				</table>
			</div>
			<!--４．左隅 -->
			<div id="detailKadoHeaderContainer" class="detailKadoHeaderContainer" style="display:none">
				<table class="tblCorner">
					<colgroup>
					<col class="tenpoNmWidth">
					</colgroup>
					<tr id="cornerHdrRow">
						<td class="tenpoNmWidth cellBorder titleAlign criteria-cell-label">
							<label>店舗名</label>
						</td>
					</tr>
				</table>
			</div>
		</div>
	</div>
<?= $this->Form->create(false, ['type' => 'post'
						, 'url' => ['action' => 'timeline'
							,"?" => ($data['popup'] ?? 0) ==1 ? ['popup' => 1] :[],]
						,'id' => 'frmhidden'
						, 'name' => 'frmhidden'
						, 'hidden' => true]) ?>
<?= $this->Form->hidden("comCd"); ?>
<?= $this->Form->hidden("gyotaiCd"); ?>
<?= $this->Form->hidden("chikuCd"); ?>
<?= $this->Form->hidden("brcCd"); ?>
<?= $this->Form->hidden("targetYear",["value" => $data['shimeYM_Y']]); ?>
<?= $this->Form->hidden("targetMonth",["value" => $data['shimeYM_M']]); ?>
<?php
foreach (Hash::flatten($data) as $key => $value){
	echo $this->Form->hidden('indexFormData[' .$key .']',['value' => $value, 'secure' => 'skip']);
}
?>
<?= $this->Form->end(); ?>
<?php endif; ?>
<form id="formBackToMenu" action="<?= h($urlOfBackToMenu) ?>" method="POST" target="_parent" accept-charset="utf-8">
    <?= $this->Form->hidden('_csrfToken', [
            'value' => $this->request->getParam('_csrfToken')
        ]) ?>
</form>

