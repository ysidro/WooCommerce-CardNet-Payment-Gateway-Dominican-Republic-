<?php


/*
 * Plugin Name: WooCommerce CardNet Payment Gateway (Dominican Republic)
 * Plugin URI: #
 * Description: Take credit card payments on your store.
 * Author: Ysidro Almonte
 * Author URI: #
 * Version: 1.0.1
 *

 /*
 * This action hook registers our PHP class as a WooCommerce payment gateway
 */
add_filter('woocommerce_payment_gateways', 'carnet_add_gateway_class');
function carnet_add_gateway_class($gateways)
{
    $gateways[] = 'WC_Carnet_Gateway'; // your class name is here
    return $gateways;
}

/*
 * The class itself, please note that it is inside plugins_loaded action hook
 */
add_action('plugins_loaded', 'carnet_init_gateway_class');
function carnet_init_gateway_class()
{

    class WC_Carnet_Gateway extends WC_Payment_Gateway
    {

        /**
         * Class constructor, more about it in Step 3
         */
        public function __construct()
        {

            $this->id = 'carnet'; // payment gateway plugin ID
            $this->icon = ''; // URL of the icon that will be displayed on checkout page near your gateway name
            $this->has_fields = true; // in case you need a custom credit card form
            $this->method_title = 'Carnet Gateway';
            $this->method_description = 'Description of Carnet payment gateway'; // will be displayed on the options page

            // gateways can support subscriptions, refunds, saved payment methods,
            // but in this tutorial we begin with simple payments
            $this->supports = array(
                'products'
            );

            // Method with all the options fields
            $this->init_form_fields();

            // Load the settings.
            $this->init_settings();
            $this->title = $this->get_option('title');
            $this->description = $this->get_option('description');
            $this->enabled = $this->get_option('enabled');
            $this->testmode = 'yes' === $this->get_option('testmode');
            $this->private_key = $this->testmode ? $this->get_option('test_private_key') : $this->get_option('private_key');
            $this->publishable_key = $this->testmode ? $this->get_option('test_publishable_key') : $this->get_option('publishable_key');
            $this->url_gateway = $this->testmode ? "https://lab.cardnet.com.do/" : "https://servicios.cardnet.com.do/";
            // This action hook saves the settings
            add_action('woocommerce_update_options_payment_gateways_' . $this->id, array($this, 'process_admin_options'));

            // We need custom JavaScript to obtain a token
            add_action('wp_enqueue_scripts', array($this, 'payment_scripts'));

            // You can also register a webhook here
            // add_action( 'woocommerce_api_{webhook name}', array( $this, 'webhook' ) );
        }

        /**
         * Plugin options, we deal with it in Step 3 too
         */
        public function init_form_fields()
        {

            $this->form_fields = array(
                'enabled' => array(
                    'title'       => 'Enable/Disable',
                    'label'       => 'Enable Carnet Gateway',
                    'type'        => 'checkbox',
                    'description' => '',
                    'default'     => 'no'
                ),
                'title' => array(
                    'title'       => 'Title',
                    'type'        => 'text',
                    'description' => 'This controls the title which the user sees during checkout.',
                    'default'     => 'Credit Card',
                    'desc_tip'    => true,
                ),
                'description' => array(
                    'title'       => 'Description',
                    'type'        => 'textarea',
                    'description' => 'This controls the description which the user sees during checkout.',
                    'default'     => 'Pay with your credit card via our super-cool payment gateway.',
                ),
                'testmode' => array(
                    'title'       => 'Test mode',
                    'label'       => 'Enable Test Mode',
                    'type'        => 'checkbox',
                    'description' => 'Place the payment gateway in test mode using test API keys.',
                    'default'     => 'yes',
                    'desc_tip'    => true,
                ),
                'test_publishable_key' => array(
                    'title'       => 'Test Publishable Key',
                    'type'        => 'text'
                ),
                'test_private_key' => array(
                    'title'       => 'Test Private Key',
                    'type'        => 'password',
                ),
                'publishable_key' => array(
                    'title'       => 'Live Publishable Key',
                    'type'        => 'text'
                ),
                'private_key' => array(
                    'title'       => 'Live Private Key',
                    'type'        => 'password'
                )
            );
        }

        /**
         * You will need it if you want your custom credit card form, Step 4 is about it
         */
        public function payment_fields()
        {
            global $woocommerce;


            // ok, let's display some description before the payment form
            if ($this->description) {
                // you can instructions for test mode, I mean test card numbers etc.
                if ($this->testmode) {
                    $this->description .= ' TEST MODE ENABLED. In test mode, you can use the card numbers listed in <a href="#" target="_blank" rel="noopener noreferrer">documentation</a>.';
                    $this->description  = trim($this->description);
                }
                // display the description with <p> tags etc.
                echo wpautop(wp_kses_post($this->description));
            }

            echo $woocommerce->cart->total_tax;

            // I will echo() the form, but you can close PHP tags and print it directly in HTML
            echo '<fieldset id="wc-' . esc_attr($this->id) . '-cc-form" class="wc-credit-card-form wc-payment-form" style="background:transparent;">';

            // Add this action hook if you want your custom payment gateway to support it
            do_action('woocommerce_credit_card_form_start', $this->id);

            $code = ' 
                var checkout_form = $( "form.woocommerce-checkout" );
                checkout_form.attr({"id":"form_1"});
                document.getElementById("btnCheckout").addEventListener("click", function () {
                PWCheckout.Bind("tokenCreated", OnTokenReceived);
                PWCheckout.SetProperties({
                    "name": "CardNet",
                    "email": "",
                    "image": "https://www.cardnet.com.do/capp/images/logo_nuevo_x_2.png",
                    "button_label": "Pagar #monto#",
                    "description": "Consorcio de Tarjetas Dominicanas",
                    "currency": "$DOP",
                    "lang": "ESP",
                    "form_id": "form_1",
                    "amount": "' . $woocommerce->cart->total . '",
                    "checkout_card": 1,
                    "autoSubmit": "false",
                    "empty": "false"
                });
    
    
                function OnTokenReceived(token) {
                  
                   jQuery("input[name=PWToken]").val(token.TokenId);

                   var checkout_form = $( "form.woocommerce-checkout" );
                   checkout_form.submit();
                }
            });
    
            PWCheckout.AddActionButton("btnCheckout");';

            if (version_compare(WOOCOMMERCE_VERSION, '2.1', '>=')) {
                wc_enqueue_js($code);
            } else {
                $woocommerce->add_inline_js($code);
            }
            echo '<input name="PWToken" type="hidden" id="PWToken" />';
        }

        /*
		 * Custom CSS and JS, in most cases required only when you decided to go with a custom credit card form
		 */
        public function payment_scripts()
        {

            if (!is_cart() && !is_checkout() && !isset($_GET['pay_for_order'])) {
                return;
            }

            // if our payment gateway is disabled, we do not have to enqueue JS too
            if ('no' === $this->enabled) {
                return;
            }

            // no reason to enqueue JavaScript if API keys are not set
            if (empty($this->private_key) || empty($this->publishable_key)) {
                return;
            }

            // do not work with card detailes without SSL unless your website is in a test mode
            if (!$this->testmode && !is_ssl()) {
                return;
            }

            // let's suppose it is our payment processor JavaScript that allows to obtain a token
            wp_enqueue_script('cardnet_js',  $this->url_gateway . 'servicios/tokens/v1/Scripts/PWCheckout.js?key=' . $this->publishable_key);
         
            // and this is our custom JS in your plugin directory that works with token.js
            // wp_register_script('woocommerce_carnet', plugins_url('/js/wc_carnet_payment.js', __FILE__), array('jquery', 'cardnet_js'));

            // in most payment processors you have to use PUBLIC KEY to obtain a token
            wp_localize_script('woocommerce_carnet', 'carnet_params', array(
                'publishableKey' => $this->publishable_key
            ));

            wp_enqueue_script('woocommerce_carnet');
        }

        /*
 		 * Fields validation, more in Step 5
		 */
        public function validate_fields()
        {

            if (empty($_POST['PWToken'])) {
                wc_add_notice('No hemos podido procesar tu pedido, intentalo más tarde!', 'error');
                return false;
            }

            return true;
        }

        /*
		 * We're processing the payments here, everything about it is in Step 5
		 */
        public function process_payment($order_id)
        {

            global $woocommerce;
            $order = wc_get_order($order_id);
            // we need it to get any order detailes
            //$order = wc_get_order($order_id);
            $PWToken = sanitize_text_field($_POST['PWToken']);


            $args = array(
                "TrxToken" => $PWToken, // PWtoken 
                "Order" => $order_id, // id de la orden
                "Amount" =>  str_replace('.', '', $woocommerce->cart->total), // total en carrito
                "Tip" =>  000,
                "Currency" => "DOP",
                "Capture" => true,
                "CustomerIP" => "",
                "DataDo" => array("Tax" => $woocommerce->cart->total_tax, "Invoice" => $order_id)


            );


            // PostCustomer function para procesar pago
            $response = $this->Purchase($args);

            if (!empty($response->Errors)) {

                wc_add_notice('No hemos podido completar la transacción, intentalo más tarde!', 'error');
                return false;
            }

            // it could be different depending on your payment processor
            if ($response->Response->Transaction->Status == 'Approved') {

                // we received the payment
                $order->payment_complete();
                $order->reduce_order_stock();

                // some notes to customer (replace true with false to make it private)
                $order->add_order_note('Tu Orden ha sido completada con exito! Gracias!', true);

                // Empty cart
                $woocommerce->cart->empty_cart();

                // Redirect to the thank you page
                return array(
                    'result' => 'success',
                    'redirect' => $this->get_return_url($order)
                );
            } else  if($response->Response->Transaction->Status == "Rejected"){
                wc_add_notice('La transacción no ha podido ser autorizada, favor validar los datos he intentar de nuevo.', 'error');
                wc_get_logger();
                return;
            }else{
                wc_add_notice('La transacción no ha podido ser autorizada.', 'error');
                wc_get_logger();
                return;
            }


            return;
        }

        /*
		 * In case you need a webhook, like PayPal IPN etc
		 */
        public function webhook()
        {

            $order = wc_get_order($_GET['id']);
            $order->payment_complete();
            $order->reduce_order_stock();

            update_option('webhook_debug', $_GET);
        }

        // Obtener un usuario
        private function GetCustomer($id)
        {
            $curl = curl_init();
            // Customer 1018
            curl_setopt_array($curl, array(
                CURLOPT_URL =>  $this->url_gateway . "servicios/tokens/v1/api/Customer/" . $id,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_ENCODING => "",
                CURLOPT_MAXREDIRS => 10,
                CURLOPT_TIMEOUT => 0,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                CURLOPT_CUSTOMREQUEST => "GET",
                CURLOPT_HTTPHEADER => array(
                    "Content-Type: application/json",
                    "Authorization: Basic " . $this->private_key
                ),
            ));

            $response = curl_exec($curl);

            curl_close($curl);
            return $response;
        }

        private function PostCustomer($arry_user)
        {
            $curl = curl_init();


            curl_setopt_array($curl, array(
                CURLOPT_URL =>  $this->url_gateway . "servicios/tokens/v1/api/Customer",
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_ENCODING => "",
                CURLOPT_MAXREDIRS => 10,
                CURLOPT_TIMEOUT => 0,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                CURLOPT_CUSTOMREQUEST => "POST",
                CURLOPT_POSTFIELDS => json_encode($arry_user),
                CURLOPT_HTTPHEADER => array(
                    "Content-Type: application/json",
                    "Authorization: Basic " . $this->private_key
                ),
            ));

            $response = curl_exec($curl);

            curl_close($curl);
            return json_decode($response);
        }

        private function Purchase($arg)
        {
            $curl = curl_init();

            curl_setopt_array($curl, array(
                CURLOPT_URL =>  $this->url_gateway . "servicios/tokens/v1/api/Purchase",
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_ENCODING => "",
                CURLOPT_MAXREDIRS => 10,
                CURLOPT_TIMEOUT => 0,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                CURLOPT_CUSTOMREQUEST => "POST",
                CURLOPT_POSTFIELDS => json_encode($arg), // Paso los paremetros para efectura el pago
                CURLOPT_HTTPHEADER => array(
                    "Content-Type: application/json",
                    "Authorization: Basic " . $this->private_key
                ),
            ));

            $response = curl_exec($curl);

            curl_close($curl);
            return json_decode($response);
        }
    }
}


add_action('woocommerce_review_order_before_submit', "hidden_start", 20);
add_action('woocommerce_review_order_after_submit', "hidden_end", 20);

function hidden_start()
{
    echo "<div style='display:none'>";
}
function hidden_end()
{
    echo "</div>";
}
add_action('woocommerce_after_checkout_form', "add_carnet_form", 20);

function add_carnet_form()
{
    echo '<form><input value="Realizar el pedido"  class="button alt" type="button" id="btnCheckout" /></form>';
}
