<?php

use App\Common\Enum\PageLimit;
use App\Common\Enum\UserType;
use App\Common\Item\AspitSession;
use Cake\Utility\Hash;

$aspitSession = new AspitSession($this->request->session());

if ($this->request->getdata('comSelected')) {
    $pageCount = (int) ((count($sakiUserList) - 1) / $this->request->getData('apintDispNum', 10)) + 1;
    $pageOption = array_combine(range(1, $pageCount), range(1, $pageCount));
    $apintDispNum = $this->request->getData('apintDispNum', 10);
    $nowPage = $this->request->getData('hidMovePage', 1);
    $dispSakiUserList = array_slice($sakiUserList, ($nowPage - 1) * $apintDispNum, $apintDispNum);

    $beforeComType = null;
}
$comTypeList = [
    UserType::ASPIT => 'ASPIT',
    UserType::HONBU => '企業',
    UserType::SHIIRE => '仕入先',
    UserType::MAKER => 'メーカー'
];
$errMessage = $errMessage ?? false;
?>
<?php if($reSettingComplete ?? false): ?>
<script>
$(function(){
    alert("登録内容を更新しました。");
});
</script>
<?php endif; ?>


<div id="mainAreaContainer with-container-fluid">
    <div id="buttonContainer" class="clearfix">
        <div id="commandContainer" class="flexbox-space-between fixed">
            <ul id="commandAreaLeft" class="flexbox-flex-start">
                <!--コマンドリスト（左側）-->
            </ul>
            <ul id="commandAreaRight" class="flexbox-flex-end">
                <!--コマンドリスト（右側）-->

                <?php if ($this->request->getdata('comSelected') && !$errMessage) : ?>
                    <li id="commandIchiran" class="text-button command-button" aria-hidden="true" data-toggle="modal" data-target="#sampleModal">
                        切替先<br />一覧</li>
                    <li id="commandSubmit" class="text-button command-button">
                        更新</li>
                <?php endif; ?>
            </ul>
        </div>
    </div>

    <?php if($errMessage): ?>
        <div id="messageContainer">
            <div class="center-block text-center">
                <span id="messageText" class="">ユーザースイッチング中は当機能を使用することはできません。
                </span>
            </div>
        </div>
    <?php else: ?>
    <?= $this->Form->create('', ['id' => 'frmMain']) ?>
    <div id="requestContainer">
        <div id="titleArea">
            <!--タイトルコンテンツ-->
            <div class="flexbox-space-between">
                <div>
                    <div class="title-main"><?= $aspitSession->logonUserType() == UserType::ASPIT ? "企業・" : "" ?>ユーザー紐付け設定</div>
                    <div class="title-sub"><?= $aspitSession->logonUserType() == UserType::ASPIT ? "異なる企業コード及び" : ""  ?>ユーザーの紐付け設定を行います。</div>
                </div>
                <div class="flexbox-flex-end">
                    <div>
                        <div id="actionToggleCriteria" class="toggle-criteria-button text-button">
                            <span id="actionToggleCriteriaText">検索条件を閉じる</span>
                            <span id="actionToggleCriteriaSymbol" class="toggle-symbol">▲</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div style="display:none;">
        </div>
        <div id="criteriaArea" style="">
            <!--抽出条件コンテンツ-->
            <input name="shoriId" id="shoriId" value="" type="hidden">
            <input id="idSearchAgainFlag" name="searchAgainFlag" value="false" type="hidden">
            <div id="resetInputButtonArea">

            </div>
            <table id="criteriaTable" class="criteria-table">
                <tbody>
                    <?php if (!$this->request->getdata('comSelected')) : ?>
                        <tr>
                            <!-- 表示件数 -->
                            <td class="criteria-cell-label">
                                <label for="pageLimit">表示件数</label>
                            </td>
                            <td>
                                <?= $this->Form->select('apintDispNum', PageLimit::getList(), [
                                    'class' => 'numeric-4 meisai_limit', 'id' => 'meisai_limit2', 'default' => '10'
                                ]) ?> 件
                            </td>
                        </tr>
                    <?php endif; ?>
                    <tr>
                        <!-- 切替元 -->
                        <td class="criteria-cell-label">
                            <?php if (!$this->request->getdata('comSelected') && $aspitSession->logonUserType() == UserType::ASPIT) : ?>
                                <label for="categoryInput" class="underline  cursor-pointer" data-toggle="modal" data-is-saki="0" data-com-title="切替元企業検索" data-com-class=".kirikae-moto" data-target="#comSelect">企業コード(切替元)
                                    <span class="glyphicon glyphicon-search " aria-hidden="true">
                                </label>
                            <?php else: ?>
                                <label for="categoryInput">企業コード(切替元)
                                </label>
                            <?php endif; ?>
                        </td>
                        <td class="kirikae-moto">
                            <span>
                                <?php if ($motoComCd) : ?>
                                    <?= h($motoComName) ?>（<?= h($motoComCd) ?>）
                                <?php endif; ?>
                            </span>
                            <?= $this->Form->hidden('comSelect.motoComCd', ['class' => 'comCd moto', 'value' => $motoComCd]) ?>
                            <?= $this->Form->hidden('comSelect.motoComType', ['class' => 'comType moto', 'value' => $motoComType]) ?>
                        </td>
                    </tr>
                    <tr>
                        <!-- 切替元 -->
                        <td class="criteria-cell-label">
                            <?php if (!$this->request->getdata('comSelected')) : ?>
                                <label for="categoryInput" class="underline  cursor-pointer" data-toggle="modal" data-is-saki="1" data-com-title="切替先企業検索" data-com-class=".kirikae-saki" data-target="#comSelect">企業コード(切替先)
                                    <span class="glyphicon glyphicon-search" aria-hidden="true">
                                </label>
                            <?php else: ?>
                                <label for="categoryInput">企業コード(切替先)
                                </label>
                            <?php endif; ?>
                        </td>
                        <td class="kirikae-saki">
                            <span>
                                <?php if ($sakiComCd) : ?>
                                    <?= h($sakiComName) ?>（<?= h($sakiComCd) ?>）
                                <?php endif; ?>
                            </span>
                            <?= $this->Form->hidden('comSelect.sakiComCd', ['class' => 'comCd saki', 'value' => $sakiComCd]) ?>
                            <?= $this->Form->hidden('comSelect.sakiComType', ['class' => 'comType saki', 'value' => $sakiComType]) ?>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
        <div id="requestAdditionContainer" style="">
            <!--要求部その他-->
            <div id="requestAdditionFlexContainer" class="flexbox-space-between">
                <div id="requestAdditionFlexLeft">
                </div>
                <div id="requestAdditionFlexCenter">
                    <?= $this->Form->hidden('comSelected', ['value' => 1]) ?>
                    <?php if ($this->request->getdata('comSelected')) : ?>
                        <div id="actionReSearch" class="request-action-button text-button" onclick="">
                            企業再選択
                        </div>
                    <?php else : ?>
                        <div id="actionSearch" class="request-action-button text-button" onclick="">
                            検索
                        </div>
                    <?php endif; ?>
                </div>
                <div id="requestAdditionFlexRight">&nbsp;</div>
            </div>
        </div>
    </div>
    <?php if ($this->request->getdata('comSelected')) : ?>
        <div id="resultContainer">
            <?php if ($dispComRel && $aspitSession->logonUserType() == UserType::ASPIT) : ?>
                <div class="flexbox-flex-start">
                    <div id="" class="flexbox-space-between kaiin-cd-area">
                        <span class="kaiin-label">
                            企業紐付け設定
                        </span>
                        <div class="center-block text-center">
                            <label for="research">
                                <?php if ($comRelation) : ?>
                                    <?= $this->Form->control('comSetting', ['class' => 'comSetting-delete', 'type' => 'checkbox', 'label' => '解除する', 'value' => 'delete']) ?>
                                <?php else : ?>
                                    <?= $this->Form->control('comSetting', ['class' => 'comSetting', 'type' => 'checkbox', 'label' => '設定する']) ?>
                                <?php endif; ?>
                            </label>
                        </div>

                    </div>
                </div>
            <?php endif; ?>

            <div class="flexbox-flex-start">
                <div id="" class="kaiin-cd-area">
                    <div class="row flexbox-space-between">
                        <span class="kaiin-label">
                            会員様コード(切替元):
                        </span>

                        <?= $this->Form->select('userSelect.motoUserId', $motoUserList, ['class' => 'kaiin-cd-list']); ?>

                        <?= $this->Form->hidden('userSelect.motoUserType', ['class' => 'motoUserType', 'value' => $motoUserType]) ?>
                        <div class="search-button-area">
                            <?= $this->Form->radio(
                                'userSelect.userSettei',
                                [9 => 'すべて', 1 => '設定済み', 0 => '未設定'],
                                ['default' => 9, 'class' => 'userSetteiSelect']
                            ) ?>
                            <div id="actionSearch" class="request-action-button request-action-button-small text-button center-block">
                                検索
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <?php if (!empty($dispSakiUserList)) : ?>
                <div id="paginationArea" class="flexbox-space-between">
                    <div class="flexbox-flex-start">
                        <?php
                        if ($nowPage > 1) :
                        ?>
                            <div class="pagination-button text-button" data-page="1">|<span class="pagination-symbol-prev"></span></div>
                        <?php endif; ?>
                        <?php
                        if ($nowPage > 1) :
                        ?>
                            <div class="pagination-button text-button strat-button" data-page="<?= $nowPage - 1 ?>"><span class="pagination-symbol-prev"></span></div>
                        <?php endif; ?>

                        <div class="pagination-page">
                            <!-- ページ切り替え表示部分 -->
                            <?= $this->Form->select(
                                'hidMovePage',
                                $pageOption,
                                ['class' => "numeric-4 meisai_page", 'id' => ""]
                            ); ?> /<label for="meisai_page_footer"><?= (int) ((count($sakiUserList) - 1) / $apintDispNum) + 1 ?>ページ</label>
                            <label id="meisai_totalCount_footer">（<?= count($sakiUserList) ?>件）</label>
                        </div>


                        <?php
                        if ($nowPage < $pageCount) :
                        ?>
                            <div class="pagination-button text-button" data-page="<?= $nowPage + 1 ?>"><span class="pagination-symbol-next"></span></div>
                        <?php endif; ?>
                        <?php
                        if ($nowPage < $pageCount) :
                        ?>
                            <div class="pagination-button text-button" data-page="<?= $pageCount ?>"><span class="pagination-symbol-next"></span>|</div>
                        <?php endif; ?>
                    </div>
                    <div class="flexbox-flex-end">
                        <div class="pagination-limit">
                            <div style="display:none;"></div> 表示件数
                            <?= $this->Form->select('apintDispNum', PageLimit::getList(), [
                                'class' => 'numeric-4 meisai_limit', 'id' => 'meisai_limit2'
                            ]) ?> 件
                        </div>
                    </div>
                </div>
                <div id="detailArea">
                    <?php $reSettingHidden = Hash::flatten(Hash::remove($this->request->getData('reSetting', []), 'update')) ?>
                    <?php foreach ($reSettingHidden as $key => $value) : ?>
                        <?= $this->Form->hidden('reSetting.' . $key, ['value' => $value]) ?>
                    <?php endforeach; ?>
                    <div id="detailHeaderContainer" style="display: none; top: 100px;">
                        <table id="detailHeader" class="detail-table" style="margin-left: 274.75px;">
                            <thead>
                                <tr>
                                    <td>紐付け設定</td>
                                    <td>表示順</td>
                                    <td>会員様コード(切替先)</td>
                                </tr>
                            </thead>
                        </table>
                    </div>
                    <table id="detailTable" class="detail-table relation-table">
                        <thead id="detail_Head">
                            <tr>
                                <td>紐付け設定</td>
                                <td>表示順</td>
                                <td>会員様コード(切替先)</td>
                            </tr>
                        </thead>
                        <tbody id="detailTable">
                            <?php foreach ($dispSakiUserList as $user) : ?>
                                <tr>
                                    <td class="table-cell-center">
                                        <?= $this->Form->checkbox('reSetting.' . $user['id'] . '.isRel', ['default' => !!$user['sw_id'], 'class' => 'resetting-check']) ?>
                                    </td>
                                    <td class="table-cell-center">
                                        <?= $this->Form->input('reSetting.' . $user['id'] . '.order', ['default' => $user['order'], 'label' => false, 'class' => 'order-tex', 'maxLength' => 4]) ?>
                                    </td>
                                    <td class="table-cell-left">
                                        <div class="">
                                            <?= h($user['name']) ?> (<?= h($user['id']) ?>)

                                            <?= $this->Form->hidden('reSetting.' . $user['id'] . '.id', ['value' => $user['sw_id']]) ?>
                                            <?= $this->Form->hidden('reSetting.' . $user['id'] . '.userType', ['value' => $user['kbn']]) ?>
                                            <?= $this->Form->hidden('reSetting.' . $user['id'] . '.userId', ['value' => $user['id']]) ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <div id="paginationArea" class="flexbox-space-between">
                    <div class="flexbox-flex-start">
                        <?php
                        if ($nowPage > 1) :
                        ?>
                            <div class="pagination-button text-button" data-page="1">|<span class="pagination-symbol-prev"></span></div>
                        <?php endif; ?>
                        <?php
                        if ($nowPage > 1) :
                        ?>
                            <div class="pagination-button text-button strat-button" data-page="<?= $nowPage - 1 ?>"><span class="pagination-symbol-prev"></span></div>
                        <?php endif; ?>

                        <div class="pagination-page">
                            <!-- ページ切り替え表示部分 -->
                            <?= $this->Form->select(
                                'hidMovePage',
                                $pageOption,
                                ['class' => "numeric-4 meisai_page", 'id' => ""]
                            ); ?> /<label for="meisai_page_footer"><?= (int) ((count($sakiUserList) - 1) / $apintDispNum) + 1 ?>ページ</label>
                            <label id="meisai_totalCount_footer">（<?= count($sakiUserList) ?>件）</label>
                        </div>


                        <?php
                        if ($nowPage < $pageCount) :
                        ?>
                            <div class="pagination-button text-button" data-page="<?= $nowPage + 1 ?>"><span class="pagination-symbol-next"></span></div>
                        <?php endif; ?>
                        <?php
                        if ($nowPage < $pageCount) :
                        ?>
                            <div class="pagination-button text-button" data-page="<?= $pageCount ?>"><span class="pagination-symbol-next"></span>|</div>
                        <?php endif; ?>
                    </div>
                    <div class="flexbox-flex-end">
                        <div class="pagination-limit">
                            <div style="display:none;"></div> 表示件数
                            <?= $this->Form->select('apintDispNum', PageLimit::getList(), [
                                'class' => 'numeric-4 meisai_limit', 'id' => 'meisai_limit2'
                            ]) ?> 件
                        </div>
                    </div>
                </div>

            <?php else : ?>
                <div class="row text-center">
                    <h2 class="kanryoMessage">検索データはありませんでした</h2>
                </div>
            <?php endif; ?>
        </div>
        <?= $this->Form->hidden('hidMovePage', ['default' => $nowPage]) ?>
        <?= $this->Form->hidden('apintDispNum', ['default' => $apintDispNum]) ?>
        <?= $this->Form->hidden('reSetting.update', ['class' => 'hidden-update', 'value' => '0']) ?>

        <?= $this->Form->hidden('reSetting.isChange', ['class' => 'hidden-is-change', ($reSettingComplete ? 'value' : 'default' ) => '0']) ?>

    <?php endif; ?>

    <?= $this->Form->end() ?>

    <?php endif; ?>
