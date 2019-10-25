<?php
//インポート
use App\Common\Enum\Food\CodeMethod;
use App\Common\Enum\PageLimit;
use App\Common\Utility\AspitPath;
use App\Controller\Food\Shiire\Item\Tsf030Define;
use App\View\AspitFoodView;

/**
 * 「未検品一覧」の検索条件画面のCTPファイル（スマートフォン用）。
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
 * @var array         $settingList
 * @var string        $minYear
 * @var string        $maxYear
 * @version  Rev 19.4.5   No.18_015 軽減税率対応(s-57) 新規作成(ロジック未実装) by 白水
 * @version  Rev 19.4.5   No.18_015 軽減税率対応(s-57) ロジック追加 by 村井
 */

?>

<?php $this->start('commandListLeft'); /*▼▼▼ コマンドリスト（左側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（左側）-->
<?php if ($isPopup): ?>
    <li id="commandWindowClose" class="text-button command-button">閉じる</li>
<?php else: ?>
    <?php if ($urlOfBackToMenu): ?>
        <li id="commandBackToMenu" class="text-button command-button">メニュー</li>
    <?php else: ?>
        <li id="commandBackToTop" class="text-button command-button">ＴＯＰ</li>
    <?php endif; ?>
<?php endif; ?>
<?php $this->end(); /*▲▲▲ コマンドリスト（左側）の終了 ▲▲▲*/ ?>
<?php $this->start('commandListRight'); /*▼▼▼ コマンドリスト（右側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（右側）-->
<li id="commandUpdateKenpin" class="text-button command-button command-important display-none">検品</li>
<li id="commandToggleCriteria" class="text-button command-button display-none">条件表示</li>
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
<div class="criteria-none-tab">
    <div class="criteria-group-header flexbox-space-between">
        <div>検索条件</div>
        <div id="actionToggleCriteria" class="toggle-criteria-button text-button">
            <span id="actionToggleCriteriaText">検索条件を閉じる</span>
            <span id="actionToggleCriteriaSymbol" class="toggle-symbol">▲</span>
        </div>
    </div>
    <div class="criteria-group-content">
        <table id="criteriaTable" class="criteria-table">
            <tr>
                <td class="criteria-cell-label">
                    表示件数
                </td>
                <td class="cell-criteria-field">
                    <?= $this->AspitFood->numberselect('pageLimit', PageLimit::getValueList(), ['val' => h($searchFormData['pageLimit'])]); ?>
                    <span class="label_position">件</span>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    出荷確定
                </td>
                <td>
                    <?= $this->AspitFood->radio('shukkaFixed', Tsf030Define::getShukkaFixedOptions(), ['val' => h($searchFormData['shukkaFixed'])]); ?>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    伝票区分
                </td>
                <td>
                    <?= $this->AspitFood->radio('denpyoKubun', Tsf030Define::getDenpyoKubunOptions_forPhone(), ['val' => h($searchFormData['denpyoKubun'])]); ?>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    仕入日
                </td>
                <td>
                    <div id="dateArea">
                        <?= $this->AspitFood->nengappi('shiireDate', $minYear, $maxYear,
                            h($searchFormData['shiireDate']), ['prependBlank' => true, 'unlimitedYear' => $isAspit]); ?>
                    </div>
                    <div id="conditionArea">
                        <label class="indent">
                            <?= $this->AspitFood->checkbox('includingBefore',
                                ['checked' => $searchFormData['includingBefore']]); ?>
                            以前を含む
                        </label>
                    </div>
                    <div id="unspecifiedButtonArea">
                        <div id="actionUnspecified" class="text-button">
                            指定無し
                        </div>
                    </div>
                </td>
            </tr>
            <?php if (!$isTenpo): ?>
                <tr>
                    <td class="criteria-cell-label-search" id="idGyotaiSearch">
                        <label>業態名<?= $this->AspitFood->loupeIcon(); ?></label>
                        <?php $this->addSearchLayerList('gyotai'); ?>
                    </td>
                    <td>
                        <?= $this->AspitFood->select('gyotai', [], ['class' => 'width-full', 'multiple' => false]) ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label-search" id="idChikuSearch">
                        <label>地区名<?= $this->AspitFood->loupeIcon(); ?></label>
                        <?php $this->addSearchLayerList('chiku'); ?>
                    </td>
                    <td>
                        <?= $this->AspitFood->select('chiku', [], ['class' => 'width-full', 'multiple' => false]) ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label-search" id="idTenpoSearch">
                        <label>店舗名<?= $this->AspitFood->loupeIcon(); ?></label>
                        <?php $this->addSearchLayerList('tenpo'); ?>
                    </td>
                    <td>
                        <?= $this->AspitFood->select('tenpo', [], ['class' => 'width-full', 'multiple' => false]) ?>
                    </td>
                </tr>
            <?php endif; ?>
            <tr>
                <td class="criteria-cell-label">
                    部門名
                </td>
                <td>
                    <?= $this->AspitFood->select('bumon', [], ['class' => 'width-full', 'multiple' => false]) ?>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label-search" id="idShiiresakiSearch">
                    <label>仕入先名<?= $this->AspitFood->loupeIcon(); ?></label>
                    <?php $this->addSearchLayerList('shiiresaki'); ?>
                </td>
                <td>
                    <?= $this->AspitFood->select('shiiresaki', [], ['class' => 'width-full', 'multiple' => false]) ?>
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
            <tr>
                <td class="criteria-cell-label">
                    伝票番号
                </td>
                <td>
                    <div id="denpyoNoRangeArea">
                        <?= $this->AspitFood->text('denpyoNoFrom', 8, ['class' => 'numeric-8']); ?>
                        ～
                        <?= $this->AspitFood->text('denpyoNoTo', 8, ['class' => 'numeric-8']); ?>
                    </div>
                    <div id="denpyoNoListArea" class="display-none">
                        <?= $this->AspitFood->textarea('denpyoNoList', 5, ['class' => 'numeric-8']); ?>
                    </div>
                    <div id="denpyoNoMethodArea">
                        <?= $this->AspitFood->radio('denpyoNoMethod', CodeMethod::getSpecifiedList([CodeMethod::VALUE, CodeMethod::MULTIPLE, CodeMethod::RANGE]), ['val' => h($searchFormData['denpyoNoMethod'])]); ?>
                    </div>
                    <div id="actionSearchOneDenpyo" class="button-format one-denpyo-button text-button">
                        １伝票を表示する
                    </div>
                </td>
            </tr>
            <?php if ($settingList['摘要区分'] !== '0'): ?>
                <tr>
                    <td class="criteria-cell-label">
                        摘要
                    </td>
                    <td>
                        <?= $this->AspitFood->radio('existsSummary', Tsf030Define::getExistsFilterShort(), ['val' => h($searchFormData['existsSummary'])]); ?>
                    </td>
                </tr>
            <?php endif; ?>
            <?php if ($settingList['備考区分'] !== '0'): ?>
                <tr>
                    <td class="criteria-cell-label">
                        備考
                    </td>
                    <td>
                        <div class="flexbox-flex-start">
                            <div class="specificationMethodArea">
                                <?= $this->AspitFood->radio('existsRemarks', Tsf030Define::getExistsFilterShort(), ['val' => h($searchFormData['existsRemarks'])]); ?>
                            </div>
                        </div>
                    </td>
                </tr>
            <?php endif; ?>
            <tr>
                <td class="criteria-cell-label">
                    発注差異
                </td>
                <td>
                    <?= $this->AspitFood->radio('hacchuDifference', Tsf030Define::getExistsFilterShort(), ['val' => h($searchFormData['hacchuDifference'])]); ?>
                </td>
            </tr>
            <tr id="displayKingakuRow">
                <td class="criteria-cell-label">
                    金額表示選択
                </td>
                <td>
                    <div id="displayKingakuChoiceArea">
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
</div>
<?= $this->AspitFood->formEnd(); ?>
<?php $this->end(); /*▲▲▲ 抽出条件コンテンツの終了 ▲▲▲*/ ?>

