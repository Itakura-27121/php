<?php
//インポート
use App\Common\Enum\Food\CodeMethod;
use App\Common\Enum\PageLimit;
use App\Common\Enum\UserType;
use App\View\AspitFoodView;

/**
 * 「承認情報承認一覧」の検索条件画面のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・BaseAspitFoodControllerで設定したView変数
 * @var string        $urlOfBackToMenu
 * @var string        $module
 * @var string        $fcmode
 * @var string        $tenpoKubun
 * @var string        $baseDate
 * @var bool          $isPopup
 * @var bool          $isAspit
 * @var bool          $isTenpo
 * ・コントローラーで設定したView変数
 * @var string        $mainTitleShonin
 * @var string        $subTitleShonin
 * @var string        $mainTitleHistory
 * @var string        $subTitleHistory
 * @var array[]       $searchFormData
 * @var string        $maxYear
 * @var string        $minYear
 * @var array         $selectShoninUser
 * @var array         $selectShoninRoute
 * @var array         $selectRequester
 * @var array         $shoninRouteFlag
 * @var string        $requestType
 *
 * @version  Rev 23.8.7   V2A9-98食の安心情報サービス　リニューアル 新規作成 by 徳永
 * @version  Rev 24.2.13   V2A9-98食の安心情報サービス　リニューアル(承認依頼通知機能の機能強化) by 中間
 * @version  Rev 24.5.20  V2A9-1037 Fullstar 、チャットBOT埋め込み対応の件(help-11479) by 阿部
 * @version  Rev 24.9.19  V2A9-1053 チャットボット、Fullstarの画面埋込共通化の改修（s-1332） by 白水
 * @version  Rev 25.7.1  V2A9-1090 食の安心情報サービス通知機能追加（s-1329） by 川﨑
 */

?>

<?php $this->start('commandListLeft'); /*▼▼▼ コマンドリスト（左側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（左側）-->
<li id="actionShonin" class="text-button command-button command-important display-none">承認</li>
<?php $this->end(); /*▲▲▲ コマンドリスト（左側）の終了 ▲▲▲*/ ?>

<?php $this->start('commandListRight'); /*▼▼▼ コマンドリスト（右側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（右側）-->
<li id="commandLoadLayerPostMail" class="text-button command-button display-none">承認依頼<br>メール<br>送信</li>
<li id="commandKickExeDownload" class="text-button command-button display-none">ダウン<br>ロード</li>
<li id="commandLoadLayerDownloadHistory" class="text-button command-button display-none">ダウン<br>ロード<br>履歴</li>
<li id="commandLoadLayerShoninHistory" class="text-button command-button display-none">承認実行<br>履歴</li>

<?php if ($isPopup): ?>
    <li id="commandWindowClose" class="text-button command-button">閉じる</li>
<?php else: ?>
    <?php if ($urlOfBackToMenu): ?>
        <li id="commandBackToMenu" class="text-button command-button">メニュー<br>に戻る</li>
    <?php else: ?>
        <li id="commandBackToTop" class="text-button command-button">ＴＯＰ<br>に戻る</li>
    <?php endif; ?>
<?php endif; ?>
<?php $this->end(); /*▲▲▲ コマンドリスト（右側）の終了 ▲▲▲*/ ?>

