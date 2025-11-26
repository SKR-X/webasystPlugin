<?php

/**
 * Frontend action for Gift Prize plugin
 * Displays the gift prize page
 */
class shopGift_prizePluginFrontendAction extends waViewAction
{
    public function execute()
    {
        // Get plugin instance
        /** @var shopGift_prizePlugin $plugin */
        $plugin = wa()->getPlugin('gift_prize');

        // Check if plugin is configured
        $list_id = $plugin->getSettings('list_id');
        $configured = !empty($list_id);

        // Assign variables to template
        $this->view->assign('configured', $configured);
        $this->view->assign('action_url', wa()->getAppUrl('shop') . 'plugins/gift_prize/');
        $this->view->assign('plugin_url', wa()->getAppUrl('shop') . 'plugins/gift_prize/');
        $this->view->assign('wa_app_static_url', wa()->getAppStaticUrl('shop'));
        $this->view->assign('wa_app_url', wa()->getAppUrl('shop'));

        // Use plugin template
        $this->setTemplate('giftPrizePage.html');

        // Set page title
        $this->setTitle('Подарок для вас!');
    }
}
