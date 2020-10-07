<?php
/**
 * Aspit
 *
 * @noinspection SpellCheckingInspection 発注入力ではASP互換の名前を使っているためスペルチェックしない
 */

//インポート
use App\Common\Enum\ExtJsLib;
use App\Common\Enum\Food\CodeMethod;
use App\Common\Enum\PageLimit;
use App\View\AspitFoodView;

/**
 * 「発注入力」の初期表示のCTPファイル。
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
 * @var bool          $isAspit
 * @var bool          $isTenpo
 * ・コントローラーで設定したView変数
 * @var string        $minYear
 * @var string        $maxYear
 * @var mixed[]       $searchFormData
 * @var string        $chubunruiDisplayFlag
 * @var string        $nowDateTime
 * @var string        $useDateUseKubun
 * @var string        $hacchuSupportKubun
 * @var string        $urlHacchuStatusList
 * @var int           $parameterShortnessFlag
 * @var string        $searchRecordLimit
 * @version Rev 18.5.15  No.18_027 【ウオクニ】小分け可否設定、発注入力画面のPHP対応(s-845、s-857) 新規作成 by 松尾
 * @version Rev 20.1.20  No.73 iOS12,iOS13,iPadOS,Android9対応のための改修（s-1031） by 川村
 * @version Rev 20.5.25  No.131 PHP発注画面への「お気に入り」機能と「単価」列の追加（s-1061） by 松尾
 */
