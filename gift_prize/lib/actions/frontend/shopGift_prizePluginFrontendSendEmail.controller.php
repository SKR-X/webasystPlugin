<?php

class shopGift_prizePluginFrontendSendEmailController extends waJsonController
{
    public function execute()
    {
        try {
            $email = waRequest::post('email', '', 'string');
            $product_id = waRequest::post('product_id', 0, 'int');

            if (empty($email)) {
                throw new Exception('Email не указан');
            }

            if (!preg_match('/^[a-zA-Z0-9._-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/', $email)) {
                throw new Exception('Некорректный email');
            }

            if (empty($product_id)) {
                throw new Exception('Товар не указан');
            }

            // Get product
            $product_model = new shopProductModel();
            $product = $product_model->getById($product_id);

            if (empty($product)) {
                throw new Exception('Товар не найден');
            }

            // Get SKU to get price
            $sku_model = new shopProductSkusModel();
            $sku = $sku_model->where('product_id = ?', array($product_id))->order('id ASC')->fetch();
            
            if (!empty($sku)) {
                $product['price'] = $sku['price'];
            }

            // Send email
            /**
             * @var shopGift_prizePlugin $plugin
             */
            $plugin = wa()->getPlugin('gift_prize');
            $result = $plugin->sendEmailToUser($email, $product);

            if ($result) {
                $this->response = array('message' => 'Письмо отправлено');
                return;
            } else {
                throw new Exception('Ошибка при отправке письма');
            }
        } catch (Exception $e) {
            $this->setError($e->getMessage());
            return;
        }
        return;
    }
}
//EOF

// Backward-compatible alias without app prefix (used by plugin loader)
if (!class_exists('gift_prizePluginFrontendSendEmailController')) {
    class gift_prizePluginFrontendSendEmailController extends shopGift_prizePluginFrontendSendEmailController {}
}
