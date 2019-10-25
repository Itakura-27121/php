<?php
//インポート
use App\Common\Enum\Food\ExistsFilter;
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
 * @var array         $formData
 * ・コントローラーで設定したView変数
 * @var mixed[]       $searchFormData
 * @version Rev 18.10.18 No.18_041  食材マスタ関連機能改修 新規作成 by 松尾み
 */
?>

<?php $this->start('commandListRight'); /*▼▼▼ コマンドリスト（右側）の開始 ▼▼▼*/ ?>
<?php if ($formData['relation'] === "0"): ?>
    <li id="commandDelete" class="text-button command-button command-important display-none">削除</li>
<?php endif; ?>
<li id="commandUpdate" class="text-button command-button command-important display-none">更新</li>
<?php //if ($hidPopup): ?>
<li id="commandWindowClose" class="text-button command-button">閉じる</li>
<?php //endif; ?>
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

<?php $this->start('criteriaContents'); /*▼▼▼ 抽出条件コンテンツの開始 ▼▼▼*/ ?>
<!--抽出条件コンテンツ-->
<?= $this->AspitFood->formCreate(NULL, ['id' => 'searchForm', 'type' => 'post']); ?>

<div class="criteria-none-tab">
    <table id="criteriaTable" class="criteria-table">
        <tr>
            <td class="criteria-cell-label flexbox-space-between item-name">
                <label>食材承認担当コード</label>
                <?php if ($formData['hiddenShonintantoCode'] === ""): ?>
                    <span class="required-icon"><?= $this->AspitFood->requiredIcon(['white' => true]); ?></span>
                <?php endif; ?>
            </td>
            <td>
                <?php if ($formData['hiddenShonintantoCode']): ?>
                    <label><?= h($formData['hiddenShonintantoCode']) ?></label>
                    <?= $this->AspitFood->hidden('shonintantoCode', ['val' => h($formData['hiddenShonintantoCode'])]); ?>
                <?php else: ?>
                    <?= $this->AspitFood->text('shonintantoCode', 4, ['class' => 'numeric-8', 'val' => '']); ?>
                    <span>&nbsp;&nbsp;(半角数字4文字以内)</span>
                <?php endif; ?>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label flexbox-space-between item-name">
                <label>食材承認担当名</label>
                <span class="required-icon"><?= $this->AspitFood->requiredIcon(['white' => true]); ?></span>
            </td>
            <td class="cell-criteria-field">
                <?php if ($formData['hiddenShonintantoCode']): ?>
                    <?= $this->AspitFood->text('shonintantoName', 40, ['val' => $formData['hiddenShonintantoName']]); ?>
                <?php else: ?>
                    <?= $this->AspitFood->text('shonintantoName', 40); ?>
                <?php endif; ?>
                <span>&nbsp;&nbsp;(全角20文字または半角40文字以内)</span>
            </td>
        </tr>
    </table>
</div>

<div id="search_user" class="criteria-none-tab">
    <div id="search_user_header" class="criteria-group-header flexbox-space-between">
        <label>関連付けユーザ情報検索</label>
        <span id="toggleIcons" class="image-button"><?= $this->AspitFood->toggleIcons('user_search'); ?></span>
    </div>
    <div class="search-group-content">
        <table id="criteriaTable" class="criteria-table search-user-table">
            <tr>
                <td class="criteria-cell-label">
                    <label>ユーザID</label>
                </td>
                <td class="cell-criteria-field">
                    ＊
                    <?= $this->AspitFood->text('userId', 8); ?>
                    ＊
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    <label>本部名/ユーザ名</label>
                </td>
                <td class="cell-criteria-field">
                    ＊
                    <?= $this->AspitFood->text('userName_honbuName', 50); ?>
                    ＊
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    <label>関連付け状況</label>
                </td>
                <td>
                    <div class="flexbox-flex-start">
                        <?= $this->AspitFood->radio('relation_information', ExistsFilter::getList109(), ['val' => ExistsFilter::ALL]); ?>
                    </div>
                </td>
            </tr>
        </table>
        <div id="requestAdditionFlexContainer" class="flexbox-space-between">
            <div id="actionClear" class="clear-layer-criteria-button text-button">
                クリア
            </div>
            <div id="actionSearch" class="request-layer-action-button text-button">
                検索
            </div>
        </div>
    </div>
</div>
<div id="resultContainer">
</div>
<?= $this->AspitFood->hidden('settingShonintantoCode', ['val' => $formData['hiddenShonintantoCode']]); ?>
<?= $this->AspitFood->hidden('settingRouteRelation', ['val' => $formData['relation']]); ?>
<?= $this->AspitFood->hidden('relationUserSetting', ['val' => '']); ?>
<?= $this->AspitFood->formEnd(); ?>
<?php $this->end(); /*▲▲▲ 抽出条件コンテンツの終了 ▲▲▲*/ ?>

<?php /*▼▼▼ 以降はメインコンテンツ部分 ▼▼▼*/ ?>
<div id="messageContainer" class="display-none">
    <div class="flexbox-center">
        <span id="messageText" class="notice-message"></span>
    </div>
</div>

