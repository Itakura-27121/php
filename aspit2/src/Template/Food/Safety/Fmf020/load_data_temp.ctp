<?php
//インポート
use App\Controller\Food\Safety\Item\Fmf020Define;
use App\View\AspitFoodView;

/**
 * 「商品情報登録」の一時保存データ読込画面のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $requestData
 * @var array         $approveList
 * @var array         $tempList
 * @var array         $workList
 * @version  Rev 23.9.19  V2A9-98 食の安心情報サービス　リニューアル（s-1162） 新規作成 by 川村
 */
?>
<?php /* 読込せず入力を始めるボタン */ ?>
<div class="flexbox-center">
    <div id="actionLoadDataNew" class="request-action-button text-button">
        読込せず入力を始める
    </div>
</div>
<?php /* ▼▼▼ 承認前データ ▼▼▼ */ ?>
<?php if (count($approveList) > 0): ?>
    <div id="approveMessageContainer_loadTempData" class="flexbox-center">
        <span class="notice-message">
            申請中のデータがあります。<br>登録の続きを行う場合は、下のリストから登録を行うデータを選択してください。
        </span>
    </div>
    <div class="flexbox-space-between">
        <div></div>
        <div id="approveListContainer_loadTempData">
            <table class="temp-list-table detail-table">
                <thead>
                <tr>
                    <td class="td-load"></td>
                    <td class="td-delete"></td>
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
                <?php foreach ($approveList as $key => $row): ?>
                    <tr>
                        <td class="td-load">
                            <div class="action-load-data normal-button text-button">読込</div>
                            <input type="hidden" class="fdb-temporary-param"
                                   data-load-type="approve"
                                   data-approved-request-id="<?= h($row['承認依頼ID']) ?>"
                                   data-gyosha-code="<?= h($row['業者CD']) ?>"
                                   data-kigyo-code="<?= h($requestData['kigyoCode']) ?>"
                                   data-maker-code="<?= h($row['メーカーコード']) ?>"
                                   data-maker-private-code="<?= h($row['メーカープライベートコード']) ?>"
                                   data-common-shohin-code="<?= h($row['共通商品コード']) ?>"/>
                        </td>
                        <td class="td-delete">
                            <div class="action-delete normal-button text-button">削除</div>
                        </td>
                        <td class="td-date"><?= h($row['作成日時']); ?></td>
                        <td class="td-code"><?= h($row['メーカーコード']); ?></td>
                        <td class="td-private-code"><?= h($row['メーカープライベートコード']); ?></td>
                        <td class="td-shohin-code"><?= h($row['共通商品コード']); ?></td>
                        <td class="td-kana-name"><?= h($row['メーカー正式商品名（カナ）']); ?></td>
                        <td class="td-exists"><?= h($row['ITF']); ?></td>
                        <td class="td-exists"><?= h($row['内訳']); ?></td>
                        <td class="td-exists"><?= h($row['画像']); ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div></div>
    </div>
<?php endif; ?>
<?php /* ▲▲▲ 承認前データ ▲▲▲ */ ?>

<?php /* ▼▼▼ 一時保存データ ▼▼▼ */ ?>
<?php if (count($tempList) > 0): ?>
    <div id="tempMessageContainer_loadTempData" class="flexbox-center">
        <span class="notice-message">
            一時保存されたデータがあります。<br>登録の続きを行う場合は、下のリストから登録を行うデータを選択してください。
        </span>
    </div>
    <div class="flexbox-space-between">
        <div></div>
        <div id="tempListContainer_loadTempData">
            <table class="temp-list-table detail-table">
                <thead>
                <tr>
                    <td class="td-load"></td>
                    <td class="td-delete"></td>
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
                            <div class="action-load-data normal-button text-button">読込</div>
                            <input type="hidden" class="fdb-temporary-param"
                                   data-load-type="temp"
                                   data-create-date-time="<?= h($row['作成日時']) ?>"
                                   data-gyosha-code="<?= h($row['業者CD']) ?>"
                                   data-kigyo-code="<?= h($row['企業CD']) ?>"
                                   data-maker-code="<?= h($row['メーカーコード']) ?>"
                                   data-maker-private-code="<?= h($row['メーカープライベートコード']) ?>"
                                   data-common-shohin-code="<?= h($row['共通商品コード']) ?>"/>
                        </td>
                        <td class="td-delete">
                            <div class="action-delete normal-button text-button">削除</div>
                        </td>
                        <td class="td-date"><?= h($row['作成日時']); ?></td>
                        <td class="td-code"><?= h($row['メーカーコード']); ?></td>
                        <td class="td-private-code"><?= h($row['メーカープライベートコード']); ?></td>
                        <td class="td-shohin-code"><?= h($row['共通商品コード']); ?></td>
                        <td class="td-kana-name"><?= h($row['メーカー正式商品名（カナ）']); ?></td>
                        <td class="td-exists"><?= h($row['ITF']); ?></td>
                        <td class="td-exists"><?= h($row['内訳']); ?></td>
                        <td class="td-exists"><?= h($row['画像']); ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div></div>
    </div>
