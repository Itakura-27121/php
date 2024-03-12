<?php
//インポート
use App\Common\Enum\Food\CodeMethod;
use App\Common\Enum\UserType;
use App\View\AspitFoodView;

/**
 * 「メニュー別商品情報」の検索条件画面のCTPファイル。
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
 * @var array         $settingList
 * @var array         $searchFormData
 * @version  Rev 23.9.25  V2A9-98 食の安心情報サービス リニューアル 新規作成 by 村山
 */
?>

<?php $this->start('commandListLeft'); /*▼▼▼ コマンドリスト（左側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（左側）-->

<?php $this->end(); /*▲▲▲ コマンドリスト（左側）の終了 ▲▲▲*/ ?>

<?php $this->start('commandListRight'); /*▼▼▼ コマンドリスト（右側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（右側）-->
<li id="commandKickExeDownload_excel" class="text-button command-button display-none">Excel<br>出力</li>
<li id="commandKickExeDownload_csv" class="text-button command-button display-none">CSV<br>出力</li>
<li id="commandLoadHistoryLayer" class="text-button command-button display-none">出力履歴</li>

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
</div>
<?php $this->end(); /*▲▲▲ タイトルコンテンツの終了 ▲▲▲*/ ?>

<?php $this->start('criteriaContents'); /*▼▼▼ メインコンテンツの開始 ▼▼▼*/ ?>
<!--メインコンテンツ-->
<div id="messageThinContainer" class="display-none">
    <div class="flexbox-center">
        <span id="messageText" class="notice-message"></span>
    </div>
</div>

<?= $this->AspitFood->formCreate(NULL, ['id' => 'searchForm', 'type' => 'post']); ?>

<div class="criteria-none-tab-area">
    <div id="actionResetCriteria" class="reset-criteria-button text-button">
        <?= $this->AspitFood->resetIcon(); ?>入力リセット
    </div>
