<?php
//インポート
use App\View\AspitFoodView;

/**
 * 「買掛元帳（FC）」の検索条件画面のCTPファイル。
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
 * @var int           $minYear
 * @var int           $maxYear
 * @version Rev 19.4.16  No.18_015 軽減税率対応(s-57) 新規作成 by 白水
 * @version Rev 19.6.26  No.18_015 軽減税率対応(s-57) by 松尾
 */
?>

<?php $this->start('commandListLeft'); /*▼▼▼ コマンドリスト（左側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（左側）-->
<li id="commandPreview" class="text-button command-button display-none">プレビュー</li>

<?php $this->end(); /*▲▲▲ コマンドリスト（左側）の終了 ▲▲▲*/ ?>

<?php $this->start('commandListRight'); /*▼▼▼ コマンドリスト（右側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（右側）-->
<li id="commandLoadHistoryLayer" class="text-button command-button display-none">出力履歴</li>
<li id="commandConfigurePdf" class="text-button command-button display-none">帳票設定</li>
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
    <table id="criteriaTable" class="criteria-table">
        <tr>
            <td class="criteria-cell-label" rowspan="2">
                対象日
            </td>
            <td>
                <?= $this->AspitFood->radio('targetDateMethod', ['0' => '月度', '1' => '範囲指定'], ['val' => '0']); ?>
            </td>
        </tr>

        <tr>
            <td class="cell-criteria-field">
                <div id="targetGetsudo">
                    <?= $this->AspitFood->nengetsu('targetGetsudo', $minYear, $maxYear, $searchFormData['targetGetsudo'], ['getsudo' => true]); ?>
                </div>
                <div id="targetDateFromTo" class="display-none">
                    <?= $this->AspitFood->nengappi('targetDateFrom', $minYear, $maxYear,
                        h($searchFormData['targetDateFrom']), ['unlimitedYear' => $isAspit]); ?>
                    ～
                    <?= $this->AspitFood->nengappi('targetDateTo', $minYear, $maxYear,
                        h($searchFormData['targetDateTo']), ['unlimitedYear' => $isAspit]); ?>
                </div>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                企業名
            </td>
            <td>
                <?= $this->AspitFood->select('kigyo', [], ['class' => 'width-full']); ?>
                <?= $this->AspitFood->hidden('kigyoFirstSelected', ['val' => '', 'id' => 'kigyoFirstSelected']); ?>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                仕入先名
            </td>
            <td>
                <?= $this->AspitFood->select('shiiresaki', [], ['class' => 'width-full', 'multiple' => true, 'size' => '5']); ?>
                <?= $this->AspitFood->hidden('shiiresakiFirstSelected', ['val' => '', 'id' => 'shiiresakiFirstSelected']); ?>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label description">
                明細出力内容
                <input type="hidden" class="id" value="description_meisaiOutputContents">
            </td>
            <td>
                <?= $this->AspitFood->radio('meisaiOutputContentsMethod', ['4' => '伝票合計', '5' => '伝票明細'], ['val' => $searchFormData['meisaiOutputContentsMethod']]) ?>
            </td>
        </tr>
    </table>
</div>
<?= $this->AspitFood->formEnd(); ?>
<?php $this->end(); /*▲▲▲ 抽出条件コンテンツの終了 ▲▲▲*/ ?>

<?php $this->start('descriptions'); /*▼▼▼ 項目説明レイヤの開始 ▼▼▼*/ ?>
<?php
/* TODO: 項目説明レイヤが必要な場合だけ実装してください。不要ならば削除してください。
 * 項目説明レイヤはエレメントを下記のように「$this->element('名称')」で取り込むか、直接HTMLを書きます。
 * 画面固有の場合は直接HTMLを書いてください。
 * 複数のプログラムで共通の場合はエレメントを使用します。
 * TODO: エレメント使用は共通部品扱いとなります。Slackなどを通じて共通部品チームに確認を取ってください。
 * エレメント取り込みの場合は省略することもできます。
 * 省略した場合は、最初の押下時にAjaxで読み込みます。
 */
?>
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
        <div>帳票の出力内容です。</div>
        <div>
            ・伝票合計<br>
            　・・・　伝票の合計金額を一覧で表示したい場合に選択してください。<br>
        </div>
        <div class="line-space">
            ・伝票明細<br>
            　・・・　伝票の明細を一覧で表示します。<br>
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


<?= $this->AspitFood->formCreate(NULL, ['id' => 'downloadFileForm', 'type' => 'post', 'url' => $this->Url->build(['action' => 'downloadFile', '_base' => false])]); ?>
<?= $this->AspitFood->hidden('sourceType', ['val' => '']); ?>
<?= $this->AspitFood->hidden('shoriId', ['val' => '']); ?>
<?= $this->AspitFood->formEnd(); ?>
