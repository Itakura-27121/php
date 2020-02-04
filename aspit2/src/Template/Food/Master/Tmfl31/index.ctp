<?php
//インポート
use App\Common\Enum\Food\CodeMethod;
use App\Common\Enum\Food\NameMethod;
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
 * @var bool          $isPopup
 * @var string        $fcmode
 * @var string        $tenpoKubun
 * @var string        $baseDate
 * @var bool          $isAspit
 * @var bool          $isTenpo
 * ・コントローラーで設定したView変数
 * @var mixed[]       $searchFormData
 */
?>

<?php $this->start('commandListLeft'); /*▼▼▼ コマンドリスト（左側）の開始 ▼▼▼*/ ?>
    <!--コマンドリスト（左側）-->
    <li id="commandWarning" class="text-button command-button">警告設定</li>
    <li id="commandWarningSetting" class="text-button command-button">警告<br>パターン<br>設定</li>
    <li id="commandWarningSelect" class="text-button command-button">警告<br>パターン<br>選択</li>
<?php $this->end(); /*▲▲▲ コマンドリスト（左側）の終了 ▲▲▲*/ ?>

<?php $this->start('commandListRight'); /*▼▼▼ コマンドリスト（右側）の開始 ▼▼▼*/ ?>
    <!--コマンドリスト（右側）-->
    <li id="commandShowLayer" class="text-button command-button command-important display-none">新規登録</li>
    <li id="commandUpdate" class="text-button command-button command-important display-none">更新</li>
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
    <table id="criteriaTable" class="criteria-table">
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
                <label>パターンコード</label>
            </td>
            <td>
                <div class="flexbox-flex-start">
                    <div id="protoCodeRangeArea">
                        <?= $this->AspitFood->text('patternCodeFrom', 4, ['class' => 'numeric-4']); ?>
                        ～
                        <?= $this->AspitFood->text('patternCodeTo', 4, ['class' => 'numeric-4']); ?>
                    </div>
                    <div id="protoCodeMethodArea">
                        <?= $this->AspitFood->radio('patternCodeMethod', CodeMethod::getLimitedList(), ['val' => CodeMethod::VALUE]); ?>
                    </div>
                </div>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                <label class="">
                    パターン名
                </label>
            </td>
            <td>
                <div class="flexbox-flex-start">
                    <div id="patternNameArea">
                        <?= $this->AspitFood->text('patternNameSearch', 50, ['class' => '']); ?>
                    </div>
                    <div id="patternNameMethodArea">
                        <?= $this->AspitFood->radio('patternNameMethod', NameMethod::getList(), ['val' => NameMethod::FUZZY_SEARCH]); ?>
                    </div>
                </div>
            </td>
        </tr>
    </table>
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


<?php /*▼▼▼ 以降はメインコンテンツ部分 ▼▼▼*/ ?>
    <div id="messageContainer" class="display-none">
        <div class="flexbox-center">
            <span id="messageText" class="notice-message"></span>
        </div>
    </div>
    <div id="resultContainer">
    </div>

<?= $this->AspitFood->formCreate(NULL, ['id' => 'movePageForm', 'type' => 'post']); ?>
    <input type="hidden" name="fcmode" value="<?= h($fcmode) ?>">
<?= $this->AspitFood->formEnd(); ?>

