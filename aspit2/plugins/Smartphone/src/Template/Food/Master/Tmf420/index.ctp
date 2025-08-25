<?php
//インポート
use App\Common\Enum\Food\CodeMethod;
use App\Common\Enum\Food\FcMode;
use App\View\AspitFoodView;

/**
 * 「食材承認一覧」の初期表示画面のCTPファイル（スマートフォン用）。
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
 * @var array[]       $searchFormData
 * @var string        $maxYear
 * @var string        $minYear
 * @var array         $kigyoMasterSetting
 * @var boolean       $chubunruiExists
 * @var array         $selectShoninUser
 * @var bool          $isCheckMode
 * @version Rev 18.11.26 No.18_041  食材マスタ関連機能改修 新規作成 by 村井
 * @version Rev 18.11.26 No.18_041  食材マスタ関連機能改修 修正 by 吉村
 * @version Rev 25.8.19 V2A9-1040 SVRの食材マスタ編集権限付与対応（s-1324） by 高柳
 */
?>

<?php $this->start('commandListLeft'); /*▼▼▼ コマンドリスト（左側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（左側）-->

<?php if ($urlOfBackToMenu): ?>
    <li id="commandBackToMenu" class="text-button command-button">メニュー</li>
<?php else: ?>
    <li id="commandBackToTop" class="text-button command-button">トップ</li>
<?php endif; ?>
<?php if ($isCheckMode): ?>
    <li id="commandLayerShoninHistory" class="text-button command-button display-none">チェック<br>実行履歴</li>
<?php else: ?>
    <li id="commandLayerShoninHistory" class="text-button command-button display-none">承認<br>実行履歴</li>
<?php endif; ?>
<li id="commandShowCriteria" class="text-button command-button display-none">条件表示</li>
<?php $this->end(); /*▲▲▲ コマンドリスト（左側）の終了 ▲▲▲*/ ?>

<?php $this->start('criteriaContents'); /*▼▼▼ 抽出条件コンテンツの開始 ▼▼▼*/ ?>
<!--抽出条件コンテンツ-->
<?= $this->AspitFood->formCreate(NULL, ['id' => 'searchForm', 'type' => 'post']); ?>
<div class="criteria-group-header flexbox-space-between">
    <div>検索条件</div>
    <div>
        <div id="actionToggleCriteria" class="toggle-criteria-button text-button">
            <span id="actionToggleCriteriaText">検索条件を閉じる</span>
            <span id="actionToggleCriteriaSymbol" class="toggle-symbol">▲</span>
        </div>
    </div>
