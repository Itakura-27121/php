<?php
//インポート
use App\Common\Enum\Food\CodeMethod;
use App\View\AspitFoodView;

/**
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・BaseAspitFoodControllerで設定したView変数
 * @var string        $urlOfBackToMenu
 * @var string        $mainTitle
 * @var string        $subTitle
 * @var string        $categoryId
 * @var string        $fcmode
 * @var string        $tenpoKubun
 * @var string        $baseDate
 * @var bool          $isAspit
 * @var bool          $isTenpo
 * ・コントローラーで設定したView変数
 * @var string        $minYear
 * @var string        $maxYear
 * @var mixed[]       $searchFormData
 * @var string        $useReportType
 * @var string        $useReportStartYM
 * @var array         $settingList
 *
 * @version  Rev 19.7.25  No.18_015 軽減税率対応(s-57) - ③受発注：出力機能 by 村井
 * @version  Rev 25.1.14  V2A9-1010 仕入先営業所毎の消費税計算対応（s-1303） by メーダーヴィ
 */
?>

<?php $this->start('commandListLeft'); /*▼▼▼ コマンドリスト（左側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（左側）-->
<li id="commandPreview" class="text-button command-button">プレビュー</li>
<?php $this->end(); /*▲▲▲ コマンドリスト（左側）の終了 ▲▲▲*/ ?>

