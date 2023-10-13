<?php
//インポート
use App\Common\Enum\UserType;
use App\View\AspitFoodView;

/**
 * 「商品情報条件設定」の検索条件入力画面のCTPファイル。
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
 * @var int           $pageLimit
 * @var string        $mainTitle
 * @var string        $subTitle
 * @var array[]       $searchFormData
 * @version  Rev 23.9.26  V2A9-98食の安心情報サービス　リニューアル 新規作成 by 徳永
 */
?>

<?php $this->start('commandListLeft'); /*▼▼▼ コマンドリスト（左側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（左側）-->
<li id="commandInsert" class="text-button command-button display-none">新規登録</li>
<?php $this->end(); /*▲▲▲ コマンドリスト（左側）の終了 ▲▲▲*/ ?>

<?php $this->start('commandListRight'); /*▼▼▼ コマンドリスト（右側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（右側）-->
<li id="commandUpdate" class="text-button command-button command-important display-none">更新</li>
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
    <div class="flexbox-flex-end">
        <div>
            <div id="actionToggleCriteria" class="toggle-criteria-button text-button">
                <span id="actionToggleCriteriaText">検索条件を閉じる</span>
                <span id="actionToggleCriteriaSymbol" class="toggle-symbol">▲</span>
            </div>
        </div>
    </div>
</div>
<div id="stepArea">
    <div id="step1" class="setting-step setting-step-current">ステップ１：パターン選択</div>
    <div class="setting-step-arrow"></div>
    <div id="step2" class="setting-step">ステップ２：項目選択</div>
    <div class="setting-step-arrow"></div>
    <div id="step3" class="setting-step">ステップ３：パターン内容設定</div>
</div>
<?php $this->end(); /*▲▲▲ タイトルコンテンツの終了 ▲▲▲*/ ?>

<?php $this->start('criteriaContents'); /*▼▼▼ 抽出条件コンテンツの開始 ▼▼▼*/ ?>
<!--抽出条件コンテンツ-->
<?= $this->AspitFood->formCreate(NULL, ['id' => 'searchForm', 'type' => 'post']); ?>

<div class="criteria-none-tab-area">
    <div id="actionResetCriteria" class="reset-criteria-button text-button">
        <?= $this->AspitFood->resetIcon(); ?>入力リセット
    </div>
</div>
<div class="criteria-none-tab">
    <table id="criteriaTable" class="criteria-table">
        <tr>
            <td class="criteria-cell-label">
                <span>検索条件</span>
            </td>
            <td>
                <div class="flexbox-flex-start">
                    <?php if ($this->getAspitSession()->workUserType() === UserType::HONBU): ?>
                        <?= $this->AspitFood->radio('condition', ['0' => '必須項目設定', '1' => '公開制御設定', '2' => 'DLパターン設定', '3' => 'ULパターン設定'], ['val' => $searchFormData['condition']]) ?>
                    <?php else: ?>
                        <?= $this->AspitFood->radio('condition', ['0' => '必須項目設定', '2' => 'DLパターン設定', '3' => 'ULパターン設定'], ['val' => $searchFormData['condition']]) ?>

                    <?php endif ?>
                </div>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                <span>対象店舗</span>
            </td>
            <td>
                <div class="flexbox-flex-start">
                    <?= $this->AspitFood->radio('targetTenpo', ['0' => '直営店舗', '1' => 'FC店舗', '9' => '全店舗'], ['val' => $searchFormData['targetTenpo']]) ?>
                </div>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label" rowspan="2">
                <span>設定方法</span>
            </td>
            <td>
                <div>
                    <?= $this->AspitFood->radio('settingType', ['0' => '項目制御', '1' => '非公開商品制御'], ['val' => $searchFormData['settingType']]) ?>
                </div>
            </td>
        </tr>
        <td>
            <div>
                <?= $this->AspitFood->radio('privateType', ['0' => '非公開項目制御', '1' => '公開項目制御'], ['val' => $searchFormData['privateType']]) ?>
            </div>
        </td>
        <tr>
            <td class="criteria-cell-label">
                <span>設定対象表示</span>
            </td>
            <td>
                <div class="flexbox-flex-start">
                    <?= $this->AspitFood->radio('itemType', ['0' => '全商品', '1' => 'PB商品', '2' => 'NB商品'], ['val' => $searchFormData['itemType']]) ?>
                </div>
            </td>
        </tr>
    </table>
</div>
<?= $this->AspitFood->formEnd(); ?>
<?php $this->end(); /*▲▲▲ 抽出条件コンテンツの終了 ▲▲▲*/ ?>

<?php /*▼▼▼ 検索レイヤ 明細画面で使用 ▼▼▼*/ ?>
<?php $this->addSearchLayerList("shiiresaki"); ?>

<?php $this->start('requestAdditionContents'); /*▼▼▼ 要求部追加コンテンツの開始 ▼▼▼*/ ?>
<div id="requestAdditionFlexContainer" class="flexbox-space-between">
    <div id="requestAdditionFlexLeft"></div>
    <div id="actionSearch" class="request-action-button text-button">
        検索
    </div>
    <div id="requestAdditionFlexRight"></div>
</div>
<?php /* ▼▼▼ TODO: 動作確認のためのダミーボタン用領域・後で消してください */ ?>
<div id="dummyButtonArea">
    アクションメソッド呼び出し用領域
    <input type="button" id="dummy_loadMeisaiRequired" value="(済)VIEW02">
    <input type="button" id="dummy_loadMeisaiPrivate" value="VIEW03">
    <input type="button" id="dummy_loadMeisaiDlPattern" value="VIEW11">
    <input type="button" id="dummy_loadMeisaiSelectItem" value="loadMeisaiSelectItem">
    <input type="button" id="dummy_loadMeisaiSetDl" value="loadMeisaiSetDl">
    <input type="button" id="dummy_loadMeisaiUlPattern" value="loadMeisaiUlPattern">
    <input type="button" id="dummy_loadSetUlPattern" value="loadSetUlPattern">

</div>
<?php $this->end(); /*▲▲▲ 要求部追加コンテンツの終了 ▲▲▲*/ ?>

<?php $this->start('descriptions'); /*▼▼▼ 項目説明レイヤの開始 ▼▼▼*/ ?>
<div class="layer-description" id="description_items">
    <div class="flexbox-space-between">
        <div class="title-main">「<span id="description_title"></span>」の説明</div>
        <div>
            <div class="layer-closer-description layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <div class="description-text">
        <span id="description_contents"></span>
    </div>
</div>
<?php $this->end(); /*▲▲▲ 項目説明レイヤの終了 ▲▲▲*/ ?>

<?php /*▼▼▼ 以降はメインコンテンツ部分 ▼▼▼*/ ?>
<div id="messageContainer" class="display-none">
    <div class="flexbox-center">
        <span id="messageText" class="notice-message"></span>
    </div>
</div>
<div id="resultContainer">
</div>
<input type="hidden" id="pageType" value=""/>
<input type="hidden" id="patternId" value=""/>
<input type="hidden" id="actionType" value=""/>
<input type="hidden" id="existWork" value=""/>
<input type="hidden" id="createDateTime" value=""/>


