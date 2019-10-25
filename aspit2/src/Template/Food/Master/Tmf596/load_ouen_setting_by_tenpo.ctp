<?php
//インポート
use App\Common\Item\PagingItem;
use App\View\AspitFoodView;

/**
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var PagingItem    $requestData
 * @var array         $tenpoInfo
 * @version  Rev 18.8.3   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
?>

<div id="searchTenpoFull_loadOuenSettingByTenpo" class="width-820px">
    <div id="searchTenpoInfo_loadOuenSettingByTenpo">
        <table id="searchTenpoInfo_loadOuenSettingByTenpo" class="criteria-table-ouen_tenpo border-table">
            <tr>
                <td class="criteria-cell-label width-150px">
                    地区名
                </td>
                <td class="criteria-cell-label-meisai">
                    <?= h($tenpoInfo['地区名称']) ?>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label width-150px">
                    業態名
                </td>
                <td class="criteria-cell-label-meisai">
                    <?= h($tenpoInfo['業態名称']) ?>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label width-150px">
                    店舗コード
                </td>
                <td class="criteria-cell-label-meisai">
                    <?= h($tenpoInfo['店舗CD']) ?>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label width-150px">
                    店舗名
                </td>
                <td class="criteria-cell-label-meisai">
                    <?= h($tenpoInfo['店舗名称']) ?>
                </td>
            </tr>

        </table>
    </div>

    <br>
    <br>
    <br>

    <?= $this->AspitFood->formCreate(NULL, ['id' => 'loadOuenSettingByTenpo_criteriaForm', 'type' => 'post']); ?>

    <div id="criteriaTable_loadOuenSettingByTenpo">
        <table id="criteriaTable_loadOuenSettingByTenpo" class="criteria-table-ouen_tenpo border-table">
            <tr>
                <td class="criteria-cell-label width-150px">
                    <label>地区名</label>
                </td>
                <td class="criteria-cell-label-meisai">
                    <?= $this->AspitFood->select('chiku', [], ['class' => 'width-full', 'multiple' => true]) ?>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label width-150px">
                    <label>業態名</label>
                </td>
                <td class="criteria-cell-label-meisai">
                    <?= $this->AspitFood->select('gyotai', [], ['class' => 'width-full', 'multiple' => true]) ?>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    <label>店舗コード</label>
                </td>
                <td class="criteria-cell-label-meisai">
                    <input type="text" name="codeFrom" id="codeFrom" title="コード(開始)" maxlength="4" class="numeric-4"
                           value=""/>
                    ～
                    <input type="text" name="codeTo" id="codeTo" title="コード(終了)" maxlength="4" class="numeric-4"
                           value=""/>
                    <?= $this->AspitFood->radio('tenpoCodeMethod', ['1' => '値指定', '2' => '範囲指定'], ['val' => '1']); ?>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    <label>店舗名</label>
                </td>
                <td class="criteria-cell-label-meisai">
                    <?= $this->AspitFood->text('tenpoName', 30, ['class' => 'search-layer-criteria-name']); ?>
                    <?= $this->AspitFood->radio('tenpoNameMethod', ['1' => '部分一致', '2' => '完全一致', '3' => '前方一致', '4' => '後方一致'], ['val' => '1']); ?>
                </td>
            </tr>

        </table>
        <div class="flexbox-space-between">
            <div id="loadOuenSettingByTenpo_actionClearCriteria" class="clear-layer-criteria-button text-button">
                クリア
            </div>
            <div id="loadOuenSettingByTenpo_actionSearch" class="request-layer-action-button text-button">
                検索
            </div>
        </div>
    </div>
</div>
<?php /*▼▼▼ 検索時のパラメータ ▼▼▼*/ ?>
<input type="hidden" id="tenpoCode_loadOuenSettingByTenpo" value="<?= h($tenpoInfo['店舗CD']) ?>"/>
<?php /*▲▲▲ 検索時のパラメータ ▲▲▲*/ ?>

<?= $this->AspitFood->formEnd(); ?>
<input type="hidden" id="resultCode_loadOuenSettingByTenpo" value="<?= h($resultCode) ?>"/>

<?php /*▼▼▼ 明細ブロック ▼▼▼*/ ?>
<div id="loadOuenSettingByTenpo_meisaiContainer">
</div>