<?php $this->start('commandListRight'); /*▼▼▼ コマンドリスト（右側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（右側）-->
<li id="commandDownload" class="text-button command-button">ダウン<br>ロード</li>
<li id="commandOutputLog" class="text-button command-button">出力履歴</li>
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
<?= $this->Form->create(NULL, ['id' => 'searchForm', 'type' => 'post']); ?>
<div class="criteria-tab-area flexbox-space-between">
    <div id="criteriaTab_k" class="criteria-tab-item criteria-tab-item-on">買掛元帳</div>
    <div id="criteriaTab_s" class="criteria-tab-item criteria-tab-item-off">仕入帳</div>
    <div class="criteria-tab-after">
        <div id="actionResetCriteria" class="reset-criteria-button text-button">
            <?= $this->AspitFood->resetIcon(); ?>入力リセット
        </div>
    </div>
</div>

<div>
    <input type="hidden" name="dummyTabPage" id="dummyTabPage" value="1"/>
    <input type="hidden" name="useReportType" id="useReportType" value="<?= h($useReportType) ?>"/>
    <input type="hidden" name="useReportStartYM" id="useReportStartYM" value="<?= h($useReportStartYM) ?>"/>
    <input type="hidden" name="commandType" id="commandType" value=""/>
    <input type="hidden" name="isTenpo" id="isTenpo" value="<?= h($isTenpo) ?>"/>
    <input type="hidden" name="pageNumber" id="pageNumber" value="1"/>
    <input type="hidden" name="createDateTime" id="createDateTime" value=""/>
    <input type="hidden" name="newPageMethod" id="newPageMethod" value=""/>
    <input type="hidden" name="meisaiOutputContentsMethod" id="meisaiOutputContentsMethod" value=""/>
    <input type="hidden" name="meisaiOutputContentsCheckBox" id="meisaiOutputContentsCheckBox" value=""/>
    <input type="hidden" name="shoriID" id="shoriID" value="">
    <input type="hidden" name="batchId" id="batchId" value="">
    <input type="hidden" name="view03Close" id="view03Close" value="0">
    <input type="hidden" name="view03First" id="view03First" value="1">
    <input type="hidden" name="retryCount" id="retryCount" value="0">
</div>

<div class="criteria-tab-content" id="criteriaTabContent_k">
    <table id="criteriaTable_k" class="criteria-table">
        <tr>
            <td class="criteria-cell-label">
                <label for="targetMonthArea_k">対象月度</label>
            </td>
            <td>
                <div id="targetMonthArea_k">
                    <?= $this->AspitFood->numberselect('targetYearFrom_k', range($minYear, $maxYear), ['id' => 'targetYearFrom_k', 'val' => h($searchFormData['defaultGetsudo']->format('Y'))]); ?>
                    <label for="targetYearFrom_k">年</label>
                    <?= $this->AspitFood->numberselect('targetMonthFrom_k', range(1, 12), ['id' => 'targetMonthFrom_k', 'val' => h($searchFormData['defaultGetsudo']->format('n'))]); ?>
                    <label for="targetMonthFrom_k">月度　～　</label>
                    <?= $this->AspitFood->numberselect('targetPeriod_k', range(1, 12), ['id' => 'targetPeriod_k', 'val' => '1']); ?>
                    <label for="targetPeriod_k">ヶ月分</label>
                </div>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                <label class="description">
                    明細出力内容
                    <input type="hidden" class="id" value="description_meisaiOutputContents">
                    <?php /* ↑は押下時に表示する項目説明レイヤのIDを指定します */ ?>
                </label>
            </td>
            <td>
                <?= $this->AspitFood->radio('meisaiOutputContentsMethod_k', ['1' => '店舗合計', '2' => '部門合計', '8' => '営業所合計', '3' => '科目合計', '4' => '伝票合計(店舗部門順)', '9' => '伝票合計(仕入先営業所順)', '5' => '伝票明細(店舗部門順)', '10' => '伝票明細(仕入先営業所順)'], ['val' => '5']) ?>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                <label class="description">
                    小計表示
                    <input type="hidden" class="id" value="description_subtotal">
                    <?php /* ↑は押下時に表示する項目説明レイヤのIDを指定します */ ?>
                </label>
            </td>
            <td>
                <label>
                    <?= $this->AspitFood->checkbox('subtotalGyotaiCheckBox_k', ['checked' => '0']) ?>業態小計
                </label>
                <label>
                    <?= $this->AspitFood->checkbox('subtotalChikuCheckBox_k', ['checked' => '0']) ?>地区小計
                </label>
                <label>
                    <?= $this->AspitFood->checkbox('subtotalTenpoCheckBox_k', ['checked' => '1']) ?>店舗小計
                </label>
                <label>
                    <?= $this->AspitFood->checkbox('subtotalBumonCheckBox_k', ['checked' => '1']) ?>部門小計
                </label>
                <label>
                    <?= $this->AspitFood->checkbox('subtotalEigyoushoCheckBox_k', ['checked' => '0']) ?>営業所小計
                </label>
                <label>
                    <?= $this->AspitFood->checkbox('subtotalKamokuCheckBox_k', ['checked' => '0']) ?>科目小計
                </label>
                <label>
                    <?= $this->AspitFood->checkbox('subtotalVoucherCheckBox_k', ['checked' => '1']) ?>伝票小計
                </label>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                <label for="shiiresakiCode_k">仕入先コード</label>
            </td>
            <td>
                <div class="flexbox-flex-start">
                    <div id="shiiresakiCodeRangeArea_k">
                        <?= $this->AspitFood->text('shiiresakiCodeFrom_k', 8, ['class' => 'numeric-13', 'val' => h($searchFormData['shiiresakiCodeFrom_k'])]); ?>
                        ～
                        <?= $this->AspitFood->text('shiiresakiCodeTo_k', 8, ['class' => 'numeric-13', 'val' => h($searchFormData['shiiresakiCodeTo_k'])]); ?>
                    </div>
                    <div id="shiiresakiCodeListArea_k" class="display-none">
                        <textarea name="shiiresakiCodeList_k" id="shiiresakiCodeList_k" title="コード(複数)"
                                  rows="5"><?= h($searchFormData['shiiresakiCodeList_k']) ?></textarea>
                    </div>
                    <div id="shiiresakiCodeMethodArea_k">
                        <?= $this->AspitFood->radio('shiiresakiCodeMethod_k', [CodeMethod::VALUE => '値指定', CodeMethod::MULTIPLE => '複数指定', CodeMethod::RANGE => '範囲指定'], ['val' => CodeMethod::VALUE]); ?>
                    </div>
                </div>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                <label for="shiiresakiName_k">仕入先名</label>
            </td>
            <td class="cell-criteria-field">
                <?= $this->AspitFood->text('shiiresakiName_k', 100, ['val' => h($searchFormData['shiiresakiName_k'])]); ?>
                　部分一致（複数指定の場合は、スペース区切り
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                <label>自社仕入先コード</label>
            </td>
            <td>
                <div class="flexbox-flex-start">
                    <div id="houseShiiresakiCodeRangeArea_k">
                        <?= $this->AspitFood->text('houseShiiresakiCodeFrom_k', 8, ['class' => 'alphabet', 'val' => h($searchFormData['houseShiiresakiCodeFrom_k'])]); ?>
                        ～
                        <?= $this->AspitFood->text('houseShiiresakiCodeTo_k', 8, ['class' => 'alphabet', 'val' => h($searchFormData['houseShiiresakiCodeTo_k'])]); ?>
                    </div>
                    <div id="houseShiiresakiCodeListArea_k" class="display-none">
                        <textarea name="houseShiiresakiCodeList_k" id="houseShiiresakiCodeList_k" title="コード(複数)"
                                  rows="5"><?= h($searchFormData['houseShiiresakiCodeList_k']) ?></textarea>
                    </div>
                    <div id="houseShiiresakiCodeMethodArea_k">
                        <?= $this->AspitFood->radio('houseShiiresakiCodeMethod_k', [CodeMethod::VALUE => '値指定', CodeMethod::MULTIPLE => '複数指定', CodeMethod::RANGE => '範囲指定'], ['val' => CodeMethod::VALUE]); ?>
                    </div>
                </div>
            </td>
        </tr>
    </table>
</div>

