<?php
//インポート
use App\Common\Enum\Food\CodeMethod;
use App\Common\Enum\Food\FcMode;
use App\Common\Enum\Food\NameMethod;
use App\Common\Item\Food\Kintai\KintaiMaster;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\Master\Tmf611Controller;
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
 * @var mixed[]       $fixedTime_lastYear
 * @var mixed[]       $fixedTime_thisYear
 * @var mixed[]       $fixedTime_nextYear
 * @var bool          $isInsert
 * @var mixed[]       $hourList
 * @var mixed[]       $minuteList
 * @var mixed[]       $shainData
 * @var mixed[]       $kintaiBaseMasterData
 * @var mixed[]       $kigyoChangePatternList
 * @var mixed[]       $changeWorkPatternList
 * @var mixed[]       $minuteFiveList
 * @version  Rev 18.4.9   No.17_001 勤怠大改修PJ_1次（s-682） 新規作成 by 吉村み
 * @version  Rev 19.2.1   No.17_089 勤怠大改修PJ_3次（s-682） 有休対応 by 吉村み
 * @version  Rev 20.5.12  No.112 テストデータ作成自動化 by 松尾
 * @version  Rev 21.9.29  No.243 勤怠シフトアプリ by 川上
 * @version  Rev 23.5.9  V2A9-443 勤務設定時間単位の細分化（s-1174） by 吉田
 * @version  Rev 24.3.27  V2A9-980 従業員マスタ 勤務承認設定の複写仕様変更 (s-1299) by 鶴丸
 * @version  Rev 25.4.4   V2A9-1100 所属店舗変更時の注意喚起対応（s-1356） by 山下
 */
?>

<?php $this->start('commandListLeft'); /*▼▼▼ コマンドリスト（左側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（左側）-->
<?php if (!$isInsert): ?>
    <li id="commandCopy" class="text-button command-button display-none">複写登録</li>
<?php endif; ?>
<?php /*TODO: ３次のみ有効*/ ?>
<?php if (true): ?>
    <?php /* 新規登録と複写登録は非表示*/ ?>
    <li id="paidHolidayKanri" class="text-button command-button display-none">有休管理</li>
<?php endif; ?>
<?php $this->end(); /*▲▲▲ コマンドリスト（左側）の終了 ▲▲▲*/ ?>

<?php $this->start('commandListRight'); /*▼▼▼ コマンドリスト（右側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（右側）-->
<li id="commandUpdate" class="text-button command-button command-important display-none">更新</li>
<li id="commandClose" class="text-button command-button">閉じる</li>
<?php $this->end(); /*▲▲▲ コマンドリスト（右側）の終了 ▲▲▲*/ ?>

<?php $this->start('titleContents'); /*▼▼▼ タイトルコンテンツの開始 ▼▼▼*/ ?>
<!--タイトルコンテンツ-->
<div class="flexbox-space-between">
    <div>
        <div class="title-main"><?= h($mainTitle); ?></div>
        <div class="title-sub"><?= lfToBr(h($subTitle)); ?></div>
    </div>
</div>
<div id="messageContainer" class="display-none" style="padding-bottom: 30px;">
    <div class="flexbox-center">
        <span id="messageText" class="notice-message"></span>
    </div>
    <div id="linkToTBF320" class="reset-criteria-button text-button display-none">
        違算人件費チェック/再計算へ
    </div>
</div>
<?php $this->end(); /*▲▲▲ タイトルコンテンツの終了 ▲▲▲*/ ?>

<?php $this->start('criteriaContents'); /*▼▼▼ 抽出条件コンテンツの開始 ▼▼▼*/ ?>
<!--抽出条件コンテンツ-->
<?= $this->AspitFood->formCreate(NULL, ['id' => 'searchForm', 'type' => 'post']); ?>
<div class="criteria-tab-area flexbox-space-between">
    <div id="criteriaTab_base" class="criteria-tab-item criteria-tab-item-on">基本</div>
    <div id="criteriaTab_personalCost" class="criteria-tab-item criteria-tab-item-off">人件費</div>
    <div id="criteriaTab_otherwise" class="criteria-tab-item criteria-tab-item-off">研修・警告</div>
    <div id="criteriaTab_workSettings" class="criteria-tab-item criteria-tab-item-off">勤務設定</div>
    <div id="criteriaTab_fixedTimeSettings" class="criteria-tab-item criteria-tab-item-off">所定時間・日数</div>
    <div id="criteriaTab_ouenSakiSettings" class="criteria-tab-item criteria-tab-item-off">応援設定</div>
    <div class="criteria-tab-after">
        <div class="flexbox-space-between">
            <div id="actionShowFinalEmployeeCodeSearchLayer" class="reset-criteria-button text-button">
                <?= $this->AspitFood->loupeIcon(); ?>最終番号検索
            </div>
            <div>
                <div id="actionResetCriteria" class="reset-criteria-button text-button">
                    <?= $this->AspitFood->resetIcon(); ?>入力リセット
                </div>
            </div>
        </div>
    </div>
