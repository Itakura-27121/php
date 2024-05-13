<?php
//インポート
use App\Common\Enum\ExtJsLib;
use App\Common\Enum\Food\CodeMethod;
use App\Common\Enum\Food\ExistsFilter;
use App\Common\Enum\Food\Juchu\DenpyoShubetsu;
use App\Common\Enum\Food\NameMethod;
use App\Common\Enum\PageLimit;
use App\Common\Utility\AspitPath;
use App\Common\Utility\DateTimeUtility;
use App\View\AspitFoodView;

/**
 * 「未出荷一覧」の未出荷一覧初期表示のCTPファイル。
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
 * @var bool          $isChoai
 * ・コントローラーで設定したView変数
 * @var array         $searchFormData
 * @var array         $settingList
 * @var string        $minYear
 * @var string        $maxYear
 * @version Rev 19.3.25  No.18_015 軽減税率対応 s-57 新規作成(ロジック未実装) by 白水
 * @version Rev 19.3.25  No.18_015 軽減税率対応 s-57 コードレビュー修正 by 吉村
 * @version Rev 19.3.25  No.18_015 軽減税率対応(s-57) ロジック実装　by 川村
 * @version Rev 23.5.12 V2A9-488トーホー様買掛システム（1次フェーズ）（s-1190） by 中間
 * @version Rev 23.12.28 V2A9-861 トーホー様買掛システム（2次フェーズ）（s-1263） by 松本
 * @version Rev 24.4.5  V2A9-1037 Fullstar 、チャットBOT埋め込み対応の件(help-11339) by 阿部
 */

//ヘッダ固定のため、fixed_midashi.jsを利用
$this->addExtJsLib(ExtJsLib::FIXED_MIDASHI);
?>

<?php $this->start('commandListLeft'); /*▼▼▼ コマンドリスト（左側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（左側）-->
<?php $this->end(); /*▲▲▲ コマンドリスト（左側）の終了 ▲▲▲*/ ?>