<div class="criteria-tab-content display-none" id="criteriaTabContent_s">
    <table id="criteriaTable_s" class="criteria-table">
        <tr>
            <td class="criteria-cell-label" rowspan="2">
                <label for="targetDate_s">対象日</label>
            </td>
            <td class="cell-criteria-field">
                <?= $this->AspitFood->radio('targetDateModeMethod_s', ['1' => '月度指定', '2' => '日付指定（精算仕入日）'], ['val' => '1']); ?>
            </td>
        </tr>
        <tr>
            <td>
                <div id="targetMonthArea_s">
                    <?= $this->AspitFood->numberselect('targetYMFrom_s_Y', range($minYear, $maxYear), ['id' => 'targetYMFrom_s_Y', 'val' => h($searchFormData['defaultGetsudo']->format('Y'))]); ?>
                    <label for="targetYMFrom_s_Y">年</label>
                    <?= $this->AspitFood->numberselect('targetYMFrom_s_M', range(1, 12), ['id' => 'targetYMFrom_s_M', 'val' => h($searchFormData['defaultGetsudo']->format('n'))]); ?>
                    <label for="targetYMFrom_s_M">月度　～　</label>
                    <?= $this->AspitFood->numberselect('targetYMTo_s_Y', range($minYear, $maxYear), ['id' => 'targetYMTo_s_Y', 'val' => h($searchFormData['defaultGetsudo']->format('Y'))]); ?>
                    <label for="targetYMTo_s_Y">年</label>
                    <?= $this->AspitFood->numberselect('targetYMTo_s_M', range(1, 12), ['id' => 'targetYMTo_s_M', 'val' => h($searchFormData['defaultGetsudo']->format('n'))]); ?>
                    <label for="targetYMTo_s_M">月度</label>
                    <input type="hidden" name="targetYMFrom_s_D" id="targetYMFrom_s_D" value="01">
                    <input type="hidden" name="targetYMTo_s_D" id="targetYMTo_s_D" value="01">
                </div>
                <div id="targetDateArea_s">
                    <?= $this->AspitFood->nengappi('targetDateFrom_s', $minYear, $maxYear, h($searchFormData['targetDateFrom_s']), ['prependBlank' => false, 'unlimitedYear' => false, 'withoutWeek' => false, 'disabled' => false]); ?>
                    ～
                    <?= $this->AspitFood->nengappi('targetDateTo_s', $minYear, $maxYear, h($searchFormData['targetDateTo_s']), ['prependBlank' => false, 'unlimitedYear' => false, 'withoutWeek' => false, 'disabled' => false]); ?>
                </div>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                <label class="description">
                    改ページ単位
                    <input type="hidden" class="id" value="description_newPage">
                    <?php /* ↑は押下時に表示する項目説明レイヤのIDを指定します */ ?>
                </label>
            </td>
            <td>
                <?php if ($isTenpo): ?>
                    <?= $this->AspitFood->radio('newPageMethod_s', ['1' => '仕入先単位', '3' => '部門単位', '4' => '営業所単位'], ['val' => '1']) ?>
                <?php else: ?>
                    <?= $this->AspitFood->radio('newPageMethod_s', ['1' => '仕入先単位', '2' => '店舗単位', '3' => '部門単位', '4' => '営業所単位'], ['val' => '1']) ?>
                <?php endif; ?>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                <label class="description">
                    明細出力内容
                    <input type="hidden" class="id" value="description_meisaiOutputContents">
                    <?php /* ↑は押下時に表示する項目説明レイヤのIDを指定します */ ?>
                </label>
            </td>
            <td>
                <?php if ($isTenpo): ?>
                    <?= $this->AspitFood->radio('meisaiOutputContentsMethod_s', ['2' => '部門合計', '8' => '営業所合計', '3' => '科目合計', '4' => '伝票合計(店舗部門順)', '9' => '伝票合計(仕入先営業所順)', '5' => '伝票明細(店舗部門順)']) ?>
                    <label>
                        （<?= $this->AspitFood->checkbox('meisaiOutputContentsCheckBox_s', ['checked' => '0']) ?>
                        条件に一致する明細のみ出力）
                    </label>
                    <?= $this->AspitFood->radio('meisaiOutputContentsMethod_s', ['10' => '伝票明細(仕入先営業所順)'], ['val' => '5']) ?>
                    <label>
                        （<?= $this->AspitFood->checkbox('meisaiOutputContentsCheckBox2_s', ['checked' => '0']) ?>
                        条件に一致する明細のみ出力）
                    </label>
                <?php else: ?>
                    <?= $this->AspitFood->radio('meisaiOutputContentsMethod_s', ['1' => '店舗合計', '2' => '部門合計', '8' => '営業所合計', '3' => '科目合計', '4' => '伝票合計(店舗部門順)', '9' => '伝票合計(仕入先営業所順)', '5' => '伝票明細(店舗部門順)']) ?>
                    <label>
                        （<?= $this->AspitFood->checkbox('meisaiOutputContentsCheckBox_s', ['checked' => '0']) ?>
                        条件に一致する明細のみ出力）
                    </label>
                    <?= $this->AspitFood->radio('meisaiOutputContentsMethod_s', ['10' => '伝票明細(仕入先営業所順)'], ['val' => '5']) ?>
                    <label>
                        （<?= $this->AspitFood->checkbox('meisaiOutputContentsCheckBox2_s', ['checked' => '0']) ?>
                        条件に一致する明細のみ出力）
                    </label>
                <?php endif; ?>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                <label class="description">
                    小計表示
                    <input type="hidden" class="id" value="description_subtotal">
                    <?php /* ↑は押下時に表示する項目説明レイヤのIDを指定します */ ?>
                </label>
            </td>
            <td>
                <?php if ($isTenpo == false): ?>
                    <label>
                        <?= $this->AspitFood->checkbox('subtotalGyotaiCheckBox_s', ['checked' => '0']) ?>業態小計
                    </label>
                    <label>
                        <?= $this->AspitFood->checkbox('subtotalChikuCheckBox_s', ['checked' => '0']) ?>地区小計
                    </label>
                    <label>
                        <?= $this->AspitFood->checkbox('subtotalTenpoCheckBox_s', ['checked' => '1']) ?>店舗小計
                    </label>
                <?php endif; ?>
                <label>
                    <?= $this->AspitFood->checkbox('subtotalBumonCheckBox_s', ['checked' => '1']) ?>部門小計
                </label>
                <label>
                    <?= $this->AspitFood->checkbox('subtotalEigyoushoCheckBox_s', ['checked' => '0']) ?>営業所小計
                </label>
                <label>
                    <?= $this->AspitFood->checkbox('subtotalKamokuCheckBox_s', ['checked' => '0']) ?>科目小計
                </label>
                <label>
                    <?= $this->AspitFood->checkbox('subtotalVoucherCheckBox_s', ['checked' => '1']) ?>伝票小計
                </label>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                <label for="shiiresakiCode_s">仕入先コード</label>
            </td>
            <td>
                <div class="flexbox-flex-start">
                    <div id="shiiresakiCodeRangeArea_s">
                        <?= $this->AspitFood->text('shiiresakiCodeFrom_s', 8, ['class' => 'numeric-13', 'val' => h($searchFormData['shiiresakiCodeFrom_s'])]); ?>
                        ～
                        <?= $this->AspitFood->text('shiiresakiCodeTo_s', 8, ['class' => 'numeric-13', 'val' => h($searchFormData['shiiresakiCodeTo_s'])]); ?>
                    </div>
                    <div id="shiiresakiCodeListArea_s" class="display-none">
                        <textarea name="shiiresakiCodeList_s" id="shiiresakiCodeList_s" title="コード(複数)"
                                  rows="5"><?= h($searchFormData['shiiresakiCodeList_s']) ?></textarea>
                    </div>
                    <div id="shiiresakiCodeMethodArea_s">
                        <?= $this->AspitFood->radio('shiiresakiCodeMethod_s', [CodeMethod::VALUE => '値指定', CodeMethod::MULTIPLE => '複数指定', CodeMethod::RANGE => '範囲指定'], ['val' => CodeMethod::VALUE]); ?>
                    </div>
                </div>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                <label for="shiiresakiName_s">仕入先名</label>
            </td>
            <td class="cell-criteria-field">
                <?= $this->AspitFood->text('shiiresakiName_s', 100, ['val' => h($searchFormData['shiiresakiName_s'])]); ?>
                　部分一致（複数指定の場合は、スペース区切り
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                <label>自社仕入先コード</label>
            </td>
            <td>
                <div class="flexbox-flex-start">
                    <div id="houseShiiresakiCodeRangeArea_s">
                        <?= $this->AspitFood->text('houseShiiresakiCodeFrom_s', 8, ['class' => 'alphabet', 'val' => h($searchFormData['houseShiiresakiCodeFrom_s'])]); ?>
                        ～
                        <?= $this->AspitFood->text('houseShiiresakiCodeTo_s', 8, ['class' => 'alphabet', 'val' => h($searchFormData['houseShiiresakiCodeTo_s'])]); ?>
                    </div>
                    <div id="houseShiiresakiCodeListArea_s" class="display-none">
                        <textarea name="houseShiiresakiCodeList_s" id="houseShiiresakiCodeList_s" title="コード(複数)"
                                  rows="5"><?= h($searchFormData['houseShiiresakiCodeList_s']) ?></textarea>
                    </div>
                    <div id="houseShiiresakiCodeMethodArea_s">
                        <?= $this->AspitFood->radio('houseShiiresakiCodeMethod_s', [CodeMethod::VALUE => '値指定', CodeMethod::MULTIPLE => '複数指定', CodeMethod::RANGE => '範囲指定'], ['val' => CodeMethod::VALUE]); ?>
                    </div>
                </div>
            </td>
        </tr>
        <?php if ($isTenpo == false): ?>
            <tr>
                <td class="criteria-cell-label">
                    <label>店舗コード</label>
                </td>
                <td>
                    <div class="flexbox-flex-start">
                        <div id="tenpoCodeRangeArea_s">
                            <?= $this->AspitFood->text('tenpoCodeFrom_s', 4, ['class' => 'numeric-13', 'val' => h($searchFormData['tenpoCodeFrom_s'])]); ?>
                            ～
                            <?= $this->AspitFood->text('tenpoCodeTo_s', 4, ['class' => 'numeric-13', 'val' => h($searchFormData['tenpoCodeTo_s'])]); ?>
                        </div>
                        <div id="tenpoCodeListArea_s" class="display-none">
                        <textarea name="tenpoCodeList_s" id="tenpoCodeList_s" title="コード(複数)"
                                  rows="5"><?= h($searchFormData['tenpoCodeList_s']) ?></textarea>
                        </div>
                        <div id="tenpoCodeMethodArea_s">
                            <?= $this->AspitFood->radio('tenpoCodeMethod_s', [CodeMethod::VALUE => '値指定', CodeMethod::MULTIPLE => '複数指定', CodeMethod::RANGE => '範囲指定'], ['val' => CodeMethod::VALUE]); ?>
                        </div>
                    </div>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    <label for="tenpoName_s">店舗名</label>
                </td>
                <td class="cell-criteria-field">
                    <?= $this->AspitFood->text('tenpoName_s', 100, ['val' => h($searchFormData['tenpoName_s'])]); ?>
                    　部分一致（複数指定の場合は、スペース区切り
                </td>
            </tr>
        <?php endif; ?>
        <tr>
            <td class="criteria-cell-label">
                <label>部門コード</label>
            </td>
            <td>
                <div class="flexbox-flex-start">
                    <div id="bumonCodeRangeArea_s">
                        <?= $this->AspitFood->text('bumonCodeFrom_s', 4, ['class' => 'numeric-13', 'val' => h($searchFormData['bumonCodeFrom_s'])]); ?>
                        ～
                        <?= $this->AspitFood->text('bumonCodeTo_s', 4, ['class' => 'numeric-13', 'val' => h($searchFormData['bumonCodeTo_s'])]); ?>
                    </div>
                    <div id="bumonCodeListArea_s" class="display-none">
                        <textarea name="bumonCodeList_s" id="bumonCodeList_s" title="コード(複数)"
                                  rows="5"><?= h($searchFormData['bumonCodeList_s']) ?></textarea>
                    </div>
                    <div id="bumonCodeMethodArea_s">
                        <?= $this->AspitFood->radio('bumonCodeMethod_s', [CodeMethod::VALUE => '値指定', CodeMethod::MULTIPLE => '複数指定', CodeMethod::RANGE => '範囲指定'], ['val' => CodeMethod::VALUE]); ?>
                    </div>
                </div>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                <label for="bumonName_s">部門名</label>
            </td>
            <td class="cell-criteria-field">
                <?= $this->AspitFood->text('bumonName_s', 100, ['val' => h($searchFormData['bumonName_s'])]); ?>
                　部分一致（複数指定の場合は、スペース区切り
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                <label>営業所コード</label>
            </td>
            <td>
                <div class="flexbox-flex-start">
                    <div id="eigyoushoCodeRangeArea_s">
                        <?= $this->AspitFood->text('eigyoushoCodeFrom_s', 4, ['class' => 'numeric-13', 'val' => h($searchFormData['eigyoushoCodeFrom_s'])]); ?>
                        ～
                        <?= $this->AspitFood->text('eigyoushoCodeTo_s', 4, ['class' => 'numeric-13', 'val' => h($searchFormData['eigyoushoCodeTo_s'])]); ?>
                    </div>
                    <div id="eigyoushoCodeListArea_s" class="display-none">
                        <textarea name="eigyoushoCodeList_s" id="eigyoushoCodeList_s" title="コード(複数)"
                                  rows="5"><?= h($searchFormData['eigyoushoCodeList_s']) ?></textarea>
                    </div>
                    <div id="eigyoushoCodeMethodArea_s">
                        <?= $this->AspitFood->radio('eigyoushoCodeMethod_s', [CodeMethod::VALUE => '値指定', CodeMethod::MULTIPLE => '複数指定', CodeMethod::RANGE => '範囲指定'], ['val' => CodeMethod::VALUE]); ?>
                    </div>
                </div>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                <label for="eigyoushoName_s">営業所名</label>
            </td>
            <td class="cell-criteria-field">
                <?= $this->AspitFood->text('eigyoushoName_s', 100, ['val' => h($searchFormData['eigyoushoName_s'])]); ?>
                　部分一致（複数指定の場合は、スペース区切り
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                <label>科目コード</label>
            </td>
            <td>
                <div class="flexbox-flex-start">
                    <div id="kamokuCodeRangeArea_s">
                        <?= $this->AspitFood->text('kamokuCodeFrom_s', 4, ['class' => 'numeric-13', 'val' => h($searchFormData['kamokuCodeFrom_s'])]); ?>
                        ～
                        <?= $this->AspitFood->text('kamokuCodeTo_s', 4, ['class' => 'numeric-13', 'val' => h($searchFormData['kamokuCodeTo_s'])]); ?>
                    </div>
                    <div id="kamokuCodeListArea_s" class="display-none">
                        <textarea name="kamokuCodeList_s" id="kamokuCodeList_s" title="コード(複数)"
                                  rows="5"><?= h($searchFormData['kamokuCodeList_s']) ?></textarea>
                    </div>
                    <div id="kamokuCodeMethodArea_s">
                        <?= $this->AspitFood->radio('kamokuCodeMethod_s', [CodeMethod::VALUE => '値指定', CodeMethod::MULTIPLE => '複数指定', CodeMethod::RANGE => '範囲指定'], ['val' => CodeMethod::VALUE]); ?>
                    </div>
                </div>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                <label for="kamokuName_s">科目名</label>
            </td>
            <td class="cell-criteria-field">
                <?= $this->AspitFood->text('kamokuName_s', 100, ['val' => h($searchFormData['kamokuName_s'])]); ?>
                　部分一致（複数指定の場合は、スペース区切り
            </td>
        </tr>
        <tr>
            <td class="criteria-group-header" colspan="2">
                <label for="voucherInfo">≪伝票情報≫</label>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                <label for="paymentKubunMethod_s">支払区分</label>
            </td>
            <td>
                <?= $this->AspitFood->radio('paymentKubunMethod_s', ['0' => '全て', '1' => '掛け', '2' => '現金'], ['val' => '0']) ?>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                <label for="voucherKubunMethod_s">伝票区分</label>
            </td>
            <td>
                <?= $this->AspitFood->radio('voucherKubunMethod_s', ['0' => '全て', '1' => '仕入', '2' => '返品'], ['val' => '0']) ?>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                <label for="voucherIssueKubunMethod_s">伝票起票区分</label>
            </td>
            <td>
                <?= $this->AspitFood->radio('voucherIssueKubunMethod_s', ['0' => '全て', '1' => '発注', '2' => '新規'], ['val' => '0']) ?>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                <label>伝票番号</label>
            </td>
            <td>
                <div class="flexbox-flex-start">
                    <div id="voucherNumberRangeArea_s">
                        <?= $this->AspitFood->text('voucherNumberFrom_s', 8, ['class' => 'numeric-13', 'val' => h($searchFormData['voucherNumberFrom_s'])]); ?>
                        ～
                        <?= $this->AspitFood->text('voucherNumberTo_s', 8, ['class' => 'numeric-13', 'val' => h($searchFormData['voucherNumberTo_s'])]); ?>
                    </div>
                    <div id="voucherNumberListArea_s" class="display-none">
                        <textarea name="voucherNumberList_s" id="voucherNumberList_s" title="コード(複数)"
                                  rows="5"><?= h($searchFormData['voucherNumberList_s']) ?></textarea>
                    </div>
                    <div id="voucherNumberMethodArea_s">
                        <?= $this->AspitFood->radio('voucherNumberMethod_s', [CodeMethod::VALUE => '値指定', CodeMethod::MULTIPLE => '複数指定', CodeMethod::RANGE => '範囲指定'], ['val' => CodeMethod::VALUE]); ?>
                    </div>
                </div>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                <label>伝票合計金額</label>
            </td>
            <td>
                <div class="flexbox-flex-start">
                    <div id="voucherSumAmountRangeArea_s">
                        <?= $this->AspitFood->text('voucherSumAmountFrom_s', 12, ['class' => 'numeric-13', 'val' => h($searchFormData['voucherSumAmountFrom_s'])]); ?>
                        ～
                        <?= $this->AspitFood->text('voucherSumAmountTo_s', 12, ['class' => 'numeric-13', 'val' => h($searchFormData['voucherSumAmountTo_s'])]); ?>
                    </div>
                    <div id="voucherSumAmountMethodArea_s">
                        <?= $this->AspitFood->radio('voucherSumAmountMethod_s', [CodeMethod::VALUE => '値指定', CodeMethod::RANGE => '範囲指定'], ['val' => CodeMethod::VALUE]); ?>
                    </div>
                </div>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                <label for="remarks_s">備考</label>
            </td>
            <td class="cell-criteria-field">
                <?= $this->AspitFood->text('remarks_s', 100, ['val' => h($searchFormData['remarks_s'])]); ?>
                　部分一致（複数指定の場合は、スペース区切り
            </td>
        </tr>
        <tr>
            <td class="criteria-group-header" colspan="2">
                <label for="voucherMeisaiInfo">≪伝票明細情報≫</label>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                <label>企業食材コード</label>
            </td>
            <td>
                <div class="flexbox-flex-start">
                    <div id="kigyoShokuzaiCodeRangeArea_s">
                        <?= $this->AspitFood->text('kigyoShokuzaiCodeFrom_s', 13, ['class' => 'alphabet', 'val' => h($searchFormData['kigyoShokuzaiCodeFrom_s'])]); ?>
                        ～
                        <?= $this->AspitFood->text('kigyoShokuzaiCodeTo_s', 13, ['class' => 'alphabet', 'val' => h($searchFormData['kigyoShokuzaiCodeTo_s'])]); ?>
                    </div>
                    <div id="kigyoShokuzaiCodeListArea_s" class="display-none">
                        <textarea name="kigyoShokuzaiCodeList_s" id="kigyoShokuzaiCodeList_s" title="コード(複数)"
                                  rows="5"><?= h($searchFormData['kigyoShokuzaiCodeList_s']) ?></textarea>
                    </div>
                    <div id="kigyoShokuzaiCodeMethodArea_s">
                        <?= $this->AspitFood->radio('kigyoShokuzaiCodeMethod_s', [CodeMethod::VALUE => '値指定', CodeMethod::MULTIPLE => '複数指定', CodeMethod::RANGE => '範囲指定'], ['val' => CodeMethod::VALUE]); ?>
                    </div>
                </div>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                <label for="kigyoShokuzaiName_s">企業食材名称</label>
            </td>
            <td class="cell-criteria-field">
                <?= $this->AspitFood->text('kigyoShokuzaiName_s', 100, ['val' => h($searchFormData['kigyoShokuzaiName_s'])]); ?>
                　部分一致（複数指定の場合は、スペース区切り
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                <label>仕入単価</label>
            </td>
            <td>
                <div class="flexbox-flex-start">
                    <div id="shiireTankaRangeArea_s">
                        <?= $this->AspitFood->text('shiireTankaFrom_s', 11, ['class' => 'numeric-13', 'val' => h($searchFormData['shiireTankaFrom_s'])]); ?>
                        ～
                        <?= $this->AspitFood->text('shiireTankaTo_s', 11, ['class' => 'numeric-13', 'val' => h($searchFormData['shiireTankaTo_s'])]); ?>
                    </div>
                    <div id="shiireTankaMethodArea_s">
                        <?= $this->AspitFood->radio('shiireTankaMethod_s', [CodeMethod::VALUE => '値指定', CodeMethod::RANGE => '範囲指定'], ['val' => CodeMethod::VALUE]); ?>
                    </div>
                </div>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                <label>仕入金額</label>
            </td>
            <td>
                <div class="flexbox-flex-start">
                    <div id="shiireAmountRangeArea_s">
                        <?= $this->AspitFood->text('shiireAmountFrom_s', 9, ['class' => 'numeric-13', 'val' => h($searchFormData['shiireAmountFrom_s'])]); ?>
                        ～
                        <?= $this->AspitFood->text('shiireAmountTo_s', 9, ['class' => 'numeric-13', 'val' => h($searchFormData['shiireAmountTo_s'])]); ?>
                    </div>
                    <div id="shiireAmountMethodArea_s">
                        <?= $this->AspitFood->radio('shiireAmountMethod_s', [CodeMethod::VALUE => '値指定', CodeMethod::RANGE => '範囲指定'], ['val' => CodeMethod::VALUE]); ?>
                    </div>
                </div>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                <label for="summary_s">摘要文言</label>
            </td>
            <td class="cell-criteria-field">
                <?= $this->AspitFood->text('summary_s', 100, ['val' => h($searchFormData['summary_s'])]); ?>
                　部分一致（複数指定の場合は、スペース区切り
            </td>
        </tr>
    </table>