<?php $this->start('requestAdditionContents'); /*▼▼▼ 要求部追加コンテンツの開始 ▼▼▼*/ ?>
<div id="requestAdditionFlexContainer" class="flexbox-space-between">
    <?php if ($settingList['データ出力ボタン表示可否']): ?>
        <div id="commandKickExeDownload" class="text-button command-button">データ出力</div>
    <?php else: ?>
        <div id="requestAdditionFlexLeft"></div>
    <?php endif; ?>
    <div id="actionSearch" class="request-action-button text-button">
        検索
    </div>
    <div id="requestAdditionFlexRight"></div>
</div>
<?php $this->end(); /*▲▲▲ 要求部追加コンテンツの終了 ▲▲▲*/ ?>

<?php $this->start('descriptions'); /*▼▼▼ 項目説明レイヤの開始 ▼▼▼*/ ?>
<div id="layerInformationContainer" class="layer-container layer-container-1 display-none">
    <div id="layerContainer_information" class="">
        <div class="flexbox-space-between">
            <div class="title-main"><?= $this->AspitFood->questionIcon(['gray' => true]); ?>ヘルプ</div>
            <div>
                <div id="actionCloseLayer_information" class="layer-closer-1 layer-close-button text-button">
                    閉じる
                </div>
            </div>
        </div>
        <div id="messageContainer_information">
            <div class="description-text">
                以下の理由などにより検品処理を実施できません。<br>
                本部の方にお手数ですがご連絡頂けます様<br>
                お願い致します。<br>
                <br>
                ・買掛締処理が済んでいる<br>
                ・在庫の締処理が済んでいる<br>
                ・伝票制御している場合<br>
            </div>
        </div>
    </div>
