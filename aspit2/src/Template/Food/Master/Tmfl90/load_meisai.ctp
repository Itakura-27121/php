<?php
//インポート
use App\Common\Item\PagingItem;
use App\View\AspitFoodView;

/**
 * 「セキュリティ設定（画面使用権限管理）」の明細画面のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var PagingItem    $pagingData
 * @var array         $meisaiFormData
 * @version Rev 19.3.20  No.17_089 勤怠大改修PJ_3次（s-682） 新規作成 by 吉村み
 */
?>
<?php if ($pagingData->total > 0): ?>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'meisaiForm', 'type' => 'post']); ?>
    <div id="paginationArea" class="flexbox-space-between">
        <?= $this->AspitPaginator->create($pagingData, 'loadMeisai_'); ?>
    </div>
    <div id="detailArea_loadMeisai">
        <table id="detailTable_loadMeisai" class="detail-table">
            <thead>
                <tr>
                    <td>店舗コード</td>
                    <td>店舗名</td>
                    <td>パスワード</td>
                    <td colspan="2">機能設定</td>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($pagingData->data as $key => $row): ?>
                    <tr>
                        <td class="tenpo-code">
                            <span><?= h($row['店舗CD']) === '0' ? '' : h($row['店舗CD']) ?></span>
                            <?= $this->AspitFood->hidden('kigyoCode_' . $key, ['val' => h($row['企業CD'])]); ?>
                            <?= $this->AspitFood->hidden('tenpoCode_' . $key, ['val' => h($row['店舗CD'])]); ?>
                        </td>
                        <td class="tenpo-name">
                            <span><?= h($row['店舗名称']) ?></span>
                        </td>
                        <td class="password">
                            <?= $this->AspitFood->text('password_' . $key, 20, ['class' => 'password-text', 'val' => $row['パスワード']]); ?>
                        </td>
                        <td class="program-setting">
                            <span id="programSetting_<?= h($key) ?>"><?= h($row['機能設定']) ?></span>
                        </td>
                        <td class="program-setting">
                            <div class="reset-criteria-button text-button action-setting">
                                設定
                                <?php /* 機能設定レイヤ用 */ ?>
                                <?= $this->AspitFood->hidden('key', ['val' => h($key), 'class' => 'program-setting-info']); ?>
                                <?= $this->AspitFood->hidden('kigyoCode', ['val' => h($row['企業CD']), 'class' => 'program-setting-info']); ?>
                                <?= $this->AspitFood->hidden('tenpoCode', ['val' => h($row['店舗CD']), 'class' => 'program-setting-info']); ?>
                                <?= $this->AspitFood->hidden('tenpoName', ['val' => h($row['店舗名称']), 'class' => 'program-setting-info']); ?>
                                <?= $this->AspitFood->hidden('createDateTime', ['val' => h($meisaiFormData['createDateTime']), 'class' => 'program-setting-info']); ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php /*▼▼▼ 検索時のパラメータ ▼▼▼*/ ?>
    <?= $this->AspitFood->hidden('fcmode', ['val' => h($meisaiFormData['fcmode'])]); ?>
    <?= $this->AspitFood->hidden('kigyo', ['val' => h($meisaiFormData['kigyo'])]); ?>
    <?= $this->AspitFood->hidden('tenpo', ['val' => h($meisaiFormData['tenpo'])]); ?>
    <?= $this->AspitFood->hidden('existsFilter_Password', ['val' => h($meisaiFormData['existsFilter_Password'])]); ?>
    <?= $this->AspitFood->hidden('existsFilter_Program', ['val' => h($meisaiFormData['existsFilter_Program'])]); ?>
    <?php /*▲▲▲ 検索時のパラメータ ▲▲▲*/ ?>
    <?= $this->AspitFood->hidden('createDateTime', ['val' => h($meisaiFormData['createDateTime'])]); ?>
    <?= $this->AspitFood->hidden('detailCount', ['val' => count($pagingData->data)]); ?>
    <?= $this->AspitFood->formEnd(); ?>
<?php endif; ?>
<?= $this->AspitFood->hidden('resultCode_loadMeisai', ['val' => h($resultCode)]); ?>