</div>
<div class="criteria-tab-content" id="criteriaTabContent_base">
    <table id="criteriaTable" class="criteria-table">
        <?php if (h($searchFormData['fcMode']) === FcMode::FC_SEE): ?>
            <tr>
                <td class="criteria-cell-label">
                    <label>企業名</label>
                </td>
                <td colspan="3">
                    <?= $this->AspitFood->select('kigyo', [], ['class' => 'width-full display-none', 'multiple' => false]) ?>
                    <span id="kigyoName" class="display-none"><?= h($shainData['企業略称']) ?></span>
                    <?= $this->AspitFood->hidden('hidKigyoCode', ['val' => h($shainData['企業CD'])]); ?>
                </td>
            </tr>
        <?php endif; ?>
        <tr>
            <td class="criteria-cell-label item-name" nowrap>
                <label>従業員コード</label>
            </td>
            <td class="display-content">
                <?= $this->AspitFood->text('employeeCode', 8, ['class' => 'numeric-8 display-none fixed-time-select']); ?>
                <span id="lblEmployeeCode" class="display-none"><?= h($shainData['表示用社員CD']) ?></span>
                <?php if ($kintaiBaseMasterData['ｼﾌﾄ使用区分'] !== KintaiMaster::SHIFT_USE_KUBUN_BEFORE_2012): ?>
                    <?php /*TODO: シフト実装まで*/ ?>
                    <div id="changeEmployeeCode" class="reset-criteria-button text-button change-employee-code">
                        従業員コード変更
                    </div>
                <?php endif; ?>
                <?= $this->AspitFood->hidden('hidEmployeeCode', ['val' => h($shainData['社員CD'])]); ?>
                <span id="requiredIcon" class="display-none">
                    <?= $this->AspitFood->requiredIcon(); ?>
                </span>
            </td>
            <td class="criteria-cell-label item-name" nowrap>
                <label class="description">
                    従業員区分<?= $this->AspitFood->cautionIcon(['title' => Tmf611Controller::WARNING_MESSAGE]); ?>
                    <input type="hidden" class="id" value="description_employeeKubun">
                </label>
            </td>
            <td class="display-content">
                <?= $this->AspitFood->select('employeeKubun', $shainData['従業員区分リスト'], ['class' => 'width-full fixed-time-select', 'val' => h($shainData['社員区分'])]); ?>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                <label>氏名</label>
            </td>
            <td>
                <?= $this->AspitFood->text('employeeName', 20, ['class' => 'text-small', 'val' => $shainData['氏名']]) ?>
                (全角10文字まで)
                <?= $this->AspitFood->requiredIcon(); ?>
            </td>
            <td class="criteria-cell-label">
                <label>ｶﾅ氏名</label>
            </td>
            <td>
                <?= $this->AspitFood->text('employeeKanaName', 20, ['class' => 'text-small', 'val' => $shainData['ｶﾅ氏名']]) ?>
                (半角20文字まで)
                <?= $this->AspitFood->requiredIcon(); ?>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                <label>入社年月日</label>
            </td>
            <td>
                <?= $this->AspitFood->nengappi('hireDate', 1900, 2999, $shainData['入社年月日'], ['unlimitedYear' => true]); ?>
                <?= $this->AspitFood->requiredIcon(); ?>
            </td>
            <td class="criteria-cell-label">
                <label>退社年月日</label>
            </td>
            <td>
                <?= $this->AspitFood->nengappi('retireeDate', 1900, 2999, $shainData['退社年月日'], ['prependBlank' => true, 'unlimitedYear' => true]); ?>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                <label>新店開始日</label>
            </td>
            <td colspan="3">
                <?= $this->AspitFood->nengappi('newTenpoStartDate', 1900, 2999, $shainData['新店舗開始日'], ['prependBlank' => true, 'unlimitedYear' => true, 'class' => 'fixed-time-select']); ?>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label" colspan="2">
                <label>所属</label>
            </td>
            <td class="criteria-cell-label" colspan="2">
                <label>新所属</label>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                <label>店舗名</label>
            </td>
            <td>
                <div class="tenpo-container">
                    <?= $this->AspitFood->select('tenpo', [], ['class' => 'width-full fixed-time-select', 'multiple' => false]) ?>
                    <?php if (!$isInsert): ?>
                        <span id="lblTenpoName" class="width-full"></span>
                        <div id="changeTenpoDisplay" class="reset-criteria-button text-button change-tenpo-code">
                            所属店舗変更<?= $this->AspitFood->cautionIcon(['title' => Tmf611Controller::WARNING_MESSAGE]); ?>
                        </div>
                    <?php endif; ?>
                </div>
                <?= $this->AspitFood->hidden('hidTenpo', ['val' => h($shainData['hid店舗CD'])]); ?>
                <?= $this->AspitFood->hidden('closeTenpoCode', ['val' => h($shainData['閉店店舗CD'])]); ?>
                <?= $this->AspitFood->hidden('closeTenpoName', ['val' => h($shainData['閉店店舗名称'])]); ?>
            </td>
            <td class="criteria-cell-label">
                <label>新店舗名</label>
            </td>
            <td>
                <?= $this->AspitFood->select('newTenpo', [], ['class' => 'width-full fixed-time-select', 'multiple' => false]) ?>
                <?= $this->AspitFood->hidden('hidNewTenpo', ['val' => h($shainData['hid新店舗CD'])]); ?>
                <?= $this->AspitFood->hidden('closeNewTenpoCode', ['val' => h($shainData['新閉店店舗CD'])]); ?>
                <?= $this->AspitFood->hidden('closeNewTenpoName', ['val' => h($shainData['新閉店店舗名称'])]); ?>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                <label>部署名</label>
            </td>
            <td>
                <?= $this->AspitFood->select('busho', [], ['class' => 'width-full', 'multiple' => false]) ?>
                <?= $this->AspitFood->hidden('hidBusho', ['val' => h($shainData['部署CD'])]); ?>
            </td>
            <td class="criteria-cell-label">
                <label>新部署名</label>
            </td>
            <td>
                <?= $this->AspitFood->select('newBusho', [], ['class' => 'width-full', 'multiple' => false]) ?>
                <?= $this->AspitFood->hidden('hidNewBusho', ['val' => h($shainData['新部署CD'])]); ?>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label" rowspan="3">
                <label>管理区分</label>
            </td>
            <td colspan="3">
                <?= $this->AspitFood->select('kanriKubun1', [], ['class' => 'width-full kanri-kubun-and']) ?>
                <?= $this->AspitFood->hidden('hidKanriKubun1', ['val' => h($shainData['管理区分'])]); ?>
            </td>
        </tr>
        <tr>
            <td colspan="3">
                <?= $this->AspitFood->select('kanriKubun2', [], ['class' => 'width-full kanri-kubun-and']) ?>
                <?= $this->AspitFood->hidden('hidKanriKubun2', ['val' => h($shainData['管理区分2'])]); ?>
            </td>
        </tr>
        <tr>
            <td colspan="3">
                <?= $this->AspitFood->select('kanriKubun3', [], ['class' => 'width-full kanri-kubun-and']) ?>
                <?= $this->AspitFood->hidden('hidKanriKubun3', ['val' => h($shainData['管理区分3'])]); ?>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                <label>応援可否</label>
            </td>
            <td>
                <?= $this->AspitFood->select('ouenPropriety', ['0' => '無', '1' => '有'], ['class' => 'width-full', 'val' => h($shainData['応援区分'])]) ?>
            </td>
            <td class="criteria-cell-label">
                <label>ｼﾌﾄ用ﾗﾝｸ</label>
            </td>
            <td>
                <?= $this->AspitFood->select('shiftRank', ['0' => 'A', '1' => 'B', '2' => 'C'], ['class' => 'width-full', 'val' => h($shainData['ｼﾌﾄ用ﾗﾝｸ'])]); ?>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label item-name">
                <label>出勤管理区分</label>
            </td>
            <td>
                <?= $this->AspitFood->select('workStartKanriKubun', ['0' => '出退勤管理', '1' => '出勤管理'], ['class' => 'width-full', 'val' => h($shainData['出退勤管理区分'])]) ?>
            </td>
            <td class="criteria-cell-label">
                <label>控除</label>
            </td>
            <td>
                <?= $this->AspitFood->select('koujo', ['0' => '無', '1' => '有'], ['class' => 'width-full', 'val' => h($shainData['控除'])]) ?>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                <label>ﾒｰﾙｱﾄﾞﾚｽ</label>
            </td>
            <td colspan="3" class="display-content">
                <?= $this->AspitFood->text('emailAddress', 50, ['class' => 'text-big', 'val' => $shainData['ﾒｰﾙｱﾄﾞﾚｽ']]) ?>
                (半角50文字まで)
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                <label>備考</label>
            </td>
            <td colspan="3">
                <?= $this->AspitFood->text('remarks', 100, ['class' => 'text-big', 'val' => $shainData['備考']]) ?>
                (全角50文字まで)
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                <label>評価</label>
            </td>
            <td colspan="3">
                <?= $this->AspitFood->text('evaluation', 20, ['class' => 'text-big', 'val' => $shainData['評価']]) ?>
                (全角10文字まで)
            </td>
        </tr>
        <?php if ($kintaiBaseMasterData['個人情報入力フラグ']): ?>
            <tr>
                <td class="criteria-cell-label">
                    <label>性別</label>
                </td>
                <td>
                    <?= $this->AspitFood->select('gender', ['0' => '男', '1' => '女'], ['class' => 'width-full', 'val' => h($shainData['性別'])]) ?>
                </td>
                <td class="criteria-cell-label">
                    <label>既婚情報</label>
                </td>
                <td>
                    <?= $this->AspitFood->select('marriedInfo', ['0' => '未婚', '1' => '既婚'], ['class' => 'width-full', 'val' => h($shainData['既婚情報'])]) ?>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    <label>生年月日</label>
                </td>
                <td colspan="3">
                    <?= $this->AspitFood->nengappi('birthday', 1900, 2999, $shainData['生年月日'], ['prependBlank' => true, 'unlimitedYear' => true]); ?>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    <label>郵便番号</label>
                </td>
                <td colspan="3">
                    <?= $this->AspitFood->text('postalCode', 8, ['class' => 'text-small alphabet', 'val' => $shainData['郵便番号']]) ?>
                    （例）999-9999
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    <label>住所１</label>
                </td>
                <td colspan="3">
                    <?= $this->AspitFood->text('address1', 50, ['class' => 'text-big', 'val' => $shainData['住所1']]) ?>
                    (全角25文字まで)
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    <label>住所２</label>
                </td>
                <td colspan="3">
                    <?= $this->AspitFood->text('address2', 50, ['class' => 'text-big', 'val' => $shainData['住所2']]) ?>
                    (全角25文字まで)
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    <label>電話番号</label>
                </td>
                <td>
                    <?= $this->AspitFood->text('phoneNumber', 12, ['class' => 'text-small alphabet', 'val' => $shainData['電話番号']]) ?>
                    （例）999-999-9999
                </td>
                <td class="criteria-cell-label">
                    <label>携帯番号</label>
                </td>
                <td>
                    <?= $this->AspitFood->text('cellphoneNumber', 13, ['class' => 'text-small alphabet', 'val' => $shainData['携帯電話番号']]) ?>
                    （例）999-9999-9999
                </td>
            </tr>
        <?php endif; ?>
        <?php if (!$isTenpo): ?>
            <tr>
                <td class="criteria-cell-label">
                    <label>ﾊﾟｽﾜｰﾄﾞ</label>
                </td>
                <td colspan="3">
                    <span id="password"><?= h($shainData['ﾀｲﾑﾚｺｰﾀﾞｰﾊﾟｽﾜｰﾄﾞ']) ?></span>
                    <?php if (h($shainData['ﾀｲﾑﾚｺｰﾀﾞｰﾊﾟｽﾜｰﾄﾞ']) !== '未設定'): ?>
                        <label for="timeRecorderPW">
                            <?= $this->Form->checkbox("timeRecorderPW", ["value" => "1", "checked" => false, 'id' => 'timeRecorderPW']); ?>
                            <span id="lblTimeRecorderPW">ﾊﾟｽﾜｰﾄﾞを削除</span>
                        </label>
                    <?php endif; ?>
                    <span>※ﾀｲﾑﾚｺｰﾀﾞｰとｼﾌﾄ申請で使用</span>
                </td>
            </tr>
        <?php endif; ?>

        <tr>
            <?php if ((h($shainData['勤怠申請使用フラグ']) === '1') and (h($searchFormData['fcMode']) <> FcMode::FC_SEE)): ?>
                <td class="criteria-cell-label">
                    <label>勤怠承認設定</label>
                </td>
                <?php if ((h($shainData['勤怠シフトアプリ使用フラグ']) === '1') and (h($searchFormData['fcMode']) <> FcMode::FC_SEE)): ?>
                    <td>
                <?php else: ?>
                    <td colspan="3">
                <?php endif; ?>
                <?php if ($isTenpo): ?>
                    <?php /*店舗ユーザでログオンの場合*/ ?>
                    <?php if (h($shainData['勤怠承認設定']) === '1'): ?>
                        <label id="kintaiSyoninSettei">店舗ユーザによる承認を許可</label>
                    <?php else: ?>
                        <label id="kintaiSyoninSettei">店舗ユーザによる承認不可</label>
                    <?php endif; ?>
                <?php else: ?>
                    <?= $this->AspitFood->radio("kintaiShinseiApproval", ['1' => '店舗ユーザによる承認を許可', '0' => '店舗ユーザによる承認不可'], ['val' => h($shainData['勤怠承認設定'])]); ?>
                <?php endif; ?>
                </td>
            <?php endif; ?>
            <?php if ((h($shainData['勤怠シフトアプリ使用フラグ']) === '1') and (h($searchFormData['fcMode']) <> FcMode::FC_SEE)): ?>
                <td class="criteria-cell-label" nowrap>
                    <label>アプリパスワード</label>
                </td>
                <td colspan="3">
                    <?php if ($shainData['ｱﾌﾟﾘﾊﾟｽﾜｰﾄﾞ']): ?>
                        <span id="appPassword">設定済</span>
                        <?php if (!$isTenpo): ?>
                            <label for="applicationPW">
                                <?= $this->Form->checkbox("applicationPW", ["value" => "1", "checked" => false, 'id' => 'applicationPW']); ?>
                                <span id="lblApplicationPW">ﾊﾟｽﾜｰﾄﾞを初期化する</span>
                            </label>
                        <?php endif; ?>
                    <?php else: ?>
                        <span id="appPassword">未設定</span>
                    <?php endif; ?>
                </td>
            <?php endif; ?>
        </tr>
    </table>
    <input type="hidden" id="hidShainHireDateEditFlag" value="1">
