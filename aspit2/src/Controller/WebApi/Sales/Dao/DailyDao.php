<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\WebApi\Sales\Dao;

//インポート
use App\Common\Dao\ParameterInfoList;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitNoRecordException;
use App\Controller\WebApi\Dao\BaseWebApiDao;

/**
 * WebAPI（日報データ）のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 25.5.26  V2A9-1036 「ASPIT」売上管理システム　データ出力用API公開の件（s-1325） by 吉村
 */
class DailyDao extends BaseWebApiDao
{

    /**
     * 日報データのリスト取得処理。
     *
     * @param array $requestData リクエストデータ
     * @param int   $offset      オフセット（※）
     * @param int   $count       最大取得件数
     * @return array 日報データのリスト
     * @throws AspitDatabaseException データベースエラー時
     */
    public function selectList(array $requestData, int $offset, int $count): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [A_日別売上F].[企業CD] AS company_code
,[M_企業].[企業名称] AS company_name
,[M_店舗].[業態CD] AS business_category_code
,[M_業態].[業態名称] AS business_category_name
,[M_店舗].[地区CD] AS district_code
,[M_地区].[地区名称] AS district_name
,[A_日別売上F].[店舗CD] AS store_code
,CASE WHEN [M_店舗詳細].[自社管理店舗CD] = 0 THEN [A_日別売上F].[店舗CD] ELSE [M_店舗詳細].[自社管理店舗CD] END AS original_store_code
,[M_店舗].[店舗名称] AS store_name
,[A_日別売上F].[売上日] AS sales_date
,[A_日別売上F].[売上年度] AS sales_fiscal_year
,[A_日別売上F].[週CD] AS week_code
,ISNULL([Z_年月日].[曜日区分], 0) AS day_of_week
,ISNULL([Z_年月日].[休日区分], 0) AS holiday_type
,[A_日別売上F].[天候] AS weather
,[A_日別売上F].[総売上] AS total_sales
,[A_日別売上F].[割引件数] AS number_of_discounts
,[A_日別売上F].[割引金額] AS amount_of_discounts
,[A_日別売上F].[値引件数] AS number_of_price_reduction
,[A_日別売上F].[値引金額] AS amount_of_price_reduction
,[A_日別売上F].[販促券件数] AS number_of_promotional_coupons
,[A_日別売上F].[販促券金額] AS amount_of_promotional_coupons
,[A_日別売上F].[ｻｰﾋﾞｽ料] AS service_fee
,[A_日別売上F].[純売上] AS net_sales
,[A_日別売上F].[外税対象売上] AS sales_amount_subject_to_tax_excluded
,[A_日別売上F].[外税対象売上_標準税率分] AS sales_amount_subject_to_tax_excluded_standard
,[A_日別売上F].[外税対象売上_軽減税率分] AS sales_amount_subject_to_tax_excluded_reduced
,[A_日別売上F].[内税対象売上] AS sales_amount_subject_to_tax_included
,[A_日別売上F].[内税対象売上_標準税率分] AS sales_amount_subject_to_tax_included_standard
,[A_日別売上F].[内税対象売上_軽減税率分] AS sales_amount_subject_to_tax_included_reduced
,[A_日別売上F].[非課税対象売上] AS non_taxable_sales
,[A_日別売上F].[消費税] AS consumption_tax_amount
,[A_日別売上F].[消費税_標準税率分] AS consumption_tax_amount_standard
,[A_日別売上F].[消費税_軽減税率分] AS consumption_tax_amount_reduced
,[A_日別売上F].[内税消費税] AS consumption_tax_amount_tax_included
,[A_日別売上F].[内税消費税_標準税率分] AS consumption_tax_amount_tax_included_standard
,[A_日別売上F].[内税消費税_軽減税率分] AS consumption_tax_amount_tax_included_reduced
,[A_日別売上F].[組数] AS number_of_pairs
,[A_日別売上F].[客数] AS number_of_customers
,[A_日別売上F].[現金売上件数] AS number_of_cash_sales
,[A_日別売上F].[現金売上金額] AS amount_of_cash_sales
,[A_日別売上F].[ｸﾚｼﾞｯﾄ売上件数] AS number_of_credit_card_sales
,[A_日別売上F].[ｸﾚｼﾞｯﾄ売上金額] AS amount_of_credit_card_sales
,[A_日別売上F].[金券売上件数] AS number_of_gift_card_sales
,[A_日別売上F].[金券売上金額] AS amount_of_gift_card_sales
,[A_日別売上F].[ｸｰﾎﾟﾝ売上釣銭あり件数] AS number_of_coupon_sales_with_remain
,[A_日別売上F].[ｸｰﾎﾟﾝ売上釣銭あり金額] AS amount_of_coupon_sales_with_remain
,[A_日別売上F].[ｸｰﾎﾟﾝ売上釣銭なし件数] AS number_of_coupon_sales_without_remain
,[A_日別売上F].[ｸｰﾎﾟﾝ売上釣銭なし金額] AS amount_of_coupon_sales_without_remain
,[A_日別売上F].[掛売売上件数] AS number_of_credit_sales
,[A_日別売上F].[掛売売上金額] AS amount_of_credit_sales
,[A_日別売上F].[端数値引件数] AS number_of_fractional_discount
,[A_日別売上F].[端数値引金額] AS amount_of_fractional_discount
,[A_日別売上F].[戻し件数] AS number_of_returns
,[A_日別売上F].[戻し金額] AS amount_of_returns
,[A_日別売上F].[訂正件数] AS number_of_corrections
,[A_日別売上F].[訂正金額] AS amount_of_correction
,[A_日別売上F].[準備金] AS reserves
,[A_日別売上F].[入金件数] AS number_of_deposits
,[A_日別売上F].[入金金額] AS amount_of_deposits
,[A_日別売上F].[出金件数] AS number_of_withdrawals
,[A_日別売上F].[出金金額] AS amount_of_withdrawals
,[A_日別売上F].[返金件数] AS number_of_refunds
,[A_日別売上F].[返金金額] AS amount_of_refunds
,[A_日別売上F].[ﾚｼﾞ残高] AS cash_register_balance
,[A_日別売上F].[銀行入金額] AS amount_of_bank_deposit
,[A_日別売上F].[釣銭回収額] AS amount_of_change_money
,[A_日別売上F].[過不足] AS excess_or_shortage
,[A_日別売上F].[仕入準備金] AS reserves_for_purchase
,[A_日別売上F].[仕入金] AS purchase_money
,[A_日別売上F].[繰越準備金] AS reserves_carried_forward
,[A_日別売上F].[入金後過不足] AS excess_or_shortage_after_deposit
,[A_日別売上F].[金種10000] AS denomination_10000
,[A_日別売上F].[金種5000] AS denomination_5000
,[A_日別売上F].[金種2000] AS denomination_2000
,[A_日別売上F].[金種1000] AS denomination_1000
,[A_日別売上F].[金種500] AS denomination_500
,[A_日別売上F].[金種100] AS denomination_100
,[A_日別売上F].[金種50] AS denomination_50
,[A_日別売上F].[金種10] AS denomination_10
,[A_日別売上F].[金種5] AS denomination_5
,[A_日別売上F].[金種1] AS denomination_1
,ISNULL([A_日別値引明細F].[単品値引回数], 0) AS number_of_discount_per_item
,ISNULL([A_日別値引明細F].[単品値引金額], 0) AS amount_of_discount_per_item
,ISNULL([A_日別値引明細F].[値引1回数], 0) AS discount_count_1
,ISNULL([A_日別値引明細F].[値引1金額], 0) AS discount_amount_1
,ISNULL([A_日別値引明細F].[値引2回数], 0) AS discount_count_2
,ISNULL([A_日別値引明細F].[値引2金額], 0) AS discount_amount_2
,ISNULL([A_日別値引明細F].[値引3回数], 0) AS discount_count_3
,ISNULL([A_日別値引明細F].[値引3金額], 0) AS discount_amount_3
,ISNULL([A_日別値引明細F].[値引4回数], 0) AS discount_count_4
,ISNULL([A_日別値引明細F].[値引4金額], 0) AS discount_amount_4
,ISNULL([A_日別値引明細F].[値引5回数], 0) AS discount_count_5
,ISNULL([A_日別値引明細F].[値引5金額], 0) AS discount_amount_5
,ISNULL([A_日別値引明細F].[値引6回数], 0) AS discount_count_6
,ISNULL([A_日別値引明細F].[値引6金額], 0) AS discount_amount_6
,ISNULL([A_日別値引明細F].[値引7回数], 0) AS discount_count_7
,ISNULL([A_日別値引明細F].[値引7金額], 0) AS discount_amount_7
,ISNULL([A_日別値引明細F].[値引8回数], 0) AS discount_count_8
,ISNULL([A_日別値引明細F].[値引8金額], 0) AS discount_amount_8
,ISNULL([A_日別値引明細F].[値引9回数], 0) AS discount_count_9
,ISNULL([A_日別値引明細F].[値引9金額], 0) AS discount_amount_9
,ISNULL([A_日別値引明細F].[値引10回数], 0) AS discount_count_10
,ISNULL([A_日別値引明細F].[値引10金額], 0) AS discount_amount_10
,ISNULL([A_日別値引明細F].[値引11回数], 0) AS discount_count_11
,ISNULL([A_日別値引明細F].[値引11金額], 0) AS discount_amount_11
,ISNULL([A_日別値引明細F].[値引12回数], 0) AS discount_count_12
,ISNULL([A_日別値引明細F].[値引12金額], 0) AS discount_amount_12
,ISNULL([A_日別値引明細F].[値引13回数], 0) AS discount_count_13
,ISNULL([A_日別値引明細F].[値引13金額], 0) AS discount_amount_13
,ISNULL([A_日別値引明細F].[値引14回数], 0) AS discount_count_14
,ISNULL([A_日別値引明細F].[値引14金額], 0) AS discount_amount_14
,ISNULL([A_日別値引明細F].[値引15回数], 0) AS discount_count_15
,ISNULL([A_日別値引明細F].[値引15金額], 0) AS discount_amount_15
,ISNULL([A_日別値引明細F2].[値引16回数], 0) AS discount_count_16
,ISNULL([A_日別値引明細F2].[値引16金額], 0) AS discount_amount_16
,ISNULL([A_日別値引明細F2].[値引17回数], 0) AS discount_count_17
,ISNULL([A_日別値引明細F2].[値引17金額], 0) AS discount_amount_17
,ISNULL([A_日別値引明細F2].[値引18回数], 0) AS discount_count_18
,ISNULL([A_日別値引明細F2].[値引18金額], 0) AS discount_amount_18
,ISNULL([A_日別値引明細F2].[値引19回数], 0) AS discount_count_19
,ISNULL([A_日別値引明細F2].[値引19金額], 0) AS discount_amount_19
,ISNULL([A_日別値引明細F2].[値引20回数], 0) AS discount_count_20
,ISNULL([A_日別値引明細F2].[値引20金額], 0) AS discount_amount_20
,ISNULL([A_日別値引明細F2].[値引21回数], 0) AS discount_count_21
,ISNULL([A_日別値引明細F2].[値引21金額], 0) AS discount_amount_21
,ISNULL([A_日別値引明細F2].[値引22回数], 0) AS discount_count_22
,ISNULL([A_日別値引明細F2].[値引22金額], 0) AS discount_amount_22
,ISNULL([A_日別値引明細F2].[値引23回数], 0) AS discount_count_23
,ISNULL([A_日別値引明細F2].[値引23金額], 0) AS discount_amount_23
,ISNULL([A_日別値引明細F2].[値引24回数], 0) AS discount_count_24
,ISNULL([A_日別値引明細F2].[値引24金額], 0) AS discount_amount_24
,ISNULL([A_日別値引明細F2].[値引25回数], 0) AS discount_count_25
,ISNULL([A_日別値引明細F2].[値引25金額], 0) AS discount_amount_25
,ISNULL([A_日別値引明細F2].[値引26回数], 0) AS discount_count_26
,ISNULL([A_日別値引明細F2].[値引26金額], 0) AS discount_amount_26
,ISNULL([A_日別値引明細F2].[値引27回数], 0) AS discount_count_27
,ISNULL([A_日別値引明細F2].[値引27金額], 0) AS discount_amount_27
,ISNULL([A_日別値引明細F2].[値引28回数], 0) AS discount_count_28
,ISNULL([A_日別値引明細F2].[値引28金額], 0) AS discount_amount_28
,ISNULL([A_日別値引明細F2].[値引29回数], 0) AS discount_count_29
,ISNULL([A_日別値引明細F2].[値引29金額], 0) AS discount_amount_29
,ISNULL([A_日別値引明細F2].[値引30回数], 0) AS discount_count_30
,ISNULL([A_日別値引明細F2].[値引30金額], 0) AS discount_amount_30
,ISNULL([A_日別値引明細F2].[値引31回数], 0) AS discount_count_31
,ISNULL([A_日別値引明細F2].[値引31金額], 0) AS discount_amount_31
,ISNULL([A_日別値引明細F2].[値引32回数], 0) AS discount_count_32
,ISNULL([A_日別値引明細F2].[値引32金額], 0) AS discount_amount_32
,ISNULL([A_日別値引明細F2].[値引33回数], 0) AS discount_count_33
,ISNULL([A_日別値引明細F2].[値引33金額], 0) AS discount_amount_33
,ISNULL([A_日別値引明細F2].[値引34回数], 0) AS discount_count_34
,ISNULL([A_日別値引明細F2].[値引34金額], 0) AS discount_amount_34
,ISNULL([A_日別値引明細F2].[値引35回数], 0) AS discount_count_35
,ISNULL([A_日別値引明細F2].[値引35金額], 0) AS discount_amount_35
,ISNULL([A_日別値引明細F2].[値引36回数], 0) AS discount_count_36
,ISNULL([A_日別値引明細F2].[値引36金額], 0) AS discount_amount_36
,ISNULL([A_日別値引明細F2].[値引37回数], 0) AS discount_count_37
,ISNULL([A_日別値引明細F2].[値引37金額], 0) AS discount_amount_37
,ISNULL([A_日別値引明細F2].[値引38回数], 0) AS discount_count_38
,ISNULL([A_日別値引明細F2].[値引38金額], 0) AS discount_amount_38
,ISNULL([A_日別値引明細F2].[値引39回数], 0) AS discount_count_39
,ISNULL([A_日別値引明細F2].[値引39金額], 0) AS discount_amount_39
,ISNULL([A_日別値引明細F2].[値引40回数], 0) AS discount_count_40
,ISNULL([A_日別値引明細F2].[値引40金額], 0) AS discount_amount_40
,ISNULL([A_日別値引明細F2].[値引41回数], 0) AS discount_count_41
,ISNULL([A_日別値引明細F2].[値引41金額], 0) AS discount_amount_41
,ISNULL([A_日別値引明細F2].[値引42回数], 0) AS discount_count_42
,ISNULL([A_日別値引明細F2].[値引42金額], 0) AS discount_amount_42
,ISNULL([A_日別値引明細F2].[値引43回数], 0) AS discount_count_43
,ISNULL([A_日別値引明細F2].[値引43金額], 0) AS discount_amount_43
,ISNULL([A_日別値引明細F2].[値引44回数], 0) AS discount_count_44
,ISNULL([A_日別値引明細F2].[値引44金額], 0) AS discount_amount_44
,ISNULL([A_日別値引明細F2].[値引45回数], 0) AS discount_count_45
,ISNULL([A_日別値引明細F2].[値引45金額], 0) AS discount_amount_45
,ISNULL([A_日別値引明細F2].[値引46回数], 0) AS discount_count_46
,ISNULL([A_日別値引明細F2].[値引46金額], 0) AS discount_amount_46
,ISNULL([A_日別値引明細F2].[値引47回数], 0) AS discount_count_47
,ISNULL([A_日別値引明細F2].[値引47金額], 0) AS discount_amount_47
,ISNULL([A_日別値引明細F2].[値引48回数], 0) AS discount_count_48
,ISNULL([A_日別値引明細F2].[値引48金額], 0) AS discount_amount_48
,ISNULL([A_日別値引明細F2].[値引49回数], 0) AS discount_count_49
,ISNULL([A_日別値引明細F2].[値引49金額], 0) AS discount_amount_49
,ISNULL([A_日別値引明細F2].[値引50回数], 0) AS discount_count_50
,ISNULL([A_日別値引明細F2].[値引50金額], 0) AS discount_amount_50
,ISNULL([A_日別値引明細F2].[値引51回数], 0) AS discount_count_51
,ISNULL([A_日別値引明細F2].[値引51金額], 0) AS discount_amount_51
,ISNULL([A_日別値引明細F2].[値引52回数], 0) AS discount_count_52
,ISNULL([A_日別値引明細F2].[値引52金額], 0) AS discount_amount_52
,ISNULL([A_日別値引明細F2].[値引53回数], 0) AS discount_count_53
,ISNULL([A_日別値引明細F2].[値引53金額], 0) AS discount_amount_53
,ISNULL([A_日別値引明細F2].[値引54回数], 0) AS discount_count_54
,ISNULL([A_日別値引明細F2].[値引54金額], 0) AS discount_amount_54
,ISNULL([A_日別値引明細F2].[値引55回数], 0) AS discount_count_55
,ISNULL([A_日別値引明細F2].[値引55金額], 0) AS discount_amount_55
,ISNULL([A_日別値引明細F2].[値引56回数], 0) AS discount_count_56
,ISNULL([A_日別値引明細F2].[値引56金額], 0) AS discount_amount_56
,ISNULL([A_日別値引明細F2].[値引57回数], 0) AS discount_count_57
,ISNULL([A_日別値引明細F2].[値引57金額], 0) AS discount_amount_57
,ISNULL([A_日別値引明細F2].[値引58回数], 0) AS discount_count_58
,ISNULL([A_日別値引明細F2].[値引58金額], 0) AS discount_amount_58
,ISNULL([A_日別値引明細F2].[値引59回数], 0) AS discount_count_59
,ISNULL([A_日別値引明細F2].[値引59金額], 0) AS discount_amount_59
,ISNULL([A_日別値引明細F2].[値引60回数], 0) AS discount_count_60
,ISNULL([A_日別値引明細F2].[値引60金額], 0) AS discount_amount_60
,ISNULL([A_日別値引明細F2].[値引61回数], 0) AS discount_count_61
,ISNULL([A_日別値引明細F2].[値引61金額], 0) AS discount_amount_61
,ISNULL([A_日別値引明細F2].[値引62回数], 0) AS discount_count_62
,ISNULL([A_日別値引明細F2].[値引62金額], 0) AS discount_amount_62
,ISNULL([A_日別値引明細F2].[値引63回数], 0) AS discount_count_63
,ISNULL([A_日別値引明細F2].[値引63金額], 0) AS discount_amount_63
,ISNULL([A_日別値引明細F2].[値引64回数], 0) AS discount_count_64
,ISNULL([A_日別値引明細F2].[値引64金額], 0) AS discount_amount_64
,ISNULL([A_日別値引明細F2].[値引65回数], 0) AS discount_count_65
,ISNULL([A_日別値引明細F2].[値引65金額], 0) AS discount_amount_65
,ISNULL([A_日別値引明細F2].[値引66回数], 0) AS discount_count_66
,ISNULL([A_日別値引明細F2].[値引66金額], 0) AS discount_amount_66
,ISNULL([A_日別値引明細F2].[値引67回数], 0) AS discount_count_67
,ISNULL([A_日別値引明細F2].[値引67金額], 0) AS discount_amount_67
,ISNULL([A_日別値引明細F2].[値引68回数], 0) AS discount_count_68
,ISNULL([A_日別値引明細F2].[値引68金額], 0) AS discount_amount_68
,ISNULL([A_日別値引明細F2].[値引69回数], 0) AS discount_count_69
,ISNULL([A_日別値引明細F2].[値引69金額], 0) AS discount_amount_69
,ISNULL([A_日別値引明細F2].[値引70回数], 0) AS discount_count_70
,ISNULL([A_日別値引明細F2].[値引70金額], 0) AS discount_amount_70
,ISNULL([A_日別値引明細F2].[値引71回数], 0) AS discount_count_71
,ISNULL([A_日別値引明細F2].[値引71金額], 0) AS discount_amount_71
,ISNULL([A_日別値引明細F2].[値引72回数], 0) AS discount_count_72
,ISNULL([A_日別値引明細F2].[値引72金額], 0) AS discount_amount_72
,ISNULL([A_日別値引明細F2].[値引73回数], 0) AS discount_count_73
,ISNULL([A_日別値引明細F2].[値引73金額], 0) AS discount_amount_73
,ISNULL([A_日別値引明細F2].[値引74回数], 0) AS discount_count_74
,ISNULL([A_日別値引明細F2].[値引74金額], 0) AS discount_amount_74
,ISNULL([A_日別値引明細F2].[値引75回数], 0) AS discount_count_75
,ISNULL([A_日別値引明細F2].[値引75金額], 0) AS discount_amount_75
,ISNULL([A_日別値引明細F2].[値引76回数], 0) AS discount_count_76
,ISNULL([A_日別値引明細F2].[値引76金額], 0) AS discount_amount_76
,ISNULL([A_日別値引明細F2].[値引77回数], 0) AS discount_count_77
,ISNULL([A_日別値引明細F2].[値引77金額], 0) AS discount_amount_77
,ISNULL([A_日別値引明細F2].[値引78回数], 0) AS discount_count_78
,ISNULL([A_日別値引明細F2].[値引78金額], 0) AS discount_amount_78
,ISNULL([A_日別値引明細F2].[値引79回数], 0) AS discount_count_79
,ISNULL([A_日別値引明細F2].[値引79金額], 0) AS discount_amount_79
,ISNULL([A_日別値引明細F2].[値引80回数], 0) AS discount_count_80
,ISNULL([A_日別値引明細F2].[値引80金額], 0) AS discount_amount_80
,ISNULL([A_日別値引明細F2].[値引81回数], 0) AS discount_count_81
,ISNULL([A_日別値引明細F2].[値引81金額], 0) AS discount_amount_81
,ISNULL([A_日別値引明細F2].[値引82回数], 0) AS discount_count_82
,ISNULL([A_日別値引明細F2].[値引82金額], 0) AS discount_amount_82
,ISNULL([A_日別値引明細F2].[値引83回数], 0) AS discount_count_83
,ISNULL([A_日別値引明細F2].[値引83金額], 0) AS discount_amount_83
,ISNULL([A_日別値引明細F2].[値引84回数], 0) AS discount_count_84
,ISNULL([A_日別値引明細F2].[値引84金額], 0) AS discount_amount_84
,ISNULL([A_日別値引明細F2].[値引85回数], 0) AS discount_count_85
,ISNULL([A_日別値引明細F2].[値引85金額], 0) AS discount_amount_85
,ISNULL([A_日別値引明細F2].[値引86回数], 0) AS discount_count_86
,ISNULL([A_日別値引明細F2].[値引86金額], 0) AS discount_amount_86
,ISNULL([A_日別値引明細F2].[値引87回数], 0) AS discount_count_87
,ISNULL([A_日別値引明細F2].[値引87金額], 0) AS discount_amount_87
,ISNULL([A_日別値引明細F2].[値引88回数], 0) AS discount_count_88
,ISNULL([A_日別値引明細F2].[値引88金額], 0) AS discount_amount_88
,ISNULL([A_日別値引明細F2].[値引89回数], 0) AS discount_count_89
,ISNULL([A_日別値引明細F2].[値引89金額], 0) AS discount_amount_89
,ISNULL([A_日別値引明細F2].[値引90回数], 0) AS discount_count_90
,ISNULL([A_日別値引明細F2].[値引90金額], 0) AS discount_amount_90
,ISNULL([A_日別値引明細F2].[値引91回数], 0) AS discount_count_91
,ISNULL([A_日別値引明細F2].[値引91金額], 0) AS discount_amount_91
,ISNULL([A_日別売上支払明細F].[計1回数], 0) AS total_payment_count_1
,ISNULL([A_日別売上支払明細F].[計1金額], 0) AS total_payment_amount_1
,ISNULL([A_日別売上支払明細F].[計2回数], 0) AS total_payment_count_2
,ISNULL([A_日別売上支払明細F].[計2金額], 0) AS total_payment_amount_2
,ISNULL([A_日別売上支払明細F].[計3回数], 0) AS total_payment_count_3
,ISNULL([A_日別売上支払明細F].[計3金額], 0) AS total_payment_amount_3
,ISNULL([A_日別売上支払明細F].[計4回数], 0) AS total_payment_count_4
,ISNULL([A_日別売上支払明細F].[計4金額], 0) AS total_payment_amount_4
,ISNULL([A_日別売上支払明細F].[計5回数], 0) AS total_payment_count_5
,ISNULL([A_日別売上支払明細F].[計5金額], 0) AS total_payment_amount_5
,ISNULL([A_日別売上支払明細F].[計6回数], 0) AS total_payment_count_6
,ISNULL([A_日別売上支払明細F].[計6金額], 0) AS total_payment_amount_6
,ISNULL([A_日別売上支払明細F].[計7回数], 0) AS total_payment_count_7
,ISNULL([A_日別売上支払明細F].[計7金額], 0) AS total_payment_amount_7
,ISNULL([A_日別売上支払明細F].[計8回数], 0) AS total_payment_count_8
,ISNULL([A_日別売上支払明細F].[計8金額], 0) AS total_payment_amount_8
,ISNULL([A_日別売上支払明細F].[計9回数], 0) AS total_payment_count_9
,ISNULL([A_日別売上支払明細F].[計9金額], 0) AS total_payment_amount_9
,ISNULL([A_日別売上支払明細F].[計10回数], 0) AS total_payment_count_10
,ISNULL([A_日別売上支払明細F].[計10金額], 0) AS total_payment_amount_10
,ISNULL([A_日別売上支払明細F].[計11回数], 0) AS total_payment_count_11
,ISNULL([A_日別売上支払明細F].[計11金額], 0) AS total_payment_amount_11
,ISNULL([A_日別売上支払明細F].[計12回数], 0) AS total_payment_count_12
,ISNULL([A_日別売上支払明細F].[計12金額], 0) AS total_payment_amount_12
,ISNULL([A_日別売上支払明細F].[計13回数], 0) AS total_payment_count_13
,ISNULL([A_日別売上支払明細F].[計13金額], 0) AS total_payment_amount_13
,ISNULL([A_日別売上支払明細F].[計14回数], 0) AS total_payment_count_14
,ISNULL([A_日別売上支払明細F].[計14金額], 0) AS total_payment_amount_14
,ISNULL([A_日別売上支払明細F].[計15回数], 0) AS total_payment_count_15
,ISNULL([A_日別売上支払明細F].[計15金額], 0) AS total_payment_amount_15
,ISNULL([A_日別売上支払明細F].[計16回数], 0) AS total_payment_count_16
,ISNULL([A_日別売上支払明細F].[計16金額], 0) AS total_payment_amount_16
,ISNULL([A_日別売上支払明細F].[計17回数], 0) AS total_payment_count_17
,ISNULL([A_日別売上支払明細F].[計17金額], 0) AS total_payment_amount_17
,ISNULL([A_日別売上支払明細F].[計18回数], 0) AS total_payment_count_18
,ISNULL([A_日別売上支払明細F].[計18金額], 0) AS total_payment_amount_18
,ISNULL([A_日別売上支払明細F].[計19回数], 0) AS total_payment_count_19
,ISNULL([A_日別売上支払明細F].[計19金額], 0) AS total_payment_amount_19
,ISNULL([A_日別売上支払明細F].[計20回数], 0) AS total_payment_count_20
,ISNULL([A_日別売上支払明細F].[計20金額], 0) AS total_payment_amount_20
,ISNULL([A_日別売上支払明細F].[計21回数], 0) AS total_payment_count_21
,ISNULL([A_日別売上支払明細F].[計21金額], 0) AS total_payment_amount_21
,ISNULL([A_日別売上支払明細F2].[計22回数], 0) AS total_payment_count_22
,ISNULL([A_日別売上支払明細F2].[計22金額], 0) AS total_payment_amount_22
,ISNULL([A_日別売上支払明細F2].[計23回数], 0) AS total_payment_count_23
,ISNULL([A_日別売上支払明細F2].[計23金額], 0) AS total_payment_amount_23
,ISNULL([A_日別売上支払明細F2].[計24回数], 0) AS total_payment_count_24
,ISNULL([A_日別売上支払明細F2].[計24金額], 0) AS total_payment_amount_24
,ISNULL([A_日別売上支払明細F2].[計25回数], 0) AS total_payment_count_25
,ISNULL([A_日別売上支払明細F2].[計25金額], 0) AS total_payment_amount_25
,ISNULL([A_日別売上支払明細F2].[計26回数], 0) AS total_payment_count_26
,ISNULL([A_日別売上支払明細F2].[計26金額], 0) AS total_payment_amount_26
,ISNULL([A_日別売上支払明細F2].[計27回数], 0) AS total_payment_count_27
,ISNULL([A_日別売上支払明細F2].[計27金額], 0) AS total_payment_amount_27
,ISNULL([A_日別売上支払明細F2].[計28回数], 0) AS total_payment_count_28
,ISNULL([A_日別売上支払明細F2].[計28金額], 0) AS total_payment_amount_28
,ISNULL([A_日別売上支払明細F2].[計29回数], 0) AS total_payment_count_29
,ISNULL([A_日別売上支払明細F2].[計29金額], 0) AS total_payment_amount_29
,ISNULL([A_日別売上支払明細F2].[計30回数], 0) AS total_payment_count_30
,ISNULL([A_日別売上支払明細F2].[計30金額], 0) AS total_payment_amount_30
,ISNULL([A_日別売上支払明細F2].[計31回数], 0) AS total_payment_count_31
,ISNULL([A_日別売上支払明細F2].[計31金額], 0) AS total_payment_amount_31
,ISNULL([A_日別売上支払明細F2].[計32回数], 0) AS total_payment_count_32
,ISNULL([A_日別売上支払明細F2].[計32金額], 0) AS total_payment_amount_32
,ISNULL([A_日別売上支払明細F2].[計33回数], 0) AS total_payment_count_33
,ISNULL([A_日別売上支払明細F2].[計33金額], 0) AS total_payment_amount_33
,ISNULL([A_日別売上支払明細F2].[計34回数], 0) AS total_payment_count_34
,ISNULL([A_日別売上支払明細F2].[計34金額], 0) AS total_payment_amount_34
,ISNULL([A_日別売上支払明細F2].[計35回数], 0) AS total_payment_count_35
,ISNULL([A_日別売上支払明細F2].[計35金額], 0) AS total_payment_amount_35
,ISNULL([A_日別売上支払明細F2].[計36回数], 0) AS total_payment_count_36
,ISNULL([A_日別売上支払明細F2].[計36金額], 0) AS total_payment_amount_36
,ISNULL([A_日別売上支払明細F2].[計37回数], 0) AS total_payment_count_37
,ISNULL([A_日別売上支払明細F2].[計37金額], 0) AS total_payment_amount_37
,ISNULL([A_日別売上支払明細F2].[計38回数], 0) AS total_payment_count_38
,ISNULL([A_日別売上支払明細F2].[計38金額], 0) AS total_payment_amount_38
,ISNULL([A_日別売上支払明細F2].[計39回数], 0) AS total_payment_count_39
,ISNULL([A_日別売上支払明細F2].[計39金額], 0) AS total_payment_amount_39
,ISNULL([A_日別売上支払明細F2].[計40回数], 0) AS total_payment_count_40
,ISNULL([A_日別売上支払明細F2].[計40金額], 0) AS total_payment_amount_40
,ISNULL([A_日別売上支払明細F2].[計41回数], 0) AS total_payment_count_41
,ISNULL([A_日別売上支払明細F2].[計41金額], 0) AS total_payment_amount_41
,ISNULL([A_日別売上支払明細F2].[計42回数], 0) AS total_payment_count_42
,ISNULL([A_日別売上支払明細F2].[計42金額], 0) AS total_payment_amount_42
,ISNULL([A_日別売上支払明細F2].[計43回数], 0) AS total_payment_count_43
,ISNULL([A_日別売上支払明細F2].[計43金額], 0) AS total_payment_amount_43
,ISNULL([A_日別売上支払明細F2].[計44回数], 0) AS total_payment_count_44
,ISNULL([A_日別売上支払明細F2].[計44金額], 0) AS total_payment_amount_44
,ISNULL([A_日別売上支払明細F2].[計45回数], 0) AS total_payment_count_45
,ISNULL([A_日別売上支払明細F2].[計45金額], 0) AS total_payment_amount_45
,ISNULL([A_日別売上支払明細F2].[計46回数], 0) AS total_payment_count_46
,ISNULL([A_日別売上支払明細F2].[計46金額], 0) AS total_payment_amount_46
,ISNULL([A_日別売上支払明細F2].[計47回数], 0) AS total_payment_count_47
,ISNULL([A_日別売上支払明細F2].[計47金額], 0) AS total_payment_amount_47
,ISNULL([A_日別売上支払明細F2].[計48回数], 0) AS total_payment_count_48
,ISNULL([A_日別売上支払明細F2].[計48金額], 0) AS total_payment_amount_48
,ISNULL([A_日別売上支払明細F2].[計49回数], 0) AS total_payment_count_49
,ISNULL([A_日別売上支払明細F2].[計49金額], 0) AS total_payment_amount_49
,ISNULL([A_日別売上支払明細F2].[計50回数], 0) AS total_payment_count_50
,ISNULL([A_日別売上支払明細F2].[計50金額], 0) AS total_payment_amount_50
,ISNULL([A_日別売上支払明細F2].[計51回数], 0) AS total_payment_count_51
,ISNULL([A_日別売上支払明細F2].[計51金額], 0) AS total_payment_amount_51
,ISNULL([A_日別売上支払明細F2].[計52回数], 0) AS total_payment_count_52
,ISNULL([A_日別売上支払明細F2].[計52金額], 0) AS total_payment_amount_52
,ISNULL([A_日別売上支払明細F2].[計53回数], 0) AS total_payment_count_53
,ISNULL([A_日別売上支払明細F2].[計53金額], 0) AS total_payment_amount_53
,ISNULL([A_日別売上支払明細F2].[計54回数], 0) AS total_payment_count_54
,ISNULL([A_日別売上支払明細F2].[計54金額], 0) AS total_payment_amount_54
,ISNULL([A_日別売上支払明細F2].[計55回数], 0) AS total_payment_count_55
,ISNULL([A_日別売上支払明細F2].[計55金額], 0) AS total_payment_amount_55
,ISNULL([A_日別売上支払明細F2].[計56回数], 0) AS total_payment_count_56
,ISNULL([A_日別売上支払明細F2].[計56金額], 0) AS total_payment_amount_56
,ISNULL([A_日別売上支払明細F2].[計57回数], 0) AS total_payment_count_57
,ISNULL([A_日別売上支払明細F2].[計57金額], 0) AS total_payment_amount_57
,ISNULL([A_日別売上支払明細F2].[計58回数], 0) AS total_payment_count_58
,ISNULL([A_日別売上支払明細F2].[計58金額], 0) AS total_payment_amount_58
,ISNULL([A_日別売上支払明細F2].[計59回数], 0) AS total_payment_count_59
,ISNULL([A_日別売上支払明細F2].[計59金額], 0) AS total_payment_amount_59
,ISNULL([A_日別売上支払明細F2].[計60回数], 0) AS total_payment_count_60
,ISNULL([A_日別売上支払明細F2].[計60金額], 0) AS total_payment_amount_60
,ISNULL([A_日別売上支払明細F2].[計61回数], 0) AS total_payment_count_61
,ISNULL([A_日別売上支払明細F2].[計61金額], 0) AS total_payment_amount_61
,ISNULL([A_日別売上支払明細F2].[計62回数], 0) AS total_payment_count_62
,ISNULL([A_日別売上支払明細F2].[計62金額], 0) AS total_payment_amount_62
,ISNULL([A_日別売上支払明細F2].[計63回数], 0) AS total_payment_count_63
,ISNULL([A_日別売上支払明細F2].[計63金額], 0) AS total_payment_amount_63
,ISNULL([A_日別売上支払明細F2].[計64回数], 0) AS total_payment_count_64
,ISNULL([A_日別売上支払明細F2].[計64金額], 0) AS total_payment_amount_64
,ISNULL([A_日別売上支払明細F2].[計65回数], 0) AS total_payment_count_65
,ISNULL([A_日別売上支払明細F2].[計65金額], 0) AS total_payment_amount_65
,ISNULL([A_日別売上支払明細F2].[計66回数], 0) AS total_payment_count_66
,ISNULL([A_日別売上支払明細F2].[計66金額], 0) AS total_payment_amount_66
,ISNULL([A_日別売上支払明細F2].[計67回数], 0) AS total_payment_count_67
,ISNULL([A_日別売上支払明細F2].[計67金額], 0) AS total_payment_amount_67
,ISNULL([A_日別売上支払明細F2].[計68回数], 0) AS total_payment_count_68
,ISNULL([A_日別売上支払明細F2].[計68金額], 0) AS total_payment_amount_68
,ISNULL([A_日別売上支払明細F2].[計69回数], 0) AS total_payment_count_69
,ISNULL([A_日別売上支払明細F2].[計69金額], 0) AS total_payment_amount_69
,ISNULL([A_日別売上支払明細F2].[計70回数], 0) AS total_payment_count_70
,ISNULL([A_日別売上支払明細F2].[計70金額], 0) AS total_payment_amount_70
,ISNULL([A_日別売上支払明細F2].[計71回数], 0) AS total_payment_count_71
,ISNULL([A_日別売上支払明細F2].[計71金額], 0) AS total_payment_amount_71
,ISNULL([A_日別売上支払明細F2].[計72回数], 0) AS total_payment_count_72
,ISNULL([A_日別売上支払明細F2].[計72金額], 0) AS total_payment_amount_72
,ISNULL([A_日別売上支払明細F2].[計73回数], 0) AS total_payment_count_73
,ISNULL([A_日別売上支払明細F2].[計73金額], 0) AS total_payment_amount_73
,ISNULL([A_日別売上支払明細F2].[計74回数], 0) AS total_payment_count_74
,ISNULL([A_日別売上支払明細F2].[計74金額], 0) AS total_payment_amount_74
,ISNULL([A_日別売上支払明細F2].[計75回数], 0) AS total_payment_count_75
,ISNULL([A_日別売上支払明細F2].[計75金額], 0) AS total_payment_amount_75
,ISNULL([A_日別売上支払明細F2].[計76回数], 0) AS total_payment_count_76
,ISNULL([A_日別売上支払明細F2].[計76金額], 0) AS total_payment_amount_76
,ISNULL([A_日別売上支払明細F2].[計77回数], 0) AS total_payment_count_77
,ISNULL([A_日別売上支払明細F2].[計77金額], 0) AS total_payment_amount_77
,ISNULL([A_日別売上支払明細F2].[計78回数], 0) AS total_payment_count_78
,ISNULL([A_日別売上支払明細F2].[計78金額], 0) AS total_payment_amount_78
,ISNULL([A_日別売上支払明細F2].[計79回数], 0) AS total_payment_count_79
,ISNULL([A_日別売上支払明細F2].[計79金額], 0) AS total_payment_amount_79
,ISNULL([A_日別売上支払明細F2].[計80回数], 0) AS total_payment_count_80
,ISNULL([A_日別売上支払明細F2].[計80金額], 0) AS total_payment_amount_80
,ISNULL([A_日別売上支払明細F2].[計81回数], 0) AS total_payment_count_81
,ISNULL([A_日別売上支払明細F2].[計81金額], 0) AS total_payment_amount_81
,ISNULL([A_日別売上支払明細F2].[計82回数], 0) AS total_payment_count_82
,ISNULL([A_日別売上支払明細F2].[計82金額], 0) AS total_payment_amount_82
,ISNULL([A_日別売上支払明細F2].[計83回数], 0) AS total_payment_count_83
,ISNULL([A_日別売上支払明細F2].[計83金額], 0) AS total_payment_amount_83
,ISNULL([A_日別売上支払明細F2].[計84回数], 0) AS total_payment_count_84
,ISNULL([A_日別売上支払明細F2].[計84金額], 0) AS total_payment_amount_84
,ISNULL([A_日別売上支払明細F2].[計85回数], 0) AS total_payment_count_85
,ISNULL([A_日別売上支払明細F2].[計85金額], 0) AS total_payment_amount_85
,ISNULL([A_日別売上支払明細F2].[計86回数], 0) AS total_payment_count_86
,ISNULL([A_日別売上支払明細F2].[計86金額], 0) AS total_payment_amount_86
,ISNULL([A_日別売上支払明細F2].[計87回数], 0) AS total_payment_count_87
,ISNULL([A_日別売上支払明細F2].[計87金額], 0) AS total_payment_amount_87
,ISNULL([A_日別売上支払明細F2].[計88回数], 0) AS total_payment_count_88
,ISNULL([A_日別売上支払明細F2].[計88金額], 0) AS total_payment_amount_88
,ISNULL([A_日別売上支払明細F2].[計89回数], 0) AS total_payment_count_89
,ISNULL([A_日別売上支払明細F2].[計89金額], 0) AS total_payment_amount_89
,ISNULL([A_日別売上支払明細F2].[計90回数], 0) AS total_payment_count_90
,ISNULL([A_日別売上支払明細F2].[計90金額], 0) AS total_payment_amount_90
,ISNULL([A_日別売上支払明細F2].[計91回数], 0) AS total_payment_count_91
,ISNULL([A_日別売上支払明細F2].[計91金額], 0) AS total_payment_amount_91
,ISNULL([A_日別売上支払明細F2].[計92回数], 0) AS total_payment_count_92
,ISNULL([A_日別売上支払明細F2].[計92金額], 0) AS total_payment_amount_92
,ISNULL([A_日別売上支払明細F2].[計93回数], 0) AS total_payment_count_93
,ISNULL([A_日別売上支払明細F2].[計93金額], 0) AS total_payment_amount_93
,ISNULL([A_日別売上支払明細F2].[計94回数], 0) AS total_payment_count_94
,ISNULL([A_日別売上支払明細F2].[計94金額], 0) AS total_payment_amount_94
,ISNULL([A_日別売上支払明細F2].[計95回数], 0) AS total_payment_count_95
,ISNULL([A_日別売上支払明細F2].[計95金額], 0) AS total_payment_amount_95
,ISNULL([A_日別売上支払明細F2].[計96回数], 0) AS total_payment_count_96
,ISNULL([A_日別売上支払明細F2].[計96金額], 0) AS total_payment_amount_96
,ISNULL([A_日別売上支払明細F2].[計97回数], 0) AS total_payment_count_97
,ISNULL([A_日別売上支払明細F2].[計97金額], 0) AS total_payment_amount_97
,ISNULL([A_日別売上支払明細F2].[計98回数], 0) AS total_payment_count_98
,ISNULL([A_日別売上支払明細F2].[計98金額], 0) AS total_payment_amount_98
,ISNULL([A_日別売上支払明細F2].[計99回数], 0) AS total_payment_count_99
,ISNULL([A_日別売上支払明細F2].[計99金額], 0) AS total_payment_amount_99
,[A_日別売上F].[総売上] + [A_日別売上F].[消費税] + [A_日別売上F].[値割引税] AS total_sales_tax_included
,[A_日別売上F].[純売上] + [A_日別売上F].[消費税] AS net_sales_tax_included
,[A_日別売上F2].[ﾊﾝﾃﾞｨﾒﾆｭｰ取消件数] AS number_of_handy_menu_cancellations
,[A_日別売上F2].[ﾊﾝﾃﾞｨﾒﾆｭｰ取消金額] AS amount_of_handy_menu_cancellations
,[A_日別売上F].[訂正件数] AS number_of_pos_menu_cancellations
,[A_日別売上F].[訂正金額] AS amount_of_pos_menu_cancellations
,[A_日別売上F2].[会計前一括取消件数] AS number_of_pre_accounting_bulk_cancelations
,[A_日別売上F2].[会計前一括取消金額] AS amount_of_pre_accounting_bulk_cancelations
,[A_日別売上F].[戻し件数] AS number_of_post_accounting_bulk_cancelations
,[A_日別売上F].[戻し金額] AS amount_of_post_accounting_bulk_cancelations
,[A_日別ｺﾒﾝﾄF].[本部ｺﾒﾝﾄ] AS headquarters_comment
,[A_日別ｺﾒﾝﾄF].[店舗ｺﾒﾝﾄ] AS store_comment
,ISNULL([Z_年月日].[休日前区分], 0) AS pre_holiday_type
,[A_日別売上F2].[売上種別１セパレート前客数] AS nec_sales_type_1_number_of_customers_before_seperate
,[A_日別売上F2].[売上種別１セパレート後客数] AS nec_sales_type_1_number_of_customers_after_seperate
,[A_日別売上F2].[売上種別１商品売上計] AS nec_sales_type_1_product_sales_total
,[A_日別売上F2].[売上種別２セパレート前客数] AS nec_sales_type_2_number_of_customers_before_seperate
,[A_日別売上F2].[売上種別２セパレート後客数] AS nec_sales_type_2_number_of_customers_after_seperate
,[A_日別売上F2].[売上種別２商品売上計] AS nec_sales_type_2_product_sales_total
,[A_日別売上F2].[売上種別３セパレート前客数] AS nec_sales_type_3_number_of_customers_before_seperate
,[A_日別売上F2].[売上種別３セパレート後客数] AS nec_sales_type_3_number_of_customers_after_seperate
,[A_日別売上F2].[売上種別３商品売上計] AS nec_sales_type_3_product_sales_total
,[A_日別売上F2].[売上種別４セパレート前客数] AS nec_sales_type_4_number_of_customers_before_seperate
,[A_日別売上F2].[売上種別４セパレート後客数] AS nec_sales_type_4_number_of_customers_after_seperate
,[A_日別売上F2].[売上種別４商品売上計] AS nec_sales_type_4_product_sales_total
,[A_日別売上F2].[売上種別５セパレート前客数] AS nec_sales_type_5_number_of_customers_before_seperate
,[A_日別売上F2].[売上種別５セパレート後客数] AS nec_sales_type_5_number_of_customers_after_seperate
,[A_日別売上F2].[売上種別５商品売上計] AS nec_sales_type_5_product_sales_total
,[A_日別売上F2].[売上種別６セパレート前客数] AS nec_sales_type_6_number_of_customers_before_seperate
,[A_日別売上F2].[売上種別６セパレート後客数] AS nec_sales_type_6_number_of_customers_after_seperate
,[A_日別売上F2].[売上種別６商品売上計] AS nec_sales_type_6_product_sales_total
,ISNULL([A_日別売上F].[金種10000], 0) * 10000
 + ISNULL([A_日別売上F].[金種5000], 0) * 5000
 + ISNULL([A_日別売上F].[金種2000], 0) * 2000
 + ISNULL([A_日別売上F].[金種1000], 0) * 1000
 + ISNULL([A_日別売上F].[金種500], 0) * 500
 + ISNULL([A_日別売上F].[金種100], 0) * 100
 + ISNULL([A_日別売上F].[金種50], 0) * 50
 + ISNULL([A_日別売上F].[金種10], 0) * 10
 + ISNULL([A_日別売上F].[金種5], 0) * 5
 + ISNULL([A_日別売上F].[金種1], 0) AS [金種合計]
,[A_日別売上F2].[店内飲食合計内税抜] AS total_of_eat_in_consumption_tax_included_minus_consumption_tax
,[A_日別売上F2].[店内飲食合計内税込] AS total_of_eat_in_consumption_tax_included
,[A_日別売上F2].[店内飲食外税対象] AS eat_in_tax_excluded
,[A_日別売上F2].[店内飲食内税対象内税抜] AS eat_in_consumption_tax_included_minus_consumption_tax
,[A_日別売上F2].[店内飲食内税対象内税込] AS eat_in_consumption_tax_included
,[A_日別売上F2].[店内飲食非課税対象] AS eat_in_tax_extempt
,[A_日別売上F2].[ﾃｲｸｱｳﾄ合計内税抜] AS total_of_take_out_consumption_tax_included_minus_consumption_tax
,[A_日別売上F2].[ﾃｲｸｱｳﾄ合計内税込] AS tatal_of_take_out_consumption_tax_included
,[A_日別売上F2].[ﾃｲｸｱｳﾄ外税対象] AS take_out_tax_excluded
,[A_日別売上F2].[ﾃｲｸｱｳﾄ内税対象内税抜] AS take_out_consumption_tax_included_minus_consumption_tax
,[A_日別売上F2].[ﾃｲｸｱｳﾄ内税対象内税込] AS take_out_consumption_tax_included
,[A_日別売上F2].[割引券支払合計] AS total_of_discount_coupon_payment
,[A_日別売上F2].[ﾃｲｸｱｳﾄ非課税対象] AS take_out_tax_extempt
,[A_日別売上F2].[店頭売上合計内税抜] AS total_of_in_store_sales_consumption_tax_included_minus_consumption_tax
,[A_日別売上F2].[店頭売上合計内税込] AS total_of_in_store_sales_consumption_tax_included
,[A_日別売上F2].[店頭売上外税対象] AS in_store_sales_tax_excluded
,[A_日別売上F2].[店頭売上内税対象内税抜] AS in_store_sales_consumption_tax_included_minus_consumption_tax
,[A_日別売上F2].[店頭売上内税対象内税込] AS in_store_sales_consumption_tax_included
,[A_日別売上F2].[店頭売上非課税対象] AS in_store_sales_tax_extempt
,[A_日別売上F2].[店内飲食客数] AS number_of_customers_eat_in
,[A_日別売上F2].[ﾃｲｸｱｳﾄ客数] AS number_of_customers_takeout
,[A_日別売上F2].[店内飲食のみ取引客数] AS number_of_customers_eat_only
,[A_日別売上F2].[ﾃｲｸｱｳﾄのみ取引客数] AS number_of_customers_takeout_only
 FROM [A_日別売上F] WITH(NOLOCK)
 INNER JOIN [M_企業] WITH(NOLOCK)
 ON [M_企業].[企業CD] = [A_日別売上F].[企業CD]
 INNER JOIN [M_店舗] WITH(NOLOCK)
 ON [M_店舗].[企業CD] = [A_日別売上F].[企業CD]
 AND [M_店舗].[店舗CD] = [A_日別売上F].[店舗CD]
 INNER JOIN [M_業態] WITH(NOLOCK)
 ON [M_業態].[企業CD] = [M_店舗].[企業CD]
 AND [M_業態].[業態CD] = [M_店舗].[業態CD]
 INNER JOIN [M_地区] WITH(NOLOCK)
 ON [M_地区].[企業CD] = [M_店舗].[企業CD]
 AND [M_地区].[地区CD] = [M_店舗].[地区CD]
 LEFT JOIN [M_店舗詳細] WITH(NOLOCK)
 ON [M_店舗詳細].[企業CD] = [A_日別売上F].[企業CD]
 AND [M_店舗詳細].[店舗CD] = [A_日別売上F].[店舗CD]
 LEFT JOIN [Z_年月日] WITH(NOLOCK)
 ON [Z_年月日].[年月日] = [A_日別売上F].[売上日]
 LEFT JOIN [A_日別売上F2] WITH(NOLOCK)
 ON [A_日別売上F2].[企業CD] = [A_日別売上F].[企業CD]
 AND [A_日別売上F2].[店舗CD] = [A_日別売上F].[店舗CD]
 AND [A_日別売上F2].[売上日] = [A_日別売上F].[売上日]
 LEFT JOIN [A_日別値引明細F] WITH(NOLOCK)
 ON [A_日別値引明細F].[企業CD] = [A_日別売上F].[企業CD]
 AND [A_日別値引明細F].[店舗CD] = [A_日別売上F].[店舗CD]
 AND [A_日別値引明細F].[売上日] = [A_日別売上F].[売上日]
 LEFT JOIN [A_日別値引明細F2] WITH(NOLOCK)
 ON [A_日別値引明細F2].[企業CD] = [A_日別売上F].[企業CD]
 AND [A_日別値引明細F2].[店舗CD] = [A_日別売上F].[店舗CD]
 AND [A_日別値引明細F2].[売上日] = [A_日別売上F].[売上日]
 LEFT JOIN [A_日別売上支払明細F] WITH(NOLOCK)
 ON [A_日別売上支払明細F].[企業CD] = [A_日別売上F].[企業CD]
 AND [A_日別売上支払明細F].[店舗CD] = [A_日別売上F].[店舗CD]
 AND [A_日別売上支払明細F].[売上日] = [A_日別売上F].[売上日]
 LEFT JOIN [A_日別売上支払明細F2] WITH(NOLOCK)
 ON [A_日別売上支払明細F2].[企業CD] = [A_日別売上F].[企業CD]
 AND [A_日別売上支払明細F2].[店舗CD] = [A_日別売上F].[店舗CD]
 AND [A_日別売上支払明細F2].[売上日] = [A_日別売上F].[売上日]
 LEFT JOIN [A_日別ｺﾒﾝﾄF] WITH(NOLOCK)
 ON [A_日別ｺﾒﾝﾄF].[企業CD] = [A_日別売上F].[企業CD]
 AND [A_日別ｺﾒﾝﾄF].[店舗CD] = [A_日別売上F].[店舗CD]
 AND [A_日別ｺﾒﾝﾄF].[売上日] = [A_日別売上F].[売上日]
SQL;
        //パラメータ情報
        $parameterInfoList = new ParameterInfoList();
        //条件リスト
        $conditionList = [];
        //標準絞り込み
        $conditionList[] = $this->getStandardCondition('[A_日別売上F]', 'prefix');
        $this->addStandardConditionParam($parameterInfoList, 'prefix');

