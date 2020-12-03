<?php

use App\Common\Enum\PageLimit;
use App\Common\Enum\UserType;

$pageCount = (int)((count($comList) - 1) / $this->request->getData('apintDispNum', 10)) + 1;
$pageOption = array_combine(range(1,$pageCount), range(1,$pageCount));
$apintDispNum = $this->request->getData('apintDispNum', 10);
$nowPage = $this->request->getData('hidMovePage', 1);
$dispComList = array_slice($comList, ($nowPage - 1) * $apintDispNum ,$apintDispNum);

$beforeComType = null;

$comTypeList = [
    UserType::ASPIT => 'ASPIT',
    UserType::HONBU => '企業',
    UserType::SHIIRE => '仕入先',
    UserType::MAKER => 'メーカー'
]
?>

<?php if (!empty($dispComList)) : ?>
    <?= $this->Form->create(null, ['data-action' => $this->Url->build(['controller' => 'switching', 'action' => 'com_list'])]); ?>
        <?= $this->Form->hidden('comType') ?>
        <?= $this->Form->hidden('comCdFrom') ?>
        <?= $this->Form->hidden('comCdTo') ?>
        <div id="bType" class="h-100 w-100" style="display:flex; justify-content: space-between; flex-wrap: wrap;">
            <div id="bTypeList" style="width:calc(100% - 140px);min-width:450px;">
                <div id="paginationAreaHeader" class="flexbox-space-between w-100" style="height:33px;min-width:450px;">
                    <div class="flexbox-flex-start">
                        <?php
                            if($nowPage > 1):
                        ?>
                            <div class="pagination-button text-button" data-page="1">|<span class="pagination-symbol-prev"></span></div>
                        <?php endif; ?>
                        <?php
                            if($nowPage > 1):
                        ?>
                            <div class="pagination-button text-button strat-button" data-page="<?= $nowPage-1 ?>"><span class="pagination-symbol-prev"></span></div>
                        <?php endif; ?>
                        <div class="pagination-page">
                            <!-- ページ切り替え表示部分 -->
                            <?= $this->Form->select(
                                'hidMovePage'
                                , $pageOption
                                , ['class' => "numeric-4 meisai_page", 'id' => ""]
                                ); ?> /<label for="meisai_page_footer"><?=(int)((count($comList) - 1) / $apintDispNum) + 1 ?>ページ</label>
                            <label id="meisai_totalCount_footer">（<?= count($comList) ?>件）</label>
                        </div>
                        
                        <?php
                            if($nowPage < $pageCount):
                        ?>
                        <div class="pagination-button text-button" data-page="<?= $nowPage+1 ?>"><span class="pagination-symbol-next"></span></div>
                        <?php endif; ?>
                        <?php
                            if($nowPage < $pageCount):
                        ?>
                        <div class="pagination-button text-button" data-page="<?= $pageCount ?>"><span class="pagination-symbol-next"></span>|</div>
                        <?php endif; ?>
                    </div>
                    <div class="flexbox-flex-end">
                        <div class="pagination-limit">
                            <!-- 切り替え機能付きの表示件数表示部分 -->
                            表示件数
                            <?= $this->Form->select('apintDispNum', PageLimit::getList(),[
                                'class' => 'numeric-4 meisai_limit', 'id' => 'meisai_limit'
                            ]) ?> 件
                        </div>
                    </div>
                </div>
                <div id="listHeader" class="w-100" style="height:35px;">
                    <table class="detail-table1" style="height:35px; width:100%;">
                        <colgroup>
                            <col style="width:15%; min-width:30px; max-width:300px;">
                            <col style="width:85%; min-width:300px; max-width:400px;">
                        </colgroup>
                        <tbody>
                            <tr>
                                <td class="align-middle" style="border: 1px solid #cccccc; text-align: center; background-color: rgb(167,167,167);">
                                </td>
                                <td class="align-middle" style="border: 1px solid #cccccc; text-align: center; background-color: rgb(167,167,167);">
                                    <label style="color:white;">企業 / 仕入先 / メーカー</label>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div id="listBody" class="w-100" style="height:calc(33px * 11); overflow-y:scroll;">

                    <table class="detail-table1 w-100" style="">
                        <colgroup>
                            <col style="width:15%; min-width:30px; max-width:300px;">
                            <col style="width:85%; min-width:300px; max-width:400px;">
                        </colgroup>
                        <tbody>
                            <?php foreach ($dispComList as $com) : ?>
                                <?php if($beforeComType != $com['企業区分']): ?>
                                <tr>
                                    <td id="GYO_0" colspan="2" style="background-color: rgb(218,238,243);">
                                        <label for="GYO_0"><?= $comTypeList[$com['企業区分']] ?></label>
                                    </td>
                                </tr>
                                <?php $beforeComType = $com['企業区分']; ?>
                                <?php endif; ?>
                                <tr>
                                    <td id="" class="text-right com-cd">
                                        <a 
                                            class="btn-com-select cursor-pointer" 
                                            data-com-cd="<?= h($com['企業CD']) ?>" 
                                            data-com-type="<?= h($com['企業区分']) ?>"
                                            data-com-name="<?= h($com['企業名称']) ?>">
                                                <?= h($com['企業CD']) ?>
                                        </a>
                                    </td>
                                    <td class="com-name">
                                        <a 
                                            class="btn-com-select cursor-pointer"  
                                            data-com-cd="<?= h($com['企業CD']) ?>" 
                                            data-com-type="<?= h($com['企業区分']) ?>"
                                            data-com-name="<?= h($com['企業名称']) ?>">
                                                <?= h($com['企業名称']) ?>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <div id="paginationAreaFooter" class="flexbox-space-between w-100" style="height:33px;min-width:450px;">
                    <div class="flexbox-flex-start">
                        <?php
                            if($nowPage > 1):
                        ?>
                            <div class="pagination-button text-button" data-page="1">|<span class="pagination-symbol-prev"></span></div>
                        <?php endif; ?>
                        <?php
                            if($nowPage > 1):
                        ?>
                            <div class="pagination-button text-button strat-button" data-page="<?= $nowPage-1 ?>"><span class="pagination-symbol-prev"></span></div>
                        <?php endif; ?>
                        <div class="pagination-page">
                            <!-- ページ切り替え表示部分 -->
                            <?= $this->Form->select(
                                'hidMovePage'
                                , $pageOption
                                , ['class' => "numeric-4 meisai_page", 'id' => ""]
                                ); ?> /<label for="meisai_page_footer"><?=(int)((count($comList) - 1) / $apintDispNum) + 1 ?>ページ</label>
                            <label id="meisai_totalCount_footer">（<?= count($comList) ?>件）</label>
                        </div>
                        
                        <?php
                            if($nowPage < $pageCount):
                        ?>
                        <div class="pagination-button text-button" data-page="<?= $nowPage+1 ?>"><span class="pagination-symbol-next"></span></div>
                        <?php endif; ?>
                        <?php
                            if($nowPage < $pageCount):
                        ?>
                        <div class="pagination-button text-button" data-page="<?= $pageCount ?>"><span class="pagination-symbol-next"></span>|</div>
                        <?php endif; ?>
                    </div>
                    <div class="flexbox-flex-end">
                        <div class="pagination-limit">
                            <!-- 切り替え機能付きの表示件数表示部分 -->
                            表示件数
                            <?= $this->Form->select('apintDispNum', PageLimit::getList(),[
                                'class' => 'numeric-4 meisai_limit', 'id' => 'meisai_limit2'
                            ]) ?> 件
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <?= $this->Form->hidden('hidMovePage', ['default' => $nowPage]) ?>
        <?= $this->Form->hidden('apintDispNum', ['default' => $apintDispNum]) ?>
        <?= $this->Form->hidden('isSaki') ?>
    <?= $this->Form->end() ?>
    
<?php else : ?>
    <div class="row text-center">
        <h2 class="kanryoMessage">検索データはありませんでした</h2>
    </div>
<?php endif; ?>