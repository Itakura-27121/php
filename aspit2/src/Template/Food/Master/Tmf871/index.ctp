<?php
//インポート
use App\Common\Enum\Food\EnableFilter;
use App\Common\Enum\Food\ExistsFilter;
use App\Controller\Food\Master\Item\Tmf870Define;
use App\View\AspitFoodView;

/**
 * 「配送・締時間設定(複写登録)」の検索条件画面のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・BaseAspitFoodControllerで設定したView変数
 * @var string        $urlOfBackToMenu
 * @var string        $mainTitle
 * @var string        $module
 * @var string        $fcmode
 * @var string        $tenpoKubun
 * @var string        $baseDate
 * @var bool          $isAspit
 * @var bool          $isTenpo
 * ・コントローラーで設定したView変数
 * @var array         $copyFromList
 * @var array         $requestData
 * @var array         $leadTimeList
 * @var array         $pickingList
 * @var array         $shimeTimeList
 * @version  Rev 24.7.4   V2A9-516 配送締め時間設定の簡素化について（s-1231） 新規作成 by 伊藤
 */

//検索条件：配送
$isHaisouSearch = $requestData['searchType'] === Tmf870Define::SEARCH_TYPE_HAISOU;
?>

<?php $this->start('commandListLeft'); /*▼▼▼ コマンドリスト（左側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（左側）-->
<?php $this->end(); /*▲▲▲ コマンドリスト（左側）の終了 ▲▲▲*/ ?>

<?php $this->start('commandListRight'); /*▼▼▼ コマンドリスト（右側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（右側）-->
<li id="commandLoadConfirm" class="text-button command-button command-important display-none">次へ</li>
<li id="commandBack" class="text-button command-button display-none">戻る</li>
<li id="commandInsert" class="text-button command-button command-important display-none">登録</li>
<li id="commandCopyCancel" class="text-button command-button">複写中止</li>
<?php $this->end(); /*▲▲▲ コマンドリスト（右側）の終了 ▲▲▲*/ ?>

<?php $this->start('titleContents'); /*▼▼▼ タイトルコンテンツの開始 ▼▼▼*/ ?>
<!--タイトルコンテンツ-->
<div class="flexbox-space-between">
    <div>
        <div class="title-main"><?= h($mainTitle); ?></div>
    </div>
</div>
<div id="stepsArea">
    <div id="registerSteps" class="flexbox-center">
        <span id="registerStepsInput" class="setting-step setting-step-current">（１）複写先選択</span>
        <span class="setting-step-arrow"></span>
        <span id="registerStepsConfirm" class="setting-step">（２）確認画面</span>
        <span class="setting-step-arrow"></span>
        <span id="registerStepsInsertComplete" class="setting-step">（３）複写完了</span>
    </div>
</div>
<?php //凡例 ?>
<div class="sample-container">
    <div class="sample-title">【背景色】</div>
    <div class="sample-kigyo"></div>
    <div class="sample-text">：企業</div>
    <div class="sample-eigyosho"></div>
    <div class="sample-text">：営業所</div>
    <div class="sample-tenpo"></div>
    <div class="sample-text">：店舗</div>