</div>
<div id="layerInformationBackground" class="layer-background display-none"></div>
<?php $this->end(); /*▲▲▲ 項目説明レイヤの終了 ▲▲▲*/ ?>

<?php /*▼▼▼ 以降はメインコンテンツ部分 ▼▼▼*/ ?>
<div id="messageContainer" class="display-none">
    <div class="flexbox-center">
        <span id="messageText" class="notice-message"></span>
    </div>
    <div id="isanResultContainer" class="display-none">
        <div class="flexbox-center">
            <span id="isanMessageText" class="notice-message">
                違算が発生している為確定することができない伝票が存在します。<br>
                金額を確認してください。
            </span>
        </div>
        <div class="flexbox-center">
            <table id="isanResultTable" class="detail-table">
                <tr class="display-none">
                    <td>発注書兼納品書番号</td>
                    <td class="hacchuNouhinNo"></td>
                    <td>伝票番号</td>
                    <td class="denpyoNo"></td>
                </tr>
            </table>
        </div>
    </div>
</div>
<div id="resultContainer">
</div>

<?php // ページ遷移：伝票を表示 ?>
<?= $this->AspitFood->formCreate(NULL, ['id'  => 'gotoTsf050Form', 'type' => 'post', 'target' => 'popupTsf050',
                                        'url' => $this->Url->build(['controller' => 'tsf050', 'prefix' => 'food/shiire', '_base' => false])]); ?>
<?= $this->AspitFood->hidden('fcmode', ['val' => $fcmode]); ?>
<?= $this->AspitFood->hidden('kigyoCode', ['val' => '0']); ?>
<?= $this->AspitFood->hidden('denpyoNo', ['val' => '0']); ?>
<?= $this->AspitFood->hidden('requestMode', ['val' => '1']); ?>
<?= $this->AspitFood->hidden('popup', ['val' => '1']); ?>
<?= $this->AspitFood->formEnd(); ?>
<?php // ページ遷移：納品/返品明細書 ?>
<?= $this->AspitFood->formCreate(NULL, ['id'  => 'gotoTsr140Form', 'type' => 'post',
                                        'url' => AspitPath::getBaseUrlOfAsp() . '/food/ts/tsr140/default.asp?hidSenniProgramID=/' . AspitPath::getBasePathOfPhp() . '/food/shiire/tsf030']); ?>
<?= $this->AspitFood->formEnd(); ?>
