<?php
//インポート
use App\Common\Enum\ExtJsLib;
use App\Common\Enum\Food\FcMode;
use App\Controller\Food\Hacchu\Item\Thr190Define;
use App\View\AspitFoodView;

/**
 * 「入荷予定／発注実績一覧」の検索条件画面のCTPファイル。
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
 * @version  Rev 20.6.15  No.129 入荷予定／発注実績一覧画面の数量金額一覧表示（s-1059） 新規作成 by 吉村
 */
//ヘッダ固定のため、fixed_midashi.jsを利用
$this->addExtJsLib(ExtJsLib::FIXED_MIDASHI);
?>

<?php $this->start('commandListLeft'); /*▼▼▼ コマンドリスト（左側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（左側）-->
<li id="commandKickExePreview" class="text-button command-button display-none">プレビュー</li>

<?php $this->end(); /*▲▲▲ コマンドリスト（左側）の終了 ▲▲▲*/ ?>

<?php $this->start('commandListRight'); /*▼▼▼ コマンドリスト（右側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（右側）-->
<li id="commandLoadHistoryLayer" class="text-button command-button display-none">出力履歴</li>
<li id="commandConfigurePdf" class="text-button command-button display-none">帳票設定</li>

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
    <div class="criteria-group-content">
        <table id="criteriaTable" class="criteria-table">
            <tr>
                <td class="criteria-cell-label">
                    <span class="description">
                        出力区分
                        <input type="hidden" class="id" value="description_dataKubun">
                    </span>
                </td>
                <td>
                    <div class="flexbox-flex-start">
                        <div>
                            <?= $this->AspitFood->radio('dataKubun', Thr190Define::getDataKubunList(), ['val' => Thr190Define::DATA_KUBUN_HACCHU_RESULT]); ?>
                        </div>
                        <?php if ($searchFormData['enableHacchuComment']): ?>
                            <label id="showHacchuCommentArea">
                                <?= $this->AspitFood->checkbox('showHacchuComment'); ?>発注コメント表示
                            </label>
                        <?php endif; ?>
                    </div>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    <span class="description">
                        表示単位
                        <input type="hidden" class="id" value="description_unitKubun">
                    </span>
                </td>
                <td>
                    <?= $this->AspitFood->radio('unitKubun', Thr190Define::getUnitKubunList(), ['val' => Thr190Define::UNIT_KUBUN_HACCHU]); ?>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    明細コード表示
                </td>
                <td>
                    <?= $this->AspitFood->radio('showMeisaiCode', Thr190Define::getShowKubunList(), ['val' => Thr190Define::SHOW_KUBUN_HIDE]); ?>
                </td>
            </tr>
            <?php if (!$searchFormData['hideKingaku']): ?>
                <tr>
                    <td class="criteria-cell-label">
                        表示内容
                    </td>
                    <td>
                        <?= $this->AspitFood->radio('meisaiDataKubun', Thr190Define::getMeisaiDataKubunList(), ['val' => Thr190Define::MEISAI_DATA_KUBUN_QUANTITY_KINGAKU]); ?>
                    </td>
                </tr>
            <?php endif; ?>
            <tr>
                <td class="criteria-cell-label">
                    <span class="description">
                        <?php /* 通常は『基点納品日』 */ ?>
                        基点<?= h($searchFormData['nouhinDateLabel']); ?>
                        <input type="hidden" class="id" value="description_targetDateFrom">
                    </span>
                </td>
                <td>
                    <?= $this->AspitFood->nengappi('targetDateFrom', $searchFormData['minYear'], $searchFormData['maxYear'], $searchFormData['targetDateFrom'], ['prependBlank' => false]); ?>
                    より
                    <?= $this->AspitFood->numberselect('targetDateRange', range(1, 7), ['val' => 7]) ?>日間
                </td>
            </tr>
            <?php if ($fcmode === FcMode::FC_SEE || $fcmode === FcMode::FC_SER): ?>
                <tr>
                    <td class="criteria-cell-label">
                        企業名<?= $fcmode === FcMode::FC_SEE ? '(R)' : '(E)'; ?>
                    </td>
                    <td>
                        <?= $this->AspitFood->select('kigyo', [], ['class' => 'width-full']) ?>
                        <?= $this->AspitFood->hidden('kigyoName'); ?>
                    </td>
                </tr>
            <?php endif; ?>
            <?php if (!$isTenpo): ?>
                <tr>
                    <td class="criteria-cell-label-search" id="tenpoSearchContainer">
                        店舗名<?= $this->AspitFood->loupeIcon(); ?>
                        <?php $this->addSearchLayerList('tenpo'); ?>
                    </td>
                    <td>
                        <?= $this->AspitFood->select('tenpo', [], ['class' => 'width-full']) ?>
                        <?= $this->AspitFood->hidden('tenpoName'); ?>
                    </td>
                </tr>
            <?php else: ?>
                <?php
                $session = $this->getAspitSession();
                $tenpoPkey = str_pad($session->workComCode(), 8, '0', STR_PAD_LEFT) . str_pad($session->workBrcCode(), 4, '0', STR_PAD_LEFT);
                ?>
                <?= $this->AspitFood->hidden('tenpo', ['value' => $tenpoPkey]); ?>
            <?php endif; ?>
            <tr>
                <td class="criteria-cell-label">
                    部門名
                </td>
                <td>
                    <?= $this->AspitFood->select('bumon', [], ['class' => 'width-full']) ?>
                    <?= $this->AspitFood->hidden('bumonName'); ?>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    科目名
                </td>
                <td>
                    <?= $this->AspitFood->select('kamoku', [], ['class' => 'width-full']) ?>
                    <?= $this->AspitFood->hidden('kamokuName'); ?>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label-search" id="shiiresakiSearchContainer">
                    仕入先名<?= $this->AspitFood->loupeIcon(); ?>
                    <?php $this->addSearchLayerList('shiiresakiAndDeliveryBumon'); ?>
                </td>
                <td>
                    <?= $this->AspitFood->select('shiiresaki', [], ['class' => 'width-full']) ?>
                    <?= $this->AspitFood->hidden('shiiresakiName'); ?>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    <span class="description">
                        出力順
                        <input type="hidden" class="id" value="description_sortOrder">
                    </span>
                </td>
                <td>
                    <?= $this->AspitFood->select('sortOrder_normal', Thr190Define::getSortOrderList($searchFormData['hideKingaku']), ['class' => 'width-full']) ?>
                    <?= $this->AspitFood->select('sortOrder_hacchuComment', Thr190Define::getSortOrderListHacchuComment(), ['class' => 'width-full display-none', 'disabled' => true]) ?>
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