</div>
<div class="criteria-tab-content display-none" id="criteriaTabContent_personalCost">
    <table id="criteriaTable" class="criteria-table">
        <tr>
            <td class="criteria-cell-label item-name-personal-cost" nowrap>
                <label>従業員コード</label>
            </td>
            <td class="display-content">
                <span id="employeeCode_personalCost"><?= h($shainData['表示用社員CD']) ?></span>
            </td>
            <td class="criteria-cell-label item-name-personal-cost" nowrap>
                <label>従業員区分</label>
            </td>
            <td class="display-content">
                <span id="employeeKubun_personalCost"><?= h($shainData['社員区分名']) ?></span>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                <label>氏名</label>
            </td>
            <td colspan="3">
                <span id="employeeName_personalCost"><?= h($shainData['氏名']) ?></span>
            </td>
        </tr>
        <tr class="table-space">
        </tr>
        <tr>
            <td class="criteria-cell-label">
                <label class="description">
                    給与区分<?= $this->AspitFood->cautionIcon(['title' => Tmf611Controller::WARNING_MESSAGE]); ?>
                    <input type="hidden" class="id" value="description_salaryKubun">
                </label>
            </td>
            <td>
                <?= $this->AspitFood->radio('salaryKubun', ['2' => '時給', '1' => '日給', '0' => '月給'], ['val' => h($shainData['給与区分'])]); ?>
            </td>
            <td class="criteria-cell-label">
                <label>新単価開始日</label>
            </td>
            <td>
                <?= $this->AspitFood->nengappi('newTankaStartDate', 1900, 2999, $shainData['新単価開始日'], ['prependBlank' => true, 'unlimitedYear' => true]); ?>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label" colspan="2">
                <label>給与情報</label>
            </td>
            <td class="criteria-cell-label" colspan="2">
                <label>新給与情報</label>
            </td>
        </tr>
        <tr class="salary-of-hour">
            <td class="criteria-cell-label">
                <label class="description">
                    基本単価
                    <input type="hidden" class="id" value="description_baseTanka">
                </label>
            </td>
            <td>
                <?= $this->AspitFood->text('baseTanka', 5, ['class' => 'numeric-5', 'val' => $shainData['基本単価']]); ?>
            </td>
            <td class="criteria-cell-label">
                <label>新基本単価</label>
            </td>
            <td>
                <?= $this->AspitFood->text('newBaseTanka', 5, ['class' => 'numeric-5', 'val' => $shainData['新基本単価']]); ?>
            </td>
        </tr>
        <?php for ($i = 1; $i <= 4; $i++): ?>
            <tr class="salary-of-hour">
                <td class="criteria-cell-label">
                    <label><?= '単価' . mb_convert_kana((string)$i, "A", "utf-8"); ?></label>
                </td>
                <td>
                    <?= $this->AspitFood->text('tanka' . $i, 5, ['class' => 'numeric-5', 'val' => $shainData['単価' . $i]]); ?>
                </td>
                <td class="criteria-cell-label">
                    <label><?= '新単価' . mb_convert_kana((string)$i, "A", "utf-8"); ?></label>
                </td>
                <td>
                    <?= $this->AspitFood->text('newTanka' . $i, 5, ['class' => 'numeric-5', 'val' => $shainData['新単価' . $i]]); ?>
                </td>
            </tr>
        <?php endfor; ?>
        <tr class="salary-of-hour">
            <td class="criteria-cell-label">
                <label class="description">
                    単価UP適用
                    <input type="hidden" class="id" value="description_tankaUpKubun">
                </label>
            </td>
            <td>
                <?= $this->AspitFood->select('tankaUpKubun', ['0' => '基本設定に準拠', '1' => '単価UP適用する', '2' => '単価UP適用しない'], ['class' => 'width-full', 'val' => h($shainData['単価UP適用区分'])]); ?>
            </td>
            <td class="criteria-cell-label">
                <label>新単価UP適用</label>
            </td>
            <td>
                <?= $this->AspitFood->select('newTankaUpKubun', ['0' => '基本設定に準拠', '1' => '単価UP適用する', '2' => '単価UP適用しない'], ['class' => 'width-full', 'val' => h($shainData['新単価UP適用区分'])]); ?>
            </td>
        </tr>
        <tr class="salary-of-day">
            <td class="criteria-cell-label">
                <label>日給</label>
            </td>
            <td>
                <?= $this->AspitFood->text('salaryOfDay', 5, ['class' => 'numeric-5', 'val' => $shainData['日給']]); ?>
            </td>
            <td class="criteria-cell-label">
                <label>新日給</label>
            </td>
            <td>
                <?= $this->AspitFood->text('newSalaryOfDay', 5, ['class' => 'numeric-5', 'val' => $shainData['新日給']]); ?>
            </td>
        </tr>
        <tr class="salary-of-month">
            <td class="criteria-cell-label">
                <label>月給</label>
            </td>
            <td>
                <?= $this->AspitFood->text('salaryOfMonth', 7, ['class' => 'numeric-7', 'val' => $shainData['月給']]); ?>
            </td>
            <td class="criteria-cell-label">
                <label>新月給</label>
            </td>
            <td>
                <?= $this->AspitFood->text('newSalaryOfMonth', 7, ['class' => 'numeric-7', 'val' => $shainData['新月給']]); ?>
            </td>
        </tr>
        <tr class="salary-of-month">
            <td class="criteria-cell-label item-name">
                <label>うち変動単価対象外金額</label>
            </td>
            <td colspan="3">
                <?= $this->AspitFood->text('changeTankaExcludedMoney', 7, ['class' => 'numeric-7', 'val' => $shainData['変動単価対象外金額']]); ?>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label" colspan="4">
                <label>月々の手当　など</label>
            </td>
        </tr>
        <?php if ($kintaiBaseMasterData['定額残業フラグ']): ?>
            <tr>
                <td class="criteria-cell-label">
                    <label class="description">
                        定額残業金額／月
                        <input type="hidden" class="id" value="description_fixedOvertimeWorkMoney">
                    </label>
                </td>
                <td>
                    <?= $this->AspitFood->text('fixedOvertimeWorkMoney', 7, ['class' => 'numeric-7', 'val' => $shainData['定額残業金額']]); ?>
                </td>
                <td class="criteria-cell-label">
                    <label class="description">
                        定額残業時間／月
                        <input type="hidden" class="id" value="description_fixedOvertimeWorkHour">
                    </label>
                </td>
                <td>
                    <?= $this->AspitFood->text('fixedOvertimeWorkHour', 3, ['class' => 'numeric-3', 'val' => explode(':', $shainData['定額残業時間'])[0]]); ?>
                    時間
                    <?= $this->AspitFood->select('fixedOvertimeWorkMinute', $minuteList, ['class' => 'numeric-2', 'val' => substr($shainData['定額残業時間'], -2)]); ?>
                    分
                </td>
            </tr>
        <?php endif; ?>
        <tr>
            <td class="criteria-cell-label" colspan="2">
                <label>手当</label>
            </td>
            <td class="criteria-cell-label" colspan="2">
                <label>控除</label>
            </td>
        </tr>
        <?php for ($i = 1; $i <= 5; $i++): ?>
            <tr>
                <td class="criteria-cell-label">
                    <label><?= h($shainData['手当' . $i]) ?></label>
                </td>
                <td>
                    <?= $this->AspitFood->text('teate' . $i, 7, ['class' => 'numeric-7', 'val' => $shainData['手当' . $i . '金額']]); ?>
                </td>
                <td class="criteria-cell-label">
                    <label><?= h($shainData['控除' . $i]) ?></label>
                </td>
                <td>
                    <?= $this->AspitFood->text('koujo' . $i, 7, ['class' => 'numeric-7', 'val' => $shainData['控除' . $i . '金額']]); ?>
                </td>
            </tr>
        <?php endfor; ?>
        <tr>
            <td class="criteria-cell-label" colspan="4">
                <label>交通費</label>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                <label>交通費適用区分</label>
            </td>
            <td colspan="3">
                <?= $this->AspitFood->radio('trafficCostKubun', ['1' => '交通費', '2' => 'マイカー通勤'], ['val' => h($shainData['交通費適用区分'])]); ?>
            </td>
        </tr>
        <tr class="my-car">
            <td class="criteria-cell-label">
                <label>マイカー通勤距離</label>
            </td>
            <td colspan="3">
                <?= $this->AspitFood->text('myCarDistance', 5, ['class' => 'numeric-5', 'val' => $shainData['通勤距離']]); ?>
                Km
            </td>
        </tr>
        <tr class="traffic-cost">
            <td class="criteria-cell-label">
                <label>新交通費開始日</label>
            </td>
            <td colspan="3">
                <?= $this->AspitFood->nengappi('newTrafficCostStartDate', 1900, 2999, $shainData['新交通費開始日'], ['prependBlank' => true, 'unlimitedYear' => true]); ?>
            </td>
        </tr>
        <tr class="traffic-cost">
            <td class="criteria-cell-label">
                <label>交通費</label>
            </td>
            <td>
                <?= $this->AspitFood->text('trafficCost', 5, ['class' => 'numeric-6', 'val' => $shainData['交通費']]); ?>
            </td>
            <td class="criteria-cell-label">
                <label>新交通費</label>
            </td>
            <td>
                <?= $this->AspitFood->text('newTrafficCost', 5, ['class' => 'numeric-6', 'val' => $shainData['新交通費']]); ?>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                <label>交通費支給区分</label>
            </td>
            <td>
                <?= $this->AspitFood->select('trafficCostSupplyKubun', ['0' => '月単位', '1' => '日単位', '2' => '日単位(上限あり)'], ['class' => 'width-full', 'val' => h($shainData['交通費区分'])]); ?>
                <?= $this->AspitFood->hidden('hidTrafficCostSupplyKubun', ['val' => h($shainData['交通費区分'])]); ?>
            </td>
            <td class="criteria-cell-label">
                <label>交通費上限</label>
            </td>
            <td>
                <?= $this->AspitFood->text('maxTrafficCost', 6, ['class' => 'numeric-6', 'val' => $shainData['交通費上限']]); ?>
            </td>
        </tr>
    </table>
