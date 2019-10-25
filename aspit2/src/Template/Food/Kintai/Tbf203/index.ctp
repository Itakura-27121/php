<?php
//インポート
use App\Common\Enum\Food\CodeMethod;
use App\Common\Enum\PageLimit;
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
 * @var bool          $isPopup
 * @var string        $fcmode
 * @var string        $tenpoKubun
 * @var string        $baseDate
 * @var bool          $isAspit
 * @var bool          $isTenpo
 * ・コントローラーで設定したView変数
 * @var mixed[]       $searchFormData
 */
?>

<?php $this->start('commandListLeft'); /*▼▼▼ コマンドリスト（左側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（左側）-->
<li id="commandSearchCondition" class="text-button command-button">条件設定</li>
<li id="commandPattern" class="text-button command-button">パターン<br>設定</li>
<li id="commandConvert" class="text-button command-button">変換表<br>設定</li>
<li id="commandApplyKubun" class="text-button command-button">適用区分<br>設定</li>
<?php $this->end(); /*▲▲▲ コマンドリスト（左側）の終了 ▲▲▲*/ ?>

<?php $this->start('commandListRight'); /*▼▼▼ コマンドリスト（右側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（右側）-->
<?php if ($isPopup): ?>
    <li id="commandWindowClose" class="text-button command-button">閉じる</li>
<?php elseif ($urlOfBackToMenu): ?>
    <li id="commandBackToMenu" class="text-button command-button">メニュー<br>に戻る</li>
<?php else: ?>
    <li id="commandBackToTop" class="text-button command-button">ＴＯＰ<br>に戻る</li>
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
            <?php if ($this->getAspitSession()->workUserType() !== UserType::TENPO): ?>
                <div id="actionToggleCriteria" class="toggle-criteria-button text-button">
                    <span id="actionToggleCriteriaText">検索条件を閉じる</span>
                    <span id="actionToggleCriteriaSymbol" class="toggle-symbol">▲</span>
                </div>
            <?php endif ?>
        </div>
    </div>
</div>
<?php $this->end(); /*▲▲▲ タイトルコンテンツの終了 ▲▲▲*/ ?>

<?php $this->start('criteriaContents'); /*▼▼▼ 抽出条件コンテンツの開始 ▼▼▼*/ ?>
<!--抽出条件コンテンツ-->
<?= $this->AspitFood->formCreate(NULL, ['id' => 'searchForm', 'type' => 'post']); ?>

<?php if ($this->getAspitSession()->workUserType() !== UserType::TENPO): ?>
    <div class="criteria-none-tab-area">
        <div id="actionResetCriteria" class="reset-criteria-button text-button">
            <?= $this->AspitFood->resetIcon(); ?>入力リセット
        </div>
    </div>
    <div class="criteria-none-tab">
        <table id="criteriaTable" class="criteria-table">
            <tr>
                <td class="criteria-cell-label">
                    <label>表示件数</label>
                </td>
                <td>
                    <?= $this->AspitFood->numberselect('pageLimit', [5, 10, 15, 20, 25, 50, 100], ['val' => '']); ?>
                    件
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    <label>店舗コード</label>
                </td>
                <td>
                    <?= $this->AspitFood->text('codeFrom', 4, ['class' => 'numeric-4']); ?>
                    ～
                    <?= $this->AspitFood->text('codeTo', 4, ['class' => 'numeric-4']); ?>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    <label>店舗名</label>
                </td>
                <td>
                    ＊<?= $this->AspitFood->text('tenpoName', 30, ['class' => 'search-layer-criteria-name']); ?>＊
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    <label>設定</label>
                </td>
                <td>
                    <?= $this->AspitFood->radio('settingMethod', ['1' => '設定済', '2' => '未設定', '3' => '全て'], ['val' => '3']); ?>
                </td>
            </tr>
        </table>
    </div>
<?php else: ?>
    <?= $this->AspitFood->hidden('criteriaTable', ['val' => '']); ?>
<?php endif ?>
<?= $this->AspitFood->formEnd(); ?>
<?php $this->end(); /*▲▲▲ 抽出条件コンテンツの終了 ▲▲▲*/ ?>

<?php $this->start('requestAdditionContents'); /*▼▼▼ 要求部追加コンテンツの開始 ▼▼▼*/ ?>
    <div id="requestAdditionFlexContainer" class="flexbox-space-between">
        <div id="requestAdditionFlexLeft"></div>
        <?php if ($this->getAspitSession()->workUserType() !== UserType::TENPO): ?>
        <div id="actionSearch" class="request-action-button text-button">
            検索
        </div>
        <?php endif ?>
        <div id="requestAdditionFlexRight"></div>
    </div>
<?php $this->end(); /*▲▲▲ 要求部追加コンテンツの終了 ▲▲▲*/ ?>

<?php $this->start('descriptions'); /*▼▼▼ 項目説明レイヤの開始 ▼▼▼*/ ?>
<?php
/* TODO: 項目説明レイヤが必要な場合だけ実装してください。不要ならば削除してください。
 * 項目説明レイヤはエレメントを下記のように「$this->element('名称')」で取り込むか、直接HTMLを書きます。
 * 画面固有の場合は直接HTMLを書いてください。
 * 複数のプログラムで共通の場合はエレメントを使用します。
 * エレメント取り込みの場合は省略することもできます。
 * 省略した場合は、最初の押下時にAjaxで読み込みます。
 */
?>
<?= $this->element('description_protoCode') ?>
<?php $this->end(); /*▲▲▲ 項目説明レイヤの終了 ▲▲▲*/ ?>

<?php /*▼▼▼ 以降はメインコンテンツ部分 ▼▼▼*/ ?>
<div id="messageContainer" class="display-none">
    <div class="flexbox-center">
        <span id="messageText" class="notice-message"></span>
    </div>
</div>
<div id="resultContainer">
</div>
