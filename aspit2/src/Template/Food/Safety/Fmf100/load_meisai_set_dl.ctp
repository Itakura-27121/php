<?php
//インポート
use App\Common\Enum\UserType;
use App\View\AspitFoodView;

/**
 * 「商品情報条件設定」のDLパターン内容設定のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $requestData
 * @var array[]       $setFormData
 * @var array         $patternData
 * @var array         $hourList
 * @var array         $minuteList
 * @var array         $releaseData
 *
 * @version  Rev 23.9.26  V2A9-98食の安心情報サービス　リニューアル 新規作成 by 徳永
 * @version  Rev 25.3.12  V2A9-1156 食の安心情報サービス機能拡張の件（s-1371） by 川村
 */
?>
<?= $this->AspitFood->formCreate(NULL, ['id' => 'setDlForm', 'type' => 'post']); ?>
<?= $this->AspitFood->hidden('patternId', ["value" => $requestData['patternId']]); ?>
<?= $this->AspitFood->hidden('createDateTime', ["value" => $requestData['createDataTime']]); ?>
<div class="buttonArea">
    <div id="backToSelectPattern" class="normal-button text-button">戻る</div>
</div>
<table id="patternSettingTable" class="criteria-table">
    <tr>
        <td class="criteria-cell-label">パターン名
            <?= $this->AspitFood->requiredIcon(['white' => true, 'class' => 'required-icon']); ?></td>
        <td><?= $this->AspitFood->text('patternName', 50, ['value' => h($patternData['ﾊﾟﾀｰﾝ名'])]); ?></td>
    </tr>
    <tr>
        <td class="criteria-cell-label">ファイル形式</td>
        <td>
            <?= $this->AspitFood->radio('fileType', ['0' => '可変長（CSV）', '1' => '固定長（DAT）'], ['value' => h($patternData['ﾌｧｲﾙ形式'])]) ?>
        </td>
    </tr>
    <tr>
        <td class="criteria-cell-label">出力形式</td>
        <td>
            <?= $this->AspitFood->radio('outputType', ['0' => '手動', '1' => '自動（バッチ）', '2' => '定期（バッチ）'], ['value' => h($patternData['出力形式'])]) ?>
            <?= $this->AspitFood->hidden('outputTypeBefore', ["value" => $patternData['出力形式'] !== Null ? $patternData['出力形式'] : "0"]); ?>
        </td>
    </tr>
    <tr>
        <td class="criteria-cell-label">圧縮形式</td>
        <td>
            <?= $this->AspitFood->radio('archiveType', ['1' => 'ZIP', '2' => 'LZH'], ['value' => (h($patternData['圧縮形式']) === '0') ? '1' : h($patternData['圧縮形式'])]) ?>
        </td>
    </tr>
    <tr>
        <td class="criteria-cell-label">出力時刻</td>

        <td>
            <?= $this->AspitFood->select('outputHour', $hourList, ['class' => 'textBox-short', 'value' => h($patternData['出力時刻_時'])]) ?>
            ：
            <?= $this->AspitFood->select('outputMinute', $minuteList, ['class' => 'textBox-short', 'value' => h($patternData['出力時刻_分'])]) ?>
        </td>
    </tr>
    <tr>
        <td class="criteria-cell-label">項目名出力</td>
        <td>
            <div class="padding-checkbox"><?= $this->AspitFood->checkbox('itemName',
                    ['value' => "1", 'checked' => ($patternData['項目名出力ﾌﾗｸﾞ'] === "1") ? "checked" : ""]); ?>
                <span>項目名を出力する</span></div>
        </td>
    </tr>
    <tr>
        <td class="criteria-cell-label">商品情報ﾌｧｲﾙ名
            <?= $this->AspitFood->requiredIcon(['white' => true, 'class' => 'required-icon']); ?></td>
        <td>
            <?= $this->AspitFood->text('shohin', 50, ['value' => h($patternData['商品情報ﾌｧｲﾙ名'])]); ?>
            <span class="fileTypeStr">CSV</span>
        </td>
    </tr>
    <tr>
        <td class="criteria-cell-label">ITF情報ﾌｧｲﾙ名
            <?= $this->AspitFood->requiredIcon(['white' => true, 'class' => 'required-icon']); ?></td>
        <td>
            <?= $this->AspitFood->text('itf', 50, ['value' => h($patternData['ITF情報ﾌｧｲﾙ名'])]); ?>
            <span class="fileTypeStr">CSV</span>
        </td>
    </tr>
    <tr>
        <td class="criteria-cell-label">内訳情報ﾌｧｲﾙ名
            <?= $this->AspitFood->requiredIcon(['white' => true, 'class' => 'required-icon']); ?></td>
        <td>
            <?= $this->AspitFood->text('breakdown', 50, ['value' => h($patternData['内訳情報ﾌｧｲﾙ名'])]); ?>
            <span class="fileTypeStr">CSV</span>
        </td>
    </tr>
    <tr>
        <td class="criteria-cell-label">画像添付ﾌｧｲﾙ情報ﾌｧｲﾙ名
            <?= $this->AspitFood->requiredIcon(['white' => true, 'class' => 'required-icon']); ?></td>
        <td>
            <?= $this->AspitFood->text('attached', 50, ['value' => h($patternData['画像添付ﾌｧｲﾙ情報ﾌｧｲﾙ名'])]); ?>
            <span class="fileTypeStr">CSV</span>
        </td>
    </tr>
    <tr>
        <td class="criteria-cell-label">画像ﾌｧｲﾙ名出力ﾊﾟﾀｰﾝ</td>
        <td>
            <?= $this->AspitFood->radio('imageOutputPattern', ['0' => 'コード', '1' => 'コード+商品名', '9' => '出力しない'], ['value' => h($patternData['画像ﾌｧｲﾙ名出力ﾊﾟﾀｰﾝ'])]) ?>
        </td>
    </tr>
    <tr>
        <td class="criteria-cell-label">食材情報ﾌｧｲﾙ名</td>
        <td>
            <?= $this->AspitFood->text('shokuzai', 50, ['value' => h($patternData['食材情報ﾌｧｲﾙ名'])]); ?>
            <span class="fileTypeStr">CSV</span>
        </td>
    </tr>
    <tr>
        <td class="criteria-cell-label" rowspan="2">ｱﾚﾙｷﾞｰ情報出力ﾊﾟﾀｰﾝ</td>
        <td>
            <?= $this->AspitFood->radio('allergy', ['1' => 'コード', '2' => '指定文言'], ['value' => h($patternData['ｱﾚﾙｷﾞｰ情報出力ﾊﾟﾀｰﾝ区分'])]) ?>
        </td>
    </tr>
    <tr>
        <td>
            <table id="allergyPatternTable">
                <thead>
                <tr class="bg_color_2">
                    <td>コード</td>
                    <td class="text">文言</td>
                    <td>備考</td>
                </tr>
                </thead>
                <tbody>
                <tr>
                    <td>1</td>
                    <td class="text"><?= $this->AspitFood->text('allergy_include', 20, ['value' => h($patternData['ｱﾚﾙｷﾞｰ情報出力文言_含む'])]); ?></td>
                    <td>含む</td>
                </tr>
                <tr>
                <tr>
                    <td>2</td>
                    <td class="text"><?= $this->AspitFood->text('allergy_notInclude', 20, ['value' => h($patternData['ｱﾚﾙｷﾞｰ情報出力文言_含まない'])]); ?></td>
                    <td>含まない</td>
                </tr>
                <tr>
                    <td>0</td>
                    <td class="text"><?= $this->AspitFood->text('allergy_notEntered', 20, ['value' => h($patternData['ｱﾚﾙｷﾞｰ情報出力文言_未入力'])]); ?></td>
                    <td>未入力</td>
                </tr>
                <tr>
                    <td>*</td>
                    <td class="text"><?= $this->AspitFood->text('allergy_later', 20, ['value' => h($patternData['ｱﾚﾙｷﾞｰ情報出力文言_後日登録'])]); ?></td>
                    <td>後日登録</td>
                </tr>
                </tbody>
            </table>
        </td>
    </tr>