</div>

<?= $this->AspitFood->hidden('reducedTaxRateStartDate', ['val' => $settingList['軽減税率開始日']]); ?>

<?= $this->Form->end(); ?>
<?php $this->end(); /*▲▲▲ 抽出条件コンテンツの終了 ▲▲▲*/ ?>

<?php $this->start('requestAdditionContents'); /*▼▼▼ 要求部追加コンテンツの開始 ▼▼▼*/ ?>
<div id="requestAdditionFlexContainer" class="flexbox-space-between">
    <div id="requestAdditionFlexLeft">&nbsp;</div>
    <div id="actionSearch" class="request-action-button text-button">
        検索
    </div>
    <div id="requestAdditionFlexRight">&nbsp;</div>
</div>
<?php $this->end(); /*▲▲▲ 要求部追加コンテンツの終了 ▲▲▲*/ ?>

<?php $this->start('descriptions'); /*▼▼▼ 項目説明レイヤの開始 ▼▼▼*/ ?>
<?php $this->end(); /*▲▲▲ 項目説明レイヤの終了 ▲▲▲*/ ?>

<?php /*▼▼▼ 以降はメッセージコンテンツ部分 ▼▼▼*/ ?>
<div id="messageContainer" class="display-none">
    <div class="flexbox-center">
        <span id="messageText" class="notice-message"></span>
    </div>
