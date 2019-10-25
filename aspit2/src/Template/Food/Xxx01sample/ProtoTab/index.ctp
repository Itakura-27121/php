<?php
//インポート
use App\Common\Enum\Food\CodeMethod;
use App\Common\Enum\Food\FcMode;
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
 * @var string        $fcmode
 * @var string        $tenpoKubun
 * @var string        $baseDate
 * @var bool          $isAspit
 * @var bool          $isTenpo
 * ・コントローラーで設定したView変数
 * @var string        $minYear
 * @var string        $maxYear
 * @var mixed[]       $searchFormData
 */
//TODO: 各プログラムでは画面設計に合わせて実装してください。
?>

<?php $this->start('commandListLeft'); /*▼▼▼ コマンドリスト（左側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（左側）-->
<?php $this->end(); /*▲▲▲ コマンドリスト（左側）の終了 ▲▲▲*/ ?>

<?php $this->start('commandListRight'); /*▼▼▼ コマンドリスト（右側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（右側）-->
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

<div class="criteria-tab-area flexbox-space-between">
    <div id="criteriaTab_1" class="criteria-tab-item criteria-tab-item-on">タブ１</div>
    <div id="criteriaTab_2" class="criteria-tab-item criteria-tab-item-off">タブ２</div>
    <div id="criteriaTab_3" class="criteria-tab-item criteria-tab-item-off">タブ３</div>
    <div class="criteria-tab-after">
        <div id="actionResetCriteria" class="reset-criteria-button text-button">
            <?= $this->AspitFood->resetIcon(); ?>入力リセット
        </div>
    </div>
</div>
<div class="criteria-tab-content" id="criteriaTabContent_1">
    <div class="criteria-group-header">
        抽出条件
    </div>
    <div class="criteria-group-content">
        <table id="criteriaTable" class="criteria-table">
            <tr>
                <td class="criteria-cell-label">
                    <label for="kigyoCode">企業</label>
                </td>
                <td>
                    <?php if ($fcmode == FcMode::FC_SEE || $fcmode == FcMode::FC_SER): ?>
                        <select name="kigyoCode" id="kigyoCode" class="width-full">
                            <option>選択なし</option>
                        </select>
                    <?php else: ?>
                        通常、FCジー・FCザー以外は企業セレクトを使用しない
                    <?php endif; ?>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label-search" id="idTenpoSearch">
                    <label for="tenpoPkey">店舗<?= $this->AspitFood->loupeIcon(); ?></label>
                    <?php $this->addSearchLayerList('tenpo'); ?>
                </td>
                <td>
                    <select name="tenpoPkey" id="tenpoPkey" class="width-full">
                        <option>選択なし</option>
                    </select>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    <label class="description">
                        コード
                        <input type="hidden" class="id" value="description_protoCode">
                        <?php /* ↑は押下時に表示する項目説明レイヤのIDを指定します */ ?>
                    </label>
                </td>
                <td>
                    <div class="flexbox-flex-start">
                        <div id="protoCodeRangeArea">
                            <input type="text" name="protoCodeFrom" title="コード(開始)" maxlength="8"
                                   class="alphabet numeric-8"
                                   value="<?= h($searchFormData['protoCodeFrom']) ?>"/>
                            ～
                            <input type="text" name="protoCodeTo" title="コード(終了)" maxlength="8"
                                   class="alphabet numeric-8"
                                   value="<?= h($searchFormData['protoCodeTo']) ?>"/>
                        </div>
                        <div id="protoCodeListArea" class="display-none">
                    <textarea name="protoCodeList" id="protoCodeList" title="コード(複数)"
                              rows="5"><?= h($searchFormData['protoCodeList']) ?></textarea>
                        </div>
                        <div id="protoCodeMethodArea">
                            <?= $this->AspitFood->radio('protoCodeMethod', CodeMethod::getList(), ['val' => h($searchFormData['protoCodeMethod'])]); ?>
                        </div>
                    </div>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    <label class="description" for="protoName">
                        名称
                        <input type="hidden" class="id" value="description_protoName">
                        <?php /* ↑は押下時に表示する項目説明レイヤのIDを指定します */ ?>
                    </label>
                </td>
                <td class="cell-criteria-field">
                    ＊ <input type="text" name="protoName" id="protoName" maxlength="30"
                             value="<?= h($searchFormData['protoName']) ?>"/> ＊
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    <label class="description" for="protoAmount">
                        数量
                        <input type="hidden" class="id" value="description_protoAmount">
                        <?php /* ↑は押下時に表示する項目説明レイヤのIDを指定します */ ?>
                    </label>
                </td>
                <td class="cell-criteria-field">
                    <input type="text" name="protoAmount" id="protoAmount" maxlength="8" class="numeric-8"
                           value="<?= h($searchFormData['protoAmount']) ?>"/> 以上
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label" rowspan="2">
                    <label>更新日付</label>
                </td>
                <td class="cell-criteria-field">
                    <?= $this->AspitFood->radio('rangeOfUpdateDate', ['0' => '単日指定', '1' => '範囲指定'], ['val' => '1']); ?>
                </td>
            </tr>
            <tr>
                <td class="cell-criteria-field">
                    <?= $this->AspitFood->nengappi('updateDateFrom', $minYear, $maxYear, h($searchFormData['updateDateFrom']), ['prependBlank' => true, 'unlimitedYear' => $isAspit]); ?>
                    ～
                    <?= $this->AspitFood->nengappi('updateDateTo', $minYear, $maxYear, h($searchFormData['updateDateTo']), ['disabled' => true]); ?>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    <label>表示件数</label>
                </td>
                <td class="cell-criteria-field">
                    <?= $this->AspitFood->numberselect('pageLimit', PageLimit::getValueList(), ['val' => h($searchFormData['pageLimit'])]); ?>
                    件
                </td>
            </tr>
        </table>
    </div>
    <div class="criteria-group-header flexbox-space-between">
        <div>検索オプション</div>
        <div id="actionToggleOptionCriteria" class="toggle-criteria-button text-button">
            <span id="actionToggleOptionCriteriaText">検索オプションを閉じる</span>
            <span id="actionToggleOptionCriteriaSymbol" class="toggle-symbol">▲</span>
        </div>
    </div>
    <div id="optionCriteria" class="criteria-group-content">
        <table class="criteria-table">
            <tr>
                <td class="criteria-cell-label">
                    <label>日付範囲</label>
                </td>
                <td class="cell-criteria-field">
                    <?= $this->AspitFood->nengappi('rangeDateFrom', $minYear, $maxYear, h($searchFormData['rangeDateFrom']), ['prependBlank' => true]); ?>
                    から
                    <?= $this->AspitFood->numberselect('rangeDateDays', range(1, 31), ['id' => 'rangeDateDays', 'val' => h($searchFormData['rangeDateDays'])]); ?>
                    日間
                    [<span id="rangeDateTo"></span>]
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    <label>年度</label>
                </td>
                <td class="cell-criteria-field">
                    <?= $this->AspitFood->nengetsu('nendo', $minYear, $maxYear, date_create('today')->format('Y/m'), ['getsudo' => true]); ?>
                </td>
            </tr>
        </table>
    </div>
