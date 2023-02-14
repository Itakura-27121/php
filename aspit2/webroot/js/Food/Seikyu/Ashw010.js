//**********************************************************************
// 買掛締状況一覧に遷移
//**********************************************************************
function move_Ashw012(strTargetDate, strTourokuDateSt, strTourokuDateEd) {

    if( strTargetDate != null ){
        $(gotoAshw012Form.txt_ShimeTsuki).val(strTargetDate);   // 対象年月
    }

    // 登録開始日
    if( strTourokuDateSt != null ){
        $(gotoAshw012Form.txt_TourokuDateSt).val(strTourokuDateSt);
    }

    // 登録終了日
    if( strTourokuDateEd != null ){
        $(gotoAshw012Form.txt_TourokuDateEd).val(strTourokuDateEd);
    }

    $(gotoAshw012Form.sel_HakkoSaki).val('0');          // 発行先
    $(gotoAshw012Form.sel_ShimeSt).val('-1');           // 締状況
    $(gotoAshw012Form.sel_InportSt).val('99');          // 取込ステータス
    $(gotoAshw012Form.sel_ErrorCheckFlgSt).val('0');    // エラーフラグ確認
    $(gotoAshw012Form.now_page).val('1');               // ページ番号
    $(gotoAshw012Form.sel_DispNum).val('1');            // 表示件数

    gotoAshw012Form.submit();
};

//**********************************************************************
// 外部請求取込一覧に遷移
//**********************************************************************
function move_Ashw014() {

    $(gotoAshw014Form.sel_InportSt).val('99');          // 取込ステータス
    $(gotoAshw014Form.sel_ErrorCheckFlgSt).val('0');    // エラーフラグ確認
    $(gotoAshw014Form.now_page).val('1');               // ページ番号
    $(gotoAshw014Form.sel_DispNum).val('1');            // 表示件数

    gotoAshw014Form.submit();
};

//**********************************************************************
// 請求書一覧(発行)に遷移
//**********************************************************************
function move_Ashw017(strHakkouStatus, strUketoriStatus, strSyouninUserName, strTourokuDateSt, strTourokuDateEd, strKoukaiDateSt, strKoukaiDateEd, bolSyoninRoute) {

    var objForm = document.getElementById('gotoAshw017Form');
    var objInput;
    var intCnt;

    // 発行側ステータス
    if( strHakkouStatus != null ){
        var arrHakkouStatus = strHakkouStatus.split(',');

        intCnt = 0;
        for( var i=0; i<arrHakkouStatus.length; i++ ){
            objInput = document.createElement('input');
            objInput.type = 'hidden';
            objInput.name = 'chk_hakko_st['+intCnt+']';
            objInput.value = ''+arrHakkouStatus[i]+'';
            if( objForm ){
                objForm.appendChild(objInput);
            }
            intCnt++;
        }
    }

    // 受取側ステータス
    if( strUketoriStatus != null ){
        console.log(strUketoriStatus)
        objInput = document.createElement('input');
        objInput.type = 'hidden';
        objInput.name = 'chk_uketori_st[]';
        objInput.value = strUketoriStatus;
        objForm.appendChild(objInput);
    }

    // 承認担当者
    if( strSyouninUserName != null && strSyouninUserName != '' ){
        $(objForm.sel_Tanto).val(strSyouninUserName);  // 承認者(自分)
    }

    // 登録開始日
    if( strTourokuDateSt != null ){
        $(objForm.txt_TourokuDateSt).val(strTourokuDateSt);
    }

    // 登録終了日
    if( strTourokuDateEd != null ){
        $(objForm.txt_TourokuDateEd).val(strTourokuDateEd);
    }

    // 公開開始日
    if( strKoukaiDateSt != null ){
        $(objForm.txt_HakkouDateSt).val(strKoukaiDateSt);
    }

    // 公開終了日
    if( strKoukaiDateEd != null ){
        $(objForm.txt_HakkouDateEd).val(strKoukaiDateEd);
    }

    // 承認ルート設定フラグ
    if( bolSyoninRoute ){
        $(objForm.sel_SyoninRoot).val('2');       // 有
    }

    $(objForm.now_page).val('1');       // ページ番号
    $(objForm.sel_DispNum).val('1');    // 表示件数

    objForm.submit();
};
