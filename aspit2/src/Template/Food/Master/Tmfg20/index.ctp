<?php
//インポート
use App\Common\Enum\Food\ExistsFilter;
use App\Common\Enum\PageLimit;
use App\View\AspitFoodView;

/**
 * 「店舗価格マスタ」の検索条件画面のCTPファイル。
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
 * @var bool          $isChoai
 * @var bool          $isPopup
 * @var bool          $isAspit
 * @var bool          $isTenpo
 * ・コントローラーで設定したView変数
 * @var array         $settingList
 * @var int           $pageLimit
 * @version  Rev 24.5.24  V2A9-984 店舗価格マスタの機能追加（s-1291） 新規作成 by 川上
 */
?>

<?php $this->start('commandListLeft'); /*▼▼▼ コマンドリスト（左側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（左側）-->
<li id="commandLoadLayerInsertCopy" class="text-button command-button display-none">複写登録</li>
<li id="commandGotoTmfg21" class="text-button command-button display-none">端数設定</li>

<?php $this->end(); /*▲▲▲ コマンドリスト（左側）の終了 ▲▲▲*/ ?>

<?php $this->start('commandListRight'); /*▼▼▼ コマンドリスト（右側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（右側）-->
<li id="commandKickExeDownload" class="text-button command-button display-none">ダウン<br>ロード</li>
<li id="commandLoadUploadLayer" class="text-button command-button display-none">アップ<br>ロード</li>
<li id="commandShowLayerDlUlHistory" class="text-button command-button display-none">ダウンロード/<br>アップロード<br>履歴</li>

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
                表示件数
            </td>
            <td class="cell-criteria-field">
                <?= $this->AspitFood->numberselect('pageLimit', PageLimit::getList(), ['val' => h($pageLimit)]); ?>
                件
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                <span class="description">
                    価格設定単位
                    <input type="hidden" class="id" value="description_priceSettingTani">
                </span>
            </td>
            <td>
                <div id="priceSettingTani">
                    <?= $this->AspitFood->radio('priceSettingTani', [1 => 'FC', 2 => 'FC + 仕入先', 3 => '店舗', 4 => '店舗 + 仕入先'], ['val' => 1]); ?>
                </div>
            </td>
        </tr>
        <?php /* ▼▼▼ 価格設定単位で FC/FC＋仕入先 選択時　*/ ?>
        <tr id="fcOwnerSelectArea">
            <td class="criteria-cell-label-search" id="idFcOwnerSearch">
                <label for="fcOwner">FCｵｰﾅｰ名<?= $this->AspitFood->loupeIcon(); ?></label>
                <?php $this->addSearchLayerList('kigyo'); ?>
            </td>
            <td>
                <?= $this->AspitFood->select('fcOwner', [], ['class' => 'width-full', 'multiple' => true, 'size' => '5']); ?>
            </td>
        </tr>
        <?php /* ▼▼▼ 価格設定単位で 店舗/店舗＋仕入先 選択時　*/ ?>
        <tr id="tenpoSelectArea">
            <td class="criteria-cell-label-search" id="idTenpoSearch">
                <label for="tenpo">店舗名<?= $this->AspitFood->loupeIcon(); ?></label>
                <?php $this->addSearchLayerList('tenpo'); ?>
            </td>
            <td>
                <?= $this->AspitFood->select('tenpo', [], ['class' => 'width-full', 'multiple' => true, 'size' => '5']); ?>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label-search" id="idShiiresakiSearch">
                <label for="shiiresaki">仕入先<?= $this->AspitFood->loupeIcon(); ?></label>
                <?php $this->addSearchLayerList('shiiresaki'); ?>
            </td>
            <td>
                <select name="shiiresaki" id="shiiresaki" class="width-full">
                    <option>選択なし</option>
                </select>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label-search" id="idDaibunruiSearch">
                <label for="daibunrui">大分類<?= $this->AspitFood->loupeIcon(); ?></label>
                <?php $this->addSearchLayerList('daibunrui'); ?>
            </td>
            <td>
                <select name="daibunrui" id="daibunrui" class="width-full">
                    <option>選択なし</option>
                </select>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                食材コード
            </td>
            <td>
                <div id="shokuzaiCodeRangeArea">
                    <?= $this->AspitFood->text('shokuzaiCodeFrom', 13, ['class' => 'alphabet numeric-13']); ?>
                    ～
                    <?= $this->AspitFood->text('shokuzaiCodeTo', 13, ['class' => 'alphabet numeric-13']); ?>
                </div>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                食材名称
            <td>
                ＊ <?= $this->AspitFood->text('shokuzaiName', 25); ?> ＊
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                価格設定
            </td>
            <td>
                <div id="priceSettingExists">
                    <?= $this->AspitFood->radio('priceSettingExists', ExistsFilter::getList(), ['val' => ExistsFilter::ALL]); ?>
                </div>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                <span class="description">
                    検索表示指定
                    <input type="hidden" class="id" value="description_searchDisplaySetting">
                </span>
            </td>
            <td>
                <label id="kensakuDisplay_daibunruiLabel">
                    <?= $this->AspitFood->checkbox('kensakuDisplay_daibunrui',
                        ['checked' => false]); ?>
                    大分類
                </label>
                <label id="kensakuDisplay_shokuzaiLabel">
                    <?= $this->AspitFood->checkbox('kensakuDisplay_shokuzai',
                        ['checked' => true]); ?>
                    食材
                </label>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                取扱終了
            </td>
            <td>
                <label id="handingEndLabel">
                    <?= $this->AspitFood->checkbox('handingEnd',
                        ['checked' => false]); ?>
                    含む
                </label>
            </td>
        </tr>
    </table>
