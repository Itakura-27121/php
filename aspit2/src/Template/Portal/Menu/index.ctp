<?php

use App\Common\Enum\UserType;
use App\Common\Item\AspitSession;
use App\Common\Utility\AspitPath;
use App\Common\Utility\Portal\LinkConverter;
use Cake\Utility\Hash;

$subMenus = [];
$subGroups = [];

$menus = [];
$lastorder = 1;
$rowNum = -1;
$befRow = 0;

foreach ($menuList as $menu) {
	if(!isset($menus[$menu['id'] . '-' . $menu['subId']])){
		$menus[$menu['id'] . '-' . $menu['subId']]['groupId'] = $menu['id'];
		$menus[$menu['id'] . '-' . $menu['subId']]['subGroupId'] = $menu['subId'];
		$menus[$menu['id'] . '-' . $menu['subId']]['title'] = $menu['subTitle'];
		$menus[$menu['id'] . '-' . $menu['subId']]['isComMode'] = $menu['id'] == 1 && $menu['gpid'] == 1 && $menu['subId'] == 2;
		$menus[$menu['id'] . '-' . $menu['subId']]['isShiireMode'] = $menu['id'] == 1 && $menu['gpid'] == 1 && $menu['subId'] == 3;
		$menus[$menu['id'] . '-' . $menu['subId']]['isMakerMode'] = $menu['id'] == 1 && $menu['gpid'] == 1 && $menu['subId'] == 4;

		if($menuId == 'MyMenu') {
			$lastorder = $menu['dispOrder'];
			$rowNum++;
			$befRow = 0;
		}
	}

	if($menuId == 'MyMenu') {
		$menus[$menu['id'] . '-' . $menu['subId']]['menus'][$menu['dispOrder'] - 1 ] = $menu;
	}else{
		$menus[$menu['id'] . '-' . $menu['subId']]['menus'][floor(($menu['dispOrder'] - 1 )/ 4)][] = $menu;
	}
}

$session = new AspitSession($this->request->session());

?>

<script>
	var subShime;
	sessionCheckUrl = "<?php echo $this->Url->build(['action' => 'dummy']) ?>";

	function ajPopShime() {
		var url
		var option


		url = '/<?= AspitPath::getBasePathOfPhp() ?>/food/juchu/tjf370?food=1';

		option = 'width=450,height=150,';
		option = option + 'toolbar=no,menubar=no,scrollbars=yes,';
		option = option + 'status=no,location=no,resizable=no';

		subShime = window.open(url, 'subWindow', option);
		subShime.moveTo(0, 0);
	}

	function ajPopClose() {
		if (subShime != null) {
			subShime.close();
		}
	}

	function asMasterInputChk(apintKbn, apstrAction) {
		if (apintKbn == <?= UserType::SHIIRE ?>) {
			if ($('.eiNm').text() == '') {
				asGyosyaAction();
				return;
			}
		} else if (apintKbn == <?= UserType::MAKER ?>) {
			if ($('.mkNm').text() == '') {
				asMakerAction()
				return;
			}
		} else {
			if ($('.brcNm').text() == '') {
				asKigyoAction();
				return;
			}
		}

		$('#frmMaster').attr('action', apstrAction);
		$('#frmMaster').submit();
	}
</script>

<?php $this->start('header') ?>
<div class="row nomargin module-div">
	<ul class="list-inline module-button-container">
		<?php foreach ($menus as $group) : ?>
			<li>
				<?php // 空文字が入るとレイアウトが崩れるため全角文字列に置換 ?>
				<a class="btn-module move-button" data-menu-target="<?= $group['groupId'] ?>-<?= $group['subGroupId'] ?>"><?= trim(h($group['title'] ?: "　")) ?></a>
			</li>
		<?php endforeach; ?>
		<?php if($menuType != UserType::ASPIT 
			&& $session->logonUserType() == UserType::ASPIT): ?>
			<li>
			<?php if($this->request->getQuery('hidDispType') != 9): ?>
				<a class="btn-module link-button" data-url="<?= $this->Url->build([
						'?' => [
							'hidDispType' => 9
							,'hidMenuType' => $session->workUserType()
						]
					]) ?>">全メニュー表示</a>
			<?php else: ?>
				<a class="btn-module link-button" data-url="<?= $this->Url->build([
						'?' => ['hidMenuType' => $session->workUserType()
						]
					]) ?>">メニュー絞込表示</a>
			<?php endif; ?>
			</li>
			<li>
				<a class="btn-module link-button" data-url="<?= $this->Url->build([
						'?' => [
							'hidMenuType' => 1
						]
					]) ?>">ASPIT</a>
			</li>
		<?php endif; ?>
		<li></li>
	</ul>
