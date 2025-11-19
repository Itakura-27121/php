<?php
//インポート
use App\Common\Enum\ExtJsLib;
use App\Common\Enum\Food\CodeMethod;
use App\Common\Enum\Food\FcMode;
use App\Common\Enum\Food\Master\ShokuzaiMasterShoriMode as ShoriMode;
use App\Common\Enum\PageLimit;
use App\Controller\Food\Master\Item\Tmf420StatusDefine;
use App\Controller\Food\Safety\Item\Fmf020Define;
use App\View\AspitFoodView;

/**
 * 「食材承認一覧」の初期表示画面のCTPファイル。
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
 * @var string        $mainTitleList
 * @var string        $subTitleList
 * @var string        $mainTitleHistory
 * @var string        $subTitleHistory
 * @var array         $searchFormData
 * @var string        $maxYear
 * @var string        $minYear
 * @var bool          $isCheckMode
 * @var int           $kigyoMasterSetting
 * @var boolean       $chubunruiExists
 *
 * @version Rev 18.11.26 No.18_041  食材マスタ関連機能改修 新規作成 by 村井
 * @version Rev 18.11.26 No.18_041  食材マスタ関連機能改修 修正 by 吉村
 * @version Rev 23.12.4  V2A9-98  食の安心情報サービスリニューアル（ｓ-1162） by 村山
 * @version Rev 25.8.7 V2A9-1040 SVRの食材マスタ編集権限付与対応（s-1324） by 高柳
 */

//テーブルの縦横固定が必要なため、fixed_midashi.jsを利用
$this->addExtJsLib(ExtJsLib::FIXED_MIDASHI);
?>
<?php /* 登録状況確認レイヤの追加 */ ?>
<?php $this->addModuleJsList('Master', 'KigyoShokuzaiExistsCheck'); ?>
<?php $this->addModuleJsUrl('URL_SHOKUZAI_REGISTER_CONFIRM_LOAD_LAYER', 'Master', 'KigyoShokuzaiExistsCheck', 'loadLayer'); ?>
<?php $this->addModuleJsUrl('URL_SHOKUZAI_REGISTER_CONFIRM_LOAD_MEISAI', 'Master', 'KigyoShokuzaiExistsCheck', 'loadMeisai'); ?>

<?php $this->start('commandListLeft'); /*▼▼▼ コマンドリスト（左側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（左側）-->
<?php if ($isCheckMode): ?>
    <li id="actionCheck" class="text-button command-button command-important display-none">チェック</li>
    <li id="actionCheckAll" class="text-button command-button command-important display-none">一括<br>チェック</li>
<?php else: ?>
    <li id="actionShonin" class="text-button command-button command-important display-none">承認</li>
    <li id="actionShoninAll" class="text-button command-button command-important display-none">一括承認</li>
<?php endif; ?>
<?php $this->end(); /*▲▲▲ コマンドリスト（左側）の終了 ▲▲▲*/ ?>

