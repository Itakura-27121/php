<?php
//インポート
use App\View\AspitFoodView;

/**
 * 「仕入先自社管理食材マスタ」の確認画面のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $requestData
 * @version  Rev 23.6.26  V2A9-98 食の安心情報サービス リニューアル 新規作成 by 村山
 */
?>
<?= $this->AspitFood->formCreate(NULL, ['id' => 'inputForm', 'type' => 'post']); ?>
<div class="criteria-none-tab">
    <table id="criteriaTable" class="criteria-table">
        <tr>
            <?php //「自社管理食材コード」 ?>
            <td class="criteria-cell-label">
                自社管理食材コード
            </td>
            <td class="cell-criteria-field">
                <?= $this->AspitFood->hidden('shokuzaiCode', ['value' => $requestData['shokuzaiCode']]) ?>
                <span><?=h($requestData['shokuzaiCode']) ?></span>
            </td>
        </tr>
        <tr>
            <?php //「食材ｶﾅ名称」 ?>
            <td class="criteria-cell-label">
                食材名称
            </td>
            <td class="cell-criteria-field">
                <?= $this->AspitFood->hidden('shokuzaiName', ['value' => $requestData['shokuzaiName']]) ?>
                <span><?=h($requestData['shokuzaiName']) ?></span>
            </td>
        </tr>
        <tr>
            <?php //「食材ｶﾅ名称」 ?>
            <td class="criteria-cell-label">
                食材ｶﾅ名称
            </td>
            <td class="cell-criteria-field">
                <?= $this->AspitFood->hidden('shokuzaiKana', ['value' => $requestData['shokuzaiKana']]) ?>
                <span><?=h($requestData['shokuzaiKana']) ?></span>
            </td>
        </tr>
        <tr>
            <?php //「規格」 ?>
            <td class="criteria-cell-label">
                規格
            </td>
            <td class="cell-criteria-field">
                <?= $this->AspitFood->hidden('kikaku', ['value' => $requestData['kikaku']]) ?>
                <span><?=h($requestData['kikaku']) ?></span>
            </td>
        </tr>
        <tr>
            <?php //「規格ｶﾅ名称」 ?>
            <td class="criteria-cell-label">
                規格ｶﾅ名称
            </td>
            <td class="cell-criteria-field">
                <?= $this->AspitFood->hidden('kikakuKana', ['value' => $requestData['kikakuKana']]) ?>
                <span><?=h($requestData['kikakuKana']) ?></span>
            </td>
        </tr>
        <tr>
            <?php //「取扱開始日」 ?>
            <td class="criteria-cell-label">
                取扱開始日
            </td>
            <td class="cell-criteria-field">
                <?= $this->AspitFood->hidden('handlingDateStart', ['class' => 'width-full', 'value' => $requestData['handlingDateStart']]) ?>
                <span><?=h($requestData['handlingDateStart']) ?></span>
            </td>
        </tr>
        <tr>
            <?php //「取扱終了日」 ?>
            <td class="criteria-cell-label">
                取扱終了日
            </td>
            <td class="cell-criteria-field">
                <?= $this->AspitFood->hidden('handlingDateEnd', ['class' => 'width-full', 'value' => $requestData['handlingDateEnd']]) ?>
                <span><?=h($requestData['handlingDateEnd']) ?></span>
            </td>
        </tr>
        <tr>
            <?php //「温度帯」 ?>
            <td class="criteria-cell-label">
                温度帯
            </td>
            <td class="cell-criteria-field">
                <?= $this->AspitFood->hidden('temperatureZone', ['value' => $requestData['temperatureZone']]) ?>
                <span><?=h($requestData['temperatureZoneList'][$requestData['temperatureZone']])?></span>
            </td>
        </tr>
        <tr>
            <?php //「商品情報管理区分」 ?>
            <td class="criteria-cell-label">
                商品情報管理区分
            </td>
            <td class="cell-criteria-field">
                <?= $this->AspitFood->hidden('itemInfoKanriKubun', ['value' => $requestData['itemInfoKanriKubun']]) ?>
                <span><?=h($requestData['itemInfoKanriKubunList'][$requestData['itemInfoKanriKubun']])?></span>
            </td>
        </tr>
        <tr>
            <?php //「関連商品情報」 ?>
            <td class="criteria-cell-label">
                関連商品情報
            </td>
            <td class="cell-criteria-field">
                <?= $this->AspitFood->hidden('shohinInfo_shohinName', ['value' => $requestData['shohinInfo_shohinName']]) ?>
                <span><?=h($requestData['shohinInfo_shohinName']) ?></span>
            </td>
        </tr>
        <tr>
            <?php //「JANコード」 ?>
            <td class="criteria-cell-label">
                JANコード
            </td>
            <td class="cell-criteria-field">
                <?= $this->AspitFood->hidden('JANCode', ['value' => $requestData['JANCode']]) ?>
                <span><?=h($requestData['JANCode']) ?></span>
            </td>
        </tr>
        <tr>
            <?php //「添付ファイル」 ?>
            <td class="criteria-cell-label">
                添付ファイル
            </td>
            <td class="cell-criteria-field">
                <div><?=h($requestData['attachmentFileName1']) ?></div>
                <?= $this->AspitFood->hidden('attachmentFileName1', ['value' => $requestData['attachmentFileName1']]); ?>
                <?= $this->AspitFood->hidden('attachmentFileId1', ['value' => $requestData['attachmentFileId1']]); ?>
                <div><?=h($requestData['attachmentFileName2']) ?></div>
                <?= $this->AspitFood->hidden('attachmentFileName2', ['value' => $requestData['attachmentFileName2']]); ?>
                <?= $this->AspitFood->hidden('attachmentFileId2', ['value' => $requestData['attachmentFileId2']]); ?>
                <div><?=h($requestData['attachmentFileName3']) ?></div>
                <?= $this->AspitFood->hidden('attachmentFileName3', ['value' => $requestData['attachmentFileName3']]); ?>
                <?= $this->AspitFood->hidden('attachmentFileId3', ['value' => $requestData['attachmentFileId3']]); ?>
            </td>
        </tr>
    </table>