</div>
<div class="criteria-tab-content display-none" id="criteriaTabContent_otherwise">
    <table id="criteriaTable" class="criteria-table">
        <tr>
            <td class="criteria-cell-label item-name-otherwise" nowrap>
                <label>従業員コード</label>
            </td>
            <td class="display-content">
                <span id="employeeCode_otherwise"><?= h($shainData['表示用社員CD']) ?></span>
            </td>
            <td class="criteria-cell-label item-name-otherwise" nowrap>
                <label>従業員区分</label>
            </td>
            <td class="display-content">
                <span id="employeeKubun_otherwise"><?= h($shainData['社員区分名']) ?></span>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                <label>氏名</label>
            </td>
            <td colspan="3">
                <span id="employeeName_otherwise"><?= h($shainData['氏名']) ?></span>
            </td>
        </tr>
        <tr class="table-space">
        </tr>
        <tr>
            <td class="criteria-cell-label" colspan="4">
                <div class="flexbox-space-between">
                    <div style="height: 28px">
                        <div id="trainingInfoModify" class="reset-criteria-button text-button">
                            研修情報修正
                        </div>
                    </div>
                    <div style="margin-top: 8px;">
                        <label>研修者情報</label>
                    </div>
                    <div style="height: 28px">
                    </div>
                </div>
            </td>
        </tr>
        <tr class="trainingInfoExist_Yes">
            <td class="criteria-cell-label">
                <label>研修者区分</label>
            </td>
            <td>
                <span id="rdoTraineeYesNo_edit">
                    <?= $this->AspitFood->radio('traineeKubun', ['0' => '研修者ではない', '1' => '研修者である'], ['val' => h($shainData['研修者区分'])]); ?>
                </span>
                <span id="rdoTraineeYesNo_noEdit">
                    <label><?= (h($shainData['研修者区分']) === '0') ? '研修者ではない' : '研修者である' ?></label>
                </span>
            </td>
            <td class="criteria-cell-label">
                <label>研修完了日</label>
            </td>
            <td>
                    <span id="trainingCompletionDateArea_edit">
                        <?= $this->AspitFood->nengappi('trainingCompletionDate', 1900, 2999, $shainData['研修完了日'], ['prependBlank' => true, 'unlimitedYear' => true]); ?>
                    </span>
                <span id="trainingCompletionDateArea_noEdit">
                        <label><?= (h($shainData['研修完了日']) !== '') ? date_create_immutable(h($shainData['研修完了日']))->format(DateTimeUtility::DATE_JP) : '' ?></label>
                    </span>
            </td>
        </tr>
        <tr id="trainingPeriod_top" class="trainingInfoExist_Yes">
            <td class="criteria-cell-label" rowspan="2" id="trainingPeriodLabel">
                <label>研修期間</label>
            </td>
            <td colspan="3">
                    <span id="rdoTrainingPeriodSettings_edit">
                        <?= $this->AspitFood->radio('trainingPeriodSettings', ['0' => '勤怠基本マスタに準拠', '1' => '個人設定'], ['val' => h($shainData['研修期間設定区分'])]); ?>
                    </span>
                <span id="rdoTrainingPeriodSettings_noEdit">
                        <label><?= (h($shainData['研修期間設定区分']) === '0') ? '勤怠基本マスタに準拠' : '個人設定' ?></label>
                    </span>
            </td>
        </tr>
        <tr id="masterArea" class="trainingInfoExist_Yes">
            <td class="table-cell-center trainingPeriod_Exist" nowrap>
                <span id="trainingPeriodKubunLabel"></span>
            </td>
            <td class="trainingPeriod_Exist" colspan="2" nowrap>
                <span id="trainingPeriodLabel_base"></span>
            </td>
            <td class="table-cell-center" id="trainingPeriod_noExist" colspan="3" nowrap>
                <label>勤怠基本マスタに研修情報に関する設定がありません</label>
            </td>
        </tr>
        <tr id="privateArea" class="trainingInfoExist_Yes">
            <td id="privateArea_edit">
                <?= $this->AspitFood->radio('trainingPeriodKubun', ['0' => '在籍期間', '1' => '勤務日数', '2' => '勤務時間'], ['val' => h($shainData['研修期間区分'])]); ?>
            </td>
            <td class="display-none" id="privateArea_noEdit">
                <label><?= h($shainData['研修期間区分名']) ?></label>
            </td>
            <td colspan="2">
                <span id="monthDayKubun">
                    <?= $this->AspitFood->radio('enrollmentKubun', ['0' => '月', '1' => '日'], ['val' => h($shainData['研修在籍期間月日区分'])]); ?>
                </span>
                <span id="Label_Of_NYUUSYABIYORI"></span>
                <?= $this->AspitFood->text('trainingPeriod', 3, ['class' => 'numeric-3']); ?>
                <span id="trainingPeriod_noEdit"><?= h($shainData['研修期間']) ?></span>
                <span id="trainingPeriodLabel_month_day"></span>
                <span id="trainingPeriodLabel_period"></span>
            </td>
        </tr>
        <tr class="trainingInfoExist_Yes training-tanka">
            <td class="criteria-cell-label">
                <label>研修単価区分</label>
            </td>
            <td colspan="3">
                <span class="trainingTanka_edit">
                    <?= $this->AspitFood->radio('trainingTankaKubun', ['1' => '使用しない', '2' => '使用する'], ['val' => h($shainData['研修単価使用区分'])]); ?>
                    （<?= $this->AspitFood->radio('trainingTanka', ['2' => '時給', '3' => '日給'], ['val' => h($shainData['研修単価'])]); ?>）
                </span>
                <span class="trainingTanka_noEdit">
                    <label><?= h($shainData['研修単価区分名']) ?></label>
                </span>
            </td>
        </tr>
        <tr class="trainingInfoExist_Yes training-tanka">
            <td class="criteria-cell-label">
                <label>研修時給</label>
            </td>
            <td>
                <span class="trainingTanka_edit">
                        <?= $this->AspitFood->text('trainingSalaryOfHour', 5, ['class' => 'numeric-5', 'val' => $shainData['研修時給']]); ?>
                </span>
                <span class="trainingTanka_noEdit">
                    <label><?= h($shainData['研修時給']) ?></label>
                </span>
                円
            </td>
            <td class="criteria-cell-label">
                <label>研修日給</label>
            </td>
            <td>
                <span class="trainingTanka_edit">
                        <?= $this->AspitFood->text('trainingSalaryOfDay', 5, ['class' => 'numeric-5', 'val' => $shainData['研修日給']]); ?>
                </span>
                <span class="trainingTanka_noEdit">
                    <label><?= h($shainData['研修日給']) ?></label>
                </span>
                円
            </td>
        </tr>
        <?= $this->AspitFood->hidden('hidTrainingPeriod_1', ['val' => '']); ?>
        <?= $this->AspitFood->hidden('hidTrainingPeriod_2', ['val' => '']); ?>
        <?= $this->AspitFood->hidden('hidTrainingPeriod_3', ['val' => '']); ?>
        <?= $this->AspitFood->hidden('hidTrainingPeriod_4', ['val' => '']); ?>
        <?= $this->AspitFood->hidden('hidTrainingPeriod_5', ['val' => '']); ?>
        <tr class="trainingInfoExist_No">
            <td colspan="4" class="training-info-exist-no">
                <label>研修者情報を使用する場合は、勤怠基本マスタにて研修期間を設定してください</label>
            </td>
        </tr>
        <?php /*TODO: ３次のみ有効*/ ?>
        <?php if (true): ?>
            <tr>
                <td class="criteria-cell-label" colspan="4">
                    <label>変形労働情報</label>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label item-name">
                    <label>変形労働パターン</label>
                </td>
                <td colspan="3">
                    <?= $this->AspitFood->select('changeWorkPattern', $changeWorkPatternList, ['class' => 'width-full', 'val' => $shainData['変形労働ﾊﾟﾀｰﾝCD']]) ?>
                </td>
            </tr>
        <?php else: ?>
            <?= $this->AspitFood->hidden('changeWorkPattern', ['val' => '0']); ?>
        <?php endif; ?>
        <tr>
            <td class="criteria-cell-label" colspan="4">
                <label>警告管理情報</label>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label item-name">
                <label>労働時間警告管理設定</label>
            </td>
            <td colspan="3">
                <?= $this->AspitFood->select('workWarningKanriSettings', $kigyoChangePatternList, ['class' => 'width-full']) ?>
                <?= $this->AspitFood->hidden('hidWorkWarningKanriSettings', ['val' => h($shainData['労働時間警告管理設定CD'])]); ?>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                <label>人件費警告金額設定</label>
            </td>
            <td colspan="3">
                年間の累計人件費に対してのチェック金額
                <?= $this->AspitFood->text('warningPersonalCost', 4, ['class' => 'numeric-4', 'val' => $shainData['人件費警告金額_万円'] === '0' ? '' : $shainData['人件費警告金額_万円']]); ?>
                万円 ※0円の場合は未設定となります
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label" colspan="4">
                <label>外国人の就労における必要書類の有効期間設定</label>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                <label>旅券（パスポート）</label>
            </td>
            <td colspan="3">
                <?= $this->AspitFood->nengappi('passportDateFrom', 1900, 2999, $shainData['パスポート有効期間開始'], ['prependBlank' => true, 'unlimitedYear' => true]); ?>
                ～
                <?= $this->AspitFood->nengappi('passportDateTo', 1900, 2999, $shainData['パスポート有効期間終了'], ['prependBlank' => true, 'unlimitedYear' => true]); ?>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                <label>入国査証（ビザ）</label>
            </td>
            <td colspan="3">
                <?= $this->AspitFood->nengappi('visaDateFrom', 1900, 2999, $shainData['ビザ有効期間開始'], ['prependBlank' => true, 'unlimitedYear' => true]); ?>
                ～
                <?= $this->AspitFood->nengappi('visaDateTo', 1900, 2999, $shainData['ビザ有効期間終了'], ['prependBlank' => true, 'unlimitedYear' => true]); ?>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                <label>在留期間</label>
            </td>
            <td colspan="3">
                <?= $this->AspitFood->nengappi('stayDateFrom', 1900, 2999, $shainData['在留有効期間開始'], ['prependBlank' => true, 'unlimitedYear' => true]); ?>
                ～
                <?= $this->AspitFood->nengappi('stayDateTo', 1900, 2999, $shainData['在留有効期間終了'], ['prependBlank' => true, 'unlimitedYear' => true]); ?>
            </td>
        </tr>
    </table>
    <?php /* 社員マスタ内の研修情報 */ ?>
    <?= $this->AspitFood->hidden('hidRdoTraineeYesNo_FromShainM', ['val' => h($shainData['研修者区分'])]); ?>
    <?= $this->AspitFood->hidden('hidTrainingCompletionDate_FromShainM', ['val' => h($shainData['研修完了日'])]); ?>
    <?= $this->AspitFood->hidden('hidRdoTrainingPeriodSettings_FromShainM', ['val' => h($shainData['研修期間設定区分'])]); ?>
    <?= $this->AspitFood->hidden('hidRdoTrainingPeriodKubun_FromShainM', ['val' => h($shainData['研修期間区分'])]); ?>
    <?= $this->AspitFood->hidden('hidRdoTrainingPeriodMonthDayKubun_FromShainM', ['val' => h($shainData['研修在籍期間月日区分'])]); ?>
    <?= $this->AspitFood->hidden('hidRdoTrainingPeriod_FromShainM', ['val' => h($shainData['研修期間'])]); ?>
    <?php /* 勤怠基本マスタ内の研修情報 */ ?>
    <div id="KintaiBase_hidden">
        <?= $this->AspitFood->hidden('hidRdoTrainingPeriodKubun_FromBaseM_shain', ['val' => h($kintaiBaseMasterData['社員研修期間区分'])]); ?>
        <?= $this->AspitFood->hidden('hidRdoTrainingPeriodMonthDayKubun_FromBaseM_shain', ['val' => h($kintaiBaseMasterData['社員研修在籍期間月日区分'])]); ?>
        <?= $this->AspitFood->hidden('hidTrainingPeriod_FromBaseM_shain', ['val' => h($kintaiBaseMasterData['社員研修期間'])]); ?>
        <?= $this->AspitFood->hidden('hidRdoTrainingPeriodKubun_FromBaseM_part', ['val' => h($kintaiBaseMasterData['ﾊﾟｰﾄ研修期間区分'])]); ?>
        <?= $this->AspitFood->hidden('hidRdoTrainingPeriodMonthDayKubun_FromBaseM_part', ['val' => h($kintaiBaseMasterData['ﾊﾟｰﾄ研修在籍期間月日区分'])]); ?>
        <?= $this->AspitFood->hidden('hidTrainingPeriod_FromBaseM_part', ['val' => h($kintaiBaseMasterData['ﾊﾟｰﾄ研修期間'])]); ?>
        <?= $this->AspitFood->hidden('hidRdoTrainingPeriodKubun_FromBaseM_arbeit', ['val' => h($kintaiBaseMasterData['ｱﾙﾊﾞｲﾄ研修期間区分'])]); ?>
        <?= $this->AspitFood->hidden('hidRdoTrainingPeriodMonthDayKubun_FromBaseM_arbeit', ['val' => h($kintaiBaseMasterData['ｱﾙﾊﾞｲﾄ研修在籍期間月日区分'])]); ?>
        <?= $this->AspitFood->hidden('hidTrainingPeriod_FromBaseM_arbeit', ['val' => h($kintaiBaseMasterData['ｱﾙﾊﾞｲﾄ研修期間'])]); ?>
        <?= $this->AspitFood->hidden('hidTraineeInfoModifiedBtnClickedFlag', ['val' => ($isInsert) ? '1' : '0']); ?>
        <?= $this->AspitFood->hidden('hidShainBaseInfoEditFlag', ['val' => '1']); ?>
        <?= $this->AspitFood->hidden('trainingBaseInfoExist', ['val' => h($kintaiBaseMasterData['研修者存在フラグ'])]); ?>
        <?= $this->AspitFood->hidden('BfrTrainingBaseInfoExist', ['val' => h($kintaiBaseMasterData['研修者存在フラグ'])]); ?>
    </div>
