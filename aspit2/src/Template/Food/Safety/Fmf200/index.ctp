<?php
//インポート
use App\Common\Enum\Food\EnableFilter;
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
 * @var array         $settingList
 * @var array         $settingListTab1
 * @var array         $settingListTab2
 * @var array         $settingListTab3
 * @var array         $settingListTab4
 * @version  Rev 23.5.23  V2A9-98 食の安心情報サービス　リニューアル（s-1162） 新規作成 by 弓山
 */
//TODO: 各プログラムでは画面設計に合わせて実装してください。
?>

<?php $this->start('commandListLeft'); /*▼▼▼ コマンドリスト（左側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（左側）-->

<?php $this->end(); /*▲▲▲ コマンドリスト（左側）の終了 ▲▲▲*/ ?>

<?php $this->start('commandListRight'); /*▼▼▼ コマンドリスト（右側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（右側）-->
<li id="commandUpdateRecord" class="text-button command-button">更新</li>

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
                    <div id="select_all" class="command-button text-button">全選択</div>
                    <div id="all_release" class="command-button text-button">全解除</div>
                </div>


                <div id="checkbox_all">
                    <label>
                        <?= $this->AspitFood->checkbox('business_use_product_basic', ['checked' => $settingList['初期表示_業務用商品_基本']]) ?>
                        業務用商品(基本)
                    </label>
                    <label>
                        <?= $this->AspitFood->checkbox('business_use_product_quality', ['checked' => $settingList['初期表示_業務用商品_品質']]) ?>
                        業務用商品(品質)
                    </label>
                    <label>
                        <?= $this->AspitFood->checkbox('household_product_basic', ['checked' => $settingList['初期表示_家庭用商品_基本']]) ?>
                        家庭用商品(基本)
                    </label>
                    <label>
                        <?= $this->AspitFood->checkbox('household_product_quality', ['checked' => $settingList['初期表示_家庭用商品_品質']]) ?>
                        家庭用商品(品質)
                    </label>
                    <br>
                    <label>
                        <?= $this->AspitFood->checkbox('liquor_basic', ['checked' => $settingList['初期表示_酒類_基本']]) ?>
                        酒類(基本)
                    </label>
                    <label>
                        <?= $this->AspitFood->checkbox('required_item', [ 'checked' => $settingList['初期表示_必須項目']]) ?>
                        必須項目
                    </label>
                    <label>
                        <?= $this->AspitFood->checkbox('no_category', [ 'checked' => $settingList['初期表示_カテゴリーなし']]) ?>
                        カテゴリーなし
                    </label>
                    <label>
                        <?= $this->AspitFood->checkbox('PTS_item', ['checked' => $settingList['初期表示_PITS項目']]) ?>
                        PITS項目
                    </label>
                </div>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                承認機能の利用有無
            </td>
            <td>
                <?= $this->AspitFood->radio('approval_function_use_flag', [0 => '利用しない', 1 => '利用する'], ['val' => $settingList['承認機能利用フラグ']]); ?>
            </td>
        </tr>

    </table>
</div>

<div class="criteria-none-tab-area">

</div>

<div class="criteria-tab-area flexbox-space-between">
    <div id="criteriaTab_1" class="criteria-tab-item criteria-tab-item-on">全商品情報</div>
    <div id="criteriaTab_2" class="criteria-tab-item criteria-tab-item-off">メーカー登録商品情報</div>
    <div id="criteriaTab_3" class="criteria-tab-item criteria-tab-item-off">仕入先登録商品情報</div>
    <div id="criteriaTab_4" class="criteria-tab-item criteria-tab-item-off">自社登録商品情報</div>
    <div class="criteria-tab-after">

    </div>
</div>
<div class="criteria-tab-content" id="criteriaTabContent_1">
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
                    <?= $this->AspitFood->checkbox('email_notification_1', ['checked' => $settingListTab1['通知方法_メール通知']]) ?>
                    メール通知
                </label>
                <label>
                    <?= $this->AspitFood->checkbox('popup_notification_1', [ 'checked' => $settingListTab1['通知方法_ポップアップ通知']]) ?>
                    ポップアップ通知
                </label>
                <label>
                    <?= $this->AspitFood->checkbox('add_to_registration_request_1', [ 'checked' => $settingListTab1['通知方法_登録依頼に追加']]) ?>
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
                        $carry[$value] = sprintf('%02dヵ月更新・確認がされていない商品を通知', $value);
                    } else {
                        $carry[$value] = '通知しない';
                    }
                    return $carry;
                }, []); ?>
                <?= $this->AspitFood->select('unconfirmed_product_notification_period_1',$options,['val' => $settingListTab1['未確認商品通知期間']]); ?>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                メニューに関連付けされた商品情報の変更
            </td>
            <td>
                <?= $this->AspitFood->radio('product_change_notification_1', ['0' => '通知しない', '1' => '通知する'], ['val' => $settingListTab1['メニュー関連付け商品変更通知']]); ?>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                必須項目が登録されていない商品情報
            </td>
            <td>
                <?= $this->AspitFood->radio('unregistered_product_notification_1', ['0' => '通知しない', '1' => '通知する'], ['val' => $settingListTab1['必須項目未登録商品通知']]); ?>
            </td>
        </tr>
    </table>
</div>

<div class="criteria-tab-content display-none" id="criteriaTabContent_2">
    <div class="criteria-group-header">
        商品情報に関するアラート通知情報設定
    </div>
    <table id="criteriaTable" class="criteria-table">
        <tr>
            <td class="criteria-cell-label">
                個別設定
            </td>
            <td>
                <?= $this->AspitFood->radio('individual_setting_2', ['0' => '個別設定する', '1' => '個別設定しない'], ['val' => $settingListTab2['individual_setting_2']]); ?>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                通知方法
            </td>
            <td>
                <label>
                    <?= $this->AspitFood->checkbox('email_notification_2', ['checked' => $settingListTab2['通知方法_メール通知']]) ?>
                    メール通知
                </label>
                <label>
                    <?= $this->AspitFood->checkbox('popup_notification_2', [ 'checked' => $settingListTab2['通知方法_ポップアップ通知']]) ?>
                    ポップアップ通知
                </label>
                <label>
                    <?= $this->AspitFood->checkbox('add_to_registration_request_2', [ 'checked' => $settingListTab2['通知方法_登録依頼に追加']]) ?>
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
                        $carry[$value] = sprintf('%02dヵ月更新・確認がされていない商品を通知', $value);
                    } else {
                        $carry[$value] = '通知しない';
                    }
                    return $carry;
                }, []); ?>
                <?= $this->AspitFood->select('unconfirmed_product_notification_period_1',$options,['val' => $settingListTab2['未確認商品通知期間']]); ?>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                メニューに関連付けされた商品情報の変更
            </td>
            <td>
                <?= $this->AspitFood->radio('product_change_notification_2', ['0' => '通知しない', '1' => '通知する'], ['val' => $settingListTab2['メニュー関連付け商品変更通知']]); ?>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                必須項目が登録されていない商品情報
            </td>
            <td>
                <?= $this->AspitFood->radio('unregistered_product_notification_2', ['0' => '通知しない', '1' => '通知する'], ['val' => $settingListTab2['必須項目未登録商品通知']]); ?>
            </td>
        </tr>
    </table>
</div>

<div class="criteria-tab-content display-none" id="criteriaTabContent_3">
    <div class="criteria-group-header">
        商品情報に関するアラート通知情報設定
    </div>
    <table id="criteriaTable" class="criteria-table">
        <tr>
            <td class="criteria-cell-label">
                個別設定
            </td>
            <td>
                <?= $this->AspitFood->radio('individual_setting_3', ['0' => '個別設定する', '1' => '個別設定しない'], ['val' => $settingListTab3['individual_setting_3']]); ?>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                通知方法
            </td>
            <td>
                <label>
                    <?= $this->AspitFood->checkbox('email_notification_3', ['checked' => $settingListTab3['通知方法_メール通知']]) ?>
                    メール通知
                </label>
                <label>
                    <?= $this->AspitFood->checkbox('popup_notification_3', [ 'checked' => $settingListTab3['通知方法_ポップアップ通知']]) ?>
                    ポップアップ通知
                </label>
                <label>
                    <?= $this->AspitFood->checkbox('add_to_registration_request_3', [ 'checked' => $settingListTab3['通知方法_登録依頼に追加']]) ?>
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
                        $carry[$value] = sprintf('%02dヵ月更新・確認がされていない商品を通知', $value);
                    } else {
                        $carry[$value] = '通知しない';
                    }
                    return $carry;
                }, []); ?>
                <?= $this->AspitFood->select('unconfirmed_product_notification_period_1',$options,['val' => $settingListTab3['未確認商品通知期間']]); ?>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                メニューに関連付けされた商品情報の変更
            </td>
            <td>
                <?= $this->AspitFood->radio('product_change_notification_3', ['0' => '通知しない', '1' => '通知する'], ['val' => $settingListTab3['メニュー関連付け商品変更通知']]); ?>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                必須項目が登録されていない商品情報
            </td>
            <td>
                <?= $this->AspitFood->radio('unregistered_product_notification_3', ['0' => '通知しない', '1' => '通知する'], ['val' => $settingListTab3['必須項目未登録商品通知']]); ?>
            </td>
        </tr>
    </table>
</div>

<div class="criteria-tab-content display-none" id="criteriaTabContent_4">
    <div class="criteria-group-header">
        商品情報に関するアラート通知情報設定
    </div>
    <table id="criteriaTable" class="criteria-table">
        <tr>
            <td class="criteria-cell-label">
                個別設定
            </td>
            <td>
                <?= $this->AspitFood->radio('individual_setting_4', ['0' => '個別設定する', '1' => '個別設定しない'], ['val' => $settingListTab4['individual_setting_4']]); ?>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                通知方法
            </td>
            <td>
                <label>
                    <?= $this->AspitFood->checkbox('email_notification_4', ['checked' => $settingListTab4['通知方法_メール通知']]) ?>
                    メール通知
                </label>
                <label>
                    <?= $this->AspitFood->checkbox('popup_notification_4', [ 'checked' => $settingListTab4['通知方法_ポップアップ通知']]) ?>
                    ポップアップ通知
                </label>
                <label>
                    <?= $this->AspitFood->checkbox('add_to_registration_request_4', [ 'checked' => $settingListTab4['通知方法_登録依頼に追加']]) ?>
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
                        $carry[$value] = sprintf('%02dヵ月更新・確認がされていない商品を通知', $value);
                    } else {
                        $carry[$value] = '通知しない';
                    }
                    return $carry;
                }, []); ?>
                <?= $this->AspitFood->select('unconfirmed_product_notification_period_1',$options,['val' => $settingListTab4['未確認商品通知期間']]); ?>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                メニューに関連付けされた商品情報の変更
            </td>
            <td>
                <?= $this->AspitFood->radio('product_change_notification_4', ['0' => '通知しない', '1' => '通知する'], ['val' => $settingListTab4['メニュー関連付け商品変更通知']]); ?>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                必須項目が登録されていない商品情報
            </td>
            <td>
                <?= $this->AspitFood->radio('unregistered_product_notification_4', ['0' => '通知しない', '1' => '通知する'], ['val' => $settingListTab4['必須項目未登録商品通知']]); ?>
            </td>
        </tr>
    </table>
</div>

<?= $this->AspitFood->formEnd(); ?>
<?php $this->end(); /*▲▲▲ メインコンテンツの終了 ▲▲▲*/ ?>

<?php $this->start('requestAdditionContents'); /*▼▼▼ 動作確認のためのダミーボタン用領域の開始 ▼▼▼*/ ?>
<?php /* ▼▼▼ TODO: 動作確認のためのダミーボタン用領域・後で消してください */ ?>
<div id="dummyButtonArea">
    アクションメソッド呼び出し用領域

</div>
<?php $this->end(); /*▲▲▲ 動作確認のためのダミーボタン用領域の終了 ▲▲▲*/ ?>






