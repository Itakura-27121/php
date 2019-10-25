<?php
//インポート
use App\Common\Enum\Food\CodeMethod;
use App\Common\Enum\Food\ExistsFilter;
use App\Common\Enum\Food\FcMode;
use App\Common\Enum\Food\NameMethod;
use App\Common\Enum\PageLimit;
use App\Common\Utility\AspitPath;
use App\View\AspitFoodView;

/**
 * 「仕入伝票一覧」の検索条件画面のCTPファイル（スマートフォン用）。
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
 * @version Rev 19.4.5   No.18_015 軽減税率対応(s-57) 新規作成(ロジック未実装) by 白水
 * @version Rev 19.4.5   No.18_015 軽減税率対応(s-57) 新規作成(ロジック) by 村井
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
<?php if ($settingList['新規登録ボタン表示可否']): ?>
    <li id="commandInsert" class="text-button command-button command-important">新規登録</li>
<?php endif; ?>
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
                <td class="criteria-cell-label" rowspan="2">
                    仕入日
                </td>
                <td>
                    <?php
                    $dateMethodOptions = [
                        CodeMethod::VALUE => '単日指定',
                        CodeMethod::RANGE => '範囲指定',
                    ];
                    ?>
                    <?= $this->Form->radio('dateMethod', $dateMethodOptions, ['val' => h($searchFormData['dateMethod'])]); ?>
                </td>
            </tr>
            <tr>
                <td>
                    <div id="dateBaseDateFromBlock">
                        <?= $this->AspitFood->nengappi('dateBaseDateFrom', $minYear, $maxYear,
                            h($searchFormData['dateBaseDateFrom']), ['unlimitedYear' => $isAspit]); ?>
                    </div>
                    <div id="dateBaseDateToBlock">
                        ～<br>
                        <?= $this->AspitFood->nengappi('dateBaseDateTo', $minYear, $maxYear,
                            h($searchFormData['dateBaseDateTo']), ['unlimitedYear' => $isAspit]); ?>
                    </div>
                </td>
            </tr>
            <?php if ($fcmode === FcMode::FC_SER): ?>
                <tr>
                    <td class="criteria-cell-label">
                        企業（Ｅ）
                    </td>
                    <td>
                        <?= $this->AspitFood->select('kigyo', [], ['class' => 'width-full', 'multiple' => false]) ?>
                    </td>
                </tr>
            <?php endif; ?>
            <?php if (!$isTenpo): ?>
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
                    <label>配送ﾊﾟﾀｰﾝ名</label>
                </td>
                <td>
                    <?= $this->AspitFood->select('shiiresakiDeliveryPattern', [], ['class' => 'width-full', 'multiple' => false]) ?>
                </td>
            </tr>
            <?php if ($settingList['金額表示可否']): ?>
                <tr>
                    <td class="criteria-cell-label">
                        金額表示区分
                    </td>
                    <td>
                        <?php
                        $kingakuDisplayKubunOptions = [
                            '0' => '本部仕入金額',
                            '1' => '店舗仕入金額',
                        ];
                        ?>
                        <div id="kingakuDisplayMethodArea">
                            <?= $this->Form->radio('kingakuDisplayKubun', $kingakuDisplayKubunOptions, ['val' => h($searchFormData['kingakuDisplayKubun'])]); ?>
                        </div>
                    </td>
                </tr>
            <?php endif; ?>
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
                        <?php
                        $denpyoNoMethodList = CodeMethod::getSpecifiedList([CodeMethod::VALUE, CodeMethod::MULTIPLE, CodeMethod::RANGE]);
                        ?>
                        <?= $this->AspitFood->radio('denpyoNoMethod', $denpyoNoMethodList, ['val' => $searchFormData['denpyoNoMethod']]); ?>
                    </div>
                    <div id="actionSearchOneDenpyo" class="text-button">
                        １伝票を表示する
                    </div>
                </td>
            </tr>
            <?php if ($settingList['発注書兼納品書No表示可否']): ?>
                <tr>
                    <td class="criteria-cell-label">
                        発注書兼<br/>納品書番号
                    </td>
                    <td>
                        <div id="hacchuNouhinNoRangeArea">
                            <?= $this->AspitFood->text('hacchuNouhinNo', 8, ['class' => 'numeric-8']); ?>
                        </div>
                        <div id="hacchuNouhinNoListArea" class="display-none">
                            <?= $this->AspitFood->textarea('hacchuNouhinNoList', 5, ['class' => 'numeric-8']); ?>
                        </div>
                        <div id="hacchuNouhinNoMethodArea">
                            <?php
                            $hacchuNouhinNoMethodList = CodeMethod::getSpecifiedList([CodeMethod::VALUE, CodeMethod::MULTIPLE]);
                            ?>
                            <?= $this->AspitFood->radio('hacchuNouhinNoMethod', $hacchuNouhinNoMethodList, ['val' => $searchFormData['hacchuNouhinNoMethod']]); ?>
                        </div>
                    </td>
                </tr>
            <?php endif; ?>
            <?php if ($settingList['摘要区分'] !== '0'): ?>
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
            <?php if ($settingList['備考区分'] !== '0'): ?>
                <tr>
                    <td class="criteria-cell-label">
                        備考
                    </td>
                    <td>
                        <?php
                        $existsRemarksList = [
                            ExistsFilter::ALL        => '全て',
                            ExistsFilter::EXISTS     => '有',
                            ExistsFilter::NOT_EXISTS => '無',
                        ];
                        ?>
                        <?= $this->AspitFood->radio('existsRemarks', $existsRemarksList, ['val' => $searchFormData['existsRemarks']]); ?>
                        <div class="remarksRangeArea rangeArea">
                            <?= $this->AspitFood->text('remarksText', 100, []); ?>
                        </div>
                        <div id="remarksMethodArea">
                            <?= $this->Form->radio('remarksMethod', NameMethod::getList(), ['val' => h($searchFormData['remarksMethod'])]); ?>
                        </div>
                    </td>
                </tr>
            <?php endif; ?>
            <tr>
                <td class="criteria-cell-label">
                    発注差異
                </td>
                <td>
                    <?php
                    $hacchuDifferenceOptions = [
                        ExistsFilter::ALL        => '全て',
                        ExistsFilter::EXISTS     => '有',
                        ExistsFilter::NOT_EXISTS => '無',
                    ];
                    ?>
                    <?= $this->Form->radio('hacchuDifference', $hacchuDifferenceOptions, ['val' => h($searchFormData['hacchuDifference'])]); ?>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    伝票起票
                </td>
                <td>
                    <?php
                    $denpyoDraftOptions = [
                        '9' => '全て',
                        '0' => '発注伝票',
                        '1' => '新規起票伝票',
                    ];
                    ?>
                    <div id="denpyoDraftMethodArea">
                        <?= $this->Form->radio('denpyoDraft', $denpyoDraftOptions, ['val' => h($searchFormData['denpyoDraft'])]); ?>
                    </div>
                </td>
            </tr>
            <tr>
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
<?= $this->AspitFood->hidden('fcmode', ['val' => $fcmode]); ?>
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

<?php // ページ遷移：新規登録 ?>
<?= $this->AspitFood->formCreate(NULL, ['id' => 'gotoTsf050InsertForm', 'type' => 'post', 'url' => $this->Url->build(['controller' => 'tsf050', 'prefix' => 'food/shiire', '_base' => false])]); ?>
<?= $this->AspitFood->hidden('fcmode', ['val' => $fcmode]); ?>
<?= $this->AspitFood->hidden('kigyoCode', ['val' => '0']); ?>
<?= $this->AspitFood->hidden('tenpoCode', ['val' => '0']); ?>
<?= $this->AspitFood->hidden('bumonName', ['val' => '']); ?>
<?= $this->AspitFood->hidden('shiiresakiCode', ['val' => '0']); ?>
<?= $this->AspitFood->hidden('shiireDate', ['val' => '']); ?>
<?= $this->AspitFood->hidden('requestMode', ['val' => '3']); ?>
<?= $this->AspitFood->formEnd(); ?>
<?php // ページ遷移：伝票を表示 ?>
<?= $this->AspitFood->formCreate(NULL, ['id'  => 'gotoTsf050Form', 'type' => 'post', 'target' => '_self',
                                        'url' => $this->Url->build(['controller' => 'tsf050', 'prefix' => 'food/shiire', '_base' => false])]); ?>
<?= $this->AspitFood->hidden('fcmode', ['val' => $fcmode]); ?>
<?= $this->AspitFood->hidden('kigyoCode', ['val' => '0']); ?>
<?= $this->AspitFood->hidden('denpyoNo', ['val' => '0']); ?>
<?= $this->AspitFood->hidden('requestMode', ['val' => '0']); ?>
<?= $this->AspitFood->hidden('popup', ['val' => '1']); ?>
<?= $this->AspitFood->formEnd(); ?>
<?php // ページ遷移：納品/返品明細書 ?>
<?= $this->AspitFood->formCreate(NULL, ['id'  => 'gotoTsr140Form', 'type' => 'post',
                                        'url' => AspitPath::getBaseUrlOfAsp() . '/food/ts/tsr140/default.asp?hidSenniProgramID=/' . AspitPath::getBasePathOfPhp() . '/food/shiire/tsf040']); ?>
<?= $this->AspitFood->formEnd(); ?>