</div>
<div class="item-dummy col-md-12" style="height:80px;"></div>

<?php if(!$errMessage): ?>

<?php $this->start('modal'); ?>
<div class="modal fade" id="sampleModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div id="responseContainer_toukousaki_sentaku">
                <div class="modal-header">
                    <div class="float-left">
                        <span class="Layer_Title">切替先一覧</span>
                    </div>
                    <div class="float-right">
                        <button type="button" class="btn btn-default align-middle" data-dismiss="modal">
                            <span>閉じる</span>
                        </button>
                    </div>
                </div>

                <div class="modal-body">
                    <?php if (!empty($users)) : ?>
                    <div class="row">
                    	<?php if (!$isTabletOrSmartphone) : ?>
	                        <?= $this->Form->postButton(
	                            '<span>ダウンロード</span>'
	                            , ['action' => 'csvDownload']
	                            , [
	                                'data' => [
	                                    'motoComCd' => $motoComCd
	                                    , 'motoUserType' => $motoUserType
	                                    , 'motoUserId' => $motoUserId
	                                ]
	                                ,'class' => 'btn btn-default align-middle float-right'
	                            ]
	                        ) ?>
	                    <?php endif; ?>
                    </div>
                    <div class="row">
                        <table class="table detail-table table-bordered table-striped" style="table-layout: fixed;">
                            <thead>
                                <tr>
                                    <td>切替元<br />企業コード</td>
                                    <td>切替元<br />企業名</td>
                                    <td>切替元<br />会員様コード</td>
                                    <td>切替元<br />ユーザー名</td>
                                    <td>切替先<br />企業コード</td>
                                    <td>切替先<br />企業名</td>
                                    <td>切替先<br />会員様コード</td>
                                    <td>切替先<br />ユーザー名</td>
                                    <td>紐付け操作<br />ユーザーID</td>
                                    <td>紐付け操作<br />日時</td>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($users as $user): ?>
                                    <tr>
                                        <td><?= $motoComCd ?></td>
                                        <td><?= $motoComName ?></td>
                                        <td><?= $motoUserId ?></td>
                                        <td><?= $motoUserName ?></td>
                                        <td><?= $user['sakiComCd'] ?></td>
                                        <td><?= $user['sakiComName'] ?></td>
                                        <td><?= $user['sakiUserId'] ?></td>
                                        <td><?= $user['sakiUserName'] ?></td>
                                        <td><?= $user['contUserId'] ?></td>
                                        <td><?= $user['updated'] ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php else : ?>
                        <div class="row text-center">
                            <h2 class="kanryoMessage">検索データはありませんでした</h2>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>