</div>
<div class="criteria-tab-content display-none" id="criteriaTabContent_2">
    タブ２はダミーです
</div>
<div class="criteria-tab-content display-none" id="criteriaTabContent_3">
    タブ３はダミーです
</div>
<?= $this->AspitFood->formEnd(); ?>
<?php $this->end(); /*▲▲▲ 抽出条件コンテンツの終了 ▲▲▲*/ ?>

<?php $this->start('requestAdditionContents'); /*▼▼▼ 要求部追加コンテンツの開始 ▼▼▼*/ ?>
<div id="requestAdditionFlexContainer" class="flexbox-space-between">
    <div id="requestAdditionFlexLeft">
        ※右の検索ボタンは動作しません<br>
        ※企業・店舗はセレクト部品と検索レイヤを表示するサンプルです<br>
        ※日付範囲は日付のFrom+日数を表示するサンプルです
    </div>
    <div id="actionSearch" class="request-action-button text-button">
        検索
    </div>
    <div id="requestAdditionFlexRight"></div>
</div>
<?php $this->end(); /*▲▲▲ 要求部追加コンテンツの終了 ▲▲▲*/ ?>

<?php $this->start('descriptions'); /*▼▼▼ 項目説明レイヤの開始 ▼▼▼*/ ?>
<?php
/* TODO: 項目説明レイヤが必要な場合だけ実装してください。不要ならば削除してください。
 * 項目説明レイヤはエレメントを下記のように「$this->element('名称')」で取り込むか、直接HTMLを書きます。
 * 画面固有の場合は直接HTMLを書いてください。
 * 複数のプログラムで共通の場合はエレメントを使用します。
 * エレメント取り込みの場合は省略することもできます。
 * 省略した場合は、最初の押下時にAjaxで読み込みます。
 */
?>
<?= $this->element('description_protoCode') ?>
<div class="layer-description" id="description_protoName">
    <div class="flexbox-space-between">
        <div class="title-main">「名称(サンプル用)」の説明</div>
        <div>
            <div class="layer-closer-description layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <div class="description-text">
        LIKE検索用の名称を指定します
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