</div>
<div class="criteria-none-tab">
    <div class="criteria-group-header">
        複写元設定
    </div>
    <div class="criteria-group-content">
        <table id="detailTable_loadMeisai" class="detail-table">
            <thead>
            <tr>
                <td class="code description">
                    コード
                    <input type="hidden" class="id" value="description_code">
                </td>
                <td class="name">名称</td>
                <td class="date"><?= h($isHaisouSearch ? '納品曜日' : '受注曜日') ?></td>
                <td class="weekday sunday">日</td>
                <td class="weekday">月</td>
                <td class="weekday">火</td>
                <td class="weekday">水</td>
                <td class="weekday">木</td>
                <td class="weekday">金</td>
                <td class="weekday saturday">土</td>
                <?php if ($isHaisouSearch): ?>
                    <td class="holiday description">
                        その他休日設定
                        <input type="hidden" class="id" value="description_holiday">
                    </td>
                <?php endif; ?>
            </tr>
            </thead>
            <tbody>
            <?php
            $rowspan = $isHaisouSearch ? 3 : 1;

            switch ($copyFromList['rowType']) {
                case Tmf870Define::ROW_TYPE_KIGYO: //企業
                    $trClass = 'juchu-kigyo';
                    break;
                case Tmf870Define::ROW_TYPE_EIGYOSHO: //営業所
                    $trClass = 'juchu-eigyosho';
                    break;
                case Tmf870Define::ROW_TYPE_TENPO: //店舗
                    $trClass = 'juchu-tenpo';
                    break;
                default:
                    $trClass = '';
                    break;
            }
            ?>
            <tr class="<?= h($trClass) ?>">
                <?php if ($copyFromList['rowType'] === Tmf870Define::ROW_TYPE_KIGYO): ?>
                    <td class="name" rowspan="<?= h($rowspan) ?>" colspan="2">
                        <?= h($copyFromList['targetName']) ?>
                    </td>
                <?php else: ?>
                    <td class="code" rowspan="<?= h($rowspan) ?>">
                        <?= h($copyFromList['code']) ?>
                    </td>
                    <td class="name" rowspan="<?= h($rowspan) ?>">
                        <?= h($copyFromList['targetName']) ?>
                    </td>
                <?php endif; ?>
                <?php if ($isHaisouSearch): ?>
                    <td class="date description">
                        受注日
                        <input type="hidden" class="id" value="description_juchuDate">
                    </td>
                    <?php for ($i = 1; $i <= 7; $i++): ?>
                        <td class="weekday">
                            <?= h($leadTimeList[$i][$copyFromList['juchu']["納品日$i"]]) ?>
                        </td>
                    <?php endfor; ?>
                    <td class="holiday" rowspan="<?= h($rowspan) ?>"><?= h($copyFromList['holiday']['配送休日表示']) ?></td>
                <?php else: ?>
                    <td class="date description">
                        受注締時間
                        <input type="hidden" class="id" value="description_shimeTime">
                    </td>
                    <?php for ($i = 1; $i <= 7; $i++): ?>
                        <td class="weekday">
                            <?= h($shimeTimeList[$copyFromList['shimeTime']["締時間$i"]]) ?>
                        </td>
                    <?php endfor; ?>
                <?php endif; ?>
            </tr>
            <?php if ($isHaisouSearch): ?>
                <tr>
                    <td class="date description">
                        ピッキング日
                        <input type="hidden" class="id" value="description_picking">
                    </td>
                    <?php for ($i = 1; $i <= 7; $i++): ?>
                        <td class="weekday">
                            <?= h($pickingList[$i][$copyFromList['juchu']["ﾋﾟｯｷﾝｸﾞ日$i"]]) ?>
                        </td>
                    <?php endfor; ?>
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
                    <?= $this->AspitFood->select('haisouPattern', [], ['class' => 'width-full']) ?>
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
<input type="hidden" name="searchType" value="<?= h($requestData['searchType']); ?>"/>
<input type="hidden" name="juchuType" value="<?= h($requestData['juchuType']); ?>"/>
<input type="hidden" name="copyFromShiiresakiCode" value="<?= h($requestData['shiiresakiCode']); ?>"/>
<input type="hidden" name="copyFromKigyoCode" value="<?= h($requestData['kigyoCode']); ?>"/>
<input type="hidden" name="copyFromEigyoshoCode" value="<?= h($requestData['eigyoshoCode']); ?>"/>
<input type="hidden" name="copyFromTenpoCode" value="<?= h($requestData['tenpoCode']); ?>"/>
<input type="hidden" name="copyFromHaisouPatternCode" value="<?= h($requestData['haisouPatternCode']); ?>"/>
<input type="hidden" name="copyFromTenpoKbn" value="<?= h($copyFromList['copyFromTenpoKbn']); ?>"/>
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
<div class="layer-description" id="description_customOnly">
    <div class="flexbox-space-between">
        <div class="title-main">「表示条件」の説明</div>
        <div>
            <div class="layer-closer-description layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <div class="description-text">
        <p>個別設定の登録データのみ表示<br>
            ・・・個別設定されているデータのみ表示します。<br>
            （上位設定に準拠し、個別設定データが無いものは表示されません）</p>
        <p>上位の設定情報を表示する（表示しない）<br>
            ・・・個別設定が無く上位の設定に準拠している場合、<br>
            上位の設定内容を同じ様に表示するか、<br>
            「上位の設定と同じになります」と表示するかの選択になります。</p>
        <p>取引のある店舗データのみ表示<br>
            ・・・企業様側の店舗仕入先設定で取引設定のあるデータのみの表示となります。</p>
    </div>
</div>
<div class="layer-description" id="description_code">
    <div class="flexbox-space-between">
        <div class="title-main">「コード」の説明</div>
        <div>
            <div class="layer-closer-description layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <div class="description-text">
        営業所コードもしくは店舗コードを表示します。
    </div>
</div>
<div class="layer-description" id="description_holiday">
    <div class="flexbox-space-between">
        <div class="title-main">「その他休日設定」の説明</div>
        <div>
            <div class="layer-closer-description layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <div class="description-text">
        設定済みの特殊休日設定を表示します。
    </div>
</div>
<div class="layer-description" id="description_juchuDate">
    <div class="flexbox-space-between">
        <div class="title-main">「受注日」の説明</div>
        <div>
            <div class="layer-closer-description layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <div class="description-text">
        納品曜日に対する受注日（○日前）を表示します。
    </div>
</div>
<div class="layer-description" id="description_shimeTime">
    <div class="flexbox-space-between">
        <div class="title-main">「受注締時間」の説明</div>
        <div>
            <div class="layer-closer-description layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <div class="description-text">
        受注日の締時間を表示します。
    </div>
</div>
<div class="layer-description" id="description_picking">
    <div class="flexbox-space-between">
        <div class="title-main">「ピッキング日」の説明</div>
        <div>
            <div class="layer-closer-description layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <div class="description-text">
        ピッキングを行う日（納品日の○日前）を表示します。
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

<?= $this->AspitFood->formCreate(NULL, ['id' => 'gotoTmf870Form', 'type' => 'post', 'url' => $this->Url->build(['controller' => 'Tmf870', '_base' => false])]); ?>
<input type="hidden" name="isCopied" value="">
<?= $this->AspitFood->formEnd(); ?>


