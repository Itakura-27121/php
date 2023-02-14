<?php
//インポート
use App\Common\Enum\PageLimit; 
use Cake\Utility\Hash;
use App\Common\Enum\UserType;
use App\Common\Item\AspitSession;
use App\Common\Utility\AspitPath;

$shushiKoumokuLabel = function($value, $options = []){
	$options += [
			'threshold' => null
			, 'comp' => null
			, 'percent' => false
			, 'jisseki' => false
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
	}elseif($options['jisseki']){
		$out = '*'.$this->Number->format($value);
	}else{
		$out = $this->Number->format($value);
	}
	return $this->Html->tag('label', $out, ['class' => $tdcls]);
	
};

// 列の幅計算
$kamokuWidth = 220;
$unitColsCnt = count($unitCols ?? []);
//$tableWidth = 127 * (count($cellInfos ?? []) - $koseihiCnt > 0 ? count($cellInfos ?? []) - $koseihiCnt : 0) + 70 * $koseihiCnt;
$tableWidth= 127 * count($cellInfos ?? []) ;
$allTableWidth = $kamokuWidth + $tableWidth * $unitColsCnt + $unitColsCnt;
// 行の高さ計算
$kamokuCnt = count($kamokuList ?? []);
$headerHeight = 68;
$allTableHeight = 68 + 34 * $kamokuCnt;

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
	width: calc(<?=$kamokuWidth?>px + 1px); 
	height: <?=$headerHeight?>px;
}
table.tblCorner {
	width:<?=$kamokuWidth?>px;
	height:<?=$headerHeight?>px;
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
	width: calc(<?=$allTableWidth?>px + 1px);
}
table.tblHeader {
	width:<?=$tableWidth ?>px; 
	height:<?=$headerHeight?>px;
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
	width: calc(<?=$kamokuWidth?>px + 1px);
	height: <?=$allTableHeight?>px;
}
table.tblColHeader {
	width:<?=$kamokuWidth?>px;
	height: <?=$allTableHeight?>px;
}
table.colHdrRowHeight,tr.colHdrRowHeight {
	height: <?=$headerHeight?>px;
}
div.detailMainContainer {
	width:calc(<?=$allTableWidth?>px + 1px);
	height:<?=$allTableHeight?>px;
	padding:0px;
	background-color: #fff;
}
table.tblDetailMain {
	width:<?=$tableWidth ?>px; 
	height:<?=$allTableHeight?>px;
}
</style>
<?php $this->end(); /*▲▲▲ cssの終了 ▲▲▲*/ ?>
<?php endif; ?>