</div>
<div id="resultContainer">
</div>
<div class="layer-description" id="description_newPage">
    <div class="flexbox-space-between">
        <div class="title-main">「改ページ単位」の説明</div>
        <div>
            <div class="layer-closer-description layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <div class="description-text">
        <div>
            ・仕入先単位　・・・　仕入先ごとに改ページします。<br>
        </div>
        <div class="line-space">
            ・店舗単位　　・・・　仕入先/店舗ごとに改ページします。<br>
            　　　　　　　　　　　　※店舗ログオン時は表示されません。<br>
        </div>
        <div class="line-space">
            ・部門単位　　・・・　仕入先/店舗/部門ごとに改ページします。<br>
        </div>
        <div class="line-space">
            ・営業所単位　・・・　仕入先/営業所ごとに改ページします。
        </div>
    </div>
</div>
<div class="layer-description" id="description_meisaiOutputContents">
    <div class="flexbox-space-between">
        <div class="title-main">「明細出力内容」の説明</div>
        <div>
            <div class="layer-closer-description layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <div class="description-text">
        <div>
            ・店舗合計<br>
            　・・・　店舗単位の合計金額を一覧表示したい場合に選択してください。<br>
            　　　　 改ページ単位が「部門単位/営業所単位」の場合は選択できません。<br>
            　　　　 小計表示は「業態/地区小計/営業所小計」のみ選択可能です。<br>
            　　　　 ※店舗ログオン時は表示されません。<br>
        </div>
        <div class="line-space">
            ・部門合計<br>
            　・・・　部門単位の合計金額を一覧表示したい場合に選択してください。<br>
            　　　　 小計表示は「業態/地区/店舗小計/営業所小計」のみ選択可能です。<br>
        </div>
        <div class="line-space">
            ・営業所合計<br>
            　・・・　営業所単位の合計金額を一覧表示したい場合に選択してください。<br>
            　　　　 小計表示は選択できません。<br>
        </div>
        <div class="line-space">
            ・科目合計<br>
            　・・・　科目単位の合計金額を一覧表示したい場合に選択してください。<br>
            　　　　 小計表示で「科目/伝票小計」は選択できません。<br>
        </div>
        <div class="line-space">
            ・伝票合計(店舗部門順)<br>
            　・・・　伝票単位の合計金額を一覧表示したい場合に選択してください。<br>
            　　　　 小計表示で「営業所小計/伝票小計」は選択できません。<br>
            　　　　 伝票の並び順は店舗CD、部門CD順となります。<br>
        </div>
        <div class="line-space">
            ・伝票合計(仕入先営業所順)<br>
            　・・・　伝票単位の合計金額を一覧表示したい場合に選択してください。<br>
            　　　　 小計表示で「業態小計/地区小計/店舗小計/部門小計/科目小計/伝票小計」は選択できません。<br>
            　　　　 伝票の並び順は仕入先営業所CD順となります。<br>
        </div>
        <div class="line-space">
            ・伝票明細(店舗部門順)<br>
            　・・・　伝票の明細を一覧表示したい場合に選択してください。<br>
            　　　　 小計表示で「営業所小計」は選択できません。<br>
            　　　　 伝票の並び順は店舗CD、部門CD順となります。<br>
        </div>
        <div class="line-space">
            ・伝票明細(仕入先営業所順)<br>
            　・・・　伝票の明細を一覧表示したい場合に選択してください。<br>
            　　　　 小計表示で「業態小計/地区小計/店舗小計/部門小計/科目小計」は選択できません。<br>
            　　　　 伝票の並び順は仕入先営業所CD順となります。<br>
        </div>
        <div class="line-space">
            ・条件に一致する明細のみ出力<br>
            　・・・　食材コードや名称、仕入単価などの指定条件に合致する明細のみ表示させたい場合、<br>
            　　　　 チェックを付けてください。（伝票小計は表示できません）
        </div>
    </div>
</div>
<div class="layer-description" id="description_subtotal">
    <div class="flexbox-space-between">
        <div class="title-main">「小計表示」の説明</div>
        <div>
            <div class="layer-closer-description layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <div class="description-text">
        <div>
            ・業態小計<br>
            　・・・　各業態ごとの小計を表示します。（業態と地区小計は併用できません）<br>
        </div>
        <div class="line-space">
            ・地区小計<br>
            　・・・　各地区ごとの小計を表示します。（業態と地区小計は併用できません）<br>
        </div>
        <div class="line-space">
            ・店舗小計<br>
            　・・・　各店舗ごとの小計を表示します。<br>
        </div>
        <div class="line-space">
            ・部門小計<br>
            　・・・　各部門ごとの小計を表示します。<br>
            　　　　 店舗小計が選択されている場合のみ、選択可能です。<br>
        </div>
        <div class="line-space">
            ・営業所小計<br>
            　・・・　各営業所ごとの小計を表示します。<br>
        </div>
        <div class="line-space">
            ・科目小計<br>
            　・・・　各科目ごとの小計を表示します。<br>
        </div>
        <div class="line-space">
            ・伝票小計<br>
            　・・・　伝票ごとの小計を表示します。
        </div>
    </div>
</div>