</div>
<?php $this->end() ?>

<div id="mainAreaContainer with-container-fluid">
	<div id="requestContainer">
		<?php if(empty($menus)): ?>
		<div id="exeStatusMessageContainer" style="margin-bottom:30px;margin-top:30px;">
			<div class="flexbox-center">
				<span id="exeStatusMessageText" class="notice-message">表示できるメニューがありません(管理者に問い合わせてください)</span>
			</div>
		</div>
		<?php endif; ?>
		<?php foreach ($menus as $group) : ?>
			<div class="module-container" data-menu-id="<?= $group['groupId'] ?>-<?= $group['subGroupId'] ?>">
				<h1><?= h($group['title']) ?></h1>
				<?php if($group['isComMode']): ?>
					<?php 
						$comNm = '';
						$brcNm = '';
						$comCd = '';
						$userType = ''; 
						if(in_array($this->request->session()->read('Portal.hidType'), [UserType::HONBU, UserType::TENPO, UserType::SVR])){
							$comNm = $session->workComName();
							$brcNm = $session->workBrcName() ?: '選択なし';
							$comCd = $session->workComCode();
							$userType = $this->request->session()->read('Portal.hidType');
						}
					?>
					<div class="row h4 u-select">
						<div class="col-sm-6">
							<button data-toggle="modal" class="btn-link" data-target="#modalCom" id="btnModalCom" data-com-cd="<?= $comCd ?>">
								企業名：<span class="comNm"><?= $comNm ?></span>
							</button>
						</div>
						<div class="col-sm-6">
							<button data-toggle="modal" data-target="#modalCom" class="btn-brc-select com-brc-select btn-link" data-user-type="<?= $userType ?>" data-parent="#btnModalCom">
								店舗名：<span class="brcNm"><?= $brcNm ?></span>
							</button>
						</div>
					</div>
				<?php elseif($group['isShiireMode']): ?>
					<?php 
						$comNm = '';
						$brcNm = '';
						$comCd = '';
						if($this->request->session()->read('Portal.hidType') == UserType::SHIIRE){
							$comNm = $session->workComName();
							$brcNm = $session->workBrcName() ?: '選択なし';
							$comCd = $session->workComCode();
						}
					?>
					<div class="row h4 u-select">
						<div class="col-sm-6">
							<button class="btn-link" data-toggle="modal" data-target="#modalShiire" id="btnModalShiire" data-com-cd="<?= $comCd ?>">
								仕入先名：<span class="shiNm"><?= $comNm ?></span>
							</button>
						</div>
						<div class="col-sm-6">
							<button data-toggle="modal" data-target="#modalShiire" class="btn-brc-select btn-link" data-parent="#btnModalShiire">
								営業所名：<span class="eiNm"><?= $brcNm ?></span>
							</button>
						</div>
					</div>
				<?php elseif($group['isMakerMode']): ?>
					<?php 
						$comNm = '';
						if($this->request->session()->read('Portal.hidType') == UserType::MAKER){
							$comNm = $session->workComName();
						}
					?>
					<div class="row h4 u-select">
						<div class="col-sm-6">
							<button class="btn-link" data-toggle="modal" data-target="#modalMaker">
								メーカー名：<span class="mkNm"><?= $comNm ?></span>
							</button>
						</div>
					</div>
				<?php endif; ?>
				<?php $subComment = '' ?>
				<?php if($menuId != 'MyMenu'): ?>
					<?php foreach($group['menus'] as $menuRow): ?>
						<div class="menu-group">
							<?php foreach($menuRow as $menu): ?>
								<?php if($menu['subComment'] && $subComment != $menu['subComment']): ?>
								<h2><?= h($menu['subComment']) ?></h2>
								<?php $subComment = $menu['subComment']; ?>
								<?php endif; ?>
								<div class="btn-wrap">
									<a class="btn btn-primary btn-lg btn-menu" role="button" href="<?= LinkConverter::convertAspUrl($menu['linkUrl']) ?>">
										<div><span><?= $menu['title'] ?></span></div>
									</a>
								</div>
							<?php endforeach; ?>
						</div>
					<?php endforeach; ?>
				
				<?php else: ?>
					<?php $counter = 0; ?> 
					<?php $closeTabOutput = false; ?> 
					<?php for($i = 0; $i <= max(array_keys($group['menus'])); $i++): ?>
						<?php $closeTabOutput = false; ?> 
						<?php if( $counter == 0): ?>
							<div class="menu-group">
						<?php endif; ?>

						<?php 
							$menu = $group['menus'][$i] ?? false;
						?>
						<?php 
							if($menu === false):
						?>
							<div class="btn-area-dummy">　</div>
							<?php if( $counter == 3): ?>
							<?php $closeTabOutput = true; ?> 
							</div>
							<?php endif; ?>
							
							<?php 
							$counter++;
							if($counter == 4){
								$counter = 0;
							}
							?> 
						<?php
							continue;
							endif; 
						?>
						<?php if($menu['subComment'] && $subComment != $menu['subComment']): ?>
						<h2><?= h($menu['subComment']) ?></h2>
						<?php $subComment = $menu['subComment']; ?>
						<?php endif; ?>
						<div class="btn-wrap">
							<a class="btn btn-primary btn-lg btn-menu" role="button" href="<?= LinkConverter::convertAspUrl($menu['linkUrl']) ?>">
								<div><span><?= $menu['title'] ?></span></div>
							</a>
						</div>

						<?php if( $counter == 3): ?>
						<?php $closeTabOutput = true; ?> 
						</div>
						<?php endif; ?>
						
						<?php 
						$counter++;
						if($counter == 4){
							$counter = 0;
						}
						?> 
					<?php endfor; ?>
					
					<?php if( !$closeTabOutput): ?>
						</div>
					<?php endif; ?>
				<?php endif; ?>
			</div>
		<?php endforeach; ?>
	</div>
