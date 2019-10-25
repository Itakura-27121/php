<?php
//インポート
use App\Common\Enum\ExtJsLib;
use App\Common\Enum\Food\CodeMethod;
use App\Common\Enum\PageLimit;
use App\Common\Enum\UserType;
use App\Common\Utility\AspitPath;
use App\Controller\Food\Juchu\Item\Tjf210Define;
use App\View\AspitFoodView;

/**
 * 「食材別/店舗別出荷入力」の検索条件画面のCTPファイル。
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
 * @version Rev 19.4.12  No.18_044  食材別出荷入力の機能追加(s-858) 新規作成 by 吉村
 */

//テーブルの縦横固定が必要なため、fixed_midashi.jsを利用
$this->addExtJsLib(ExtJsLib::FIXED_MIDASHI);
?>

<?php $this->start('commandListLeft'); /*▼▼▼ コマンドリスト（左側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（左側）-->
<?php $this->end(); /*▲▲▲ コマンドリスト（左側）の終了 ▲▲▲*/ ?>

<?php $this->start('commandListRight'); /*▼▼▼ コマンドリスト（右側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（右側）-->
<li id="commandKickExeUpdate" class="text-button command-button command-important display-none">更新</li>
<li id="commandGotoTjf040" class="text-button command-button display-none">未出荷<br>一覧</li>
<li id="commandGotoTjf050" class="text-button command-button display-none">出荷確定<br>一覧</li>
<li id="commandGotoTjr080" class="text-button command-button display-none">納品<br>明細書</li>
<li id="commandGotoTjf060Standard" class="text-button command-button display-none">伝票<br>登録</li>
<li id="commandGotoTjf060Henpin" class="text-button command-button display-none">返品伝票<br>登録</li>
<li id="commandLoadHistoryLayer" class="text-button command-button display-none">実行履歴</li>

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
            <td class="criteria-cell-label">
                表示件数
            </td>
            <td colspan="3">
                <?= $this->AspitFood->numberselect('pageLimit', PageLimit::getValueList(), ['val' => h($searchFormData['pageLimit'])]); ?>
                件
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                検索条件
            </td>
            <td colspan="3">
                <?= $this->AspitFood->radio('criteriaKubun', Tjf210Define::getCriteriaKubunList(), ['val' => $searchFormData['criteriaKubun']]); ?>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                表示条件
            </td>
            <td colspan="3">
                <?php if ($settingList['仕分グループ有無']): ?>
                    <label>
                        <?= $this->AspitFood->checkbox('perShiwakeGroup', ['id' => 'perShiwakeGroup']) ?>
                        仕分グループごと
                    </label>
                <?php endif; ?>
                <?php if ($settingList['ロケーション有無']): ?>
                    <label>
                        <?= $this->AspitFood->checkbox('perLocation', ['id' => 'perLocation']) ?>
                        ロケーションごと
                    </label>
                <?php endif; ?>
                <label>
                    <?= $this->AspitFood->checkbox('perDaibunrui', ['id' => 'perDaibunrui']) ?>
                    大分類ごと
                </label>
                <label>
                    <?= $this->AspitFood->checkbox('perDenpyoNo', ['id' => 'perDenpyoNo']) ?>
                    伝票番号ごと
                </label>
                <label>
                    <?= $this->AspitFood->checkbox('perDate', ['id' => 'perDate']) ?>
                    日付ごと
                </label>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label" rowspan="3">
                日付指定
            </td>
            <td colspan="3">
                <?= $this->AspitFood->radio('dateKubun', Tjf210Define::getDateKubunList(), ['val' => $searchFormData['dateKubun']]); ?>
            </td>
        </tr>
        <tr>
            <td colspan="3">
                <?php
                $dateMethodOptions = [
                    CodeMethod::VALUE => '単日指定',
                    CodeMethod::RANGE => '範囲指定',
                ];
                ?>
                <?= $this->AspitFood->radio('dateMethod', $dateMethodOptions, ['val' => $searchFormData['dateMethod']]); ?>
            </td>
        </tr>
        <tr>
            <td colspan="3">
                <?= $this->AspitFood->nengappi('targetDateFrom', $searchFormData['minYear'], $searchFormData['maxYear'], $searchFormData['targetDate'], []); ?>
                <span id="targetDateToArea">
                    ～
                    <?= $this->AspitFood->nengappi('targetDateTo', $searchFormData['minYear'], $searchFormData['maxYear'], $searchFormData['targetDate'], []); ?>
                </span>
            </td>
        </tr>
        <?php if ($settingList['営業所選択可否']): ?>
            <tr>
                <td class="criteria-cell-label">
                    営業所
                </td>
                <td colspan="3">
                    <?= $this->AspitFood->select('eigyosho', [], ['class' => 'width-full']) ?>
                </td>
            </tr>
        <?php endif; ?>
        <?php if ($settingList['配送ルートグループ有無']): ?>
            <tr>
                <td class="criteria-cell-label">
                    配送ルートグループ
                </td>
                <td colspan="3">
                    <?= $this->AspitFood->select('deliveryRouteGroup', [], ['class' => 'width-full']) ?>
                </td>
            </tr>
        <?php endif; ?>
        <?php if ($settingList['配送ルート有無']): ?>
            <tr>
                <td class="criteria-cell-label">
                    配送ルート
                </td>
                <td colspan="3">
                    <?= $this->AspitFood->select('deliveryRoute', [], ['class' => 'width-full']) ?>
                </td>
            </tr>
        <?php endif; ?>
        <?php if ($settingList['仕分グループ有無']): ?>
            <tr>
                <td class="criteria-cell-label">
                    仕分グループ
                </td>
                <td colspan="3">
                    <?= $this->AspitFood->select('shiwakeGroup', [], ['class' => 'width-full']) ?>
                </td>
            </tr>
        <?php endif; ?>
        <?php if ($settingList['ロケーション有無']): ?>
            <tr>
                <td class="criteria-cell-label">
                    ロケーション
                </td>
                <td colspan="3">
                    <?= $this->AspitFood->select('location', [], ['class' => 'width-full']) ?>
                </td>
            </tr>
        <?php endif; ?>
        <tr>
            <td class="criteria-cell-label-search" id="kigyoSearchContainer">
                企業名<?= $this->AspitFood->loupeIcon(); ?>
                <?php $this->addSearchLayerList('kigyo'); ?>
            </td>
            <td colspan="3">
                <?= $this->AspitFood->select('kigyo', [], ['class' => 'width-full']) ?>
            </td>
        </tr>
        <?php
        //★食材の絞込条件・ココカラ
        ?>
        <tr>
            <td class="criteria-cell-grouping" id="cellGroupingCriteria_Shokuzai" colspan="4">
                <div class="flexbox-space-between">
                    <span>＜食材の絞込条件＞</span>
                    <span><?= $this->AspitFood->toggleIcons('criteriaShokuzai') ?></span>
                </div>
            </td>
        </tr>
        <tr class="row-criteria-shokuzai row-criteria-kubun-1">
            <td class="criteria-cell-label-search" id="shiiresakiShokuzaiSearchContainer">
                食材指定<?= $this->AspitFood->loupeIcon(); ?>
                <?php $this->addSearchLayerList('shiiresakiShokuzai'); ?>
            </td>
            <td colspan="3">
                <?= $this->AspitFood->hidden('shiiresakiShokuzai', []) ?>
                <div class="flexbox-flex-start">
                    <div id="actionClearShiiresakiShokuzai" class="reset-criteria-button text-button">クリア</div>
                    <div id="shiiresakiShokuzaiName"></div>
                </div>
            </td>
        </tr>
        <tr class="row-criteria-shokuzai row-criteria-kubun-2 row-criteria-kubun-3">
            <td class="criteria-cell-label">
                食材大分類
            </td>
            <td colspan="1">
                <?= $this->AspitFood->select('daibunrui', [], ['class' => 'width-full']) ?>
            </td>
            <td class="criteria-cell-label">
                食材中分類
            </td>
            <td colspan="1">
                <?= $this->AspitFood->select('chubunrui', [], ['class' => 'width-full']) ?>
            </td>
        </tr>
        <tr class="row-criteria-shokuzai row-criteria-kubun-2 row-criteria-kubun-3">
            <td class="criteria-cell-label">
                食材コード
            </td>
            <td colspan="3">
                <div class="flexbox-flex-start">
                    <div id="shokuzaiCodeRangeArea">
                        <?= $this->AspitFood->text('shokuzaiCodeFrom', 13, ['class' => 'alphabet numeric-13']); ?>
                        ～
                        <?= $this->AspitFood->text('shokuzaiCodeTo', 13, ['class' => 'alphabet numeric-13']); ?>
                    </div>
                    <div id="shokuzaiCodeListArea" class="display-none">
                        <?= $this->AspitFood->textarea('shokuzaiCodeList', 5, ['class' => 'alphabet numeric-13']); ?>
                    </div>
                    <div id="shokuzaiCodeMethodArea">
                        <?= $this->AspitFood->radio('shokuzaiCodeMethod', CodeMethod::getList(), ['val' => $searchFormData['shokuzaiCodeMethod']]); ?>
                    </div>
                </div>
            </td>
        </tr>
        <tr class="row-criteria-shokuzai row-criteria-kubun-2 row-criteria-kubun-3">
            <td class="criteria-cell-label">
                食材名称
            </td>
            <td colspan="1">
                ＊ <?= $this->AspitFood->text('shokuzaiName', 50, []); ?> ＊
            </td>
            <td class="criteria-cell-label">
                規格
            </td>
            <td colspan="1">
                ＊ <?= $this->AspitFood->text('kikaku', 20, []); ?> ＊
            </td>
        </tr>
        <tr class="row-criteria-shokuzai row-criteria-kubun-2 row-criteria-kubun-3">
            <td class="criteria-cell-label">
                食材の絞込
            </td>
            <td colspan="3">
                <span id="shokuzaiFilterContainer">
                    <label>
                        <?= $this->AspitFood->checkbox('futeikan', []); ?>
                        不定貫
                    </label>
                    <label>
                        <?= $this->AspitFood->checkbox('denpyoMeisaiInputTargetRequired', []); ?>
                        伝票明細入力対象（必須）
                    </label>
                    <label>
                        <?= $this->AspitFood->checkbox('denpyoMeisaiInputTargetOptional', []); ?>
                        伝票明細入力対象（任意）
                    </label>
                </span>
            </td>
        </tr>
        <?php
        //★店舗(部門)の絞込条件・ココカラ
        ?>
        <tr>
            <td class="criteria-cell-grouping" id="cellGroupingCriteria_Tenpo" colspan="4">
                <div class="flexbox-space-between">
                    <span>＜店舗(部門)の絞込条件＞</span>
                    <span><?= $this->AspitFood->toggleIcons('criteriaTenpo') ?></span>
                </div>
            </td>
        </tr>
        <tr class="row-criteria-tenpo">
            <td class="criteria-cell-label-search" id="tenpoSearchContainer">
                店舗名<?= $this->AspitFood->loupeIcon(); ?>
                <?php $this->addSearchLayerList('tenpo'); ?>
            </td>
            <td colspan="3">
                <?= $this->AspitFood->select('tenpo', [], ['class' => 'width-full']) ?>
            </td>
        </tr>
        <tr class="row-criteria-tenpo">
            <td class="criteria-cell-label">
                部門名
            </td>
            <td colspan="3">
                <?= $this->AspitFood->select('bumon', [], ['class' => 'width-full']) ?>
            </td>
        </tr>
        <?php
        //★伝票ヘッダの絞込条件・ココカラ
        ?>
        <tr>
            <td class="criteria-cell-grouping" id="cellGroupingCriteria_DenpyoHeader" colspan="4">
                <div class="flexbox-space-between">
                    <span>＜伝票ヘッダの絞込条件＞</span>
                    <span><?= $this->AspitFood->toggleIcons('criteriaDenpyoHeader') ?></span>
                </div>
            </td>
        </tr>
        <tr class="row-criteria-denpyo-header">
            <td class="criteria-cell-label">
                科目名
            </td>
            <td colspan="3">
                <?= $this->AspitFood->select('kamoku', [], ['class' => 'width-full']) ?>
            </td>
        </tr>
        <tr class="row-criteria-denpyo-header">
            <td class="criteria-cell-label">
                配送パターン名
            </td>
            <td colspan="3">
                <?= $this->AspitFood->select('shiiresakiDeliveryPattern', [], ['class' => 'width-full']) ?>
            </td>
        </tr>
        <tr class="row-criteria-denpyo-header">
            <td class="criteria-cell-label" rowspan="2">
                伝票番号
            </td>
            <td colspan="3">
                <?php
                $denpyoNoKubunList = [
                    UserType::HONBU  => '企業',
                    UserType::SHIIRE => '仕入先',
                ];
                ?>
                <?= $this->AspitFood->radio('denpyoNoKubun', $denpyoNoKubunList, ['val' => $searchFormData['denpyoNoKubun']]); ?>
            </td>
        </tr>
        <tr class="row-criteria-denpyo-header">
            <td colspan="3">
                <div class="flexbox-flex-start">
                    <div id="denpyoNoRangeArea">
                        <?= $this->AspitFood->text('denpyoNoFrom', 8, ['class' => 'numeric-8']); ?>
                        ～
                        <?= $this->AspitFood->text('denpyoNoTo', 8, ['class' => 'numeric-8']); ?>
                    </div>
                    <div id="denpyoNoListArea" class="display-none">
                        <?= $this->AspitFood->textarea('denpyoNoList', 5, ['class' => 'numeric-8']); ?>
                    </div>
                    <div id="denpyoNoMethodArea">
                        <?php
                        $denpyoNoMethodList = CodeMethod::getSpecifiedList([CodeMethod::VALUE, CodeMethod::MULTIPLE, CodeMethod::RANGE]);
                        ?>
                        <?= $this->AspitFood->radio('denpyoNoMethod', $denpyoNoMethodList, ['val' => $searchFormData['denpyoNoMethod']]); ?>
                    </div>
                </div>
            </td>
        </tr>
        <?php
        //★伝票明細の絞込条件・ココカラ
        ?>
        <tr>
            <td class="criteria-cell-grouping" id="cellGroupingCriteria_DenpyoMeisai" colspan="4">
                <div class="flexbox-space-between">
                    <span>＜伝票明細の絞込条件＞</span>
                    <span><?= $this->AspitFood->toggleIcons('criteriaDenpyoMeisai') ?></span>
                </div>
            </td>
        </tr>
        <tr class="row-criteria-denpyo-meisai">
            <td class="criteria-cell-label">
                明細出荷確定区分
            </td>
            <td colspan="3">
                <?= $this->AspitFood->radio('shukkaFixedFilter', Tjf210Define::getShukkaFixedFilterList(), ['val' => $searchFormData['shukkaFixedFilter']]); ?>
            </td>
        </tr>
        <tr class="row-criteria-denpyo-meisai">
            <td class="criteria-cell-label">
                明細備考
            </td>
            <td colspan="3">
                ＊ <?= $this->AspitFood->text('remarks', 20, []); ?> ＊
            </td>
        </tr>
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
<?php $this->end(); /*▲▲▲ 要求部追加コンテンツの終了 ▲▲▲*/ ?>