</div>
<div class="criteria-tab-content display-none" id="criteriaTabContent_workSettings">
    <table id="criteriaTable" class="criteria-table">
        <tr>
            <td class="criteria-cell-label" colspan="2" nowrap>
                <label>従業員コード</label>
            </td>
            <td colspan="2">
                <span id="employeeCode_workSettings"><?= h($shainData['表示用社員CD']) ?></span>
            </td>
            <td class="criteria-cell-label" nowrap>
                <label>従業員区分</label>
            </td>
            <td colspan="3">
                <span id="employeeKubun_workSettings"><?= h($shainData['社員区分名']) ?></span>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label" colspan="2">
                <label>氏名</label>
            </td>
            <td colspan="6">
                <span id="employeeName_workSettings"><?= h($shainData['氏名']) ?></span>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label" colspan="2">
                <label>所属店舗</label>
            </td>
            <td colspan="2">
                <span id="tenpoName"></span>
            </td>
            <td class="criteria-cell-label">
                <label>新所属店舗</label>
            </td>
            <td colspan="3">
                <span id="newTenpoName"></span>
            </td>
        </tr>
        <tr class="table-space">
        </tr>
        <tr>
            <td class="criteria-cell-label item-name-work-settings" colspan="2">
                <label>休憩時間一括設定</label>
            </td>
            <td colspan="6">
                <?= $this->AspitFood->select('restStartHour', ['' => ''] + $hourList, ['class' => 'numeric-2', 'val' => '']); ?>
                ：
                <?= $this->AspitFood->select('restStartMinute', ['' => ''] + $minuteList, ['class' => 'numeric-2', 'val' => '']); ?>
                ～
                <?= $this->AspitFood->select('restEndHour', ['' => ''] + $hourList, ['class' => 'numeric-2', 'val' => '']); ?>
                ：
                <?= $this->AspitFood->select('restEndMinute', ['' => ''] + $minuteList, ['class' => 'numeric-2', 'val' => '']); ?>
                <?= $this->AspitFood->radio('restTimeSettings', ['1' => '休憩時間1', '2' => '休憩時間2', '3' => '休憩時間3'], ['val' => '1']); ?>
                <div id="restSettings" class="reset-criteria-button text-button">
                    設定
                </div>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label item-name-work-settings" colspan="2">
                <label>出勤可能曜日</label>
            </td>
            <td class="criteria-cell-label shift-time-work-settings">
                <label>ｼﾌﾄ時間</label>
            </td>
            <td class="criteria-cell-label item-name-work-settings">
                <label>休憩時間1</label>
            </td>
            <td class="criteria-cell-label item-name-work-settings">
                <label>休憩時間2</label>
            </td>
            <td class="criteria-cell-label item-name-work-settings">
                <label>休憩時間3</label>
            </td>
            <td class="criteria-cell-label item-name-work-settings">
                <label>基本勤務時間</label>
            </td>
            <td class="criteria-cell-label item-name-work-settings">
                <label class="description">
                    超過時間
                    <input type="hidden" class="id" value="description_overtime">
                </label>
            </td>
        </tr>
        <?php for ($i = 0; $i <= 7; $i++): ?>
            <tr>
                <td class="criteria-cell-label weekday-work-settings" rowspan="3">
                    <label><?= ($i === 7) ? '祝祭' : DateTimeUtility::WEEKDAYS_SHORT[$i] ?></label>
                </td>
                <td class="criteria-cell-label shift-pattern-work-settings">
                    <label>ｼﾌﾄﾊﾟﾀｰﾝ</label>
                </td>
                <td>
                    <?= $this->AspitFood->select('shiftPattern_' . $i, [], ['class' => 'width-full shift-pattern', 'val' => h($shainData['出勤ｼﾌﾄﾊﾟﾀｰﾝCD' . $i])]); ?>
                </td>
                <td colspan="3">
                    <label class="rest-time-notice-message">※自動休憩の反映は、休憩時間1のみです。</label>
                </td>
                <td>
                </td>
                <td rowspan="3" class="item-name-work-settings">
                    <?= $this->AspitFood->select('overtimeHour_' . $i, $hourList + ['24' => '24'], ['class' => 'numeric-2', 'val' => substr($shainData['基本勤務時間' . $i], -5, 2)]); ?>
                    時間
                    <?= $this->AspitFood->select('overtimeMinute_' . $i, $minuteFiveList, ['class' => 'numeric-2', 'val' => substr($shainData['基本勤務時間' . $i], -2)]); ?>
                    分
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    <label>開始時間</label>
                </td>
                <td class="item-name-work-settings">
                    <?= $this->AspitFood->select('workStartHour_' . $i, $hourList, ['class' => 'numeric-2 work-time work_' . $i, 'val' => substr($shainData['出勤時間開始' . $i], -5, 2)]); ?>
                    ：
                    <?= $this->AspitFood->select('workStartMinute_' . $i, $minuteList, ['class' => 'numeric-2 work-time work_' . $i, 'val' => substr($shainData['出勤時間開始' . $i], -2)]); ?>
                </td>
                <td class="item-name-work-settings">
                    <?= $this->AspitFood->select('rest1StartHour_' . $i, ['' => ''] + $hourList, ['class' => 'numeric-2 rest1-start-hour', 'val' => substr($shainData['休憩開始時間' . $i], -5, 2)]); ?>
                    ：
                    <?= $this->AspitFood->select('rest1StartMinute_' . $i, ['' => ''] + $minuteList, ['class' => 'numeric-2 rest1-start-minute', 'val' => substr($shainData['休憩開始時間' . $i], -2)]); ?>
                </td>
                <td class="item-name-work-settings">
                    <?= $this->AspitFood->select('rest2StartHour_' . $i, ['' => ''] + $hourList, ['class' => 'numeric-2 rest2-start-hour', 'val' => substr($shainData['休憩開始時間' . $i . '_2'], -5, 2)]); ?>
                    ：
                    <?= $this->AspitFood->select('rest2StartMinute_' . $i, ['' => ''] + $minuteList, ['class' => 'numeric-2 rest2-start-minute', 'val' => substr($shainData['休憩開始時間' . $i . '_2'], -2)]); ?>
                </td>
                <td class="item-name-work-settings">
                    <?= $this->AspitFood->select('rest3StartHour_' . $i, ['' => ''] + $hourList, ['class' => 'numeric-2 rest3-start-hour', 'val' => substr($shainData['休憩開始時間' . $i . '_3'], -5, 2)]); ?>
                    ：
                    <?= $this->AspitFood->select('rest3StartMinute_' . $i, ['' => ''] + $minuteList, ['class' => 'numeric-2 rest3-start-minute', 'val' => substr($shainData['休憩開始時間' . $i . '_3'], -2)]); ?>
                </td>
                <td class="item-name-work-settings">
                    <?= $this->AspitFood->select('baseStartHour_' . $i, $hourList, ['class' => 'numeric-2', 'val' => substr($shainData['基本開始時間' . $i], -5, 2)]); ?>
                    ：
                    <?= $this->AspitFood->select('baseStartMinute_' . $i, $minuteList, ['class' => 'numeric-2', 'val' => substr($shainData['基本開始時間' . $i], -2)]); ?>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    <label>終了時間</label>
                </td>
                <td>
                    <?= $this->AspitFood->select('workEndHour_' . $i, $hourList, ['class' => 'numeric-2 work-time work_' . $i, 'val' => substr($shainData['出勤時間終了' . $i], -5, 2)]); ?>
                    ：
                    <?= $this->AspitFood->select('workEndMinute_' . $i, $minuteList, ['class' => 'numeric-2 work-time work_' . $i, 'val' => substr($shainData['出勤時間終了' . $i], -2)]); ?>
                </td>
                <td>
                    <?= $this->AspitFood->select('rest1EndHour_' . $i, ['' => ''] + $hourList, ['class' => 'numeric-2 rest1-end-hour', 'val' => substr($shainData['休憩終了時間' . $i], -5, 2)]); ?>
                    ：
                    <?= $this->AspitFood->select('rest1EndMinute_' . $i, ['' => ''] + $minuteList, ['class' => 'numeric-2 rest1-end-minute', 'val' => substr($shainData['休憩終了時間' . $i], -2)]); ?>
                </td>
                <td>
                    <?= $this->AspitFood->select('rest2EndHour_' . $i, ['' => ''] + $hourList, ['class' => 'numeric-2 rest2-end-hour', 'val' => substr($shainData['休憩終了時間' . $i . '_2'], -5, 2)]); ?>
                    ：
                    <?= $this->AspitFood->select('rest2EndMinute_' . $i, ['' => ''] + $minuteList, ['class' => 'numeric-2 rest2-end-minute', 'val' => substr($shainData['休憩終了時間' . $i . '_2'], -2)]); ?>
                </td>
                <td>
                    <?= $this->AspitFood->select('rest3EndHour_' . $i, ['' => ''] + $hourList, ['class' => 'numeric-2 rest3-end-hour', 'val' => substr($shainData['休憩終了時間' . $i . '_3'], -5, 2)]); ?>
                    ：
                    <?= $this->AspitFood->select('rest3EndMinute_' . $i, ['' => ''] + $minuteList, ['class' => 'numeric-2 rest3-end-minute', 'val' => substr($shainData['休憩終了時間' . $i . '_3'], -2)]); ?>
                </td>
                <td>
                    <?= $this->AspitFood->select('baseEndHour_' . $i, $hourList, ['class' => 'numeric-2', 'val' => substr($shainData['基本終了時間' . $i], -5, 2)]); ?>
                    ：
                    <?= $this->AspitFood->select('baseEndMinute_' . $i, $minuteList, ['class' => 'numeric-2', 'val' => substr($shainData['基本終了時間' . $i], -2)]); ?>
                </td>
            </tr>
            <?= $this->AspitFood->hidden('hidShiftPattern_' . $i, ['val' => h($shainData['出勤ｼﾌﾄﾊﾟﾀｰﾝCD' . $i])]); ?>
            <?php if (h($shainData['出勤ｼﾌﾄﾊﾟﾀｰﾝCD' . $i]) !== '-1'): ?>
                <?= $this->AspitFood->hidden('isModified_workTime_' . $i, ['val' => '1']); ?>
            <?php else: ?>
                <?= $this->AspitFood->hidden('isModified_workTime_' . $i, ['val' => '0']); ?>
            <?php endif; ?>
            <?= $this->AspitFood->hidden('workStartKubun_' . $i, ['val' => h($shainData['出勤区分' . $i])]); ?>
        <?php endfor; ?>
    </table>
