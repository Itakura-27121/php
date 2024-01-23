<?php
//インポート
use App\Common\Enum\ExtJsLib;
use App\Common\Enum\Food\CodeMethod;
use App\Common\Enum\Food\EnableFilter;
use App\Common\Enum\Food\ExistsFilter;
use App\Common\Enum\Food\Juchu\DenpyoShubetsu;
use App\Common\Enum\Food\NameMethod;
use App\Common\Enum\PageLimit;
use App\Common\Enum\UserType;
use App\Common\Item\AspitSession;
use App\Common\Utility\AspitPath;
use App\View\AspitFoodView;

/**
 * 「出荷確定一覧」の初期画面のCTPファイル。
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
 * @version Rev 19.3.19  No.18_015 軽減税率対応(s-57) 新規作成 by 川村
 * @version Rev 23.5.16  V2A9-488トーホー様買掛システム（1次フェーズ）（s-1190） by 中間
 * @version Rev 24.1.11  V2A9-861 トーホー様買掛システム（2次フェーズ）（s-1263） by 松本
 */

//ヘッダ固定のため、fixed_midashi.jsを利用
$this->addExtJsLib(ExtJsLib::FIXED_MIDASHI);
?>

<?php $this->start('commandListLeft'); /*▼▼▼ コマンドリスト（左側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（左側）-->
<?php $this->end(); /*▲▲▲ コマンドリスト（左側）の終了 ▲▲▲*/ ?>

