<script>
  arrPostParams = <?= json_encode($arrPostParams) ?>;
  strTitleName = "<?= $strTitleName ?>";
</script>
<?php
//画面毎のcss、jsはここで指定
$this->append('localCss', $this->Html->css('food/seikyu/asuw009.css',['timestamp' => 'force']));
$this->append('localScripts', $this->Html->script('food/seikyu/asuw009.js',['timestamp' => 'force']));
?>
<div class="main_inner">
  <div class="tabs">
    <div style="display: flex; justify-content: space-between;">
      <div style="display: flex;">
        <label class="tab_item" onclick="move('omote');">請求書おもて</label>
        <label class="tab_item" onclick="move('tenpo');">店舗・部門明細</label>
        <label class="tab_item" onclick="move('shohin');">商品明細</label>
        <label class="tab_item active">改訂履歴</label>
      </div>
      <div style="display: flex; gap: 30px;">
        <?php if(!$arrRirekiData['削除ﾌﾗｸﾞ']): ?>
        <a href="javascript:void(0);" id="btn_preview" name="btn_preview" class="btn btn_green" onClick="previewPdf('<?= $arrPostParams["hid_seikyusyo_no"] ?>','<?= $arrPostParams["hid_kaitei_no"] ?>','<?= $arrPostParams["hid_riyosya_kbn"] ?>','<?= $arrPostParams["hid_kaiso1_cd"] ?>');">プレビュー</a>
        <?php endif ?>
        <a href="javascript:void(0);" id="btn_back" name="btn_back" class="btn btn_lightgray">戻る</a>
      </div>
    </div>
    <div class="contents">
      <div class="contents_inner">
        <?php //相関エラー表示 ?>
        <?php if(!empty($arrErrorList['area'])): ?>
        <div class='error_area'>
          <ul>
            <li><?= h(implode('</li><li>', $arrErrorList['area'])) ?></li>
          </ul>
        </div>
        <?php elseif(!empty($arrSuccessList)): ?>
          <div class='success_area'>
            <ul>
              <li><?= implode('</li><li>', $arrSuccessList) ?></li>
            </ul>
          </div>
        <?php endif; ?>
        <?php ///相関エラー表示 ?>
        <dl class="table_input" style="width: 50%;">
          <dt>
            発行側　階層１
            <?= $this->AspitSeikyu->setHelpMessage($arrHelpMessageList, "1") ?>
          </dt>
          <dd class="item1 flex">
            <label for="hakko_kaisou1" class="w100">
              <input type="text" name="hakko_kaisou1" class="txt w100 disabled" value="<?= h($arrRirekiData['発行側　階層１CD']) ?>　<?= h($arrRirekiData['発行側　階層１名称']) ?>" readonly>
            </label>
          </dd>
          <dt>
            発行側　階層２
            <?= $this->AspitSeikyu->setHelpMessage($arrHelpMessageList, "2") ?>
          </dt>
          <dd class="item1 flex">
            <label for="hakko_kaisou2" class="w100">
              <input type="text" name="hakko_kaisou2" class="txt w100 disabled" value="<?= ($arrRirekiData['発行側　階層２CD'] !== "0") ? h($arrRirekiData['発行側　階層２CD'] . " " . $arrRirekiData['発行側　階層２名称']): "" ?>" readonly>
            </label>
          </dd>
          <dt>
            階層１
            <?= $this->AspitSeikyu->setHelpMessage($arrHelpMessageList, "3") ?>
          </dt>
          <dd class="item1 flex">
            <label for="kaisou1" class="w100">
              <input type="text" name="kaisou1" class="txt w100 disabled" value="<?= h($arrRirekiData['階層１CD'] . " " . $arrRirekiData['階層１名称']) ?>" readonly>
            </label>
          </dd>
          <dt>
            階層２
            <?= $this->AspitSeikyu->setHelpMessage($arrHelpMessageList, "4") ?>
          </dt>
          <dd class="item1 flex">
            <label for="kaisou2" class="w100">
              <input type="text" name="kaisou2" class="txt w100 disabled" value="<?= ($arrRirekiData['階層２CD'] !== "0") ? h($arrRirekiData['階層２CD'] . " " . $arrRirekiData['階層２名称']): "" ?>" readonly>
            </label>
          </dd>
          <dt>
            階層３
            <?= $this->AspitSeikyu->setHelpMessage($arrHelpMessageList, "5") ?>
          </dt>
          <dd class="item1 flex">
            <label for="kaisou3" class="w100">
              <input type="text" name="kaisou2" class="txt w100 disabled" value="<?= ($arrRirekiData['階層３CD'] !== "0") ? h($arrRirekiData['階層３CD'] . " " . $arrRirekiData['階層３名称']): "" ?>" readonly>
            </label>
          </dd>
        </dl>
        <dl class="table_input table_margin" style="width: 50%;">
          <dt>
            請求書番号
          </dt>
          <dd class="item1 flex">
            <label for="seikyuNo" class="w30">
              <input type="text" name="seikyuNo" class="txt w100 disabled" value="<?= h($arrRirekiData['請求書番号']) ?>" readonly>
            </label>
            <label for="kaiteiNo" class="w10">
              <input type="text" name="kaiteiNo" class="txt w100 disabled txt_center" value="<?= h($arrRirekiData['改訂番号']) ?>" readonly>
            </label>
          </dd>
          <dt>
            公開日時
          </dt>
          <dd class="item1 flex">
            <label for="koukaiDate" class="w40">
              <input type="text" name="koukaiDate" class="txt w100 disabled" value="<?= h($arrRirekiData['公開日時']) ?>" readonly>
            </label>
          </dd>
          <dt>
            書式
            <?= $this->AspitSeikyu->setHelpMessage($arrHelpMessageList, "6") ?>
          </dt>
          <dd class="item1 flex">
            <label for="shoshiki" class="w80">
              <input type="text" name="shoshiki" class="txt w100 disabled" value="<?= h($arrRirekiData['書式']) ?>" readonly>
            </label>
          </dd>
        </dl>

        <?= $this->AspitFood->formCreate('data_form', ['type' => 'post', 'id' => 'data_form', 'class' => 'data_form']); ?>
          <?php foreach($arrPostParams as $strKey => $strValue): ?>
          <input type='hidden' name='<?= h($strKey) ?>' id='<?= h($strKey) ?>' value='<?= h($strValue) ?>'>
          <?php endforeach ?>
          <?php foreach($arrHandoverListSearchParams as $strId => $key): ?>
            <?php if (is_array($key[2]) === true) : ?>
              <?php foreach($key[2] as $strVal): ?>
                <?= $this->AspitFood->hidden($strId . '[]', ['val' => $strVal]); ?>
              <?php endforeach ?>
            <?php else : ?>
              <?= $this->AspitFood->hidden($strId, ['val' => $key[2]]); ?>
            <?php endif ?>
          <?php endforeach ?>
          <input type='hidden' name='hid_tenpu_download_uuid' id='hid_tenpu_download_uuid' value=''>
        <?= $this->AspitFood->formEnd(); ?>
        <?= $this->AspitFood->formCreate(NULL, [
          'id'  => 'gotoAsuw008Form', 'type' => 'post', 'target' => '',
          'url' => $this->Url->build(['controller' => 'asuw008', 'prefix' => 'food/seikyu', '_base' =>false])
        ]); ?>
        <?= $this->AspitFood->hidden('form_type', ['val' => "back"]); ?>
        <?php foreach($arrHandoverListSearchParams as $strId => $key): ?>
          <?php if (is_array($key[2]) === true) : ?>
            <?php foreach($key[2] as $strVal): ?>
              <?= $this->AspitFood->hidden($strId . '[]', ['val' => $strVal]); ?>
            <?php endforeach ?>
          <?php else : ?>
            <?= $this->AspitFood->hidden($strId, ['val' => $key[2]]); ?>
          <?php endif ?>
        <?php endforeach ?>
        <?= $this->AspitFood->formEnd(); ?>

        <?= $this->AspitSeikyu->viewPageIndex('page_index_goto_page_asuw009', '行数') ?>
        <div class='list_area'>
          <table>
            <colgroup>
              <col class='w5'><!-- 改訂 -->
              <col class='w10'><!-- 更新区分 -->
              <col class='w10'><!-- 公開日時 -->
              <col class='w75'><!-- 公開時コメント -->
            </colgroup>
            <thead>
              <tr>
                <th>改訂</th>
                <th>更新区分</th>
                <th>公開日時</th>
                <th>公開時コメント</th>
              </tr>
            </thead>
            <tbody class="odd">
              <?php foreach ($objHelperPagingData->data as $row): ?>
              <tr>
                <td>
                  <?= h($row['改訂番号']) ?>
                </td>
                <td>
                  <?= h($row['更新区分']) ?>
                </td>
                <td>
                  <?= h($row['公開日時']) ?>
                </td>
                <td>
                  <div style="display: flex; justify-content: space-between; align-items: center;">
                    <div>
                      <?= h($row['公開時コメント']) ?>　
                    </div>
                    <div style="display: flex; flex-direction: row;">
                      <?php if($row['詳細表示ボタン'] === '表示中'): ?>
                        <a href="javascript:void()" class="btn_gray no_loading" style="border: solid 1px gray; color: gray; background-color: white; cursor: default;">表示中</a>　
                        <a href="javascript:void()" class="btn_gray" style="pointer-events:none;">プレビュー</a>　　
                      <?php elseif($row['詳細表示ボタン'] === '詳細表示'): ?>
                        <a href="javascript:goto_rireki(<?= h(intval($row['改訂番号'])) ?>)" class="btn_gray no_loading">詳細表示</a>　
                        <a href="javascript:void(0);" class="btn_gray" onClick="previewPdf('<?= $arrPostParams["hid_seikyusyo_no"] ?>','<?= $row["改訂番号"] ?>','<?= $arrPostParams["hid_riyosya_kbn"] ?>','<?= $arrPostParams["hid_kaiso1_cd"] ?>');">プレビュー</a>　　
                      <?php else: ?>
                        <div style="height: 30px;">&nbsp;</div>
                      <?php endif ?>
                    </div>
                  </div>
                </td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <div id="overlay" class="overlay"></div>
        <div class="modal_window_pdf">
          <div class="pdf_preview_div" id="pdf_preview_div"></div>
          <div style="display: flex; justify-content: center; gap: 100px;">
            <dl id="tenpu_file_hakko">
              <dt class="font_bold" style="margin-top: 10px;">添付ファイル（発行側）</dt>
              <?php if(!empty($arrRirekiData['添付ﾌｧｲﾙUUID1'])): ?>
                <dd><a class="link no_loading" onclick='javascript:getTenpuFile("<?= $arrRirekiData['添付ﾌｧｲﾙUUID1'] ?>");'>・<?= $arrRirekiData['添付資料（発行側）－添付資料１名称'] ?></a></dd>
              <?php endif ?>
              <?php if(!empty($arrRirekiData['添付ﾌｧｲﾙUUID2'])): ?>
                <dd><a class="link no_loading" onclick='javascript:getTenpuFile("<?= $arrRirekiData['添付ﾌｧｲﾙUUID2'] ?>");'>・<?= $arrRirekiData['添付資料（発行側）－添付資料２名称'] ?></a></dd>
              <?php endif ?>
              <?php if(!empty($arrRirekiData['添付ﾌｧｲﾙUUID3'])): ?>
                <dd><a class="link no_loading" onclick='javascript:getTenpuFile("<?= $arrRirekiData['添付ﾌｧｲﾙUUID3'] ?>");'>・<?= $arrRirekiData['添付資料（発行側）－添付資料３名称'] ?></a></dd>
              <?php endif ?>
              <?php if(!empty($arrRirekiData['添付ﾌｧｲﾙUUID4'])): ?>
                <dd><a class="link no_loading" onclick='javascript:getTenpuFile("<?= $arrRirekiData['添付ﾌｧｲﾙUUID4'] ?>");'>・<?= $arrRirekiData['添付資料（発行側）－添付資料４名称'] ?></a></dd>
              <?php endif ?>
              <?php if(!empty($arrRirekiData['添付ﾌｧｲﾙUUID5'])): ?>
                <dd><a class="link no_loading" onclick='javascript:getTenpuFile("<?= $arrRirekiData['添付ﾌｧｲﾙUUID5'] ?>");'>・<?= $arrRirekiData['添付資料（発行側）－添付資料５名称'] ?></a></dd>
              <?php endif ?>
            </dl>
            <dl id="tenpu_file_uketori">
              <dt class="font_bold" style="margin-top: 10px;">添付ファイル（受取側）</dt>
              <?php if(!empty($arrRirekiData['受取先添付ﾌｧｲﾙUUID1'])): ?>
                <dd><a class="link no_loading" onclick='javascript:getTenpuFile("<?= $arrRirekiData['受取先添付ﾌｧｲﾙUUID1'] ?>");'>・<?= $arrRirekiData['添付資料１名称'] ?></a></dd>
              <?php endif ?>
              <?php if(!empty($arrRirekiData['受取先添付ﾌｧｲﾙUUID2'])): ?>
                <dd><a class="link no_loading" onclick='javascript:getTenpuFile("<?= $arrRirekiData['受取先添付ﾌｧｲﾙUUID2'] ?>");'>・<?= $arrRirekiData['添付資料２名称'] ?></a></dd>
              <?php endif ?>
              <?php if(!empty($arrRirekiData['受取先添付ﾌｧｲﾙUUID3'])): ?>
                <dd><a class="link no_loading" onclick='javascript:getTenpuFile("<?= $arrRirekiData['受取先添付ﾌｧｲﾙUUID3'] ?>");'>・<?= $arrRirekiData['添付資料３名称'] ?></a></dd>
              <?php endif ?>
              <?php if(!empty($arrRirekiData['受取先添付ﾌｧｲﾙUUID4'])): ?>
                <dd><a class="link no_loading" onclick='javascript:getTenpuFile("<?= $arrRirekiData['受取先添付ﾌｧｲﾙUUID4'] ?>");'>・<?= $arrRirekiData['添付資料４名称'] ?></a></dd>
              <?php endif ?>
              <?php if(!empty($arrRirekiData['受取先添付ﾌｧｲﾙUUID5'])): ?>
                <dd><a class="link no_loading" onclick='javascript:getTenpuFile("<?= $arrRirekiData['受取先添付ﾌｧｲﾙUUID5'] ?>");'>・<?= $arrRirekiData['添付資料５名称'] ?></a></dd>
              <?php endif ?>
            </dl>
          </div>
          <div class="modal_btn">
            <a href="javascript:previewPdfClose();" class="btn btn_close no_loading">閉じる</a>
          </div>
        </div>
      </div><!-- <div class="contents_inner"></div> -->
    </div><!-- <div class="contents"> -->
  </div><!-- <div class="tabs"></div> -->
</div>