</div>
<div class="criteria-tab-content display-none" id="criteriaTabContent_fixedTimeSettings">
    <table id="criteriaTable" class="criteria-table">
        <tr>
            <td class="criteria-cell-label item-name" nowrap>
                <label>従業員コード</label>
            </td>
            <td class="display-content">
                <span id="employeeCode_fixedTimeSettings"><?= h($shainData['表示用社員CD']) ?></span>
            </td>
            <td class="criteria-cell-label item-name" nowrap>
                <label>従業員区分</label>
            </td>
            <td class="display-content">
                <span id="employeeKubun_fixedTimeSettings"><?= h($shainData['社員区分名']) ?></span>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                <label>氏名</label>
            </td>
            <td colspan="3">
                <span id="employeeName_fixedTimeSettings"><?= h($shainData['氏名']) ?></span>
            </td>
        </tr>
        <tr class="table-space">
        </tr>
        <tr>
            <td class="criteria-cell-label">
                <label class="description">
                    １日の所定時間
                    <input type="hidden" class="id" value="description_fixedTimeSettingsHour">
                </label>
            </td>
            <td colspan="3">
                <?= $this->AspitFood->select('fixedTimeSettingsHour', $hourList, ['class' => 'numeric-2', 'val' => substr($shainData['所定時間'], -5, 2)]); ?>
                時間
                <?= $this->AspitFood->select('fixedTimeSettingsMinute', $minuteList, ['class' => 'numeric-2', 'val' => substr($shainData['所定時間'], -2)]); ?>
                分
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                <label class="description">
                    月の所定時間<br>・所定日数
                    <input type="hidden" class="id" value="description_fixedTimeSettingsMonth">
                </label>
            </td>
            <td colspan="3">
                <div class="year-button-area">
                    <div id="lastYear" class="reset-criteria-button text-button year-button">
                        <?= h($searchFormData['lastYear']); ?>年度
                    </div>
                    <div id="thisYear" class="reset-criteria-button text-button year-button">
                        <?= h($searchFormData['thisYear']); ?>年度
                    </div>
                    <div id="nextYear" class="reset-criteria-button text-button year-button">
                        <?= h($searchFormData['nextYear']); ?>年度
                    </div>
                </div>
                <div id="lastYearArea" class="year-area">
                    <table id="fixedTime">
                        <tr>
                            <td class="criteria-cell-label">
                                <label>月度</label>
                            </td>
                            <td class="criteria-cell-label">
                                <label>日数</label>
                            </td>
                            <td class="criteria-cell-label">
                                <label>所定時間</label>
                            </td>
                            <td class="criteria-cell-label">
                                <label>所定日数</label>
                            </td>
                        </tr>
                        <?php foreach ($fixedTime_lastYear as $key => $row): ?>
                            <tr>
                                <td>
                                    <span
                                        id="getsudo_lastYear_<?= h($key); ?>"><?= h($row['月度']) . '：' . h($row['開始年月日']) . ' ～ ' . h($row['終了年月日']); ?></span>
                                    <?= $this->AspitFood->hidden('month_lastYear_' . $key, ['val' => h(explode('月', $row['月度'])[0])]); ?>
                                </td>
                                <td>
                                    <span id="dayCount_lastYear_<?= h($key); ?>"><?= h($row['日数']); ?></span>
                                </td>
                                <td>
                                    <?= $this->AspitFood->text('fixedTime_lastYear_' . $key, 6, ['class' => 'numeric-6 fixed-time ' . h($row['非活性判定クラス名']), 'val' => ($row['月所定時間'] === '') ? '' : number_format((float)$row['月所定時間'], 2)]); ?>
                                </td>
                                <td>
                                    <?= $this->AspitFood->text('fixedDayCount_lastYear_' . $key, 2, ['class' => 'numeric-6 fixed-day-count ' . h($row['非活性判定クラス名']), 'val' => $row['月所定日数']]); ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </table>
                </div>
                <div id="thisYearArea" class="year-area">
                    <table id="fixedTime">
                        <tr>
                            <td class="criteria-cell-label">
                                <label>月度</label>
                            </td>
                            <td class="criteria-cell-label">
                                <label>日数</label>
                            </td>
                            <td class="criteria-cell-label">
                                <label>所定時間</label>
                            </td>
                            <td class="criteria-cell-label">
                                <label>所定日数</label>
                            </td>
                        </tr>
                        <?php foreach ($fixedTime_thisYear as $key => $row): ?>
                            <tr>
                                <td>
                                    <span
                                        id="getsudo_thisYear_<?= h($key); ?>"><?= h($row['月度']) . '：' . h($row['開始年月日']) . ' ～ ' . h($row['終了年月日']); ?></span>
                                    <?= $this->AspitFood->hidden('month_thisYear_' . $key, ['val' => h(explode('月', $row['月度'])[0])]); ?>
                                </td>
                                <td>
                                    <span id="dayCount_thisYear_<?= h($key); ?>"><?= h($row['日数']); ?></span>
                                </td>
                                <td>
                                    <?= $this->AspitFood->text('fixedTime_thisYear_' . $key, 6, ['class' => 'numeric-6 fixed-time ' . h($row['非活性判定クラス名']), 'val' => ($row['月所定時間'] === '') ? '' : number_format((float)$row['月所定時間'], 2)]); ?>
                                </td>
                                <td>
                                    <?= $this->AspitFood->text('fixedDayCount_thisYear_' . $key, 2, ['class' => 'numeric-6 fixed-day-count ' . h($row['非活性判定クラス名']), 'val' => $row['月所定日数']]); ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </table>
                </div>
                <div id="nextYearArea" class="year-area">
                    <table id="fixedTime">
                        <tr>
                            <td class="criteria-cell-label">
                                <label>月度</label>
                            </td>
                            <td class="criteria-cell-label">
                                <label>日数</label>
                            </td>
                            <td class="criteria-cell-label">
                                <label>所定時間</label>
                            </td>
                            <td class="criteria-cell-label">
                                <label>所定日数</label>
                            </td>
                        </tr>
                        <?php foreach ($fixedTime_nextYear as $key => $row): ?>
                            <tr>
                                <td>
                                    <span
                                        id="getsudo_nextYear_<?= h($key); ?>"><?= h($row['月度']) . '：' . h($row['開始年月日']) . ' ～ ' . h($row['終了年月日']); ?></span>
                                    <?= $this->AspitFood->hidden('month_nextYear_' . $key, ['val' => h(explode('月', $row['月度'])[0])]); ?>
                                </td>
                                <td>
                                    <span id="dayCount_nextYear_<?= h($key); ?>"><?= h($row['日数']); ?></span>
                                </td>
                                <td>
                                    <?= $this->AspitFood->text('fixedTime_nextYear_' . $key, 6, ['class' => 'numeric-6 fixed-time ' . h($row['非活性判定クラス名']), 'val' => ($row['月所定時間'] === '') ? '' : number_format((float)$row['月所定時間'], 2)]); ?>
                                </td>
                                <td>
                                    <?= $this->AspitFood->text('fixedDayCount_nextYear_' . $key, 2, ['class' => 'numeric-6 fixed-day-count ' . h($row['非活性判定クラス名']), 'val' => $row['月所定日数']]); ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </table>
                </div>
            </td>
        </tr>
    </table>