<?php $this->start('commandListRight'); /*▼▼▼ コマンドリスト（右側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（右側）-->
<?php if (!$settingList['isKigyo'] && !$isChoai): ?>
    <li id="commandGotoTjr080" class="text-button command-button display-none">納品<br/>明細書</li>
<?php endif; ?>
<li id="commandGotoTjf060UriageDenpyo" class="text-button command-button display-none">売上伝票<br/>登録</li>
<li id="commandGotoTjf060HenpinDenpyo" class="text-button command-button display-none">返品伝票<br/>登録</li>
<li id="commandUpdateShukkaFixed" class="text-button command-button command-important display-none">出荷確定</li>
<li id="commandUpdateTankaByMaster" class="text-button command-button command-important display-none">ﾏｽﾀ単価<br/>反映</li>
<?php if ($isPopup): ?>
    <li id="commandWindowClose" class="text-button command-button">閉じる</li>
<?php else: ?>
    <?php if ($urlOfBackToMenu): ?>
        <li id="commandBackToMenu" class="text-button command-button">メニュー<br/>に戻る</li>
    <?php else: ?>
        <li id="commandBackToTop" class="text-button command-button">ＴＯＰ<br/>に戻る</li>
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
    <table id="criteriaTable" class="criteria-table">
        <tr>
            <td class="criteria-cell-label">
                表示件数
            </td>
            <td class="cell-criteria-field">
                <?= $this->AspitFood->numberselect('pageLimit', PageLimit::getValueList(), ['val' => h($searchFormData['pageLimit'])]); ?>
                件
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                日付指定
            </td>
            <td>
                <?php
                $searchDateMethodList = [
                    ExistsFilter::NOT_EXISTS => '指定無し',
                    '1'                      => '受注日指定',
                    '2'                      => $settingList['replaceNouhinDate'] . '指定',
                ];
                if ($settingList['existPickingDate']) {
                    $searchDateMethodList += ['3' => 'ピッキング日指定'];
                }
                ?>
                <?= $this->AspitFood->radio('searchDateMethod', $searchDateMethodList, ['val' => h($searchFormData['searchDateMethod'])]); ?>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                <span id="unspecifiedLabel">指定無し</span>
                <span id="juchuDateLabel" class="display-none">受注日</span>
                <span id="nouhinDateLabel" class="display-none"><?= h($settingList['replaceNouhinDate']); ?></span>
                <?php if ($settingList['existPickingDate']): ?>
                    <span id="pickingDateLabel" class="display-none">ピッキング日</span>
                <?php endif; ?>
            </td>
            <td>
                <?= $this->AspitFood->nengappi('dateBaseDate', $minYear, $maxYear, $searchFormData['dateBaseDate'], ['unlimitedYear' => $isAspit, 'disabled' => true]); ?>
            </td>
        </tr>
        <?php if ($settingList['isKigyo']): ?>
            <tr>
                <td class="criteria-cell-label-search" id="shiiresakiSearchContainer">
                    仕入先<?= $this->AspitFood->loupeIcon(); ?>
                    <?php $this->addSearchLayerList('shiiresaki'); ?>
                </td>
                <td>
                    <?= $this->AspitFood->select('shiiresaki', [], ['class' => 'width-full', 'multiple' => false]) ?>
                </td>
            </tr>
        <?php else: ?>
            <?php if ($settingList['existAllEigyoshoControlFlg']): ?>
                <tr>
                    <td class="criteria-cell-label-search" id="idEigyoshoSearch">
                        営業所名<?= $this->AspitFood->loupeIcon(); ?>
                        <?php $this->addSearchLayerList('eigyosho'); ?>
                    </td>
                    <td>
                        <?= $this->AspitFood->select('eigyosho', [], ['class' => 'width-full', 'multiple' => false]); ?>
                    </td>
                </tr>
            <?php endif ?>
            <tr>
                <td class="criteria-cell-label-search" id="idKigyoSearch">
                    企業名<?= $this->AspitFood->loupeIcon(); ?>
                    <?php $this->addSearchLayerList('kigyo'); ?>
                </td>
                <td>
                    <?= $this->AspitFood->select('kigyo', [], ['class' => 'width-full', 'multiple' => false]); ?>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label-search" id="idTenpoSearch">
                    店舗名<?= $this->AspitFood->loupeIcon(); ?>
                    <?php $this->addSearchLayerList('tenpo'); ?>
                </td>
                <td>
                    <?= $this->AspitFood->select('tenpo', [], ['class' => 'width-full', 'multiple' => false]); ?>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    科目名
                </td>
                <td>
                    <?= $this->AspitFood->select('kamoku', [], ['class' => 'width-full', 'multiple' => false]); ?>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    配送パターン名
                </td>
                <td>
                    <?= $this->AspitFood->select('shiiresakiDeliveryPattern', [], ['class' => 'width-full', 'multiple' => false]); ?>
                </td>
            </tr>
        <?php endif; ?>
        <tr>
            <td class="criteria-cell-label">
                伝票番号
            </td>
            <td>
                <div class="flexbox-flex-start">
                    <div id="denpyoNoRangeArea">
                        <?= $this->AspitFood->text('denpyoNoFrom', 8, ['class' => 'numeric-8']); ?>
                        ～
                        <?= $this->AspitFood->text('denpyoNoTo', 8, ['class' => 'numeric-8', 'disabled' => true]); ?>
                    </div>
                    <div id="denpyoNoListArea" class="display-none">
                        <?= $this->AspitFood->textarea('denpyoNoList', 5, []); ?>
                    </div>
                    <div id="denpyoNoMethodArea">
                        <?= $this->AspitFood->radio('denpyoNoMethod', CodeMethod::getSpecifiedList([CodeMethod::VALUE, CodeMethod::MULTIPLE, CodeMethod::RANGE]), ['val' => $searchFormData['denpyoNoMethod']]); ?>
                    </div>
                    <div id="actionSearchOneDenpyo" class="text-button command-button">
                        １伝票を表示する
                    </div>
                </div>
            </td>
        </tr>
        <?php if ($settingList['existHacchuNoDesignation']): ?>
            <tr>
                <td class="criteria-cell-label">
                    発注NO
                </td>
                <td>
                    <div class="flexbox-flex-start">
                        <div id="hacchuNoRangeArea">
                            <?= $this->AspitFood->text('hacchuNoFrom', 6, ['class' => 'numeric-6']); ?>
                            ～
                            <?= $this->AspitFood->text('hacchuNoTo', 6, ['class' => 'numeric-6', 'disabled' => true]); ?>
                        </div>
                        <div id="hacchuNoListArea" class="display-none">
                            <?= $this->AspitFood->textarea('hacchuNoList', 5, []); ?>
                        </div>
                        <div id="hacchuNoMethodArea">
                            <?= $this->AspitFood->radio('hacchuNoMethod', CodeMethod::getSpecifiedList([CodeMethod::VALUE, CodeMethod::MULTIPLE, CodeMethod::RANGE]), ['val' => $searchFormData['hacchuNoMethod']]); ?>
                        </div>
                    </div>
                </td>
            </tr>
        <?php endif; ?>
        <?php if ($settingList['existUseSoftMerit']): ?>
            <tr>
                <td class="criteria-cell-label">
                    発注書兼納品書No.
                </td>
                <td>
                    <div class="flexbox-flex-start">
                        <div id="hacchuNouhinNoRangeArea">
                            <?= $this->AspitFood->text('hacchuNouhinNo', 12, ['class' => 'numeric-12']); ?>
                        </div>
                        <div id="hacchuNouhinNoListArea" class="display-none">
                            <?= $this->AspitFood->textarea('hacchuNouhinNoList', 5, []); ?>
                        </div>
                        <div id="hacchuNouhinNoMethodArea">
                            <?= $this->AspitFood->radio('hacchuNouhinNoMethod', CodeMethod::getSpecifiedList([CodeMethod::VALUE, CodeMethod::MULTIPLE]), ['val' => $searchFormData['hacchuNouhinNoMethod']]); ?>
                        </div>
                    </div>
                </td>
            </tr>
        <?php endif; ?>
        <?php if ($settingList['existDenpyoShubetsu']): ?>
            <tr>
                <td class="criteria-cell-label">
                    伝票種別
                </td>
                <td>
                    <?php
                    $denpyoShubetsuList = [
                        DenpyoShubetsu::NORMAL       => '通常',
                        DenpyoShubetsu::DIRECT_KIGYO => 'お客様直送',
                        ExistsFilter::ALL            => '全て',
                    ];
                    ?>
                    <?= $this->AspitFood->radio('denpyoShubetsu', $denpyoShubetsuList, ['val' => $searchFormData['denpyoShubetsu']]); ?>
                </td>
            </tr>
        <?php endif; ?>
        <tr>
            <td class="criteria-cell-label">
                マスタ単価差異
            </td>
            <td>
                <?php
                $masterTankaDifferenceList = [
                    ExistsFilter::EXISTS     => '差異有',
                    ExistsFilter::NOT_EXISTS => '差異無',
                    ExistsFilter::ALL        => '全て',
                ];
                ?>
                <?= $this->AspitFood->radio('masterTankaDifference', $masterTankaDifferenceList, ['val' => $searchFormData['masterTankaDifference']]); ?>
            </td>
        </tr>
        <?php if ($settingList['existSummaryKubun']): ?>
            <tr>
                <td class="criteria-cell-label">
                    摘要
                </td>
                <td>
                    <?php
                    $targetHacchuKubunList = [
                        ExistsFilter::ALL        => '全て',
                        ExistsFilter::EXISTS     => '有',
                        ExistsFilter::NOT_EXISTS => '無',
                    ];
                    ?>
                    <?= $this->AspitFood->radio('existsSummary', $targetHacchuKubunList, ['val' => $searchFormData['existsSummary']]); ?>
                </td>
            </tr>
        <?php endif; ?>
        <?php if ($settingList['existRemarksKubun']): ?>
            <tr>
                <td class="criteria-cell-label">
                    備考
                </td>
                <td>
                    <div class="flexbox-flex-start">
                        <?php
                        $existsRemarksList = [
                            ExistsFilter::ALL        => '全て',
                            ExistsFilter::EXISTS     => '有',
                            ExistsFilter::NOT_EXISTS => '無',
                        ];
                        ?>
                        <?= $this->AspitFood->radio('existsRemarks', $existsRemarksList, ['val' => $searchFormData['existsRemarks']]); ?>
                        <div id="remarksRangeArea">
                            <?= $this->AspitFood->text('remarksText', 100, ['disabled' => true]); ?>
                        </div>
                        <div id="remarksMethodArea">
                            <?= $this->AspitFood->radio('remarksMethod', NameMethod::getList(), ['val' => $searchFormData['remarksMethod']]); ?>
                        </div>
                    </div>
                </td>
            </tr>
        <?php endif; ?>
        <?php if ($settingList['existHacchuKubun']): ?>
            <tr>
                <td class="criteria-cell-label">
                    発注区分対象
                </td>
                <td>
                    <?php
                    $targetHacchuKubunList = [
                        ExistsFilter::ALL => '全て',
                        '1'               => '通常発注分',
                        '2'               => '通常締後の追加発注分のみ',
                    ];
                    ?>
                    <?= $this->AspitFood->radio('targetHacchuKubun', $targetHacchuKubunList, ['val' => $searchFormData['targetHacchuKubun']]); ?>
                </td>
            </tr>
        <?php endif; ?>
        <tr>
            <td class="criteria-cell-label">
                <label class="description">
                    締済伝票表示区分
                    <input type="hidden" class="id" value="description_displayShimeDenpyo">
                </label>
            </td>
            <td>
                <?php
                $displayShimeDenpyoList = [
                    ExistsFilter::EXISTS     => '表示する',
                    ExistsFilter::NOT_EXISTS => '表示しない',
                ];
                ?>
                <?= $this->AspitFood->radio('displayShimeDenpyo', $displayShimeDenpyoList, ['val' => $searchFormData['displayShimeDenpyo']]); ?>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                金額表示選択
            </td>
            <td>
                <div id="flexbox-flex-start">
                    <label>
                        <?= $this->AspitFood->checkbox('display_taxExcluded', ['checked' => $searchFormData['display_taxExcluded']]); ?>
                        税抜
                    </label>
                    <label>
                        <?= $this->AspitFood->checkbox('display_uchizeiIncluded', ['checked' => $searchFormData['display_uchizeiIncluded']]); ?>
                        内税込
                    </label>
                    <label>
                        <?= $this->AspitFood->checkbox('display_taxIncluded', ['checked' => $searchFormData['display_taxIncluded']]); ?>
                        税込
                    </label>
                </div>
            </td>
        </tr>
    </table>
</div>
<?php foreach ($settingList as $name => $value): ?>
    <input type="hidden" name="<?= h($name); ?>" value="<?= h($value); ?>"/>
<?php endforeach; ?>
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
<div class="layer-description" id="description_displayShimeDenpyo">
    <div class="flexbox-space-between">
        <div class="title-main">「締済伝票表示区分」の説明</div>
        <div>
            <div class="layer-closer-description layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <div class="description-text">
        <div>表示する：買掛締済かつ未出荷の伝票を表示する。</div>
        <div>表示しない：買掛締済かつ未出荷の伝票は表示しない。(初期値)</div>
    </div>
</div>
<div class="layer-description" id="description_questionIcon">
    <div class="flexbox-space-between">
        <div class="title-main"><?= $this->AspitFood->questionIcon(['gray' => true]); ?> ヘルプ</div>
        <div>
            <div class="layer-closer-description layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <div class="description-text">
        <div class="description-text-block">
            以下の理由などにより出荷処理を実施できません。<br/>
            お手数ですが発注システムをご利用のお客様にご連絡頂けます様お願い致します。
        </div>
        <div class="description-text-block">
            <ul>
                <li>発注側の買掛締処理が済んでいる</li>
                <li>伝票制御している場合</li>
            </ul>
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

<?php /*▼▼▼ Tjr080遷移画面用フォーム ▼▼▼*/ ?>
<?= $this->AspitFood->formCreate(NULL, ['id' => 'gotoTjr080Form', 'type' => 'post', 'url' => AspitPath::getBaseUrlOfAsp() . '/food/tj_order/tjr080/default.asp']); ?>
<input type="hidden" name="hidBackUrl" value="<?= h('/' . AspitPath::getBasePathOfPhp() . '/food/juchu/tjf040'); ?>">
<?= $this->AspitFood->formEnd(); ?>
<?php /*▲▲▲ Tjf060遷移画面用フォーム ▲▲▲*/ ?>

