<?php
//インポート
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
 * @var int           $maxYear
 * @var int           $minYear
 * @var string        $getsudo
 * @var array         $outputTemplateOptions
 */
?>

<?php $this->start('commandListLeft'); /*▼▼▼ コマンドリスト（左側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（左側）-->
<li id="commandDownload" class="text-button command-button display-none">ダウンロード</li>
<?php $this->end(); /*▲▲▲ コマンドリスト（左側）の終了 ▲▲▲*/ ?>
<?php $this->start('commandListRight'); /*▼▼▼ コマンドリスト（右側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（右側）-->
<li id="commandDownloadHistory" class="text-button command-button display-none">ダウンロード<br>履歴</li>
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

<div class="criteria-none-tab-area">
    <div id="actionResetCriteria" class="reset-criteria-button text-button">
        <?= $this->AspitFood->resetIcon(); ?>入力リセット
    </div>
</div>
<div class="criteria-none-tab">
    <table id="criteriaTable" class="criteria-table">
        <tr>
            <td class="criteria-cell-label">
                <label>出力テンプレート</label>
            </td>
            <td>
                <?= $this->AspitFood->select('outputTemplate', $outputTemplateOptions, ['class' => 'width-full']); ?>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                <label>対象月度</label>
            </td>
            <td>
                <?= $this->AspitFood->nengetsu('targetDate', $minYear, $maxYear, $getsudo, ['getsudo' => 'true']); ?>
            </td>
        </tr>
        <?php if (!$isTenpo): ?>
            <tr>
                <td class="criteria-cell-label-search" id="idTenpoSearch">
                    <label>店舗名<?= $this->AspitFood->loupeIcon(); ?></label>
                    <?php $this->addSearchLayerList('tenpo'); ?>
                </td>
                <td>
                    <?= $this->AspitFood->select('tenpoPkey', [], ['class' => 'width-full', 'multiple' => true, 'size' => '5']); ?>
                </td>
            </tr>
        <?php endif; ?>
        <tr id="tr_menuInfo">
            <td class="criteria-cell-label">
                <label class="description">
                    メニュー情報
                    <input type="hidden" class="id" value="description_menuInfo">
                </label>
            </td>
            <td class="cell-criteria-field">
                <div class="flexbox-flex-start">
                    <?= $this->AspitFood->radio('menuInfo', ['1' => '実績データから取得', '2' => 'メニューマスタから取得'], ['val' => '1']); ?>
                </div>
            </td>
        </tr>
        <tr id="tr_outputOfTurnoverRate">
            <td class="criteria-cell-label">
                <label class="description">
                    回転率出力
                    <input type="hidden" class="id" value="description_outputOfTurnoverRate">
                </label>
            </td>
            <td class="cell-criteria-field">
                <div class="flexbox-flex-start">
                    <?= $this->AspitFood->radio('outputOfTurnoverRate', ['0' => '回転率を出力しない', '1' => '回転率を出力する'], ['val' => '0']); ?>
                </div>
            </td>
        </tr>
    </table>
    <label id="referLimitText"></label>
</div>
<?= $this->AspitFood->formEnd(); ?>
<?php $this->end(); /*▲▲▲ 抽出条件コンテンツの終了 ▲▲▲*/ ?>

<?php $this->start('descriptions'); /*▼▼▼ 項目説明レイヤの開始 ▼▼▼*/ ?>
<div class="layer-description" id="description_menuInfo">
    <div class="flexbox-space-between">
        <div class="title-main">メニュー情報</div>
        <div>
            <div class="layer-closer-description layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <div class="description-text">
        <div class="description-menuInfo-Title">
            帳票の出力基準となるメニュー情報を選択します。
        </div>
        <div class="description-menuInformation-Text1">
            実績データから取得：対象月度の売上実績から帳票を出力します。<br>
            対象月度に売上実績の無いメニューは表示されません。
        </div>
        <div class="description-menuInformation-Text2">
            メニューマスタから取得：対象月度の売上実績と対象月度開始日時点のメニューマスタから帳票を出力します。<br>
            対象月度に売上実績の有る無しに関わらず、メニューが表示されます。
        </div>
    </div>
</div>
<div class="layer-description" id="description_outputOfTurnoverRate">
    <div class="flexbox-space-between">
        <div class="title-main">回転率出力</div>
        <div>
            <div class="layer-closer-description layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <div class="description-text">
        <div class="description-outputOfTurnoverRate-Text1">
            「回転率を出力する」を選択した場合、帳票の時間帯小計行、合計行の下に<br>
            それぞれ時間帯回転率、合計回転率を出力します。
        </div>
        <div class="description-outputOfTurnoverRate-Text2">
            時間帯回転率：（客数の時間帯小計）÷（店舗マスタの席数）<br>
            合計回転率：（客数の日計）÷（店舗マスタの席数）
        </div>
        ※小数第二位を四捨五入します。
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
<?= $this->AspitFood->formCreate(NULL, ['id' => 'downloadForm', 'type' => 'post', 'url' => $this->Url->build(['action' => 'download', '_base' => false])]); ?>
<?= $this->AspitFood->hidden('shoriId', ['val' => '']); ?>
<?= $this->AspitFood->formEnd(); ?>


