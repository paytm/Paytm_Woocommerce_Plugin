<?php
/**
 * PaytmHelper Class
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/PaytmConstants.php';
if(!class_exists('PaytmHelper')) :
    class PaytmHelper 
    {
        /* 
         * Include timestamp with order id 
         */
        public static function getPaytmOrderId($order_id)
        {
            if($order_id && PaytmConstants::APPEND_TIMESTAMP) {
                return PaytmConstants::ORDER_PREFIX.$order_id . 'PPSL' . date("YmdHis");
            } else {
                return PaytmConstants::ORDER_PREFIX.$order_id;
        }
    }
        /**
         * Exclude timestamp with order id
         */
        public static function getOrderId($order_id)
        {
            $timestamp = PaytmConstants::APPEND_TIMESTAMP;
            if ($timestamp) {
                $pos = strrpos($order_id, 'PPSL');
                // Orders started before the PPSL separator still use "_" before the timestamp.
                if ($pos === false) {
                    $pos = strrpos($order_id, '_');
                }
                if ($pos !== false) {
                    $order_id = substr($order_id, 0, $pos);
                }
            }
            $orderPrefix = PaytmConstants::ORDER_PREFIX;
            if (substr($order_id, 0, strlen($orderPrefix)) == $orderPrefix) {
                $order_id = substr($order_id, strlen(PaytmConstants::ORDER_PREFIX));
            } 
            return $order_id;
        }
        /**
         * Implements getPaytmURL() with params $url and $isProduction.
         */
        public static function getPaytmURL($url = false, $isProduction = 0)
        {
            if (!$url) return false; 
            if ($isProduction == 1) {
                return PaytmConstants::PRODUCTION_HOST . $url;
            } else {
                return PaytmConstants::STAGING_HOST . $url;
            }
        }
        /**
         * Exclude timestamp with order id pass Environment param
         */
        public static function getTransactionStatusURL($isProduction = 0) 
        {
            if ($isProduction == 1) {
                return PaytmConstants::TRANSACTION_STATUS_URL_PRODUCTION;
            } else {
                return PaytmConstants::TRANSACTION_STATUS_URL_STAGING;
            }
        }
        /**
        * Check and test cURL is working or able to communicate properly with paytm
        */
        public static function validateCurl($transaction_status_url = '')
        {
            if (!empty($transaction_status_url) && function_exists("curl_init")) {
                $ch = curl_init(trim($transaction_status_url));
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true); 
                curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
                curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2); 

                $res = curl_exec($ch);
                curl_close($ch);
                return $res !== false;
            }
            return false;
        }

        public static function getcURLversion()
        {
            if (function_exists('curl_version')) {
                $curl_version = curl_version();
                if (!empty($curl_version['version'])) {
                    return $curl_version['version'];
                }
            }
            return false;
        }

        /* public static function executecUrlOld($apiURL, $requestParamList) //not in use
        {
            $jsonResponse = wp_remote_post(
                $apiURL, array(
                'headers'     => array("Content-Type"=> "application/json"),
                'body'        => json_encode($requestParamList, JSON_UNESCAPED_SLASHES),
                ) 
            );

            //$response_code = wp_remote_retrieve_response_code( $jsonResponse );
            $response_body = wp_remote_retrieve_body($jsonResponse);
            $responseParamList = json_decode($response_body, true);
            $responseParamList['request'] = $requestParamList;
            return $responseParamList;
        }*/

        public static function executecUrl($apiURL, $requestParamList, $method ='POST', $extraHeaders = array()){
            $headers = array("Content-Type"=> "application/json");
            if (!empty($extraHeaders)) {
                $headers = array_merge($headers, $extraHeaders);
            }                
            $args = array(
                'headers' => $headers,
                'body'      => json_encode($requestParamList, JSON_UNESCAPED_SLASHES),
                'method'    => $method,
                'sslverify' => true
            );

            $result =  wp_remote_request( $apiURL, $args );
            $response_body = wp_remote_retrieve_body($result);
            return $responseParamList['request'] = json_decode($response_body, true);
        }

        public static function executecUrlTxnStatus($apiURL, $requestParamList, $method ='POST', $extraHeaders = array()){
            $headers = array("Content-Type"=> "application/json");
            if (!empty($extraHeaders)) {
                $headers = array_merge($headers, $extraHeaders);
            }
            $args = array(
                'headers' => $headers,
                'body'      => json_encode($requestParamList, JSON_UNESCAPED_SLASHES),
                'method'    => $method,
                'sslverify' => true
            );

            $result =  wp_remote_request( $apiURL, $args );
            $response_body = wp_remote_retrieve_body($result);
            $response = json_decode($response_body, true);
            return self::mapTxnStatusResponse($response);
        }

        private static function mapTxnStatusResponse($response)
        {
            if (!is_array($response)) {
                return $response;
            }
            if (empty($response['body']) || !is_array($response['body'])) {
                return $response;
            }

            $body = $response['body'];
            $resultInfo = (isset($body['resultInfo']) && is_array($body['resultInfo'])) ? $body['resultInfo'] : array();
            $mapped = array();

            if (isset($resultInfo['resultStatus'])) {
                $mapped['STATUS'] = $resultInfo['resultStatus'];
            }
            if (isset($resultInfo['resultCode'])) {
                $mapped['RESPCODE'] = $resultInfo['resultCode'];
            }
            if (isset($resultInfo['resultMsg'])) {
                $mapped['RESPMSG'] = $resultInfo['resultMsg'];
            }

            $fields = array(
                'chargeAmount'    => 'chargeAmount',
                'txnId'           => 'TXNID',
                'bankTxnId'       => 'BANKTXNID',
                'orderId'         => 'ORDERID',
                'txnAmount'       => 'TXNAMOUNT',
                'txnType'         => 'TXNTYPE',
                'gatewayName'     => 'GATEWAYNAME',
                'bankName'        => 'BANKNAME',
                'mid'             => 'MID',
                'paymentMode'     => 'PAYMENTMODE',
                'refundAmt'       => 'REFUNDAMT',
                'txnDate'         => 'TXNDATE',
                'cardIndexNo'     => 'cardIndexNo',
                'bin'             => 'BIN',
                'BIN'             => 'BIN',
                'lastFourDigit'   => 'LASTFOURDIGITS',
                'lastFourDigits'  => 'LASTFOURDIGITS',
                'LASTFOURDIGITS'  => 'LASTFOURDIGITS',
                'rrnCode'         => 'RRNCODE',
                'RRNCODE'         => 'RRNCODE',
                'cardScheme'      => 'CARD_SCHEME',
                'CARD_SCHEME'     => 'CARD_SCHEME',
            );

            foreach ($fields as $from => $to) {
                if (array_key_exists($from, $body) && $body[$from] !== null && $body[$from] !== '') {
                    $mapped[$to] = $body[$from];
                }
            }

            return $mapped;
        }

    }
endif;
?>