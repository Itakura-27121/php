<?php
//インポート
use App\Common\Enum\Food\DenpyoKubun;
use App\Common\Enum\Food\Juchu\DenpyoShubetsu;
use App\Common\Enum\Food\Master\DenpyoMeisaiInputTargetKubun;
use App\Common\Utility\AspitPath;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\Juchu\Item\Tjf060RequestData;
use App\View\AspitFoodView;

/**
 * 「売上伝票」の初期表示画面のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView     $this
 * ・BaseAspitFoodControllerで設定したView変数
 * @var string            $urlOfBackToMenu
 * @var string            $mainTitle
 * @var string            $subTitle
 * @var string            $module
 * @var string            $fcmode
 * @var string            $tenpoKubun
 * @var string            $baseDate
 * @var bool              $isChoai
 * @var bool              $isAspit
 * @var bool              $isTenpo
 * ・コントローラーで設定したView変数
 * @var Tjf060RequestData $requestMode
 * @var array             $headerData
 * @var array             $meisaiDataList
 * @var array             $fixedSettingList
 * @var array             $variableSettingList
 * @var array             $rangeYearList
 * @var string            $minYear
 * @var string            $maxYear
 * @var bool              $isShowIsanInfo
 * @var bool              $isShowResetDenpyo
 * @var bool              $existHacchuGroup
 * @var string            $workBrcName
 * @var string            $showChoaiSaki
 * @var string            $showDenpyoType
 * @var bool              $isTohoTradeKigyo
 * @var array             $directDeliveryList
 * @version  Rev 19.3.11  No.18_015 軽減税率対応 s-57 新規作成(ロジック未実装) by 白水
 * @version  Rev 19.3.11  No.18_015 軽減税率対応 s-57 コードレビュー修正 by 吉村
 * @version  Rev 19.3.11  No.18_015 軽減税率対応 s-57 修正(ロジック実装) by 村井
 * @version  Rev 19.5.9   No.18_015 軽減税率対応 s-57 ロジック実装 by 川村
 * @version  Rev 23.5.16  V2A9-488トーホー様買掛システム（1次フェーズ）（s-1190） by 中間
 * @version  Rev 23.12.1  V2A9-861 トーホー様買掛システム（2次フェーズ）（s-1263） by 吉村
 * @version  Rev 24.2.7   V2A9-861 トーホー様買掛システム（2次フェーズ）（s-1263） 発注No表示対応 by 森口
 * @version  Rev 24.3.13  V2A9-1008 伝票の複写登録機能（s-1309）by 川上
 * @version  Rev 24.4.5   V2A9-1037 Fullstar 、チャットBOT埋め込み対応の件(help-11339) by 阿部
 * @version  Rev 24.7.10  V2A9-856 iOS17・Android13対応（s-1248）by 堺
 * @version  Rev 24.9.19  V2A9-1053 チャットボット、Fullstarの画面埋込共通化の改修（s-1332） by 白水
 * @version  Rev 24.11.13  V2A9-1065 取扱開始日前の食材が伝票登録されることを防ぐ改修（s-1199） by 伊藤
 * @version  Rev 25.1.6   V2A9-1081 トーホー様買掛案件の追加対応2次（s-1343） by 川村
 */

//タイトルの変更
$mainTitle = $requestMode->mainTitle();
//タイトルのクラスの設定
$mainTitleClass = $requestMode->getTitleClass();

//保留している要素：Rev 19.5.9時点で非表示とされそのままの項目：警告回避のため定数を用意した
const IS_PENDING = true;

/**
 * 指定値の差異の判定処理。
 *
 * ・違算表示で利用。差異がある場合、クラスを返却する。
 *
 * @param string|null $value1 指定値1
 * @param string|null $value2 指定値2
 * @return string 差異がある場合、色変更クラス
 */
$getIsanInfoClass = function (?string $value1, ?string $value2) {
    return ($value1 !== $value2 ? 'isan-info-difference' : '');
};
?>

<?php $this->start('commandListRight'); /*▼▼▼ コマンドリスト（右側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（右側）-->
<?php if ($requestMode->showCommandOpenTmfk20()): ?>
    <li id="commandOpenTmfk20" class="text-button command-button">設定状況<br/>確認</li>
<?php endif; ?>
<?php if ($requestMode->showCommandGotoTjf040()): ?>
    <li id="commandGotoTjf040" class="text-button command-button">未出荷<br/>一覧</li>
<?php endif; ?>
<?php if ($requestMode->showCommandGotoTjf050()): ?>
    <li id="commandGotoTjf050" class="text-button command-button">出荷確定<br/>一覧</li>
<?php endif; ?>
<?php if ($requestMode->showCommandGotoTjf060_DifferDenpyo()): ?>
    <li id="commandGotoTjf060_DifferDenpyo" class="text-button command-button">差分伝票<br/>登録</li>
<?php endif; ?>
<?php if ($requestMode->showCommandGotoTjf060_HenpinDenpyo()): ?>
    <li id="commandGotoTjf060_HenpinDenpyo" class="text-button command-button">返品伝票<br/>登録</li>
<?php endif; ?>
<?php if ($requestMode->showCommandGotoTjf060_UriageDenpyo()): ?>
    <li id="commandGotoTjf060_UriageDenpyo" class="text-button command-button">売上伝票<br/>登録</li>
<?php endif; ?>
<?php if ($requestMode->isEditHeader()): ?>
    <li id="commandUpdate" class="text-button command-button command-important">確定</li>
<?php endif; ?>
<?php if ($requestMode->popup()): ?>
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
        <div class="title-main <?= h($mainTitleClass); ?>"><?= h($mainTitle); ?></div>
        <div class="title-sub"><?= lfToBr(h($subTitle)); ?></div>
    </div>
</div>
<?php $this->end(); /*▲▲▲ タイトルコンテンツの終了 ▲▲▲*/ ?>

<?php $this->start('criteriaContents'); /*▼▼▼ メインコンテンツの開始 ▼▼▼*/ ?>

<div id="messageContainer_header" class="display-none">
    <div class="flexbox-center">
        <span id="messageText_header" class="notice-message"></span>
    </div>
</div>