<?php $this->start('commandListRight'); /*▼▼▼ コマンドリスト（右側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（右側）-->
<?php if (!$settingList['isKigyo']): ?>
    <li id="commandGotoTjr080" class="text-button command-button">納品<br/>明細書</li>
<?php endif; ?>
<li id="commandGotoTjf060UriageDenpyo" class="text-button command-button">売上伝票<br/>登録</li>
<li id="commandGotoTjf060HenpinDenpyo" class="text-button command-button">返品伝票<br/>登録</li>
<li id="commandUpdateTanka" class="text-button command-button command-important display-none">ﾏｽﾀ単価<br/>反映</li>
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
            <td>
                <?= $this->AspitFood->numberselect('pageLimit', PageLimit::getValueList(), ['val' => h($searchFormData['pageLimit'])]); ?>
                件
            </td>
        </tr>
        <?php if ($settingList['existPickingDate']): ?>
            <tr>
                <td class="criteria-cell-label">
                    日付指定
                </td>
                <td>
                    <?php
                    $dateSelectOptions = [
                        EnableFilter::ENABLE  => $settingList['replaceNouhinDate'] . '指定',
                        EnableFilter::DISABLE => 'ピッキング日指定',
                    ];
                    ?>
                    <?= $this->AspitFood->radio('dateSelect', $dateSelectOptions, ['val' => h($searchFormData['dateSelect'])]); ?>
                </td>
            </tr>
        <?php endif; ?>
        <tr>
            <td class="criteria-cell-label" rowspan="2">
                <span id="nouhinDateLabel"><?= h($settingList['replaceNouhinDate']); ?></span>
                <span id="pickingDateLabel" class="display-none">ピッキング日</span>
            </td>
            <td>
                <?php
                $dateMethodOptions = [
                    CodeMethod::VALUE => '単日指定',
                    CodeMethod::RANGE => '範囲指定',
                ];
                ?>
                <?= $this->AspitFood->radio('dateMethod', $dateMethodOptions, ['val' => h($searchFormData['dateMethod'])]); ?>
            </td>
        </tr>
        <tr>
            <td>
                <div class="flexbox-flex-start">
                    <div id="dateBaseDateFromBlock">
                        <?= $this->AspitFood->nengappi('dateBaseDateFrom', $minYear, $maxYear,
                            h($searchFormData['dateBaseDateFrom']), ['unlimitedYear' => $isAspit]); ?>
                    </div>
                    <div id="dateBaseDateToBlock">
                        ～
                        <?= $this->AspitFood->nengappi('dateBaseDateTo', $minYear, $maxYear,
                            h($searchFormData['dateBaseDateTo']), ['unlimitedYear' => $isAspit]); ?>
                    </div>
                </div>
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
                    <?= $this->AspitFood->select('kigyo', [], ['class' => 'width-full', 'multiple' => false]) ?>
                </td>
            </tr>
        <?php endif; ?>
        <tr>
            <td class="criteria-cell-label-search" id="idTenpoSearch">
                店舗名<?= $this->AspitFood->loupeIcon(); ?>
                <?php $this->addSearchLayerList('tenpo'); ?>
            </td>
            <td>
                <?= $this->AspitFood->select('tenpo', [], ['class' => 'width-full', 'multiple' => false]) ?>
            </td>
        </tr>
        <?php if (!$settingList['isKigyo']): ?>
            <tr>
                <td class="criteria-cell-label">
                    科目名
                </td>
                <td>
                    <?= $this->AspitFood->select('kamoku', [], ['class' => 'width-full', 'multiple' => false]) ?>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    配送パターン名
                </td>
                <td>
                    <?= $this->AspitFood->select('shiiresakiDeliveryPattern', [], ['class' => 'width-full', 'multiple' => false]) ?>
                </td>
            </tr>
        <?php endif; ?>
        <tr>
            <td class="criteria-cell-label" rowspan="2">
                伝票番号
            </td>
            <td>
                <?php
                $denpyoKubunOptions = [
                    UserType::HONBU  => '企業',
                    UserType::SHIIRE => '仕入先',
                ];
                ?>
                <?= $this->AspitFood->radio('denpyoKubun', $denpyoKubunOptions, ['val' => h($searchFormData['denpyoKubun'])]); ?>
            </td>
        </tr>
        <tr>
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
                        <?= $this->AspitFood->radio('denpyoNoMethod', CodeMethod::getSpecifiedList([CodeMethod::VALUE, CodeMethod::MULTIPLE, CodeMethod::RANGE]), ['val' => h($searchFormData['denpyoNoMethod'])]); ?>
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
                        <div id="hacchuOrNouhinNoRangeArea">
                            <?= $this->AspitFood->text('hacchuOrNouhinNo', 12, ['class' => 'numeric-12']); ?>
                        </div>
                        <div id="hacchuOrNouhinNoListArea" class="display-none">
                            <?= $this->AspitFood->textarea('hacchuOrNouhinNoList', 5, []); ?>
                        </div>
                        <div id="hacchuOrNouhinNoMethodArea" class="hacchuOrNouhinNoMethodArea">
                            <?= $this->AspitFood->radio('hacchuOrNouhinNoMethod', CodeMethod::getSpecifiedList([CodeMethod::VALUE, CodeMethod::MULTIPLE]), ['val' => h($searchFormData['hacchuOrNouhinNoMethod'])]); ?>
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
                    //「直送」は直送（企業登録）と直送（仕入先登録）どちらも対象だが、ここではいったん直送（企業登録）として送信される
                    $denpyoShubetsuList = [
                        DenpyoShubetsu::NORMAL       => '通常',
                        DenpyoShubetsu::DIRECT_KIGYO => '直送',
                        DenpyoShubetsu::REBATE       => 'リベート',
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
                $masterTankaDifferenceOptions = [
                    ExistsFilter::EXISTS     => '差異有',
                    ExistsFilter::NOT_EXISTS => '差異無',
                    ExistsFilter::ALL        => '全て',
                ];
                ?>
                <?= $this->AspitFood->radio('masterTankaDifference', $masterTankaDifferenceOptions, ['val' => h($searchFormData['masterTankaDifference'])]); ?>
            </td>
        </tr>
        <?php if ($settingList['existSummaryKubun']): ?>
            <tr>
                <td class="criteria-cell-label">
                    摘要
                </td>
                <td>
                    <?php
                    $existsSummaryOptions = [
                        ExistsFilter::ALL        => '全て',
                        ExistsFilter::EXISTS     => '有',
                        ExistsFilter::NOT_EXISTS => '無',
                    ];
                    ?>
                    <?= $this->AspitFood->radio('existsSummary', $existsSummaryOptions, ['val' => h($searchFormData['existsSummary'])]); ?>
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
                        $existsRemarksOptions = [
                            ExistsFilter::ALL        => '全て',
                            ExistsFilter::EXISTS     => '有',
                            ExistsFilter::NOT_EXISTS => '無',
                        ];
                        ?>
                        <?= $this->AspitFood->radio('existsRemarks', $existsRemarksOptions, ['val' => h($searchFormData['existsRemarks'])]); ?>
                        <div id="remarksRangeArea">
                            <?= $this->AspitFood->text('remarksText', 100, ['disabled' => true]); ?>
                        </div>
                        <div id="remarksMethodArea">
                            <?= $this->AspitFood->radio('remarksMethod', NameMethod::getList(), ['val' => h($searchFormData['remarksMethod']), 'disabled' => true]); ?>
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
                    $hacchuKubunOptions = [
                        ExistsFilter::ALL        => '全て',
                        ExistsFilter::EXISTS     => '通常発注分',
                        ExistsFilter::NOT_EXISTS => '通常締後の追加発注分のみ',
                    ];
                    ?>
                    <?= $this->AspitFood->radio('hacchuKubun', $hacchuKubunOptions, ['val' => h($searchFormData['hacchuKubun'])]); ?>
                </td>
            </tr>
        <?php endif; ?>
        <tr>
            <td class="criteria-cell-label">
                金額表示選択
            </td>
            <td>
                <div class="flexbox-flex-start">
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
    <input type="hidden" name="<?= h($name) ?>" value="<?= h($value) ?>"/>
<?php endforeach; ?>
<?php if ($settingList['existHacchuGroup']): ?>
    <?php $aspitSession = new AspitSession($this->request->session()); ?>
    <input type="hidden" name="userEigyosho" value="<?= $aspitSession->workBrcCode() ?>"/>
<?php endif; ?>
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
<input type="hidden" name="hidBackUrl" value="<?= h('/' . AspitPath::getBasePathOfPhp() . '/food/juchu/tjf050'); ?>">
<?= $this->AspitFood->formEnd(); ?>
<?php /*▲▲▲ Tjf060遷移画面用フォーム ▲▲▲*/ ?>