</div>

<?php /*▼▼▼ ダウンロード検索条件表示のための部分 ▼▼▼*/ ?>
<?= $this->AspitFood->hidden("fcOwnerName") ?>
<?= $this->AspitFood->hidden("tenpoName") ?>
<?= $this->AspitFood->hidden("shiiresakiName") ?>
<?= $this->AspitFood->hidden("daibunruiName") ?>

<?= $this->AspitFood->formEnd(); ?>
<?php $this->end(); /*▲▲▲ 抽出条件コンテンツの終了 ▲▲▲*/ ?>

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
<div class="layer-description" id="description_priceSettingTani">
    <div class="flexbox-space-between">
        <div class="title-main">「価格設定単位」の説明</div>
        <div>
            <div class="layer-closer-description layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <div class="description-text">
        <p>■設定方法の概要<br>
            FCオーナーや仕入先との取引における運用ルールに基づいて下記設定からいずれかを選択してください。</p>
        <p>1.「FC」<br>
            FCオーナーごとに異なる単価条件設定を行う場合。</p>
        <p>2.「FC + 仕入先」<br>
            FCオーナーを指定し、取引のある仕入先ごとに単価条件設定を行う場合。</p>
        <p>3.「店舗」<br>
            店舗ごとに異なる単価条件設定を行う場合。</p>
        <p>4.「店舗 + 仕入先」<br>
            店舗を指定し、取引のある仕入先ごとに単価条件設定を行う場合。</p>

        <p>■優先順位<br>
            複数の価格設定をした場合、優先順位は下記のとおりです。<br>
            価格設定単位：「店舗+仕入先」>「FC+仕入先」>「店舗」>「FC」<br>
    </div>
</div>

<div class="layer-description" id="description_searchDisplaySetting">
    <div class="flexbox-space-between">
        <div class="title-main">「検索表示指定」の説明</div>
        <div>
            <div class="layer-closer-description layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <div class="description-text">
        <p>設定の優先順位は下記のとおりです。<br>
            「食材」 > 「大分類」 > 「仕入先」> 「店舗」または「FCオーナー」。<br>
    </div>
</div>

<div class="layer-description" id="description_settingTani">
    <div class="flexbox-space-between">
        <div class="title-main">「設定単位」の説明</div>
        <div>
            <div class="layer-closer-description layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <div class="description-text">
        <p>設定の優先順位は下記のとおりです。<br>
            「食材」 > 「大分類」 > 「仕入先」> 「店舗」または「FCオーナー」。<br>
    </div>
</div>

<div class="layer-description" id="description_shiiresakiCount">
    <div class="flexbox-space-between">
        <div class="title-main">「現行仕入先登録件数」の説明</div>
        <div>
            <div class="layer-closer-description layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <div class="description-text">
        <p>設定単位が「FC + 仕入先」もしくは「店舗 + 仕入先」の時の仕入先を対象とした設定済件数の集計</p>
    </div>
</div>
<div class="layer-description" id="description_shiiresaki_daibunruiCount">
    <div class="flexbox-space-between">
        <div class="title-main">「＋大分類」の説明</div>
        <div>
            <div class="layer-closer-description layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <div class="description-text">
        <p>設定単位が「FC + 仕入先」もしくは「店舗 + 仕入先」の時の大分類を対象とした設定済件数の集計</p>
    </div>
</div>
<div class="layer-description" id="description_shiiresaki_shokuzaiCount">
    <div class="flexbox-space-between">
        <div class="title-main">「＋食材」の説明</div>
        <div>
            <div class="layer-closer-description layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <div class="description-text">
        <p>設定単位が「FC + 仕入先」もしくは「店舗 + 仕入先」の時の食材を対象とした設定済件数の集計</p>
    </div>
</div>
<div class="layer-description" id="description_daibunruiCount">
    <div class="flexbox-space-between">
        <div class="title-main">「現行大分類登録件数」の説明</div>
        <div>
            <div class="layer-closer-description layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <div class="description-text">
        <p>設定単位が「FC」もしくは「店舗」の時の大分類を対象とした設定済件数の集計</p>
    </div>
</div>
<div class="layer-description" id="description_shokuzaiCount">
    <div class="flexbox-space-between">
        <div class="title-main">「現行食材登録件数」の説明</div>
        <div>
            <div class="layer-closer-description layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <div class="description-text">
        <p>設定単位が「FC」もしくは「店舗」の時の食材を対象とした設定済件数の集計</p>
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

<?php /* 画面遷移やファイルダウンロードのフォームはindex.ctpの最下部に記述してください */ ?>
<?= $this->AspitFood->formCreate(NULL, ['id' => 'gotoTmfg21Form', 'type' => 'post', 'url' => $this->Url->build(['controller' => 'Tmfg21', '_base' => false])]); ?>
<?= $this->AspitFood->hidden('popup', ['val' => $isPopup]); ?>
<?= $this->AspitFood->formEnd(); ?>

<?= $this->AspitFood->formCreate(NULL, ['id' => 'downloadFileForm', 'type' => 'post', 'url' => $this->Url->build(['action' => 'downloadFile', '_base' => false])]); ?>
<?= $this->AspitFood->hidden('sourceType', ['val' => '']); ?>
<?= $this->AspitFood->hidden('shoriId', ['val' => '']); ?>
<?= $this->AspitFood->formEnd(); ?>

