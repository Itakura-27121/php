<?php
//インポート
use App\Common\Enum\ExtJsLib;
use App\Common\Enum\Food\CodeMethod;
use App\Common\Enum\Food\ExistsFilter;
use App\Common\Enum\Food\Master\HanseihinKubun;
use App\Common\Enum\PageLimit;
use App\Common\Utility\AspitPath;
use App\View\AspitFoodView;

/**
 * 「企業食材一覧」の初期表示画面のCTPファイル。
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
 * @var mixed[]       $searchFormData
 * @var string        $minYear
 * @var string        $maxYear
 * @var bool          $isShoninRoute
 * @var bool          $isDisplayDeleteShokuzai
 * @var bool          $existChubunrui
 * @var bool          $isSVR
 * @version Rev 18.9.6   No.18_041  食材マスタ関連機能改修 新規作成 by 村井
 * @version Rev 18.9.6   No.18_041  食材マスタ関連機能改修 修正 by 吉村
 * @version Rev 25.8.18  V2A9-1040 SVRの食材マスタ編集権限付与対応（s-1324） by 高柳
 * @version Rev 25.8.19  V2A9-1040 SVRの食材マスタ編集権限付与対応（s-1324） by 藤原
 */

$colspan = $existChubunrui ? 3 : 1;

//テーブルの縦横固定が必要なため、fixed_midashi.jsを利用
$this->addExtJsLib(ExtJsLib::FIXED_MIDASHI);
?>

<?php $this->start('commandListLeft'); /*▼▼▼ コマンドリスト（左側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（左側）-->
<li id="commandInsertNewData" class="text-button command-button display-none">新規登録</li>
<?php if (!$isSVR): ?>
    <li id="commandConfigureDisplayItem" class="text-button command-button display-none">表示項目<br>設定</li>
    <li id="commandConfigureDownloadOutputItem" class="text-button command-button display-none">ダウンロード<br>出力項目設定</li>
<?php endif; ?>
<?php $this->end(); /*▲▲▲ コマンドリスト（左側）の終了 ▲▲▲*/ ?>

