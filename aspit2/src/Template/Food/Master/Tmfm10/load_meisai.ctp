<?php
//インポート
use App\Common\Enum\UserType;
use App\Common\Item\PagingItem;
use App\View\AspitFoodView;

/**
 * 「タイムレコーダーメッセージマスタ」の明細画面のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var PagingItem    $pagingData
 * @var array         $meisaiFormData
 * @version Rev 19.3.11  No.17_089 勤怠大改修PJ_3次（s-682） 新規作成 by 吉村み
 */
?>

<?php if ($pagingData->total > 0): ?>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'meisaiForm', 'type' => 'post']); ?>
    <div id="paginationArea" class="flexbox-space-between <?= ($this->getAspitSession()->workUserType() === UserType::TENPO) ? 'pagination-area-tenpo' : '' ?>">
        <?= $this->AspitPaginator->create($pagingData, 'loadMeisai_'); ?>
    </div>
    <div id="detailArea_loadMeisai">
        <table id="detailTable_loadMeisai" class="detail-table">
            <thead>
            <tr>
                <td>掲載</td>
                <?php if ($this->getAspitSession()->workUserType() !== UserType::TENPO): ?>
                    <td>店舗名</td>
                <?php endif; ?>
                <td>メッセージ</td>
                <td>掲載期間</td>
                <td>操作</td>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($pagingData->data as $key => $row): ?>
                <tr>
                    <td class="view-status">
                        <?= h($row['掲載']) ?>
                    </td>
                    <?php if ($this->getAspitSession()->workUserType() !== UserType::TENPO): ?>
                        <td class="tenpo-name">
                            <?= h($row['店舗名']) ?>
                        </td>
                    <?php endif; ?>
                    <td class="time-recorder-message">
                        <?= h($row['メッセージ']) ?>
                    </td>
                    <td class="view-period">
                        <?= h($row['掲載期間']) ?>
                    </td>
                    <td class="action">
                        <?php if ($row['操作フラグ']): ?>
                            <div class="reset-criteria-button text-button action-edit">
                                編集
                                <?php /* タイムレコーダーメッセージ設定レイヤ用 */ ?>
                                <?= $this->AspitFood->hidden('kigyoCode', ['val' => h($row['企業CD']), 'class' => 'message-setting-info']); ?>
                                <?= $this->AspitFood->hidden('tenpoCode', ['val' => h($row['店舗CD']), 'class' => 'message-setting-info']); ?>
                                <?= $this->AspitFood->hidden('messageCode', ['val' => h($row['ﾒｯｾｰｼﾞCD']), 'class' => 'message-setting-info']); ?>
                            </div>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?php /*▼▼▼ 検索時のパラメータ ▼▼▼*/ ?>
    <?= $this->AspitFood->hidden('viewingPeriodFrom', ['val' => h($meisaiFormData['viewingPeriodFrom'])]); ?>
    <?= $this->AspitFood->hidden('viewingPeriodTo', ['val' => h($meisaiFormData['viewingPeriodTo'])]); ?>
    <?= $this->AspitFood->hidden('tenpo', ['val' => h($meisaiFormData['tenpo'])]); ?>
    <?= $this->AspitFood->hidden('timeRecorderMessage', ['val' => h($meisaiFormData['timeRecorderMessage'])]); ?>
    <?php /*▲▲▲ 検索時のパラメータ ▲▲▲*/ ?>

    <?= $this->AspitFood->hidden('createDateTime', ['val' => h($meisaiFormData['createDateTime'])]); ?>
    <?= $this->AspitFood->hidden('detailCount', ['val' => count($pagingData->data)]); ?>
    <?= $this->AspitFood->formEnd(); ?>
<?php endif; ?>
<?= $this->AspitFood->hidden('resultCode_loadMeisai', ['val' => h($resultCode)]); ?>