<?php endif; ?>
<?php /* ▲▲▲ 一時保存データ ▲▲▲ */ ?>

<?php /* ▼▼▼ 更新未完了データ ▼▼▼ */ ?>
<?php if (count($workList) > 0): ?>
    <div id="workMessageContainer_loadTempData" class="flexbox-center">
        <span class="notice-message">
            更新処理が未完了のデータがあります。<br>登録の続きを行う場合は、下のリストから登録を行うデータを選択してください。<br>※同じユーザにて複数ログインしている場合、他の人が入力途中のデータが表示されている可能性がありますのでご注意ください。
        </span>
    </div>
    <div class="flexbox-space-between">
        <div></div>
        <diV id="workListContainer_loadTempData">
            <table class="temp-list-table detail-table">
                <thead>
                <tr>
                    <td class="td-load"></td>
                    <td class="td-delete"></td>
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
                            <div class="action-load-data normal-button text-button">読込</div>
                            <input type="hidden" class="fdb-temporary-param"
                                   data-load-type="work"
                                   data-create-date-time="<?= h($row['作成日時']) ?>"
                                   data-aspit-id="<?= h($row['AspitID']) ?>"
                                   data-gyosha-code="<?= h($row['業者CD']) ?>"
                                   data-kigyo-code="<?= h($requestData['kigyoCode']) ?>"
                                   data-maker-code="<?= h($row['メーカーコード']) ?>"
                                   data-maker-private-code="<?= h($row['メーカープライベートコード']) ?>"
                                   data-common-shohin-code="<?= h($row['共通商品コード']) ?>"/>
                        </td>
                        <td class="td-delete">
                            <div class="action-delete normal-button text-button">削除</div>
                        </td>
                        <td class="td-date"><?= h($row['作成日時']); ?></td>
                        <td class="td-code"><?= h($row['メーカーコード']); ?></td>
                        <td class="td-private-code"><?= h($row['メーカープライベートコード']); ?></td>
                        <td class="td-shohin-code"><?= h($row['共通商品コード']); ?></td>
                        <td class="td-kana-name"><?= h($row['メーカー正式商品名（カナ）']); ?></td>
                        <td class="td-exists"><?= h($row['ITF']); ?></td>
                        <td class="td-exists"><?= h($row['内訳']); ?></td>
                        <td class="td-exists"><?= h($row['画像']); ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </diV>
        <div></div>
    </div>
<?php endif; ?>
<?php /* ▲▲▲ 更新未完了データ ▲▲▲ */ ?>

<?= $this->AspitFood->formCreate(NULL, ['id' => 'inputForm', 'type' => 'post', 'name' => 'inputForm']); ?>
<?php /* ▼▼▼ 引継ぎパラメータ ▼▼▼ */ ?>
<?php foreach ($requestData as $name => $value): ?>
    <?php if (!Fmf020Define::includeFormNameAsRequestData($name)): ?>
        <input type="hidden" name="<?= h($name) ?>" value="<?= h($value) ?>"/>
    <?php endif; ?>
<?php endforeach; ?>
<?php /* ▲▲▲ 引継ぎパラメータ ▲▲▲ */ ?>
<?php /* 画面に存在しないがFormに追加したいパラメータを特記 */ ?>
<?php
//前画面に表示項目絞り込みを指定していた場合はFormに追加する
$checkList = array_filter(array_keys($requestData), function ($key) {
    return strpos($key, 'checkFilter_') === 0;
});
?>
<?php if (!empty($checkList)): ?>
    <input type="hidden" name="checkFilter_gyomuBase" value="<?= h($requestData['checkFilter_gyomuBase']) ?>">
    <input type="hidden" name="checkFilter_gyomuQuality" value="<?= h($requestData['checkFilter_gyomuQuality']) ?>">
    <input type="hidden" name="checkFilter_homeBase" value="<?= h($requestData['checkFilter_homeBase']) ?>">
    <input type="hidden" name="checkFilter_homeQuality" value="<?= h($requestData['checkFilter_homeQuality']) ?>">
    <input type="hidden" name="checkFilter_liquorBase" value="<?= h($requestData['checkFilter_liquorBase']) ?>">
    <input type="hidden" name="checkFilter_required" value="<?= h($requestData['checkFilter_required']) ?>">
    <input type="hidden" name="checkFilter_none" value="<?= h($requestData['checkFilter_none']) ?>">
    <input type="hidden" name="checkFilter_pits" value="<?= h($requestData['checkFilter_pits']) ?>">
<?php endif; ?>
<?php /* ▲▲▲ 引継ぎパラメータ ▲▲▲ */ ?>
<?= $this->AspitFood->formEnd(); ?>

<input type="hidden" id="resultCode_loadData" value="<?= h($resultCode) ?>"/>