        //企業CD絞り込み
        if ($this->notEmpty($requestData['company_code'])) {
            $conditionList[] = '[A_日別売上F].[企業CD] = :companyCode';
            $parameterInfoList->addIntValue('companyCode', $requestData['company_code']);
        }

        //店舗CD絞り込み
        if ($this->notEmpty($requestData['store_code'])) {
            $list = $requestData['store_code'];
            $parameterList = [];
            for ($idx = 0; $idx < count($list); $idx++) {
                $parameter = 'storeCode_' . str_pad((string)$idx, 4, '0', STR_PAD_LEFT);
                $parameterList[] = ':' . $parameter;
                $parameterInfoList->addIntValue($parameter, $list[$idx]);
            }
            $conditionList[] = '[A_日別売上F].[店舗CD] IN (' . implode(',', $parameterList) . ')';
        }

        //企業CD/店舗CD絞り込み
        if ($this->notEmpty($requestData['company_store_code'])) {
            $list = $requestData['company_store_code'];
            $companyStoreList = [];
            for ($idx = 0; $idx < count($list); $idx++) {
                $parameterC = 'companyStoreCodeC_' . str_pad((string)$idx, 4, '0', STR_PAD_LEFT);
                $parameterS = 'companyStoreCodeS_' . str_pad((string)$idx, 4, '0', STR_PAD_LEFT);
                $companyStoreList[] = "([A_日別売上F].[企業CD] = :$parameterC AND [A_日別売上F].[店舗CD] = :$parameterS)";
                $parameterInfoList->addIntValue($parameterC, (int)substr($list[$idx], 0, 8));
                $parameterInfoList->addIntValue($parameterS, (int)substr($list[$idx], 8, 4));
            }
            $conditionList[] = '(' . implode(' OR ', $companyStoreList) . ')';
        }