<div class="modal fade" id="comSelect" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div id="responseContainer_toukousaki_sentaku">
                <!-- ページングに関するもの -->
                <input type="hidden" name="hidLayerDispNum" value="10"><input type="hidden" name="hidLayerDataCount" value="8"><input type="hidden" name="hidLayerMovePage" value="1"><input type="hidden" name="hidLayerMaxPage" value="1"> <input type="hidden" name="hidTemp" value="">
                <div class="modal-header">
                    <div class="float-left">
                        <span class="Layer_Title"></span>
                    </div>
                    <div class="float-right">
                        <button type="button" class="btn btn-default align-middle" data-dismiss="modal">
                            <span>閉じる</span>
                        </button>
                    </div>
                </div>

                <div class="modal-body">
                    <div class="row">
                        <div id="condition" style="height:155px;">
                            <?= $this->Form->create("", ["data-action" => $this->Url->build(['controller' => 'switching', 'action' => 'com_list']), 'class' => 'com-search-form']) ?>
                            <?= $this->Form->hidden('isSaki') ?>
                            <table id="condition_table" class="detail-table1 float-left" style="min-width:320px;max-width:500px;width:calc(100% - 84px); ">
                                <tbody>
                                    <tr>
                                        <td class="align-middle" style="background-color: rgb(167,167,167);width: 30%;">
                                            <label style="color:white;white-space: nowrap">表示件数</label>
                                        </td>
                                        <td>
                                            <?= $this->AspitFood->numberselect('apintDispNum', PageLimit::getValueList(), ['value' => '10']); ?>
                                            件
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="align-middle" style="background-color: rgb(167,167,167);">
                                            <label style="color:white;white-space: nowrap">企業区分</label>
                                        </td>
                                        <td class="align-middle form-inline">
                                            <?= $this->Form->radio(
                                                'comType',
                                                [3 => '企業', 2 => '仕入先', 6 => 'メーカー', 9 => 'すべて'],
                                                ['default' => 3]
                                            ) ?>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="align-middle" style="background-color: rgb(167,167,167);">
                                            <label id="shiireCode" style="color: white;white-space: nowrap;">企業コード</label>
                                        </td>
                                        <td class="align-middle">
                                            <?= $this->Form->control(
                                                'comCdFrom',
                                                [
                                                    'style' => 'width:120px;', 'label' => false, 'class' => "numeric-8", 'id' => "shiireCodeFrom", 'maxlength' => 8
                                                ]
                                            ) ?>
                                            <label style="margin-left:5px;margin-right:5px;">～</label>
                                            <?= $this->Form->control(
                                                'comCdTo',
                                                [
                                                    'style' => 'width:120px;', 'label' => false, 'class' => "numeric-8", 'id' => "shiireCodeTo", 'maxlength' => 8
                                                ]
                                            ) ?>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                            <table style="height:155px; width:84px;">
                                <tbody>
                                    <tr>
                                        <td class="align-bottom" style="padding-left:20px;">
                                            <button name="kensaku" type="button" class="btn btn-primary margin-5px kensaku-modal" style="margin-top:auto; margin-bottom:0px;" onclick="">検索</button> </td>
                                    </tr>
                                </tbody>
                            </table>
                            <?= $this->Form->end() ?>
                        </div>
                    </div>

                    <div class="row kekka" style="margin-bottom:0; margin-right:0; width:calc(100% - 15px); height:calc(100% - 19px - 15px - 315px - 15px); display: none;">
                    </div><!-- .row end  -->
                </div>
            </div>
        </div>
    </div>
</div>


	<?= $this->Html->image('Portal/icon/pageTop.png', ['id' => 'idScrollBlock', 'title' => "画面の上部にスクロール"]) ?>
	<?= $this->Html->image('Portal/icon/LoadingWait.gif', ['id' => 'imageLoadingWait']) ?>
	<div id="layerLoadingWaitBackground" class="layer-background"></div>

<?php $this->end(); ?>

<?php endif; ?>