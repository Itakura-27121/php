<?php
//インポート

use App\Common\Enum\UserType;
use App\View\AspitFoodView;

/**
 * 「買掛元帳」の検索条件画面のCTPファイル。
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
 * @var array         $settingList
 * @version Rev 19.4.16  No.18_015 軽減税率対応(s-57) 新規作成 by 白水
 * @version Rev 19.6.26  No.18_015 軽減税率対応(s-57) by 松尾
 * @version Rev 23.6.22  V2A9-464 適格請求書事業者管理機能の追加（s-1213） by 吉田
 * @version Rev 24.12.17  V2A9-1010 仕入先営業所毎の消費税計算対応（s-1303） by 吉田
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

<?php $this->start('criteriaContents'); /*▼▼▼ メインコンテンツの開始 ▼▼▼*/ ?>
<?= $this->AspitFood->formCreate(NULL, ['id' => 'searchForm', 'type' => 'post']); ?>

<div class="criteria-none-tab-area">
    <div id="actionResetCriteria" class="reset-criteria-button text-button">
        <?= $this->AspitFood->resetIcon(); ?>入力リセット
    </div>
</div>
<div class="criteria-none-tab">
    <table id="criteriaTable" class="criteria-table">
        <colgroup>
            <col id="criteriaTableCol_1">
            <col id="criteriaTableCol_2">
            <col id="criteriaTableCol_3">
            <col id="criteriaTableCol_4">
        </colgroup>
        <tr>
            <td class="criteria-cell-label" rowspan="2">
                対象日
            </td>
            <td colspan="3">
                <?= $this->AspitFood->radio('targetDateMethod', ['0' => '月度', '1' => '範囲指定'], ['val' => '0']); ?>
            </td>
        </tr>
        <tr>
            <td class="cell-criteria-field" colspan="3">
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
        <?php if (!$isTenpo): ?>
            <tr>
                <td class="criteria-cell-label-search" id="idShiiresakiSearch">
                    <label>仕入先名<?= $this->AspitFood->loupeIcon(); ?></label>
                    <?php $this->addSearchLayerList('shiiresaki'); ?>
                </td>
                <td>
                    <?= $this->AspitFood->select('shiiresaki', [], ['class' => 'width-full', 'multiple' => true, 'size' => '5']); ?>
                    <?= $this->AspitFood->hidden('shiiresakiFirstSelected', ['val' => '', 'id' => 'shiiresakiFirstSelected']); ?>
                </td>
                <td class="criteria-cell-label-search" id="idTenpoSearch">
                    <label>店舗名<?= $this->AspitFood->loupeIcon(); ?></label>
                    <?php $this->addSearchLayerList('tenpo'); ?>
                </td>
                <td>
                    <?= $this->AspitFood->select('tenpo', [], ['class' => 'width-full', 'multiple' => true, 'size' => '5']); ?>
                    <?= $this->AspitFood->hidden('tenpoFirstSelected', ['val' => '', 'id' => 'tenpoFirstSelected']); ?>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label-search" id="idGyotaiSearch">
                    <label>業態名<?= $this->AspitFood->loupeIcon(); ?></label>
                    <?php $this->addSearchLayerList('gyotai'); ?>
                </td>
                <td>
                    <?= $this->AspitFood->select('gyotai', [], ['class' => 'width-full', 'multiple' => true, 'size' => '5']); ?>
                    <?= $this->AspitFood->hidden('gyotaiFirstSelected', ['val' => '', 'id' => 'gyotaiFirstSelected']); ?>
                </td>
                <td class="criteria-cell-label-search" id="idChikuSearch">
                    <label>地区名<?= $this->AspitFood->loupeIcon(); ?></label>
                    <?php $this->addSearchLayerList('chiku'); ?>
                </td>
                <td>
                    <?= $this->AspitFood->select('chiku', [], ['class' => 'width-full', 'multiple' => true, 'size' => '5']); ?>
                    <?= $this->AspitFood->hidden('chikuFirstSelected', ['val' => '', 'id' => 'chikuFirstSelected']); ?>
                </td>
            </tr>
        <?php else: ?>
            <tr>
                <td class="criteria-cell-label-search" id="idShiiresakiSearch">
                    <label>仕入先名<?= $this->AspitFood->loupeIcon(); ?></label>
                    <?php $this->addSearchLayerList('shiiresaki'); ?>
                </td>
                <td colspan="3">
                    <?= $this->AspitFood->select('shiiresaki', [], ['class' => 'width-full', 'multiple' => true, 'size' => '5']); ?>
                    <?= $this->AspitFood->hidden('shiiresakiFirstSelected', ['val' => '', 'id' => 'shiiresakiFirstSelected']); ?>
                </td>
            </tr>
        <?php endif; ?>
        <tr>
            <td class="criteria-cell-label table-cell-center" colspan="4">
                出力内容設定
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label description">
                明細出力内容
                <input type="hidden" class="id" value="description_meisaiOutputContents">
            </td>
            <td colspan="3">
                <?php
                if ($isTenpo) {
                    $meisaiOutputContentsMethodList = ['2' => '部門合計', '3' => '仕入先合計', '8' => '営業所合計', '6' => '科目合計', '4' => '伝票合計（店舗部門順）', '9' => '伝票合計（仕入先営業所順）', '5' => '伝票明細（店舗部門順）', '10' => '伝票明細（仕入先営業所順）'];
                } else {
                    $meisaiOutputContentsMethodList = ['1' => '店舗合計', '2' => '部門合計', '3' => '仕入先合計', '7' => '仕入先合計（適格請求書事業者表示有）', '8' => '営業所合計', '6' => '科目合計', '4' => '伝票合計（店舗部門順）', '9' => '伝票合計（仕入先営業所順）', '5' => '伝票明細（店舗部門順）', '10' => '伝票明細（仕入先営業所順）'];
                }
                ?>
                <?= $this->AspitFood->radio('meisaiOutputContentsMethod', $meisaiOutputContentsMethodList, ['val' => $isTenpo ? '2' : '1']) ?>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label description">
                小計表示
                <input type="hidden" class="id" value="description_subtotal">
            </td>
            <td colspan="3">
                <?php if ($this->getAspitSession()->workUserType() !== UserType::TENPO): ?>
                    <label>
                        <?= $this->AspitFood->checkbox('subtotalGyotaiCheckBox', ['checked' => '0', 'id' => 'subtotalGyotaiCheckBox']) ?>
                        業態小計
                    </label>
                    <label>
                        <?= $this->AspitFood->checkbox('subtotalChikuCheckBox', ['checked' => '0', 'id' => 'subtotalChikuCheckBox']) ?>
                        地区小計
                    </label>
                    <label>
                        <?= $this->AspitFood->checkbox('subtotalTenpoCheckBox', ['checked' => '0', 'id' => 'subtotalTenpoCheckBox']) ?>
                        店舗小計
                    </label>
                <?php endif; ?>
                <label>
                    <?= $this->AspitFood->checkbox('subtotalBumonCheckBox', ['checked' => '0', 'id' => 'subtotalBumonCheckBox']) ?>
                    部門小計
                </label>
                <label>
                    <?= $this->AspitFood->checkbox('subtotalEigyoushoCheckBox', ['checked' => '0', 'id' => 'subtotalEigyoushoCheckBox']) ?>
                    営業所小計
                </label>
                <label>
                    <?= $this->AspitFood->checkbox('subtotalKamokuCheckBox', ['checked' => '0', 'id' => 'subtotalKamokuCheckBox']) ?>
                    科目小計
                </label>
                <label>
                    <?= $this->AspitFood->checkbox('subtotalDenpyoCheckBox', ['checked' => '0', 'id' => 'subtotalDenpyoCheckBox']) ?>
                    伝票小計
                </label>
            </td>
        </tr>
        <?php if ((!$isTenpo) && ($settingList['existUseTenpoTanka'] === '1')): ?>
            <tr>
                <td class="criteria-cell-label">
                    金額表示
                </td>
                <td colspan="3">
                    <?php
                    $kingakuDisplayKubunOptions = [
                        '0' => '本部金額',
                        '1' => '店舗金額',
                    ];
                    ?>
                    <?= $this->Form->radio('kingakuDisplayKubun', $kingakuDisplayKubunOptions, ['val' => '0']); ?>
                </td>
            </tr>
        <?php else: ?>
            <?= $this->AspitFood->hidden('kingakuDisplayKubun', ['value' => $isTenpo ? '1' : '0']) ?>
        <?php endif; ?>
    </table>
    <?php if (!$isTenpo): ?>
        <div id="descriptionDiv">
            ※店舗選択時は、支払金額・残高金額は表示されません
        </div>
    <?php endif; ?>