        //[A_日別売上F].[売上日]の絞り込み
        $dataFrom = '0000/00/00';
        $dataTo = '9999/99/99';
        if ($this->notEmpty($requestData['fiscal_year_from']) ||
            $this->notEmpty($requestData['fiscal_year_to']) ||
            $this->notEmpty($requestData['fiscal_month_from']) ||
            $this->notEmpty($requestData['fiscal_month_to'])) {
            $kigyoCode = $this->getAspitWebApiAccessData()->comCode();
            list($shimeMonth, $shimeDay, $nendoFlag, $getsudoFlag) = $this->selectNendoGetsudoParams($kigyoCode);
            if ($this->notEmpty($requestData['fiscal_year_from'])) {
                $nendoDate = $this->getNendoDateByNendo($requestData['fiscal_year_from'], $shimeMonth, $shimeDay, $nendoFlag, $getsudoFlag);
                if ($dataFrom < $nendoDate['from']) {
                    $dataFrom = $nendoDate['from'];
                }
            }
            if ($this->notEmpty($requestData['fiscal_year_to'])) {
                $nendoDate = $this->getNendoDateByNendo($requestData['fiscal_year_to'], $shimeMonth, $shimeDay, $nendoFlag, $getsudoFlag);
                if ($dataTo > $nendoDate['to']) {
                    $dataTo = $nendoDate['to'];
                }
            }
            if ($this->notEmpty($requestData['fiscal_month_from'])) {
                $getsudoDate = $this->getGetsudoDate($requestData['fiscal_month_from'], $shimeDay, $getsudoFlag);
                if ($dataFrom < $getsudoDate['from']) {
                    $dataFrom = $getsudoDate['from'];
                }
            }
            if ($this->notEmpty($requestData['fiscal_month_to'])) {
                $getsudoDate = $this->getGetsudoDate($requestData['fiscal_month_to'], $shimeDay, $getsudoFlag);
                if ($dataTo > $getsudoDate['to']) {
                    $dataTo = $getsudoDate['to'];
                }
            }
        }
        if ($this->notEmpty($requestData['date_from'])) {
            if ($dataFrom < $requestData['date_from']) {
                $dataFrom = $requestData['date_from'];
            }
        }
        if ($this->notEmpty($requestData['date_to'])) {
            if ($dataTo > $requestData['date_to']) {
                $dataTo = $requestData['date_to'];
            }
        }
        $conditionList[] = '[A_日別売上F].[売上日] BETWEEN :dateFrom AND :dateTo';
        $parameterInfoList->addStrValue('dateFrom', $dataFrom);
        $parameterInfoList->addStrValue('dateTo', $dataTo);