<?php $this->start('titleContents'); /*▼▼▼ タイトルコンテンツの開始 ▼▼▼*/ ?>
<!--タイトルコンテンツ-->
<div class="flexbox-space-between">
    <div class="itemShonin">
        <div class="title-main"><?= h($mainTitleShonin); ?></div>
        <div class="title-sub"><?= lfToBr(h($subTitleShonin)); ?></div>
    </div>
    <div class="itemHistory">
        <div class="title-main"><?= h($mainTitleHistory); ?></div>
        <div class="title-sub"><?= lfToBr(h($subTitleHistory)); ?></div>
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
        <div id="criteriaTab_shonin" class="criteria-tab-item criteria-tab-item-on">商品情報承認</div>
        <div id="criteriaTab_history" class="criteria-tab-item criteria-tab-item-off">承認履歴</div>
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
            <?php if ($this->getAspitSession()->workUserType() !== UserType::MAKER): ?>
                <tr class="itemShonin">
                    <td id="requesterSearch" class="criteria-cell-label-search">
                        <label>承認依頼元<?= $this->AspitFood->loupeIcon(); ?></label>
                        <?php $this->addSearchLayerList($requestType); ?>
                    </td>
                    <td class="cell-criteria-field">
                        <?= $this->AspitFood->select($requestType, [],
                            ['class' => 'width-full', 'multiple' => false]) ?>
                        <?= $this->AspitFood->hidden('selectRequester', ['val' => 'all']); ?>
                        <?= $this->AspitFood->hidden('textRequester', ['val' => '全ての依頼元']); ?>
                    </td>
                </tr>
            <?php endif ?>
            <tr class="itemShonin">
                <td class="criteria-cell-label">
                    <label>承認ルート</label>
                </td>
                <td class="cell-criteria-field">
                    <select name="selectShoninRoute" class="width-full" id="selectShoninRoute">
                        <?php foreach ($selectShoninRoute as $item): ?>
                            <option value="<?= $item['code'] ?>" data-step="<?= $item['step'] ?>"><?= $item['name'] ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?= $this->AspitFood->hidden('textShoninRoute', ['val' => '']); ?>
                </td>
            </tr>
            <tr class="itemHistory">
                <td class="criteria-cell-label">
                    <label>ステータス（履歴）</label>
                </td>
                <td class="cell-criteria-field" colspan="3">
                    <div id="shoninStatus">
                        <?= $this->AspitFood->radio('shoninStatus',
                            [1 => '承認済', 0 => '全件', 9 => '却下'],
                            ['val' => $searchFormData['shoninStatus']]); ?>
                    </div>
                </td>
            </tr>
            <tr class="itemShonin">
                <td class="criteria-cell-label">
                    <label>最終処理ステータス</label>
                </td>
                <td id="shoninWaitArea" class="cell-criteria-field">
                    <label>
                        <?= $this->AspitFood->checkbox('shoninWait_1', ['id' => 'shoninWait_1', 'checked' => '1']) ?>
                        一次承認待ち
                    </label>
                    <label>
                        <?= $this->AspitFood->checkbox('shoninWait_2', ['id' => 'shoninWait_2', 'checked' => '1']) ?>
                        二次承認待ち
                    </label>
                    <label>
                        <?= $this->AspitFood->checkbox('shoninWait_3', ['id' => 'shoninWait_3', 'checked' => '1']) ?>
                        三次承認待ち
                    </label>
                    <label>
                        <?= $this->AspitFood->checkbox('shoninWait_4', ['id' => 'shoninWait_4', 'checked' => '1']) ?>
                        四次承認待ち
                    </label>
                    <label>
                        <?= $this->AspitFood->checkbox('shoninWait_5', ['id' => 'shoninWait_5', 'checked' => '1']) ?>
                        五次承認待ち
                    </label>
                </td>
            </tr>
            <tr class="itemShonin">
                <td class="criteria-cell-label">
                    <label>未承認（新規/更新）</label>
                </td>
                <td class="cell-criteria-field">
                    <?= $this->AspitFood->radio('notShonin', ['0' => '新規／更新', '1' => '新規のみ', '2' => '更新のみ'], ['val' => $searchFormData['notShonin']]) ?>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    <label>承認担当</label>
                </td>
                <td class="cell-criteria-field" colspan="3">
                    <label for="radioShoninUser-1">
                        <input type="radio" name="radioShoninUser" value="1"
                               id="radioShoninUser-1" <?= $searchFormData["radioShoninUser"] === 1 ? 'checked' : ''; ?>>
                        ログインユーザーが担当する商品のみ
                    </label><br>
                    <label for="radioShoninUser-2">
                        <input type="radio" name="radioShoninUser" value="2"
                               id="radioShoninUser-2" <?= $searchFormData["radioShoninUser"] === 2 ? 'checked' : ''; ?>>
                        <?= $this->AspitFood->select('selectShoninUser', $selectShoninUser, ['class' => 'width-full', 'multiple' => false]) ?>
                        が担当する商品のみ
                    </label><?= $this->AspitFood->hidden('textShoninUser', ['val' => '']); ?>
                    <br>
                    <label for="radioShoninUser-0">
                        <input type="radio" name="radioShoninUser" value="0"
                               id="radioShoninUser-0" <?= $searchFormData["radioShoninUser"] === 0 ? 'checked' : ''; ?>>
                        全ての商品
                    </label>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    <label>メーカープライベートコード</label>
                </td>
                <td>
                    <div class="flexbox-flex-start">
                        <div id="makerPrivateCodeRangeArea">
                            <?= $this->AspitFood->text('makerPrivateCodeFrom', 13, ['class' => 'alphabet']); ?>
                            ～
                            <?= $this->AspitFood->text('makerPrivateCodeTo', 13, ['class' => 'alphabet']); ?>
                        </div>
                        <div id="makerPrivateCodeListArea" class="display-none">
                            <?= $this->AspitFood->textarea('makerPrivateCodeList', 5, ['class' => 'alphabet']); ?>
                        </div>
                        <div id="makerPrivateCodeMethodArea">
                            <?= $this->AspitFood->radio('makerPrivateCodeMethod', CodeMethod::getList(), ['val' => CodeMethod::VALUE]); ?>
                        </div>
                    </div>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    <label>共通商品コード</label>
                </td>
                <td>
                    <div class="flexbox-flex-start">
                        <div id="commonShohinCodeRangeArea">
                            <?= $this->AspitFood->text('commonShohinCodeFrom', 13, ['class' => 'alphabet']); ?>
                            ～
                            <?= $this->AspitFood->text('commonShohinCodeTo', 13, ['class' => 'alphabet']); ?>
                        </div>
                        <div id="commonShohinCodeListArea" class="display-none">
                            <?= $this->AspitFood->textarea('commonShohinCodeList', 5, ['class' => 'alphabet']); ?>
                        </div>
                        <div id="commonShohinCodeMethodArea">
                            <?= $this->AspitFood->radio('commonShohinCodeMethod', CodeMethod::getList(), ['val' => CodeMethod::VALUE]); ?>
                        </div>
                    </div>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    <label>商品名称</label>
                </td>
                <td class="cell-criteria-field" colspan="3">
                    <div id="shokuzaiNameArea">
                        <?= $this->AspitFood->text('textShohinName', 50); ?>
                        <?= $this->AspitFood->radio('radioShohinName',
                            [1 => '全て含む', 2 => 'いずれかを含む'],
                            ['val' => $searchFormData['radioShohinName']]); ?>
                    </div>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    <label>規格</label>
                </td>
                <td class="cell-criteria-field" colspan="3">
                    <div id="shokuzaiNameArea">
                        <?= $this->AspitFood->text('textStandard', 200); ?>
                        <?= $this->AspitFood->radio('radioStandard',
                            [1 => '全て含む', 2 => 'いずれかを含む'],
                            ['val' => $searchFormData['radioStandard']]); ?>
                    </div>
                </td>
            </tr>
            <?php /* メーカーログイン以外 */ ?>
            <?php if ($this->getAspitSession()->workUserType() !== UserType::MAKER): ?>
                <tr>
                    <td class="criteria-cell-label-search" id="makerSearch">
                        <label>メーカー名<?= $this->AspitFood->loupeIcon(); ?></label>
                    </td>
                    <td>
                        <div id="makerNameArea" class="sf-maker-name-area"></div>
                    </td>
                </tr>
            <?php endif ?>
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
            <tr>
                <td class="criteria-cell-label">
                    <label>表示順</label>
                </td>
                <td id="sequenceMethodArea" class="cell-criteria-field" colspan="3">
                    <?= $this->AspitFood->radio('sequence',
                        [1 => '処理日時（降順）', 2 => 'メーカープライベートコード', 3 => '共通商品コード', 4 => 'メーカーコード'],
                        ['val' => $searchFormData['sequence']]); ?>
                </td>
            </tr>
        </table>
    </div>

