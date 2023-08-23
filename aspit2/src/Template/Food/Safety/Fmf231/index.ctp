<?php
//インポート
//use App\Common\Enum\Food\EnableFilter;
use App\View\AspitFoodView;

/**
 * 「ポップアップ画面」のポップアップ画面のCTPファイル。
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
 * @var array         $contactData
 * @version  Rev 23.8.13  V2A9-98 食の安心情報サービス　リニューアル（s-1162） 新規作成 by 中間
 */
//TODO: 各プログラムでは画面設計に合わせて実装してください。
?>

<?php $this->start('commandListLeft'); /*▼▼▼ コマンドリスト（左側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（左側）-->

<?php $this->end(); /*▲▲▲ コマンドリスト（左側）の終了 ▲▲▲*/ ?>

<?php $this->start('commandListRight'); /*▼▼▼ コマンドリスト（右側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（右側）-->
<?php if ($settingList['画面区分'] === "1"): ?>
    <li id="commandInsertRecords" class="text-button command-button command-important">登録</li>
<?php else: ?>
    <li id="commandDeleteRecords" class="text-button command-button command-important">削除</li>
    <li id="commandUpdateRecords" class="text-button command-button command-important">更新</li>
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
            <td class="criteria-cell-label-search" id="idShiiresakiSearch">
                <label for="shiiresakiCode">仕入先名</label><?= $this->AspitFood->loupeIcon(); ?>
                <?php $this->addSearchLayerList('shiiresaki'); ?>
            </td>
            <td>
                <?php if ($settingList['画面区分'] === "1"): ?>
                    <?= $this->AspitFood->select('shiiresakiCode', [], ['class' => 'width-full', 'multiple' => false]) ?>
                <?php else: ?>
                    <?= $contactData['取引先名']; ?>
                    <?= $this->AspitFood->hidden('shiiresakiCode', ['val' => $contactData['取引先名']]) ?>
                <?php endif; ?>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                    <span class="description">
                        連絡先コード
                        <input type="hidden" class="id" value="description_protoCode">
                        <?php /* ↑は押下時に表示する項目説明レイヤのIDを指定します */ ?>
                    </span>
            </td>
            <td colspan="3">
                <?php if ($settingList['画面区分'] === "1"): ?>
                    <?= $this->AspitFood->text('contactCode', 4, ['class' => 'numeric-4', 'val' => '']); ?>
                <?php else: ?>
                    <?= $contactData['連絡先CD']; ?>
                    <?= $this->AspitFood->hidden('contactCode', ['val' => $contactData['連絡先CD']]) ?>
                <?php endif; ?>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                <span>担当者名</span>
            </td>
            <td colspan="3">
                <?= $this->AspitFood->text('responsible', 30, ['class' => 'search-layer-criteria-name', 'val' => $contactData['担当者名']]); ?>
                <!--TODO:クラス名の確認-->
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                <span>所在地郵便番号</span>
            </td>
            <td colspan="3">
                <?= $this->AspitFood->text('postalCode', 30, ['class' => 'search-layer-criteria-name', 'val' => $contactData['所在地郵便番号']]); ?>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                <span>所在地</span>
            </td>
            <td colspan="3">
                <?= $this->AspitFood->text('location', 30, ['class' => 'search-layer-criteria-name', 'val' => $contactData['所在地']]); ?>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                <span class="description">
                    電話番号
                    <input type="hidden" class="id" value="description_minAmount">
                    <?php /* ↑は押下時に表示する項目説明レイヤのIDを指定します */ ?>
                </span>
            </td>
            <td>
                <?= $this->AspitFood->text('phoneNumber', 30, ['class' => 'search-layer-criteria-name', 'val' => $contactData['電話番号']]); ?>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                <span class="description">
                    担当者メールアドレス
                    <input type="hidden" class="id" value="description_maxAmount">
                    <?php /* ↑は押下時に表示する項目説明レイヤのIDを指定します */ ?>
                </span>
            </td>
            <td>
                <?= $this->AspitFood->text('mailAddress', 30, ['class' => 'search-layer-criteria-name', 'val' => $contactData['担当者メールアドレス']]); ?>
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

<?php $this->start('descriptions'); /*▼▼▼ 項目説明レイヤの開始 ▼▼▼*/ ?>
<?php
/* TODO: 項目説明レイヤが必要な場合だけ実装してください。不要ならば削除してください。
 * 項目説明レイヤはエレメントを「$this->element('名称')」で取り込むか、下記のように直接HTMLを書きます。
 * 画面固有の場合は直接HTMLを書いてください。
 * 複数のプログラムで共通の場合はエレメントを使用します。
 * TODO: エレメント使用は共通部品扱いとなります。Slackなどを通じて共通部品チームに確認を取ってください。
 */
?>
<div class="layer-description" id="description_enableSearchName">
    <div class="flexbox-space-between">
        <div class="title-main">「名称検索可否」の説明</div>
        <div>
            <div class="layer-closer-description layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <div class="description-text">
        サンプル画面(明細あり)で名称検索を有効にするかどうかを設定します
    </div>
</div>
<div class="layer-description" id="description_minAmount">
    <div class="flexbox-space-between">
        <div class="title-main">「数量最小値」の説明</div>
        <div>
            <div class="layer-closer-description layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <div class="description-text">
        サンプル画面(明細あり)で数量に設定可能な値の最小値を設定します
    </div>
</div>
<div class="layer-description" id="description_maxAmount">
    <div class="flexbox-space-between">
        <div class="title-main">「数量最大値」の説明</div>
        <div>
            <div class="layer-closer-description layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <div class="description-text">
        サンプル画面(明細あり)で数量に設定可能な値の最大値を設定します
    </div>
</div>
<?php $this->end(); /*▲▲▲ 項目説明レイヤの終了 ▲▲▲*/ ?>

<?php /*▼▼▼ 以降は枠外に出力されるＨＴＭＬ・<form>の出力など ▼▼▼*/ ?>



