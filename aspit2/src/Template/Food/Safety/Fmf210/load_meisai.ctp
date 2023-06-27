<?php
//インポート
use App\Common\Enum\Food\ExistsFilter;
use App\Common\Item\PagingItem;
use App\View\AspitFoodView;

/**
 * 「仕入先自社管理食材一覧」の明細画面のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $requestData
 * @var PagingItem    $pagingData
 * @version  Rev 23.6.6   V2A9-98 食の安心情報サービス リニューアル 新規作成 by 村山
 */
?>

<?php if ($pagingData->total > 0): ?>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'meisaiForm', 'type' => 'post']); ?>
    <div id="paginationArea_loadMeisai" class="flexbox-space-between">
        <?= $this->AspitPaginator->create($pagingData, 'loadMeisai_'); ?>
    </div>
    <div id="detailArea_loadMeisai">
        <table id="detailTable_loadMeisai" class="detail-table">
            <thead id="loadMeisai_table_header">
            <tr>
                <td class="shokuzai-code">自社管理食材コード</td>
                <td class="shokuzai-name">食材名称</td>
                <td class="shokuzai-kana-name">食材ｶﾅ名称</td>
                <td class="kikaku">規格</td>
                <td class="kikaku-kana">規格ｶﾅ名称</td>
                <td class="start-date">取扱開始日</td>
                <td class="end-date">取扱終了日</td>
                <td class="update-date">更新日付</td>
                <td class="shohin-info-kanri-kubun">商品情報管理区分</td>
                <td class="temperature">温度帯</td>
                <td class="JANCode">JANコード</td>
                <td class="file-1">ファイル名1</td>
                <td class="file-2">ファイル名2</td>
                <td class="file-3">ファイル名3</td>
            </tr>
            </thead>
            <tbody>

