<?php
//インポート
use App\View\AspitFoodView;

/**
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $requestData
 * @var array         $tankaKubunData
 * @var string        $minYear
 * @var string        $maxYear
 *
 * @version  Rev 18.9.12  No.18_041  食材マスタ関連機能改修 新規作成 by 松尾
 */

/**
 * 数値フォーマット用
 * @param mixed $data     フォーマット対象データ
 * @param int   $decimals 小数表示桁数
 * @return string
 */
$functionNumberFormat =
    function ($data, int $decimals): string {
        //数値評価できない場合はゼロで初期化
        $data = is_numeric($data) ? $data : '0';
        return number_format($data, $decimals, '.', ',');
    };
?>

<div class="flexbox-space-between">
    <div class="title-main">単価設定</div>
    <div>
        <div id="actionCloseLayer_loadLayerTankaSettingLayer" class="layer-closer-1 layer-close-button text-button">
            閉じる
        </div>
    </div>
</div>
<div id="layerContainer_loadLayerTankaSettingLayer" class="base-color-border">
    <?php /*▼▼▼ メッセージ表示ブロック ▼▼▼*/ ?>
    <div id="messageContainer_loadLayerTankaSettingLayer" class="display-none">
        <div class="flexbox-center">
            <span id="messageText_loadLayerTankaSettingLayer" class="notice-message"></span>
        </div>
    </div>
    <?php if ($resultCode === CODE_SUCCESSFUL): ?>
        <?php /*▼▼▼ フォーム要素本体ブロック ▼▼▼*/ ?>
        <?= $this->AspitFood->formCreate(NULL, ['id' => 'layerForm_loadLayerTankaSettingLayer', 'type' => 'post']); ?>
        <div id="detailArea_loadLayerTankaSettingLayer">
            <table id="detailTable_loadLayerTankaSettingLayer" class="criteria-table">
                <tr>
                    <td class="criteria-cell-label"></td>
                    <td class="criteria-cell-label table-cell-center">単価</td>
                    <td class="criteria-cell-label table-cell-center <?= $requestData['settingFlag2'] === '1' ? '' : 'display-none' ?>">
                        単価２
                    </td>
                    <td class="criteria-cell-label table-cell-center <?= $requestData['settingFlag3'] === '1' ? '' : 'display-none' ?>">
                        単価３
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">
                        新単価開始日
                        <?= $this->AspitFood->requiredIcon(['white' => true, 'class' => 'required-icon']); ?>
                    </td>
                    <td colspan="3">
                        <?= $this->AspitFood->nengappi('newPriceBeginDate_TankaLayer', $minYear, $maxYear, '',
                            ['unlimitedYear' => true, 'prependBlank' => true, 'data-validate' => 'date']); ?>より適用されます
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">
                        本部新単価
                        <?= $this->AspitFood->requiredIcon(['white' => true, 'class' => 'required-icon']); ?>
                    </td>
                    <td>
                        <?= $this->AspitFood->text('newHonbuTanka_TankaLayer', 10,
                            ['class' => 'numeric-9', 'placeholder' => '120', 'data-validate' => 'positiveNumeric']); ?>
                        <span class="form-input-validation">（整数7桁、小数2桁以内）</span>
                    </td>
                    <td class="cell-criteria-field <?= $requestData['settingFlag2'] === '1' ? '' : 'display-none' ?>">
                        <?= $this->AspitFood->text('newHonbuTanka2_TankaLayer', 10,
                            ['class' => 'numeric-9' . ($requestData['settingFlag2'] === '1' ? '' : ' validate-through'), 'placeholder' => '120', 'data-validate' => 'positiveNumeric']); ?>
                        <span class="form-input-validation">（整数7桁、小数2桁以内）</span>
                    </td>
                    <td class="cell-criteria-field <?= $requestData['settingFlag3'] === '1' ? '' : 'display-none' ?>">
                        <?= $this->AspitFood->text('newHonbuTanka3_TankaLayer', 10,
                            ['class' => 'numeric-9' . ($requestData['settingFlag3'] === '1' ? '' : ' validate-through'), 'placeholder' => '120', 'data-validate' => 'positiveNumeric']); ?>
                        <span class="form-input-validation">（整数7桁、小数2桁以内）</span>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">
                        店舗新単価
                        <?= $this->AspitFood->requiredIcon(['white' => true, 'class' => 'required-icon']); ?>
                    </td>
                    <td>
                        <div>
                            <span><?= $this->AspitFood->text('newTenpoTanka_TankaLayer', 10,
                                    ['class' => 'numeric-9', 'placeholder' => '120', 'data-validate' => 'positiveNumeric']); ?></span>
                            （<span id="newTenpoPrice_TankaLayer"></span>）
                            <br>
                            <span><?= $this->AspitFood->select('newTenpoTankaKubun_TankaLayer', $tankaKubunData,
                                    ['class' => 'width-select-short tanka-type validate-through', 'value' => '2']) ?></span>
                            <span class="form-input-validation tenpo-tanka-validation">（整数7桁、小数2桁以内）</span>
                        </div>
                    </td>
                    <td class="cell-criteria-field <?= $requestData['settingFlag2'] === '1' ? '' : 'display-none' ?>">
                        <div>
                            <span><?= $this->AspitFood->text('newTenpoTanka2_TankaLayer', 10,
                                    ['class' => 'numeric-9' . ($requestData['settingFlag2'] === '1' ? '' : ' validate-through'), 'placeholder' => '120', 'data-validate' => 'positiveNumeric']); ?></span>
                            （<span id="newTenpoPrice2_TankaLayer"></span>）
                            <br>
                            <span><?= $this->AspitFood->select('newTenpoTankaKubun2_TankaLayer', $tankaKubunData,
                                    ['class' => 'width-select-short tanka-type validate-through', 'value' => '2']) ?></span>
                            <span class="form-input-validation tenpo-tanka-validation">（整数7桁、小数2桁以内）</span>
                        </div>
                    </td>
                    <td class="cell-criteria-field <?= $requestData['settingFlag3'] === '1' ? '' : 'display-none' ?>">
                        <span><?= $this->AspitFood->text('newTenpoTanka3_TankaLayer', 10,
                                ['class' => 'numeric-9' . ($requestData['settingFlag3'] === '1' ? '' : ' validate-through'), 'placeholder' => '120', 'data-validate' => 'positiveNumeric']); ?></span>
                        （<span id="newTenpoPrice3_TankaLayer"></span>）
                        <br>
                        <span><?= $this->AspitFood->select('newTenpoTankaKubun3_TankaLayer', $tankaKubunData,
                                ['class' => 'width-select-short tanka-type validate-through', 'value' => '2']) ?></span>
                        <span class="form-input-validation tenpo-tanka-validation">（整数7桁、小数2桁以内）</span>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">単価終了日</td>
                    <td colspan="3">
                        <span id="currentPriceFinishDateLabel_TankaLayer">
                            <?php if ($requestData['buttonType'] === 'renewSetting'):   //『新たに設定した単価を修正する』ボタンでレイヤ表示 ?>
                                <?= h($requestData['currentPriceFinishDate']) ?>まで適用されます
                            <?php else: ?>
                                <?php /* 空白表示 */ ?>
                            <?php endif; ?>
                        </span>
                    </td>
                </tr>
                <?php
                if ($requestData['newPriceBeginDate'] !== '') {
                    $honbuTanka = $functionNumberFormat($requestData['newHonbuTanka'], 2);
                    $honbuTanka2 = $functionNumberFormat($requestData['newHonbuTanka2'], 2);
                    $honbuTanka3 = $functionNumberFormat($requestData['newHonbuTanka3'], 2);
                    $tenpoTanka = $functionNumberFormat($requestData['newTenpoTanka'], 2);
                    $tenpoTanka2 = $functionNumberFormat($requestData['newTenpoTanka2'], 2);
                    $tenpoTanka3 = $functionNumberFormat($requestData['newTenpoTanka3'], 2);
                    $tenpoTankaKubun = $requestData['newTenpoTankaKubun'];
                    $tenpoTankaKubun2 = $requestData['newTenpoTankaKubun2'];
                    $tenpoTankaKubun3 = $requestData['newTenpoTankaKubun3'];
                } else {
                    $honbuTanka = $functionNumberFormat($requestData['honbuTanka'], 2);
                    $honbuTanka2 = $functionNumberFormat($requestData['honbuTanka2'], 2);
                    $honbuTanka3 = $functionNumberFormat($requestData['honbuTanka3'], 2);
                    $tenpoTanka = $functionNumberFormat($requestData['tenpoTanka'], 2);
                    $tenpoTanka2 = $functionNumberFormat($requestData['tenpoTanka2'], 2);
                    $tenpoTanka3 = $functionNumberFormat($requestData['tenpoTanka3'], 2);
                    $tenpoTankaKubun = $requestData['tenpoTankaKubun'];
                    $tenpoTankaKubun2 = $requestData['tenpoTankaKubun2'];
                    $tenpoTankaKubun3 = $requestData['tenpoTankaKubun3'];
                }
                ?>
                <tr>
                    <td class="criteria-cell-label">本部単価</td>
                    <td>
                        <?= h($honbuTanka); ?>
                    </td>
                    <td class="cell-criteria-field <?= $requestData['settingFlag2'] === '1' ? '' : 'display-none' ?>">
                        <?= h($honbuTanka2); ?>
                    </td>
                    <td class="cell-criteria-field <?= $requestData['settingFlag3'] === '1' ? '' : 'display-none' ?>">
                        <?= h($honbuTanka3); ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">店舗単価</td>
                    <td>
                        <span><?= h($tenpoTanka); ?></span>
                        （<span id="tenpoPrice_TankaLayer"><?php /* js処理にて計算して自動設定 */ ?></span>）
                        <br>
                        （<span><?= h($tankaKubunData[$tenpoTankaKubun]) ?></span>）
                    </td>
                    <td class="cell-criteria-field <?= $requestData['settingFlag2'] === '1' ? '' : 'display-none' ?>">
                        <span><?= h($tenpoTanka2); ?></span>
                        （<span id="tenpoPrice2_TankaLayer"><?php /* js処理にて計算して自動設定 */ ?></span>）
                        <br>
                        （<span><?= h($tankaKubunData[$tenpoTankaKubun2]) ?></span>）
                    </td>
                    <td class="cell-criteria-field <?= $requestData['settingFlag3'] === '1' ? '' : 'display-none' ?>">
                        <span><?= h($tenpoTanka3); ?></span>
                        （<span id="tenpoPrice3_TankaLayer"><?php /* js処理にて計算して自動設定 */ ?></span>）
                        <br>
                        （<span><?= h($tankaKubunData[$tenpoTankaKubun3]) ?></span>）
                    </td>
                </tr>
            </table>
            <div class="flexbox-flex-end">
                <div class="text-button command-important command-button" id="actionSettingNewTanka">
                    単価反映
                </div>
            </div>
        </div>
        <?= $this->AspitFood->formEnd(); ?>
    <?php endif; ?>
    <input type="hidden" id="resultCode_loadLayerTankaSettingLayer" value="<?= h($resultCode) ?>"/>