<?php $this->start('commandListRight'); /*▼▼▼ コマンドリスト（右側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（右側）-->
<li id="commandDownload" class="text-button command-button display-none">ダウン<br>ロード</li>
<li id="commandLayerDownloadHistory" class="text-button command-button display-none">ダウン<br>ロード<br>履歴</li>
<?php if ($isCheckMode): ?>
    <li id="commandLayerShoninHistory" class="text-button command-button display-none">チェック<br>実行履歴</li>
<?php else: ?>
    <li id="commandLayerShoninHistory" class="text-button command-button display-none">承認実行<br>履歴</li>
<?php endif; ?>
<li id="commandConfirm" class="text-button command-button display-none">空番・重複<br>確認</li>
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
        <div class="title-main title-list"><?= h($mainTitleList); ?></div>
        <div class="title-sub title-list"><?= lfToBr(h($subTitleList)); ?></div>
        <div class="title-main title-history display-none"><?= h($mainTitleHistory); ?></div>
        <div class="title-sub title-history display-none"><?= lfToBr(h($subTitleHistory)); ?></div>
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
<div id="searchFormContainer">

    <div class="criteria-tab-area flexbox-flex-start">
        <div id="criteriaTab_shokuzaiShonin" class="criteria-tab-item criteria-tab-item-on">食材承認</div>
        <div id="criteriaTab_shoninHistory" class="criteria-tab-item criteria-tab-item-off">承認履歴</div>
        <div class="criteria-tab-after">
            <div id="actionResetCriteria" class="reset-criteria-button text-button">
                <?= $this->AspitFood->resetIcon(); ?>入力リセット
            </div>
        </div>
    </div>

    <div class="criteria-tab-content">
        <table id="criteriaTable" class="criteria-table">
            <tr>
                <td class="criteria-cell-label">
                    <label>表示件数</label>
                </td>
                <td class="cell-criteria-field" colspan="3">
                    <?= $this->AspitFood->numberselect('pageLimit', PageLimit::getValueList(), ['val' => h($searchFormData['pageLimit'])]); ?>
                    件
                </td>
            </tr>
            <?php if ($kigyoMasterSetting['食材承認ルート設定使用段階'] !== '2'): ?>
                <tr class="itemShokuzaiShonin">
                    <td class="criteria-cell-label">
                        <label>ステータス</label>
                    </td>
                    <td class="cell-criteria-field" colspan="3">
                        <div class="td-radio-status">
                            <label for="status-0">
                                <input type="radio" name="status"
                                       value="<?= h(Tmf420StatusDefine::CONDITION_STATUS_ALL) ?>"
                                       id="status-0" <?= $searchFormData["status"] === 0 ? 'checked' : ''; ?>>全件
                            </label>
                            <label for="status-1">
                                <input type="radio" name="status"
                                       value="<?= h(Tmf420StatusDefine::CONDITION_STATUS_UNAPPROVED_INSERT) ?>"
                                       id="status-1" <?= $searchFormData["status"] === 1 ? 'checked' : ''; ?>>未承認（新規のみ）
                            </label>
                            <label for="status-2">
                                <input type="radio" name="status"
                                       value="<?= h(Tmf420StatusDefine::CONDITION_STATUS_UNAPPROVED_UPDATE) ?>"
                                       id="status-2" <?= $searchFormData["status"] === 2 ? 'checked' : ''; ?>>未承認（更新のみ）
                            </label>
                            <br>
                            <label for="status-3">
                                <input type="radio" name="status"
                                       value="<?= h(Tmf420StatusDefine::CONDITION_STATUS_UNAPPROVED_BOTH) ?>"
                                       id="status-3" <?= $searchFormData["status"] === 3 ? 'checked' : ''; ?>>未承認（新規／更新）
                            </label>
                            <?php if ($kigyoMasterSetting['食材承認確認機能_使用有無']): ?>
                                <label for="status-4">
                                    <input type="radio" name="status"
                                           value="<?= h(Tmf420StatusDefine::CONDITION_STATUS_NOT_CHECKED) ?>"
                                           id="status-4" <?= $searchFormData["status"] === 4 ? 'checked' : ''; ?>>未チェック
                                </label>
                                <label for="status-5">
                                    <input type="radio" name="status"
                                           value="<?= h(Tmf420StatusDefine::CONDITION_STATUS_CHECKED) ?>"
                                           id="status-5" <?= $searchFormData["status"] === 5 ? 'checked' : ''; ?>>チェック済
                                </label>
                            <?php else: ?>
                                <label for="status-6">
                                    <input type="radio" name="status"
                                           value="<?= h(Tmf420StatusDefine::CONDITION_STATUS_APPROVED) ?>"
                                           id="status-6" <?= $searchFormData["status"] === 6 ? 'checked' : ''; ?>>承認済
                                </label>
                            <?php endif; ?>
                            <label for="status-7">
                                <input type="radio" name="status"
                                       value="<?= h(Tmf420StatusDefine::CONDITION_STATUS_REJECTED) ?>"
                                       id="status-7" <?= $searchFormData["status"] === 7 ? 'checked' : ''; ?>>却下
                            </label>
                        </div>
                        <div class="td-end-date-update">
                            <label id="onlyEndDateUpdateLabel">
                                <?= $this->AspitFood->checkbox('onlyEndDateUpdate',
                                    ['checked' => $searchFormData['onlyEndDateUpdate']]); ?>
                                取扱終了日の更新のみ
                            </label>
                            <br>
                            <label id="expectEndDateUpdateLabel">
                                <?= $this->AspitFood->checkbox('expectEndDateUpdate',
                                    ['checked' => $searchFormData['expectEndDateUpdate']]); ?>
                                取扱終了日の更新を除く
                            </label>
                        </div>
                    </td>
                </tr>
            <?php endif; ?>
            <tr class="itemShoninHistory display-none">
                <td class="criteria-cell-label">
                    <label>ステータス（履歴）</label>
                </td>
                <td class="cell-criteria-field" colspan="3">
                    <?= $this->AspitFood->radio('statusHistory',
                        [1 => '承認済', 0 => '全件'],
                        ['value' => $searchFormData["statusHistory"]]) ?>
                </td>
            </tr>
            <?php if ($kigyoMasterSetting['食材承認ルート設定使用段階'] === '2'): ?>
                <tr class="itemShokuzaiShonin">
                    <td class="criteria-cell-label">
                        <label>ステータス</label>
                    </td>
                    <td class="cell-criteria-field allocation_3_3" colspan="3">
                        <div id="selectAllStatus" class="text-button input-button normal-color-button wide">
                            全選択
                        </div>
                        <div id="releaseAllStatus" class="text-button input-button normal-color-button wide">
                            全解除
                        </div>
                        <br>
                        <div id="existShoninRoute2StepCheckbox">
                            <label>
                                <?= $this->AspitFood->checkbox('isYet',
                                    ['checked' => $searchFormData['isYet']]); ?>
                                未承認
                            </label>
                            <label>
                                <?= $this->AspitFood->checkbox('isAlready',
                                    ['checked' => $searchFormData['isAlready']]); ?>
                                一次承認済
                            </label>
                            <?php if ($kigyoMasterSetting['食材承認確認機能_使用有無']): ?>
                                <label>
                                    <?= $this->AspitFood->checkbox('isShoninAndNotChecked',
                                        ['checked' => $searchFormData['isShoninAndNotChecked']]); ?>
                                    最終承認済／未チェック
                                </label>
                            <?php else: ?>
                                <label>
                                    <?= $this->AspitFood->checkbox('isShonin',
                                        ['checked' => $searchFormData['isShonin']]); ?>
                                    最終承認済
                                </label>
                            <?php endif; ?>
                            <br>
                            <label>
                                <?= $this->AspitFood->checkbox('isRemand',
                                    ['checked' => $searchFormData['isRemand']]); ?>
                                差し戻し
                            </label>
                            <label>
                                <?= $this->AspitFood->checkbox('isReject',
                                    ['checked' => $searchFormData['isReject']]); ?>
                                却下
                            </label>
                            <?php if ($kigyoMasterSetting['食材承認確認機能_使用有無']): ?>
                                <label>
                                    <?= $this->AspitFood->checkbox('isShoninAndChecked',
                                        ['checked' => $searchFormData['isShoninAndChecked']]); ?>
                                    最終承認済／チェック済
                                </label>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
                <tr class="itemShokuzaiShonin">
                    <td class="criteria-cell-label">
                        <label>未承認（新規／更新）</label>
                    </td>
                    <td class="cell-criteria-field allocation_3_2" colspan="3">
                        <?= $this->AspitFood->radio('notShonin',
                            [0 => '新規／更新', 1 => '新規のみ', 2 => '更新のみ'],
                            ['value' => $searchFormData["notShonin"]]) ?>
                        <br>
                        <label id="onlyEndDateUpdateLabel">
                            <?= $this->AspitFood->checkbox('onlyEndDateUpdate',
                                ['checked' => $searchFormData['onlyEndDateUpdate']]); ?>
                            取扱終了日の更新のみ
                        </label>
                        <label id="expectEndDateUpdateLabel">
                            <?= $this->AspitFood->checkbox('expectEndDateUpdate',
                                ['checked' => $searchFormData['expectEndDateUpdate']]); ?>
                            取扱終了日の更新を除く
                        </label>
                    </td>
                </tr>
            <?php endif; ?>
            <?php if ($kigyoMasterSetting['食材承認ルート設定使用段階'] > '0'): ?>
                <tr>
                    <td class="criteria-cell-label">
                        <label>食材承認担当</label>
                    </td>
                    <td class="cell-criteria-field" colspan="3">
                        <?php if ($fcmode !== FcMode::SVR): ?>
                            <label for="radioShoninUser-1">
                                <input type="radio" name="radioShoninUser" value="1"
                                       id="radioShoninUser-1" <?= $searchFormData["radioShoninUser"] === 1 ? 'checked' : ''; ?>>
                                ログインユーザーが担当する食材のみ
                            </label><br>
                            <label for="radioShoninUser-2">
                                <input type="radio" name="radioShoninUser" value="2"
                                       id="radioShoninUser-2" <?= $searchFormData["radioShoninUser"] === 2 ? 'checked' : ''; ?>>
                                <?= $this->AspitFood->select('selectShoninUser', [], ['class' => '', 'multiple' => false]) ?>
                                が担当する食材のみ
                            </label><br>
                        <?php endif; ?>
                        <label for="radioShoninUser-0">
                            <input type="radio" name="radioShoninUser" value="0"
                                   id="radioShoninUser-0" <?= $searchFormData["radioShoninUser"] === 0 ? 'checked' : ''; ?>>
                            全ての食材
                        </label>
                        <?php if ($fcmode === FcMode::SVR): ?>
                            <br>
                            <label for="radioShoninUser-2" id="svrSelectShoninUser" style="display: none">
                                <input type="radio" name="radioShoninUser" value="2"
                                       id="radioShoninUser-2" <?= $searchFormData["radioShoninUser"] === 2 ? 'checked' : ''; ?>>
                                <?= $this->AspitFood->select('selectShoninUser', [], ['class' => '', 'multiple' => false]) ?>
                                が担当する食材のみ
                            </label>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endif; ?>
            <?php if ($fcmode === FcMode::SVR): ?>
                <tr>
                    <td id="kigyoLabel" class="criteria-cell-label-search">
                        <label>企業名<?= $this->AspitFood->loupeIcon(); ?></label>
                        <?php $this->addSearchLayerList('kigyo'); ?>
                    </td>
                    <td class="cell-criteria-field" colspan="3">
                        <?= $this->AspitFood->select('kigyo', [],
                            ['class' => 'width-full', 'multiple' => false]) ?>
                    </td>
                </tr>
            <?php endif; ?>
            <tr>
                <td id="shiiresakiLabel" class="criteria-cell-label-search">
                    <label>仕入先名<?= $this->AspitFood->loupeIcon(); ?></label>
                    <?php $this->addSearchLayerList('shiiresaki'); ?>
                </td>
                <td class="cell-criteria-field" colspan="3">
                    <?= $this->AspitFood->select('shiiresaki', [],
                        ['class' => 'width-full', 'size' => '5', 'multiple' => true]) ?>
                </td>
            </tr>
            <tr>
                <td id="daibunruiLabel" class="criteria-cell-label-search">
                    <label>大分類名<?= $this->AspitFood->loupeIcon(); ?></label>
                    <?php $this->addSearchLayerList('daibunrui'); ?>
                </td>
                <td class="cell-criteria-field cell-criteria-field-half"
                    colspan="<?= !$chubunruiExists ? 3 : 1; ?>">
                    <?= $this->AspitFood->select('daibunrui', [],
                        ['class' => 'width-full', 'multiple' => false]) ?>
                </td>
                <?php if ($chubunruiExists): ?>
                    <td id="chubunruiLabel" class="criteria-cell-label-search">
                        <label>中分類名<?= $this->AspitFood->loupeIcon(); ?></label>
                        <?php $this->addSearchLayerList('chubunrui'); ?>
                    </td>
                    <td class="cell-criteria-field cell-criteria-field-half">
                        <?= $this->AspitFood->select('chubunrui', [],
                            ['class' => 'width-full', 'multiple' => false]) ?>
                    </td>
                <?php endif; ?>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    <label>企業食材コード</label>
                </td>
                <td class="cell-criteria-field" colspan="3">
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
                            <?= $this->AspitFood->radio('shokuzaiCodeMethod', CodeMethod::getList(), ['val' => CodeMethod::VALUE]); ?>
                        </div>
                    </div>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    <label>企業食材名称</label>
                </td>
                <td class="cell-criteria-field" colspan="3">
                    <div id="shokuzaiNameArea">
                        <?= $this->AspitFood->text('shokuzaiName', 80); ?>
                        <?= $this->AspitFood->radio('shokuzaiNameCondition',
                            [1 => '全て含む', 2 => 'いずれかを含む'],
                            ['val' => $searchFormData['shokuzaiNameCondition']]); ?>
                    </div>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    <label>対象期間</label>
                </td>
                <td class="cell-criteria-field" colspan="3">
                    <div id="noSelectDateBaseDate" class="text-button input-button normal-color-button">
                        開始日指定無し
                    </div>
                    <?= $this->AspitFood->nengappi('dateBaseDateFrom', $minYear, $maxYear,
                        h($searchFormData['dateBaseDateFrom']), ['prependBlank' => true]); ?>
                    ～
                    <?= $this->AspitFood->nengappi('dateBaseDateTo', $minYear, $maxYear,
                        h($searchFormData['dateBaseDateTo']), ['prependBlank' => false]); ?>
                </td>
            </tr>
            <tr class="itemShokuzaiShonin">
                <?php
                //「表示順」用のoption配列　       => $displayOrderList
                //「表示順（履歴）」用のoption配列 => $historyDisplayOrderList
                $displayOrderList = [
                    0 => '企業食材コード',
                    1 => '大分類',
                    2 => '大分類／中分類',
                    3 => '仕入先コード',
                    5 => '仕入先コード、企業食材コード',
                    6 => '仕入先コード、仕入食材コード',
                ];
                $historyDisplayOrderList = [
                    4 => '承認日時（降順）',
                    0 => '企業食材コード',
                    1 => '大分類',
                    2 => '大分類／中分類',
                    3 => '仕入先コード',
                    5 => '仕入先コード、企業食材コード',
                    6 => '仕入先コード、仕入食材コード',
                ];
                if (!$chubunruiExists) {
                    unset($displayOrderList[2]);
                    unset($historyDisplayOrderList[2]);
                }
                if ($fcmode !== FcMode::SVR) {
                    unset($displayOrderList[5], $displayOrderList[6]);
                    unset($historyDisplayOrderList[5], $historyDisplayOrderList[6]);
                } else {
                    unset($displayOrderList[3]);
                    unset($historyDisplayOrderList[3]);
                }
                ?>
                <td class="criteria-cell-label">
                    <label>表示順</label>
                </td>
                <td class="cell-criteria-field" colspan="3">
                    <?= $this->AspitFood->radio('sequence', $displayOrderList,
                        ['value' => $searchFormData["sequence"]]) ?>
                </td>
            </tr>
            <tr class="itemShoninHistory display-none">
                <td class="criteria-cell-label">
                    <label>表示順（履歴）</label>
                </td>
                <td class="cell-criteria-field" colspan="3">
                    <?= $this->AspitFood->radio('sequenceHistory', $historyDisplayOrderList,
                        ['value' => $searchFormData["sequenceHistory"]]) ?>
                </td>
            </tr>
        </table>
    </div>
</div>
<input type="hidden" name="fcmode" value="<?= h($fcmode) ?>">
<?= $this->AspitFood->hidden('searchType', ['val' => $searchFormData["searchType"]]); ?>
<?= $this->AspitFood->hidden('checkMode', ['val' => $isCheckMode ? 1 : 0]); ?>
<?php if ($kigyoMasterSetting['食材承認ルート設定使用段階'] > '0'): ?>
    <?= $this->AspitFood->hidden("shoninUserLabel") ?>
<?php endif; ?>
<?= $this->AspitFood->hidden("kigyoName") ?>
<?= $this->AspitFood->hidden("shiiresakiName") ?>
<?= $this->AspitFood->hidden("daibunruiName") ?>
<?php if ($chubunruiExists): ?>
    <?= $this->AspitFood->hidden("chubunruiName") ?>
<?php endif; ?>
<?= $this->AspitFood->formEnd(); ?>
<?php $this->end(); /*▲▲▲ 抽出条件コンテンツの終了 ▲▲▲*/ ?>
<input type="hidden" id="autoSearchFlag" value="">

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
<?php $this->end(); /*▲▲▲ 項目説明レイヤの終了 ▲▲▲*/ ?>