</div>
<div class="criteria-group-content">
    <table id="criteriaTable" class="criteria-table">
        <?php if ($kigyoMasterSetting['食材承認ルート設定使用段階'] !== '2'): ?>
            <tr class="itemShokuzaiShonin">
                <td class="criteria-cell-label">
                    <label>ステータス</label>
                </td>
                <td class="cell-criteria-field td-no-line-right" colspan="3">
                    <label for="status-0">
                        <input type="radio" name="status" value="0"
                               id="status-0" <?= $searchFormData["status"] === 0 ? 'checked' : ''; ?>>全件
                    </label>
                    <label for="status-1">
                        <input type="radio" name="status" value="1"
                               id="status-1" <?= $searchFormData["status"] === 1 ? 'checked' : ''; ?>>未承認（新規のみ）
                    </label>
                    <label for="status-2">
                        <input type="radio" name="status" value="2"
                               id="status-2" <?= $searchFormData["status"] === 2 ? 'checked' : ''; ?>>未承認（更新のみ）
                    </label>
                    <label for="status-3">
                        <input type="radio" name="status" value="3"
                               id="status-3" <?= $searchFormData["status"] === 3 ? 'checked' : ''; ?>>未承認（新規／更新）
                    </label>
                    <?php if ($kigyoMasterSetting['食材承認確認機能_使用有無']): ?>
                        <label for="status-4">
                            <input type="radio" name="status" value="4"
                                   id="status-4" <?= $searchFormData["status"] === 4 ? 'checked' : ''; ?>>未チェック
                        </label>
                        <label for="status-5">
                            <input type="radio" name="status" value="5"
                                   id="status-5" <?= $searchFormData["status"] === 5 ? 'checked' : ''; ?>>チェック済
                        </label>
                    <?php else: ?>
                        <label for="status-6">
                            <input type="radio" name="status" value="6"
                                   id="status-6" <?= $searchFormData["status"] === 6 ? 'checked' : ''; ?>>承認済
                        </label>
                    <?php endif; ?>
                    <label for="status-7">
                        <input type="radio" name="status" value="7"
                               id="status-7" <?= $searchFormData["status"] === 7 ? 'checked' : ''; ?>>却下
                    </label>

                    <label id="onlyEndDateUpdateLabel" class="indent">
                        <?= $this->AspitFood->checkbox('onlyEndDateUpdate',
                            ['checked' => $searchFormData['onlyEndDateUpdate']]); ?>
                        取扱終了日の更新のみ
                    </label>
                    <label id="expectEndDateUpdateLabel" class="indent">
                        <?= $this->AspitFood->checkbox('expectEndDateUpdate',
                            ['checked' => $searchFormData['expectEndDateUpdate']]); ?>
                        取扱終了日の更新を除く
                    </label>
                </td>
            </tr>
        <?php endif; ?>
        <?php if ($kigyoMasterSetting['食材承認ルート設定使用段階'] === '2'): ?>
            <tr class="itemShokuzaiShonin">
                <td class="criteria-cell-label">
                    <label>ステータス</label>
                </td>
                <td class="cell-criteria-field" colspan="3">
                    <div id="selectAllStatus" class="text-button input-button normal-color-button">全選択</div>
                    <div id="releaseAllStatus" class="text-button input-button normal-color-button">全解除</div>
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
                        <?php if (!$kigyoMasterSetting['食材承認確認機能_使用有無']): ?>
                            <label>
                                <?= $this->AspitFood->checkbox('isShonin',
                                    ['checked' => $searchFormData['isShonin']]); ?>
                                最終承認済
                            </label>
                        <?php endif; ?>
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
                                <?= $this->AspitFood->checkbox('isShoninAndNotChecked',
                                    ['checked' => $searchFormData['isShoninAndNotChecked']]); ?>
                                最終承認済／未チェック
                            </label>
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
                    <label>未承認<br>(新規／更新)</label>
                </td>
                <td class="cell-criteria-field" colspan="3">
                    <?= $this->AspitFood->radio('notShonin',
                        [0 => '新規／更新', 1 => '新規のみ', 2 => '更新のみ'],
                        ['value' => $searchFormData["notShonin"]]) ?>
                    <label id="onlyEndDateUpdateLabel" class="indent">
                        <?= $this->AspitFood->checkbox('onlyEndDateUpdate',
                            ['checked' => $searchFormData['onlyEndDateUpdate']]); ?>
                        取扱終了日の更新のみ
                    </label>
                    <label id="expectEndDateUpdateLabel" class="indent">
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
                            ログインユーザーの担当食材
                        </label>
                        <label for="radioShoninUser-2">
                            <input type="radio" name="radioShoninUser" value="2"
                                   id="radioShoninUser-2" <?= $searchFormData["radioShoninUser"] === 2 ? 'checked' : ''; ?>>
                            <?= $this->AspitFood->select('selectShoninUser', [], ['class' => 'width-full', 'multiple' => false]) ?><br>
                            <span class="indent">が担当する食材</span>
                        </label>
                    <?php endif; ?>
                    <label for="radioShoninUser-0">
                        <input type="radio" name="radioShoninUser" value="0"
                               id="radioShoninUser-0" <?= $searchFormData["radioShoninUser"] === 0 ? 'checked' : ''; ?>>
                        全ての食材
                    </label>
                    <?php if ($fcmode === FcMode::SVR): ?>
                        <label for="radioShoninUser-2" id="svrSelectShoninUser" style="display: none">
                            <input type="radio" name="svrSelectShoninUser" value="2"
                                   id="radioShoninUser-2" <?= $searchFormData["radioShoninUser"] === 2 ? 'checked' : ''; ?>>
                            <?= $this->AspitFood->select('selectShoninUser', [], ['class' => 'width-full', 'multiple' => false]) ?><br>
                            <span class="indent">が担当する食材</span>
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
                    ['class' => 'width-full', 'multiple' => false]) ?>
            </td>
        </tr>
        <tr>
            <td id="shiiresakiLabel" class="criteria-cell-label">
                <label>詳細条件</label>
            </td>
            <td class="cell-criteria-field" colspan="3">
                <div id="openConditionDetail" class="text-button input-button normal-color-button">詳細条件を開く▼</div>
            </td>
        </tr>
        <tr class="tr-ConditionDetail display-none">
            <td id="daibunruiLabel" class="criteria-cell-label-search">
                <label>大分類名<?= $this->AspitFood->loupeIcon(); ?></label>
                <?php $this->addSearchLayerList('daibunrui'); ?>
            </td>
            <td class="cell-criteria-field cell-criteria-field" colspan="3">
                <?= $this->AspitFood->select('daibunrui', [],
                    ['class' => 'width-full', 'multiple' => false]) ?>
            </td>
        </tr>
        <?php if ($chubunruiExists): ?>
            <tr class="tr-ConditionDetail display-none">
                <td id="chubunruiLabel" class="criteria-cell-label-search">
                    <label>中分類名<?= $this->AspitFood->loupeIcon(); ?></label>
                    <?php $this->addSearchLayerList('chubunrui'); ?>
                </td>
                <td class="cell-criteria-field cell-criteria-field" colspan="3">
                    <?= $this->AspitFood->select('chubunrui', [],
                        ['class' => 'width-full', 'multiple' => false]) ?>
                </td>
            </tr>
        <?php endif; ?>
        <tr class="tr-ConditionDetail display-none">
            <td class="criteria-cell-label">
                <label>企業食材<br>コード</label>
            </td>
            <td class="cell-criteria-field" colspan="3">
                <div id="shokuzaiCodeMethodArea">
                    <?= $this->AspitFood->radio('shokuzaiCodeMethod', CodeMethod::getList(), ['val' => CodeMethod::VALUE]); ?>
                </div>
                <div id="shokuzaiCodeRangeArea">
                    <?= $this->AspitFood->text('shokuzaiCodeFrom', 13, ['class' => 'alphabet']); ?>
                    ～<br>
                    <?= $this->AspitFood->text('shokuzaiCodeTo', 13, ['class' => 'alphabet']); ?>
                </div>
                <div id="shokuzaiCodeListArea" class="display-none">
                    <?= $this->AspitFood->textarea('shokuzaiCodeList', 5, ['class' => 'alphabet']); ?>
                </div>
            </td>
        </tr>
        <tr class="tr-ConditionDetail display-none">
            <td class="criteria-cell-label">
                <label>企業食材名称</label>
            </td>
            <td class="cell-criteria-field" colspan="3">
                <div id="shokuzaiNameArea">
                    <?= $this->AspitFood->text('shokuzaiName', 50); ?>
                    <?= $this->AspitFood->radio('shokuzaiNameCondition',
                        [1 => '全て含む', 2 => 'いずれかを含む'],
                        ['val' => $searchFormData['shokuzaiNameCondition']]); ?>
                </div>
            </td>
        </tr>
        <tr class="tr-ConditionDetail display-none">
            <td class="criteria-cell-label">
                <label>対象期間</label>
            </td>
            <td id="dateSelect" class="cell-criteria-field" colspan="3">
                <div id="noSelectDateBaseDate" class="text-button input-button normal-color-button">開始日指定無し</div>
                <div class="nengappi-container">
                    <?= $this->AspitFood->nengappi('dateBaseDateFrom', $minYear, $maxYear,
                        h($searchFormData['dateBaseDateFrom']), ['prependBlank' => true]); ?>
                    ～
                </div>
                <div class="nengappi-container">
                    <?= $this->AspitFood->nengappi('dateBaseDateTo', $minYear, $maxYear,
                        h($searchFormData['dateBaseDateTo']), ['prependBlank' => false]); ?>
                </div>
            </td>
        </tr>
        <tr class="tr-ConditionDetail display-none">
            <td class="criteria-cell-label">
                <label>表示順</label>
            </td>
            <td class="cell-criteria-field" colspan="3">
                <?php
                //「表示順」用のoption配列　       => $displayOrderList
                $displayOrderList = [
                    0 => '企業食材コード',
                    1 => '大分類',
                    2 => '大分類／中分類',
                    3 => '仕入先コード',
                    5 => '仕入先コード、企業食材コード',
                    6 => '仕入先コード、仕入食材コード',
                ];
                if (!$chubunruiExists) {
                    unset($displayOrderList[2]);
                }
                if ($fcmode !== FcMode::SVR) {
                    unset($displayOrderList[5], $displayOrderList[6]);
                } else {
                    unset($displayOrderList[3]);
                }
                ?>
                <?= $this->AspitFood->radio('sequence', $displayOrderList,
                    ['value' => $searchFormData["sequence"]]) ?>
            </td>
        </tr>

    </table>
    <?= $this->AspitFood->hidden('searchType', ['val' => $searchFormData["searchType"]]); ?>
    <?= $this->AspitFood->hidden('pageLimit', ['val' => 20]); ?>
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
</div>
<input type="hidden" name="fcmode" value="<?= h($fcmode) ?>">
<?= $this->AspitFood->formEnd(); ?>
<input type="hidden" id="autoSearchFlag" value="">
<?php $this->end(); /*▲▲▲ 抽出条件コンテンツの終了 ▲▲▲*/ ?>

<?php $this->start('requestAdditionContents'); /*▼▼▼ 要求部追加コンテンツの開始 ▼▼▼*/ ?>
<div id="requestAdditionFlexContainer" class="flexbox-space-between">
    <div id="requestAdditionFlexLeft" class="flexbox-flex-end"></div>
    <div id="actionSearch" class="request-action-button text-button">
        検索
    </div>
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