<?php /*▼▼▼ Tjf060ポップアップ画面用フォーム ▼▼▼*/ ?>
<?= $this->AspitFood->formCreate(NULL, ['id' => 'openTjf060Form', 'type' => 'post', 'target' => 'windowTjf060', 'url' => $this->Url->build(['controller' => 'tjf060', 'prefix' => 'food/juchu', '_base' => false])]); ?>
<input type="hidden" name="motoProgramId" value="tjf050">
<input type="hidden" name="isModify" value="1">
<input type="hidden" name="kigyoCode" value="">
<input type="hidden" name="denpyoNumber" value="">
<input type="hidden" name="denpyoKubun" value="0">
<input type="hidden" name="motoDenpyoNumber" value="">
<input type="hidden" name="popup" value="1">
<input type="hidden" name="isChoai" value="<?= $isChoai ? 1 : 0; ?>">
<input type="hidden" name="juchuShiiresakiCode" value="">
<input type="hidden" name="juchuEigyoshoCode" value="">
<?= $this->AspitFood->formEnd(); ?>
<?php /*▲▲▲ Tjf060ポップアップ画面用フォーム ▲▲▲*/ ?>

<?php /*▼▼▼ Tjf060遷移画面用フォーム ▼▼▼*/ ?>
<?= $this->AspitFood->formCreate(NULL, ['id' => 'gotoTjf060Form', 'type' => 'post', 'url' => $this->Url->build(['controller' => 'tjf060', 'prefix' => 'food/juchu', '_base' => false])]); ?>
<input type="hidden" name="motoProgramId" value="tjf050">
<input type="hidden" name="isModify" value="0">
<input type="hidden" name="kigyoCode" value="">
<input type="hidden" name="shiiresakiCode" value="">
<input type="hidden" name="denpyoNumber" value="">
<input type="hidden" name="denpyoKubun" value="">
<input type="hidden" name="motoDenpyoNumber" value="">
<input type="hidden" name="tenpoCode" value="">
<input type="hidden" name="kamokuCode" value="">
<input type="hidden" name="shiiresakiDeliveryPatternCode" value="">
<input type="hidden" name="targetDate" value="">
<input type="hidden" name="isChoai" value="<?= $isChoai ? 1 : 0; ?>">
<?= $this->AspitFood->formEnd(); ?>
<?php /*▲▲▲ Tjf060遷移画面用フォーム ▲▲▲*/ ?>

