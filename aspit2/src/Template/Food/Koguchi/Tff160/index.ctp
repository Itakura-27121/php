<?php
//インポート
use App\Common\Enum\UserType;
use App\View\AspitFoodView;

/**
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・BaseAspitFoodControllerで設定したView変数
 * @var string        $urlOfBackToMenu
 * @var string        $mainTitle
 * @var string        $subTitle
 * @var string        $module
 * @var string        $fcmode
 * @var string        $tenpoKubun
 * @var string        $baseDate
 * @var bool          $isAspit
 * @var bool          $isTenpo
 * ・コントローラーで設定したView変数
 * @var array         $searchFormData
 * @var string        $userType
 * @var string        $nengetsuLabel
 * @var string        $chikuName
 * @var array         $tenpoCodeList
 * @var array         $tenpoSelect
 * @var string        $lastTenpoCode
 * @var string        $firstTenpoCode
 * @var string        $profitGoal
 * @var string        $beforeNengetsuLabel
 * @var string        $beforeNengetsu
 *
 * @version Rev 19.1.10  No.18_057  Be BLOOM様開発案件 新規作成 by 松尾み
 * @version Rev 19.1.10  No.18_057  Be BLOOM様開発案件 レイアウト改修 by 吉村
 * @version Rev 19.1.10  No.18_057  Be BLOOM様開発案件 複写、レイヤ周りの処理実装 by 川村
 * @version Rev 20.1.6   No.19_016  BeBloom カンファレ２次 by 松尾
 */
?>

<?php $this->start('commandListRight'); /*▼▼▼ コマンドリスト（右側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（右側）-->
<li id="commandOpenWindowTff220" class="text-button command-button display-none">売上予算<br>シミュレータ</li>
<?php if ($userType == UserType::HONBU || $userType == UserType::SVR): ?>
    <li id="commandDecide" class="text-button command-button command-important display-none">確定</li>
    <li id="commandShonin" class="text-button command-button display-none">承認</li>
    <li id="commandShoninCancel" class="text-button command-button display-none">承認解除</li>
<?php elseif ($userType == UserType::TENPO): ?>
    <li id="commandRequest" class="text-button command-button display-none">申請</li>
<?php endif; ?>
<li id="commandWindowClose" class="text-button command-button">閉じる</li>
<?php $this->end(); /*▲▲▲ コマンドリスト（右側）の終了 ▲▲▲*/ ?>

<?php $this->start('titleContents'); /*▼▼▼ タイトルコンテンツの開始 ▼▼▼*/ ?>
<!--タイトルコンテンツ-->
<div class="flexbox-space-between">
    <div>
        <div class="title-main"><?= h($mainTitle); ?></div>
        <div class="title-sub"><?= lfToBr(h($subTitle)); ?></div>
    </div>
</div>
<?php $this->end(); /*▲▲▲ タイトルコンテンツの終了 ▲▲▲*/ ?>

<?php $this->start('criteriaContents'); /*▼▼▼ メインコンテンツの開始 ▼▼▼*/ ?>
<!--メインコンテンツ-->
<?= $this->AspitFood->formCreate(NULL, ['id' => 'searchForm', 'type' => 'post']); ?>

<div id="goalArea" class="criteria-none-tab flexbox-space-between">
    <div>
        <div class="goal-element">
            <label>月度：&nbsp;&nbsp;<?= h($nengetsuLabel) ?></label>
        </div>
        <div class="goal-element">
            <label>地区：&nbsp;&nbsp;<?= h($searchFormData['hidChikuCode']) ?>&nbsp;<?= h($chikuName) ?></label>
        </div>
    </div>
    <div id="goalSettingArea" class="display-none">
        <div class="goal-element flexbox-space-between">
            <label>月間利益目標額</label>
            <div class="inputBudget">
                <?= $this->AspitFood->text('profitGoal', 12, ['class' => 'numeric-12 text-box', 'val' => h(number_format($profitGoal))]); ?>
                <?= $this->AspitFood->hidden('hiddenProfitGoal', ['class' => 'hidden-text-box', 'val' => $profitGoal]); ?>
            </div>
        </div>
        <div class="goal-element flexbox-space-between">
            <label>目標達成まで</label>
            <div id="toProfitGoal" class="toProfitGoal"><label></label></div>
        </div>
    </div>
