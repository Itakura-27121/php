<?php
//インポート
use App\Controller\Food\Master\Item\Tmf870Define;
use App\View\AspitFoodView;

/**
 * 「配送・締時間設定(複写登録)」の明細画面のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $requestData
 * @var array         $resultData
 * @var array         $leadTimeList
 * @var array         $pickingList
 * @var array         $shimeTimeList
 * @version  Rev 24.7.4   V2A9-516 配送締め時間設定の簡素化について（s-1231） 新規作成 by 伊藤
 */
//TODO: 各プログラムでは画面設計に合わせて実装してください。不要な場合はファイルごと削除してください。

$isHaisouSearch = $requestData['searchType'] === Tmf870Define::SEARCH_TYPE_HAISOU;
$isJuchuType = $requestData['juchuType'] === Tmf870Define::JUCHU_TYPE_NORMAL;
?>

<?php if (count($resultData) > 0): ?>
    <div class="flexbox-flex-start">
        <span class="text-red">※下記一覧より複写先の対象をチェックして「次へ」ボタンを押してください。</span>
    </div>
    <?php //凡例 ?>
    <div class="sample-container">
        <div class="sample-kigyo"></div>
        <div class="sample-text">：企業</div>
        <div class="sample-eigyosho"></div>
        <div class="sample-text">：営業所</div>
        <div class="sample-tenpo"></div>
        <div class="sample-text">：店舗</div>
    </div>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'meisaiForm', 'type' => 'post']); ?>
    <div id="paginationArea_loadMeisai" class="flexbox-flex-start">
        <?= $this->AspitPaginator->toggle_checkbox_on('ページ内', 'loadMeisai_'); ?>
        <?= $this->AspitPaginator->toggle_checkbox_off('ページ内', 'loadMeisai_'); ?>
    </div>
    <div id="detailArea_loadMeisai">
        <table id="detailTable_loadMeisai" class="detail-table">
            <thead>
            <tr>
                <td class="copy">複写対象</td>
                <td class="code description">
                    コード
                    <input type="hidden" class="id" value="description_code">
                </td>
                <td class="name">名称</td>
                <td class="date"><?= h($isHaisouSearch ? '納品曜日' : '受注曜日') ?></td>
                <td class="weekday sunday">日</td>
                <td class="weekday">月</td>
                <td class="weekday">火</td>
                <td class="weekday">水</td>
                <td class="weekday">木</td>
                <td class="weekday">金</td>
                <td class="weekday saturday">土</td>
                <?php if ($isHaisouSearch): ?>
                    <td class="holiday description">
                        その他休日設定
                        <input type="hidden" class="id" value="description_holiday">
                    </td>
                <?php endif; ?>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($resultData as $key => $row): ?>
                <?php
                $isShowMultiRows = $row['通常受注有無'];
                $rowspan = $isHaisouSearch && $row['ピッキング有無'] ? 2 : 1;
                $parentNotice = $row['参照区分'] !== '1' ? '※' . $row['上位名称'] . 'の設定と同じになります。' : '';

                switch ($row['参照区分']) {
                    case '1': //企業
                        $trClass = 'juchu-kigyo';
                        break;
                    case '2': //営業所
                        $trClass = 'juchu-eigyosho';
                        break;
                    case '3': //店舗
                        $trClass = 'juchu-tenpo';
                        break;
                    default:
                        $trClass = '';
                        break;
                }
                ?>
                <tr class="<?= h($trClass) ?>">
                    <td class="copy" rowspan="<?= h($rowspan) ?>">
                        <?php if ($row['企業CD'] === $requestData['copyFromKigyoCode']
                            && $row['営業所CD'] === $requestData['copyFromEigyoshoCode']
                            && $row['店舗CD'] === $requestData['copyFromTenpoCode']
                            && $row['配送パターンCD'] === $requestData['copyFromHaisouPatternCode']): ?>
                        <?php else: ?>
                            <?= $this->AspitFood->checkbox('copyFlag_' . $key, ['class' => 'copyFlag', 'checked' => $row['選択フラグ']]); ?>
                        <?php endif; ?>
                    </td>
                    <?php if ($row['参照区分'] === '1'): ?>
                        <td class="name" rowspan="<?= h($rowspan) ?>" colspan="2">
                            <?= h($row['名称']) ?>
                        </td>
                    <?php else: ?>
                        <td class="code" rowspan="<?= h($rowspan) ?>">
                            <?= h($row['コード']) ?>
                        </td>
                        <td class="name" rowspan="<?= h($rowspan) ?>">
                            <?= h($row['名称']) ?>
                        </td>
                    <?php endif; ?>
                    <?php if ($isHaisouSearch): ?>
                        <td class="date description">
                            受注日
                            <input type="hidden" class="id" value="description_juchuDate">
                        </td>
                        <?php if ($isShowMultiRows): ?>
                            <?php for ($i = 1; $i <= 7; $i++): ?>
                                <td class="weekday">
                                    <?= h($leadTimeList[$i][$row["納品日$i"]]) ?>
                                </td>
                            <?php endfor; ?>
                            <td class="holiday" rowspan="<?= h($rowspan) ?>"><?= h($row['配送休日表示']) ?></td>
                        <?php else: ?>
                            <td class="parent-notice" colspan="8"><?= h($parentNotice) ?></td>
                        <?php endif; ?>
                    <?php else: ?>
                        <td class="date description">
                            受注締時間
                            <input type="hidden" class="id" value="description_shimeTime">
                        </td>
                        <?php if ($isShowMultiRows): ?>
                            <?php for ($i = 1; $i <= 7; $i++): ?>
                                <td class="weekday">
                                    <?= h($shimeTimeList[$row["締時間$i"]]) ?>
                                </td>
                            <?php endfor; ?>
                        <?php else: ?>
                            <td class="parent-notice" colspan="7"><?= h($parentNotice) ?></td>
                        <?php endif; ?>
                    <?php endif; ?>
                </tr>
                <?php if ($isHaisouSearch): ?>
                    <?php if ($row['ピッキング有無']): ?>
                        <tr>
                            <td class="date description">
                                ピッキング日
                                <input type="hidden" class="id" value="description_picking">
                            </td>
                            <?php for ($i = 1; $i <= 7; $i++): ?>
                                <td class="weekday">
                                    <?= h($pickingList[$i][$row["ピッキング日$i"]]) ?>
                                </td>
                            <?php endfor; ?>
                        </tr>
                    <?php endif; ?>
                <?php endif; ?>
                <?= $this->AspitFood->hidden('shiiresaki_' . $key, ['val' => $row["仕入先CD"]]); ?>
                <?= $this->AspitFood->hidden('kigyo_' . $key, ['val' => $row["企業CD"]]); ?>
                <?= $this->AspitFood->hidden('eigyosho_' . $key, ['val' => $row["営業所CD"]]); ?>
                <?= $this->AspitFood->hidden('tenpo_' . $key, ['val' => $row["店舗CD"]]); ?>
                <input type="hidden" name="key" value="<?= h($key) ?>"/>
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
        $prefixList = ['code_', 'name_', 'kubun_', 'amount_', 'rate_', 'fileName_', 'copyFlag_'];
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
            <?php if (is_array($value)): ?>
                <?php foreach ($value as $item): ?>
                    <input type="hidden" name="<?= h("{$name}[]") ?>" value="<?= h($item) ?>"/>
                <?php endforeach; ?>
            <?php else: ?>
                <input type="hidden" name="<?= h($name) ?>" value="<?= h($value) ?>"/>
            <?php endif; ?>
        <?php endif; ?>
    <?php endforeach; ?>
    <?php /*▲▲▲ 検索時のパラメータ ▲▲▲*/ ?>

    <?= $this->AspitFood->hidden('detailCount', ['val' => count($resultData)]); ?>
    <?= $this->AspitFood->formEnd(); ?>
<?php endif; ?>
<input type="hidden" id="resultCode_loadMeisai" value="<?= h($resultCode) ?>"/>

