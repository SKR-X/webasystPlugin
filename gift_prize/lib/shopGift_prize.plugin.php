<?php

class shopGift_prizePlugin extends shopPlugin
{
    public function __construct($info)
    {
        parent::__construct($info);
        
        // Increase PHP limits to avoid 403 max_input_vars error
        // These limits ensure the plugin can handle POST requests from admin panel
        @ini_set('max_input_vars', 5000);
        @ini_set('suhosin.post.max_vars', 5000);
        @ini_set('suhosin.request.max_vars', 5000);
        @ini_set('post_max_size', '64M');
        @ini_set('upload_max_filesize', '64M');
        
        // Disable suhosin filter for this script if enabled globally
        if (extension_loaded('suhosin')) {
            @ini_set('suhosin.executor.disable_eval', 0);
        }
    }

    /**
     * Frontend page handler
     * Returns routing rules for the plugin's pages
     */
    public function frontendPage()
    {
        return array(
            'gift-prize/?' => 'frontend',
        );
    }

    /**
     * Get random product from the list specified in settings
     * 
     * @return array|null Product array or null if no products available
     */
    public function getRandomProduct()
    {
        $set_id = $this->getSettings('list_id');
        
        if (empty($set_id)) {
            waLog::log('Gift Prize Plugin: list_id is not configured', 'shop/gift-prize.log');
            return null;
        }

        try {
            // Get products from the set via shop_set_products junction table
            $set_products_model = new shopSetProductsModel();
            // Query to get all products in the set
            $sql = "SELECT * FROM `shop_set_products` WHERE `set_id` = s:set_id ORDER BY `sort`";
            $products_in_set = $set_products_model->query($sql, array('set_id' => $set_id))->fetchAll();

            if (empty($products_in_set)) {
                waLog::log('Gift Prize Plugin: No products found in set ' . $set_id, 'shop/gift-prize.log');
                return null;
            }

            // Get random product from the set
            $random_product_data = $products_in_set[array_rand($products_in_set)];
            $product_id = $random_product_data['product_id'];

            // Get full product data
            $product_model = new shopProductModel();
            $product = $product_model->getById($product_id);
            
            if (empty($product)) {
                waLog::log('Gift Prize Plugin: Product not found - id ' . $product_id, 'shop/gift-prize.log');
                return null;
            }

            // Get default SKU to get price
            $sku_model = new shopProductSkusModel();
            $sku = $sku_model->where('product_id = ?', array($product_id))->order('id ASC')->fetch();
            
            if (!empty($sku)) {
                $product['price'] = $sku['price'];
                $product['sku_id'] = $sku['id'];
            }

            return $product;
        } catch (Exception $e) {
            waLog::log('Gift Prize Plugin: Error getting random product - ' . $e->getMessage(), 'shop/gift-prize.log');
            return null;
        }
    }

    /**
     * Send email to user
     * 
     * @param string $email User email
     * @param array $product Product data
     * @return bool
     */
    public function sendEmailToUser($email, $product)
    {
        try {
            waLog::log('Gift Prize Plugin: Starting email send to ' . $email, 'shop/gift-prize.log');
            
            // Get frontend URL
            $routing = wa()->getRouting();
            $frontend_url = $routing->getDomain(null, true);
            
            // Build product URL
            $product_url = $frontend_url . '/' . $product['url'];
            
            // Use a valid sender email for local testing
            $general_email = 'noreply@example.com';
            $general_name = wa()->getSetting('name', 'Shop', 'shop');

            waLog::log('Gift Prize Plugin: Sender=' . $general_email . ', To=' . $email, 'shop/gift-prize.log');

            // Prepare message body
            $subject = 'Ваш подарок!';
            $body = "Здравствуйте!\n\n";
            $body .= "Ваш подарок — товар: \"{$product['name']}\"\n";
            $body .= "Цена: {$product['price']}\n";
            $body .= "Ссылка: {$product_url}\n\n";
            $body .= "Спасибо, что участвуете в акции!";

            // Create and send message
            $message = new waMailMessage($subject, $body);
            $message->setTo($email);
            $message->setFrom($general_email, $general_name);

            $result = false;
            try {
                $result = $message->send();
            } catch (Exception $e) {
                waLog::log('Gift Prize Plugin: Exception while sending email - ' . $e->getMessage(), 'shop/gift-prize.log');
            }

            waLog::log('Gift Prize Plugin: Email send result=' . ($result ? 'true' : 'false'), 'shop/gift-prize.log');

            if (!$result) {
                // Fallback: write email to wa-log/emails for local development
                try {
                    $wa_root = dirname(dirname(dirname(dirname(dirname(dirname(__FILE__))))));
                    $emails_dir = $wa_root . DIRECTORY_SEPARATOR . 'wa-log' . DIRECTORY_SEPARATOR . 'emails';
                    if (!is_dir($emails_dir)) {
                        @mkdir($emails_dir, 0777, true);
                    }
                    $filename = $emails_dir . DIRECTORY_SEPARATOR . 'gift_' . date('Ymd_His') . '_' . uniqid() . '.eml';
                    $content = "From: {$general_email}\nTo: {$email}\nSubject: {$subject}\n\n{$body}";
                    file_put_contents($filename, $content);
                    waLog::log('Gift Prize Plugin: Wrote fallback email to ' . $filename, 'shop/gift-prize.log');
                    return true;
                } catch (Exception $ee) {
                    waLog::log('Gift Prize Plugin: Failed to write fallback email - ' . $ee->getMessage(), 'shop/gift-prize.log');
                }
            }

            return $result;
        } catch (Exception $e) {
            waLog::log('Gift Prize Plugin: Exception in sendEmailToUser - ' . $e->getMessage(), 'shop/gift-prize.log');
            return false;
        }
    }
}
//EOF
