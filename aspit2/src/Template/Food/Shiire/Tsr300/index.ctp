<?php
//インポート
use App\Common\Enum\UserType;
use App\View\AspitFoodView;

/**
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
 * @var mixed[]       $searchFormData
 * @var int           $minYear
 * @var int           $maxYear
 * @version  Rev 19.10.25  No.19_035 検索条件のラベル部の押下時に各セレクトボックスの押下イベントが連動で走ってしまう不具合の修正 by 小川
 * @version  Rev 23.5.16  V2A9-488トーホー様買掛システム（1次フェーズ）（s-1190） by 中間
 */

?>

<?php $this->start('commandListLeft'); /*▼▼▼ コマンドリスト（左側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（左側）-->
<li id="commandPreview" class="text-button command-button display-none">プレビュー</li>
<?php $this->end(); /*▲▲▲ コマンドリスト（左側）の終了 ▲▲▲*/ ?>

<?php $this->start('commandListRight'); /*▼▼▼ コマンドリスト（右側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（右側）-->
<li id="commandOutputHistory" class="text-button command-button display-none">出力履歴</li>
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

<?= $this->AspitFood->hidden('selectNouhinBi', ['id' => 'selectNouhinBi', 'value' => '']) ?>
<?= $this->AspitFood->hidden('miShimeFlag', ['id' => 'miShimeFlag', 'value' => '']) ?>
<?= $this->AspitFood->hidden('selectEigyoshoCode', ['id' => 'selectEigyoshoCode', 'value' => '']) ?>
<?= $this->AspitFood->hidden('selectEigyosho', ['id' => 'selectEigyosho', 'value' => '']) ?>
<?= $this->AspitFood->hidden('selectKigyoCode', ['id' => 'selectKigyoCode', 'value' => '']) ?>
<?= $this->AspitFood->hidden('selectKigyo', ['id' => 'selectKigyo', 'value' => '']) ?>
<?= $this->AspitFood->hidden('kigyoCodeList', ['id' => 'kigyoCodeList', 'value' => '']) ?>
<?= $this->AspitFood->hidden('selectTenpoCode', ['id' => 'selectTenpoCode', 'value' => '']) ?>
<?= $this->AspitFood->hidden('selectTenpo', ['id' => 'selectTenpo', 'value' => '']) ?>
<?= $this->AspitFood->hidden('selectBumon', ['id' => 'selectBumon', 'value' => '']) ?>
<?= $this->AspitFood->hidden('selectShiiresakiCode', ['id' => 'selectShiiresakiCode', 'value' => '']) ?>
<?= $this->AspitFood->hidden('selectShiiresaki', ['id' => 'selectShiiresaki', 'value' => '']) ?>

<div class="criteria-none-tab-area">
    <div id="actionResetCriteria" class="reset-criteria-button text-button">
        <?= $this->AspitFood->resetIcon(); ?>入力リセット
    </div>
</div>
<div class="criteria-none-tab">
    <table id="criteriaTable" class="criteria-table">
        <tr>
            <td class="criteria-cell-label">
                <label id="nouhinBiLabel">納品日</label>
            </td>
            <td>
                <div>
                    <?= $this->AspitFood->nengappi('targetDate', $minYear, $maxYear, h($searchFormData['targetDate'])); ?>
                    <?php if ($searchFormData['workUserType'] !== UserType::SHIIRE): ?>
                        <label><?= $this->AspitFood->checkbox('blnDisplayBeforeHacchuShime', ['checked' => '0']) ?>
                            発注締前のデータも表示する</label>
                    <?php endif; ?>
                </div>
            </td>
        </tr>
        <?php if ($searchFormData['workUserType'] === UserType::SHIIRE and $searchFormData['existAllEigyoshoControlFlg']): ?>
            <tr>
                <td class="criteria-cell-label-search" id="idEigyoshoSearch">
                    営業所<?= $this->AspitFood->loupeIcon(); ?>
                    <?php $this->addSearchLayerList('eigyosho'); ?>
                </td>
                <td>
                    <?= $this->AspitFood->select('eigyosho', [], ['class' => 'width-full', 'multiple' => false]); ?>
                </td>
            </tr>
        <?php endif ?>
        <?php if ($searchFormData['workUserType'] === UserType::SHIIRE): ?>
            <tr>
                <td class="criteria-cell-label-search" id="idKigyoSearch">
                    企業名<?= $this->AspitFood->loupeIcon(); ?>
                    <?php $this->addSearchLayerList('kigyo'); ?>
                </td>
                <td>
                    <select name="kigyo" id="kigyoCode" class="width-full">
                        <option>選択なし</option>
                    </select>
                </td>
            </tr>
        <?php endif; ?>
        <?php if ($searchFormData['workUserType'] !== UserType::TENPO): ?>
            <tr>
                <td class="criteria-cell-label-search" id="idTenpoSearch">
                    店舗名<?= $this->AspitFood->loupeIcon(); ?>
                    <?php $this->addSearchLayerList('tenpo'); ?>
                </td>
                <td>
                    <select name="tenpo" id="tenpoCode" class="width-full">
                        <option>選択なし</option>
                    </select>
                </td>
            </tr>
        <?php endif; ?>
        <tr>
            <td class="criteria-cell-label">
                部門名
            </td>
            <td>
                <select name="bumon" id="bumonPkey" class="width-full">
                    <option>選択なし</option>
                </select>
            </td>
        </tr>
        <?php if ($searchFormData['workUserType'] !== UserType::SHIIRE): ?>
            <tr>
                <td class="criteria-cell-label-search" id="idShiiresakiSearch">
                    仕入先名<?= $this->AspitFood->loupeIcon(); ?>
                    <?php $this->addSearchLayerList('shiiresaki'); ?>
                </td>
                <td>
                    <select name="shiiresaki" id="shiiresakiPkey" class="width-full">
                        <option>選択なし</option>
                    </select>
                </td>
            </tr>
        <?php endif; ?>
    </table>
</div>
<?= $this->AspitFood->formEnd(); ?>
<?php $this->end(); /*▲▲▲ 抽出条件コンテンツの終了 ▲▲▲*/ ?>

<?php $this->start('requestAdditionContents'); /*▼▼▼ 要求部追加コンテンツの開始 ▼▼▼*/ ?>
<?php $this->end(); /*▲▲▲ 要求部追加コンテンツの終了 ▲▲▲*/ ?>

<?php /*▼▼▼ 以降はメインコンテンツ部分 ▼▼▼*/ ?>
<div id="messageContainer" class="display-none">
    <div class="flexbox-center">
        <span id="messageText" class="notice-message"></span>
    </div>
</div>
<div id="resultContainer">
</div>
<?= $this->AspitFood->formCreate(NULL, ['id' => 'downloadPdfForm', 'type' => 'post', 'url' => $this->Url->build(['action' => 'downloadPdf', '_base' => false])]); ?>
<?= $this->AspitFood->hidden('fileName', ['val' => '']); ?>
<?= $this->AspitFood->hidden('isFileServer', ['val' => 0]); ?>
<?= $this->AspitFood->formEnd(); ?>
<input type="hidden" id="idUserType" value="<?= h($this->getAspitSession()->workUserType()) ?>">
<input type="hidden" id="idMaxYear" value="<?= h($maxYear) ?>">
<input type="hidden" id="idMinYear" value="<?= h($minYear) ?>">

