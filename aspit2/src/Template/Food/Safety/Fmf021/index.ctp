<?php
//インポート
use App\Common\Enum\ExtJsLib;
use App\View\AspitFoodView;

/**
 * 「商品情報変更履歴（商品情報登録）」の検索条件画面のCTPファイル。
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
 * @var array         $headerData
 * @var array         $itfCodeList
 * @var array         $uchiwakeCodeList
 * @var array         $imageKubunList
 * @version  Rev 23.9.19  V2A9-98 食の安心情報サービス　リニューアル（s-1162） 新規作成 by 川村
 * @version  Rev 23.9.19  V2A9-98 食の安心情報サービス　リニューアル（s-1162） 新規作成 by 吉村
 */

//履歴見出し固定のため、fixed_midashi.jsを利用
$this->addExtJsLib(ExtJsLib::FIXED_MIDASHI);
?>

<?php $this->start('commandListLeft'); /*▼▼▼ コマンドリスト（左側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（左側）-->
<?php $this->end(); /*▲▲▲ コマンドリスト（左側）の終了 ▲▲▲*/ ?>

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
    <div class="flexbox-flex-end">
    </div>
</div>
<?php $this->end(); /*▲▲▲ タイトルコンテンツの終了 ▲▲▲*/ ?>

<?php $this->start('criteriaContents'); /*▼▼▼ 抽出条件コンテンツの開始 ▼▼▼*/ ?>
<!--抽出条件コンテンツ-->
<?= $this->AspitFood->formCreate(NULL, ['id' => 'searchForm', 'type' => 'post']); ?>
<?= $this->AspitFood->formEnd(); ?>
<?php $this->end(); /*▲▲▲ 抽出条件コンテンツの終了 ▲▲▲*/ ?>

<?php $this->start('requestAdditionContents'); /*▼▼▼ 要求部追加コンテンツの開始 ▼▼▼*/ ?>
<?php $this->end(); /*▲▲▲ 要求部追加コンテンツの終了 ▲▲▲*/ ?>

<?php $this->start('descriptions'); /*▼▼▼ 項目説明レイヤの開始 ▼▼▼*/ ?>
<?php $this->end(); /*▲▲▲ 項目説明レイヤの終了 ▲▲▲*/ ?>

<?php /*▼▼▼ 以降はメインコンテンツ部分 ▼▼▼*/ ?>
<div id="messageContainer" class="display-none">
    <div class="flexbox-center">
        <span id="messageText" class="notice-message"></span>
    </div>
</div>
<div id="headerContainer">
    <table class="detail-table">
        <thead>
        <tr>
            <td>メーカーコード区分</td>
            <td>メーカーコード</td>
            <td>メーカープライベートコード</td>
            <td>共通商品コード</td>
            <td>メーカー名（正式メーカー名）</td>
            <td>商品名・長</td>
        </tr>
        </thead>
        <tbody>
        <tr>
            <td><?= h($headerData['メーカーコード区分名称']) ?></td>
            <td><?= h($headerData['メーカーコード']) ?></td>
            <td><?= h($headerData['メーカープライベートコード']) ?></td>
            <td><?= h($headerData['共通商品コード']) ?></td>
            <td><?= h($headerData['メーカー名（正式メーカー名）']) ?></td>
            <td><?= h($headerData['商品名・長']) ?></td>
        </tr>
        </tbody>
    </table>

    <?= $this->AspitFood->formCreate(NULL, ['id' => 'searchForm', 'type' => 'post']); ?>
    <?php if ($headerData['ITF情報有無'] || $headerData['内訳情報有無'] || $headerData['画像情報有無']): ?>
        <table id="criteriaTable">
            <tbody>
            <tr>
                <td class="criteria-cell-label">表示情報</td>
                <td class="cell-plain">
                    <?php
                    //マスタ識別コード
                    $options = [0 => '商品情報'];
                    if ($headerData['ITF情報有無']) {
                        $options[1] = 'ITF情報';
                    }
                    if ($headerData['内訳情報有無']) {
                        $options[2] = '内訳情報';
                    }
                    if ($headerData['画像情報有無']) {
                        $options[3] = '画像情報';
                    }
                    ?>
                    <?= $this->AspitFood->select('masterIdCode', $options, ['class' => 'width-full']) ?>
                </td>
            </tr>
            <?php if ($headerData['ITF情報有無']): ?>
                <tr id="masterId_1" class="category-key display-none">
                    <td class="criteria-cell-label">ITFコード</td>
                    <td class="cell-plain">
                        <?= $this->AspitFood->select('itfCode', $itfCodeList, ['class' => 'width-full']) ?>
                    </td>
                </tr>
            <?php endif; ?>
            <?php if ($headerData['内訳情報有無']): ?>
                <tr id="masterId_2" class="category-key display-none">
                    <td class="criteria-cell-label">内訳商品のメーカープライベートコード</td>
                    <td class="cell-plain">
                        <?= $this->AspitFood->select('uchiwakeCode', $uchiwakeCodeList, ['class' => 'width-full']) ?>
                    </td>
                </tr>
            <?php endif; ?>
            <?php if ($headerData['画像情報有無']): ?>
                <tr id="masterId_3" class="category-key display-none">
                    <td class="criteria-cell-label">画像区分</td>
                    <td class="cell-plain">
                        <?= $this->AspitFood->select('imageKubun', $imageKubunList, ['class' => 'width-full']) ?>
                    </td>
                </tr>
            <?php endif; ?>
            </tbody>
        </table>
    <?php endif; ?>
    <input type="hidden" name="dataType" value="<?= $requestData['dataType'] ?>">
    <input type="hidden" name="comCode" value="<?= $requestData['comCode'] ?>">
    <input type="hidden" name="makerCode" value="<?= $requestData['makerCode'] ?>">
    <input type="hidden" name="makerPrivateCode" value="<?= $requestData['makerPrivateCode'] ?>">
    <input type="hidden" name="commonItemCode" value="<?= $requestData['commonItemCode'] ?>">
    <?= $this->AspitFood->formEnd(); ?>

</div>
<div id="resultContainer">
</div>
