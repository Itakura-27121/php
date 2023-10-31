<?php
//インポート
use App\Common\Enum\UserType;
use App\View\AspitFoodView;

/**
 * 「商品情報承認ルート登録」の商品情報承認ルート登録のCTPファイル。
 *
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
 * @var bool          $isPopup
 * @var bool          $isAspit
 * @var bool          $isTenpo
 * @var array         $formData
 * ・コントローラーで設定したView変数
 * @var array         $shoninRouteData
 * @var array         $shoninStepData
 * @var array         $settingList
 * @version  Rev 23.6.28  V2A9-98食の安心情報サービス　リニューアル 新規作成 by 徳永
 */
?>

<?php $this->start('commandListLeft'); /*▼▼▼ コマンドリスト（左側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（左側）-->
<?php $this->end(); /*▲▲▲ コマンドリスト（左側）の終了 ▲▲▲*/ ?>

<?php $this->start('commandListRight'); /*▼▼▼ コマンドリスト（右側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（右側）-->
<?php if ($formData['initialShoninRouteCode']): ?>
    <li id="commandDelete" class="text-button command-button">削除</li>
    <li id="commandUpdate" class="text-button command-button command-important">更新</li>
<?php else: ?>
    <li id="commandUpdate" class="text-button command-button command-important">登録</li>
<?php endif; ?>


<?php if ($isPopup): ?>
    <li id="commandWindowClose" class="text-button command-button">閉じる</li>
<?php endif; ?>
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
<div id="messageThinContainer" class="display-none">
    <div class="flexbox-center">
        <span id="messageText" class="notice-message"></span>
    </div>
</div>

<?= $this->AspitFood->formCreate(NULL, ['id' => 'dataForm', 'type' => 'post']); ?>

<div class="criteria-none-tab">
    <table id="criteriaTable" class="criteria-table">
        <tr>
            <td class="criteria-cell-label" colspan="2">
                <label>承認担当者設定</label>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                <label>承認ルートコード</label>
                <?php if (!$formData['initialShoninRouteCode']): ?>
                    <?= $this->AspitFood->requiredIcon(['white' => true, 'class' => 'required-icon']); ?>
                <?php endif; ?>
            </td>
            <td>
                <?php if (!$formData['initialShoninRouteCode']): ?>
                    <?= $this->AspitFood->text('shoninRouteCode', 4); ?>（整数4桁以内）
                <?php else: ?>
                    <label class="routeInfo"><?= h($formData['initialShoninRouteCode']) ?></label>
                    <?= $this->AspitFood->hidden('shoninRouteCode', ['val' => h($formData['initialShoninRouteCode'])]); ?>
                <?php endif; ?>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                <label>承認ルート名</label>
                <?= $this->AspitFood->requiredIcon(['white' => true, 'class' => 'required-icon']); ?>
            </td>
            <td>
                <?php if (!$formData['initialShoninRouteCode']): ?>
                    <?= $this->AspitFood->text('shoninRouteName', 40); ?>
                <?php else: ?>
                    <?= $this->AspitFood->text('shoninRouteName', 40, ['val' => h($shoninRouteData['承認ルート名称'])]); ?>
                <?php endif; ?>
                <span>&nbsp;&nbsp;(全角20文字または半角40文字以内)</span>
            </td>
        </tr>
        <?php foreach ($shoninStepData as $key => $row): ?>
            <tr class="shoninStepArea">
                <td class="criteria-cell-label step-head">
                    <label><?= h($row['承認段階']) ?>段階目</label>
                    <?php if (h($row['承認段階']) == "1"): ?>
                        <?= $this->AspitFood->requiredIcon(['white' => true, 'class' => 'required-icon']); ?>
                    <?php endif; ?>
                </td>
                <td class="step-body">
                    <span id="shonintantoUserInfo_<?= h($row['承認段階']) ?>" class="userInfo"><?= h($row['承認担当ユーザ情報']) ?></span>
                    <?= $this->AspitFood->hidden('shoninStep_' . h($row['承認段階'])
                        , ['val' => h($row['承認段階']), 'name' => 'shoninStep_' . h($row['承認段階']), 'class' => 'shoninStep']); ?>
                    <?= $this->AspitFood->hidden('shonintantoUserId_' . h($row['承認段階'])
                        , ['val' => h($row['承認担当ユーザID']), 'name' => 'shonintantoUserId[]', 'class' => 'shonintantoUserId']); ?>
                    <?= $this->AspitFood->hidden('shonintantoUserText_' . h($row['承認段階'])
                        , ['val' => h($row['承認担当ユーザ情報']), 'class' => 'userText', 'name' => 'userText_' . h($row['承認段階'])]); ?>
                    <div id="actionStepModify_<?= h($row['承認段階']) ?>"
                         class="shonin-modify-button text-button <?php if (h($row['承認ユーザ変更']) == "0"): ?>display-none<?php endif; ?>">
                        変更
                        <?php $this->addSearchLayerList('user'); ?>
                    </div>
                    <div id="actionStepDelete_<?= h($row['承認段階']) ?>"
                         class="shonin-delete-button text-button <?php if (h($row['承認ユーザ削除']) == "0"): ?>display-none<?php endif; ?>">
                        削除
                    </div>
                    <div id="actionStepAdd_<?= h($row['承認段階']) ?>"
                         class="shonin-add-button text-button <?php if (h($row['承認ユーザ追加']) == "0"): ?>display-none<?php endif; ?>">
                        追加
                        <?php $this->addSearchLayerList('user'); ?>
                    </div>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php /* 企業ログイン以外 */ ?>
        <?php if ($this->getAspitSession()->workUserType() !== UserType::HONBU): ?>
            <tr>
                <td class="criteria-cell-label" colspan="2">
                    <label>承認依頼先設定</label>
                </td>
            </tr>
            <tr class="shoninOrderArea">
                <td class="criteria-cell-label">
                    <label>承認依頼先ユーザ情報</label>
                </td>
                <td>
                    <span id="displayShoninOrderUser"><?= h($shoninRouteData['承認依頼先ユーザ情報']) ?></span>
                    <?= $this->AspitFood->hidden('shoninOrderUserId', ['val' => h($shoninRouteData['承認依頼先ユーザID'])]); ?>
                    <?= $this->AspitFood->hidden('shoninOrderKigyoCd', ['val' => h($shoninRouteData['承認依頼先ユーザ企業CD'])]); ?>
                    <div id="actionOrderModify"
                         class="shonin-modify-button text-button <?php if (h($shoninRouteData['承認依頼先ユーザ変更']) === "0"): ?>display-none<?php endif; ?>">
                        変更
                        <div id="loadSearchlayerModify"><span></span></div>
                    </div>
                    <div id="actionOrderDelete"
                         class="shonin-delete-button text-button <?php if (h($shoninRouteData['承認依頼先ユーザ削除']) === "0"): ?>display-none<?php endif; ?>">
                        削除
                    </div>
                    <div id="actionOrderAdd"
                         class="shonin-add-button text-button <?php if (h($shoninRouteData['承認依頼先ユーザ追加']) === "0"): ?> display-none<?php endif; ?>">
                        追加
                        <div id="loadSearchlayerAdd"><span></span></div>
                    </div>

                </td>
            </tr>
        <?php endif; ?>
    </table>
</div>
<?= $this->AspitFood->hidden('initialShoninRouteCode', ['val' => $formData['initialShoninRouteCode']]); ?>
<?= $this->AspitFood->formEnd(); ?>
<?php $this->end(); /*▲▲▲ メインコンテンツの終了 ▲▲▲*/ ?>

<?php /*▼▼▼ 以降は枠外に出力されるＨＴＭＬ・<form>の出力など ▼▼▼*/ ?>



