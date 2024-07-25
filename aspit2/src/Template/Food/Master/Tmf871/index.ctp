<?php
//インポート
use App\Common\Enum\Food\EnableFilter;
use App\Common\Enum\Food\ExistsFilter;
use App\Common\Utility\DateTimeUtility;
use App\View\AspitFoodView;

/**
 * 「配送・締時間設定(複写登録)」の検索条件画面のCTPファイル。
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
 * @var bool          $isAspit
 * @var bool          $isTenpo
 * ・コントローラーで設定したView変数
 * @var array         $settingList
 * @var int           $pageLimit
 * @var array         $copyFromList
 * @var array         $requestData
 * @version  Rev 24.7.4   V2A9-516 配送締め時間設定の簡素化について（s-1231） 新規作成 by 伊藤
 */
//TODO: 各プログラムでは画面設計に合わせて実装してください。
//TODO: 「proto」と言ったサンプルの残骸が残らないようにしてください。

//検索条件：配送
$isHaisouSearch = '1';
?>

<?php $this->start('commandListLeft'); /*▼▼▼ コマンドリスト（左側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（左側）-->
<?php $this->end(); /*▲▲▲ コマンドリスト（左側）の終了 ▲▲▲*/ ?>

<?php $this->start('commandListRight'); /*▼▼▼ コマンドリスト（右側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（右側）-->
<li id="commandLoadConfirm" class="text-button command-button command-important display-none">次へ</li>
<li id="commandCopyCancel" class="text-button command-button command-important display-none">複写中止</li>
<li id="commandUpdateHaisou" class="text-button command-button command-important display-none">更新</li>

<?php if ($urlOfBackToMenu): ?>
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
</div>
<div id="stepsArea">
    <div id="registerSteps" class="flexbox-center">
        <span id="registerStepsInput" class="setting-step">（１）複写先選択</span>
        <span class="setting-step-arrow"></span>
        <span id="registerStepsConfirm" class="setting-step">（２）確認画面</span>
        <span class="setting-step-arrow"></span>
        <span id="registerStepsInsertComplete" class="setting-step">（３）複写完了</span>
    </div>
</div>
<div class="criteria-none-tab">
    <div class="criteria-group-header">
        複写元設定
    </div>
    <div class="criteria-group-content">
        <table id="detailTable_loadMeisai" class="detail-table">
            <thead>
            <tr>
                <td class="code">
                    コード
                    <input type="hidden" class="id" value="description_code">
                </td>
                <td class="name">名称</td>
                <td class="date">納品曜日</td>
                <td class="weekday sunday">日</td>
                <td class="weekday">月</td>
                <td class="weekday">火</td>
                <td class="weekday">水</td>
                <td class="weekday">木</td>
                <td class="weekday">金</td>
                <td class="weekday saturday">土</td>
                <?php if ($isHaisouSearch): ?>
                    <td class="holiday">
                        その他休日設定
                        <input type="hidden" class="id" value="description_holiday">
                    </td>
                <?php endif; ?>
            </tr>
            </thead>
            <tbody>
            <?php
            $rowspan = $isHaisouSearch ? 3 : 1;

            switch ($copyFromList['参照区分']) {
                case '1': //企業
                    $trClass = 'juchu-kigyo';
                    break;
                case '2': //営業所
                    $trClass = 'juchu-eigyosho';
                    break;
                case '3': //店舗
                    $trClass = 'juchu-tenpo';
                    break;
                default:
                    $trClass = '';
                    break;
            }
            ?>
            <tr class="<?= h($trClass) ?>">
                <td class="code" rowspan="<?= h($rowspan) ?>">
                    <?= h($copyFromList['コード']) ?>
                </td>
                <td class="name" rowspan="<?= h($rowspan) ?>">
                    <?= h($copyFromList['名称']) ?>
                </td>
                <?php if ($isHaisouSearch): ?>
                    <td class="date description">
                        受注日
                        <input type="hidden" class="id" value="description_juchuDate">
                    </td>
                    <td class="weekday"><?= h($copyFromList['受注日1']) ?></td>
                    <td class="weekday"><?= h($copyFromList['受注日2']) ?></td>
                    <td class="weekday"><?= h($copyFromList['受注日3']) ?></td>
                    <td class="weekday"><?= h($copyFromList['受注日4']) ?></td>
                    <td class="weekday"><?= h($copyFromList['受注日5']) ?></td>
                    <td class="weekday"><?= h($copyFromList['受注日6']) ?></td>
                    <td class="weekday"><?= h($copyFromList['受注日7']) ?></td>
                    <td class="holiday" rowspan="<?= h($rowspan) ?>"><?= h($copyFromList['配送休日']) ?></td>
                <?php else: ?>
                    <td class="date description">
                        受注締時間
                        <input type="hidden" class="id" value="description_shimeTime">
                    </td>
                    <td class="weekday"><?= h($copyFromList['締時間1']) ?></td>
                    <td class="weekday"><?= h($copyFromList['締時間2']) ?></td>
                    <td class="weekday"><?= h($copyFromList['締時間3']) ?></td>
                    <td class="weekday"><?= h($copyFromList['締時間4']) ?></td>
                    <td class="weekday"><?= h($copyFromList['締時間5']) ?></td>
                    <td class="weekday"><?= h($copyFromList['締時間6']) ?></td>
                    <td class="weekday"><?= h($copyFromList['締時間7']) ?></td>
                <?php endif; ?>
            </tr>
            <?php if ($isHaisouSearch): ?>
                <tr>
                    <td class="date description">
                        ピッキング日
                        <input type="hidden" class="id" value="description_picking">
                    </td>
                    <td class="weekday"><?= h($copyFromList['ピッキング日1']) ?></td>
                    <td class="weekday"><?= h($copyFromList['ピッキング日2']) ?></td>
                    <td class="weekday"><?= h($copyFromList['ピッキング日3']) ?></td>
                    <td class="weekday"><?= h($copyFromList['ピッキング日4']) ?></td>
                    <td class="weekday"><?= h($copyFromList['ピッキング日5']) ?></td>
                    <td class="weekday"><?= h($copyFromList['ピッキング日6']) ?></td>
                    <td class="weekday"><?= h($copyFromList['ピッキング日7']) ?></td>
                </tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<div class="flexbox-flex-end">
    <div>
        <div id="actionToggleCriteria" class="toggle-criteria-button text-button">
            <span id="actionToggleCriteriaText">検索条件を閉じる</span>
            <span id="actionToggleCriteriaSymbol" class="toggle-symbol">▲</span>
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
    <div class="criteria-group-header">
        複写先検索
    </div>
    <div class="criteria-group-content">
        <?php /* TODO: 囲みが必要な場合は、<div class="criteria-group-header">抽出条件</div>のようなヘッダと<div class="criteria-group-content">を追加してください */ ?>
        <table id="criteriaTable" class="criteria-table">
            <tr>
                <td class="criteria-cell-label-search" id="idEigyoshoSearch">
                    営業所名<?= $this->AspitFood->loupeIcon(); ?>
                    <?php $this->addSearchLayerList('eigyosho'); ?>
                </td>
                <td>
                    <?= $this->AspitFood->select('eigyosho', [], ['class' => 'width-full']); ?>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label-search" id="idKigyoSearch">
                    企業名<?= $this->AspitFood->loupeIcon(); ?>
                    <?php $this->addSearchLayerList('kigyo'); ?>
                </td>
                <td>
                    <?= $this->AspitFood->select('kigyo', [], ['class' => 'width-full']) ?>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label-search" id="idTenpoSearch">
                    店舗名<?= $this->AspitFood->loupeIcon(); ?>
                    <?php $this->addSearchLayerList('tenpo'); ?>
                </td>
                <td>
                    <?= $this->AspitFood->select('tenpo', [], ['class' => 'width-full', 'multiple' => true, 'size' => 5]); ?>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    配送パターン名
                </td>
                <td>
                    <?= $this->AspitFood->select('shiiresakiDeliveryPattern', [], ['class' => 'width-full']) ?>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label" rowspan="3">
                <span class="description">
                    表示条件
                    <input type="hidden" class="id" value="description_customOnly">
                </span>
                </td>
                <td>
                    <?= $this->AspitFood->radio('customOnly',
                        [ExistsFilter::EXISTS => '個別設定の登録データのみ表示', ExistsFilter::ALL => '全て表示'],
                        ['val' => ExistsFilter::ALL]); ?>
                </td>
            </tr>
            <tr>
                <td>
                    <?= $this->AspitFood->radio('overwriteWithParent',
                        [EnableFilter::ENABLE => '上位の設定情報を表示する（上位設定に準拠する場合）', EnableFilter::DISABLE => '上位の設定情報を表示しない'],
                        ['val' => EnableFilter::DISABLE]); ?>
                </td>
            </tr>
            <tr>
                <td>
                    <?= $this->AspitFood->radio('activeTenpoOnly',
                        [ExistsFilter::EXISTS => '取引のある店舗データのみ表示', ExistsFilter::ALL => '全て表示'],
                        ['val' => ExistsFilter::ALL]); ?>
                </td>
            </tr>
        </table>
    </div>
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
    <input type="button" id="dummy_gotoTmf870" value="gotoTmf870">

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
<?= $this->AspitFood->formCreate(NULL, ['id' => 'gotoTmf870Form', 'type' => 'post', 'url' => $this->Url->build(['controller' => 'Tmf870', '_base' => false])]); ?>
<?= $this->AspitFood->formEnd(); ?>