        $sql .= ' WHERE ' . implode(' AND ', $conditionList);
        $sql .= ' ORDER BY [A_日別売上F].[企業CD],[A_日別売上F].[店舗CD],[A_日別売上F].[売上日]';
        $sql .= " OFFSET $offset ROWS";
        $sql .= " FETCH NEXT $count ROWS ONLY";

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        //複数項目取得
        return $stmt->selectArrayData();
    }

    /**
     * 日報データの件数取得処理。
     *
     * @param array $requestData リクエストデータ
     * @return int 日報データの件数
     * @throws AspitDatabaseException データベースエラー時
     */
    public function selectCount(array $requestData): int
    {
        //SQL構築
        $sql = <<<SQL
SELECT COUNT(*) FROM [A_日別売上F] WITH(NOLOCK)
SQL;
        //パラメータ情報
        $parameterInfoList = new ParameterInfoList();
        //条件リスト
        $conditionList = [];
        //標準絞り込み
        $conditionList[] = $this->getStandardCondition('[A_日別売上F]', 'prefix');
        $this->addStandardConditionParam($parameterInfoList, 'prefix');


        //企業CD絞り込み
        if ($this->notEmpty($requestData['company_code'])) {
            $conditionList[] = '[A_日別売上F].[企業CD] = :companyCode';
            $parameterInfoList->addIntValue('companyCode', $requestData['company_code']);
        }

        //店舗CD絞り込み
        if ($this->notEmpty($requestData['store_code'])) {
            $list = $requestData['store_code'];
            $parameterList = [];
            for ($idx = 0; $idx < count($list); $idx++) {
                $parameter = 'storeCode_' . str_pad((string)$idx, 4, '0', STR_PAD_LEFT);
                $parameterList[] = ':' . $parameter;
                $parameterInfoList->addIntValue($parameter, $list[$idx]);
            }
            $conditionList[] = '[A_日別売上F].[店舗CD] IN (' . implode(',', $parameterList) . ')';
        }

        //企業CD/店舗CD絞り込み
        if ($this->notEmpty($requestData['company_store_code'])) {
            $list = $requestData['company_store_code'];
            $companyStoreList = [];
            for ($idx = 0; $idx < count($list); $idx++) {
                $parameterC = 'companyStoreCodeC_' . str_pad((string)$idx, 4, '0', STR_PAD_LEFT);
                $parameterS = 'companyStoreCodeS_' . str_pad((string)$idx, 4, '0', STR_PAD_LEFT);
                $companyStoreList[] = "([A_日別売上F].[企業CD] = :$parameterC AND [A_日別売上F].[店舗CD] = :$parameterS)";
                $parameterInfoList->addIntValue($parameterC, (int)substr($list[$idx], 0, 8));
                $parameterInfoList->addIntValue($parameterS, (int)substr($list[$idx], 8, 4));
            }
            $conditionList[] = '(' . implode(' OR ', $companyStoreList) . ')';
        }

        //[A_日別売上F].[売上日]の絞り込み
        $dataFrom = '0000/00/00';
        $dataTo = '9999/99/99';
        if ($this->notEmpty($requestData['fiscal_year_from']) ||
            $this->notEmpty($requestData['fiscal_year_to']) ||
            $this->notEmpty($requestData['fiscal_month_from']) ||
            $this->notEmpty($requestData['fiscal_month_to'])) {
            $kigyoCode = $this->getAspitWebApiAccessData()->comCode();
            list($shimeMonth, $shimeDay, $nendoFlag, $getsudoFlag) = $this->selectNendoGetsudoParams($kigyoCode);
            if ($this->notEmpty($requestData['fiscal_year_from'])) {
                $nendoDate = $this->getNendoDateByNendo($requestData['fiscal_year_from'], $shimeMonth, $shimeDay, $nendoFlag, $getsudoFlag);
                if ($dataFrom < $nendoDate['from']) {
                    $dataFrom = $nendoDate['from'];
                }
            }
            if ($this->notEmpty($requestData['fiscal_year_to'])) {
                $nendoDate = $this->getNendoDateByNendo($requestData['fiscal_year_to'], $shimeMonth, $shimeDay, $nendoFlag, $getsudoFlag);
                if ($dataTo > $nendoDate['to']) {
                    $dataTo = $nendoDate['to'];
                }
            }
            if ($this->notEmpty($requestData['fiscal_month_from'])) {
                $getsudoDate = $this->getGetsudoDate($requestData['fiscal_month_from'], $shimeDay, $getsudoFlag);
                if ($dataFrom < $getsudoDate['from']) {
                    $dataFrom = $getsudoDate['from'];
                }
            }
            if ($this->notEmpty($requestData['fiscal_month_to'])) {
                $getsudoDate = $this->getGetsudoDate($requestData['fiscal_month_to'], $shimeDay, $getsudoFlag);
                if ($dataTo > $getsudoDate['to']) {
                    $dataTo = $getsudoDate['to'];
                }
            }
        }
        if ($this->notEmpty($requestData['date_from'])) {
            if ($dataFrom < $requestData['date_from']) {
                $dataFrom = $requestData['date_from'];
            }
        }
        if ($this->notEmpty($requestData['date_to'])) {
            if ($dataTo > $requestData['date_to']) {
                $dataTo = $requestData['date_to'];
            }
        }
        $conditionList[] = '[A_日別売上F].[売上日] BETWEEN :dateFrom AND :dateTo';
        $parameterInfoList->addStrValue('dateFrom', $dataFrom);
        $parameterInfoList->addStrValue('dateTo', $dataTo);

        $sql .= ' WHERE ' . implode(' AND ', $conditionList);

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        try {
            //数値型単一項目取得
            return $stmt->selectCaluculateFirst();
        } catch (AspitNoRecordException $e) {
            return 0;
        }
    }
}