//ヘッダ固定のため、fixed_midashi.jsを利用
$this->addExtJsLib(ExtJsLib::FIXED_MIDASHI);
?>
<?php if ($parameterShortnessFlag !== '1'): ?>
    <?php $this->start('commandListLeft'); /*▼▼▼ コマンドリスト（左側）の開始 ▼▼▼*/ ?>
    <!--コマンドリスト（左側）-->
    <?php if ($searchFormData['hidTuikaHaisoKubun'] !== '1'): ?>
        <li id="commandSearchExecute_Registered" class="text-button command-button display-none">発注入力<br>済検索</li>
    <?php endif; ?>
    <?php $this->end(); /*▲▲▲ コマンドリスト（左側）の終了 ▲▲▲*/ ?>

    <?php $this->start('commandListRight'); /*▼▼▼ コマンドリスト（右側）の開始 ▼▼▼*/ ?>
    <!--コマンドリスト（右側）-->
    <li id="commandUpdate" class="text-button command-button command-important display-none">更新</li>

    <?php if ($searchFormData['hidSenimoto'] === 'THF100_Input' || $searchFormData['hidSenimoto'] === 'THF100_Circle'): ?>
        <li id="commandHacchuStatusList" class="text-button command-button display-none">発注状況<br>一覧<br>に戻る</li>
    <?php elseif ($searchFormData['hacchuStatusListCommandDisplayFlag']): ?>
        <li id="commandHacchuStatusList" class="text-button command-button display-none">発注状況<br>一覧</li>
    <?php endif; ?>

    <?php if ($searchFormData['hidSenimoto'] === 'THF010'): ?>
        <li id="commandHacchuConditionSetting" class="text-button command-button display-none">発注条件<br>設定<br>に戻る</li>
    <?php elseif ($searchFormData['hacchuCriteriaSettingCommandDisplayFlag']): ?>
        <li id="commandHacchuConditionSetting" class="text-button command-button display-none">発注条件<br>設定</li>
    <?php endif; ?>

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
                <table id="dateTimeDisplayArea">
                    <tr>
                        <td class="table-cell-center">現在の時刻</td>
                    </tr>
                    <tr>
                        <td class="table-cell-center"><span
                                    id="nowDateDisplayArea"><?= date_create($nowDateTime)->format('H:i') ?></span>
                        </td>
                    </tr>
                </table>
            </div>
            <?php if ($searchFormData['hidShiteiKamokuCD'] !== '0'): ?>
                <div>
                    <table id="shiteiKamokuDisplayArea">
                        <tr>
                            <td class="table-cell-center">指定科目</td>
                        </tr>
                        <tr>
                            <td class="table-cell-center">
                                <?= h($searchFormData['shiteiKamokuName']) ?>
                            </td>
                        </tr>
                    </table>
                </div>
            <?php endif; ?>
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

    <?= $this->AspitFood->hidden('hidSenimoto', ['value' => $searchFormData['hidSenimoto']]) ?>
    <?= $this->AspitFood->hidden('hidNohimbi', ['value' => $searchFormData['hidNohimbi']]) ?>
    <?= $this->AspitFood->hidden('nouhinDateSettingFlag', ['id' => 'nouhinDateSettingFlag', 'value' => $searchFormData['hidNohimbi'] === '' ? 'false' : 'true']) ?>
    <?= $this->AspitFood->hidden('hidZenBumonFlag', ['id' => 'idZenBumonFlag', 'value' => $searchFormData['hidZenBumonFlag']]) ?>
    <?= $this->AspitFood->hidden('hacchuSouteiDate', ['value' => $searchFormData['hidHatchuSoteibi']]) ?>
    <?= $this->AspitFood->hidden('baseDate', ['value' => $searchFormData['hidHatchuSoteibi']]) ?>
    <?= $this->AspitFood->hidden('useHacchuSupportFlag', ['value' => $searchFormData['useHacchuSupportFlag']]) ?>
    <?= $this->AspitFood->hidden('tanaoroshiDate', ['value' => $searchFormData['tanaoroshiDate']]) ?>
    <?= $this->AspitFood->hidden('dayCount_Master', ['value' => $searchFormData['dayCount_Master']]) ?>
    <?= $this->AspitFood->hidden('dayCount_Fact', ['value' => $searchFormData['dayCount_Fact']]) ?>
    <?= $this->AspitFood->hidden('hidShiteiKamokuCD', ['value' => $searchFormData['hidShiteiKamokuCD']]) ?>
    <?= $this->AspitFood->hidden('hidZenshuJissekiHyojiKubun', ['value' => $searchFormData['hidZenshuJissekiHyojiKubun']]); ?>
    <?= $this->AspitFood->hidden('hyojijunMeisho', ['value' => $searchFormData['hyojijunMeisho']]); ?>
    <?= $this->AspitFood->hidden('hyojijunSQL', ['value' => $searchFormData['hyojijunSQL']]); ?>
    <?= $this->AspitFood->hidden('hacchuAmountSettingKubun', ['value' => $searchFormData['hacchuAmountSettingKubun']]); ?>
    <?= $this->AspitFood->hidden('searchRecordLimit', ['value' => $searchRecordLimit]) ?>
    <?= $this->AspitFood->hidden('useDateUseKubun', ['value' => $useDateUseKubun]) ?>
    <?= $this->AspitFood->hidden('createDateTime_THF100', ['value' => $searchFormData['hidWorkCreateDateTime_THF100']]); ?>
    <?= $this->AspitFood->hidden('aspSessionID', ['value' => $searchFormData['hidAspSessionId']]); ?>

    <div class="criteria-tab-area flexbox-flex-end">
        <div>
            <div id="actionDisplayAllCriteria" class="reset-criteria-button text-button display-none">
                全項目表示
            </div>
        </div>
        <div>
            <div id="actionResetCriteria" class="reset-criteria-button text-button">
                <?= $this->AspitFood->resetIcon(); ?>入力リセット
            </div>
        </div>
    </div>
    <table id="criteriaTable" class="criteria-table">
        <tr id="criteriaRowHacchuDate"
            <?php if ($this->isPc()): ?>class="display-none"<?php endif; ?>>
            <td class="criteria-cell-label">
                発注想定日
            </td>
            <td>
                <?= h($searchFormData['stringHacchuDate']); ?>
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
        <tr>
            <td class="criteria-cell-label">
                <label for="displayOrder">表示順</label>
            </td>
            <td>
                <?= h($searchFormData["hyojijunMeisho"]) ?>
            </td>
        </tr>
        <?php if ($this->isTablet()): ?>
            <tr>
                <td class="criteria-cell-label">
                    <label>改ページ方法</label>
                </td>
                <td>
                    <?= $this->AspitFood->radio('pagingType', ['1' => 'ページめくり', '2' => 'スクロール読込'], ['value' => '1']) ?>
                </td>
            </tr>
        <?php endif; ?>
        <?php if ($searchFormData['hidNohimbi'] !== ''): ?>
            <tr>
                <td class="criteria-cell-label">
                    納品日
                </td>
                <td>
                    <div><?= h($searchFormData['stringNouhinDate']) ?></div>
                </td>
            </tr>
        <?php endif; ?>
        <?php if ($useDateUseKubun !== '0'): ?>
            <tr id="criteriaRowUseDate">
                <td class="criteria-cell-label">
                    使用日
                </td>
                <td>
                    <?= $this->AspitFood->radio('useDateKubun', ['1' => '全て', '2' => '日付指定', '3' => '納品日からの差分指定'],
                        ['val' => $searchFormData['hidNohimbi'] !== '' ? '2' : '3']) ?>
                    <div id="idUseDateKubun_All" class="display-none"></div>
                    <div id="idUseDateKubun_Date" class="display-none use-date-input-area">
                        <?= $this->AspitFood->nengappi('useDateYMD', $minYear, $maxYear, h($searchFormData['useDateYMD'])); ?>
                    </div>
                    <div id="idUseDateKubun_Sub" class="use-date-input-area">
                        納品日から <?= $this->AspitFood->numberselect('useDateSub', range(1, 9), ['value' => $searchFormData['useDateSubDay'], 'class' => 'numeric-2']); ?>
                        日後
                    </div>
                </td>
            </tr>
        <?php endif; ?>
        <?php if ($searchFormData['bumonExistFlag']): ?>
            <tr id="criteriaRowBumon">
                <td class="criteria-cell-label">
                    <label for="bumonCode">部門名</label>
                </td>
                <td>
                    <?php if ($searchFormData['hidZenBumonFlag'] === '1'): ?>
                        <div>全部門</div>
                        <?= $this->AspitFood->hidden('bumonCode', ['id' => 'bumonCode', 'value' => '0']) ?>
                    <?php else: ?>
                        <select name="bumonCode" id="bumonCode" class="criteria-selectbox"></select>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endif; ?>
        <tr id="criteriaRowHacchuBunrui">
            <td class="criteria-cell-label">
                <label for="hacchuBunrui">発注分類</label>
            </td>
            <td>
                <select name="hacchuBunrui" id="hacchuBunrui" class="criteria-selectbox"></select>
            </td>
        </tr>
        <tr <?php if ($searchFormData['hidKensakuHyojiKubun_Shiiresaki'] === '1'): ?>id="criteriaRowShiiresaki"<?php endif; ?>>
            <?php if ($searchFormData['hidSenimoto'] === 'THF100_Circle'): ?>
                <td class="criteria-cell-label">
                    <?= $this->AspitFood->hidden('isShiiresakiSelectbox', ['value' => 'false', 'id' => 'isShiiresakiSelectbox']) ?>
                    <label>仕入先名</label>
                </td>
                <td>
                    <?= h($searchFormData['hidShiiresakiMeisho']) ?>
                    <?= $this->AspitFood->hidden('shiiresakiAndDeliveryBumon', ['value' => $searchFormData['hidHaisoKubun'] . str_pad($searchFormData['hidShiiresakiCD'], 8, '0', STR_PAD_LEFT)]) ?>
                </td>
            <?php else: ?>
                <td class="criteria-cell-label-search" id="idShiiresakiSearch">
                    <?= $this->AspitFood->hidden('isShiiresakiSelectbox', ['value' => 'true', 'id' => 'isShiiresakiSelectbox']) ?>
                    <label>仕入先名<?= $this->AspitFood->loupeIcon(); ?></label>
                    <?php $this->addSearchLayerList('shiiresakiAndDeliveryBumon'); ?>
                </td>
                <td>
                    <select name="shiiresakiAndDeliveryBumon" id="shiiresakiAndDeliveryBumon"
                            class="criteria-selectbox"></select>
                </td>
            <?php endif; ?>
        </tr>
        <tr <?php if ($searchFormData['hidKensakuHyojiKubun_HaisoPattern']): ?>id="criteriaRowDeliveryPattern"<?php endif; ?>>
            <?php if ($searchFormData['hidSenimoto'] === 'THF100_Circle'): ?>
                <td class="criteria-cell-label">
                    <?= $this->AspitFood->hidden('isHaisoPatternSelectbox', ['value' => 'false', 'id' => 'isHaisoPatternSelectbox']) ?>
                    <label>配送パターン</label>
                </td>
                <td>
                    <?= h($searchFormData['hidHaisoPatternMeisho']) ?>
                    <?= $this->AspitFood->hidden('deliveryPatternCode', ['value' => $searchFormData['hidHaisoPatternCD']]) ?>
                </td>
            <?php else: ?>
                <td class="criteria-cell-label">
                    <?= $this->AspitFood->hidden('isHaisoPatternSelectbox', ['value' => 'true', 'id' => 'isHaisoPatternSelectbox']) ?>
                    <label for="deliveryPatternCode">配送パターン</label>
                </td>
                <td>
                    <select name="deliveryPatternCode" id="deliveryPatternCode" class="criteria-selectbox">
                    </select>
                </td>
            <?php endif; ?>
        </tr>
        <tr id="criteriaRowShokuzaiDaibunrui">
            <td class="criteria-cell-label">
                <label for="daiBunruiCode">食材大分類</label>
            </td>
            <td>
                <select name="daiBunruiCode" id="daiBunruiCode" class="criteria-selectbox"></select>
            </td>
        </tr>
        <?php if ($chubunruiDisplayFlag === "1"): ?>
            <tr id="criteriaRowShokuzaiChubunrui">
                <td class="criteria-cell-label">
                    <label for="chuBunruiCode">食材中分類</label>
                </td>
                <td>
                    <select name="chuBunruiCode" id="chuBunruiCode" class="criteria-selectbox"></select>
                </td>
            </tr>
        <?php endif; ?>
        <tr id="criteriaRowShokuzaiCode">
            <td class="criteria-cell-label">
                食材コード
            </td>
            <td>
                <div class="flexbox-flex-start">
                    <div id="shokuzaiCodeRangeArea">
                        <input type="text" name="shokuzaiCodeFrom" title="食材コード(開始)" maxlength="13"
                               class="alphabet"
                               value="<?= h($searchFormData['shokuzaiCodeFrom']) ?>"/>
                        ～
                        <input type="text" name="shokuzaiCodeTo" title="食材コード(終了)" maxlength="13"
                               class="alphabet"
                               value="<?= h($searchFormData['shokuzaiCodeTo']) ?>"/>
                    </div>
                    <div id="shokuzaiCodeListArea" class="display-none">
                    <textarea name="shokuzaiCodeList" id="shokuzaiCodeList" title="食材コード(複数)"
                              rows="5"><?= h($searchFormData['shokuzaiCodeList']) ?></textarea>
                    </div>
                    <div id="shokuzaiCodeMethodArea">
                        <?= $this->AspitFood->radio('shokuzaiCodeMethod', CodeMethod::getList(), ['val' => h($searchFormData['shokuzaiCodeMethod'])]); ?>
                    </div>
                </div>
            </td>
        </tr>
        <tr id="criteriaRowShokuzaiName">
            <td class="criteria-cell-label">
                食材名称
            </td>
            <td class="cell-criteria-field">
                ＊ <?= $this->AspitFood->text('shokuzaiName', 50); ?> ＊
            </td>
        </tr>
        <?php if ($searchFormData['useHacchuSupportFlag'] === '1'): ?>
            <tr id="criteriaRowHacchuPoint">
                <td class="criteria-cell-label">
                    発注点数量<br>
                    パターン
                </td>
                <td class="cell-criteria-field">
                    <?= $this->AspitFood->select('hacchuAmountPattern', $searchFormData['hacchuAmountPatternDataList']) ?>
                    <span class="hacchu-support-item display-none">で発注量を算出して検索</span>
                    <?= $this->AspitFood->hidden('hacchuAmountPatternName') ?>
                    &nbsp;
                    <?= $this->AspitFood->checkbox('overwriteCheckbox', ['id' => 'overwriteCheckbox', 'class' => 'hacchu-support-item display-none', 'value' => '1']) ?>
                    <label for="overwriteCheckbox" class="hacchu-support-item display-none">入力済分を上書きする</label>
                </td>
            </tr>
        <?php endif; ?>

    </table>
    <?php if (!$this->isTablet()): ?>
        <?= $this->AspitFood->hidden('pagingType', ['value' => '1']) ?>
    <?php endif; ?>
    <?php if ($useDateUseKubun === '0'): ?>
        <?= $this->AspitFood->hidden('useDateKubun', ['value' => '0']) ?>
    <?php endif; ?>
    <?php if (!$searchFormData['bumonExistFlag']): ?>
        <?= $this->AspitFood->hidden('bumonCode', ["value" => "0"]) ?>
    <?php endif; ?>
    <?= $this->AspitFood->hidden("tenpoCode", ["value" => $searchFormData['hidTenpoCD']]); ?>
    <?= $this->Form->end(); ?>
    <?php $this->end(); /*▲▲▲ 抽出条件コンテンツの終了 ▲▲▲*/ ?>

    <?php $this->start('requestAdditionContents'); /*▼▼▼ 要求部追加コンテンツの開始 ▼▼▼*/ ?>
    <div>
        <span id="idHacchuSouteiDate">【発注想定日】 ： <?= h($searchFormData['stringHacchuDate']) ?></span>
        <span>【店舗名】 ： <?= h($searchFormData["hidTenpoMeisho"]) ?></span>
    </div>
    <div id="requestAdditionFlexContainer" class="flexbox-space-between">
        <div id="requestAdditionFlexLeft">
        </div>
        <div id="actionSearch" class="request-action-button text-button">
            検索
        </div>
        <div id="requestAdditionFlexRight">&nbsp;</div>
    </div>
    <?php $this->end(); /*▲▲▲ 要求部追加コンテンツの終了 ▲▲▲*/ ?>

    <?php /*▼▼▼ 以降はメインコンテンツ部分 ▼▼▼*/ ?>
    <div id="messageContainer" class="display-none">
        <div class="flexbox-center">
            <span id="messageText" class="notice-message"></span>
        </div>
    </div>
    <div id="resultContainer" class="<?= h($this->isTablet() ? 'result-container-tablet' : '') ?>"></div>

    <?php /* 発注状況一覧遷移用 */ ?>
    <form id="frmTransitionTHF10P" method="post" action="<?= h($urlHacchuStatusList) ?>" target="_self"
          accept-charset="Shift_JIS">
        <?= $this->AspitFood->hidden('hidSenimoto', ['value' => 'THF020']);                                                                          //遷移元                   ?>
        <?= $this->AspitFood->hidden('hidSenimoto_Start', ['value' => $searchFormData['hidSenimoto_Start']]);                                        //遷移開始画面                   ?>
        <?= $this->AspitFood->hidden('hidTenpoCD', ['value' => $searchFormData['hidTenpoCD']]);                                                      //店舗コード                   ?>
        <?= $this->AspitFood->hidden('hidTenpoMeisho', ['value' => $searchFormData['hidTenpoMeisho']]);                                              //店舗名称                   ?>
        <?= $this->AspitFood->hidden('hidBumonCD', ['value' => $searchFormData['hidBumonCD']]);                                                      //部門コード変更フラグ                   ?>
        <?= $this->AspitFood->hidden('hidBumonCDChangedFlg', ['value' => $searchFormData['hidBumonCDChangedFlg']]);                                  //部門コード変更フラグ                   ?>
        <?= $this->AspitFood->hidden('hidZenBumonFlag', ['value' => $searchFormData['hidZenBumonFlag']]);                                            //全部門フラグ                   ?>
        <?= $this->AspitFood->hidden('hidBumonMeisho', ['value' => $searchFormData['hidBumonMeisho']]);                                              //部門名称                   ?>
        <?= $this->AspitFood->hidden('hidHatchuBunruiShubetsu', ['value' => $searchFormData['hidHatchuBunruiShubetsu']]);                            //発注分類種別                   ?>
        <?= $this->AspitFood->hidden('hidHatchuBunruiCD', ['value' => $searchFormData['hidHatchuBunruiCD']]);                                        //発注分類コード                   ?>
        <?= $this->AspitFood->hidden('hidZenshuJissekiHyojiKubun', ['value' => $searchFormData['hidZenshuJissekiHyojiKubun']]);                      //前週実績表示区分                   ?>
        <?= $this->AspitFood->hidden('hidJidoHyojiKubun', ['value' => $searchFormData['hidJidoHyojiKubun']]);                                        //自動表示区分                   ?>
        <?= $this->AspitFood->hidden('hidHyojiJun', ['value' => $searchFormData['hidHyojiJun']]);                                                    //表示順                   ?>
        <?= $this->AspitFood->hidden('hidHatchuSoteibi', ['value' => $searchFormData['hidHatchuSoteibi']]);                                          //発注想定日                   ?>
        <?= $this->AspitFood->hidden('hidShiteiKamokuCD', ['value' => $searchFormData['hidShiteiKamokuCD']]);                                        //指定科目コード                   ?>
        <?= $this->AspitFood->hidden('hidShiteiKamokuMeisho', ['value' => $searchFormData['hidShiteiKamokuMeisho']]);                                //指定科目名称                   ?>
        <?= $this->AspitFood->hidden('hidKensakuHyojiKubun_HatchuBunrui', ['value' => $searchFormData['hidKensakuHyojiKubun_HatchuBunrui']]);        //検索部発注分類表示区分                   ?>
        <?= $this->AspitFood->hidden('hidKensakuHyojiKubun_Shiiresaki', ['value' => $searchFormData['hidKensakuHyojiKubun_Shiiresaki']]);            //検索部仕入先表示区分                   ?>
        <?= $this->AspitFood->hidden('hidKensakuHyojiKubun_HaisoPattern', ['value' => $searchFormData['hidKensakuHyojiKubun_HaisoPattern']]);        //検索部配送ﾊﾟﾀｰﾝ表示区分                   ?>
        <?= $this->AspitFood->hidden('hidKensakuHyojiKubun_Daibunrui', ['value' => $searchFormData['hidKensakuHyojiKubun_Daibunrui']]);              //検索部食材大分類表示区分                   ?>
        <?= $this->AspitFood->hidden('hidKensakuHyojiKubun_Chubunrui', ['value' => $searchFormData['hidKensakuHyojiKubun_Chubunrui']]);              //検索部食材中分類表示区分                   ?>
        <?= $this->AspitFood->hidden('hidKensakuHyojiKubun_ShokuzaiCD', ['value' => $searchFormData['hidKensakuHyojiKubun_ShokuzaiCD']]);            //検索部食材コード表示区分                   ?>
        <?= $this->AspitFood->hidden('hidKensakuHyojiKubun_ShokuzaiMeisho', ['value' => $searchFormData['hidKensakuHyojiKubun_ShokuzaiMeisho']]);    //検索部食材名称表示区分                   ?>
        <?= $this->AspitFood->hidden('hidWorkCreateDateTime_THF100', ['value' => $searchFormData['hidWorkCreateDateTime_THF100']]);                  //ワーク作成日時(THF100)                   ?>
        <?= $this->AspitFood->hidden('hidBackInfo', ['value' => $searchFormData['hidBackInfo']]);                                                    //発注状況一覧からの遷移用                   ?>    </form>

    <?php $this->start('descriptions'); /*▼▼▼ 項目説明レイヤの開始 ▼▼▼*/ ?>
    <div class="layer-description" id="description_OBConfig">
        <div class="flexbox-space-between">
            <div class="title-main">「OB設定」の説明</div>
            <div>
                <div class="layer-closer-description layer-close-button text-button">
                    閉じる
                </div>
            </div>
        </div>
        <div class="description-text">
            発注基本マスタで設定した内容のオーダーブック設定を開きます。
        </div>
    </div>

    <div class="layer-description" id="description_summary">
        <div class="flexbox-space-between">
            <div class="title-main">「摘要」の説明</div>
            <div>
                <div class="layer-closer-description layer-close-button text-button">
                    閉じる
                </div>
            </div>
        </div>
        <div class="description-text">
            摘要文言の表示・入力
        </div>
    </div>

    <div class="layer-description" id="description_shokuzaiCode">
        <div class="flexbox-space-between">
            <div class="title-main">「食材コード」の説明</div>
            <div>
                <div class="layer-closer-description layer-close-button text-button">
                    閉じる
                </div>
            </div>
        </div>
        <div class="description-text">
            企業食材コード
        </div>
    </div>

    <div class="layer-description" id="description_shokuzaiName">
        <div class="flexbox-space-between">
            <div class="title-main">「食材名【規格】」の説明</div>
            <div>
                <div class="layer-closer-description layer-close-button text-button">
                    閉じる
                </div>
            </div>
        </div>
        <div class="description-text">
            食材名称＋規格
        </div>
    </div>

    <div class="layer-description" id="description_nouhinDate">
        <div class="flexbox-space-between">
            <div class="title-main">「納品日」の説明</div>
            <div>
                <div class="layer-closer-description layer-close-button text-button">
                    閉じる
                </div>
            </div>
        </div>
        <div class="description-text">
            納品日
        </div>
    </div>

    <div class="layer-description" id="description_useDate">
        <div class="flexbox-space-between">
            <div class="title-main">「使用日」の説明</div>
            <div>
                <div class="layer-closer-description layer-close-button text-button">
                    閉じる
                </div>
            </div>
        </div>
        <div class="description-text">
            明細に設定されている使用日を表示します。<br>
            使用日が指定されていない場合は"指定無し"と表示されます。<br>
            使用日が納品日よりも過去の場合は赤文字で表示され、<br>
            この場合は数量を入力する事は出来ません。<br>
        </div>
    </div>

    <div class="layer-description" id="description_haisouPattern">
        <div class="flexbox-space-between">
            <div class="title-main">「配送パターン」の説明</div>
            <div>
                <div class="layer-closer-description layer-close-button text-button">
                    閉じる
                </div>
            </div>
        </div>
        <div class="description-text">
            配送パターン
        </div>
    </div>

    <div class="layer-description" id="description_hacchuAmount">
        <div class="flexbox-space-between">
            <div class="title-main">「発注量」の説明</div>
            <div>
                <div class="layer-closer-description layer-close-button text-button">
                    閉じる
                </div>
            </div>
        </div>
        <div class="description-text">
            発注量
        </div>
    </div>

    <div class="layer-description" id="description_hacchuShimeFinishedAmount">
        <div class="flexbox-space-between">
            <div class="title-main">「発注締済量」の説明</div>
            <div>
                <div class="layer-closer-description layer-close-button text-button">
                    閉じる
                </div>
            </div>
        </div>
        <div class="description-text">
            発注締済量
        </div>
    </div>

    <div class="layer-description" id="description_totalHacchuAmount">
        <div class="flexbox-space-between">
            <div class="title-main">「合計発注量」の説明</div>
            <div>
                <div class="layer-closer-description layer-close-button text-button">
                    閉じる
                </div>
            </div>
        </div>
        <div class="description-text">
            合計発注量
        </div>
    </div>

    <div class="layer-description" id="description_hacchuUnit">
        <div class="flexbox-space-between">
            <div class="title-main">「発注単位」の説明</div>
            <div>
                <div class="layer-closer-description layer-close-button text-button">
                    閉じる
                </div>
            </div>
        </div>
        <div class="description-text">
            発注数１あたりの単位
        </div>
    </div>

    <div class="layer-description" id="description_irisu">
        <div class="flexbox-space-between">
            <div class="title-main">「入数」の説明</div>
            <div>
                <div class="layer-closer-description layer-close-button text-button">
                    閉じる
                </div>
            </div>
        </div>
        <div class="description-text">
            発注単位あたりの入数
        </div>
    </div>

    <div class="layer-description" id="description_tanka">
        <div class="flexbox-space-between">
            <div class="title-main">「単価」の説明</div>
            <div>
                <div class="layer-closer-description layer-close-button text-button">
                    閉じる
                </div>
            </div>
        </div>
        <div class="description-text">
            単価
        </div>
    </div>

    <div class="layer-description" id="description_hacchuTanka">
        <div class="flexbox-space-between">
            <div class="title-main">「発注単価」の説明</div>
            <div>
                <div class="layer-closer-description layer-close-button text-button">
                    閉じる
                </div>
            </div>
        </div>
        <div class="description-text">
            入数×単価
        </div>
    </div>

    <div class="layer-description" id="description_kingaku">
        <div class="flexbox-space-between">
            <div class="title-main">「金額」の説明</div>
            <div>
                <div class="layer-closer-description layer-close-button text-button">
                    閉じる
                </div>
            </div>
        </div>
        <div class="description-text">
            発注量×入数×単価
        </div>
    </div>

    <div class="layer-description" id="description_previousWeekAmount">
        <div class="flexbox-space-between">
            <div class="title-main">「前週実績」の説明</div>
            <div>
                <div class="layer-closer-description layer-close-button text-button">
                    閉じる
                </div>
            </div>
        </div>
        <div class="description-text">
            前週同曜日の発注実績
        </div>
        <div class="attention-font-color">
            ※本部専用機能である「発注基本マスタ」にある「発注入力項目制御設定」で本項目を非表示にすると<br>
            検索実行から当画面が表示されるまでの時間が早くなります。<br>
            ※ご利用の環境やネットワークの負荷状況によっては、早くならないケースがございますのでご了承ください。<br>
        </div>
    </div>

    <div class="layer-description" id="description_previousHacchuDate">
        <div class="flexbox-space-between">
            <div class="title-main">「前回発注日」の説明</div>
            <div>
                <div class="layer-closer-description layer-close-button text-button">
                    閉じる
                </div>
            </div>
        </div>
        <div class="description-text">
            前回発注を行った日
        </div>
    </div>

    <div class="layer-description" id="description_previousAmount">
        <div class="flexbox-space-between">
            <div class="title-main">「前回実績」の説明</div>
            <div>
                <div class="layer-closer-description layer-close-button text-button">
                    閉じる
                </div>
            </div>
        </div>
        <div class="description-text">
            前回の発注実績
        </div>
    </div>

    <div class="layer-description" id="description_shiiresakiName">
        <div class="flexbox-space-between">
            <div class="title-main">「仕入先名」の説明</div>
            <div>
                <div class="layer-closer-description layer-close-button text-button">
                    閉じる
                </div>
            </div>
        </div>
        <div class="description-text">
            仕入先業者名
        </div>
    </div>

    <div class="layer-description" id="description_daibunruiName">
        <div class="flexbox-space-between">
            <div class="title-main">「大分類名」の説明</div>
            <div>
                <div class="layer-closer-description layer-close-button text-button">
                    閉じる
                </div>
            </div>
        </div>
        <div class="description-text">
            大分類名
        </div>
    </div>

    <div class="layer-description" id="description_chubunruiName">
        <div class="flexbox-space-between">
            <div class="title-main">「中分類名」の説明</div>
            <div>
                <div class="layer-closer-description layer-close-button text-button">
                    閉じる
                </div>
            </div>
        </div>
        <div class="description-text">
            中分類名
        </div>
    </div>

    <div class="layer-description" id="description_unit">
        <div class="flexbox-space-between">
            <div class="title-main">「単位」の説明</div>
            <div>
                <div class="layer-closer-description layer-close-button text-button">
                    閉じる
                </div>
            </div>
        </div>
        <div class="description-text">
            単価あたりの単位
        </div>
    </div>

    <div class="layer-description" id="description_autoCalculateAmount">
        <div class="flexbox-space-between">
            <div class="title-main">「自動計算分(発注単位)」の説明</div>
            <div>
                <div class="layer-closer-description layer-close-button text-button">
                    閉じる
                </div>
            </div>
        </div>
        <div class="description-text">
            発注支援機能を使用して発注量を自動計算した値(単価単位)です。<br>
            かっこ内は発注単位の値です。
        </div>
    </div>

    <div class="layer-description" id="description_tanaoroshiNumber">
        <div class="flexbox-space-between">
            <div class="title-main">「棚卸数」の説明</div>
            <div>
                <div class="layer-closer-description layer-close-button text-button">
                    閉じる
                </div>
            </div>
        </div>
        <div class="description-text">
            棚卸数
        </div>
    </div>

    <div class="layer-description" id="description_hacchuMethod">
        <div class="flexbox-space-between">
            <div class="title-main">「発注方法」の説明</div>
            <div>
                <div class="layer-closer-description layer-close-button text-button">
                    閉じる
                </div>
            </div>
        </div>
        <div class="description-text">
            発注支援機能を使用する際の発注方法(適正・適正(発注点=適正在庫数)・定量)です。
        </div>
    </div>

    <div class="layer-description" id="description_hacchuPoint">
        <div class="flexbox-space-between">
            <div class="title-main">「発注点」の説明</div>
            <div>
                <div class="layer-closer-description layer-close-button text-button">
                    閉じる
                </div>
            </div>
        </div>
        <div class="description-text">
            在庫が発注点を下回った場合、自動計算を行います。
        </div>
    </div>

    <div class="layer-description" id="description_zaiko">
        <div class="flexbox-space-between">
            <div class="title-main">「適正在庫」の説明</div>
            <div>
                <div class="layer-closer-description layer-close-button text-button">
                    閉じる
                </div>
            </div>
        </div>
        <div class="description-text">
            適正在庫で自動計算を実行する際の適正在庫数です。<br>
            適正在庫数－棚卸数が自動計算分となります。
        </div>
    </div>

    <div class="layer-description" id="description_constAmount">
        <div class="flexbox-space-between">
            <div class="title-main">「定量数(発注単位)」の説明</div>
            <div>
                <div class="layer-closer-description layer-close-button text-button">
                    閉じる
                </div>
            </div>
        </div>
        <div class="description-text">
            定量で自動計算を実行する際の定量発注数(単価単位)です。<br>
            かっこ内は発注単位の値です。
        </div>
    </div>
    <?php $this->end(); /*▲▲▲ 項目説明レイヤの終了 ▲▲▲*/ ?>
<?php else: ?>
    <?= $this->AspitFood->hidden('backToMenuPath', ['value' => $urlOfBackToMenu]) ?>
    <?= $this->AspitFood->hidden('backToMenuPathExistsFlag', ['value' => $urlOfBackToMenu ? '1' : '0']) ?>
<?php endif; ?>