<?php $this->start('descriptions'); /*▼▼▼ 項目説明レイヤの開始 ▼▼▼*/ ?>
    <div class="layer-description" id="description_SearchName">
        <div class="flexbox-space-between">
            <div class="title-main">「警告残業時間」の説明</div>
            <div>
                <div class="layer-closer-description layer-close-button text-button">
                    閉じる
                </div>
            </div>
        </div>
        <div class="description-text">
            例）10/2時点　週初曜日が月曜日の場合
            <table class="border-table sub-table">
                <tr>
                    <td>
                    </td>
                    <td class="criteria-cell-label header-table-head" colspan="7">
                        ・1週間ごとの累計残業時間　＝　当週の累計残業時間が対象
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label header-table-head table-cell-center">当週</td>
                    <td class="table-cell-center">月<br>10/1</td>
                    <td class="table-cell-center">火<br>10/2</td>
                    <td class="table-cell-center">水<br>10/3</td>
                    <td class="table-cell-center">木<br>10/4</td>
                    <td class="table-cell-center">金<br>10/5</td>
                    <td class="table-cell-center">土<br>10/6</td>
                    <td class="table-cell-center">日<br>10/7</td>
                </tr>
            </table>
            <div>
                <table class="border-table sub-table">
                    <tr>
                        <td>
                        </td>
                        <td class="criteria-cell-label header-table-head" colspan="7">
                            ・2週間ごとの累計残業時間　＝　当週～前週の累計残業時間が対象
                        </td>
                    </tr>
                    <tr>
                        <td class="criteria-cell-label header-table-head table-cell-center">当週</td>
                        <td class="table-cell-center">月<br>10/1</td>
                        <td class="table-cell-center">火<br>10/2</td>
                        <td class="table-cell-center">水<br>10/3</td>
                        <td class="table-cell-center">木<br>10/4</td>
                        <td class="table-cell-center">金<br>10/5</td>
                        <td class="table-cell-center">土<br>10/6</td>
                        <td class="table-cell-center">日<br>10/7</td>
                    </tr>
                    <tr>
                        <td class="criteria-cell-label header-table-head table-cell-center">前週</td>
                        <td class="table-cell-center">月<br>9/24</td>
                        <td class="table-cell-center">火<br>9/25</td>
                        <td class="table-cell-center">水<br>9/26</td>
                        <td class="table-cell-center">木<br>9/27</td>
                        <td class="table-cell-center">金<br>9/28</td>
                        <td class="table-cell-center">土<br>9/29</td>
                        <td class="table-cell-center">日<br>9/30</td>
                    </tr>
                </table>
            </div>
            <div>
                <table class="border-table sub-table">
                    <tr>
                        <td>
                        </td>
                        <td class="criteria-cell-label header-table-head" colspan="7">
                            ・4週間ごとの累計残業時間　＝　当週～3週前の累計残業時間が対象
                        </td>
                    </tr>
                    <tr>
                        <td class="criteria-cell-label header-table-head table-cell-center">当週</td>
                        <td class="table-cell-center">月<br>10/1</td>
                        <td class="table-cell-center">火<br>10/2</td>
                        <td class="table-cell-center">水<br>10/3</td>
                        <td class="table-cell-center">木<br>10/4</td>
                        <td class="table-cell-center">金<br>10/5</td>
                        <td class="table-cell-center">土<br>10/6</td>
                        <td class="table-cell-center">日<br>10/7</td>
                    </tr>
                    <tr>
                        <td class="criteria-cell-label header-table-head table-cell-center">前週</td>
                        <td class="table-cell-center">月<br>9/24</td>
                        <td class="table-cell-center">火<br>9/25</td>
                        <td class="table-cell-center">水<br>9/26</td>
                        <td class="table-cell-center">木<br>9/27</td>
                        <td class="table-cell-center">金<br>9/28</td>
                        <td class="table-cell-center">土<br>9/29</td>
                        <td class="table-cell-center">日<br>9/30</td>
                    </tr>
                    <tr>
                        <td class="criteria-cell-label header-table-head table-cell-center">前々週</td>
                        <td class="table-cell-center">月<br>9/17</td>
                        <td class="table-cell-center">火<br>9/18</td>
                        <td class="table-cell-center">水<br>9/19</td>
                        <td class="table-cell-center">木<br>9/20</td>
                        <td class="table-cell-center">金<br>9/21</td>
                        <td class="table-cell-center">土<br>9/22</td>
                        <td class="table-cell-center">日<br>9/23</td>
                    </tr>
                    <tr>
                        <td class="criteria-cell-label header-table-head table-cell-center">3週前</td>
                        <td class="table-cell-center">月<br>9/10</td>
                        <td class="table-cell-center">火<br>9/11</td>
                        <td class="table-cell-center">水<br>9/12</td>
                        <td class="table-cell-center">木<br>9/13</td>
                        <td class="table-cell-center">金<br>9/14</td>
                        <td class="table-cell-center">土<br>9/15</td>
                        <td class="table-cell-center">日<br>9/16</td>
                    </tr>
                </table>
            </div>
            <div class="mar-lef50">・１ヶ月の累計残業時間　＝　当月度の累計残業時間が対象</div>
            <div class="mar-lef50">・２ヶ月の累計残業時間　＝　当月度～前月度の累計残業時間が対象</div>
            <div class="mar-lef50">・３ヶ月の累計残業時間　＝　当月度～前々月度の累計残業時間が対象</div>
            <div class="mar-lef50">・１年間の累計残業時間　＝　当年度の累計残業時間が対象</div>
        </div>
    </div>
    <div class="layer-description" id="description_minAmount">
        <div class="flexbox-space-between">
            <div class="title-main">「１ヶ月の残業時間警告」の説明</div>
            <div>
                <div class="layer-closer-description layer-close-button text-button">
                    閉じる
                </div>
            </div>
        </div>
        <div class="description-text">
            <span>月度開始の1日目から〇日目までの累計残業時間の警告設定を<br/>
            任意の日数と時間で、4項目まで設定可能です。</span>
            <br/><br/>
            <div>例①）設定1＝1日目～7日目まで　10時間</div>
            <div class="mar-lef32">月度開始の1日目から7日目までの累計残業時間が、10時間を超えた場合に警告をだす。</div>
            <div class="mar-lef32">設定2＝1日目～14日目まで　20時間</div>
            <div class="mar-lef32">月度開始の1日目から14日目までの累計残業時間が、20時間を超えた場合に警告をだす。</div>
            <div class="mar-lef32">設定3＝1日目～20日目まで　30時間</div>
            <div class="mar-lef32">月度開始の1日目から20日目までの累計残業時間が、30時間を超えた場合に警告をだす。</div>
            <div class="mar-lef32">設定4＝1日目～28日目まで　43時間</div>
            <div class="mar-lef32">月度開始の1日目から28日目までの累計残業時間が、43時間を超えた場合に警告をだす。</div>
            <br/>
            <div class="mar-lef32">例②）設定1＝1日目～15日目まで　25時間</div>
            <div class="mar-lef32">月度開始の1日目から15日目までの累計残業時間が、25時間を超えた場合に警告をだす。</div>
            <div class="mar-lef32">設定2＝1日目～27日目まで　40時間</div>
            <div class="mar-lef32">月度開始の1日目から27日目までの累計残業時間が、40時間を超えた場合に警告をだす。</div>
            <br/>
            <div>※設定1～4全てに設定を行う必要はありません。</div>

        </div>
    </div>
<?php $this->end(); /*▲▲▲ 項目説明レイヤの終了 ▲▲▲*/ ?>