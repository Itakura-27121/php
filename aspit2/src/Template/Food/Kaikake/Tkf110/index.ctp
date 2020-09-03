<?php

use App\Common\Enum\PageLimit;
use App\Common\Utility\AspitPath;

/**
 * ・Viewクラス
 * @var \App\View\AspitFoodView $this
 * ・BaseAspitFoodControllerで設定したView変数
 * @var string                  $urlOfBackToMenu
 * @var string                  $mainTitle
 * @var string                  $subTitle
 * @var string                  $categoryId
 * @var string                  $fcmode
 * @var string                  $tenpoKubun
 * @var string                  $baseDate
 * @var bool                    $isAspit
 * @var bool                    $isTenpo
 * ・コントローラーで設定したView変数
 * @var string                  $minYear
 * @var string                  $maxYear
 * @var string                  $defaultYear
 * @var string[]                $shimeDList
 * @var mixed[]                 $searchFormData
 * @var mixed[]                 $shiiresakiFirstData
 * @var bool                    $isKariShimeKigyo
 * @version Rev 20.9.3   No.152 PHPバージョンアップ（s-1065） by 吉村み
 */
?>

<?php $this->start('commandListRight'); /*▼▼▼ コマンド部 ▼▼▼*/ ?>
<!--コマンドリスト（右側）-->
<li id="commandUpdate" class="text-button command-button command-important display-none">実行</li>
<li id="commandKaikakeShogo" class="text-button command-button">買掛照合</li>
<?php if ($urlOfBackToMenu): ?>
    <li id="commandBackToMenu" class="text-button command-button">メニュー<br>に戻る</li>
<?php else: ?>
    <li id="commandBackToTop" class="text-button command-button">ＴＯＰ<br>に戻る</li>
<?php endif; ?>
<?php $this->end(); /*▲▲▲ コマンド部 ▲▲▲*/ ?>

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

<?php $this->start('criteriaContents'); /*▼▼▼ 検索条件部 ▼▼▼*/ ?>
<?= $this->Form->create(NULL, ['id' => 'searchForm', 'type' => 'post']); ?>
<!--抽出条件コンテンツ-->
<input type="hidden" name="shoriId" id="shoriId" value="">
<input type="hidden" id="idSearchAgainFlag" name="searchAgainFlag" value="false">
<div id="resetInputButtonArea">
    <div id="actionResetCriteria" class="reset-criteria-button text-button">
        <?= $this->AspitFood->resetIcon(); ?>入力リセット
    </div>
</div>
<table id="criteriaTable" class="criteria-table">
    <tr>
        <td class="criteria-cell-label">
            <label for="pageLimit">表示件数</label>
        </td>
        <td>
            <?= $this->AspitFood->numberselect('pageLimit_input', PageLimit::getValueList(), ['val' => h($searchFormData['pageLimit']), 'id' => 'pageLimit']); ?>
            <input type="hidden" name="pageLimit" id="search_PageLimit" value="">
            件
        </td>
    </tr>
    <?php if ($isKariShimeKigyo): ?>
        <tr>
            <td class="criteria-cell-label">
                <label>締区分</label>
            </td>
            <td>
                <?= $this->AspitFood->radio('shimeKubun_input', ['0' => '本締', '1' => '仮締'], ['val' => '0']) ?>
                <input type="hidden" name="shimeKubun" id="search_ShimeKubun" value="">
            </td>
        </tr>
    <?php else: ?>
        <input type="hidden" id="isKariShimeKigyo" value="isKariShimeKigyo">
        <input type="hidden" name="shimeKubun" id="search_ShimeKubun" value="0">
    <?php endif; ?>
    <tr>
        <td class="criteria-cell-label" id="idShiiresakiSearch">
            <label>処理区分</label>
        </td>
        <td>
            <?= $this->AspitFood->radio('shoriKubun_input', ['0' => '締処理', '1' => '締処理解除'], ['val' => '0']) ?>
            <input type="hidden" name="shoriKubun" id="search_ShoriKubun" value="">
        </td>
    </tr>
    <tr>
        <td class="criteria-cell-label">
            <label for="shimeY">締年月</label>
        </td>
        <td>
            <?= $this->AspitFood->numberselect('shimeY_input', range($minYear, $maxYear), ['id' => 'shimeY_input', 'val' => h($defaultYear)]); ?>
            <label for="shimeY_input">年</label>
            <input type="hidden" name="shimeY" id="search_ShimeY" value="">
            <?= $this->AspitFood->numberselect('shimeM_input', range(1, 12), ['id' => 'shimeM_input', 'val' => h($defaultMonth)]); ?>
            <label for="shimeM_input">月度</label>
            <input type="hidden" name="shimeM" id="search_ShimeM" value="">
        </td>
    </tr>
    <tr>
        <td class="criteria-cell-label">
            <label for="shimeD_input">締日</label>
        </td>
        <td class="cell-criteria-field">
            <?= $this->AspitFood->select('shimeD_input', $shimeDList, ['id' => 'shimeD_input', 'class' => 'width-full', 'val' => '0', 'size' => '3', 'multiple' => 'multiple']); ?>
            <input type="hidden" name="shimeD" id="search_ShimeD" value="">
        </td>
    </tr>