</div>
<div class="criteria-tab-content display-none" id="criteriaTabContent_ouenSakiSettings">
    <table id="criteriaTable" class="criteria-table">
        <tr>
            <td class="criteria-cell-label item-name" nowrap>
                <label>従業員コード</label>
            </td>
            <td class="display-content">
                <span id="employeeCode_ouenSakiSettings"><?= h($shainData['表示用社員CD']) ?></span>
            </td>
            <td class="criteria-cell-label item-name" nowrap>
                <label>従業員区分</label>
            </td>
            <td class="display-content">
                <span id="employeeKubun_ouenSakiSettings"><?= h($shainData['社員区分名']) ?></span>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                <label>氏名</label>
            </td>
            <td colspan="3">
                <span id="employeeName_ouenSakiSettings"><?= h($shainData['氏名']) ?></span>
            </td>
        </tr>
        <tr class="table-space">
        </tr>
    </table>
    <div class="flexbox-space-between">
        <div>
        </div>
        <div class="flexbox-flex-end">
            <div>
                <div id="actionToggleCriteria_ouenSakiSettings" class="toggle-criteria-button text-button">
                    <span id="actionToggleCriteriaText">検索条件を閉じる</span>
                    <span id="actionToggleCriteriaSymbol" class="toggle-symbol">▲</span>
                </div>
            </div>
        </div>
    </div>
    <table id="criteriaTable" class="criteria-table">
        <tr>
            <td class="criteria-cell-label" colspan="4">
                <label>応援先店舗 絞込条件</label>
            </td>
        </tr>
    </table>
    <div id="searchArea">
        <table id="criteriaTable" class="criteria-table">
            <tr class="criteria-ouen-saki-settings">
                <td class="criteria-cell-label item-name">
                    <label>地区</label>
                </td>
                <td class="display-content">
                    <?= $this->AspitFood->select('chiku', [], ['class' => 'width-full', 'multiple' => true]) ?>
                </td>
                <td class="criteria-cell-label item-name">
                    <label>業態</label>
                </td>
                <td class="display-content">
                    <?= $this->AspitFood->select('gyotai', [], ['class' => 'width-full', 'multiple' => true]) ?>
                </td>
            </tr>
            <tr class="criteria-ouen-saki-settings">
                <td class="criteria-cell-label">
                    <label>店舗コード</label>
                </td>
                <td colspan="3">
                    <div class="flexbox-flex-start">
                        <div>
                            <?= $this->AspitFood->text('tenpoCodeFrom', 4, ['class' => 'numeric-4']); ?>
                            ～
                            <?= $this->AspitFood->text('tenpoCodeTo', 4, ['class' => 'numeric-4']); ?>
                        </div>
                        <div>
                            <?= $this->AspitFood->radio('tenpoCodeMethod', CodeMethod::getLimitedList(), ['val' => CodeMethod::VALUE]); ?>
                        </div>
                    </div>
                </td>
            </tr>
            <tr class="criteria-ouen-saki-settings">
                <td class="criteria-cell-label">
                    <label>店舗名</label>
                </td>
                <td colspan="3">
                    <?= $this->AspitFood->text('tenpoName_ouenSakiSettings', 50, ['style' => 'width:400px;']) ?>
                    <?= $this->AspitFood->radio('tenpoNameMethod', NameMethod::getList(), ['val' => NameMethod::FUZZY_SEARCH]); ?>
                </td>
            </tr>
        </table>
        <table id="criteriaTable">
            <tr>
                <td class="table-cell-right">
                    <div id="actionResetCriteria_ouenSakiSettings" class="reset-criteria-button text-button">
                        <?= $this->AspitFood->resetIcon(); ?>クリア
                    </div>
                </td>
            </tr>
        </table>
        <div id="requestAdditionFlexContainer" class="flexbox-space-between">
            <div id="requestAdditionFlexLeft"></div>
            <div id="actionSearch" class="request-action-button text-button">
                検索
            </div>
            <div id="requestAdditionFlexRight"></div>
        </div>
    </div>
</div>
<?= $this->AspitFood->hidden('fcMode', ['val' => h($searchFormData['fcMode'])]); ?>
<?= $this->AspitFood->hidden('workUserType', ['val' => $this->getAspitSession()->workUserType()]); ?>
<?= $this->AspitFood->hidden('initializeFlag', ['val' => '1']); ?>
<?= $this->AspitFood->hidden('tenpoKubun', ['val' => h($shainData['店舗区分'])]); ?>
<?= $this->AspitFood->hidden('workComCode', ['val' => $this->getAspitSession()->workComCode()]); ?>
<?= $this->AspitFood->hidden('workBrcCode', ['val' => $this->getAspitSession()->workBrcCode()]); ?>
<?= $this->AspitFood->hidden('shoriMode', ['val' => ($isInsert) ? 'insert' : 'update']); ?>
<?= $this->AspitFood->hidden('argument_kigyoCode', ['val' => h($searchFormData['argument_kigyoCode'])]); ?>
<?= $this->AspitFood->hidden('argument_shainCode', ['val' => h($searchFormData['argument_shainCode']), 'class' => 'fixed-time-select']); ?>
<?= $this->AspitFood->hidden('fixedTimeSettingsTab', ['val' => '']); ?>
<?= $this->AspitFood->hidden('ouenSakiSettingsTab', ['val' => '']); ?>
<?= $this->AspitFood->hidden('inputPersonalInfo', ['val' => ($kintaiBaseMasterData['個人情報入力フラグ']) ? '1' : '0']); ?>
<?= $this->AspitFood->hidden('hidLastYear', ['val' => h($searchFormData['lastYear'])]); ?>
<?= $this->AspitFood->hidden('hidThisYear', ['val' => h($searchFormData['thisYear'])]); ?>
<?= $this->AspitFood->hidden('hidNextYear', ['val' => h($searchFormData['nextYear'])]); ?>
<?= $this->AspitFood->hidden('fixedTimeSelect_lastYear', ['val' => h($searchFormData['fixedTimeSelect_lastYear']), 'class' => 'fixed-time-select']); ?>
<?= $this->AspitFood->hidden('fixedTimeSelect_thisYear', ['val' => h($searchFormData['fixedTimeSelect_thisYear']), 'class' => 'fixed-time-select']); ?>
<?= $this->AspitFood->hidden('fixedTimeSelect_nextYear', ['val' => h($searchFormData['fixedTimeSelect_nextYear']), 'class' => 'fixed-time-select']); ?>
<?= $this->AspitFood->hidden('kintaiResultMaxDate', ['val' => h($shainData['MAX年月日_勤怠実績'])]); ?>
<?= $this->AspitFood->hidden('kintaiResultMaxDateNext', ['val' => h($shainData['MAX年月日_勤怠実績_NEXT'])]); ?>
<?= $this->AspitFood->hidden('now', ['val' => h($searchFormData['now'])]); ?>
<?= $this->AspitFood->hidden('selectOuenSakiSettings', ['val' => '0']); ?>
<?= $this->AspitFood->hidden('insertMode', ['val' => '']); ?>
<?= $this->AspitFood->hidden('displayShainCode', ['val' => h($shainData['表示用社員CD'])]); ?>
<?= $this->AspitFood->hidden('paidHolidayKanriFlag', ['val' => h($kintaiBaseMasterData['有休管理設定ﾌﾗｸﾞ'])]); ?>
<?php /*TODO: シフト実装まで*/ ?>
<?= $this->AspitFood->hidden('shiftUseKubun', ['val' => $kintaiBaseMasterData['ｼﾌﾄ使用区分']]); ?>
<?= $this->AspitFood->formEnd(); ?>