<?php /*▼▼▼ Tjf060ポップアップ画面用フォーム ▼▼▼*/ ?>
<?= $this->AspitFood->formCreate(NULL, ['id' => 'openTjf060Form', 'type' => 'post', 'target' => 'windowTjf060', 'url' => $this->Url->build(['controller' => 'tjf060', 'prefix' => 'food/juchu', '_base' => false])]); ?>
<input type="hidden" name="motoProgramId" value="tjf040">
<input type="hidden" name="isModify" value="1">
<input type="hidden" name="kigyoCode" value="">
<input type="hidden" name="shiiresakiCode" value="">
<input type="hidden" name="denpyoNumber" value="">
<input type="hidden" name="denpyoKubun" value="0">
<input type="hidden" name="motoDenpyoNumber" value="">
<input type="hidden" name="zaikoUnManaged" value="0">
<input type="hidden" name="popup" value="1">
<input type="hidden" name="isChoai" value="<?= $isChoai ? 1 : 0; ?>">
<input type="hidden" name="juchuShiiresakiCode" value="">
<input type="hidden" name="juchuEigyoshoCode" value="">
<?= $this->AspitFood->formEnd(); ?>
<?php /*▲▲▲ Tjf060ポップアップ画面用フォーム ▲▲▲*/ ?>