<?php $this->start('descriptions'); /*▼▼▼ 項目説明レイヤの開始 ▼▼▼*/ ?>
<div class="layer-description" id="description_questionIcon">
    <div class="flexbox-space-between">
        <div class="title-main"><?= $this->AspitFood->questionIcon(['gray' => true]); ?> ヘルプ</div>
        <div>
            <div class="layer-closer-description layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <div class="description-text">
        <div class="description-text-block">
            以下の理由に該当するため、伝票訂正・出荷確定は出来ません。<br>
            処理を行う必要がある場合は、外食企業本部様とご相談ください。
        </div>
        <div class="description-text-block">
            <ul>
                <li>外食企業本部様にて買掛締済み</li>
                <li>外食企業本部様にて在庫締済み</li>
                <li>外食企業本部様にて伝票制御の設定を行っている</li>
                <li>外食企業本部様にて企業仕入先マスタを削除された</li>
            </ul>
        </div>
        <div class="description-text-block">
            また、発注締処理後もしくは伝票起票後に、食材マスタにて仕入先食材コードを<br>
            変更された場合や、食材仕入先設定にて仕入先を変更した場合も<br>
            伝票訂正・出荷確定は出来ません。<br>
            食材マスタの設定内容をご確認ください。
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

<?= $this->AspitFood->formCreate(NULL, ['id' => 'gotoTjf040Form', 'type' => 'post', 'url' => $this->Url->build(['controller' => 'Tjf040', '_base' => false])]); ?>
<?= $this->AspitFood->formEnd(); ?>
<?= $this->AspitFood->formCreate(NULL, ['id' => 'gotoTjf050Form', 'type' => 'post', 'url' => $this->Url->build(['controller' => 'Tjf050', '_base' => false])]); ?>
<?= $this->AspitFood->formEnd(); ?>
<?= $this->AspitFood->formCreate(NULL, ['id' => 'gotoTjr080Form', 'type' => 'post', 'url' => AspitPath::getBaseUrlOfAsp() . '/food/tj_order/tjr080/default.asp']); ?>
<?= $this->AspitFood->formEnd(); ?>
<?= $this->AspitFood->formCreate(NULL, ['id' => 'gotoTjf060Form', 'type' => 'post', 'url' => $this->Url->build(['controller' => 'Tjf060', '_base' => false])]); ?>
<input type="hidden" name="denpyoKubun" value="0">
<?= $this->AspitFood->formEnd(); ?>

<?= $this->AspitFood->formCreate(NULL, ['id' => 'downloadFileForm', 'type' => 'post', 'url' => $this->Url->build(['action' => 'downloadFile', '_base' => false])]); ?>
<?= $this->AspitFood->hidden('sourceType', ['val' => '']); ?>
<?= $this->AspitFood->hidden('shoriId', ['val' => '']); ?>
<?= $this->AspitFood->formEnd(); ?>
