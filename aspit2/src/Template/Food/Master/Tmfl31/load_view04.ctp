<?php
//インポート
use App\View\AspitFoodView;

/**
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var string[][]    $targetYearList
 * @var int           $targetYear
 * @var int           $minYear
 * @var int           $maxYear
 * @var mixed[]       $formData
 *
 * @version Rev 20.1.24 No.19_017 警告機能追加(s-939、s-1006) by 藤本
 */
?>
<div id="view04LayerContainer">
    <div class="flexbox-space-between">
        <div class="title-main">警告詳細設定(月／労働時間)</div>
        <div>
            <div id="actionCloseLayer" class="layer-closer-2 layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <?php /*▼▼▼ フォーム要素本体ブロック ▼▼▼*/ ?>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'workTimeSearchForm', 'type' => 'post']); ?>


    <table class="">
        <tr>
            <td class="criteria-cell-label table-cell-center">
                検　索　条　件
                <span id="view04SearchFormButton" class="text-button">▲</span>
            </td>
        </tr>
    </table>
    <br>

    <div id="view04SearchArea">
        <?php if (count($targetYearList) > 0 && $formData["moveFromPatternSelectFlg"] !== "1") { ?>
            <table class="criteria-table">
                <tbody>
                <tr>
                    <td class="cell-field table-cell-center">
                        <?= $this->AspitFood->radio('workTimeRegisterType', ["0" => "通常登録", "1" => "複写登録"], ['val' => "0"]); ?>
                    </td>
                </tr>
                </tbody>
            </table>
            <input type="hidden" name="isVisibleWorkTimeRegisterType" value="1">
            <br>
        <?php } else { ?>
            <input type="hidden" name="workTimeRegisterType" id="workTimeRegisterType" value="0">
            <input type="hidden" name="isVisibleWorkTimeRegisterType" value="0">
        <?php } ?>

        <table id="view04CriteriaTable" class="criteria-table">
            <tr class="tr_copyBase">
                <td class="criteria-cell-label">
                    複写元
                </td>
                <td>
                    <select id="copyBaseYear" name="copyBaseYear">
                        <?php for ($i = 0; $i < count($targetYearList); $i++) { ?>
                            <?php if ($targetYearList[$i]["年度"] === "0") { ?>
                                <option value="0">基本設定</option>
                            <?php } else { ?>
                                <option value="<?= h($targetYearList[$i]["年度"]) ?>"><?= h($targetYearList[$i]["年度"]) ?></option>
                            <?php } // end if ?>
                        <?php } // end for ?>
                    </select>
                    <span id="strNendo"></span>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    設定条件
                </td>
                <td>
                    <?= $this->AspitFood->radio('workTimeSettingType', ["0" => "基本設定", "1" => "年度設定"], ['val' => "0"]); ?>
                    <select id="selectSettingYear" name="selectSettingYear" disabled="disabled">
                        <?php for ($i = $minYear; $i <= $maxYear; $i++) { ?>
                            <?php if ($i === $targetYear) { ?>
                                <option value="<?= h($i) ?>" selected><?= h($i) ?></option>
                            <?php } else { ?>
                                <option value="<?= h($i) ?>"><?= h($i) ?></option>
                            <?php } // end if ?>
                        <?php } // end for ?>
                    </select>年度
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    表示内容
                </td>
                <td>
                    <label for="settingTypeNormal">
                        <?= $this->AspitFood->checkbox('settingTypeNormal', ['id' => "settingTypeNormal", 'val' => "1"]); ?>
                        一般設定
                    </label>
                    <label for="settingTypeInternational">
                        <?= $this->AspitFood->checkbox('settingTypeInternational', ['id' => "settingTypeInternational", 'val' => "1"]); ?>
                        留学生設定
                    </label>
                </td>
            </tr>
        </table>

        <br>
        <div class="flexbox-center bottom-action-button">
            <div id="actionClearSearchView04" class="request-action-button text-button">
                クリア
            </div>
            <div id="actionSearchView04" class="request-action-button text-button">
                検索
            </div>
        </div>

    </div>
    <input type="hidden" id="kigyoCode" name="kigyoCode" value="<?= h($formData["kigyoCode"]) ?>">
    <input type="hidden" id="patternCode" name="patternCode" value="<?= h($formData["patternCode"]) ?>">
    <input type="hidden" id="changeWorkType" name="changeWorkType" value="<?= h($formData["changeWorkType"]) ?>">
    <input type="hidden" id="yearStartDate" name="yearStartDate" value="<?= h($formData["yearStartDate"]) ?>">
    <input type="hidden" id="createDateTime" name="createDateTime" value="<?= h($formData["createDateTime"]) ?>">
    <input type="hidden" id="moveFromPatternSelectFlg" name="moveFromPatternSelectFlg"
           value="<?= h($formData["moveFromPatternSelectFlg"]) ?>">

    <?= $this->AspitFood->formEnd(); ?>

    <?php /*▼▼▼ 以降はメインコンテンツ部分 ▼▼▼*/ ?>
    <div id="view04messageContainer" class="display-none">
        <div class="flexbox-center">
            <span id="view04messageText" class="notice-message"></span>
        </div>
        <input type="hidden" id="view04resultCode" name="view04resultCode" value="">
    </div>
    <div id="view04resultContainer">
    </div>
</div>

