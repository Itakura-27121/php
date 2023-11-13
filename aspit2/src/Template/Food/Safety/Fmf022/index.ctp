<?php
//インポート
use App\View\AspitFoodView;

/**
 * 「入力不備一覧（商品情報登録）」のポップアップ画面のCTPファイル。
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
 * @var int           $errorKubun
 * @var array         $errorDataList
 * @version  Rev 23.9.19  V2A9-98 食の安心情報サービス　リニューアル（s-1162） 新規作成 by 川村
 * @version  Rev 23.9.19  V2A9-98 食の安心情報サービス　リニューアル（s-1162） 新規作成 by 吉村
 */
?>
<?php $this->start('commandListRight'); /*▼▼▼ コマンドリスト（右側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（右側）-->
<li id="commandWindowClose" class="text-button command-button">閉じる</li>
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

<?php /*▼▼▼ 以降は枠外に出力されるＨＴＭＬ・<form>の出力など ▼▼▼*/ ?>
<div id="messageThinContainer" class="notice-message">
    <?php if ($errorKubun === 0): ?>
        <div class="flexbox-flex-start">
            以下の箇所の入力に不備がありました。<br>
            修正を行って再度「次へ」ボタンを押してください。
        </div>
    <?php elseif ($errorKubun === 1): ?>
        <div class="flexbox-flex-start">
            このまま登録が可能ですが、以下の警告があります。<br>
            ご確認ください。
        </div>
    <?php endif; ?>
</div>
<div id="detailArea">
    <table id="detailTable" class="detail-table">
        <thead>
        <tr>
            <td class="master-kubun">マスタ区分</td>
            <td class="category-name">カテゴリー名</td>
            <td class="column-name">項目名</td>
            <td class="content">エラー内容</td>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($errorDataList as $errorData): ?>
            <tr>
                <td class="master-kubun"><?= h($errorData['マスタ区分名']) ?></td>
                <td class="category-name"><?= h($errorData['カテゴリー名称']) ?></td>
                <td class="column-name">
                    <span class="link-text" data-master-key-code="<?= h($errorData['マスタ区分']) ?>"
                          data-column-number="<?= h($errorData['項目連番']) ?>"
                          data-sub-key="<?= h($errorData['SubKey']) ?>"
                          data-category-code="<?= h($errorData['ｶﾃｺﾞﾘｰCD']) ?>"><?= h($errorData['項目名']) ?></span>
                </td>
                <td class="content"><?= h($errorData['エラー内容']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<input type="hidden" id="errorKubun" value="<?= $errorKubun ?>">