</table>
<input type="hidden" name="denshiChoboUseKubun" id="denshiChoboUseKubun"
       value="<?= h($shiiresakiFirstData['電子帳簿利用区分']) ?>">
<input type="hidden" name="denshiChoboUserStartYM" id="denshiChoboUseStartYM"
       value="<?= h($shiiresakiFirstData['電子帳簿利用開始年月']) ?>">
<?= $this->Form->end(); ?>
<?php $this->end(); /*▲▲▲ 検索条件部 ▲▲▲*/ ?>

<?php $this->start('requestAdditionContents'); /*▼▼▼ 要求部追加コンテンツ ▼▼▼*/ ?>
<!--要求部その他-->
<div id="requestAdditionFlexContainer" class="flexbox-space-between">
    <div id="requestAdditionFlexLeft">&nbsp;</div>
    <div id="actionSearch" class="request-action-button text-button">
        検索
    </div>
    <div id="requestAdditionFlexRight">&nbsp;</div>
</div>
<?php $this->end(); /*▲▲▲ 要求部追加コンテンツ ▲▲▲*/ ?>

<?php $this->start('descriptions'); /*▼▼▼ 項目説明レイヤの開始 ▼▼▼*/ ?>
<div class="layer-description" id="description_shimeState">
    <div class="flexbox-space-between">
        <div class="title-main">「締状況」の説明</div>
        <div>
            <div class="layer-closer-description layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <div class="description-text">
        指定年月の買掛締（もしくは締解除）状況を表示しています。<br>
        ・表示なし<br>
        　・・・　指定年月、指定締区分・処理区分に対して処理可能な状態を表します。<br>
        <br>
        ・前月無<br>
        　・・・　指定年月の前月以前の締処理が行われていない状態を表します。<br>
        　　　　備考欄の 「最終買掛締日」 にしたがって、遡って買掛締処理を行ってください。<br>
        <br>
        ・仮締未<br>
        　・・・　指定年月の買掛仮締処理が行われていない状態を表します。<br>
        　　　　仮締処理から行ってください。<br>
        　　　　※仮締運用をしている場合のみ表示されます。<br>
        <br>
        ・未承認<br>
        　・・・　指定年月の買掛仮締処理は行われているが仕入先側でまだ承認されていない状態を表します。<br>
        　　　　仕入先様へご連絡してください。<br>
        　　　　※仮締運用をしている場合のみ表示されます。<br>
        <br>
        ・仮締済<br>
        　・・・　指定年月の買掛仮締処理が行われている状態を表します。<br>
        　　　　※仮締運用をしている場合のみ表示されます。<br>
        <br>
        ・締済<br>
        　・・・　指定年月の買掛締処理が行われている状態を表します。<br>
        　　　　 仮締解除処理を選択してる場合、本締の解除処理から先に行ってください。<br>
        <br>
        ・未締<br>
        　・・・　締解除を選択 かつ 指定年月の買掛締処理が行われていない状態を表します。<br>
        <br>
        ・在締済<br>
        　・・・　締解除を選択 かつ 指定年月の在庫締処理が完了している状態を表します。<br>
        　　　　<span class="underline">※在庫締済みの場合、買掛締解除処理は行えません。</span><br>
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
<div id="exeStatusMessageContainer" class="display-none">
</div>

<?php /*▼▼▼買掛照合▼▼▼*/ ?>
<?= $this->AspitFood->formCreate(NULL, ['id'  => 'popupFormGkf120', 'type' => 'post', 'target' => 'popupGkf120',
                                        'url' => AspitPath::getBaseUrlOfAsp() . '/food/gk/gkf120/default.asp?hdnParFlg=1']); ?>
<?= $this->AspitFood->formEnd(); ?>