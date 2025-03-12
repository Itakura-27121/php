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
 * @var int           $userType
 * @var array[]       $setListData
 * @var array[]       $alwaysListData
 * @version  Rev 23.9.26  V2A9-98食の安心情報サービス　リニューアル 新規作成 by 徳永
 * @version  Rev 24.5.20  V2A9-1037 Fullstar 、チャットBOT埋め込み対応の件(help-11479) by 阿部
 * @version  Rev 24.9.19  V2A9-1053 チャットボット、Fullstarの画面埋込共通化の改修（s-1332） by 白水
 * @version  Rev 25.3.12  V2A9-1156 食の安心情報サービス機能拡張の件（s-1371） by 川村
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
                    <?php //TODO 入口は後で修正する ?>
                    <?php //TODO 「'2' => DLパターン設定」 ⇒ 「'2' => DL／ULパターン設定」 ?>
                    <?php //TODO 「'3' => 'ULパターン設定'」 ⇒ 削除 ?>
                    <?php if ($this->getAspitSession()->workUserType() === UserType::HONBU): ?>
                        <?= $this->AspitFood->radio('condition', ['0' => '必須項目設定', '1' => '公開制御設定', '2' => 'DLパターン設定', '3' => 'ULパターン設定'], ['value' => 0]) ?>
                    <?php else: ?>
                        <?= $this->AspitFood->radio('condition', ['0' => '必須項目設定', '2' => 'DLパターン設定', '3' => 'ULパターン設定'], ['value' => 0]) ?>
                    <?php endif ?>
                </div>
            </td>
        </tr>
        <?php if ($this->getAspitSession()->workUserType() === UserType::HONBU): ?>
            <tr>
                <td class="criteria-cell-label">
                    <span>対象店舗</span>
                </td>
                <td>
                    <div class="flexbox-flex-start">
                        <?= $this->AspitFood->radio('targetTenpo', ['0' => '直営店舗', '1' => 'FC店舗', '9' => '全店舗'], ['value' => 0]) ?>
                    </div>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label" rowspan="2">
                    <span>設定方法</span>
                </td>
                <td>
                    <div>
                        <?= $this->AspitFood->radio('settingType', ['0' => '項目制御', '1' => '非公開商品制御'], ['value' => 0]) ?>
                    </div>
                </td>
            </tr>
            <td>
                <div>
                    <?= $this->AspitFood->radio('privateType', ['0' => '非公開項目制御', '1' => '公開項目制御'], ['value' => 0]) ?>
                </div>
            </td>
            <tr>
                <td class="criteria-cell-label">
                    <span>設定対象表示</span>
                </td>
                <td>
                    <div class="flexbox-flex-start">
                        <?= $this->AspitFood->radio('shohinType', ['9' => '全商品', '2' => 'PB商品', '1' => 'NB商品'], ['value' => '9']) ?>
                    </div>
                </td>
            </tr>
        <?php endif; ?>
    </table>
</div>

<?= $this->AspitFood->formEnd(); ?>
<?php $this->end(); /*▲▲▲ 抽出条件コンテンツの終了 ▲▲▲*/ ?>

<div id="detailArea_loadMeisaiRequired_tenpo" class="display-none">
    <div>
        <div class="criteria-group-header">必須項目確認</div>
        <div class="border-box">
            <table class="criteria-table">
                <thead>
                <tr>
                    <td class="criteria-cell-label center">項目名</td>
                    <td class="criteria-cell-label center select">選択</td>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($alwaysListData as $key => $row): ?>
                    <tr>
                        <td>
                            <?php if (h($row['注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ'])): ?>
                                <span class="description" data-title="<?= h($row['表示用項目名']) ?>"
                                      data-contents="<?= h($row['注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ']) ?>">
                                    <?= h($row['表示用項目名']) ?>
                                    <input type="hidden" class="id" value="description_items">
                                </span>
                            <?php else: ?>
                                <span><?= h($row['表示用項目名']) ?></span>
                            <?php endif; ?>
                        </td>
                        <td class="center">必須</td>
                    </tr>
                <?php endforeach; ?>
                <?php foreach ($setListData as $key => $row): ?>
                    <tr class="bg_color_<?= h($row['ﾏｽﾀ識別CD']); ?>">
                        <td>
                            <?php if (h($row['注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ'])): ?>
                                <span class="description" data-title="<?= h($row['表示用項目名']) ?>"
                                      data-contents="<?= h($row['注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ']) ?>">
                                    <?= h($row['表示用項目名']) ?>
                                    <input type="hidden" class="id" value="description_items">
                                </span>
                            <?php else: ?>
                                <span><?= h($row['表示用項目名']) ?></span>
                            <?php endif; ?>
                        </td>
                        <td class="center">
                            <?= $this->AspitFood->hidden('masterCode[]', ["value" => h($row['ﾏｽﾀ識別CD'])]); ?>
                            <?= $this->AspitFood->hidden('num[]', ["value" => h($row['項目連番'])]); ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>

            </table>
        </div>
    </div>

</div>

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
<?php $this->end(); /*▲▲▲ 要求部追加コンテンツの終了 ▲▲▲*/ ?>

<?php $this->start('descriptions'); /*▼▼▼ 項目説明レイヤの開始 ▼▼▼*/ ?>
<div class="layer-description layer-description_items" id="description_items">
    <div class="flexbox-space-between">
        <div class="title-main">「<span></span>」の説明</div>
        <div>
            <div class="layer-closer-description layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <div class="description-text">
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
<?= $this->AspitFood->hidden('pageType'); ?>
<?= $this->AspitFood->hidden('patternId'); ?>
<?= $this->AspitFood->hidden('actionType'); ?>
<?= $this->AspitFood->hidden('pageStatus'); ?>
<?= $this->AspitFood->hidden('userType', ["value" => $userType]); ?>