</table>

<div class="caution-alert">
    <p>※1 定期（バッチ）の出力は前回出力時より更新があったデータが対象となります。</p>
    <p>※2 同一ファイル名を設定すると同じファイル内に出力可能なITF情報、内訳情報<br>画像情報が複数登録されている商品はn*m行表示されます。</p>
    <?php if ($this->getAspitSession()->workUserType() === UserType::HONBU): ?>
        <p>※3 公開設定で、チェックをつけた卸企業様にはDLパターンを公開できます。</p>
    <?php endif; ?>
</div>

<?php if ($this->getAspitSession()->workUserType() === UserType::HONBU): ?>
    <div class="buttonArea">
        <div id="gyosha_toggleOn" class="normal-button text-button">全選択</div>
        <div id="gyosha_toggleOff" class="normal-button text-button">全解除</div>
    </div>
    <table id="selectGyoshaTable" class="detail-table">
        <thead>
        <tr>
            <td class="criteria-cell-label">公開設定</td>
        </tr>
        <tr>
            <td class="sub">業者選択</td>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($releaseData as $key => $row): ?>
            <tr>
                <td>
                    <div><?= $this->AspitFood->checkbox('gyosha[]', ['value' => h($row['仕入先CD']), 'checked' => (h($row['業者選択ﾌﾗｸﾞ']) === '1' ? 'checked' : ''), 'disabled' => (h($row['業者選択非活性ﾌﾗｸﾞ'] === '1') ? 'true' : 'false')]); ?>
                        <span><?= h($row['仕入先略称']) ?></span>
                    </div>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>
<div class="buttonArea">
    <div id="backToSelectPattern_bottom" class="normal-button text-button">戻る</div>
</div>
<?= $this->AspitFood->formEnd(); ?>

<input type="hidden" id="resultCode_loadMeisaiSetDl" value="<?= h($resultCode) ?>"/>

