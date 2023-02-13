<script>
  editData = <?= json_encode($objPagingData->data) ?>;
</script>
<?php
//画面毎のcss、jsはここで指定
$this->append('localCss', $this->Html->css('food/seikyu/ashw002.css',['timestamp' => 'force']));
$this->append('localScripts', $this->Html->script('food/seikyu/ashw002.js',['timestamp' => 'force']));
?>
<div class="main_inner">
  <div class="tabs">
    <div class="contents">
      <div class="contents_inner">
        <?php //相関エラー表示 ?>

        <?php if($bolSeikyusyoKbnNoExist): ?>
          <div class='no_data_message'>
              請求書基本設定が行われていないため、処理は行えません
          </div>
          <div class='btn_area'>
            <ul>
              <li style="justify-content: center;">
                <a href="./ashw011" id="btn_Back" name="sel_Back" class="btn btn_green">戻る</a>
              </li>
            </ul>
          </div>
        <?php else: ?>
          <div class="contents_inner">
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
          <?= $this->AspitFood->formCreate('search_form', ['type' => 'post', 'id' => 'search_form', 'class' => 'search_form']); ?>
          <input type="hidden" name="now_page" id="now_page" value="<?= h($objPagingData->page) ?>">
          <input type="hidden" name="form_type" id="form_type" value="">
          <input type="hidden" name="hid_Key1" id="hid_Key1" value="">
          <input type="hidden" name="hid_Key2" id="hid_Key2" value="">
          <input type="hidden" name="hid_Key3" id="hid_Key3" value="">

          <?php foreach($arrHandoverListSearchParams as $hidId => $key){ ?>
            <?= $this->AspitFood->hidden($hidId, ['val' => $key[2]]); ?>
          <?php } ?>

          <div class='btn_area upper_part'>
            <ul>
              <li>
                <a href="javascript:gotoSyosaiIns();" id="btn_Reg" name="sel_Reg" class="btn btn_green">登録</a>
              </li>
            </ul>
          </div>

          <?php //検索結果があるか、登録フォームデータがあれば検索フォームをたたむ ?>
          <?php if($arrSearchParams['bol_searched'] ): ?>
          <div class='search_conditions_area' style="display: none;">
          <?php else: ?>
          <div class='search_conditions_area'>
          <?php endif; ?>
            <dl class="table_input">
              <dt>
                表示件数
              </dt>
              <dd class="item1 flex">
                <div class="cp_ipselect cp_sl02 w10">
                  <?php if($objPagingData->limitList): ?>
                    <?= $this->Form->control('sel_DispNum', [
                      'type' => 'select',
                      'id' => 'sel_DispNum',
                      'class' => 'js-select',
                      'label' => false,
                      'options' => $objPagingData->limitList,
                      'value' => $arrSearchParams['sel_DispNum'],
                    ]);
                    ?>
                  <?php endif; ?>
                </div>
                <?php if(!empty($arrErrorList['fields']['search']['sel_DispNum'])): ?>
                <span class="error_area_item"><?= implode('<br/>', $arrErrorList['fields']['search']['sel_DispNum']) ?></span>
                <?php endif; ?>
                  <input type="hidden" name="hid_Ashw002_DispNum" id="hid_Ashw002_DispNum" value="<?= $arrSearchParams['sel_DispNum'] ?>">
              </dd>
              <dt>
                請求書書式
                <?= $this->AspitSeikyu->setHelpMessage($arrHelpMessageList, "1") ?>
              </dt>
              <dd class="item1">
                <div class="w91">
                  <select id="sel_Syoshiki" name="sel_Syoshiki" class='js_syoshiki'>
                    <option value='' data-name=''>&nbsp;</option>
                    <?php foreach($arrSyoshikiList as $key => $item): ?>
                    <option value="<?= h($key) ?>" data-name='<?= h($item) ?>' <?php if($key === $arrSearchParams['sel_Syoshiki']) echo "selected" ?>> <?= h($item) ?></option>
                    <?php endforeach; ?>
                  </select>
                  <span class='select_label'></span>
                  <?php if(!empty($arrErrorList['fields']['search']['sel_Syoshiki'])): ?>
                  <span class="error_area_item"><?= implode('<br/>', $arrErrorList['fields']['search']['sel_Syoshiki']) ?></span>
                  <?php endif; ?>
                  <input type="hidden" name="hid_Ashw002_Syoshiki" id="hid_Ashw002_Syoshiki" value="<?= $arrSearchParams['sel_Syoshiki'] ?>">
                </div>
              </dd>
              <dt>
                受取側
              </dt>
              <dd class="item1 selbox_relative">
                <div class="w91">
                  <select id="sel_Uketori" name="sel_Uketori" class='js_uketori'>
                    <option value='' data-name=''>&nbsp;</option>
                    <?php foreach($arrUketoriList as $key => $item): ?>
                    <option value="<?= h($key) ?>" data-name='<?= h($item) ?>' <?php if($key == $arrSearchParams['sel_Uketori']) echo "selected" ?>><?= h($key) ?> <?= h($item) ?></option>
                    <?php endforeach; ?>
                  </select>
                  <span class='select_label'></span>
                  <?php if(!empty($arrErrorList['fields']['search']['sel_Uketori'])): ?>
                  <span class="error_area_item"><?= implode('<br/>', $arrErrorList['fields']['search']['sel_Uketori']) ?></span>
                  <?php endif; ?>
                  <input type="hidden" name="hid_Ashw002_Uketori" id="hid_Ashw002_Uketori" value="<?= $arrSearchParams['sel_Uketori'] ?>">
                </div>
              </dd>
            </dl>
          </div>
          <div class="search_btn_area">
            <a href="javascript:searchFormSubmit();" class="btn btn_green btn_search">検索</a>
            <?php //リクエスト結果を表示時は検索フォームをたたむ ?>
            <?php if($arrSearchParams['bol_searched']): ?>
            <a href="javascript:void(0);" class="lnk lnk_search_conditions close no_loading">▼詳細条件を表示する</a>
            <?php else: ?>
            <a href="javascript:void(0);" class="lnk lnk_search_conditions open no_loading">▲詳細条件を非表示にする</a>
            <?php endif ?>
          </div>
          <?php if($arrSearchParams['bol_searched']): ?>
            <?php //検索結果が無い場合は、表示部中央赤文字「検索データはありませんでした。」を表示 ?>
            <?php if(!count($objPagingData->data)): ?>
              <div class="nodata">検索データはありませんでした。</div>
            <?php else: ?>
              <!-- <div class='btn_area'>
                <ul>
                  <li>
                    <a href="javascript:delData();" id="btn_Del" name="sel_Del" class="btn btn_green no_loading">削除</a>
                  </li>
                </ul>
              </div> -->
              <?php //リクエストがあったら表示 ?>
              <?= $this->AspitSeikyu->viewPageIndex() ?>
              <div class='list_area'>
                <table>
                  <colgroup>
                    <!-- <col class='w10'> --><!-- 選択 -->
                    <col class='w20'><!-- 請求書書式 -->
                    <col class='w25'><!-- 発行先 -->
                    <col class='w35'><!-- 消費税計算単位／請求書出力パターン -->
                    <col class='w10'><!-- 承認ﾌﾛｰ -->
                  </colgroup>
                  <thead>
                    <tr>
                      <!-- <th>選択</th> -->
                      <th>請求書書式</th>
                      <th>発行先</th>
                      <th>消費税計算単位／請求書出力パターン</th>
                      <th>承認ﾌﾛｰ</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php $cnt = 0; ?>
                    <?php foreach ($objPagingData->data as $row): ?>
                      <?php if($cnt % 2 == 0): ?>
                        <tr class='odd'>
                      <?php else: ?>
                        <tr class=''>
                      <?php endif ?>
                          <!-- <td >
                            <label class="checkbox_label checkrow">
                              <input class="checkbox_input" type="checkbox" name="chk_Select[]" value="<?= h($row['Key1']) ?>,<?= h($row['Key2']) ?>,<?= h($row['Key3']) ?>">
                              <span class="checkbox_dummy_input"></span>
                            </label>
                          </td> -->
                          <td class="border_bottom_none"><a class="link" href="javascript:gotoSyosaiUpdate(<?= h($row['Key1']) ?>,<?= h($row['Key2']) ?>,<?= h($row['Key3']) ?> )"> <?= h($row['請求書書式名']) ?> </a></td>
                          <td class="border_bottom_none"><a class="link" href="javascript:gotoSyosaiUpdate(<?= h($row['Key1']) ?>,<?= h($row['Key2']) ?>,<?= h($row['Key3']) ?> )"> <?= h($row['名称']) ?> </a></td>
                          <td class="border_bottom_none">
                            <dl>
                              <dt> <?= h($row['消費税計算単位']) ?></dt>
                              <dt> <?= h($row['請求書出力パターン']) ?></dt>
                            </td>
                          <td class="border_bottom_none">
                            <?= h(App\Common\Enum\Food\Seikyu\OnOff::getText($row['承認ﾌﾛｰ'])) ?>
                          </td>
                        </tr>
                      <?php $cnt++; ?>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
            <?php endif; ?>
            <?= $this->AspitFood->formEnd(); ?>
          <?php endif; ?>
        <?php endif; ?>
      </div><!-- <div class="contents_inner"></div> -->
    </div><!-- <div class="contents"> -->
  </div><!-- <div class="tabs"></div> -->
</div>