<?= $this->Form->create(null, ['id' => 'formShiftPatternGetList', 'url' => '/food/shift/shiftPattern/getList', 'type' => 'post']); ?>
<?= $this->AspitFood->hidden('kigyoCode', ['val' => '', 'id' => 'kigyoCode_getList']); ?>
<?= $this->AspitFood->hidden('displaySetting', ['val' => '1']); ?>
<?= $this->AspitFood->hidden('tenpoCode', ['val' => '']); ?>
<?= $this->AspitFood->hidden('newTenpoCode', ['val' => '']); ?>
<?= $this->Form->end(); ?>

<?= $this->Form->create(null, ['id' => 'formShiftPatternGetData', 'url' => '/food/shift/shiftPattern/getData', 'type' => 'post']); ?>
<?= $this->AspitFood->hidden('kigyoCode', ['val' => '', 'id' => 'kigyoCode_getData']); ?>
<?= $this->AspitFood->hidden('patternCode', ['val' => '']); ?>
<?= $this->Form->end(); ?>

<?= $this->AspitFood->formCreate(null, ['id' => 'tbf320Form', 'url' => '/food/kintai/tbf320?popup=1']); ?>
<?= $this->AspitFood->hidden('fcmode', ['val' => h($searchFormData['fcMode'])]); ?>
<?= $this->AspitFood->formEnd(); ?>
<?php $this->end(); /*▲▲▲ 抽出条件コンテンツの終了 ▲▲▲*/ ?>

<?php $this->start('descriptions'); /*▼▼▼ 項目説明レイヤの開始 ▼▼▼*/ ?>
<div class="layer-description" id="description_paidHolidayPattern">
    <div class="flexbox-space-between">
        <div class="title-main">「有休パターン」の説明</div>
        <div>
            <div class="layer-closer-description layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <div class="description-text">
        「残日数の付与」、「前期からの繰越」、「有休の失効」
        <br>
        を自動で行うためのパターンを選択します。
        <br>
        「有休パターン」の作成は、「勤怠基本マスタ(有休パターン)」
        <br>
        より行ってください。
    </div>
</div>

<div class="layer-description" id="description_employeeKubun">
    <div class="flexbox-space-between">
        <div class="title-main">「従業員区分」の説明</div>
        <div>
            <div class="layer-closer-description layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <div class="description-text">
        社員・パート・アルバイトから選択が可能です。
        <div class="description-space"></div>
        <div class="description-notice-message">
            ※従業員区分を運用途中で変更するとデータの不整合が発生する場合があります。
            <br>
            　 従業員区分を変更する場合は、変更後に＜勤怠入力＞で対象従業員の強制更新を
            <br>
            　 実施して人件費の再計算を行ってください。
        </div>
    </div>
</div>

<div class="layer-description" id="description_salaryKubun">
    <div class="flexbox-space-between">
        <div class="title-main">「給与区分」の説明</div>
        <div>
            <div class="layer-closer-description layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <div class="description-text">
        給与の区分を選択します。
        <div class="description-space"></div>
        <div class="description-notice-message">
            ※給与区分を運用途中で変更するとデータの不整合が発生する場合があります。
            <br>
            　 給与区分を変更する場合は、変更後に＜勤怠入力＞で対象従業員の強制更新を
            <br>
            　 実施して人件費の再計算を行ってください。
        </div>
    </div>
</div>

<div class="layer-description" id="description_baseTanka">
    <div class="flexbox-space-between">
        <div class="title-main">「基本単価」の説明</div>
        <div>
            <div class="layer-closer-description layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <div class="description-text">
        [基本単価]に単価を設定すると、
        <br>
        &lt;勤怠基本マスタ-単価時間帯設定&gt;で設定した
        <br>
        単価時間帯ごとの単価UP設定が適用されます。
        <div class="description-space"></div>
        ※[基本単価]と[単価１～４]の両方が設定されている場合、
        <br>
        　 時間帯ごとの人件費計算は[単価１～４]の単価で行います
        <div class="description-space"></div>
        ※[単価１～４]を設定する場合も
        <br>
        　 残業代を算出するには[基本単価]の設定が必要です
    </div>
</div>

<div class="layer-description" id="description_tankaUpKubun">
    <div class="flexbox-space-between">
        <div class="title-main">「単価UP適用」の説明</div>
        <div>
            <div class="layer-closer-description layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <div class="description-text">
        &lt;勤怠基本マスタ-単価時間帯設定&gt;の「基本単価UP設定」を
        <br>
        [単価１～４]に適用するか、しないかの設定です。
        <div class="description-space"></div>
        ■基本設定に準拠
        <br>
        &lt;勤怠基本マスタ&gt;の単価時間帯設定で、
        <br>
        「従業員マスタの単価１～４にもUP設定を適用する」にチェックが入っている
        <br>
        　単価時間帯設定のみ基本単価UP設定を適用する場合に選択します。
        <div class="description-space"></div>
        ■単価UP適用する
        <br>
        &lt;勤怠基本マスタ-単価時間帯設定&gt;で設定した基本単価UP設定を
        <br>
        常に[単価１～４]に適用する場合に選択します。
        <br>
        ※単価時間設定で「従業員マスタの単価１～４にもUP設定を適用する」に
        <br>
        　 チェックが入っていない場合も適用されます
        <div class="description-space"></div>
        ■単価UP適用しない
        <br>
        &lt;勤怠基本マスタ-単価時間帯設定&gt;で設定した基本単価UP設定を
        <br>
        [単価１～４]に適用しない場合に選択します。
        <br>
        ※単価時間設定で「従業員マスタの単価１～４にもUP設定を適用する」に
        <br>
        　 チェックが入っている場合も適用されません
        <div class="description-space"></div>
        ※[単価UP適用]の設定にかかわらず、
        <br>
        　 &lt;勤怠基本マスタ-単価時間帯設定&gt;で設定した単価時間帯ごとのUP設定は
        <br>
        　 [単価１～４]には反映されません
    </div>
</div>

<div class="layer-description" id="description_fixedOvertimeWorkMoney">
    <div class="flexbox-space-between">
        <div class="title-main">「定額残業金額／月」の説明</div>
        <div>
            <div class="layer-closer-description layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <div class="description-text">
        設定した定額残業時間までは、残業時間にカウントされません。
    </div>
</div>

<div class="layer-description" id="description_fixedOvertimeWorkHour">
    <div class="flexbox-space-between">
        <div class="title-main">「定額残業時間／月」の説明</div>
        <div>
            <div class="layer-closer-description layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <div class="description-text">
        設定した定額残業時間までは、残業時間にカウントされません。
    </div>
</div>

<div class="layer-description" id="description_overtime">
    <div class="flexbox-space-between">
        <div class="title-main">「超過時間」の説明</div>
        <div>
            <div class="layer-closer-description layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <div class="description-text">
        設定した超過時間を超えた時間が残業時間となります。
    </div>
</div>

<div class="layer-description" id="description_fixedTimeSettingsHour">
    <div class="flexbox-space-between">
        <div class="title-main">「1日の所定時間」の説明</div>
        <div>
            <div class="layer-closer-description layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <div class="description-text">
        1日の所定時間の設定です。
        <br>
        設定した所定時間をもとに、有休・半休等の人件費算出を行います。
    </div>
</div>

<div class="layer-description" id="description_fixedTimeSettingsMonth">
    <div class="flexbox-space-between">
        <div class="title-main">「月の所定時間・所定日数」の説明</div>
        <div>
            <div class="layer-closer-description layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <div class="description-text">
        月の所定時間・所定日数の設定が可能です。
        <br>
        ＜勤怠基本マスタ＞＜従業員マスタ＞の両方に設定がある場合、
        <br>
        ＜従業員マスタ＞の設定が適用されます。
    </div>
</div>

<div class="layer-description" id="description_ouenFlag">
    <div class="flexbox-space-between">
        <div class="title-main">「応援可否」の説明</div>
        <div>
            <div class="layer-closer-description layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <div class="description-text">
        店舗ごとの応援可否設定です。
        <br>
        応援可能な店舗にチェックを入れます。
        <br>
        チェックを入れていない店舗では、打刻や勤怠入力はできません。
        <div class="description-space"></div>
        ＜勤怠基本マスタ＞＜従業員マスタ＞の両方に設定がある場合、
        <br>
        ＜従業員マスタ＞の設定が適用されます。
    </div>
</div>

<div class="layer-description" id="description_ouenTrafficCost">
    <div class="flexbox-space-between">
        <div class="title-main">「応援交通費」の説明</div>
        <div>
            <div class="layer-closer-description layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <div class="description-text">
        応援時の交通費の金額と、応援交通費の負担先の設定です。
        <div class="description-space"></div>
        ■応援元
        <br>
        応援時の交通費を応援元が負担する場合に選択します
        <div class="description-space"></div>
        ■応援先
        <br>
        応援時の交通費を応援先が負担する場合に選択します
    </div>
</div>

<div class="layer-description" id="description_tankaUpSetting">
    <div class="flexbox-space-between">
        <div class="title-main">「単価UP設定」の説明</div>
        <div>
            <div class="layer-closer-description layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <div class="description-text">
        応援先店舗ごとに単価UP設定が可能です。
        <br>
        ＜勤怠基本マスタ＞＜従業員マスタ＞の両方に設定がある場合、
        <br>
        ＜従業員マスタ＞の設定が適用されます。
    </div>
</div>
<?php $this->end(); /*▲▲▲ 項目説明レイヤの終了 ▲▲▲*/ ?>

<?php /*▼▼▼ 以降はメインコンテンツ部分 ▼▼▼*/ ?>
<div id="resultContainer">
</div>
