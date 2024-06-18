<?php
//インポート
use App\Common\Enum\Food\ExistsFilter;
use App\Common\Enum\PageLimit;
use App\Common\Utility\DateTimeUtility;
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
//TODO: 各プログラムでは画面設計に合わせて実装してください。
//TODO: 「proto」と言ったサンプルの残骸が残らないようにしてください。
?>

<?php $this->start('commandListLeft'); /*▼▼▼ コマンドリスト（左側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（左側）-->
<li id="commandLoadLayerInsert" class="text-button command-button display-none">複写登録</li>
<li id="commandGotoTmfg21" class="text-button command-button display-none">端数設定</li>

<?php $this->end(); /*▲▲▲ コマンドリスト（左側）の終了 ▲▲▲*/ ?>

<?php $this->start('commandListRight'); /*▼▼▼ コマンドリスト（右側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（右側）-->
<li id="commandUpdateRecords" class="text-button command-button command-important display-none">更新</li>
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
                <?= $this->AspitFood->numberselect('pageLimit', PageLimit::getValueList(), ['val' => h($pageLimit)]); ?>
                件
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                価格設定単位
            </td>
            <td>
                <div id="priceSettingTani">
                    <?= $this->AspitFood->radio('priceSettingTani', [0 => 'FC', 1 => 'FC + 仕入先', 2 => '店舗', 3 => '店舗 + 仕入先'], ['val' => 0]); ?>
                </div>
            </td>
        </tr>
        <?php /* ▼▼▼ TODO: 価格設定単位で FC/FC＋仕入先 選択時　*/ ?>
        <tr id="fcOwnerSelectArea">
            <td class="criteria-cell-label-search" id="idFcOwnerSearch">
                <label for="fcOwner">FCｵｰﾅｰ名<?= $this->AspitFood->loupeIcon(); ?></label>
                <?php $this->addSearchLayerList('fcOwner'); ?>
            </td>
            <td>
                <select name="fcOwner" id="fcOwner" class="width-full" multiple>
                    <option>選択なし</option>
                </select>
            </td>
        </tr>
        <?php /* ▼▼▼ TODO: 価格設定単位で 店舗/店舗＋仕入先 選択時　*/ ?>
        <tr id="tenpoSelectArea">
            <td class="criteria-cell-label-search" id="idTenpoSearch">
                <label for="tenpo">店舗名<?= $this->AspitFood->loupeIcon(); ?></label>
                <?php $this->addSearchLayerList('tenpo'); ?>
            </td>
            <td>
                <select name="tenpo" id="tenpo" class="width-full" multiple>
                    <option>選択なし</option>
                </select>
            </td>
        </tr>
        <?php /* ▲▲▲ TODO: 価格設定単位で・・　<?php endif; ?>　*/ ?>
        <tr>
            <td class="criteria-cell-label-search" id="idShiiresakiSearch">
                <label for="shiiresaki">仕入先<?= $this->AspitFood->loupeIcon(); ?></label>
                <?php $this->addSearchLayerList('shiiresaki'); ?>
            </td>
            <td>
                <select name="shiiresaki" id="shiiresaki" class="width-full" >
                    <option>選択なし</option>
                </select>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label-search" id="idDaibunruiSearch">
                <label for="daibunrui">大分類名<?= $this->AspitFood->loupeIcon(); ?></label>
                <?php $this->addSearchLayerList('daibunrui'); ?>
            </td>
            <td>
                <select name="daibunrui" id="daibunrui" class="width-full" >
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
                    <?php /* ▼▼▼ TODO: 共通使うと 未設定/設定済/全て の順番だけどOKか？ */ ?>
                    <?= $this->AspitFood->radio('priceSettingExists', ExistsFilter::getList(), ['val' => ExistsFilter::ALL]); ?>
                </div>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                検索表示指定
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
<?php /* ▼▼▼ TODO: 動作確認のためのダミーボタン用領域・後で消してください */ ?>
<div id="dummyButtonArea">
    アクションメソッド呼び出し用領域
    <input type="button" id="dummy_getDatabaseTime" value="getDatabaseTime">
    <input type="button" id="dummy_loadMeisai" value="loadMeisai">
    <input type="button" id="dummy_loadLayerInsert" value="loadLayerInsert">
    <input type="button" id="dummy_loadLayerInsertCopy" value="loadLayerInsertCopy">
    <input type="button" id="dummy_loadInsertCopyMeisai" value="loadInsertCopyMeisai">
    <input type="button" id="dummy_kickExeDownload" value="kickExeDownload">
    <input type="button" id="dummy_loadUploadLayer" value="loadUploadLayer">
    <input type="button" id="dummy_loadHistoryLayer" value="loadHistoryLayer">
    <input type="button" id="dummy_gotoTmfg21" value="gotoTmfg21">

</div>
<?php $this->end(); /*▲▲▲ 要求部追加コンテンツの終了 ▲▲▲*/ ?>

<?php $this->start('descriptions'); /*▼▼▼ 項目説明レイヤの開始 ▼▼▼*/ ?>
<?php
/* TODO: 項目説明レイヤが必要な場合だけ実装してください。不要ならば削除してください。
 * 項目説明レイヤはエレメントを下記のように「$this->element('名称')」で取り込むか、直接HTMLを書きます。
 * 画面固有の場合は直接HTMLを書いてください。
 * 複数のプログラムで共通の場合はエレメントを使用します。
 * TODO: エレメント使用は共通部品扱いとなります。Slackなどを通じて共通部品チームに確認を取ってください。
 * エレメント取り込みの場合は省略することもできます。
 * 省略した場合は、最初の押下時にAjaxで読み込みます。
 */
?>
<?= $this->element('description_protoCode') ?>
<div class="layer-description" id="description_protoName">
    <div class="flexbox-space-between">
        <div class="title-main">「名称(サンプル用)」の説明</div>
        <div>
            <div class="layer-closer-description layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <div class="description-text">
        LIKE検索用の名称を指定します
    </div>
</div>
<div class="layer-description" id="description_amount">
    <div class="flexbox-space-between">
        <div class="title-main">「数量」の説明</div>
        <div>
            <div class="layer-closer-description layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <div class="description-text">
        最小値と最大値はサンプル画面(明細なし)での設定値に従います。<br>
        <?= date_create()->format(DateTimeUtility::DATE_TIME); ?>時点では、
        最小値＝<?= h($settingList['数量最小値']); ?>、最大値＝<?= h($settingList['数量最大値']); ?>です。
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

<?php /* TODO: 画面遷移やファイルダウンロードのフォームはindex.ctpの最下部に記述してください */ ?>
<?= $this->AspitFood->formCreate(NULL, ['id' => 'gotoTmfg21Form', 'type' => 'post', 'url' => $this->Url->build(['controller' => 'Tmfg21', '_base' => false])]); ?>
<?= $this->AspitFood->formEnd(); ?>

<?= $this->AspitFood->formCreate(NULL, ['id' => 'downloadFileForm', 'type' => 'post', 'url' => $this->Url->build(['action' => 'downloadFile', '_base' => false])]); ?>
<?= $this->AspitFood->hidden('sourceType', ['val' => '']); ?>
<?= $this->AspitFood->hidden('shoriId', ['val' => '']); ?>
<?= $this->AspitFood->formEnd(); ?>