</div>
<?= $this->AspitFood->formEnd(); ?>
<?php $this->end(); /*▲▲▲ メインコンテンツの終了 ▲▲▲*/ ?>

<?php $this->start('descriptions'); /*▼▼▼ 項目説明レイヤの開始 ▼▼▼*/ ?>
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
        <?php if (!$isTenpo): ?>
            <div>
                ・店舗合計<br>
                　・・・　店舗単位の合計金額を一覧表示したい場合に選択してください。<br>
            </div>
        <?php endif; ?>
        <div class="line-space">
            ・部門合計<br>
            　・・・　部門単位の合計金額を一覧表示したい場合に選択してください。<br>
        </div>
        <div class="line-space">
            ・仕入先合計<br>
            　・・・　仕入先単位の合計金額を一覧表示したい場合に選択してください。<br>
        </div>
        <?php if (!$isTenpo): ?>
            <div class="line-space">
                ・仕入先合計（適格請求書事業者表示有）<br>
                　・・・　仕入先単位の合計金額および適格請求書発行事業者登録番号を表示したい場合に選択してください。<br>
            </div>
        <?php endif; ?>
        <div class="line-space">
            ・営業所合計<br>
            　・・・　営業所単位の合計金額を一覧表示したい場合に選択してください。<br>
        </div>
        <div class="line-space">
            ・科目合計<br>
            　・・・　科目単位の合計金額を一覧表示したい場合に選択してください。<br>
        </div>
        <div class="line-space">
            ・伝票合計(店舗部門順)<br>
            　・・・　伝票の合計金額を一覧で表示したい場合に選択してください。<br>
            　　　　 伝票の並び順は店舗CD、部門CD順となります。<br>
        </div>
        <div class="line-space">
            ・伝票合計(仕入先営業所順) <br>
            　・・・　伝票の合計金額を一覧で表示したい場合に選択してください。<br>
            　　　　 伝票の並び順は仕入先営業所CD順となります。<br>
        </div>
        <div class="line-space">
            ・伝票明細(店舗部門順)<br>
            　・・・　伝票の明細を一覧で表示します。<br>
            　　　　 伝票の並び順は店舗CD、部門CD順となります。<br>
        </div>
        <div class="line-space">
            ・伝票明細(仕入先営業所順)<br>
            　・・・　伝票の明細を一覧で表示します。<br>
            　　　　 伝票の並び順は仕入先営業所CD順となります。<br>
        </div>
    </div>
