<?php
//インポート
use App\Common\Enum\Food\EnableFilter;
use App\Common\Enum\Food\ExistsFilter;
use App\Common\Enum\PageLimit;
use App\Controller\Food\Master\Item\Tmfb70Define;
use App\View\AspitFoodView;

/**
 * 「配送部門用配送・締時間設定(基本)」の検索条件画面のCTPファイル。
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
 * @var bool          $isLogonHaisou
 * @var int           $pageLimit
 * @var array         $haisouPatternList
 * @version  Rev 24.8.21  V2A9-516 配送締め時間設定の簡素化について（s-1231） 新規作成 by 伊藤
 */
?>

<?php $this->start('commandListLeft'); /*▼▼▼ コマンドリスト（左側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（左側）-->
<?php $this->end(); /*▲▲▲ コマンドリスト（左側）の終了 ▲▲▲*/ ?>

<?php $this->start('commandListRight'); /*▼▼▼ コマンドリスト（右側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（右側）-->
<li id="commandGotoTmrc00" class="text-button command-button display-none">配送確認<br>カレンダ</li>
<li id="commandGotoTmfb80" class="text-button command-button display-none">配送・締時間<br>設定(臨時)</li>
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
    <table id="criteriaTable" class="criteria-table">
        <tr>
            <td class="criteria-cell-label">
                表示件数
            </td>
            <td class="cell-criteria-field">
                <?= $this->AspitFood->numberselect('pageLimit', PageLimit::getValueList(), ['val' => h($pageLimit)]); ?>
                件
            </td>
        </tr>
        <?php if (!$isLogonHaisou): ?>
            <tr>
                <td class="criteria-cell-label" id="idEigyoshoSearch">
                    配送部門名
                </td>
                <td>
                    <?= $this->AspitFood->select('haisouBumon', [], ['class' => 'width-full']); ?>
                </td>
            </tr>
        <?php endif; ?>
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
                <?= $this->AspitFood->select('haisouPattern', $haisouPatternList, ['class' => 'width-full']); ?>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                配送設定
            </td>
            <td>
                <?= $this->AspitFood->radio('haisouType', Tmfb70Define::getHaisouSettingList(),
                    ['val' => Tmfb70Define::HAISOU_SETTING_EXISTS]); ?>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                検索条件
            </td>
            <td>
                <?= $this->AspitFood->radio('searchType', Tmfb70Define::getSearchTypeList(),
                    ['val' => Tmfb70Define::SEARCH_TYPE_HAISOU]); ?>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label" rowspan="2">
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
            <td class="criteria-cell-label">
                <span class="description">
                    表示情報
                    <input type="hidden" class="id" value="description_hacchuType">
                </span>
            </td>
            <td>
                <?= $this->AspitFood->radio('hacchuType', Tmfb70Define::getHacchuTypeList(),
                    ['val' => Tmfb70Define::HACCHU_TYPE_NORMAL]); ?>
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
<?php $this->end(); /*▲▲▲ 要求部追加コンテンツの終了 ▲▲▲*/ ?>

<?php $this->start('descriptions'); /*▼▼▼ 項目説明レイヤの開始 ▼▼▼*/ ?>
<div class="layer-description" id="description_customOnly">
    <div class="flexbox-space-between">
        <div class="title-main">「配送部門用表示条件」の説明</div>
        <div>
            <div class="layer-closer-description layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <div class="description-text">
        個別設定の登録データのみ表示<br>
        ・・・個別設定されているデータのみ表示します。<br>
        （上位設定に準拠し、個別設定データが無いものは表示されません）<br>
        <br>
        上位の設定情報を表示する（表示しない）<br>
        ・・・個別設定が無く上位の設定に準拠している場合、<br>
        上位の設定内容を同じ様に表示するか、<br>
        「上位の設定と同じになります」と表示するかの選択になります。<br>
    </div>
</div>
<div class="layer-description" id="description_hacchuType">
    <div class="flexbox-space-between">
        <div class="title-main">「表示情報」の説明</div>
        <div>
            <div class="layer-closer-description layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <div class="description-text">
        明細に表示する配送設定を選択します。
    </div>