</div>
<div class="criteria-none-tab">
    <table id="criteriaTable" class="criteria-table">
        <tr>
            <td colspan="4" class="criteria-cell-label text-center">
                メニュー情報
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                <span>
                    表示単位
                </span>
            </td>
            <td>
                <?= $this->AspitFood->radio('displayUnit',
                    [1 => '業態', 2 => '店舗'],
                    ['val' => h($searchFormData['displayUnit'])]); ?>
            </td>
            <td class="criteria-cell-label">
                <span>
                    基準日
                </span>
            </td>
            <td>
                <?= $this->AspitFood->nengappi('baseDate', h($searchFormData['minYear']), h($searchFormData['maxYear']),
                    h($searchFormData['baseDate']), ['prependBlank' => false, 'unlimitedYear' => $isAspit]); ?>
            </td>
        </tr>
        <tr>
            <?php if ($this->getAspitSession()->workUserType() === UserType::HONBU):?>
                <td id="gyotaiLabel" class="criteria-cell-label-search display-none">
                    <label>業態名<?= $this->AspitFood->loupeIcon(); ?></label>
                    <?php $this->addSearchLayerList('gyotai'); ?>
                </td>
                <td id="gyotaiSelect" colspan="3" class="display-none">
                    <?= $this->AspitFood->select('gyotai', [], ['class' => 'width-full', 'multiple' => false, 'value' => 0]) ?>
                </td>
                <td id="tenpoLabel" class="criteria-cell-label-search display-none">
                    <label>店舗名<?= $this->AspitFood->loupeIcon(); ?></label>
                    <?php $this->addSearchLayerList('tenpo'); ?>
                </td>
                <td id="tenpoSelect" colspan="3" class="display-none">
                    <?= $this->AspitFood->select('tenpo', [], ['class' => 'width-full', 'multiple' => false, 'value' => 0]) ?>
                </td>
            <?php else:?>
                <td id="gyotaiLabel" class="criteria-cell-label display-none">
                    <label>業態名</label>
                </td>
                <td id="gyotaiSelect" colspan="3" class="display-none">
                    <?=h($searchFormData['gyotaiName'])?>
                    <?= $this->AspitFood->hidden('gyotaiName', ['value' => $searchFormData['gyotaiName']]); ?>
                    <?= $this->AspitFood->hidden('gyotai', ['value' => $searchFormData['gyotaiCode']]); ?>
                </td>
                <td id="tenpoLabel" class="criteria-cell-label display-none">
                    <label>店舗名</label>
                </td>
                <td id="tenpoSelect" colspan="3" class="display-none">
                    <?=h($this->getAspitSession()->workBrcName())?>
                    <?= $this->AspitFood->hidden('tenpoName', ['value' => $this->getAspitSession()->workBrcName()]); ?>
                    <?= $this->AspitFood->hidden('tenpo', ['value' => $this->getAspitSession()->workBrcCode()]); ?>
                </td>
            <?php endif;?>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                メニューグループ
            </td>
            <td>
                <?= $this->AspitFood->select('menuGroup', $settingList['menuGroupList']
                    , ['class' => 'width-full', 'multiple' => true, 'value' => h($searchFormData['menuGroup'])]) ?>
            </td>
            <td class="criteria-cell-label">
                メニュー部門
            </td>
            <td>
                <?= $this->AspitFood->select('menuBumon', []
                    , ['class' => 'width-full', 'multiple' => true, 'value' => 0]) ?>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                メニュー分類1
            </td>
            <td>
                <?= $this->AspitFood->select('menuCategory_1', $settingList['menuCategoryList_1']
                    , ['class' => 'width-full', 'multiple' => true, 'value' => 0]) ?>
            </td>
            <td class="criteria-cell-label">
                メニュー分類2
            </td>
            <td>
                <?= $this->AspitFood->select('menuCategory_2', $settingList['menuCategoryList_2']
                    , ['class' => 'width-full', 'multiple' => true, 'value' => 0]) ?>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                メニューコード
            </td>
            <td colspan="3">
                <div class="flexbox-flex-start">
                    <div id="menuCodeRangeArea">
                        <?= $this->AspitFood->text('menuCodeFrom', 14, []); ?>
                        ～
                        <?= $this->AspitFood->text('menuCodeTo', 14, []); ?>
                    </div>
                    <div id="menuCodeListArea" class="display-none">
                        <?= $this->AspitFood->textarea('menuCodeList', 5, []); ?>
                    </div>
                    <div id="menuCodeMethodArea">
                        <?= $this->AspitFood->radio('menuCodeMethod', CodeMethod::getList(),
                            ['val' => h($searchFormData['menuCodeMethod'])]); ?>
                    </div>
                </div>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                <span>メニュー名称</span>
            </td>
            <td colspan="3">
                <div id="menuNameArea">
                    <?= $this->AspitFood->text('menuName', 50); ?>
                    <?= $this->AspitFood->radio('menuNameCondition', $settingList['containList']
                        , ['val' => h($searchFormData['menuNameCondition'])]); ?>
                </div>
            </td>
        </tr>
        <tr>
            <td colspan="4" class="criteria-cell-label text-center">
                商品情報
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                <span>商品名称</span>
            </td>
            <td colspan="3">
                <div id="shohinNameArea">
                    <?= $this->AspitFood->text('shohinName', 120); ?>
                    <?= $this->AspitFood->radio('shohinNameCondition', $settingList['containList']
                        , ['val' => h($searchFormData['shohinNameCondition'])]); ?>
                </div>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label-search" id="makerSearch">
                メーカー名<?= $this->AspitFood->loupeIcon(); ?>
            </td>
            <td>
                <div id="makerNameArea" class="sf-maker-name-area"></div>
            </td>
            <td class="criteria-cell-label-search" id="jicfsSearch">
                JICFSカテゴリ<?= $this->AspitFood->loupeIcon(); ?>
            </td>
            <td>
                <div id="jicfsArea" class="sf-jicfs-area"></div>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">原産国</td>
            <td colspan="3">
                <?= $this->AspitFood->select('gensankokuSelect', $settingList['countryList'],
                    ['multiple' => false, 'val' => h($searchFormData['gensankokuSelect'])]) ?>
                <div id="gensankokuArea">
                    ＊
                    <?= $this->AspitFood->text('gensankokuInput', 200); ?> ＊
                    <label>
                        <?= $this->AspitFood->checkbox('gensankokuNotIncluded', []); ?>
                        含まない
                    </label>
                </div>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">原材料</td>
            <td colspan="3">
                <div id="genzairyoArea">
                    <?= $this->AspitFood->text('genzairyo', 200); ?>
                    <?= $this->AspitFood->radio('genzairyoCondition', [0 => '全て含む', 1 => 'いずれかを含む']
                        , ['val' => h($searchFormData['genzairyoCondition'])]); ?>
                </div>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">原材料原産地</td>
            <td colspan="3">
                <div id="genzairyoGensanchiArea">
                    <?= $this->AspitFood->text('genzairyoGensanchi', 200); ?>
                    <?= $this->AspitFood->radio('genzairyoGensanchiCondition', $settingList['containList']
                        , ['val' => h($searchFormData['genzairyoGensanchiCondition'])]); ?>
                </div>
            </td>
        </tr>
        <tr>
            <td  class="criteria-cell-label">
                主原料の遺伝子組換
            </td>
            <td colspan="3">
                <?= $this->AspitFood->select('geneticRecombination', $settingList['geneticRecombinationList'],
                    ['class' => 'selectList', 'multiple' => false, 'val' => h($searchFormData['geneticRecombination'])]) ?>
            </td>
        </tr>
        <tr>
            <td class="criteria-group-header" colspan="4">
                <div id="allergen_header">
                    <label>≪アレルゲン情報の絞込条件≫</label>
                    <span id="toggleIcons_allergen" class="image-button"><?= $this->AspitFood->toggleIcons('allergen'); ?></span>
                </div>
            </td>
        </tr>
        <tr class="allergenContents">
            <td rowspan="2" class="criteria-cell-label">
                アレルゲン情報
            </td>
            <td colspan="3">
                <?= $this->AspitFood->select('allergenSelect', $settingList['allergenKubunList'],
                    ['multiple' => false, 'val' => h($searchFormData['allergenSelect']), 'class' => 'selectList']) ?>
                <label>
                    <?= $this->AspitFood->checkbox('allergenIncluded', ['disabled' => true]); ?>
                    アレルゲンコンタミ注意喚起を含む
                </label>
            </td>
        </tr>
        <tr>
            <td colspan="3" class="allergenContents">
                <div id="selectAll_allergen" class="text-button input-button normal-color-button">全選択</div>
                <div id="removeAll_allergen" class="text-button input-button normal-color-button">全選択解除</div>
                <?php $count = 0;?>
                <?php foreach ($settingList['allergenList'] as $name):?>
                    <?php if ($count % 5 === 0):?><br><?php endif;?>
                    <label class="nameLabel">
                        <?= $this->AspitFood->checkbox('allergenName[]', ['class' => 'allergenCheckBox', 'value' => $name]); ?>
                        <?= h($name);?>
                    </label>
                    <?php $count++; ?>
                <?php endforeach; ?>
            </td>
        </tr>
        <tr>
            <td colspan="4" class="criteria-cell-label text-center">
                出力情報
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                出力パターン
            </td>
            <td>
                <?= $this->AspitFood->select('outputPattern', $settingList['outputPattern'], ['class' => 'width-full', 'multiple' => false]) ?>
            </td>
            <td class="criteria-cell-label">
                レシピ展開
            </td>
            <td>
                <?= $this->AspitFood->radio('recipeDeployment',
                    [2 => '全て', 1 => '2階層', 0 => '1階層', 3 => 'メニューのみ'],
                    ['val' => h($searchFormData['recipeDeployment'])]); ?>
            </td>
        </tr>
    </table>
