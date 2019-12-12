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
 * @var array         $requestData
 * @var array         $headerList
 * @version Rev 19.12.10 No.19_040  食の安心項目アップロード(s-980) 新規作成 by 川村
 */

/**
 * 指定のアップロード商品情報部の表示制御処理
 *
 * @param string $result ○○情報取得結果（商品、ITF、内訳、画像）
 * @return bool
 */
$isShowTargetInfo = function (string $result) {
    return ($result === "1");
}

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
<div class="criteria-none-tab-area"></div>
<div class="criteria-none-tab">
    <div id="dataArea" class="">
        <table id="criteriaTable" class="criteria-table">
            <tr>
                <td class="criteria-cell-label"> アップロード日時</td>
                <td colspan="2"><?= h($headerList['アップロード日時']); ?></td>
            </tr>
            <tr>
                <td class="criteria-cell-label"> 確認状況</td>
                <td class="table-cell-center"><?= h($headerList['確認状況']); ?></td>
                <td class="criteria-cell-label"> 確認日時</td>
                <td><?= h($headerList['確認日時']); ?></td>
                <td class="criteria-cell-label"> 確認ユーザID</td>
                <td><?= h($headerList['確認ユーザID']); ?></td>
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
            <?php if ($isShowTargetInfo($headerList['商品情報取込結果'])): ?>
                <div id="criteriaTab_shohin" class="criteria-tab-item criteria-tab-item-off">商品情報</div>
            <?php endif; ?>
            <?php if ($isShowTargetInfo($headerList['ITF情報取込結果'])): ?>
                <div id="criteriaTab_itf" class="criteria-tab-item criteria-tab-item-off">ITF情報</div>
            <?php endif; ?>
            <?php if ($isShowTargetInfo($headerList['内訳情報取込結果'])): ?>
                <div id="criteriaTab_uchiwake" class="criteria-tab-item criteria-tab-item-off">内訳情報</div>
            <?php endif; ?>
            <?php if ($isShowTargetInfo($headerList['画像情報取込結果'])): ?>
                <div id="criteriaTab_image" class="criteria-tab-item criteria-tab-item-off">画像情報</div>
            <?php endif; ?>
            <div class="criteria-tab-after"></div>
        </div>
        <div id="detailArea">
            <?php /* 商品情報領域 */ ?>
            <?php if ($isShowTargetInfo($headerList['商品情報取込結果'])): ?>
                <div class="criteria-tab-content display-none" id="criteriaTabContent_shohin">
                    <table class="criteria-table">
                        <tr>
                            <td class="criteria-cell-label table-cell-center">項目名</td>
                            <td class="criteria-cell-label table-cell-center">変更前</td>
                            <td class="criteria-cell-label table-cell-center">変更後</td>
                        </tr>
                    </table>
                </div>
            <?php endif; ?>
            <?php /* ITF情報領域 */ ?>
            <?php if ($isShowTargetInfo($headerList['ITF情報取込結果'])): ?>
                <div class="criteria-tab-content display-none" id="criteriaTabContent_itf">
                    <table class="criteria-table">
                        <tr>
                            <td class="criteria-cell-label table-cell-center">項目名</td>
                            <td class="criteria-cell-label table-cell-center">変更前</td>
                            <td class="criteria-cell-label table-cell-center">変更後</td>
                        </tr>
                    </table>
                </div>
            <?php endif; ?>
            <?php /* 内訳情報領域 */ ?>
            <?php if ($isShowTargetInfo($headerList['内訳情報取込結果'])): ?>
                <div class="criteria-tab-content display-none" id="criteriaTabContent_uchiwake">
                    <table class="criteria-table">
                        <tr>
                            <td class="criteria-cell-label table-cell-center">項目名</td>
                            <td class="criteria-cell-label table-cell-center">変更前</td>
                            <td class="criteria-cell-label table-cell-center">変更後</td>
                        </tr>
                    </table>
                </div>
            <?php endif; ?>
            <?php /* 画像情報領域 */ ?>
            <?php if ($isShowTargetInfo($headerList['画像情報取込結果'])): ?>
                <div class="criteria-tab-content display-none" id="criteriaTabContent_image">
                    <table class="criteria-table">
                        <tr>
                            <td class="criteria-cell-label table-cell-center">項目名</td>
                            <td class="criteria-cell-label table-cell-center">変更前</td>
                            <td class="criteria-cell-label table-cell-center">変更後</td>
                        </tr>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php $this->end(); /*▲▲▲ メインコンテンツの終了 ▲▲▲*/ ?>

<div id="messageThinContainer" class="display-none">
    <div class="flexbox-center">
        <span id="messageText" class="notice-message"></span>
    </div>
</div>
<?php /*▼▼▼ 以降は枠外に出力されるＨＴＭＬ・<form>の出力など ▼▼▼*/ ?>
<?= $this->AspitFood->formCreate(NULL, ['id' => 'dataForm', 'type' => 'post']); ?>
<?= $this->AspitFood->hidden('shoriId', ['val' => h($requestData['shoriId'])]); ?>
<?= $this->AspitFood->hidden('makerCode', ['val' => h($requestData['makerCode'])]); ?>
<?= $this->AspitFood->hidden('makerPrivateCode', ['val' => h($requestData['makerPrivateCode'])]); ?>
<?= $this->AspitFood->hidden('commonShohinCode', ['val' => h($requestData['commonShohinCode'])]); ?>
<?= $this->AspitFood->formEnd(); ?>



