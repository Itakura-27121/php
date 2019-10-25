<?php
//インポート
use App\Common\Enum\Food\FcMode;
use App\Common\Enum\UserType;
use App\View\AspitFoodView;

/**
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
 * @var bool          $bumonExistsFlag
 * @var bool          $summaryBunruiExistsFlag
 * @var int           $minYear
 * @var int           $maxYear
 * @var string        $shiireDateLabel
 * @var mixed[]       $kigyoNameList
 * @var mixed[]       $tenpoNameList
 * @version Rev 19.10.25  No.19_035 店舗名のリンクを押すと店舗セレクトのクリック時挙動が走る不具合の修正 by 小川
 */
?>

<?php $this->start('commandListLeft'); /*▼▼▼ コマンドリスト（左側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（左側）-->
<li id="commandPreview" class="text-button command-button display-none">プレビュー</li>
<?php $this->end(); /*▲▲▲ コマンドリスト（左側）の終了 ▲▲▲*/ ?>

<?php $this->start('commandListRight'); /*▼▼▼ コマンドリスト（右側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（右側）-->
<li id="commandOutputHistory" class="text-button command-button display-none">出力履歴</li>
<li id="commandConfigurePdf" class="text-button command-button display-none">帳票設定</li>
<?php if ($urlOfBackToMenu): ?>
    <li id="commandBackToMenu" class="text-button command-button display-none">メニュー<br>に戻る</li>
<?php else: ?>
    <li id="commandBackToTop" class="text-button command-button">ＴＯＰ<br>に戻る</li>
<?php endif; ?>
<?php $this->end(); /*▲▲▲ コマンドリスト（右側）の終了 ▲▲▲*/ ?>

<?php $this->start('titleContents'); /*▼▼▼ タイトルコンテンツの開始 ▼▼▼*/ ?>
<!--タイトルコンテンツ-->
<div class="flexbox-space-between">
    <div>
        <div class="title-main"><?= h($mainTitle); ?></div>
        <div class="title-sub"><?= h($subTitle); ?></div>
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

<?= $this->AspitFood->hidden('previewShoriId', ['id' => 'idPreviewShoriId_search', 'value' => '']) ?>
<?= $this->AspitFood->hidden('previewCreateDateTime', ['id' => 'idPreviewCreateDateTime_search', 'value' => '']) ?>
<?= $this->AspitFood->hidden('previewSessionId', ['id' => 'idPreviewSessionId_search', 'value' => '']) ?>
<?= $this->AspitFood->hidden('PDFWorkTableShoriId', ['id' => 'idPDFWorkTableShoriId_search', 'value' => '']) ?>
<?= $this->AspitFood->hidden('formType', ['id' => 'idFormTypeSearch', 'value' => 'search']) ?>
<?= $this->AspitFood->hidden('outputType', ['id' => 'idOutputType', 'value' => '']) ?>
<?= $this->AspitFood->hidden('batchId', ['id' => 'idBatchIdSearch', 'value' => '']) ?>
<?= $this->AspitFood->hidden('selectTenpoList', ['id' => 'tempSelectTenpoList', 'value' => '']) ?>
<?= $this->AspitFood->hidden('fcMode', ['value' => $fcmode]) ?>

