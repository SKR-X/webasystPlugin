<?php

class shopGift_prizePluginFrontendGetGiftController extends waJsonController
{
    public function execute()
    {
        try {
            /**
             * @var shopGift_prizePlugin $plugin
             */
            $plugin = wa()->getPlugin('gift_prize');
            $product = $plugin->getRandomProduct();
            
            if (empty($product)) {
                $this->setError('Товары не найдены');
                return;
            }

            // Get product image using shopImage helper for correct URL construction
            $image_model = new shopProductImagesModel();
            $image = $image_model->where('product_id = ?', array($product['id']))->order('id ASC')->fetch();
            $image_url = '';
            if (!empty($image)) {
                try {
                    // shopImage::getUrl builds correct thumb/data URL
                    $image_url = shopImage::getUrl($image);
                } catch (Exception $ie) {
                    // fallback to empty string
                    $image_url = '';
                }
            }

            // Fallback placeholder if image is empty
            if (empty($image_url)) {
                $image_url = wa()->getAppStaticUrl('shop') . '/plugins/gift_prize/img/placeholder.svg';
            }

            // Get product URL for frontend - construct canonical /wa/shop/{slug}/ link
            $routing = wa()->getRouting();
            $frontend_url = $routing->getDomain(null, true);
            $raw_url = isset($product['url']) ? trim($product['url']) : '';
            
            // Extract slug (last path component) from product URL
            $slug = '';
            $parts = array_filter(explode('/', $raw_url));
            $slug = end($parts) ?: '';
            $slug = trim($slug, '/');
            
            // Build canonical product URL: use frontend domain and replace any path with /shop/{slug}/
            $base_domain = preg_replace('#/.*#', '', $frontend_url); // extract just scheme://host
            $product_url = $base_domain . '/wa/shop/' . $slug . '/';

            $this->response = array(
                'product' => array(
                    'id' => $product['id'],
                    'name' => $product['name'],
                    'price' => $product['price'],
                    'url' => $product_url,
                    'image' => $image_url
                )
            );
            return;
        } catch (Exception $e) {
            $this->setError($e->getMessage());
            return;
        }
    }
}
//EOF

// Backward-compatible alias without app prefix (used by plugin loader)
if (!class_exists('gift_prizePluginFrontendGetGiftController')) {
    class gift_prizePluginFrontendGetGiftController extends shopGift_prizePluginFrontendGetGiftController {}
}
