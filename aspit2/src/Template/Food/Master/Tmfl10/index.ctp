<?php

use App\Common\Enum\Food\CodeMethod;
use App\Common\Enum\Food\ExistsFilter;
use App\Common\Enum\PageLimit;

/**
 * ・Viewクラス
 * @var \App\View\AspitFoodView $this
 * ・BaseAspitFoodControllerで設定したView変数
 * @var string                  $urlOfBackToMenu
 * @var string                  $mainTitle
 * @var string                  $subTitle
 * @var string                  $categoryId
 * @var string                  $fcmode
 * @var string                  $tenpoKubun
 * @var string                  $baseDate
 * @var bool                    $isAspit
 * @var bool                    $isTenpo
 * ・コントローラーで設定したView変数
 * @var string                  $minYear
 * @var string                  $maxYear
 * @var mixed[]                 $searchFormData
 */
?>

<?php $this->start('commandListLeft'); /*▼▼▼ コマンドリスト（左側）の開始 ▼▼▼*/ ?>
    <!--コマンドリスト（左側）-->
<?php $this->end(); /*▲▲▲ コマンドリスト（左側）の終了 ▲▲▲*/ ?>

<?php $this->start('commandListRight'); /*▼▼▼ コマンドリスト（右側）の開始 ▼▼▼*/ ?>
    <!--コマンドリスト（右側）-->
    <li id="commandRebateCheckWindow" class="text-button command-button">割戻確認<br>画面</li>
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
    <div class="action-reset-criteria-area">
        <div id="actionResetCriteria" class="reset-criteria-button text-button">
            <?= $this->AspitFood->resetIcon(); ?>入力リセット
        </div>
    </div>
    <table id="criteriaTable" class="criteria-table">
        <tr>
            <td class="criteria-cell-label">
                <label for="pageLimit">表示件数</label>
            </td>
            <td class="cell-criteria-field" colspan="4">
                <?= $this->AspitFood->numberselect('pageLimit', PageLimit::getValueList(), ['val' => h($searchFormData['pageLimit'])]); ?>
                件
            </td>
        </tr>
        <tr class="base-row-1">
            <td class="criteria-cell-label-search" id="idShiiresakiSearch">
                <label for="shiiresaki">仕入先名<?= $this->AspitFood->loupeIcon(); ?></label>
                <?php $this->addSearchLayerList('shiiresaki'); ?>
            </td>
            <td colspan="2">
                <select name="shiiresaki" id="shiiresaki" class="width-full">
                    <option value="0">全ての仕入先</option>
                </select>
            </td>
            <td class="criteria-cell-label-search" id="idDaibunruiSearch">
                <label for="daibunrui">大分類<?= $this->AspitFood->loupeIcon(); ?></label>
                <?php $this->addSearchLayerList('daibunrui'); ?>
            </td>
            <td>
                <select name="daibunrui" id="daibunrui" class="width-full">
                    <option value="0">全ての大分類</option>
                </select>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                <label>食材コード</label>
            </td>
            <td colspan="4">
                <div class="flexbox-flex-start">
                    <div id="shokuzaiCodeRangeArea">
                        <input type="text" name="shokuzaiCodeFrom" title="食材コード(開始)" maxlength="13" class="alphabet"
                               value="<?= h($searchFormData['shokuzaiCodeFrom']) ?>"/>
                        ～
                        <input type="text" name="shokuzaiCodeTo" title="食材コード(終了)" maxlength="13" class="alphabet"
                               value="<?= h($searchFormData['shokuzaiCodeTo']) ?>"/>
                    </div>
                    <div id="shokuzaiCodeListArea" class="display-none">
                    <textarea name="shokuzaiCodeList" id="shokuzaiCodeList" title="食材コード(複数)" class="alphabet"
                              rows="5"><?= h($searchFormData['shokuzaiCodeList']) ?></textarea>
                    </div>
                    <div id="shokuzaiCodeMethodArea">
                        <?= $this->AspitFood->radio('shokuzaiCodeMethod', CodeMethod::getList(), ['val' => h($searchFormData['shokuzaiCodeMethod'])]); ?>
                    </div>
                </div>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                <label for="shokuzaiName">食材名称</label>
            </td>
            <td class="cell-criteria-field" colspan="4">
                ＊ <input type="text" name="shokuzaiName" id="shokuzaiName" maxlength="50"
                         value="<?= h($searchFormData['shokuzaiName']) ?>"/> ＊
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                <label>基準日</label>
            </td>
            <td class="cell-criteria-field" colspan="4">
                <?= $this->AspitFood->nengappi('dateBaseDate', $minYear, $maxYear, h($searchFormData['dateBaseDate'])); ?>
                <?= $this->Form->select('baseDateLater', ["0" => "時点", "1" => "以降"], ["value" => h($searchFormData['baseDateLater'])]); ?>
                で有効な設定を表示する
            </td>
        </tr>
        <tr class="base-row-2">
            <td class="criteria-cell-label" rowspan="7">
                <label>表示対象データ</label>
            </td>
            <td class="criteria-cell-label">
                対象設定
            </td>
            <td class="cell-criteria-field" colspan="3">
                <label>
                    <?= $this->AspitFood->checkbox('extractionNotConfigured', ['checked' => $searchFormData['extractionNotConfigured']]) ?>
                    未設定分のみを抽出する
                </label>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                仕入先
            </td>
            <td class="cell-criteria-field displayDataSettings" colspan="3">
                <?= $this->AspitFood->radio('displayData_Shiiresaki', ExistsFilter::getReverseList(), ['value' => $searchFormData["displayData_Shiiresaki"]]) ?>
                <span style="margin-left:20px;"></span>
                <label>
                    <?= $this->AspitFood->checkbox('nonDisplayMeisai_Shiiresaki', ['checked' => $searchFormData["nonDisplayMeisai_Shiiresaki"]]) ?>
                    明細を表示しない
                </label>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                大分類
            </td>
            <td class="cell-criteria-field displayDataSettings" colspan="3">
                <?= $this->AspitFood->radio('displayData_Daibunrui', ExistsFilter::getReverseList(), ['value' => $searchFormData["displayData_Daibunrui"]]) ?>
                <span style="margin-left:20px;"></span>
                <label>
                    <?= $this->AspitFood->checkbox('nonDisplayMeisai_Daibunrui', ['checked' => $searchFormData["nonDisplayMeisai_Daibunrui"]]) ?>
                    明細を表示しない
                </label>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                食材
            </td>
            <td class="cell-criteria-field displayDataSettings" colspan="3">
                <?= $this->AspitFood->radio('displayData_Shokuzai', ExistsFilter::getReverseList(), ['value' => $searchFormData["displayData_Shokuzai"]]) ?>
                <span style="margin-left:20px;"></span>
                <label>
                    <?= $this->AspitFood->checkbox('nonDisplayMeisai_Shokuzai', ['checked' => $searchFormData["nonDisplayMeisai_Shokuzai"]]) ?>
                    明細を表示しない
                </label>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                取扱食材
            </td>
            <td class="cell-criteria-field" colspan="3">
                <label>
                    <?= $this->AspitFood->checkbox('displayHandlingEndShokuzai', ['checked' => $searchFormData["displayHandlingEndShokuzai"]]) ?>
                    取扱終了食材を表示する
                </label>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                割戻率
            </td>
            <td class="cell-criteria-field" colspan="3">
                <label>
                    <?= $this->AspitFood->checkbox('displayRebateRate', ['checked' => $searchFormData["displayRebateRate"]]) ?>
                    割戻率(%)を表示する
                </label>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                設定内容
            </td>
            <td class="cell-criteria-field" colspan="3">
                <label>
                    <?= $this->AspitFood->checkbox('displaySettings', ['checked' => $searchFormData["displaySettings"]]) ?>
                    上位の割戻設定情報を表示する
                </label>
            </td>
        </tr>
    </table>
