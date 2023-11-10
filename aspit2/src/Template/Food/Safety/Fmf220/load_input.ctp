<?php
//インポート
use App\View\AspitFoodView;

/**
 * 「仕入先自社管理食材マスタ」の入力画面のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・BaseAspitFoodControllerで設定したView変数
 * @var string          $baseDate
 * ・コントローラーで設定したView変数
 * @var int             $resultCode
 * @var array           $requestData
 * @version  Rev 23.6.26  V2A9-98 食の安心情報サービス リニューアル 新規作成 by 村山
 */
?>

<div class="criteria-none-tab-area">
    <div id="actionResetCriteria" class="reset-criteria-button text-button">
        <?= $this->AspitFood->resetIcon(); ?>入力リセット
    </div>
</div>

<div class="criteria-none-tab">
<?= $this->AspitFood->formCreate(NULL, ['id' => 'inputForm', 'type' => 'post', 'name' => 'inputForm']); ?>
<table id="criteriaTable" class="criteria-table">
    <tr>
        <?php //「自社管理食材コード」：更新時・ラベル表示 左記以外・テキストボックス ?>
        <td class="criteria-cell-label">
            自社管理食材コード
            <?php if ($requestData['shoriMode'] === $requestData['shoriModeList']['INSERT_SHOKUZAI']): ?>
                <?= $this->AspitFood->requiredIcon(['white' => true, 'class' => 'required-icon']); ?>
            <?php endIf;?>
        </td>
        <td class="cell-criteria-field">
            <?php if ($requestData['shoriMode'] === $requestData['shoriModeList']['INSERT_SHOKUZAI']): ?>
            <span class="click-caution"
                  data-label="自社管理食材コード"
                  data-text="自社管理食材コードは重複登録できません。"><?= $this->AspitFood->cautionIcon() ?></span>
                    <?= $this->AspitFood->text('shokuzaiCode', 13,
                    ['class' => 'alphabet numeric-13 required-item', 'value' => $requestData['shokuzaiCode']]); ?>
            <span class="form-input-validation">（半角13文字以内）</span>
            <span class="form-input-information">貴社の食材管理番号を入力します。</span>
            <?php else:?>
                <?=h($requestData['shokuzaiCode'])?>
                <?= $this->AspitFood->hidden('shokuzaiCode', ['value' => $requestData['shokuzaiCode']]); ?>
            <?php endIf;?>
        </td>
    </tr>
    <tr>
        <?php //「食材名称」：テキストボックス ?>
        <td class="criteria-cell-label">
            食材名称
            <?= $this->AspitFood->requiredIcon(['white' => true, 'class' => 'required-icon']); ?>
        </td>
        <td class="cell-criteria-field">
            <?= $this->AspitFood->text('shokuzaiName', 50,
                ['class' => 'text-30 required-item', 'placeholder' => 'カットキャベツ', 'value' => $requestData['shokuzaiName']]); ?>
            <span class="form-input-validation">（全角25文字以内）</span>
            <span class="form-input-information">貴社側で管理する食材名称を入力します。</span>
        </td>
    </tr>
    <tr>
        <?php //「食材ｶﾅ名称」：テキストボックス ?>
        <td class="criteria-cell-label">
            食材ｶﾅ名称
            <?= $this->AspitFood->requiredIcon(['white' => true, 'class' => 'required-icon']); ?>
        </td>
        <td class="cell-criteria-field">
            <?= $this->AspitFood->text('shokuzaiKana', 30,
                ['class' => 'text-30 required-item', 'placeholder' => 'ｶｯﾄｷｬﾍﾞﾂ', 'value' => $requestData['shokuzaiKana']]); ?>
            <span class="form-input-validation">（半角ｶﾅ30文字以内）</span>
            <span class="click-information" data-label="食材ｶﾅ名称"
                  data-text="半角ｶﾅ文字は、文字入力後にキーボードの「F8」を押すと変換されます。"><?= $this->AspitFood->questionIcon() ?></span>
        </td>
    </tr>
    <tr id="kikaku_tr">
        <?php //「規格」：テキストボックス ?>
        <td class="criteria-cell-label">
            規格
            <?= $this->AspitFood->requiredIcon(['white' => true, 'class' => 'required-icon display-none']); ?>
        </td>
        <td class="cell-criteria-field">
            <?= $this->AspitFood->text('kikaku', 20, ['class' => 'text-20', 'placeholder' => '500g', 'value' => $requestData['kikaku']]); ?>
            <span class="value-label"></span>
            <span class="form-input-validation">(全角10文字以内)</span>
            <span class="form-input-information">商品の詳細情報を入力します。</span>
        </td>
    </tr>
    <tr>
        <?php //「規格ｶﾅ名称」：テキストボックス ?>
        <td class="criteria-cell-label">
            規格ｶﾅ名称
        </td>
        <td class="cell-criteria-field">
            <?= $this->AspitFood->text('kikakuKana', 20, ['class' => 'text-20', 'placeholder' => '500g', 'value' => $requestData['kikakuKana']]); ?>
            <span class="value-label"></span>
            <span class="form-input-validation">(半角ｶﾅ20文字以内)</span>
            <span class="click-information" data-label="規格ｶﾅ名称"
                  data-text="半角ｶﾅ文字は、文字入力後にキーボードの「F8」を押すと変換されます。"><?= $this->AspitFood->questionIcon() ?></span>
        </td>
    </tr>
    <tr>
        <?php //「取扱開始日」：セレクトボックス ?>
        <td class="criteria-cell-label">
            取扱開始日
            <?= $this->AspitFood->requiredIcon(['white' => true, 'class' => 'required-icon']); ?>
        </td>
        <td class="cell-criteria-field date-format">
            <?= $this->AspitFood->nengappi('handlingDateStart', $requestData['minYear'], $requestData['maxYear']
                , $requestData['handlingDateStart'], ['unlimitedYear' => true, 'data-validate' => 'date']); ?>
            <span class="form-input-information">食材の取引開始日を入力します。</span>
        </td>
    </tr>
    <tr>
        <?php //「取扱終了日」：セレクトボックス ?>
        <td class="criteria-cell-label">
            取扱終了日
        </td>
        <td class="cell-criteria-field date-format">
            <?= $this->AspitFood->nengappi('handlingDateEnd', $requestData['minYear'], $requestData['maxYear']
                , $requestData['handlingDateEnd'], ['unlimitedYear' => true, 'data-validate' => 'date', 'prependBlank' => true]); ?>
            <span class="form-input-information">食材の取引終了日を入力します。</span>
        </td>
    </tr>
    <tr>
        <?php //「温度帯」：セレクトボックス ?>
        <td class="criteria-cell-label">
            温度帯
        </td>
        <td class="cell-criteria-field">
            <?= $this->AspitFood->select('temperatureZone', $requestData['temperatureZoneList'], ['class' => 'width-select-short', 'value' => $requestData['temperatureZone']]) ?>
            <span class="form-input-information">食材によって温度帯が異なる場合は選択します。</span>
        </td>
    </tr>
    <tr>
        <?php //「商品情報管理区分」：新規時・ラジオボタン ?>
        <td class="criteria-cell-label">
            商品情報管理区分
        </td>
        <td class="cell-criteria-field">
            <?= $this->AspitFood->radio('itemInfoKanriKubun', $requestData['itemInfoKanriKubunList'], ['value' => $requestData['itemInfoKanriKubun']]) ?>
        </td>
    </tr>
    <tr>
        <?php //「関連商品情報」 ?>
        <td class="criteria-cell-label">
            関連商品情報
        </td>
        <td class="cell-criteria-field">
            <div id="shokuzai_button" class="shokuzai-input-button text-button">食材選択</div>
            <?= $this->AspitFood->text('txtShohinName', 20, ['id'    => 'shohinInfo_shohinName', 'readonly' => 'readonly',
                                                             'value' => $requestData['shohinInfo_shohinName'], 'class' => 'text-30']); ?>
            <br>
            <div id="delete_relation_button" class="shokuzai-input-button text-button">関連削除</div>
        </td>
    </tr>
    <tr>
        <?php //「JANコード」：テキストボックス ?>
        <td class="criteria-cell-label">
            JANコード
        </td>
        <td class="cell-criteria-field">
            <?= $this->AspitFood->text('JANCode', 13, ['class' => 'text-JANCode', ['value' => $requestData['JANCode']]]); ?>
            <span class="form-input-validation">（半角数字13文字以内）</span>
        </td>
    </tr>
    <tr>
        <?php //「添付ファイル」：ボタン,ラベル ?>
        <td class="criteria-cell-label">
            添付ファイル
        </td>
        <td class="cell-criteria-field">
            <div id="attachmentFileEdit" class="shokuzai-input-button text-button">ファイル添付</div>
                <span class="click-information" data-label="添付ファイル"
                      data-text="添付できるファイルのサイズは、1ファイルにつき3Mbyteまでとなります。"><?= $this->AspitFood->questionIcon() ?></span>
                <br>
            <div>
                <div id="attachmentFileNameLabel1"><?=h($requestData['attachmentFileName1']) ?></div>
                <?= $this->AspitFood->hidden('attachmentFileName1', ['value' => $requestData['attachmentFileName1']]); ?>
                <div id="attachmentFileNameLabel2"><?=h($requestData['attachmentFileName2']) ?></div>
                <?= $this->AspitFood->hidden('attachmentFileName2', ['value' => $requestData['attachmentFileName2']]); ?>
                <div id="attachmentFileNameLabel3"><?=h($requestData['attachmentFileName3']) ?></div>
                <?= $this->AspitFood->hidden('attachmentFileName3', ['value' => $requestData['attachmentFileName3']]); ?>
            </div>
        </td>
    </tr>
