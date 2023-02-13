const FILE_ID     = 'fil_upload';

$(function() {
  $(document).ready(function() {
    $('.js_hakkosaki').select2({
      dropdownAutoWidth: true,
      width: '40%',
    });
  });

  //**********************************************************************
  // 条件：発行先select
  //**********************************************************************
  $('.js_hakkosaki').on('select2:select', function (e) {
    const data = e.params.data;
    $(this).parent().find('.select_label').text(data.element.dataset.name);
  });
});
//**********************************************************************
// 検索フォーム送信
//**********************************************************************
function updateFormSubmit() {
  $('#form_type').val('insert');
  $('.update_form').submit();
};

//**********************************************************************
// 前画面に戻る
//**********************************************************************
function pageBack() {
  gotoAshw014Form.submit();
};

//**********************************************************************
// アップロードファイルデータ作成
//**********************************************************************
function setFileObject(objfile, objid) {
  const reader = new FileReader();
  reader.addEventListener('load', event => {
    $('#txt_FileName').val(objfile.name);
    $('#txt_UploadfileBase64').val(event.target.result);
    $('#txt_UploadfileName').val(objfile.name);
    $('#txt_UploadfileSize').val(objfile.size);
    $('#fil_upload').val(null);
  });
  reader.readAsDataURL(objfile);
}

//**********************************************************************
// アップロードファイルイベント
//**********************************************************************
let func;
let funcClass;
if(typeof funcClass === 'undefined') {
  funcClass = function(){
    this.init();
  }
}

funcClass.prototype = {
  init: function () {
  },
  ready: function() {
    func.setDragFile();
  },
  loaded: function() {
  },
  setDragFile: function(){
    let fileArea = document.getElementById('drop_area');
    let fileInput = document.getElementById(FILE_ID);

    fileArea.addEventListener('dragover', function(e){
      e.preventDefault();
      fileArea.classList.add('dragover');
    });

    fileArea.addEventListener('dragleave', function(e){
      e.preventDefault();
      fileArea.classList.remove('dragover');
    });

    fileArea.addEventListener('drop', function(e){
      e.preventDefault();
      fileArea.classList.remove('dragover');
      let files = e.dataTransfer.files;
      fileInput.files = files;

      if(typeof files[0] !== 'undefined') {
        func.setFile(files[0]);
      } else {
        func.removeFile();
      }
    });

    fileInput.addEventListener('change', function(e){
      let file = e.target.files[0];
        if(typeof e.target.files[0] !== 'undefined') {
          func.setFile(file);
        } else {
          func.removeFile();
        }
    }, false);
  },
  setFile: function(file){
    let _upFileWrap = document.getElementById('upfile_area');
    _upFileWrap.className = 'selected';
    setFileObject(file, FILE_ID);
  },
  removeFile: function(){
  }
};

func = new funcClass();

document.addEventListener("DOMContentLoaded", function(e) {
    func.ready();
});

window.addEventListener('load', function(){
    func.loaded();
});
