<?php
//インポート
use App\Common\Utility\DateTimeUtility;
use App\View\AspitFoodView;

/**
 * 「メニューマスタ詳細」の参照確認画面のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var string        $resultMessage
 * @var array         $requestData
 * @var array         $menuData
 * @var array         $menuBunrui_1
 * @var array         $menuBunrui_2
 * @var string        $menuBunruiName_1
 * @var string        $menuBunruiName_2
 * @version  Rev 24.1.31  V2A9-514 メニューマスタ内における「レシピ原価反映」の改修（s-1209） 新規作成 by 山下
 * @version  Rev 24.6.28  V2A9-492 メニューマスタ画面統合と原価小数点対応（s-1223） by 伊藤
 * @version  Rev 24.6.28a  V2A9-492 メニューマスタ画面統合と原価小数点対応（s-1223） by 伊藤
 */

$isGenkaDecimalFlg = $menuData['menuGenkaDecimalFlg'] === "1";
if (!$isGenkaDecimalFlg) {
    $menuData['genkaOld'] = floor($menuData['genkaOld']);
    $menuData['genkaNew'] = floor($menuData['genkaNew']);
}
?>
<?= $this->AspitFood->formCreate(NULL, ['id' => 'confirmForm', 'type' => 'post']); ?>
<div id="criteriaAreaLoadConfirm">
    <div id="actionEditDataArea" class="register-information display-none">
        <div id="actionEditData" class="text-button input-button">内容を修正する</div>
    </div>
    <div id="messageTextConfirmUpdate" class="message-text display-none">
        以下の内容で登録します。<br>
        入力内容を確認ください。<br>
        入力内容に誤りがなければ「
        <?= $requestData['nextMode'] === 'confirmUpdate' ? '更新' : '登録' ?>
        」ボタンを押してください。<br>
        修正を行う場合は、「入力内容の修正」ボタンを押してください。
    </div>
    <div id="messageTextConfirmDelete" class="message-text display-none">
        以下のメニューを削除します。<br>
        メニュー内容を確認ください。<br>
        誤りがなければ「削除」ボタンを押してください。<br>
        削除しない場合は、「戻る」ボタンを押してください。
    </div>
    <div id="criteriaTabContentBaseLoadConfirm">
        <table id="criteriaTableLoadConfirm" class="criteria-table">
            <tbody>
            <tr>
                <td class="criteria-cell-label">
                    業態名称
                </td>
                <td colspan="2">
                    <?= h($menuData['gyotaiName']) ?>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    メニューコード
                </td>
                <td colspan="2">
                    <?= h($menuData['menuCode']) ?>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    分類設定区分
                </td>
                <td colspan="2">
                    <?= h($menuData['menuBunruiSettingName']) ?>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    メニュー分類1
                </td>
                <td colspan="2">
                    <?= lfToBr(h($menuBunruiName_1) ?: "選択なし") ?>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    メニュー分類2
                </td>
                <td colspan="2">
                    <?= lfToBr(h($menuBunruiName_2) ?: "選択なし") ?>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    販売チャネル
                </td>
                <td colspan="2">
                    <?= h($menuData['saleChannelName']) ?: "選択なし" ?>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    包材代
                </td>
                <td colspan="2">
                    <?= number_format($menuData['packingMaterialFee']) ?>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    終了日
                </td>
                <td colspan="2">
                    <?php if ($menuData['endDate'] !== '' && $menuData['endDate']): ?>
                        <?= h(date_create_immutable($menuData['endDate'])->format(DateTimeUtility::DATE_JP)); ?>
                    <?php endif; ?>
                    <?= $this->AspitFood->hidden('endDate', ['value' => $menuData['endDate']]) ?>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                </td>
                <td class="criteria-cell-label table-cell-center">
                    現情報
                </td>
                <td class="criteria-cell-label table-cell-center">
                    新情報
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    予約日
                </td>
                <td>
                    <?php if ($menuData['reserveDateOld'] !== '' && $menuData['reserveDateOld']): ?>
                        <?= h(date_create_immutable($menuData['reserveDateOld'])->format(DateTimeUtility::DATE_JP)); ?>
                    <?php endif; ?>
                    <?= $this->AspitFood->hidden('reserveDateOld', ['value' => $menuData['reserveDateOld']]) ?>
                </td>
                <td>
                    <?php if ($menuData['reserveDateNew'] !== '' && $menuData['reserveDateNew']): ?>
                        <?= h(date_create_immutable($menuData['reserveDateNew'])->format(DateTimeUtility::DATE_JP)); ?>
                    <?php endif; ?>
                    <?= $this->AspitFood->hidden('reserveDateNew', ['value' => $menuData['reserveDateNew']]) ?>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    メニュー名称
                </td>
                <td>
                    <?= h($menuData['menuNameOld']) ?>
                </td>
                <td>
                    <?= h($menuData['menuNameNew']) ?>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    メニュー部門名称
                </td>
                <td>
                    <?= h($menuData['menuBumonOldName']) ?>
                </td>
                <td>
                    <?= h($menuData['menuBumonNewName']) ?>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    発注リードタイム
                </td>
                <td>
                    <?= h($menuData['hacchuLeadTimeOld']) ?>
                </td>
                <td>
                    <?= h($menuData['hacchuLeadTimeNew']) ?>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    売価
                </td>
                <td>
                    <?= number_format($menuData['baikaOld']) ?>
                </td>
                <td>
                    <?= number_format($menuData['baikaNew']) ?>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    原価
                </td>
                <td>
                    <?php if ($isGenkaDecimalFlg): ?>
                        <?= number_format($menuData['genkaOld'], 2) ?>
                    <?php else: ?>
                        <?= number_format($menuData['genkaOld']) ?>
                    <?php endif; ?>
                </td>
                <td>
                    <?php if ($isGenkaDecimalFlg): ?>
                        <?= number_format($menuData['genkaNew'], 2) ?>
                    <?php else: ?>
                        <?= number_format($menuData['genkaNew']) ?>
                    <?php endif; ?>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    原価率
                </td>
                <td>
                    <?= h($menuData['genkaRateOld']) ?>
                </td>
                <td>
                    <?= h($menuData['genkaRateNew']) ?>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    ABC区分
                </td>
                <td>
                    <?= h($menuData['abcKubunOldName']) ?>
                </td>
                <td>
                    <?= h($menuData['abcKubunNewName']) ?>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    消費税区分
                </td>
                <td>
                    <?= h($menuData['taxKubunOldName']) ?>
                </td>
                <td>
                    <?= h($menuData['taxKubunNewName']) ?>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    消費税率区分
                </td>
                <td>
                    <?= h($menuData['taxRateKubunOldName']) ?>
                </td>
                <td>
                    <?= h($menuData['taxRateKubunNewName']) ?>
                </td>
            </tr>
            </tbody>
        </table>
    </div>
</div>
<input type="hidden" id="resultCode_loadConfirm" value="<?= h($resultCode) ?>"/>
<input type="hidden" id="resultMessage_loadConfirm" value="<?= h($resultMessage) ?>"/>
<input type="hidden" name="menuBunruiName_1" value="<?= h($menuBunruiName_1) ?>"/>
<input type="hidden" name="menuBunruiName_2" value="<?= h($menuBunruiName_2) ?>"/>
<?php foreach ($menuBunrui_1 as $value): ?>
    <input type="hidden" name="menuBunrui_1[]" value="<?= h($value) ?>"/>
<?php endforeach; ?>
<?php foreach ($menuBunrui_2 as $value): ?>
    <input type="hidden" name="menuBunrui_2[]" value="<?= h($value) ?>"/>
<?php endforeach; ?>
<?php foreach ($menuData as $name => $value): ?>
    <?php if ($name !== 'menuBunrui_1' && $name !== 'menuBunrui_2'): ?>
        <input type="hidden" name="<?= h($name) ?>" value="<?= h($value) ?>"/>
    <?php endif; ?>
<?php endforeach; ?>
<?= $this->AspitFood->formEnd(); ?>