</table>

<?= $this->AspitFood->hidden('shoriMode', ['value' => $requestData['shoriMode']]); ?>
<?= $this->AspitFood->hidden('shoriPhase', ['value' => $requestData['shoriPhase']]); ?>
<?= $this->AspitFood->hidden('commandId'); ?>
<?= $this->AspitFood->hidden('errorCount', ['value' => '0']); ?>

<?php // 食の安心情報（FDB企業CDは画面表示時の情報を引き継ぐ） ?>
<?= $this->AspitFood->hidden('hidShohinName', ['value' => $requestData['shohinInfo_shohinName']]); ?>
<?= $this->AspitFood->hidden('hidMakerCd', ['value' => $requestData['shohinInfo_makerCode']]); ?>
<?= $this->AspitFood->hidden('hidMakerPCd', ['value' => $requestData['shohinInfo_makerPrivateCode']]); ?>
<?= $this->AspitFood->hidden('hidCoShohin', ['value' => $requestData['shohinInfo_commonShohinCode']]); ?>
<?= $this->AspitFood->hidden('hidFDBFLG', ['value' => $requestData['shohinInfo_FDBFLG']]); ?>
<?= $this->AspitFood->hidden('hidITFCode', ['value' => $requestData['shohinInfo_ITFCode']]); ?>

