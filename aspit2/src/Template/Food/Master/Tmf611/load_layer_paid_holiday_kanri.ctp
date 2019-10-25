<?php
//インポート
use App\Common\Utility\DateTimeUtility;
use App\View\AspitFoodView;

/**
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var mixed[]       $requestData
 * @var mixed[]       $paidHolidayData
 * @var mixed[]       $paidHolidayPatternList
 * @var mixed[]       $paidHolidayAddCountList
 * @var string        $paidHolidayPatternCode
 * @var bool          $automaticAddFlag
 * @version Rev 19.2.1   No.17_089 勤怠大改修PJ_3次（s-682） 有休対応 by 吉村み
 */
?>
<div id="paidHolidayKanriLayerContainer">
    <div class="flexbox-space-between">
        <div class="title-main">有休管理</div>
        <div>
            <div id="actionCloseLayer" class="layer-closer-1 layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <?php /*▼▼▼ メッセージ表示ブロック ▼▼▼*/ ?>
    <div id="paidHolidayKanriMessageContainer" class="display-none">
        <div class="flexbox-center">
            <span id="paidHolidayKanriMessageText" class="notice-message"></span>
        </div>
    </div>
    <?php /*▼▼▼ フォーム要素本体ブロック ▼▼▼*/ ?>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'paidHolidayKanriForm', 'type' => 'post']); ?>
    <div id="paidHolidayKanriMeisai">
        <table id="criteriaTable" class="criteria-table">
            <tr>
                <td class="criteria-cell-label paid-holiday-item-name">
                    <label>従業員コード</label>
                </td>
                <td class="paid-holiday-display-content">
                    <?= h($requestData['employeeCode']) ?>
                </td>
                <td class="criteria-cell-label paid-holiday-item-name">
                    <label>従業員区分</label>
                </td>
                <td class="paid-holiday-display-content">
                    <?= h($requestData['shainKubunName']) ?>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    <label>氏名</label>
                </td>
                <td colspan="3">
                    <?= h($requestData['employeeName']) ?>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    <label>入社年月日</label>
                </td>
                <td colspan="3">
                    <?= h($requestData['hireDate']) ?>
                    <div class="display-none">
                        <?= $this->AspitFood->nengappi('hidHireDate', 1900, 2999, $requestData['hireDate'], []); ?>
                    </div>
                </td>
            </tr>
        </table>
        <?php if (!$paidHolidayData): ?>
            <?php /* 運用開始時 */ ?>
            <table id="criteriaTable" class="criteria-table paid-holiday-info">
                <?php if ($automaticAddFlag): ?>
                    <tr>
                        <td class="criteria-cell-label paid-holiday-item-name">
                            <label>有休付与回数</label>
                        </td>
                        <td class="paid-holiday-display-content" colspan="3">
                            <?= $this->AspitFood->select('paidHolidayAddCount', $paidHolidayAddCountList, ['class' => 'width-full', 'val' => '0']) ?>
                        </td>
                    </tr>
                <?php else: ?>
                    <?= $this->AspitFood->hidden('paidHolidayAddCount', ['val' => 1]); ?>
                <?php endif; ?>
                <?php if ($automaticAddFlag): ?>
                    <tr>
                        <td class="criteria-cell-label paid-holiday-item-name">
                            <label class="description">
                                有休付与パターン
                                <input type="hidden" class="id" value="description_paidHolidayPattern">
                                <?php /* ↑は押下時に表示する項目説明レイヤのIDを指定します */ ?>
                            </label>
                        </td>
                        <td class="paid-holiday-display-content" colspan="3">
                            <?= $this->AspitFood->select('paidHolidayPattern', $paidHolidayPatternList, ['class' => 'width-full', 'val' => $paidHolidayPatternCode]) ?>
                        </td>
                    </tr>
                <?php endif; ?>
                <tr>
                    <td class="criteria-cell-label paid-holiday-item-name">
                        <label>有休残日数</label>
                    </td>
                    <td class="paid-holiday-display-content">
                        <?= $this->AspitFood->text('paidHolidayHaveDayCount', 4, ['class' => 'numeric-4', 'val' => '']) ?>
                        日
                    </td>
                    <td class="criteria-cell-label paid-holiday-item-name">
                        <label>開始年月日</label>
                    </td>
                    <td class="paid-holiday-display-content">
                        <?= $this->AspitFood->nengappi('paidHolidayStartDate', 1900, 2999, '', ['prependBlank' => true, 'unlimitedYear' => true]); ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label paid-holiday-item-name">
                        <label>今期付与日数</label>
                    </td>
                    <td class="paid-holiday-display-content">
                        <?= $this->AspitFood->text('paidHolidayAddDayCount', 4, ['class' => 'numeric-4', 'val' => '']) ?>
                        日
                    </td>
                    <td class="criteria-cell-label paid-holiday-item-name">
                        <label>前期からの繰越日数</label>
                    </td>
                    <td class="paid-holiday-display-content">
                        <?= $this->AspitFood->text('paidHolidayTransferDayCount', 4, ['class' => 'numeric-4', 'val' => '']) ?>
                        日
                    </td>
                </tr>
            </table>
            <div class="flexbox-space-between">
                <div></div>
                <div></div>
                <div class="flexbox-left action-paid-holiday">
                    <div id="actionUpdate_paidHolidayKanriStart" class="command-button command-important text-button">
                        保存
                    </div>
                </div>
            </div>
        <?php else: ?>
            <?php /* 運用開始後 */ ?>
            <div class="flexbox-space-between">
                <div></div>
                <div class="flexbox-center action-paid-holiday">
                    <?php if ($paidHolidayData['開始日'] <= date_create_immutable('today')->format(DateTimeUtility::DATE)): ?>
                        <div id="modifyPaidHolidayDayCount" class="reset-criteria-button text-button">
                            残日数調整
                        </div>
                    <?php endif; ?>
                    <?php if (!$automaticAddFlag): ?>
                        <div id="addPaidHoliday" class="reset-criteria-button text-button">
                            有休の付与
                        </div>
                    <?php endif; ?>
                </div>
                <div></div>
            </div>
            <?php /* ▼初期表示 */ ?>
            <div id="defaultArea">
                <table id="criteriaTable" class="criteria-table paid-holiday-info">
                    <?php if ($automaticAddFlag): ?>
                        <tr>
                            <td class="criteria-cell-label paid-holiday-item-name">
                                <label class="description">
                                    有休付与パターン
                                    <input type="hidden" class="id" value="description_paidHolidayPattern">
                                    <?php /* ↑は押下時に表示する項目説明レイヤのIDを指定します */ ?>
                                </label>
                            </td>
                            <td class="paid-holiday-display-content" colspan="3">
                                <?= $this->AspitFood->select('paidHolidayPattern', $paidHolidayPatternList, ['class' => 'width-full', 'val' => $paidHolidayPatternCode]) ?>
                            </td>
                        </tr>
                    <?php endif; ?>
                    <tr>
                        <td class="criteria-cell-label paid-holiday-item-name">
                            <label>有休残日数</label>
                        </td>
                        <td class="paid-holiday-display-content" colspan="3">
                            <?= h($paidHolidayData['現在有休残日数']) ?>
                            日
                            <div id="paidHolidayHistory" class="reset-criteria-button text-button">
                                有休履歴一覧
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <td class="criteria-cell-label paid-holiday-item-name">
                            <label>今期付与日数</label>
                        </td>
                        <td class="paid-holiday-display-content">
                            <?= h($paidHolidayData['今期付与日数']) ?>
                            日
                        </td>
                        <td class="criteria-cell-label paid-holiday-item-name">
                            <label>前期からの繰越日数</label>
                        </td>
                        <td class="paid-holiday-display-content">
                            <?= h($paidHolidayData['今期繰越日数']) ?>
                            日
                        </td>
                    </tr>
                </table>
                <div class="flexbox-space-between">
                    <div></div>
                    <div></div>
                    <div class="flexbox-left action-paid-holiday">
                        <div id="actionDelete" class="command-button command-important text-button">
                            削除
                        </div>
                        <?php if ($automaticAddFlag): ?>
                            <div id="actionUpdate_default" class="command-button command-important text-button">
                                保存
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php /* ▼有休の付与 */ ?>
            <div id="addPaidHolidayArea" class="display-none">
                <table id="criteriaTable" class="criteria-table paid-holiday-info">
                    <tr>
                        <td class="criteria-cell-label paid-holiday-item-name">
                            <label>有休残日数</label>
                        </td>
                        <td class="paid-holiday-display-content">
                            <span id="lblPaidHolidayHaveDayCount">
                                <?= h($paidHolidayData['前期からの繰越日数']) ?>
                            </span>
                            日
                            <?= $this->AspitFood->hidden('paidHolidayHaveDayCount', ['val' => h($paidHolidayData['前期からの繰越日数'])]); ?>
                        </td>
                        <td class="criteria-cell-label paid-holiday-item-name">
                            <label>付与年月日</label>
                        </td>
                        <td class="paid-holiday-display-content">
                            <?= $this->AspitFood->nengappi('paidHolidayAddDate', 1900, 2999, '', ['prependBlank' => true, 'unlimitedYear' => true]); ?>
                        </td>
                    </tr>
                    <tr>
                        <td class="criteria-cell-label paid-holiday-item-name">
                            <label>今期付与日数</label>
                        </td>
                        <td class="paid-holiday-display-content">
                            <?= $this->AspitFood->text('paidHolidayAddDayCount', 4, ['class' => 'numeric-4', 'val' => '']) ?>
                            日
                        </td>
                        <td class="criteria-cell-label paid-holiday-item-name">
                            <label>前期からの繰越日数</label>
                        </td>
                        <td class="paid-holiday-display-content">
                            <?= $this->AspitFood->text('paidHolidayTransferDayCount', 4, ['class' => 'numeric-4', 'val' => h($paidHolidayData['前期からの繰越日数'])]) ?>
                            日
                        </td>
                    </tr>
                    <tr>
                        <td class="criteria-cell-label paid-holiday-item-name" colspan="4">
                            <label>付与前情報</label>
                        </td>
                    </tr>
                    <tr>
                        <td class="criteria-cell-label paid-holiday-item-name">
                            <label>付与前残日数</label>
                        </td>
                        <td class="paid-holiday-display-content" colspan="3">
                            <?= h($paidHolidayData['現在有休残日数']) ?>
                            日
                            <div id="paidHolidayHistory" class="reset-criteria-button text-button">
                                有休履歴一覧
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <td class="criteria-cell-label paid-holiday-item-name">
                            <label>前期付与日数</label>
                        </td>
                        <td class="paid-holiday-display-content">
                            <?= h($paidHolidayData['今期付与日数']) ?>
                            日
                        </td>
                        <td class="criteria-cell-label paid-holiday-item-name">
                            <label>前々期からの繰越日数</label>
                        </td>
                        <td class="paid-holiday-display-content">
                            <?= h($paidHolidayData['今期繰越日数']) ?>
                            日
                        </td>
                    </tr>
                </table>
                <div class="flexbox-space-between">
                    <div></div>
                    <div></div>
                    <div class="flexbox-left action-paid-holiday">
                        <div id="actionDelete" class="command-button command-important text-button">
                            削除
                        </div>
                        <div id="actionUpdate_addPaidHoliday" class="command-button command-important text-button">
                            保存
                        </div>
                    </div>
                </div>
                <?= $this->AspitFood->hidden('paidHolidayHaveDayCountBeforeAdd', ['val' => h($paidHolidayData['現在有休残日数'])]); ?>
                <?= $this->AspitFood->hidden('paidHolidayAddDayCountPrev', ['val' => h($paidHolidayData['今期付与日数'])]); ?>
                <?= $this->AspitFood->hidden('paidHolidayAddCountPrev', ['val' => h($paidHolidayData['今回付与回数'])]); ?>
            </div>
            <?php /* ▼残日数調整 */ ?>
            <div id="modifyPaidHolidayArea" class="display-none">
                <table id="criteriaTable" class="criteria-table paid-holiday-info">
                    <?php if ($automaticAddFlag): ?>
                        <tr>
                            <td class="criteria-cell-label paid-holiday-item-name">
                                <label class="description">
                                    有休付与パターン
                                    <input type="hidden" class="id" value="description_paidHolidayPattern">
                                    <?php /* ↑は押下時に表示する項目説明レイヤのIDを指定します */ ?>
                                </label>
                            </td>
                            <td class="paid-holiday-display-content" colspan="3">
                                <span id="lblPaidHolidayPattern">
                                    <?= h($paidHolidayPatternList[$paidHolidayPatternCode]) ?>
                                </span>
                            </td>
                        </tr>
                    <?php endif; ?>
                    <tr>
                        <td class="criteria-cell-label paid-holiday-item-name">
                            <label>有休残日数</label>
                        </td>
                        <td class="paid-holiday-display-content" colspan="3">
                            <div id="paidHolidayHistory_modify">
                                <div>
                                    <?= $this->AspitFood->text('paidHolidayHaveDayCount', 4, ['class' => 'numeric-4', 'val' => h($paidHolidayData['現在有休残日数'])]) ?>
                                    日
                                </div>
                                <div id="paidHolidayHistory" class="reset-criteria-button text-button">
                                    有休履歴一覧
                                </div>
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <td class="criteria-cell-label paid-holiday-item-name">
                            <label>今期付与日数</label>
                        </td>
                        <td class="paid-holiday-display-content">
                            <?= h($paidHolidayData['今期付与日数']) ?>
                            日
                        </td>
                        <td class="criteria-cell-label paid-holiday-item-name">
                            <label>前期からの繰越日数</label>
                        </td>
                        <td class="paid-holiday-display-content">
                            <?= h($paidHolidayData['今期繰越日数']) ?>
                            日
                        </td>
                    </tr>
                </table>
                <div class="flexbox-space-between">
                    <div></div>
                    <div></div>
                    <div class="flexbox-left action-paid-holiday">
                        <div id="actionDelete" class="command-button command-important text-button">
                            削除
                        </div>
                        <div id="actionUpdate_modifyPaidHoliday" class="command-button command-important text-button">
                            保存
                        </div>
                    </div>
                </div>
                <?= $this->AspitFood->hidden('paidHolidayHaveDayCountNow', ['val' => h($paidHolidayData['現在有休残日数'])]); ?>
            </div>
            <?= $this->AspitFood->hidden('hidPaidHolidayStartDate', ['val' => h($paidHolidayData['開始日'])]); ?>
            <?= $this->AspitFood->hidden('hidUpdateDate', ['val' => h($paidHolidayData['更新日付'])]); ?>
        <?php endif; ?>
    </div>
    <?= $this->AspitFood->hidden('kigyoCode', ['val' => h($requestData['argument_kigyoCode'])]); ?>
    <?= $this->AspitFood->hidden('shainCode', ['val' => h($requestData['argument_shainCode'])]); ?>
    <?= $this->AspitFood->hidden('automaticAddFlag', ['val' => ($automaticAddFlag ? '1' : '0')]); ?>
    <?= $this->AspitFood->hidden('paidHolidayKanriStartFlag', ['val' => ($paidHolidayData ? '0' : '1')]); ?>
    <?php /* 「有休の付与」か「残日数調整」のフラグ */ ?>
    <?= $this->AspitFood->hidden('paidHolidayKanriMode', ['val' => '']); ?>
    <?= $this->AspitFood->formEnd(); ?>
</div>