</div>
<div id="paginationArea_chiku_tenpo" class="criteria-none-tab">
    <div id="selectChiku" class="flexbox-flex-start display-none">
        <div id="beforePage"
             class="flexbox-center ">
            <div id="pageFirst" class="pagination-button text-button">|<span class="pagination-symbol-prev"></span>
            </div>
            <div id="pagePrev" class="pagination-button text-button"><span class="pagination-symbol-prev"></span>
            </div>
        </div>
        <?= $this->AspitFood->select('chikuTenpoList', $tenpoSelect, ['val' => $searchFormData['hidTenpoCode']]); ?>
        <div id="afterPage"
             class="flexbox-center ">
            <div id="pageNext" class="pagination-button text-button"><span class="pagination-symbol-next"></span>
            </div>
            <div id="pageLast" class="pagination-button text-button"><span class="pagination-symbol-next"></span>|
            </div>
        </div>
    </div>
    <div id="buttonArea" class="flexbox-space-between">
        <div>
            <span id="idBeforeNengetsuLabel"><?= h($beforeNengetsuLabel); ?></span>
            <?= $this->AspitFood->hidden('beforeNengetsu', ['val' => $beforeNengetsu]) ?>
        </div>
        <div id="actionCopyResults" class="text-button copy_button">
            実績を複写
        </div>
        <div id="actionCopyLastYearResults" class="text-button copy_button">
            前年度実績を複写
        </div>
    </div>
</div>
<?= $this->AspitFood->hidden('nengetsu', ['val' => $searchFormData['hidNengetsu']]); ?>
<?= $this->AspitFood->hidden('kigyoCode', ['val' => $searchFormData['hidKigyoCode']]); ?>
<?= $this->AspitFood->hidden('chikuCode', ['val' => $searchFormData['hidChikuCode']]); ?>
<?= $this->AspitFood->hidden('chikuName', ['val' => $chikuName]); ?>
<?= $this->AspitFood->hidden('createDate', ['val' => $searchFormData['hidCreateDateTime']]); ?>
<?= $this->AspitFood->hidden('tenpoCodeList', ['val' => implode(' ', $tenpoCodeList)]); ?>
<?= $this->AspitFood->hidden('idUserType', ['val' => $userType]); ?>
<?= $this->AspitFood->formEnd(); ?>

<div id="messageContainer" class="display-none">
    <div class="flexbox-center">
        <span id="messageText" class="notice-message"></span>
    </div>
</div>
<div id="meisaiContainer">
</div>

<?= $this->AspitFood->formCreate(NULL, ['id' => 'openWindowTff220Form', 'type' => 'post', 'target' => 'windowTff220', 'url' => $this->Url->build(['controller' => 'Tff220', '_base' => false])]); ?>
<input type="hidden" name="popup" value="1">
<input type="hidden" name="requestFromTff160" value="1">
<input type="hidden" id="tenpoPkey_fromTff160" name="tenpoPkey_fromTff160"
       value="<?= h(str_pad($searchFormData['hidKigyoCode'], 8, '0', STR_PAD_LEFT) . str_pad($searchFormData['hidTenpoCode'], 4, '0', STR_PAD_LEFT)); ?>">
<input type="hidden" name="calculateYM_fromTff160" value="<?= h($searchFormData['hidNengetsu']); ?>">
<input type="hidden" name="fcmode" value="<?= h($fcmode) ?>">
<?= $this->AspitFood->formEnd(); ?>
<?php $this->end(); /*▲▲▲ メインコンテンツの終了 ▲▲▲*/ ?>



