<?php
//インポート
use App\Common\Item\PagingItem;
use App\View\AspitFoodView;

/**
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var PagingItem    $pagingData
 * @var int           $resultCode
 * @var mixed[]       $meisaiFormData
 */
//TODO: 各プログラムでは画面設計に合わせて実装してください。不要な場合はファイルごと削除してください。
?>

<?php if ($pagingData->total > 0): ?>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'meisaiForm', 'type' => 'post']); ?>
    <div id="paginationArea" class="flexbox-space-between">
        <?= $this->AspitPaginator->create($pagingData, 'meisai_', 'ページ内'); ?>
    </div>
    <div id="detailArea">
        <table id="detailTable" class="detail-table">
            <thead>
            <tr>
                <td>削除</td>
                <td>コード</td>
                <td>名称</td>
                <td>区分</td>
                <td>数量</td>
                <td>倍率</td>
                <td>ファイル名</td>
                <td>ﾕｰｻﾞID</td>
                <td>更新日付</td>
                <td>行番号</td>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($pagingData->data as $key => $row): ?>
                <tr>
                    <td>
                        <input type="hidden" name="key" value="<?= h($key) ?>"/>
                        <?= $this->AspitFood->checkbox('deleteFlag_' . $key, ['class' => 'deleteFlag', 'checked' => $row['削除フラグ']]); ?>
                    </td>
                    <td>
                        <span><?= h($row['プロトタイプCD']) ?></span>
                        <?= $this->AspitFood->hidden('protoCode_' . $key, ['val' => $row['プロトタイプCD']]); ?>
                    </td>
                    <td>
                        <?= $this->AspitFood->text('protoName_' . $key, 30, ['class' => 'width-full', 'val' => $row['プロトタイプ名称']]); ?>
                    </td>
                    <td>
                        <?= $this->AspitFood->radio('protoKubun_' . $key, ['0' => '0', '1' => '1'], ['val' => $row['プロトタイプ区分']]); ?>
                    </td>
                    <td>
                        <?= $this->AspitFood->text('protoAmount_' . $key, 8, ['class' => 'numeric-8', 'val' => $row['プロトタイプ数量']]); ?>
                    </td>
                    <td>
                        <?= $this->AspitFood->text('protoRate_' . $key, 8, ['class' => 'numeric-8', 'val' => number_format_trim_zero($row['プロトタイプ倍率'], 4)]); ?>
                    </td>
                    <td>
                        <?= $this->AspitFood->text('protoFileName_' . $key, 100, ['class' => 'width-full', 'val' => $row['プロトタイプファイル名']]); ?>
                    </td>
                    <td>
                        <span><?= h($row['ﾕｰｻﾞID']) ?></span>
                    </td>
                    <td>
                        <span><?= h($row['更新日付']) ?></span>
                    </td>
                    <td>
                        <span><?= h($row['行番号']) ?></span>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?php /*▼▼▼ 検索時のパラメータ ▼▼▼*/ ?>
    <input type="hidden" name="protoCodeFrom" value="<?= h($meisaiFormData['protoCodeFrom']) ?>"/>
    <input type="hidden" name="protoCodeTo" value="<?= h($meisaiFormData['protoCodeTo']) ?>"/>
    <input type="hidden" name="protoCodeList" value="<?= h($meisaiFormData['protoCodeList']) ?>"/>
    <input type="hidden" name="protoCodeMethod" value="<?= h($meisaiFormData['protoCodeMethod']) ?>"/>
    <?php /*▲▲▲ 検索時のパラメータ ▲▲▲*/ ?>
    <input type="hidden" name="createDateTime" value="<?= h($meisaiFormData['createDateTime']) ?>"/>

    <?= $this->AspitFood->hidden('detailCount', ['val' => count($pagingData->data)]); ?>
    <?= $this->AspitFood->formEnd(); ?>
<?php endif; ?>
<input type="hidden" id="resultCode" value="<?= h($resultCode) ?>"/>
