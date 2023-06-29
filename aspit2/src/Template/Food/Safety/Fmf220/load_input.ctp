<?php
//インポート
use App\Common\Enum\Food\EnableFilter;
use App\View\AspitFoodView;

/**
 * 「仕入先自社管理食材マスタ」の入力画面のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・BaseAspitFoodControllerで設定したView変数
 * @var string             $baseDate
 * @var bool               $isAspit
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $settingList
 * @var array         $requestData
 * @version  Rev 23.6.26  V2A9-98 食の安心情報サービス リニューアル 新規作成 by 村山
 */
//TODO: 各プログラムでは画面設計に合わせて実装してください。不要な場合はファイルごと削除してください。
?>

<div class="criteria-none-tab-area">
    <div id="actionResetCriteria" class="reset-criteria-button text-button">
        <?= $this->AspitFood->resetIcon(); ?>入力リセット
    </div>
</div>

<div class="criteria-none-tab">
<table id="criteriaTable" class="criteria-table">
    <tr>
        <?php //「自社管理食材コード」：参照時・ラベル表示 左記以外・テキストボックス ?>
        <td class="criteria-cell-label">
            自社管理食材コード
            <?= $this->AspitFood->requiredIcon(['white' => true, 'class' => 'required-icon']); ?>
        </td>
        <td class="cell-criteria-field">
            <span class="click-caution"
                  data-label="自社管理食材コード"
                  data-text="自社管理食材コードは重複登録できません。"><?= $this->AspitFood->cautionIcon() ?></span>
            <?= $this->AspitFood->text('shokuzaiCode', 13,
                ['class' => 'alphabet numeric-13 required-item', 'data-validate' => 'stringCode', 'value' => '']); ?>
            <span class="form-input-validation">（半角13文字以内）</span>
            <span class="form-input-information">貴社の食材管理番号を入力します。</span>
            <?= $this->AspitFood->hidden('shokuzaiCode', ['value' => '']) ?>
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
                ['class' => 'text-30 required-item', 'placeholder' => 'カットキャベツ', 'value' => '']); ?>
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
                ['class' => 'text-30 required-item', 'placeholder' => 'ｶｯﾄｷｬﾍﾞﾂ', 'data-validate' => 'hankaku', 'value' => '']); ?>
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
            <?= $this->AspitFood->text('kikaku', 20, ['class' => 'text-20', 'placeholder' => '500g', 'value' => '']); ?>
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
            <?= $this->AspitFood->text('kikakuKana', 20, ['class' => 'text-20', 'placeholder' => '500g', 'data-validate' => 'hankaku', 'value' => '']); ?>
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
                , $requestData['baseDate'], ['unlimitedYear' => $isAspit, 'data-validate' => 'date']); ?>
            <span class="form-input-information">食材の取引開始日を入力します。</span>
        </td>
    </tr>
    <tr>
        <?php //「取扱終了日」：セレクトボックス ?>
        <td class="criteria-cell-label">
            取扱終了日
        </td>
        <td class="cell-criteria-field date-format">
            <?= $this->AspitFood->nengappi('handlingDateEnd', 2022, 2024
                , '', ['unlimitedYear' => $isAspit, 'data-validate' => 'date', 'prependBlank' => true]); ?>
            <span class="form-input-information">食材の取引終了日を入力します。</span>
        </td>
    </tr>
    <tr>
        <?php //「温度帯」：セレクトボックス ?>
        <td class="criteria-cell-label">
            温度帯
        </td>
        <td class="cell-criteria-field">
            <?php //TODO:Enum追加？ とりあえずコントローラ側で列挙したものを使用?>
            <?= $this->AspitFood->select('temperatureZone', $requestData['temperature'], ['class' => 'width-select-short', 'value' => 0]) ?>
            <span class="form-input-information">食材によって温度帯が異なる場合は選択します。</span>
        </td>
    </tr>
    <tr>
        <?php //「商品情報管理区分」：新規時・ラジオボタン ?>
        <td class="criteria-cell-label">
            商品情報管理区分
        </td>
        <td class="cell-criteria-field">
            <?php //TODO:Enum追加？ とりあえずコントローラ側で列挙したものを使用?>
            <?= $this->AspitFood->radio('itemInfoKanriKubun', $requestData['itemInfoKanriKubun'], ['value' => 0]) ?>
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
                                                             'value' => '', 'class' => 'text-30']); ?>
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
            <?= $this->AspitFood->text('JANCode', 13, ['class' => 'text-JANCode', ['value' => ''], 'data-validate' => 'JANCode']); ?>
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
                <div id="attachmentFileNameLabel1">テスト1</div>
                <div id="attachmentFileNameLabel2">テスト2</div>
                <div id="attachmentFileNameLabel3">テスト3</div>
            </div>
        </td>
    </tr>
</table>
</div>


<input type="hidden" id="resultCode_loadInput" value="<?= h($resultCode) ?>"/>
