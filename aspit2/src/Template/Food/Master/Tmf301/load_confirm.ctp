<?php
//インポート
use App\View\AspitFoodView;

/**
 * 「メニューマスタ詳細」の参照確認画面のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $requestData
 * @var array         $menuData
 * @version  Rev 24.1.31  V2A9-514 メニューマスタ内における「レシピ原価反映」の改修（s-1209） 新規作成 by 山下
 */
//TODO: 各プログラムでは画面設計に合わせて実装してください。不要な場合はファイルごと削除してください。
?>
<?= $this->AspitFood->formCreate(NULL, ['id' => 'confirmForm', 'type' => 'post']); ?>
<div id="criteriaAreaLoadConfirm">
    <? // TODO 処理モードで制御する ?>
    <div id="actionEditDataArea" class="register-information display-none">
        <div id="actionEditData" class="text-button input-button">内容を修正する</div>
    </div>
    <div id="messageTextConfirmUpdate" class="message-text display-none">
        以下の内容で登録します。<br>
        入力内容を確認ください。<br>
        入力内容に誤りがなければ「
        <?= $requestData['mode'] === 'confirmUpdate' ? '更新' : '登録' ?>
        」ボタンを押してください。<br>
        修正を行う場合は、「入力内容の修正」ボタンを押してください。
    </div>
    <div id="messageTextConfirmDelete" class="message-text display-none">
        以下のメニューを削除します。<br>
        メニュー内容を確認ください。<br>
        入力内容に誤りがなければ「削除」ボタンを押してください。<br>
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
                    <?= h($menuData['menuBunruiKubun']) ?>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    メニュー分類1
                </td>
                <td colspan="2">
                    <ul>
                        <?php foreach ($menuData['menuCategory_1'] as $value): ?>
                            <li><?= h($value) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    メニュー分類2
                </td>
                <td colspan="2">
                    <ul>
                        <?php foreach ($menuData['menuCategory_2'] as $value): ?>
                            <li><?= h($value) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    販売チャネル
                </td>
                <td colspan="2">
                    <?= h($menuData['saleChannelNameList'][$menuData['saleChannel']]) ?>
                    <?php /* 確認画面/完了画面での名称表示用 */ ?>
                    <?= $this->AspitFood->hidden('saleChannelName'); ?>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    包材代
                </td>
                <td colspan="2">
                    <?= h($menuData['packingMaterialFee']) ?>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    終了日
                </td>
                <td colspan="2">
                    <?= h($menuData['endDate']) ?>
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
                    <?= h($menuData['reserveDateOld']) ?>
                </td>
                <td>
                    <?= h($menuData['reserveDateNew']) ?>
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
                    <?= h($menuData['menuBumonOld']) ?>
                </td>
                <td>
                    <?= h($menuData['menuBumonNew']) ?>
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
                    <?= h($menuData['baikaOld']) ?>
                </td>
                <td>
                    <?= h($menuData['baikaNew']) ?>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    原価
                </td>
                <td>
                    <?= h($menuData['genkaOld']) ?>
                </td>
                <td>
                    <?= h($menuData['genkaNew']) ?>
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
                    <?= h($menuData['abcKubunOld']) ?>
                </td>
                <td>
                    <?= h($menuData['abcKubunNew']) ?>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    消費税区分
                </td>
                <td>
                    <?= h($menuData['taxKubunOld']) ?>
                </td>
                <td>
                    <?= h($menuData['taxKubunNew']) ?>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    消費税率区分
                </td>
                <td>
                    <?= h($menuData['taxRateKubunOld']) ?>
                </td>
                <td>
                    <?= h($menuData['taxRateKubunNew']) ?>
                </td>
            </tr>
            </tbody>
        </table>
    </div>
</div>
<input type="hidden" id="resultCode_loadConfirm" value="<?= h($resultCode) ?>"/>

<?php foreach ($menuData as $name => $value): ?>
    <?php if (($name === 'menuCategory_1') || ($name === 'menuCategory_2') || ($name === 'saleChannelNameList')): ?>
        <?php foreach ($value as $menuCategoryValue): ?>
            <input type="hidden" name="<?= h($name) ?>[]" value="<?= h($menuCategoryValue) ?>"/>
        <?php endforeach; ?>
    <?php else: ?>
        <input type="hidden" name="<?= h($name) ?>" value="<?= h($value) ?>"/>
    <?php endif; ?>
<?php endforeach; ?>
<?= $this->AspitFood->formEnd(); ?>