</div>
<div class="layer-description" id="description_subtotal">
    <div class="flexbox-space-between">
        <div class="title-main">「小計表示」の説明</div>
        <div>
            <div class="layer-closer-description layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <div class="description-text">
        <div>
            ・業態小計<br>
            　・・・　各業態ごとの小計を表示します。（業態と地区小計は併用できません）<br>
        </div>
        <div class="line-space">
            ・地区小計<br>
            　・・・　各地区ごとの小計を表示します。（業態と地区小計は併用できません）<br>
        </div>
        <div class="line-space">
            ・店舗小計<br>
            　・・・　各店舗ごとの小計を表示します。<br>
        </div>
        <div class="line-space">
            ・部門小計<br>
            　・・・　各部門ごとの小計を表示します。<br>
        </div>
        <div class="line-space">
            ・営業所小計<br>
            　・・・　各営業所ごとの小計を表示します。<br>
        </div>
        <div class="line-space">
            ・科目小計<br>
            　・・・　各科目ごとの小計を表示します。<br>
        </div>
        <div class="line-space">
            ・伝票小計<br>
            　・・・　伝票ごとの小計を表示します。 <br>
        </div>
    </div>
</div>

<?php $this->end(); /*▲▲▲ 項目説明レイヤの終了 ▲▲▲*/ ?>

<?php /*▼▼▼ 以降は枠外に出力されるＨＴＭＬ・<form>の出力など ▼▼▼*/ ?>

<div id="messageThinContainer" class="display-none">
    <div class="flexbox-center">
        <span id="messageText" class="notice-message"></span>
    </div>
</div>
