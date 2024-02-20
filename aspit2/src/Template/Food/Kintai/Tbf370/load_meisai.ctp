<?php
//インポート
use App\Common\Item\PagingItem;
use App\View\AspitFoodView;

/**
 * 「勤怠承認」の明細画面のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $requestData
 * @var PagingItem    $pagingData
 * @version  Rev 21.10.4  No.243 勤怠シフトアプリの開発 新規作成 by 吉村
 * @version  Rev 24.2.20  V2A9-496 応援データを考慮した勤怠承認機能の改修（s-1227） by 横尾
 */
?>

<?php if ($pagingData->total > 0): ?>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'meisaiForm', 'type' => 'post']); ?>
    <div id="paginationArea_loadMeisai" class="flexbox-space-between">
        <?= $this->AspitPaginator->create($pagingData, 'loadMeisai_'); ?>
    </div>
    <div id="detailArea_loadMeisai">
        <table id="detailTable_loadMeisai" class="detail-table">
            <thead>
            <tr>
                <td class="date">日付</td>
                <td class="status">ステータス</td>
                <td class="code">従業員コード</td>
                <td class="name">氏名</td>
                <td class="kubun">区分</td>
                <td class="name">店舗名</td>
                <td class="name">部署名</td>
                <td class="datetime">申請日時</td>
                <td class="datetime">承認・却下日時</td>
                <td class="user">承認・却下ユーザ</td>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($pagingData->data as $row): ?>
                <tr>
                    <td class="date">
                        <span class="link-text" data-row-number="<?= $row['行番号'] ?>"><?= h($row['年月日']) ?></span>
                    </td>
                    <td class="status">
                        <?= h($row['承認ステータス名称']) ?>
                    </td>
                    <td class="code">
                        <?= h($row['表示用社員CD']) ?>
                    </td>
                    <td class="name">
                        <?= h($row['氏名']) ?>
                    </td>
                    <td class="kubun">
                        <?= h($row['従業員区分名称']) ?>
                    </td>
                    <td class="name">
                        <?= h($row['店舗名称']) ?>
                    </td>
                    <td class="name">
                        <?= h($row['部署名称']) ?>
                    </td>
                    <td class="datetime">
                        <?= h($row['申請日時']) ?>
                    </td>
                    <td class="datetime">
                        <?= h($row['承認却下日時']) ?>
                    </td>
                    <td class="user">
                        <?= h($row['承認却下ユーザID']) ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?php /*▼▼▼ 検索時のパラメータ ▼▼▼*/ ?>
    <?php
    /**
     * meisaiFormに含まれる名称かどうか判定
     *
     * @param string $name 名称
     * @return bool meisaiFormに含まれる名称の場合true
     */
    $includeFormName = function (string $name) {
        $nameList = ['page', 'limit', 'aspitDummy', 'key', 'detailCount'];
        if (in_array($name, $nameList)) {
            return true;
        }
        return false;
    };
    ?>
    <?php foreach ($requestData as $name => $value): ?>
        <?php if (!$includeFormName($name)): ?>
            <input type="hidden" name="<?= h($name) ?>" value="<?= h($value) ?>"/>
        <?php endif; ?>
    <?php endforeach; ?>
    <?php /*▲▲▲ 検索時のパラメータ ▲▲▲*/ ?>

    <?= $this->AspitFood->hidden('detailCount', ['val' => count($pagingData->data)]); ?>
    <?= $this->AspitFood->formEnd(); ?>
    <div id="paginationArea_loadMeisai_bottom" class="flexbox-space-between">
        <?= $this->AspitPaginator->create($pagingData, 'loadMeisai_bottom_'); ?>
    </div>
<?php endif; ?>
<input type="hidden" id="resultCode_loadMeisai" value="<?= h($resultCode) ?>"/>