<?php // 食の安心情報 （画面初期表示時情報・更新時に変更があったか否かの判断に利用）?>
<?= $this->AspitFood->hidden('shohinInfo_makerCodeOriginal', ['value' => $requestData['shohinInfo_makerCodeOriginal']]); ?>
<?= $this->AspitFood->hidden('shohinInfo_makerPrivateCodeOriginal', ['value' => $requestData['shohinInfo_makerPrivateCodeOriginal']]); ?>
<?= $this->AspitFood->hidden('shohinInfo_commonShohinCodeOriginal', ['value' => $requestData['shohinInfo_commonShohinCodeOriginal']]); ?>
<?= $this->AspitFood->hidden('shohinInfo_FDBFLGOriginal', ['value' => $requestData['shohinInfo_FDBFLGOriginal']]); ?>
<?= $this->AspitFood->hidden('shohinInfo_ITFCodeOriginal', ['value' => $requestData['shohinInfo_ITFCodeOriginal']]); ?>

<?php // 添付ファイル情報(入力リセット用情報も含む） ?>
<?= $this->AspitFood->hidden('attachmentFileId1', ['value' => $requestData['attachmentFileId1']]) ?>
<?= $this->AspitFood->hidden('attachmentFileId2', ['value' => $requestData['attachmentFileId2']]) ?>
<?= $this->AspitFood->hidden('attachmentFileId3', ['value' => $requestData['attachmentFileId3']]) ?>
<?= $this->AspitFood->hidden('attachmentFileId1_ForReset', ['value' => $requestData['attachmentFileId1']]) ?>
<?= $this->AspitFood->hidden('attachmentFileId2_ForReset', ['value' => $requestData['attachmentFileId2']]) ?>
<?= $this->AspitFood->hidden('attachmentFileId3_ForReset', ['value' => $requestData['attachmentFileId3']]) ?>
<?= $this->AspitFood->hidden('attachmentFileName1_ForReset', ['value' => $requestData['attachmentFileName1']]) ?>
<?= $this->AspitFood->hidden('attachmentFileName2_ForReset', ['value' => $requestData['attachmentFileName2']]) ?>
<?= $this->AspitFood->hidden('attachmentFileName3_ForReset', ['value' => $requestData['attachmentFileName3']]) ?>

<?php // 商品関連情報 ?>

<?= $this->AspitFood->formEnd(); ?>
</div>




<input type="hidden" id="resultCode_loadInput" value="<?= h($resultCode) ?>"/>
