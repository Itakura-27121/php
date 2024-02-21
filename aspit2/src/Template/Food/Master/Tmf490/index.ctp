<?php
//インポート
use App\Common\Enum\ExtJsLib;
use App\Common\Enum\Food\CodeMethod;
use App\Common\Enum\Food\ExistsFilter;
use App\Common\Enum\PageLimit;
use App\Common\Utility\AspitPath;
use App\View\AspitFoodView;

/**
 * 「業者食材一覧」の初期表示画面のCTPファイル。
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
 * @var array         $searchFormData
 * @var string        $minYear
 * @var string        $maxYear
 * @var bool          $isDisplayKigyoInfoUpdateButton
 * @var bool          $isDisplayDeleteShokuzai
 * @var bool          $existChubunrui
 * @var bool          $isDisplayPerTenpoDownloadButton
 * @var bool          $isChoai
 * @version  Rev 18.9.6   No.18_041  食材マスタ関連機能改修 新規作成 by 村井
 * @version  Rev 18.9.6   No.18_041  食材マスタ関連機能改修 修正 by 吉村
 * @version  Rev 23.5.25  V2A9-488 トーホー様買掛システム（1次フェーズ）（s-1190） by 中間
 * @version  Rev 23.12.25  V2A9-861 トーホー様買掛システム（2次フェーズ）（s-1263） by 中間
 */
$colspan = $existChubunrui ? 3 : 1;

//テーブルの縦横固定が必要なため、fixed_midashi.jsを利用
$this->addExtJsLib(ExtJsLib::FIXED_MIDASHI);
?>

<?php $this->start('commandListLeft'); /*▼▼▼ コマンドリスト（左側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（左側）-->
<?php if (!$isChoai): ?>
    <li id="commandInsertNewData" class="text-button command-button display-none">新規登録</li>
    <li id="commandConfigureDisplayItem" class="text-button command-button display-none">表示項目<br>設定</li>
<?php endif; ?>
<li id="commandConfigureDownloadOutputItem" class="text-button command-button display-none">ダウンロード<br>出力項目設定</li>
<?php $this->end(); /*▲▲▲ コマンドリスト（左側）の終了 ▲▲▲*/ ?>