<?php $this->start('commandListRight'); /*▼▼▼ コマンドリスト（右側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（右側）-->
<?php if ($isDisplayDeleteShokuzai): ?>
    <li id="commandCancelDelete" class="text-button command-button command-important display-none">削除予定<br>解除</li>
<?php endif; ?>
<?php if (!$isSVR): ?>
    <li id="commandBrowseConfiguration" class="text-button command-button display-none">設定状況<br>確認</li>
    <li id="commandConfigureDiscontinue" class="text-button command-button display-none">食材使用可否<br>取扱終了設定</li>
<?php endif; ?>
<li id="commandDownload" class="text-button command-button display-none">ダウン<br>ロード</li>
<li id="commandUpload" class="text-button command-button display-none">アップ<br>ロード</li>
<li id="commandShowLayerDlUlHistory" class="text-button command-button display-none">ダウンロード/<br>アップロード<br>履歴</li>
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
                <span>表示件数</span>
            </td>
            <td colspan="<?= $colspan ?>">
                <?= $this->AspitFood->numberselect('pageLimit', PageLimit::getValueList(),
                    ['val' => h($searchFormData['pageLimit'])]); ?>
                件
            </td>
        </tr>
        <?php if ($isSVR): ?>
            <tr>
                <td id="kigyoLabel" class="criteria-cell-label-search">
                    <span>企業名<?= $this->AspitFood->loupeIcon(); ?></span>
                    <?php $this->addSearchLayerList('kigyo'); ?>
                </td>
                <td colspan="<?= $colspan ?>">
                    <?= $this->AspitFood->select('kigyo', [],
                        ['class' => 'width-full', 'multiple' => false]) ?>
                </td>
            </tr>
        <?php endif; ?>
        <tr>
            <td id="shiiresakiLabel" class="criteria-cell-label-search">
                <span>仕入先名<?= $this->AspitFood->loupeIcon(); ?></span>
                <?php $this->addSearchLayerList('shiiresaki'); ?>
            </td>
            <td colspan="<?= $colspan ?>">
                <?= $this->AspitFood->select('shiiresaki', [],
                    ['class' => 'width-full', 'multiple' => false]) ?>
            </td>
        </tr>
        <tr>
            <td id="daibunruiLabel" class="criteria-cell-label-search">
                <span>大分類名<?= $this->AspitFood->loupeIcon(); ?></span>
                <?php $this->addSearchLayerList('daibunrui'); ?>
            </td>
            <td>
                <?= $this->AspitFood->select('daibunrui', [],
                    ['class' => 'width-full', 'multiple' => false]) ?>
            </td>
            <?php if ($existChubunrui): ?>
                <td id="chubunruiLabel" class="criteria-cell-label-search">
                    <span>中分類名<?= $this->AspitFood->loupeIcon(); ?></span>
                    <?php $this->addSearchLayerList('chubunrui'); ?>
                </td>
                <td>
                    <?= $this->AspitFood->select('chubunrui', [],
                        ['class' => 'width-full', 'multiple' => false]) ?>
                </td>
            <?php endif; ?>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                <span>企業食材コード</span>
            </td>
            <td colspan="<?= $colspan ?>">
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
                        <?= $this->AspitFood->radio('shokuzaiCodeMethod',
                            CodeMethod::getList(),
                            ['val' => $searchFormData['shokuzaiCodeMethod']]); ?>
                    </div>
                </div>
            </td>
        </tr>

        <tr>
            <td class="criteria-cell-label">
                <span>企業食材名称</span>
            </td>
            <td colspan="<?= $colspan ?>">
                <div id="shokuzaiNameArea">
                    <?= $this->AspitFood->text('shokuzaiName', 50); ?>
                    <?= $this->AspitFood->radio('shokuzaiNameCondition',
                        [1 => '全て含む', 2 => 'いずれかを含む'],
                        ['val' => $searchFormData['shokuzaiNameCondition']]); ?>
                </div>

            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                <span>対象期間</span>
            </td>
            <td colspan="<?= $colspan ?>">
                <?= $this->AspitFood->nengappi('dateBaseDateFrom', $minYear, $maxYear,
                    h($searchFormData['dateBaseDateFrom']), ['prependBlank' => true, 'unlimitedYear' => $isAspit]); ?>
                ～
                <?= $this->AspitFood->nengappi('dateBaseDateTo', $minYear, $maxYear,
                    h($searchFormData['dateBaseDateTo']), ['prependBlank' => true, 'unlimitedYear' => $isAspit]); ?>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">食材絞込条件1</td>
            <td colspan="<?= $colspan ?>">
                <?php
                $hanseihinKubunChecked = [
                    ExistsFilter::ALL         => '',
                    HanseihinKubun::SHOKUZAI  => '',
                    HanseihinKubun::HANSEIHIN => '',
                ];
                $hanseihinKubunChecked[$searchFormData['hanseihinKubun']] = 'checked="checked"';
                ?>
                <label>
                    <input type="radio" name="hanseihinKubun"
                           value="<?= ExistsFilter::ALL ?>" <?= $hanseihinKubunChecked[ExistsFilter::ALL] ?>
                    >全て
                </label>
                <label>
                    <input type="radio" name="hanseihinKubun"
                           value="<?= HanseihinKubun::SHOKUZAI ?>" <?= $hanseihinKubunChecked[HanseihinKubun::SHOKUZAI] ?>
                    >食材
                </label>
                （<label><?= $this->AspitFood->checkbox('isKigyoMainShokuzai', ['checked' => $searchFormData['isKigyoMainShokuzai']]) ?>
                    仕入先と取引がある食材の表示</label>）
                <label>
                    <input type="radio" name="hanseihinKubun"
                           value="<?= HanseihinKubun::HANSEIHIN ?>" <?= $hanseihinKubunChecked[HanseihinKubun::HANSEIHIN] ?>
                    >半製品
                </label>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">食材絞込条件2</td>
            <td id="shokuzaiCriteria2Area" colspan="<?= $colspan ?>">
                <div>
                    <label id="labelFor_isAvailableShokuzai">
                        <?= $this->AspitFood->checkbox('isAvailableShokuzai', ['checked' => $searchFormData['isAvailableShokuzai']]) ?>
                        使用分（使用可能な食材の表示）
                    </label>
                    <label id="labelFor_isUnavailableShokuzai">
                        <?= $this->AspitFood->checkbox('isUnavailableShokuzai', ['checked' => $searchFormData['isUnavailableShokuzai']]) ?>
                        未使用分（現在取扱できない食材の表示）
                    </label>
                    <label id="labelFor_isUnusedShokuzai">
                        <?= $this->AspitFood->checkbox('isUnusedShokuzai', ['checked' => $searchFormData['isUnusedShokuzai']]) ?>
                        全店未使用分（全店舗で未使用の食材の表示）
                    </label>
                </div>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">食材絞込条件3</td>
            <td colspan="<?= $colspan ?>">
                <label>
                    <?= $this->AspitFood->checkbox('isUnmatchedShokuzai', ['checked' => $searchFormData['isUnmatchedShokuzai']]) ?>
                    単価アンマッチ食材の表示（仕入先とのアンマッチ）
                </label>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">食材絞込条件4</td>
            <td colspan="<?= $colspan ?>">
                <label>
                    <?= $this->AspitFood->checkbox('isTankaZeroShokuzai', ['checked' => $searchFormData['isTankaZeroShokuzai']]) ?>
                    単価０円の食材の表示
                </label>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                <span>添付ファイル</span>
            </td>
            <td colspan="<?= $colspan ?>">
                <?= $this->AspitFood->radio('attachFile',
                    [0 => '全て', 1 => 'ファイル有りのみ', 2 => 'ファイル無しのみ'],
                    ['value' => $searchFormData["attachFile"]]) ?>
            </td>
        </tr>
        <?php if ($isShoninRoute): ?>
            <tr>
                <td class="criteria-cell-label">
                    <span>食材承認ルート</span>
                </td>
                <td colspan="<?= $colspan ?>">
                    <?= $this->AspitFood->select('shoninRoute', [],
                        ['class' => 'width-full', 'multiple' => false]) ?>
                </td>
            </tr>
        <?php endif; ?>
        <?php if ($isDisplayDeleteShokuzai): ?>
            <tr>
                <td class="criteria-cell-label">
                    <span>削除予定食材</span>
                </td>
                <td colspan="<?= $colspan ?>">
                    <?php
                    $deleteExpectedFoodOptions = [
                        ExistsFilter::NOT_EXISTS => '削除予定食材を対象としない',
                        ExistsFilter::EXISTS     => '削除予定食材のみを対象とする',
                        ExistsFilter::ALL        => '全て',
                    ];
                    ?>
                    <?= $this->AspitFood->radio('deleteExpectedFood', $deleteExpectedFoodOptions, ['value' => $searchFormData["deleteExpectedFood"]]) ?>
                </td>
            </tr>
        <?php endif; ?>
    </table>
</div>
<?= $this->AspitFood->hidden("kigyoName") ?>
<?= $this->AspitFood->hidden("shiiresakiName") ?>
<?= $this->AspitFood->hidden("daibunruiName") ?>
<?= $this->AspitFood->hidden("chubunruiName") ?>
<?= $this->AspitFood->hidden("shoninRouteName") ?>
<input type="hidden" name="existChubunrui" value="<?= $existChubunrui ? 1 : 0; ?>"/>
<input type="hidden" name="isShoninRoute" value="<?= $isShoninRoute ? 1 : 0; ?>"/>
<input type="hidden" name="isDisplayDeleteShokuzai" value="<?= $isDisplayDeleteShokuzai ? 1 : 0; ?>"/>
<input type="hidden" name="isSVR" value="<?= $isSVR ? 1 : 0; ?>"/>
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

<?= $this->AspitFood->formCreate(NULL, ['id' => 'openTmf430Form', 'type' => 'post', 'target' => 'windowTmf430', 'url' => $this->Url->build(['controller' => 'tmf430', 'prefix' => 'food/master', '_base' => false])]); ?>
<?= $this->AspitFood->hidden('hidFcmode', ['name' => 'fcmode', 'value' => $fcmode]) ?>
<input type="hidden" name="hidShoriMode" value="4">
<input type="hidden" name="hidKigyoShokuzaiCd" value="">
<input type="hidden" name="hidKigyoCd" value="0">
<input type="hidden" name="hidShiiresakiCd" value="0">
<input type="hidden" name="hidGyoshaShokuzaiCd" value="">
<input type="hidden" name="hidShokuzaiId" value="0">
<input type="hidden" name="hidTankaFlg" value="0">
<input type="hidden" name="hidShokuzaiStatus" value="0">
<input type="hidden" name="hidReadOnly" value="0">
<?= $this->AspitFood->formEnd(); ?>

<?= $this->AspitFood->formCreate(NULL, ['id' => 'openTmfk20Form', 'type' => 'post', 'target' => 'windowTmfk20', 'url' => AspitPath::getBaseUrlOfAsp() . '/food/tm_order/tmfk20/default.asp']); ?>
<input type="hidden" name="hidStartMode" value="2">
<?= $this->AspitFood->formEnd(); ?>

<?= $this->AspitFood->formCreate(NULL, ['id' => 'openTmfk00Form', 'type' => 'post', 'target' => 'windowTmfk00', 'url' => AspitPath::getBaseUrlOfAsp() . '/food/tm_order/tmfk00/default.asp']); ?>
<input type="hidden" name="hidStartMode" value="2">
<?= $this->AspitFood->formEnd(); ?>

<?= $this->AspitFood->formCreate(NULL, ['id' => 'toTmf481Form', 'type' => 'post', 'url' => $this->Url->build(['controller' => 'tmf481', 'prefix' => 'food/master', '_base' => false])]); ?>
<?= $this->AspitFood->formEnd(); ?>
<?= $this->AspitFood->formCreate(NULL, ['id' => 'toTmf482Form', 'type' => 'post', 'url' => $this->Url->build(['controller' => 'tmf482', 'prefix' => 'food/master', '_base' => false])]); ?>
<?= $this->AspitFood->formEnd(); ?>

<?php /* ▼▼▼ ダウンロード用フォーム ▼▼▼ */ ?>
<?= $this->Form->create(NULL, ['id' => 'downloadFileForm', 'type' => 'post', 'url' => $this->Url->build(['action' => 'downloadFile', '_base' => false])]); ?>
<?= $this->AspitFood->hidden("sourceType", ["value" => ""]) ?>
<?= $this->AspitFood->hidden("shoriId", ["value" => ""]) ?>
<?= $this->Form->end(); ?>
<?php /* ▲▲▲ ダウンロード用フォーム ▲▲▲ */ ?>
