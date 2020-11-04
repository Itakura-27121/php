<?php
//インポート
use App\Common\Enum\Food\FcMode;
use App\Common\Enum\UserType;
use App\Controller\Food\Master\Item\Tmrc00Define;
use App\View\AspitFoodView;

/**
 * 「配送確認カレンダ」の検索条件画面のCTPファイル。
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
 * @var string        $workUserType
 * @version  Rev 20.5.27  No.134 配送確認カレンダー画面のタブレット対応（s-1057） 新規作成 by 吉村
 */
//TODO: 各プログラムでは画面設計に合わせて実装してください。
//TODO: 「proto」と言ったサンプルの残骸が残らないようにしてください。
?>

<?php $this->start('commandListLeft'); /*▼▼▼ コマンドリスト（左側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（左側）-->
<li id="commandKickExePreview" class="text-button command-button display-none">プレビュー</li>

<?php $this->end(); /*▲▲▲ コマンドリスト（左側）の終了 ▲▲▲*/ ?>

<?php $this->start('commandListRight'); /*▼▼▼ コマンドリスト（右側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（右側）-->
<li id="commandLoadHistoryLayer" class="text-button command-button display-none">出力履歴</li>
<li id="commandConfigurePdf" class="text-button command-button display-none">帳票設定</li>
<?php if ($requestData['hidBackUrl']): ?>
    <li id="commandGoBack" class="text-button command-button">戻る</li>
<?php endif; ?>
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
                    表示パターン
                </td>
                <td>
                    <?= $this->AspitFood->radio('pattern', Tmrc00Define::getPatternList(), ['val' => Tmrc00Define::PATTERN_HAISOU_SHIME]); ?>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    対象期間
                </td>
                <td>
                    <?= $this->AspitFood->nengappi('targetDate', $searchFormData['minYear'], $searchFormData['maxYear'], $searchFormData['targetDate'], ['prependBlank' => false]); ?>
                    ～31日間
                </td>
            </tr>
            <?php if ($workUserType === UserType::SHIIRE || $fcmode === FcMode::FC_SEE || $fcmode === FcMode::FC_SER): ?>
                <tr>
                    <?php if ($workUserType === UserType::SHIIRE): ?>
                        <td class="criteria-cell-label-search" id="kigyoSearchContainer">
                            企業名<?= $this->AspitFood->loupeIcon(); ?>
                            <?php $this->addSearchLayerList('kigyo'); ?>
                        </td>
                    <?php else: ?>
                        <td class="criteria-cell-label">
                            企業名<?= $fcmode === FcMode::FC_SEE ? '(R)' : '(E)'; ?>
                        </td>
                    <?php endif; ?>
                    <td>
                        <?= $this->AspitFood->select('kigyo', [], ['class' => 'width-full', 'multiple' => false]) ?>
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
                        <?= $this->AspitFood->select('tenpo', [], ['class' => 'width-full', 'multiple' => $workUserType === UserType::SHIIRE]) ?>
                        <?= $this->AspitFood->hidden('tenpoName'); ?>
                    </td>
                </tr>
            <?php else: ?>
                <?php
                $aspitSession = $this->getAspitSession();
                $tenpoPkey = str_pad($aspitSession->workComCode(), 8, '0', STR_PAD_LEFT);
                $tenpoPkey .= str_pad($aspitSession->workBrcCode(), 4, '0', STR_PAD_LEFT);
                ?>
                <?= $this->AspitFood->hidden('tenpo', ['id' => 'tenpo', 'value' => h($tenpoPkey)]) ?>
            <?php endif; ?>
            <?php if ($workUserType !== UserType::SHIIRE): ?>
                <tr>
                    <td class="criteria-cell-label-search" id="shiiresakiSearchContainer">
                        仕入先名<?= $this->AspitFood->loupeIcon(); ?>
                        <?php $this->addSearchLayerList('shiiresakiAndDeliveryBumon'); ?>
                    </td>
                    <td>
                        <?= $this->AspitFood->select('shiiresaki', [], ['class' => 'width-full', 'multiple' => false]) ?>
                        <?= $this->AspitFood->hidden('shiiresakiName'); ?>
                    </td>
                </tr>
            <?php endif; ?>
            <?php if (!$isTenpo && $workUserType !== UserType::SHIIRE): ?>
                <tr>
                    <td class="criteria-cell-label">
                        表示単位
                    </td>
                    <td>
                        <?= $this->AspitFood->radio('pageUnit', Tmrc00Define::getPageUnitList(), ['val' => Tmrc00Define::PAGE_UNIT_TENPO]); ?>
                    </td>
                </tr>
            <?php endif; ?>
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
<?php $this->end(); /*▲▲▲ 項目説明レイヤの終了 ▲▲▲*/ ?>

<?php /*▼▼▼ 以降はメインコンテンツ部分 ▼▼▼*/ ?>
<div id="messageContainer" class="display-none">
    <div class="flexbox-center">
        <span id="messageText" class="notice-message"></span>
    </div>
</div>
<div id="resultContainer">
</div>

<?php /*▼▼▼ 画面遷移用フォーム ▼▼▼*/ ?>
<?= $this->AspitFood->formCreate(NULL, ['id' => 'backToPrePageForm', 'type' => 'post', 'url' => $requestData['hidBackUrl']]); ?>
<?= $this->AspitFood->formEnd(); ?>