</div>
<div class="layer-description" id="description_normalHacchu">
    <div class="flexbox-space-between">
        <div class="title-main">「通常発注」の説明</div>
        <div>
            <div class="layer-closer-description layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <div class="description-text">
        通常の配送・締時間を設定します。
    </div>
</div>
<div class="layer-description" id="description_code">
    <div class="flexbox-space-between">
        <div class="title-main">「配送部門用コード」の説明</div>
        <div>
            <div class="layer-closer-description layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <div class="description-text">
        地区コードもしくは店舗コードを表示します。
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
<div class="layer-description" id="description_additionalHacchu">
    <div class="flexbox-space-between">
        <div class="title-main">「即受け追加発注」の説明</div>
        <div>
            <div class="layer-closer-description layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <div class="description-text">
        通常の配送・締時間を過ぎてから追加で注文を受け付ける場合に設定します。<br><br>
        【例】基本は、前日の20:00で注文を締め切るが、特別に当日の朝10:00まで追加注文を受け付ける<br>
        [設定]<br>
        ・通常発注：リードタイム前日 締時間20:00<br>
        ・即受け追加発注：リードタイム当日 締時間10:00<br>
        上記の場合、前日の夜20:00締後から当日の朝10:00までの間に<br>
        発注したデータについては、発注した時点で即発注データとなります。<br>
    </div>
</div>
<div class="layer-description" id="description_hacchuDate">
    <div class="flexbox-space-between">
        <div class="title-main">「発注日」の説明</div>
        <div>
            <div class="layer-closer-description layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <div class="description-text">
        納品曜日に対する発注日（○日前）を表示します。
    </div>
</div>
<div class="layer-description" id="description_shimeTime">
    <div class="flexbox-space-between">
        <div class="title-main">「発注締時間」の説明</div>
        <div>
            <div class="layer-closer-description layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <div class="description-text">
        発注日の締時間を表示します。
    </div>
</div>
<div class="layer-description" id="description_pickingDate">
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
<div class="layer-description" id="description_publicHoliday">
    <div class="flexbox-space-between">
        <div class="title-main">「祝祭日休業設定」の説明</div>
        <div>
            <div class="layer-closer-description layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <div class="description-text">
        祝祭日を営業日とするか休日とするかの設定になります。
    </div>
</div>
<div class="layer-description" id="description_leadTime">
    <div class="flexbox-space-between">
        <div class="title-main">「リードタイム」の説明</div>
        <div>
            <div class="layer-closer-description layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <div class="description-text">
        納品日の○日前を発注日とするかの期間を設定します。
    </div>
</div>
<div class="layer-description" id="description_specialHoliday">
    <div class="flexbox-space-between">
        <div class="title-main">「特殊休日設定」の説明</div>
        <div>
            <div class="layer-closer-description layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <div class="description-text">
        特定の週の曜日を休日とするかの設定になります。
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

<?= $this->AspitFood->formCreate(NULL, ['id' => 'gotoTmrc00Form', 'type' => 'post', 'url' => $this->Url->build(['controller' => 'Tmrc00', '_base' => false])]); ?>
<input type="hidden" name="backProgramId" value="tmfb70">
<?= $this->AspitFood->formEnd(); ?>
<?= $this->AspitFood->formCreate(NULL, ['id' => 'gotoTmfb71Form', 'type' => 'post', 'url' => $this->Url->build(['controller' => 'Tmfb71', '_base' => false])]); ?>
<input type="hidden" name="kigyoCode" value="">
<input type="hidden" name="chikuCode" value="">
<input type="hidden" name="tenpoCode" value="">
<input type="hidden" name="haisouBumonCode" value="">
<input type="hidden" name="haisouPatternCode" value="">
<input type="hidden" name="targetName" value="">
<input type="hidden" name="searchType" value="">
<input type="hidden" name="hacchuType" value="">
<?= $this->AspitFood->formEnd(); ?>
<?= $this->AspitFood->formCreate(NULL, ['id' => 'gotoTmfb80Form', 'type' => 'post', 'url' => $this->Url->build(['controller' => 'Tmfb80', '_base' => false])]); ?>
<input type="hidden" name="backProgramId" value="tmfb70">
<?= $this->AspitFood->formEnd(); ?>


