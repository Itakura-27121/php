<?php
//インポート
use App\Common\Item\PagingItem;
use App\View\AspitFoodView;

/**
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var PagingItem    $pagingData
 * @var array         $meisaiFormData
 */
?>

<?php if ($pagingData->total > 0): ?>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'meisaiForm', 'type' => 'post']); ?>
    <div id="paginationArea_loadMeisai" class="flexbox-space-between">
        <?= $this->AspitPaginator->create($pagingData, 'loadMeisai_', ''); ?>
    </div>
    <div id="detailArea_loadMeisai">
        <table id="detailTable_loadMeisai" class="detail-table">
            <thead>
            <tr>
                <td>営業担当</td>
                <td>企業コード</td>
                <td>企業名称</td>
                <td>移行状況</td>
                <td>予約日時</td>
                <td>移行完了日時</td>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($pagingData->data as $key => $row): ?>
                <tr>
                    <td class="salesStaff">
                        <span><?= h($row['営業担当']) ?></span>
                    </td>
                    <td class="kigyoCode">
                        <span id="<?= $key ?>" class="link-text"><?= h($row['企業コード']) ?></span>
                    </td>
                    <td class="kigyoName">
                        <span id="<?= $key ?>" class="link-text"><?= h($row['企業名称']) ?></span>
                    </td>
                    <td class="migrationCondition">
                        <span><?= h($row['移行状況']) ?></span>
                    </td>
                    <td class="reserveDateTime">
                        <span><?= h($row['予約日時']) ?></span>

                    </td>
                    <td class="migrationCompletionDateTime">
                        <span><?= h($row['移行完了日時']) ?></span>
                    </td>
                    <?= $this->AspitFood->hidden('reserveNo_' . $key, ['val' => h($row['予約番号'])]); ?>
                    <?= $this->AspitFood->hidden('kigyoCode_' . $key, ['val' => h($row['企業コード'])]); ?>
                    <?= $this->AspitFood->hidden('kigyoName_' . $key, ['val' => h($row['企業名称'])]); ?>
                    <?= $this->AspitFood->hidden('reserveDate_' . $key, ['val' => h($row['予約日'])]); ?>
                    <?= $this->AspitFood->hidden('reserveTime_' . $key, ['val' => h($row['予約時刻'])]); ?>
                    <?= $this->AspitFood->hidden('recentDataMigrationStatus_' . $key, ['val' => h($row['直近ﾃﾞｰﾀ移行ｽﾃｰﾀｽ'])]); ?>
                    <?= $this->AspitFood->hidden('pastDataMigrationStatus_' . $key, ['val' => h($row['過去ﾃﾞｰﾀ移行ｽﾃｰﾀｽ'])]); ?>
                    <?= $this->AspitFood->hidden('kintaiUseKubun_' . $key, ['val' => h($row['勤怠使用区分'])]); ?>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php /*▼▼▼ 検索時のパラメータ ▼▼▼*/ ?>
    <?= $this->AspitFood->hidden('kigyoCodeFrom', ['val' => h($meisaiFormData['kigyoCodeFrom'])]); ?>
    <?= $this->AspitFood->hidden('kigyoCodeTo', ['val' => (array_key_exists('kigyoCodeTo', $meisaiFormData)) ? h($meisaiFormData['kigyoCodeTo']) : '']); ?>
    <?= $this->AspitFood->hidden('kigyoCodeMethod', ['val' => h($meisaiFormData['kigyoCodeMethod'])]); ?>
    <?= $this->AspitFood->hidden('kigyoName', ['val' => h($meisaiFormData['kigyoName'])]); ?>
    <?= $this->AspitFood->hidden('targetDate', ['val' => h($meisaiFormData['targetDate'])]); ?>
    <?= $this->AspitFood->hidden('targetTime', ['val' => h($meisaiFormData['targetTime'])]); ?>
    <?= $this->AspitFood->hidden('migrationCondition', ['val' => h($meisaiFormData['migrationCondition'])]); ?>
    <?= $this->AspitFood->hidden('reserved', ['val' => h($meisaiFormData['reserved'])]); ?>
    <?= $this->AspitFood->hidden('unreserved', ['val' => h($meisaiFormData['unreserved'])]); ?>
    <?= $this->AspitFood->hidden('displayOrder', ['val' => h($meisaiFormData['displayOrder'])]); ?>
    <?= $this->AspitFood->hidden('salesStaff', ['val' => h($meisaiFormData['salesStaff'])]); ?>
    <?php /*▲▲▲ 検索時のパラメータ ▲▲▲*/ ?>
    <?= $this->AspitFood->hidden('createDateTime', ['val' => h($meisaiFormData['createDateTime'])]); ?>
    <?= $this->AspitFood->hidden('detailCount', ['val' => count($pagingData->data)]); ?>
    <?= $this->AspitFood->formEnd(); ?>
<?php endif; ?>
<input type="hidden" id="resultCode_loadMeisai" value="<?= h($resultCode) ?>"/>