<?= $this->AspitFood->formCreate(NULL, ['id' => 'dataForm', 'type' => 'post']); ?>
<div class="criteria-none-tab">
    <?php
    //★伝票ヘッダ情報・ココカラ
    ?>
    <?php if ($isShowIsanInfo && !$requestMode->isReturnOrDiffer() && $requestMode->isEditHeader()): ?>
        <div id="isanInfoToggleArea" class="flexbox-flex-end">
            <div class="isan-description">
                <div class="isan-info-sample jisha-denpyo"></div>
                <span>自社伝票情報</span>
            </div>
            <div class="isan-description">
                <div class="isan-info-sample kigyo-kenpin"></div>
                <span>企業検品情報</span>
            </div>
            <div class="isan-show-button text-button">
                <span>違算情報</span>
                <span id="isanShowButtonToggleText">表示</span>
            </div>
        </div>
    <?php endif; ?>
    <table id="denpyoHeader1Table" class="criteria-table">
        <tr>
            <td id="hacchuOrNouhinNo" colspan="4">
                <?php if ($requestMode->isModify() && $variableSettingList['isSoftMeritUseful']): ?>
                    発注書兼納品書No：<?= h($headerData['発注書兼納品書番号'] <> '0' ? $headerData['発注書兼納品書番号'] : ''); ?>
                <?php endif; ?>
                <?php if ($requestMode->isModify() && $headerData['発注NO'] <> ''): ?>
                    発注No：<?= h($headerData['発注NO']); ?>
                <?php endif; ?>
            </td>
            <td class="criteria-cell-label old-tax-rate-flag display-none">
                旧税率ﾌﾗｸﾞ
            </td>
            <td class="cell-criteria-field old-tax-rate-flag display-none">
                <?php
                $nexTaxStartDatePrevDay = date_create($fixedSettingList['newTaxStartDate'])->modify('-1 day')->format(DateTimeUtility::DATE_JP);
                ?>
                <label>
                    <?= $this->AspitFood->checkbox('oldTaxRateFlag', [
                        'id'                               => 'oldTaxRateFlag',
                        'disabled'                         => !$requestMode->isEditHeader() || $requestMode->isHenpinDenpyo(),
                        'val'                              => $headerData['旧税率ﾌﾗｸﾞ'],
                        'data-shiire-val'                  => $headerData['仕入_旧税率ﾌﾗｸﾞ'],
                        'data-old-tax-rate'                => $fixedSettingList['oldTaxRate'],
                        'data-new-tax-rate'                => $fixedSettingList['newTaxRate'],
                        'data-new-tax-start-date'          => $fixedSettingList['newTaxStartDate'],
                        'data-new-tax-start-date-prev-day' => $nexTaxStartDatePrevDay,
                        'data-old-reduced-tax-rate'        => $fixedSettingList['oldReducedTaxRate'],
                        'data-new-reduced-tax-rate'        => $fixedSettingList['newReducedTaxRate'],
                        'data-reduced-tax-rate-start-date' => $fixedSettingList['reducedTaxRateStartDate'],
                    ]); ?><?= h($nexTaxStartDatePrevDay . '以前の消費税率を適用する'); ?>
                    <?php /* 日付は、[M_ｺﾝﾄﾛｰﾙ].[新消費税開始日]の前日 */ ?>
                </label>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                伝票番号
            </td>
            <td class="cell-criteria-field table-cell-right">
                <?php if ($requestMode->isModify() && !$requestMode->isReturnOrDiffer()): ?>
                    <?= h($headerData['企業伝票番号']); ?>
                <?php else: ?>
                    *
                <?php endif; ?>
            </td>
            <td class="criteria-cell-label">
                自社伝票番号
            </td>
            <td class="cell-criteria-field table-cell-right">
                <?php if ($headerData['発注日'] === '' && $headerData['仕入先伝票番号'] <> '0' && $requestMode->isModify()): ?>
                    <?= h($headerData['仕入先伝票番号']); ?>
                <?php endif; ?>
            </td>
            <td class="criteria-cell-label">
                入金区分
            </td>
            <td class="cell-criteria-field">
                <?php if ($requestMode->isModify()): ?>
                    <?= h($headerData['支払区分'] === '0' ? '売掛' : '現金'); ?>
                    <?= $this->AspitFood->hidden('paymentKubun', ['val' => $headerData['支払区分']]); ?>
                <?php else: ?>
                    <?= $this->AspitFood->select('paymentKubun', ['0' => '売掛', '1' => '現金'],
                        ['class' => '', 'value' => h($headerData['支払区分'])]); ?>
                <?php endif; ?>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                元伝票番号
            </td>
            <td id="motoDenpyoNumberField" class="cell-criteria-field"
                colspan="<?= $requestMode->isHenpinDenpyo() ? '1' : '3'; ?>">
                <?php if ($requestMode->isModify()): ?>
                    <?php if ($requestMode->isReturnOrDiffer()): ?>
                        <?= h($requestMode->motoDenpyoNumber()); ?>
                    <?php else: ?>
                        <?= h($headerData['元企業伝票番号'] > '0' ? $headerData['元企業伝票番号'] : ''); ?>
                    <?php endif; ?>
                    <?= $this->AspitFood->hidden('motoDenpyoNumber', ['val' => $requestMode->motoDenpyoNumber()]); ?>
                <?php else: ?>
                    <?php if ($this->isPc()): ?>
                        <?= $this->AspitFood->text('motoDenpyoNumber', 8, ['class' => 'numeric-8', 'value' => $headerData['元企業伝票番号']]); ?>
                    <?php else: ?>
                        <?php /* ソフトウェアキーボード */ ?>
                        <div id="motoDenpyoNumberText"
                             class="number-text"><?= h($headerData['元企業伝票番号']); ?></div>
                        <?= $this->AspitFood->hidden('motoDenpyoNumber', [
                            'id'  => 'motoDenpyoNumber',
                            'val' => $headerData['元企業伝票番号'],
                        ]); ?>
                    <?php endif; ?>
                <?php endif; ?>
            </td>
            <?php if ($requestMode->isHenpinDenpyo()): ?>
                <td class="criteria-cell-label return-moto-ym display-none">
                    返品元年月
                </td>
                <td class="cell-criteria-field return-moto-ym display-none" style="white-space: nowrap;">
                    <?php if ($requestMode->isEditHeader()): ?>
                        <?php $returnMotoDate = ($requestMode->isModify() && $headerData['返品元年月'] !== '' ? $headerData['返品元年月'] . '/01' : $rangeYearList['uriage']['date']); ?>
                        <?= $this->AspitFood->nengetsu('returnMotoYM', $rangeYearList['returnMoto']['minYear'], $rangeYearList['returnMoto']['maxYear'], $returnMotoDate); ?>
                    <?php else: ?>
                        <?php $returnMotoYM = date_create($headerData['返品元年月'] !== '' ? $headerData['返品元年月'] . '/01' : $rangeYearList['uriage']['date']); ?>
                        <span><?= h($returnMotoYM->format('Y年m月')); ?></span>
                        <?= $this->AspitFood->hidden('returnMotoYM', ['val' => $returnMotoYM->format('Y/m')]); ?>
                    <?php endif; ?>
                    <input type="hidden" id="shiire_returnMotoYM" value="<?= h($headerData["仕入_返品元年月"]); ?>"/>
                </td>
            <?php endif; ?>
            <?php if ($fixedSettingList['isKigyo']): ?>
                <?php if ($requestMode->isModify()): ?>
                    <?php //訂正モード：ラベル表示 ?>
                    <td class="criteria-cell-label">
                        仕入先
                    </td>
                    <td class="cell-criteria-field">
                        <?= h($headerData['仕入先略称']); ?>
                        <?= $this->AspitFood->hidden('shiiresaki', ['val' => $headerData['仕入先CD']]); ?>
                    </td>
                <?php else: ?>
                    <?php //登録モード：セレクト表示 ?>
                    <td class="criteria-cell-label-search" id="shiiresakiSearchContainer">
                        <label>仕入先<?= $this->AspitFood->loupeIcon(); ?></label>
                        <?php $this->addSearchLayerList('shiiresaki'); ?>
                    </td>
                    <td class="cell-criteria-field">
                        <?= $this->AspitFood->select('shiiresaki', [], ['class' => 'width-full']); ?>
                    </td>
                <?php endif; ?>
            <?php else: ?>
                <?php if ($requestMode->isModify()): ?>
                    <?php //訂正モード：ラベル表示 ?>
                    <td class="criteria-cell-label">
                        企業名
                    </td>
                    <td class="cell-criteria-field">
                        <?= h($headerData['企業略称']); ?>
                        <?= $this->AspitFood->hidden('kigyo', ['val' => $headerData['企業CD']]); ?>
                    </td>
                <?php else: ?>
                    <?php //登録モード：セレクト表示 ?>
                    <td class="criteria-cell-label-search" id="kigyoSearchContainer">
                        <label>企業名<?= $this->AspitFood->loupeIcon(); ?></label>
                        <?php $this->addSearchLayerList('kigyo'); ?>
                    </td>
                    <td class="cell-criteria-field">
                        <?= $this->AspitFood->select('kigyo', [], ['class' => 'width-full']); ?>
                    </td>
                <?php endif; ?>
            <?php endif; ?>
        </tr>
        <tr>
            <td id="nouhinDateName"
                class="criteria-cell-label"><?= h($fixedSettingList['replaceNouhinDate']); ?></td>
            <td class="cell-criteria-field" colspan="3">
                <?php if ($requestMode->isModify()): ?>
                    <?= h(Tjf060RequestData::formatDate($rangeYearList['nouhin']['date'])); ?>
                    <?= $this->AspitFood->hidden('nouhinDate', ['val' => $rangeYearList['nouhin']['date']]); ?>
                <?php else: ?>
                    <?= $this->AspitFood->nengappi('nouhinDate', $rangeYearList['nouhin']['minYear'], $rangeYearList['nouhin']['maxYear'], $rangeYearList['nouhin']['date']); ?>
                <?php endif; ?>
            </td>
            <?php if ($requestMode->isModify()): ?>
                <?php //訂正モード：ラベル表示 ?>
                <td class="criteria-cell-label">
                    店舗名
                </td>
                <td class="cell-criteria-field">
                    <?= h($headerData['店舗名称']); ?>
                    <?= $this->AspitFood->hidden('tenpo', ['val' => $headerData['店舗CD']]); ?>
                </td>
            <?php else: ?>
                <?php //登録モード：セレクト表示 ?>
                <td class="criteria-cell-label-search" id="tenpoSearchContainer">
                    <label>店舗名<?= $this->AspitFood->loupeIcon(); ?></label>
                    <?php $this->addSearchLayerList('tenpo'); ?>
                </td>
                <td class="cell-criteria-field">
                    <?= $this->AspitFood->select('tenpo', [], ['class' => 'width-full']); ?>
                </td>
            <?php endif; ?>
        </tr>
        <tr>
            <td id="uriageDateName"
                class="criteria-cell-label"
                data-kaikake-shime-date="<?= $variableSettingList['kaikakeShimeDate']; ?>"
                data-seisan-shiire-date="<?= $headerData['仕入_精算仕入日']; ?>"><?= h($fixedSettingList['replaceUriageDate']); ?></td>
            <td class="cell-criteria-field" colspan="3">
                <?php if ($requestMode->isEditHeader()): ?>
                    <?= $this->AspitFood->nengappi('uriageDate', $rangeYearList['uriage']['minYear'], $rangeYearList['uriage']['maxYear'], $rangeYearList['uriage']['date']); ?>
                <?php else: ?>
                    <?= h(Tjf060RequestData::formatDate($rangeYearList['uriage']['date'])); ?>
                    <?= $this->AspitFood->hidden('uriageDate', ['val' => $rangeYearList['uriage']['date']]); ?>
                <?php endif; ?>
            </td>
            <td class="criteria-cell-label">部門名</td>
            <td class="cell-criteria-field">
                <?php if ($requestMode->isModify()): ?>
                    <?= h($headerData['部門名称']); ?>
                    <?= $this->AspitFood->hidden('bumon', ['val' => $headerData['部門CD']]); ?>
                <?php else: ?>
                    <?= $this->AspitFood->select('bumon', [], ['class' => 'width-full']); ?>
                <?php endif; ?>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">ピッキング日</td>
            <td class="cell-criteria-field" colspan="3">
                <?php if ($requestMode->isEditHeader()): ?>
                    <?= $this->AspitFood->nengappi('pickingDate', $rangeYearList['picking']['minYear'], $rangeYearList['picking']['maxYear'], $rangeYearList['picking']['date'], ['class' => '', 'prependBlank' => true]); ?>
                <?php else: ?>
                    <?= h(Tjf060RequestData::formatDate($rangeYearList['picking']['date'])); ?>
                <?php endif; ?>
            </td>
            <td class="criteria-cell-label">科目名</td>
            <td class="cell-criteria-field">
                <?php if ($requestMode->isEditHeader()): ?>
                    <?= $this->AspitFood->select('kamoku', [], [
                        'class'                   => 'width-full',
                        'disabled'                => $variableSettingList['isDisable_kamokuSelect'],
                        'data-shiire-kamoku-code' => $headerData['仕入_科目CD'],
                    ]); ?>
                <?php else: ?>
                    <?= h($headerData['科目名称']); ?>
                <?php endif; ?>
            </td>
        </tr>

        <?php $isDisplay_usefulDate = $variableSettingList['usefulDateUseKubun'] !== '0'; ?>
        <tr>
            <?php /* 使用日の利用企業はuseful-dateの２セルを表示 */ ?>
            <td class="criteria-cell-label useful-date <?= $isDisplay_usefulDate ? '' : 'display-none'; ?>">
                使用日
            </td>
            <td class="cell-criteria-field useful-date <?= $isDisplay_usefulDate ? '' : 'display-none'; ?>"
                colspan="3">
                <?php if ($requestMode->isEditHeader()): ?>
                    <?= $this->AspitFood->nengappi('usefulDate', $rangeYearList['useful']['minYear'], $rangeYearList['useful']['maxYear'], $rangeYearList['useful']['date'], ['prependBlank' => true]); ?>
                <?php else: ?>
                    <?= h(Tjf060RequestData::formatDate($rangeYearList['useful']['date'])); ?>
                <?php endif; ?>
            </td>
            <?php /* 使用日なしの企業では代わりにdummy-useful-dateを表示 */ ?>
            <td class="dummy-useful-date <?= !$isDisplay_usefulDate ? '' : 'display-none'; ?>"
                colspan="4"></td>
            <td class="criteria-cell-label">配送パターン</td>
            <td class="cell-criteria-field">
                <?php if ($requestMode->isEditHeader()): ?>
                    <?= $this->AspitFood->select('shiiresakiDeliveryPattern', [], ['class' => 'width-full']); ?>
                <?php else: ?>
                    <?= h($headerData['配送ﾊﾟﾀｰﾝ名称']); ?>
                <?php endif; ?>
            </td>
        </tr>
        <?php if (!$fixedSettingList['isKigyo']): ?>
            <?php if (!$isChoai && $existHacchuGroup): /* メーカー仕入先で発注グループを利用する企業仕入先が存在する場合、営業所セレクトを表示する */ ?>
                <tr>
                    <td class="cell-criteria-field" colspan="4"></td>
                    <td class="criteria-cell-label">営業所名</td>
                    <td class="cell-criteria-field">
                        <?= $this->AspitFood->select('eigyosho', [], ['class' => 'width-full display-none']); ?>
                        <span id="eigyoshoName"><?= h($workBrcName) ?></span>
                    </td>
                </tr>
            <?php endif; ?>
            <?php if ($isChoai): /* 帳合仕入先の場合、受注仕入先セレクトと受注営業所セレクトを表示する */ ?>
                <tr>
                    <td class="criteria-cell-label">受注仕入先名</td>
                    <td class="cell-criteria-field" colspan="3">
                        <?php if ($requestMode->isModify()): ?>
                            <?= h($headerData['仕入先略称']) ?>
                            <?= $this->AspitFood->hidden('juchuShiiresaki', ['val' => $headerData['仕入先CD']]); ?>
                        <?php else: ?>
                            <?= $this->AspitFood->select('juchuShiiresaki', [], ['class' => 'width-full']); ?>
                        <?php endif; ?>
                    </td>
                    <td class="criteria-cell-label">受注営業所名</td>
                    <td class="cell-criteria-field">
                        <?php if ($requestMode->isModify() && !$headerData['ﾄｰﾎｰ発注グループ利用フラグ']): ?>
                            <?= h($headerData['営業所名称']) ?>
                            <?= $this->AspitFood->hidden('juchuEigyosho', ['val' => $headerData['仕入先営業所CD']]); ?>
                        <?php else: ?>
                            <?= $this->AspitFood->select('juchuEigyosho', [], ['class' => 'width-full']); ?>
                            <span id="juchuEigyoshoName"></span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php elseif ($showChoaiSaki): /* メーカー仕入先で、帳合仕入先と取引がある場合、帳合先名ラベルを表示する */ ?>
                <tr>
                    <td class="criteria-cell-label">帳合先名</td>
                    <td class="cell-criteria-field" colspan="5">
                        <span id="choaiSakiName"><?= h($headerData['帳合先名']) ?></span>
                        <?= $this->AspitFood->hidden('choaiSakiCode', ['val' => $headerData['帳合仕入先CD']]); ?>
                    </td>
                </tr>
            <?php endif; ?>
            <?php if ($showDenpyoType): /* TOHO企業と取引のある仕入先の場合のみ、伝票種別と直送先名を表示。加えて帳合モードかつ返品伝票の場合は伝票種別だけ表示 */ ?>
                <tr id="denpyoTypeRow">
                    <td class="criteria-cell-label">伝票種別</td>
                    <?php
                    $denpyoTypeList = DenpyoShubetsu::getListForRadio($requestMode->denpyoKubun() === DenpyoKubun::HENPIN, $isChoai);
                    if ($requestMode->isModify()) {
                        switch ($headerData['伝票種別']) {
                            case DenpyoShubetsu::DIRECT_KIGYO:
                            case DenpyoShubetsu::DIRECT_SHIIRESAKI:
                                $colspanDenpyoType = '3';
                                $denpyoTypeName = 'お客様直送';
                                break;
                            case DenpyoShubetsu::REBATE:
                                $colspanDenpyoType = '5';
                                $denpyoTypeName = 'リベート';
                                break;
                            default:
                                $colspanDenpyoType = '5';
                                $denpyoTypeName = '通常';
                                break;
                        }
                    } else {
                        $colspanDenpyoType = $isChoai ? '5' : '3';
                        $denpyoTypeName = '';
                    }
                    ?>
                    <td class="cell-criteria-field" colspan="<?= $colspanDenpyoType ?>>">
                        <?php if ($requestMode->isModify()): ?>
                            <?= h($denpyoTypeName) ?>
                            <?= $this->AspitFood->hidden('denpyoType', ['val' => $headerData['伝票種別']]); ?>
                        <?php else: ?>
                            <?= $this->AspitFood->radio('denpyoType', $denpyoTypeList, ['val' => $headerData['伝票種別'], 'disabled' => !$isChoai && !$isTohoTradeKigyo]); ?>
                        <?php endif; ?>
                    </td>
                    <?php if ($colspanDenpyoType === '3'): ?>
                        <td class="criteria-cell-label">直送先名</td>
                        <td class="cell-criteria-field">
                            <?php if ($headerData['伝票種別'] === DenpyoShubetsu::DIRECT_KIGYO): ?>
                                <?= h($headerData['直送先名称']) ?>
                                <?= $this->AspitFood->hidden('directDelivery', ['val' => $headerData['直送先名称']]); ?>
                            <?php else: ?>
                                <?php
                                if (in_array($headerData['直送先名称'], $directDeliveryList)) {
                                    $directDeliveryListValue = $headerData['直送先名称'];
                                    $directDeliveryValue = '';
                                } else {
                                    $directDeliveryListValue = '';
                                    $directDeliveryValue = $headerData['直送先名称'];
                                }
                                $directDeliveryOptions = ['' => ''] + array_combine($directDeliveryList, $directDeliveryList);
                                ?>
                                <div id="directDeliveryContainer">
                                    <div>
                                        <?= $this->AspitFood->select('directDeliveryList', $directDeliveryOptions, ['class' => 'width-full', 'disabled' => true, 'value' => $directDeliveryListValue]); ?>
                                    </div>
                                    <div>
                                        <?= $this->AspitFood->text('directDelivery', 54, ['class' => 'width-full', 'disabled' => true, 'value' => $directDeliveryValue]); ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </td>
                    <?php endif; ?>
                </tr>
                <?php if ($headerData['伝票種別'] === DenpyoShubetsu::DIRECT_KIGYO): ?>
                    <tr>
                        <td class="criteria-cell-label">直送先住所</td>
                        <td class="cell-criteria-field" colspan="3">
                            <?= h($headerData['直送先郵便番号']) ?><br>
                            <?= h($headerData['直送先住所']) ?>
                        </td>
                        <td class="criteria-cell-label">直送先TEL</td>
                        <td class="cell-criteria-field">
                            <?= h($headerData['直送先電話番号']) ?>
                        </td>
                    </tr>
                    <tr>
                        <td class="criteria-cell-label">直送備考</td>
                        <td class="cell-criteria-field" colspan="5">
                            <?= h($headerData['直送備考']) ?>
                        </td>
                    </tr>
                <?php endif; ?>
            <?php endif; ?>
        <?php endif; ?>
    </table>
    <table id="denpyoHeader2Table" class="criteria-table">
        <tr>
            <td class="criteria-cell-label">伝票合計金額(税込)</td>
            <td class="cell-criteria-field table-cell-right">
                <span id="kingakuIncludeTax"></span>
            </td>
            <td class="criteria-cell-label">伝票合計金額(税抜)</td>
            <td class="cell-criteria-field table-cell-right">
                <span id="kingakuExcludeTax"></span>
            </td>
            <td class="criteria-cell-label honbu-tax-label">消費税</td>
            <td class="cell-criteria-field table-cell-right">
                <span id="tax"></span>
            </td>
            <td id="taxRateDisplaySwitchLabel" class="criteria-cell-label"
                rowspan="<?= ($isShowIsanInfo ? '10' : '8'); ?>">
                <label><?= $this->AspitFood->checkbox('taxRateDisplaySwitch'); ?>税率毎に表示</label>
            </td>
        </tr>
        <?php if ($isShowIsanInfo): /* ▼▼▼　違算行 ▼▼▼　*/ ?>
            <tr class="isan-info-header-row display-none">
                <td class="criteria-cell-label">伝票合計金額(税込)</td>
                <td class="cell-criteria-field table-cell-right">
                    <span id="isan_kingakuIncludeTax"></span>
                </td>
                <td class="criteria-cell-label">伝票合計金額(税抜)</td>
                <td class="cell-criteria-field table-cell-right">
                    <span id="isan_kingakuExcludeTax"></span>
                </td>
                <td class="criteria-cell-label honbu-tax-label">消費税</td>
                <td class="cell-criteria-field table-cell-right">
                    <span id="isan_tax"></span>
                </td>
            </tr>
        <?php endif; ?>
        <tr class="tenpo-money-line-top <?= $variableSettingList['isShowTenpoColumn'] ? '' : 'display-none'; ?>">
            <td class="criteria-cell-label">店舗伝票合計金額(税込)</td>
            <td class="cell-criteria-field table-cell-right">
                <span id="tenpoKingakuIncludeTax"></span>
            </td>
            <td class="criteria-cell-label">店舗伝票合計金額(税抜)</td>
            <td class="cell-criteria-field table-cell-right">
                <span id="tenpoKingakuExcludeTax"></span>
            </td>
            <td class="criteria-cell-label tenpo-tax-label">店舗消費税</td>
            <td class="cell-criteria-field table-cell-right">
                <span id="tenpoTax"></span>
            </td>
        </tr>
        <?php if ($isShowIsanInfo): /* ▼▼▼　違算行 ▼▼▼　*/ ?>
            <tr class="tenpo-money-line-top isan-info-header-row display-none">
                <td class="criteria-cell-label">店舗伝票合計金額(税込)</td>
                <td class="cell-criteria-field table-cell-right">
                    <span id="isan_tenpoKingakuIncludeTax"></span>
                </td>
                <td class="criteria-cell-label">店舗伝票合計金額(税抜)</td>
                <td class="cell-criteria-field table-cell-right">
                    <span id="isan_tenpoKingakuExcludeTax"></span>
                </td>
                <td class="criteria-cell-label tenpo-tax-label">店舗消費税</td>
                <td class="cell-criteria-field table-cell-right">
                    <span id="isan_tenpoTax"></span>
                </td>
            </tr>
        <?php endif; ?>
        <tr class="tax-rate-display-switch display-none">
            <td class="criteria-cell-tax-rate-title" colspan="6">標準税率対象</td>
        </tr>
        <tr class="tax-rate-display-switch display-none">
            <td class="criteria-cell-label-by-tax-rate">伝票合計金額(税込)</td>
            <td class="cell-criteria-field table-cell-right">
                <span id="standard_kingakuIncludeTax"></span>
            </td>
            <td class="criteria-cell-label-by-tax-rate">伝票合計金額(税抜)</td>
            <td class="cell-criteria-field table-cell-right">
                <span id="standard_kingakuExcludeTax"></span>
            </td>
            <td class="criteria-cell-label-by-tax-rate">消費税</td>
            <td class="cell-criteria-field table-cell-right">
                <span id="standard_tax"></span>
            </td>
        </tr>
        <?php if ($isShowIsanInfo && !IS_PENDING): /* ▼▼▼　違算行 ▼▼▼（表示要望発生の懸念があるので、Rev 19.5.9時点では非表示状態で保留）　*/ ?>
            <tr class="tax-rate-display-switch isan-info-header-row display-none">
                <td class="criteria-cell-label-by-tax-rate">伝票合計金額(税込)</td>
                <td class="cell-criteria-field table-cell-right">
                    <span id="isan_standard_kingakuIncludeTax"></span>
                </td>
                <td class="criteria-cell-label-by-tax-rate">伝票合計金額(税抜)</td>
                <td class="cell-criteria-field table-cell-right">
                    <span id="isan_standard_kingakuExcludeTax"></span>
                </td>
                <td class="criteria-cell-label-by-tax-rate">消費税</td>
                <td class="cell-criteria-field table-cell-right">
                    <span id="isan_standard_tax"></span>
                </td>
            </tr>
        <?php endif; ?>
        <tr class="tax-rate-display-switch tenpo-money-line display-none">
            <td class="criteria-cell-label-by-tax-rate">店舗伝票合計金額(税込)</td>
            <td class="cell-criteria-field table-cell-right">
                <span id="standard_tenpoKingakuIncludeTax"></span>
            </td>
            <td class="criteria-cell-label-by-tax-rate">店舗伝票合計金額(税抜)</td>
            <td class="cell-criteria-field table-cell-right">
                <span id="standard_tenpoKingakuExcludeTax"></span>
            </td>
            <td class="criteria-cell-label-by-tax-rate">店舗消費税</td>
            <td class="cell-criteria-field table-cell-right">
                <span id="standard_tenpoTax"></span>
            </td>
        </tr>
        <?php if ($isShowIsanInfo && !IS_PENDING): /* ▼▼▼　違算行 ▼▼▼（表示要望発生の懸念があるので、Rev 19.5.9時点では非表示状態で保留）　*/ ?>
            <tr class="tax-rate-display-switch tenpo-money-line isan-info-header-row display-none">
                <td class="criteria-cell-label-by-tax-rate">店舗伝票合計金額(税込)</td>
                <td class="cell-criteria-field table-cell-right">
                    <span id="isan_standard_tenpoKingakuIncludeTax"></span>
                </td>
                <td class="criteria-cell-label-by-tax-rate">店舗伝票合計金額(税抜)</td>
                <td class="cell-criteria-field table-cell-right">
                    <span id="isan_standard_tenpoKingakuExcludeTax"></span>
                </td>
                <td class="criteria-cell-label-by-tax-rate">店舗消費税</td>
                <td class="cell-criteria-field table-cell-right">
                    <span id="isan_standard_tenpoTax"></span>
                </td>
            </tr>
        <?php endif; ?>
        <tr class="tax-rate-display-switch display-none">
            <td class="criteria-cell-tax-rate-title" colspan="6">軽減税率対象</td>
        </tr>
        <tr class="tax-rate-display-switch display-none">
            <td class="criteria-cell-label-by-tax-rate">伝票合計金額(税込)</td>
            <td class="cell-criteria-field table-cell-right">
                <span id="reduced_kingakuIncludeTax"></span>
            </td>
            <td class="criteria-cell-label-by-tax-rate">伝票合計金額(税抜)</td>
            <td class="cell-criteria-field table-cell-right">
                <span id="reduced_kingakuExcludeTax"></span>
            </td>
            <td class="criteria-cell-label-by-tax-rate">消費税</td>
            <td class="cell-criteria-field table-cell-right">
                <span id="reduced_tax"></span>
            </td>
        </tr>
        <?php if ($isShowIsanInfo && !IS_PENDING): /* ▼▼▼　違算行 ▼▼▼（表示要望発生の懸念があるので、Rev 19.5.9時点では非表示状態で保留）　*/ ?>
            <tr class="tax-rate-display-switch isan-info-header-row display-none">
                <td class="criteria-cell-label-by-tax-rate">伝票合計金額(税込)</td>
                <td class="cell-criteria-field table-cell-right">
                    <span id="isan_reduced_kingakuIncludeTax"></span>
                </td>
                <td class="criteria-cell-label-by-tax-rate">伝票合計金額(税抜)</td>
                <td class="cell-criteria-field table-cell-right">
                    <span id="isan_reduced_kingakuExcludeTax"></span>
                </td>
                <td class="criteria-cell-label-by-tax-rate">消費税</td>
                <td class="cell-criteria-field table-cell-right">
                    <span id="isan_reduced_tax"></span>
                </td>
            </tr>
        <?php endif; ?>
        <tr class="tax-rate-display-switch tenpo-money-line display-none">
            <td class="criteria-cell-label-by-tax-rate">店舗伝票合計金額(税込)</td>
            <td class="cell-criteria-field table-cell-right">
                <span id="reduced_tenpoKingakuIncludeTax"></span>
            </td>
            <td class="criteria-cell-label-by-tax-rate">店舗伝票合計金額(税抜)</td>
            <td class="cell-criteria-field table-cell-right">
                <span id="reduced_tenpoKingakuExcludeTax"></span>
            </td>
            <td class="criteria-cell-label-by-tax-rate">店舗消費税</td>
            <td class="cell-criteria-field table-cell-right">
                <span id="reduced_tenpoTax"></span>
            </td>
        </tr>
        <?php if ($isShowIsanInfo && !IS_PENDING): /* ▼▼▼　違算行 ▼▼▼（表示要望発生の懸念があるので、Rev 19.5.9時点では非表示状態で保留）　*/ ?>
            <tr class="tax-rate-display-switch tenpo-money-line isan-info-header-row display-none">
                <td class="criteria-cell-label-by-tax-rate">店舗伝票合計金額(税込)</td>
                <td class="cell-criteria-field table-cell-right">
                    <span id="isan_reduced_tenpoKingakuIncludeTax"></span>
                </td>
                <td class="criteria-cell-label-by-tax-rate">店舗伝票合計金額(税抜)</td>
                <td class="cell-criteria-field table-cell-right">
                    <span id="isan_reduced_tenpoKingakuExcludeTax"></span>
                </td>
                <td class="criteria-cell-label-by-tax-rate">店舗消費税</td>
                <td class="cell-criteria-field table-cell-right">
                    <span id="isan_reduced_tenpoTax"></span>
                </td>
            </tr>
        <?php endif; ?>
    </table>
    <table id="denpyoHeader3Table"
           class="criteria-table <?= $variableSettingList['remarksUseKubun'] ? '' : 'display-none'; ?>">
        <tr>
            <td class="criteria-cell-label">備考</td>
            <td class="cell-criteria-field">
                <div class="flexbox-flex-start">
                    <?php if ($requestMode->isEditHeader()): ?>
                        <?php $remarksList = $variableSettingList['remarksList']; ?>
                        <?= $this->AspitFood->select('remarksList', $remarksList, ['class' => $remarksList ? '' : 'display-none', 'empty' => true]); ?>
                        <?= $this->AspitFood->text('header_remarks', 100, ['val' => $headerData['備考'], 'class' => 'width-full']); ?>
                    <?php endif; ?>
                </div>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">備考(企業)</td>
            <td class="cell-criteria-field">
                <?= h($headerData['企業備考']); ?>
            </td>
        </tr>
    </table>
    <?php
    //★伝票ヘッダ情報・ココマデ
    ?>
    <?php if ($requestMode->isModify() && !$requestMode->isReturnOrDiffer() && $requestMode->isEditHeader()): ?>
        <div id="buttonArea" class="flexbox-flex-start">
            <div id="actionUpdateTankaByMaster" class="text-button action-button">
                マスタ単価反映
            </div>
            <?php if ($isShowResetDenpyo): ?>
                <div id="actionResetDenpyo" class="text-button action-button">
                    伝票取消
                </div>
            <?php endif; ?>
            <?php if ($isShowIsanInfo): ?>
                <div id="actionModify_ClearIsan" class="text-button action-button">
                    違算消込
                </div>
                <?= $this->AspitFood->hidden('isIsanClearing', ['val' => '0']) ?>
            <?php endif; ?>
            <div id="buttonDescription">
                （各ボタンの詳細な説明は画面下部に表示）
            </div>
        </div>
    <?php endif; ?>
    <?php
    //★伝票明細情報・ココカラ
    ?>
    <table id="denpyoMeisaiTable"
           class="detail-table <?= $isShowIsanInfo ? 'detail-table-for-isan' : ''; ?>">
        <thead id="denpyoMeisaiHeader"
               data-master-tanka-auto-reflect-kubun="<?= $variableSettingList['masterTankaAutoReflectKubun']; ?>"
               data-exist-hacchu-control="<?= $variableSettingList['existHacchuControl']; ?>"
               data-shime-day="<?= $variableSettingList['shimeDay']; ?>"
               data-sum-hasu-shori="<?= $variableSettingList['sumHasuShori']; ?>"
               data-sum-hasu-digit="<?= $variableSettingList['sumHasuDigit']; ?>"
               data-tax-hasu-shori="<?= $variableSettingList['taxHasuShori']; ?>"
               data-tax-hasu-digit="<?= $variableSettingList['taxHasuDigit']; ?>"
               data-tax-calculate-method="<?= $variableSettingList['taxCalculateMethod']; ?>"
               data-tax-calculate-switch-getsudo="<?= $variableSettingList['taxCalculateSwitchGetsudo']; ?>">
        <tr>
            <td class="criteria-cell-top font-bold">
                伝票食材情報
            </td>
            <?php if (!$requestMode->isModify()): ?>
                <td id="shiiresakiShokuzaiAddContainer" colspan="3">
                    <div id="actionAddRow" class="action-button text-button">
                        追加食材選択
                        <?php $this->addSearchLayerList('shiiresakiShokuzai'); ?>
                        <?= $this->AspitFood->hidden('shiiresakiShokuzai'); ?>
                        <?= $this->AspitFood->hidden('shiiresakiShokuzaiName'); ?>
                    </div>
                </td>
            <?php else: //ダミー ?>
                <td colspan="3"></td>
            <?php endif; ?>
            <td class="table-cell-left font-bold" colspan="99"><?php //可変対応 ?>
                <?php if ($requestMode->isEditMeisai()): ?>
                    <label>
                        <?= $this->AspitFood->checkbox('modifyTanka', [
                            'id'      => 'modifyTanka',
                            'checked' => false
                        ]); ?>単価を修正する
                    </label>
                <?php endif; ?>
            </td>
        </tr>
        <?php
        $softMeritColumnClass = $variableSettingList['isSoftMeritUseful'] ? '' : 'display-none';
        $tenpoColumnClass = $variableSettingList['isShowTenpoColumn'] ? '' : 'display-none';
        ?>
        <tr>
            <td class="shokuzai-name">食材名</td>
            <td class="kikaku">規格</td>
            <td class="shukka-amount">出荷数量</td>
            <td class="tanka-unit-name">出荷単位</td>
            <td class="honbu-tanka">単価</td>
            <td class="honbu-kingaku">金額</td>
            <td class="tenpo-tanka tenpo-column <?= h($tenpoColumnClass); ?>">店舗単価</td>
            <td class="tenpo-kingaku tenpo-column <?= h($tenpoColumnClass); ?>">店舗金額</td>
            <td class="irisu">入数</td>
            <?php if ($requestMode->showShukkaAmountJuchuUnit($meisaiDataList)): ?>
                <td class="shukka-amount-juchu-unit">出荷数量(受注単位)</td>
            <?php endif; ?>
            <td class="juchu">受注数</td>
            <td class="juchu-unit-name">受注単位</td>
            <td class="tax-rate-name">税率区分</td>
            <td class="shokuzai-code">食材ｺｰﾄﾞ</td>
            <td class="remarks">出荷明細備考</td>
            <td class="conduct-date soft-merit-column <?= h($softMeritColumnClass); ?>">実施日</td>
            <td class="provide-time soft-merit-column <?= h($softMeritColumnClass); ?>">提供時間</td>
            <td class="food-type-name soft-merit-column <?= h($softMeritColumnClass); ?>">食種</td>
            <td class="cooking-name soft-merit-column <?= h($softMeritColumnClass); ?>">料理名</td>
            <?php if (Tjf060RequestData::isShowSummaryName($variableSettingList, $requestMode->isModify())): ?>
                <td class="summary-name">摘要名称</td>
            <?php endif; ?>
            <?php if (Tjf060RequestData::isShowSummaryText($variableSettingList, $requestMode->isModify())): ?>
                <td class="summary-text">摘要文言</td>
            <?php endif; ?>
            <?php if (!$requestMode->isModify()): ?>
                <td class="button">行削除</td>
            <?php endif; ?>
        </tr>
        </thead>
        <tbody id="denpyoMeisaiBody">
        <?php foreach ($meisaiDataList as $key => $meisaiData): ?>
            <?php
            $xIdx = $key + 1;
            $shokuzaiNameClass = ($meisaiData['取扱終了日'] !== '9999/99/99' && date_create($meisaiData['取扱終了日']) < date_create($rangeYearList['nouhin']['date'])) ? 'use-end-date-color' : '';
            $isSoubahin = $meisaiData['相場品区分'] === '2';
            $tankaLabelClass = !$isSoubahin && $meisaiData['追加済行ﾌﾗｸﾞ'] ? 'tanka-label' : '';
            $tankaModifyClass = $meisaiData['追加済行ﾌﾗｸﾞ'] ? 'tanka-modify' : '';
            ?>
            <tr id="denpyoMeisaiRow_<?= h($xIdx); ?>" class="denpyo-meisai-row"
                data-add-flag="<?= h($meisaiData['追加済行ﾌﾗｸﾞ']); ?>"
                data-shokuzai-id="<?= h($meisaiData['食材ID']); ?>"
                data-soubahin="<?= h($meisaiData['相場品区分']); ?>"
                data-use-start-date
                data-use-end-date="<?= h($meisaiData['取扱終了日']); ?>"
                data-row-index="<?= h($xIdx); ?>">
                <td class="shokuzai-name <?= h($shokuzaiNameClass); ?>">
                    <span><?= h($meisaiData['業者食材名称']); ?></span>
                    <?= $this->AspitFood->hidden('gyoshaShokuzaiCode_' . $xIdx, ['val' => $meisaiData['業者食材CD'], 'class' => 'update-gyosha-shokuzai-code']); ?>
                    <?= $this->AspitFood->hidden('gyoshaShokuzaiName_' . $xIdx, ['val' => $meisaiData['業者食材名称'], 'class' => 'update-gyosha-shokuzai-name']); ?>
                </td>
                <td class="kikaku">
                    <?= h($meisaiData['規格']); ?>
                </td>
                <td class="shukka-amount">
                    <?php $shukkaAmount = ($requestMode->isModify() && !$requestMode->isReturnOrDiffer() && $meisaiData['数量'] ? number_format($meisaiData['数量'], 3) : ''); ?>
                    <?php if ($requestMode->isEditMeisai()): ?>
                        <?php $attributes = [
                            'val'            => $shukkaAmount,
                            'data-row-index' => $xIdx,
                        ]; ?>
                        <?php if ($this->isPc()): ?>
                            <?=
                            $this->AspitFood->text('shukkaAmount_' . $xIdx, 13, array_merge(
                                ['class' => 'numeric-13 ' . ($meisaiData['追加済行ﾌﾗｸﾞ'] ? '' : 'display-none')],
                                $attributes
                            )); ?>
                        <?php else: ?>
                            <?php /* ソフトウェアキーボード */ ?>
                            <div class="software-keyboard-area <?= $meisaiData['追加済行ﾌﾗｸﾞ'] ? '' : 'display-none'; ?>">
                                <div id="shukkaAmountText_<?= h($xIdx); ?>"
                                     class="number-text shukka-amount-text"><?= h($shukkaAmount); ?></div>
                                <?= $this->AspitFood->hidden('shukkaAmount_' . $xIdx, array_merge(
                                    ['id' => 'shukkaAmount_' . $xIdx],
                                    $attributes
                                )); ?>
                            </div>
                        <?php endif; ?>
                    <?php else: ?>
                        <?= h($shukkaAmount); ?>
                        <?= $this->AspitFood->hidden('shukkaAmount_' . $xIdx, ['val' => $shukkaAmount]); ?>
                    <?php endif; ?>
                </td>
                <td class="tanka-unit-name">
                    <?= h($meisaiData['単価単位名称']); ?>
                </td>
                <td class="honbu-tanka">
                    <div class="label-honbu-tanka">
                        <span><?= h(Tjf060RequestData::formatBaika($meisaiData['単価'])); ?></span>
                    </div>
                    <div class="text-honbu-tanka display-none">
                        <?php $attributes = [
                            'val'                                => Tjf060RequestData::formatBaika($meisaiData['単価']),
                            'data-default-value'                 => Tjf060RequestData::formatBaika($meisaiData['単価']),
                            'data-master-value'                  => Tjf060RequestData::formatBaika($meisaiData['本部売価']),
                            'data-soubahin'                      => $meisaiData['相場品区分'],
                            'data-shokuchi'                      => $meisaiData['諸口区分'],
                            'data-tax'                           => $meisaiData['消費税区分'],
                            'data-tax-rate'                      => $meisaiData['消費税率区分'],
                            'data-honbu-baika-old-kigyo'         => Tjf060RequestData::formatBaika($meisaiData['本部旧売価']),
                            'data-honbu-baika-new-kigyo'         => Tjf060RequestData::formatBaika($meisaiData['本部新売価']),
                            'data-honbu-baika-old-gyosha'        => Tjf060RequestData::formatBaika($meisaiData['業者本部旧売価']),
                            'data-honbu-baika-new-gyosha'        => Tjf060RequestData::formatBaika($meisaiData['業者本部新売価']),
                            'data-honbu-baika-old-kigyo-before'  => Tjf060RequestData::formatBaika($meisaiData['前回本部旧売価']),
                            'data-honbu-baika-new-kigyo-before'  => Tjf060RequestData::formatBaika($meisaiData['前回本部新売価']),
                            'data-honbu-baika-old-gyosha-before' => Tjf060RequestData::formatBaika($meisaiData['業者前回本部旧売価']),
                            'data-honbu-baika-new-gyosha-before' => Tjf060RequestData::formatBaika($meisaiData['業者前回本部新売価']),
                            'data-row-index'                     => $xIdx,
                        ]; ?>
                        <?php if ($this->isPc()): ?>
                            <?= $this->AspitFood->text('textHonbuTanka_' . $xIdx, 12, array_merge(
                                ['class' => 'numeric-12'],
                                $attributes
                            )); ?>
                        <?php else: ?>
                            <?php /* ソフトウェアキーボード */ ?>
                            <div class="software-keyboard-area display-none">
                                <div id="textHonbuTankaText_<?= h($xIdx) ?>"
                                     class="number-text text-honbu-tanka-text"><?= h(Tjf060RequestData::formatBaika($meisaiData['単価'])) ?></div>
                                <?= $this->AspitFood->hidden('textHonbuTanka_' . $xIdx, array_merge(
                                    ['id' => 'textHonbuTanka_' . $xIdx],
                                    $attributes
                                )); ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="invoice-honbu-tanka">
                        <span></span>
                    </div>
                </td>
                <td class="honbu-kingaku">
                    <span><?= h($meisaiData['金額']); ?></span>
                </td>
                <td class="tenpo-tanka tenpo-column <?= h($tenpoColumnClass); ?>">
                    <div class="label-tenpo-tanka">
                        <span><?= h(Tjf060RequestData::formatBaika($meisaiData['店舗単価'])); ?></span>
                    </div>
                    <div class="text-tenpo-tanka display-none">
                        <?php $attributes = [
                            'val'                                  => Tjf060RequestData::formatBaika($meisaiData['店舗単価']),
                            'data-default-value'                   => Tjf060RequestData::formatBaika($meisaiData['店舗単価']),
                            'data-master-value'                    => Tjf060RequestData::formatBaika($meisaiData['店舗売価']),
                            'data-shiire-value'                    => Tjf060RequestData::formatBaika($meisaiData['仕入単価']),
                            'data-soubahin'                        => $meisaiData['相場品区分'],
                            'data-tenpo-tanka-kubun-old-kigyo'     => $meisaiData['店舗旧単価適用区分'],
                            'data-tenpo-tanka-kubun-new-kigyo'     => $meisaiData['店舗新単価適用区分'],
                            'data-tenpo-tanka-kubun-old-gyosha'    => $meisaiData['業者店舗旧単価適用区分'],
                            'data-tenpo-tanka-kubun-new-gyosha'    => $meisaiData['業者店舗新単価適用区分'],
                            'data-tenpo-baika-old-kigyo'           => Tjf060RequestData::formatBaika($meisaiData['元店舗旧売価']),
                            'data-tenpo-baika-new-kigyo'           => Tjf060RequestData::formatBaika($meisaiData['元店舗新売価']),
                            'data-tenpo-baika-old-gyosha'          => Tjf060RequestData::formatBaika($meisaiData['業者店舗旧売価']),
                            'data-tenpo-baika-new-gyosha'          => Tjf060RequestData::formatBaika($meisaiData['業者店舗新売価']),
                            'data-tenpo-baika-old-kigyo-before'    => Tjf060RequestData::formatBaika($meisaiData['前回店舗旧売価']),
                            'data-tenpo-baika-new-kigyo-before'    => Tjf060RequestData::formatBaika($meisaiData['前回店舗新売価']),
                            'data-tenpo-baika-old-gyosha-before'   => Tjf060RequestData::formatBaika($meisaiData['業者前回店舗旧売価']),
                            'data-tenpo-baika-new-gyosha-before'   => Tjf060RequestData::formatBaika($meisaiData['業者前回店舗新売価']),
                            'data-use-vm-tanka'                    => $meisaiData['VM単価の使用判断'],
                            'data-up-rate'                         => $meisaiData['UP率'],
                            'data-up-kingaku'                      => $meisaiData['UP額'],
                            'data-hasu-method'                     => $meisaiData['端数処理区分'],
                            'data-hasu-digit'                      => $meisaiData['端数桁数'],
                            'data-tenpo-baika-for-calculate'       => Tjf060RequestData::formatBaika($meisaiData['店舗売価_本部単価連動用']),
                            'data-tenpo-tanka-kubun-for-calculate' => $meisaiData['店舗単価適用区分_本部単価連動用'],
                            'data-row-index'                       => $xIdx,
                        ]; ?>
                        <?php if ($this->isPc()): ?>
                            <?= $this->AspitFood->text('textTenpoTanka_' . $xIdx, 12, array_merge(
                                ['class' => 'numeric-12'],
                                $attributes
                            )); ?>
                        <?php else: ?>
                            <?php /* ソフトウェアキーボード */ ?>
                            <div class="software-keyboard-area display-none">
                                <div id="textTenpoTankaText_<?= h($xIdx) ?>"
                                     class="number-text text-tenpo-tanka-text"><?= h(Tjf060RequestData::formatBaika($meisaiData['店舗単価'])) ?></div>
                                <?= $this->AspitFood->hidden('textTenpoTanka_' . $xIdx, array_merge(
                                    ['id' => 'textTenpoTanka_' . $xIdx],
                                    $attributes
                                )); ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="invoice-tenpo-tanka">
                        <span></span>
                    </div>
                </td>
                <td class="tenpo-kingaku tenpo-column <?= h($tenpoColumnClass); ?>">
                    <span><?= h($meisaiData['店舗金額']); ?></span>
                </td>
                <td class="irisu">
                    <?= h($meisaiData['発注入数'] > '' ? (float)$meisaiData['発注入数'] : ''); /* nullの場合も空欄表示。 */ ?>
                </td>
                <?php if ($requestMode->showShukkaAmountJuchuUnit($meisaiDataList)): ?>
                    <td class="shukka-amount-juchu-unit">
                        <?php $shukkaAmountJuchuUnit = ($requestMode->isModify() && !$requestMode->isReturnOrDiffer() && $meisaiData['数量_受注単位'] != 0 ? number_format($meisaiData['数量_受注単位'], 3) : ''); ?>
                        <?php $attributes = [
                            'val'                 => $shukkaAmountJuchuUnit,
                            'data-irisu'          => $meisaiData['発注入数'],
                            'data-decimal-hacchu' => $meisaiData['小数発注'],
                            'data-row-index'      => $xIdx,
                        ]; ?>
                        <?php if ($this->isPc()): ?>
                            <?=
                            $this->AspitFood->text('shukkaAmountJuchuUnit_' . $xIdx, 13, array_merge(
                                ['class' => 'numeric-13 ' . ($meisaiData['追加済行ﾌﾗｸﾞ'] && $meisaiData['発注入数'] != 1 ? '' : 'display-none')],
                                $attributes
                            )); ?>
                        <?php else: ?>
                            <?php /* ソフトウェアキーボード */ ?>
                            <div
                                class="software-keyboard-area <?= ($meisaiData['追加済行ﾌﾗｸﾞ'] && $meisaiData['発注入数'] != 1 ? '' : 'display-none') ?>">
                                <div id="shukkaAmountJuchuUnitText_<?= h($xIdx); ?>"
                                     class="number-text shukka-amount-juchu-unit-text"><?= h($shukkaAmountJuchuUnit); ?></div>
                                <?= $this->AspitFood->hidden('shukkaAmountJuchuUnit_' . $xIdx, array_merge(
                                    ['id' => 'shukkaAmountJuchuUnit_' . $xIdx],
                                    $attributes
                                )); ?>
                            </div>
                        <?php endif; ?>
                    </td>
                <?php endif; ?>
                <td class="juchu">
                    <?= h($meisaiData['発注数量'] !== '' ? (float)$meisaiData['発注数量'] : ''); ?>
                </td>
                <td class="juchu-unit-name">
                    <?= h($meisaiData['発注単位名称']); ?>
                </td>
                <td class="tax-rate-name">
                    <?= h($meisaiData['消費税率区分名称']); ?>
                </td>
                <td class="shokuzai-code">
                    <?= h($meisaiData['業者食材CD']); ?>
                </td>
                <?php if ($requestMode->isEditHeader()): ?>
                    <td class="remarks <?= ($meisaiData['伝票明細入力対象区分'] === DenpyoMeisaiInputTargetKubun::REQUIRED && $meisaiData['明細備考'] === '' ? ' table-cell-error' : ''); ?>">
                        <?= $this->AspitFood->text('meisai_remarks_' . $xIdx, 20, [
                            'class'          => 'width-full ' . ($meisaiData['伝票明細入力対象区分'] > DenpyoMeisaiInputTargetKubun::NOT_TARGET ? '' : 'display-none'),
                            'val'            => $meisaiData['明細備考'],
                            'data-required'  => ($meisaiData['伝票明細入力対象区分'] === DenpyoMeisaiInputTargetKubun::REQUIRED ? 1 : 0),
                            'data-row-index' => $key,
                        ]); ?>
                        <span class="<?= ($meisaiData['伝票明細入力対象区分'] > DenpyoMeisaiInputTargetKubun::NOT_TARGET ? 'display-none' : ''); ?>">
                        <?= h($meisaiData['明細備考']) ?>
                        </span>
                    </td>
                <?php else: //ダミー ?>
                    <td class="remarks">
                        <?= h($meisaiData['明細備考']); ?>
                        <?= $this->AspitFood->hidden('meisai_remarks_' . $xIdx, ['val' => $meisaiData['明細備考']]) ?>
                    </td>
                <?php endif; ?>
                <td class="conduct-date soft-merit-column <?= h($softMeritColumnClass); ?>">
                    <?php $fieldPrefix = 'conductDate_' . $xIdx; ?>
                    <?php if ($requestMode->isModify()): ?>
                        <?= ($meisaiData['実施日'] > '' ? date_create($meisaiData['実施日'])->format('m/d') : ''); ?>
                        <?= $this->AspitFood->hidden($fieldPrefix, ['val' => $meisaiData['実施日']]); ?>
                    <?php elseif ($requestMode->meisaiKeepFlag()): ?>
                        <div class="conduct-date-calender <?= ($meisaiData['追加済行ﾌﾗｸﾞ'] === '1' ? '' : 'display-none'); ?>"
                             data-field-prefix="<?= h($fieldPrefix); ?>">
                            <span
                                id="<?= h($fieldPrefix) ?>_MD"><?= (($meisaiData['実施日'] ?: '') > '' ? date_create($meisaiData['実施日'])->format('m/d') : ''); ?></span>
                            <?= $this->AspitFood->hiddenNengappi($fieldPrefix, $meisaiData['実施日'] ?: ''); ?>
                        </div>
                    <?php else: ?>
                        <?php /* 実施日カレンダー　ラベルのMM/DD形式 */
                        $conductDate = date_create('today')->format(DateTimeUtility::DATE);
                        ?>
                        <div class="conduct-date-calender display-none" data-field-prefix="<?= h($fieldPrefix); ?>">
                            <span id="<?= h($fieldPrefix) ?>_MD"><?= h(date_create($conductDate)->format('m/d')); ?></span>
                            <?= $this->AspitFood->hiddenNengappi($fieldPrefix, $conductDate); ?>
                        </div>
                    <?php endif; ?>
                </td>
                <td class="provide-time soft-merit-column <?= h($softMeritColumnClass); ?>">
                    <?php if ($requestMode->isModify()): ?>
                        <?= h($meisaiData['提供時間名称']); ?>
                        <?= $this->AspitFood->hidden('provideTime_' . $xIdx, ['val' => $meisaiData['提供時間CD']]); ?>
                    <?php elseif ($requestMode->meisaiKeepFlag()): ?>
                        <?= $this->AspitFood->select('provideTime_' . $xIdx, $variableSettingList['provideTimeList'], ['class' => $meisaiData['追加済行ﾌﾗｸﾞ'] === '1' ? 'width-full' : 'width-full display-none', 'val' => $meisaiData['提供時間CD']]); ?>
                    <?php else: ?>
                        <?= $this->AspitFood->select('provideTime_' . $xIdx, $variableSettingList['provideTimeList'], ['class' => 'width-full display-none']); ?>
                    <?php endif; ?>
                </td>
                <td class="food-type-name soft-merit-column <?= h($softMeritColumnClass); ?>">
                    <?php if ($requestMode->isModify()): ?>
                        <?= h($meisaiData['食種名']); ?>
                        <?= $this->AspitFood->hidden('foodTypeName_' . $xIdx, ['val' => $meisaiData['食種名']]); ?>
                    <?php elseif ($requestMode->meisaiKeepFlag()): ?>
                        <?= $this->AspitFood->text('foodTypeName_' . $xIdx, 30, ['class' => $meisaiData['追加済行ﾌﾗｸﾞ'] === '1' ? 'width-full' : 'width-full display-none', 'val' => $meisaiData['食種名']]); ?>
                    <?php else: ?>
                        <?= $this->AspitFood->text('foodTypeName_' . $xIdx, 30, ['class' => 'width-full display-none']); ?>
                    <?php endif; ?>
                </td>
                <td class="cooking-name soft-merit-column <?= h($softMeritColumnClass); ?>">
                    <?php if ($requestMode->isModify()): ?>
                        <?= h($meisaiData['料理名']); ?>
                        <?= $this->AspitFood->hidden('cookingName_' . $xIdx, ['val' => $meisaiData['料理名']]); ?>
                    <?php elseif ($requestMode->meisaiKeepFlag()): ?>
                        <?= $this->AspitFood->text('cookingName_' . $xIdx, 60, ['class' => $meisaiData['追加済行ﾌﾗｸﾞ'] === '1' ? 'width-full' : 'width-full display-none', 'val' => $meisaiData['料理名']]); ?>
                    <?php else: ?>
                        <?= $this->AspitFood->text('cookingName_' . $xIdx, 60, ['class' => 'width-full display-none']); ?>
                    <?php endif; ?>
                </td>
                <?php if (Tjf060RequestData::isShowSummaryName($variableSettingList, $requestMode->isModify())): ?>
                    <td class="summary-name">
                        <?= h($meisaiData['摘要名称']); ?>
                    </td>
                <?php endif; ?>
                <?php if (Tjf060RequestData::isShowSummaryText($variableSettingList, $requestMode->isModify())): ?>
                    <td class="summary-text">
                        <?= h($meisaiData['摘要文言']); ?>
                    </td>
                <?php endif; ?>
                <?php if (!$requestMode->isModify()): ?>
                    <td class="button">
                        <div class="text-button action-button action-delete-row" data-row-index="<?= h($xIdx) ?>">
                            行削除
                        </div>
                    </td>
                <?php endif; ?>
            </tr>
            <?php if ($isShowIsanInfo): /* ▼▼▼　違算行 ▼▼▼　*/ ?>
                <tr class="display-none <?= $meisaiData['追加済行ﾌﾗｸﾞ'] ? 'isan-info-meisai-row' : ''; ?>"
                    data-tax="<?= $meisaiData['仕入_消費税区分']; ?>"
                    data-tax-rate="<?= $meisaiData['仕入_消費税率区分']; ?>">
                    <td class="shokuzai-name">
                        <?php if ($meisaiData['仕入_消費税区分'] !== $meisaiData['売上_消費税区分'] || $meisaiData['仕入_消費税率区分'] !== $meisaiData['売上_消費税率区分']): ?>
                            <span class="isan-info-difference">消費税設定に差異があります</span>
                        <?php endif; ?>
                    </td>
                    <td></td>
                    <td class="shukka-amount">
                        <span class="<?= $getIsanInfoClass($meisaiData['仕入_仕入数量'], $meisaiData['数量']); ?>">
                        <?= $meisaiData['仕入_仕入数量'] !== '' ? number_format($meisaiData['仕入_仕入数量'], 3) : ''; ?>
                        </span>
                    </td>
                    <td></td>
                    <td class="honbu-tanka">
                        <span class="<?= $getIsanInfoClass($meisaiData['仕入_仕入単価'], $meisaiData['単価']); ?>">
                        <?= Tjf060RequestData::formatBaika($meisaiData['仕入_仕入単価']); ?>
                        </span>
                    </td>
                    <td class="honbu-kingaku">
                        <span class="<?= $getIsanInfoClass($meisaiData['仕入_仕入金額'], $meisaiData['金額']); ?>">
                        <?= $meisaiData['仕入_仕入金額'] !== '' ? number_format($meisaiData['仕入_仕入金額']) : ''; ?>
                        </span>
                    </td>
                    <td class="tenpo-tanka <?= h($tenpoColumnClass); ?>">
                        <span class="<?= $getIsanInfoClass($meisaiData['仕入_店舗仕入単価'], $meisaiData['店舗単価']); ?>">
                        <?= Tjf060RequestData::formatBaika($meisaiData['仕入_店舗仕入単価']); ?>
                        </span>
                    </td>
                    <td class="tenpo-kingaku <?= h($tenpoColumnClass); ?>">
                        <span class="<?= $getIsanInfoClass($meisaiData['仕入_店舗仕入金額'], $meisaiData['店舗金額']); ?>">
                        <?= $meisaiData['仕入_店舗仕入金額'] !== '' ? number_format($meisaiData['仕入_店舗仕入金額']) : ''; ?>
                        </span>
                    </td>
                    <td></td>
                    <?php if ($requestMode->showShukkaAmountJuchuUnit($meisaiDataList)): ?>
                        <td></td>
                    <?php endif; ?>
                    <td></td>
                    <td></td>
                    <td></td>
                    <td></td>
                    <td></td>
                    <td class="conduct-date <?= h($softMeritColumnClass); ?>">
                        <span class="<?= $getIsanInfoClass($meisaiData['仕入_実施日'], $meisaiData['実施日']); ?>">
                        <?= ($meisaiData['仕入_実施日'] > '' ? date_create($meisaiData['仕入_実施日'])->format('m/d') : ''); ?>
                        </span>
                    </td>
                    <td class="provide-time <?= h($softMeritColumnClass); ?>">
                        <span class="<?= $getIsanInfoClass($meisaiData['仕入_提供時間CD'], $meisaiData['提供時間CD']); ?>">
                        <?= $meisaiData['仕入_提供時間名称']; ?>
                        </span>
                    </td>
                    <td class="food-type-name <?= h($softMeritColumnClass); ?>">
                        <span class="<?= $getIsanInfoClass($meisaiData['仕入_食種名'], $meisaiData['食種名']); ?>">
                            <?= $meisaiData['仕入_食種名']; ?>
                            </span>
                    </td>
                    <td class="cooking-name <?= h($softMeritColumnClass); ?>">
                        <span class="<?= $getIsanInfoClass($meisaiData['仕入_料理名'], $meisaiData['料理名']); ?>">
                        <?= $meisaiData['仕入_料理名']; ?>
                        </span>
                    </td>
                    <?php if (Tjf060RequestData::isShowSummaryName($variableSettingList, $requestMode->isModify())): ?>
                        <td></td>
                    <?php endif; ?>
                    <?php if (Tjf060RequestData::isShowSummaryText($variableSettingList, $requestMode->isModify())): ?>
                        <td></td>
                    <?php endif; ?>
                    <?php if (!$requestMode->isModify()): ?>
                        <td></td>
                    <?php endif; ?>
                </tr>
            <?php endif; ?>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php
    //★伝票明細情報・ココマデ
    ?>
    <div id="descriptionArea">
        <?php if ($requestMode->isModify() && !$requestMode->isReturnOrDiffer() && $requestMode->isEditHeader()): ?>
            <div class="flexbox-flex-start">
                <span class="column">マスタ単価反映</span>
                <span class="separator">：</span>
                <span class="detail">選択食材の単価情報を企業で承認された単価で反映します</span>
            </div>
            <?php if ($isShowResetDenpyo): ?>
                <div class="flexbox-flex-start">
                    <span class="column">伝票取消</span>
                    <span class="separator">：</span>
                    <span class="detail">出荷数量を0にします(※伝票の削除はできないため、数量0にて伝票を更新します(確定押下)</span>
                </div>
            <?php endif; ?>
            <?php if ($isShowIsanInfo): ?>
                <div class="flexbox-flex-start">
                    <span class="column">違算消込</span>
                    <span class="separator">：</span>
                    <span class="detail">企業にて検品された伝票情報で上書きします</span>
                </div>
            <?php endif; ?>
        <?php endif; ?>
        <?php if ($requestMode->showCommandGotoTjf060_DifferDenpyo()): ?>
            <div class="flexbox-flex-start">
                <span class="column">差分伝票登録</span>
                <span class="separator">：</span>
                <span class="detail">追加など変更があった場合に差分の伝票を作成します</span>
            </div>
        <?php endif; ?>
        <?php if ($requestMode->showCommandGotoTjf060_HenpinDenpyo()): ?>
            <div class="flexbox-flex-start">
                <span class="column">返品伝票登録</span>
                <span class="separator">：</span>
                <span class="detail">赤伝票の作成を行います</span>
            </div>
        <?php endif; ?>
        <div class="flexbox-flex-start">
            <div class="denpyo-sample use-end-date-color"></div>
            <span class="separator">：</span>
            <span class="detail">納品日時点で取扱が終了している食材です</span>
        </div>
    </div>

    <?php /* ▽遷移元画面からの引継値 */ ?>
    <?= $this->AspitFood->hidden('motoProgramId', ['val' => $requestMode->motoProgramId()]); ?>
    <?= $this->AspitFood->hidden('isModify', ['val' => $requestMode->isModify()]); ?>
    <?= $this->AspitFood->hidden('denpyoKubun', ['val' => $requestMode->denpyoKubun()]); ?>
    <?= $this->AspitFood->hidden('denpyoNumber', ['val' => $requestMode->denpyoNumber()]); ?>
    <?php /* ▽画面操作で変動することがない固定値 */ ?>
    <?= $this->AspitFood->hidden('hacchuNouhinNumber', ['val' => $headerData['発注書兼納品書番号']]) ?>
    <?= $this->AspitFood->hidden('hacchuNumber', ['val' => $headerData['発注NO']]) ?>
    <?= $this->AspitFood->hidden('updateDateTime_backup', ['val' => $headerData['更新日付']]) ?>
    <?= $this->AspitFood->hidden('uriageDateLabel', ['val' => $fixedSettingList['replaceUriageDate']]) ?>
    <?= $this->AspitFood->hidden('hiddenMotoDenpyoNumber', ['val' => $requestMode->isReturnOrDiffer() ? $requestMode->motoDenpyoNumber() : $headerData['元企業伝票番号']]) ?>
    <?= $this->AspitFood->hidden('requireTohoAdditionalInformation', ['val' => $isChoai || $showChoaiSaki || $showDenpyoType ? 1 : 0]) ?>
</div>
<?= $this->AspitFood->formEnd(); ?>
<?php $this->end(); /*▲▲▲ メインコンテンツの終了 ▲▲▲*/ ?>

<?php /*▼▼▼ メッセージコンテンツ部分 ▼▼▼*/ ?>
<div id="messageContainer" class="display-none">
    <div class="flexbox-center">
        <span id="messageText" class="notice-message"></span>
    </div>
    <div id="continueButtonContainer" class="display-none">
        <div class="flexbox-center">
            <div id="actionGotoTjf060_ModifyDenpyo" class="continue-button text-button">修正を行う</div>
            <div id="actionPreviewPdf" class="continue-button text-button">納品明細書を出力する</div>
            <div id="actionGotoTjf060_UriageDenpyoContinue" class="continue-button text-button">続けて新規伝票登録を行う</div>
            <div id="actionGotoTjf060_UriageMeisaiContinue" class="continue-button text-button">明細を保持して新規伝票登録を行う</div>
            <?php if ($requestMode->showActionGoBack()): ?>
                <div id="actionGoBack" class="continue-button text-button">一覧に戻る</div>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php /*▲▲▲ メッセージコンテンツ部分 ▲▲▲*/ ?>

<?php /*▼▼▼ 以降はform定義など ▼▼▼*/ ?>
<?php /*▼▼▼ Tjf040遷移画面用フォーム ▼▼▼*/ ?>
<?= $this->AspitFood->formCreate(NULL, ['id' => 'gotoTjf040Form', 'type' => 'post', 'url' => $this->Url->build(['controller' => 'tjf040', 'prefix' => 'food/juchu', '_base' => false])]); ?>
<input type="hidden" name="isChoai" value="<?= $isChoai ? 1 : 0; ?>">
<?= $this->AspitFood->formEnd(); ?>
<?php /*▲▲▲ Tjf040遷移画面用フォーム ▲▲▲*/ ?>
<?php /*▼▼▼ Tjf050遷移画面用フォーム ▼▼▼*/ ?>
<?= $this->AspitFood->formCreate(NULL, ['id' => 'gotoTjf050Form', 'type' => 'post', 'url' => $this->Url->build(['controller' => 'tjf050', 'prefix' => 'food/juchu', '_base' => false])]); ?>
<input type="hidden" name="isChoai" value="<?= $isChoai ? 1 : 0; ?>">
<?= $this->AspitFood->formEnd(); ?>
<?php /*▲▲▲ Tjf050遷移画面用フォーム ▲▲▲*/ ?>
<?php /*▼▼▼ Tjf060遷移画面用フォーム ▼▼▼*/ ?>
<?= $this->AspitFood->formCreate(NULL, ['id' => 'gotoTjf060Form', 'type' => 'post', 'url' => $this->Url->build(['controller' => 'tjf060', 'prefix' => 'food/juchu', '_base' => false])]); ?>
<input type="hidden" name="motoProgramId" value="<?= h($requestMode->motoProgramId()); ?>">
<input type="hidden" name="isModify" value="<?= h($requestMode->isModify()); ?>">
<input type="hidden" name="kigyoCode" value="<?= h($requestMode->kigyoCode()); ?>">
<input type="hidden" name="shiiresakiCode" value="<?= h($requestMode->shiiresakiCode()); ?>">
<input type="hidden" name="denpyoNumber" value="<?= h($requestMode->denpyoNumber()); ?>">
<input type="hidden" name="denpyoKubun" value="">
<input type="hidden" name="motoDenpyoNumber" value="">
<input type="hidden" name="popup" value="<?= h($requestMode->popup()); ?>">
<input type="hidden" name="nouhinDate" value="<?= h($requestMode->nouhinDate()); ?>">
<input type="hidden" name="uriageDate" value="<?= h($requestMode->uriageDate()); ?>">
<input type="hidden" name="pickingDate" value="<?= h($requestMode->pickingDate()); ?>">
<input type="hidden" name="usefulDate" value="<?= h($requestMode->usefulDate()); ?>">
<input type="hidden" name="tenpoCode" value="<?= h($requestMode->tenpoCode()); ?>">
<input type="hidden" name="bumonCode" value="<?= h($requestMode->bumonCode()); ?>">
<input type="hidden" name="kamokuCode" value="<?= h($requestMode->kamokuCode()); ?>">
<input type="hidden" name="shiiresakiDeliveryPatternCode"
       value="<?= h($requestMode->shiiresakiDeliveryPatternCode()); ?>">
<input type="hidden" name="paymentKubun" value="">
<input type="hidden" name="oldTaxRateFlag" value="">
<input type="hidden" name="tempMotoProgramId" value="<?= h($requestMode->tempMotoProgramId()); ?>">
<input type="hidden" name="eigyoshoCode" value="-1">
<input type="hidden" name="denpyoType" value="<?= DenpyoShubetsu::NORMAL; ?>">
<input type="hidden" name="directDelivery" value="">
<input type="hidden" name="juchuShiiresakiCode" value="0">
<input type="hidden" name="juchuEigyoshoCode" value="-1">
<input type="hidden" name="isChoai" value="<?= $isChoai ? 1 : 0; ?>">
<input type="hidden" name="choaiSakiCode" value="<?= h($requestMode->choaiSakiCode()); ?>">
<input type="hidden" name="meisaiKeepFlag" value="<?= h($requestMode->meisaiKeepFlag()); ?>">
<?= $this->AspitFood->formEnd(); ?>
<?php /*▲▲▲ Tjf060遷移画面用フォーム ▲▲▲*/ ?>
<?php /*▼▼▼ Tmfk20ポップアップ画面用フォーム ▼▼▼*/ ?>
<?= $this->AspitFood->formCreate(NULL, ['id' => 'openTmfk20Form', 'type' => 'post', 'target' => 'windowTmfk20', 'url' => AspitPath::getBaseUrlOfAsp() . '/food/tm_order/tmfk20/default.asp']); ?>
<input type="hidden" name="hidStartMode" value="2">
<input type="hidden" name="isChoai" value="<?= $isChoai ? 1 : 0; ?>">
<?= $this->AspitFood->formEnd(); ?>
<?php /*▲▲▲ Tmfk20ポップアップ画面用フォーム ▲▲▲*/ ?>

<?php /* 消費税計算用JSの追加 */ ?>
<?php $this->addModuleJsList('Juchu', 'Calculator'); ?>