</div>
<?= $this->AspitFood->hidden('searchType', ['val' => $searchFormData["searchType"]]); ?>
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


<?php /*▼▼▼ 以降はメインコンテンツ部分 ▼▼▼*/ ?>
<div id="messageContainer" class="display-none">
    <div class="flexbox-center">
        <span id="messageText" class="notice-message"></span>
    </div>
</div>
<div id="resultContainer">
</div>

<?= $this->AspitFood->formCreate(NULL, ['id' => 'downloadFileForm', 'type' => 'post', 'url' => $this->Url->build(['action' => 'downloadFile', '_base' => false])]); ?>
<?= $this->AspitFood->hidden('sourceType', ['val' => '']); ?>
<?= $this->AspitFood->hidden('shoriId', ['val' => '']); ?>
<?= $this->AspitFood->formEnd(); ?>
<?php $this->addModuleJsList('Safety', 'SearchLayer'); ?>
<?= $this->Form->create(null, ['id' => 'formMakerSearchLayer', 'url' => '/food/api/sf-maker-search-layer/index', 'type' => 'post']); ?>
<?= $this->Form->end(); ?>
<?= $this->Form->create(null, ['id' => 'formJicfsSearchLayer', 'url' => '/food/api/sf-jicfs-search-layer/index', 'type' => 'post']); ?>
<?= $this->Form->end(); ?>
<script type="text/javascript">
    const initialStartDate = <?= json_encode($initialStartDate ?? '') ?>;
    console.log("initialStartDate:", initialStartDate);
</script>
<script type="text/javascript">
    const initialShoninUser = <?= json_encode($initialShoninUser ?? '') ?>;
    console.log("initialShoninUser:", initialShoninUser);
</script>