<div class="criteria-none-tab">
    <div class="criteria-none-tab-area">
        <div id="actionResetCriteria" class="reset-criteria-button text-button">
            <?= $this->AspitFood->resetIcon(); ?>入力リセット
        </div>
    </div>
    <table id="criteriaTable" class="criteria-table">
        <tr>
            <td class="criteria-cell-label" rowspan="2">
                <label><?= h($shiireDateLabel) ?></label>
                <input type="hidden" id="idShiireDateLabel" name="shiireDateLabel"
                       value="<?= h($shiireDateLabel) ?>">
            </td>
            <td colspan="3">
                <div class="flexbox-flex-start">
                    <?= $this->AspitFood->radio('targetRangeDateKubun', ['0' => '単日指定', '1' => '範囲指定'], ['val' => '1']); ?>
                </div>
            </td>
        </tr>
        <tr>
            <td colspan="3">
                <div id="idGetsudo" class="display-none">
                    <?= $this->AspitFood->nengappi('targetDate', $minYear, $maxYear, h($searchFormData['targetDate'])); ?>
                </div>
                <div id="idRangeDate">
                    <?= $this->AspitFood->nengappi('targetRangeDateFrom', $minYear, $maxYear, h($searchFormData['targetRangeDateFrom'])); ?>
                    ～
                    <?= $this->AspitFood->nengappi('targetRangeDateTo', $minYear, $maxYear, h($searchFormData['targetRangeDateTo'])); ?>
                </div>
            </td>
        </tr>
        <?php if ($summaryBunruiExistsFlag): ?>
            <tr>
                <td class="criteria-cell-label">
                    <label>集計単位</label>
                </td>
                <td colspan="3">
                    <div class="flexbox-flex-start">
                        <?= $this->AspitFood->radio('summaryUnit', ['1' => '大分類', '2' => '集計分類'], ['val' => '1']); ?>
                    </div>
                </td>
            </tr>
        <?php else: ?>
            <input type="hidden" name="summaryUnit" value="0">
        <?php endif; ?>
        <?php if ($this->getAspitSession()->workUserType() !== UserType::TENPO): ?>
            <tr>
                <td class="criteria-cell-label">
                    <label>出力単位</label>
                </td>
                <td colspan="3">
                    <div class="flexbox-flex-start">
                        <?= $this->AspitFood->radio('outputUnit', ['1' => '地区別', '2' => '業態別'], ['val' => '1']); ?>
                    </div>
                </td>
            </tr>
        <?php else: ?>
            <input type="hidden" name="outputUnit" value="0">
        <?php endif; ?>
        <?php if ($this->getAspitSession()->workUserType() !== UserType::TENPO || $bumonExistsFlag): ?>
            <tr>
                <td class="criteria-cell-label">
                    <label>明細単位</label>
                </td>
                <td colspan="3">
                    <div class="flexbox-flex-start">
                        <?php if ($this->getAspitSession()->workUserType() === UserType::TENPO): ?>
                            <?= $this->AspitFood->radio('meisaiUnit', ['1' => '店舗', '2' => '部門', '3' => '店舗/部門'], ['val' => '1']); ?>
                        <?php elseif ($bumonExistsFlag): ?>
                            <?= $this->AspitFood->radio('meisaiUnit', ['1' => '店舗', '2' => '部門', '3' => '店舗/部門', '4' => '無'], ['val' => '1']); ?>
                        <?php else: ?>
                            <?= $this->AspitFood->radio('meisaiUnit', ['1' => '店舗', '4' => '無'], ['val' => '1']); ?>
                        <?php endif; ?>
                    </div>
                </td>
            </tr>
        <?php else: ?>
            <input type="hidden" name="meisaiUnit" value="0">
        <?php endif; ?>
        <tr>
            <?php if ($this->getAspitSession()->workUserType() !== UserType::TENPO): ?>
                <td class="criteria-cell-label">
                    <label id="idChikuOrGyotaiLabel">地区計</label>
                </td>
                <td>
                    <div class="flexbox-flex-start">
                        <?= $this->AspitFood->radio('summaryOnOff', ['1' => '有', '2' => '無'], ['val' => '1']); ?>
                    </div>
                </td>
            <?php else: ?>
                <input type="hidden" name="summaryOnOff" value="0">
            <?php endif; ?>
            <td class="criteria-cell-label">
                <label>総合計</label>
            </td>
            <td colspan="3">
                <div class="flexbox-flex-start">
                    <?= $this->AspitFood->radio('totalOnOff', ['1' => '有', '2' => '無'], ['val' => '1']); ?>
                </div>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                <label class="description">
                    科目集計
                    <input type="hidden" class="id" value="description_kamokuSummary">
                </label>
            </td>
            <td>
                <div class="flexbox-flex-start">
                    <?= $this->AspitFood->radio('kamokuSummaryType', ['1' => '実績', '2' => 'マスタ', '3' => '無'], ['val' => '2']); ?>
                </div>
            </td>
            <td class="criteria-cell-label">
                <label class="description">
                    大分類構成比
                    <input type="hidden" class="id" value="description_daibunruiRatio">
                </label>
            </td>
            <td>
                <div class="flexbox-flex-start">
                    <?= $this->AspitFood->radio('daibunruiRatioType', ['1' => '科目合計比', '2' => '仕入合計比'], ['val' => '1']); ?>
                </div>
            </td>
        </tr>
        <?php if ($fcmode === FcMode::FC_SEE || $fcmode === FcMode::FC_SER): ?>
            <tr>
                <td class="criteria-cell-label" id="idKigyoSelect">
                    <?php if ($fcmode === FcMode::FC_SEE): ?>
                        <label for="kigyoCode">企業名(R)</label>
                    <?php else: ?>
                        <label for="kigyoCode">企業名(E)</label>
                    <?php endif; ?>
                    <?php $this->addSearchLayerList('kigyo'); ?>
                </td>
                <td colspan="3">
                    <select name="kigyoCode" id="kigyoCode" class="width-full">
                        <option>選択なし</option>
                    </select>
                </td>
            </tr>
        <?php else: ?>
            <input type="hidden" id="kigyoCode" name="kigyoCode" value="0">
        <?php endif; ?>
        <input type="hidden" id="stringKigyoName" name="stringKigyoName" value="">
        <?php if ($this->getAspitSession()->workUserType() !== UserType::TENPO): ?>
            <tr>
                <td class="criteria-cell-label-search" id="idTenpoSearch">
                    店舗名<?= $this->AspitFood->loupeIcon(); ?>
                    <?php $this->addSearchLayerList('tenpo'); ?>
                </td>
                <td colspan="3">
                    <select name="tenpoPkey[]" id="tenpoPkey" class="width-full" multiple size="6">
                        <option>選択なし</option>
                    </select>
                    <input type="hidden" id="selectedTenpo" name="selectedTenpo" value="">
                </td>
            </tr>
        <?php else: ?>
            <input type="hidden" id="tenpoPkey" name="tenpoPkey[]" value="">
            <input type="hidden" id="selectedTenpo" name="selectedTenpo" value="">
        <?php endif; ?>
        <input type="hidden" id="tenpoPkeyList" name="tenpoPkeyList" value="">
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
<div id="idCautionNote" class="font-bold base-color-text flexbox-center">
    伝票の登録・修正内容は一定時間ごとに開始する処理で帳票に反映されます。<br>
    処理の終了時間はデータ量により前後しますのでご了承ください。
