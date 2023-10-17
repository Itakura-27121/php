<?php
//インポート
use App\Common\Enum\Food\EnableFilter;
use App\Common\Enum\UserType;
use App\View\AspitFoodView;

/**
 * 「商品情報基本マスタ」のサンプル画面のCTPファイル。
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
 * ・コントローラーで設定したView変数
 * @var array         $shohinInfoMaster
 * @var array         $shohinInfoMasterTabAllShohinInfo
 * @var array         $shohinInfoMasterTabMakerRegistrationShohinInfo
 * @var array         $shohinInfoMasterTabSupplierRegisteredShohinInfo
 * @var array         $shohinInfoMasterTabCompanyRegisteredShohinInfo
 * @version  Rev 23.5.23  V2A9-98 食の安心情報サービス　リニューアル（s-1162） 新規作成 by 弓山
 */
?>

<?php $this->start('commandListLeft'); /*▼▼▼ コマンドリスト（左側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（左側）-->

<?php $this->end(); /*▲▲▲ コマンドリスト（左側）の終了 ▲▲▲*/ ?>

<?php $this->start('commandListRight'); /*▼▼▼ コマンドリスト（右側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（右側）-->
<li id="commandUpdateRecord" class="text-button command-button command-important display-none">更新</li>

<?php if ($isPopup): ?>
    <li id="commandWindowClose" class="text-button command-button">閉じる</li>
<?php else: ?>
    <?php if ($urlOfBackToMenu): ?>
        <li id="commandBackToMenu" class="text-button command-button">メニュー<br>に戻る</li>
    <?php else: ?>
        <li id="commandBackToTop" class="text-button command-button">ＴＯＰ<br>に戻る</li>
    <?php endif; ?>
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

<div class="criteria-none-tab-area">
    <div id="actionResetCriteria" class="reset-criteria-button text-button">
        <?= $this->AspitFood->resetIcon(); ?>入力リセット
    </div>
</div>
<div class="criteria-none-tab">
    <table id="criteriaTable" class="criteria-table">
        <tr>
            <td class="criteria-cell-label">
                初期表示項目

            </td>
            <td>
                <div id="selectAllSelectButton" class="flexbox-flex-start">
                    <div id="select_all" class="text-button input-button base-color-button">全選択</div>
                    <div id="all_release" class="text-button input-button base-color-button">全解除</div>
                </div>


                <div id="checkbox_all">
                    <span class="initial-display-item-checkbox">
                        <label>
                            <?= $this->AspitFood->checkbox('businessUseShohinBasic', ['checked' => $shohinInfoMaster['初期表示_業務用商品_基本']]) ?>
                            業務用商品(基本)
                        </label>
                    </span>
                    <span class="initial-display-item-checkbox">
                        <label>
                            <?= $this->AspitFood->checkbox('businessUseShohinQuality', ['checked' => $shohinInfoMaster['初期表示_業務用商品_品質']]) ?>
                            業務用商品(品質)
                        </label>
                    </span>
                    <span class="initial-display-item-checkbox">
                        <label>
                            <?= $this->AspitFood->checkbox('householdShohinBasic', ['checked' => $shohinInfoMaster['初期表示_家庭用商品_基本']]) ?>
                            家庭用商品(基本)
                        </label>
                    </span>
                    <span class="initial-display-item-checkbox">
                        <label>
                            <?= $this->AspitFood->checkbox('householdShohinQuality', ['checked' => $shohinInfoMaster['初期表示_家庭用商品_品質']]) ?>
                            家庭用商品(品質)
                        </label>
                    </span>
                    <br>
                    <span class="initial-display-item-checkbox">
                        <label>
                            <?= $this->AspitFood->checkbox('liquorBasic', ['checked' => $shohinInfoMaster['初期表示_酒類_基本']]) ?>
                            酒類(基本)
                        </label>
                    </span>
                    <span class="initial-display-item-checkbox">
                        <label>
                            <?= $this->AspitFood->checkbox('requiredItem', [ 'checked' => $shohinInfoMaster['初期表示_必須項目']]) ?>
                            必須項目
                        </label>
                    </span>
                    <span class="initial-display-item-checkbox">
                        <label>
                            <?= $this->AspitFood->checkbox('noCategory', [ 'checked' => $shohinInfoMaster['初期表示_カテゴリーなし']]) ?>
                            カテゴリーなし
                        </label>
                    </span>
                    <span class="initial-display-item-checkbox">
                        <label>
                            <?= $this->AspitFood->checkbox('PTISItem', ['checked' => $shohinInfoMaster['初期表示_PITS項目']]) ?>
                            PITS項目
                        </label>
                    </span>
                </div>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                承認機能の利用有無
            </td>
            <td>
                <?= $this->AspitFood->radio('approvalFunctionUseFlag', [0 => '利用しない', 1 => '利用する'], ['val' => $shohinInfoMaster['承認機能利用フラグ']]); ?>
            </td>
        </tr>
        <?php if ($this->getAspitSession()->workUserType() !== UserType::MAKER):?>
            <tr>
                <td class="criteria-cell-label">
                    通知先メールアドレス
                </td>
                <td>
                    <?= $this->AspitFood->text('notificationMailAddress', 50, ['value' => $shohinInfoMaster['ﾒｰﾙｱﾄﾞﾚｽ']])?>
                </td>
            </tr>
        <?php endif;?>

    </table>
</div>

<div class="criteria-none-tab-area">

</div>

<div class="criteria-tab-area flexbox-space-between">
    <?php if ($this->getAspitSession()->workUserType()!==UserType::MAKER):?>
        <div id="criteriaTabAllShohinInfo" class="criteria-tab-item criteria-tab-item-on">全商品情報</div>
        <div id="criteriaTabMakerRegistrationShohinInfo" class="criteria-tab-item criteria-tab-item-off">メーカー登録商品情報</div>
        <?php if ($this->getAspitSession()->workUserType()!==UserType::SHIIRE):?>
            <div id="criteriaTabSupplierRegisteredShohinInfo" class="criteria-tab-item criteria-tab-item-off">仕入先登録商品情報</div>
        <?php endif?>
        <div id="criteriaTabCompanyRegisteredShohinInfo" class="criteria-tab-item criteria-tab-item-off">自社登録商品情報</div>
        <div class="criteria-tab-after"></div>
    <?php endif?>
</div>

<?php if ($this->getAspitSession()->workUserType()!==UserType::MAKER):?>
    <div class="criteria-tab-content" id="criteriaTabContentAllShohinInfo">
        <div class="criteria-group-header">
            商品情報に関するアラート通知情報設定
        </div>
        <table id="criteriaTable" class="criteria-table">

            <tr>
                <td class="criteria-cell-label">
                    通知方法
                </td>
                <td>
                    <label>
                        <?= $this->AspitFood->checkbox('emailNotificationAllShohinInfo', ['checked' => $shohinInfoMasterTabAllShohinInfo['通知方法_メール通知']]) ?>
                        メール通知
                    </label>
                    <label>
                        <?= $this->AspitFood->checkbox('popupNotificationAllShohinInfo', [ 'checked' => $shohinInfoMasterTabAllShohinInfo['通知方法_ポップアップ通知']]) ?>
                        ポップアップ通知
                    </label>
                    <label>
                        <?= $this->AspitFood->checkbox('addToRegistrationRequestAllShohinInfo', [ 'checked' => $shohinInfoMasterTabAllShohinInfo['通知方法_登録依頼に追加']]) ?>
                        仕入先への登録依頼に追加
                    </label>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    更新・確認が行われていないことを通知する期間
                </td>
                <td>
                    <?php $options = array_reduce(range(0, 12), function($carry, $value) {
                        if ($value > 0) {
                            $carry[$value] = sprintf('%02dヵ月', $value);
                        } else {
                            $carry[$value] = '通知しない';
                        }
                        return $carry;
                    }, []); ?>
                    <?= $this->AspitFood->select('unconfirmedShohinNotificationPeriodAllShohinInfo',$options,['val' => $shohinInfoMasterTabAllShohinInfo['未確認商品通知期間']]); ?>
                </td>
            </tr>
            <?php if ($this->getAspitSession()->workUserType() === UserType::HONBU):?>
                <tr>
                    <td class="criteria-cell-label">
                        メニューに関連付けされた商品情報の変更
                    </td>
                    <td>
                        <?= $this->AspitFood->radio('shohinChangeNotificationAllShohinInfo', ['0' => '通知しない', '1' => '通知する'], ['val' => $shohinInfoMasterTabAllShohinInfo['メニュー関連付け商品変更通知']]); ?>
                    </td>
                </tr>
            <?php endif;?>
            <tr>
                <td class="criteria-cell-label">
                    必須項目が登録されていない商品情報
                </td>
                <td>
                    <?= $this->AspitFood->radio('unregisteredShohinNotificationAllShohinInfo', ['0' => '通知しない', '1' => '通知する'], ['val' => $shohinInfoMasterTabAllShohinInfo['必須項目未登録商品通知']]); ?>
                </td>
            </tr>
        </table>
    </div>

    <div class="criteria-tab-content display-none" id="criteriaTabContentMakerRegistrationShohinInfo">
        <div class="criteria-group-header">
            商品情報に関するアラート通知情報設定
        </div>
        <table id="criteriaTable" class="criteria-table">
            <tr>
                <td class="criteria-cell-label">
                    個別設定
                </td>
                <td>
                    <?= $this->AspitFood->radio('individualSettingMakerRegistrationShohinInfo', [EnableFilter::ENABLE => '個別設定する', EnableFilter::DISABLE => '個別設定しない'], ['val' => $shohinInfoMasterTabMakerRegistrationShohinInfo['個別設定']]); ?>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    通知方法
                </td>
                <td>
                    <label>
                        <?= $this->AspitFood->checkbox('emailNotificationMakerRegistrationShohinInfo', ['class' => 'individual-setting', 'checked' => $shohinInfoMasterTabMakerRegistrationShohinInfo['通知方法_メール通知']]) ?>
                        メール通知
                    </label>
                    <label>
                        <?= $this->AspitFood->checkbox('popupNotificationMakerRegistrationShohinInfo', ['class' => 'individual-setting',  'checked' => $shohinInfoMasterTabMakerRegistrationShohinInfo['通知方法_ポップアップ通知']]) ?>
                        ポップアップ通知
                    </label>
                    <label>
                        <?= $this->AspitFood->checkbox('addToRegistrationRequestMakerRegistrationShohinInfo', ['class' => 'individual-setting',  'checked' => $shohinInfoMasterTabMakerRegistrationShohinInfo['通知方法_登録依頼に追加']]) ?>
                        仕入先への登録依頼に追加
                    </label>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    更新・確認が行われていないことを通知する期間
                </td>
                <td>

                    <?= $this->AspitFood->select('unconfirmedShohinNotificationPeriodMakerRegistrationShohinInfo',$options,['class' => 'individual-setting', 'val' => $shohinInfoMasterTabMakerRegistrationShohinInfo['未確認商品通知期間']]); ?>
                </td>
            </tr>
            <?php if ($this->getAspitSession()->workUserType() === UserType::HONBU):?>
                <tr>
                    <td class="criteria-cell-label">
                        メニューに関連付けされた商品情報の変更
                    </td>
                    <td>
                        <?= $this->AspitFood->radio('shohinChangeNotificationMakerRegistrationShohinInfo', ['0' => '通知しない', '1' => '通知する'], ['class' => 'individual-setting', 'val' => $shohinInfoMasterTabMakerRegistrationShohinInfo['メニュー関連付け商品変更通知']]); ?>
                    </td>
                </tr>
            <?php endif;?>
            <tr>
                <td class="criteria-cell-label">
                    必須項目が登録されていない商品情報
                </td>
                <td>
                    <?= $this->AspitFood->radio('unregisteredShohinNotificationMakerRegistrationShohinInfo', ['0' => '通知しない', '1' => '通知する'], ['class' => 'individual-setting', 'val' => $shohinInfoMasterTabMakerRegistrationShohinInfo['必須項目未登録商品通知']]); ?>
                </td>
            </tr>
        </table>
    </div>

    <?php if ($this->getAspitSession()->workUserType()!==UserType::SHIIRE):?>
        <div class="criteria-tab-content display-none" id="criteriaTabContentSupplierRegisteredShohinInfo">
            <div class="criteria-group-header">
                商品情報に関するアラート通知情報設定
            </div>
            <table id="criteriaTable" class="criteria-table">
                <tr>
                    <td class="criteria-cell-label">
                        個別設定
                    </td>
                    <td>
                        <?= $this->AspitFood->radio('individualSettingSupplierRegisteredShohinInfo', [EnableFilter::ENABLE => '個別設定する', EnableFilter::DISABLE => '個別設定しない'], ['val' => $shohinInfoMasterTabSupplierRegisteredShohinInfo['個別設定']]); ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">
                        通知方法
                    </td>
                    <td>
                        <label>
                            <?= $this->AspitFood->checkbox('emailNotificationSupplierRegisteredShohinInfo', ['class' => 'individual-setting','checked' => $shohinInfoMasterTabSupplierRegisteredShohinInfo['通知方法_メール通知']]) ?>
                            メール通知
                        </label>
                        <label>
                            <?= $this->AspitFood->checkbox('popupNotificationSupplierRegisteredShohinInfo', ['class' => 'individual-setting','checked' => $shohinInfoMasterTabSupplierRegisteredShohinInfo['通知方法_ポップアップ通知']]) ?>
                            ポップアップ通知
                        </label>
                        <label>
                            <?= $this->AspitFood->checkbox('addToRegistrationRequestSupplierRegisteredShohinInfo', ['class' => 'individual-setting','checked' => $shohinInfoMasterTabSupplierRegisteredShohinInfo['通知方法_登録依頼に追加']]) ?>
                            仕入先への登録依頼に追加
                        </label>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">
                        更新・確認が行われていないことを通知する期間
                    </td>
                    <td>
                        <?= $this->AspitFood->select('unconfirmedShohinNotificationPeriodSupplierRegisteredShohinInfo',$options,['class' => 'individual-setting','val' => $shohinInfoMasterTabSupplierRegisteredShohinInfo['未確認商品通知期間']]); ?>
                    </td>
                </tr>
                <?php if ($this->getAspitSession()->workUserType() === UserType::HONBU):?>
                    <tr>
                        <td class="criteria-cell-label">
                            メニューに関連付けされた商品情報の変更
                        </td>
                        <td>
                            <?= $this->AspitFood->radio('shohinChangeNotificationSupplierRegisteredShohinInfo', ['0' => '通知しない', '1' => '通知する'], ['class' => 'individual-setting','val' => $shohinInfoMasterTabSupplierRegisteredShohinInfo['メニュー関連付け商品変更通知']]); ?>
                        </td>
                    </tr>
                <?php endif;?>
                <tr>
                    <td class="criteria-cell-label">
                        必須項目が登録されていない商品情報
                    </td>
                    <td>
                        <?= $this->AspitFood->radio('unregisteredShohinNotificationSupplierRegisteredShohinInfo', ['0' => '通知しない', '1' => '通知する'], ['class' => 'individual-setting','val' => $shohinInfoMasterTabSupplierRegisteredShohinInfo['必須項目未登録商品通知']]); ?>
                    </td>
                </tr>
            </table>
        </div>

    <?php endif?>

    <div class="criteria-tab-content display-none" id="criteriaTabContentCompanyRegisteredShohinInfo">
        <div class="criteria-group-header">
            商品情報に関するアラート通知情報設定
        </div>
        <table id="criteriaTable" class="criteria-table">
            <tr>
                <td class="criteria-cell-label">
                    個別設定
                </td>
                <td>
                    <?= $this->AspitFood->radio('individualSettingCompanyRegisteredShohinInfo', [EnableFilter::ENABLE => '個別設定する', EnableFilter::DISABLE => '個別設定しない'], ['val' => $shohinInfoMasterTabCompanyRegisteredShohinInfo['個別設定']]); ?>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    通知方法
                </td>
                <td>
                    <label>
                        <?= $this->AspitFood->checkbox('emailNotificationCompanyRegisteredShohinInfo', ['class' => 'individual-setting','checked' => $shohinInfoMasterTabCompanyRegisteredShohinInfo['通知方法_メール通知']]) ?>
                        メール通知
                    </label>
                    <label>
                        <?= $this->AspitFood->checkbox('popupNotificationCompanyRegisteredShohinInfo', ['class' => 'individual-setting','checked' => $shohinInfoMasterTabCompanyRegisteredShohinInfo['通知方法_ポップアップ通知']]) ?>
                        ポップアップ通知
                    </label>
                    <label>
                        <?= $this->AspitFood->checkbox('addToRegistrationRequestCompanyRegisteredShohinInfo', ['class' => 'individual-setting','checked' => $shohinInfoMasterTabCompanyRegisteredShohinInfo['通知方法_登録依頼に追加']]) ?>
                        仕入先への登録依頼に追加
                    </label>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    更新・確認が行われていないことを通知する期間
                </td>
                <td>
                    <?= $this->AspitFood->select('unconfirmedShohinNotificationPeriodCompanyRegisteredShohinInfo',$options,['class' => 'individual-setting','val' => $shohinInfoMasterTabCompanyRegisteredShohinInfo['未確認商品通知期間']]); ?>
                </td>
            </tr>
            <?php if ($this->getAspitSession()->workUserType() === UserType::HONBU):?>
                <tr>
                    <td class="criteria-cell-label">
                        メニューに関連付けされた商品情報の変更
                    </td>
                    <td>
                        <?= $this->AspitFood->radio('shohinChangeNotificationCompanyRegisteredShohinInfo', ['0' => '通知しない', '1' => '通知する'], ['class' => 'individual-setting','val' => $shohinInfoMasterTabCompanyRegisteredShohinInfo['メニュー関連付け商品変更通知']]); ?>
                    </td>
                </tr>
            <?php endif;?>
            <tr>
                <td class="criteria-cell-label">
                    必須項目が登録されていない商品情報
                </td>
                <td>
                    <?= $this->AspitFood->radio('unregisteredShohinNotificationCompanyRegisteredShohinInfo', ['0' => '通知しない', '1' => '通知する'], ['class' => 'individual-setting','val' => $shohinInfoMasterTabCompanyRegisteredShohinInfo['必須項目未登録商品通知']]); ?>
                </td>
            </tr>
        </table>
    </div>
<?php endif?>

<?= $this->AspitFood->hidden('lastTimeCheckDateTime', ['value' => $shohinInfoMaster['前回ﾁｪｯｸ日時']])?>
<?= $this->AspitFood->hidden('hidWorkUserType', ['value' => $this->getAspitSession()->workUserType()])?>
<?= $this->AspitFood->formEnd(); ?>
<?php $this->end(); /*▲▲▲ メインコンテンツの終了 ▲▲▲*/ ?>