<?php
                 foreach ($pagingData->data as $key => $row): ?>
                <tr>
                    <td class="shokuzai-code">
                        <?//TODO: 食材マスタ画面に遷移する?>
                        <span class="link-text" data-key="<?=$key?>"><?= h($row['自社管理食材CD'])?></span>
                        <input type="hidden" name="key" value="<?= h($key) ?>"/>
                    </td>
                    <td class="shokuzai-name">
                        <?//TODO: 食材マスタ画面に遷移する?>
                        <span class="link-text" data-key="<?=$key?>"><?= $row['食材名称'] ?></span>
                        <?= $this->AspitFood->hidden('shokuzaiName_' . $key, ['val' => $row['食材名称']]); ?>
                    </td>
                    <td class="shokuzai-kana-name">
                        <?= h($row['食材ｶﾅ名称'])?>
                        <?= $this->AspitFood->hidden('shokuzaiKanaName_' . $key, ['val' => $row['食材ｶﾅ名称']]); ?>
                    </td>
                    <td class="kikaku">
                        <?= h($row['規格'])?>
                        <?= $this->AspitFood->hidden('kikakuName_' . $key, ['val' => $row['規格']]); ?>
                    </td>
                    <td class="kikaku-kana">
                        <?= h($row['規格ｶﾅ名称'])?>
                        <?= $this->AspitFood->hidden('kikakuKanaName_' . $key, ['val' => $row['規格ｶﾅ名称']]); ?>
                    </td>
                    <td class="start-date">
                        <?= h($row['取扱開始日'])?>
                        <?= $this->AspitFood->hidden('startDate_' . $key, ['val' => $row['取扱開始日']]); ?>
                    </td>
                    <td class="end-date">
                        <?= h($row['取扱終了日'])?>
                        <?= $this->AspitFood->hidden('endDate_' . $key, ['val' => $row['取扱終了日']]); ?>
                    </td>
                    <td class="update-date">
                        <?= h($row['更新日付'])?>
                        <?= $this->AspitFood->hidden('updateDate_' . $key, ['val' => $row['更新日付']]); ?>
                    </td>
                    <td class="shohin-info-kanri-kubun">
                        <?php if ($row['商品情報管理区分'] === '0') : ?>
                            対象
                        <?php else : ?>
                            対象外
                        <?php endif; ?>
                        <?= $this->AspitFood->hidden('shohinKanriKubun_' . $key, ['val' => $row['商品情報管理区分']]); ?>
                    </td>
                    <td class="temperature">
                        <?php switch ($row['温度帯']) :
                            case '0':?>
                                選択無し
                                <?php break; ?>
                            <?php case '1':?>
                                常温
                                <?php break; ?>
                            <?php case '2':?>
                                冷蔵
                                <?php break; ?>
                            <?php case '3':?>
                                冷凍
                                <?php break; ?>
                         <?php endswitch; ?>
                        <?= $this->AspitFood->hidden('temperature_' . $key, ['val' => $row['温度帯']]); ?>
                    </td>
                    <td class="JANCode">
                        <?= h($row['JANCD'])?>
                        <?= $this->AspitFood->hidden('JANCode_' . $key, ['val' => $row['JANCD']]); ?>
                    </td>
                    <td class="file-1">
                        <?= h($row['添付ﾌｧｲﾙ名称1'])?>
                        <?= $this->AspitFood->hidden('attachFileName1_' . $key, ['val' => $row['添付ﾌｧｲﾙ名称1']]); ?>
                        <?= $this->AspitFood->hidden('attachFileId1_' . $key, ['val' => $row['添付ﾌｧｲﾙID1']]); ?>
                    </td>
                    <td class="file-2">
                        <?= h($row['添付ﾌｧｲﾙ名称2'])?>
                        <?= $this->AspitFood->hidden('attachFileName2_' . $key, ['val' => $row['添付ﾌｧｲﾙ名称2']]); ?>
                        <?= $this->AspitFood->hidden('attachFileId2_' . $key, ['val' => $row['添付ﾌｧｲﾙID2']]); ?>
                    </td>
                    <td class="file-3">
                        <?= h($row['添付ﾌｧｲﾙ名称3'])?>
                        <?= $this->AspitFood->hidden('attachFileName3_' . $key, ['val' => $row['添付ﾌｧｲﾙ名称3']]); ?>
                        <?= $this->AspitFood->hidden('attachFileId3_' . $key, ['val' => $row['添付ﾌｧｲﾙID3']]); ?>
                    </td>
                </tr>
                 <?php endforeach; ?>
            </tbody>
        </table>
        <?//TODO:参考元と同じように以下に配置したが、まだ正しいかはわからず?>
        <div class="display-none">
            <?php /*▼▼▼ 仕入先食材マスタ起動用の隠しパラメータ ▼▼▼*/ ?>
            <?php foreach ($pagingData->data as $key => $row): ?>
                <div id="link-parameter-<?= $key; ?>">
                    <?= $this->AspitFood->hidden('', ['class' => 'shokuzaiCode', 'value' => $row['自社管理食材CD']]); ?>
                </div>
            <?php endforeach; ?>
        </div>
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
        $prefixList = ['shokuzaiName_','shokuzaiName_','shokuzaiKanaName_',
                       'kikaku_','kikakuKana_','startDate_','endDate_',
                       'updateDate_','shohinKanriKubun_','temperature_',
                       'JANCode_','attachFileId1_','attachFileName1_',
                       'attachFileId2_','attachFileName2_','attachFileId3_',
                       'attachFileName3_', 'sortKey', 'sortSequence'];
        foreach ($prefixList as $prefix) {
            if (strpos($name, $prefix) === 0) {
                return true;
            }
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

    <?= $this->AspitFood->hidden('sortKey', ['val' => h($requestData['sortKey'])]); ?>
    <?= $this->AspitFood->hidden('sortSequence', ['val' => h($requestData['sortSequence'])]); ?>
    <?= $this->AspitFood->hidden('detailCount', ['val' => count($pagingData->data)]); ?>
    <?= $this->AspitFood->formEnd(); ?>

    <div id="paginationArea_loadMeisai_footer" class="flexbox-space-between">
        <?= $this->AspitPaginator->create($pagingData, 'loadMeisaiUnder_'); ?>
    </div>

<?php endif; ?>
<input type="hidden" id="resultCode_loadMeisai" value="<?= h($resultCode) ?>"/>