<?php /*▼▼▼ Tjf060遷移画面用フォーム ▼▼▼*/ ?>
<?= $this->AspitFood->formCreate(NULL, ['id' => 'gotoTjf060Form', 'type' => 'post', 'url' => $this->Url->build(['controller' => 'tjf060', 'prefix' => 'food/juchu', '_base' => false])]); ?>
<input type="hidden" name="motoProgramId" value="tjf040">
<input type="hidden" name="isModify" value="0">
<input type="hidden" name="kigyoCode" value="">
<input type="hidden" name="shiiresakiCode" value="">
<input type="hidden" name="denpyoNumber" value="">
<input type="hidden" name="denpyoKubun" value="">
<input type="hidden" name="motoDenpyoNumber" value="">
<input type="hidden" name="tenpoCode" value="">
<input type="hidden" name="kamokuCode" value="">
<input type="hidden" name="shiiresakiDeliveryPatternCode" value="">
<input type="hidden" name="targetDate" value="<?= h(date_create('today')->format(DateTimeUtility::DATE)); ?>">
<input type="hidden" name="isChoai" value="<?= $isChoai ? 1 : 0; ?>">
<?= $this->AspitFood->formEnd(); ?>
<?php /*▲▲▲ Tjf060遷移画面用フォーム ▲▲▲*/ ?>

<!-- 外部サービスの利用 -->
<script type="application/javascript" src="https://view.fullstar10.com/js/review.js"></script>