<?php /*割戻設定マスタ登録後の次回検索時にページをキープするためのhidden値(0:初回検索  0以外:キープしたいページ数) */ ?>
    <input type="hidden" name="holdPageNum_updateRebateSettings" value="0"/>
<?= $this->Form->end(); ?>
<?php $this->end(); /*▲▲▲ 抽出条件コンテンツの終了 ▲▲▲*/ ?>

<?php $this->start('requestAdditionContents'); /*▼▼▼ 要求部追加コンテンツの開始 ▼▼▼*/ ?>
    <div id="requestAdditionFlexContainer" class="flexbox-space-between">
        <div id="actionSearch" class="request-action-button text-button" style="">
            検索
        </div>
        <div id="requestAdditionFlexRight">&nbsp;</div>
    </div>
<?php $this->end(); /*▲▲▲ 要求部追加コンテンツの終了 ▲▲▲*/ ?>

<?php $this->start('descriptions'); /*▼▼▼ 項目説明レイヤの開始 ▼▼▼*/ ?>
<?php
?>
    <div class="layer-description" id="description_BackgroundColor">
        <div class="flexbox-space-between">
            <div class="title-main">背景色説明</div>
            <div>
                <div class="layer-closer-description layer-close-button text-button">
                    閉じる
                </div>
            </div>
        </div>
        <div class="description-text">
            <table class="background-color-table">
                <tr>
                    <td>割戻後単価がマイナス単価の場合、背景色が</td>
                    <td class="td-minus-tanka"></td>
                    <td>になります</td>
                </tr>
            </table>
        </div>
    </div>
    <div class="layer-description" id="description_code">
        <div class="flexbox-space-between">
            <div class="title-main">コード</div>
            <div>
                <div class="layer-closer-description layer-close-button text-button">
                    閉じる
                </div>
            </div>
        </div>
        <div class="description-text">
            <table id="tableDescription_Code">
                <tr>
                    <td colspan="3">設定単位により、以下のコードを表示しています。</td>
                </tr>
                <tr>
                    <td>設定単位「仕入先」</td>
                    <td>：</td>
                    <td>仕入先コード</td>
                </tr>
                <tr>
                    <td>設定単位「大分類」</td>
                    <td>：</td>
                    <td>大分類コード</td>
                </tr>
                <tr>
                    <td>設定単位「食材」</td>
                    <td>：</td>
                    <td>企業食材コード</td>
                </tr>
            </table>
        </div>
    </div>
    <div class="layer-description" id="description_validSetting">
        <div class="flexbox-space-between">
            <div class="title-main">有効設定</div>
            <div>
                <div class="layer-closer-description layer-close-button text-button">
                    閉じる
                </div>
            </div>
        </div>
        <div class="description-text">
            基準日時点で有効な設定に印がつきます。
        </div>
    </div>
<?php $this->end(); /*▲▲▲ 項目説明レイヤの終了 ▲▲▲*/ ?>

<?php $this->start('searchLayerJs'); /*▼▼▼ 検索レイヤ用のJSの開始 ▼▼▼*/ ?>
<?= $this->Html->script($this->createJsPath('Food/Api/tenpo.js', $this->getJsRevision('Food/Api/tenpo.js'))); ?>
<?php $this->end(); /*▲▲▲ 検索レイヤ用のJSの終了 ▲▲▲*/ ?>

<?php /*▼▼▼ 以降はメインコンテンツ部分 ▼▼▼*/ ?>
    <div id="messageContainer" class="display-none">
        <div class="flexbox-center">
            <span id="messageText" class="notice-message"></span>
        </div>
    </div>
    <div id="resultContainer">
    </div>

    <!--割戻確認画面 遷移用Form-->
<?= $this->Form->create(null, ['id' => 'formRebateCheckWindow', 'url' => '/food/shiire/tsr310', 'type' => 'post']); ?>
<?= $this->Form->end(); ?>