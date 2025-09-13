<?php
namespace DQ\Providers;
use WP_Error;

class CloverProvider implements ProviderInterface {
    protected $privateToken, $publicToken, $recMerchantId, $recBase, $ecomBase, $currency;

    public function __construct(array $cfg){
        $this->privateToken   = $cfg['private_token'] ?? '';
        $this->publicToken    = $cfg['public_token'] ?? '';
        $this->recMerchantId  = $cfg['rec_merchant_id'] ?? '';
        $this->recBase        = rtrim($cfg['rec_base'] ?? '', '/');
        $this->ecomBase       = rtrim($cfg['ecom_base'] ?? '', '/');
        $this->currency       = $cfg['currency'] ?? 'USD';
    }

    protected function req(string $method, string $base, string $path, $body=null, array $extraHeaders=[]){
        $url = $base . $path;
        $headers = array_merge([
            'Authorization'        => 'Bearer ' . $this->privateToken,
            'Content-Type'         => 'application/json',
            'X-Clover-Merchant-Id' => $this->recMerchantId,
        ], $extraHeaders);

        $args = ['method'=>$method,'headers'=>$headers,'timeout'=>25];
        if (!is_null($body)) $args['body'] = wp_json_encode($body);
        $resp = wp_remote_request($url,$args);
        if (is_wp_error($resp)) return $resp;
        $code = wp_remote_retrieve_response_code($resp);
        $data = json_decode(wp_remote_retrieve_body($resp), true);
        return ($code>=200 && $code<300) ? $data : new WP_Error('clover_http', wp_json_encode(['code'=>$code,'body'=>$data]), ['status'=>$code]);
    }

    public function createPlan(string $planKey,int $amountCents,string $interval,int $intervalCount,string $currency='USD'): array{
        $optKey = 'dq_clover_plan_' . sanitize_key($planKey);
        if ($id = get_option($optKey)) return ['id'=>$id];
        $data = $this->req('POST',$this->recBase,'/recurring/v1/plans',[
            'name'          => 'Plan ' . $planKey,
            'amount'        => $amountCents,
            'currency'      => $currency,
            'interval'      => $interval,      // DAY|WEEK|MONTH|YEAR
            'intervalCount' => (int)$intervalCount,
        ]);
        if (is_wp_error($data)) return ['error'=>$data->get_error_message()];
        update_option($optKey, $data['id']);
        return $data;
    }

    public function createCustomerWithSource(int $wpUserId, string $token): array{
        $u = get_userdata($wpUserId);
        $payload = [
            'email'     => $u ? $u->user_email : '',
            'firstName' => $u && $u->first_name ? $u->first_name : ($u?$u->user_login:'WPUser'),
            'lastName'  => $u && $u->last_name ? $u->last_name : '',
            'source'    => $token, // clv_xxx token from Clover iFrame
        ];
        $data = $this->req('POST',$this->ecomBase,'/v1/customers',$payload);
        if (is_wp_error($data)) return ['error'=>$data->get_error_message()];

        update_user_meta($wpUserId,'clover_customer_id',$data['id']);
        if (isset($data['sources']['data'][0])) {
            update_user_meta($wpUserId,'clover_default_source_id',$data['sources']['data'][0]);
        }
        return $data;
    }

    public function createSubscription(string $planId,string $customerId,array $opts=[]): array{
        $body = [
            'collectionMethod' => 'CHARGE_AUTOMATICALLY',
            'customerId'       => $customerId,
        ];
        if (!empty($opts['paymentSourceId'])) $body['paymentSourceId'] = $opts['paymentSourceId'];
        if (!empty($opts['startDate']))       $body['startDate']       = $opts['startDate'];
        $data = $this->req('POST',$this->recBase,"/recurring/v1/plans/{$planId}/subscriptions",$body);
        if (is_wp_error($data)) return ['error'=>$data->get_error_message()];
        return $data;
    }

    public function cancelSubscription(string $subscriptionId): array{
        $data = $this->req('POST',$this->recBase,"/recurring/v1/subscriptions/{$subscriptionId}/cancel",null);
        if (is_wp_error($data)) return ['error'=>$data->get_error_message()];
        return $data;
    }

    public function listSubscriptionPayments(string $subscriptionId): array{
        $data = $this->req('GET',$this->recBase,"/recurring/v1/subscriptions/{$subscriptionId}/payments",null);
        if (is_wp_error($data)) return ['error'=>$data->get_error_message()];
        return $data;
    }

    public function parseWebhook(array $payload,array $headers=[]): array{
        // normalize minimal fields (adjust when you enable Clover webhooks)
        $type = $payload['type'] ?? '';
        $out = ['type'=>$type];
        if (!empty($payload['data']['id']))            $out['subscription_id']  = $payload['data']['id'];
        if (!empty($payload['data']['status']))        $out['status']           = $payload['data']['status'];
        if (!empty($payload['data']['last_payment_id'])) $out['last_payment_id'] = $payload['data']['last_payment_id'];
        return $out;
    }
}
