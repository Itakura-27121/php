<?php
//インポート
use App\View\AspitFoodView;

/**
 * 「商品情報登録」の一時保存データ読込画面のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $requestData
 * @var array         $tempList
 * @version  Rev 23.9.19  V2A9-98 食の安心情報サービス　リニューアル（s-1162） 新規作成 by 川村
 */
?>
<?php /* 固定メッセージ */ ?>
<div class="flexbox-center">
    <span class="notice-message">
        一時保存されたデータがあります。<br>登録の続きを行う場合は、下のリストから登録を行うデータを選択してください。
    </span>
</div>
<?php /* 読込せず入力を始めるボタン */ ?>
<div id="requestAdditionFlexContainer" class="flexbox-space-between">
    <div id="requestAdditionFlexLeft"></div>
    <div id="actionLoadData_new" class="request-action-button text-button">
        読込せず入力を始める
    </div>
    <div id="requestAdditionFlexRight"></div>
</div>
<?php /* 一時保存データ一覧 */ ?>
<div id="tempListFlexContainer" class="flexbox-space-between">
    <div id="tempListFlexLeft"></div>
    <table id="tempListTable" class="detail-table">
        <thead>
        <tr>
            <td class="td-load"></td>
            <td class="td-date">保存日時</td>
            <td class="td-code">メーカーコード</td>
            <td class="td-private-code">メーカープライベートコード</td>
            <td class="td-shohin-code">共通商品コード</td>
            <td class="td-kana-name">メーカー正式商品名(カナ)</td>
            <td class="td-exists">ITF</td>
            <td class="td-exists">内訳</td>
            <td class="td-exists">画像</td>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($tempList as $key => $row): ?>
            <tr>
                <td class="td-load">
                    <div id="actionLoadData_<?= h($key) ?>" class="normal-button text-button">読込</div>
                </td>
                <td class="td-date"><?= h($row['保存日時']); ?></td>
                <td class="td-code"><?= h($row['メーカーコード']); ?></td>
                <td class="td-private-code"><?= h($row['メーカープライベートコード']); ?></td>
                <td class="td-shohin-code"><?= h($row['共通商品コード']); ?></td>
                <td class="td-kana-name"><?= h($row['メーカー正式商品名(カナ)']); ?></td>
                <td class="td-exists"><?= h($row['ITF']); ?></td>
                <td class="td-exists"><?= h($row['内訳']); ?></td>
                <td class="td-exists"><?= h($row['画像']); ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <div id="tempListFlexRight"></div>
</div>
<input type="hidden" id="resultCode_loadData" value="<?= h($resultCode) ?>"/>
