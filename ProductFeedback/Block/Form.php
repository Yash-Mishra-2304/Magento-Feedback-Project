<?php
namespace EMP2407399\ProductFeedback\Block;

use Magento\Framework\View\Element\Template;
use Magento\Customer\Model\Session as CustomerSession;
use Magento\Framework\Registry;
use Magento\Framework\Url\EncoderInterface;

class Form extends Template
{
    protected $customerSession;
    protected $registry;
    protected $urlEncoder;

    public function __construct(
        Template\Context $context,
        CustomerSession $customerSession,
        Registry $registry,
        EncoderInterface $urlEncoder,
        array $data = []
    ) {
        $this->customerSession = $customerSession;
        $this->registry = $registry;
        $this->urlEncoder = $urlEncoder;
        parent::__construct($context, $data);
    }
    //Needed to know the login status of the customer in the form
    public function isLoggedIn()
    {
        return $this->customerSession->isLoggedIn();
    }
    //Needed to get the current product for which feedback is being submitted
    public function getProduct()
    {
        return $this->registry->registry('current_product');
    }
    public function getLoginUrl()
    {
        // Get the full URL of the current page (the product page)
        $currentUrl = $this->getUrl('*/*/*', ['_current' => true, '_use_rewrite' => true]);
        return $this->getUrl('customer/account/login', [
            'referer' => $this->urlEncoder->encode($currentUrl)
        ]);
    }
}