<?php
//インポート
use App\Common\Enum\Food\EnableFilter;
use App\Common\Item\PagingItem;
use App\View\AspitFoodView;

/**
 * 「配送・締時間設定(複写登録)」の明細画面のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $requestData
 * @var PagingItem    $pagingData
 * @version  Rev 24.7.4   V2A9-516 配送締め時間設定の簡素化について（s-1231） 新規作成 by 伊藤
 */

//検索条件：配送
$isHaisouSearch = '1';
?>

<?php if ($pagingData->total > 0): ?>
    <div class="flexbox-center copy-message-container">
        <span class="message-arrow"></span>
        <div>
            ※更新を行うと、「複写元」の設定情報を「複写先」に反映します。<br>
            <span class="text-red">複写により、複写先で個別設定済みのデータは複写元の設定で上書きされます。ご注意ください。</span>
        </div>
    </div>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'confirmForm', 'type' => 'post']); ?>
    <div class="criteria-group-header">
        複写先
    </div>
    <div class="criteria-group-content">
        <table id="detailTable_loadMeisai" class="detail-table">
            <thead>
            <tr>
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
            <?php foreach ($pagingData->data as $key => $row): ?>
                <?php
                $isShowMultiRows = $requestData['overwriteWithParent'] === EnableFilter::ENABLE || $row['個別設定有無'];
                $rowspan = $isHaisouSearch && $isShowMultiRows ? ($row['ピッキング有無'] ? 3 : 2) : 1;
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
                    <td class="code" rowspan="<?= h($rowspan) ?>">
                        <?= h($row['コード']) ?>
                    </td>
                    <td class="name" rowspan="<?= h($rowspan) ?>">
                        <?= h($row['名称']) ?>
                    </td>
                    <?php if ($isHaisouSearch): ?>
                        <td class="date description">
                            受注日
                            <input type="hidden" class="id" value="description_juchuDate">
                        </td>
                        <?php if ($isShowMultiRows): ?>
                            <td class="weekday"><?= h($row['受注日1']) ?></td>
                            <td class="weekday"><?= h($row['受注日2']) ?></td>
                            <td class="weekday"><?= h($row['受注日3']) ?></td>
                            <td class="weekday"><?= h($row['受注日4']) ?></td>
                            <td class="weekday"><?= h($row['受注日5']) ?></td>
                            <td class="weekday"><?= h($row['受注日6']) ?></td>
                            <td class="weekday"><?= h($row['受注日7']) ?></td>
                        <?php else: ?>
                            <td class="parent-notice" colspan="7"><?= h($parentNotice) ?></td>
                        <?php endif; ?>

                        <td class="holiday" rowspan="<?= h($rowspan) ?>"><?= h($row['配送休日']) ?></td>
                    <?php else: ?>
                        <td class="date description">
                            受注締時間
                            <input type="hidden" class="id" value="description_shimeTime">
                        </td>
                        <?php if ($isShowMultiRows): ?>
                            <td class="weekday"><?= h($row['締時間1']) ?></td>
                            <td class="weekday"><?= h($row['締時間2']) ?></td>
                            <td class="weekday"><?= h($row['締時間3']) ?></td>
                            <td class="weekday"><?= h($row['締時間4']) ?></td>
                            <td class="weekday"><?= h($row['締時間5']) ?></td>
                            <td class="weekday"><?= h($row['締時間6']) ?></td>
                            <td class="weekday"><?= h($row['締時間7']) ?></td>
                        <?php else: ?>
                            <td class="parent-notice" colspan="7"><?= h($parentNotice) ?></td>
                        <?php endif; ?>
                    <?php endif; ?>
                </tr>
                <?php if ($isHaisouSearch && $isShowMultiRows): ?>
                    <tr>
                        <td class="date description">
                            受注締時間
                            <input type="hidden" class="id" value="description_shimeTime">
                        </td>
                        <td class="weekday"><?= h($row['締時間1']) ?></td>
                        <td class="weekday"><?= h($row['締時間2']) ?></td>
                        <td class="weekday"><?= h($row['締時間3']) ?></td>
                        <td class="weekday"><?= h($row['締時間4']) ?></td>
                        <td class="weekday"><?= h($row['締時間5']) ?></td>
                        <td class="weekday"><?= h($row['締時間6']) ?></td>
                        <td class="weekday"><?= h($row['締時間7']) ?></td>
                    </tr>
                    <?php if ($row['ピッキング有無']): ?>
                        <tr>
                            <td class="date description">
                                ピッキング日
                                <input type="hidden" class="id" value="description_picking">
                            </td>
                            <td class="weekday"><?= h($row['ピッキング日1']) ?></td>
                            <td class="weekday"><?= h($row['ピッキング日2']) ?></td>
                            <td class="weekday"><?= h($row['ピッキング日3']) ?></td>
                            <td class="weekday"><?= h($row['ピッキング日4']) ?></td>
                            <td class="weekday"><?= h($row['ピッキング日5']) ?></td>
                            <td class="weekday"><?= h($row['ピッキング日6']) ?></td>
                            <td class="weekday"><?= h($row['ピッキング日7']) ?></td>
                        </tr>
                    <?php endif; ?>
                <?php endif; ?>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?= $this->AspitFood->hidden('detailCount', ['val' => count($pagingData->data)]); ?>
    <?= $this->AspitFood->formEnd(); ?>
<?php endif; ?>
<input type="hidden" id="resultCode_loadMeisai" value="<?= h($resultCode) ?>"/>

