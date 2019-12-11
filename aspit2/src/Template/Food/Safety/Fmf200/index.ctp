<?php
//インポート
use App\Common\Enum\Food\ExistsFilter;
use App\View\AspitFoodView;

/**
 * 「商品情報アップロード比較確認」の比較画面のCTPファイル。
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
 * @var array         $headerList
 * @version Rev 19.12.10 No.19_040  食の安心項目アップロード(s-980) 新規作成 by 川村
 */
?>

<?php $this->start('commandListLeft'); /*▼▼▼ コマンドリスト（左側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（左側）-->

<?php $this->end(); /*▲▲▲ コマンドリスト（左側）の終了 ▲▲▲*/ ?>

<?php $this->start('commandListRight'); /*▼▼▼ コマンドリスト（右側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（右側）-->
<?php if (!$headerList['確認フラグ']): ?>
    <li id="commandUpdateRecord" class="text-button command-button command-important display-none">更新</li>
<?php endif; ?>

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
<?= $this->AspitFood->formCreate(NULL, ['id' => 'dataForm', 'type' => 'post']); ?>

<div class="criteria-none-tab-area"></div>
<div class="criteria-none-tab">
    <div id="dataArea" class="">
        <table id="criteriaTable" class="criteria-table">
            <tr>
                <td class="criteria-cell-label"> アップロード日時</td>
                <td colspan="2"><?= $headerList['アップロード日時']; ?></td>
            </tr>
            <tr>
                <td class="criteria-cell-label"> 確認状況</td>
                <td class="table-cell-center"><?= $headerList['確認状況']; ?></td>
                <td class="criteria-cell-label"> 確認日時</td>
                <td><?= $headerList['確認日時']; ?></td>
                <td class="criteria-cell-label"> 確認ユーザID</td>
                <td><?= $headerList['確認ユーザID']; ?></td>
            </tr>
        </table>
        <div id="filterMethodArea">
            <?php
            $filterMethodOptions = [
                ExistsFilter::NOT_EXISTS => '変更項目で絞り込み',
                ExistsFilter::EXISTS     => 'アップロード項目で絞り込み',
                ExistsFilter::ALL        => '全項目'
            ];
            ?>
            <?= $this->AspitFood->radio('filterMethod', $filterMethodOptions, ['val' => ExistsFilter::NOT_EXISTS]); ?>
        </div>
        <?php /* <タブ領域> */ ?>
        <div id="criteriaTabArea" class="criteria-tab-area flexbox-flex-start">
            <div id="criteriaTab_shohin" class="criteria-tab-item criteria-tab-item-on">商品情報</div>
            <div id="criteriaTab_itf" class="criteria-tab-item criteria-tab-item-off">ITF情報</div>
            <div id="criteriaTab_item" class="criteria-tab-item criteria-tab-item-off">内訳情報</div>
            <div id="criteriaTab_image" class="criteria-tab-item criteria-tab-item-off">画像情報</div>
            <div class="criteria-tab-after"></div>
        </div>
        <div id="detailArea">
            <?php /* 商品情報領域 */ ?>
            <div class="criteria-tab-content" id="criteriaTabContent_shohin">
                <table class="criteria-table">
                    <tr>
                        <td class="criteria-cell-label table-cell-center">項目名</td>
                        <td class="criteria-cell-label table-cell-center">変更前</td>
                        <td class="criteria-cell-label table-cell-center">変更後</td>
                    </tr>
                </table>
            </div>
            <?php /* ITF情報領域 */ ?>
            <div class="criteria-tab-content display-none" id="criteriaTabContent_itf">
                <table class="criteria-table">
                    <tr>
                        <td class="criteria-cell-label table-cell-center">項目名</td>
                        <td class="criteria-cell-label table-cell-center">変更前</td>
                        <td class="criteria-cell-label table-cell-center">変更後</td>
                    </tr>
                </table>
            </div>
            <?php /* 内訳情報領域 */ ?>
            <div class="criteria-tab-content display-none" id="criteriaTabContent_item">
                <table class="criteria-table">
                    <tr>
                        <td class="criteria-cell-label table-cell-center">項目名</td>
                        <td class="criteria-cell-label table-cell-center">変更前</td>
                        <td class="criteria-cell-label table-cell-center">変更後</td>
                    </tr>
                </table>
            </div>
            <?php /* 画像情報領域 */ ?>
            <div class="criteria-tab-content display-none" id="criteriaTabContent_image">
                <table class="criteria-table">
                    <tr>
                        <td class="criteria-cell-label table-cell-center">項目名</td>
                        <td class="criteria-cell-label table-cell-center">変更前</td>
                        <td class="criteria-cell-label table-cell-center">変更後</td>
                    </tr>
                </table>
            </div>
        </div>
    </div>
</div>
<?= $this->AspitFood->formEnd(); ?>
<div id="messageThinContainer" class="display-none">
    <div class="flexbox-center">
        <span id="messageText" class="notice-message"></span>
    </div>
</div>
<?php $this->end(); /*▲▲▲ メインコンテンツの終了 ▲▲▲*/ ?>

<?php /*▼▼▼ 以降は枠外に出力されるＨＴＭＬ・<form>の出力など ▼▼▼*/ ?>