<?php /*▼▼▼ 以降はメインコンテンツ部分 ▼▼▼*/ ?>
    <div id="requestContainer">
		<?= $this->Form->create(false, ['accept-charset' => "utf-8", 'id' => "searchForm"]) ?>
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
				    <tr>
				        <td class="criteria-cell-label" id="idShiiresakiSearch">
				            <label>予算</label>
				        </td>
				        <td>
							<?= $this->Form->radio('rdoYosanKbn', [ 0 => '一括表示', 1 => '日割り表示'],['default' => 0]) ?>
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
	        
	    <?php if($TanaoroshiFlg == 1):?>
	        <div style="padding-top:10px; color:red;">棚卸金額が考慮されています。</div>
	    <?php endif;?>
	        
	    </div>
		<div id="detailArea">
			<!--１．メインTable -->
			<div id="detailMainContainer" class="detailMainContainer" >
				<ul class="yokoTbl">
				<li>
					<!-- 列ヘッダ 科目 -->
					<table id="tblColHeaderMain" class="tblColHeader">
						<colgroup>
						<col class="kamokuNmWidth">
						</colgroup>
						<thead>
							<tr id="mainHdrRow" class="colHdrRowHeight">
								<td class="kamokuNmWidth cellBorder titleAlign criteria-cell-label"><label>科目</label></td>
							</tr>
						</thead>
						<tbody>
							<?php foreach ($kamokuList as $kamokuRow): ?>
							<?php
								$trcls = "";
								if($kamokuRow['子科目有無']==1) {
									$trcls .= "oyaKamoku" . $kamokuRow['科目CD'] . " ";
								}
								if($kamokuRow['集計科目CD']) {
									$trcls .= "koKamoku" . $kamokuRow['集計科目CD'] . " ";
								}
								$trcls .= "cellHeight";
								
								$tdcls = "kamokuNmWidth cellBorder kamokuNmAlign";
								if($kamokuRow['集計区分']==1) {
									$tdcls .= " totalColor";
									if($kamokuRow['科目CD'] == 10001 || $kamokuRow['科目CD'] == 10004){// 【店舗売上高】or【営業利益】の場合
										$tdcls .= " summaryColor";
									}
								}
							 ?>
							<tr class="<?=$trcls?>">
								<td class="<?=$tdcls?>">
									<label><?=str_repeat('　',$kamokuRow['階層'])?><?=h($kamokuRow['科目名称'])?></label>
									<?php if($kamokuRow['子科目有無']==1 ): ?>
									<span class="imgMinus"></span>
									<?php endif; ?>
								</td>
							</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</li>
				<!-- 検索結果列ユニット -->
				<?php foreach($unitCols as $unitIdx => $unitCol): ?>
				<li>
					<table class="tblDetailMain">
						<colgroup>
						<?=str_repeat("<col class='cellWidth'>",count($cellInfos)) ?>
						</colgroup>
						<!-- 上部ヘッダー(予算、実績、構成比ヘッダー) -->
						<thead>
							<tr class="cellHeight">
								<td colspan="<?=count($cellInfos)?>" class="titleAlign cellBorder <?=($unitCol['sortKeiKbn']==1) ? 'total_head_cell_label' : 'criteria-cell-label' ?>">
									<label><?=h($unitCol['店舗名称'])?></label>
								</td>
							</tr>
							<tr class="cellHeight">
							<?php foreach($cellInfos as $cellInfo): ?>
								<?php  
									$tdcls="cellBorder cellWidth";
									if($unitCol['sortKeiKbn']==1) {
										$tdcls .= " total_head_cell_label";
									} else {
										$tdcls .= " criteria-cell-label";
									}
								?>
								<td class="<?=$tdcls ?>">
									<label>
									
									<?php
										if($cellInfo['項目名称']=='構成比実績'){
											echo('構成比(実績)');
										} elseif($cellInfo['項目名称']=='構成比予算'){
											echo('構成比(予算)');
										} else {
											echo($cellInfo['項目名称']);
										}
									?>
									
									</label>
								</td>
							<?php endforeach; ?>
							</tr>
						</thead>
						
						
						
						<!-- 数値部分 -->
						<tbody>
							<?php for ($i = $unitIdx;$i < $unitIdx + $kamokuCnt;$i++): ?>
							<?php  
								$result = $resultList[$i];
								$trcls = "";
								if($result['子科目有無']==1) {
									$trcls .= "oyaKamoku" . $result['科目CD'] . " ";
								}
								if($result['集計科目CD']) {
									$trcls .= "koKamoku" . $result['集計科目CD'] . " ";
								}
								$trcls .= "cellHeight";
							?>
							<tr class="<?=$trcls?>">					
								<?php foreach($cellInfos as $cellInfo): ?>
								<?php  
									$colnm = $cellInfo['項目名称'];
									$tdcls="cellBorder cellWidth cellAlign";
									if($result['集計区分']==1) {
										$tdcls .= " totalColor";
										if($result['科目CD'] == 10001 || $result['科目CD'] == 10004){// 【店舗売上高】or【営業利益】の場合
											$tdcls .= " summaryColor";
										}
									}
									if($colnm == "構成比実績" && $result['科目CD'] == 10001 && $result[$colnm] == 100){
										$colnm = "予実比";
										$tdcls .= " yojitsu";
									}
									if($colnm == "構成比予算" && $result['科目CD'] == 10001 && $result[$colnm] == 100){
										$colnm = "非表示";
										$tdcls .= " yojitsu";
									}
									
								?>
								<td class="<?=$tdcls ?>">
									<?php if($colnm == "予実比"): ?>
										<label class="float-left">(予実比)</label>
									<?php endif; ?>
									<?php if($colnm == "非表示"): ?>
										<?= '－' ?>
									<?php else: ?>
										<?= $shushiKoumokuLabel(
												$result[$colnm]
												, [
														'threshold' => $cellInfo['閾値']
														, 'comp' => $cellInfo['閾値比較区分']
														, 'percent' => $cellInfo['isPercent']
														, 'jisseki' => $result['isJisseki'] == 1 && $cellInfo['項目名称'] == "実績"
												]
												) ?>
									<?php endif; ?>
								</td>
								<?php endforeach; ?>
							</tr>
							<?php endfor; ?>
						</tbody>
						
						
						
					</table>
				</li>
				<?php endforeach; ?>
				</ul>
			</div>
			<!--２．列ヘッダ -->
			<div id="detailColHeaderContainer" class="detailColHeaderContainer" style="display:none;">
				<table id="tblColHeader" class="tblColHeader">
					<colgroup>
					<col class="kamokuNmWidth">
					</colgroup>
					<thead>
						<tr id="colHdrRow" class="colHdrRowHeight">
							<td class="kamokuNmWidth cellBorder titleAlign criteria-cell-label">
								<label>科目</label>
							</td>
						</tr>
					</thead>
					<tbody>
						<?php foreach ($kamokuList as $kamokuRow): ?>
						<?php
							$trcls = "";
							if($kamokuRow['子科目有無']==1) {
								$trcls .= "oyaKamoku" . $kamokuRow['科目CD'] . " ";
							}
							if($kamokuRow['集計科目CD']) {
								$trcls .= "koKamoku" . $kamokuRow['集計科目CD'] . " ";
							}
							$trcls .= "cellHeight";
							
							$tdcls = "kamokuNmWidth cellBorder kamokuNmAlign";
							if($kamokuRow['集計区分']==1) {
								$tdcls .= " totalColor";
								if($kamokuRow['科目CD'] == 10001 || $kamokuRow['科目CD'] == 10004){// 【店舗売上高】or【営業利益】の場合
									$tdcls .= " summaryColor";
								}
							}
						 ?>
						<tr class="<?=$trcls?>">
							<td class="<?=$tdcls?>">
								<label><?=str_repeat('　',$kamokuRow['階層'])?><?=h($kamokuRow['科目名称'])?></label>
								<?php if($kamokuRow['子科目有無']==1 ): ?>
								<span class="imgMinus"></span>
								<?php endif; ?>
							</td>
						</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
			<!--３．行ヘッダ -->
			<div id="detailHeaderContainer" class="detailHeaderContainer" style="display:none;">
				<ul class="yokoTbl">
				<li>
					<table class="tblCorner">
						<colgroup>
						<col class="kamokuNmWidth">
						</colgroup>
						<tr id="rowHdrRow" class="colHdrRowHeight">
							<td class="kamokuNmWidth cellBorder titleAlign criteria-cell-label"><label>科目</label></td>
						</tr>
					</table>
				</li>
				<?php foreach($unitCols as $unitIdx => $unitCol): ?>
				<li>
					<table class="tblHeader">
						<colgroup>
						<?=str_repeat("<col class='cellWidth'>",count($cellInfos)) ?>
						</colgroup>
						<tr class="cellHeight">
							<td colspan="<?=count($cellInfos)?>" class="titleAlign cellBorder <?=($unitCol['sortKeiKbn']==1) ? 'total_head_cell_label' : 'criteria-cell-label' ?>">
								<label><?=h($unitCol['店舗名称'])?></label>
							</td>
						</tr>
						<tr class="cellHeight">
						<?php foreach($cellInfos as $cellInfo): ?>
							<?php  
								$tdcls="cellBorder cellWidth";
								if($unitCol['sortKeiKbn']==1) {
									$tdcls .= " total_head_cell_label";
								} else {
									$tdcls .= " criteria-cell-label";
								}
							?>
							<td class="<?=$tdcls ?>">
								<label>
								
								<?php
									if($cellInfo['項目名称']=='構成比実績'){
										echo('構成比(実績)');
									} elseif($cellInfo['項目名称']=='構成比予算'){
										echo('構成比(予算)');
									} else {
										echo($cellInfo['項目名称']);
									}
								?>
									
								</label>
							</td>
						<?php endforeach; ?>
						</tr>
					</table>
				</li>
				<?php endforeach; ?>
				</ul>
			</div>
			<!--４．左隅 -->
			<div id="detailKadoHeaderContainer" class="detailKadoHeaderContainer" style="display:none;">
				<table class="tblCorner">
					<colgroup>
					<col class="kamokuNmWidth">
					</colgroup>
					<thead>
						<tr id="cornerHdrRow" class="colHdrRowHeight">
							<td class="kamokuNmWidth cellBorder titleAlign criteria-cell-label"><label>科目</label></td>
						</tr>
					</thead>
				</table>
			</div>
		</div>
	</div>
<?php endif; ?>
<form id="formBackToMenu" action="<?= h($urlOfBackToMenu) ?>" method="POST" target="_parent" accept-charset="utf-8">
    <?= $this->Form->hidden('_csrfToken', [
            'value' => $this->request->getParam('_csrfToken')
        ]) ?>
</form>

