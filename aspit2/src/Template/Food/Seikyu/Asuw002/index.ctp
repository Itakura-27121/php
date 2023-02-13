<script>
  editData = <?= json_encode($objPagingData->data) ?>;
</script>
<?php
// 画面毎のcss、jsはここで指定
$this->append('localCss', $this->Html->css('food/seikyu/width_rate.css',['timestamp' => 'force']));
$this->append('localCss', $this->Html->css('food/seikyu/asuw002.css',['timestamp' => 'force']));
$this->append('localScripts', $this->Html->script('food/seikyu/asuw002.js',['timestamp' => 'force']));
?>
<div class="main_inner">
  <div class="tabs">
    <div class="contents">
        <?php // 相関エラー表示 ?>
        <?php if($blnSeikyusyoKbnNoExist): ?>
          <div class='no_data_message'>
              請求書基本設定が行われていないため、処理は行えません
          </div>
          <div class='btn_area'>
            <ul>
              <li style="justify-content: center;">
                <a href="javascript:void(0);" id="btn_Back" name="sel_Back" class="btn btn_green">戻る</a>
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
          <?php endif; ?>
          <?php // 相関エラー表示 ?>
          <?= $this->AspitFood->formCreate('search_form', ['type' => 'post', 'id' => 'search_form', 'class' => 'search_form']); ?>
          <input type="hidden" name="now_page" id="now_page" value="<?= h($objPagingData->page) ?>">
          <input type="hidden" name="strFormType" id="strFormType" value="">
          <?php // 検索結果があるか、登録フォームデータがあれば検索フォームをたたむ ?>
          <?php if($arrSearchParams['searched'] || !empty($arrDataParams['strFormType'])): ?>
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
              </dd>
              <dt>
                発行側
              </dt>
              <dd class="item1 selbox_relative">
                <div class="w91">
                  <select id="sel_Hakkou" name="sel_Hakkou" class='js_hakkou'>
                    <option value='' data-name=''>&nbsp;</option>
                    <?php foreach($arrKeiyakuList as $key => $item): ?>
                    <option value="<?= h($key) ?>" data-name='<?= h($item) ?>' <?php if($key == $arrSearchParams['sel_Hakkou']) echo "selected" ?>><?= h($key) ?> <?= h($item) ?></option>
                    <?php endforeach; ?>
                  </select>
                  <span class='select_label'></span>
                  <?php if(!empty($arrErrorList['fields']['search']['sel_Hakkou'])): ?>
                  <span class="error_area_item"><?= implode('<br/>', $arrErrorList['fields']['search']['sel_Hakkou']) ?></span>
                  <?php endif; ?>
                </div>
              </dd>
              <dt>
              個別設定登録状態
              <?= $this->AspitSeikyu->setHelpMessage($arrHelpMessageList, "1") ?>
              </dt>
              <dd class="item1 selbox_relative">
                <div class="cp_ipselect cp_sl02 w10">
                  <select id="sel_regist_status" name="sel_regist_status" class='js_regist_status'>
                    <?php foreach($arrRegistStatusList as $key => $item): ?>
                    <option value="<?= h($key) ?>" data-name='<?= h($item) ?>' <?php if($key === $arrSearchParams['sel_regist_status']) echo "selected" ?>><?= h($item) ?></option>
                    <?php endforeach; ?>
                  </select>
                  <span class='select_label'></span>
                  <?php if(!empty($arrErrorList['fields']['search']['sel_regist_status'])): ?>
                  <span class="error_area_item"><?= implode('<br/>', $arrErrorList['fields']['search']['sel_regist_status']) ?></span>
                  <?php endif; ?>
                </div>
              </dd>
            </dl>
          </div>
          <div class="search_btn_area">
            <a href="javascript:search_form_submit();" class="btn btn_green btn_search">検索</a>
            <?php // リクエスト結果を表示時は検索フォームをたたむ ?>
            <?php if($arrSearchParams['searched'] || !empty($arrDataParams['strFormType'])): ?>
            <a href="javascript:void(0);" class="lnk lnk_search_conditions close no_loading">▼詳細条件を表示する</a>
            <?php else: ?>
            <a href="javascript:void(0);" class="lnk lnk_search_conditions open no_loading">▲詳細条件を非表示にする</a>
            <?php endif ?>
          </div>

          <?php //検索結果が無い場合は、表示部中央赤文字「検索データはありませんでした。」を表示 ?>
            <?php if(!count($objPagingData->data)): ?>
              <div class="nodata">検索データはありませんでした。</div>
            <?php else: ?>
              <?php if(!$arrSearchParams['blnFirstDisp']): ?>
                <?php // リクエストがあったら表示 ?>
                <?= $this->AspitSeikyu->viewPageIndex() ?>
                <div class='list_area'>
                <table>
                  <colgroup>
                    <col class='w25'><!-- 発行先 -->
                    <col class='w10'><!-- 承認ﾌﾛｰ -->
                  </colgroup>
                  <thead>
                    <tr>
                      <th>発行側</th>
                      <th>承認ﾌﾛｰ</th>
                      <th></th>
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
                      <td class="border_bottom_none"><?= h($row['名称']) ?></td>
                      <td class="border_bottom_none"><?= h($row['承認ﾌﾛｰ']) ?></td>
                      <td class="border_bottom_none">
                        <?php if (!empty($arrKobetsuKaisouCDList) && array_key_exists($row['階層1CD'], $arrKobetsuKaisouCDList)): ?>
                          <a href="javascript:moveAsuw003(<?= $row['利用者区分']?>, <?= $row['階層1CD']?>, 1 );" class="btn btn_white large">更新</a>
                        <?php endif; ?>
                        <?php if (empty($arrKobetsuKaisouCDList) || !array_key_exists($row['階層1CD'], $arrKobetsuKaisouCDList)): ?>
                          <a href="javascript:moveAsuw003(<?= $row['利用者区分']?>, <?= $row['階層1CD']?>, 0 );" class="btn btn_white large">新規登録</a>
                        <?php endif; ?>
                        </td>
                      </tr>
                      <?php $cnt++; ?>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              <?php endif; ?>
            <?= $this->AspitFood->formEnd(); ?>
          <?php endif; ?>
        <?php endif; ?>
        <?= $this->AspitFood->formCreate(NULL, ['id'  => 'gotoAsuw003Form', 'type' => 'post', 'target' => '',
                                      'url' => $this->Url->build(['controller' => 'asuw003', 'prefix' => 'food/seikyu', '_base' =>false])]); ?>
          <?= $this->AspitFood->hidden('riyousyaKubun', ['val' => ""]); ?>
          <?= $this->AspitFood->hidden('kaisou1CD', ['val' => ""]); ?>
          <?= $this->AspitFood->hidden('mode', ['val' => ""]); ?>
        <?= $this->AspitFood->formEnd(); ?>
        </div>
      </div><!-- <div class="contents_inner"></div> -->
    </div><!-- <div class="contents"> -->
  </div><!-- <div class="tabs"></div> -->
</div>
