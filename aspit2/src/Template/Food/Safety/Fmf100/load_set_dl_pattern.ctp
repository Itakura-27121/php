<?php
//インポート
use App\Common\Item\PagingItem;
use App\View\AspitFoodView;

/**
 * 「商品情報条件設定」のDLパターン内容設定のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $requestData
 * @var PagingItem    $pagingData
 * @var array[]       $setFormData
 * @version  Rev 23.9.26  V2A9-98食の安心情報サービス　リニューアル 新規作成 by 徳永
 */
?>
<?= $this->AspitFood->formCreate(NULL, ['id' => 'searchForm', 'type' => 'post']); ?>
<div class="criteria-none-tab">
    <table id="criteriaTable" class="criteria-table">
        <tr>
            <td class="criteria-cell-label">パターン名</td>
            <td></td>
        </tr>
        <tr>
            <td class="criteria-cell-label">ファイル形式</td>
            <td>
                <?= $this->AspitFood->radio('condition', ['0' => '可変長（CSV）', '1' => '固定長（DAT）'], ['val' => $setFormData['condition']]) ?>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">出力形式</td>
            <td>
                <?= $this->AspitFood->radio('condition', ['0' => '手動', '1' => '自動（バッチ）', '2' => '定期（バッチ）'], ['val' => $setFormData['condition']]) ?>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">出力時刻</td>
            <td><?= $this->AspitFood->select('shiiresaki', [], ['class' => 'time']) ?>
                ：
                <?= $this->AspitFood->select('shiiresaki', [], ['class' => 'minute']) ?>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">項目名出力</td>
            <td>
                <div class="padding-checkbox"><?= $this->AspitFood->checkbox('checkbox', []); ?><span>項目名を出力する</span></div>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">商品情報ﾌｧｲﾙ名</td>
            <td>
                <?= $this->AspitFood->text('order', 3, []); ?> CSV
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">ITF情報ﾌｧｲﾙ名</td>
            <td>
                <?= $this->AspitFood->text('order', 3, []); ?> CSV
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">内訳情報ﾌｧｲﾙ名</td>
            <td>
                <?= $this->AspitFood->text('order', 3, []); ?> CSV
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">画像添付ﾌｧｲﾙ情報ﾌｧｲﾙ名</td>
            <td>
                <?= $this->AspitFood->text('order', 3, []); ?> CSV
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">画像ﾌｧｲﾙ名出力ﾊﾟﾀｰﾝ</td>
            <td>
                <?= $this->AspitFood->radio('pb_nb', ['0' => 'コード', '1' => 'コード+商品名', '2' => '出力しない'], ['val' => $setFormData['notShonin']]) ?>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">食材情報ﾌｧｲﾙ名</td>
            <td>
                <?= $this->AspitFood->text('order', 3, []); ?> CSV
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label" rowspan="2">ｱﾚﾙｷﾞｰ情報出力ﾊﾟﾀｰﾝ</td>
            <td>
                <?= $this->AspitFood->radio('pb_nb', ['0' => 'コード', '1' => '指定文言'], ['val' => $setFormData['notShonin']]) ?>
            </td>
        </tr>
        <td>
            <table>
                <thead>
                <tr class="bg_skin">
                    <td>コード</td>
                    <td>文言</td>
                    <td>備考</td>
                </tr>
                </thead>
                <tbody>
                <tr>
                    <td>1</td>
                    <td><?= $this->AspitFood->text('order1', 20, []); ?></td>
                    <td>含む</td>
                </tr>
                <tr>
                <tr>
                    <td>2</td>
                    <td><?= $this->AspitFood->text('order2', 20, []); ?></td>
                    <td>含まない</td>
                </tr>
                <tr>
                    <td>0</td>
                    <td><?= $this->AspitFood->text('order3', 20, []); ?></td>
                    <td>未入力</td>
                </tr>
                <tr>
                    <td>*</td>
                    <td><?= $this->AspitFood->text('order3', 20, []); ?></td>
                    <td>後日登録</td>
                </tr>
                </tbody>
            </table>
        </td>
    </table>

    <div class="caution-alert">
        <p>※1 定期（バッチ）の出力は前回出力時より更新があったデータが対象となります。</p>
        <p>※2 同一ファイル名を設定すると同じファイル内に出力可能なITF情報、内訳情報<br>画像情報が複数登録されている商品はn*m行表示されます。</p>
        <p>※3 公開設定で、チェックをつけた卸企業様にはDLパターンを公開できます。</p>
    </div>

    <div class="flexbox-flex-start">
        <div class="reset-criteria-button text-button">検索</div>
        <div class="reset-criteria-button text-button">リセット</div>
    </div>

    <table id="selectTable">
        <thead>
        <tr>
            <td class="criteria-cell-label center">商品絞込み</td>
        </tr>
        </thead>
        <tbody>
        <tr>
            <td class="bg_skin">メーカーコード</td>
        </tr>
        <tr>
            <td>
                <div><?= $this->AspitFood->checkbox('checkbox', []); ?><span>全選択</span></div>
            </td>
        </tr>
        <tr>
            <td>
                <div><?= $this->AspitFood->checkbox('checkbox', []); ?><span>業者AAA</span></div>
            </td>
        </tr>
        </tbody>
    </table>
</div>
<?= $this->AspitFood->formEnd(); ?>

<input type="hidden" id="resultCode_loadSetDlPattern" value="<?= h($resultCode) ?>"/>

