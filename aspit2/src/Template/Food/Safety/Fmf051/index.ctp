<?php
//インポート
use App\Common\Enum\Food\CodeMethod;
use App\Common\Enum\PageLimit;
use App\Common\Enum\UserType;
use App\Common\Utility\DateTimeUtility;
use App\View\AspitFoodView;

/**
 * 「商品情報登録依頼」のポップアップ画面のCTPファイル。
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
 * ・コントローラーで設定したView変数
 * @var array         $settingList
 * @var int           $pageLimit
 * @var string        $workUserType
 * @var array         $requestData
 * @version  Rev 23.8.10  V2A9-98 食の安心情報サービス リニューアル 新規作成 by 村山
 */
//TODO: 各プログラムでは画面設計に合わせて実装してください。
//TODO: 「proto」と言ったサンプルの残骸が残らないようにしてください。
?>

<?php $this->start('commandListLeft'); /*▼▼▼ コマンドリスト（左側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（左側）-->

<?php $this->end(); /*▲▲▲ コマンドリスト（左側）の終了 ▲▲▲*/ ?>

<?php $this->start('commandListRight'); /*▼▼▼ コマンドリスト（右側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（右側）-->

<li id="commandSendMail" class="text-button command-button command-important display-none">メール<br>送信</li>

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
                表示件数
            </td>
            <td class="cell-criteria-field" colspan="3">
                <?= $this->AspitFood->numberselect('pageLimit', PageLimit::getValueList(), ['val' => h($pageLimit)]); ?>
                件
            </td>
        </tr>
        <?php if ($workUserType === UserType::SHIIRE): ?>
            <tr>
                <td id="makerLabel" class="criteria-cell-label-search">
                    <span>メーカー名称<?= $this->AspitFood->loupeIcon(); ?></span>
                    <?php $this->addSearchLayerList('maker'); ?>
                </td>
                <td colspan="3">
                    <?= $this->AspitFood->select('maker', ['メーカー1', 'メーカー2'],
                        ['class' => 'width-full', 'multiple' => false]) ?>
                </td>
            </tr>
        <?php endif; ?>
        <tr>
            <td colspan="4" class="criteria-cell-label text-center">
                <?= h($workUserType === UserType::SHIIRE ? '仕入先食材情報' : '企業食材情報'); ?>
            </td>
        </tr>
        <?php if ($workUserType === UserType::HONBU): ?>
            <tr>
                <td id="shiiresakiLabel" class="criteria-cell-label-search">
                    <span>仕入先名称<?= $this->AspitFood->loupeIcon(); ?></span>
                    <?php $this->addSearchLayerList('shiiresaki'); ?>
                </td>
                <td>
                    <?= $this->AspitFood->select('shiiresaki', [],
                        ['class' => 'width-full', 'multiple' => false]) ?>
                </td>
                <td id="daibunruiLabel" class="criteria-cell-label-search">
                    <span>大分類名称<?= $this->AspitFood->loupeIcon(); ?></span>
                    <?php $this->addSearchLayerList('daibunrui'); ?>
                </td>
                <td id="daibunruiContent">
                    <?= $this->AspitFood->select('daibunrui', ['全ての大分類'],
                        ['class' => 'width-full', 'multiple' => false]) ?>
                </td>
            </tr>
        <?php else: ?>
            <tr>
                <td id="kigyoLabel" class="criteria-cell-label-search">
                    <span>企業名称<?= $this->AspitFood->loupeIcon(); ?></span>
                    <?php $this->addSearchLayerList('kigyo'); ?>
                </td>
                <td colspan="3">
                    <?= $this->AspitFood->select('kigyo', ['全ての企業'],
                        ['class' => 'width-full', 'multiple' => false]) ?>
                </td>
            </tr>
        <?php endif;?>
        <tr>
            <td class="criteria-cell-label">
                <?= h($workUserType === UserType::SHIIRE ? '仕入先食材コード' : '企業食材コード'); ?>
            </td>
            <td colspan="3">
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
                        <?= $this->AspitFood->radio('shokuzaiCodeMethod', CodeMethod::getList(),
                            ['val' => 1]); ?>
                    </div>
                </div>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                JANコード
            </td>
            <td colspan="3">
                <div class="flexbox-flex-start">
                    <div id="JANCodeRangeArea">
                        <?= $this->AspitFood->text('JANCodeFrom', 13, ['class' => 'alphabet']); ?>
                        ～
                        <?= $this->AspitFood->text('JANCodeTo', 13, ['class' => 'alphabet']); ?>
                    </div>
                    <div id="JANCodeListArea" class="display-none">
                        <?= $this->AspitFood->textarea('JANCodeList', 5, ['class' => 'alphabet']); ?>
                    </div>
                    <div id="JANCodeMethodArea">
                        <?= $this->AspitFood->radio('JANCodeMethod', CodeMethod::getList(),
                            ['val' => 1]); ?>
                    </div>
                </div>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                <?= h($workUserType === UserType::SHIIRE ? '仕入先食材名称' : '企業食材名称'); ?>
            </td>
            <td colspan="3">
                <div id="shokuzaiNameArea">
                    <?= $this->AspitFood->text('shokuzaiName', 50); ?>
                    <?= $this->AspitFood->radio('shokuzaiNameCondition',
                        [0 => '全て含む', 1 => 'いずれかを含む'], ['val' => 0]); ?>
                </div>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                    <span class="description">
                        商品関連有無
                        <input type="hidden" class="id" value="description_relationShohinKbn">
                    </span>
            </td>
            <td>
                <?= $this->AspitFood->radio('relationShohinKbn',
                    [0 => '有り', 1 => '無し', 2 => '全て'],
                    ['val' => 2]); ?>
            </td>
            <td id="handlingBaseDate" class="criteria-cell-label">
                    <span class="description">
                        取扱食材基準日
                        <input type="hidden" class="id" value="description_handlingDate">
                    </span>
            </td>
            <td>
                <?= $this->AspitFood->nengappi('dateBaseDateFrom', $requestData['handlingDateMinYear'], $requestData['handlingDateMaxYear'],
                    '', ['prependBlank' => true, 'unlimitedYear' => $isAspit]); ?>
                <div id="noSelectHandlingBaseDate" class="text-button input-button normal-color-button">指定無し</div>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                メール送信
            </td>
            <td colspan="3">
                <div id="mailStatusArea">
                    <?= $this->AspitFood->radio('mailStatusCondition',
                        [1 => '未送信', 2 => '送信済み', 0 => '全て'], ['val' => 0]); ?>
                </div>
            </td>
        </tr>
        <?php if ($workUserType === UserType::HONBU): ?>
            <tr>
                <td colspan="4" class="criteria-cell-label text-center">仕入実績</td>
            </tr>
            <tr>
            <td class="criteria-cell-label">
                仕入実績期間
            </td>
            <td colspan="3">
                <?= $this->AspitFood->nengappi('dateBaseDateFrom', $requestData['minYear'], $requestData['maxYear'],
                    '', ['prependBlank' => true, 'unlimitedYear' => $isAspit]); ?>
                ～
                <?= $this->AspitFood->nengappi('dateBaseDateTo', $requestData['minYear'], $requestData['maxYear'],
                    '', ['prependBlank' => true, 'unlimitedYear' => $isAspit]); ?>
                <div id="shiireJissekiKubun">
                    <?= $this->AspitFood->radio('shiireKikan',
                        [ 1 => '値指定', 2 => '範囲指定'], ['val' => 2]); ?>
                </div>
            </td>
            <tr>
                <td class="criteria-cell-label-search" id="idGyotaiSearch">
                    <label>業態名<?= $this->AspitFood->loupeIcon(); ?></label>
                    <?php $this->addSearchLayerList('gyotai'); ?>
                </td>
                <td>
                    <?= $this->AspitFood->select('gyotaiList', ['全ての業態','業態1','業態2','業態3','業態4'], ['class' => 'width-full', 'multiple' => true, 'value' => 0]) ?>
                </td>
                <td class="criteria-cell-label-search" id="idChikuSearch">
                    <label>地区名<?= $this->AspitFood->loupeIcon(); ?></label>
                    <?php $this->addSearchLayerList('chiku'); ?>
                </td>
                <td>
                    <?= $this->AspitFood->select('chikuList', ['全ての地区','九州','関東','近畿','中国','四国'], ['class' => 'width-full', 'multiple' => true, 'value' => 0]) ?>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label-search" id="idTenpoSearch">
                    <label>店舗名<?= $this->AspitFood->loupeIcon(); ?></label>
                    <?php $this->addSearchLayerList('tenpo'); ?>
                </td>
                <td>
                    <?= $this->AspitFood->select('tenpoList', ['全ての店舗','店舗1','店舗2','店舗3','店舗4','店舗5'], ['class' => 'width-full', 'multiple' => true, 'value' => 0]) ?>
                </td>
                <td class="criteria-cell-label-search" id="idBumonSearch">
                    <label>部門名<?= $this->AspitFood->loupeIcon(); ?></label>
                    <?php $this->addSearchLayerList('bumon'); ?>
                </td>
                <td>
                    <?= $this->AspitFood->select('bumonList', ['全ての部門','部門1','部門2','部門3','部門4'], ['class' => 'width-full', 'multiple' => true, 'value' => 0]) ?>
                </td>
            </tr>
        <?php endif; ?>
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

<div id="detailArea_messageContent" class="display-none">
    <table id="detailTable_message" class="detail-table">
        <tr>
            <td rowspan="2" class="criteria-cell-label">
                メッセージ
            </td>
            <td>
                <?= $this->AspitFood->select('fixedFormat', ['定型文1', '定型文2', '定型文3'],
                    ['class' => 'width-full', 'multiple' => false]) ?>
            </td>
        </tr>
        <tr>
            <td>
                <?= $this->AspitFood->textarea('massageTextArea', 5, ['class' => 'width-full']); ?>
            </td>
        </tr>
    </table>
</div>

<div id="messageContainer" class="display-none">
    <div class="flexbox-center">
        <span id="messageText" class="notice-message"></span>
    </div>
</div>
<div id="resultContainer">
</div>

<div id="detailArea_tableContent" class="flexbox-space-between">
    <div id="divLoadMeisai_shokuzai">
    </div>
    <div id="divLoadMeisai_mail">
    </div>
</div>

<?php /* TODO: 画面遷移やファイルダウンロードのフォームはindex.ctpの最下部に記述してください */ ?>