</div>
<?= $this->AspitFood->formEnd(); ?>
<?php $this->end(); /*▲▲▲ メインコンテンツの終了 ▲▲▲*/ ?>
<?php /*▼▼▼ 以降は枠外に出力されるＨＴＭＬ・<form>の出力など ▼▼▼*/ ?>
<?php /* メーカー検索レイヤ、JICFSカテゴリ選択レイヤの追加 */ ?>
<?php $this->addModuleJsList('Safety', 'SearchLayer'); ?>
<?= $this->Form->create(null, ['id' => 'formMakerSearchLayer', 'url' => '/food/api/sf-maker-search-layer/index', 'type' => 'post']); ?>
<?= $this->Form->end(); ?>
<?= $this->Form->create(null, ['id' => 'formJicfsSearchLayer', 'url' => '/food/api/sf-jicfs-search-layer/index', 'type' => 'post']); ?>
<?= $this->Form->end(); ?>
<?php /* ▼▼▼ ダウンロード用フォーム ▼▼▼ */ ?>
<?= $this->Form->create(NULL, ['id' => 'downloadFileForm', 'type' => 'post', 'url' => $this->Url->build(['action' => 'downloadFile', '_base' => false])]); ?>
<?= $this->AspitFood->hidden("sourceType", ["value" => ""]) ?>
<?= $this->AspitFood->hidden("shoriId", ["value" => ""]) ?>
<?= $this->Form->end(); ?>
<?php /* ▲▲▲ ダウンロード用フォーム ▲▲▲ */ ?>
