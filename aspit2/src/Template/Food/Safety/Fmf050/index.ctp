<?php
//インポート
use App\Common\Enum\Food\CodeMethod;
use App\Common\Enum\PageLimit;
use App\View\AspitFoodView;
use App\Common\Enum\UserType;

/**
 * 「商品データ照会」の検索条件画面のCTPファイル。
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
 * @var string        $workUserType
 * @var array         $settingList
 * @var int           $pageLimit
 * @var array         $requestData
 * @version  Rev 23.8.10  V2A9-98 食の安心情報サービス リニューアル 新規作成 by 村山
 */
//TODO: 各プログラムでは画面設計に合わせて実装してください。
//TODO: 「proto」と言ったサンプルの残骸が残らないようにしてください。
?>

<?php $this->start('commandListLeft'); /*▼▼▼ コマンドリスト（左側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（左側）-->
<?php if ($workUserType !== UserType::MAKER): ?>
    <li id="commandGotoFmf020" class="text-button command-button">新規登録</li>
<?php endif;?>

<?php $this->end(); /*▲▲▲ コマンドリスト（左側）の終了 ▲▲▲*/ ?>

<?php $this->start('commandListRight'); /*▼▼▼ コマンドリスト（右側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（右側）-->
<li id="commandGotoFmf100" class="text-button command-button display-none">商品情報<br>条件設定</li>
<?php if ($workUserType === UserType::HONBU || $workUserType === UserType::SHIIRE): ?>
    <li id="commandOpenWindowFmf051" class="text-button command-button display-none">商品情報<br>登録依頼</li>
<?php endif;?>
<li id="commandKickExeDownload" class="text-button command-button display-none">ダウン<br>ロード</li>
<li id="commandLoadUploadLayer" class="text-button command-button display-none">アップ<br>ロード</li>
<li id="commandLoadHistoryLayer" class="text-button command-button display-none">ダウンロード／<br>アップロード<br>履歴</li>

<li id="commandUpdateRecords" class="text-button command-button command-important display-none">更新</li>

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
    <?php /* TODO: 囲みが必要な場合は、<div class="criteria-group-header">抽出条件</div>のようなヘッダと<div class="criteria-group-content">を追加してください */ ?>
    <table id="criteriaTable" class="criteria-table">
        <tr>
            <td class="criteria-cell-label">
                表示件数
            </td>
            <td class="cell-criteria-field" colspan="3">
                <?= $this->AspitFood->numberselect('pageLimit', PageLimit::getValueList(), ['val' => h($pageLimit)]); ?>
                件
            </td>
        </tr>
        <?php if ($workUserType !== UserType::MAKER): ?>
            <tr>
                <td colspan="4" class="criteria-cell-label text-center">
                    <?= h($workUserType === UserType::SHIIRE ? '仕入先食材情報' : '企業食材情報'); ?>
                </td>
            </tr>
            <?php if ($workUserType === UserType::HONBU || $workUserType === UserType::TENPO): ?>
                <tr>
                    <td id="shiiresakiLabel" class="criteria-cell-label-search">
                        <span>仕入先名称<?= $this->AspitFood->loupeIcon(); ?></span>
                        <?php $this->addSearchLayerList('shiiresaki'); ?>
                    </td>
                    <td>
                        <?= $this->AspitFood->select('shiiresaki', [],
                            ['class' => 'width-full', 'multiple' => false]) ?>
                    </td>
                    <td id="daibunruiLabel" class="criteria-cell-label-search">
                        <span>大分類名称<?= $this->AspitFood->loupeIcon(); ?></span>
                        <?php $this->addSearchLayerList('daibunrui'); ?>
                    </td>
                    <td id="daibunruiContent">
                        <?= $this->AspitFood->select('daibunrui', ['全ての大分類'],
                            ['class' => 'width-full', 'multiple' => false]) ?>
                    </td>
                </tr>
            <?php else: ?>
                <tr>
                    <td id="kigyoLabel" class="criteria-cell-label-search">
                        <span>企業名称<?= $this->AspitFood->loupeIcon(); ?></span>
                        <?php $this->addSearchLayerList('kigyo'); ?>
                    </td>
                    <td colspan="3">
                        <?= $this->AspitFood->select('kigyo', ['全ての企業'],
                            ['class' => 'width-full', 'multiple' => false]) ?>
                    </td>
                </tr>
            <?php endif;?>
            <tr>
                <td class="criteria-cell-label">
                    <?= h($workUserType === UserType::SHIIRE ? '仕入先食材コード' : '企業食材コード'); ?>
                </td>
                <td colspan="3">
                    <?php /* ↓配下の<div>を上手く並べるために"flexbox-flex-start"の<div>を追加しています */ ?>
                    <div class="flexbox-flex-start">
                        <div id="shokuzaiCodeRangeArea">
                            <?= $this->AspitFood->text('shokuzaiCodeFrom', 13, ['class' => 'alphabet']); ?>
                            ～
                            <?= $this->AspitFood->text('shokuzaiCodeTo', 13, ['class' => 'alphabet']); ?>
                        </div>
                        <div id="shokuzaiCodeListArea" class="display-none">
                            <?= $this->AspitFood->textarea('shokuzaiCodeList', 5, ['class' => 'alphabet']); ?>
                        </div>
                        <div id="shokuzaiCodeMethodArea">
                            <?= $this->AspitFood->radio('shokuzaiCodeMethod', CodeMethod::getList(),
                                ['val' => 1]); ?>
                        </div>
                    </div>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    <?= h($workUserType === UserType::SHIIRE ? '仕入先食材名称' : '企業食材名称'); ?>
                </td>
                <td colspan="3">
                    <div id="shokuzaiNameArea">
                        <?= $this->AspitFood->text('shokuzaiName', 50); ?>
                        <?= $this->AspitFood->radio('shokuzaiNameCondition',
                            [0 => '全て含む', 1 => 'いずれかを含む'], ['val' => 0]); ?>
                    </div>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    <span class="description">
                        参照対象
                        <input type="hidden" class="id" value="description_referenceTarget">
                    </span>
                </td>
                <td>
                    <?= $this->AspitFood->radio('referenceTarget',
                        $settingList['referenceTargetList'], ['val' => 0]); ?>
                </td>
                <td id="handlingBaseDate" class="criteria-cell-label">
                    <span class="description">
                        取扱食材基準日
                        <input type="hidden" class="id" value="description_handlingDate">
                    </span>
                </td>
                <td>
                    <?= $this->AspitFood->nengappi('dateBaseDateFrom', $requestData['handlingDateMinYear'], $requestData['handlingDateMaxYear'],
                        '', ['prependBlank' => true, 'unlimitedYear' => $isAspit]); ?>
                    <div id="noSelectHandlingBaseDate" class="text-button input-button normal-color-button">指定無し</div>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    <span class="description">
                        商品関連有無
                        <input type="hidden" class="id" value="description_relationShohinKbn">
                    </span>
                </td>
                <td colspan="3">
                    <?= $this->AspitFood->radio('relationShohinKbn',
                        [0 => '有り', 1 => '無し', 2 => '全て'],
                        ['val' => 2]); ?>
                </td>
            </tr>
            <?php if ($workUserType === UserType::HONBU || $workUserType === UserType::TENPO): ?>
                <tr>
                    <td colspan="4" class="criteria-cell-label text-center">仕入実績</td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">
                        仕入実績期間
                    </td>
                    <td colspan="3">
                        <?= $this->AspitFood->nengappi('dateBaseDateFrom', $requestData['minYear'], $requestData['maxYear'],
                            '', ['prependBlank' => true, 'unlimitedYear' => $isAspit]); ?>
                        ～
                        <?= $this->AspitFood->nengappi('dateBaseDateTo', $requestData['minYear'], $requestData['maxYear'],
                            '', ['prependBlank' => true, 'unlimitedYear' => $isAspit]); ?>
                        <div id="shiireJissekiKubun">
                            <?= $this->AspitFood->radio('shiireKikan',
                                [ 1 => '値指定', 2 => '範囲指定'], ['val' => 2]); ?>
                        </div>
                    </td>
                <?php if ($workUserType === UserType::HONBU): ?>
                    <tr>
                        <td class="criteria-cell-label-search" id="idGyotaiSearch">
                            <label>業態名<?= $this->AspitFood->loupeIcon(); ?></label>
                            <?php $this->addSearchLayerList('gyotai'); ?>
                        </td>
                        <td>
                            <?= $this->AspitFood->select('gyotaiList', ['全ての業態','業態1','業態2','業態3','業態4'], ['class' => 'width-full', 'multiple' => true, 'value' => 0]) ?>
                        </td>
                        <td class="criteria-cell-label-search" id="idChikuSearch">
                            <label>地区名<?= $this->AspitFood->loupeIcon(); ?></label>
                            <?php $this->addSearchLayerList('chiku'); ?>
                        </td>
                        <td>
                            <?= $this->AspitFood->select('chikuList', ['全ての地区','九州','関東','近畿','中国','四国'], ['class' => 'width-full', 'multiple' => true, 'value' => 0]) ?>
                        </td>
                    </tr>
                <?php endif; ?>
                <tr>
                    <?php if ($workUserType === UserType::HONBU): ?>
                        <td class="criteria-cell-label-search" id="idTenpoSearch">
                            <label>店舗名<?= $this->AspitFood->loupeIcon(); ?></label>
                            <?php $this->addSearchLayerList('tenpo'); ?>
                        </td>
                        <td>
                            <?= $this->AspitFood->select('tenpoList', ['全ての店舗','店舗1','店舗2','店舗3','店舗4','店舗5'], ['class' => 'width-full', 'multiple' => true, 'value' => 0]) ?>
                        </td>
                    <?php endif; ?>
                    <td class="criteria-cell-label-search" id="idBumonSearch">
                        <label>部門名<?= $this->AspitFood->loupeIcon(); ?></label>
                        <?php $this->addSearchLayerList('bumon'); ?>
                    </td>
                    <td colspan="<?= h($workUserType === UserType::HONBU ? 1 : 3); ?>">
                        <?= $this->AspitFood->select('bumonList', ['全ての部門','部門1','部門2','部門3','部門4'], ['class' => 'width-full', 'multiple' => true, 'value' => 0]) ?>
                    </td>
                </tr>
            <?php endif; ?>
        <?php endif; ?>
        <tr>
            <td colspan="4" class="criteria-cell-label text-center">商品情報</td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                メーカー<br>プライベートコード
            </td>
            <td colspan="3">
                <?php /* ↓配下の<div>を上手く並べるために"flexbox-flex-start"の<div>を追加しています */ ?>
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
                        <?= $this->AspitFood->radio('makerPrivateCodeMethod2', CodeMethod::getList(),
                            ['val' => 1]); ?>
                    </div>
                </div>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                共通商品コード
            </td>
            <td colspan="3">
                <?php /* ↓配下の<div>を上手く並べるために"flexbox-flex-start"の<div>を追加しています */ ?>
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
                        <?= $this->AspitFood->radio('commonShohinCodeMethod3', CodeMethod::getList(),
                            ['val' => 1]); ?>
                    </div>
                </div>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                <span>商品名称</span>
            </td>
            <td colspan="3">
                <div id="shohinNameArea">
                    <?= $this->AspitFood->text('shohinName', 50); ?>
                    <?= $this->AspitFood->radio('shohinNameCondition',
                        [1 => '全て含む', 2 => 'いずれかを含む', 3 => '含まない'],
                        ['val' => 2]); ?>
                </div>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                <span>規格</span>
            </td>
            <td colspan="3">
                <div id="kikakuArea">
                    <?= $this->AspitFood->text('kikaku', 50); ?>
                    <?= $this->AspitFood->radio('kikakuCondition',
                        [1 => '全て含む', 2 => 'いずれかを含む', 3 => '含まない'],
                        ['val' => 2]); ?>
                </div>
            </td>
        </tr>
        <tr>
            <?php if ($workUserType !== UserType::MAKER): ?>
                <td class="criteria-cell-label-search">
                    <label>メーカー名<?= $this->AspitFood->loupeIcon(); ?></label>
                </td>
                <td>
                    <?= $this->AspitFood->select('makerNameList', [], ['class' => 'width-full', 'multiple' => true, 'value' => 0]) ?>
                </td>
            <?php endif; ?>
            <td class="criteria-cell-label-search">
                <div>
                    <label>JICFSカテゴリ<?= $this->AspitFood->loupeIcon(); ?></label>
                </div>
                <div id="select_relation_button" class="shokuzai-input-button text-button">選択</div>
                <br>
                <div id="delete_relation_button" class="shokuzai-input-button text-button">削除</div>
            </td>
            <td>
                <?= $this->AspitFood->select('JICFSList', [], ['class' => 'width-full', 'multiple' => true]) ?>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">原産国</td>
            <td colspan="3">
                <?= $this->AspitFood->select('gensankokuList', [0 => '全て'] + $settingList['countryList'],
                    ['multiple' => false]) ?>
                <div id="gensankokuArea">
                    ＊
                    <?= $this->AspitFood->text('gensankokuInput', 50); ?> ＊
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
                    <?= $this->AspitFood->text('genzairyo', 50); ?>
                    <?= $this->AspitFood->radio('genzairyoCondition',
                        [1 => '全て含む', 2 => 'いずれかを含む', 3 => '含まない'],
                        ['val' => 2]); ?>
                </div>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">原材料原産地</td>
            <td colspan="3">
                <div id="genzairyoGensanchiArea">
                    <?= $this->AspitFood->text('genzairyoGensanchi', 50); ?>
                    <?= $this->AspitFood->radio('genzairyoGensanchiCondition',
                        [1 => '全て含む', 2 => 'いずれかを含む', 3 => '含まない'],
                        ['val' => 2]); ?>
                </div>
            </td>
        </tr>
        <tr>
            <td  class="criteria-cell-label">
                主原料の遺伝子組換
            </td>
            <td colspan="3">
                <?= $this->AspitFood->select('GeneticRecombination', [0 => '全て'] + $settingList['geneticRecombinationList'],
                    ['class' => 'selectList', 'multiple' => false]) ?>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                <span class="description">
                    最終更新日付
                    <input type="hidden" class="id" value="description_lastUpdateDate">
                </span>
            </td>
            <td colspan="3">
                <?= $this->AspitFood->nengappi('lastUpdateDateFrom', $requestData['minYear'], $requestData['maxYear'],
                    '', ['prependBlank' => true, 'unlimitedYear' => $isAspit]); ?>
                <div id="noSelectDateBaseDate" class="text-button input-button normal-color-button">開始日指定無し</div>
                ～
                <?= $this->AspitFood->nengappi('lastUpdateDateTo', $requestData['minYear'], $requestData['maxYear'],
                    '', ['prependBlank' => true, 'unlimitedYear' => $isAspit]); ?>
                <div id="noSelectDateBaseDate" class="text-button input-button normal-color-button">終了日指定無し</div>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                <span class="description">
                    最終確認日付
                    <input type="hidden" class="id" value="description_lastConfirmDate">
                </span>
            </td>
            <td colspan="3">
                <?= $this->AspitFood->nengappi('lastConfirmDateFrom', $requestData['minYear'], $requestData['maxYear'],
                    '', ['prependBlank' => true, 'unlimitedYear' => $isAspit]); ?>
                <div id="noSelectDateBaseDate" class="text-button input-button normal-color-button" style="display:inline-block">開始日指定無し</div>
                ～
                <?= $this->AspitFood->nengappi('lastConfirmDateTo', $requestData['minYear'], $requestData['maxYear'],
                    '', ['prependBlank' => true, 'unlimitedYear' => $isAspit]); ?>
                <div id="noSelectDateBaseDate" class="text-button input-button normal-color-button" style="display:inline-block">終了日指定無し</div>
            </td>
        </tr>
        <tr>
            <td  class="criteria-cell-label">
                必須項目絞込
            </td>
            <td colspan="3">
                <?= $this->AspitFood->checkbox('allChecked', []); ?>
                全て入力済み
                <?= $this->AspitFood->checkbox('notChecked', []); ?>
                一部未入力
                <?php if ($workUserType === UserType::SHIIRE): ?>
                    <?= $this->AspitFood->checkbox('kigyoChecked', []); ?>
                    <label id="requiredKigyoLabel">
                        外食企業の指定必須項目
                    </label>
                <?php elseif ($workUserType === UserType::MAKER): ?>
                    <?= $this->AspitFood->checkbox('torihikisakiChecked', []); ?>
                    取引先(卸業者)の指定必須項目
                <?php endif; ?>
            </td>
        </tr>
        <?php if ($workUserType !== UserType::MAKER): ?>
            <tr>
                <td class="criteria-cell-label">
                    <span class="description">
                        商品登録元
                        <input type="hidden" class="id" value="description_registeredBy">
                    </span>
                </td>
                <td colspan="3">
                    <?php if ($workUserType === UserType::HONBU || $workUserType === UserType::TENPO): ?>
                        <label>
                            <?= $this->AspitFood->checkbox('registeredByKigyo', ['checked' => true]); ?>
                            自社
                        </label>
                    <?php endif; ?>
                    <label>
                        <?= $this->AspitFood->checkbox('registeredByShiiresaki', ['checked' => true]); ?>
                        <?= $workUserType === UserType::SHIIRE ? '自社' : '仕入先' ?>
                    </label>
                    <label>
                        <?= $this->AspitFood->checkbox('registeredByMaker', ['checked' => true]); ?>
                        メーカー
                    </label>
                </td>
            </tr>
        <?php endif; ?>
        <tr>
            <td class="criteria-group-header" colspan="4">
                <div id="allergen_header" class="criteria-group-header flexbox-space-between">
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
                <?= $this->AspitFood->select('allergenSelect', [9 => '全て'] + $settingList['allergenKubunList'],
                    ['multiple' => false]) ?>
                <?= $this->AspitFood->checkbox('allergenNotIncluded', []); ?>
                アレルゲンコンタミ注意喚起を含む
            </td>
        </tr>
            <td colspan="3" class="allergenContents">
                <div id="selectAll_Allergen" class="text-button input-button normal-color-button">全選択</div>
                <div id="removeAll_Allergen" class="text-button input-button normal-color-button">全選択解除</div>
                <?php $count = 0;?>
                <?php $allergenList2 = array_flip($settingList['allergenList']);?>
                    <?php foreach ($settingList['allergenList'] as $allergenName):?>
                        <?php if ($count % 5 === 0):?><br><?php endif;?>
                        <?= $this->AspitFood->checkbox('allergenIncluded_'.h($allergenList2[$allergenName])
                            ,['class' => 'allergenCheckBox', 'value' => $allergenList2[$allergenName]]); ?>
                    <span class="nameLabel">
                        <?= h($allergenName); ?>
                    </span>
                    <?php $count++; ?>
                <?php endforeach; ?>
            </td>
        <tr>
            <td class="criteria-group-header" colspan="4">
                <div id="nutrition_header" class="criteria-group-header flexbox-space-between">
                    <label>≪栄養成分の絞込条件≫</label>
                    <span id="toggleIcons_nutrition" class="image-button"><?= $this->AspitFood->toggleIcons('nutrition'); ?></span>
                </div>
            </td>
        </tr>
        <tr class="nutritionContents">
            <td rowspan="2" class="criteria-cell-label">
                計算用栄養成分
            </td>
            <td colspan="3">
                <?= $this->AspitFood->select('nutritionSelect', [9 => '全て', 1 => '設定有り', 2 => '設定無し'],
                    ['multiple' => false]) ?>
                <?= $this->AspitFood->checkbox('allergenNotIncluded', []); ?>
                表示用栄養成分を含む
            </td>
        </tr>
        <td colspan="3" class="nutritionContents">
            <div id="selectAll_Allergen" class="text-button input-button normal-color-button">全選択</div>
            <div id="removeAll_Allergen" class="text-button input-button normal-color-button">全選択解除</div>
            <?php $count = 0;?>
            <?php $nutritionList2 = array_flip($settingList['nutritionList']);?>
            <?php foreach ($settingList['nutritionList'] as $nutritionName):?>
                <?php if ($count % 5 === 0):?><br><?php endif;?>
                <?= $this->AspitFood->checkbox('nutritionIncluded_'.h($nutritionList2[$nutritionName])
                    ,['class' => 'nutritionCheckBox','value' => $nutritionList2[$nutritionName]]); ?>
                <span class="nameLabel">
                    <?= h($nutritionName); ?>
                </span>
                <?php $count++; ?>
            <?php endforeach; ?>
        </td>
  </table>
