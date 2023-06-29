<?php
//インポート
use App\Common\Enum\Food\CodeMethod;
use App\Common\Enum\Food\ExistsFilter;
use App\Common\Enum\PageLimit;
use App\View\AspitFoodView;

/**
 * 「栄養成分計算マスタ」の検索条件画面のCTPファイル。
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
 * @var array         $searchFormData
 * @var bool          $chubunruiExists
 * @version  Rev 23.6.13  V2A9-98 食の安心情報サービス　リニューアル（s-1162） 新規作成 by 白水
 */
//TODO: 各プログラムでは画面設計に合わせて実装してください。
//TODO: 「proto」と言ったサンプルの残骸が残らないようにしてください。
?>

<?php $this->start('commandListLeft'); /*▼▼▼ コマンドリスト（左側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（左側）-->

<?php $this->end(); /*▲▲▲ コマンドリスト（左側）の終了 ▲▲▲*/ ?>

<?php $this->start('commandListRight'); /*▼▼▼ コマンドリスト（右側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（右側）-->
<li id="commandUpdateRecords" class="text-button command-button command-important display-none">更新</li>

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
    <?php /* TODO: 囲みが必要な場合は、<div class="criteria-group-header">抽出条件</div>のようなヘッダと<div class="criteria-group-content">を追加してください */ ?>
    <table id="criteriaTable" class="criteria-table">
        <tr>
            <td class="criteria-cell-label">
                <label>表示件数</label>
            </td>
            <td class="cell-criteria-field">
                <?= $this->AspitFood->numberselect('pageLimit', PageLimit::getValueList(), ['val' => h($searchFormData['pageLimit'])]); ?>
                件
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                <label>検索条件</label>
            </td>
            <td class="cell-criteria-field">
                <label>
                    <?= $this->AspitFood->checkbox('checkUsed', ['checked' => '']); ?>
                    使用分
                </label>
            </td>
        </tr>
        <tr>
            <td id="shiiresakiLabel" class="criteria-cell-label-search">
                <span>仕入先名<?= $this->AspitFood->loupeIcon(); ?></span>
                <?php $this->addSearchLayerList('shiiresaki'); ?>
            </td>
            <td class="cell-criteria-field">
                <?= $this->AspitFood->select('shiiresaki', ['全ての仕入先'],
                    ['class' => 'width-full', 'multiple' => false]) ?>
            </td>
        </tr>
        <tr>
            <td id="daibunruiLabel" class="criteria-cell-label-search">
                <span>大分類名<?= $this->AspitFood->loupeIcon(); ?></span>
                <?php $this->addSearchLayerList('daibunrui'); ?>
            </td>
            <td class="cell-criteria-field">
                <?= $this->AspitFood->select('daibunrui', ['全ての大分類'],
                    ['class' => 'width-full', 'multiple' => false]) ?>
            </td>
        </tr>
        <?php if ($chubunruiExists): ?>
            <tr>
                <td id="chubunruiLabel" class="criteria-cell-label-search">
                    <span>中分類名<?= $this->AspitFood->loupeIcon(); ?></span>
                    <?php $this->addSearchLayerList('chubunrui'); ?>
                </td>
                <td class="cell-criteria-field">
                    <?= $this->AspitFood->select('chubunrui', ['全ての中分類'],
                        ['class' => 'width-full', 'multiple' => false]) ?>
                </td>
            </tr>
        <?php endif; ?>
        <tr>
            <td class="criteria-cell-label">
                <label>企業食材コード</label>
            </td>
            <td class="cell-criteria-field" colspan="3">
                <div class="flexbox-flex-start">
                    <div id="shokuzaiCodeRangeArea">
                        <?= $this->AspitFood->text('shokuzaiCodeFrom', 13, ['class' => 'alphabet']); ?>
                        ～
                        <?= $this->AspitFood->text('shokuzaiCodeTo', 13, ['class' => 'alphabet']); ?>
                    </div>
                    <div id="shokuzaiCodeListArea" class="display-none">
                        <?= $this->AspitFood->textarea('shokuzaiCodeList', 5, ['class' => 'alphabet']); ?>
                    </div>
                    <div id="shokuzaiCodeMethodArea">
                        <?= $this->AspitFood->radio('shokuzaiCodeMethod', CodeMethod::getList(), ['val' => $searchFormData['shokuzaiCodeMethod']]); ?>
                    </div>
                </div>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                <label>企業食材名称</label>
            </td>
            <td class="cell-criteria-field" colspan="3">
                <div id="shokuzaiNameArea">
                    <?= $this->AspitFood->text('shokuzaiName', 80); ?>
                    <?= $this->AspitFood->radio('shokuzaiNameCondition',
                        [1 => '全て含む', 2 => 'いずれかを含む'],
                        ['val' => $searchFormData['shokuzaiNameCondition']]); ?>
                </div>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">対象</td>
            <td class="cell-plain td-radio-status">
                <?= $this->AspitFood->radio('targetShokuzai', [ExistsFilter::ALL => '全て', ExistsFilter::EXISTS => '設定済分', ExistsFilter::NOT_EXISTS => '未設定分'], ['val' => '0']); ?>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                <label>計算単位</label>
            </td>
            <td class="cell-criteria-field">
                <label>
                    <?= $this->AspitFood->checkbox('checkChange', ['checked' => '']); ?>
                    不一致
                </label>
                <span class="comment-text-red">※栄養成分単位変換の登録がある場合、現在と登録時の計算単位を比較</span>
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
    <input type="button" id="dummy_loadMeisai" value="loadMeisai">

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
<div class="layer-description" id="description_conversionMagnification">
    <div class="flexbox-space-between">
        <div class="title-main">「変換倍率」の説明</div>
        <div>
            <div class="layer-closer-description layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <div class="description-text">
        <div>カロリー・栄養成分の自動計算に利用するための設定値です。<br>
            『変換倍率＝計算単位÷調理単位』となります。<br>
            (例) 調理単位が10g、計算単位が100gの場合、100 / 10 = 10 が変換倍率となります。
        </div>
    </div>
</div>
<div class="layer-description" id="description_conversionFactor">
    <div class="flexbox-space-between">
        <div class="title-main">「換算係数」の説明</div>
        <div>
            <div class="layer-closer-description layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <div class="description-text">
        <div>レシピマスタなどに表示される、食材使用量に対するカロリーの計算などに利用するための設定値です。<br>
            『換算係数＝カロリー・栄養成分の入力単位÷計算単位』となります。<br>
            (例) 100gあたりのカロリーを入力していて、調理単位が10gの場合、100 / 10 = 10 が換算係数となります。
        </div>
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