<?php /*▼▼▼ 以降はメインコンテンツ部分 ▼▼▼*/ ?>
<div id="messageContainer" class="display-none">
    <div class="flexbox-center">
        <span id="messageText" class="notice-message"></span>
    </div>
</div>
<div id="resultContainer">
</div>

<?= $this->AspitFood->formCreate(NULL, ['id' => 'layerForm']); ?>
<input type="hidden" name="checkMode" value="<?= $isCheckMode ? 1 : 0 ?>">
<?= $this->AspitFood->formEnd(); ?>

<?= $this->AspitFood->formCreate(NULL, ['id' => 'openTmf430Form', 'type' => 'post', 'target' => 'windowTmf430', 'url' => $this->Url->build(['controller' => 'tmf430', 'prefix' => 'food/master', '_base' => false])]); ?>
<input type="hidden" name="hidShoriMode" value="<?= $isCheckMode ? ShoriMode::CHECK : ShoriMode::SHONIN ?>">
<input type="hidden" name="hidKigyoShokuzaiCd" value="">
<input type="hidden" name="hidShiiresakiCd" value="0">
<input type="hidden" name="hidGyoshaShokuzaiCd" value="">
<input type="hidden" name="hidShokuzaiId" value="0">
<input type="hidden" name="hidTankaFlg" value="0">
<?= $this->AspitFood->hidden('hidFcmode', ['name' => 'fcmode', 'value' => $fcmode]) ?>
<input type="hidden" name="hidKigyoCd" value="0">
<?= $this->AspitFood->formEnd(); ?>