<?php $this->start('commandListRight'); /*▼▼▼ コマンドリスト（右側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（右側）-->
<li id="commandCancelDelete" class="text-button command-button command-important display-none">削除予定<br>解除</li>
<li id="commandConfirm" class="text-button command-button command-important display-none">確認</li>
<?php if ($isDisplayKigyoInfoUpdateButton): ?>
    <li id="commandUpdateKigyoInfo" class="text-button command-button command-important display-none">企業情報<br>上書更新</li>
<?php endif; ?>
<?php if (!$isChoai): ?>
    <li id="commandBrowseConfiguration" class="text-button command-button display-none">設定状況<br>確認</li>
    <li id="commandConfigureDiscontinue" class="text-button command-button display-none">食材使用可否<br>取扱終了設定</li>
    <li id="commandDownload" class="text-button command-button display-none">ダウン<br>ロード</li>
<?php endif; ?>
<?php if ($isDisplayPerTenpoDownloadButton or $isChoai): ?>
    <li id="commandPerTenpoDownload" class="text-button command-button display-none">店舗毎単価<br>ダウン<br>ロード</li>
<?php endif; ?>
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
        <div class="title-sub"><?= lfToBr(h($subTitle)); ?>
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
        <tr>
            <td id="kigyoLabel" class="criteria-cell-label-search">
                <span>企業名<?= $this->AspitFood->loupeIcon(); ?></span>
                <?php $this->addSearchLayerList('kigyo'); ?>
            </td>
            <td colspan="<?= $colspan ?>">
                <?= $this->AspitFood->select('kigyo', [], ['class' => 'width-full']); ?>
            </td>
        </tr>
        <tr>
            <td id="daibunruiLabel" class="criteria-cell-label-search">
                <span>大分類名<?= $this->AspitFood->loupeIcon(); ?></span>
                <?php $this->addSearchLayerList('daibunrui'); ?>
            </td>
            <td>
                <?= $this->AspitFood->select('daibunrui', [], ['class' => 'width-full']); ?>
            </td>
            <?php if ($existChubunrui): ?>
                <td id="chubunruiLabel" class="criteria-cell-label-search">
                    <span>中分類名<?= $this->AspitFood->loupeIcon(); ?></span>
                    <?php $this->addSearchLayerList('chubunrui'); ?>
                </td>
                <td>
                    <?= $this->AspitFood->select('chubunrui', [], ['class' => 'width-full']); ?>
                </td>
            <?php endif; ?>
        </tr>
        <?php if ($isChoai): ?>
            <tr>
                <td id="shiiresakiLabel" class="criteria-cell-label-search">
                    <span>仕入先名<?= $this->AspitFood->loupeIcon(); ?></span>
                    <?php $this->addSearchLayerList('shiiresaki'); ?>
                </td>
                <td colspan="<?= $colspan ?>">
                    <?= $this->AspitFood->select('shiiresaki', [], ['class' => 'width-full']); ?>
                </td>
            </tr>
        <?php endif; ?>
        <tr>
            <td class="criteria-cell-label">
                <span>仕入先食材コード</span>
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
                        <?= $this->AspitFood->radio('shokuzaiCodeMethod', CodeMethod::getList(),
                            ['val' => $searchFormData['shokuzaiCodeMethod']]); ?>
                    </div>
                </div>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                <span>仕入先食材名称</span>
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
                <span>配送パターン</span>
            </td>
            <td colspan="<?= $colspan ?>">
                <?= $this->AspitFood->select('haisouPattern', [], ['class' => 'width-full']); ?>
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
            <td class="criteria-cell-label">
                <span>取扱食材</span>
            </td>
            <td colspan="<?= $colspan ?>">
                <?= $this->AspitFood->radio('usingShokuzai',
                    [0 => '全て', 1 => '取扱中', 2 => '取扱終了'],
                    ['val' => 1]); ?>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">食材絞込条件1</td>
            <td colspan="<?= $colspan ?>">
                <div id="shokuzaiCriteria1Area">
                    <label>
                        <?= $this->AspitFood->checkbox('isYetShoninShokuzai'); ?>
                        企業にて未承認の食材を表示
                    </label>
                    <label>
                        <?= $this->AspitFood->checkbox('isShoninShokuzai'); ?>
                        企業にて承認済みの食材を表示
                    </label>
                    <label>
                        <?= $this->AspitFood->checkbox('isRefusedShokuzai'); ?>
                        企業にて却下の食材を表示
                    </label>
                </div>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">食材絞込条件2</td>
            <td colspan="<?= $colspan ?>">
                <label>
                    <?= $this->AspitFood->checkbox('isYetConfirmedShokuzai'); ?>
                    企業にて更新の食材で未確認の食材を表示
                </label>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">食材絞込条件3</td>
            <td colspan="<?= $colspan ?>">
                <label>
                    <?= $this->AspitFood->checkbox('isUnmatchedShokuzai'); ?>
                    単価アンマッチ食材の表示
                </label>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">食材絞込条件4</td>
            <td colspan="<?= $colspan ?>">
                <label>
                    <?= $this->AspitFood->checkbox('isTankaZeroShokuzai'); ?>
                    単価０円の食材を表示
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
                    ['val' => $searchFormData["attachFile"]]); ?>
            </td>
        </tr>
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
                    <?= $this->AspitFood->radio('deleteExpectedFood', $deleteExpectedFoodOptions, ['val' => $searchFormData["deleteExpectedFood"]]); ?>
                </td>
            </tr>
        <?php endif; ?>
    </table>
</div>
<?= $this->AspitFood->hidden("downloadLogProgramId") ?>
<?= $this->AspitFood->hidden("kigyoName") ?>
<?= $this->AspitFood->hidden("daibunruiName") ?>
<?= $this->AspitFood->hidden("chubunruiName") ?>
<?= $this->AspitFood->hidden("haisouPatternName") ?>
<input type="hidden" name="existChubunrui" value="<?= $existChubunrui ? 1 : 0; ?>"/>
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
<div class="layer-description" id="description_fileUpload">
    <div class="flexbox-space-between">
        <div class="title-main">「ファイルアップロード」の説明</div>
        <div>
            <div class="layer-closer-description layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <div class="description-text">
        <table class="criteria-table">
            <thead>
            <tr>
                <td class="criteria-cell-label">ファイルアップロードでの仕入先食材コード更新手順</td>
            </tr>
            </thead>
            <tbody>
            <tr>
                <td>
                    <ol>
                        <li>
                            この「アップロード」の小窓をいったん閉じたうえで、食材マスタの「ダウンロード出力項目設定」<br>
                            画面からダウンロードするファイルの項目に「新仕入先食材コード」を追加してください。
                        </li>
                        <li>
                            更新元となる食材の情報を取得するため、食材マスタの「ダウンロード」より実行し、<br>
                            その結果を「ダウンロード／アップロード履歴」からダウンロードしてください。
                        </li>
                        <li>
                            ダウンロードしたファイルにて、仕入先食材コードを変更したい食材の「新仕入先食材コード」<br>
                            項目に、変更後の仕入先食材コードを記載してください。<br>
                            ※設定する新仕入先食材コードは、仕入先食材コードの採番ルールにのっとってください<br>
                            ※変更を行わない食材は、新仕入先食材コードは未設定のままで構いません
                        </li>
                        <li>
                            この「アップロード」の小窓を再度開き、編集したファイルを選択、送信してください。<br>
                            ※アップロードした結果は、「ダウンロード／アップロード履歴」からご確認ください。
                        </li>
                    </ol>
                </td>
            </tr>
            </tbody>
        </table>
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

<?= $this->AspitFood->formCreate(NULL, ['id' => 'openTmf210Form', 'type' => 'post', 'target' => 'windowTmf210', 'url' => $this->Url->build(['controller' => 'tmf210', 'prefix' => 'food/master', '_base' => false])]); ?>
<input type="hidden" name="shoriMode">
<input type="hidden" name="selectedKigyoCode">
<input type="hidden" name="shokuzaiId">
<input type="hidden" name="isChoai" value="<?= $isChoai ? 1 : 0; ?>">
<?= $this->AspitFood->formEnd(); ?>

<?= $this->AspitFood->formCreate(NULL, ['id' => 'openTmfk20Form', 'type' => 'post', 'target' => 'windowTmfk20', 'url' => AspitPath::getBaseUrlOfAsp() . '/food/tm_order/tmfk20/default.asp']); ?>
<input type="hidden" name="hidStartMode" value="2">
<?= $this->AspitFood->formEnd(); ?>

<?= $this->AspitFood->formCreate(NULL, ['id' => 'openTmfk00Form', 'type' => 'post', 'target' => 'windowTmfk00', 'url' => AspitPath::getBaseUrlOfAsp() . '/food/tm_order/tmfk00/default.asp']); ?>
<input type="hidden" name="hidStartMode" value="2">
<?= $this->AspitFood->formEnd(); ?>

<?= $this->AspitFood->formCreate(NULL, ['id' => 'toTmf491Form', 'type' => 'post', 'url' => $this->Url->build(['controller' => 'tmf491', 'prefix' => 'food/master', '_base' => false])]); ?>
<?= $this->AspitFood->formEnd(); ?>
<?= $this->AspitFood->formCreate(NULL, ['id' => 'toTmf492Form', 'type' => 'post', 'url' => $this->Url->build(['controller' => 'tmf492', 'prefix' => 'food/master', '_base' => false])]); ?>
<input type="hidden" name="isChoai" value="<?= $isChoai ? 1 : 0; ?>">
<?= $this->AspitFood->formEnd(); ?>

<?php /* ▼▼▼ ダウンロード用フォーム ▼▼▼ */ ?>
<?= $this->Form->create(NULL, ['id' => 'downloadFileForm', 'type' => 'post', 'url' => $this->Url->build(['action' => 'downloadFile', '_base' => false])]); ?>
<?= $this->AspitFood->hidden("sourceType", ["value" => ""]) ?>
<?= $this->AspitFood->hidden("shoriId", ["value" => ""]) ?>
<?= $this->Form->end(); ?>
<?php /* ▲▲▲ ダウンロード用フォーム ▲▲▲ */ ?>
