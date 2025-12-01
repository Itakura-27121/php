<?php
//インポート
use App\Common\Enum\Food\CodeMethod;
use App\Common\Enum\Food\FcMode;
use App\Common\Enum\PageLimit;
use App\View\AspitFoodView;

/**
 * 「登録状況確認」レイヤ
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var mixed[]       $requestData
 *
 * @version  Rev 19.1.21  No.18_041 食材マスタ関連機能改修(s-715,s-756,s-798,s-797,s-802,s-847,s-859,s-873) 新規作成 by 松尾
 * @version  Rev 25.9.4  V2A9-1040 SVRの食材マスタ編集権限付与対応（s-1324）by 高柳
 */
$layerCloserClass = 'layer-closer-' . $requestData['layerLevel'];
?>
<div id="kigyoShokuzaiExistsCheck_container">
    <div class="flexbox-flex-end">
        <div>
            <div class="<?= h($layerCloserClass) ?> layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <div class="layer-title-container flexbox-flex-start">
        <div>
            <div class="title-main">登録状況を確認する</div>
            <div class="title-sub">未登録の食材コードを探す機能です。</div>
        </div>
    </div>
    <?= $this->Form->create(NULL, ['id' => 'kigyoShokuzaiExistsCheck_searchForm', 'type' => 'post']); ?>
    <?= $this->AspitFood->hidden('pageLimit', ['id' => 'loadLayer_pageLimit']) ?>
    <?= $this->AspitFood->hidden('searchMethod', ['id' => 'loadLayer_searchMethod']) ?>
    <?= $this->AspitFood->hidden('registeredVisibleFlag', ['id' => 'loadLayer_registeredVisibleFlag']) ?>
    <?= $this->AspitFood->hidden('shokuzaiCodeFrom', ['id' => 'loadLayer_shokuzaiCodeFrom']) ?>
    <?= $this->AspitFood->hidden('shokuzaiCodeTo', ['id' => 'loadLayer_shokuzaiCodeTo']) ?>
    <?= $this->AspitFood->hidden('shokuzaiCodeMulti', ['id' => 'loadLayer_shokuzaiCodeMulti']) ?>
    <?= $this->AspitFood->hidden('fromOnlyFlag', ['id' => 'loadLayer_fromOnlyFlag']) ?>
    <?= $this->AspitFood->hidden('shokuzaiCodeMethod', ['id' => 'loadLayer_shokuzaiCodeMethod']) ?>
    <?= $this->AspitFood->hidden('shokuzaiCodeType', ['id' => 'loadLayer_shokuzaiCodeType']) ?>
    <?= $this->AspitFood->hidden('shokuzaiName', ['id' => 'loadLayer_shokuzaiName']) ?>
    <?= $this->AspitFood->hidden('shokuzaiNameMethod', ['id' => 'loadLayer_shokuzaiNameMethod']) ?>
    <?= $this->AspitFood->hidden('kikaku', ['id' => 'loadLayer_kikaku']) ?>
    <?= $this->AspitFood->hidden('kikakuMethod', ['id' => 'loadLayer_kikakuMethod']) ?>
    <?= $this->AspitFood->hidden('settingCapital', ['id' => 'kigyoShokuzaiExistsCheck_settingCapital']) ?>
    <?= $this->AspitFood->hidden('enableObject', ['value' => $requestData['enableObject']]) ?>
    <div class="criteria-none-tab">
        <div class="criteria-group-header flexbox-space-between">
            検索条件
            <span id="kigyoShokuzaiExistsCheck_toggleIcons" class="image-button">
                <?= $this->AspitFood->toggleIcons('kigyoShokuzaiExistsCheck_searchAreaToggleButton', ['class' => 'search-area-toggle-button']); ?>
            </span>
        </div>
        <div id="kigyoShokuzaiExistsCheck_criteriaInputArea" class="criteria-group-content">
            <table id="kigyoShokuzaiExistsCheck_criteriaTable" class="search-layer-criteria-table">
                <tr>
                    <td class="criteria-cell-label">
                        表示件数
                    </td>
                    <td class="cell-criteria-field">
                        <?= $this->AspitFood->numberselect('kigyoShokuzaiExistsCheck_pageLimit', PageLimit::getValueList(), ['val' => h($requestData['pageLimit'])]); ?>
                        件
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">
                        検索方法
                    </td>
                    <td class="cell-criteria-field">
                        <?= $this->AspitFood->radio('kigyoShokuzaiExistsCheck_searchMethod',
                            [0 => '企業食材コード検索', 1 => '最終コード検索', 2 => '空きコード検索'], ['value' => 0]) ?>
                        （
                        <label for="kigyoShokuzaiExistsCheck_registeredVisibleFlag">
                            <?= $this->AspitFood->checkbox('kigyoShokuzaiExistsCheck_registeredVisibleFlag',
                                ['id' => 'kigyoShokuzaiExistsCheck_registeredVisibleFlag', 'disabled' => 'disabled']) ?>
                            登録済み食材コードも表示する
                        </label>
                        ）
                        <?php if (!$this->isPc()): ?><br><?php endif; ?>
                        <?= $this->AspitFood->radio('kigyoShokuzaiExistsCheck_searchMethod', [3 => '企業食材名称検索']) ?>
                    </td>
                </tr>
                <?php if ($requestData['fcmode'] === FcMode::SVR): ?>
                    <tr>
                        <td id="layerKigyoLabel" class="criteria-cell-label">
                            企業名
                        </td>
                        <?php if ($requestData['enableObject'] === "1" && $requestData['kigyoCode'] !== "0"): ?>
                            <td class="cell-criteria-field" colspan="3">
                                <span id="kigyoCode_recipeView"><?= h($requestData['kigyoName']) ?></span>
                                <?= $this->AspitFood->hidden('layerKigyo', ['val' => $requestData['kigyoCode']]); ?>
                            </td>
                        <?php else: ?>
                            <td class="cell-criteria-field" colspan="3">
                                <?= $this->AspitFood->select('layerKigyo', [],
                                    ['class' => 'width-full', 'multiple' => false]) ?>
                            </td>
                        <?php endif; ?>
                    </tr>
                <?php endif; ?>
                <tr>
                    <td class="criteria-cell-label" rowspan="3">
                        企業食材コード
                    </td>
                    <td class="cell-criteria-field">
                        <div id="kigyoShokuzaiExistsCheck_codeRangeArea" class="flexbox-flex-start">
                            <div>
                                <?= $this->AspitFood->text('kigyoShokuzaiExistsCheck_shokuzaiCodeFrom', 13, ['class' => 'alphabet numeric-13']); ?>
                                <?= $this->AspitFood->textarea('kigyoShokuzaiExistsCheck_shokuzaiCodeMulti', 3, ['class' => 'alphabet']) ?>
                                ～
                                <?= $this->AspitFood->text('kigyoShokuzaiExistsCheck_shokuzaiCodeTo', 13, ['class' => 'alphabet numeric-13', 'disabled' => 'disabled']); ?>
                            </div>
                            &nbsp;
                            <div>
                                <?= $this->AspitFood->checkbox('kigyoShokuzaiExistsCheck_fromOnlyFlag',
                                    ['id' => 'kigyoShokuzaiExistsCheck_fromOnlyFlag', 'disabled' => 'disabled']) ?>
                                <label for="kigyoShokuzaiExistsCheck_fromOnlyFlag">
                                    <?php if ($this->isPc()): ?>
                                        企業食材コード（To）を指定しない（10,000件固定検索）
                                    <?php else: ?>
                                        企業食材コード（To）を指定しない<br>
                                        &nbsp;&nbsp;（10,000件固定検索）
                                    <?php endif; ?>
                                </label>
                            </div>
                            <div id="kigyoShokuzaiExistsCheck_nextCodeNumber" class="text-button normal-color-button">
                                次の10,000件
                            </div>
                        </div>
                    </td>
                </tr>
                <tr>
                    <td class="cell-criteria-field">
                        <?= $this->AspitFood->radio('kigyoShokuzaiExistsCheck_shokuzaiCodeMethod', CodeMethod::getList(), ['value' => '1']); ?>
                    </td>
                </tr>
                <tr>
                    <td class="cell-criteria-field">
                        <?= $this->AspitFood->radio('kigyoShokuzaiExistsCheck_shokuzaiCodeType',
                            [0 => '食材コードを数値として扱う', 1 => '食材コードを文字列として扱う'], ['value' => '0']); ?><br>
                        ※【企業食材コードを数値として扱う】を選択の場合、数値変換できる企業食材CDのみ抽出対象となります
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">
                        企業食材名称
                    </td>
                    <td class="cell-criteria-field">
                        <div class="flexbox-flex-start">
                            <?= $this->AspitFood->text('kigyoShokuzaiExistsCheck_shokuzaiName', 80,
                                ['class' => 'name-input-text-box', 'disabled' => 'disabled']); ?>
                            <?= $this->AspitFood->radio('kigyoShokuzaiExistsCheck_shokuzaiNameMethod',
                                [0 => 'すべて含む', 1 => 'いずれかを含む'], ['value' => '0', 'disabled' => 'disabled']) ?>
                        </div>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">
                        規格
                    </td>
                    <td class="cell-criteria-field">
                        <div class="flexbox-flex-start">
                            <?= $this->AspitFood->text('kigyoShokuzaiExistsCheck_kikaku', 40,
                                ['class' => 'name-input-text-box', 'disabled' => 'disabled']); ?>
                            <?= $this->AspitFood->radio('kigyoShokuzaiExistsCheck_kikakuMethod',
                                [0 => 'すべて含む', 1 => 'いずれかを含む'], ['value' => '0', 'disabled' => 'disabled']) ?>
                        </div>
                    </td>
                </tr>
            </table>
            <div id="requestAdditionFlexContainer" class="flexbox-space-between">
                <div id="kigyoShokuzaiExistsCheck_actionClear" class="clear-layer-criteria-button text-button">
                    クリア
                </div>
                <div id="kigyoShokuzaiExistsCheck_actionSearch" class="request-layer-action-button text-button">
                    検索
                </div>
            </div>
        </div>
    </div>
    <?= $this->AspitFood->hidden('fcmode', ['val' => $requestData['fcmode']]); ?>
    <?= $this->Form->end(); ?>
    <div id="kigyoShokuzaiExistsCheck_resultContainer"></div>
</div>