</div>
<div class="item-dummy col-md-12" style="height: 70%;"></div>
<div class="item-dummy col-md-12" style="height: 80px;"></div>
<?php $this->start('modal') ?> <!-- モーダル・ダイアログ -->
	<div class="modal fade" id="modalCom" tabindex="-1">
		<div class="modal-dialog">
			<div class="modal-content">
				<div class="modal-header">
					<h4 class="modal-title inline-block">企業検索</h4>
					<button type="button" class="btn btn-default float-right" data-dismiss="modal">閉じる</button>
				</div>
				<div class="modal-body">
					<?= $this->Form->create('', [
						'data-action' => $this->url->build(['controller'=>'Menu', 'action'=>'getComList'])
						, 'class' => 'search-form'
						, 'data-target' => '.ComSelect'
						, 'data-no-result' => '.com-no-result'
						, 'autocomplete' => 'off'
					]) ?>
						<table id="criteriaTable" class="criteria-table table">
							<col style="width:120px">
							<col>
							<tr>
								<th class="criteria-cell-label">企業コード</th>
								<td>
									<div class="comcd col-md-6">
										<div class="single">
											<input type="text" class="w-100 ime-off" name="comCd" id="" data-name="企業コード" maxlength="8" />
										</div>
										<div class="between display-none">
											<input type="text" class="w-40 ime-off" name="comCdFrom" id="" data-name="企業コード" maxlength="8" disabled />
											～
											<input type="text" class="w-40 ime-off" name="comCdTo" id="" data-name="企業コード" maxlength="8" disabled />
										</div>
									</div>
									<div class="col-md-6 rad-hanni">
										<input type="radio" class="single" name="com" id="r1-1" data-target=".comcd" data-mode=".single" checked /> <label for="r1-1">値選択</label>
										<input type="radio" class="between" name="com" id="r1-2" data-target=".comcd" data-mode=".between" /><label for="r1-2">範囲選択</label>
									</div>
								</td>
							</tr>
							<tr>
								<th class="criteria-cell-label">企業名称</th>
								<td class="row">
									<div class="col-md-12">
										<input type="text" name="comNm" id="" maxlength="50">
									</div>
								</td>
							</tr>
							<tr>
								<th class="criteria-cell-label">店舗コード</th>
								<td>
									<div class="brcd col-md-6">
										<div class="single">
											<input type="text" class="w-100 ime-off" name="brkCd" id="" data-name="店舗コード" maxlength="4" />
										</div>
										<div class="between display-none">
											<input type="text" class="w-40 ime-off" name="brkCdFrom" id="" data-name="店舗コード" maxlength="4" disabled />
											～
											<input type="text" class="w-40 ime-off" name="brkCdTo" id="" data-name="店舗コード" maxlength="4" disabled />
										</div>
									</div>
									<div class="col-md-6 rad-hanni">
										<input type="radio" class="single" name="brk" data-target=".brcd" data-mode=".single" id="r1-3" checked /> <label for="r1-3">値選択</label>
										<input type="radio" class="between" name="brk" data-target=".brcd" data-mode=".between" id="r1-4" /><label for="r1-4">範囲選択</label>
									</div>
								</td>
							</tr>
							<tr>
								<th class="criteria-cell-label">店舗名称</th>
								<td>
									<div class="col-md-12">
										<input type="text" name="brkNm" id="" maxlength="50">
									</div>
								</td>
							</tr>
							<tr>
								<th class="criteria-cell-label">店舗区分</th>
								<td>
									<input type="radio" name="brcKbn" value="1" id="r5" /><label for="r5" >本部</label>
									<input type="radio" name="brcKbn" value="0" id="r6" /><label for="r6">店舗</label>
									<input type="radio" name="brcKbn" value="2" id="r7" /><label for="r7">配送</label>
									<input type="radio" name="brcKbn" value="4" id="r8" checked /><label for="r8">全て</label>
								</td>
							</tr>
						</table>

						<button type="button" class="btn btn-default reset">クリア</button>
						<button 
							type="submit"
							class="btn btn-primary float-right btn-search" 
						>検索</button>
					<?= $this->Form->end(); ?>
					<div class="text-center com-no-result no-result display-none" style="padding: 16px">
						<span id="exeStatusMessageText" class="notice-message">
							検索データはありませんでした。
						</span>
					</div>
					<?= $this->Form->create('', ['id' => '', 'class' => 'display-none ComSelect']) ?>
					<input type="hidden" class="input-child" name="brkCd" />
					<input type="hidden" class="input-child" name="brkCdFrom" />
					<input type="hidden" class="input-child" name="brkCdTo" />
					<input type="hidden" class="input-child" name="brkNm" id="">
					<input type="hidden" class="input-child-radio" name="brcKbn" id="">
					<table class="criteria-table table com-searchd" style="margin-top: 20px;">
						<col style="width:120px">
						<col>
						<tr>
							<th>
								企業選択
							</th>
							<td>
								<select 
									class="first-select comList"
									name="comCd"
									id="comList"
									data-disp=".comNm"
									data-target="#brcList" size="6"
									data-brc-find="true"
									data-action="<?= $this->url->build(['controller'=>'Menu', 'action'=>'getBrcList']) ?>"
									>
								</select>
							</td>
						</tr>
						<tr>
							<th>
								店舗選択
							</th>
							<td>
								<select name="brcCd" id="brcList" data-disp=".brcNm" class="brc-select brcList" size="6">
								</select>
							</td>
						</tr>
					</table>
					<?= $this->Form->hidden('userType'); ?>
					<?= $this->Form->end(); ?>
				<div class="modal-footer display-none ComSelect">
					<button 
						type="button"
						class="btn btn-primary work-select"
						data-target="form.ComSelect"
						data-action="<?= $this->url->build(['controller'=>'Menu', 'action'=>'setWorkUser']) ?>"
						data-brc-nm="店舗"
						>選択</button>
				</div>
			</div>
		</div>
	</div></div>
	<!-- モーダル・ダイアログ -->
	<div class="modal fade" id="modalShiire" tabindex="-1">
		<div class="modal-dialog">
			<div class="modal-content">
				<div class="modal-header">
					<h4 class="modal-title inline-block">仕入先検索</h4>
					<button type="button" class="btn btn-default float-right" data-dismiss="modal">閉じる</button>
				</div>
				<div class="modal-body">
					<?= $this->Form->create('', [
						'data-action' => $this->url->build(['controller'=>'Menu', 'action'=>'getShiireList'])
						, 'class' => 'search-form'
						, 'data-target' => '.ShiSelect'
						, 'data-no-result' => '.si-no-result'
						, 'autocomplete' => 'off'
					]) ?>
						<table id="criteriaTable" class="criteria-table table">
							<col style="width:120px">
							<col>
							<tr>
								<th class="criteria-cell-label">仕入先コード</th>
								<td>
									<div class="shicd col-md-6">
										<div class="single">
											<input type="text" class="w-100 ime-off" name="comCd" id="" data-name="仕入先コード" maxlength="8" />
										</div>
										<div class="between display-none">
											<input type="text" class="w-40 ime-off" name="comCdFrom" id="" data-name="仕入先コード" maxlength="8" disabled />
											～
											<input type="text" class="w-40 ime-off" name="comCdTo" id="" data-name="仕入先コード" maxlength="8" disabled />
										</div>
									</div>
									<div class="col-md-6 rad-hanni">
										<input type="radio" class="single" name="com" id="r2-1" data-target=".shicd" data-mode=".single" checked /> <label for="r2-1">値選択</label>
										<input type="radio" class="between" name="com" id="r2-2" data-target=".shicd" data-mode=".between" /><label for="r2-2">範囲選択</label>
									</div>
								</td>
							</tr>
							<tr>
								<th class="criteria-cell-label">仕入先名称</th>
								<td class="row">
									<div class="col-md-12">
										<input type="text" name="comNm" id="" maxlength="50">
									</div>
								</td>
							</tr>
							<tr>
								<th class="criteria-cell-label">営業所コード</th>
								<td>
									<div class="eicd col-md-6">
										<div class="single">
											<input type="text" class="w-100 ime-off" name="brkCd" id=""  data-name="営業所コード" maxlength="3"/>
										</div>
										<div class="between display-none">
											<input type="text" class="w-40 ime-off" name="brkCdFrom" id="" data-name="営業所コード" maxlength="3" disabled />
											～
											<input type="text" class="w-40 ime-off" name="brkCdTo" id="" data-name="営業所コード" maxlength="3" disabled />
										</div>
									</div>
									<div class="col-md-6 rad-hanni">
										<input type="radio" class="single" name="brk" data-target=".eicd" data-mode=".single" id="r2-3" checked /> <label for="r2-3">値選択</label>
										<input type="radio" class="between" name="brk" data-target=".eicd" data-mode=".between" id="r2-4" /><label for="r2-4">範囲選択</label>
									</div>
								</td>
							</tr>
							<tr>
								<th class="criteria-cell-label">営業所名称</th>
								<td>
									<div class="col-md-12">
										<input type="text" name="brkNm" id="" maxlength="50">
									</div>
								</td>
							</tr>
						</table>

						<button type="button" class="btn btn-default reset">クリア</button>
						<button 
							type="submit"
							class="btn btn-primary float-right btn-search" 
						>検索</button>
					<?= $this->Form->end(); ?>
					<div class="text-center si-no-result no-result display-none" style="padding: 16px">
						<span id="exeStatusMessageText" class="notice-message">
							検索データはありませんでした。
						</span>
					</div>
					<?= $this->Form->create('', ['id' => '', 'class' => 'display-none ShiSelect']) ?>
						<input type="hidden" class="input-child" name="brkCd" />
						<input type="hidden" class="input-child" name="brkCdFrom" />
						<input type="hidden" class="input-child" name="brkCdTo" />
						<input type="hidden" class="input-child" name="brkNm" id="">
						<table class="criteria-table table com-searchd" style="margin-top: 20px;">
							<col style="width:120px">
							<col>
							<tr>
								<th>
									仕入先選択
								</th>
								<td>
									<select 
										class="first-select comList"
										name="comCd"
										id="" 
										data-disp=".shiNm"
										data-target="#eiSelect" size="6"
										data-brc-find="true"
										data-action="<?= $this->url->build(['controller'=>'Menu', 'action'=>'getEigyoList']) ?>"
									>
									</select>
								</td>
							</tr>
							<tr>
								<th>
									営業所選択
								</th>
								<td>
									<select name="brcCd" data-disp=".eiNm" id="eiSelect" class="brc-select " size="6">
									</select>
								</td>
							</tr>
						</table>
						<?= $this->Form->hidden('userType', ['value' => UserType::SHIIRE]); ?>
					<?= $this->Form->end(); ?>
				</div>
				<div class="modal-footer display-none  ShiSelect">
					<button 
						type="button" 
						class="btn btn-primary work-select"
						data-target="form.ShiSelect"
						data-action="<?= $this->url->build(['controller'=>'Menu', 'action'=>'setWorkUser']) ?>"
						data-brc-nm="営業所"
						>選択</button>
				</div>
			</div>
		</div>
	</div>
	<!-- モーダル・ダイアログ -->
	<div class="modal fade" id="modalMaker" tabindex="-1">
		<div class="modal-dialog">
			<div class="modal-content">
				<div class="modal-header">
					<h4 class="modal-title inline-block">メーカー検索</h4>
					<button type="button" class="btn btn-default float-right" data-dismiss="modal">閉じる</button>
				</div>
				<div class="modal-body">
					<?= $this->Form->create('', [
						'data-action' => $this->url->build(['controller'=>'Menu', 'action'=>'getMakerList'])
						, 'class' => 'search-form'
						, 'data-target' => '.MkSelect'
						, 'data-no-result' => '.mk-no-result'
						, 'autocomplete' => 'off'
					]) ?>
						<table id="criteriaTable" class="criteria-table table">
							<col style="width:120px">
							<col>
							<tr>
								<th class="criteria-cell-label">メーカーコード</th>
								<td>
									<div class="mercd col-md-6">
										<div class="single">
											<input type="text" class="w-100 ime-off" name="comCd" id="" data-name="メーカーコード" maxlength="8" />
										</div>
										<div class="between display-none">
											<input type="text" class="w-40 ime-off" name="comCdFrom" id="" data-name="メーカーコード" maxlength="8" disabled />
											～
											<input type="text" class="w-40 ime-off" name="comCdTo" id="" data-name="メーカーコード" maxlength="8" disabled />
										</div>
									</div>
									<div class="col-md-6 rad-hanni">
										<input type="radio" class="single" name="com" id="r3-1" data-target=".mercd" data-mode=".single" checked /> <label for="r3-1">値選択</label>
										<input type="radio" class="between" name="com" id="r3-2" data-target=".mercd" data-mode=".between" /><label for="r3-2">範囲選択</label>
									</div>
								</td>
							</tr>
							<tr>
								<th class="criteria-cell-label">メーカー名称</th>
								<td class="row">
									<div class="col-md-12">
										<input type="text" name="comNm" id="" maxlength="50">
									</div>
								</td>
							</tr>
						</table>

						<button type="button" class="btn btn-default reset">クリア</button>
						
						<button 
							type="submit"
							class="btn btn-primary float-right btn-search" 
							data-target=".com-searchd"
						>検索</button>
					<?= $this->Form->end(); ?>
					<div class="text-center mk-no-result no-result display-none" style="padding: 16px">
						<span id="exeStatusMessageText" class="notice-message">
							検索データはありませんでした。
						</span>
					</div>
					<?= $this->Form->create('', ['id' => '', 'class' => 'display-none MkSelect']) ?>
					<table class="criteria-table table com-searchd MkSelect" style="margin-top: 20px;">
						<col style="width:120px">
						<col>
						<tr>
							<th>
								メーカー選択
							</th>
							<td>
								<select class="first-select comList" data-disp=".mkNm"  name="comCd" id="" size="6">
								</select>
							</td>
						</tr>
					</table>
					<?= $this->Form->hidden('userType', ['value' => UserType::MAKER]); ?>
					<?= $this->Form->end(); ?>
				</div>
				<div class="modal-footer display-none MkSelect mer-searchd-1">
					<button 
						type="button"
						class="btn btn-primary work-select"
						data-target="form.MkSelect"
						data-action="<?= $this->url->build(['controller'=>'Menu', 'action'=>'setWorkUser']) ?>"
						>選択</button>
				</div>
			</div>
		</div>
	</div>
	<?= $this->Html->image('Portal/icon/LoadingWait.gif', ['id' => 'imageLoadingWait']) ?>
	<div id="layerLoadingWaitBackground" class="layer-background"></div>
	<?php $this->end('modal') ?>
	<?= $this->Form->create('',['id' => 'frmMaster', 'url' => ['controller' => 'menu', 'action' => 'index']]) ?>
	<?= $this->Form->hidden('hidMenuType') ?>
	
	<?= $this->Html->image('Portal/icon/pageTop.png', ['id' => 'idScrollBlock', 'title' => "画面の上部にスクロール"]) ?>

	<?= $this->Form->end() ?>