<?php $this->start('descriptions'); /*▼▼▼ 項目説明レイヤの開始 ▼▼▼*/ ?>
<div class="layer-description" id="description_dataKubun">
    <div class="flexbox-space-between">
        <div class="title-main">出力区分</div>
        <div>
            <div class="layer-closer-description layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <div class="description-text">
        <div class="description-text-block" id="description_dataKubun_1">
            発注実績：発注入力で入力した数量です(締前のデータも表示されます)。<br>週間発注入力分も含みます。
        </div>
        <div class="description-text-block" id="description_dataKubun_2">
            納品予定：締後の入荷予定です。仕入先様より発行した新規伝票も含みます。
        </div>
        <?php if ($searchFormData['enableHacchuComment']): ?>
            <div class="description-text-block" id="description_hacchuComment">
                発注コメント表示：入力された発注コメントを表示します。<br>
                チェックした場合は以下の条件のみ選択できます。<br>
            </div>
            <div class="description-text-block" id="description_hacchuCommentCriteria">
                ＜条件＞<br>
                <table>
                    <tr>
                        <td>表示内容</td>
                        <td>：</td>
                        <td>数量</td>
                    </tr>
                    <tr>
                        <td>出力順</td>
                        <td>：</td>
                        <td>"仕入先コード、食材コード"<br>"仕入先コード、大分類コード、食材コード"<br>"仕入先コード、大分類コード、中分類コード、食材コード"</td>
                    </tr>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>
<div class="layer-description" id="description_unitKubun">
    <div class="flexbox-space-between">
        <div class="title-main">表示単位</div>
        <div>
            <div class="layer-closer-description layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <div class="description-text">
        <div class="description-text-block" id="description_unitKubun_1">
            発注単位：発注単位での数量を表示します。<br>入荷予定で発注単位を選択した場合、端数は四捨五入されます。
        </div>
        <div class="description-text-block" id="description_unitKubun_2">
            単価単位：単価単位(在庫単位)での数量を表示します。<br>単価単位(数量)=発注単位(数量)×発注入数
        </div>
    </div>
</div>
<div class="layer-description" id="description_targetDateFrom">
    <div class="flexbox-space-between">
        <div class="title-main">基点<?= h($searchFormData['nouhinDateLabel']); ?></div>
        <div>
            <div class="layer-closer-description layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <div class="description-text">
        <div class="description-text-block">
            指定した基点<?= h($searchFormData['nouhinDateLabel']); ?>から1週間(7日間)のデータを表示します。
        </div>
    </div>
</div>
<div class="layer-description" id="description_sortOrder">
    <div class="flexbox-space-between">
        <div class="title-main">出力順</div>
        <div>
            <div class="layer-closer-description layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <div class="description-text">
        <div class="description-text-block">
            <ul>
                <li>表示される明細の出力順を選択します。</li>
                <li>「仕入先」が含まれている場合は仕入先の情報も表示します。<br>また、「科目」が含まれている場合は科目の情報も表示します。</li>
            </ul>
        </div>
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