</div>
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
<?php /* ▼▼▼ TODO: 動作確認のためのダミーボタン用領域・後で消してください */ ?>

<br><br><br><br><br>

<div id="dummyButtonArea">
    アクションメソッド呼び出し用領域
        <input type="button" id="dummy_loadMeisai" value="loadMeisai">
    <input type="button" id="dummy_kickExeDownload" value="kickExeDownload">
    <input type="button" id="dummy_loadUploadLayer" value="loadUploadLayer">
    <input type="button" id="dummy_loadHistoryLayer" value="loadHistoryLayer">
    <input type="button" id="dummy_openWindowFmf051" value="openWindowFmf051">

</div>
<?php $this->end(); /*▲▲▲ 要求部追加コンテンツの終了 ▲▲▲*/ ?>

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
<?= $this->element('description_protoCode') ?>
    <div class="layer-description" id="description_referenceTarget">
        <div class="flexbox-space-between">
            <div class="title-main">「参照対象」の説明</div>
            <div>
                <div class="layer-closer-description layer-close-button text-button">
                    閉じる
                </div>
            </div>
        </div>
        <div class="description-text">
            ■全商品情報<br>
            食の安心の商品情報を対象に検索を行います。品質情報の登録が有るものが検索の対象となります。<br><br>
            ■企業食材マスタ登録分<br>
            企業食材マスタを対象に検索を行います。<br>
            品質情報の登録が無いものも検索の対象となります。<br>
            そのため、《商品関連有無》で「無」を選択すると、商品情報の検索条件が反映されません。
            <?php if ($workUserType === UserType::SHIIRE): ?>
                <br><br>
                ■自社登録食材マスタ登録分<br>
                自社管理食材マスタを対象に検索を行います。<br>
                品質情報の登録が無いものも検索の対象となります。<br>
                そのため、《商品関連有無》で「無」を選択すると、商品情報の検索条件が反映されません。
            <?php endif; ?>
        </div>
    </div>
    <div class="layer-description" id="description_handlingDate">
        <div class="flexbox-space-between">
            <div class="title-main">「取扱食材基準日」の説明</div>
            <div>
                <div class="layer-closer-description layer-close-button text-button">
                    閉じる
                </div>
            </div>
        </div>
        <div class="description-text">
            取扱食材基準日とは、設定した基準日時点に企業食材マスタで取扱可能となっている食材を対象とし、検索します。<br>
            「指定無し」ボタンで日付を空欄にすることで、取扱終了日を設定した食材も表示対象となります。
        </div>
    </div>
    <div class="layer-description" id="description_relationShohinKbn">
        <div class="flexbox-space-between">
            <div class="title-main">「商品関連有無」の説明</div>
            <div>
                <div class="layer-closer-description layer-close-button text-button">
                    閉じる
                </div>
            </div>
        </div>
        <div class="description-text">
            食の安心の商品情報とアスピット上の食材マスタとの紐付けの有無です。<br><br>
            ■有<br>
            食材マスタと関連付けされている商品情報を検索対象とします。<br><br>
            ■無<br>
            食材マスタと関連付けされていない商品情報を検索対象とします。
        </div>
    </div>
    <div class="layer-description" id="description_lastUpdateDate">
        <div class="flexbox-space-between">
            <div class="title-main">「最終更新日付」の説明</div>
            <div>
                <div class="layer-closer-description layer-close-button text-button">
                    閉じる
                </div>
            </div>
        </div>
        <div class="description-text">
            登録されている商品情報が最終更新された日付のことを指します。<br>
            指定された日付での範囲指定が可能となります。<br>
            開始日もしくは終了日のみの指定も可能です。
        </div>
    </div>
    <div class="layer-description" id="description_lastConfirmDate">
        <div class="flexbox-space-between">
            <div class="title-main">「最終更新日付」の説明</div>
            <div>
                <div class="layer-closer-description layer-close-button text-button">
                    閉じる
                </div>
            </div>
        </div>
        <div class="description-text">
            登録されている商品情報が、登録元の企業やメーカーによって最後に確認された日付のことを指します。<br>
            指定された日付での範囲指定が可能となります。<br>
            開始日もしくは終了日のみの指定も可能です。
        </div>
    </div>
    <div class="layer-description" id="description_registeredBy">
        <div class="flexbox-space-between">
            <div class="title-main">「商品登録元」の説明</div>
            <div>
                <div class="layer-closer-description layer-close-button text-button">
                    閉じる
                </div>
            </div>
        </div>
        <div class="description-text">
            ■自社<br>
            自社で登録した商品情報を検索対象とします。
            <?php if ($workUserType === UserType::HONBU || $workUserType === UserType::TENPO): ?>
                <br><br>■仕入先<br>
                仕入先が登録した商品情報を検索対象とします。
            <?php endif; ?>
            <br><br>■メーカー<br>
            メーカーが登録した商品情報を検索対象とします。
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

<?php /* TODO: 画面遷移やファイルダウンロードのフォームはindex.ctpの最下部に記述してください */ ?>
<?= $this->AspitFood->formCreate(NULL, ['id' => 'openWindowFmf051Form', 'type' => 'post', 'target' => 'windowFmf051', 'url' => $this->Url->build(['controller' => 'Fmf051', '_base' => false])]); ?>
<input type="hidden" name="popup" value="1">
<?= $this->AspitFood->formEnd(); ?>

<?= $this->AspitFood->formCreate(NULL, ['id' => 'downloadFileForm', 'type' => 'post', 'url' => $this->Url->build(['action' => 'downloadFile', '_base' => false])]); ?>
<?= $this->AspitFood->hidden('sourceType', ['val' => '']); ?>
<?= $this->AspitFood->hidden('shoriId', ['val' => '']); ?>
<?= $this->AspitFood->formEnd(); ?>

