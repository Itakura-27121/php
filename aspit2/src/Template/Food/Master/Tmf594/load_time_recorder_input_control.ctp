<?php
//インポート
use App\Common\Enum\UserType;
use App\Common\Item\PagingItem;
use App\Common\Utility\DateTimeUtility;
use App\View\AspitFoodView;

/**
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var PagingItem    $pagingData
 * @var array         $pagingAddData
 * @var array         $requestData
 * @version  Rev 18.8.3   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
?>

<?php if ($pagingData->total > 0): ?>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'meisaiForm_loadTimeRecorderInputControl', 'type' => 'post']); ?>
    <div id="loadTimeRecorderInputControl_tenpoSearch"
         class="clear-layer-criteria-button text-button width-30px">
        店舗絞込
    </div>
    <br>

    <div id="paginationArea_loadTimeRecorderInputControl" class="flexbox-space-between">
        <?= $this->AspitPaginator->create($pagingData, 'timeRecorderInput_meisai_'); ?>
    </div>
    <div id="detailArea_loadTimeRecorderInputControl">
        <table id="detailTable_loadTimeRecorderInputControl" class="detail-table">
            <thead>
            <tr>
                <td>店舗コード</td>
                <td>店舗名</td>
                <td>従業員選択</td>
                <td>個人認証方式</td>
                <td>ボタン名称／表示</td>
                <td>カウント表示</td>
                <td
                    <?php if ($this->getAspitSession()->logonUserType() === UserType::ASPIT) { ?>
                        colspan="2"
                    <?php } ?>
                >静紋認証パスワード
                </td>
                <td>タイムレコーダーパターン</td>
                <td>部署移動</td>
                <td>勤怠一覧出力</td>

                <?php /* TODO:未実装
                    <td>
                <td>勤怠申請区分</td>
                    </td>
                    */ ?>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($pagingData->data as $key => $row): ?>
                <tr>
                    <?php if ($row['店舗CD'] === '0') { ?>
                        <td colspan="2">
                            <span class="link-text input_control"><?= h($row['設定名称']) ?></span>
                            <input type="hidden" class="record-value" value="<?= h($row['店舗CD']); ?>">
                        </td>
                    <?php } else { ?>
                        <td class="table-cell-right">
                            <?= h($row['店舗CD']) ?>
                        </td>
                        <td>
                            <span class="link-text input_control"><?= h($row['設定名称']) ?></span>
                            <input type="hidden" class="record-value" value="<?= h($row['店舗CD']); ?>">
                        </td>
                    <?php } ?>
                    <td class="table-cell-center">
                        <?= h($row['従業員表示区分']) ?>
                    </td>
                    <td class="table-cell-center">
                        <?= h($row['個人認証方式ﾌﾗｸﾞ']) ?>
                    </td>
                    <td>
                        <?= h($row['入店ﾎﾞﾀﾝ名称']) ?>
                        <?= h($row['入店ﾎﾞﾀﾝ表示区分']) ?>
                        <br>
                        <?= h($row['退店ﾎﾞﾀﾝ名称']) ?>
                        <?= h($row['退店ﾎﾞﾀﾝ表示区分']) ?>
                    </td>
                    <td>
                        <?= h($pagingAddData[$key]['ｶｳﾝﾄ名称_1']) ?>
                        <?= h($row['ｶｳﾝﾄ1表示区分']) ?>
                        <br>
                        <?= h($pagingAddData[$key]['ｶｳﾝﾄ名称_2']) ?>
                        <?= h($row['ｶｳﾝﾄ2表示区分']) ?>
                        <br>
                        <?= h($pagingAddData[$key]['ｶｳﾝﾄ名称_3']) ?>
                        <?= h($row['ｶｳﾝﾄ3表示区分']) ?>
                    </td>
                    <?php if ($this->getAspitSession()->logonUserType() === UserType::ASPIT) { ?>
                        <?php /*管理者ﾛｸﾞｲﾝの場合、ﾊﾟｽﾜｰﾄﾞ表示*/ ?>
                        <td class="table-cell-center">
                            <?= h($row['静紋ﾊﾟｽﾜｰﾄﾞ']) ?>
                        </td>
                    <?php } ?>
                    <td class="table-cell-center">
                        <?php if ($row['静紋ﾊﾟｽﾜｰﾄﾞ存在ﾌﾗｸﾞ']) { ?>
                            <div class="clear-layer-criteria-button text-button width-100px loadTimeRecorderInputControl_deletePass">
                                パスワード削除
                            </div>
                            <input type="hidden" class="record-value" value="<?= h($row['店舗CD']); ?>">
                        <?php } ?>
                    </td>

                    <td class="table-cell-center">
                        <?= h($row['タイムレコーダーパターン']) ?>
                    </td>
                    <td class="table-cell-center">
                        <?= h($row['部署移動区分']) ?>
                    </td>
                    <td class="table-cell-center">
                        <?= h($row['勤怠一覧出力区分']) ?>
                    </td>
                    <?php /* TODO:未実装
                    <td class="table-cell-center">
                        <?= h($row['勤怠申請区分']) ?>
                    </td>
                    */ ?>

                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?php /*▼▼▼ 検索時のパラメータ ▼▼▼*/ ?>
    <input type="hidden" name="value" value="<?= h($requestData['value']) ?>"/>
    <input type="hidden" name="type" value="<?= h($requestData['type']) ?>"/>
    <?php /*▲▲▲ 検索時のパラメータ ▲▲▲*/ ?>

    <?= $this->AspitFood->hidden('detailCount', ['val' => count($pagingData->data)]); ?>
    <?= $this->AspitFood->formEnd(); ?>
<?php endif; ?>
<input type="hidden" id="resultCode_loadTimeRecorderInputControl" value="<?= h($resultCode) ?>"/>

