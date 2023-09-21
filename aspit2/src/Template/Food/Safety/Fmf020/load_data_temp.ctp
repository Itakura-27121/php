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
 * @var array         $workList
 * @version  Rev 23.9.19  V2A9-98 食の安心情報サービス　リニューアル（s-1162） 新規作成 by 川村
 */
?>
<?php /* 読込せず入力を始めるボタン */ ?>
<div id="requestAdditionFlexContainer" class="flexbox-space-between">
    <div id="requestAdditionFlexLeft"></div>
    <div id="actionLoadData_new" class="request-action-button text-button">
        読込せず入力を始める
    </div>
    <div id="requestAdditionFlexRight"></div>
</div>
<?php /* ▼▼▼ 一時保存データ ▼▼▼ */ ?>
<?php if (count($tempList) > 0): ?>
    <div id="tempListMessageContainer" class="flexbox-center">
        <span class="notice-message">
            一時保存されたデータがあります。<br>登録の続きを行う場合は、下のリストから登録を行うデータを選択してください。
        </span>
    </div>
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
                        <div id="actionLoadTempData_<?= h($key) ?>" class="normal-button text-button">読込</div>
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
<?php endif; ?>
<?php /* ▲▲▲ 一時保存データ ▲▲▲ */ ?>

<?php /* ▼▼▼ 更新未完了データ ▼▼▼ */ ?>
<?php if (count($workList) > 0): ?>
    <div id="workListMessageContainer" class="flexbox-center">
        <span class="notice-message">
            更新処理が未完了のデータがあります。<br>登録の続きを行う場合は、下のリストから登録を行うデータを選択してください。<br>※同じユーザにて複数ログインしている場合、他の人が入力途中のデータが表示されている可能性がありますのでご注意ください。
        </span>
    </div>
    <?php /* 一時保存データ一覧 */ ?>
    <div id="workListFlexContainer" class="flexbox-space-between">
        <div id="workListFlexLeft"></div>
        <table id="workListTable" class="detail-table">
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
            <?php foreach ($workList as $key => $row): ?>
                <tr>
                    <td class="td-load">
                        <div id="actionLoadWorkData_<?= h($key) ?>" class="normal-button text-button">読込</div>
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
        <div id="workListFlexRight"></div>
    </div>
<?php endif; ?>
<?php /* ▲▲▲ 更新未完了データ ▲▲▲ */ ?>

<input type="hidden" id="viewTemplate" value="<?= h($requestData['viewTemplate']) ?>"/>
<input type="hidden" id="resultCode_loadData" value="<?= h($resultCode) ?>"/>