</div>

<?= $this->AspitFood->hidden('shoriMode', ['value' => $requestData['shoriMode']]); ?>
<?= $this->AspitFood->hidden('shoriPhase', ['value' => $requestData['shoriPhase']]); ?>
<?= $this->AspitFood->hidden('commandId'); ?>

<?php // 食の安心情報（FDB企業CDは画面表示時の情報を引き継ぐ） ?>
<?= $this->AspitFood->hidden('hidShohinName', ['value' => $requestData['shohinInfo_shohinName']]); ?>
<?= $this->AspitFood->hidden('hidMakerCd', ['value' => $requestData['shohinInfo_makerCode']]); ?>
<?= $this->AspitFood->hidden('hidMakerPCd', ['value' => $requestData['shohinInfo_makerPrivateCode']]); ?>
<?= $this->AspitFood->hidden('hidCoShohin', ['value' => $requestData['shohinInfo_commonShohinCode']]); ?>
<?= $this->AspitFood->hidden('hidFDBFLG', ['value' => $requestData['shohinInfo_FDBFLG']]); ?>
<?= $this->AspitFood->hidden('hidITFCode', ['value' => $requestData['shohinInfo_ITFCode']]); ?>
<?php // 食の安心情報 （画面初期表示時情報・更新時に変更があったか否かの判断に利用）?>
<?= $this->AspitFood->hidden('shohinInfo_makerCodeOriginal', ['value' => $requestData['shohinInfo_makerCode']]); ?>
<?= $this->AspitFood->hidden('shohinInfo_makerPrivateCodeOriginal', ['value' => $requestData['shohinInfo_makerPrivateCode']]); ?>
<?= $this->AspitFood->hidden('shohinInfo_commonShohinCodeOriginal', ['value' => $requestData['shohinInfo_commonShohinCode']]); ?>
<?= $this->AspitFood->hidden('shohinInfo_FDBFLGOriginal', ['value' => $requestData['shohinInfo_FDBFLG']]); ?>
<?= $this->AspitFood->hidden('shohinInfo_ITFCodeOriginal', ['value' => $requestData['shohinInfo_ITFCode']]); ?>

<?= $this->AspitFood->formEnd(); ?>

<?= $this->AspitFood->hidden('errorMessage', ['value' => $requestData['errorMessage']]); ?>
<?= $this->AspitFood->hidden('resultMessage', ['value' => $requestData['resultMessage']]); ?>
<input type="hidden" id="resultCode_loadShokuzai" value="<?= h($resultCode) ?>"/>