</div>
<?php $this->end(); /*▲▲▲ 要求部追加コンテンツの終了 ▲▲▲*/ ?>

<?php $this->start('descriptions'); /*▼▼▼ 項目説明レイヤの開始 ▼▼▼*/ ?>
<div class="layer-description" id="description_kamokuSummary">
    <div class="flexbox-space-between">
        <div class="title-main">「科目集計」の説明</div>
        <div>
            <div class="layer-closer-description layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <div class="description-text">
        ・実績<br>
        　・・・　科目毎の集計を実績から抽出したい場合に選択してください。<br>
        <br>
        ・マスタ<br>
        　・・・　科目毎の集計をマスタ設定から抽出したい場合に選択してください。<br>
        <br>
        ・無<br>
        　・・・　科目毎の集計を行わない場合に選択してください。<br>
    </div>
</div>
<div class="layer-description" id="description_daibunruiRatio">
    <div class="flexbox-space-between">
        <div class="title-main">「大分類構成比」の説明</div>
        <div>
            <div class="layer-closer-description layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <div class="description-text">
        ・科目合計比<br>
        　・・・　各分類の構成比を科目合計に対しての比率として表示します。<br>
        <br>
        ・仕入合計比<br>
        　・・・　各分類の構成比を仕入合計に対しての比率として表示します。<br>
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
<input type="hidden" id="idUserType" value="<?= h($this->getAspitSession()->workUserType()) ?>">
<?= $this->AspitFood->formCreate(NULL, ['id' => 'downloadFileForm', 'type' => 'post', 'url' => $this->Url->build(['action' => 'downloadFile', '_base' => false])]); ?>
<input name="fileName" id="fileName" type="hidden">
<input name="isFileServer" id="isFileServer" type="hidden">
<?= $this->Form->end(); ?>
