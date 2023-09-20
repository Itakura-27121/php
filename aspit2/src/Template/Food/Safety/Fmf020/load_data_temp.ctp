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
 * @var array         $settingList
 * @var array         $tempList
 * @version  Rev 23.9.19  V2A9-98 食の安心情報サービス　リニューアル（s-1162） 新規作成 by 川村
 */
?>
<?php /* 固定メッセージ TODO: id指定してCSS調整*/ ?>
<div>
    <div class="flexbox-center">
        <span class="notice-message">
            一時保存されたデータがあります。<br>登録の続きを行う場合は、下のリストから登録を行うデータを選択してください。
        </span>
    </div>
</div>
<div id="requestAdditionFlexContainer" class="flexbox-space-between">
    <div id="requestAdditionFlexLeft"></div>
    <div id="actionUpdate" class="request-action-button text-button">
        読込せず入力を始める
    </div>
    <div id="requestAdditionFlexRight"></div>
</div>
<?php /* 一時保存データ一覧 */ ?>
<div id="tempDataListContainer">
    <table class="detail-table">
        <thead>
        <tr>
            <td></td>
            <td>保存日時</td>
            <td>メーカーコード</td>
            <td>メーカープライベートコード</td>
            <td>共通商品コード</td>
            <td>メーカー正式商品名(カナ)</td>
            <td>ITF</td>
            <td>内訳</td>
            <td>画像</td>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($tempList as $key => $row): ?>
            <tr>
                <td>
                    <div id="actionLoadTempData" class="normal-button text-button">読込</div>
                </td>
                <td><?= h($row['保存日時']); ?></td>
                <td><?= h($row['メーカーコード']); ?></td>
                <td><?= h($row['メーカープライベートコード']); ?></td>
                <td><?= h($row['共通商品コード']); ?></td>
                <td><?= h($row['メーカー正式商品名(カナ)']); ?></td>
                <td><?= h($row['ITF']); ?></td>
                <td><?= h($row['内訳']); ?></td>
                <td><?= h($row['画像']); ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<input type="hidden" id="resultCode_loadData" value="<?= h($resultCode) ?>"/>
