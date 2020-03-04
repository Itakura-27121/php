<?php
//インポート
use App\Common\Enum\Food\CodeMethod;
use App\Common\Enum\Food\NameMethod;
use App\Common\Enum\PageLimit;
use App\View\AspitFoodView;

/**
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・BaseAspitFoodControllerで設定したView変数
 * @var string        $urlOfBackToMenu
 * @var string        $mainTitle
 * @var string        $subTitle
 * @var string        $module
 * @var bool          $isPopup
 * @var string        $fcmode
 * @var string        $tenpoKubun
 * @var string        $baseDate
 * @var bool          $isAspit
 * @var bool          $isTenpo
 * ・コントローラーで設定したView変数
 * @var mixed[]       $searchFormData
 *
 * @version Rev 20.1.24 No.19_017 警告機能追加(s-939、s-1006) by 藤本
 */
?>

<?php $this->start('commandListLeft'); /*▼▼▼ コマンドリスト（左側）の開始 ▼▼▼*/ ?>
    <!--コマンドリスト（左側）-->
    <li id="commandWarning" class="text-button command-button">警告設定</li>
    <li id="commandWarningSetting" class="text-button command-button">警告<br>パターン<br>設定</li>
    <li id="commandWarningSelect" class="text-button command-button">警告<br>パターン<br>選択</li>
<?php $this->end(); /*▲▲▲ コマンドリスト（左側）の終了 ▲▲▲*/ ?>

<?php $this->start('commandListRight'); /*▼▼▼ コマンドリスト（右側）の開始 ▼▼▼*/ ?>
    <!--コマンドリスト（右側）-->
    <li id="commandUpdate" class="text-button command-button command-important display-none">更新</li>
<?php if ($isPopup): ?>
    <li id="commandWindowClose" class="text-button command-button">閉じる</li>
<?php elseif ($urlOfBackToMenu): ?>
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
    <table id="criteriaTable" class="criteria-table">
        <tr>
            <td class="criteria-cell-label">
                <label>表示件数</label>
            </td>
            <td class="cell-criteria-field">
                <?= $this->AspitFood->numberselect('pageLimit', PageLimit::getValueList(), ['val' => h($searchFormData['pageLimit'])]); ?>
                件
            </td>
        </tr>
        <?php if ($fcmode === "1") { ?>
            <tr>
                <td class="criteria-cell-label">
                    <label>企業(R)</label>
                </td>
                <td class="cell-criteria-field">
                    <select name="selectedKigyoCode" id="kigyoPkey" class="width-full"></select>
                </td>
            </tr>
        <?php } else { ?>
            <tr>
                <td class="criteria-cell-label">
                    <label>業態名</label>
                </td>
                <td class="cell-criteria-field">
                    <select name="gyotaiCode" id="gyotaiPkey" class="width-full"></select>
                </td>
            </tr>
        <?php } // end if ?>
        <tr>
            <td class="criteria-cell-label">
                <label class="">
                    店舗コード
                </label>
            </td>
            <td>
                <div class="flexbox-flex-start">
                    <div id="tenpoCodeRangeArea">
                        <?= $this->AspitFood->text('tenpoCodeFrom', 4, ['class' => 'numeric-4']); ?>
                        ～
                        <?= $this->AspitFood->text('tenpoCodeTo', 4, ['class' => 'numeric-4']); ?>
                    </div>
                    <div id="tenpoCodeMethodArea">
                        <?= $this->AspitFood->radio('tenpoCodeMethod', CodeMethod::getLimitedList(), ['val' => CodeMethod::VALUE]); ?>
                    </div>
                </div>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                <label class="">
                    店舗名
                </label>
            </td>
            <td>
                <div class="flexbox-flex-start">
                    <div id="tenpoNameArea">
                        <?= $this->AspitFood->text('tenpoName', 50, ['class' => '']); ?>
                    </div>
                    <div id="tenpoCodeMethodArea">
                        <?= $this->AspitFood->radio('tenpoNameMethod', NameMethod::getList(), ['val' => NameMethod::FUZZY_SEARCH]); ?>
                    </div>
                </div>
            </td>
        </tr>
    </table>
    <input type="hidden" name="fcMode" value="<?= h($fcmode) ?>">
    <input type="hidden" name="baseDate" value="<?= h($baseDate) ?>">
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

<?php $this->start('descriptions'); /*▼▼▼ 項目説明レイヤの開始 ▼▼▼*/ ?>
    <div class="layer-description" id="description_warningDetailPatternSelect">
        <div class="flexbox-space-between">
            <div class="title-main">「警告詳細パターン選択」の説明</div>
            <div>
                <div class="layer-closer-description layer-close-button text-button">
                    閉じる
                </div>
            </div>
        </div>
        <div class="description-text">
            警告詳細パターンを指定します。<br/>
            警告詳細設定にて登録したパターンが表示されます。<br/>
            <br/>
            FC店舗では、FCジー企業にて「管理対象店舗の設定をこの基本マスタに準拠する」<br/>
            が設定されている場合、リンクが表示されます。<br/>
            リンククリックにて詳細内容を確認することができます。<br/>
            設定情報がない場合は、空表示されます。<br/>
        </div>
    </div>
<?php $this->end(); /*▲▲▲ 項目説明レイヤの終了 ▲▲▲*/ ?>

<?= $this->AspitFood->formCreate(NULL, ['id' => 'movePageForm', 'type' => 'post']); ?>
    <input type="hidden" name="fcmode" value="<?= h($fcmode) ?>">
<?= $this->AspitFood->formEnd(); ?>

<?php /* FC店舗設定の警告詳細パターン名リンク押下時に必要なためTmfl31のjsとcssを読み込む */ ?>
<?php echo $this->Html->css($this->createCssPath("Food/Master/Tmfl31.css", $this->get('revision'))); ?>
<?php echo $this->Html->script($this->createJsPath("Food/Master/Tmfl31.js", $this->get('revision'))); ?>