<?php /* 商品リンク遷移用フォーム(_企業) */ ?>
<?= $this->AspitFood->formCreate(NULL, ['id' => 'popupFormFmf020Kigyo', 'type' => 'post', 'target' => 'windowFmf020', 'url' => $this->Url->build(['controller' => 'fmf020', 'prefix' => 'food/safety', '_base' => false])]); ?>
<input type="hidden" name="popup" value="1">
<?php /* 商品は参照のみ */ ?>
<input type="hidden" name="mode" value="<?= Fmf020Define::MODE_REFER ?>">
<input type="hidden" name="kigyoCode">
<input type="hidden" name="makerCode">
<input type="hidden" name="makerPrivateCode">
<input type="hidden" name="commonShohinCode">
<input type="hidden" name="itfCode">
<input type="hidden" name="hideQualityFlg">
<input type="hidden" name="hidePriceFlg">
<?= $this->AspitFood->formEnd(); ?>

<?php /* 商品リンク遷移用フォーム(業者・メーカー) */ ?>
<?= $this->AspitFood->formCreate(NULL, ['id' => 'popupFormFmf020GM', 'type' => 'post', 'target' => 'windowFmf020', 'url' => $this->Url->build(['controller' => 'fmf020', 'prefix' => 'food/safety', '_base' => false])]); ?>
<input type="hidden" name="popup" value="1">
<?php /* 商品は参照のみ */ ?>
<input type="hidden" name="mode" value="<?= Fmf020Define::MODE_REFER ?>">
<input type="hidden" name="gyoshaCode">
<input type="hidden" name="makerCode">
<input type="hidden" name="makerPrivateCode">
<input type="hidden" name="commonShohinCode">
<input type="hidden" name="itfCode">
<input type="hidden" name="hideQualityFlg">
<input type="hidden" name="hidePriceFlg">
<?= $this->AspitFood->formEnd(); ?>

<?php /* ▼▼▼ ダウンロード用フォーム ▼▼▼ */ ?>
<?= $this->Form->create(NULL, ['id' => 'downloadFileForm', 'type' => 'post', 'url' => $this->Url->build(['action' => 'downloadFile', '_base' => false])]); ?>
<?= $this->AspitFood->hidden("sourceType", ["value" => ""]) ?>
<?= $this->AspitFood->hidden("shoriId", ["value" => ""]) ?>
<?= $this->Form->end(); ?>
<?php /* ▲▲▲ ダウンロード用フォーム ▲▲▲ */ ?>
